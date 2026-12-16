<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Proxy for the free, key-less outside data the page used to fetch straight from the browser (owner's rule: the browser never
// calls an outside API). Three FIXED requests for the station spot; the visitor can only pick which one (?a=aq|hourly|kp), so it
// can't be used as an open relay. Upstream JSON is passed through unchanged (only checked that it parses), so the widgets read
// the same shapes as before. Saved in the pws_cache database (lib/cache.php; files in xw_cache/ if it's unreachable); stale copy on failure.
//   a=aq     Open-Meteo air quality: current PM2.5 + dust, drives the Haze/Dust sky looks (hero-sky.js)   cache 30 min
//   a=hourly Open-Meteo hourly forecast, the fallback when Xweather's hourly fails (forecast.js)            cache 30 min
//   a=kp     NOAA SWPC planetary K-index, for the aurora chip (astronomy.js)                                cache 15 min
$LAT = STATION_LAT; $LON = STATION_LON;                         // station (station_config.php)
$REQ = [
  'aq'     => ["https://air-quality-api.open-meteo.com/v1/air-quality?latitude=$LAT&longitude=$LON&current=pm2_5,dust", 1800],
  'hourly' => ["https://api.open-meteo.com/v1/forecast?latitude=$LAT&longitude=$LON&hourly=temperature_2m,precipitation_probability,precipitation,weather_code,wind_speed_10m,wind_gusts_10m,wind_direction_10m&temperature_unit=fahrenheit&wind_speed_unit=mph&precipitation_unit=inch&timezone=Asia%2FTokyo&forecast_days=4", 1800],
  'kp'     => ['https://services.swpc.noaa.gov/products/noaa-planetary-k-index.json', 900],
];

header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');

$a = isset($_GET['a']) && is_string($_GET['a']) ? $_GET['a'] : '';
if (!isset($REQ[$a])) { http_response_code(400); echo '{"ok":false}'; exit; }
[$url, $ttl] = $REQ[$a];
require __DIR__ . '/lib/cache.php';
$got = cache_remember("ext:$a" . ($a === 'kp' ? '' : ':' . STATION_PLACE), $a === 'kp' ? 'noaa' : 'openmeteo', function () use ($url, $ttl) {
  $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
  return is_string($res) && is_array(json_decode($res, true)) ? [$res, $ttl] : null;
}, ['home' => true]);
if (!$got) { http_response_code(502); echo '{"ok":false}'; exit; }
echo $got['body'];   // when the service is down this is the last good copy (older, but the widgets keep working)
