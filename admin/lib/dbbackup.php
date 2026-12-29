<?php
/* =============================================================================
   admin/lib/dbbackup.php — the databases as a file (owner's request 2026-12-29). Web-blocked by admin/lib/.htaccess.
   Admin ?p=backup, "Save your weather history": a gzipped SQL file (.sql.gz) that phpMyAdmin imports as it is. Two sets:
     own      the cache database without its three throw-away tables (DBK_SKIP: saved answers, request counters, visitor limits, all remade
              by themselves): Monthly + Dayfile (the site's own history), lightning_strike / lightning_check, snow_hour
     cumulus  CumulusMX's database (db_cfg('stats')), every table its read-only login can see; offered while that login is saved
   The file is written to a temporary file first and only sent when it is complete, so a fault gives a message, never half a backup.
   CREATE TABLE IF NOT EXISTS + INSERT IGNORE: putting it back fills in what is missing and never overwrites or deletes a row. Table names
   get their proper capitals (some servers list them in lower case; a server that minds would not find `monthly`). No logins in it.
   admin_data/dbbackup.json {own|cumulus: {at, rows, size}} = the last download, shown on the page.
   Tested 2026-12-29 with a real MariaDB 10.11: download → empty database → same table checksums; a second import changes nothing. (FLOAT
   columns come out with 6 digits, as with mysqldump; neither set normally has any.)
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/station.php'; require_once dirname(__DIR__, 2) . '/lib/cache.php';
const DBK_SKIP = ['api_cache', 'api_budget', 'rate_ip'];
const DBK_NAMES = ['Monthly' => 'readings, every 5 minutes', 'Dayfile' => 'daily summaries', 'lightning_strike' => 'lightning strikes', 'lightning_check' => 'lightning checks', 'snow_hour' => 'hours of snow and rain gauge data'];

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
// Sends the file, or returns why not
function dbk_send(string $w): string {
  @set_time_limit(600); $f = tempnam(sys_get_temp_dir(), 'pwsdb'); if (!$f) return 'The server has no place for a temporary file.';
  try { $n = dbk_write($w, $f); } catch (Throwable $e) { @unlink($f); return 'The backup could not be made: ' . substr($e->getMessage(), 0, 200); }
  clearstatcache(true, $f); $z = (int)filesize($f); $J = ad_read('dbbackup.json') ?? []; $J[$w] = ['at' => time(), 'rows' => $n, 'size' => $z]; ad_write('dbbackup.json', $J);
  admin_log('Backup: downloaded the ' . ($w === 'own' ? 'weather history and logs' : 'CumulusMX database') . ' (' . number_format($n) . ' rows)');
  while (ob_get_level()) ob_end_clean();
  if (function_exists('apache_setenv')) @apache_setenv('no-gzip', '1'); @ini_set('zlib.output_compression', '0');   // it is compressed already
  header('Content-Type: application/gzip'); header('Cache-Control: no-store'); header('Content-Length: ' . $z);
  header('Content-Disposition: attachment; filename="' . ($w === 'own' ? 'weather-history' : 'cumulusmx-history') . '-' . (new DateTime('now', new DateTimeZone(STATION_TZ)))->format('Y-m-d') . '.sql.gz"');
  readfile($f); @unlink($f); exit;
}
// The card on the Backup page
function dbk_card(): string {
  $J = ad_read('dbbackup.json') ?? []; $n = fn($v) => number_format((int)$v); $own = dbk_info('own'); $cx = STATION_LIVE ? dbk_info('cumulus') : null;
  $last = fn($w) => !empty($J[$w]['at']) ? 'Last downloaded ' . ago_txt((int)$J[$w]['at']) . ' (' . number_format(max(.1, $J[$w]['size'] / 1048576), 1) . ' MB, ' . $n($J[$w]['rows']) . ' rows).' : 'Not downloaded yet.';
  $list = fn(array $I) => '<ul class="asteps">' . implode('', array_map(fn($r) => '<li>' . $n($r[1]) . ' ' . h($r[0]) . '</li>', array_filter($I, fn($r) => $r[1] > 0))) . '</ul>';
  $o = '<section class="acard" id="bkdb"><h2>Save your weather history</h2>';
  if ($own === null) $o .= '<p>' . (db_cfg('cache') ? 'The site\'s database can\'t be reached just now, so it can\'t be saved. See the <a href="./?p=db">Database page</a>.' : 'No database is set up, so there is no history here to save. See the <a href="./?p=db">Database page</a>.') . '</p>';
  elseif (!array_filter($own, fn($r) => $r[1] > 0)) $o .= '<p>There is nothing in the site\'s database to save yet.</p>';
  else $o .= '<p>What this site has recorded itself. These can\'t be downloaded again from anywhere, so keep a copy on another computer.</p>' . $list($own)
    . '<div class="akfoot"><a class="abtn aprimary" href="./?p=backup&amp;db=own" download>Download the weather history</a></div><p class="ahint">' . h($last('own')) . ' Making the file can take a minute. Saved copies of forecasts and the visitor limits are left out: the site makes them again.</p>';
  if ($cx) $o .= '<h3>CumulusMX\'s database</h3><p>' . (STATION_SRC === 'link' ? 'Its older history was copied into this site\'s own, but CumulusMX\'s tables hold a few more columns. One copy is enough: it doesn\'t change any more once CumulusMX is stopped.' : 'The graphs, records and totals on the weather page come from it.') . '</p>' . $list($cx)
    . '<div class="akfoot"><a class="abtn" href="./?p=backup&amp;db=cumulus" download>Download CumulusMX\'s database</a></div><p class="ahint">' . h($last('cumulus')) . '</p>';
  if ($own || $cx) $o .= '<details class="adet amethod"><summary>How to put a history file back</summary><ol class="asteps"><li>Open <b>phpMyAdmin</b> and log in as the database administrator.</li><li>Click the database on the left: the one named on the <a href="./?p=db">Database page</a> (usually <code>pws_cache</code> for the weather history). On a new server, make it first.</li>'
    . '<li>Open <b>Import</b>, choose the file as it is (ending in <code>.sql.gz</code>) and press <b>Go</b>.</li></ol><p class="ahint">Rows that are already there are kept and only missing ones are added, so nothing is lost if you do it twice. The file holds no passwords.</p></details>';
  return $o . '</section>';
}
