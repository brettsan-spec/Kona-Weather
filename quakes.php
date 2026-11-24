<?php
// Earthquake proxy for the header chip: the same USGS search the old earthquake card used (M2.5+, within 500 km of the
// station, last 14 days, newest 5), fetched here instead of in the browser and cached for 10 minutes.
// Takes NO input from the visitor (every query parameter is ignored), so it can't be used as an open relay.
// Returns small JSON: {"ok":true,"at":<unix>,"q":[{"mag","place","t"(ms),"km","depth","url"}]}  (+ "stale":true when USGS
// was unreachable and the last good copy is served), or {"ok":false} when there is nothing to show.
$LAT = 40.30; $LON = 140.27;                                     // station (same as CFG.lat / CFG.lon in config.js)
$CACHE = __DIR__ . '/quake_cache.json';
$TTL = 600;                                                      // 10 min: quakes are rare, and USGS asks for light use

header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');

if (is_file($CACHE) && time() - filemtime($CACHE) < $TTL) { readfile($CACHE); exit; }

$since = gmdate('Y-m-d', time() - 14 * 86400);
$url = "https://earthquake.usgs.gov/fdsnws/event/1/query?format=geojson&latitude=$LAT&longitude=$LON&maxradiuskm=500&minmagnitude=2.5&orderby=time&limit=5&starttime=$since";
$res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: fujisato-weather-page\r\n"]]));
$j = is_string($res) ? json_decode($res, true) : null;

if (!is_array($j) || !isset($j['features']) || !is_array($j['features'])) {
  // USGS unreachable: serve the last good copy marked stale, so the chip keeps working (just older)
  $old = is_file($CACHE) ? json_decode((string)@file_get_contents($CACHE), true) : null;
  if (is_array($old) && !empty($old['ok'])) { $old['stale'] = true; echo json_encode($old); exit; }
  http_response_code(502); echo json_encode(['ok' => false]); exit;
}

// Great-circle distance from the station in km (haversine), worked out once here instead of in every browser
$dist = function ($lat, $lon) use ($LAT, $LON) {
  $r = M_PI / 180; $a = sin(($lat - $LAT) * $r / 2) ** 2 + cos($LAT * $r) * cos($lat * $r) * sin(($lon - $LON) * $r / 2) ** 2;
  return round(6371 * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
};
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
