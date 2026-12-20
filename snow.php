<?php
/* =============================================================================
   snow.php — snow on the ground and JMA's heated-gauge precipitation for the home station (lib/jmasnow.php). No input:
   the stations are fixed in station_config.php. With ?lat=&lon= (2026-12-20): a visitor's place in Japan, from the best JMA snow gauge near it
   (st.dz = metres higher (+) or lower than the place; prec and season null; snow null when no gauge is near enough). Answers
   {ok, at, snow:{st:{en,ja,km}, depth, depth24, n1, n6, n12, n24, max, normal, pct, rec:{v,d}, at} | null,
    prec:{st, today, h1, h24, at} | null, h:[[ms, depth, new 1h], … last 24 h], season:{total, week, from, max, maxd} | null}
   Snow in cm, precipitation in mm (the page converts). {ok:false, off:true} when no station is set (outside Japan).
   ============================================================================= */
require __DIR__ . '/lib/jmasnow.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
$lat = $lon = null;
if (isset($_GET['lat']) || isset($_GET['lon'])) {
  $lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if (!is_float($lat) || !is_float($lon) || $lat < 20 || $lat > 46 || $lon < 122 || $lon > 154.5) { http_response_code(400); echo '{"ok":false,"reason":"bad request"}'; exit; }   // Japan only
}
try { echo json_encode($lat === null ? snow_data() : snow_place(round($lat, 2), round($lon, 2)), JSON_UNESCAPED_UNICODE); } catch (Throwable $e) { echo '{"ok":false}'; }
