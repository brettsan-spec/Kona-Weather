<?php
/* =============================================================================
   admin/lib/status.php — the read-only status page's checks (admin step 1, 2026-12-04). Web-blocked by admin/lib/.htaccess.
   Each check gives [name, state, text, hint]: state 'ok' (working), 'warn' (worth a look), 'bad' (broken) or 'info' (nothing to judge).
   Only reads: file times, the request counters and logs in the pws_cache database, and whether settings files exist. Never shows
   a key, password or other secret, only whether one is set.
   ============================================================================= */
function st_item(string $name, string $state, string $text, string $hint = ''): array { return compact('name', 'state', 'text', 'hint'); }
function st_age_state(?int $ts, int $ok, int $warn): string { if (!$ts) return 'bad'; $a = time() - $ts; return $a <= $ok ? 'ok' : ($a <= $warn ? 'warn' : 'bad'); }
function st_cfg(string $file, string $guard, array $keys): ?array {   // a settings file's values, read only to see if they are filled in
  $f = dirname(__DIR__, 2) . '/' . $file; if (!is_file($f)) return null;
  if (!defined($guard)) define($guard, true);
  try { $c = require $f; return is_array($c) ? $c : []; } catch (Throwable $e) { return []; }
}
function st_filled($v): bool { return is_string($v) && $v !== '' && !preg_match('/PASTE|your[-_]|CHANGE-ME|any-long-random/i', $v); }

function status_sections(): array {
  $root = dirname(__DIR__, 2); $out = [];

  // ---------------- Live data ----------------
  $L = [];
  $rt = "$root/data/realtimegauges.txt";
  if (!is_file($rt)) $L[] = st_item('CumulusMX live file', 'bad', 'data/realtimegauges.txt not found', 'CumulusMX uploads this file every few seconds; check its "Internet → Web/FTP" settings.');
  else {
    $m = filemtime($rt); $j = json_decode((string)@file_get_contents($rt), true);
    $L[] = st_item('CumulusMX live file', st_age_state($m, 120, 900), 'updated ' . ago_txt($m) . ' (' . st_time($m, 'H:i:s') . ')',
      st_age_state($m, 120, 900) === 'ok' ? '' : 'Normally updated every few seconds. Is CumulusMX running, and can it reach the NAS?');
    if (is_array($j) && !empty($j['version'])) $L[] = st_item('CumulusMX version', 'info', trim($j['version'] . ' (b' . ($j['build'] ?? '?') . ')'));
  }
  $sc = st_cfg('stats_config.php', 'STATS_API', []);
  if ($sc === null) $L[] = st_item('History database', 'bad', 'stats_config.php is missing', 'Copy stats_config.example.php to stats_config.php and fill it in (installation guide, step 4).');
  else {
    try {
      $db = new PDO((string)($sc['dsn'] ?? ''), (string)($sc['user'] ?? ''), (string)($sc['pass'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
      $last = $db->query('SELECT MAX(LogDateTime) FROM Monthly')->fetchColumn();
      $ts = $last ? (new DateTime((string)$last, new DateTimeZone(STATION_TZ)))->getTimestamp() : null;
      $L[] = st_item('History database', st_age_state($ts, 1200, 7200), $ts ? 'newest log entry ' . ago_txt($ts) . ' (' . st_time($ts, 'H:i') . ')' : 'no log entries yet',
        st_age_state($ts, 1200, 7200) === 'ok' ? '' : 'CumulusMX writes a row every few minutes (MySQL settings → Monthly log). Check that it is enabled and connected.');
    } catch (Throwable $e) { $L[] = st_item('History database', 'bad', 'cannot connect', 'Check the database name, user and password in stats_config.php, and that MariaDB is running.'); }
  }
  $out[] = ['Live data', $L];

  // ---------------- Outside services ----------------
  $S = [];
  require_once "$root/lib/cache.php";
  $db = cache_db();
  $xc = st_cfg('xweather_config.php', 'XWEATHER_API', []);
  $S[] = $xc === null ? st_item('Xweather key', 'bad', 'xweather_config.php is missing', 'Forecasts, air quality, lightning and alerts need it (installation guide, step 6).')
       : (st_filled($xc['client_id'] ?? '') && st_filled($xc['client_secret'] ?? '') ? st_item('Xweather key', 'ok', 'set') : st_item('Xweather key', 'bad', 'not filled in', 'Add your client ID and secret to xweather_config.php.'));
  if (!$db) $S[] = st_item('Requests today', 'warn', 'not counted: the cache database is not reachable', 'See "Cache database" below.');
  else {
    try {
      $day = 'd' . gmdate('Ymd'); $q = $db->prepare('SELECT src, period, calls FROM api_budget WHERE period IN (?, ?)'); $q->execute([$day, 'l' . gmdate('Ymd')]);
      $use = []; $left = null; foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) { if ($r['period'][0] === 'l') { if ($r['src'] === 'xweather') $left = (int)$r['calls']; } else $use[$r['src']] = (int)$r['calls']; }
      $resetIn = (int)ceil((strtotime('tomorrow 00:00 UTC') - time()) / 3600);
      foreach (CACHE_LIMITS as $src => $lim) {
        $u = $use[$src] ?? 0; if ($src === 'xweather' && $left !== null) $u = max($u, $lim['day'] - $left);
        $pct = $lim['day'] ? $u / $lim['day'] : 0; $nm = ['xweather' => 'Xweather', 'openmeteo' => 'Open-Meteo', 'nominatim' => 'OpenStreetMap place names', 'windy' => 'Windy stations'][$src] ?? $src;
        $S[] = st_item("$nm requests today", $pct < .7 ? 'ok' : ($pct < .9 ? 'warn' : 'bad'), number_format($u) . ' of ' . number_format($lim['day']) . ' (' . round($pct * 100) . ' %)'
          . ($src === 'xweather' && $left !== null ? ' · Xweather says ' . number_format($left) . ' left' : ''), $pct < .7 ? '' : "The day's count starts again in about $resetIn h (00:00 UTC).");
      }
    } catch (Throwable $e) { $S[] = st_item('Requests today', 'warn', 'could not read the counters'); }
  }
  $wc = st_cfg('windy_config.php', 'WINDY_API', []);
  $S[] = $wc === null ? st_item('Windy key (optional)', 'info', 'not set up: visitor places use model estimates only')
       : (st_filled($wc['api_key'] ?? '') ? st_item('Windy key (optional)', 'ok', 'set') : st_item('Windy key (optional)', 'warn', 'windy_config.php exists but has no key'));
  $out[] = ['Outside services', $S];

  // ---------------- Scheduled tasks (Synology Task Scheduler) ----------------
  $T = [];
  $ap = "$root/airport_data/airports.json";
  $T[] = is_file($ap) ? st_item('Airport list (monthly task)', st_age_state(filemtime($ap), 35 * 86400, 62 * 86400), 'built ' . ago_txt(filemtime($ap)), st_age_state(filemtime($ap), 35 * 86400, 62 * 86400) === 'ok' ? '' : 'Check the monthly task running tools/build_airports.php.')
       : st_item('Airport list (monthly task)', 'bad', 'not built yet', 'Run tools/build_airports.php once by hand, then monthly (installation guide, step 7).');
  if ($wc !== null) {
    $wl = "$root/windy_data/stations.json";
    $T[] = is_file($wl) ? st_item('Windy station list (daily task)', st_age_state(filemtime($wl), 2 * 86400, 4 * 86400), 'built ' . ago_txt(filemtime($wl)), st_age_state(filemtime($wl), 2 * 86400, 4 * 86400) === 'ok' ? '' : 'Check the daily task running tools/build_windy.php.')
         : st_item('Windy station list (daily task)', 'bad', 'not built yet', 'Run tools/build_windy.php once by hand, then daily.');
  }
  if ($db) {
    try {
      $mid = (new DateTime('today', new DateTimeZone(STATION_TZ)))->getTimestamp();
      $nas = $db->query("SELECT MAX(ts) FROM lightning_check WHERE src = 'nas'")->fetchColumn();
      $any = $db->query('SELECT MAX(ts) FROM lightning_check')->fetchColumn();
      $q = $db->prepare('SELECT COUNT(*) FROM lightning_strike WHERE ts >= ?'); $q->execute([$mid]); $today = (int)$q->fetchColumn();
      // the task only checks while thunder is possible, so a long gap is normal: no warning colour for its age
      $T[] = st_item('Lightning watch (every-minute task)', $nas ? 'ok' : 'info', $nas ? 'last check by the task ' . ago_txt((int)$nas) . ' (' . st_time((int)$nas) . ')' : 'no check by the task yet',
        $nas ? 'It only checks while thunder is possible, so days without checks are normal.' : 'Normal until the first thunder risk. If thunder came and went, check the task (tools/lightning_watch.php, run with Web Station\'s PHP).');
      $T[] = st_item('Lightning today', 'info', number_format($today) . ' strike' . ($today === 1 ? '' : 's') . ' within 50 km' . ($any ? ' · last check ' . ago_txt((int)$any) : ''));
    } catch (Throwable $e) { $T[] = st_item('Lightning log', 'warn', 'tables not found', 'Paste the "Lightning log" part of tools/cache_setup.sql into phpMyAdmin (as root).'); }
  }
  $out[] = ['Scheduled tasks', $T];

  // ---------------- Server ----------------
  $V = [];
  $V[] = st_item('PHP', version_compare(PHP_VERSION, '8.0', '>=') ? 'ok' : 'warn', PHP_VERSION, version_compare(PHP_VERSION, '8.0', '>=') ? '' : 'PHP 8 or newer is recommended (Web Station → Script Language Settings).');
  foreach (['pdo_mysql' => 'databases', 'openssl' => 'outside services over HTTPS', 'mbstring' => 'text in other languages'] as $ext => $why)
    $V[] = st_item("PHP extension $ext", extension_loaded($ext) ? 'ok' : 'bad', extension_loaded($ext) ? 'on' : 'off', extension_loaded($ext) ? '' : "Needed for $why: switch it on in Web Station's PHP profile.");
  $cc = st_cfg('cache_config.php', 'CACHE_API', []);
  $V[] = $cc === null ? st_item('Cache database', 'warn', 'cache_config.php is missing: using files in xw_cache/ instead', 'Request limits are less exact without it (installation guide, step 5).')
       : ($db ? st_item('Cache database', 'ok', 'connected') : st_item('Cache database', 'bad', 'cannot connect', 'Check cache_config.php and that the pws_cache database exists (tools/cache_setup.sql).'));
  foreach (['xw_cache', 'airport_cache', 'stats_cache', 'admin_data'] as $d) {
    $p = "$root/$d"; $ok = is_dir($p) && is_writable($p);
    $V[] = st_item("Folder $d/", $ok ? 'ok' : ($d === 'stats_cache' && !is_dir($p) ? 'warn' : 'bad'), $ok ? 'writable' : (is_dir($p) ? 'exists but the web server cannot write to it' : 'missing'),
      $ok ? '' : 'Create it (File Station) and give the web server (user "http") read/write permission.');
  }
  $V[] = st_item('This connection', admin_https() ? 'ok' : 'info', admin_https() ? 'HTTPS' : 'plain HTTP inside your home network', admin_https() ? '' : 'Fine at home: the admin area only answers to your home network.');
  $out[] = ['Server', $V];
  return $out;
}
