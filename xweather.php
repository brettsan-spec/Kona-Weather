<?php
// Xweather proxy for the dashboard: fixed requests only, credentials stay on the server (xweather_config.php), results cached.
//   ?a=aq          current air quality at the station                (1 access x5, cached 60 min)
//   ?a=lightning   closest lightning strike within 50 km, last 5 min  (standard access, cost x10, cached 4 min)
//   ?a=nowcast     minute-by-minute rain for the next 60 minutes     (1 access per hour of data, cached 9 min)
//   ?a=roads       road surface forecast, next 24 h (roadweather/conditions, cost x5, cached 30 min)  -- TEST ACTION, not used by the page yet
// Returns small JSON: {"ok":true,...} or {"ok":false,"reason":"..."}. Nothing from the upstream URL (keys) is ever echoed.
$cfgFile = __DIR__ . '/xweather_config.php';
header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');
$out = function ($arr, $code = 200) { http_response_code($code); echo json_encode($arr); exit; };
if (!is_file($cfgFile)) $out(['ok' => false, 'reason' => 'xweather_config.php missing'], 500);
$cfg = require $cfgFile;
$id = $cfg['client_id'] ?? ''; $secret = $cfg['client_secret'] ?? '';
if ($id === '' || $secret === '' || strpos($id . $secret, 'PASTE') !== false) $out(['ok' => false, 'reason' => 'keys not set'], 500);
$place = $cfg['place'] ?? '40.30,140.27';             // fixed here so the proxy can't be used as an open relay
$base  = rtrim($cfg['base'] ?? 'https://data.api.xweather.com', '/');
$a = $_GET['a'] ?? '';
$roadPlace = $cfg['roadPlace'] ?? '40.20118,140.14220';   // the road to follow (the station itself is not near a mapped road); xweather_config.php can override it with a 'roadPlace' => 'lat,lon' line
if (!in_array($a, ['aq', 'lightning', 'nowcast', 'roads'], true)) $out(['ok' => false, 'reason' => 'bad request'], 400);

// Cache folder must exist and be writable by the web user; without it we refuse to call the API (every visit would cost accesses).
$dir = __DIR__ . '/xw_cache';
if (!is_dir($dir) || !is_writable($dir)) $out(['ok' => false, 'reason' => 'xw_cache folder missing or not writable'], 500);
$cache = "$dir/$a" . ($a === 'roads' ? '_' . substr(md5($roadPlace), 0, 8) : '') . ".json";   // roads: one cache file per location, so changing the road never serves the old answer
if (is_file($cache)) { $c = json_decode((string)@file_get_contents($cache), true); if (is_array($c) && ($c['_exp'] ?? 0) > time()) { unset($c['_exp']); echo json_encode($c); exit; } }

$store = function ($arr, $ttl) use ($cache) { $arr['_exp'] = time() + $ttl; @file_put_contents($cache, json_encode($arr), LOCK_EX); unset($arr['_exp']); echo json_encode($arr); exit; };
$q = '&client_id=' . rawurlencode($id) . '&client_secret=' . rawurlencode($secret);
$url = $a === 'aq' ? "$base/airquality/$place?format=json$q"
     : ($a === 'nowcast' ? "$base/conditions/$place?filter=minutelyprecip$q"
     : ($a === 'roads' ? "$base/roadweather/conditions/$roadPlace?$q" : "$base/lightning/closest?p=" . rawurlencode($place) . "&radius=50km&limit=1$q"));
$res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]));
$j = is_string($res) ? json_decode($res, true) : null;
if (!is_array($j)) $store(['ok' => false, 'reason' => 'unavailable'], 120);

$err = $j['error'] ?? null; $code = is_array($err) ? (string)($err['code'] ?? '') : '';
$r = $j['response'] ?? [];
if (empty($j['success']) && $code !== 'warn_no_data') {
  $denied = (bool)preg_match('/access|auth|premium|subscri|forbid|invalid_(client|access)|not_allowed|unauthor/i', $code . ' ' . (is_array($err) ? (string)($err['description'] ?? '') : ''));
  // 'detail' is Xweather's own error code and text (never contains the keys); it makes a wrong request easy to diagnose.
  $detail = trim($code . ': ' . (is_array($err) ? (string)($err['description'] ?? '') : ''), ': ');
  $store(['ok' => false, 'reason' => $denied ? 'denied' : 'error', 'detail' => substr($detail, 0, 200)], $denied ? 3600 : 120);
}
if (isset($r['periods']) || isset($r['loc'])) $r = [$r];   // a single object instead of a list

if ($a === 'aq') {
  $p = $r[0]['periods'][0] ?? null;
  if (!$p) $store(['ok' => false, 'reason' => 'no data'], 300);
  $pol = []; foreach (($p['pollutants'] ?? []) as $x) $pol[$x['type'] ?? ''] = $x;
  $store(['ok' => true, 'at' => $p['dateTimeISO'] ?? null, 'aqi' => $p['aqi'] ?? null, 'category' => $p['category'] ?? '', 'color' => $p['color'] ?? '',
          'dominant' => $p['dominant'] ?? '', 'pm25' => $pol['pm2.5']['valueUGM3'] ?? null, 'pm10' => $pol['pm10']['valueUGM3'] ?? null, 'o3' => $pol['o3']['valuePPB'] ?? null], 3600);
}
if ($a === 'nowcast') {
  // Summarise the first rain event in the next hour with absolute times (the page turns them into "in 25 min"), so a cached answer stays correct.
  $per = $r[0]['periods'] ?? [];
  if (!$per) $store(['ok' => false, 'reason' => 'no data'], 300);
  $start = null; $stop = null; $tot = 0; $peak = 0; $snow = 0; $horizon = null;
  foreach ($per as $x) {
    $ts = $x['timestamp'] ?? null; if ($ts === null) continue;
    $horizon = $ts; $rate = (float)($x['precipRateMM'] ?? 0);
    $tot += (float)($x['precipMM'] ?? 0); $snow += (float)($x['snowCM'] ?? 0); if ($rate > $peak) $peak = $rate;
    $wet = $rate >= 0.3;                                   // 0.3 mm/h and up counts as rain (drizzle included; traces below that are ignored)
    if ($wet && $start === null) $start = $ts;
    if (!$wet && $start !== null && $stop === null) $stop = $ts;
  }
  $store(['ok' => true, 'at' => time(), 'start' => $start, 'end' => $stop, 'horizon' => $horizon, 'totalMm' => round($tot, 2), 'peakMmh' => round($peak, 1), 'snow' => $snow > 0.05], 540);
}
if ($a === 'roads') {
  // Compact road forecast for the nearest road the model has: one row per period, plus the worst state and the first slippery period.
  $per = $r[0]['periods'] ?? [];
  if (!$per) $store(['ok' => false, 'reason' => 'no data', 'detail' => 'no road forecast returned for this location'], 900);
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
  $store(['ok' => true, 'at' => time(), 'road' => is_string($loc) ? $loc : null, 'worst' => $worst, 'slippery' => $first, 'minTempC' => $minT, 'periods' => array_slice($rows, 0, 30)], 1800);
}
// lightning: no strikes in the last 5 minutes is a normal answer ("warn_no_data" or an empty list)
$s = $r[0] ?? null;
if (!$s) $store(['ok' => true, 'count' => 0, 'radiusKm' => 50], 240);
$store(['ok' => true, 'count' => count($r), 'radiusKm' => 50, 'nearest' => [
  'km' => $s['relativeTo']['distanceKM'] ?? null, 'mi' => $s['relativeTo']['distanceMI'] ?? null, 'dir' => $s['relativeTo']['bearingENG'] ?? '',
  'age' => $s['ob']['age'] ?? null, 'type' => $s['ob']['pulse']['type'] ?? '']], 240);
