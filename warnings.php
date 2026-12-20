<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// warnings.php?lat=&lon= (2026-12-20): JMA's warnings for a visitor's place in Japan, already picked out for its town (lib/jmatown.php):
//   {"ok":true,"at":…,"rep":…,"town":…,"items":[{"code","status","part"}]}; {"ok":false} = the page asks Xweather instead. Per-visitor limit.
if (isset($_GET['lat']) || isset($_GET['lon'])) {
  header('Content-Type: application/json'); header('Cache-Control: no-store');
  $lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if (!is_float($lat) || !is_float($lon) || $lat < 20 || $lat > 46 || $lon < 122 || $lon > 154.5) { http_response_code(400); echo '{"ok":false,"reason":"bad request"}'; exit; }   // Japan only
  require_once __DIR__ . '/lib/jmatown.php';
  try { echo json_encode(jma_place_warnings($lat, $lon), JSON_UNESCAPED_UNICODE); } catch (Throwable $e) { echo '{"ok":false}'; }
  exit;
}
// Weather warning proxy: fetches the JMA (Japan Meteorological Agency) warning feed for Akita Prefecture and
// serves it from your own site, cached for 2 minutes. The URL is fixed here so it can't be used as an open relay.
$URL   = JMA_FEED;   // the station's prefecture feed (station_config.php)
$CACHE = __DIR__ . '/jma_warn_cache.json';
$TTL   = 120;

header('Content-Type: application/json');
header('Cache-Control: no-store');

// When JMA last really answered (the saved copy's time): the page says so when its warnings are no longer confirmed
$seen = function () use ($CACHE) { clearstatcache(); header('X-Checked-At: ' . (is_file($CACHE) ? filemtime($CACHE) : time())); };
if (is_file($CACHE) && time() - filemtime($CACHE) < $TTL) { $seen(); readfile($CACHE); exit; }

$res = @file_get_contents($URL, false, stream_context_create(['http' => [
  'timeout' => 8,
  'header'  => PWS_UA,
]]));

if ($res === false || $res === '' || json_decode($res) === null) {
  if (is_file($CACHE)) { $seen(); readfile($CACHE); exit; }   // serve the last good copy if JMA is unreachable
  http_response_code(502); echo '[]'; exit;
}
file_put_contents($CACHE, $res, LOCK_EX); header('X-Checked-At: ' . time());
echo $res;
