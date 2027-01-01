<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Place search and naming for the place picker (modern-assets/js/widgets/place-picker.js). Fixed upstream services; the visitor's
// input is checked strictly before use, answers are saved in the pws_cache database (lib/cache.php) for 30 days, and new lookups
// are limited per visitor (cache_ip_ok) and per service (CACHE_LIMITS), so this can't be used as an open relay or to drain limits.
//   ?q=<text>[&lang=xx]            up to 8 matching places   (Open-Meteo geocoding: names in that language, time zone included).
//                                  Open-Meteo only knows exact names in some languages (東京都 works, 東京 / 藤里 don't), so when it
//                                  finds nothing OpenStreetMap Nominatim's search is asked instead; its results come with
//                                  "tz":null and the page gets the time zone with ?lat/lon when one is picked.
//   ?lat=<n>&lon=<n>[&lang=xx]     the place at a point, for "Use my location" and shared links. The point is first rounded to
//                                  0.05° (about 5 km), so a visitor's exact position is never sent on or saved.
//                                  Name: OpenStreetMap Nominatim reverse lookup; time zone: Open-Meteo. A point without a town of its
//                                  own (rounded onto the sea or a lake) gets the nearest town's name and "near":true (2027-01-01).
// Returns {"ok":true,"r":[{"name","region","country","cc","lat","lon","tz"}]} (one entry for ?lat/lon), or {"ok":false}.
header('Content-Type: application/json');
header('Cache-Control: public, max-age=3600');
$out = function ($arr, $code = 200) { http_response_code($code); echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; };
define('UA', 'User-Agent: ' . PWS_UA_NAME . " (personal weather site)\r\n");
$get = function ($url) {
  $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'header' => UA]]));
  $j = is_string($res) ? json_decode($res, true) : null;
  return is_array($j) ? $j : null;
};
// Name, region, country from an OpenStreetMap address block (Nominatim search and reverse answers)
$osm = function ($a, $fallback) {
  $a = is_array($a) ? $a : [];
  $name = $a['city'] ?? $a['town'] ?? $a['village'] ?? $a['municipality'] ?? $a['county'] ?? $a['state'] ?? null;
  $p = ['name' => $name !== null ? (string)$name : (string)$fallback, 'region' => (string)($a['state'] ?? $a['province'] ?? $a['region'] ?? ''),
        'country' => (string)($a['country'] ?? ''), 'cc' => strtoupper((string)($a['country_code'] ?? ''))];
  if ($p['region'] === $p['name']) $p['region'] = '';
  return $p;
};
$LANGS = ['en', 'ja', 'es', 'fr', 'de', 'zh', 'ko', 'el', 'it', 'pt', 'nl', 'ru'];
$lang = isset($_GET['lang']) && in_array($_GET['lang'], $LANGS, true) ? $_GET['lang'] : 'en';
// The page's Chinese is Traditional (2026-12-13): OpenStreetMap is asked for zh-Hant / zh-TW names first (Open-Meteo knows only "zh")
$nomL = fn($l) => $l === 'zh' ? 'zh-Hant,zh-TW,zh' : $l;
require __DIR__ . '/lib/cache.php';

// ---- search by name ----
if (isset($_GET['q'])) {
  $q = is_string($_GET['q']) ? trim(preg_replace('/\s+/u', ' ', $_GET['q']) ?? '') : '';
  // Letters (any language), digits, spaces and a little punctuation; 2 to 60 characters
  if (!preg_match('/^[\p{L}\p{M}\p{N} .,\'’()\-]{2,60}$/u', $q)) $out(['ok' => false, 'reason' => 'bad request'], 400);
  // Kana can only be Japanese: ask for Japanese names then, whatever the browser language (an English browser searching 藤里
  // otherwise gets German and Chinese matches first)
  if (preg_match('/[\x{3040}-\x{30FF}]/u', $q) || ($lang === 'en' && preg_match('/\p{Han}/u', $q))) $lang = 'ja';
  $low = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);
  $got = cache_remember("geo:s:" . ($lang === 'zh' ? 'zht' : $lang) . ':' . md5($low), 'openmeteo', function () use ($get, $osm, $q, $lang, $nomL) {
    $j = $get('https://geocoding-api.open-meteo.com/v1/search?count=8&format=json&language=' . $lang . '&name=' . rawurlencode($q));
    if (!$j) return null;
    $r = [];
    foreach (($j['results'] ?? []) as $x) {
      if (!isset($x['latitude'], $x['longitude'], $x['name']) || empty($x['timezone'])) continue;
      $r[] = ['name' => (string)$x['name'], 'region' => (string)($x['admin1'] ?? ''), 'country' => (string)($x['country'] ?? ''),
              'cc' => strtoupper((string)($x['country_code'] ?? '')), 'lat' => round((float)$x['latitude'], 4), 'lon' => round((float)$x['longitude'], 4),
              'tz' => (string)$x['timezone']];
    }
    if (!$r && cache_budget_ok('nominatim', false)) {
      cache_count('nominatim');
      $n = $get('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=8&addressdetails=1&featureType=settlement&accept-language=' . rawurlencode($nomL($lang)) . '&q=' . rawurlencode($q));
      foreach ((is_array($n) ? $n : []) as $x) {
        if (!isset($x['lat'], $x['lon'])) continue;
        $p = $osm($x['address'] ?? [], $x['name'] ?? $q);
        if (!empty($x['name'])) $p['name'] = (string)$x['name'];   // the matched place itself (e.g. 藤里町), not the city around it
        if ($p['region'] === $p['name']) $p['region'] = '';
        $r[] = $p + ['lat' => round((float)$x['lat'], 4), 'lon' => round((float)$x['lon'], 4), 'tz' => null];
      }
    }
    return [json_encode(['ok' => true, 'r' => $r], JSON_UNESCAPED_UNICODE), 30 * 86400];
  }, ['ipLimit' => true]);
  if (!$got) $out(['ok' => false, 'reason' => 'unavailable']);
  echo $got['body']; exit;
}

// ---- name the place at a point ----
$lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
if ($lat === false || $lon === false || $lat === null || $lon === null || abs($lat) > 90 || abs($lon) > 180) $out(['ok' => false, 'reason' => 'bad request'], 400);
$lat = round($lat * 20) / 20; $lon = round($lon * 20) / 20;    // 0.05° grid
$ls = sprintf('%.2f', $lat); $lo = sprintf('%.2f', $lon);
$got = cache_remember('geo:r2:' . ($lang === 'zh' ? 'zht' : $lang) . ":$ls,$lo", 'nominatim', function () use ($get, $osm, $ls, $lo, $lang, $nomL) {
  $tz = $get("https://api.open-meteo.com/v1/forecast?latitude=$ls&longitude=$lo&timezone=auto&forecast_days=1");
  $tz = is_array($tz) && !empty($tz['timezone']) && $tz['timezone'] !== 'GMT' ? (string)$tz['timezone'] : null;
  if (!$tz) return null;                                         // without a time zone the page can't use the place
  cache_count('openmeteo');
  $n = $get("https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=10&addressdetails=1&accept-language=" . rawurlencode($nomL($lang)) . "&lat=$ls&lon=$lo");
  $a = is_array($n) ? (array)($n['address'] ?? []) : []; $own = fn(array $a): bool => (bool)array_intersect_key($a, ['city' => 1, 'town' => 1, 'village' => 1, 'municipality' => 1, 'county' => 1]);
  $p = $osm($a, "$ls, $lo");
  if (is_array($n) && !$own($a)) {                               // on the water: only "France" or "Scotland" came back (owner's report 2027-01-01: "47.60, -2.70, France")
    $b = [];
    if (cache_budget_ok('nominatim', false)) {                   // the closer zoom finds the nearest hamlet on the shore, a few km away at most
      cache_count('nominatim'); usleep(1100000);                 // Nominatim's rule: one request a second
      $m = $get("https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=14&addressdetails=1&accept-language=" . rawurlencode($nomL($lang)) . "&lat=$ls&lon=$lo"); $b = is_array($m) ? (array)($m['address'] ?? []) : [];
    }
    if ($own($b)) $p = $osm($b, '') + ['near' => true];
    else {                                                       // further out: the nearest bigger town of our own list (lib/cities.json, no request) within 30 km
      $c = json_decode((string)@file_get_contents(__DIR__ . '/lib/cities.json'), true); $i = (int)array_search($lang, $c['l'] ?? [], true); $best = 30.0;
      foreach ($c['r'] ?? [] as [$y, $x, , $nm]) {
        $d = 111.2 * hypot($y - (float)$ls, (fmod($x - (float)$lo + 540, 360) - 180) * cos(deg2rad((float)$ls)));
        if ($d < $best) { $best = $d; $p = ['name' => $nm[$i] !== '' ? $nm[$i] : $nm[0], 'near' => true] + $p; }
      }
      if (!empty($p['near'])) $p['region'] = (string)($a['state'] ?? $a['province'] ?? '');
    }
  }
  $p += ['lat' => (float)$ls, 'lon' => (float)$lo, 'tz' => $tz];
  return [json_encode(['ok' => true, 'r' => [$p]], JSON_UNESCAPED_UNICODE), is_array($n) ? 30 * 86400 : 3600];   // no name yet: try again in an hour
}, ['ipLimit' => true]);
if (!$got) $out(['ok' => false, 'reason' => 'unavailable']);
echo $got['body'];
