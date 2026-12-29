<?php
/* =============================================================================
   lib/dbcopy.php — the databases as files: the writer, the automatic weekly copy and the "Backup has not been done" reminder (owner's requests
   2026-12-29). Web-blocked by lib/.htaccess. Used by admin/lib/dbbackup.php (Backup page), admin Status page and menu, lib/health.php and
   tools/every_minute.php (dbk_auto). A file is gzipped SQL (.sql.gz) that phpMyAdmin imports as it is. Two sets:
     own      the cache database without its three throw-away tables (DBK_SKIP: saved answers, request counters, visitor limits, all remade
              by themselves): Monthly + Dayfile (the site's own history), lightning_strike / lightning_check, snow_hour
     cumulus  CumulusMX's database (db_cfg('stats')), every table its read-only login can see; offered while that login is saved
   dbk_main() = the set the weather page's history comes from: the one the reminder is about.
   CREATE TABLE IF NOT EXISTS + INSERT IGNORE: putting it back fills in what is missing and never overwrites or deletes a row. Table names
   get their proper capitals (some servers list them in lower case; a server that minds would not find `monthly`). No logins in it.
   Tested 2026-12-29 with a real MariaDB 10.11: download → empty database → same table checksums; a second import changes nothing. (FLOAT
   columns come out with 6 digits, as with mysqldump; neither set normally has any.)
   Files (admin_data/, web-blocked; two, because the web pages and the task, often root, each write only their own):
     dbbackup.json       web: {own|cumulus: {at downloaded, of = when the data in it is from, rows, size}, auto: bool, remind: days (0 = never),
                         since = when the reminder began to count for a site that never downloaded}
     dbbackup-auto.json  task: {ok, try, err, rows, since}
     db-backups/         the weekly copies, weather-history-YYYY-MM-DD.sql.gz (and cumulusmx-history-… while that is the main set), newest DBK_KEEP
   ============================================================================= */
require_once __DIR__ . '/station.php'; require_once __DIR__ . '/cache.php';
const DBK_WEEK = 7 * 86400;
const DBK_KEEP = 4;                                                   // weekly copies kept of each set
const DBK_REMIND = 30;                                                // days without a download before the reminder, until the owner picks another number
const DBK_FILE = ['own' => 'weather-history', 'cumulus' => 'cumulusmx-history'];
const DBK_SKIP = ['api_cache', 'api_budget', 'rate_ip'];
const DBK_NAMES = ['Monthly' => 'readings, every 5 minutes', 'Dayfile' => 'daily summaries', 'lightning_strike' => 'lightning strikes', 'lightning_check' => 'lightning checks', 'snow_hour' => 'hours of snow and rain gauge data'];

function dbk_memory(): void { $m = trim((string)ini_get('memory_limit')); $n = (int)$m * (['g' => 1024, 'm' => 1, 'k' => 1 / 1024][strtolower(substr($m, -1))] ?? 1 / 1048576); if ($n > 0 && $n < 256) @ini_set('memory_limit', '256M'); }   // a file is sent to the cloud from memory
function dbk_open(string $w): ?PDO {
  $c = db_cfg($w === 'own' ? 'cache' : 'stats'); if (!$c) return null;
  $db = new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5, PDO::ATTR_STRINGIFY_FETCHES => true]);   // numbers as the database writes them: no rounding on the way
  $db->exec('SET NAMES utf8mb4'); return $db;
}
// [name on the server => name in the file]
function dbk_tables(PDO $db): array {
  $o = []; foreach ($db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$t]) {
    if (in_array(strtolower($t), DBK_SKIP, true)) continue;
    $n = $t; foreach (CACHE_TABLES as $k) if (strcasecmp($k, $t) === 0) $n = $k;
    $o[$t] = $n;
  }
  $rank = array_flip(array_keys(DBK_NAMES)); uasort($o, fn($a, $b) => ($rank[$a] ?? 99) <=> ($rank[$b] ?? 99));   // the history first
  return $o;
}
// For the page: [[words, rows]…], or null when the database isn't set up / can't be read
function dbk_info(string $w): ?array {
  try { if (!($db = dbk_open($w))) return null; $o = []; foreach (dbk_tables($db) as $t => $n) $o[] = [DBK_NAMES[$n] ?? "rows in $n", (int)$db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn()]; return $o; }
  catch (Throwable $e) { return null; }
}
// Writes the gzipped SQL into $file; returns the number of rows. Throws when anything goes wrong
function dbk_write(string $w, string $file): int {
  $db = dbk_open($w); if (!$db) throw new RuntimeException('this database is not set up');
  $gz = gzopen($file, 'wb6'); if (!$gz) throw new RuntimeException('no room for a temporary file');
  $put = function (string $s) use ($gz) { if (gzwrite($gz, $s) !== strlen($s)) throw new RuntimeException('the disk for temporary files is full'); };
  $q = fn(string $n) => '`' . str_replace('`', '``', $n) . '`'; $all = 0; $sum = [];
  try {
    $db->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');           // every table as it was at this moment, while new readings go on arriving
    $T = dbk_tables($db); if (!$T) throw new RuntimeException('there are no tables in it');
    $put('-- ' . ($w === 'own' ? 'Weather history and logs' : 'CumulusMX history') . ' of the weather site ' . preg_replace('/[\r\n]+/', ' ', STATION_NAME) . ', saved ' . (new DateTime('now', new DateTimeZone(STATION_TZ)))->format('Y-m-d H:i T') . "\n"
      . "-- To put it back: open the database in phpMyAdmin, Import, choose this file (as it is, .sql.gz) and press Go.\n-- Rows that are already there are kept; only missing ones are added.\n\nSET NAMES utf8mb4;\nSET time_zone = '+00:00';\n\n");
    $db->exec("SET time_zone = '+00:00'");                              // for TIMESTAMP columns: written and read back in the same zone
    foreach ($T as $t => $n) {
      $def = (string)$db->query('SHOW CREATE TABLE ' . $q($t))->fetch(PDO::FETCH_NUM)[1];
      $put(preg_replace('/^CREATE TABLE `(?:[^`]|``)+`/', 'CREATE TABLE IF NOT EXISTS ' . addcslashes($q($n), '\\$'), $def, 1) . ";\n\n");
      if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);   // row by row: years of readings never have to fit in memory
      $s = $db->query('SELECT * FROM ' . $q($t)); $cols = []; for ($i = 0; $i < $s->columnCount(); $i++) $cols[] = $q((string)$s->getColumnMeta($i)['name']);
      $head = 'INSERT IGNORE INTO ' . $q($n) . ' (' . implode(', ', $cols) . ") VALUES\n"; $k = 0; $buf = '';
      while ($r = $s->fetch(PDO::FETCH_NUM)) {
        $buf .= ($k % 500 === 0 ? ($k ? ";\n" : '') . $head : ",\n") . '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $db->quote((string)$v), $r)) . ')'; $k++;
        if (strlen($buf) > 262144) { $put($buf); $buf = ''; }
      }
      $s->closeCursor(); if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
      $put($buf . ($k ? ";\n\n" : '')); $all += $k; $sum[] = "$n $k";
    }
    $put('-- Complete: ' . implode(', ', $sum) . " rows\n"); $db->exec('COMMIT');
  } finally { if (!gzclose($gz)) throw new RuntimeException('the temporary file could not be finished'); }
  return $all;
}

// ---- settings, the weekly copy, the reminder ----
function dbk_dir(): string { return dirname(__DIR__) . '/admin_data'; }
function dbk_rd(string $n): array { $j = json_decode((string)@file_get_contents(dbk_dir() . "/$n"), true); return is_array($j) ? $j : []; }
function dbk_set(): array { $J = dbk_rd('dbbackup.json'); return ['auto' => (bool)($J['auto'] ?? true), 'remind' => max(0, min(365, (int)($J['remind'] ?? DBK_REMIND)))]; }
function dbk_main(): string { return STATION_LIVE && STATION_SRC !== 'link' && db_cfg('stats') ? 'cumulus' : 'own'; }
function dbk_day(int $ts, string $f = 'Y-m-d'): string { return (new DateTime('@' . $ts))->setTimezone(new DateTimeZone(STATION_TZ))->format($f); }
// The copies on the server, newest first: [[file name, set, size, time]…]
function dbk_copies(): array {
  $o = []; foreach (glob(dbk_dir() . '/db-backups/*.sql.gz') ?: [] as $f) if (preg_match('/^(weather|cumulusmx)-history-(\d{4}-\d\d-\d\d)\.sql\.gz$/', basename($f), $m)) $o[] = [basename($f), $m[1] === 'weather' ? 'own' : 'cumulus', (int)filesize($f), (int)filemtime($f), $m[2]];
  usort($o, fn($a, $b) => strcmp($b[4] . $b[0], $a[4] . $a[0])); return $o;
}
// The every-minute task: a copy when the last one is a week old, between 3 and 5 in the morning (at once when there is none yet or it is
// more than 8 days old: the server was off then); after a failure again 6 hours later
function dbk_auto(bool $v = false): void {
  if (!dbk_set()['auto'] || !(db_cfg('cache') || db_cfg('stats'))) return;
  $A = dbk_rd('dbbackup-auto.json'); $now = time(); $ok = (int)($A['ok'] ?? 0); $h = (int)dbk_day($now, 'G');
  if ($now - $ok < DBK_WEEK - 3 * 3600 || ($now - $ok < 8 * 86400 && ($h < 3 || $h > 4)) || $now - (int)($A['try'] ?? 0) < 6 * 3600) return;
  require_once __DIR__ . '/health.php'; $dir = dbk_dir() . '/db-backups'; $sf = dbk_dir() . '/dbbackup-auto.json'; @set_time_limit(600);
  $save = function (array $A) use ($sf) { @file_put_contents($sf, json_encode($A), LOCK_EX); health_own($sf); };
  $A['try'] = $now; $A += ['since' => $now]; $save($A);                                         // noted first: a run that dies isn't repeated every minute
  try {
    if (!is_dir($dir) && !@mkdir($dir, 0755)) throw new RuntimeException('the folder admin_data/db-backups/ could not be made');
    if (function_exists('posix_getuid') && posix_getuid() === 0) { @chown($dir, fileowner(dbk_dir())); @chgrp($dir, filegroup(dbk_dir())); }
    foreach (glob("$dir/*.part") ?: [] as $f) @unlink($f);
    $all = 0; $done = 0; foreach (array_unique(['own', dbk_main()]) as $w) {
      if (!db_cfg($w === 'own' ? 'cache' : 'stats')) continue;
      $f = "$dir/" . DBK_FILE[$w] . '-' . dbk_day($now) . '.sql.gz'; $n = dbk_write($w, "$f.part"); $all += $n; $done++;
      if (!$n) { @unlink("$f.part"); continue; }                       // empty tables: nothing worth keeping
      if (!@rename("$f.part", $f)) throw new RuntimeException('the copy could not be saved in admin_data/db-backups/');
      health_own($f); clearstatcache();
      foreach (array_slice(array_values(array_filter(dbk_copies(), fn($c) => $c[1] === $w)), DBK_KEEP) as $c) @unlink("$dir/$c[0]");   // only after the new one is safe
    }
    $A = ['ok' => $now, 'try' => $now, 'err' => '', 'rows' => $all, 'since' => $A['since'] ?? $now];
  } catch (Throwable $e) { $A['err'] = substr($e->getMessage(), 0, 200); foreach (glob("$dir/*.part") ?: [] as $f) @unlink($f); }
  $save($A); if ($v) echo 'history copy to file: ' . ($A['err'] !== '' ? $A['err'] : $A['rows'] . ' rows') . "\n";
}
// When the data in the newest copy outside this server is from: downloaded, or sent to a connected cloud service (lib/cloud.php). 0 = none
function dbk_of(string $w): int { require_once __DIR__ . '/cloud.php'; $J = dbk_rd('dbbackup.json')[$w] ?? []; return max((int)($J['of'] ?? $J['at'] ?? 0), cloud_of($w)); }
// The reminder: null = fine (or switched off, or nothing to save), else ['days' => since the newest data outside this server, or since counting began, 'never' => bool, 'after' => the setting]
function dbk_due(): ?array {
  $r = dbk_set()['remind']; $w = dbk_main(); if (!$r || !db_cfg($w === 'own' ? 'cache' : 'stats')) return null;
  $J = dbk_rd('dbbackup.json'); $A = dbk_rd('dbbackup-auto.json'); $of = dbk_of($w);
  if (!$of && isset($A['rows']) && !$A['rows']) return null;           // the database is still empty
  $from = $of ?: (int)($J['since'] ?? $A['since'] ?? 0); if (!$from) return null;
  $d = intdiv(time() - $from, 86400); return $d >= $r ? ['days' => $d, 'never' => !$of, 'after' => $r] : null;
}
function dbk_due_txt(array $D): string { $d = $D['days'] . ($D['days'] === 1 ? ' day' : ' days'); return $D['never'] ? "No copy of the weather history has ever been saved outside this server (counting for $d)." : "The newest copy of the weather history outside this server is $d old."; }
// Is the weekly copy in trouble? '' = no
function dbk_auto_bad(): string {
  $A = dbk_rd('dbbackup-auto.json'); if (!dbk_set()['auto'] || ($A['err'] ?? '') === '') return '';
  return time() - (int)($A['ok'] ?? 0) > 9 * 86400 ? 'The weekly copy of the weather history doesn\'t work: ' . $A['err'] . '.' : '';
}
