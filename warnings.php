<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Weather warning proxy: fetches the JMA (Japan Meteorological Agency) warning feed for Akita Prefecture and
// serves it from your own site, cached for 2 minutes. The URL is fixed here so it can't be used as an open relay.
$URL   = JMA_FEED;   // the station's prefecture feed (station_config.php)
$CACHE = __DIR__ . '/jma_warn_cache.json';
$TTL   = 120;

header('Content-Type: application/json');
header('Cache-Control: no-store');

// When JMA last really answered (the saved copy's time): the page says so when its warnings are no longer confirmed
$seen = function () use ($CACHE) { clearstatcache(); header('X-Checked-At: ' . (is_file($CACHE) ? filemtime($CACHE) : time())); };
if (is_file($CACHE) && time() - filemtime($CACHE) < $TTL) { $seen(); readfile($CACHE); exit; }

$res = @file_get_contents($URL, false, stream_context_create(['http' => [
  'timeout' => 8,
  'header'  => PWS_UA,
]]));

if ($res === false || $res === '' || json_decode($res) === null) {
  if (is_file($CACHE)) { $seen(); readfile($CACHE); exit; }   // serve the last good copy if JMA is unreachable
  http_response_code(502); echo '[]'; exit;
}
file_put_contents($CACHE, $res, LOCK_EX); header('X-Checked-At: ' . time());
echo $res;
