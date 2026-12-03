<?php
// Keeps the station's lightning log complete while nobody has the page open (owner's request 2026-12-03). Xweather's standard plan
// only shows the last 5 minutes of lightning, so strikes are only counted while something checks. The page checks while thunder is
// possible; this task does the same from the NAS. Run it EVERY MINUTE from Synology DSM > Control Panel > Task Scheduler > Create >
// Scheduled Task > User-defined script (Schedule: daily, Frequency every minute; if your DSM only offers every 5 minutes that also
// works, with a little less overlap between checks), e.g.:
//   php /volume1/web/pws/tools/lightning_watch.php
// Most minutes it does nothing and makes no outside call. It only checks for lightning while thunder is possible:
//   - strikes were logged in the last 30 minutes, or
//   - the Xweather hourly forecast (the page's own saved copy; refreshed here at most once an hour, 1 access) shows thunder in the next 3 hours, or
//   - JMA has a thunderstorm advisory (code 14) in force for the station's town (station_config.php jma_area; free, same saved copy as warnings.php).
// The check itself goes through xweather.php, so the page and this task share one saved answer (4 min): never two calls for the same
// minutes. Cost while thunder is possible: 10 accesses per check, about 130-150 an hour, out of the home page's share of 5,000/day.
// Needs the pws_cache database with the lightning tables (tools/cache_setup.sql). Command line only (tools/.htaccess blocks the web).
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$root = dirname(__DIR__);
require_once "$root/lib/station.php"; require_once "$root/lib/cache.php"; require_once "$root/lib/lightning.php";
if (!is_file("$root/xweather_config.php")) exit(0);
$cfg = require "$root/xweather_config.php";
$id = $cfg['client_id'] ?? ''; $secret = $cfg['client_secret'] ?? '';
if ($id === '' || $secret === '' || strpos($id . $secret, 'PASTE') !== false) exit(0);
if (!cache_db()) { fwrite(STDERR, "lightning_watch: pws_cache database not reachable\n"); exit(1); }
$place = $cfg['place'] ?? STATION_PLACE;
$v = in_array('-v', $argv, true);   // php lightning_watch.php -v  prints why it did or didn't check (for testing by hand)

$why = '';
if (lt_recent(1800) > 0) $why = 'strikes in the last 30 min';

// Thunder in the next 3 hours of the Xweather hourly forecast. Same saved copy and request as aeris.php?filter=1hr&limit=96 (what the
// page asks for); when it is older than an hour this refreshes it (1 access), so a quiet day costs at most 24 accesses.
if (!$why) {
  $k = "xw:forecast:1hr:96:$place"; $row = cache_get($k); $body = $row ? $row['body'] : null;
  if (!$row || $row['fetched_at'] < time() - 3600) {
    $url = "https://data.api.xweather.com/forecasts/$place?filter=1hr&limit=96&client_id=" . urlencode($id) . '&client_secret=' . urlencode($secret);
    $got = cache_remember($k, 'xweather', function () use ($url) {
      $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
      $cost = cache_note_xweather($http_response_header ?? []);
      return is_string($res) && strpos($res, '"success":true') !== false ? [$res, 1800, $cost] : null;
    }, ['home' => true]);
    if ($got) $body = $got['body'];
  }
  $j = $body ? json_decode($body, true) : null; $n = 0;
  foreach (($j['response'][0]['periods'] ?? []) as $p) {
    if ((int)($p['timestamp'] ?? 0) + 3600 <= time()) continue;          // hours already over
    if (preg_match('/thunder|storm/i', ($p['weatherPrimary'] ?? '') . ' ' . ($p['weather'] ?? ''))) { $why = 'thunder in the hourly forecast'; break; }
    if (++$n >= 3) break;
  }
}

// JMA thunderstorm advisory (code 14) for the station's town. warnings.php keeps the feed in jma_warn_cache.json; refreshed here when
// older than 10 minutes (JMA is free). Both the current (class20Items) and the older (areaTypes) layouts are read, like hero-warnings.js.
if (!$why && JMA_FEED !== '' && JMA_AREA !== '') {
  $f = "$root/jma_warn_cache.json";
  if (!is_file($f) || time() - filemtime($f) > 600) {
    $res = @file_get_contents(JMA_FEED, false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
    if (is_string($res) && $res !== '' && json_decode($res) !== null) @file_put_contents($f, $res, LOCK_EX);
  }
  $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  foreach ((isset($j[0]) ? $j : [$j]) as $el) {
    $kinds = [];
    foreach (($el['warning']['class20Items'] ?? []) as $it) if (($it['areaCode'] ?? '') === JMA_AREA) $kinds = array_merge($kinds, $it['kinds'] ?? []);
    foreach (($el['areaTypes'][1]['areas'] ?? []) as $ar) if (($ar['code'] ?? '') === JMA_AREA) $kinds = array_merge($kinds, $ar['warnings'] ?? []);
    foreach ($kinds as $kd) if (str_pad((string)($kd['code'] ?? ''), 2, '0', STR_PAD_LEFT) === '14' && !preg_match('/解除|発表警報・注意報はなし/u', (string)($kd['status'] ?? ''))) $why = 'JMA thunderstorm advisory';
  }
}

if (!$why) { if ($v) echo "no thunder expected: nothing to do\n"; exit(0); }
if ($v) echo "checking: $why\n";
// The check: xweather.php?a=lightning for the station, run in this process. It answers from the saved copy while that is under
// 4 minutes old, otherwise asks Xweather and logs the strikes (marked 'nas' in lightning_check).
define('LT_SRC', 'nas');
$_GET = ['a' => 'lightning']; $_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
if (!$v) ob_start(fn() => '');   // the page's JSON isn't needed here
require "$root/xweather.php";
