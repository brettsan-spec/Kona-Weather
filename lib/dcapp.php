<?php
/* =============================================================================
   lib/dcapp.php — the /weather command in Discord (owner's request 2026-12-17, the last part of the Discord plan). Web-blocked by lib/.htaccess.
   A webhook (lib/discord.php) can only post. A command needs a Discord "application" (made once by the owner in Discord's Developer
   Portal): anyone in a server where the app is added (or who added it to their own account) types /weather, and Discord sends the
   request to discord-command.php on this site, which must answer within 3 seconds. So:
     - every request is checked against the app's public key (Ed25519, X-Signature-Ed25519 / X-Signature-Timestamp; PHP's sodium);
       Discord also tests the address with a wrong signature, which must get 401
     - with fastcgi_finish_request / litespeed_finish_request (PHP-FPM on a Synology NAS, most rented hosting) the answer is "thinking…"
       (type 5) at once, then the card is drawn and put into that answer (PATCH …/messages/@original, the picture attached like a card)
     - without them the card is drawn first and the answer (type 4) shows the picture as a link: discord-command.php?img=<id> serves it
       from xw_cache/dc_<id>.png (kept DC_APP_KEEP, newest DC_APP_FILES; Discord fetches it again now and then, so it can't be dropped soon)
   Language and units: each person's own Discord language (the request's `locale`: one of the site's ten, else English) unless the admin
   chose one language; units from the option, else from the locale like the page (en-US °F, en-GB °C + mph, others °C + km/h).
   After 18:00 (the place's time) "now" is the evening card (tomorrow's forecast). Limits: DC_APP_MIN answers a minute in all, DC_APP_USER a person.
   Other places (owner's request 2026-12-17, admin switch `places`, on by default): the option `place` with Discord autocomplete. While
   someone types, Discord sends type-4 requests; they are answered (type 8) from Open-Meteo's place search only (OpenStreetMap
   Nominatim's rules forbid search-as-you-type), with up to 10 places, each value "lat,lon|name" (≤ 100 characters), or one entry
   "Search for “…”" when Open-Meteo knows nothing (e.g. 東京): then the text itself is searched once when the command is sent, with
   Nominatim as the fallback like place.php (same cache key geo:s:…, so the page and Discord share the answers). Within 8 km of the
   station = the station's own card. A place's card is lib/discord.php dc_place(): Open-Meteo only, marked "Estimated". The last
   7 days stay station-only. All Discord forecasts are Open-Meteo's (owner's choice 2026-12-17).
   Files: admin_data/discord.json `app` {id, pub, on, lang 'user'|code} (the public key isn't secret); the Client Secret in keys.json
   `discord_app` (only to register the command: Discord's client-credentials login with scope applications.commands.update); state
   admin_data/discord-app.json {ping (Discord checked the address), n {date: answers}, last, how (fin|link), reg {h, at, err, try}, rl}.
   dc_app_sync() (every-minute task and the admin page) registers the command again whenever its definition changes (station name,
   the weekly choice, translations) or it never worked: at most once an hour.
   ============================================================================= */
require_once __DIR__ . '/discord.php';
const DC_APP_MIN = 30;                                                // answers a minute, everybody
const DC_APP_USER = 3;                                                // answers a minute, one person
const DC_APP_KEEP = 30 * 86400; const DC_APP_FILES = 300;              // pictures sent as links (no finish function)
const DC_APP_LOC = ['ja' => ['ja'], 'es' => ['es-ES', 'es-419'], 'fr' => ['fr'], 'de' => ['de'], 'it' => ['it'], 'nl' => ['nl'], 'zh' => ['zh-TW', 'zh-CN'], 'ko' => ['ko'], 'el' => ['el']];

function dc_app(): array {
  $a = (array)(dc_read('discord.json')['app'] ?? []); $l = (string)($a['lang'] ?? 'user');
  return ['id' => preg_match('/^\d{15,22}$/', (string)($a['id'] ?? '')) ? (string)$a['id'] : '', 'pub' => preg_match('/^[0-9a-f]{64}$/', (string)($a['pub'] ?? '')) ? (string)$a['pub'] : '',
    'on' => (bool)($a['on'] ?? true), 'places' => (bool)($a['places'] ?? true), 'lang' => $l === 'user' || lang_code_ok($l) ? $l : 'user'];
}
function dc_app_save(?array $a): bool {                                // null = remove
  $j = dc_read('discord.json'); if ($a === null) unset($j['app']); else $j['app'] = $a;
  return dc_write('discord.json', ['v' => 1, 'hooks' => (array)($j['hooks'] ?? [])] + ($a === null ? [] : ['app' => $a]));
}
function dc_app_secret(): string { $s = (string)(secrets_admin(true)['discord_app'] ?? ''); return preg_match('/^[A-Za-z0-9_-]{16,128}$/', $s) ? $s : ''; }
function dc_app_ready(): bool { $a = dc_app(); return $a['id'] !== '' && $a['pub'] !== ''; }
function dc_app_sodium(): bool { return function_exists('sodium_crypto_sign_verify_detached'); }
function dc_app_fin(): bool { return function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request'); }
function dc_app_state(): array { return dc_read('discord-app.json'); }
function dc_app_note(callable $f): void {                             // read-change-write under a lock (two answers may arrive at once)
  $lk = @fopen(dc_dir() . '/discord-app.lock', 'c'); if ($lk) flock($lk, LOCK_EX);
  $s = $f(dc_app_state()); if (is_array($s)) dc_write('discord-app.json', $s, 0644);
  if ($lk) { flock($lk, LOCK_UN); fclose($lk); }
}

// ---- the command's definition ----
function dc_app_tr(string $en, array $v = [], int $max = 100): array { // description_localizations / name_localizations for every language
  $o = []; $was = dc_lang();
  foreach (DC_APP_LOC as $l => $ls) { dc_lang($l); $t = mb_substr(dc_tl($en, $v), 0, $max); if ($t !== '' && $t !== $en) foreach ($ls as $x) $o[$x] = $t; }
  dc_lang($was); return $o ?: (object)[];
}
function dc_app_cmds(): array {
  $p = mb_substr(seo_station()['name'], 0, 60); $d = 'The weather card from {p}';
  $ch = [['name' => 'Now', 'value' => 'now']]; if (dc_week_avail()) $ch[] = ['name' => 'Last 7 days', 'value' => 'week'];
  foreach ($ch as &$c) { $c['name_localizations'] = dc_app_tr($c['name']); } unset($c);
  $u = []; foreach (DC_UNITS as $k => $n) $u[] = ['name' => $n, 'value' => $k];
  return [['name' => 'weather', 'type' => 1, 'description' => mb_substr(dc_tl($d, ['p' => $p]), 0, 100), 'description_localizations' => dc_app_tr($d, ['p' => $p]),
    'integration_types' => [0, 1], 'contexts' => [0, 1, 2],                 // added to a server or to someone's own account; servers, DMs, group DMs
    'options' => array_merge(dc_app()['places'] ? [['type' => 3, 'name' => 'place', 'description' => mb_substr(dc_tl('A town or city (empty = {p})', ['p' => $p]), 0, 100),
        'description_localizations' => dc_app_tr('A town or city (empty = {p})', ['p' => $p]), 'required' => false, 'autocomplete' => true, 'max_length' => 100]] : [], [
      ['type' => 3, 'name' => 'view', 'description' => 'Which card', 'description_localizations' => dc_app_tr('Which card'), 'required' => false, 'choices' => $ch],
      ['type' => 3, 'name' => 'units', 'description' => 'Units', 'description_localizations' => dc_app_tr('Units'), 'required' => false, 'choices' => $u],
      ['type' => 5, 'name' => 'private', 'description' => 'Only you see the answer', 'description_localizations' => dc_app_tr('Only you see the answer'), 'required' => false]])]];
}

// ---- registering it with Discord ----
function dc_app_register(string $id, string $sec, ?array $cmds = null): array {   // [ok, reason]; $cmds [] = take the command away
  [$st, $j] = dc_http('POST', DC_API . '/oauth2/token', 'application/x-www-form-urlencoded', 'grant_type=client_credentials&scope=applications.commands.update', 'Basic ' . base64_encode("$id:$sec"));
  $tok = is_array($j) ? (string)($j['access_token'] ?? '') : '';
  if ($st === 0) return [false, 'Discord could not be reached. Check the server\'s internet connection.'];
  if ($tok === '' || !preg_match('/^[A-Za-z0-9._-]{10,200}$/', $tok)) return [false, 'Discord didn\'t accept the Application ID and Client Secret (answer ' . $st . '). Copy both again from the Developer Portal; a secret that was reset is no longer valid.'];
  [$st, $j, $ra] = dc_http('PUT', DC_API . "/applications/$id/commands", 'application/json', json_encode($cmds ?? dc_app_cmds(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "Bearer $tok");
  if ($st >= 200 && $st < 300) return [true, ''];
  $m = is_array($j) ? preg_replace('/[^\w .,:\'()-]/u', '', (string)($j['message'] ?? '')) : '';
  return [false, 'Discord refused the command (answer ' . $st . ($m !== '' ? ': ' . mb_substr($m, 0, 120) : '') . ').'];
}
function dc_app_hash(): string { return md5(json_encode($cmds ?? dc_app_cmds(), JSON_UNESCAPED_UNICODE)); }
function dc_app_sync(bool $force = false, bool $v = false): array {    // [ok|null (nothing to do), reason]
  $a = dc_app(); $sec = dc_app_secret(); if ($a['id'] === '' || $sec === '') return [null, ''];
  $s = dc_app_state(); $r = (array)($s['reg'] ?? []); $h = dc_app_hash();
  if (!$force && (($r['h'] ?? '') === $h && empty($r['err']) || time() - (int)($r['try'] ?? 0) < 3600)) return [null, ''];
  [$ok, $m] = dc_app_register($a['id'], $sec);
  dc_app_note(function ($s) use ($ok, $m, $h) { $s['reg'] = $ok ? ['h' => $h, 'at' => time(), 'err' => '', 'try' => time()] : ['h' => '', 'at' => (int)($s['reg']['at'] ?? 0), 'err' => $m, 'try' => time()]; return $s; });
  if ($v) echo 'discord: /weather command ' . ($ok ? 'registered' : $m) . "\n";
  return [$ok, $m];
}

// ---- answering ----
function dc_app_verify(string $pub, string $sig, string $ts, string $body): bool {
  if (!dc_app_sodium() || !preg_match('/^[0-9a-f]{128}$/', $sig) || !preg_match('/^\d{9,11}$/', $ts) || abs(time() - (int)$ts) > 600) return false;
  try { return sodium_crypto_sign_verify_detached(hex2bin($sig), $ts . $body, hex2bin($pub)); } catch (Throwable $e) { return false; }
}
function dc_app_loc(string $loc): array {                             // Discord's locale → [language, units] (the page's unitsFor rule)
  $l = strtolower($loc); $p = explode('-', $l)[0];
  return [lang_code_ok($p) ? $p : 'en', $l === 'en-us' ? 'us' : ($l === 'en-gb' ? 'uk' : 'metric')];
}
function dc_app_count(string $uid, bool $ac = false): bool {         // under the limits → counted; $ac = a place suggestion while typing
  $ok = false; $k = substr(hash('sha256', 'pws-dc|' . $uid), 0, 16); $m = intdiv(time(), 60); $day = (new DateTime('now', dc_tz()))->format('Y-m-d');
  $rk = $ac ? 'ra' : 'rl'; [$all, $one] = $ac ? [300, 60] : [DC_APP_MIN, DC_APP_USER];
  dc_app_note(function ($s) use (&$ok, $k, $m, $day, $rk, $all, $one, $ac) {
    $rl = (array)($s[$rk] ?? []); if ((int)($rl['m'] ?? 0) !== $m) $rl = ['m' => $m, 'n' => 0, 'u' => []];   // per person only for this minute
    if ($rl['n'] >= $all || (int)($rl['u'][$k] ?? 0) >= $one) { $s[$rk] = $rl; return $s; }
    $rl['n']++; $rl['u'][$k] = (int)($rl['u'][$k] ?? 0) + 1; $s[$rk] = $rl; $ok = true; if ($ac) return $s;
    $n = (array)($s['n'] ?? []); $n[$day] = (int)($n[$day] ?? 0) + 1; ksort($n); $s['n'] = array_slice($n, -31, null, true); $s['last'] = time();
    return $s; });
  return $ok;
}
// ---- places ----
function dc_app_geo(string $q, string $lang, bool $full): array {     // [{name, region, country, cc, lat, lon, tz}…]; $full = with Nominatim (not while typing)
  require_once __DIR__ . '/cache.php';
  $q = trim(preg_replace('/\s+/u', ' ', $q) ?? ''); if (!preg_match('/^[\p{L}\p{M}\p{N} .,\'’()\-]{2,60}$/u', $q)) return [];
  if (preg_match('/[\x{3040}-\x{30FF}]/u', $q) || ($lang === 'en' && preg_match('/\p{Han}/u', $q))) $lang = 'ja';   // kana = Japanese (as place.php)
  $get = function ($url) { $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => $GLOBALS['DC_GEO_T'] ?? 6, 'header' => PWS_UA]])); $j = is_string($r) ? json_decode($r, true) : null; return is_array($j) ? $j : null; };
  $key = ($full ? 'geo:s:' : 'geo:a:') . ($lang === 'zh' ? 'zht' : $lang) . ':' . md5(mb_strtolower($q, 'UTF-8'));
  $got = cache_remember($key, 'openmeteo', function () use ($get, $q, $lang, $full) {
    $j = $get('https://geocoding-api.open-meteo.com/v1/search?count=8&format=json&language=' . $lang . '&name=' . rawurlencode($q)); if (!$j) return null; $r = [];
    foreach (($j['results'] ?? []) as $x) if (isset($x['latitude'], $x['longitude'], $x['name']) && !empty($x['timezone']))
      $r[] = ['name' => (string)$x['name'], 'region' => (string)($x['admin1'] ?? ''), 'country' => (string)($x['country'] ?? ''), 'cc' => strtoupper((string)($x['country_code'] ?? '')),
        'lat' => round((float)$x['latitude'], 4), 'lon' => round((float)$x['longitude'], 4), 'tz' => (string)$x['timezone']];
    if (!$r && $full && cache_budget_ok('nominatim', false)) {         // as place.php: OpenStreetMap when Open-Meteo knows nothing (東京, 藤里)
      cache_count('nominatim');
      $n = $get('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=8&addressdetails=1&featureType=settlement&accept-language=' . rawurlencode($lang === 'zh' ? 'zh-Hant,zh-TW,zh' : $lang) . '&q=' . rawurlencode($q));
      foreach ((is_array($n) ? $n : []) as $x) {
        if (!isset($x['lat'], $x['lon'])) continue; $a = (array)($x['address'] ?? []);
        $p = ['name' => (string)($x['name'] ?? '') ?: (string)($a['city'] ?? $a['town'] ?? $a['village'] ?? $a['municipality'] ?? $q), 'region' => (string)($a['state'] ?? $a['province'] ?? $a['region'] ?? ''),
          'country' => (string)($a['country'] ?? ''), 'cc' => strtoupper((string)($a['country_code'] ?? ''))];
        if ($p['region'] === $p['name']) $p['region'] = '';
        $r[] = $p + ['lat' => round((float)$x['lat'], 4), 'lon' => round((float)$x['lon'], 4), 'tz' => null];
      }
    }
    return [json_encode(['ok' => true, 'r' => $r], JSON_UNESCAPED_UNICODE), 30 * 86400];
  }, []);
  $j = $got ? json_decode((string)$got['body'], true) : null; return array_values(array_filter((array)($j['r'] ?? []), 'is_array'));
}
function dc_app_pname(array $p, bool $long): string {                 // "Osaka, Osaka, Japan" (long, for the list) / "Osaka, Osaka" (the card)
  $a = [(string)$p['name']]; if (($p['region'] ?? '') !== '' && $p['region'] !== $p['name']) $a[] = (string)$p['region']; if ($long && ($p['country'] ?? '') !== '') $a[] = (string)$p['country'];
  return preg_replace('/[\x00-\x1F<>|`*_~]+/u', '', implode(', ', $a));
}
function dc_app_pval(array $p): string {                                // the choice's value: "lat,lon|name", ≤ 100 characters
  $ll = round((float)$p['lat'], 4) . ',' . round((float)$p['lon'], 4) . '|'; return $ll . mb_substr(dc_app_pname($p, false), 0, 100 - mb_strlen($ll));
}
function dc_app_home(float $lat, float $lon): bool {                  // within 8 km of the station counts as the station (as the page does)
  $r = M_PI / 180; $a = sin(($lat - STATION_LAT) * $r / 2) ** 2 + cos($lat * $r) * cos(STATION_LAT * $r) * sin(($lon - STATION_LON) * $r / 2) ** 2;
  return 12742 * asin(min(1, sqrt($a))) < 8;
}
function dc_app_suggest(string $q, string $lang): array {             // autocomplete choices
  $q = trim($q); if (mb_strlen($q) < 2) return [];
  $o = []; foreach (array_slice(dc_app_geo($q, $lang, false), 0, 10) as $p) $o[] = ['name' => mb_substr(dc_app_pname($p, true), 0, 100), 'value' => dc_app_pval($p)];
  if (!$o && preg_match('/^[\p{L}\p{M}\p{N} .,\'’()\-]{2,60}$/u', $q)) $o[] = ['name' => mb_substr(dc_tl('Search for “{q}”', ['q' => $q]), 0, 100), 'value' => mb_substr($q, 0, 100)];
  return $o;
}
function dc_app_place(string $v, string $lang): array {               // the option's value → ['home'] | ['at', lat, lon, name, short] | ['none', text]
  $v = trim($v); if ($v === '') return ['home'];
  if (preg_match('/^(-?\d{1,2}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)\|(.{1,90})$/u', $v, $m) && abs((float)$m[1]) <= 90 && abs((float)$m[2]) <= 180) {
    $nm = preg_replace('/[\x00-\x1F<>|`*_~]+/u', '', $m[3]); $lat = (float)$m[1]; $lon = (float)$m[2];
  } else {
    $r = dc_app_geo($v, $lang, true)[0] ?? null; if (!$r) return ['none', mb_substr(preg_replace('/[\x00-\x1F<>|`*_~@]+/u', '', $v), 0, 60)];
    $nm = dc_app_pname($r, false); $lat = (float)$r['lat']; $lon = (float)$r['lon'];
  }
  if (dc_app_home($lat, $lon)) return ['home'];
  return ['at', $lat, $lon, $nm, trim(explode(',', $nm)[0])];
}
function dc_app_build(string $view, string $u, string $pv = '', string $lang = 'en'): array {   // [text, png, alt] in the language set by dc_lang()
  try {
    $pl = $pv !== '' && dc_app()['places'] ? dc_app_place($pv, $lang) : ['home'];
    if ($pl[0] === 'none') return [dc_tl('No place found for “{q}”.', ['q' => $pl[1]]), '', ''];
    if ($pl[0] === 'at') {
      if ($view === 'week') return [dc_tl('The last 7 days are only for {p}.', ['p' => seo_station()['name']]), '', ''];
      $d = dc_place($pl[1], $pl[2], $pl[3], $pl[4]); if (!$d) return [dc_tl('Sorry, the weather could not be made right now.'), '', ''];
      if ((int)(new DateTime('now', dc_dtz($d)))->format('G') >= 18 && count($d['fc']) > 1) $d = dc_eve($d);
      return [dc_text($d, $u), dc_card($d, $u), dc_alt($d, $u)];
    }
    if ($view === 'week') {
      if (!dc_week_avail()) return [dc_tl('The weekly summary needs the station\'s history database.'), '', ''];
      $wk = dc_week(); if (!$wk) return [dc_tl('No weekly summary yet: the history database needs at least 4 of the last 7 days.'), '', ''];
      return [dc_week_text($wk, $u), dc_week_card($wk, $u), dc_week_alt($wk, $u)];
    }
    $d = dc_data(); if ((int)(new DateTime('now', dc_tz()))->format('G') >= 18 && count($d['fc']) > 1) $d = dc_eve($d);   // evenings: tomorrow's forecast
    return [dc_text($d, $u), dc_card($d, $u), dc_alt($d, $u)];
  } catch (Throwable $e) { return [dc_tl('Sorry, the weather could not be made right now.'), '', '']; }
}
function dc_app_store(string $png): string {                          // the picture as a link (servers without a finish function) → id
  $dir = dirname(__DIR__) . '/xw_cache'; $id = bin2hex(random_bytes(16));
  if (!@file_put_contents("$dir/dc_$id.png", $png)) return '';
  $all = glob("$dir/dc_*.png") ?: []; usort($all, fn($a, $b) => filemtime($b) <=> filemtime($a));
  foreach ($all as $i => $f) if ($i >= DC_APP_FILES || filemtime($f) < time() - DC_APP_KEEP) @unlink($f);
  return $id;
}
function dc_app_out(array $r): void { header('Content-Type: application/json'); echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function dc_app_endpoint(): void {                                     // discord-command.php
  header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
  $m = (string)($_SERVER['REQUEST_METHOD'] ?? '');
  if ($m === 'GET' && isset($_GET['img'])) {                          // a picture sent as a link
    $id = (string)$_GET['img']; $f = dirname(__DIR__) . "/xw_cache/dc_$id.png";
    if (!preg_match('/^[0-9a-f]{32}$/', $id) || !is_file($f)) { http_response_code(404); return; }
    header('Content-Type: image/png'); header('Cache-Control: public, max-age=86400'); readfile($f); return;
  }
  $a = dc_app();
  if ($m !== 'POST' || $a['pub'] === '') { http_response_code(404); echo 'Not found'; return; }
  $body = (string)file_get_contents('php://input', false, null, 0, 65537);
  if (strlen($body) > 65536 || !dc_app_verify($a['pub'], (string)($_SERVER['HTTP_X_SIGNATURE_ED25519'] ?? ''), (string)($_SERVER['HTTP_X_SIGNATURE_TIMESTAMP'] ?? ''), $body)) {
    http_response_code(401); echo 'invalid request signature'; return; }
  $i = json_decode($body, true); if (!is_array($i)) { http_response_code(400); return; }
  $t = (int)($i['type'] ?? 0);
  if ($t === 1) { dc_app_note(function ($s) { $s['ping'] = time(); return $s; }); dc_app_out(['type' => 1]); return; }   // Discord checking the address
  if ($t === 4) {                                                      // place suggestions while someone types (Open-Meteo only, cached)
    $q = ''; foreach ((array)($i['data']['options'] ?? []) as $x) if (is_array($x) && !empty($x['focused']) && ($x['name'] ?? '') === 'place') $q = (string)($x['value'] ?? '');
    [$lang] = dc_app_loc((string)($i['locale'] ?? '')); dc_lang($a['lang'] === 'user' ? $lang : $a['lang']); $GLOBALS['DC_GEO_T'] = 2;   // Discord waits 3 s
    $ok = $a['on'] && $a['places'] && (string)($i['application_id'] ?? '') === $a['id'] && dc_app_count((string)($i['member']['user']['id'] ?? $i['user']['id'] ?? ''), true);
    dc_app_out(['type' => 8, 'data' => ['choices' => $ok ? dc_app_suggest(mb_substr($q, 0, 100), dc_lang()) : []]]); return;
  }
  $o = []; foreach ((array)($i['data']['options'] ?? []) as $x) if (is_array($x) && isset($x['name'])) $o[(string)$x['name']] = $x['value'] ?? null;
  [$lang, $u0] = dc_app_loc((string)($i['locale'] ?? '')); dc_lang($a['lang'] === 'user' ? $lang : $a['lang']);
  $u = is_string($o['units'] ?? null) && isset(DC_UNITS[$o['units']]) ? $o['units'] : $u0; $view = ($o['view'] ?? '') === 'week' ? 'week' : 'now'; $pv = is_string($o['place'] ?? null) ? mb_substr($o['place'], 0, 100) : '';
  $flags = !empty($o['private']) ? 64 : 0; $say = fn(string $s) => dc_app_out(['type' => 4, 'data' => ['content' => $s, 'flags' => 64, 'allowed_mentions' => ['parse' => []]]]);
  if ($t !== 2 || ($i['data']['name'] ?? '') !== 'weather' || (string)($i['application_id'] ?? '') !== $a['id']) { $say('?'); return; }
  if (!$a['on']) { $say(dc_tl('The /weather command is switched off on this site.')); return; }
  if (!dc_app_count((string)($i['member']['user']['id'] ?? $i['user']['id'] ?? ''))) { $say(dc_tl('Too many requests right now. Try again in a minute.')); return; }
  $tok = (string)($i['token'] ?? ''); if (!preg_match('/^[A-Za-z0-9._-]{20,1000}$/', $tok)) { http_response_code(400); return; }
  if (dc_app_fin()) {                                                  // "thinking…" now, the card a moment later in the same answer
    dc_app_out(['type' => 5, 'data' => ['flags' => $flags]]); ignore_user_abort(true); @set_time_limit(60);
    function_exists('fastcgi_finish_request') ? fastcgi_finish_request() : litespeed_finish_request();
    [$txt, $png, $alt] = dc_app_build($view, $u, $pv, dc_lang()); [$ty, $mp] = dc_mp($txt, $png, $alt);
    [$st] = dc_http('PATCH', DC_API . '/webhooks/' . $a['id'] . "/$tok/messages/@original", $ty, $mp);
    dc_app_note(function ($s) use ($st) { $s['how'] = 'fin'; $s['err'] = $st >= 200 && $st < 300 ? '' : "Discord refused the answer ($st)."; return $s; });
    return;
  }
  $GLOBALS['DC_GEO_T'] = 1.5;                                          // everything within Discord's 3 seconds: a slow place search gives up early
  [$txt, $png, $alt] = dc_app_build($view, $u, $pv, dc_lang()); $img = $png !== '' ? dc_app_store($png) : '';
  $base = seo_base(seo_site()['seo'], (string)($_SERVER['SCRIPT_NAME'] ?? '/discord-command.php'));   // the admin's Search address, else the one Discord used
  dc_app_out(['type' => 4, 'data' => ['content' => $txt, 'flags' => $flags, 'allowed_mentions' => ['parse' => []],
    'embeds' => $img !== '' ? [['image' => ['url' => $base . 'discord-command.php?img=' . $img], 'color' => 0x1E293B]] : []]]);
  dc_app_note(function ($s) { $s['how'] = 'link'; return $s; });
}
