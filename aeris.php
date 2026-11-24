<?php
// Aeris/Xweather forecast proxy. Keeps credentials on the server, never in the page.
// The keys live in xweather_config.php (shared with xweather.php, blocked from the web by .htaccess, not in the repo).
$cfgFile = __DIR__ . '/xweather_config.php';
if (!is_file($cfgFile)) { header('Content-Type: application/json'); http_response_code(500); echo '{"success":false}'; exit; }
$cfg = require $cfgFile;
$CLIENT_ID     = $cfg['client_id'] ?? '';
$CLIENT_SECRET = $cfg['client_secret'] ?? '';
if ($CLIENT_ID === '' || $CLIENT_SECRET === '' || strpos($CLIENT_ID . $CLIENT_SECRET, 'PASTE') !== false) {
  header('Content-Type: application/json'); http_response_code(500); echo '{"success":false}'; exit;
}
$PLACE         = $cfg['place'] ?? '40.30,140.27';   // fixed here so the proxy can't be used as an open relay
$CACHE_SECONDS = 1800;             // 30 min: keeps you well inside API limits

// Only these two requests are allowed, so the proxy still can't be used as an open relay.
//   (no parameters)          -> 5 daily periods   (what the 5-day cards use)
//   ?filter=1hr&limit=96     -> hourly periods    (what the hourly breakdown uses)
$filter = (($_GET['filter'] ?? 'day') === '1hr') ? '1hr' : 'day';
$limit  = $filter === '1hr' ? max(1, min(96, (int)($_GET['limit'] ?? 96))) : 5;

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
}, ['home' => true]);
if (!$got) { http_response_code(502); echo '{"success":false}'; exit; }   // nothing saved yet and Xweather is down
echo $got['body'];                                                          // a stale copy is served as-is when Xweather is down
