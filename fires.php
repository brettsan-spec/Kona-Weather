<?php
// fires.php — wildfires near the station (no input) or near a visitor place (?lat=&lon=), USA only, for the Now card's wildfire chip
// (widgets/fire-chip.js, which asks only for places in the USA). The distances are worked out here from one list for the whole country
// (lib/fires.php, 15 min), so positions are never sent on. Answer: {"ok":true,"at":…,"fires":[{n, km, b (bearing), ac (acres|null), pc (% contained|null), t (found), rep (last official report|0)}]}
require_once __DIR__ . '/lib/fires.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
$lat = STATION_LAT; $lon = STATION_LON;
if (isset($_GET['lat']) || isset($_GET['lon'])) {
  $lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if (!is_float($lat) || !is_float($lon) || abs($lat) > 90 || abs($lon) > 180) { http_response_code(400); echo '{"ok":false}'; exit; }
}
$j = fires_us(); echo json_encode($j ? ['ok' => true, 'at' => $j['at'], 'fires' => fires_near($j['f'], $lat, $lon)] : ['ok' => false]);
