<?php
// Shared cache for the PHP proxies: saved copies of outside data live in the MySQL database `pws_cache` (login typed in the admin area, or in the gitignored
// cache_config.php; the site makes its tables itself when it may, cache_tables() below). One upstream call per key per TTL no matter how many visitors, a
// stale copy when the outside service is down, and per-service request counters so Xweather stays inside its plan (lib/xwplan.php).
// If the database can't be reached (e.g. on the owner's PC, where MySQL isn't available) it quietly falls back to small files
// in xw_cache/, so the page keeps working (since 2026-12-16 the request limits are then counted too, in xw_cache/_budget.json:
// a site without a weather station needs no database). Included by the proxies only; blocked from the web by lib/.htaccess.
//
//   cache_remember($key, $src, $fetch, $opt)  -> ['body'=>string, 'stale'=>bool, 'at'=>unix] or null when nothing to show
//     $fetch() returns [string body, int ttl seconds, int cost] on an answer worth keeping (ttl may be short for errors),
//     or null when the upstream failed (then the last copy is served, marked stale).
//     $opt['home'] = true for the station's own fixed requests (may use the reserve kept back for the home page).
//     $opt['cap'] = stop fetching once the service's day count reaches this (for optional extras such as long history); a float = a share
//                   of today's allowance (radar.php: Xweather's allowance depends on the key's plan, lib/xwplan.php);
//     $opt['ipLimit'] = true to apply the per-visitor limit; $opt['failBody'] = answer to keep for 2 min when the first try fails.
//   cache_note_xweather($headers)  reads Xweather's own "cost" and "remaining today" headers (call inside $fetch).
if (!defined('CACHE_API')) define('CACHE_API', true);
require_once __DIR__ . '/secrets.php';   // db_cfg('cache'): the login typed in the admin area, else cache_config.php
require_once __DIR__ . '/xwplan.php';    // Xweather's limits come from its own answers (xw_allow), not from the line below

// Request limits per outside service. 'day' resets at 00:00 UTC (09:00 JST), like Xweather's own period.
// 'visitors' = how much of the day visitor places (step 5 of the go-global plan) may use; the rest is kept for the home page.
// Open-Meteo's free tier: 10,000 calls/day, 600/min. Nominatim (OpenStreetMap's free place naming) asks for at most 1 per second.
// Xweather's line is only the starting guess (the PWS contributor plan): cache_limits('xweather') = xw_allow() from the key's own headers.
const CACHE_LIMITS = ['xweather'  => ['day' => 5000,  'min' => 95,  'visitors' => 3500],
                      'openmeteo' => ['day' => 10000, 'min' => 500, 'visitors' => 9000],
                      'nominatim' => ['day' => 3000,  'min' => 30,  'visitors' => 3000],
                      'windy'     => ['day' => 3000,  'min' => 60,  'visitors' => 3000],    // Windy publishes no limit; a modest ceiling for nearby-station readings (pws.php)
                      'noaa'      => ['day' => 3000,  'min' => 60,  'visitors' => 3000],    // NOAA tide predictions (tide.php): no published limit; one call per station per week
                      'nws'       => ['day' => 30000, 'min' => 100, 'visitors' => 27000],   // US warnings (lib/nws.php): no published limit; once a minute per place being looked at
                      'acis'      => ['day' => 5000,  'min' => 60,  'visitors' => 4500],    // US snow depth (lib/snowworld.php): no published limit; hourly per place at most
                      'eccc'      => ['day' => 5000,  'min' => 40,  'visitors' => 4500],    // Canadian snow depth: they ask for less than one request a second
                      'slf'       => ['day' => 5000,  'min' => 40,  'visitors' => 4500],    // Swiss snow depth: no figure published, "no heavy use"
                      'smhi'      => ['day' => 5000,  'min' => 60,  'visitors' => 4500],    // Swedish snow depth: no figure published
                      'fmi'       => ['day' => 10000, 'min' => 60,  'visitors' => 9000],    // Finnish snow depth: 20,000 a day, 600 in 5 minutes
                      'nifc'      => ['day' => 300,   'min' => 10,  'visitors' => 300],
                      'meteoalarm' => ['day' => 20000, 'min' => 100, 'visitors' => 18000]];   // European warnings (lib/meteoalarm.php): a country's list every 3 min while looked at (480 a day each) + one text per new warning    // US wildfires (lib/fires.php): one list for the whole country every 15 min (96 a day)

function cache_db(): ?PDO {
  static $db = false;
  if ($db !== false) return $db;
  $db = null;
  if (!($c = db_cfg('cache'))) return null;
  // After a failed connection, skip the database for 60 s (marker file) so each visit doesn't wait for the connect timeout again
  $down = dirname(__DIR__) . '/xw_cache/_db_down';
  if (is_file($down) && time() - filemtime($down) < 60) return null;
  try {
    $db = new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]);
  } catch (Throwable $e) {
    $db = null; @touch($down);
    if (!empty($c['debug'])) error_log('pws_cache: ' . $e->getMessage());
    return null;
  }
  if (array_intersect(CACHE_CORE, cache_tables($db, $c)['miss'])) $db = null;   // connected, but nowhere to save or count: use the files, so the request limits still hold
  return $db;
}

// ---- the tables (setup wizard step 3, 2026-12-16) ----
// Missing tables are made from tools/cache_setup.sql (the one place they are written down) when the database account may (CREATE). An
// account without that right (like the owner's) keeps working: everything is there already, or the Status page says what to paste.
// The result is kept in xw_cache/_tables.json, so normal visits don't ask; after a failure it is tried again every 10 minutes.
const CACHE_CORE = ['api_cache', 'api_budget', 'rate_ip'];                                     // saved copies, counters, per-visitor limit
const CACHE_TABLES = ['api_cache', 'api_budget', 'rate_ip', 'lightning_strike', 'lightning_check', 'snow_hour', 'Monthly', 'Dayfile'];   // Monthly / Dayfile: the Station link's own history (lib/histlog.php, 2026-12-27)
// ['miss' => tables that aren't there, 'made' => made just now, 'err' => why not, 'at' => unix]; $force asks the database even when the answer is saved
function cache_tables(PDO $db, array $c, bool $force = false): array {
  $f = dirname(__DIR__) . '/xw_cache/_tables.json'; $k = md5(($c['dsn'] ?? '') . '|' . ($c['user'] ?? '') . '|' . implode(',', CACHE_TABLES));
  $s = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  if (!$force && is_array($s) && ($s['k'] ?? '') === $k && is_array($s['miss'] ?? null) && (!$s['miss'] || time() - (int)($s['at'] ?? 0) < 600)) return $s;
  $o = ['k' => $k, 'miss' => [], 'made' => [], 'err' => null, 'at' => time()];
  $have = function () use ($db): array { return array_map('strtolower', $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)); };
  try {
    $o['miss'] = array_values(array_udiff(CACHE_TABLES, $have(), 'strcasecmp'));
    if ($o['miss']) {
      $sql = (string)@file_get_contents(dirname(__DIR__) . '/tools/cache_setup.sql');
      preg_match_all('/^CREATE TABLE IF NOT EXISTS (\w+) \(.*?^\) ENGINE=[^;]*;/ms', $sql, $m, PREG_SET_ORDER);
      if (!$m) $o['err'] = 'tools/cache_setup.sql is missing';
      foreach ($m as $q) if (in_array($q[1], $o['miss'], true)) {
        try { $db->exec($q[0]); $o['made'][] = $q[1]; } catch (Throwable $e) { $o['err'] = $e->getMessage(); }
      }
      $o['miss'] = array_values(array_udiff(CACHE_TABLES, $have(), 'strcasecmp'));
    }
  } catch (Throwable $e) { $o['err'] = $e->getMessage(); if (!$o['miss'] && !$force) return $o; }   // couldn't even look: carry on, ask again next time
  $t = $f . '.' . getmypid() . '.tmp';                                                        // a new file swapped in: the task (root) and the web server both write it
  if (@file_put_contents($t, json_encode($o)) === false || !@rename($t, $f)) @unlink($t);
  return $o;
}
// For the admin Status page and the task's -v: null = no database set up, else 'state' no (can't connect) | miss | ok, with cache_tables()' answer
function cache_db_info(): ?array {
  if (!($c = db_cfg('cache'))) return null;
  try { $db = new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]); }
  catch (Throwable $e) { return ['state' => 'no', 'miss' => [], 'made' => [], 'err' => $e->getMessage()]; }
  $t = cache_tables($db, $c, true); return ['state' => $t['miss'] ? 'miss' : 'ok'] + $t;
}
// Mixed into visitors' hashed addresses (rate_ip). 'salt' in cache_config.php is optional since 2026-12-16: without one (or with the
// example text) it is worked out from the database login, which is just as secret.
function cache_salt(): string {
  static $s = null; if ($s !== null) return $s;
  $c = db_cfg('cache') ?? []; $s = trim((string)($c['salt'] ?? ''));
  return $s = $s !== '' && $s !== 'any-long-random-text' ? $s : hash('sha256', 'pws|' . ($c['dsn'] ?? '') . '|' . ($c['user'] ?? '') . '|' . ($c['pass'] ?? ''));
}

// ---- raw get / put (database, or files when there is no database) ----
function cache_file(string $k): ?string { $d = dirname(__DIR__) . '/xw_cache'; return is_dir($d) && is_writable($d) ? "$d/c_" . md5($k) . '.json' : null; }
function cache_get(string $k): ?array {
  if ($db = cache_db()) {
    try { $s = $db->prepare('SELECT body, fetched_at, expires_at FROM api_cache WHERE k = ?'); $s->execute([$k]); $r = $s->fetch(PDO::FETCH_ASSOC); return $r ?: null; }
    catch (Throwable $e) { return null; }
  }
  $f = cache_file($k); $r = $f && is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  return is_array($r) && isset($r['body']) ? $r : null;
}
function cache_put(string $k, string $src, string $body, int $ttl): void {
  $now = time();
  if ($db = cache_db()) {
    try {
      $db->prepare('INSERT INTO api_cache (k, src, body, fetched_at, expires_at) VALUES (?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE src = VALUES(src), body = VALUES(body), fetched_at = VALUES(fetched_at), expires_at = VALUES(expires_at)')
         ->execute([$k, $src, $body, $now, $now + $ttl]);
      if (mt_rand(1, 100) === 1) cache_cleanup($db);   // ~1% of saves tidy up old rows, so no scheduled task is needed
    } catch (Throwable $e) { /* a failed save only costs a repeat call later */ }
    return;
  }
  if ($f = cache_file($k)) @file_put_contents($f, json_encode(['body' => $body, 'fetched_at' => $now, 'expires_at' => $now + $ttl]), LOCK_EX);
  if (mt_rand(1, 200) === 1) cache_cleanup_files();
}
// Old saved copies in xw_cache/ (no database): expired more than 2 days ago; at most 300 files looked at per tidy-up
function cache_cleanup_files(): void {
  $n = 0; $old = time() - 2 * 86400; $all = glob(dirname(__DIR__) . '/xw_cache/c_*.json') ?: []; shuffle($all);
  foreach ($all as $f) {
    if ((int)@filemtime($f) > $old) continue; if (++$n > 300) break;
    $j = json_decode((string)@file_get_contents($f), true); if (!is_array($j) || (int)($j['expires_at'] ?? 0) < $old) @unlink($f);
  }
}
// The counters without a database: one small file for today, {day, d:{src: accesses}, l: what Xweather says is left, min: minute, m:{src: requests},
// ip:{hash: requests this minute}, salt (random, new each day)}. $fn gets it by reference; null when xw_cache/ can't be written.
function cache_tally(callable $fn) {
  $d = dirname(__DIR__) . '/xw_cache'; if (!is_dir($d) || !is_writable($d)) return null;
  $h = @fopen("$d/_budget.json", 'c+'); if (!$h) return null;
  try {
    if (!flock($h, LOCK_EX)) return null;
    $T = json_decode((string)stream_get_contents($h), true); $was = $T; $day = gmdate('Ymd'); $min = intdiv(time(), 60);
    if (!is_array($T) || ($T['day'] ?? '') !== $day) $T = ['day' => $day, 'd' => [], 'salt' => bin2hex(random_bytes(8))];
    if (($T['min'] ?? 0) !== $min) { $T['min'] = $min; $T['m'] = []; $T['ip'] = []; }
    $r = $fn($T);
    if ($T !== $was) { ftruncate($h, 0); rewind($h); fwrite($h, json_encode($T)); fflush($h); }
    return $r;
  } finally { flock($h, LOCK_UN); fclose($h); }
}
function cache_cleanup(PDO $db): void {
  $now = time();
  $db->prepare('DELETE FROM api_cache WHERE expires_at < ?')->execute([$now - 2 * 86400]);              // stale copies older than 2 days
  $old = gmdate('Ymd', $now - 40 * 86400);   // daily counters kept 40 days (handy for checking usage), minute counters 1 day
  $db->prepare("DELETE FROM api_budget WHERE (period LIKE 'd%' AND period < ?) OR (period LIKE 'l%' AND period < ?) OR (period LIKE 'm%' AND period < ?)")
     ->execute(["d$old", "l$old", 'm' . gmdate('YmdHi', $now - 86400)]);
  $db->prepare('DELETE FROM rate_ip WHERE minute < ?')->execute([intdiv($now, 60) - 1440]);
}

// ---- request counters ----
// Rows in api_budget: 'dYYYYMMDD' = accesses we used today, 'mYYYYMMDDHHMM' = this minute, 'lYYYYMMDD' = what Xweather itself says is left.
function cache_count(string $src, int $cost = 1): void {
  if (!($db = cache_db())) { cache_tally(function (&$T) use ($src, $cost) { $T['d'][$src] = ($T['d'][$src] ?? 0) + $cost; $T['m'][$src] = ($T['m'][$src] ?? 0) + 1; }); return; }
  $t = time();
  try {
    $s = $db->prepare('INSERT INTO api_budget (src, period, calls) VALUES (?,?,?) ON DUPLICATE KEY UPDATE calls = calls + VALUES(calls)');
    $s->execute([$src, 'd' . gmdate('Ymd', $t), $cost]);
    $s->execute([$src, 'm' . gmdate('YmdHi', $t), 1]);   // the per-minute limit counts requests, not accesses
  } catch (Throwable $e) {}
}
function cache_note_xweather(array $headers): int {
  $cost = 1; $left = null;
  foreach ($headers as $h) {
    if (preg_match('/^X-Cost-Tokens:\s*(\d+)/i', $h, $m)) $cost = max(1, (int)$m[1]);
    if (preg_match('/^X-Ratelimit-Remaining-Period:\s*(\d+)/i', $h, $m)) $left = (int)$m[1];
  }
  if ($left !== null) xw_note($headers, $cost, cache_used('xweather'));   // the plan, its period and what is left (lib/xwplan.php)
  if ($left !== null && !cache_db()) cache_tally(function (&$T) use ($left) { $T['l'] = $left; });
  if ($left !== null && ($db = cache_db())) {
    try { $db->prepare('INSERT INTO api_budget (src, period, calls) VALUES (?,?,?) ON DUPLICATE KEY UPDATE calls = VALUES(calls)')
             ->execute(['xweather', 'l' . gmdate('Ymd'), $left]); } catch (Throwable $e) {}
  }
  return $cost;
}
// The site's own count of accesses today (UTC day) for one service
function cache_used(string $src): int {
  if (!($db = cache_db())) return (int)(cache_tally(fn(&$T) => (int)($T['d'][$src] ?? 0)) ?? 0);
  try { $s = $db->prepare('SELECT calls FROM api_budget WHERE src = ? AND period = ?'); $s->execute([$src, 'd' . gmdate('Ymd')]); return (int)$s->fetchColumn(); } catch (Throwable $e) { return 0; }
}
// Today's limits for a service: {day, min, visitors}; Xweather's from its own plan (+ used, left, hard, how, plan, cfg: see xw_allow)
function cache_limits(string $src, ?int $used = null): ?array {
  if ($src === 'xweather') return xw_allow($used ?? cache_used('xweather'));
  return CACHE_LIMITS[$src] ?? null;
}
// Did the outside service answer? (troubleshooting log, 2026-12-05) Rows in api_budget beside the counters: 'okat' / 'errat' = time of
// the last answer / failure, 'errn' = failures in a row. The every-minute task (lib/health.php) turns them into "not answering" /
// "answers again" events. Only written when we really ask the service, never for a saved copy.
function cache_note_health(string $src, bool $ok): void {
  if (!($db = cache_db())) return;
  try {
    $s = $db->prepare('INSERT INTO api_budget (src, period, calls) VALUES (?,?,?) ON DUPLICATE KEY UPDATE calls = VALUES(calls)');
    if ($ok) { $s->execute([$src, 'okat', time()]); $s->execute([$src, 'errn', 0]); }
    else { $s->execute([$src, 'errat', time()]); $db->prepare("INSERT INTO api_budget (src, period, calls) VALUES (?, 'errn', 1) ON DUPLICATE KEY UPDATE calls = calls + 1")->execute([$src]); }
  } catch (Throwable $e) {}
}
function cache_budget_ok(string $src, bool $home, $cap = null): bool {   // $cap: a count, or a share of today's allowance (0.86 = 86 %)
  if (!isset(CACHE_LIMITS[$src])) return true;           // no limit set
  $ok = function (int $used, int $min) use ($src, $home, $cap): bool {
    $L = cache_limits($src, $used);
    if (!empty($L['hard'])) return false;                 // Xweather: the plan itself is used up and the owner never goes past it
    $used = $L['used'] ?? $used;                          // Xweather: its own figure when larger (it also counts other users of the key)
    $margin = $L['margin'] ?? 20;                         // the last few are a safety margin; $cap = a lower ceiling for optional extras
    if (is_float($cap)) $cap = (int)floor($L['day'] * $cap);
    return $min < $L['min'] && $used < min($cap ?? PHP_INT_MAX, $home ? $L['day'] - $margin : $L['visitors']);
  };
  if (!($db = cache_db())) { $r = cache_tally(fn(&$T) => [(int)($T['d'][$src] ?? 0), (int)($T['m'][$src] ?? 0)]); return $r ? $ok($r[0], $r[1]) : true; }   // read first: $ok reads the tally file again
  try {
    $s = $db->prepare('SELECT period, calls FROM api_budget WHERE src = ? AND period IN (?,?)');
    $t = time(); $s->execute([$src, 'd' . gmdate('Ymd', $t), 'm' . gmdate('YmdHi', $t)]);
    $used = 0; $min = 0;
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) { if ($r['period'][0] === 'd') $used = (int)$r['calls']; else $min = (int)$r['calls']; }
    return $ok($used, $min);
  } catch (Throwable $e) { return true; }
}

// ---- per-visitor limit (for requests that depend on the visitor's choice of place; not used by the fixed home requests) ----
// 60 a minute: one new place makes 12-13 of them (measured 2026-12-16), so with saved places 20 left cards empty on the second quick switch.
// The services themselves are protected by CACHE_LIMITS (per minute and the visitors' share of the day).
function cache_ip_ok(int $perMin = 60): bool {
  $db = cache_db();
  require_once __DIR__ . '/clientip.php';   // behind Cloudflare REMOTE_ADDR is Cloudflare's server, not the visitor (fixed 2026-12-04)
  if (!$db) return cache_tally(function (&$T) use ($perMin) { $k = substr(hash('sha1', $T['salt'] . '|' . client_ip()), 0, 16); return ($T['ip'][$k] = ($T['ip'][$k] ?? 0) + 1) <= $perMin; }) ?? true;
  $ip = hash('sha1', cache_salt() . '|' . client_ip()); $m = intdiv(time(), 60);
  try {
    $db->prepare('INSERT INTO rate_ip (ip_hash, minute, calls) VALUES (?,?,1) ON DUPLICATE KEY UPDATE calls = calls + 1')->execute([$ip, $m]);
    $s = $db->prepare('SELECT calls FROM rate_ip WHERE ip_hash = ? AND minute = ?'); $s->execute([$ip, $m]);
    return (int)$s->fetchColumn() <= $perMin;
  } catch (Throwable $e) { return true; }
}

// ---- the one function proxies normally use ----
function cache_remember(string $k, string $src, callable $fetch, array $opt = []): ?array {
  $now = time(); $row = cache_get($k);
  $out = fn($r, $stale) => ['body' => (string)$r['body'], 'stale' => $stale, 'at' => (int)$r['fetched_at']];
  if ($row && $row['expires_at'] > $now) return $out($row, false);

  // Expired or missing: only one visitor at a time asks upstream for this key; the others wait (up to 5 s) and reuse the answer.
  $db = cache_db(); $lock = $db ? 'pwsc_' . md5($k) : null; $got = false;
  if ($lock) { try { $s = $db->prepare('SELECT GET_LOCK(?, 5)'); $s->execute([$lock]); $got = (int)$s->fetchColumn() === 1; } catch (Throwable $e) {} }
  try {
    if ($got && ($row2 = cache_get($k)) && $row2['expires_at'] > time()) return $out($row2, false);   // someone else just refreshed it
    if (!cache_budget_ok($src, !empty($opt['home']), $opt['cap'] ?? null) || (!empty($opt['ipLimit']) && !cache_ip_ok())) return $row ? $out($row, true) : null;
    $res = $fetch();
    cache_note_health($src, is_array($res) && is_string($res[0] ?? null));
    if (is_array($res) && is_string($res[0] ?? null)) {
      [$body, $ttl] = $res; $cost = (int)($res[2] ?? 1);
      cache_count($src, $cost);
      cache_put($k, $src, $body, (int)$ttl);
      return ['body' => $body, 'stale' => false, 'at' => time()];
    }
    cache_count($src, 1);   // a failed attempt still counts as a request
    if ($row) return $out($row, true);
    // Nothing saved yet: remember the failure briefly ($opt['failBody'], 2 min) so every visit doesn't retry the dead service
    if (isset($opt['failBody'])) { cache_put($k, $src, $opt['failBody'], 120); return ['body' => $opt['failBody'], 'stale' => false, 'at' => time()]; }
    return null;
  } finally {
    if ($got) { try { $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]); } catch (Throwable $e) {} }
  }
}
