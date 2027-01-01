<?php
/* =============================================================================
   admin/lib/status.php — the read-only status page's checks (admin step 1, 2026-12-04). Web-blocked by admin/lib/.htaccess.
   Each check gives [name, state, text, hint, links]: state 'ok' (working), 'warn' (worth a look), 'bad' (broken), 'info' (nothing to
   judge) or 'upd' (a newer CumulusMX exists). The only outside call: GitHub's latest CumulusMX release, at most every 12 h (st_cmx_latest).
   Only reads: file times, the request counters and logs in the pws_cache database, and whether settings files exist. Never shows
   a key, password or other secret, only whether one is set.
   ============================================================================= */
// state 'upd' = an update is available (red "Update" badge, but not counted as a problem); links = [[text, https url (opens in a new tab) or ./?p=page], …]; the badge opens the first one
require_once dirname(__DIR__, 2) . '/lib/health.php';   // troubleshooting log + console details

// Recent activity = the admin change log (log.jsonl + log.old.jsonl) and the troubleshooting log (health.jsonl), newest first.
// k: 'adm' (admin change or sign-in), 'down' (a problem started), 'up' (it was fixed)
function act_entries(): array {
  $out = [];
  foreach (['log.old.jsonl', 'log.jsonl'] as $n) foreach (@file(ad_path($n), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
    $e = json_decode($l, true); if (is_array($e) && isset($e['t'], $e['what'])) $out[] = ['t' => (int)$e['t'], 'k' => 'adm', 'what' => (string)$e['what'], 'ip' => (string)($e['ip'] ?? '')];
  }
  foreach (health_read() as $e) $out[] = ['t' => (int)$e['t'], 'k' => ($e['k'] ?? '') === 'up' ? 'up' : 'down', 'what' => (string)$e['what'], 'ip' => ''];
  usort($out, fn($a, $b) => $b['t'] <=> $a['t']);
  return $out;
}
function st_item(string $name, string $state, string $text, string $hint = '', array $links = []): array { return compact('name', 'state', 'text', 'hint', 'links'); }
function st_age_state(?int $ts, int $ok, int $warn): string { if (!$ts) return 'bad'; $a = time() - $ts; return $a <= $ok ? 'ok' : ($a <= $warn ? 'warn' : 'bad'); }
function st_cfg(string $file, string $guard, array $keys): ?array {   // a settings file's values, read only to see if they are filled in
  $f = dirname(__DIR__, 2) . '/' . $file; if (!is_file($f)) return null;
  if (!defined($guard)) define($guard, true);
  try { $c = require $f; return is_array($c) ? $c : []; } catch (Throwable $e) { return []; }
}
// Newest CumulusMX release on GitHub (owner's request 2026-12-05): GitHub's "latest release" (never pre-releases or drafts), asked at
// most every 12 h (GitHub allows 60 requests an hour without a login) and kept in admin_data/cmx-release.json; after a failed try,
// the last answer is used and GitHub is asked again in 1 h. Returns ['build' => 5032, 'version' => '5.3.1', 'page' => url, 'zip' => url|null, 'at' => unix] or null.
function st_cmx_latest(): ?array {
  $c = ad_read('cmx-release.json'); $tried = (int)($c['tried'] ?? 0);
  $wait = $tried && $tried === (int)($c['at'] ?? 0) ? 43200 : 3600;        // last try worked: 12 h; it failed: try again after 1 h
  if ($c && time() - $tried < $wait) return !empty($c['build']) ? $c : null;
  $r = @file_get_contents('https://api.github.com/repos/cumulusmx/CumulusMX/releases/latest', false,
    stream_context_create(['http' => ['timeout' => 6, 'ignore_errors' => true, 'header' => PWS_UA . "Accept: application/vnd.github+json\r\n"]]));
  $j = is_string($r) ? json_decode($r, true) : null; $now = time();
  if (is_array($j) && preg_match('/^b?(\d{4,6})$/', (string)($j['tag_name'] ?? ''), $m) && empty($j['prerelease']) && empty($j['draft'])) {
    $zip = null; foreach ((array)($j['assets'] ?? []) as $a) if (preg_match('/^CumulusMXDist\d+\.zip$/', (string)($a['name'] ?? '')) && str_starts_with((string)($a['browser_download_url'] ?? ''), 'https://github.com/')) $zip = $a['browser_download_url'];
    $page = str_starts_with((string)($j['html_url'] ?? ''), 'https://github.com/cumulusmx/') ? $j['html_url'] : 'https://github.com/cumulusmx/CumulusMX/releases/latest';
    $c = ['build' => (int)$m[1], 'version' => preg_match('/(\d+\.\d+\.\d+)/', (string)($j['name'] ?? ''), $v) ? $v[1] : '', 'page' => $page, 'zip' => $zip, 'at' => $now, 'tried' => $now];
  } else { $c = $c ?: []; $c['tried'] = $now; }                            // keep the last good answer
  ad_write('cmx-release.json', $c);
  return !empty($c['build']) ? $c : null;
}
function st_filled($v): bool { return is_string($v) && $v !== '' && !preg_match('/PASTE|your[-_]|CHANGE-ME|any-long-random/i', $v); }

function status_sections(): array {
  $root = dirname(__DIR__, 2); $out = []; require_once "$root/lib/secrets.php";

  // ---------------- Live data ----------------
  $L = [];
  $rt = station_cmx_file(); $rn = STATION_LIVE_PATH !== '' ? STATION_LIVE_PATH : 'data/realtimegauges.txt';
  // No station (admin Station page, 2026-12-16): nothing arrives from CumulusMX and no history database is needed; say where the weather comes from instead
  if (!STATION_LIVE) $L[] = st_item('Weather from', 'ok', 'outside services (no station)', 'Current weather and history come from Open-Meteo, and temperature and humidity from a nearby station when a Windy or Xweather key is set. Change it on the Station page.');
  if (STATION_LIVE && STATION_SRC === 'link') {                          // the station sends directly (2026-12-27): that is the live source; CumulusMX's file below is only the fallback
    $lf = "$root/admin_data/push-live.json"; $lm = is_file($lf) ? (int)filemtime($lf) : 0;
    $L[] = st_item('Live readings (Station link)', $lm ? st_age_state($lm, 180, 900) : 'bad', $lm ? 'last reading ' . ago_txt($lm) . ' (' . st_time($lm, 'H:i:s') . ')' : 'nothing has arrived yet',
      $lm && st_age_state($lm, 180, 900) === 'ok' ? '' : 'Check the Station link page: is the station (or its Wi-Fi logger) sending?');
    // CumulusMX is only mentioned while it runs beside us (owner 2026-12-29): with a WiFiLogger the two fight over the one connection, elsewhere it is harmless
    require_once "$root/lib/rxcheck.php"; $pin = ad_read('push-in.json') ?? []; $wfl = ($pin['fmt'] ?? '') === 'wfl';
    if ($cm = rx_cmx()) $L[] = $wfl ? st_item('CumulusMX is running too', 'warn', 'it sent its file ' . ago_txt($cm), 'It uses the same logger as this site, so readings can stop or go missing. Stop CumulusMX on the computer that runs it (and check that it doesn\'t start by itself), or go back to it on the Move from CumulusMX page. The reception check waits until then.')
      : st_item('CumulusMX is running too', 'info', 'it sent its file ' . ago_txt($cm), 'Not a problem: the weather page uses its file if your station goes quiet for 5 minutes.');
    if ($wfl) {
      $rx = ad_read('rxcheck.json') ?? []; $why = rx_why($rx); $bad = ($rx['n'] ?? 0) >= RX_FAILS;
      if (rx_set() === '') $L[] = st_item('Reception check', 'info', 'not set up', 'Shows how well the console hears the outdoor sensors. Switch it on on the Station link page.');
      elseif (!$cm) $L[] = st_item('Reception check', $bad ? 'warn' : ($why || empty($rx['at']) ? 'info' : 'ok'), empty($rx['at']) ? 'no answer yet' : 'last answer ' . ago_txt((int)$rx['at']) . ' (' . st_time((int)$rx['at'], 'H:i') . ')' . ($why ? ', the last try failed' : ''), $why);
    }
  }
  // readings sent on to weather sites (admin Uploads page, lib/uploads.php, 2026-12-29)
  require_once "$root/lib/uploads.php";
  if ($uo = up_on()) { $ub = trim(implode(' ', array_map('up_bad', $uo)));
    $L[] = st_item('Uploads to weather sites', $ub !== '' ? 'warn' : 'ok', implode(' · ', array_map(fn($s) => UP_SITES[$s] . ' ' . (($t = up_state($s)['ok']) ? ago_txt($t) : 'nothing accepted yet'), $uo)), $ub); }
  if (!STATION_LIVE || STATION_SRC === 'link') {}                           // said above
  elseif (!@is_file($rt)) $L[] = st_item('CumulusMX live file', 'bad', $rn . ' not found', STATION_LIVE_PATH !== '' ? 'This place was chosen on the Station page. Did the file move, or may this site no longer read it?' : 'CumulusMX uploads this file every few seconds; check its "Internet → Web/FTP" settings.');
  else {
    $m = filemtime($rt); $j = json_decode((string)@file_get_contents($rt), true);
    $cs = st_age_state($m, 120, 900);
    $L[] = st_item('CumulusMX live file', $cs, 'updated ' . ago_txt($m) . ' (' . st_time($m, 'H:i:s') . ')' . (STATION_LIVE_PATH !== '' ? ' · read from ' . $rn : ''),
      $cs === 'ok' ? '' : 'Normally updated every few seconds. Is CumulusMX running, and can it reach the NAS?');
    if (is_array($j) && !empty($j['version'])) {
      $mine = trim($j['version'] . ' (b' . ($j['build'] ?? '?') . ')'); $rel = st_cmx_latest(); $b = (int)($j['build'] ?? 0);
      if (!$rel || !$b) $L[] = st_item('CumulusMX version', 'info', $mine . ($rel ? '' : ' · could not check GitHub for a newer version just now'));
      elseif ($rel['build'] > $b) $L[] = st_item('CumulusMX version', 'upd', $mine . ' · newer: ' . trim($rel['version'] . ' (b' . $rel['build'] . ')'),
        'Read the release notes first (some versions need extra steps), then update CumulusMX on the computer that runs it.',
        array_values(array_filter([['Release notes on GitHub', $rel['page']], $rel['zip'] ? ['Download ' . basename($rel['zip']), $rel['zip']] : null])));
      else $L[] = st_item('CumulusMX version', 'ok', $mine . ' · the newest version');
    }
  }
  $sc = STATION_LIVE ? db_hist() : null;
  if (!STATION_LIVE) $L[] = st_item('History database', 'info', 'not needed without a station');
  elseif ($sc === null) $L[] = st_item('History database', 'bad', 'not set up', 'Type its login on the Database page (installation guide, "Connect your station").');
  else {
    try {
      $db = new PDO((string)($sc['dsn'] ?? ''), (string)($sc['user'] ?? ''), (string)($sc['pass'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
      $last = $db->query('SELECT MAX(LogDateTime) FROM Monthly')->fetchColumn();
      $ts = $last ? (new DateTime((string)$last, new DateTimeZone(STATION_TZ)))->getTimestamp() : null;
      $L[] = st_item('History database', st_age_state($ts, 1200, 7200), $ts ? 'newest log entry ' . ago_txt($ts) . ' (' . st_time($ts, 'H:i') . ')' : 'no log entries yet',
        st_age_state($ts, 1200, 7200) === 'ok' ? '' : (STATION_SRC === 'link' ? 'This site writes a row every 5 minutes while readings arrive. See the History section of the Station link page.' : 'CumulusMX writes a row every few minutes (MySQL settings → Monthly log). Check that it is enabled and connected.'));
    } catch (Throwable $e) { $L[] = st_item('History database', 'bad', 'cannot connect', 'Check its login on the Database page' . ($sc['src'] === 'file' ? ' or in stats_config.php' : '') . ', and that the database server is running.'); }
  }
  $out[] = ['Live data', $L];

  // ---------------- Outside services ----------------
  $S = [];
  require_once "$root/lib/cache.php";
  $di = cache_db_info();                                                   // looks at the tables again (and makes missing ones) on every view
  $db = cache_db();
  require_once "$root/lib/secrets.php";                                    // keys from the admin area's Keys page win over the files
  $xc = secrets_apply('xweather', st_cfg('xweather_config.php', 'XWEATHER_API', []) ?? []);
  $S[] = st_filled($xc['client_id'] ?? '') && st_filled($xc['client_secret'] ?? '') ? st_item('Xweather key', 'ok', 'set')
       : st_item('Xweather key', STATION_LIVE ? 'warn' : 'info', 'not set: the forecast comes from Open-Meteo', 'Optional. It adds rain in the next hour, lightning, official warnings (outside Japan, the USA and Europe) and the air-quality map: add it on the Keys page.');
  $tal = $db ? null : cache_tally(fn(&$T) => $T);                         // without a database the counters are in xw_cache/_budget.json
  if (!$db && !is_array($tal)) $S[] = st_item('Requests today', 'warn', 'not counted: no database, and xw_cache/ is not writable', 'See "Cache database" and the folders below.');
  else {
    try {
      $use = []; $left = null;
      if ($tal) { $use = array_map('intval', (array)($tal['d'] ?? [])); $left = isset($tal['l']) ? (int)$tal['l'] : null; }
      else { $day = 'd' . gmdate('Ymd'); $q = $db->prepare('SELECT src, period, calls FROM api_budget WHERE period IN (?, ?)'); $q->execute([$day, 'l' . gmdate('Ymd')]);
      foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) { if ($r['period'][0] === 'l') { if ($r['src'] === 'xweather') $left = (int)$r['calls']; } else $use[$r['src']] = (int)$r['calls']; } }
      $rs = 86400 - time() % 86400;                                       // seconds to the next 00:00 UTC; strtotime('tomorrow … UTC') took the station's date (27 h at 07:00 in Japan, 2027-01-01)
      $resetIn = 'at ' . (new DateTime('@' . (time() + $rs)))->setTimezone(new DateTimeZone(STATION_TZ))->format('H:i') . ' station time, in about ' . ($rs < 5400 ? max(1, (int)round($rs / 60)) . ' min' : (int)round($rs / 3600) . ' h');
      foreach (CACHE_LIMITS as $src => $lim) {
        $u = $use[$src] ?? 0;
        if ($src === 'xweather') {                                          // the key's own plan (lib/xwplan.php): read from Xweather's answers, no extra request
          if (!secrets_xw_set()) continue;
          $XA = cache_limits('xweather', $u); [$wp, $wt, $wpct, $wst] = xw_words($XA, STATION_TZ);
          $S[] = st_item('Xweather plan', 'info', $wp, $XA['cfg']['over'] ? 'Going past the plan is allowed (Keys page). Xweather bills what goes past it, if your plan allows that.' : 'The site never goes past the plan (Keys page).');
          $S[] = st_item('Xweather requests today', $wst, $wt, $wst === 'ok' ? '' : ($XA['hard'] ? 'Nothing to do; or allow going past the plan on the Keys page, if your plan has that.' : 'Visitors\' places stop at ' . number_format($XA['visitors']) . '; the rest is kept for your own page. The day\'s count starts again ' . $resetIn . '.'));
          continue;
        }
        $pct = $lim['day'] ? $u / $lim['day'] : 0; $nm = ['xweather' => 'Xweather', 'openmeteo' => 'Open-Meteo', 'nominatim' => 'OpenStreetMap place names', 'windy' => 'Windy stations', 'noaa' => 'NOAA tides', 'nws' => 'US National Weather Service', 'acis' => 'US snow depth', 'slf' => 'SLF (snow, Switzerland)', 'smhi' => 'SMHI (snow, Sweden)', 'fmi' => 'FMI (snow, Finland)', 'eccc' => 'Canadian snow depth', 'nifc' => 'US wildfire list (NIFC)', 'meteoalarm' => 'MeteoAlarm (European warnings)'][$src] ?? $src;
        $S[] = st_item("$nm requests today", $pct < .7 ? 'ok' : ($pct < .9 ? 'warn' : 'bad'), number_format($u) . ' of ' . number_format($lim['day']) . ' (' . round($pct * 100) . ' %)'
          . ($src === 'xweather' && $left !== null ? ' · Xweather says ' . number_format($left) . ' left' : ''), $pct < .7 ? '' : "The day's count starts again $resetIn.");
      }
    } catch (Throwable $e) { $S[] = st_item('Requests today', 'warn', 'could not read the counters'); }
  }
  require_once "$root/lib/health.php"; $HS = health_state();
  foreach ((array)($HS['c'] ?? []) as $cid => $cs) if (str_starts_with((string)$cid, 'src:') && !empty($cs['down'])) {   // from the every-minute task
    $nm = HEALTH_SRC_NAMES[substr($cid, 4)] ?? substr($cid, 4);
    $S[] = st_item($nm, 'warn', 'not answering' . (!empty($cs['since']) ? ' (last good answer ' . health_when((int)$cs['since']) . ')' : ''), 'Usually a short outage on their side; visitors see the last saved copy. See Recent activity below.');
  }
  $wc = secrets_apply('windy', st_cfg('windy_config.php', 'WINDY_API', []) ?? []);
  $S[] = st_filled($wc['api_key'] ?? '') ? st_item('Windy key (optional)', 'ok', 'set') : st_item('Windy key (optional)', 'info', STATION_LIVE ? 'not set up: visitor places use model estimates only' : 'not set up: no readings from nearby stations', 'Optional: add it on the Keys page.');
  $out[] = ['Outside services', $S];

  // ---------------- Scheduled tasks (Synology Task Scheduler) ----------------
  $T = [];
  $ts = task_state($HS); $ran = $ts['ran']; $ev = $ts['every'];   // health_run() in tools/every_minute.php; the interval is measured
  $slow = [];                                                       // what a host that runs it rarely costs, only for what this site uses
  if ($ev > 330) {
    if (STATION_LIVE && secrets_xw_set() && db_cfg('cache')) $slow[] = 'The lightning log misses strikes while nobody has the page open: each run only sees the last 5 minutes.';
    require_once "$root/lib/discord.php"; $on = array_filter(dc_hooks(), fn($x) => $x['on']);
    if ($on) $slow[] = 'Discord cards' . (dc_ma_slow() ? '' : ', warnings') . ' and lightning messages can come up to ' . (int)ceil($ev / 60) . ' minutes late' . (dc_ma_slow() ? '; MeteoAlarm warnings are not sent to Discord at all (its rules allow at most 10 minutes\' delay)' : '') . '.';
    $slow[] = 'Problems are noticed later. Everything else, and the weather page itself, is not affected. Many shared hosts allow a run only every 5 to 15 minutes, whatever you choose in their control panel. An outside timer can run it every minute: see the Scheduled task page.';
  }
  $T[] = $ran ? st_item('Scheduled task (tools/every_minute.php)', ['ok' => $ev > 330 ? 'info' : 'ok', 'late' => 'warn', 'stopped' => 'bad'][$ts['state']], 'last run ' . ago_txt($ran) . ($ev ? ' · runs ' . task_every_txt($ev) : ''),
                  $ts['state'] === 'stopped' ? 'The task has stopped: check it in your host\'s Cron Jobs page or the NAS\'s Task Scheduler.' : ($ts['state'] === 'late' ? 'The last run is later than usual. If it doesn\'t come back by itself, check the task in your host\'s Cron Jobs page or the NAS\'s Task Scheduler.' : implode(' ', $slow)))
              : st_item('Scheduled task (tools/every_minute.php)', 'info', 'not running yet', 'Set it up as the installation guide shows, every minute or as often as your host allows; it also notices missed uploads and services that stop answering.');
  // Renamed 2026-12-05 (lightning_watch.php → every_minute.php): the old name still works through a stand-in, but say so until the NAS task is changed
  if ($ran && !empty($HS['oldname'])) $T[] = st_item('Every-minute task name', 'warn', 'still started as tools/lightning_watch.php (old name)',
      'It works, but please change the command in Task Scheduler to tools/every_minute.php (same PHP path). Then tools/lightning_watch.php can be deleted.');
  require_once __DIR__ . '/alertspage.php'; if ($x = ap_status()) $T[] = $x;   // alerts on visitors' phones, only while on
  // The two lists (lib/lists.php): the airport list ships with the site, the every-minute task renews both
  require_once "$root/lib/lists.php"; $ap = airports_src(); $al = lists_state(airports_dir());
  $fail = fn(array $s) => $s['err'] ? 'The last automatic try (' . ago_txt((int)$s['try']) . ') failed: ' . rtrim($s['err'], '. ') . '. ' : '';
  $T[] = !$ap ? st_item('Airport list', 'bad', 'missing', 'Copy the lib/airports/ folder from the download to the site again.')
    : st_item('Airport list (renewed monthly)', time() - $ap['built'] < 62 * 86400 ? 'ok' : 'info', 'made ' . ago_txt($ap['built']) . ($ap['own'] ? '' : ' (the copy that came with the site)'),
        time() - $ap['built'] < 35 * 86400 ? '' : $fail($al) . 'The every-minute task renews it by itself; an older list still works, only new airports are missing.');
  if (st_filled($wc['api_key'] ?? '')) {                                   // the list is only needed (and can only be built) with a key
    $wl = windy_file(); $ws = lists_state(dirname($wl)); $wa = is_file($wl) ? st_age_state(filemtime($wl), 2 * 86400, 4 * 86400) : 'warn';
    $T[] = st_item('Windy station list (renewed daily)', $wa, is_file($wl) ? 'made ' . ago_txt(filemtime($wl)) : 'not made yet',
      $wa === 'ok' ? '' : $fail($ws) . 'The every-minute task makes it by itself, within a few minutes of the key being set, then once a day.');
  }
  // Europe's warning areas (lib/meteoalarm.php)
  require_once "$root/lib/meteoalarm.php";
  if (ma_areas_wanted()) { $mb = ma_areas_built(); $ms = lists_state(ma_dir());
    $T[] = st_item('Map of Europe\'s warning areas (MeteoAlarm)', $mb ? 'ok' : ($ms['err'] ? 'warn' : 'info'), $mb ? 'checked ' . ago_txt($mb) : 'not made yet',
      time() - $mb < MA_EVERY + 5 * 86400 ? '' : $fail($ms) . ($mb ? 'The every-minute task looks for a newer one by itself; the old one still works.' : 'The every-minute task makes it by itself. Until then warnings for some European countries show as unavailable (only used without an Xweather key, or when Xweather doesn\'t answer).')); }
  // Strike map background (lib/ltmap.php): made once by the every-minute task, or by hand
  require_once "$root/lib/ltmap.php"; $mi = ltmap_info();
  $T[] = ltmap_fits($mi) ? st_item('Strike map background', 'ok', 'built ' . ago_txt((int)$mi['built']) . ' (' . $mi['places'] . ' towns)')
       : st_item('Strike map background', $mi['err'] ? 'warn' : 'info', $mi['built'] ? 'made for an earlier station position' : 'not built yet',
           ($mi['err'] ? 'The last automatic try (' . ago_txt((int)$mi['try']) . ') failed: ' . $mi['err'] . ' The every-minute task tries again by itself ' . (($ml = (int)$mi['try'] + ltmap_wait($mi['n']) - time()) < 120 ? 'within a few minutes' : ($ml < 5400 ? 'in about ' . (int)ceil($ml / 60) . ' minutes' : 'in about ' . (int)round($ml / 3600) . ' hours')) . '. '
                       : 'The every-minute task builds it by itself (tools/every_minute.php). ')
           . 'Until then the strike map shows the distance rings only. With a command line you can build it at once: php tools/build_lightning_map.php');
  if ($db) {
    try {
      $mid = (new DateTime('today', new DateTimeZone(STATION_TZ)))->getTimestamp();
      $nas = $db->query("SELECT MAX(ts) FROM lightning_check WHERE src = 'nas'")->fetchColumn();
      $any = $db->query('SELECT MAX(ts) FROM lightning_check')->fetchColumn();
      $q = $db->prepare('SELECT COUNT(*) FROM lightning_strike WHERE ts >= ?'); $q->execute([$mid]); $today = (int)$q->fetchColumn();
      // the task only checks while thunder is possible, so a long gap is normal: no warning colour for its age
      $T[] = st_item('Lightning checks (every-minute task)', $nas ? 'ok' : 'info', $nas ? 'last check by the task ' . ago_txt((int)$nas) . ' (' . st_time((int)$nas) . ')' : 'no check by the task yet',
        $nas ? (JMA_FEED !== '' ? 'It only asks Xweather while JMA\'s own network (free) sees lightning within 75 km, so days without checks are normal.' : 'It only checks while thunder is possible, so days without checks are normal.') : 'Normal until the first thunder risk. If thunder came and went, check the task (tools/every_minute.php, run with Web Station\'s PHP).');
      $T[] = st_item('Lightning today', 'info', number_format($today) . ' strike' . ($today === 1 ? '' : 's') . ' within 50 km' . ($any ? ' · last check ' . ago_txt((int)$any) : ''));
    } catch (Throwable $e) { $T[] = st_item('Lightning log', 'warn', 'tables not found', 'See "Cache database" below.'); }
    // Snow log (lib/jmasnow.php): hourly JMA rows written by the page and the every-minute task; only when a JMA station is set
    if (JMA_SNOW !== '' || JMA_PRECIP !== '') {
      try {
        $sl = $db->query('SELECT MAX(ts) FROM snow_hour')->fetchColumn();
        $T[] = st_item('Snow log (JMA, hourly)', $sl ? st_age_state((int)$sl, 3 * 3600, 12 * 3600) : 'info', $sl ? 'newest hour ' . ago_txt((int)$sl) . ' (' . st_time((int)$sl) . ')' : 'nothing logged yet',
          $sl && st_age_state((int)$sl, 3 * 3600, 12 * 3600) === 'ok' ? '' : 'The every-minute task (tools/every_minute.php) writes a row each hour. Run it with -v to see what it says about snow.');
      } catch (Throwable $e) { $T[] = st_item('Snow log (JMA, hourly)', 'warn', 'table not found', 'See "Cache database" below. Until then "Snowfall this winter" can\'t be shown.'); }
    }
  }
  $out[] = ['Scheduled tasks', $T];

  // ---------------- Server ----------------
  $V = [];
  $V[] = st_item('PHP', version_compare(PHP_VERSION, '8.0', '>=') ? 'ok' : 'warn', PHP_VERSION, version_compare(PHP_VERSION, '8.0', '>=') ? '' : 'PHP 8 or newer is recommended (Web Station → Script Language Settings).');
  foreach (['pdo_mysql' => 'databases', 'openssl' => 'outside services over HTTPS', 'mbstring' => 'text in other languages'] as $ext => $why)
    $V[] = st_item("PHP extension $ext", extension_loaded($ext) ? 'ok' : 'bad', extension_loaded($ext) ? 'on' : 'off', extension_loaded($ext) ? '' : "Needed for $why: switch it on in Web Station's PHP profile.");
  $V[] = $di === null ? st_item('Cache database', STATION_LIVE ? 'warn' : 'info', 'not set up: using files in xw_cache/ instead', 'Works without it. The lightning and snow logs and the day-by-day request counts need it: type its login on the Database page.')
       : ($di['state'] === 'ok' ? st_item('Cache database', 'ok', 'connected' . ($di['made'] ? '; made its tables just now' : ''))
       : ($di['state'] === 'miss' ? st_item('Cache database', array_intersect(CACHE_CORE, $di['miss']) ? 'bad' : 'warn', 'connected, but missing: ' . implode(', ', $di['miss']),
           'The site could not make ' . (count($di['miss']) === 1 ? 'this table' : 'these tables') . ' itself. Give its database user the CREATE right, or paste part 2 of tools/cache_setup.sql into phpMyAdmin (as the administrator).'
           . (array_intersect(CACHE_CORE, $di['miss']) ? ' Until then the site uses files in xw_cache/.' : ''))
         : st_item('Cache database', 'bad', 'cannot connect', 'Check its login on the Database page, or in cache_config.php if you use that file, and that the database exists.')));
  require_once "$root/lib/dbcopy.php"; require_once "$root/lib/cloud.php";
  if (db_cfg('cache') || db_cfg('stats')) {                              // the weekly copy and the last download (2026-12-29); the reminder itself is the callout above and counts here
    $bA = dbk_rd('dbbackup-auto.json'); $bJ = dbk_rd('dbbackup.json')[dbk_main()] ?? []; $bD = dbk_due(); $bB = trim(dbk_auto_bad() . ' ' . cloud_bad()); $bC = array_filter(array_map(fn($s) => ($t = cloud_state($s)['ok']) ? 'sent to ' . CLOUD[$s] . ' ' . ago_txt($t) : '', cloud_on()));
    $V[] = st_item('Weather history backup', $bD || $bB ? 'warn' : (empty($bJ['at']) && !$bC ? 'info' : 'ok'), implode(' · ', array_merge($bC, !empty($bJ['at']) ? ['downloaded ' . ago_txt((int)$bJ['at'])] : ($bC ? [] : ['not downloaded yet']))) . (!dbk_set()['auto'] ? ' · no weekly copies' : (empty($bA['ok']) ? ' · first weekly copy not made yet' : ' · weekly copy made ' . ago_txt((int)$bA['ok']))),
      trim(($bB !== '' ? $bB . ' ' : '') . ($bD ? 'Save it on the Backup page.' : '')));
  } elseif (cloud_on()) { $bB = cloud_bad(); $bC = array_filter(array_map(fn($s) => ($t = cloud_state($s)['ok']) ? 'sent to ' . CLOUD[$s] . ' ' . ago_txt($t) : '', cloud_on()));   // a site without a database sends its settings only
    $V[] = st_item('Settings backup', $bB !== '' ? 'warn' : 'ok', $bC ? implode(' · ', $bC) : 'not sent yet', $bB); }
  $V[] = st_item('Station location', STATION_SAVED ? 'ok' : 'info', STATION_NAME . ' · ' . STATION_PLACE . ' · ' . STATION_TZ, STATION_SAVED ? '' : 'From station_config.php and config.js. Save it once on the Station page and you no longer need to edit those files.');
  foreach (['xw_cache', 'airport_cache', 'stats_cache', 'admin_data'] as $d) {
    if ($d === 'stats_cache' && !STATION_LIVE) continue;                  // saved history answers: only with a station
    $p = "$root/$d"; $ok = is_dir($p) && is_writable($p);
    $V[] = st_item("Folder $d/", $ok ? 'ok' : ($d === 'stats_cache' && !is_dir($p) ? 'warn' : 'bad'), $ok ? 'writable' : (is_dir($p) ? 'exists but the web server cannot write to it' : 'missing'),
      $ok ? '' : 'Create it (File Station) and give the web server (user "http") read/write permission.');
  }
  $V[] = st_item('This connection', admin_https() ? 'ok' : 'info', admin_https() ? 'HTTPS' : 'plain HTTP inside your home network', admin_https() ? '' : 'Fine at home: from outside, the admin area only opens over HTTPS.');
  $V[] = st_item('Admin area opens from', ADMIN_FROM === 'home' ? 'ok' : 'info', admin_from_txt(), is_file(ad_path('access.json')) ? 'Chosen during setup (admin_data/access.json).' : 'Set by admin_from in station_config.php.');
  // the site's own version (owner's request 2026-12-12): a newer signed release = 'upd' (red badge, not counted as a problem), like CumulusMX
  $ri = rel_installed();
  if (!$ri) $V[] = st_item('Website version', 'info', 'not installed from a release (no release.json), so it can\'t update itself', 'Fine for a copy kept up to date from Git. To use updates, install the newest release zip.');
  else { $rl = rel_latest();
    $V[] = !$rl ? st_item('Website version', 'info', $ri['v'] . ' · could not check GitHub for a newer version just now')
      : (rel_newer($ri, $rl) ? st_item('Website version', 'upd', $ri['v'] . ' · newer: ' . $rl['v'], '', [['Install it on the Updates page', './?p=update'], ['Release notes on GitHub', $rl['page']]])
        : st_item('Website version', 'ok', $ri['v'] . ' · the newest version')); }
  $out[] = ['Server', $V];
  return $out;
}
