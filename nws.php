<?php
// nws.php — official US warnings for the page (widgets/hero-warnings.js), from the National Weather Service through lib/nws.php.
//   (no input)      the station, when it is in the USA or a US territory
//   ?lat=&lon=      a visitor place there (0.01°: warnings follow the storm's outline); per-visitor limit
// Saved for just under a minute and shared by everyone looking at the same place. Answer: {"ok":true,"at":…,"items":[…]} (see lib/nws.php);
// 'at' is when the NWS last really answered, so the page can say when a warning is no longer confirmed. {"ok":false} = couldn't be read.
require_once __DIR__ . '/lib/nws.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
$home = !isset($_GET['lat']) && !isset($_GET['lon']); $lat = STATION_LAT; $lon = STATION_LON;
if (!$home) {
  $lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if (!is_float($lat) || !is_float($lon) || abs($lat) > 90 || abs($lon) > 180) { http_response_code(400); echo '{"ok":false,"reason":"bad request"}'; exit; }
}
echo json_encode(nws_alerts($lat, $lon, $home) ?? ['ok' => false, 'reason' => 'unavailable'], JSON_UNESCAPED_UNICODE);
