<?php
// Builds the strike map's background (owner's request 2026-12-05): coastline, state/prefecture borders and the cities and towns within
// about 55 km of the station, from OpenStreetMap (one request to the free Overpass API), saved as lightning_data/map.json. The page
// gets it through xweather.php?a=ltmap, so visitors' browsers never contact a map service. Coordinates are stored as km east / north
// of the station (1 decimal), lines simplified to about 0.2 km (the map is 100 km across in 300 points).
// Run ONCE by hand (and again only if you move the station or want fresher names), command line only (tools/.htaccess blocks the web):
//   php /volume1/web/pws/tools/build_lightning_map.php        (-v prints what it found)
// Map data © OpenStreetMap contributors (ODbL): the popup shows that credit under the map. Without this file the map shows rings only.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
ini_set('serialize_precision', '-1'); ini_set('memory_limit', '512M');
$root = dirname(__DIR__);
require_once "$root/lib/station.php";
$v = in_array('-v', $argv, true);
const R_KM = 56;                                          // a little past the 50 km ring, so lines run to the edge
$la = STATION_LAT; $lo = STATION_LON; $kx = 111.32 * cos(deg2rad($la)); $ky = 110.574;
$s = $la - R_KM / $ky; $n = $la + R_KM / $ky; $w = $lo - R_KM / $kx; $e = $lo + R_KM / $kx;
$bb = sprintf('%.4f,%.4f,%.4f,%.4f', $s, $w, $n, $e);
// coast lines and cities/towns clipped to the box; borders of the first level below the country (admin_level 4: states, prefectures)
$q = "[out:json][timeout:120];(way[\"natural\"=\"coastline\"]($bb);node[\"place\"~\"^(city|town)$\"]($bb);)->.a;.a out geom($bb);"
   . "rel[\"boundary\"=\"administrative\"][\"admin_level\"=\"4\"]($bb);way(r)($bb);out geom($bb);";
$res = @file_get_contents('https://overpass-api.de/api/interpreter', false, stream_context_create(['http' => ['method' => 'POST', 'timeout' => 150,
  'ignore_errors' => true, 'header' => "Content-Type: application/x-www-form-urlencoded\r\n" . PWS_UA, 'content' => 'data=' . rawurlencode($q)]]));
$j = is_string($res) ? json_decode($res, true) : null;
if (!is_array($j) || !isset($j['elements'])) { fwrite(STDERR, 'build_lightning_map: no usable answer from the Overpass API (' . ($http_response_header[0] ?? 'no connection') . "). It is a free service that is sometimes busy: try again in a few minutes.\n"); exit(1); }

$xy = fn($p) => [($p['lon'] - $lo) * $kx, ($p['lat'] - $la) * $ky];
// Douglas-Peucker: drop points closer than $tol km to the line between their neighbours
$simp = function (array $pts, float $tol) use (&$simp): array {
  $c = count($pts); if ($c < 3) return $pts;
  [$ax, $ay] = $pts[0]; [$bx, $by] = $pts[$c - 1]; $dx = $bx - $ax; $dy = $by - $ay; $L = hypot($dx, $dy); $im = 0; $md = 0;
  for ($i = 1; $i < $c - 1; $i++) { [$px, $py] = $pts[$i]; $d = $L > 0 ? abs($dy * $px - $dx * $py + $bx * $ay - $by * $ax) / $L : hypot($px - $ax, $py - $ay); if ($d > $md) { $md = $d; $im = $i; } }
  if ($md <= $tol) return [$pts[0], $pts[$c - 1]];
  return array_merge(array_slice($simp(array_slice($pts, 0, $im + 1), $tol), 0, -1), $simp(array_slice($pts, $im), $tol));
};
$line = function (array $geom) use ($xy, $simp): ?array {
  $pts = []; $len = 0;
  foreach ($geom as $g) { if (!isset($g['lat'], $g['lon'])) continue; $p = $xy($g); if ($pts) $len += hypot($p[0] - end($pts)[0], $p[1] - end($pts)[1]); $pts[] = $p; }
  if (count($pts) < 2 || $len < 0.6) return null;           // rocks and tiny islets: invisible at this scale
  $flat = []; foreach ($simp($pts, 0.2) as $p) { $flat[] = round($p[0], 1); $flat[] = round($p[1], 1); }
  return $flat;
};
$out = ['v' => 1, 'r' => R_KM, 'at' => gmdate('Y-m-d'), 'c' => [], 'b' => [], 'p' => []]; $seenB = [];
foreach ($j['elements'] as $el) {
  if ($el['type'] === 'node' && isset($el['tags']['name'])) {
    [$x, $y] = $xy($el); if (hypot($x, $y) > 52) continue;
    $names = ['' => $el['tags']['name']];
    foreach ($el['tags'] as $k => $t) if (preg_match('/^name:(en|ja|es|fr|de|zh|ko|el)$/', $k, $m)) $names[$m[1]] = $t;   // the site's languages (LANG_ALL)
    $out['p'][] = ['x' => round($x, 1), 'y' => round($y, 1), 'k' => $el['tags']['place'] === 'city' ? 'city' : 'town', 'n' => $names];
  } elseif ($el['type'] === 'way' && !empty($el['geometry'])) {
    $isCoast = ($el['tags']['natural'] ?? '') === 'coastline';
    if (!$isCoast) { if (isset($seenB[$el['id']])) continue; $seenB[$el['id']] = 1; if (($el['tags']['maritime'] ?? '') === 'yes') continue; }   // sea borders: not useful here
    if ($l = $line($el['geometry'])) $out[$isCoast ? 'c' : 'b'][] = $l;
  }
}
usort($out['p'], fn($a, $b) => strcmp($a['k'], $b['k']));   // cities first: they win when labels would overlap
$dir = "$root/lightning_data"; if (!is_dir($dir)) @mkdir($dir, 0755);
$tmp = "$dir/map.json." . getmypid() . '.tmp';
if (@file_put_contents($tmp, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false || !@rename($tmp, "$dir/map.json")) { @unlink($tmp); fwrite(STDERR, "build_lightning_map: cannot write $dir/map.json\n"); exit(1); }
@chmod("$dir/map.json", 0644);
if (function_exists('posix_getuid') && posix_getuid() === 0) { @chown($dir, fileowner($root)); @chown("$dir/map.json", fileowner($root)); }   // run as root: keep it readable for the web server
$pts = array_sum(array_map(fn($l) => count($l) / 2, array_merge($out['c'], $out['b'])));
if ($v) echo count($out['c']) . ' coast lines, ' . count($out['b']) . ' border lines, ' . $pts . ' points, ' . count($out['p']) . " places\n"
  . implode(', ', array_map(fn($p) => $p['n'][''] . (isset($p['n']['en']) ? ' / ' . $p['n']['en'] : ''), $out['p'])) . "\n";
echo 'lightning_data/map.json written (' . round(filesize("$dir/map.json") / 1024) . " KB)\n";
