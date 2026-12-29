<?php
/* =============================================================================
   lib/uploads.php — sends the station's readings on to weather sites (owner's request 2026-12-29: CumulusMX did this, and it is switched off now).
   Web-blocked by lib/.htaccess. Works for every station brand, because it starts from our own reading (admin_data/push-live.json), not from a logger's
   upload boxes. Only while the station sends directly to this site (STATION_SRC 'link'): with CumulusMX as the source CumulusMX uploads itself.

   When: station-in.php calls up_run() after each reading has been taken and the sender has its answer, so nothing waits for these sites and no
   scheduled task is needed (some hosts run that only every 15 minutes). A site gets a reading when its interval is over; never an old reading as a new one.
   Sites, in the order of the page = most to least widely used (our own judgement; nobody publishes comparable numbers):
     wu        Weather Underground   ID + PASSWORD (station key) in the address; °F, mph, inHg, in, UTC; answers "success", 401 "unauthorized".
                                     Rapid Fire (every = 0): every reading, at another address with realtime=1&rtfreq=<seconds between readings>
     windy     Windy stations v2     same field names; station password as a Bearer header; at most one every 5 minutes (429 + retry_after); 400 = wrong login; 409 = the same again
     pws       PWSweather            same field names; 401 / "ERROR: …" when refused
     wcloud    Weathercloud          wid + key; metric × 10 as whole numbers; answers HTTP 200 with the real status in the BODY (401, 429 …); at most every 10 minutes
     cwop      CWOP / APRS           a line of text over a plain TCP connection (port 14580), position in it; no pressure trend, no UV; the network never confirms a reading.
                                     Passcode -1 (cwop.aprs.net), or a radio amateur's own one (rotate.aprs.net). Pressure = our sea-level pressure (they ask for altimeter; near sea level the same)
     awekas    AWEKAS                user + md5(password); one long list of values with ; between; answers JSON {status, authentication, minuploadtime}
     owm       OpenWeatherMap        POST JSON with the API key; the station has an ID of its own that up_check() looks up or, only when asked, creates; no sun or UV
     windguru  Windguru              uid + md5(salt + uid + password); knots; no sun or UV; answers "OK" / "ERROR (…)" with HTTP 200
     wowbe     WOW-BE                POST JSON, WU's field names, siteid + key; no UV (Belgium's; the UK's WOW closed in 2026)
     neverin   Neverin               POST JSON, a key only
   A value the station didn't send is left out, never sent as 0. Rain of the last hour comes from our own list (state 'rb'), rain of 24 hours from the 5-minute history.
   Missed readings (UP_CATCH: sites that take readings with their old time): after a gap in what a site accepted, the rows our own history has for it are sent afterwards,
   a few with each new reading (state 'cu' [cursor, end, sent, failures, next try]; result 'cud' [text, time]); up_fill() starts the same for a period chosen on the admin page.
   Files in admin_data/: keys.json 'up_<site>' {id, key}; uploads.json {<site>: {on, every (minutes)}}; uploads-state.json {rb, <site>: {try, ok, err, no (refused), n (failures in a row), next, cu, cud}}; uploads.lock.
   Nothing here ever prints or logs a password. Tests may define UP_URL (auto_prepend).
   ============================================================================= */
require_once __DIR__ . '/pushin.php';
require_once __DIR__ . '/secrets.php';

const UP_SITES = ['wu' => 'Weather Underground', 'windy' => 'Windy', 'pws' => 'PWSweather', 'wcloud' => 'Weathercloud', 'cwop' => 'CWOP / APRS', 'awekas' => 'AWEKAS', 'owm' => 'OpenWeatherMap',
  'windguru' => 'Windguru', 'wowbe' => 'WOW-BE', 'neverin' => 'Neverin'];
const UP_EVERY = ['wu' => [5, 0, 1, 10, 15, 30], 'windy' => [5, 10, 15, 30], 'pws' => [5, 10, 15, 30], 'wcloud' => [10, 15, 30], 'cwop' => [5, 10, 15, 30], 'awekas' => [5, 1, 10, 15, 30], 'owm' => [15, 5, 10, 30],
  'windguru' => [5, 1, 10, 15, 30], 'wowbe' => [10, 5, 15, 30], 'neverin' => [5, 10, 15, 30]];   // minutes a site allows; the first is what it starts with; 0 = Rapid Fire
const UP_CATCH = ['wu', 'pws', 'owm'];   // they take readings with an old time (as CumulusMX's catch-up does)
const UP_FILL_DAYS = 7;                  // how far back a period may be filled
const UP_NOID = ['neverin'];             // sites with a key only
const UP_FRESH = 120;                    // seconds: an older reading is never sent as the present one
const UP_SW = 'KonaWeather';
if (!defined('UP_URL')) define('UP_URL', ['pws' => 'https://www.pwsweather.com/pwsupdate/pwsupdate.php', 'wu' => 'https://weatherstation.wunderground.com/weatherstation/updateweatherstation.php',
  'wurf' => 'https://rtupdate.wunderground.com/weatherstation/updateweatherstation.php', 'windy' => 'https://stations.windy.com/api/v2/observation/update', 'windyq' => 'https://stations.windy.com/api/v2/observation',
  'wcloud' => 'https://api.weathercloud.net/v01/set', 'cwop' => 'cwop.aprs.net:14580', 'aprs' => 'rotate.aprs.net:14580', 'awekas' => 'https://data.awekas.at/eingabe_pruefung.php',
  'owm' => 'https://api.openweathermap.org/data/3.0/measurements', 'owms' => 'https://api.openweathermap.org/data/3.0/stations', 'windguru' => 'https://www.windguru.cz/upload/api.php',
  'wowbe' => 'https://wow.meteo.be/api/v2/send/wow', 'neverin' => 'https://ws.neverin.hr/v2/']);

function up_key(string $s, bool $fresh = false): ?array { $k = secrets_admin($fresh)["up_$s"] ?? null; return is_array($k) && ($k['id'] ?? '') !== '' && ($k['key'] ?? '') !== '' ? ['id' => (string)$k['id'], 'key' => (string)$k['key']] : null; }
function up_set(string $s): array { $c = push_read('uploads.json')[$s] ?? []; $e = $c['every'] ?? null; return ['on' => !empty($c['on']), 'every' => in_array($e, UP_EVERY[$s], true) ? $e : UP_EVERY[$s][0]]; }
function up_ev(int $m): string { return $m === 0 ? 'Rapid Fire' : ($m === 1 ? 'every minute' : "every $m minutes"); }
function up_state(string $s): array { $x = push_read('uploads-state.json')[$s] ?? []; return ['try' => (int)($x['try'] ?? 0), 'ok' => (int)($x['ok'] ?? 0), 'err' => (string)($x['err'] ?? ''), 'no' => !empty($x['no']), 'n' => (int)($x['n'] ?? 0), 'next' => (int)($x['next'] ?? 0),
  'cu' => is_array($x['cu'] ?? null) ? $x['cu'] : null, 'cud' => is_array($x['cud'] ?? null) ? $x['cud'] : null]; }
// One site's state written by the admin page ([] = forget it), under the same lock as the sending
function up_state_put(string $s, array $x): void { $lk = @fopen(push_dir() . '/uploads.lock', 'c'); if ($lk) flock($lk, LOCK_EX); $S = push_read('uploads-state.json'); if ($x) $S[$s] = $x; else unset($S[$s]); push_write('uploads-state.json', $S); if ($lk) fclose($lk); }
function up_on(): array { return defined('STATION_SRC') && STATION_SRC === 'link' ? array_values(array_filter(array_keys(UP_SITES), fn($s) => up_set($s)['on'] && up_key($s))) : []; }

// The station's reading of this moment, or null when it is missing or older than UP_FRESH
function up_live(int $now): ?array {
  $f = push_dir() . '/push-live.json'; clearstatcache(); if (!is_file($f) || $now - (int)filemtime($f) > UP_FRESH) return null;
  $d = push_read('push-live.json'); foreach (['temp', 'hum', 'press', 'wlatest'] as $k) if (is_numeric($d[$k] ?? null)) return $d; return null;
}
// Rain list for "the last hour": [time, today's total], one a minute, 65 minutes. A drop = midnight (or a restarted sender); a silence over 10 minutes starts it again
function up_rain(array $rb, $rf, int $now): array {
  if (!is_numeric($rf)) return $rb; $rf = (float)$rf; $l = $rb ? end($rb) : null;
  if ($l && $now - $l[0] > 600) $rb = []; elseif ($l && $now - $l[0] < 55) return $rb;
  $rb[] = [$now, $rf]; return array_values(array_filter($rb, fn($x) => $x[0] >= $now - 3900));
}
function up_rain1h(array $rb, $rf, int $now): ?float {                 // inches in the last 60 minutes; null = the list is too short to say
  if (!$rb || !is_numeric($rf) || $rb[0][0] > $now - 3300) return null; $rb[] = [$now, (float)$rf]; $sum = 0.0; $p = null;
  foreach ($rb as [$t, $v]) { if ($t < $now - 3630) { $p = $v; continue; } if ($p !== null) $sum += $v >= $p - .0001 ? max(0, $v - $p) : $v; $p = $v; }
  return round($sum, 2);
}
// Rows of our own 5-minute history with the names of a reading: [time, reading, rain list up to then], $from < time < $to, oldest first; at least $step seconds apart
function up_hist(int $from, int $to, int $step, int $max): array {
  require_once __DIR__ . '/histlog.php'; $out = []; $rb = []; $last = 0; $tz = new DateTimeZone(STATION_TZ);
  $q = hist_db(); if (!$q) throw new RuntimeException('history');
  $q = $q->prepare('SELECT LogDateTime, Temp, Humidity, Dewpoint, Windspeed, Windgust, Windbearing, RainRate, RainSinceMidnight, Pressure, LatestWindGust, CurrWindBearing, UVindex, SolarRad FROM Monthly WHERE LogDateTime > ? AND LogDateTime < ? ORDER BY LogDateTime LIMIT 1000');
  $q->execute([hist_local($from - 3900), hist_local($to)]);
  while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
    $t = (new DateTime($r['LogDateTime'], $tz))->getTimestamp(); $rf = $r['RainSinceMidnight'];
    if ($t > $from && $t - $last >= $step - 30) {
      $out[] = [$t, ['temp' => $r['Temp'], 'hum' => $r['Humidity'], 'dew' => $r['Dewpoint'], 'wspeed' => $r['Windspeed'], 'wgust' => $r['Windgust'], 'avgbearing' => $r['Windbearing'], 'rrate' => $r['RainRate'], 'rfall' => $rf,
        'press' => $r['Pressure'], 'wlatest' => $r['LatestWindGust'], 'bearing' => $r['CurrWindBearing'], 'UV' => $r['UVindex'], 'SolarRad' => $r['SolarRad']], array_values(array_filter($rb, fn($x) => $x[0] >= $t - 3900))];
      $last = $t; if (count($out) >= $max) break; }
    if (is_numeric($rf)) $rb[] = [$t, (float)$rf];
  }
  return $out;
}
function up_rain24(int $now, $rf): ?float {                            // inches in the last 24 hours from the history + the present total; null = the history has a hole there
  static $m = null; if (!is_numeric($rf)) return null; if ($m && $now - $m[0] < 60) return $m[1]; $v = null;
  try { $r = up_rows24($now); if ($r && $r[0][0] <= $now - 86400 + 1800) { $sum = 0.0; $p = null; $pt = null; $r[] = [$now, (float)$rf];
      foreach ($r as [$t, $x]) { if ($pt !== null && $t - $pt > 3600) { $sum = null; break; } if ($p !== null) $sum += $x >= $p - .0001 ? max(0, $x - $p) : $x; $p = $x; $pt = $t; }
      $v = $sum === null ? null : round($sum, 2); } } catch (Throwable $e) {}
  $m = [$now, $v]; return $v;
}
function up_rows24(int $now): array {
  require_once __DIR__ . '/histlog.php'; $db = hist_db(); if (!$db) return []; $tz = new DateTimeZone(STATION_TZ);
  $q = $db->prepare('SELECT LogDateTime, RainSinceMidnight FROM Monthly WHERE LogDateTime >= ? AND LogDateTime < ? AND RainSinceMidnight IS NOT NULL ORDER BY LogDateTime'); $q->execute([hist_local($now - 86400), hist_local($now)]);
  return array_map(fn($r) => [(new DateTime($r[0], $tz))->getTimestamp(), (float)$r[1]], $q->fetchAll(PDO::FETCH_NUM));
}

function up_num(float $v, int $dp = 2): string { $t = number_format($v, $dp, '.', ''); return $dp ? rtrim(rtrim($t, '0'), '.') : $t; }
function up_have(array $q): array { return array_filter($q, fn($v) => $v !== null); }
// The reading in the units of the sites that don't use Weather Underground's: °C, m/s, hPa, mm (null = not there)
function up_metric(array $d, array $rb, int $now): array {
  $n = fn(string $k) => is_numeric($d[$k] ?? null) ? (float)$d[$k] : null; $c = fn($k) => ($v = $n($k)) === null ? null : ($v - 32) / 1.8; $w = fn($k) => ($v = $n($k)) === null ? null : $v * .44704; $mm = fn($v) => $v === null ? null : $v * 25.4; $p = fn($k) => ($v = $n($k)) === null ? null : $v * HPA_IN;
  return ['t' => $c('temp'), 'tL' => $c('tempTL'), 'tH' => $c('tempTH'), 'dew' => $c('dew'), 'chill' => $c('wchill'), 'h' => $n('hum'), 'hL' => $n('humTL'), 'hH' => $n('humTH'), 'p' => $p('press'), 'pL' => $p('pressTL'), 'pH' => $p('pressTH'),
    'ptr' => ($v = $n('presstrendval')) === null ? null : $v * 3 * HPA_IN, 'wl' => $w('wlatest'), 'wa' => $w('wspeed'), 'wg' => $w('wgust'), 'wTM' => $w('windTM'), 'gTM' => $w('wgustTM'), 'b' => $n('bearing'), 'ba' => $n('avgbearing'),
    'r' => $mm($n('rfall')), 'r1' => $mm(up_rain1h($rb, $d['rfall'] ?? null, $now)), 'rr' => $mm($n('rrate')), 'rrH' => $mm($n('rrateTM')), 'rm' => $mm($n('rmonth')), 'ry' => $mm($n('ryear')), 'sol' => $n('SolarRad'), 'uv' => $n('UV'), 'sun' => $n('sunhours')];
}
// Weather Underground's names and units (wu, windy, pws, wowbe)
function up_fields(string $s, array $d, array $rb, int $now): array {
  $n = fn(string $k) => is_numeric($d[$k] ?? null) ? (float)$d[$k] : null;
  // WU's own rule: windspeedmph = the wind now. The others get the 10-minute average and its direction, as weather services expect
  $q = ['winddir' => $n($s === 'wu' ? 'bearing' : 'avgbearing'), 'windspeedmph' => $n($s === 'wu' ? 'wlatest' : 'wspeed'), 'windgustmph' => $n('wgust'), 'tempf' => $n('temp'), 'humidity' => $n('hum'), 'dewptf' => $n('dew'),
    'baromin' => $n('press'), 'rainin' => up_rain1h($rb, $d['rfall'] ?? null, $now), 'dailyrainin' => $n('rfall'), 'solarradiation' => $n('SolarRad'), 'UV' => $n('UV')];
  foreach (['winddir', 'humidity'] as $k) if ($q[$k] !== null) $q[$k] = round($q[$k]);   // whole numbers there
  if ($s === 'windy') unset($q['dailyrainin']); if ($s === 'wowbe') unset($q['UV']);   // not in their lists
  return ['dateutc' => gmdate('Y-m-d H:i:s', $now)] + array_map('up_num', up_have($q)) + ['softwaretype' => UP_SW];
}
// OpenWeatherMap's measurement ($r24 = rain of 24 hours in inches, or null)
function up_owm(string $id, array $d, array $rb, ?float $r24, int $t): array {
  $m = up_metric($d, $rb, $t); $r = fn($v, $dp = 1) => $v === null ? null : ($dp ? round($v, $dp) : (int)round($v));
  return up_have(['station_id' => $id, 'dt' => $t, 'temperature' => $r($m['t']), 'wind_speed' => $r($m['wa']), 'wind_gust' => $r($m['wg']), 'wind_deg' => $r($m['ba'], 0), 'pressure' => $r($m['p']), 'humidity' => $r($m['h'], 0),
    'rain_1h' => $r($m['r1']), 'rain_24h' => $r24 === null ? null : round($r24 * 25.4, 1), 'dew_point' => $r($m['dew'])]);
}
// Wind of the last $sec seconds from the receiver's own 10-minute list, in knots: [average, highest gust, lowest], or null
function up_wind(int $sec, int $now): ?array {
  $w = array_values(array_filter((array)(push_read('push-state.json')['wb'] ?? []), fn($x) => is_array($x) && $x[0] > $now - $sec && is_numeric($x[1] ?? null))); if (!$w) return null;
  $v = array_column($w, 1); $k = .868976; return [array_sum($v) / count($v) * $k, max(max($v), max(array_map(fn($x) => (float)($x[2] ?? 0), $w))) * $k, min($v) * $k];
}
// The APRS weather line. Every part has a fixed width; a missing one is dots or left out
function up_aprs(string $id, array $d, array $rb, ?float $r24, int $now): string {
  $n = fn(string $k) => is_numeric($d[$k] ?? null) ? (float)$d[$k] : null; $p3 = fn($v) => $v === null ? '...' : sprintf('%03d', min(999, max(0, (int)round($v))));
  $pos = function (float $v, int $w, string $a, string $b) { $x = abs($v); $g = (int)$x; $m = round(($x - $g) * 60, 2); if ($m >= 60) { $g++; $m = 0; } return sprintf("%0{$w}d%05.2f", $g, $m) . ($v < 0 ? $b : $a); };
  $b = $n('avgbearing'); if ($b !== null && ($b = (float)((int)round($b) % 360)) === 0.0) $b = 360.0;   // north = 360, 000 means unknown
  $t = $n('temp'); $h = $n('hum'); $pr = $n('press'); $sol = $n('SolarRad'); $r1 = up_rain1h($rb, $d['rfall'] ?? null, $now); $rf = $n('rfall');
  $o = strtoupper($id) . '>APRS,TCPIP*:@' . gmdate('dHi', $now) . 'z' . $pos((float)STATION_LAT, 2, 'N', 'S') . '/' . $pos((float)STATION_LON, 3, 'E', 'W') . '_' . $p3($b) . '/' . $p3($n('wspeed')) . 'g' . $p3($n('wgust'))
    . 't' . ($t === null ? '...' : ($t < 0 ? sprintf('-%02d', min(99, (int)round(-$t))) : $p3($t)));
  foreach (['r' => $r1, 'p' => $r24, 'P' => $rf] as $c => $v) if ($v !== null) $o .= $c . $p3($v * 100);
  if ($h !== null) $o .= 'h' . sprintf('%02d', (int)round(min(100, max(1, $h))) % 100);
  if ($pr !== null) $o .= 'b' . sprintf('%05d', (int)round($pr * HPA_IN * 10));
  if ($sol !== null && $sol < 2000) $o .= $sol >= 999.5 ? 'l' . $p3($sol - 1000) : 'L' . $p3($sol);
  return $o . 'e' . UP_SW;
}
// Hands one line to the APRS network: [1, ''] = taken (it never says more), [401, …] = the passcode is wrong, [0, ''] = no connection
function up_aprs_send(array $k, string $line): array {
  $ham = $k['key'] !== '-1'; $s = @stream_socket_client('tcp://' . UP_URL[$ham ? 'aprs' : 'cwop'], $e, $m, 8); if (!$s) return [0, '']; stream_set_timeout($s, 6); $id = strtoupper($k['id']); $l = '';
  fgets($s, 512); if (@fwrite($s, "user $id pass {$k['key']} vers " . UP_SW . " 1\r\n") === false) { fclose($s); return [0, '']; }
  for ($i = 0; $i < 5 && ($l = fgets($s, 512)) !== false && stripos($l, 'logresp') === false; $i++);
  if ($l === false || stripos((string)$l, 'logresp') === false) { fclose($s); return [0, '']; }
  if ($ham && stripos($l, 'unverified') !== false) { fclose($s); return [401, '']; }
  $w = @fwrite($s, $line . "\r\n"); usleep(1500000); fclose($s); return $w ? [1, ''] : [0, ''];   // a moment before closing, else the server may drop the line
}

function up_http(string $url, array $head = [], ?string $body = null): array {   // [status, body]; 0 = no answer; $body = POST JSON. Redirects are not followed: the address may hold a password
  $h = $head; if ($body !== null) $h[] = 'Content-Type: application/json'; $h[] = trim(PWS_UA); $http_response_header = [];
  $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true, 'follow_location' => 0, 'header' => implode("\r\n", $h)] + ($body !== null ? ['method' => 'POST', 'content' => $body] : [])]));
  $st = (int)preg_replace('/^\S+\s+(\d+).*$/', '$1', (string)($http_response_header[0] ?? '')); return $r === false || !$st ? [0, ''] : [$st, substr((string)$r, 0, 60000)];
}
const UP_REFUSED = 'the station ID or the password was refused';
function up_clean(string $t): string { return push_cut(trim((string)preg_replace('/[^\w .,:()%-]/', '', $t)), 120); }
// What an answer means: ['ok'|'no' (refused)|'later' (too soon)|'fail', reason, earliest time for the next one (0 = as set)]
function up_answer(string $s, int $st, string $b, int $now): array {
  if (!$st) return ['fail', 'no answer', 0];
  if ($s === 'cwop' && $st === 1) return ['ok', '', 0];
  if ($s === 'wcloud' && $st === 200 && preg_match('/^\s*(\d{3})\b/', $b, $m)) $st = (int)$m[1];
  if ($st === 401 || $st === 403) return ['no', $s === 'owm' ? 'the API key was refused (a new key can take up to two hours to work)' : ($s === 'neverin' ? 'the key was refused' : ($s === 'cwop' ? 'the passcode was refused' : UP_REFUSED)), 0];
  $j = json_decode($b, true); $j = is_array($j) ? $j : [];
  if ($s === 'windy') {
    if ($st === 200 || $st === 409) return ['ok', '', 0]; $m = is_array($j['message'] ?? '') ? implode(', ', array_filter($j['message'], 'is_string')) : (string)($j['message'] ?? '');
    if ($st === 429) { $t = strtotime((string)($j['retry_after'] ?? '')) ?: $now + 300; return ['later', 'another reading arrived there less than 5 minutes ago', min(max($t + 5, $now + 30), $now + 3600)]; }
    if ($st === 400) return stripos($m, 'password') !== false || stripos($m, 'station') !== false || $m === '' ? ['no', UP_REFUSED, 0] : ['fail', 'the reading was not accepted (' . up_clean($m) . ')', 0];
  }
  if ($st === 429) return ['later', 'it says readings come too often (is something else sending too?)', $now + 600];
  if ($s === 'wowbe' && $st === 422) { $m = up_clean((string)($j['message'] ?? '')); return isset($j['errors']['siteid']) || isset($j['errors']['siteAuthenticationKey']) ? ['no', UP_REFUSED, 0] : ['fail', "the reading was not accepted ($m)", 0]; }
  if ($s === 'owm') return $st >= 200 && $st < 300 ? ['ok', '', 0] : ($st === 404 || $st === 400 && stripos($b, 'station') !== false ? ['no', 'it does not know this station ID', 0] : ['fail', "it answered with error $st", 0]);
  if ($st >= 200 && $st < 300) switch ($s) {
    case 'wu': case 'pws':
      if (preg_match('/INVALIDPASSWORDID|ERROR:?[^<]*(ID|Password)/i', $b)) return ['no', UP_REFUSED, 0];
      return ($s === 'wu' ? stripos($b, 'success') !== false : stripos($b, 'ERROR') === false) ? ['ok', '', 0] : ['fail', 'the reading was not accepted', 0];
    case 'awekas': $mu = min(3600, (int)($j['minuploadtime'] ?? 0));
      if (!isset($j['status'])) return ['fail', 'the reading was not accepted', 0];
      if ((int)$j['status'] > 0) return ['ok', '', $mu ? $now + $mu : 0];
      return $mu === 0 && !empty($j['authentication']) ? ['later', 'it says readings come too often (is something else sending too?)', $now + 600] : (empty($j['authentication']) ? ['no', 'the user name or the password was refused', 0] : ['fail', 'the reading was not accepted', 0]);
    case 'windguru': $b = trim(strip_tags($b));
      if (preg_match('/^OK\b/i', $b)) return ['ok', '', 0];
      return preg_match('/unknown station|hash|password|auth|wrong/i', $b) ? ['no', UP_REFUSED, 0] : ['fail', 'the reading was not accepted' . ($b !== '' ? ' (' . up_clean($b) . ')' : ''), 0];
    case 'wowbe': case 'neverin': return isset($j['error']) ? ['fail', 'the reading was not accepted', 0] : ['ok', '', 0];
    case 'wcloud': return ['ok', '', 0];
  }
  return ['fail', "it answered with error $st", 0];
}
// One reading to one site. $t = the reading's own time (a missed one: older than now); $x: rf = seconds between Rapid Fire readings (0 = normal), every = its interval in minutes
function up_send(string $s, array $k, array $d, array $rb, int $t, array $x = []): array {
  $now = time(); $get = fn(array $q, string $u = '') => (UP_URL[$u ?: $s]) . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986); $js = fn($v) => json_encode($v, JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION); ini_set('serialize_precision', '-1');
  switch ($s) {
    case 'windy': $a = up_http($get(['id' => $k['id']] + up_fields($s, $d, $rb, $t)), ['Authorization: Bearer ' . $k['key']]); break;
    case 'wu': case 'pws': $rf = $s === 'wu' ? (int)($x['rf'] ?? 0) : 0;
      $a = up_http($get(['ID' => $k['id'], 'PASSWORD' => $k['key']] + up_fields($s, $d, $rb, $t) + ['action' => 'updateraw'] + ($rf ? ['realtime' => 1, 'rtfreq' => $rf] : []), $rf ? 'wurf' : $s)); break;
    case 'wowbe': $q = up_fields($s, $d, $rb, $t); foreach ($q as $f => $v) if (is_numeric($v)) $q[$f] = $v + 0; $a = up_http(UP_URL[$s], [], $js(['siteid' => $k['id'], 'siteAuthenticationKey' => $k['key']] + $q)); break;
    case 'owm': $a = up_http($get(['appid' => $k['key']]), [], $js([up_owm($k['id'], $d, $rb, up_rain24($t, $d['rfall'] ?? null), $t)])); break;
    case 'cwop': $a = up_aprs_send($k, up_aprs($k['id'], $d, $rb, up_rain24($t, $d['rfall'] ?? null), $t)); break;
    case 'wcloud': $m = up_metric($d, $rb, $t); $z = fn($v) => $v === null ? null : (string)(int)round($v * 10);
      $a = up_http($get(['wid' => $k['id'], 'key' => $k['key']] + up_have(['temp' => $z($m['t']), 'chill' => $z($m['chill']), 'dew' => $z($m['dew']), 'hum' => $m['h'] === null ? null : (string)(int)round($m['h']), 'wspd' => $z($m['wl']), 'wspdhi' => $z($m['wg']), 'wspdavg' => $z($m['wa']),
        'wdir' => $m['b'] === null ? null : (string)(int)round($m['b']), 'wdiravg' => $m['ba'] === null ? null : (string)(int)round($m['ba']), 'bar' => $z($m['p']), 'rain' => $z($m['r']), 'rainrate' => $z($m['rr']), 'solarrad' => $z($m['sol']), 'uvi' => $z($m['uv'])]) + ['date' => gmdate('Ymd', $t)])); break;
    case 'windguru': $m = up_metric($d, $rb, $t); $kn = 1.943844; $iv = max(1, (int)($x['every'] ?? 5)); $salt = bin2hex(random_bytes(8));
      $w = up_wind(min(600, $iv * 60), $now) ?? [$m['wa'] === null ? null : $m['wa'] * $kn, $m['wg'] === null ? null : $m['wg'] * $kn, null]; $r = fn($v, $dp = 1) => $v === null ? null : up_num($v, $dp);
      $a = up_http($get(['uid' => $k['id'], 'salt' => $salt, 'hash' => md5($salt . $k['id'] . $k['key'])] + up_have(['interval' => (string)($iv * 60), 'wind_avg' => $r($w[0]), 'wind_max' => $r($w[1]), 'wind_min' => $r($w[2]), 'wind_direction' => $r($m['ba'], 0),
        'temperature' => $r($m['t']), 'rh' => $r($m['h'], 0), 'mslp' => $r($m['p']), 'precip' => $r($m['r1']), 'precip_interval' => $m['r1'] === null ? null : '3600']))); break;
    case 'neverin': $m = up_metric($d, $rb, $t); $r = fn($v, $dp = 1) => $v === null ? null : ($dp ? round($v, $dp) : (int)round($v));
      $a = up_http(UP_URL[$s], [], $js(up_have(['key' => $k['key'], 'time' => gmdate('Y-m-d\TH:i:s\Z', $t), 'temp' => $r($m['t']), 'rh' => $r($m['h'], 0), 'baro_rel' => $r($m['p']), 'wspeed' => $r($m['wl']), 'wavg' => $r($m['wa']), 'wgust' => $r($m['wg']), 'winddir' => $r($m['ba'], 0),
        'precip_total' => $r($m['ry']), 'uv' => $r($m['uv']), 'solar' => $r($m['sol'], 0), 'software' => UP_SW]))); break;
    case 'awekas': $m = up_metric($d, $rb, $t); $r = fn($v, $dp = 1) => $v === null ? '' : up_num($v, $dp); $kh = fn($v) => $v === null ? '' : up_num($v * 3.6, 1); $r24 = up_rain24($t, $d['rfall'] ?? null); $L = (new DateTime("@$t"))->setTimezone(new DateTimeZone(STATION_TZ));
      $v = array_fill(1, 111, ''); $p = $m['ptr']; foreach ([1 => $k['id'], 2 => md5($k['key']), 3 => $L->format('d.m.Y'), 4 => $L->format('H:i'), 5 => $r($m['t']), 6 => $r($m['h'], 0), 7 => $r($m['p']), 8 => $r($m['r']), 9 => $kh($m['wa']), 10 => $r($m['ba'], 0), 14 => 'en',
        15 => $p === null ? '' : (string)(abs($p) <= .1 ? 0 : (abs($p) > 3.5 ? 2 : 1) * ($p < 0 ? -1 : 1)), 16 => $kh($m['wg']), 17 => $r($m['sol']), 18 => $r($m['uv']), 20 => $r($m['sun'], 2), 22 => $r($m['rr']), 23 => UP_SW, 26 => $r($m['tL']), 28 => $r($m['tH']),
        35 => $r($m['hL'], 0), 37 => $r($m['hH'], 0), 44 => $r($m['pL']), 46 => $r($m['pH']), 55 => $kh($m['wTM']), 64 => $kh($m['gTM']), 74 => $r24 === null ? '' : up_num($r24 * 25.4, 1), 75 => $r($m['rm']), 78 => $r($m['rrH'])] as $i => $y) $v[$i] = $y;
      $a = up_http($get(['output' => 'json', 'val' => implode(';', $v) . ';'])); break;
    default: return ['fail', 'unknown site', 0];
  }
  return up_answer($s, $a[0], $a[1], $now);
}
// OpenWeatherMap knows a station only by an ID of its own: find it with the key. $new = make one when the account has none. ['ok', ID] or [no|fail|pick|none, words]
function up_owm_station(string $key, bool $new): array {
  $u = UP_URL['owms'] . '?' . http_build_query(['appid' => $key]); [$st, $b] = up_http($u); $a = up_answer('owm', $st, $b, time()); if ($a[0] !== 'ok') return $a;
  $l = array_values(array_filter((array)json_decode($b, true), fn($x) => is_array($x) && preg_match('/^[0-9a-f]{12,40}$/i', (string)($x['id'] ?? $x['ID'] ?? '')))); $id = fn($x) => (string)($x['id'] ?? $x['ID']);
  if (count($l) === 1) return ['ok', $id($l[0])];
  if ($l) return ['pick', implode(', ', array_map(fn($x) => $id($x) . ' (' . up_clean((string)($x['name'] ?? '')) . ')', array_slice($l, 0, 8)))];
  if (!$new) return ['none', ''];
  require_once __DIR__ . '/elev.php'; $alt = null; try { $alt = place_elev((string)STATION_LAT, (string)STATION_LON); } catch (Throwable $e) {}
  [$st, $b] = up_http($u, [], json_encode(['external_id' => 'pws-' . substr(md5(STATION_NAME . STATION_PLACE), 0, 8), 'name' => STATION_NAME, 'latitude' => (float)STATION_LAT, 'longitude' => (float)STATION_LON, 'altitude' => (int)round((float)$alt)]));
  $j = json_decode($b, true); $i = is_array($j) ? (string)($j['ID'] ?? $j['id'] ?? '') : ''; return $st >= 200 && $st < 300 && preg_match('/^[0-9a-f]{12,40}$/i', $i) ? ['ok', $i] : ['fail', "it could not make the station (error $st)"];
}
// Is the login right? Windy can be asked without sending anything; the others only answer to a reading, so they get the present one. 'none' = no fresh reading to try with
function up_check(string $s, array $k): array {
  $now = time();
  if ($s === 'windy') { [$st, $b] = up_http(UP_URL['windyq'] . '?latestLimit=1', ['Authorization: Bearer ' . $k['key']]); if ($st !== 200) return up_answer($s, $st ?: 0, $b, $now);
    $j = json_decode($b, true); $id = is_array($j) ? (string)($j['id'] ?? $j['header']['id'] ?? $j['station']['id'] ?? '') : ''; return $id !== '' && $id !== $k['id'] ? ['no', 'this password belongs to another Windy station', 0] : ['ok', '', 0]; }
  $d = up_live($now); return $d ? up_send($s, $k, $d, (array)(push_read('uploads-state.json')['rb'] ?? []), $now) : ['none', '', 0];
}
// The state after a try: when to try again. Failures wait 2, 5, then 15 minutes (Rapid Fire: the first three 10 seconds); a refused login an hour (sites sometimes refuse a good one for a moment)
function up_after(array $x, array $a, int $every, int $now, string $s = ''): array {
  [$r, $why, $at] = $a; $x['try'] = $now; $ev = $every ? $every * 60 - ($s === 'windy' ? 0 : 3) : 4;   // 3 seconds early: a station sending exactly every 60 s must not miss its turn by a moment. Rapid Fire: 4, so readings every 5 s all go
  if ($r === 'ok') return ['try' => $now, 'ok' => $now, 'err' => '', 'no' => false, 'n' => 0, 'next' => max($now + $ev, $at)] + array_intersect_key($x, ['cu' => 1, 'cud' => 1]);
  if ($r === 'later') { $x['err'] = $why; $x['no'] = false; $x['n'] = ($x['n'] ?? 0) + 1; $x['next'] = $at; return $x; }
  $n = $x['n'] = ($x['n'] ?? 0) + 1; $x['err'] = $why; $x['no'] = $r === 'no'; $x['next'] = $now + ($r === 'no' ? 3600 : (!$every && $n <= 3 ? 10 : [120, 300, 900][min($n, 3) - 1])); return $x;
}
// A few missed readings of one site from our own history, then the new state. Stops by itself at the end, or after 3 failures in a row
function up_catch(string $s, array $k, array $x, int $every, int $now): array {
  [$cur, $to, $sent, $bad] = $x['cu']; $step = max(5, $every) * 60; $say = fn(string $t) => [$t, $now]; $p = "$sent missed reading" . ($sent === 1 ? '' : 's') . ' sent afterwards';
  try { $rows = up_hist($cur, $to, $step, $s === 'owm' ? 50 : 3); } catch (Throwable $e) { $rows = null; }
  $a = $rows === null ? ['fail', 'the history could not be read', 0] : ['ok', '', 0];
  if ($rows === []) { unset($x['cu']); $x['cud'] = $say($sent ? "$p." : 'No missed readings were found in the site\'s history for that time.'); return $x; }
  if ($rows && $s === 'owm') { $u = UP_URL['owm'] . '?' . http_build_query(['appid' => $k['key']]); [$st, $b] = up_http($u, [], json_encode(array_map(fn($r) => up_owm($k['id'], $r[1], $r[2], null, $r[0]), $rows))); $a = up_answer($s, $st, $b, $now); if ($a[0] === 'ok') { $cur = end($rows)[0]; $sent += count($rows); } }
  elseif ($rows) foreach ($rows as [$t, $d, $rb]) { $a = up_send($s, $k, $d, $rb, $t); if ($a[0] !== 'ok') break; $cur = $t; $sent++; }
  if ($a[0] !== 'ok' && ++$bad >= 3) { unset($x['cu']); $x['cud'] = $say(($sent ? "$sent missed readings sent afterwards, then it stopped: " : 'Missed readings were not accepted: ') . $a[1] . '.'); return $x; }
  $x['cu'] = [$cur, $to, $sent, $a[0] === 'ok' ? 0 : $bad, $now + ($a[0] === 'ok' ? 4 : 600)]; return $x;
}
// Admin page: fill a period from our own history (station time already turned into seconds). '' = started
function up_fill(string $s, int $from, int $to): string {
  $now = time(); if (!in_array($s, UP_CATCH, true)) return 'This site takes no old readings.'; if ($from >= $to) return 'The start must be before the end.'; if ($from < $now - UP_FILL_DAYS * 86400) return 'The start can be at most ' . UP_FILL_DAYS . ' days ago.';
  try { $n = count(up_hist($from, min($to, $now), max(5, up_set($s)['every']) * 60, 1000)); } catch (Throwable $e) { return 'The site\'s own history could not be read, so there is nothing to send from.'; }
  if (!$n) return 'The site\'s history has no readings in that time.'; $x = push_read('uploads-state.json')[$s] ?? []; $x['cu'] = [$from, min($to, $now), 0, 0, 0]; unset($x['cud']); up_state_put($s, $x); return '';
}
// After each reading (station-in.php). $only + $force = "Send now" on the admin page → its answer
function up_run(string $only = '', bool $force = false): ?array {
  $on = up_on(); if ($only !== '') $on = up_key($only) ? [$only] : []; if (!$on) return null;
  $lk = @fopen(push_dir() . '/uploads.lock', 'c'); if (!$lk) return null; @set_time_limit(180);
  if (!flock($lk, LOCK_EX | LOCK_NB)) { if (!$force) return null; flock($lk, LOCK_EX); }   // the reading before this one is still being sent: this one is not needed
  $now = time(); $d = up_live($now); $S = push_read('uploads-state.json'); $out = null;
  if ($d) {
    $rb = up_rain((array)($S['rb'] ?? []), $d['rfall'] ?? null, $now); $chg = $rb !== ($S['rb'] ?? []); $S['rb'] = $rb;
    foreach ($on as $s) {
      if (!$force && $now < (int)($S[$s]['next'] ?? 0)) continue;
      $ev = up_set($s)['every']; $old = $S[$s] ?? []; $k = up_key($s); $now = time(); $ok = (int)($old['ok'] ?? 0);
      if ($ev) { $S[$s] = ['try' => $now, 'next' => $now + 120] + $old; push_write('uploads-state.json', $S); }   // noted first: a crash half-way must not send every 5 seconds
      $out = up_send($s, $k, $d, $rb, $now, ['every' => $ev, 'rf' => $ev ? 0 : max(3, min(60, $ok ? $now - $ok : 5))]);
      if ($s === 'awekas' && $out[0] === 'no' && $now - $ok < 1800) $out = ['later', 'it says readings come too often (is something else sending too?)', $now + 600];   // it answers the same to a wrong password and to "too soon"; the password was right a moment ago
      $S[$s] = $force && $out[0] === 'later' ? $old : up_after($S[$s] ?? [], $out, $ev, $now, $s); $chg = true;   // "Send now" too soon is no failure
      // It had stopped taking readings and does again: send what our history has for the time between
      if ($out[0] === 'ok' && $ok && in_array($s, UP_CATCH, true) && $now - $ok > max(5, $ev) * 60 + 600 && empty($S[$s]['cu'])) $S[$s]['cu'] = [max($ok + 60, $now - UP_FILL_DAYS * 86400), $now - 60, 0, 0, 0];
    }
    if (!$force) foreach ($on as $s) if (is_array($S[$s]['cu'] ?? null) && empty($S[$s]['n']) && time() >= $S[$s]['cu'][4]) { $S[$s] = up_catch($s, up_key($s), $S[$s], up_set($s)['every'], time()); $chg = true; }
    if ($chg) push_write('uploads-state.json', $S);
  } elseif ($force) $out = ['none', '', 0];
  flock($lk, LOCK_UN); fclose($lk); return $out;
}
// A site that keeps failing, in words for the Status page, the troubleshooting log and Discord's Site problems ('' = fine)
function up_bad(string $s): string {
  if (!in_array($s, up_on(), true)) return ''; $x = up_state($s); $n = UP_SITES[$s];
  if ($x['no'] && $x['n'] >= 2) return "$n refuses the station's readings: " . $x['err'] . '. Check them on the Uploads page.';
  return $x['n'] >= 3 && time() - $x['ok'] > 1800 ? "Readings don't reach $n: " . $x['err'] . '. They are tried again by themselves.' : '';
}
