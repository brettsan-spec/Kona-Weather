<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Xweather proxy for the dashboard: fixed requests only, credentials stay on the server (xweather_config.php), results cached.
//   ?a=aq          current air quality at the station                (1 access x5, cached 60 min)
//   ?a=lightning   lightning within 50 km in the last 5 min: closest strike + how many (up to 1000; standard access, cost x10, cached 4 min).
//                  At the station every strike is also saved (lib/lightning.php) and the answer adds 'tally' (last hour / today).
//   ?a=lttally     the station's saved lightning totals only (database, no Xweather call; nothing for visitor places)
//   ?a=ltday       today's saved strikes for the strike map popup + the totals (database, no Xweather call; station only)
//   ?a=ltrange&from=YYYY-MM-DD&to=YYYY-MM-DD   a past period for the strike map (lib/lightning.php lt_range; at most 366 days; station only)
//   ?a=ltbest      the day with the most strikes ever, total and first day (Records panel row; station only)
//   ?a=ltmap       the map background: coast, state/prefecture lines, towns (lightning_data/map.json, built once by tools/build_lightning_map.php)
//   ?a=nowcast     minute-by-minute rain for the next 60 minutes     (1 access per hour of data, cached 9 min)
//   ?a=alerts      official weather alerts in force at a visitor place (&lat=&lon=), or at the station when it is outside Japan
//                  (no lat/lon: the fixed station place; a station in Japan uses JMA via warnings.php instead).
//                  1 access, cached 10 min. Sources per Xweather: NWS, Environment Canada, MeteoAlarm, UK Met Office, JMA, BoM and others;
//                  countries without a feed answer the same as "no alerts", so the page only asks for countries it knows are covered.
//   ?a=roads       road surface forecast, next 24 h (roadweather/conditions, cost x5, cached 30 min)  -- TEST ACTION, not used by the page yet
// Visitor places (place picker): ?a=lightning|nowcast&lat=&lon=, checked and rounded to 0.1° (~10 km), own saved copy, counted
// against the visitors' share of the Xweather allowance, limited per visitor. Air quality for places comes from Open-Meteo
// (wx.php?a=aq, free) and roads stay a station-only test, so those two refuse a place.
// Returns small JSON: {"ok":true,...} or {"ok":false,"reason":"..."}. Nothing from the upstream URL (keys) is ever echoed.
$cfgFile = __DIR__ . '/xweather_config.php';
header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');
$out = function ($arr, $code = 200) { http_response_code($code); echo json_encode($arr); exit; };
require_once __DIR__ . '/lib/secrets.php';                                   // keys set in the admin area win over the file
$cfg = secrets_apply('xweather', is_file($cfgFile) ? (array)(require $cfgFile) : []);
$id = $cfg['client_id'] ?? ''; $secret = $cfg['client_secret'] ?? '';
if ($id === '' || $secret === '' || strpos($id . $secret, 'PASTE') !== false) $out(['ok' => false, 'reason' => 'keys not set'], 500);
$place = $cfg['place'] ?? STATION_PLACE;             // station_config.php unless xweather_config.php sets one; fixed here so the proxy can't be used as an open relay
$base  = rtrim($cfg['base'] ?? 'https://data.api.xweather.com', '/');
$a = $_GET['a'] ?? '';
$roadPlace = $cfg['roadPlace'] ?? '40.20118,140.14220';   // the road to follow (the station itself is not near a mapped road); xweather_config.php can override it with a 'roadPlace' => 'lat,lon' line
if (!in_array($a, ['aq', 'lightning', 'nowcast', 'roads', 'alerts', 'lttally', 'ltday', 'ltrange', 'ltbest', 'ltmap'], true)) $out(['ok' => false, 'reason' => 'bad request'], 400);
$home = !isset($_GET['lat']) && !isset($_GET['lon']);
if ($a === 'lttally' || $a === 'ltday') {                // read-only totals / today's strikes from our own database: no outside call, station only
  if (!$home) $out(['ok' => false, 'reason' => 'bad request'], 400);
  require_once __DIR__ . '/lib/cache.php'; require_once __DIR__ . '/lib/lightning.php';
  $t = lt_tally(); if (!$t) $out(['ok' => false, 'reason' => 'no log']);
  if ($a === 'ltday') { $d = lt_day(); if ($d === null) $out(['ok' => false, 'reason' => 'no log']); $t['s'] = $d; }
  $out(['ok' => true] + $t);
}
if ($a === 'ltrange' || $a === 'ltbest' || $a === 'ltmap') {   // lightning history (2026-12-05): our own database and files only, station only
  if (!$home) $out(['ok' => false, 'reason' => 'bad request'], 400);
  if ($a === 'ltmap') {
    $f = __DIR__ . '/lightning_data/map.json'; if (!is_file($f)) $out(['ok' => false, 'reason' => 'no map']);
    header('Cache-Control: public, max-age=86400'); echo '{"ok":true,"map":' . file_get_contents($f) . '}'; exit;
  }
  require_once __DIR__ . '/lib/cache.php'; require_once __DIR__ . '/lib/lightning.php';
  if ($a === 'ltbest') { $b = lt_best(); if (!$b) $out(['ok' => false, 'reason' => 'no log']); header('Cache-Control: public, max-age=300'); $out(['ok' => true] + $b); }
  $d = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int)substr($v, 5, 2), (int)substr($v, 8, 2), (int)substr($v, 0, 4)) ? $v : null;
  $from = $d($_GET['from'] ?? null); $to = $d($_GET['to'] ?? null);
  if (!$from || !$to || $from > $to || (strtotime($to) - strtotime($from)) / 86400 > 366) $out(['ok' => false, 'reason' => 'bad request'], 400);
  // past periods never change: kept a day; a period that includes today, 1 minute (the same saved copy for everyone)
  [, $end] = lt_day_bounds($to); $k = "lt:r:$from:$to"; $c = cache_get($k);
  if ($c && $c['expires_at'] > time()) { header('Cache-Control: public, max-age=60'); echo $c['body']; exit; }
  $r = lt_range($from, $to); if (!$r) $out(['ok' => false, 'reason' => 'no log']);
  $body = json_encode(['ok' => true] + $r); cache_put($k, 'local', $body, $end < time() - 600 ? 86400 : 60);
  echo $body; exit;
}
if (!$home) {
  $lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if (!in_array($a, ['lightning', 'nowcast', 'alerts'], true) || $lat === false || $lon === false || $lat === null || $lon === null || abs($lat) > 90 || abs($lon) > 180)
    $out(['ok' => false, 'reason' => 'bad request'], 400);
  // 0.1° (~10 km) is fine for rain and lightning; alerts are issued per town, and a 10 km shift can land in the next town or the
  // sea (Tokyo 35.68,139.76 → 35.7,139.8 lost its advisory), so alerts keep 0.01° (~1 km: what the page sends anyway)
  $place = $a === 'alerts' ? sprintf('%.2f,%.2f', round($lat, 2), round($lon, 2)) : sprintf('%.1f,%.1f', round($lat, 1), round($lon, 1));
}

// Saved copies live in the pws_cache database (lib/cache.php); without it we need the xw_cache/ folder, and with neither we refuse
// to call the API (every visit would cost accesses).
require_once __DIR__ . '/lib/cache.php'; require_once __DIR__ . '/lib/lightning.php';
if (!cache_db() && !cache_file('probe')) $out(['ok' => false, 'reason' => 'no cache: database and xw_cache folder both unavailable'], 500);
$key = "xw:$a:" . ($a === 'roads' ? $roadPlace : $place);   // one saved copy per action and place (changing the road never serves the old answer)
$q = '&client_id=' . rawurlencode($id) . '&client_secret=' . rawurlencode($secret);
$url = $a === 'alerts' ? "$base/alerts/$place?limit=10$q"
     : ($a === 'aq' ? "$base/airquality/$place?format=json$q"
     : ($a === 'nowcast' ? "$base/conditions/$place?filter=minutelyprecip$q"
     : ($a === 'roads' ? "$base/roadweather/conditions/$roadPlace?$q" : "$base/lightning/closest?p=" . rawurlencode($place) . "&radius=50km&limit=1000$q")));   // 1000 = the most one standard query returns; same cost as 1
$got = cache_remember($key, 'xweather', function () use ($url, $a, $home) {
  $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]));
  $cost = cache_note_xweather($http_response_header ?? []);
  $j = is_string($res) ? json_decode($res, true) : null;
  if (!is_array($j)) return null;                                  // unreachable: serve the last copy (marked stale) if there is one
  [$arr, $ttl] = xw_reduce($a, $j);
  if ($a === 'lightning' && $home && $arr['ok']) {                 // station: log the strikes (and this check), then add the totals
    $r = $j['response'] ?? []; lt_record(is_array($r) && !isset($r['id']) ? $r : [$r], defined('LT_SRC') ? LT_SRC : 'web');   // LT_SRC 'nas' = tools/lightning_watch.php
    if ($t = lt_tally()) $arr['tally'] = $t;
  }
  return [json_encode($arr), $ttl, $cost];
}, ['home' => $home, 'ipLimit' => !$home, 'failBody' => '{"ok":false,"reason":"unavailable"}']);
if (!$got) $out(['ok' => false, 'reason' => 'unavailable']);
if ($got['stale']) { $j = json_decode($got['body'], true); $j['stale'] = true; echo json_encode($j); exit; }
echo $got['body']; exit;

// Turns Xweather's answer into the small JSON the page reads, plus how long to keep it (errors are kept briefly).
function xw_reduce(string $a, array $j): array {
$err = $j['error'] ?? null; $code = is_array($err) ? (string)($err['code'] ?? '') : '';
$r = $j['response'] ?? [];
if (empty($j['success']) && $code !== 'warn_no_data') {
  $denied = (bool)preg_match('/access|auth|premium|subscri|forbid|invalid_(client|access)|not_allowed|unauthor/i', $code . ' ' . (is_array($err) ? (string)($err['description'] ?? '') : ''));
  // 'detail' is Xweather's own error code and text (never contains the keys); it makes a wrong request easy to diagnose.
  $detail = trim($code . ': ' . (is_array($err) ? (string)($err['description'] ?? '') : ''), ': ');
  return [['ok' => false, 'reason' => $denied ? 'denied' : 'error', 'detail' => substr($detail, 0, 200)], $denied ? 3600 : 120];
}
if (isset($r['periods']) || isset($r['loc'])) $r = [$r];   // a single object instead of a list

if ($a === 'alerts') {
  // Only what the warnings strip shows. sev = severity from the type suffix (global: EX/SV/MD/MN; US/Canada: W warning, A watch,
  // Y advisory, S statement). local = the alert's own-language title (e.g. 藤里町に雷注意報) when that isn't English.
  $items = [];
  foreach ($r as $x) {
    $d = $x['details'] ?? []; $t = $x['timestamps'] ?? []; $type = (string)($d['type'] ?? '');
    $loc = null; $enBody = '';
    foreach (($x['localLanguages'] ?? []) as $l) {
      if (($l['language'] ?? '') === 'en') $enBody = (string)($l['body'] ?? '');
      elseif (!$loc && !empty($l['name'])) $loc = ['lang' => (string)$l['language'], 'name' => mb_substr((string)$l['name'], 0, 120)];
    }
    $body = trim((string)($d['body'] ?? '')) ?: trim($enBody);
    $items[] = ['type' => $type, 'sev' => preg_match('/\.([A-Z]{1,2})$/', $type, $m) ? $m[1] : '', 'name' => mb_substr((string)($d['name'] ?? 'Weather alert'), 0, 120),
      'color' => preg_match('/^[0-9A-Fa-f]{6}$/', (string)($d['color'] ?? '')) ? strtoupper($d['color']) : '', 'emergency' => !empty($d['emergency']),
      'prio' => (float)($d['priority'] ?? 999), 'cat' => (string)($d['cat'] ?? ''), 'issued' => $t['issuedISO'] ?? null, 'begins' => $t['beginsISO'] ?? null,
      'expires' => $t['expiresISO'] ?? null, 'body' => mb_substr(preg_replace('/\s+/u', ' ', $body), 0, 900), 'local' => $loc, 'src' => (string)($x['dataSource'] ?? '')];
  }
  usort($items, fn($p, $q) => $p['prio'] <=> $q['prio']);
  return [['ok' => true, 'at' => time(), 'items' => $items], 600];
}

if ($a === 'aq') {
  $p = $r[0]['periods'][0] ?? null;
  if (!$p) return [['ok' => false, 'reason' => 'no data'], 300];
  $pol = []; foreach (($p['pollutants'] ?? []) as $x) $pol[$x['type'] ?? ''] = $x;
  return [['ok' => true, 'at' => $p['dateTimeISO'] ?? null, 'aqi' => $p['aqi'] ?? null, 'category' => $p['category'] ?? '', 'color' => $p['color'] ?? '',
          'dominant' => $p['dominant'] ?? '', 'pm25' => $pol['pm2.5']['valueUGM3'] ?? null, 'pm10' => $pol['pm10']['valueUGM3'] ?? null, 'o3' => $pol['o3']['valuePPB'] ?? null], 3600];
}
if ($a === 'nowcast') {
  // Summarise the first rain event in the next hour with absolute times (the page turns them into "in 25 min"), so a cached answer stays correct.
  $per = $r[0]['periods'] ?? [];
  if (!$per) return [['ok' => false, 'reason' => 'no data'], 300];
  $start = null; $stop = null; $tot = 0; $peak = 0; $snow = 0; $horizon = null;
  foreach ($per as $x) {
    $ts = $x['timestamp'] ?? null; if ($ts === null) continue;
    $horizon = $ts; $rate = (float)($x['precipRateMM'] ?? 0);
    $tot += (float)($x['precipMM'] ?? 0); $snow += (float)($x['snowCM'] ?? 0); if ($rate > $peak) $peak = $rate;
    $wet = $rate >= 0.3;                                   // 0.3 mm/h and up counts as rain (drizzle included; traces below that are ignored)
    if ($wet && $start === null) $start = $ts;
    if (!$wet && $start !== null && $stop === null) $stop = $ts;
  }
  return [['ok' => true, 'at' => time(), 'start' => $start, 'end' => $stop, 'horizon' => $horizon, 'totalMm' => round($tot, 2), 'peakMmh' => round($peak, 1), 'snow' => $snow > 0.05], 540];
}
if ($a === 'roads') {
  // Compact road forecast for the nearest road the model has: one row per period, plus the worst state and the first slippery period.
  $per = $r[0]['periods'] ?? [];
  if (!$per) return [['ok' => false, 'reason' => 'no data', 'detail' => 'no road forecast returned for this location'], 900];
  $rank = ['DRY' => 0, 'MOIST' => 1, 'WET' => 2, 'SLUSH' => 3, 'SNOW' => 4, 'ICE' => 5];
  $rows = []; $worst = null; $first = null; $minT = null;
  foreach ($per as $x) {
    $c = strtoupper((string)($x['roadSurface']['condition'] ?? '')); $t = $x['roadSurface']['tempC'] ?? null; $ts = $x['timestamp'] ?? null;
    $rows[] = [$ts, $c, $t, $x['summary'] ?? null];
    if ($c !== '' && ($worst === null || ($rank[$c] ?? 0) > ($rank[$worst] ?? 0))) $worst = $c;
    if ($first === null && in_array($c, ['SLUSH', 'SNOW', 'ICE'], true)) $first = ['ts' => $ts, 'condition' => $c];
    if ($t !== null && ($minT === null || $t < $minT)) $minT = $t;
  }
  $loc = $r[0]['road'] ?? ($r[0]['roadName'] ?? null);
  return [['ok' => true, 'at' => time(), 'road' => is_string($loc) ? $loc : null, 'worst' => $worst, 'slippery' => $first, 'minTempC' => $minT, 'periods' => array_slice($rows, 0, 30)], 1800];
}
// lightning: no strikes in the last 5 minutes is a normal answer ("warn_no_data" or an empty list)
$s = $r[0] ?? null;
if (!$s) return [['ok' => true, 'count' => 0, 'radiusKm' => 50], 240];
// count = every strike in those 5 minutes (closest first; 1000 is the most one answer holds, then 'more' is set), cg = cloud-to-ground ones
return [['ok' => true, 'count' => count($r), 'more' => count($r) >= 1000, 'cg' => count(array_filter($r, fn($x) => strtolower((string)($x['ob']['pulse']['type'] ?? '')) === 'cg')),
  'radiusKm' => 50, 'nearest' => [
  'km' => $s['relativeTo']['distanceKM'] ?? null, 'mi' => $s['relativeTo']['distanceMI'] ?? null, 'dir' => $s['relativeTo']['bearingENG'] ?? '',
  'age' => $s['ob']['age'] ?? null, 'type' => $s['ob']['pulse']['type'] ?? '']], 240];
}
