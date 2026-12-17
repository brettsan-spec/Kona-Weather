<?php
// The strike map's background (owner's request 2026-12-05): coastline, state/prefecture borders and the cities and towns within about
// 55 km of the station, from OpenStreetMap (one request to the free Overpass API), saved as lightning_data/map.json. The page gets it
// through xweather.php?a=ltmap, so visitors' browsers never contact a map service. Coordinates are km east / north of the station
// (1 decimal), lines simplified to about 0.2 km (the map is 100 km across in 300 points). Map data © OpenStreetMap contributors (ODbL):
// the popup credits it under the map.
// Built AUTOMATICALLY by the every-minute task (tools/every_minute.php → ltmap_auto, 2026-12-05) when the file is missing or the
// station has moved (after a failed try again after 10 min, 1 h, 3 h, then daily: ltmap_wait); tools/build_lightning_map.php builds it by hand. Web-blocked (lib/.htaccess).
require_once __DIR__ . '/station.php';
const LTMAP_R_KM = 56;           // a little past the 50 km ring, so lines run to the edge
const LTMAP_RETRY = [600, 3600, 10800, 86400];   // wait after the 1st, 2nd, 3rd and every later failed try (2026-12-17: always a day before, so one "busy" answer cost a new site a day; Overpass is a free, shared service)
// Seconds to wait after the last automatic try ($n = failed tries in a row; build.json from before 2026-12-17 has no count: an error there is one)
function ltmap_wait(int $n): int { return $n < 1 ? 0 : LTMAP_RETRY[min($n, count(LTMAP_RETRY)) - 1]; }

function ltmap_dir(): string { return dirname(__DIR__) . '/lightning_data'; }
// Keep files readable for the web server when the task runs as root (same owner as the site's folder)
function ltmap_own(string $f): void {
  @chmod($f, is_dir($f) ? 0755 : 0644);
  if (function_exists('posix_getuid') && posix_getuid() === 0) @chown($f, fileowner(dirname(__DIR__)));
}
// What the admin Status page shows: built when, for which position, last automatic attempt and its error
function ltmap_info(): array {
  $d = ltmap_dir(); $m = null;
  if (is_file("$d/map.json")) { $j = json_decode((string)@file_get_contents("$d/map.json"), true); $m = is_array($j) ? $j : null; }
  $s = is_file("$d/build.json") ? (array)json_decode((string)@file_get_contents("$d/build.json"), true) : [];
  return ['built' => $m ? filemtime("$d/map.json") : null, 'lat' => $m['lat'] ?? null, 'lon' => $m['lon'] ?? null,
          'places' => $m ? count($m['p'] ?? []) : 0, 'try' => $s['try'] ?? null, 'err' => $s['err'] ?? null, 'n' => (int)($s['n'] ?? (empty($s['err']) ? 0 : 1))];
}
// Does the saved map belong to the station's current position? (A map from before 2026-12-05 has no position: taken as matching.)
function ltmap_fits(array $i): bool {
  return $i['built'] && ($i['lat'] === null || (abs($i['lat'] - STATION_LAT) < 0.005 && abs($i['lon'] - STATION_LON) < 0.005));
}

// Build it now. Returns ['ok' => bool, 'msg' => text]; $v adds what was found.
function ltmap_build(bool $v = false, int $timeout = 150): array {
  ini_set('serialize_precision', '-1'); if ((int)ini_get('memory_limit') > 0 && (int)ini_get('memory_limit') < 256) ini_set('memory_limit', '256M');   // NAS PHP otherwise writes 17-digit floats
  $la = STATION_LAT; $lo = STATION_LON; $kx = 111.32 * cos(deg2rad($la)); $ky = 110.574;
  $s = $la - LTMAP_R_KM / $ky; $n = $la + LTMAP_R_KM / $ky; $w = $lo - LTMAP_R_KM / $kx; $e = $lo + LTMAP_R_KM / $kx;
  $bb = sprintf('%.4f,%.4f,%.4f,%.4f', $s, $w, $n, $e);
  // coast lines and cities/towns clipped to the box; borders of the first level below the country (admin_level 4: states, prefectures)
  $q = "[out:json][timeout:120];(way[\"natural\"=\"coastline\"]($bb);node[\"place\"~\"^(city|town)$\"]($bb);)->.a;.a out geom($bb);"
     . "rel[\"boundary\"=\"administrative\"][\"admin_level\"=\"4\"]($bb);way(r)($bb);out geom($bb);";
  $res = @file_get_contents('https://overpass-api.de/api/interpreter', false, stream_context_create(['http' => ['method' => 'POST', 'timeout' => $timeout,
    'ignore_errors' => true, 'header' => "Content-Type: application/x-www-form-urlencoded\r\n" . PWS_UA, 'content' => 'data=' . rawurlencode($q)]]));
  $j = is_string($res) ? json_decode($res, true) : null;   // 'remark' = it ran out of time or memory, so the answer is incomplete. (Other public Overpass servers tried 2026-12-17 had no working database: no fallback.)
  if (!is_array($j) || !isset($j['elements']) || !empty($j['remark'])) return ['ok' => false, 'msg' => 'no usable answer from the Overpass API (' . ($http_response_header[0] ?? 'no connection') . '). It is a free service that is sometimes busy.'];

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
  $out = ['v' => 1, 'r' => LTMAP_R_KM, 'at' => gmdate('Y-m-d'), 'lat' => round($la, 4), 'lon' => round($lo, 4), 'c' => [], 'b' => [], 'p' => []]; $seenB = [];
  foreach ($j['elements'] as $el) {
    if ($el['type'] === 'node' && isset($el['tags']['name'])) {
      [$x, $y] = $xy($el); if (hypot($x, $y) > 52) continue;
      $names = ['' => $el['tags']['name']];
      foreach ($el['tags'] as $k => $t) if (preg_match('/^name:(en|ja|es|fr|de|it|nl|zh|ko|el)$/', $k, $m)) $names[$m[1]] = $t;   // the site's languages (LANG_ALL)
      $zt = $el['tags']['name:zh-Hant'] ?? $el['tags']['name:zh-TW'] ?? null; if ($zt !== null) $names['zh'] = $zt;   // the page's Chinese is Traditional (2026-12-13)
      $out['p'][] = ['x' => round($x, 1), 'y' => round($y, 1), 'k' => $el['tags']['place'] === 'city' ? 'city' : 'town', 'n' => $names];
    } elseif ($el['type'] === 'way' && !empty($el['geometry'])) {
      $isCoast = ($el['tags']['natural'] ?? '') === 'coastline';
      if (!$isCoast) { if (isset($seenB[$el['id']])) continue; $seenB[$el['id']] = 1; if (($el['tags']['maritime'] ?? '') === 'yes') continue; }   // sea borders: not useful here
      if ($l = $line($el['geometry'])) $out[$isCoast ? 'c' : 'b'][] = $l;
    }
  }
  usort($out['p'], fn($a, $b) => strcmp($a['k'], $b['k']));   // cities first: they win when labels would overlap
  $dir = ltmap_dir(); if (!is_dir($dir)) { @mkdir($dir, 0755); ltmap_own($dir); }
  $tmp = "$dir/map.json." . getmypid() . '.tmp';
  if (@file_put_contents($tmp, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false || !@rename($tmp, "$dir/map.json")) { @unlink($tmp); return ['ok' => false, 'msg' => "cannot write $dir/map.json"]; }
  ltmap_own("$dir/map.json");
  $msg = 'lightning_data/map.json written (' . round(filesize("$dir/map.json") / 1024) . ' KB)';
  if ($v) { $pts = array_sum(array_map(fn($l) => count($l) / 2, array_merge($out['c'], $out['b'])));
    $msg = count($out['c']) . ' coast lines, ' . count($out['b']) . ' border lines, ' . $pts . ' points, ' . count($out['p']) . " places\n"
      . implode(', ', array_map(fn($p) => $p['n'][''] . (isset($p['n']['en']) ? ' / ' . $p['n']['en'] : ''), $out['p'])) . "\n" . $msg; }
  return ['ok' => true, 'msg' => $msg];
}

// The every-minute task: build when there is no map or the station moved, waiting ltmap_wait() after a failed try. The attempt is noted BEFORE the
// request, so a second copy of the task starting while the first waits for Overpass doesn't ask too.
function ltmap_auto(bool $v = false): void {
  $i = ltmap_info(); if (ltmap_fits($i)) return;
  if ($i['try'] && ($left = (int)$i['try'] + ltmap_wait($i['n']) - time()) > 0) { if ($v) echo 'map background: missing, next automatic try in about ' . max(1, (int)ceil($left / 60)) . " min\n"; return; }
  $n = $i['n'] + 1;   // failed tries in a row, this one counted until it works
  $dir = ltmap_dir(); if (!is_dir($dir)) { if (!@mkdir($dir, 0755)) return; ltmap_own($dir); }
  $st = "$dir/build.json"; $save = function (array $a) use ($st) { $ok = @file_put_contents($st, json_encode($a)); ltmap_own($st); return $ok !== false; };
  if (!$save(['try' => time(), 'err' => null, 'n' => $n])) { if ($v) echo "map background: cannot write into $dir\n"; return; }   // the try can't be noted: don't ask the map service every minute
  $r = ltmap_build(false, 90);
  $save(['try' => time(), 'err' => $r['ok'] ? null : $r['msg'], 'n' => $r['ok'] ? 0 : $n]);
  if ($v) echo 'map background: ' . $r['msg'] . "\n";
}
