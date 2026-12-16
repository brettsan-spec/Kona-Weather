<?php
/* =============================================================================
   lib/home.php — works out what belongs to a station's position (admin Station page, 2026-12-16). Web-blocked by lib/.htaccess.
     home_now()               the station in use: admin_data/station.json, else the two settings files (station_config.php + config.js)
     home_airports($lat,$lon) the nearest airports that send weather reports (airport_data/airports.json, no request), nearest first
     home_jma($lat,$lon)      Japan only: JMA town code + warning feed, nearest snow-depth station and nearest rain gauge
     home_drop_caches()       throws away saved answers whose file name doesn't hold the position, after the station moved
   Sources for home_jma (free, no key; only ever asked by a logged-in admin, with the position rounded to 0.01°):
     mreversegeocoder.gsi.go.jp (GSI Japan: position → municipality number), JMA area.json (warning areas) and amedastable.json
     (stations; "elems" digit 2 = measures precipitation, digit 6 = measures snow depth).
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/cache.php';

function home_km(float $a1, float $o1, float $a2, float $o2): float {
  $r = M_PI / 180; $h = sin(($a2 - $a1) * $r / 2) ** 2 + cos($a1 * $r) * cos($a2 * $r) * sin(($o2 - $o1) * $r / 2) ** 2;
  return round(12742 * asin(min(1, sqrt($h))), 1);
}
function home_now(): array {
  if ($s = station_saved()) return $s;
  $js = (string)@file_get_contents(dirname(__DIR__) . '/modern-assets/js/config.js');
  $get = fn(string $k, string $in) => preg_match('/\b' . $k . "\s*:\s*'((?:[^'\\\\]|\\\\.)*)'/", $in, $m) ? stripcslashes($m[1]) : '';
  $loc = preg_match('/const\s+LOC_HOME\s*=\s*\{(.*?)\};/s', $js, $m) ? $m[1] : '';
  return ['source' => 'cumulus', 'name' => $get('name', $loc) ?: STATION_NAME, 'region' => $get('region', $loc), 'country' => $get('country', $loc), 'cc' => $get('cc', $loc),
    'lat' => STATION_LAT, 'lon' => STATION_LON, 'tz' => STATION_TZ, 'model' => $get('stationModel', $js), 'horizon' => $get('horizon', $loc), 'airport' => $get('airport', $js),
    'jma_feed' => JMA_FEED, 'jma_area' => JMA_AREA, 'jma_snow' => JMA_SNOW, 'jma_precip' => JMA_PRECIP];
}
// [['icao','name','km'], …] nearest first, or null when the airport list hasn't been built
function home_airports(float $lat, float $lon, int $n = 4): ?array {
  $f = dirname(__DIR__) . '/airport_data/airports.json'; if (!is_file($f)) return null;
  $c = [];
  foreach (json_decode((string)file_get_contents($f), true)['a'] ?? [] as $r)
    if (($r[7] & 1) && $r[0] !== '' && $r[5] !== null && abs($r[5] - $lat) <= 8) $c[] = ['icao' => $r[0], 'name' => $r[2], 'km' => home_km($lat, $lon, $r[5], $r[6])];
  usort($c, fn($a, $b) => $a['km'] <=> $b['km']);
  return array_slice($c, 0, $n);
}
function home_fetch(string $key, string $url, int $ttl, ?callable $ok = null): ?array {
  $r = cache_remember($key, 'jma', function () use ($url, $ttl, $ok) {
    $b = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10, 'header' => PWS_UA]]));
    $j = is_string($b) ? json_decode($b, true) : null; return is_array($j) && (!$ok || $ok($j)) ? [$b, $ttl] : null;
  });
  $j = $r ? json_decode($r['body'], true) : null; return is_array($j) ? $j : null;
}
// ['area' => [['code','name','feed'], …] (several when JMA splits a city), 'snow' => [['code','name','km'], …], 'precip' => […]]; parts that can't be found are []
function home_jma(float $lat, float $lon): array {
  $o = ['area' => [], 'snow' => [], 'precip' => []]; $p = sprintf('%.2f,%.2f', $lat, $lon); $jma = 'https://www.jma.go.jp/bosai/';
  $g = home_fetch("gsi:muni:$p", sprintf('https://mreversegeocoder.gsi.go.jp/reverse-geocoder/LonLatToAddress?lat=%.2f&lon=%.2f', $lat, $lon), 30 * 86400, fn($j) => isset($j['results']['muniCd']));
  $m = $g ? str_pad((string)$g['results']['muniCd'], 5, '0', STR_PAD_LEFT) : '';
  $A = preg_match('/^\d{5}$/', $m) ? home_fetch('jma:area', $jma . 'common/const/area.json', 7 * 86400, fn($j) => isset($j['class20s'], $j['offices'])) : null;
  if ($A) {
    $hit = fn($pre) => array_values(array_filter(array_map('strval', array_keys($A['class20s'])), fn($c) => str_starts_with($c, $pre)));
    $codes = $hit($m);
    if (!$codes) {                                                          // a ward of a big city (14104): JMA warns for the city (14100), the nearest lower number
      $low = ''; foreach ($A['class20s'] as $c => $_) { $c5 = substr((string)$c, 0, 5); if (substr($c5, 0, 2) === substr($m, 0, 2) && $c5 < $m && $c5 > $low) $low = $c5; }
      if ($low !== '' && $low[4] === '0') $codes = $hit($low);
    }
    foreach ($codes as $c) {
      $x = $A['class20s'][$c]; $off = $A['class10s'][$A['class15s'][$x['parent']]['parent'] ?? '']['parent'] ?? ''; if ($off === '') continue;
      // two island/inland offices publish inside a neighbour's file, so look for the town in the file before suggesting it
      foreach (array_unique([$off, ['014030' => '014100', '460040' => '460100'][$off] ?? $off]) as $f) {
        $u = $jma . "warning/data/r8/$f.json"; $w = @file_get_contents($u, false, stream_context_create(['http' => ['timeout' => 10, 'header' => PWS_UA]]));
        if (is_string($w) && str_contains($w, '"' . $c . '"')) { $o['area'][] = ['code' => $c, 'name' => ($x['enName'] ?? '') . ' (' . $x['name'] . ')', 'feed' => $u]; break; }
      }
    }
  }
  $T = home_fetch('jma:amedastable', $jma . 'amedas/const/amedastable.json', 30 * 86400);
  foreach ((array)$T as $code => $s) {
    if (!isset($s['lat'][1], $s['lon'][1])) continue;
    $km = home_km($lat, $lon, $s['lat'][0] + $s['lat'][1] / 60, $s['lon'][0] + $s['lon'][1] / 60); if ($km > 60) continue;
    $e = (string)($s['elems'] ?? ''); $r = ['code' => (string)$code, 'name' => ($s['enName'] ?? $code) . ' (' . ($s['kjName'] ?? '') . ')', 'km' => $km];
    if (($e[5] ?? '0') !== '0') $o['snow'][] = $r;
    if (($e[1] ?? '0') !== '0') $o['precip'][] = $r;
  }
  foreach (['snow', 'precip'] as $k) { usort($o[$k], fn($a, $b) => $a['km'] <=> $b['km']); $o[$k] = array_slice($o[$k], 0, 3); }
  return $o;
}
// An optional 'place' line in xweather_config.php wins over the station for Xweather: the Station page warns about it ('' = none, or the same place)
function home_xw_place(): string {
  $f = dirname(__DIR__) . '/xweather_config.php'; if (!is_file($f)) return '';
  try { $c = require $f; } catch (Throwable $e) { return ''; }
  $p = is_array($c) ? trim((string)($c['place'] ?? '')) : ''; if (!preg_match('/^(-?[\d.]+),\s*(-?[\d.]+)$/', $p, $m)) return $p;
  $d = home_km((float)$m[1], (float)$m[2], STATION_LAT, STATION_LON);
  return $d > 5 && !(STATION_SAVED && $d > 25) ? $p : '';                 // further away than 25 km the line is ignored once the station is saved (xw_place in lib/secrets.php)
}
function home_drop_caches(): void {
  $root = dirname(__DIR__);
  foreach (array_merge([$root . '/quake_cache.json', $root . '/jma_warn_cache.json'], glob($root . '/stats_cache/*') ?: []) as $f) if (is_file($f) && basename($f)[0] !== '.') @unlink($f);
  if ($db = cache_db()) { try { $db->exec("DELETE FROM api_cache WHERE k LIKE 'jma:snow:%'"); } catch (Throwable $e) {} }
  if ($f = cache_file('jma:snow:v1')) @unlink($f);
}
