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
// Without a position: JMA's warning file for the station's prefecture (JMA_FEED, fixed, so this can't be used as an open relay), exactly as JMA sends it.
// Saved 2 minutes in the shared cache (lib/jmafeed.php); the last good copy when JMA doesn't answer.
header('Content-Type: application/json');
header('Cache-Control: no-store');
require_once __DIR__ . '/lib/jmafeed.php';
try { $w = jma_feed(); } catch (Throwable $e) { $w = null; }
if (!$w) { http_response_code(502); echo '[]'; exit; }
header('X-Checked-At: ' . $w['at']);   // when JMA last really answered: the page says so when its warnings are no longer confirmed
echo $w['body'];
