<?php
/* =============================================================================
   lib/alerts.php — alerts on visitors' phones and computers (Web Push; release 1.6, 2026-12-31; owner's decisions: the station first, other
   places later, off until the site owner switches it on). Web-blocked by lib/.htaccess. NOT the same as lib/pushin.php (push_* = readings
   coming IN from the station's logger): everything here is called al_* / "alerts".
   How it works: a visitor presses the bell; their browser gives the page an ADDRESS at the push service of its maker (Apple, Google, Mozilla,
   Microsoft) and two keys. alerts.php keeps those with the visitor's choices; tools/every_minute.php calls al_run(), which encrypts a short
   message for each device (RFC 8291, so the push service can't read it), signs it with this site's own key (VAPID, RFC 8292) and hands it over.
   sw.js on the device shows it. No account, no e-mail, no outside company besides those push services, no library (PHP's openssl does it).
   What is sent: official warnings (the same source as Discord, dc_warnings()), lightning within DC_LT_KM once per storm, frost tonight at 18:00.
   Files in admin_data/ (web-blocked, 0600; both made by the WEB server only, so the NAS task running as root never becomes their owner):
     alerts-keys.json   {pub, pem, at}: this site's signing key. Losing it ends every registration (the page then registers again by itself).
     alerts-subs.json   {subs: {id: {e address, p, a keys, w, adv, lt, fr choices, q, qf, qt quiet hours, l language, u units, at made, seen,
                        ws warnings already told {key: [level, last seen]}, in = just signed up: tell once what is already in force, ls storm already told, fd frost day, sent times, f fails, fs since, nx,
                        rc last time the device confirmed an alert, gn the last 5 numbers confirmed, pd = an alert not confirmed yet {n, at, c times sent again, k, w, m message}}},
                        n: {day: {w, lt, fr, g confirmed, ag sent again, lo never confirmed}} counts for 31 days, ran}
   Confirmation (2027-01-02: an advisory Google had accepted never showed on the owner's phone, and nobody could know): sw.js reports the number n of each
   alert it has shown (alerts.php a=got). A warning or frost alert not confirmed is sent again after 10 and 40 minutes (AL_AGAIN), only to devices that
   have confirmed one before, never in the quiet hours, and not once the warning has ended. The same number is never shown with a sound twice.
   Privacy promises (page and manual say so, keep them): only after the visitor asked; never in backups, cloud copies or the change log; the admin
   sees numbers only; deleted when switched off, when the push service says the address is gone, after AL_KEEP days without opening the page,
   or after AL_FAIL days of failures.
   Tests may define AL_HOST_RE by auto_prepend (a stand-in push service on this computer).
   ============================================================================= */
require_once __DIR__ . '/station.php'; require_once __DIR__ . '/secrets.php'; require_once __DIR__ . '/discord.php';
// The push services of Chrome / Samsung / Opera (Google), Safari (Apple), Firefox (Mozilla) and Edge (Microsoft). Only these are ever called:
// the address comes from the visitor's browser, and an open list would let anyone make this server call any address.
if (!defined('AL_HOST_RE')) define('AL_HOST_RE', '~^https://(fcm\.googleapis\.com|[a-z0-9-]+\.push\.apple\.com|[a-z0-9.-]+\.push\.services\.mozilla\.com|[a-z0-9.-]+\.notify\.windows\.com)/[\x21-\x7E]{10,1000}$~');
const AL_MAX = 2000;        // registrations kept
const AL_KEEP = 365;        // days without opening the page
const AL_FAIL = 14;         // days of nothing but failures
const AL_PER_HOUR = 4;      // warnings and lightning an hour per device (life-threatening ones don't count)
const AL_AGAIN = [600, 2400, 4200]; // s after the first try: sent again, sent again, given up
const AL_FROST = 2.0;       // °C at 2 m: the ground can freeze a little above zero
const AL_FROST_AT = 18;     // the hour (station time) the frost alert goes out
// quiet hours are off to start with (owner, 2027-01-02): people awake at night would miss warnings, and phones have their own Do Not Disturb
const AL_DEF = ['w' => true, 'adv' => false, 'lt' => true, 'fr' => true, 'q' => false, 'qf' => '22:00', 'qt' => '07:00', 'l' => 'en', 'u' => 'metric'];

// ---- files ----
function al_file(string $n): string { return dc_dir() . "/alerts-$n.json"; }
function al_site_on(): bool { $s = is_file($f = dc_dir() . '/site.json') ? json_decode((string)@file_get_contents($f), true) : null; return ($s['alerts']['on'] ?? false) === true; }
function al_read(): array { $j = is_file($f = al_file('subs')) ? json_decode((string)@file_get_contents($f), true) : null; return (is_array($j) ? $j : []) + ['subs' => [], 'n' => []]; }
// Change the list under a lock, in place: the file keeps its owner when the NAS task (root) writes. $make = may create it (web only).
function al_locked(callable $fn, bool $make = false) {
  $f = al_file('subs'); if (!$make && !is_file($f)) return null;
  $h = @fopen($f, $make ? 'c+' : 'r+'); if (!$h) return null;
  if ($make) @chmod($f, 0600);
  flock($h, LOCK_EX); $d = json_decode((string)stream_get_contents($h), true); $d = (is_array($d) ? $d : []) + ['subs' => [], 'n' => []];
  $r = $fn($d);
  if ($r !== false) { $t = json_encode($d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); if (is_string($t)) { rewind($h); fwrite($h, $t); ftruncate($h, strlen($t)); fflush($h); } }
  flock($h, LOCK_UN); fclose($h); return $r;
}
function al_id(string $e): string { return substr(hash('sha256', $e), 0, 24); }

// ---- keys and encryption ----
function al_b64(string $b): string { return rtrim(strtr(base64_encode($b), '+/', '-_'), '='); }
function al_unb64(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/'), true); }
// What is missing for the encryption, in words ('' = nothing)
function al_missing(): string {
  if (!function_exists('openssl_pkey_derive') || !in_array('aes-128-gcm', openssl_get_cipher_methods(), true)) return 'PHP\'s openssl extension';
  return in_array('prime256v1', openssl_get_curve_names() ?: [], true) ? '' : 'the P-256 curve in PHP\'s openssl';
}
function al_newkey() {                                               // a P-256 key pair; the second try is for a PHP without OpenSSL settings
  $o = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
  $k = @openssl_pkey_new($o) ?: @openssl_pkey_new($o + ['config' => __DIR__ . '/openssl-ec.cnf']); while (openssl_error_string()) {} return $k ?: null;
}
function al_pub($k): string { $d = openssl_pkey_get_details($k); return "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT); }
function al_peer(string $raw) {                                      // a browser's key (65 bytes) as an OpenSSL key; null when it isn't a point on the curve
  if (strlen($raw) !== 65 || $raw[0] !== "\x04") return null;
  $k = @openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw), 64, "\n") . "-----END PUBLIC KEY-----\n");
  while (openssl_error_string()) {} return $k ?: null;
}
function al_keys(bool $make = false): ?array {
  $f = al_file('keys'); $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  if (is_array($j) && !empty($j['pub']) && !empty($j['pem'])) return $j;
  if (!$make || al_missing() !== '' || !($k = al_newkey())) return null;
  if (!openssl_pkey_export($k, $pem) && !openssl_pkey_export($k, $pem, null, ['config' => __DIR__ . '/openssl-ec.cnf'])) return null;
  $j = ['pub' => al_b64(al_pub($k)), 'pem' => $pem, 'at' => time()]; return dc_write('alerts-keys.json', $j) ? $j : null;
}
// RFC 8291 (aes128gcm). $as / $salt only for checking against the RFC's own example.
function al_encrypt(string $msg, string $p256, string $auth, $as = null, ?string $salt = null): ?string {
  $ua = al_unb64($p256); $au = al_unb64($auth); $peer = al_peer($ua); $as = $as ?? al_newkey(); if (!$peer || !$as || strlen($au) !== 16) return null;
  $sh = openssl_pkey_derive($peer, $as); if (!is_string($sh)) return null; $sh = str_pad($sh, 32, "\0", STR_PAD_LEFT);
  $pub = al_pub($as); $salt = $salt ?? random_bytes(16);
  $ikm = hash_hkdf('sha256', $sh, 32, "WebPush: info\0" . $ua . $pub, $au);
  $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt); $non = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
  $c = openssl_encrypt($msg . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $non, $tag); if ($c === false) return null;
  return $salt . pack('N', 4096) . chr(65) . $pub . $c . $tag;
}
// VAPID: who is sending. sub = where the push service could reach the site: its public address, else the project's page (never a person's e-mail).
function al_vapid(string $endpoint, array $K): string {
  static $memo = []; $u = parse_url($endpoint); $aud = $u['scheme'] . '://' . $u['host'] . (isset($u['port']) ? ':' . $u['port'] : ''); if (isset($memo[$aud])) return $memo[$aud];
  $sub = (string)(seo_site()['seo']['url'] ?? ''); if (!str_starts_with($sub, 'https://')) $sub = 'https://github.com/brettsan-spec/Kona-Weather';
  $t = al_b64('{"typ":"JWT","alg":"ES256"}') . '.' . al_b64(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => $sub], JSON_UNESCAPED_SLASHES));
  if (!openssl_sign($t, $der, $K['pem'], OPENSSL_ALGO_SHA256)) return '';
  $o = 3; $out = ''; foreach ([0, 1] as $_) { $n = ord($der[$o]); $out .= str_pad(ltrim(substr($der, $o + 1, $n), "\0"), 32, "\0", STR_PAD_LEFT); $o += $n + 2; }   // DER → the two plain 32-byte numbers
  return $memo[$aud] = 'vapid t=' . $t . '.' . al_b64($out) . ', k=' . $K['pub'];
}
function al_post(string $url, array $h, string $b): int {               // one message without curl
  $http_response_header = []; @file_get_contents($url, false, stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $h), 'content' => $b, 'timeout' => 10, 'ignore_errors' => true, 'follow_location' => 0]]));
  return preg_match('~^HTTP/\S+ (\d{3})~', (string)($http_response_header[0] ?? ''), $m) ? (int)$m[1] : 0;
}
// Hand over many messages: $M = [[sub, message array, ttl s, urgency, topic], …] → the status number for each (0 = no answer). Several at a time with curl.
function al_send(array $M): array {
  $K = al_keys(); $res = array_fill_keys(array_keys($M), 0); if (!$K) return $res; $T0 = time(); $noCurl = false;
  foreach (array_chunk($M, 20, true) as $chunk) {
    if (time() - $T0 > 40) break;                                    // the rest next minute
    $mh = !$noCurl && function_exists('curl_multi_init') ? curl_multi_init() : null; $cs = []; $again = [];
    foreach ($chunk as $i => [$s, $msg, $ttl, $urg, $topic]) {
      if (!preg_match(AL_HOST_RE, $s['e'])) { $res[$i] = 410; continue; }
      $b = al_encrypt((string)json_encode($msg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), $s['p'], $s['a']); if ($b === null) { $res[$i] = 410; continue; }
      $h = ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', "TTL: $ttl", "Urgency: $urg", "Topic: $topic", 'Authorization: ' . al_vapid($s['e'], $K)];
      if ($mh) { $c = curl_init($s['e']); curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $b, CURLOPT_HTTPHEADER => $h, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false]); curl_multi_add_handle($mh, $c); $cs[$i] = $c; }
      else $res[$i] = al_post($s['e'], $h, $b);
      if ($mh) $again[$i] = [$s['e'], $h, $b];
    }
    if ($mh) { do { curl_multi_exec($mh, $run); if ($run) curl_multi_select($mh, 1.0); } while ($run); $er = []; while ($x = curl_multi_info_read($mh)) $er[spl_object_id($x['handle'])] = $x['result']; foreach ($cs as $i => $c) { $res[$i] = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE); curl_multi_remove_handle($mh, $c); } curl_multi_close($mh);
      // some servers' curl has no list of certificates to check https with, while PHP's own way of asking does (found 2026-12-31): then the plain way
      foreach ($cs as $i => $c) if ($res[$i] === 0 && in_array($er[spl_object_id($c)] ?? 0, [60, 77], true)) { $noCurl = true; $res[$i] = al_post(...$again[$i]); } }
  }
  return $res;
}

// ---- words ----
function al_tl(string $s, array $v = []): string {                   // lib/alerts-lang.php, then Discord's and the page's own words
  static $T = null; $T ??= (function () { return (array)(require __DIR__ . '/alerts-lang.php'); })();
  $l = dc_lang(); $t = (string)($T[$l][$s] ?? ''); if ($t === '') return dc_tl($s, $v);
  foreach ($v as $k => $x) $t = str_replace('{' . $k . '}', (string)$x, $t); return $t;
}
function al_place(): string { return dc_tl(seo_station()['name']); }
function al_cut(string $s, int $n): string { $s = trim((string)preg_replace('/\s+/u', ' ', $s)); return preg_match('/^.{' . $n . '}./su', $s) ? rtrim((string)preg_replace('/^(.{' . ($n - 1) . '}).*$/su', '$1', $s)) . '…' : $s; }
function al_when(int $t): string { $x = (new DateTime("@$t"))->setTimezone(dc_tz()); return $x->format('Y-m-d') === (new DateTime('now', dc_tz()))->format('Y-m-d') ? $x->format('H:i') : dc_when($x); }
function al_msg(string $title, string $body, string $tag, bool $urgent = false): array {
  return ['t' => al_cut($title, 120), 'b' => $body, 'g' => $tag, 'u' => './?lat=' . STATION_LAT . '&lon=' . STATION_LON, 'l' => seo_tag(dc_lang()), 'i' => seo_season()] + ($urgent ? ['x' => 1] : []);
}
function al_warn_msg(array $new, string $src, bool $urgent, bool $already = false): array { // $new = the warnings to tell, strongest first
  $w = reset($new); $nm = dc_wname($w); $more = array_values(array_unique(array_map('dc_wname', array_slice($new, 1)))); $by = '';
  if (isset($w['ma'])) { $m = ma_pick($w['ma'], dc_lang()); $txt = $m['own'] !== '' ? $m['own'] : $m['body']; $by = dc_tl('Source: {s} via MeteoAlarm', ['s' => $m['by'] ?: 'EUMETNET']); }   // the service's own words, unchanged
  else { $txt = dc_tl($w['note']); $by = dc_tl($src === 'jma' ? 'Japan Meteorological Agency' : ($src === 'nws' ? 'US National Weather Service' : 'Official alert via Xweather')); }
  $L = []; if ($more) $L[] = al_tl('Also: {names}', ['names' => implode(dc_tl(', '), $more)]);
  $L[] = al_cut($txt, 400); if (!empty($w['until'])) $L[] = dc_tl('Until {t}', ['t' => al_when((int)$w['until'])]); $L[] = $by;
  return al_msg('⚠️ ' . ($already ? al_tl('Already in force: {w}', ['w' => $nm]) : $nm) . ' · ' . al_place(), implode("\n", array_filter($L)), 'wx-warn', $urgent);
}
function al_lt_msg(?array $near, string $u): array {
  return al_msg('⚡ ' . al_tl('Lightning nearby') . ' · ' . al_place(), ($near ? al_tl('Closest strike so far: {d}.', ['d' => dc_dist((float)$near['km'], $u) . dc_dir8($near['bearing'])]) . "\n" : '') . al_tl('If you can hear thunder, go indoors.'), 'wx-lt');
}
function al_frost_msg(array $f, string $u): array {
  return al_msg('❄️ ' . al_tl(round($f['lo']) <= 0 ? 'Frost tonight' : 'Ground frost possible tonight') . ' · ' . al_place(), al_tl('Low about {t} at around {h}. Protect tender plants and outdoor taps.', ['t' => dc_t($f['lo'], $u, 0) . ' ' . dc_tu($u), 'h' => $f['at']]), 'wx-frost');
}

// Tonight's lowest temperature (18:00 to 09:00) and whether frost is still news: in the depths of winter, when most of the last 10 nights went
// to AL_FROST or lower, nobody needs telling. One free Open-Meteo request an evening for everybody. null = no answer.
function al_frost(): ?array {
  require_once __DIR__ . '/cache.php';
  $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . STATION_LAT . '&longitude=' . STATION_LON . '&hourly=temperature_2m&past_days=10&forecast_days=2&timezone=' . rawurlencode(STATION_TZ);
  $got = cache_remember('om:frost:v1:' . STATION_PLACE, 'openmeteo', function () use ($url) {
    $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10, 'header' => PWS_UA]])); return is_string($r) && strpos($r, '"hourly"') !== false ? [$r, 3600] : null; }, ['home' => true]);
  $j = $got ? json_decode((string)$got['body'], true) : null; return is_array($j) ? al_frost_calc((array)($j['hourly']['time'] ?? []), (array)($j['hourly']['temperature_2m'] ?? []), (new DateTime('now', dc_tz()))->format('Y-m-d')) : null;
}
function al_frost_calc(array $T, array $V, string $today): ?array {
  $tom = (new DateTime($today))->modify('+1 day')->format('Y-m-d'); $lo = null; $at = ''; $D = [];
  foreach ($T as $i => $t) { $v = $V[$i] ?? null; if (!is_numeric($v)) continue; $t = (string)$t; $d = substr($t, 0, 10);
    if ($t >= "{$today}T18:00" && $t <= "{$tom}T09:00") { if ($lo === null || $v < $lo) { $lo = (float)$v; $at = substr($t, 11, 5); } }
    elseif ($d < $today) $D[$d] = min($D[$d] ?? 99.0, (float)$v); }
  if ($lo === null) return null; $cold = count(array_filter($D, fn($x) => $x <= AL_FROST));
  return ['lo' => $lo, 'at' => $at, 'yes' => $lo <= AL_FROST, 'winter' => $D && $cold > count($D) / 2, 'cold' => $cold, 'days' => count($D)];
}

// ---- registrations (alerts.php) ----
function al_clean(array $in): array {                                // the choices of one device, every one checked
  $o = []; foreach (['w', 'adv', 'lt', 'fr', 'q'] as $k) $o[$k] = is_bool($in[$k] ?? null) ? $in[$k] : AL_DEF[$k];
  $o['qf'] = dc_hm_ok($in['qf'] ?? null, AL_DEF['qf']); $o['qt'] = dc_hm_ok($in['qt'] ?? null, AL_DEF['qt']);
  $o['l'] = is_string($in['l'] ?? null) && lang_code_ok($in['l']) ? $in['l'] : 'en'; $o['u'] = is_string($in['u'] ?? null) && isset(DC_UNITS[$in['u']]) ? $in['u'] : 'metric'; return $o;
}
function al_save(array $sub, array $opt, string $old = ''): string { // ok | bad | full | nofolder
  $e = (string)(is_string($sub['endpoint'] ?? null) ? $sub['endpoint'] : ''); $p = $sub['keys']['p256dh'] ?? ''; $a = $sub['keys']['auth'] ?? '';
  if (!is_string($p) || !is_string($a) || !preg_match(AL_HOST_RE, $e) || strlen(al_unb64($a)) !== 16 || !al_peer(al_unb64($p))) return 'bad';
  $id = al_id($e); $oid = $old !== '' ? al_id($old) : ''; $o = $opt ? al_clean($opt) : null;
  return (string)(al_locked(function (array &$d) use ($id, $oid, $e, $p, $a, $o) {
    $was = $d['subs'][$id] ?? ($oid !== '' ? ($d['subs'][$oid] ?? null) : null); if (!$was && count($d['subs']) >= AL_MAX) return 'full';
    if (!$was && $o === null) return 'bad';                          // a renewed address without choices: only for a device we know
    if ($oid !== '' && $oid !== $id) unset($d['subs'][$oid]);
    $n = ['e' => $e, 'p' => $p, 'a' => $a] + ($o ?? []) + ($was ?? ['at' => time()]); $n['seen'] = time(); unset($n['f'], $n['fs'], $n['nx']);
    // warnings switched on (or advisories added) now: the next run sends ONE "Already in force" message, so silence isn't taken for a fault (owner,
    // 2027-01-01; before: only later ones were told). Adding advisories keeps the list of those already told, so they aren't repeated.
    $on = !$was || (!empty($n['w']) && empty($was['w'])); if ($on) unset($n['ws']);
    if (empty($n['w'])) unset($n['in']); elseif ($on || (!empty($n['adv']) && empty($was['adv']))) $n['in'] = time();
    $d['subs'][$id] = $n; return 'ok';
  }, true) ?? 'nofolder');
}
function al_off(string $e): void { $id = al_id($e); al_locked(function (array &$d) use ($id) { if (!isset($d['subs'][$id])) return false; unset($d['subs'][$id]); return true; }); }
function al_test(string $e): string {                                // ok | unknown | wait | gone | fail
  $id = al_id($e); $s = null; $day = (new DateTime('now', dc_tz()))->format('Y-m-d');
  $r = al_locked(function (array &$d) use ($id, &$s, $day) { $s = $d['subs'][$id] ?? null; if (!$s) return 'unknown'; $t = (array)($s['tt'] ?? []); $n = ($t[0] ?? '') === $day ? (int)$t[1] : 0;
    if ($n >= 10 || time() - (int)($t[2] ?? 0) < 10) return 'wait'; $d['subs'][$id]['tt'] = [$day, $n + 1, time()]; return 'ok'; });
  if ($r !== 'ok') return $r ?? 'unknown'; dc_lang($s['l']);
  $st = al_send([[$s, al_msg('✅ ' . al_tl('Test alert') . ' · ' . al_place(), al_tl('It works: alerts from {p} will look like this.', ['p' => al_place()]), 'wx-test') + ['n' => 't' . bin2hex(random_bytes(4))], 300, 'high', 'wx-test']])[0];
  if ($st === 404 || $st === 410) { al_off($e); return 'gone'; } return $st >= 200 && $st < 300 ? 'ok' : 'fail';
}

// The device has shown alert $n (sw.js): note it, and stop sending it again. Test alerts (number t…) only show that the device can confirm.
function al_got(string $e, string $n): bool {
  if (!preg_match('/^[ta][0-9a-f]{8}$/', $n)) return false; $id = al_id($e); $day = (new DateTime('now', dc_tz()))->format('Y-m-d');
  return (bool)al_locked(function (array &$d) use ($id, $n, $day) { if (!isset($d['subs'][$id])) return false; $s = &$d['subs'][$id]; if (in_array($n, (array)($s['gn'] ?? []), true)) return false;
    $s['gn'] = array_slice(array_merge((array)($s['gn'] ?? []), [$n]), -5); $s['rc'] = time(); if (($s['pd']['n'] ?? '') === $n) unset($s['pd']);
    if ($n[0] === 'a') $d['n'][$day]['g'] = ($d['n'][$day]['g'] ?? 0) + 1; return true; });
}
// An alert this device hasn't confirmed: '' = wait, 'again' = send it once more, 'drop' = give up. Pure.
function al_again(array $s, ?array $W, int $now, int $min): string {
  $p = $s['pd'] ?? null; if (!is_array($p)) return ''; $age = $now - (int)$p['at']; $c = (int)($p['c'] ?? 0);
  if ($age >= 21600) return 'drop'; if ($age < (AL_AGAIN[$c] ?? 0)) return ''; if ($c >= count(AL_AGAIN) - 1) return 'drop';
  if ($p['k'] === 'w') { if (!$s['w']) return 'drop'; if ($W === null) return ''; if (!array_intersect_key(array_flip((array)$p['w']), $W)) return 'drop'; }   // over in the meantime
  elseif (!$s['fr']) return 'drop';
  return empty($p['m']['x']) && dc_quiet(['quiet' => $s['q'], 'qf' => $s['qf'], 'qt' => $s['qt']], $min) ? '' : 'again';
}

// ---- the every-minute job ----
// What one device should be told now. $W = dc_warnings() (null = feed not readable: nothing changes), $LT = dc_lt_now(), $F = al_frost(). Pure, so it can
// be tested: returns [messages [[kind, builder key, data, ttl, urgency, topic]…], changes to store when sent, changes to store in any case].
function al_due(array $s, ?array $W, ?array $LT, ?array $F, int $now, int $min, string $today, int $storm): array {
  $M = []; $keep = []; $h = ['quiet' => $s['q'], 'qf' => $s['qf'], 'qt' => $s['qt']]; $quiet = dc_quiet($h, $min);
  $sent = array_values(array_filter((array)($s['sent'] ?? []), fn($t) => $t > $now - 3600)); $room = count($sent) < AL_PER_HOUR;
  if ($s['w'] && $W !== null) {
    $cur = array_filter($W, fn($w) => $w['lv'] >= ($s['adv'] ? 2 : 3)); $ws = $s['ws'] ?? null; $had = is_array($ws);
    $ws = array_filter((array)$ws, fn($x, $k) => isset($cur[$k]) || $now - $x[1] < 1800, ARRAY_FILTER_USE_BOTH);   // forgotten half an hour after it ended, so a feed that flickers doesn't tell twice
    $new = array_filter($cur, fn($w, $k) => !isset($ws[$k]) || $w['lv'] > $ws[$k][0], ARRAY_FILTER_USE_BOTH);
    foreach ($cur as $k => $w) if (isset($ws[$k]) && ($now - $ws[$k][1] >= 600 || $w['lv'] < $ws[$k][0])) $ws[$k] = [$w['lv'], $now];   // still in force (noted every 10 min, not every minute)
    $in = !$had || !empty($s['in']);                                                                      // just signed up: one message with all that is in force, at any hour (the visitor is there), outside the hourly limit
    if ($in && !$new) $keep = ['ws' => $ws, 'in' => null];
    elseif ($in) {
      uasort($new, fn($a, $b) => $b['lv'] <=> $a['lv']); foreach ($new as $k => $w) $ws[$k] = [$w['lv'], $now];
      $M[] = ['w', $new, 3600, 'high', 'wx-warn', ['ws' => $ws, 'in' => null], (bool)array_filter($new, fn($w) => $w['lv'] >= 4 || !empty($w['now'])), true];
    } else {
      if ($ws != $s['ws']) $keep['ws'] = $ws;
      $hot = (bool)array_filter($new, fn($w) => $w['lv'] >= 4 || !empty($w['now']));                      // danger to life: at any hour
      if ($new && ($hot || (!$quiet && $room))) {
        uasort($new, fn($a, $b) => $b['lv'] <=> $a['lv']); $all = $ws; foreach ($new as $k => $w) $all[$k] = [$w['lv'], $now];
        $M[] = ['w', $new, 21600, 'high', 'wx-warn', ['ws' => $all] + ($hot ? [] : ['sent' => array_merge($sent, [$now])]), $hot]; if (!$hot) { $sent[] = $now; $room = count($sent) < AL_PER_HOUR; }
      }
    }
  }
  if ($s['lt'] && $LT !== null && $storm && ($s['ls'] ?? 0) !== $storm && !$quiet && $room) $M[] = ['lt', $LT['near'], 900, 'high', 'wx-lt', ['ls' => $storm, 'sent' => array_merge($sent, [$now])], false];
  if ($s['fr'] && $F && $F['yes'] && !$F['winter'] && ($s['fd'] ?? '') !== $today && !$quiet) $M[] = ['fr', $F, 21600, 'normal', 'wx-frost', ['fd' => $today], false];
  return [$M, $keep];
}
function al_run(bool $v = false): void {
  if (!al_site_on()) { if ($v) echo "alerts: switched off\n"; return; }
  if (!is_file(al_file('subs'))) { if ($v) echo "alerts: nobody has registered\n"; return; }
  $d = al_read(); $S = $d['subs']; $now = time(); $dt = new DateTime('now', dc_tz()); $today = $dt->format('Y-m-d'); $min = (int)$dt->format('G') * 60 + (int)$dt->format('i');
  $del = []; $set = []; $cnt = [];
  foreach ($S as $id => $s) if ($now - (int)($s['seen'] ?? 0) > AL_KEEP * 86400 || (!empty($s['fs']) && $now - $s['fs'] > AL_FAIL * 86400)) { $del[$id] = 1; unset($S[$id]); }
  foreach ($S as $id => $s) $S[$id] = $s + AL_DEF;
  $any = fn($k) => (bool)array_filter($S, fn($s) => $s[$k]);
  $W = $any('w') ? dc_warnings() : null; $LT = $any('lt') ? dc_lt_now() : null; $h = (int)$dt->format('G');
  $F = $h >= AL_FROST_AT && $h < AL_FROST_AT + 2 && array_filter($S, fn($s) => $s['fr'] && ($s['fd'] ?? '') !== $today) ? al_frost() : null;
  // One storm = strikes with no gap of 30 min (or 3 runs on a slow host). Its number is the time of its first fresh strike, kept in the file.
  require_once __DIR__ . '/health.php'; $ev = task_every(); $st = (array)($d['st'] ?? []); $storm = 0;
  if ($LT !== null) {
    if (!empty($st['id']) && $LT['last'] <= $now - max(1800, min(3300, 3 * $ev))) $st = [];
    if (empty($st['id']) && $LT['last'] > $now - max(600, min(1800, $ev + 60))) $st = ['id' => $now];
    $storm = $LT['last'] > $now - max(600, min(1800, $ev + 60)) ? (int)($st['id'] ?? 0) : 0;               // told only while strikes are fresh
  } $stNew = $st != (array)($d['st'] ?? []);
  $Q = []; $src = dc_warn_src(); $memo = [];
  foreach ($S as $id => $s) {
    [$M, $keep] = al_due($s, $W, $LT, $F, $now, $min, $today, $storm); if ($keep) $set[$id] = $keep;
    if ($now < (int)($s['nx'] ?? 0)) continue;                       // a push service that failed is tried again a little later
    foreach ($M as $m) { [$k, $x, $ttl, $urg, $top, $then, $hot] = $m; $alr = !empty($m[7]);
      dc_lang($s['l']); $mk = $k . '|' . $s['l'] . '|' . $s['u'] . '|' . ($k === 'w' ? implode(',', array_keys($x)) . ($alr ? '|in' : '') : '');
      $memo[$mk] ??= $k === 'w' ? al_warn_msg($x, $src, $hot, $alr) : ($k === 'lt' ? al_lt_msg($x, $s['u']) : al_frost_msg($x, $s['u'])); $num = 'a' . bin2hex(random_bytes(4)); $msg = $memo[$mk] + ['n' => $num];
      if ($k !== 'lt') $then['pd'] = !empty($s['rc']) ? ['n' => $num, 'at' => $now, 'c' => 0, 'k' => $k, 'w' => $k === 'w' ? array_map('strval', array_keys($x)) : [], 'm' => $msg] : null;   // null also ends an older one it replaces on the screen
      $Q[] = [$s, $msg, $ttl, $urg, $top, $id, $then, $k];
    }
    if (!$M && ($ag = al_again($s, $W, $now, $min)) !== '') { $p = $s['pd'];
      if ($ag === 'drop') { $set[$id] = ($set[$id] ?? []) + ['pd' => null]; $cnt['lo'] = ($cnt['lo'] ?? 0) + 1; }
      else $Q[] = [$s, $p['m'], max(60, 21600 - ($now - $p['at'])), 'high', $p['k'] === 'w' ? 'wx-warn' : 'wx-frost', $id, ['pd' => ['c' => $p['c'] + 1] + $p], 'ag']; }
  }
  $R = $Q ? al_send($Q) : []; $ok = 0;
  foreach ($Q as $i => $q) { [$id, $then, $k] = [$q[5], $q[6], $q[7]]; $c = $R[$i];
    if ($c >= 200 && $c < 300) { $ok++; $cnt[$k] = ($cnt[$k] ?? 0) + 1; $set[$id] = $then + ($set[$id] ?? []) + ['f' => null, 'fs' => null, 'nx' => null]; }
    elseif ($c === 404 || $c === 410) $del[$id] = 1;                 // the visitor removed the app, or took the permission back
    else { $f = (int)($q[0]['f'] ?? 0) + 1; $set[$id] = ['f' => $f, 'fs' => $q[0]['fs'] ?? $now, 'nx' => $now + min(3600, 60 * 2 ** min($f, 6)) - 5] + ($set[$id] ?? []); } }
  if ($del || $set || $cnt || $stNew || $now - (int)($d['ran'] ?? 0) > 600) al_locked(function (array &$x) use ($del, $set, $cnt, $st, $now, $today, $S) {
    foreach ($set as $id => $a) if (isset($x['subs'][$id])) { if (($x['subs'][$id]['in'] ?? 0) !== ($S[$id]['in'] ?? 0) || (!isset($x['subs'][$id]['ws']) && isset($S[$id]['ws']))) unset($a['ws'], $a['in']);   // the visitor changed the choices meanwhile
      if (is_array($a['pd'] ?? null) && in_array($a['pd']['n'], (array)($x['subs'][$id]['gn'] ?? []), true)) $a['pd'] = null;                          // confirmed while this was still running
      foreach ($a as $k => $y) if ($y === null) unset($x['subs'][$id][$k]); else $x['subs'][$id][$k] = $y; }
    foreach ($del as $id => $_) unset($x['subs'][$id]);
    foreach ($cnt as $k => $n) $x['n'][$today][$k] = ($x['n'][$today][$k] ?? 0) + $n; ksort($x['n']); $x['n'] = array_slice($x['n'], -31, null, true);
    $x['st'] = $st; $x['ran'] = $now; return true; });
  if ($v) echo 'alerts: ' . count($S) . ' registered, ' . $ok . ' of ' . count($Q) . ' sent' . ($del ? ', ' . count($del) . ' removed' : '') . ($W === null ? '' : ', warnings in force: ' . count($W)) . ($F ? ', tonight ' . $F['lo'] . ' °C, cold nights ' . $F['cold'] . ' of ' . $F['days'] : '') . "\n";
}
