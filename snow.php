<?php
/* =============================================================================
   snow.php — snow on the ground. In Japan: JMA, with its heated-gauge precipitation for the home station (lib/jmasnow.php). No input:
   the stations are fixed in station_config.php. With ?lat=&lon= (2026-12-20): a visitor's place in Japan, from the best JMA snow gauge near it
   (st.dz = metres higher (+) or lower than the place; prec and season null; snow null when no gauge is near enough). Answers
   {ok, at, snow:{st:{en,ja,km}, depth, depth24, n1, n6, n12, n24, max, normal, pct, rec:{v,d}, at} | null,
    prec:{st, today, h1, h24, at} | null, h:[[ms, depth, new 1h], … last 24 h], season:{total, week, from, max, maxd} | null}
   Snow in cm, precipitation in mm (the page converts). {ok:false, off:true} when no JMA station is set in Japan.
   Outside Japan (2026-12-31, lib/snowworld.php; a place sends &cc=US etc.): the same shape from stations in the USA, Canada, Switzerland, Sweden and Finland or, elsewhere, an
   estimate: 'src' acis | eccc | slf | smhi | fmi | om, 'est' true for an estimate, snow.day = the day of a once-a-day reading, unsure true = snow is
   likely but the figure isn't reliable enough to show.
   ============================================================================= */
require __DIR__ . '/lib/snowworld.php'; require __DIR__ . '/lib/seo.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
$lat = $lon = null; $cc = strtoupper((string)(is_string($_GET['cc'] ?? '') ? ($_GET['cc'] ?? '') : '')); if (!preg_match('/^[A-Z]{2}$/', $cc)) $cc = '';
if (isset($_GET['lat']) || isset($_GET['lon'])) {
  $lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  $box = is_float($lat) && is_float($lon) && $lat >= 20 && $lat <= 46 && $lon >= 122 && $lon <= 154.5;   // around Japan
  if (!is_float($lat) || !is_float($lon) || abs($lat) > 90 || abs($lon) > 180 || ($cc === 'JP' && !$box)) { http_response_code(400); echo '{"ok":false,"reason":"bad request"}'; exit; }
  if ($cc === '' && $box) $cc = 'JP';                                     // a page from before 2026-12-31 only asked for places in Japan
}
try {
  if ($lat === null) { $cc = seo_station()['cc']; $r = JMA_SNOW !== '' || JMA_PRECIP !== '' || $cc === 'JP' ? snow_data() : snow_world(STATION_LAT, STATION_LON, $cc, true); }
  else $r = $cc === 'JP' ? snow_place(round($lat, 2), round($lon, 2)) : snow_world(round($lat, 2), round($lon, 2), $cc, false);
  echo json_encode($r, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) { echo '{"ok":false}'; }
