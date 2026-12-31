<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Xweather proxy for the dashboard: fixed requests only, credentials stay on the server (xweather_config.php), results cached.
//   ?a=aq          current air quality at the station                (1 access x5, cached 60 min)
//   ?a=lightning   lightning within 50 km in the last 5 min: closest strike + how many (up to 1000; standard access, cost x10, cached 4 min).
//                  A station in Japan: Xweather is only asked while JMA's own network sees strikes within 75 km (lib/jmafeed.php lt_quiet).
//                  At the station every strike is also saved (lib/lightning.php) and the answer adds 'tally' (last hour / today).
//   ?a=lttally     the station's saved lightning totals only (database, no Xweather call; nothing for visitor places)
//   ?a=ltday       today's saved strikes for the strike map popup + the totals (database, no Xweather call; station only)
//   ?a=ltrange&from=YYYY-MM-DD&to=YYYY-MM-DD   a past period for the strike map (lib/lightning.php lt_range; at most 366 days; station only)
//   ?a=ltbest      the day with the most strikes ever, total and first day (Records panel row; station only)
//   ?a=ltmap       the map background: coast, state/prefecture lines, towns (lightning_data/map.json, built once by tools/build_lightning_map.php)
//   ?a=nowcast     minute-by-minute rain for the next 60 minutes     (1 access per hour of data, cached 9 min)
//   ?a=alerts      official weather alerts in force at a visitor place (&lat=&lon=), or at the station when it is outside Japan
//                  (no lat/lon: the fixed station place; a station in Japan uses JMA via warnings.php instead).
//                  1 access, cached 10 min. Sources per Xweather: NWS, Environment Canada, MeteoAlarm, UK Met Office, JMA, BoM and others;
//                  countries without a feed answer the same as "no alerts", so the page only asks for countries it knows are covered.
//   ?a=roads       road surface forecast, next 24 h (roadweather/conditions, cost x5, cached 30 min)  -- TEST ACTION, not used by the page yet
// Visitor places (place picker): ?a=lightning|nowcast&lat=&lon=, checked and rounded to 0.1° (~10 km), own saved copy, counted
// against the visitors' share of the Xweather allowance, limited per visitor. Air quality for places comes from Open-Meteo
// (wx.php?a=aq, free) and roads stay a station-only test, so those two refuse a place.
// Returns small JSON: {"ok":true,...} or {"ok":false,"reason":"..."}. Nothing from the upstream URL (keys) is ever echoed.
$cfgFile = __DIR__ . '/xweather_config.php';
header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');
$out = function ($arr, $code = 200) { http_response_code($code); echo json_encode($arr); exit; };
require_once __DIR__ . '/lib/secrets.php';
require_once __DIR__ . '/lib/xwreduce.php';                                  // xw_reduce(): shared with lib/discord.php (warnings in Discord, 2026-12-17)                                   // keys set in the admin area win over the file
$cfg = secrets_apply('xweather', is_file($cfgFile) ? (array)(require $cfgFile) : []);
$id = $cfg['client_id'] ?? ''; $secret = $cfg['client_secret'] ?? '';
if ($id === '' || $secret === '' || strpos($id . $secret, 'PASTE') !== false) $out(['ok' => false, 'reason' => 'keys not set'], 500);
$place = xw_place($cfg);             // the station unless xweather_config.php sets a point near it; fixed here so the proxy can't be used as an open relay
$base  = rtrim($cfg['base'] ?? 'https://data.api.xweather.com', '/');
$a = $_GET['a'] ?? '';
$roadPlace = $cfg['roadPlace'] ?? '40.20118,140.14220';   // the road to follow (the station itself is not near a mapped road); xweather_config.php can override it with a 'roadPlace' => 'lat,lon' line
if (!in_array($a, ['aq', 'lightning', 'nowcast', 'roads', 'alerts', 'lttally', 'ltday', 'ltrange', 'ltbest', 'ltmap'], true)) $out(['ok' => false, 'reason' => 'bad request'], 400);
$home = !isset($_GET['lat']) && !isset($_GET['lon']);
if ($a === 'lttally' || $a === 'ltday') {                // read-only totals / today's strikes from our own database: no outside call, station only
  if (!$home) $out(['ok' => false, 'reason' => 'bad request'], 400);
  require_once __DIR__ . '/lib/cache.php'; require_once __DIR__ . '/lib/lightning.php';
  $t = lt_tally(); if (!$t) $out(['ok' => false, 'reason' => 'no log']);
  if ($a === 'ltday') { $d = lt_day(); if ($d === null) $out(['ok' => false, 'reason' => 'no log']); $t['s'] = $d; }
  $out(['ok' => true] + $t);
}
if ($a === 'ltrange' || $a === 'ltbest' || $a === 'ltmap') {   // lightning history (2026-12-05): our own database and files only, station only
  if (!$home) $out(['ok' => false, 'reason' => 'bad request'], 400);
  if ($a === 'ltmap') {
    $f = __DIR__ . '/lightning_data/map.json'; if (!is_file($f)) $out(['ok' => false, 'reason' => 'no map']);
    header('Cache-Control: public, max-age=86400'); echo '{"ok":true,"map":' . file_get_contents($f) . '}'; exit;
  }
  require_once __DIR__ . '/lib/cache.php'; require_once __DIR__ . '/lib/lightning.php';
  if ($a === 'ltbest') { $b = lt_best(); if (!$b) $out(['ok' => false, 'reason' => 'no log']); header('Cache-Control: public, max-age=300'); $out(['ok' => true] + $b); }
  $d = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int)substr($v, 5, 2), (int)substr($v, 8, 2), (int)substr($v, 0, 4)) ? $v : null;
  $from = $d($_GET['from'] ?? null); $to = $d($_GET['to'] ?? null);
  if (!$from || !$to || $from > $to || (strtotime($to) - strtotime($from)) / 86400 > 366) $out(['ok' => false, 'reason' => 'bad request'], 400);
  // past periods never change: kept a day; a period that includes today, 1 minute (the same saved copy for everyone)
  [, $end] = lt_day_bounds($to); $k = "lt:r:$from:$to"; $c = cache_get($k);
  if ($c && $c['expires_at'] > time()) { header('Cache-Control: public, max-age=60'); echo $c['body']; exit; }
  $r = lt_range($from, $to); if (!$r) $out(['ok' => false, 'reason' => 'no log']);
  $body = json_encode(['ok' => true] + $r); cache_put($k, 'local', $body, $end < time() - 600 ? 86400 : 60);
  echo $body; exit;
}
if (!$home) {
  $lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if (!in_array($a, ['lightning', 'nowcast', 'alerts'], true) || $lat === false || $lon === false || $lat === null || $lon === null || abs($lat) > 90 || abs($lon) > 180)
    $out(['ok' => false, 'reason' => 'bad request'], 400);
  // 0.1° (~10 km) is fine for rain and lightning; alerts are issued per town, and a 10 km shift can land in the next town or the
  // sea (Tokyo 35.68,139.76 → 35.7,139.8 lost its advisory), so alerts keep 0.01° (~1 km: what the page sends anyway)
  $place = $a === 'alerts' ? sprintf('%.2f,%.2f', round($lat, 2), round($lon, 2)) : sprintf('%.1f,%.1f', round($lat, 1), round($lon, 1));
}

// Saved copies live in the pws_cache database (lib/cache.php); without it we need the xw_cache/ folder, and with neither we refuse
// to call the API (every visit would cost accesses).
require_once __DIR__ . '/lib/cache.php'; require_once __DIR__ . '/lib/lightning.php';
if (!cache_db() && !cache_file('probe')) $out(['ok' => false, 'reason' => 'no cache: database and xw_cache folder both unavailable'], 500);
// The station in Japan: JMA's free strike data decides whether a look at Xweather (10 accesses) is worth it (lib/jmafeed.php, 2027-01-01). Quiet = answered here.
if ($a === 'lightning' && $home) {
  require_once __DIR__ . '/lib/jmafeed.php';
  try { $quiet = lt_quiet(); } catch (Throwable $e) { $quiet = null; }
  if ($quiet === true) {
    $arr = ['ok' => true, 'count' => 0, 'radiusKm' => 50]; if ($t = lt_tally()) $arr['tally'] = $t;
    $out($arr);
  }
}
$key = "xw:$a:" . ($a === 'roads' ? $roadPlace : $place);   // one saved copy per action and place (changing the road never serves the old answer)
$q = '&client_id=' . rawurlencode($id) . '&client_secret=' . rawurlencode($secret);
$url = $a === 'alerts' ? "$base/alerts/$place?limit=10$q"
     : ($a === 'aq' ? "$base/airquality/$place?format=json$q"
     : ($a === 'nowcast' ? "$base/conditions/$place?filter=minutelyprecip$q"
     : ($a === 'roads' ? "$base/roadweather/conditions/$roadPlace?$q" : "$base/lightning/closest?p=" . rawurlencode($place) . "&radius=50km&limit=1000$q")));   // 1000 = the most one standard query returns; same cost as 1
$got = cache_remember($key, 'xweather', function () use ($url, $a, $home) {
  $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]));
  $cost = cache_note_xweather($http_response_header ?? []);
  $j = is_string($res) ? json_decode($res, true) : null;
  if (!is_array($j)) return null;                                  // unreachable: serve the last copy (marked stale) if there is one
  [$arr, $ttl] = xw_reduce($a, $j);
  if ($a === 'lightning' && $home && $arr['ok']) {                 // station: log the strikes (and this check), then add the totals
    $r = $j['response'] ?? []; lt_record(is_array($r) && !isset($r['id']) ? $r : [$r], defined('LT_SRC') ? LT_SRC : 'web');   // LT_SRC 'nas' = tools/every_minute.php
    if ($t = lt_tally()) $arr['tally'] = $t;
  }
  return [json_encode($arr), $ttl, $cost];
}, ['home' => $home, 'ipLimit' => !$home, 'failBody' => '{"ok":false,"reason":"unavailable"}']);
if (!$got) $out(['ok' => false, 'reason' => 'unavailable']);
if ($got['stale']) { $j = json_decode($got['body'], true); $j['stale'] = true; echo json_encode($j); exit; }
echo $got['body']; exit;
