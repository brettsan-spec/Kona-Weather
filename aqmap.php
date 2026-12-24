<?php
// aqmap.php — map pictures for the air-quality popup (owner's request 2026-12-06), from Xweather Raster Maps.
//   ?l=aq|base|lab|lin&t=d|l[&lat=&lon=]  → a 512×512 PNG centred on the station (or the visitor's place, snapped to 0.25°), zoom 8 ≈ 240 km across
//     aq   = air-quality-index-categories (US AQI colours; Xweather's model, a new hour each hour) kept 3 h
//     base = flat / flat-dk land and sea, lab = admin-cities / admin-cities-dk borders + city names (never change): kept 30 days
//     lin  = borders only, for pages not in English: they write the town names themselves (cities.php)
//   Headers: X-Map-Center "lat,lon", X-Map-Zoom, X-Map-Valid (unix time the air-quality picture is for; aq only).
// Cost (tested 2026-12-06 with the owner's key): one picture = 4 map tiles = 4 accesses (x-cost-tokens 4), out of the same daily allowance (lib/xwplan.php).
// So the station costs at most 8 a day for air quality (3-hour copies, only when someone opens the map) + 16 a month for the background.
// MapsGL was rejected: 150 accesses per 5-minute session and the secret key would have to be in the page.
// Fixed layers and sizes only (never from the visitor), key kept here, saved copies in the shared cache (lib/cache.php) as base64.
require_once __DIR__ . '/lib/station.php';
require_once __DIR__ . '/lib/secrets.php';
$fail = function ($code, $why) { http_response_code($code); header('Content-Type: application/json'); header('Cache-Control: no-store'); echo json_encode(['ok' => false, 'reason' => $why]); exit; };
$cfgFile = __DIR__ . '/xweather_config.php';
$cfg = secrets_apply('xweather', is_file($cfgFile) ? (array)(require $cfgFile) : []);
$id = $cfg['client_id'] ?? ''; $secret = $cfg['client_secret'] ?? '';
if ($id === '' || $secret === '' || strpos($id . $secret, 'PASTE') !== false) $fail(500, 'keys not set');

const AQM_ZOOM = 8, AQM_SIZE = '512x512';
$l = $_GET['l'] ?? ''; $t = ($_GET['t'] ?? 'd') === 'l' ? 'l' : 'd';
$layer = ['aq' => 'air-quality-index-categories', 'base' => $t === 'l' ? 'flat' : 'flat-dk', 'lab' => $t === 'l' ? 'admin-cities' : 'admin-cities-dk', 'lin' => 'states-outlines'][$l] ?? null;
if (!$layer) $fail(400, 'bad request');
$home = !isset($_GET['lat']) && !isset($_GET['lon']);
if ($home) { $la = round(STATION_LAT, 2); $lo = round(STATION_LON, 2); }
else {
  $la = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lo = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if ($la === false || $lo === false || $la === null || $lo === null || abs($la) > 85 || abs($lo) > 180) $fail(400, 'bad request');
  $la = round($la * 4) / 4; $lo = round($lo * 4) / 4;   // 0.25° (~25 km): neighbours share one picture, and the exact place is never sent
}
$c = sprintf('%.2f,%.2f', $la, $lo);

require_once __DIR__ . '/lib/cache.php';
if (!cache_db() && !cache_file('probe')) $fail(500, 'no cache');
$ttl = $l === 'aq' ? 3 * 3600 : 30 * 86400;
$url = 'https://maps.api.xweather.com/' . rawurlencode($id) . '_' . rawurlencode($secret) . "/$layer/" . AQM_SIZE . "/$c," . AQM_ZOOM . '/current.png';
$got = cache_remember("xwmap:$layer:" . AQM_ZOOM . ":$c", 'xweather', function () use ($url, $ttl) {
  $png = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 12, 'ignore_errors' => true, 'header' => 'User-Agent: ' . PWS_UA_NAME . "\r\n"]]));
  $h = $http_response_header ?? []; $cost = cache_note_xweather($h); $valid = null; $code = 0;
  foreach ($h as $x) { if (preg_match('#^HTTP/\S+\s+(\d+)#', $x, $m)) $code = (int)$m[1]; if (preg_match('/^x-aeris-valid-date:\s*(.+)$/i', $x, $m)) $valid = strtotime(trim($m[1])) ?: null; }
  if ($code !== 200 || !is_string($png) || substr($png, 0, 4) !== "\x89PNG") return null;   // an error page or no answer: keep the last picture
  return [json_encode(['v' => $valid, 'png' => base64_encode($png)]), $ttl, $cost];
}, ['home' => $home, 'ipLimit' => !$home]);
$j = $got ? json_decode($got['body'], true) : null;
if (!is_array($j) || empty($j['png'])) $fail(503, 'unavailable');
header('Content-Type: image/png');
header('Cache-Control: public, max-age=' . ($l === 'aq' ? 1800 : 86400 * 7));
header("X-Map-Center: $c"); header('X-Map-Zoom: ' . AQM_ZOOM);
if ($l === 'aq' && !empty($j['v'])) header('X-Map-Valid: ' . (int)$j['v']);
header('Access-Control-Expose-Headers: X-Map-Center, X-Map-Zoom, X-Map-Valid');
echo base64_decode($j['png']);
