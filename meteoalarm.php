<?php
// meteoalarm.php — official European warnings for the page (widgets/hero-warnings.js) through lib/meteoalarm.php; no key.
//   (no place)        the station, when it is in one of the countries
//   ?lat=&lon=&cc=    a visitor place there; per-visitor limit
//   &l=xx             the reader's language: the official text in it when there is one, else English, else the country's own
// Answer: {"ok":true,"at":…,"items":[…]}; {"ok":false,"reason":"unavailable|areas|country"}. 'at' = when MeteoAlarm last really answered.
require_once __DIR__ . '/lib/meteoalarm.php'; require_once __DIR__ . '/lib/seo.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
$home = !isset($_GET['lat']) && !isset($_GET['lon']); $lat = STATION_LAT; $lon = STATION_LON; $cc = $home ? seo_station()['cc'] : (string)($_GET['cc'] ?? ''); $l = (string)($_GET['l'] ?? 'en');
if (!$home) { $lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT); }
if (!is_float($lat) || !is_float($lon) || abs($lat) > 90 || abs($lon) > 180 || !preg_match('/^[A-Za-z]{2}$/', $cc) || !preg_match('/^[a-z]{2}$/', $l)) { http_response_code(400); echo '{"ok":false,"reason":"bad request"}'; exit; }
$r = ma_alerts($lat, $lon, $cc, $home); if ($r['ok']) $r['items'] = array_map(fn($i) => ma_pick($i, $l), $r['items']);
echo json_encode($r, JSON_UNESCAPED_UNICODE);
