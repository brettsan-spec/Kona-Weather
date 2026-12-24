<?php
// radar.php — pictures for the page's own radar map (owner's request 2026-12-19; replaced the embedded Windy map, whose blue dot at the
// visitor's guessed internet-address location can't be switched off). From Xweather Raster Maps; page side: widgets/radar.js.
//   ?a=r&z=6|7|8[&s=<step>][&lat=&lon=]     → the radar alone (layer radar-global: rain green…red, snow blue, mixed pink), see-through PNG
//   ?a=lin&z=6|7|8[&lat=&lon=]              → borders without names, for pages not in English: they write the names themselves (cities.php); one picture for both themes
//        s = a 10-minute step (unix time, divisible by 600) of the last 2 h; left out = the newest one
//   ?a=base|lab&z=6|7|8&t=d|l[&lat=&lon=]   → land and sea / borders and city names, kept 30 days
//   Headers: X-Map-Center "lat,lon" (a place is snapped to 0.25°, so neighbours share pictures), X-Map-Slot, X-Map-Valid (unix time the radar is for).
// Cost (tested 2026-12-19 with the owner's key): 640×256 = 3 accesses, 1280×512 = 10. One picture per 10 minutes for everybody, only while somebody
// looks: the station ≤ 432 a day per zoom level, a place 3 (+ 6 once a month for its background), its 2-hour animation 36 more, only on Play.
// RM_CAP keeps enough of the day's allowance for forecast and warnings: when it is reached the page shows the Windy map instead.
// Fixed layers, sizes and zooms only (never free input), key kept here, saved copies in the shared cache (lib/cache.php) as base64.
require_once __DIR__ . '/lib/station.php';
require_once __DIR__ . '/lib/secrets.php';
$fail = function ($code, $why) { http_response_code($code); header('Content-Type: application/json'); header('Cache-Control: no-store'); echo json_encode(['ok' => false, 'reason' => $why]); exit; };
$cfgFile = __DIR__ . '/xweather_config.php';
$cfg = secrets_apply('xweather', is_file($cfgFile) ? (array)(require $cfgFile) : []);
$id = $cfg['client_id'] ?? ''; $secret = $cfg['client_secret'] ?? '';
if ($id === '' || $secret === '' || strpos($id . $secret, 'PASTE') !== false) $fail(500, 'keys not set');

const RM_STEP = 600, RM_DELAY = 180, RM_BACK = 12;                  // a picture every 10 min, asked for 3 min after its time (it is there by then), 2 hours back
const RM_CAP = ['home' => .86, 'place' => .6, 'loop' => .52];      // no new radar pictures once the day's Xweather count reaches this share of today's allowance
                                                                   // (4,300 / 3,000 / 2,600 of a 5,000-a-day key; loop = a place's animation; lib/xwplan.php)
$a = $_GET['a'] ?? ''; $z = $_GET['z'] ?? '7'; $t = ($_GET['t'] ?? 'd') === 'l' ? 'l' : 'd';
if (!in_array($a, ['r', 'base', 'lab', 'lin'], true) || !in_array($z, ['6', '7', '8'], true)) $fail(400, 'bad request');
$z = (int)$z;
$home = !isset($_GET['lat']) && !isset($_GET['lon']);
if ($home) { $la = round(STATION_LAT, 2); $lo = round(STATION_LON, 2); }
else {
  $la = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lo = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if ($la === false || $lo === false || $la === null || $lo === null || abs($la) > 80 || abs($lo) > 180) $fail(400, 'bad request');
  $la = round($la * 4) / 4; $lo = round($lo * 4) / 4;               // 0.25° (~25 km): the exact place is never sent
}
$c = sprintf('%.2f,%.2f', $la, $lo);
$past = isset($_GET['s']); $new = intdiv(time() - RM_DELAY, RM_STEP) * RM_STEP; $slot = $new;
if ($a === 'r' && $past) {
  $slot = filter_var($_GET['s'], FILTER_VALIDATE_INT);
  if ($slot === false || $slot % RM_STEP || $slot > $new || $slot < $new - (RM_BACK + 2) * RM_STEP) $fail(400, 'bad request');
}

require_once __DIR__ . '/lib/cache.php';
if (!cache_db() && !cache_file('probe')) $fail(500, 'no cache');
if ($a === 'r') [$layer, $when, $size, $zz, $ttl] = ['radar-global', gmdate('YmdHis', $slot), '640x256', $z, 3 * 3600];
elseif ($a === 'base') [$layer, $when, $size, $zz, $ttl] = [$t === 'l' ? 'flat' : 'flat-dk', 'current', $home ? '1280x512' : '640x256', $home ? $z + 1 : $z, 30 * 86400];   // the station's coastline twice as sharp (10 accesses a month)
elseif ($a === 'lin') [$layer, $when, $size, $zz, $ttl] = ['states-outlines', 'current', '640x256', $z, 30 * 86400];
else [$layer, $when, $size, $zz, $ttl] = [$t === 'l' ? 'admin-cities' : 'admin-cities-dk', 'current', '640x256', $z, 30 * 86400];
$key = fn(int $s) => "xwrm:$layer:$size:$zz:$c" . ($a === 'r' ? ":$s" : '');
$url = 'https://maps.api.xweather.com/' . rawurlencode($id) . '_' . rawurlencode($secret) . "/$layer/$size/$c,$zz/$when.png";
$got = cache_remember($key($slot), 'xweather', function () use ($url, $ttl) {
  $png = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 12, 'ignore_errors' => true, 'header' => 'User-Agent: ' . PWS_UA_NAME . "\r\n"]]));
  $h = $http_response_header ?? []; $cost = cache_note_xweather($h); $valid = null; $code = 0;
  foreach ($h as $x) { if (preg_match('#^HTTP/\S+\s+(\d+)#', $x, $m)) $code = (int)$m[1]; if (preg_match('/^x-aeris-valid-date:\s*(.+)$/i', $x, $m)) $valid = strtotime(trim($m[1])) ?: null; }
  if ($code !== 200 || !is_string($png) || substr($png, 0, 4) !== "\x89PNG") return null;
  return [json_encode(['v' => $valid, 'png' => base64_encode($png)]), $ttl, $cost];
}, ['home' => $home, 'ipLimit' => !$home, 'cap' => RM_CAP[$home ? 'home' : ($a === 'r' && $past ? 'loop' : 'place')]]);
for ($i = 1; !$got && $a === 'r' && !$past && $i <= 3; $i++)        // the newest can't be had: one of the last half hour that is saved already
  if ($r = cache_get($key($new - $i * RM_STEP))) { $got = ['body' => (string)$r['body']]; $slot = $new - $i * RM_STEP; }
$j = $got ? json_decode($got['body'], true) : null;
if (!is_array($j) || empty($j['png'])) $fail(503, 'unavailable');
header('Content-Type: image/png');
header('Cache-Control: ' . ($a !== 'r' ? 'public, max-age=604800' : ($past ? 'public, max-age=7200' : 'no-cache')));   // a past step never changes; "the newest" has no step in its address
header("X-Map-Center: $c");
if ($a === 'r') { header("X-Map-Slot: $slot"); header('X-Map-Valid: ' . (int)($j['v'] ?: $slot)); }
echo base64_decode($j['png']);
