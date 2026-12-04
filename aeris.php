<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Aeris/Xweather forecast proxy. Keeps credentials on the server, never in the page.
// The keys live in xweather_config.php (shared with xweather.php, blocked from the web by .htaccess, not in the repo), or are set in
// the admin area's Keys page (admin_data/keys.json, which wins: lib/secrets.php).
require_once __DIR__ . '/lib/secrets.php';
$cfgFile = __DIR__ . '/xweather_config.php';
$cfg = secrets_apply('xweather', is_file($cfgFile) ? (array)(require $cfgFile) : []);
$CLIENT_ID     = $cfg['client_id'] ?? '';
$CLIENT_SECRET = $cfg['client_secret'] ?? '';
if ($CLIENT_ID === '' || $CLIENT_SECRET === '' || strpos($CLIENT_ID . $CLIENT_SECRET, 'PASTE') !== false) {
  header('Content-Type: application/json'); http_response_code(500); echo '{"success":false}'; exit;
}
$PLACE         = $cfg['place'] ?? STATION_PLACE;   // station_config.php unless xweather_config.php sets one; fixed here so the proxy can't be used as an open relay
$CACHE_SECONDS = 1800;             // 30 min: keeps you well inside API limits

// Only these two requests are allowed, so the proxy still can't be used as an open relay.
//   (no parameters)          -> 14 daily periods  (the 5-day cards use the first 5, the 2-week view all 14; still 1 access)
//   ?filter=1hr&limit=96     -> hourly periods    (what the hourly breakdown uses)
$filter = (($_GET['filter'] ?? 'day') === '1hr') ? '1hr' : 'day';
$limit  = $filter === '1hr' ? max(1, min(96, (int)($_GET['limit'] ?? 96))) : 14;
// Visitor places (place picker): &lat=&lon=, checked and rounded to 0.1° (~10 km, so neighbours share one saved copy and exact
// positions are never sent on). Counted against the visitors' share of the Xweather allowance (CACHE_LIMITS in lib/cache.php),
// limited per visitor, and kept longer (daily 2 h, hourly 1 h; 1 access each). Hourly is always the full 96 hours for a place.
// When the share is used up this answers {"success":false} and the page uses Open-Meteo instead (wx.php?a=daily / hourly).
$home = !isset($_GET['lat']) && !isset($_GET['lon']);
if (!$home) {
  $lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
  if ($lat === false || $lon === false || $lat === null || $lon === null || abs($lat) > 90 || abs($lon) > 180) {
    header('Content-Type: application/json'); http_response_code(400); echo '{"success":false}'; exit;
  }
  $PLACE = sprintf('%.1f,%.1f', round($lat, 1), round($lon, 1));
  $CACHE_SECONDS = $filter === '1hr' ? 3600 : 7200;
  if ($filter === '1hr') $limit = 96;
}

header('Content-Type: application/json');
header('Cache-Control: public, max-age=300');
// Saved copy per request type in the pws_cache database (lib/cache.php; small files in xw_cache/ if the database is unreachable).
require __DIR__ . '/lib/cache.php';
$url = "https://data.api.xweather.com/forecasts/$PLACE?filter=$filter&limit=$limit"
     . "&client_id=" . urlencode($CLIENT_ID) . "&client_secret=" . urlencode($CLIENT_SECRET);
$got = cache_remember("xw:forecast:$filter:$limit:$PLACE", 'xweather', function () use ($url, $CACHE_SECONDS) {
  $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
  $cost = cache_note_xweather($http_response_header ?? []);
  return is_string($res) && strpos($res, '"success":true') !== false ? [$res, $CACHE_SECONDS, $cost] : null;
}, ['home' => $home, 'ipLimit' => !$home]);
if (!$got) { http_response_code(502); echo '{"success":false}'; exit; }   // nothing saved yet and Xweather is down
echo $got['body'];                                                          // a stale copy is served as-is when Xweather is down
