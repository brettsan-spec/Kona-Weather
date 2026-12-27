<?php
// lib/fclog.php — forecast accuracy log (owner's request 2026-12-13: Xweather's forecast seemed further off at Fujisato than
// weathernews.jp; measure before changing anything). Web-blocked by lib/.htaccess; run by tools/every_minute.php (fc_run), read by
// the admin area's "Forecast check" page (?p=fccheck).
//
// Once a day, at the first every-minute run after FC_HOUR (06:00 station time), it saves what each source forecasts for today and the
// next 6 days (high °C, low °C, rain mm, chance of rain %):
//   xw    Xweather daily, exactly what the page's forecast tiles show. Xweather's daily periods run 7 am to 7 am (seen in its answers,
//         2026-12-13), so its "low" is usually the NEXT morning's low, and its rain is 7 am to 7 am.
//   xwh   Xweather hourly turned into midnight-to-midnight days (only days the 96 hours fully cover: tomorrow and the day after).
//         Same model as xw, so xw vs xwh shows how much of the error is only the 7 am window.
//   gfs   Open-Meteo gfs_seamless: NOAA's GFS (US global model; Open-Meteo's "best match" was left out: in Japan it is the JMA model).
//   jma   Open-Meteo jma_seamless: the Japan Meteorological Agency's own models (MSM 5 km for the first days, then GSM).
//   ecmwf Open-Meteo ecmwf_ifs025: the European centre's global model.
//   om    Open-Meteo best_match: only on a site without an Xweather key, where it is what the page shows (xw and xwh are then left out).
// fc_advice() (2026-12-18): is another source clearly closer than the one on the page (lib/fcsource.php)? Shown on the admin area; nothing
// is ever changed by itself.
// Xweather costs nothing extra: the page's own saved copies are used (same cache keys as aeris.php), refreshed here only when old (at
// most 2 accesses a day). Open-Meteo: one request a day (3 models in one call; JMA gives no chance of rain).
// After each day ends, the station's own high, low and rain come from the CumulusMX Dayfile (stats_config.php), plus, when the station
// is in Japan with jma_precip set, the day's total from JMA's heated rain gauge (pws_cache.snow_hour), because the station's gauge
// under-reads when it is plugged with snow. Files (admin_data/fclog/, 0644 like the health log so the web server can read them):
//   fc-YYYY-MM.json  {made date: {src: {target date: [hi, lo, rain, pop]}}}   (month of the made date)
//   actual.json      {date: [hi, lo, rain station, rain JMA gauge or null]}
//   state.json       {made, try, err, miss, act}
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/fcsource.php';
const FC_HOUR = 6;
const FC_DAYS = 7;                 // today + 6 days
const FC_KEEP_MONTHS = 14;         // snapshot files kept
const FC_SRC = ['xw' => 'Xweather (as on its tiles)', 'xwh' => 'Xweather, midnight to midnight', 'om' => 'Open-Meteo best match', 'jma' => 'JMA models', 'ecmwf' => 'ECMWF', 'gfs' => 'GFS (NOAA)'];

function fc_dir(): string { return dirname(__DIR__) . '/admin_data/fclog'; }
function fc_tz(): DateTimeZone { return new DateTimeZone(STATION_TZ); }
function fc_today(int $add = 0): string { return (new DateTime('now', fc_tz()))->modify(($add >= 0 ? '+' : '') . $add . ' day')->format('Y-m-d'); }
function fc_read(string $n): array { $f = fc_dir() . "/$n"; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; return is_array($j) ? $j : []; }
function fc_write(string $n, array $a): bool {
  $d = fc_dir(); if (!is_dir($d) && !@mkdir($d, 0755)) return false;
  $f = "$d/$n"; $t = "$f.tmp" . getmypid();
  if (@file_put_contents($t, json_encode($a, JSON_UNESCAPED_SLASHES)) === false || !@rename($t, $f)) { @unlink($t); return false; }
  @chmod($f, 0644);
  if (function_exists('posix_getuid') && posix_getuid() === 0) { @chown($f, fileowner(dirname($d))); @chgrp($f, filegroup(dirname($d))); @chown($d, fileowner(dirname($d))); @chgrp($d, filegroup(dirname($d))); }   // run as root by the NAS task: the web server must read them
  return true;
}
// The station's units, from CumulusMX's own live file ("F"/"C", "in"/"mm"); the Dayfile is in the same units.
function fc_units(): array {   // the history's units: CumulusMX's (from its live file), or ours (°F, in) when the station sends directly (lib/histlog.php)
  if (defined('STATION_SRC') && STATION_SRC === 'link') return ['F', 'in'];
  $f = dirname(__DIR__) . '/data/realtimegauges.txt'; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  return [strtoupper((string)($j['tempunit'] ?? 'F')) === 'C' ? 'C' : 'F', strtolower((string)($j['rainunit'] ?? 'in')) === 'mm' ? 'mm' : 'in'];
}
$GLOBALS['FC_R1'] = fn($x) => $x === null || $x === '' ? null : round((float)$x, 1);

// ---- the forecasts ----
function fc_xw_body(string $filter, int $limit, int $maxAge, array $cfg): ?string {
  require_once __DIR__ . '/cache.php';
  $place = xw_place($cfg); $k = "xw:forecast:$filter:$limit:$place"; $row = cache_get($k);
  if ($row && (int)$row['fetched_at'] >= time() - $maxAge) return (string)$row['body'];
  $id = $cfg['client_id'] ?? ''; $sec = $cfg['client_secret'] ?? '';
  if ($id === '' || $sec === '' || strpos($id . $sec, 'PASTE') !== false) return $row ? (string)$row['body'] : null;
  $url = "https://data.api.xweather.com/forecasts/$place?filter=$filter&limit=$limit&client_id=" . urlencode($id) . '&client_secret=' . urlencode($sec);
  $got = cache_remember($k, 'xweather', function () use ($url) {
    $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
    $cost = cache_note_xweather($http_response_header ?? []);
    return is_string($res) && strpos($res, '"success":true') !== false ? [$res, 1800, $cost] : null;
  }, ['home' => true]);
  return $got ? $got['body'] : ($row ? (string)$row['body'] : null);
}
function fc_snapshot(array $days): array {
  $r1 = $GLOBALS['FC_R1']; $out = []; $miss = [];
  require_once __DIR__ . '/secrets.php';
  $root = dirname(__DIR__); $cfg = secrets_apply('xweather', is_file("$root/xweather_config.php") ? (array)(require "$root/xweather_config.php") : []);
  $xw = secrets_xw_set();                                                   // without a key: no Xweather rows (and no "missing" every morning), Open-Meteo's best match instead
  // Xweather daily: the period whose start date is the day (7 am to 7 am)
  $b = $xw ? fc_xw_body('day', 14, 3 * 3600, $cfg) : null; $j = $b ? json_decode($b, true) : null;
  foreach (($j['response'][0]['periods'] ?? $j['response']['periods'] ?? []) as $p) {
    $d = substr((string)($p['dateTimeISO'] ?? ''), 0, 10);
    if (in_array($d, $days, true)) $out['xw'][$d] = [$r1($p['maxTempC'] ?? null), $r1($p['minTempC'] ?? null), $r1($p['precipMM'] ?? null), isset($p['pop']) ? (int)$p['pop'] : null];
  }
  if ($xw && empty($out['xw'])) $miss[] = 'xw';
  // Xweather hourly → midnight-to-midnight days, only when all 24 hours are there
  $b = $xw ? fc_xw_body('1hr', 96, 3600, $cfg) : null; $j = $b ? json_decode($b, true) : null; $h = [];
  foreach (($j['response'][0]['periods'] ?? $j['response']['periods'] ?? []) as $p) {
    $d = substr((string)($p['dateTimeISO'] ?? ''), 0, 10); if (!in_array($d, $days, true) || !isset($p['tempC'])) continue;
    $h[$d]['t'][] = (float)$p['tempC']; $h[$d]['r'] = ($h[$d]['r'] ?? 0) + (float)($p['precipMM'] ?? 0); $h[$d]['p'] = max($h[$d]['p'] ?? 0, (int)($p['pop'] ?? 0));
  }
  foreach ($h as $d => $x) if (count($x['t']) >= 24) $out['xwh'][$d] = [$r1(max($x['t'])), $r1(min($x['t'])), $r1($x['r']), $x['p']];
  if ($xw && empty($out['xwh'])) $miss[] = 'xwh';
  // Open-Meteo: three models in one request (midnight-to-midnight days in the station's zone)
  require_once __DIR__ . '/cache.php';
  $M = array_map(fn($m) => $m[0], FCS_MODELS) + ($xw ? [] : ['om' => 'best_match']);   // best_match only where the page shows it: in Japan it IS jma_seamless for the first days (checked 2026-12-13)
  $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . STATION_LAT . '&longitude=' . STATION_LON . '&timezone=' . urlencode(STATION_TZ) . '&forecast_days=' . FC_DAYS
       . '&daily=temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max&models=' . implode(',', $M);
  $got = cache_remember('om:fclog:' . $days[0], 'openmeteo', function () use ($url) {
    $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 15, 'header' => 'User-Agent: ' . PWS_UA_NAME . " (personal weather site)\r\n"]]));
    $j = is_string($res) ? json_decode($res, true) : null;
    return is_array($j) && empty($j['error']) && isset($j['daily']['time']) ? [$res, 6 * 3600] : null;
  }, ['home' => true]);
  $j = $got ? json_decode($got['body'], true) : null; $D = $j['daily'] ?? [];
  foreach ($M as $s => $m) {
    $g = fn($v) => $D["{$v}_$m"] ?? [];                                  // with several models every variable gets the model as a suffix
    foreach (($D['time'] ?? []) as $i => $d) {
      $hi = $g('temperature_2m_max')[$i] ?? null; if ($hi === null || !in_array($d, $days, true)) continue;
      $pp = $g('precipitation_probability_max')[$i] ?? null;
      $out[$s][$d] = [$r1($hi), $r1($g('temperature_2m_min')[$i] ?? null), $r1($g('precipitation_sum')[$i] ?? null), $pp === null ? null : (int)$pp];
    }
    if (empty($out[$s])) $miss[] = $s;
  }
  return [$out, $miss];
}

// ---- the station's real days ----
function fc_actuals(array $dates): array {   // [date => [hi °C, lo °C, rain mm, JMA gauge mm|null]] for the dates that have a Dayfile row
  $root = dirname(__DIR__); require_once __DIR__ . '/secrets.php'; if (!$dates || !($c = db_hist())) return [];
  [$tu, $ru] = fc_units(); $r1 = $GLOBALS['FC_R1'];
  $db = new PDO((string)$c['dsn'], (string)$c['user'], (string)$c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
  $q = $db->prepare('SELECT LogDate, MaxTemp, MinTemp, TotRainFall FROM Dayfile WHERE LogDate BETWEEN ? AND ?'); $q->execute([min($dates), max($dates)]);
  $t = fn($v) => $v === null ? null : ($tu === 'F' ? ((float)$v - 32) * 5 / 9 : (float)$v); $mm = fn($v) => $v === null ? null : ($ru === 'in' ? (float)$v * 25.4 : (float)$v);
  $out = [];
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) { $d = substr((string)$r['LogDate'], 0, 10); if (in_array($d, $dates, true)) $out[$d] = [$r1($t($r['MaxTemp'])), $r1($t($r['MinTemp'])), $r1($mm($r['TotRainFall'])), null]; }
  // JMA's heated rain gauge (Japan only): hourly rows, ts = end of the hour, so a day is (00:00, 24:00]; only full days (≥ 23 hours)
  if ($out && defined('JMA_PRECIP') && JMA_PRECIP !== '') {
    require_once __DIR__ . '/cache.php';
    if ($cdb = cache_db()) {
      try {
        $s = $cdb->prepare('SELECT SUM(prec1h) s, COUNT(prec1h) n FROM snow_hour WHERE st = ? AND ts > ? AND ts <= ?');
        foreach (array_keys($out) as $d) {
          $a = (new DateTime($d, fc_tz()))->getTimestamp(); $s->execute([(int)JMA_PRECIP, $a, $a + 86400]); $x = $s->fetch(PDO::FETCH_ASSOC);
          if ($x && (int)$x['n'] >= 23) $out[$d][3] = $r1($x['s']);
        }
      } catch (Throwable $e) { /* no snow_hour table yet */ }
    }
  }
  return $out;
}

// ---- the daily job (tools/every_minute.php) ----
function fc_run(bool $v = false): void {
  if (!STATION_LIVE) { if ($v) echo "forecast check: off (no station to compare with)\n"; return; }
  $root = dirname(__DIR__);
  if (!is_dir("$root/admin_data") || !is_writable("$root/admin_data")) { if ($v) echo "forecast check: admin_data/ not writable\n"; return; }
  $S = fc_read('state.json'); $now = time(); $today = fc_today(); $hour = (int)(new DateTime('now', fc_tz()))->format('G'); $did = false;
  // 1. this morning's forecasts (retry every 30 min when nothing came)
  if ($hour >= FC_HOUR && ($S['made'] ?? '') !== $today && $now - (int)($S['try'] ?? 0) >= 1800) {
    $S['try'] = $now; $days = []; for ($i = 0; $i < FC_DAYS; $i++) $days[] = fc_today($i);
    try {
      [$out, $miss] = fc_snapshot($days);
      if ($out) {
        $fn = 'fc-' . substr($today, 0, 7) . '.json'; $F = fc_read($fn); $F[$today] = $out;
        if (fc_write($fn, $F)) { $S['made'] = $today; $S['miss'] = $miss; $S['err'] = ''; }
        // old months go
        foreach (glob(fc_dir() . '/fc-*.json') ?: [] as $f) if (basename($f, '.json') < 'fc-' . (new DateTime('first day of this month', fc_tz()))->modify('-' . FC_KEEP_MONTHS . ' month')->format('Y-m')) @unlink($f);
      } else $S['err'] = 'No forecast source answered.';
      if ($v) echo 'forecast check: saved ' . implode(', ', array_keys($out)) . ($miss ? ' (missing: ' . implode(', ', $miss) . ')' : '') . "\n";
    } catch (Throwable $e) { $S['err'] = $e->getMessage(); if ($v) echo 'forecast check: ' . $e->getMessage() . "\n"; }
    $did = true;
  }
  // 2. finished days' real values, at most hourly; fills any day since the first snapshot (last 40 days) that has none yet, and
  //    re-reads the last 2 days (the JMA gauge's last hours may arrive late)
  if ($now - (int)($S['actTry'] ?? 0) >= 3600) {
    $S['actTry'] = $now; $A = fc_read('actual.json'); $first = $S['first'] ?? null;
    if (!$first) { $m = glob(fc_dir() . '/fc-*.json') ?: []; sort($m); $F = $m ? fc_read(basename($m[0])) : []; $first = $F ? min(array_keys($F)) : null; if ($first) $S['first'] = $first; }
    if ($first) {
      $want = []; for ($i = 1; $i <= 40; $i++) { $d = fc_today(-$i); if ($d < $first) break; if (!isset($A[$d]) || $i <= 2 || ($A[$d][3] ?? null) === null && $i <= 7) $want[] = $d; }
      try { $got = fc_actuals($want); if ($got) { $A = array_merge($A, $got); ksort($A); $A = array_slice($A, -FC_KEEP_MONTHS * 31, null, true); fc_write('actual.json', $A); } if ($v) echo 'forecast check: real values for ' . count($got) . " day(s)\n"; $S['aerr'] = ''; }
      catch (Throwable $e) { $S['aerr'] = $e->getMessage(); if ($v) echo 'forecast check (real values): ' . $e->getMessage() . "\n"; }
    }
    $did = true;
  }
  if ($did) fc_write('state.json', $S);
}

// ---- for the admin page ----
// All snapshots made in the last $n days for lead $lead (0 = the same day, 1 = the next day …), joined with the real values.
// Returns [rows => [date => [src => [hi, lo, rain, pop]], 'act' => [...]], src stats]
function fc_compare(int $n, int $lead): array {
  $A = fc_read('actual.json'); $rows = [];
  $from = fc_today(-$n); $files = glob(fc_dir() . '/fc-*.json') ?: [];
  foreach ($files as $f) {
    if (basename($f, '.json') < 'fc-' . substr($from, 0, 7)) continue;
    foreach (fc_read(basename($f)) as $made => $srcs) {
      $t = (new DateTime($made, fc_tz()))->modify("+$lead day")->format('Y-m-d');
      if ($t < $from || !isset($A[$t])) continue;
      foreach ($srcs as $s => $byDay) if (isset($byDay[$t])) $rows[$t][$s] = $byDay[$t];
      $rows[$t]['act'] = $A[$t];
    }
  }
  ksort($rows);
  $st = [];
  foreach (array_keys(FC_SRC) as $s) {
    $e = ['hi' => [], 'lo' => [], 'rd' => [], 'rhit' => 0, 'rn' => 0, 'n' => 0];
    foreach ($rows as $t => $r) {
      if (!isset($r[$s])) continue; $f = $r[$s]; $a = $r['act']; $e['n']++;
      if ($f[0] !== null && $a[0] !== null) $e['hi'][] = $f[0] - $a[0];
      if ($f[1] !== null && $a[1] !== null) $e['lo'][] = $f[1] - $a[1];
      $ra = $a[3] ?? $a[2];                                                     // the JMA heated gauge when there is one (snow plugs the station's)
      if ($f[2] !== null && $ra !== null) { $e['rd'][] = $f[2] - $ra; $e['rn']++; if (($f[2] >= 1) === ($ra >= 1)) $e['rhit']++; }
    }
    $m = fn($a) => $a ? array_sum($a) / count($a) : null; $mae = fn($a) => $a ? array_sum(array_map('abs', $a)) / count($a) : null;
    $w2 = fn($a) => $a ? count(array_filter($a, fn($x) => abs($x) <= 2)) / count($a) : null;
    $st[$s] = ['n' => $e['n'], 'hiBias' => $m($e['hi']), 'hiMae' => $mae($e['hi']), 'hiW2' => $w2($e['hi']), 'loBias' => $m($e['lo']), 'loMae' => $mae($e['lo']), 'loW2' => $w2($e['lo']),
      'rMae' => $mae($e['rd']), 'rHit' => $e['rn'] ? $e['rhit'] / $e['rn'] : null, 'rN' => $e['rn']];
  }
  return [$rows, $st];
}

// ---- is another source clearly closer than the one on the page? (owner's request 2026-12-18) ----
// Worked out afresh from the saved files each time, so there is no state that can go wrong. Rules agreed with the owner:
//   the last FC_ADV_DAYS days on which both sources have a forecast and the station a real high and low, forecasts made 1 to 3 days ahead
//   (a day's score = the mean miss of its highs and lows, every day counts the same; they must lie within FC_ADV_SPAN calendar days);
//   at least 0.5 °C AND 15 % closer, and "rain or not" not clearly worse (3 points, about one day in thirty);
//   true for FC_ADV_RUN daily checks in a row (= the same sum with the window ending 0, 1 … 6 days earlier).
const FC_ADV_DAYS = 30, FC_ADV_SPAN = 45, FC_ADV_RUN = 7, FC_ADV_MIN = .5, FC_ADV_PCT = .15, FC_ADV_RAIN = .03, FC_ADV_LEADS = [1, 2, 3];
function fc_dadd(string $d, int $n): string { return gmdate('Y-m-d', strtotime("$d UTC") + 86400 * $n); }
// Mean misses of each source in $srcs over the last FC_ADV_DAYS days up to $end that ALL of them have: ['n' => days, src => ['t' => °C, 'r' => share right|null]]
function fc_pair(array $snap, array $A, array $srcs, string $end, array $leads = FC_ADV_LEADS): array {
  $day = array_fill_keys($srcs, []); $hit = array_fill_keys($srcs, 0); $rn = 0;
  for ($i = 0; $i < FC_ADV_SPAN && count($day[$srcs[0]]) < FC_ADV_DAYS; $i++) {
    $t = fc_dadd($end, -$i); $a = $A[$t] ?? null; if (!$a || $a[0] === null || $a[1] === null) continue;
    $e = array_fill_keys($srcs, []);
    foreach ($leads as $l) {
      $f = []; foreach ($srcs as $s) { $v = $snap[fc_dadd($t, -$l)][$s][$t] ?? null; if (!$v || $v[0] === null || $v[1] === null) continue 2; $f[$s] = $v; }
      foreach ($f as $s => $v) $e[$s][] = (abs($v[0] - $a[0]) + abs($v[1] - $a[1])) / 2;
      $ra = $a[3] ?? $a[2]; if ($ra === null || array_filter($f, fn($v) => $v[2] === null)) continue;
      $rn++; foreach ($f as $s => $v) if (($v[2] >= 1) === ($ra >= 1)) $hit[$s]++;
    }
    if ($e[$srcs[0]]) foreach ($srcs as $s) $day[$s][] = array_sum($e[$s]) / count($e[$s]);
  }
  $n = count($day[$srcs[0]]); $o = ['n' => $n];
  foreach ($srcs as $s) $o[$s] = ['t' => $n ? array_sum($day[$s]) / $n : null, 'r' => $rn ? $hit[$s] / $rn : null];
  return $o;
}
function fc_better(array $p, string $cur, string $c): bool {
  if ($p['n'] < FC_ADV_DAYS) return false;
  $a = $p[$cur]; $b = $p[$c];
  return $a['t'] - $b['t'] >= FC_ADV_MIN - 1e-9 && $b['t'] <= $a['t'] * (1 - FC_ADV_PCT) + 1e-9 && ($a['r'] === null || $b['r'] >= $a['r'] - FC_ADV_RAIN - 1e-9);
}
// ['cur', 'n' (days compared so far, up to 30), 'lead' => the closest other source or null, 'c' / 'l' => scores of current / lead, 'run' => checks in a row,
//  'ready' => recommend 'lead', 'quiet' => 'Y-m-d' or '' (notice held back), 'show' => ready and not quiet, 'cut' => the 7 am day explains most of it]
function fc_advice(): array {
  static $memo = null; if ($memo !== null) return $memo;
  $cfg = fcs_saved(); $cur = $cfg['src'] ?: fcs_default(); $today = fc_today();
  $o = ['cur' => $cur, 'n' => 0, 'lead' => null, 'c' => null, 'l' => null, 'run' => 0, 'ready' => false, 'quiet' => $cfg['quiet'] > $today ? $cfg['quiet'] : '', 'show' => false, 'cut' => false];
  if (!STATION_LIVE) return $memo = $o;
  $A = array_filter(fc_read('actual.json'), 'is_array'); ksort($A); $end = array_key_last($A);
  if ($end === null || $end < fc_dadd($today, -7)) return $memo = $o;        // the log stopped: no advice from old days
  $from = fc_dadd($end, -(FC_ADV_SPAN + FC_ADV_RUN + 5)); $snap = [];
  foreach (glob(fc_dir() . '/fc-*.json') ?: [] as $f) if (basename($f, '.json') >= 'fc-' . substr($from, 0, 7)) $snap += fc_read(basename($f));
  $best = null;
  foreach (array_keys(FCS_MODELS + [fcs_default() => 1]) as $c) {
    if ($c === $cur) continue;
    $p = fc_pair($snap, $A, [$cur, $c], $end); if (!$p['n']) continue;
    $run = 0; while ($run < FC_ADV_RUN && fc_better($run ? fc_pair($snap, $A, [$cur, $c], fc_dadd($end, -$run)) : $p, $cur, $c)) $run++;
    $x = ['s' => $c, 'n' => $p['n'], 'c' => $p[$cur], 'l' => $p[$c], 'run' => $run, 'ready' => $run >= FC_ADV_RUN, 'gain' => $p[$cur]['t'] - $p[$c]['t']];
    if (!$best || [$x['ready'], $x['gain']] > [$best['ready'], $best['gain']]) $best = $x;
  }
  if (!$best) return $memo = $o;
  $o = ['n' => $best['n'], 'lead' => $best['s'], 'c' => $best['c'], 'l' => $best['l'], 'run' => $best['run'], 'ready' => $best['ready']] + $o;
  $o['show'] = $o['ready'] && $o['quiet'] === '';
  if ($cur === 'xw' && $o['ready']) {                                         // how much is only Xweather's 7 am to 7 am day? (its hourly copy covers 1 and 2 days ahead)
    $p = fc_pair($snap, $A, ['xw', 'xwh', $best['s']], $end, [1, 2]);
    if ($p['n'] >= 14) { $g = $p['xw']['t'] - $p[$best['s']]['t']; $s7 = $p['xw']['t'] - $p['xwh']['t']; $o['cut'] = $s7 >= .25 && $s7 >= $g / 2; }
  }
  return $memo = $o;
}
