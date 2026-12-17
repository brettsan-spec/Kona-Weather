<?php
// lib/jmawarn.php — JMA warnings and advisories in force for the station's town, for PHP (2026-12-17, Discord alerts). Web-blocked.
// JMA_WT is a copy of WT in modern-assets/js/widgets/hero-warnings.js (code => [level, English, Japanese, what it means]):
// keep the two in step. Levels: 2 advisory, 3 warning, 4 dangerous warning, 5 emergency warning.
// jma_warn_now() reads the same saved feed as warnings.php and tools/every_minute.php (jma_warn_cache.json, refreshed when over
// 10 minutes old; JMA is free) → [code => ['lv', 'name', 'jp', 'note', 'until' => '']] or null when the feed can't be read.
require_once __DIR__ . '/station.php';
const JMA_WT = [
  '10' => [2, 'Heavy Rain Advisory', '大雨注意報', 'Heavy rain is possible. Watch for flooding of low ground and loosened slopes.'],
  '12' => [2, 'Heavy Snow Advisory', '大雪注意報', 'Significant snowfall is expected. Expect slippery roads and travel delays.'],
  '13' => [2, 'Wind & Snow Advisory', '風雪注意報', 'Snow blown by strong wind can reduce visibility and cause drifting.'],
  '14' => [2, 'Thunderstorm Advisory', '雷注意報', 'Lightning, sudden downpours and gusts are possible. Move indoors if you hear thunder.'],
  '15' => [2, 'Strong Wind Advisory', '強風注意報', 'Strong winds are expected. Secure outdoor items and take care when driving high-sided vehicles.'],
  '16' => [2, 'High Wave Advisory', '波浪注意報', 'Rough seas along the coast. Take care near the shore.'],
  '17' => [2, 'Snow Melting Advisory', '融雪注意報', 'Rapid melting may cause local flooding or slides of wet snow.'],
  '18' => [2, 'Flood Advisory', '洪水注意報', 'River levels may rise. Avoid riverbanks.'],
  '19' => [2, 'Storm Surge Advisory', '高潮注意報', 'Sea level may rise above normal along the coast.'],
  '20' => [2, 'Dense Fog Advisory', '濃霧注意報', 'Visibility may fall to about 100 m (Akita criterion). Drive slowly with fog lights on and keep your distance.'],
  '21' => [2, 'Dry Air Advisory', '乾燥注意報', 'Very low humidity. Fires spread easily, so take care with open flames.'],
  '22' => [2, 'Avalanche Advisory', 'なだれ注意報', 'Snow on slopes may slide. Stay away from steep, snow-covered slopes.'],
  '23' => [2, 'Low Temperature Advisory', '低温注意報', 'Unusually cold. Protect pipes, crops and vulnerable people.'],
  '24' => [2, 'Frost Advisory', '霜注意報', 'Frost may damage crops and make surfaces slippery.'],
  '25' => [2, 'Icing Advisory', '着氷注意報', 'Ice may build up on ships, wires and structures.'],
  '26' => [2, 'Snow Accretion Advisory', '着雪注意報', 'Wet snow may stick to power lines and trees and bring them down.'],
  '29' => [2, 'Landslide Advisory', '土砂災害注意報', 'Slopes may weaken after rain. Stay alert near steep ground.'],
  '32' => [5, 'Blizzard Emergency Warning', '暴風雪特別警報', 'Snow and strong wind together cut visibility sharply and cause drifting. Avoid travel if you can.'],
  '33' => [5, 'Heavy Rain Emergency Warning', '大雨特別警報', 'Heavy rain can flood low-lying ground and trigger landslides. Check the hazard map and be ready to move to higher ground.'],
  '35' => [5, 'Storm Emergency Warning', '暴風特別警報', 'Strong winds may damage buildings and bring down trees and power lines. Secure loose objects and take care outdoors.'],
  '36' => [5, 'Heavy Snow Emergency Warning', '大雪特別警報', 'Heavy snowfall can disrupt roads and rail, and pile up on roofs. Allow extra travel time and clear roofs safely.'],
  '37' => [5, 'High Wave Emergency Warning', '波浪特別警報', 'High waves along the coast. Keep away from the shoreline, harbours and breakwaters.'],
  '38' => [5, 'Storm Surge Emergency Warning', '高潮特別警報', 'The sea may rise above normal levels and flood low coastal areas.'],
  '39' => [5, 'Landslide Emergency Warning', '土砂災害特別警報', 'Soil is saturated and slopes may fail. Stay away from steep slopes and valleys, and follow local evacuation advice.'],
  '43' => [4, 'Heavy Rain Dangerous Warning', '大雨危険警報', 'Heavy rain can flood low-lying ground and trigger landslides. Check the hazard map and be ready to move to higher ground.'],
  '48' => [4, 'Storm Surge Dangerous Warning', '高潮危険警報', 'The sea may rise above normal levels and flood low coastal areas.'],
  '49' => [4, 'Landslide Dangerous Warning', '土砂災害危険警報', 'Soil is saturated and slopes may fail. Stay away from steep slopes and valleys, and follow local evacuation advice.'],
  '02' => [3, 'Blizzard Warning', '暴風雪警報', 'Snow and strong wind together cut visibility sharply and cause drifting. Avoid travel if you can.'],
  '03' => [3, 'Heavy Rain Warning', '大雨警報', 'Heavy rain can flood low-lying ground and trigger landslides. Check the hazard map and be ready to move to higher ground.'],
  '04' => [3, 'Flood Warning', '洪水警報', 'Rivers may rise and overflow. Stay away from rivers, canals and underpasses.'],
  '05' => [3, 'Storm Warning', '暴風警報', 'Strong winds may damage buildings and bring down trees and power lines. Secure loose objects and take care outdoors.'],
  '06' => [3, 'Heavy Snow Warning', '大雪警報', 'Heavy snowfall can disrupt roads and rail, and pile up on roofs. Allow extra travel time and clear roofs safely.'],
  '07' => [3, 'High Wave Warning', '波浪警報', 'High waves along the coast. Keep away from the shoreline, harbours and breakwaters.'],
  '08' => [3, 'Storm Surge Warning', '高潮警報', 'The sea may rise above normal levels and flood low coastal areas.'],
  '09' => [3, 'Landslide Warning', '土砂災害警報', 'Soil is saturated and slopes may fail. Stay away from steep slopes and valleys, and follow local evacuation advice.'],
];
function jma_warn_now(): ?array {
  if (JMA_FEED === '' || JMA_AREA === '') return null;
  $f = dirname(__DIR__) . '/jma_warn_cache.json';
  if (!is_file($f) || time() - filemtime($f) > 600) {
    $res = @file_get_contents(JMA_FEED, false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
    if (is_string($res) && $res !== '' && json_decode($res) !== null) @file_put_contents($f, $res, LOCK_EX);
  }
  $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; if (!is_array($j)) return null;
  $out = [];
  foreach ((isset($j[0]) ? $j : [$j]) as $el) {                     // the current (class20Items) and the older (areaTypes) layouts, like hero-warnings.js
    $kinds = [];
    foreach (($el['warning']['class20Items'] ?? []) as $it) if (($it['areaCode'] ?? '') === JMA_AREA) $kinds = array_merge($kinds, $it['kinds'] ?? []);
    foreach (($el['areaTypes'][1]['areas'] ?? []) as $ar) if (($ar['code'] ?? '') === JMA_AREA) $kinds = array_merge($kinds, $ar['warnings'] ?? []);
    foreach ($kinds as $kd) {
      if (!isset($kd['code']) || preg_match('/解除|発表警報・注意報はなし/u', (string)($kd['status'] ?? ''))) continue;
      $c = str_pad((string)$kd['code'], 2, '0', STR_PAD_LEFT); $n = (int)$c;
      $w = JMA_WT[$c] ?? [$n >= 30 && $n < 40 ? 5 : ($n >= 40 && $n < 50 ? 4 : ($n < 10 ? 3 : 2)), "Weather alert (JMA code $c)", '', 'See the JMA page for details of this alert.'];
      $out[$c] = ['lv' => $w[0], 'name' => $w[1], 'jp' => $w[2], 'note' => $w[3], 'until' => ''];
    }
  }
  return $out;
}
