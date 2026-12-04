<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Airport weather proxy for the Local Airport Information widget (widgets/airport.js). Uses aviationweather.gov (no key; it does
// not allow browsers to call it directly anyway) plus the trimmed OurAirports files tools/build_airports.php writes monthly.
//   ?a=list          trimmed airport list for the search box (~430 KB gzipped, browser-cached for a day)
//   ?a=wx&id=XXXX    METAR + TAF for one airport. id = ICAO (4) or IATA (3) code, letters/digits only; anything else is refused.
//                    METAR cached 5 min, TAF 20 min, per airport in airport_cache/. If an airport sends no METAR (none in 72 h) or
//                    no TAF, the nearest airport that does is used instead and labelled. A quiet NIGHT is not a missing METAR:
//                    the last 72 h of reports are used to spot each airport's usual quiet hours, and the page shows "closed overnight".
//   ?a=near&lat=&lon= the nearest airport that sends METARs to a point (the home airport for a visitor place in the place picker).
//                    Reads only the local airport list, never calls aviationweather.gov.
//   ?a=wx also takes &lat=&lon= (a visitor place): "fromStation" is then the distance from that place instead of the station.
//   ?a=delays        reserved for real flight delays (e.g. FlightAware AeroAPI) for the home airport only; the key would go in
//                    airport_config.php (gitignored, blocked by .htaccess). Not built yet: answers "not configured".
// aviationweather.gov allows 100 requests/min; this script makes at most 40/min (global counter), then serves cached copies.
header('Content-Type: application/json');
ini_set('serialize_precision', '-1');   // short numbers in the JSON (65.3, not 65.299999999999997) whatever the server's PHP default is
$DATA = __DIR__ . '/airport_data'; $CACHE = __DIR__ . '/airport_cache';
$out = function ($arr, $code = 200, $age = 60) { http_response_code($code); header("Cache-Control: public, max-age=$age"); echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; };
$a = $_GET['a'] ?? '';

if ($a === 'list') {
  $f = "$DATA/airports.json";
  if (!is_file($f)) $out(['ok' => false, 'reason' => 'airport list not built yet'], 503);
  header('Cache-Control: public, max-age=86400'); header('Vary: Accept-Encoding');
  if (is_file("$f.gz") && strpos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false) { header('Content-Encoding: gzip'); readfile("$f.gz"); exit; }
  readfile($f); exit;
}
if ($a === 'delays') {
  $cfgFile = __DIR__ . '/airport_config.php';
  if (is_file($cfgFile)) define('AIRPORT_API', 1);
  $cfg = is_file($cfgFile) ? (require $cfgFile) : [];
  $out(['ok' => false, 'reason' => empty($cfg['aeroapi_key']) ? 'not configured' : 'not built yet'], 200, 3600);
}
// A point from the visitor (place picker), checked; null = the weather station
$pt = null;
if (isset($_GET['lat']) || isset($_GET['lon'])) {
  $pl = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $po = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if ($pl === false || $po === false || $pl === null || $po === null || abs($pl) > 90 || abs($po) > 180) $out(['ok' => false, 'reason' => 'bad request'], 400);
  $pt = [round($pl, 2), round($po, 2)];
}
if ($a === 'near') {
  if (!$pt) $out(['ok' => false, 'reason' => 'bad request'], 400);
  $f = "$DATA/airports.json";
  if (!is_file($f)) $out(['ok' => false, 'reason' => 'airport list not built yet'], 503);
  $best = null; $r0 = M_PI / 180;
  foreach (json_decode((string)file_get_contents($f), true)['a'] ?? [] as $r) {
    if (!($r[7] & 1) || $r[0] === '' || $r[5] === null || abs($r[5] - $pt[0]) > 5) continue;   // METAR airports within ~5° of latitude
    $h = sin(($r[5] - $pt[0]) * $r0 / 2) ** 2 + cos($pt[0] * $r0) * cos($r[5] * $r0) * sin(($r[6] - $pt[1]) * $r0 / 2) ** 2; $d = 12742 * asin(sqrt($h));
    if (!$best || $d < $best[0]) $best = [$d, $r];
  }
  if (!$best) $out(['ok' => false, 'reason' => 'no airport nearby'], 200, 86400);
  $out(['ok' => true, 'icao' => $best[1][0], 'name' => $best[1][2], 'km' => round($best[0], 1)], 200, 86400);
}
if ($a !== 'wx') $out(['ok' => false, 'reason' => 'bad request'], 400);

$id = strtoupper((string)($_GET['id'] ?? ''));
if (!preg_match('/^[A-Z0-9]{3,4}$/', $id)) $out(['ok' => false, 'reason' => 'bad code'], 400);
// The cache folder must exist and be writable; without it every visit would go to aviationweather.gov, so refuse instead.
if (!is_dir($CACHE) || !is_writable($CACHE)) $out(['ok' => false, 'reason' => 'airport_cache folder missing or not writable'], 500);

// ---- the airport list (may be missing before the first monthly build: then only 4-letter ICAO codes work, without fallback)
$L = is_file("$DATA/airports.json") ? (json_decode((string)file_get_contents("$DATA/airports.json"), true)['a'] ?? []) : [];
$me = null;
foreach ($L as $r) if ((strlen($id) === 4 && $r[0] === $id) || (strlen($id) === 3 && $r[1] === $id)) { $me = $r; break; }
if (!$me) { if (strlen($id) === 3 || $L) $out(['ok' => false, 'reason' => 'unknown airport'], 404, 3600); $me = [$id, '', '', '', '', null, null, 3]; }
$icao = $me[0];

$km = function ($a1, $o1, $a2, $o2) { $r = M_PI / 180; $h = sin(($a2 - $a1) * $r / 2) ** 2 + cos($a1 * $r) * cos($a2 * $r) * sin(($o2 - $o1) * $r / 2) ** 2; return round(6371 * 2 * atan2(sqrt($h), sqrt(1 - $h)), 1); };
// Nearest airports (other than this one) that send the given report type: flag 1 = METAR, 2 = TAF
$nearest = function ($flag, $n = 3) use ($L, $me, $km) {
  if ($me[5] === null) return [];
  $c = [];
  foreach ($L as $r) {
    if (!($r[7] & $flag) || $r[0] === '' || $r[0] === $me[0] || abs($r[5] - $me[5]) > 8) continue;
    $c[] = [$km($me[5], $me[6], $r[5], $r[6]), $r];
  }
  usort($c, fn($x, $y) => $x[0] <=> $y[0]);
  return array_slice($c, 0, $n);
};

// ---- global request counter: at most 40 calls to aviationweather.gov per minute from this site
$allow = function () use ($CACHE) {
  $fh = @fopen("$CACHE/_rate.txt", 'c+'); if (!$fh) return true;
  flock($fh, LOCK_EX); [$min, $n] = array_pad(explode(' ', (string)stream_get_contents($fh)), 2, 0);
  $now = (int)floor(time() / 60); if ((int)$min !== $now) { $min = $now; $n = 0; }
  $ok = $n < 40; if ($ok) $n++;
  ftruncate($fh, 0); rewind($fh); fwrite($fh, "$min $n"); flock($fh, LOCK_UN); fclose($fh);
  return $ok;
};

// ---- one cached report: 'metar' (last 72 h, newest first) or 'taf' (current). Returns ['d' => data|null, 'stale' => bool]
$report = function ($kind, $code) use ($CACHE, $allow) {
  $file = "$CACHE/{$kind}_$code.json"; $ttl = $kind === 'metar' ? 300 : 1200;
  $old = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null;
  if (is_array($old) && ($old['_exp'] ?? 0) > time()) return ['d' => $old['d'], 'stale' => false];
  if (!$allow()) return ['d' => $old['d'] ?? null, 'stale' => true];
  $url = 'https://aviationweather.gov/api/data/' . ($kind === 'metar' ? "metar?ids=$code&format=json&hours=72" : "taf?ids=$code&format=json");
  $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true, 'header' => PWS_UA]]));
  $st = 0; foreach ($http_response_header ?? [] as $hl) if (preg_match('#^HTTP/\S+ (\d{3})#', $hl, $m)) $st = (int)$m[1];
  $j = $st === 204 ? [] : ($st === 200 && is_string($res) ? json_decode($res, true) : null);
  require_once __DIR__ . '/lib/cache.php'; cache_note_health('avwx', is_array($j));   // for the admin troubleshooting log (lib/health.php)
  if (!is_array($j)) return ['d' => $old['d'] ?? null, 'stale' => is_array($old)];   // upstream trouble: last good copy (if any)
  $pick = fn($x, $keys) => array_intersect_key($x, array_flip($keys));
  if ($kind === 'metar') {
    usort($j, fn($x, $y) => ($y['obsTime'] ?? 0) <=> ($x['obsTime'] ?? 0));
    $d = $j ? ['latest' => $pick($j[0], ['icaoId', 'obsTime', 'rawOb', 'temp', 'dewp', 'wdir', 'wspd', 'wgst', 'visib', 'altim', 'wxString', 'clouds', 'vertVis', 'fltCat', 'name', 'lat', 'lon']),
                'times' => array_values(array_unique(array_map(fn($x) => (int)($x['obsTime'] ?? 0), $j)))] : null;
  } else {
    $t = null; foreach ($j as $x) if (!$t || !empty($x['mostRecent'])) $t = $x;
    $d = $t ? $pick($t, ['icaoId', 'validTimeFrom', 'validTimeTo', 'rawTAF', 'name', 'lat', 'lon']) + ['issueTime' => strtotime((string)($t['issueTime'] ?? '')) ?: null,
             'fcsts' => array_map(fn($f) => $pick($f, ['timeFrom', 'timeTo', 'timeBec', 'fcstChange', 'probability', 'wdir', 'wspd', 'wgst', 'visib', 'vertVis', 'wxString', 'clouds']), $t['fcsts'] ?? [])] : null;
  }
  @file_put_contents($file, json_encode(['_exp' => time() + $ttl, 'd' => $d]), LOCK_EX);
  return ['d' => $d, 'stale' => false];
};

// ---- usual quiet hours, from repeating overnight gaps (> 3 h) in the last 72 h of METARs.
// Returns ['last' => minute of day (UTC) of the usual last report, 'resume' => minute of day of the usual first one], or null.
$quiet = function ($times) {
  sort($times); $g = [];
  for ($i = 1; $i < count($times); $i++) if ($times[$i] - $times[$i - 1] > 3 * 3600) $g[] = [intdiv($times[$i - 1] % 86400, 60), intdiv($times[$i] % 86400, 60)];
  if (count($g) < 2) return null;
  $near = fn($x, $y) => min(abs($x - $y), 1440 - abs($x - $y)) <= 90;
  foreach ($g as $x) if (!$near($x[0], $g[0][0]) || !$near($x[1], $g[0][1])) return null;   // gaps at different times: not a routine
  $e = end($g); return ['last' => $e[0], 'resume' => $e[1]];
};

$src = function ($r, $dist) use ($me) { return ['icao' => $r[0], 'name' => $r[2], 'km' => $dist, 'own' => $r[0] === $me[0]]; };
$stale = false;

// METAR: this airport if it has sent any in 72 h (even if it is quiet right now), else the nearest one that does
$metar = null;
$cands = $icao !== '' ? [[0, $me]] : [];                             // always try the airport itself first (cached "none" answers are cheap)
foreach (array_merge($cands, $nearest(1)) as [$d, $r]) {
  $x = $report('metar', $r[0]); $stale = $stale || $x['stale'];
  if ($x['d']) { $metar = ['src' => $src($r, $d), 'quiet' => $quiet($x['d']['times']), 'data' => $x['d']['latest']]; break; }
}
// TAF: this airport if it issues one, else the nearest that does (RJSR issues none, so its TAF always comes from a neighbour)
$taf = null;
$cands = ($icao !== '' && ($me[7] & 2)) ? [[0, $me]] : [];
foreach (array_merge($cands, $nearest(2)) as [$d, $r]) {
  $x = $report('taf', $r[0]); $stale = $stale || $x['stale'];
  if ($x['d']) { $taf = ['src' => $src($r, $d), 'data' => $x['d']]; break; }
}

$rw = is_file("$DATA/runways.json") ? json_decode((string)file_get_contents("$DATA/runways.json"), true) : [];
$out(['ok' => true, 'at' => time(), 'stale' => $stale,
      'airport' => ['icao' => $icao, 'iata' => $me[1], 'name' => $me[2] ?: ($metar['data']['name'] ?? $icao), 'city' => $me[3], 'country' => $me[4],
                    'fromStation' => $me[5] === null ? null : $km($pt[0] ?? STATION_LAT, $pt[1] ?? STATION_LON, $me[5], $me[6])],   // km from the weather station (CFG.lat / CFG.lon) or the visitor's place
      'metar' => $metar, 'taf' => $taf, 'runways' => $metar ? ($rw[$metar['src']['icao']] ?? []) : []]);
