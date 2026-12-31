<?php
/* =============================================================================
   lib/health.php — troubleshooting log (owner's request 2026-12-05). Web-blocked by lib/.htaccess.
   health_run() is called every minute by tools/every_minute.php (the NAS every-minute task), so problems are
   noticed even when nobody has a page open. It only writes when something CHANGES (stopped / back again), so the log stays small:
     admin_data/health.jsonl       one JSON line per event {t, k: 'down'|'up', src, what}; at 512 KB it moves to health.old.jsonl
                                   (one older file kept, so at most about 1 MB; a year of events is normally a few KB)
     admin_data/health-state.json  what each check found last time, when the task last ran (the Status page shows it), and
                                   'watch' {date: 5-minute slots the task ran in} (how complete each day's lightning log is),
                                   'runs' the last 7 run times: task_every() works out how often the host REALLY runs the task
   Checks: the CumulusMX live file (missed uploads), new rows in the history database (every 5 min), each outside service's last
   answers (no extra calls: the proxies note every success/failure through cache_note_health() in lib/cache.php), and the console
   details file (data/console.txt, see tools/cumulusmx/console.txt) when CumulusMX sends one: lost contact with the console, low battery.
   With the Station link as the source (2026-12-29) the batteries come from the WiFiLogger's own messages instead: console_link(), reception from
   lib/rxcheck.php, and two more checks: CumulusMX running at the same time ('overlap'), the console not answering ('rx').
   The task usually runs as root, so the files are made readable for the web server (0644, and owned like the admin_data folder).
   Also read by the admin Status page: console_read() / console_summary() (the console chip) and health_read() (Recent activity).
   ============================================================================= */
require_once __DIR__ . '/station.php';

// ---- how often the scheduled task really runs (2026-12-18) ----
// Many shared hosts run a "once per minute" cron job only every 5 to 15 minutes (Bluehost, HostGator and A2 Hosting: 15; found on the
// owner's Bluehost test), some without saying so. So it is measured, never asked: the usual gap between the last runs.
const TASK_SLOW = 420;                // over 7 min between runs: MeteoAlarm's 10-minute limit can't be kept in Discord (its copy is up to 3 min old)
function task_every(?array $S = null): int {                        // seconds; 0 = not known yet (fewer than 3 runs)
  $r = array_map('intval', (array)(($S ?? health_state())['runs'] ?? [])); $g = []; for ($i = 1; $i < count($r); $i++) $g[] = $r[$i] - $r[$i - 1];
  if (count($g) < 2) return 0; sort($g); return $g[intdiv(count($g) - 1, 2)];
}
function task_slow(): bool { return task_every() > TASK_SLOW; }
function task_every_txt(int $s): string { $m = max(1, (int)round($s / 60)); return $m === 1 ? 'every minute' : ($m < 90 ? "about every $m minutes" : 'about every ' . (int)round($m / 60) . ' hours'); }
// ['state' => none | ok | late | stopped, 'ran', 'every']. Late = two runs missed; stopped = four (at least 30 min).
function task_state(?array $S = null): array {
  $S = $S ?? health_state(); $ran = (int)($S['ran'] ?? 0); $ev = task_every($S); $age = time() - $ran;
  return ['state' => !$ran ? 'none' : ($age <= ($ev ? max(300, 2 * $ev + 120) : 1200) ? 'ok' : ($age <= max(1800, 4 * $ev) ? 'late' : 'stopped')), 'ran' => $ran, 'every' => $ev];
}

const HEALTH_LIVE_STALE = 300;        // live file older than 5 min = uploads stopped (CumulusMX sends it every few seconds)
const HEALTH_HIST_STALE = 1800;       // no new history row for 30 min (CumulusMX writes one every 5 min here)
const HEALTH_BATT_OK = 3600;            // a low battery counts as fine again after 1 h without a low reading
const HEALTH_FAILS = 3;               // failed requests in a row before an outside service counts as "not answering"
const HEALTH_SRC_NAMES = ['xweather' => 'Xweather', 'openmeteo' => 'Open-Meteo', 'nominatim' => 'OpenStreetMap place names', 'windy' => 'Windy stations',
                          'usgs' => 'USGS earthquakes', 'avwx' => 'aviationweather.gov (airport reports)', 'jma' => 'JMA (snow, rain gauge, warnings, lightning)', 'nws' => 'US National Weather Service (warnings)', 'nifc' => 'US wildfire list (NIFC)', 'acis' => 'US snow depth (ACIS)', 'slf' => 'SLF (snow, Switzerland)', 'smhi' => 'SMHI (snow, Sweden)', 'fmi' => 'FMI (snow, Finland)', 'eccc' => 'Canadian snow depth (Environment Canada)', 'meteoalarm' => 'MeteoAlarm (European warnings)'];

function health_path(string $n): string { return dirname(__DIR__) . '/admin_data/' . $n; }
function health_time(int $ts, string $fmt = 'H:i'): string { return (new DateTime('@' . $ts))->setTimezone(new DateTimeZone(STATION_TZ))->format($fmt); }
function health_when(int $ts): string { return health_time($ts, health_time($ts, 'Ymd') === health_time(time(), 'Ymd') ? 'H:i' : 'j M H:i'); }
function health_dur(int $s): string {
  $m = max(1, (int)round($s / 60));
  return $m < 60 ? "$m min" : ($m < 2880 ? intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . ($m % 60) . ' min' : '') : round($m / 1440) . ' days');
}
// Files written by the task (often root) must stay readable for the web server: 0644, and the owner of admin_data/ when we can
function health_own(string $f): void {
  @chmod($f, 0644);
  if (function_exists('posix_getuid') && posix_getuid() === 0) { $d = dirname($f); @chown($f, fileowner($d)); @chgrp($f, filegroup($d)); }
}
function health_state(): array { $j = is_file(health_path('health-state.json')) ? json_decode((string)@file_get_contents(health_path('health-state.json')), true) : null; return is_array($j) ? $j : []; }
function health_state_save(array $s): bool {
  $f = health_path('health-state.json'); $t = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
  if (@file_put_contents($t, json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) return false;
  health_own($t); if (@rename($t, $f)) return true; @unlink($t); return false;
}
function health_log(string $k, string $src, string $what): void {
  $f = health_path('health.jsonl');
  if (is_file($f) && filesize($f) > 524288) { @rename($f, health_path('health.old.jsonl')); }
  @file_put_contents($f, json_encode(['t' => time(), 'k' => $k, 'src' => $src, 'what' => $what], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
  health_own($f);
}
// Every event, newest first (current + previous file)
function health_read(): array {
  $out = [];
  foreach (['health.old.jsonl', 'health.jsonl'] as $n) foreach (@file(health_path($n), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) { $e = json_decode($l, true); if (is_array($e) && isset($e['t'], $e['what'])) $out[] = $e; }
  return array_reverse($out);
}

// One check's change of state. $down = broken now; $since = when it last worked (for the "missing for …" text);
// $downTxt / $upTxt(duration) = what the log says. Nothing is written while the state stays the same.
function health_flip(array &$S, string $id, bool $down, int $since, string $downTxt, callable $upTxt, bool $v): void {
  $was = $S['c'][$id] ?? null;
  if ($down && empty($was['down'])) { $S['c'][$id] = ['down' => true, 'since' => $since]; health_log('down', $id, $downTxt); if ($v) echo "health: $downTxt\n"; }
  elseif (!$down && !empty($was['down'])) { $txt = $upTxt(health_dur(max(0, time() - (int)$was['since']))); $S['c'][$id] = ['down' => false]; health_log('up', $id, $txt); if ($v) echo "health: $txt\n"; }
  elseif (!$was) $S['c'][$id] = ['down' => false];
}

function health_run(bool $v = false, bool $oldName = false): void {   // $oldName: started through tools/lightning_watch.php (the old name)
  $root = dirname(__DIR__);
  if (!is_dir("$root/admin_data") || !is_writable("$root/admin_data")) { if ($v) echo "health: admin_data/ is missing or not writable for this user: no troubleshooting log\n"; return; }
  $S = health_state(); $now = time(); $S['ran'] = $now; $S['oldname'] = $oldName;
  $S[defined('EM_VIA') ? 'webat' : 'cliat'] = $now;                 // who started it: the outside timer (tick.php) or the server's own task (2026-12-24)
  if (!$v) { $r = array_map('intval', (array)($S['runs'] ?? [])); if (!$r || $now - end($r) >= 20) { $r[] = $now; $S['runs'] = array_slice($r, -7); } }   // not the runs by hand (-v): they would spoil the interval
  // Which 5-minute slots of each station day the task ran in (2026-12-05): the lightning history uses it to say how complete a day's
  // log is (lib/lightning.php lt_range: slots / 288). Counted once per slot, so a 1- or 5-minute schedule both give a full day; 400 days kept.
  $slot = intdiv($now, 300);
  if (($S['wslot'] ?? 0) !== $slot) { $S['wslot'] = $slot; $d = health_time($now, 'Y-m-d'); $S['watch'][$d] = ($S['watch'][$d] ?? 0) + 1; if (count($S['watch']) > 400) $S['watch'] = array_slice($S['watch'], -400, null, true); }

  // Without a station (admin Station page: no CumulusMX) there is nothing of 1, 2 and 4 to check; forget what they said before
  if (!STATION_LIVE) foreach (['live', 'histdb', 'hist', 'console', 'battery'] as $id) unset($S['c'][$id]);
  // 1. Live data from CumulusMX, or from the Station link when that is the source (station_live_file: CumulusMX's file while the link is quiet)
  $rt = station_live_file(); $m = @is_file($rt) ? (int)@filemtime($rt) : 0; $who = STATION_SRC === 'link' ? 'the station' : 'CumulusMX';
  $down = !$m || $now - $m > HEALTH_LIVE_STALE;
  if (STATION_LIVE) health_flip($S, 'live', $down, $m ?: $now,
    $m ? "Live data stopped: the last update from $who was at " . health_when($m) . '.' : 'Live data stopped: ' . (STATION_SRC === 'link' ? 'nothing has arrived through the Station link.' : (STATION_LIVE_PATH !== '' ? STATION_LIVE_PATH . ' (chosen on the Station page)' : 'data/realtimegauges.txt') . ' is missing.'),
    fn($d) => "Live data is back: updates were missing for about $d.", $v);

  // 2. History database (every 5 minutes is enough)
  require_once __DIR__ . '/secrets.php';
  if (STATION_LIVE && $now - (int)($S['histAt'] ?? 0) >= 290 && ($c = db_hist())) {
    $S['histAt'] = $now; $ts = null; $err = false;
    try {
      $db = new PDO((string)$c['dsn'], (string)$c['user'], (string)$c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
      $last = $db->query('SELECT MAX(LogDateTime) FROM Monthly')->fetchColumn();
      $ts = $last ? (new DateTime((string)$last, new DateTimeZone(STATION_TZ)))->getTimestamp() : null;
    } catch (Throwable $e) { $err = true; }
    if ($err) health_flip($S, 'histdb', true, $now, 'The history database cannot be reached (check that the database server is running, and the login on the Database page).', fn($d) => "The history database can be reached again (after about $d).", $v);
    else {
      health_flip($S, 'histdb', false, $now, '', fn($d) => "The history database can be reached again (after about $d).", $v);
      health_flip($S, 'hist', !$ts || $now - $ts > HEALTH_HIST_STALE, $ts ?: $now,
        $ts ? 'No new rows in the history database since ' . health_when($ts) . (STATION_SRC === 'link' ? ' (this site normally writes one every 5 minutes while readings arrive).' : ' (CumulusMX normally writes one every few minutes).') : 'The history database has no rows yet.',
        fn($d) => "New rows in the history database again, after about $d without.", $v);
    }
  }

  // 3. Outside services: the last answers the proxies got (cache_note_health in lib/cache.php); no requests of our own
  require_once __DIR__ . '/cache.php';
  if ($db = cache_db()) {
    try {
      $R = []; foreach ($db->query("SELECT src, period, calls FROM api_budget WHERE period IN ('okat', 'errat', 'errn')")->fetchAll(PDO::FETCH_ASSOC) as $r) $R[$r['src']][$r['period']] = (int)$r['calls'];
      foreach ($R as $src => $r) {
        if (!preg_match('/^[a-z0-9_]{1,20}$/', $src)) continue;
        $nm = HEALTH_SRC_NAMES[$src] ?? $src; $ok = $r['okat'] ?? 0; $down = ($r['errn'] ?? 0) >= HEALTH_FAILS && ($r['errat'] ?? 0) > $ok;
        health_flip($S, "src:$src", $down, $ok ?: $now,
          "$nm is not answering (" . ($r['errn'] ?? 0) . ' failed tries in a row' . ($ok ? '; last good answer ' . health_when($ok) : '') . '). Visitors see the last saved copy where there is one.',
          fn($d) => "$nm answers again (it was not answering for about $d).", $v);
      }
    } catch (Throwable $e) { if ($v) echo "health: could not read the service notes\n"; }
  }

  // 4. Console details (from CumulusMX's data/console.txt or, with the Station link, the logger's messages; only while fresh)
  $c = console_read($root); $link = STATION_SRC === 'link';
  if ($link) unset($S['c']['console']);                                // CumulusMX's "data stopped" says nothing any more; check 1 notices when readings stop
  if (STATION_LIVE && $c && $now - $c['at'] < 7200) {
    if (!$link) health_flip($S, 'console', (bool)preg_match('/^(1|true|on|yes)$/i', $c['datastopped'] ?? ''), $c['at'],
      'CumulusMX has lost contact with the station console ("data stopped"). Check the console\'s cable or logger and its power.',
      fn($d) => "CumulusMX gets data from the console again (after about $d).", $v);
    $sum = console_summary($c);
    // a battery near its limit goes low / fine / low with the cold: "fine again" only after HEALTH_BATT_OK without a low reading (one entry and one Discord message, not dozens)
    if ($sum['battBad']) $S['battLow'] = $now;
    if ($sum['battBad'] || $now - (int)($S['battLow'] ?? 0) >= HEALTH_BATT_OK) health_flip($S, 'battery', $sum['battBad'], $now, 'Battery low: ' . $sum['battTxt'] . '.', fn($d) => 'Batteries are fine again.', $v);
  }
  // 5. Station link through a WiFiLogger: only one program at a time can use the logger (lib/rxcheck.php)
  require_once __DIR__ . '/rxcheck.php';
  $wfl = STATION_LIVE && $link && (rx_rd('push-in.json')['fmt'] ?? '') === 'wfl'; $rx = rx_rd('rxcheck.json');
  if (!$wfl) unset($S['c']['overlap']);
  else health_flip($S, 'overlap', (bool)rx_cmx(), $now, 'CumulusMX is running while this site reads the station directly. Both use the same logger, so readings can stop or go missing. Stop CumulusMX, or go back to it on the Move from CumulusMX page.',
    fn($d) => "CumulusMX no longer runs beside this site (it did for about $d).", $v);
  if (!$wfl || rx_set() === '') unset($S['c']['rx']);
  elseif (!rx_cmx()) health_flip($S, 'rx', ($rx['n'] ?? 0) >= RX_FAILS, (int)($rx['at'] ?? $now) ?: $now, 'The console doesn\'t answer the reception check. ' . rx_why($rx), fn($d) => "The console answers the reception check again (after about $d).", $v);
  // 6. The weather history's backup (lib/dbcopy.php): the owner's reminder, and a weekly copy that keeps failing. One entry each, not one a day
  require_once __DIR__ . '/dbcopy.php'; require_once __DIR__ . '/cloud.php'; $bd = dbk_due(); $bb = dbk_auto_bad();
  health_flip($S, 'backup', (bool)$bd, $now, $bd ? 'Backup has not been done. ' . dbk_due_txt($bd) . ' Save it on the admin Backup page.' : '', fn($d) => 'The backup is up to date again (or the reminder was changed).', $v);
  health_flip($S, 'dbcopy', $bb !== '', $now, $bb, fn($d) => 'The weekly copy of the weather history works again.', $v);
  $bc = cloud_bad(); health_flip($S, 'cloud', $bc !== '', $now, $bc, fn($d) => 'Backup copies reach the cloud again (or it was disconnected).', $v);   // lib/cloud.php, loaded by dbk_due
  // 7. Readings sent on to weather sites (lib/uploads.php): one that keeps refusing or not answering
  require_once __DIR__ . '/uploads.php'; $ub = up_on();
  foreach (UP_SITES as $us => $un) { if (!in_array($us, $ub, true)) { unset($S['c']["up:$us"]); continue; } $ut = up_bad($us); $ux = up_state($us);
    if ($ut !== '' || !$ux['n']) health_flip($S, "up:$us", $ut !== '', $ux['ok'] ?: $now, $ut, fn($d) => "Readings reach $un again (after about $d).", $v); }
  health_state_save($S);
  if ($v) echo "health: checked (" . (!STATION_LIVE ? 'no station' : 'live file ' . ($m ? ($now - $m) . ' s old' : 'missing')) . ")\n";
}

// ---------------- console details (data/console.txt, written by CumulusMX from tools/cumulusmx/console.txt) ----------------
// Lines "name=value". A tag CumulusMX doesn't know stays as "<#…>" and is skipped, so the template works with any station type.
function console_read(string $root): ?array {
  if (STATION_SRC === 'link') return console_link($root);              // CumulusMX's file is out of date (or gone) then
  $f = "$root/data/console.txt"; if (!is_file($f)) return null;
  $o = ['at' => (int)filemtime($f)];
  foreach (@file($f, FILE_IGNORE_NEW_LINES) ?: [] as $ln) {
    if ($ln === '' || $ln[0] === '#' || strpos($ln, '=') === false) continue;
    [$k, $val] = explode('=', $ln, 2); $k = strtolower(trim($k)); $val = trim($val);
    if (!preg_match('/^[a-z0-9_]{1,20}$/', $k) || $val === '' || str_contains($val, '<#') || !preg_match('//u', $val)) continue;
    $o[$k] = substr($val, 0, 300);
  }
  return $o;
}
// The same details from the Station link's last message (admin_data/push-in.json, 2026-12-29). Only a WiFiLogger (Davis) so far:
// bat = the console's battery in volts, trbat = Davis's transmitter battery status, one bit per transmitter (bit 0 = no. 1; 0 = all fine).
// null = nothing about batteries in the message (another sender).
function console_link(string $root): ?array {
  $j = json_decode((string)@file_get_contents("$root/admin_data/push-in.json"), true); $f = is_array($j) ? ($j['f'] ?? null) : null;
  if (!is_array($f) || ($j['fmt'] ?? '') !== 'wfl') return null;
  $o = ['at' => (int)($j['at'] ?? 0), 'src' => 'link'];
  if (is_numeric($f['bat'] ?? null) && (float)$f['bat'] > 0) $o['battery'] = (string)$f['bat'];   // 0 = not read yet (just after the logger starts)
  if (preg_match('/^\d{1,3}$/', (string)($f['trbat'] ?? '')) && ($b = (int)$f['trbat']) < 256) {
    $low = []; for ($i = 0; $i < 8; $i++) if ($b >> $i & 1) $low[] = 'no. ' . ($i + 1);
    $o['txbattery'] = $low ? 'low on ' . implode(', ', $low) : 'ok';
  }
  if (!isset($o['battery']) && !isset($o['txbattery'])) return null;
  require_once __DIR__ . '/rxcheck.php';                               // reception: asked every 15 minutes, not part of the message
  if ($x = rx_last()) { [$o['packets'], $o['missed'], $o['resyncs'], $o['maxinrow'], $o['crc']] = array_map('strval', $x['v']); $o['rxat'] = (int)$x['at']; }
  if (preg_match('/^-\d{1,3}$/', (string)($f['rssi'] ?? ''))) $o['wifi'] = $f['rssi'] . ' dBm';
  if (preg_match('/^\d{1,10}$/', (string)($f['uptime'] ?? ''))) $o['wflup'] = health_dur((int)$f['uptime']);   // short = it restarted (power, or its settings were saved)
  if (preg_match('/^[\w.]{1,12}$/', (string)($f['wflver'] ?? ''))) $o['wflver'] = $f['wflver'];
  if (preg_match('/^\d{1,2}(\.\d{1,3})?$/', (string)($f['ver'] ?? ''))) $o['firmware'] = $f['ver'];   // the console's own (its NVER answer)
  return $o;
}
function console_num(?string $s): ?float { return $s !== null && preg_match('/-?\d+(?:[.,]\d+)?/', $s, $m) ? (float)str_replace(',', '.', $m[0]) : null; }
// What the Status page's console chip shows. state ok / warn / bad; rows = [label, value, state] for the details panel.
function console_summary(array $c): array {
  $rows = []; $st = 'ok'; $worse = function ($s) use (&$st) { $o = ['ok' => 0, 'info' => 0, 'warn' => 1, 'bad' => 2]; if ($o[$s] > $o[$st]) $st = $s; };
  $bits = []; $battBad = false; $battTxt = [];
  // console battery: a Vantage Pro2 console reads about 4.4-4.9 V on fresh batteries or its power adapter; CumulusMX's own alarm also counts
  $bv = console_num($c['battery'] ?? null);
  if ($bv !== null) {
    $s = $bv < 3.6 ? 'bad' : ($bv < 4.0 ? 'warn' : 'ok'); $worse($s); $rows[] = ['Console battery', number_format($bv, 2) . ' V', $s]; $bits[] = number_format($bv, 1) . ' V';
    if ($s === 'bad') { $battBad = true; $battTxt[] = 'console ' . number_format($bv, 2) . ' V'; }
  }
  if (isset($c['txbattery'])) {
    $low = preg_match('/low/i', $c['txbattery']); $s = $low ? 'bad' : 'ok'; $worse($s);
    $rows[] = ['Transmitter battery', $c['txbattery'], $s]; if ($low) { $battBad = true; $battTxt[] = 'transmitter (' . $c['txbattery'] . ')'; }
  }
  if (isset($c['lowbattery']) && preg_match('/^(1|true|on|yes)$/i', $c['lowbattery'])) { $worse('bad'); $battBad = true; $rows[] = ['CumulusMX low-battery alarm', 'on' . (!empty($c['lowlist']) ? ': ' . $c['lowlist'] : ''), 'bad']; if (!$battTxt) $battTxt[] = 'CumulusMX alarm' . (!empty($c['lowlist']) ? ' (' . $c['lowlist'] . ')' : ''); }
  // reception: packets the console received from the outdoor transmitter vs. missed (Davis counts them since the console's midnight)
  $rec = console_num($c['packets'] ?? null); $mis = console_num($c['missed'] ?? null); $pct = null;
  if ($rec !== null && $mis !== null && $rec + $mis > 0) {
    $pct = $rec / ($rec + $mis) * 100; $s = $pct < 75 ? 'bad' : ($pct < 90 ? 'warn' : 'ok'); $worse($s);
    $rows[] = ['Reception', number_format(floor($pct * 10) / 10, 1) . ' % (' . number_format($rec) . ' received, ' . number_format($mis) . ' missed)', $s]; $bits[] = 'reception ' . floor($pct) . ' %';
  }
  foreach (['maxinrow' => 'Most packets in a row', 'crc' => 'Damaged packets (CRC errors)', 'resyncs' => 'Re-synchronisations'] as $k => $l) if (isset($c[$k])) $rows[] = [$l, $c[$k], 'info'];
  if (isset($c['datastopped']) && preg_match('/^(1|true|on|yes)$/i', $c['datastopped'])) { $worse('bad'); $rows[] = ['Contact with the console', 'lost (data stopped)', 'bad']; }
  foreach (['wifi' => 'Logger\'s Wi-Fi signal', 'wflup' => 'Logger running for', 'wflver' => 'Logger firmware', 'firmware' => 'Console firmware', 'uptime' => 'CumulusMX running for', 'sysuptime' => 'Computer running for'] as $k => $l) if (isset($c[$k])) $rows[] = [$l, $c[$k], 'info'];
  if (!empty($c['error'])) $rows[] = ['Latest CumulusMX message', $c['error'] . (!empty($c['errortime']) ? ' (' . trim(($c['errordate'] ?? '') . ' ' . $c['errortime']) . ')' : ''), 'info'];
  $old = time() - $c['at'] > 7200;
  if ($old) { $st = 'warn'; $rows[] = ['Details sent', health_dur(time() - $c['at']) . ' ago: they may be out of date', 'warn']; }
  if (!$bits && !$old && count($rows) === 0) $st = 'info';
  $word = $old ? 'details are old' : ($st === 'bad' ? ($battBad ? 'battery low' : 'problem') : ($st === 'warn' ? 'check' : 'OK'));
  return ['state' => $st, 'chip' => 'Console: ' . $word . ($bits ? ' · ' . implode(' · ', $bits) : ''), 'rows' => $rows, 'battBad' => $battBad, 'battTxt' => implode(', ', $battTxt)];
}
