<?php
/* =============================================================================
   lib/uploads.php — sends the station's readings on to weather sites (owner's request 2026-12-29: CumulusMX did this, and it is switched off now).
   Web-blocked by lib/.htaccess. Works for every station brand, because it starts from our own reading (admin_data/push-live.json), not from a logger's
   upload boxes. Only while the station sends directly to this site (STATION_SRC 'link'): with CumulusMX as the source CumulusMX uploads itself.

   When: station-in.php calls up_run() after each reading has been taken and the sender has its answer, so nothing waits for these sites and no
   scheduled task is needed (some hosts run that only every 15 minutes). A site gets a reading when its interval is over; never an old reading.
   All three understand Weather Underground's upload format (°F, mph, inHg, in, UTC time):
     pws    PWSweather            ID + PASSWORD in the address; answers 401 / "ERROR: …" when refused
     wu     Weather Underground   ID + PASSWORD (station key); answers "success", 401 "unauthorized"
     windy  Windy stations v2     id in the address, station password as a Bearer header; at most one every 5 minutes (429 + retry_after); 400 = wrong
            password / station; 409 = the same again. Its older API (API key + station number, what WiFiLogger 2.43 uses) ends with 2026.
   A value the station didn't send is left out, never sent as 0. rainin = rain of the last hour from our own list (state 'rb'), left out until it covers 55 minutes.
   Files in admin_data/: keys.json 'up_<site>' {id, key}; uploads.json {<site>: {on, every (minutes)}}; uploads-state.json {rb, <site>: {try, ok, err, no (refused), n (failures in a row), next}}; uploads.lock.
   Nothing here ever prints or logs a password. Tests may define UP_URL (auto_prepend).
   ============================================================================= */
require_once __DIR__ . '/pushin.php';
require_once __DIR__ . '/secrets.php';

const UP_SITES = ['pws' => 'PWSweather', 'wu' => 'Weather Underground', 'windy' => 'Windy'];
const UP_EVERY = [5, 10, 15, 30];
const UP_FRESH = 120;                 // seconds: an older reading is never sent
if (!defined('UP_URL')) define('UP_URL', ['pws' => 'https://www.pwsweather.com/pwsupdate/pwsupdate.php', 'wu' => 'https://weatherstation.wunderground.com/weatherstation/updateweatherstation.php',
  'windy' => 'https://stations.windy.com/api/v2/observation/update', 'windyq' => 'https://stations.windy.com/api/v2/observation']);

function up_key(string $s, bool $fresh = false): ?array { $k = secrets_admin($fresh)["up_$s"] ?? null; return is_array($k) && ($k['id'] ?? '') !== '' && ($k['key'] ?? '') !== '' ? ['id' => (string)$k['id'], 'key' => (string)$k['key']] : null; }
function up_set(string $s): array { $c = push_read('uploads.json')[$s] ?? []; $e = (int)($c['every'] ?? 5); return ['on' => !empty($c['on']), 'every' => in_array($e, UP_EVERY, true) ? $e : 5]; }
function up_state(string $s): array { $x = push_read('uploads-state.json')[$s] ?? []; return ['try' => (int)($x['try'] ?? 0), 'ok' => (int)($x['ok'] ?? 0), 'err' => (string)($x['err'] ?? ''), 'no' => !empty($x['no']), 'n' => (int)($x['n'] ?? 0), 'next' => (int)($x['next'] ?? 0)]; }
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
// The fields every site gets (Weather Underground's names and units)
function up_fields(string $s, array $d, array $rb, int $now): array {
  $n = fn(string $k) => is_numeric($d[$k] ?? null) ? (float)$d[$k] : null;
  // WU's own rule: windspeedmph = the wind now. The others get the 10-minute average and its direction, as weather services expect
  $q = ['winddir' => $n($s === 'wu' ? 'bearing' : 'avgbearing'), 'windspeedmph' => $n($s === 'wu' ? 'wlatest' : 'wspeed'), 'windgustmph' => $n('wgust'), 'tempf' => $n('temp'), 'humidity' => $n('hum'), 'dewptf' => $n('dew'),
    'baromin' => $n('press'), 'rainin' => up_rain1h($rb, $d['rfall'] ?? null, $now), 'dailyrainin' => $n('rfall'), 'solarradiation' => $n('SolarRad'), 'UV' => $n('UV')];
  if ($s === 'windy') unset($q['dailyrainin']);                      // not in its list
  return ['dateutc' => gmdate('Y-m-d H:i:s', $now)] + array_map(fn($v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'), array_filter($q, fn($v) => $v !== null)) + ['softwaretype' => 'KonaWeather'];
}
function up_http(string $url, array $head = []): array {               // [status, body]; 0 = no answer. Redirects are not followed: the address holds a password
  $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true, 'follow_location' => 0, 'header' => implode("\r\n", $head) . ($head ? "\r\n" : '') . PWS_UA]]));
  $st = (int)preg_replace('/^\S+\s+(\d+).*$/', '$1', (string)($http_response_header[0] ?? '')); return $r === false || !$st ? [0, ''] : [$st, substr((string)$r, 0, 4000)];
}
const UP_REFUSED = 'the station ID or the password was refused';
// What an answer means: ['ok'|'no' (refused)|'later' (too soon)|'fail', reason, retry time]
function up_answer(string $s, int $st, string $b, int $now): array {
  if (!$st) return ['fail', 'no answer', 0];
  if ($st === 401 || $st === 403) return ['no', UP_REFUSED, 0];
  if ($s === 'windy') {
    if ($st === 200 || $st === 409) return ['ok', '', 0]; $j = json_decode($b, true); $m = is_array($j) ? (is_array($j['message'] ?? '') ? implode(', ', array_filter($j['message'], 'is_string')) : (string)($j['message'] ?? '')) : '';
    if ($st === 429) { $t = strtotime((string)($j['retry_after'] ?? '')) ?: $now + 300; return ['later', 'another reading arrived there less than 5 minutes ago', min(max($t + 5, $now + 30), $now + 3600)]; }
    if ($st === 400) return stripos($m, 'password') !== false || stripos($m, 'station') !== false || $m === '' ? ['no', UP_REFUSED, 0] : ['fail', 'the reading was not accepted (' . push_cut(preg_replace('/[^\w .,:%-]/', '', $m), 120) . ')', 0];
  } elseif ($st === 200) {
    if (preg_match('/INVALIDPASSWORDID|ERROR:?[^<]*(ID|Password)/i', $b)) return ['no', UP_REFUSED, 0];
    if ($s === 'wu' ? stripos($b, 'success') !== false : stripos($b, 'ERROR') === false) return ['ok', '', 0];
    return ['fail', 'the reading was not accepted', 0];
  }
  return ['fail', "it answered with error $st", 0];
}
function up_send(string $s, array $k, array $d, array $rb, int $now): array {
  $q = up_fields($s, $d, $rb, $now); $h = [];
  if ($s === 'windy') { $q = ['id' => $k['id']] + $q; $h = ['Authorization: Bearer ' . $k['key']]; } else $q = ['ID' => $k['id'], 'PASSWORD' => $k['key']] + $q + ['action' => 'updateraw'];
  [$st, $b] = up_http(UP_URL[$s] . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986), $h); return up_answer($s, $st, $b, $now);
}
// Is the login right? Windy can be asked without sending anything; the other two only answer to a reading, so they get the present one. 'none' = no fresh reading to try with
function up_check(string $s, array $k): array {
  $now = time();
  if ($s === 'windy') { [$st, $b] = up_http(UP_URL['windyq'] . '?latestLimit=1', ['Authorization: Bearer ' . $k['key']]); if ($st !== 200) return up_answer($s, $st ?: 0, $b, $now);
    $j = json_decode($b, true); $id = is_array($j) ? (string)($j['id'] ?? $j['header']['id'] ?? $j['station']['id'] ?? '') : ''; return $id !== '' && $id !== $k['id'] ? ['no', 'this password belongs to another Windy station', 0] : ['ok', '', 0]; }
  $d = up_live($now); return $d ? up_send($s, $k, $d, [], $now) : ['none', '', 0];
}
// The state after a try: when to try again. Failures wait 2, 5, then 15 minutes; a refused login an hour (sites sometimes refuse a good one for a moment)
function up_after(array $x, array $a, int $every, int $now): array {
  [$r, $why, $at] = $a; $x['try'] = $now;
  if ($r === 'ok') return ['try' => $now, 'ok' => $now, 'err' => '', 'no' => false, 'n' => 0, 'next' => $now + $every * 60];
  if ($r === 'later') { $x['err'] = $why; $x['no'] = false; $x['n'] = ($x['n'] ?? 0) + 1; $x['next'] = $at; return $x; }
  $n = $x['n'] = ($x['n'] ?? 0) + 1; $x['err'] = $why; $x['no'] = $r === 'no'; $x['next'] = $now + ($r === 'no' ? 3600 : [120, 300, 900][min($n, 3) - 1]); return $x;
}
// After each reading (station-in.php). $only + $force = "Send now" on the admin page → its answer
function up_run(string $only = '', bool $force = false): ?array {
  $on = up_on(); if ($only !== '') $on = up_key($only) ? [$only] : []; if (!$on) return null;
  $lk = @fopen(push_dir() . '/uploads.lock', 'c'); if (!$lk) return null;
  if (!flock($lk, LOCK_EX | LOCK_NB)) { if (!$force) return null; flock($lk, LOCK_EX); }   // the reading before this one is still being sent: this one is not needed
  $now = time(); $d = up_live($now); $S = push_read('uploads-state.json'); $out = null;
  if ($d) {
    $rb = up_rain((array)($S['rb'] ?? []), $d['rfall'] ?? null, $now); $chg = $rb !== ($S['rb'] ?? []); $S['rb'] = $rb;
    foreach ($on as $s) {
      if (!$force && $now < (int)($S[$s]['next'] ?? 0)) continue;
      $ev = up_set($s)['every']; $old = $S[$s] ?? []; $S[$s] = ['try' => $now, 'next' => $now + 120] + ($S[$s] ?? []); push_write('uploads-state.json', $S);   // noted first: a crash half-way must not send every 5 seconds
      $out = up_send($s, up_key($s), $d, $rb, $now = time()); $S[$s] = $force && $out[0] === 'later' ? $old : up_after($S[$s], $out, $ev, $now); $chg = true;   // "Send now" too soon is no failure
    }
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
