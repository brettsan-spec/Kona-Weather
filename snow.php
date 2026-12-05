<?php
/* =============================================================================
   snow.php — snow on the ground and JMA's heated-gauge precipitation for the home station (lib/jmasnow.php). No input at all:
   the stations are fixed in station_config.php, so this can't be used to ask JMA anything else. Answers
   {ok, at, snow:{st:{en,ja,km}, depth, depth24, n1, n6, n12, n24, max, normal, pct, rec:{v,d}, at} | null,
    prec:{st, today, h1, h24, at} | null, h:[[ms, depth, new 1h], … last 24 h], season:{total, week, from, max, maxd} | null}
   Snow in cm, precipitation in mm (the page converts). {ok:false, off:true} when no station is set (outside Japan).
   ============================================================================= */
require __DIR__ . '/lib/jmasnow.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
try { echo json_encode(snow_data(), JSON_UNESCAPED_UNICODE); } catch (Throwable $e) { echo '{"ok":false}'; }
