<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Earthquake proxy for the header chip: the same USGS search the old earthquake card used (M2.5+, within 500 km of the
// station, last 14 days, newest 5), fetched here instead of in the browser and cached for 10 minutes.
// Takes no input for the station. Visitor places (place picker) send &lat=&lon=: checked, rounded to 0.1°; USGS is asked once per
// 1° square (centre of the square, 580 km so the whole square's 500 km circles are covered, newest 30) and that list is saved in
// the pws_cache database (lib/cache.php) for 10 minutes, then trimmed to the visitor's own 500 km / newest 5 here.
// Returns small JSON: {"ok":true,"at":<unix>,"q":[{"mag","place","t"(ms),"km","depth","url"}]}  (+ "stale":true when USGS
// was unreachable and the last good copy is served), or {"ok":false} when there is nothing to show.
$LAT = STATION_LAT; $LON = STATION_LON;                         // station (station_config.php)
$CACHE = __DIR__ . '/quake_cache.json';
$TTL = 600;                                                      // 10 min: quakes are rare, and USGS asks for light use

header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');

// Great-circle distance in km (haversine) from ($a1, $o1)
$km = function ($a1, $o1, $lat, $lon) {
  $r = M_PI / 180; $a = sin(($lat - $a1) * $r / 2) ** 2 + cos($a1 * $r) * cos($lat * $r) * sin(($lon - $o1) * $r / 2) ** 2;
  return round(6371 * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
};
if (isset($_GET['lat']) || isset($_GET['lon'])) {
  $pl = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $po = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if ($pl === false || $po === false || $pl === null || $po === null || abs($pl) > 90 || abs($po) > 180) { http_response_code(400); echo '{"ok":false}'; exit; }
  $pl = round($pl, 1); $po = round($po, 1); $cl = round($pl); $co = round($po);
  require __DIR__ . '/lib/cache.php';
  $got = cache_remember("usgs:$cl,$co", 'usgs', function () use ($cl, $co) {
    $since = gmdate('Y-m-d', time() - 14 * 86400);
    $res = @file_get_contents("https://earthquake.usgs.gov/fdsnws/event/1/query?format=geojson&latitude=$cl&longitude=$co&maxradiuskm=580&minmagnitude=2.5&orderby=time&limit=30&starttime=$since",
      false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
    $j = is_string($res) ? json_decode($res, true) : null;
    return is_array($j) && isset($j['features']) ? [json_encode($j['features']), 600, 1] : null;
  }, ['ipLimit' => true]);
  if (!$got) { http_response_code(502); echo '{"ok":false}'; exit; }
  $q = [];
  foreach (json_decode($got['body'], true) ?: [] as $f) {
    $p = $f['properties'] ?? []; $c = $f['geometry']['coordinates'] ?? [];
    if (!isset($p['mag'], $p['time'], $c[0], $c[1])) continue;
    $d = $km($pl, $po, (float)$c[1], (float)$c[0]);
    if ($d > 500 || count($q) >= 5) continue;
    $q[] = ['mag' => round((float)$p['mag'], 1), 'place' => (string)($p['place'] ?? ''), 't' => (int)$p['time'], 'km' => $d,
            'depth' => isset($c[2]) ? round((float)$c[2]) : null, 'url' => (string)($p['url'] ?? '')];
  }
  echo json_encode(['ok' => true, 'at' => $got['at'], 'q' => $q] + ($got['stale'] ? ['stale' => true] : [])); exit;
}

if (is_file($CACHE) && time() - filemtime($CACHE) < $TTL) { readfile($CACHE); exit; }

$since = gmdate('Y-m-d', time() - 14 * 86400);
$url = "https://earthquake.usgs.gov/fdsnws/event/1/query?format=geojson&latitude=$LAT&longitude=$LON&maxradiuskm=500&minmagnitude=2.5&orderby=time&limit=5&starttime=$since";
$res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
$j = is_string($res) ? json_decode($res, true) : null;

if (!is_array($j) || !isset($j['features']) || !is_array($j['features'])) {
  // USGS unreachable: serve the last good copy marked stale, so the chip keeps working (just older)
  $old = is_file($CACHE) ? json_decode((string)@file_get_contents($CACHE), true) : null;
  if (is_array($old) && !empty($old['ok'])) { $old['stale'] = true; echo json_encode($old); exit; }
  http_response_code(502); echo json_encode(['ok' => false]); exit;
}

// Distance from the station, worked out once here instead of in every browser
$dist = fn($lat, $lon) => $km($LAT, $LON, $lat, $lon);
$q = [];
foreach ($j['features'] as $f) {
  $p = $f['properties'] ?? []; $c = $f['geometry']['coordinates'] ?? [];
  if (!isset($p['mag'], $p['time'], $c[0], $c[1])) continue;
  $q[] = ['mag' => round((float)$p['mag'], 1), 'place' => (string)($p['place'] ?? ''), 't' => (int)$p['time'],
          'km' => $dist((float)$c[1], (float)$c[0]), 'depth' => isset($c[2]) ? round((float)$c[2]) : null, 'url' => (string)($p['url'] ?? '')];
}
$out = json_encode(['ok' => true, 'at' => time(), 'q' => $q]);
@file_put_contents($CACHE, $out, LOCK_EX);
echo $out;
