<?php
// cities.php — the towns around a place, named in the page's language, for the radar map and the air-quality map (owner's report
// 2026-12-19: Xweather's own town names are part of its picture and English only). No outside request: the names come from
// lib/cities.json (Natural Earth, public domain; made by tools/build_cities.php).
//   ?l=ja&lat=40.3&lon=140.27  → [[lat, lon, from which zoom level, name], …] within about 4.5° north/south (more east/west), most important first
$l = $_GET['l'] ?? ''; $la = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lo = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
header('Content-Type: application/json; charset=utf-8');
$j = json_decode((string)@file_get_contents(__DIR__ . '/lib/cities.json'), true); $i = is_string($l) && is_array($j) ? array_search($l, $j['l'], true) : false;
if ($i === false || !is_float($la) || !is_float($lo) || abs($la) > 90 || abs($lo) > 180) { http_response_code(400); header('Cache-Control: no-store'); echo '[]'; exit; }
$o = [];
foreach ($j['r'] as [$a, $b, $z, $n]) if ($z <= 8 && abs($a - $la) < 4.5 && abs(fmod($b - $lo + 540, 360) - 180) < 8) $o[] = [$a, $b, $z, $n[$i] !== '' ? $n[$i] : $n[0]];
header('Cache-Control: public, max-age=86400');
echo json_encode($o, JSON_UNESCAPED_UNICODE);
