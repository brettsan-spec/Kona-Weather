<?php
/* =============================================================================
   lib/pushin.php — readings a weather station SENDS to the site (our own data interface; 2026-12-24, first step: test mode).
   Web-blocked by lib/.htaccess. Used by station-in.php (the receiving address) and the admin area's "Station link" page.

   Why: CumulusMX writes data/realtimegauges.txt itself, but most stations (Ecowitt, Ambient, Froggit, many consoles, WeeWX, Meteobridge,
   CumulusMX's own "Custom HTTP" upload) can only SEND bare readings to an address. This file takes such a reading, in either of the two
   common formats, and works out everything else the page reads from realtimegauges.txt (keys in config.js K): today's highs and lows
   with times, 10-minute average wind, gust and direction range, dominant direction, wind run, wind rose, pressure and temperature trend,
   month/year rain, last rain, feels-like, wind chill, dew point, Beaufort, theoretical solar maximum, sunshine, cloud base.

   Accepted (GET or POST form fields, names case-insensitive):
     Ecowitt "Customized" upload (POST, imperial): tempf humidity dewptf windchillf windspeedmph windgustmph winddir baromrelin
       rainratein dailyrainin monthlyrainin yearlyrainin (or the piezo rrain_piezo drain_piezo mrain_piezo yrain_piezo) solarradiation uv
     Weather Underground protocol (GET, imperial; Ambient's "custom server", WeeWX, Meteobridge…): tempf humidity dewptf windspeedmph
       windgustmph winddir baromin dailyrainin rainratein solarradiation UV
     Plain names in any unit (the CumulusMX Custom HTTP template on the admin page): temp hum dew wlatest wspeed wgust bearing avgbearing
       press rfall rrate rmonth ryear solarrad uv feelslike wchill, with tunit=C|F wunit=mph|km/h|m/s|kts|kph punit=hPa|mb|in|kPa runit=mm|in
       (default F, mph, in, in).
     WiFiLogger / WiFiLogger2 (Davis consoles; its Custom Export Setup → "HTTP -> PHP -> MySQL export", modes Wflexp.json / WFLEXP JSON,
       2026-12-26): a JSON body sent with PUT (Content-Type application/json, User-Agent WiFilogger; its "Your Server" box takes a plain
       address on port 80: a ":port" is looked up as a server name and fails), or a form field holding JSON, shaped like the logger's own wflexp.json / wflexpj.json: tempout humout cdew|dew
       windspd windavg10 gust winddir bar rainr raind rainmon solar uv, always in Davis's own units (°F mph inHg in, whatever the console
       shows), plus the CONSOLE's own today's highs/lows with times (hltempout hlhumout hldew hlbar hlwind hlsolar hluv hlrainr; both the
       export's [low, high, low time, high time, …] layout and wflhilow.json's [time, low, time, high] are read). Those are used instead of
       our own extremes: the logger reads the console only once a minute while CumulusMX holds its TCP port, so it would miss short peaks.
       Its rainyear is NOT used (the console's rain year can start in any month, Fujisato's in July); its clock fields are ignored like
       everyone's. Found 2026-12-26: with the logger's "TCP Port" on Pause, CumulusMX holding the port freezes all of the logger's own data
       and exports; CumulusMX's "Disconnect period" (10 s once a minute) gives the logger its turn.
   The secret code (32 hex, admin_data/push.json, made on the admin page) comes as ?k=, as the last part of the path
   (station-in.php/<code>, for consoles whose "path" box takes no "?"), or as WU's PASSWORD field. Everything is kept in station units
   (°F, mph, inHg, in) like realtimegauges.txt. Readings are timed by the SERVER's clock (consoles' clocks drift); the day is the
   station's (STATION_TZ) midnight to midnight.

   The result goes to admin_data/push-live.json (push-test.json until 2026-12-27), never to data/realtimegauges.txt (CumulusMX's own, kept for
   the admin page's comparison and as the fallback). It is the page's live reading only when the admin Station page's source is 'link'
   (STATION_SRC; live.php serves it); otherwise it is a test. Logging history is the next step.
   Files (admin_data/, web-blocked): push.json {key, made}; push-state.json (running day: extremes, buffers; under push.lock);
   push-in.json {at, fmt, n, ip (a WiFiLogger's home address), f (the last fields received, secrets removed), bad (last wrong code), bn}; push-live.json (the result);
   push-raw.json [newest first, ≤ PUSH_RAW: {at, ok, m method, ct content type, q query, b body}] = messages exactly as they came (code,
   passwords, keys, MAC/Wi-Fi names blanked; body ≤ 3000 characters), so a new sender's format can be seen on the admin page.
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/wxcalc.php';
require_once __DIR__ . '/histlog.php';

function push_dir(): string { return dirname(__DIR__) . '/admin_data'; }
function push_read(string $n): array { $f = push_dir() . "/$n"; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; return is_array($j) ? $j : []; }
function push_write(string $n, array $v): bool {
  $f = push_dir() . "/$n"; $t = "$f.tmp" . getmypid();
  if (@file_put_contents($t, json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) === false || !@rename($t, $f)) { @unlink($t); return false; }
  @chmod($f, 0600); return true;
}
// ---- the secret code (same idea as lib/tick.php) ----
function push_key(): array { $j = push_read('push.json'); return preg_match('/^[a-f0-9]{32}$/', (string)($j['key'] ?? '')) ? $j : []; }
function push_make(): bool { return push_write('push.json', ['key' => bin2hex(random_bytes(16)), 'made' => time()]); }
function push_off(): bool { foreach (['push.json', 'push-state.json', 'push-in.json', 'push-live.json', 'push-test.json', 'push-raw.json'] as $n) @unlink(push_dir() . "/$n"); return !is_file(push_dir() . '/push.json'); }

// A JSON object in the request body, or in a POST form field (senders differ), as fields; [] when there is none
function push_json(string $body, array $post): array {
  $try = [trim($body)]; foreach ($post as $v) if (is_string($v)) $try[] = trim($v);
  foreach ($try as $t) if ($t !== '' && $t[0] === '{' && is_array($j = json_decode($t, true))) return $j;
  return [];
}
// The message as it came, for the admin page: secrets and the device's own identifiers blanked
const PUSH_RAW = 5;
function push_blank(string $s): string {
  $s = preg_replace('~(/station-in\.php/)[A-Fa-f0-9]{32}~', '$1•', $s);
  return preg_replace('/("?\b(?:k|key|passkey|password|pass|pwd|mac|apmac|ssid|wid|id|ip)\b"?\s*[:=]\s*"?)[^"&,\s}\]]*/i', '$1•', $s);
}
function push_raw_note(array $raw, bool $ok, int $now): void {
  $L = push_read('push-raw.json'); $L = array_values(array_filter($L, "is_array"));
  array_unshift($L, ['at' => $now, 'ok' => $ok, 'm' => push_cut($raw['m'] ?? '', 8), 'ct' => push_cut($raw['ct'] ?? '', 80), 'q' => push_cut(push_blank(urldecode((string)($raw['q'] ?? ''))), 1000), 'b' => push_cut(push_blank(stripos((string)($raw['ct'] ?? ''), 'urlencoded') !== false ? urldecode((string)($raw['b'] ?? '')) : (string)($raw['b'] ?? '')), 3000)]);
  push_write('push-raw.json', array_slice($L, 0, PUSH_RAW));
}

// ---- units → station units ----
function push_tf(float $v, string $u): float { return strtoupper($u) === 'C' ? $v * 9 / 5 + 32 : $v; }
function push_mph(float $v, string $u): float {
  $u = strtolower(str_replace(' ', '', $u));
  return match ($u) { 'km/h', 'kph', 'kmh' => $v / 1.609344, 'm/s', 'ms' => $v * 2.236936, 'kts', 'kt', 'knots', 'kn' => $v * 1.150779, default => $v };
}
function push_inhg(float $v, string $u): float { $u = strtolower($u); return match ($u) { 'hpa', 'mb', 'mbar' => $v / HPA_IN, 'kpa' => $v * 10 / HPA_IN, default => $v }; }
function push_in(float $v, string $u): float { return strtolower($u) === 'mm' ? $v / 25.4 : $v; }

// Fields of one request → normalised reading (null = not sent or not believable) + the format it looks like
function push_parse(array $in): array {
  $f = []; foreach ($in as $k => $v) if (is_string($k) && is_scalar($v) && strlen($k) <= 40) $f[strtolower($k)] = trim((string)$v);
  $orig = $f;                                                          // as sent, for the admin page's list
  $wfl = isset($f['tempout']) || isset($f['wflver']);                 // WiFiLogger: Davis's own units, its own names
  if ($wfl) {
    foreach (['tempout' => 'temp', 'humout' => 'hum', 'windspd' => 'wlatest', 'windavg10' => 'wspeed', 'gust' => 'wgust', 'winddir' => 'bearing', 'bar' => 'press',
      'rainr' => 'rrate', 'raind' => 'rfall', 'rainmon' => 'rmonth', 'solar' => 'solarrad'] as $a => $b) if (isset($f[$a]) && !isset($f[$b])) $f[$b] = $f[$a];
    if (!isset($f['rfall']) && isset($f['raindly'])) $f['rfall'] = $f['raindly'];
    $f['dew'] = $f['cdew'] ?? ($f['dew'] ?? '');                          // cdew has tenths, dew is whole degrees
  }
  $num = function (string ...$names) use ($f): ?float {
    foreach ($names as $n) { $v = $f[$n] ?? ''; if ($v === '' || $v === '-' || $v === '--' || $v === 'N/A') continue; $v = str_replace(',', '.', $v); if (is_numeric($v) && abs((float)$v) < 1e6 && (float)$v !== -9999.0) return (float)$v; }
    return null;
  };
  if ($wfl) unset($f['tunit'], $f['wunit'], $f['punit'], $f['runit']);   // Davis units only
  $tu = $f['tunit'] ?? 'F'; $wu = $f['wunit'] ?? 'mph'; $pu = $f['punit'] ?? 'in'; $ru = $f['runit'] ?? 'in';
  $T = fn($imp, $plain) => ($x = $num($imp)) !== null ? $x : (($y = $num($plain)) !== null ? push_tf($y, $tu) : null);
  $W = fn($imp, $plain) => ($x = $imp ? $num($imp) : null) !== null ? $x : (($y = $num($plain)) !== null ? push_mph($y, $wu) : null);
  $R = fn(array $imp, $plain) => ($x = $num(...$imp)) !== null ? $x : (($y = $num($plain)) !== null ? push_in($y, $ru) : null);
  $in2 = fn($v, $lo, $hi) => $v !== null && $v >= $lo && $v <= $hi ? $v : null;      // believable range, else "not sent"
  $p = $num('baromrelin', 'baromin'); if ($p === null && ($y = $num('press')) !== null) $p = push_inhg($y, $pu);
  $r = [
    't' => $in2($T('tempf', 'temp'), -100, 160), 'h' => $in2($num('humidity', 'hum'), 0, 100), 'd' => $in2($T('dewptf', 'dew'), -120, 100),
    'fl' => $in2($T('feelslikef', 'feelslike'), -150, 200), 'wc' => $in2($T('windchillf', 'wchill'), -150, 160),
    'wl' => $in2($W('windspeedmph', 'wlatest'), 0, 250), 'wa' => $in2($W('', 'wspeed'), 0, 250), 'wg' => $in2($W('windgustmph', 'wgust'), 0, 300),
    'b' => $in2($num('winddir', 'bearing'), 0, 360), 'ba' => $in2($num('winddir_avg10m', 'avgbearing'), 0, 360),
    'p' => $in2($p, 25, 33),
    'rf' => $in2($R(['dailyrainin', 'drain_piezo'], 'rfall'), 0, 100), 'rr' => $in2($R(['rainratein', 'rrain_piezo'], 'rrate'), 0, 100),
    'rm' => $in2($R(['monthlyrainin', 'mrain_piezo'], 'rmonth'), 0, 500), 'ry' => $in2($R(['yearlyrainin', 'yrain_piezo'], 'ryear'), 0, 2000),
    'sr' => $in2($num('solarradiation', 'solarrad'), 0, 2000), 'uv' => $in2($num('uv'), 0, 25),
  ];
  if ($r['b'] !== null && $r['b'] >= 360) $r['b'] = 0.0;
  if ($r['ba'] !== null && $r['ba'] >= 360) $r['ba'] = 0.0;
  if ($r['wl'] === null && $r['wa'] !== null) $r['wl'] = $r['wa'];                  // only an average sent: use it as "now" too
  if ($wfl) $r['x'] = push_console($in);
  $fmt = $wfl ? 'wfl' : (isset($f['passkey']) || isset($f['stationtype']) ? 'ecowitt' : (isset($f['password']) || isset($f['action']) || isset($f['baromin']) ? 'wu' : (isset($f['tunit']) || isset($f['temp']) ? 'plain' : 'other')));
  // what the admin page may show: every field but the secrets and the station's own ids
  $show = array_diff_key($orig, array_flip(['k', 'passkey', 'password', 'id', 'mac', 'key', 'apmac', 'ssid', 'wid', 'ip']));
  $show = array_filter($show, fn($v) => $v === '' || $v[0] !== '{');   // a form field holding the whole JSON message: its fields are listed one by one
  $show = array_map(fn($v) => push_cut($v, 40), array_slice($show, 0, 60, true));
  return [$r, $fmt, $show];
}
// The console's own today's extremes from a WiFiLogger message: [kind => [low, low time, high, high time]] (null = not given), Davis units
function push_console(array $in): array {
  $in = array_change_key_case($in); $x = [];
  $num = fn($v) => is_numeric($v) && abs((float)$v) < 1e5 ? (float)$v : null;
  $tm = fn($v) => is_string($v) && preg_match('/^(\d{1,2}):(\d\d)$/', $v, $m) && $m[1] < 24 ? sprintf('%02d:%s', $m[1], $m[2]) : null;
  foreach (['t' => 'hltempout', 'h' => 'hlhumout', 'd' => 'hldew', 'p' => 'hlbar', 'g' => 'hlwind', 'sr' => 'hlsolar', 'uv' => 'hluv', 'rr' => 'hlrainr'] as $k => $n) {
    $a = $in[$n] ?? null; if (!is_array($a) || !$a) continue; $a = array_values($a);
    if ($tm($a[0] ?? null) !== null) {                                  // wflhilow.json: [time, value] pairs, low first when there are two (only a high for wind, sun, UV, rain rate)
      $pairs = [[$num($a[1] ?? null), $tm($a[0])], [$num($a[3] ?? null), $tm($a[2] ?? null)]];
      $x[$k] = count($a) >= 4 ? [$pairs[0][0], $pairs[0][1], $pairs[1][0], $pairs[1][1]] : (in_array($k, ['g', 'sr', 'uv', 'rr'], true) ? [null, null, $pairs[0][0], $pairs[0][1]] : [$pairs[0][0], $pairs[0][1], null, null]);
    } else $x[$k] = [$num($a[0] ?? null), $tm($a[2] ?? null), $num($a[1] ?? null), $tm($a[3] ?? null)];   // the export: [day low, day high, low time, high time, month…, year…]
  }
  return $x;
}
function push_cut(string $s, int $n): string { return preg_match('/^.{0,' . $n . '}/su', $s, $m) ? $m[0] : substr($s, 0, $n); }

// ---- small formulas (°F, mph, inHg) ----
function push_dew(float $tF, float $rh): float { $c = ($tF - 32) * 5 / 9; $g = log(max($rh, 1) / 100) + 17.62 * $c / (243.12 + $c); return 243.12 * $g / (17.62 - $g) * 9 / 5 + 32; }   // Magnus
function push_chill(float $tF, float $mph, float $min = 3): float { if ($tF >= 50 || $mph < $min) return $tF; $c = 35.74 + 0.6215 * $tF - 35.75 * $mph ** 0.16 + 0.4275 * $tF * $mph ** 0.16; return min($c, $tF); }   // NWS (= CumulusMX's metric formula); never above the air temperature
function push_heat(float $tF, float $rh): float {                     // NWS heat index (Rothfusz with its adjustments), from 80 °F
  if ($tF < 80) return $tF;
  $hi = -42.379 + 2.04901523 * $tF + 10.14333127 * $rh - .22475541 * $tF * $rh - .00683783 * $tF * $tF - .05481717 * $rh * $rh + .00122874 * $tF * $tF * $rh + .00085282 * $tF * $rh * $rh - .00000199 * $tF * $tF * $rh * $rh;
  if ($rh < 13 && $tF <= 112) $hi -= (13 - $rh) / 4 * sqrt((17 - abs($tF - 95)) / 17); elseif ($rh > 85 && $tF <= 87) $hi += ($rh - 85) / 10 * (87 - $tF) / 5;
  return max($hi, $tF);
}
function push_beaufort(float $mph): int { $ms = $mph * 0.44704; $n = 0; foreach ([0.3, 1.6, 3.4, 5.5, 8.0, 10.8, 13.9, 17.2, 20.8, 24.5, 28.5, 32.7] as $i => $v) if ($ms >= $v) $n = $i + 1; return $n; }   // CumulusMX's m/s steps (ConvertUnits.Beaufort)
// Smallest arc (clockwise from → to) holding every direction: the 10-minute range CumulusMX calls BearingRangeFrom10/To10
function push_range(array $dirs): ?array {
  if (count($dirs) < 2) return null; sort($dirs); $n = count($dirs); $gap = -1; $at = 0;
  for ($i = 0; $i < $n; $i++) { $g = ($i + 1 < $n ? $dirs[$i + 1] : $dirs[0] + 360) - $dirs[$i]; if ($g > $gap) { $gap = $g; $at = $i; } }
  return [(int)round($dirs[($at + 1) % $n]) % 360, (int)round($dirs[$at]) % 360];
}

// ---- one reading in → the running day updated → the realtimegauges-shaped answer ----
function push_take(array $r, int $now): array {
  $tz = new DateTimeZone(STATION_TZ); $dt = (new DateTime('@' . $now))->setTimezone($tz); $day = $dt->format('Y-m-d'); $hm = $dt->format('H:i');
  $S = push_read('push-state.json');
  if (($S['v'] ?? 0) !== 1) $S = ['v' => 1];
  if (($S['day'] ?? '') !== $day) {                                   // a new day: keep the month/year rain totals and the last rain, reset the rest
    $yrf = (float)($S['rf'] ?? 0); $old = (string)($S['day'] ?? '');
    hist_day($S, $old);                                                // the finished day's Dayfile row (lib/histlog.php)
    $mb = $old !== '' && substr($old, 0, 7) === substr($day, 0, 7) ? (float)($S['mb'] ?? 0) + $yrf : 0.0;
    $yb = $old !== '' && substr($old, 0, 4) === substr($day, 0, 4) ? (float)($S['yb'] ?? 0) + $yrf : 0.0;
    $S = ['v' => 1, 'day' => $day, 'mb' => $mb, 'yb' => $yb, 'lr' => $S['lr'] ?? '', 'wb' => $S['wb'] ?? [], 'pb' => $S['pb'] ?? [], 'last' => $S['last'] ?? 0, 'hs' => $S['hs'] ?? false];
  }
  $gap = $S['last'] ? min(max($now - (int)$S['last'], 0), 300) : 0;  // seconds this reading stands for (a long silence counts as 5 min at most)
  $S['last'] = $now; $S['n'] = ($S['n'] ?? 0) + 1;
  $hiLo = function (string $k, ?float $v) use (&$S, $hm) {
    if ($v === null) return;
    if (!isset($S[$k . 'H']) || $v > $S[$k . 'H']) { $S[$k . 'H'] = $v; $S[$k . 'Ht'] = $hm; }
    if (!isset($S[$k . 'L']) || $v < $S[$k . 'L']) { $S[$k . 'L'] = $v; $S[$k . 'Lt'] = $hm; }
  };
  $t = $r['t']; $h = $r['h']; $d = $r['d'] ?? ($t !== null && $h !== null ? push_dew($t, $h) : null);
  // wind: the last 10 minutes [time, now, gust, direction]
  $wb = array_values(array_filter((array)($S['wb'] ?? []), fn($x) => $x[0] > $now - 600));
  if ($r['wl'] !== null) $wb[] = [$now, $r['wl'], $r['wg'] ?? $r['wl'], $r['b']];
  $S['wb'] = $wb;
  $sp = array_column($wb, 1);
  $wa = $r['wa'] ?? ($sp ? array_sum($sp) / count($sp) : null);       // average: as sent (CumulusMX, Davis) or worked out over 10 min
  $wg = $wb ? max(array_column($wb, 2)) : $r['wg'];                    // gust: the highest in 10 minutes, like CumulusMX
  $x = 0; $y = 0; $dirs = [];
  foreach ($wb as $q) if ($q[3] !== null && $q[1] > 0) { $x += $q[1] * sin(deg2rad($q[3])); $y += $q[1] * cos(deg2rad($q[3])); $dirs[] = (float)$q[3]; }
  $ba = $r['ba'] ?? ($x || $y ? fmod(rad2deg(atan2($x, $y)) + 360, 360) : $r['b']);
  $rng = push_range($dirs);
  if ($wa !== null && $gap) {
    $S['wr'] = ($S['wr'] ?? 0) + $wa * $gap / 3600;                   // wind run, miles
    if ($r['b'] !== null && $r['wl'] > 0) {
      $rose = $S['rose'] ?? array_fill(0, 16, 0); $rose[dir16($r['b'])] += $r['wl'] * $gap / 60; $S['rose'] = $rose; }
  }
  // dominant direction, CumulusMX's way (CalculateDominantWindBearing): once a minute the 10-minute average direction × average speed
  $mn = intdiv($now, 60);
  if (!isset($S['dm']) || $mn < $S['dm']) $S['dm'] = $mn;
  elseif ($mn > $S['dm']) { if ($ba !== null && $wa) { $k = min(5, $mn - $S['dm']) * $wa; $S['dx'] = ($S['dx'] ?? 0) + $k * sin(deg2rad($ba)); $S['dy'] = ($S['dy'] ?? 0) + $k * cos(deg2rad($ba)); } $S['dm'] = $mn; }
  if ($wg !== null && (!isset($S['gM']) || $wg > $S['gM'])) { $S['gM'] = $wg; $S['gMt'] = $hm; if ($r['b'] !== null) $S['gMb'] = (int)round($r['b']) % 360 ?: 360; }   // gMb: direction then (Dayfile HWindGBear)
  if ($wa !== null && (!isset($S['aM']) || $wa > $S['aM'])) $S['aM'] = $wa;
  $hiLo('t', $t); $hiLo('h', $h); $hiLo('d', $d); $hiLo('p', $r['p']);
  if ($t !== null && $gap) { $S['tA'] = ($S['tA'] ?? 0) + $t * $gap; $S['tG'] = ($S['tG'] ?? 0) + $gap; }   // the day's average temperature, by time (Dayfile AvgTemp)
  // the console's own extremes win (it sees every reading, a sender only some); not in the first 2 minutes of the day, when a message may still carry yesterday's
  if (!empty($r['x']) && $hm >= '00:02') foreach ($r['x'] as $k => [$lo, $lt, $hi, $ht]) {
    $hiOk = $hi !== null && $ht !== null; $loOk = $lo !== null && $lt !== null;
    if (in_array($k, ['t', 'h', 'd', 'p'], true)) {
      // a Davis console keeps dew point extremes in WHOLE degrees: when our own (worked out to 0.1°) rounds to the same, keep ours (21.3 not 21, like CumulusMX), with the console's time
      $own = fn($v, $o) => $k === 'd' && $o !== null && $v == round($v) && round($o) == $v ? $o : $v;
      if ($hiOk) { $S[$k . 'H'] = $own($hi, $S[$k . 'H'] ?? null); $S[$k . 'Ht'] = $ht; } if ($loOk) { $S[$k . 'L'] = $own($lo, $S[$k . 'L'] ?? null); $S[$k . 'Lt'] = $lt; } }
    elseif ($k === 'g' && $hiOk) { $S['gM'] = $hi; $S['gMt'] = $ht; }
    elseif ($k === 'sr' && $hi !== null) $S['srM'] = $hi;
    elseif ($k === 'uv' && $hi !== null) $S['uvM'] = $hi;
    elseif ($k === 'rr' && $hi !== null) { $S['rrM'] = $hi; $S['rrMt'] = $hi > 0 && $ht !== null ? $ht : ''; }
  }
  // rain: today's total as sent; month/year as sent, else our own sums of finished days + today
  $rf = $r['rf'];
  if ($rf !== null) { if (isset($S['rfM']) && $rf > (float)$S['rfM'] + 0.001) $S['lr'] = $dt->format('Y-m-d H:i'); $S['rf'] = $rf; $S['rfM'] = max($rf, (float)($S['rfM'] ?? $rf)); }   // only a rise above the day's HIGHEST total counts: the first reading of a day (or of the test) already holding rain is not 'rain now', nor is a sender that restarts, sends 0 once, then the real total again (gave a false 'last rain' at 15:53 on 2026-12-26)
  if ($r['rr'] !== null && (!isset($S['rrM']) || $r['rr'] > $S['rrM'])) { $S['rrM'] = $r['rr']; $S['rrMt'] = $r['rr'] > 0 ? $hm : ''; }
  // sun: highest light, UV, and sunshine time (light above 75 % of the clear-sky figure and at least 30 W/m², CumulusMX's defaults SunThreshold / SolarMinimum)
  $cs = clear_sky(STATION_LAT, STATION_LON, $now);
  if ($r['sr'] !== null) { $S['hs'] = true; if ($r['sr'] > ($S['srM'] ?? -1)) $S['srM'] = $r['sr']; if ($r['sr'] >= 30 && $r['sr'] > .75 * $cs) $S['sun'] = ($S['sun'] ?? 0) + $gap; }
  if ($r['uv'] !== null && $r['uv'] > ($S['uvM'] ?? -1)) $S['uvM'] = $r['uv'];
  // trends: pressure and temperature 3 hours back, a point every 4 minutes
  $pb = array_values(array_filter((array)($S['pb'] ?? []), fn($q) => $q[0] > $now - 3 * 3600 - 600));
  if (!$pb || $now - end($pb)[0] >= 240) $pb[] = [$now, $r['p'], $t];
  $S['pb'] = $pb;
  $trend = function (int $i, ?float $v) use ($pb, $now) {               // change per hour over up to 3 hours (needs at least 1 hour)
    if ($v === null) return 0; foreach ($pb as $q) if ($q[$i] !== null && $now - $q[0] >= 3600) return ($v - $q[$i]) / (($now - $q[0]) / 3600); return 0;
  };
  push_write('push-state.json', $S);
  $r1 = fn($v) => $v === null ? null : round($v, 1); $r2 = fn($v) => $v === null ? null : round($v, 2);
  $fl = $r['fl'] ?? ($t === null ? null : ($t <= 50 ? push_chill($t, (float)($wa ?? 0)) : ($h !== null ? push_heat($t, $h) : $t)));
  $wc = $r['wc'] ?? ($t === null ? null : push_chill($t, (float)($wa ?? 0), 5.4 / 1.609344));   // CumulusMX: no wind chill below 1.5 m/s = 5.4 km/h average wind (DoWindChill)
  $dom = isset($S['dx']) && ($S['dx'] || $S['dy']) ? DIRS16[dir16(fmod(rad2deg(atan2($S['dx'], $S['dy'])) + 360, 360))] : '';
  return [
    'date' => $hm, 'timeUTC' => gmdate('Y,n,j,G,i,s', $now), 'tempunit' => 'F', 'windunit' => 'mph', 'pressunit' => 'in', 'rainunit' => 'in', 'version' => '', 'build' => '', 'src' => 'push',
    'temp' => $r1($t), 'tempTH' => $r1($S['tH'] ?? null), 'TtempTH' => $S['tHt'] ?? '', 'tempTL' => $r1($S['tL'] ?? null), 'TtempTL' => $S['tLt'] ?? '',
    'hum' => $h === null ? null : (int)round($h), 'humTH' => isset($S['hH']) ? (int)round($S['hH']) : null, 'humTL' => isset($S['hL']) ? (int)round($S['hL']) : null,
    'dew' => $r1($d), 'dewpointTH' => $r1($S['dH'] ?? null), 'dewpointTL' => $r1($S['dL'] ?? null),
    'feelslike' => $r1($fl), 'wchill' => $r1($wc), 'temptrend' => $r1($trend(2, $t)),
    'wlatest' => $r1($r['wl']), 'wspeed' => $r1($wa), 'wgust' => $r1($wg), 'wgustTM' => $r1($S['gM'] ?? null), 'TwgustTM' => $S['gMt'] ?? '', 'windTM' => $r1($S['aM'] ?? null),
    'bearing' => $r['b'] === null ? null : (int)round($r['b']), 'avgbearing' => $ba === null ? null : (int)round($ba) % 360,
    'BearingRangeFrom10' => $rng[0] ?? null, 'BearingRangeTo10' => $rng[1] ?? null, 'domwinddir' => $dom,
    'Tbeaufort' => isset($S['aM']) ? 'F' . push_beaufort($S['aM']) : '', 'windrun' => $r1($S['wr'] ?? 0),
    'WindRoseData' => array_map(fn($v) => round($v, 1), $S['rose'] ?? array_fill(0, 16, 0)),
    'press' => $r2($r['p']), 'pressTL' => $r2($S['pL'] ?? null), 'pressTH' => $r2($S['pH'] ?? null),   'presstrendval' => round($trend(1, $r['p']), 3),   // pressTL / pressTH = today's low / high: CumulusMX's names (its pressL / pressH are the all-time record low / high, 2026-12-25); presstrendval sat inside this comment until 2026-12-26 and was never sent
    'rfall' => $r2($rf ?? ($S['rf'] ?? null)), 'rrate' => $r2($r['rr']), 'rrateTM' => $r2($S['rrM'] ?? null), 'TrrateTM' => $S['rrMt'] ?? '',
    'rmonth' => $r2($r['rm'] ?? (($S['mb'] ?? 0) + ($S['rf'] ?? 0))), 'ryear' => $r2(max($r['ry'] ?? (($S['yb'] ?? 0) + ($S['rf'] ?? 0)), $r['rm'] ?? 0)), 'LastRainTipISO' => $S['lr'] ?? '',   // ryear: our own year sum only covers the days since the link started (needs the history step), so never less than the month the console sends
    'SolarRad' => $r['sr'] === null ? null : (int)round($r['sr']), 'SolarTM' => isset($S['srM']) ? (int)round($S['srM']) : null, 'CurrentSolarMax' => (int)round($cs),
    'sunhours' => !empty($S['hs']) ? round(($S['sun'] ?? 0) / 3600, 1) : null,
    'UV' => $r1($r['uv']), 'UVTH' => $r1($S['uvM'] ?? null),
    'cloudbasevalue' => $t !== null && $d !== null ? (int)round(max(0, $t - $d) * 1000 / 4.5) : null, 'cloudbaseunit' => 'ft',
    'forecast' => '', 'SensorContactLost' => '0',
  ];
}

// The receiving address's whole job: check the code, take the reading, save the result. Returns the HTTP status.
function push_receive(array $fields, string $pathCode, array $raw = []): int {
  $key = push_key(); if (!$key) return 404;                            // switched off
  $code = strtolower($pathCode !== '' ? $pathCode : (string)($fields['k'] ?? $fields['K'] ?? $fields['PASSWORD'] ?? $fields['password'] ?? ''));
  $lf = push_dir() . '/push.lock'; $lk = @fopen($lf, 'c'); if ($lk) flock($lk, LOCK_EX);
  $I = push_read('push-in.json'); $now = time();
  if (!preg_match('/^[a-f0-9]{32}$/', $code) || !hash_equals($key['key'], $code)) {
    if ($now - (int)($I['bad'] ?? 0) >= 10) { $I['bad'] = $now; $I['bn'] = ($I['bn'] ?? 0) + 1; push_write('push-in.json', $I); if ($raw) push_raw_note($raw, false, $now); }   // shown on the admin page, at most every 10 s
    return 404;
  }
  if ($now - (int)($I['at'] ?? 0) < 2) return 200;                     // faster than every 2 seconds: thanked, not used
  if ($raw) push_raw_note($raw, true, $now);
  [$r, $fmt, $show] = push_parse($fields);
  if (count(array_filter($r, fn($v) => $v !== null && $v !== [])) === 0) { $I['empty'] = $now; push_write('push-in.json', $I); return 200; }
  $out = push_take($r, $now);
  push_write('push-live.json', $out); if (is_file(push_dir() . '/push-test.json')) @unlink(push_dir() . '/push-test.json');   // the old test file's name
  try { hist_note($now); } catch (Throwable $e) {}                    // the history rows (lib/histlog.php); never stops a reading being taken
  $I = array_merge($I, ['at' => $now, 'fmt' => $fmt, 'f' => $show]);
  unset($I['ip']); if ($fmt === 'wfl') { require_once __DIR__ . '/rxcheck.php'; if (($ip = rx_ip((string)($fields['ip'] ?? ''))) !== '') $I['ip'] = $ip; }   // the logger's own home address, to fill in the reception check's box
  $d = (new DateTime('now', new DateTimeZone(STATION_TZ)))->format('Y-m-d'); $I['c'] = ($I['cd'] ?? '') === $d ? ($I['c'] ?? 0) + 1 : 1; $I['cd'] = $d;
  push_write('push-in.json', $I);
  return 200;
}
