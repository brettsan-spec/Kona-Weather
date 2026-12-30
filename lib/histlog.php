<?php
/* =============================================================================
   lib/histlog.php — the station's own history, written from the readings the Station link receives (2026-12-27, step 3 of the
   own data interface; web-blocked by lib/.htaccess). Why: so a site can run without CumulusMX (and its MySQL upload) at all.
   Tables `Monthly` (a row every 5 minutes) and `Dayfile` (a row a day) in the CACHE database, with CumulusMX's table and column
   names (tools/cache_setup.sql, only the columns this site reads or can work out), so stats.php and the other readers run the same
   queries on either database: db_hist() (lib/secrets.php) picks ours while the Station page's source is 'link', else CumulusMX's.
   Always station units °F, mph, inHg, in, miles (what lib/pushin.php works in); local station time like CumulusMX.

   Written while the link receives, WHATEVER the source, so our history can be compared with CumulusMX's before switching.
     hist_note($now)        push_receive (under push.lock), after each reading: a Monthly row when a new 5-minute step has begun
                            (LogDateTime = the step's start, values = this reading: the 10-minute average wind and highest gust as
                            CumulusMX logs them), then the queue is written
     hist_day($S, $day)     push_take, when the first reading of a new day comes: the finished day's Dayfile row from its running state
     queue                  admin_data/hist-state.json {ls last step, first (our first row's LogDateTime), q [[table, row]…] ≤ 600,
                            ok, err, at}: rows wait there while the database can't be reached and are written next time (INSERT IGNORE,
                            so nothing is written twice and a copied CumulusMX row is never overwritten)
   One-time copy of the OLD history from CumulusMX's database (db_cfg('stats')), started on the admin Station link page:
     hist_import_start() / hist_import_step($sec)   tools/every_minute.php runs a step each minute (≤ $sec seconds, 5000 rows a batch)
                            until done; only rows BEFORE our own first one (Monthly by time, Dayfile by date); converted from
                            CumulusMX's units (data/realtimegauges.txt tempunit/windunit/pressunit/rainunit) to ours.
                            State admin_data/hist-import.json {on, m (cursor), d (cursor), nm, nd, done, err, u, at}
     hist_first_avg()       once, after the copy (tools/every_minute.php, 2026-12-29): the day our history began has an average
                            temperature of only the hours after the link started, so that one figure is taken from CumulusMX's day
     hist_info()            counts and dates for the admin page and the Status page
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/cache.php';

const HIST_STEP = 300;          // seconds between Monthly rows (CumulusMX's default 5 minutes)
const HIST_QMAX = 600;          // rows kept waiting while the database is away (about 2 days of 5-minute rows)
const HIST_M = ['LogDateTime', 'Temp', 'Humidity', 'Dewpoint', 'Windspeed', 'Windgust', 'Windbearing', 'RainRate', 'TodayRainSoFar', 'Pressure', 'LatestWindGust',
  'WindChill', 'UVindex', 'SolarRad', 'MaxSolarRad', 'HrsSunShine', 'CurrWindBearing', 'RainSinceMidnight', 'FeelsLike'];
const HIST_D = ['LogDate', 'HighWindGust', 'HWindGBear', 'THWindG', 'MinTemp', 'TMinTemp', 'MaxTemp', 'TMaxTemp', 'MinPress', 'TMinPress', 'MaxPress', 'TMaxPress',
  'MaxRainRate', 'TMaxRR', 'TotRainFall', 'AvgTemp', 'TotWindRun', 'HighAvgWSpeed', 'LowHum', 'TLowHum', 'HighHum', 'THighHum', 'HoursSun',
  'HighDewPoint', 'THighDewPoint', 'LowDewPoint', 'TLowDewPoint', 'DomWindDir', 'HighSolarRad', 'HighUV'];

function hist_dir(): string { return dirname(__DIR__) . '/admin_data'; }
function hist_rd(string $n): array { $f = hist_dir() . "/$n"; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; return is_array($j) ? $j : []; }
function hist_wr(string $n, array $v): void { $f = hist_dir() . "/$n"; $t = $f . '.' . getmypid() . '.tmp'; if (@file_put_contents($t, json_encode($v)) !== false && @rename($t, $f)) { @chmod($f, 0644); if (function_exists('posix_geteuid') && posix_geteuid() === 0) @chown($f, (int)@fileowner(hist_dir())); } else @unlink($t); }   // written by the task as root: give it to the folder's owner, and 0644 because that owner needn't be the web server's user (owner's NAS: the Move page said "Not copied yet", 2026-12-30); no secrets inside, admin_data/ is web-blocked
// Our two tables, or null (no cache database, or the tables couldn't be made: an account without CREATE needs the SQL pasted once)
function hist_db(): ?PDO {
  $db = cache_db(); if (!$db || !($c = db_cfg('cache'))) return null;
  return array_uintersect(['Monthly', 'Dayfile'], cache_tables($db, $c)['miss'], 'strcasecmp') ? null : $db;
}
function hist_local(int $ts, string $f = 'Y-m-d H:i:s'): string { return (new DateTime('@' . $ts))->setTimezone(new DateTimeZone(STATION_TZ))->format($f); }

// After each reading (push-state.json and push-live.json already written)
function hist_note(int $now): void {
  $H = hist_rd('hist-state.json'); $st = intdiv($now, HIST_STEP);
  if (($H['ls'] ?? 0) < $st) {
    $o = hist_rd('push-live.json'); $S = hist_rd('push-state.json');
    if ($o && isset($o['temp'])) {
      $n = fn($k) => isset($o[$k]) && is_numeric($o[$k]) ? (float)$o[$k] : null; $b = fn($k) => isset($o[$k]) && is_numeric($o[$k]) ? (string)((int)$o[$k] % 360) : null;
      $row = ['LogDateTime' => hist_local($st * HIST_STEP), 'Temp' => $n('temp'), 'Humidity' => $n('hum'), 'Dewpoint' => $n('dew'), 'Windspeed' => $n('wspeed'), 'Windgust' => $n('wgust'),
        'Windbearing' => $b('avgbearing'), 'RainRate' => $n('rrate'), 'TodayRainSoFar' => $n('rfall'), 'Pressure' => $n('press'), 'LatestWindGust' => $n('wlatest'),
        'WindChill' => $n('wchill'), 'UVindex' => $n('UV'), 'SolarRad' => $n('SolarRad'), 'MaxSolarRad' => $n('CurrentSolarMax'),
        'HrsSunShine' => !empty($S['hs']) ? round(($S['sun'] ?? 0) / 3600, 2) : null, 'CurrWindBearing' => $b('bearing'), 'RainSinceMidnight' => $n('rfall'), 'FeelsLike' => $n('feelslike')];
      $H['q'][] = ['Monthly', $row]; $H['first'] = $H['first'] ?? $row['LogDateTime'];
    }
    $H['ls'] = $st;
  }
  hist_flush($H);
}
// The finished day, from push_take's state of that day (station units; times "HH:MM")
function hist_day(array $S, string $day): void {
  if ($day === '' || empty($S['n'])) return;
  $f = fn($k, $p = 1) => isset($S[$k]) && is_numeric($S[$k]) ? round((float)$S[$k], $p) : null; $t = fn($k) => isset($S[$k]) && $S[$k] !== '' ? (string)$S[$k] : null;
  $dom = isset($S['dx']) && ($S['dx'] || $S['dy']) ? (string)((int)round(fmod(rad2deg(atan2($S['dx'], $S['dy'])) + 360, 360)) % 360 ?: 360) : null;
  $row = ['LogDate' => $day, 'HighWindGust' => $f('gM'), 'HWindGBear' => isset($S['gMb']) ? (string)(int)$S['gMb'] : null, 'THWindG' => $t('gMt'),
    'MinTemp' => $f('tL'), 'TMinTemp' => $t('tLt'), 'MaxTemp' => $f('tH'), 'TMaxTemp' => $t('tHt'),
    'MinPress' => $f('pL', 3), 'TMinPress' => $t('pLt'), 'MaxPress' => $f('pH', 3), 'TMaxPress' => $t('pHt'),
    'MaxRainRate' => $f('rrM', 2), 'TMaxRR' => $t('rrMt'), 'TotRainFall' => isset($S['rfM']) || isset($S['rf']) ? round(max((float)($S['rfM'] ?? 0), (float)($S['rf'] ?? 0)), 2) : null,
    'AvgTemp' => !empty($S['tG']) ? round($S['tA'] / $S['tG'], 1) : null, 'TotWindRun' => $f('wr'), 'HighAvgWSpeed' => $f('aM'),
    'LowHum' => $f('hL', 0), 'TLowHum' => $t('hLt'), 'HighHum' => $f('hH', 0), 'THighHum' => $t('hHt'),
    'HoursSun' => !empty($S['hs']) ? round(($S['sun'] ?? 0) / 3600, 2) : null,
    'HighDewPoint' => $f('dH'), 'THighDewPoint' => $t('dHt'), 'LowDewPoint' => $f('dL'), 'TLowDewPoint' => $t('dLt'),
    'DomWindDir' => $dom, 'HighSolarRad' => $f('srM'), 'HighUV' => $f('uvM')];
  $H = hist_rd('hist-state.json'); $H['q'][] = ['Dayfile', $row]; hist_wr('hist-state.json', $H);
}
// Write what waits; keep it when the database is away (newest HIST_QMAX rows)
function hist_flush(array $H): void {
  $q = array_slice((array)($H['q'] ?? []), -HIST_QMAX); $H['at'] = time();
  if ($q && ($db = hist_db())) {
    try {
      foreach ($q as $i => [$tb, $row]) { hist_insert($db, $tb, [$row]); unset($q[$i]); }
      $H['ok'] = time(); $H['err'] = '';
    } catch (Throwable $e) { $H['err'] = substr($e->getMessage(), 0, 200); }
  } elseif ($q) $H['err'] = 'the cache database (or its Monthly / Dayfile tables) can\'t be reached';
  $H['q'] = array_values($q); hist_wr('hist-state.json', $H);
}
function hist_insert(PDO $db, string $tb, array $rows): int {
  if (!$rows) return 0; $cols = $tb === 'Dayfile' ? HIST_D : HIST_M; $n = 0;
  $ph = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
  foreach (array_chunk($rows, 500) as $part) {                             // 500 rows × ≤ 30 columns stays under every database's placeholder limit (MySQL 65,535 with real prepares, SQLite 32,766)
    $args = []; foreach ($part as $r) foreach ($cols as $c) $args[] = $r[$c] ?? null;
    $s = $db->prepare("INSERT IGNORE INTO $tb (" . implode(',', $cols) . ') VALUES ' . implode(',', array_fill(0, count($part), $ph)));
    $s->execute($args); $n += $s->rowCount();
  }
  return $n;
}

// ---- the one-time copy of CumulusMX's old history ----
// Factors from CumulusMX's units (its realtimegauges.txt) to ours; null = that file isn't there, so the units are unknown
function hist_units(): ?array {
  $j = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/realtimegauges.txt'), true); if (!is_array($j) || !isset($j['tempunit'])) return null;
  $t = strtoupper(trim((string)$j['tempunit'], "° \t")) === 'C'; $w = strtolower((string)($j['windunit'] ?? 'mph')); $p = strtolower((string)($j['pressunit'] ?? 'in')); $r = strtolower((string)($j['rainunit'] ?? 'in'));
  $wf = ['km/h' => 1 / 1.609344, 'kph' => 1 / 1.609344, 'm/s' => 3.6 / 1.609344, 'kts' => 1.852 / 1.609344, 'knots' => 1.852 / 1.609344][$w] ?? 1.0;
  $run = ['km/h' => 1 / 1.609344, 'kph' => 1 / 1.609344, 'm/s' => 1 / 1.609344, 'kts' => 1.852 / 1.609344, 'knots' => 1.852 / 1.609344][$w] ?? 1.0;   // CumulusMX's wind run: km with km/h and m/s, nautical miles with knots
  $pf = in_array($p, ['hpa', 'mb'], true) ? 1 / 33.8639 : ($p === 'kpa' ? 1 / 3.38639 : 1.0);
  return ['c' => $t, 'w' => $wf, 'run' => $run, 'p' => $pf, 'r' => $r === 'mm' ? 1 / 25.4 : 1.0, 'say' => ($t ? '°C' : '°F') . ', ' . $w . ', ' . $p . ', ' . $r];
}
function hist_conv(array $row, string $tb, array $u): array {
  $T = ['Temp', 'Dewpoint', 'WindChill', 'FeelsLike', 'MinTemp', 'MaxTemp', 'AvgTemp', 'HighDewPoint', 'LowDewPoint'];
  $W = ['Windspeed', 'Windgust', 'LatestWindGust', 'HighWindGust', 'HighAvgWSpeed']; $P = ['Pressure', 'MinPress', 'MaxPress'];
  $R = ['RainRate', 'TodayRainSoFar', 'RainSinceMidnight', 'MaxRainRate', 'TotRainFall'];
  $o = []; foreach ($tb === 'Dayfile' ? HIST_D : HIST_M as $c) {
    $v = $row[$c] ?? null; if ($v === null || $v === '' || !is_numeric($v) || preg_match('/^(Log|T[A-Z]|HWindGBear|Windbearing|CurrWindBearing|DomWindDir)/', $c)) { $o[$c] = $v === '' ? null : $v; continue; }
    $v = (float)$v;
    if (in_array($c, $T, true) && $u['c']) $v = $v * 9 / 5 + 32;
    elseif (in_array($c, $W, true)) $v *= $u['w'];
    elseif ($c === 'TotWindRun') $v *= $u['run'];
    elseif (in_array($c, $P, true)) $v = $v > 0 ? $v * $u['p'] : $v;     // 0 = not logged: stays 0 (stats.php reads it as "none")
    elseif (in_array($c, $R, true)) $v *= $u['r'];
    $o[$c] = round($v, in_array($c, $P, true) ? 3 : 2);
  }
  return $o;
}
// $note = an answer that isn't a fault (nothing to copy, already copying). Checks for a SECOND copy (owner's request 2026-12-27):
// a copy already running isn't restarted (double press, an old tab); after a finished copy it starts only when CumulusMX really has rows
// this site lacks (counted, both before our first row: ours there only ever come from copies, so equal counts = complete), and never
// with other units than the first copy read (CumulusMX's units changed since: its older rows may be in the old ones)
function hist_import_start(?string &$note = null): string {
  $note = null;
  if (!hist_db()) return 'The cache database or its Monthly / Dayfile tables can\'t be reached yet (see the history section on this page).';
  if (!db_cfg('stats')) return 'There is no CumulusMX history database to copy from (Database page).';
  if (empty(hist_rd('hist-state.json')['first'])) return 'The site hasn\'t written its own first row yet (one comes every 5 minutes while readings arrive). Try again in a few minutes.';   // the copy stops just before it
  if (!hist_units()) return 'CumulusMX\'s live file (data/realtimegauges.txt) isn\'t there, so its units are unknown. Copy while CumulusMX still uploads it.';
  $old = hist_rd('hist-import.json');
  if ($old && !empty($old['on']) && empty($old['done']) && time() - (int)($old['at'] ?? 0) < 600) { $note = 'The copy is already running.'; return ''; }
  $tot = hist_counts();                                                // how many rows there are to copy, for the progress bar (Move page)
  if ($old && !empty($old['done'])) {
    if (!$tot) return 'The two databases couldn\'t be counted just now, so a second copy wasn\'t started. Try again in a few minutes.';
    if ($tot['om'] >= $tot['cm'] && $tot['od'] >= $tot['cd']) { $old['chk'] = $tot; hist_wr('hist-import.json', $old); $note = 'Nothing to copy: this site already has all ' . number_format($tot['cm']) . ' readings and ' . number_format($tot['cd']) . ' days CumulusMX has.'; return ''; }
    if (!empty($old['u']) && $old['u'] !== hist_units()['say']) return 'CumulusMX\'s units have changed since the first copy (then ' . $old['u'] . ', now ' . hist_units()['say'] . '), so its older rows may be in the old units. Nothing was copied. Set CumulusMX back to the units it had, then copy again.';
  }
  $go = $old && empty($old['done']) ? $old : ['m' => '', 'd' => '', 'nm' => 0, 'nd' => 0, 'am' => 0, 'ad' => 0, 'mdone' => 0, 'ddone' => 0];   // stopped half-way: go on from there; finished: copy again from the start (fills only gaps)
  hist_wr('hist-import.json', ['on' => 1, 'done' => 0, 'err' => '', 'u' => hist_units()['say'], 'start' => time(), 'at' => time(), 'tm' => $tot['cm'] ?? null, 'td' => $tot['cd'] ?? null, 'chk' => null] + $go);
  return '';
}
// One step: as many 5000-row batches as fit in $sec seconds. Returns rows copied (0 when nothing to do)
function hist_import_step(int $sec = 20): int {
  $lk = @fopen(hist_dir() . '/hist-import.lock', 'c'); if ($lk && !flock($lk, LOCK_EX | LOCK_NB)) return 0;   // the Move page and the every-minute task never copy at the same time
  $I = hist_rd('hist-import.json'); if (empty($I['on']) || !empty($I['done'])) return 0;
  $u = hist_units(); $to = hist_db(); $c = db_cfg('stats'); $n = 0; $t0 = microtime(true);
  if (!$u || !$to || !$c) { $I['err'] = 'waiting: ' . (!$to ? 'cache database' : (!$c ? 'CumulusMX database login' : 'CumulusMX units')); $I['at'] = time(); hist_wr('hist-import.json', $I); return 0; }
  try {
    $from = new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]);
    $H = hist_rd('hist-state.json'); $mEnd = (string)($H['first'] ?? '9999-12-31 00:00:00'); $dEnd = substr($mEnd, 0, 10);   // only what lies before our own first row
    $have = fn(string $tb) => array_map('strval', $from->query("SHOW COLUMNS FROM $tb")->fetchAll(PDO::FETCH_COLUMN));
    $mc = array_values(array_intersect(HIST_M, $have('Monthly'))); $dc = array_values(array_intersect(HIST_D, $have('Dayfile')));
    do {                                                                 // at least one batch, then as many as fit in $sec
      $step = 0;
      if (empty($I['mdone'])) {
        $s = $from->prepare('SELECT ' . implode(',', $mc) . ' FROM Monthly WHERE LogDateTime > ? AND LogDateTime < ? ORDER BY LogDateTime LIMIT 5000');
        $s->execute([$I['m'] ?: '1900-01-01 00:00:00', $mEnd]); $rows = $s->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) { $I['am'] = ($I['am'] ?? 0) + hist_insert($to, 'Monthly', array_map(fn($r) => hist_conv($r, 'Monthly', $u), $rows)); $I['nm'] += count($rows);   // nm = rows gone through (the progress bar), am = rows that were new here
        $I['m'] = end($rows)['LogDateTime']; $step = count($rows); }
        if (count($rows) < 5000) $I['mdone'] = 1;
      } elseif (empty($I['ddone'])) {
        $s = $from->prepare('SELECT ' . implode(',', $dc) . ' FROM Dayfile WHERE LogDate > ? AND LogDate < ? ORDER BY LogDate LIMIT 5000');
        $s->execute([$I['d'] ?: '1900-01-01', $dEnd]); $rows = $s->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) { $I['ad'] = ($I['ad'] ?? 0) + hist_insert($to, 'Dayfile', array_map(fn($r) => hist_conv($r, 'Dayfile', $u), $rows)); $I['nd'] += count($rows);
        $I['d'] = end($rows)['LogDate']; $step = count($rows); }
        if (count($rows) < 5000) $I['ddone'] = 1;
      }
      $n += $step; if (!empty($I['mdone']) && !empty($I['ddone'])) { $I['done'] = time(); $I['chk'] = hist_counts(); break; }   // chk: both databases counted once more, shown as the proof
    } while (microtime(true) - $t0 < $sec);
    $I['err'] = '';
  } catch (Throwable $e) { $I['err'] = substr($e->getMessage(), 0, 200); }
  $I['at'] = time(); hist_wr('hist-import.json', $I); return $n;
}
// The first day's average temperature (see the header). Noted in hist-import.json 'avg1' {d, old, new, at}; tried hourly for 10 days
// (the day must be over, and both databases need its row). Returns what it did for -v, '' = nothing to do.
function hist_first_avg(): string {
  $I = hist_rd('hist-import.json'); $d = substr((string)(hist_rd('hist-state.json')['first'] ?? ''), 0, 10); $now = time();
  if (empty($I['done']) || $d === '' || isset($I['avg1']['new']) || $now - (int)($I['avg1']['at'] ?? 0) < 3600 || $d >= hist_local($now, 'Y-m-d') || $d < hist_local($now - 10 * 86400, 'Y-m-d')) return '';
  $lk = @fopen(hist_dir() . '/hist-import.lock', 'c'); if ($lk && !flock($lk, LOCK_EX | LOCK_NB)) return '';
  $I['avg1'] = ['d' => $d, 'at' => $now]; $say = "no average for $d yet";
  try {
    $c = db_cfg('stats'); $to = hist_db(); $u = hist_units(); $row = null;
    if ($c && $to && $u) {
      $cx = new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
      $s = $cx->prepare('SELECT AvgTemp FROM Dayfile WHERE LogDate = ?'); $s->execute([$d]); $row = $s->fetch(PDO::FETCH_ASSOC);
      $new = $row ? hist_conv($row, 'Dayfile', $u)['AvgTemp'] : null;
      $s = $to->prepare('SELECT AvgTemp FROM Dayfile WHERE LogDate = ?'); $s->execute([$d]); $old = $s->fetch(PDO::FETCH_ASSOC);
      if ($new !== null && $old) {
        $to->prepare('UPDATE Dayfile SET AvgTemp = ? WHERE LogDate = ?')->execute([$new, $d]);
        $I['avg1'] += ['old' => $old['AvgTemp'], 'new' => $new]; $say = "average of $d changed from " . $old['AvgTemp'] . " to $new °F";
      }
    }
  } catch (Throwable $e) { $say = $e->getMessage(); }
  hist_wr('hist-import.json', $I); return $say;
}
// Rows before our own first one, in CumulusMX's database (cm, cd) and in ours (om, od): what the copy should end with, and the proof that it did
function hist_counts(): ?array {
  $H = hist_rd('hist-state.json'); $mEnd = (string)($H['first'] ?? ''); $c = db_cfg('stats'); $to = hist_db(); if ($mEnd === '' || !$c || !$to) return null;
  try {
    $from = new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]); $o = ['at' => time(), 'before' => $mEnd];
    foreach (['c' => $from, 'o' => $to] as $k => $db) {
      $s = $db->prepare('SELECT COUNT(*) FROM Monthly WHERE LogDateTime < ?'); $s->execute([$mEnd]); $o[$k . 'm'] = (int)$s->fetchColumn();
      $s = $db->prepare('SELECT COUNT(*) FROM Dayfile WHERE LogDate < ?'); $s->execute([substr($mEnd, 0, 10)]); $o[$k . 'd'] = (int)$s->fetchColumn();
    }
    $s = $to->prepare('SELECT MIN(LogDate) FROM Dayfile'); $s->execute(); $o['from'] = $s->fetchColumn() ?: null;
    return $o;
  } catch (Throwable $e) { return null; }
}
// For the admin pages: {db (bool), m {n, first, last}, d {n, first, last}, q (rows waiting), err, ok, own (our first row), imp (hist-import.json)}
function hist_info(): array {
  $H = hist_rd('hist-state.json'); $o = ['db' => false, 'q' => count((array)($H['q'] ?? [])), 'err' => (string)($H['err'] ?? ''), 'ok' => (int)($H['ok'] ?? 0), 'own' => $H['first'] ?? null, 'imp' => hist_rd('hist-import.json')];
  if ($db = hist_db()) {
    $o['db'] = true;
    try {
      $o['m'] = $db->query('SELECT COUNT(*) AS n, MIN(LogDateTime) AS first, MAX(LogDateTime) AS last FROM Monthly')->fetch(PDO::FETCH_ASSOC);
      $o['d'] = $db->query('SELECT COUNT(*) AS n, MIN(LogDate) AS first, MAX(LogDate) AS last FROM Dayfile')->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { $o['err'] = substr($e->getMessage(), 0, 200); }
  }
  return $o;
}
