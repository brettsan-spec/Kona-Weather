<?php
require_once dirname(__DIR__) . '/lib/station.php';   // User-Agent name (station_config.php)
// Builds lib/cities.json, the town names the radar and air-quality maps write themselves when the page isn't in English (owner's report
// 2026-12-19: Xweather draws its town names into the picture, in English only). cities.php hands the page the ones around a place.
// Source: Natural Earth "populated places" 1:10m (public domain, naturalearthdata.com), 7,342 towns with names in all our languages and the
// zoom level each belongs to; the same towns Xweather's own map shows.
// Command line only, by hand, NOT a NAS task (towns don't move; the result is in Git and in every release):
//   php -d extension_dir=C:/php8.4/ext -d extension=openssl -d extension=mbstring tools/build_cities.php [downloaded.geojson]
// Result: {l: [languages], r: [[lat, lon, zoom, [a name per language, '' = as in English]], …]}, most important towns first.
// Names are shortened as maps do: 弘前市 → 弘前, 히로사키시 → 히로사키, "Biel/Bienne" → "Biel".
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
ini_set('memory_limit', '1G'); ini_set('serialize_precision', '-1');
const SRC = 'https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_10m_populated_places.geojson';
const LANGS = ['en' => 'en', 'ja' => 'ja', 'es' => 'es', 'fr' => 'fr', 'de' => 'de', 'it' => 'it', 'nl' => 'nl', 'zh' => 'zht', 'ko' => 'ko', 'el' => 'el'];   // our code → Natural Earth's (zh = Traditional Chinese)
$fail = function ($m) { fwrite(STDERR, "build_cities: $m\n"); exit(1); };
$raw = isset($argv[1]) ? @file_get_contents($argv[1]) : @file_get_contents(SRC, false, stream_context_create(['http' => ['timeout' => 120, 'header' => PWS_UA]]));
$F = json_decode((string)$raw, true)['features'] ?? []; if (count($F) < 5000) $fail('no usable town list');
$F = array_map(fn($f) => array_change_key_case($f['properties']), $F);
// some Traditional Chinese names are only copies of the Simplified ones (玉门市): learn the characters from the pairs that differ
$T = []; foreach ($F as $p) { $a = mb_str_split($p['name_zh']); $b = mb_str_split($p['name_zht']); if (count($a) === count($b)) foreach ($a as $i => $c) $T[$c][$b[$i]] = ($T[$c][$b[$i]] ?? 0) + 1; }
$trad = []; foreach ($T as $c => $to) { unset($to[$c]); if ($to) { arsort($to); $trad[$c] = array_key_first($to); } }
$rows = [];
foreach ($F as $p) {
  $east = in_array($p['adm0_a3'], ['JPN', 'KOR', 'PRK', 'CHN', 'TWN'], true); $n = [];
  foreach (LANGS as $l => $k) {
    $s = trim(preg_replace('/\s+/u', ' ', (string)($p['name_' . $k] ?? '')));
    if ($l === 'zh' && $s === $p['name_zh'] && $p['adm0_a3'] === 'CHN') $s = strtr($s, $trad);
    if (!str_contains((string)$p['name_en'], '/')) $s = explode('/', $s)[0];                    // two languages in one name: the first
    $s = trim(str_replace([';', '"', '<', '>', '&'], '', $s));
    if ($east) {
      $city = preg_match('/市$/u', $p['name_ja']) || preg_match('/市$/u', $p['name_zht']);      // really "… City", so 시 at the end is that word too
      if ($l === 'ja' || $l === 'zh') $s = preg_replace('/(?<=.)(特別市|広域市|廣域市|直轄市|市)$/u', '', $s);
      if ($l === 'ko') $s = preg_replace('/(?<=.)\s?(특별시|광역시|직할시)$/u', '', $s, 1, $cut); else $cut = 0;
      if ($l === 'ko' && $city && !$cut) $s = preg_replace('/(?<=.)\s?시$/u', '', $s);
      if ($p['name_en'] === 'Tokyo') $s = ['ja' => '東京', 'zh' => '東京', 'ko' => '도쿄'][$l] ?? $s;
    }
    $n[] = $s;
  }
  if ($n[0] === '') $n[0] = (string)$p['name']; if ($n[0] === '') continue;
  foreach ($n as $i => &$s) if ($i && $s === $n[0]) $s = ''; unset($s);
  $rows[] = [round($p['latitude'], 3), round($p['longitude'], 3), (float)$p['min_zoom'], $n, (int)$p['pop_max']];
}
usort($rows, fn($a, $b) => [$a[2], -$a[4]] <=> [$b[2], -$b[4]]);
foreach ($rows as &$r) unset($r[4]); unset($r);
$out = dirname(__DIR__) . '/lib/cities.json'; $tmp = $out . '.tmp';
if (@file_put_contents($tmp, json_encode(['l' => array_keys(LANGS), 'r' => $rows], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false || !rename($tmp, $out)) $fail('could not write ' . $out);
echo count($rows) . ' towns, ' . round(filesize($out) / 1024) . " KB\n";
