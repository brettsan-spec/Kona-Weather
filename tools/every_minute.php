<?php
// tools/every_minute.php — the site's every-minute task (renamed from lightning_watch.php on 2026-12-05, when it had grown beyond
// lightning; tools/lightning_watch.php is now a one-line stand-in that runs this file, so an old Task Scheduler command keeps working).
// Run it EVERY MINUTE from Synology DSM > Control Panel > Task Scheduler > Create > Scheduled Task > User-defined script (run as root;
// Schedule: daily, Frequency every minute, Last run time 23:59; every 5 minutes also works, with a little less overlap; shared hosts often allow only every 15, see task_every() in lib/health.php), e.g.:
//   /usr/local/bin/php82 /volume1/web/pws/tools/every_minute.php
// It needs a PHP with the MySQL driver (pdo_mysql): on the owner's NAS the plain "php" (/usr/bin/php 8.1, DSM's own) has none, so the
// task uses Web Station's PHP 8.2 by its full path (found 2026-12-03). -v prints what each job did, and the PHP and the driver when the
// database can't be reached. Command line only (tools/.htaccess blocks the web). Its jobs, in order:
//  1. Troubleshooting checks for the admin area (lib/health.php health_run, 2026-12-05): writes an event to admin_data/health.jsonl
//     when the live uploads stop or come back, the history database stops getting rows, an outside service stops answering, or the
//     console loses contact / reports a low battery. Runs also without an Xweather key or lightning tables.
//  2. Snow log (lib/jmasnow.php, 2026-12-05; Japan only): JMA's hourly snow depth / new snow / rain gauge into pws_cache.snow_hour.
//  2b. Forecast check (lib/fclog.php, 2026-12-13): this morning's forecasts from several sources and, after each day, the real values.
//  2c. History copy (lib/histlog.php, 2026-12-27): while the admin Station link page has started it, up to 20 s a minute of copying the
//      OLD history from CumulusMX's database into the site's own Monthly / Dayfile tables, until done.
//  3. At the very end, so they never delay the rest: the alerts on visitors' phones (lib/alerts.php, 2026-12-31), the Discord weather cards (lib/discord.php, 2026-12-17), the strike map background (lib/ltmap.php), built once when lightning_data/map.json
//     is missing or the station moved; the airport list, once a month, and Windy's station list, once a day with a Windy key
//     (lib/lists.php, 2026-12-16; they used to need their own monthly and daily tasks).
//  4. Lightning log (owner's request 2026-12-03): keeps it complete while nobody has the page open. Xweather's standard plan only shows
//     the last 5 minutes of lightning, so strikes are only counted while something checks. Most minutes it does nothing and makes no
//     outside call. It only checks while thunder is possible:
//       - strikes were logged in the last 30 minutes, or
//       - the Xweather hourly forecast (the page's own saved copy; refreshed here at most once an hour, 1 access) shows thunder in the next 3 hours, or
//       - JMA has a thunderstorm advisory (code 14) in force for the station's town (station_config.php jma_area; free, same saved copy as warnings.php).
//     The check goes through xweather.php, so the page and this task share one saved answer (4 min): never two calls for the same
//     minutes. Cost while thunder is possible: 10 accesses per check, about 130-150 an hour, out of the home page's share of 5,000/day.
//     Needs the pws_cache database with the lightning tables (tools/cache_setup.sql).
// Also started by tick.php (2026-12-24): an outside timer service calling the site's secret timer address (admin area → Scheduled task), for
// hosts that run cron only every 15 minutes. tick.php defines EM_VIA 'web' after checking the address; nothing else may run this file over the web.
if (PHP_SAPI !== 'cli' && !defined('EM_VIA')) { http_response_code(403); exit; }
$root = dirname(__DIR__);
// One run at a time (2026-12-24): the server's own task and the outside timer may both be set up. tick.php holds the lock already; on the
// command line a run that finds it taken stops at once. The file may belong to root (NAS task): a read-only handle can still lock it.
if (!defined('EM_VIA')) { $emLf = "$root/admin_data/every-minute.lock"; $emL = @fopen($emLf, 'c') ?: @fopen($emLf, 'r');
  if ($emL && !flock($emL, LOCK_EX | LOCK_NB)) { if (in_array('-v', $argv ?? [], true)) echo "another run is busy (the server's task or the outside timer): try again in a minute\n"; exit(0); }
  if ($emL && function_exists('posix_getuid') && posix_getuid() === 0) { @chmod($emLf, 0644); @chown($emLf, fileowner("$root/admin_data")); } }
require_once "$root/lib/station.php"; require_once "$root/lib/cache.php"; require_once "$root/lib/lightning.php";
require_once "$root/lib/secrets.php";                                         // keys set in the admin area win over the file
$v = in_array('-v', $argv ?? [], true);   // php every_minute.php -v  prints what each job did (for testing by hand)
if ($v) ob_start();                 // hold the printed lines until the end, so xweather.php can still set its headers (no "headers already sent" warnings)
// Troubleshooting log first (2026-12-05, lib/health.php): live uploads, history rows, outside services, console. Runs every minute,
// also without an Xweather key or lightning tables, and a failure there never stops the lightning check.
try { require_once "$root/lib/health.php"; health_run($v, defined('EM_OLD_NAME')); } catch (Throwable $e) { if ($v) echo 'health: ' . $e->getMessage() . "\n"; }
// History copy (2026-12-27): only while started on the admin Station link page; nothing to do = no database connection at all
try { require_once "$root/lib/histlog.php"; if (($hi = hist_rd('hist-import.json')) && !empty($hi['on']) && empty($hi['done'])) { $hn = hist_import_step(20); if ($v) echo "history copy: $hn rows\n"; } } catch (Throwable $e) { if ($v) echo 'history copy: ' . $e->getMessage() . "\n"; }
// Files an earlier version (29 Dec 2026) left readable for the folder's owner only: open them for the web pages, once
foreach (['hist-import.json', 'hist-state.json', 'rxcheck.json'] as $ff) { $ff = "$root/admin_data/$ff"; if (is_file($ff) && (@fileperms($ff) & 0044) !== 0044) @chmod($ff, 0644); }
// The first own day's average temperature, once after the copy (2026-12-29, lib/histlog.php)
try { if (($ha = hist_first_avg()) !== '' && $v) echo "history: $ha\n"; } catch (Throwable $e) { if ($v) echo 'history: ' . $e->getMessage() . "\n"; }
// What the privacy page promises (2026-12-31): yesterday's scrambled visitor addresses go, feedback older than 12 months too
try { require_once "$root/lib/feedback.php"; vis_tidy(); $fn = fb_tidy(); if ($v && $fn) echo "feedback: $fn old messages deleted\n"; } catch (Throwable $e) { if ($v) echo 'tidy: ' . $e->getMessage() . "\n"; }
// Snow log (2026-12-05, lib/jmasnow.php): asks JMA at most every 5 min (saved answer) and writes new hourly rows to snow_hour, so
// "Snowfall this winter" keeps counting with no page open. Off when station_config has no jma_snow / jma_precip.
try { require_once "$root/lib/jmasnow.php"; $sn = snow_data(); if ($v) echo 'snow: ' . (!empty($sn['off']) ? 'off' : (!empty($sn['ok']) ? 'depth ' . ($sn['snow']['depth'] ?? '-') . ' cm' . (!empty($sn['season']) ? ', logged since ' . $sn['season']['from'] : ' (log empty or no snow_hour table)') : 'no answer')) . "\n"; } catch (Throwable $e) { if ($v) echo 'snow: ' . $e->getMessage() . "\n"; }
// Forecast check (2026-12-13, lib/fclog.php): once a day after 06:00 saves what Xweather, the JMA models, ECMWF and GFS forecast for the
// next 7 days; after each day, the station's real high / low / rain. Read by the admin area's Forecast check page. No Xweather call
// most days (the page's saved copies), one Open-Meteo request a day.
try { require_once "$root/lib/fclog.php"; fc_run($v); } catch (Throwable $e) { if ($v) echo 'forecast check: ' . $e->getMessage() . "\n"; }
// Discord (2026-12-17, lib/discord.php): each switched-on channel gets the weather card once a day at its time. At the end of the run
// (registered first, so before the map and the lists): a slow answer from Discord never delays this minute's lightning check.
// Alerts on visitors' phones (2026-12-31, lib/alerts.php) come first: they matter most when minutes count.
register_shutdown_function(function () use ($root, $v) { try { require_once "$root/lib/alerts.php"; al_run($v); } catch (Throwable $e) { if ($v) echo 'alerts: ' . $e->getMessage() . "\n"; } });
register_shutdown_function(function () use ($root, $v) { try { require_once "$root/lib/discord.php"; dc_run($v); } catch (Throwable $e) { if ($v) echo 'discord: ' . $e->getMessage() . "\n"; }
  try { require_once "$root/lib/rxcheck.php"; rx_run($v); } catch (Throwable $e) { if ($v) echo 'reception: ' . $e->getMessage() . "\n"; }   // the console's reception, every 15 min (2026-12-29); here because a silent logger takes up to 10 s
  try { require_once "$root/lib/dcapp.php"; dc_app_sync(false, $v); } catch (Throwable $e) { if ($v) echo 'discord /weather: ' . $e->getMessage() . "\n"; } });   // the /weather command, registered again when it changed
// The strike map's background (lib/ltmap.php, 2026-12-05): built by itself when it is missing or the station moved; a failed try is repeated after 10 min, 1 h, 3 h, then daily.
// Runs at the very end (also after the early exits below), so a slow answer from the map service never delays this minute's lightning check.
register_shutdown_function(function () use ($root, $v) { try { require_once "$root/lib/ltmap.php"; ltmap_auto($v); } catch (Throwable $e) { if ($v) echo 'map background: ' . $e->getMessage() . "\n"; } });
// The airport list (monthly) and Windy's station list (daily), after the map: lib/lists.php, 2026-12-16.
register_shutdown_function(function () use ($root, $v) { try { require_once "$root/lib/lists.php"; lists_auto($v); } catch (Throwable $e) { if ($v) echo 'lists: ' . $e->getMessage() . "\n"; } });
// The weekly copy of the databases into admin_data/db-backups/ (2026-12-29, lib/dbcopy.php): last of all, it can take a while with many years of readings
register_shutdown_function(function () use ($root, $v) { try { require_once "$root/lib/dbcopy.php"; dbk_auto($v); } catch (Throwable $e) { if ($v) echo 'history copy to file: ' . $e->getMessage() . "\n"; }
  try { require_once "$root/lib/cloud.php"; cloud_auto($v); } catch (Throwable $e) { if ($v) echo 'cloud copy: ' . $e->getMessage() . "\n"; } });   // and on to Dropbox / Google Drive when connected (lib/cloud.php)
$cfg = secrets_apply('xweather', is_file("$root/xweather_config.php") ? (array)(require "$root/xweather_config.php") : []);
$id = $cfg['client_id'] ?? ''; $secret = $cfg['client_secret'] ?? '';
if ($id === '' || $secret === '' || strpos($id . $secret, 'PASTE') !== false) exit(0);
if (!db_cfg('cache')) { if ($v) echo "lightning: no cache database set up, so strikes aren't logged\n"; exit(0); }   // a site without a database (2026-12-16): nothing wrong
if (!cache_db()) {
  if (defined('STDERR')) fwrite(STDERR, "every_minute: pws_cache database not reachable\n");
  // -v: say why. The NAS often has several PHPs; the one called "php" on the command line may lack the MySQL driver (pdo_mysql)
  // that the website's PHP has. The error text names the user at most, never the password.
  if ($v) {
    echo 'PHP ' . PHP_VERSION . ' (' . PHP_BINARY . "), ini: " . (php_ini_loaded_file() ?: 'none') . "\n";
    echo 'pdo_mysql driver: ' . (extension_loaded('pdo_mysql') ? 'loaded' : 'MISSING') . "\n";
    if (extension_loaded('pdo_mysql')) {
      $c = db_cfg('cache'); echo 'login from ' . ($c['src'] === 'here' ? 'the admin area' : 'cache_config.php') . ', dsn: ' . preg_replace('/password=[^;]*/i', 'password=***', (string)($c['dsn'] ?? '')) . "\n"; $di = cache_db_info();
      if ($di['state'] === 'no') echo 'connection error: ' . $di['err'] . "\n";
      elseif ($di['state'] === 'miss') echo 'connected, but these tables are missing: ' . implode(', ', $di['miss']) . ($di['err'] ? ' (could not make them: ' . $di['err'] . ')' : '') . "\n";
      else echo "direct connection: OK (an earlier failure within the last minute paused it; try again in a minute)\n";
    }
  }
  exit(1);
}
$place = xw_place($cfg);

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
