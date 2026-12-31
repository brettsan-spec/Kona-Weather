<?php
/* =============================================================================
   lib/discord.php — weather in Discord channels (owner's request 2026-12-17). Web-blocked by lib/.htaccess.
   Part 1: the morning card (and, for "Weather fan", the same card in the evening, looking at tomorrow).
   Part 3 (same day): a weekly summary picture (the last 7 days from the history database), drawn the same way, no browser needed.
   Part 2 (same day): official warnings (JMA in Japan, else Xweather alerts) and lightning near the station, quiet hours, a limit of
   DC_PER_HOUR new alert messages an hour, an optional role ping for warnings, and presets (Light / Standard / Weather fan / Custom).
   A Discord "webhook" is a secret link that posts into one channel of one server: anyone who has it can post there, so it is kept like an
   API key, in admin_data/keys.json ('discord' => {id: link}, 0600, web-blocked) and never shown again. The rest:
     admin_data/discord.json        {v, hooks: {id: {name, on, preset light|standard|fan|custom, am, pm, warn, lt (custom choice), adv
                                    (advisories too), wk (custom: weekly), wkday 1–7 (ISO), wkt, time / eve 'HH:MM' station time, units metric|us|uk, quiet, qf, qt, role, added}}}   (admin page)
     admin_data/discord-state.json  {id: {day, at, ok, err, try (morning card), eday, eat, etry (evening card), wday, wat, wtry, werr (weekly), gone, test: {at, ok, err},
                                    sent [times of new alert messages, last hour], warn {id, set {key: level}, names {key: name}, at},
                                    lt {id, start, upd, sig, done, end}}}                                     (task + the admin page's tests)
   Functions:
     dc_hooks() / dc_hooks_save()   the channels and their settings
     dc_link($id)                   the secret link of one channel ('' = none)
     dc_link_ok($u)                 is it a Discord webhook link (discord.com, discordapp.com, ptb., canary.) → normalised link or ''
     dc_probe($u)                   asks Discord about the link (GET, posts nothing) → [ok, webhook name or the reason, {st, gid, cid}] (server + channel numbers for "Open in Discord")
     dc_data()                      what the card shows: CumulusMX's live file, the forecast (Open-Meteo, since 2026-12-17 for every
                                    Discord card), the last 24 hours and yesterday from the history database. Every part may be missing.
     dc_place($lat, $lon, …)        the same for any other place (the /weather command's place option): Open-Meteo only, live.est
     dc_card($d, $units)            the picture, PNG bytes (PHP GD with FreeType; Manrope TTF + Lucide icons as PNG in lib/discord/), or ''
     dc_text($d, $units, $test)     the message: the main facts in words too, so they read without the picture (and in notifications)
     dc_alt($d, $units)             the picture's description (Discord shows it to screen readers; ≤ 1024 characters)
     dc_send($id, $test)            one card to one channel → [ok, message]; the result goes to the state file
     dc_wants($h)                   [morning, evening, warnings, lightning, weekly] from the preset
     dc_week() / dc_week_card() / dc_week_text() / dc_week_alt() / dc_send_week()   the weekly summary (last 7 finished days from the
                                    history database, compared with the 7 before), on the channel's day and time (wkday 1–7, wkt)
     dc_warnings()                  warnings in force now [key => {lv, name, jp, note, until}] or null when the feed can't be read
     dc_lt_now()                    lightning within DC_LT_KM of the station from the lightning log, or null without one
     dc_samples($id)                a sample warning and a sample lightning message (admin page)
     dc_prob_step() / dc_prob_test()  site problems for the owner (health.jsonl lines, 2026-12-24); see the section above dc_run
     dc_run($v)                     tools/every_minute.php, every minute: the cards once a day at their time (up to 2 hours late when the
                                    server was off; a failed send is tried again every 10 minutes in that window), then warnings and lightning:
       warnings   a NEW message when a warning appears or gets stronger (role ping from level 3 = Warning); the same message is EDITED
                  when one ends, and says "All clear" when none is left (edits notify nobody). During quiet hours new warnings wait
                  until the quiet hours end (still in force → posted then); emergency warnings (level 5) never wait.
       lightning  ONE message when strikes come within DC_LT_KM (only outside quiet hours), edited at most every 2 minutes with the
                  closest strike and the counts, and ended with "All clear" after 30 minutes without a strike (3 runs of the task when it runs rarely). Times are Discord time
                  tags (<t:…>), so "3 minutes ago" stays right and everyone reads their own clock.
   Part 4 (same day): a language per channel (the site's ten). Pictures: Manrope, Inter (Greek), Noto Sans JP / TC / KR in two weights,
   common characters only (owner's choice: ~14 MB, an add-on since 2026-12-18: lib/dcfonts.php; without it those pictures are in English);
   lib/discord/lang.php has the sentences, the page's packs the shared words.
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/secrets.php';
require_once __DIR__ . '/dcfonts.php';                               // dc_font(): the Japanese / Korean / Chinese fonts, an add-on
require_once __DIR__ . '/seo.php';                                   // seo_station(): the place's name, region and station model
if (!defined('DC_API')) define('DC_API', 'https://discord.com/api');   // tests point it at a stand-in (like REL_API in lib/release.php)
const DC_MAX = 10;                                                   // channels
const DC_UNITS = ['metric' => '°C, km/h, mm', 'us' => '°F, mph, inches', 'uk' => '°C, mph, mm'];
const DC_LINK_RE = '~^https://(?:(?:ptb|canary)\.)?discord(?:app)?\.com/api/(?:v\d{1,2}/)?webhooks/(\d{15,22})/([A-Za-z0-9_-]{40,100})/?$~';

function dc_dir(): string { return dirname(__DIR__) . '/admin_data'; }
function dc_read(string $n): array { $f = dc_dir() . "/$n"; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; return is_array($j) ? $j : []; }
function dc_write(string $n, array $a, int $mode = 0600): bool {   // atomic; the task runs as root on the NAS, so its files are handed back to the folder's owner
  $f = dc_dir() . "/$n"; $t = "$f.tmp" . getmypid();
  if (@file_put_contents($t, json_encode($a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) === false || !@rename($t, $f)) { @unlink($t); return false; }
  @chmod($f, $mode);
  if (function_exists('posix_getuid') && posix_getuid() === 0) { @chown($f, fileowner(dc_dir())); @chgrp($f, filegroup(dc_dir())); }
  return true;
}
const DC_PRESETS = ['light' => ['Light', 'The morning card only.', [1, 0, 0, 0, 0]], 'standard' => ['Standard', 'The morning card, warnings and lightning nearby.', [1, 0, 1, 1, 0]],
  'fan' => ['Weather fan', 'Standard, plus an evening card that looks at tomorrow and a summary of the week.', [1, 1, 1, 1, 1]], 'custom' => ['Custom', 'Choose each part yourself.', null]];
const DC_DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];   // ISO day numbers (date('N'))
const DC_PER_HOUR = 4;                                               // new alert messages an hour per channel (cards and edits don't count)
const DC_LT_KM = 25;                                                 // lightning closer than this starts (and keeps) the lightning message
function dc_hm_ok($t, string $def): string { return is_string($t) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t) ? $t : $def; }
function dc_hooks(): array { return dc_hooks_full((array)(dc_read('discord.json')['hooks'] ?? [])); }
function dc_hooks_full(array $h): array {                           // every field present and valid (defaults for missing ones)
  $out = [];
  foreach ($h as $id => $x) if (is_string($id) && preg_match('/^[a-f0-9]{8}$/', $id) && is_array($x)) $out[$id] = [
    'name' => dc_clean_name((string)($x['name'] ?? '')) ?: 'Discord', 'on' => !empty($x['on']),
    'preset' => isset(DC_PRESETS[$x['preset'] ?? '']) ? $x['preset'] : 'standard',   // channels added in part 1 had no preset: Standard
    'am' => (bool)($x['am'] ?? true), 'pm' => (bool)($x['pm'] ?? false), 'warn' => (bool)($x['warn'] ?? true), 'lt' => (bool)($x['lt'] ?? true), 'wk' => !empty($x['wk']), 'adv' => !empty($x['adv']),
    'time' => dc_hm_ok($x['time'] ?? '', '07:00'), 'eve' => dc_hm_ok($x['eve'] ?? '', '19:00'), 'units' => isset(DC_UNITS[$x['units'] ?? '']) ? $x['units'] : 'metric', 'lang' => lang_code_ok($x['lang'] ?? '') ? $x['lang'] : 'en',
    'wkday' => isset(DC_DAYS[(int)($x['wkday'] ?? 0)]) ? (int)$x['wkday'] : 1, 'wkt' => dc_hm_ok($x['wkt'] ?? '', '08:00'),
    'quiet' => (bool)($x['quiet'] ?? true), 'qf' => dc_hm_ok($x['qf'] ?? '', '22:00'), 'qt' => dc_hm_ok($x['qt'] ?? '', '07:00'),
    'role' => preg_match('/^\d{15,22}$/', (string)($x['role'] ?? '')) ? (string)$x['role'] : '', 'added' => (int)($x['added'] ?? 0), 'prob' => !empty($x['prob']),   // site problems for the owner (2026-12-24), beside any preset
    'gid' => preg_match('/^\d{15,22}$/', (string)($x['gid'] ?? '')) ? (string)$x['gid'] : '', 'cid' => preg_match('/^\d{15,22}$/', (string)($x['cid'] ?? '')) ? (string)$x['cid'] : ''];   // server + channel numbers from the webhook (2026-12-17): "Open in Discord"; not secret
  return $out;
}
function dc_wants(array $h): array { $p = DC_PRESETS[$h['preset']][2]; return array_map('boolval', $p ?? [$h['am'], $h['pm'], $h['warn'], $h['lt'], $h['wk']]); }
function dc_min(string $hm): int { [$a, $b] = array_map('intval', explode(':', $hm)); return $a * 60 + $b; }
function dc_quiet(array $h, int $min): bool {                       // inside the quiet hours (they may cross midnight)
  if (!$h['quiet']) return false; $f = dc_min($h['qf']); $t = dc_min($h['qt']);
  return $f === $t ? false : ($f < $t ? $min >= $f && $min < $t : $min >= $f || $min < $t);
}
function dc_hooks_save(array $h): bool { return dc_write('discord.json', ['v' => 1, 'hooks' => $h] + array_intersect_key(dc_read('discord.json'), ['app' => 1])); }   // keeps the /weather settings (lib/dcapp.php)
function dc_clean_name(string $s): string { return mb_substr(trim(preg_replace('/[\x00-\x1F<>&"`]+/u', '', $s) ?? ''), 0, 40); }
function dc_state(): array { return dc_read('discord-state.json'); }
function dc_state_put(string $id, array $v): void { $s = dc_state(); $s[$id] = array_merge((array)($s[$id] ?? []), $v); $s = array_intersect_key($s, dc_hooks() + [$id => 1]); dc_write('discord-state.json', $s, 0644); }
function dc_link(string $id): string { $l = (string)(secrets_admin(true)['discord'][$id] ?? ''); return preg_match('~^' . preg_quote(DC_API, '~') . '/webhooks/\d{15,22}/[A-Za-z0-9_-]{40,100}$~', $l) ? $l : ''; }
function dc_link_ok(string $u): string {
  $u = trim($u); if (!preg_match(DC_LINK_RE, $u, $m)) return '';
  return DC_API . "/webhooks/$m[1]/$m[2]";            // one form, whatever Discord app the link was copied from
}
function dc_tz(): DateTimeZone { return new DateTimeZone(STATION_TZ); }

// ---- talking to Discord ----
function dc_http(string $method, string $url, string $type = '', string $body = '', string $auth = ''): array {   // [status, decoded answer|null, Retry-After]
  $h = ($type !== '' ? "Content-Type: $type\r\n" : '') . ($auth !== '' ? "Authorization: $auth\r\n" : '') . PWS_UA;
  $r = @file_get_contents($url, false, stream_context_create(['http' => ['method' => $method, 'timeout' => 20, 'ignore_errors' => true, 'header' => $h, 'content' => $body]]));
  $st = (int)preg_replace('/^\S+\s+(\d+).*$/s', '$1', (string)($http_response_header[0] ?? '')); $ra = 0;
  foreach ($http_response_header ?? [] as $x) if (stripos($x, 'Retry-After:') === 0) $ra = (int)ceil((float)trim(substr($x, 12)));
  return [$r === false ? 0 : $st, is_string($r) ? json_decode($r, true) : null, $ra];
}
function dc_why(int $st, $j, int $ra): string {                     // Discord's answer in plain words (never the link: it holds the secret)
  if ($st === 0) return 'Discord could not be reached. Check the server\'s internet connection.';
  if ($st === 404 && is_array($j) && (int)($j['code'] ?? 0) === 10008) return 'The message was deleted in Discord.';   // an edit of a deleted message: the webhook itself is fine
  if ($st === 404 || $st === 401) return 'Discord says this webhook doesn\'t exist any more (it was deleted or reset in Discord). Make a new one and add it again.';
  if ($st === 429) return 'Discord asked to wait' . ($ra ? " $ra seconds" : '') . ' (too many messages). It will be tried again.';
  if ($st === 413) return 'Discord refused the picture as too large.';
  $m = is_array($j) ? preg_replace('/[^\w .,:\'()-]/u', '', (string)($j['message'] ?? '')) : '';
  return 'Discord refused it (answer ' . $st . ($m !== '' ? ': ' . mb_substr($m, 0, 120) : '') . ').';
}
function dc_probe(string $u): array {                               // [ok, webhook name | why not, {st, gid, cid}]: a GET posts nothing
  [$st, $j, $ra] = dc_http('GET', $u); $id = fn($k) => is_array($j) && preg_match('/^\d{15,22}$/', (string)($j[$k] ?? '')) ? (string)$j[$k] : '';
  $x = ['st' => $st, 'gid' => $id('guild_id'), 'cid' => $id('channel_id')];
  if ($st === 200 && is_array($j) && isset($j['id'])) return [true, mb_substr(preg_replace('/[\x00-\x1F<>&"`]+/u', '', (string)($j['name'] ?? '')), 0, 60), $x];
  return [false, dc_why($st, $j, $ra), $x];
}
function dc_mp(string $content, string $png, string $alt): array {   // [Content-Type, body]: a message with the picture attached
  $p = ['content' => $content, 'allowed_mentions' => ['parse' => []]];   // never pings anyone (no @everyone, no roles)
  if ($png !== '') $p['attachments'] = [['id' => 0, 'filename' => 'weather.png', 'description' => mb_substr($alt, 0, 1024)]];
  $b = '----pwsweather' . bin2hex(random_bytes(8));
  return ["multipart/form-data; boundary=$b", "--$b\r\nContent-Disposition: form-data; name=\"payload_json\"\r\nContent-Type: application/json\r\n\r\n" . json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\r\n"
    . ($png !== '' ? "--$b\r\nContent-Disposition: form-data; name=\"files[0]\"; filename=\"weather.png\"\r\nContent-Type: image/png\r\n\r\n$png\r\n" : '') . "--$b--\r\n"];
}
function dc_post(string $u, string $content, string $png, string $alt): array {   // [ok, message]
  [$ty, $body] = dc_mp($content, $png, $alt);
  [$st, $j, $ra] = dc_http('POST', $u . '?wait=true', $ty, $body);
  return $st >= 200 && $st < 300 ? [true, ''] : [false, dc_why($st, $j, $ra)];
}
function dc_json(string $method, string $u, array $p): array {      // [ok, message id | reason]; $u = the link, or the link + /messages/<id> to edit
  [$st, $j, $ra] = dc_http($method, $u . ($method === 'POST' ? '?wait=true' : ''), 'application/json', json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  return $st >= 200 && $st < 300 ? [true, preg_replace('/\D/', '', (string)($j['id'] ?? ''))] : [false, dc_why($st, $j, $ra)];
}

// ---- the data ----
function dc_num($v): ?float { return $v === null || $v === '' || !is_numeric($v) ? null : (float)$v; }
function dc_data(): array {
  $root = dirname(__DIR__); $tz = dc_tz(); $now = new DateTime('now', $tz); $st = seo_station();
  $d = ['place' => trim($st['name'] . ($st['region'] !== '' && $st['region'] !== $st['name'] ? ', ' . $st['region'] : '')), 'short' => $st['name'], 'model' => $st['model'],
    'now' => $now->getTimestamp(), 'live' => null, 'fc' => [], 'fcsrc' => '', 'day24' => [], 'yday' => null, 'url' => ''];
  $sun = date_sun_info($now->getTimestamp(), STATION_LAT, STATION_LON);
  $d['night'] = ($sun['sunrise'] ?? null) === false || is_int($sun['sunrise'] ?? null) && ($now->getTimestamp() < $sun['sunrise'] || $now->getTimestamp() > $sun['sunset']);   // false = the sun doesn't rise today (polar night)
  // CumulusMX's live file (or the Station link's, station_live_file), in the station's own units (normalised here to °C, km/h, mm)
  $f = station_live_file(); $j = STATION_LIVE && is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  $tc = fn($v, $u) => $v === null ? null : ($u === 'F' ? ($v - 32) * 5 / 9 : $v);
  $wk = function ($v, $u) { if ($v === null) return null; $u = strtolower($u); return $u === 'mph' ? $v * 1.609344 : ($u === 'm/s' ? $v * 3.6 : ($u === 'kts' || $u === 'knots' ? $v * 1.852 : $v)); };
  if (is_array($j) && dc_num($j['temp'] ?? null) !== null) {
    $tu = strtoupper((string)($j['tempunit'] ?? 'F')) === 'C' ? 'C' : 'F'; $wu = (string)($j['windunit'] ?? 'mph'); $ru = strtolower((string)($j['rainunit'] ?? 'in'));
    $d['live'] = ['t' => $tc(dc_num($j['temp']), $tu), 'hi' => $tc(dc_num($j['tempTH'] ?? null), $tu), 'lo' => $tc(dc_num($j['tempTL'] ?? null), $tu),
      'w' => $wk(dc_num($j['wspeed'] ?? null), $wu), 'g' => $wk(dc_num($j['wgust'] ?? null), $wu), 'rain' => ($r = dc_num($j['rfall'] ?? null)) === null ? null : ($ru === 'in' ? $r * 25.4 : $r),
      'fresh' => time() - (int)@filemtime($f) < 900, 'fc' => trim((string)($j['forecast'] ?? '')), 'tu' => $tu];
  }
  // the forecast: Open-Meteo for everything Discord shows (owner's choice 2026-12-17: free, CC BY 4.0 with the credit in the message,
  // so cards may go to other people's servers; Xweather's terms were uncertain there). The page's own tiles still use Xweather.
  $d['fc'] = dc_openmeteo(); if ($d['fc']) $d['fcsrc'] = 'Open-Meteo';
  // the last 24 hours and yesterday, from CumulusMX's history database (only with a station)
  if (STATION_LIVE && ($c = db_hist())) {
    try {
      $db = new PDO((string)$c['dsn'], (string)$c['user'], (string)$c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
      require_once __DIR__ . '/fclog.php'; $tu = $d['live']['tu'] ?? fc_units()[0];
      $from = (clone $now)->modify('-24 hours')->format('Y-m-d H:i:s');
      $q = $db->prepare('SELECT LogDateTime, Temp FROM Monthly WHERE LogDateTime >= ? AND Temp IS NOT NULL ORDER BY LogDateTime'); $q->execute([$from]);
      foreach ($q->fetchAll(PDO::FETCH_NUM) as [$t, $v]) $d['day24'][] = [(new DateTime((string)$t, $tz))->getTimestamp(), $tc((float)$v, $tu)];
      $y = (clone $now)->modify('-1 day')->format('Y-m-d');
      $q = $db->prepare('SELECT MaxTemp, MinTemp, TotRainFall, HoursSun FROM Dayfile WHERE LogDate = ?'); $q->execute([$y]);
      if ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $ru = strtolower((string)($j['rainunit'] ?? 'in'));
        $d['yday'] = ['hi' => $tc(dc_num($r['MaxTemp']), $tu), 'lo' => $tc(dc_num($r['MinTemp']), $tu), 'rain' => ($rr = dc_num($r['TotRainFall'])) === null ? null : ($ru === 'in' ? $rr * 25.4 : $rr), 'sun' => dc_num($r['HoursSun'])];
      }
    } catch (Throwable $e) { /* no history: the card leaves the graph out */ }
  }
  $seo = (array)(dc_read('site.json')['seo'] ?? []); $u = (string)($seo['url'] ?? '');
  if (preg_match('~^https?://[^\s<>"]+$~', $u)) $d['url'] = rtrim($u, '/') . '/';      // the admin Search page's public address, when set
  return $d;
}
// Any other place (the /weather command's place option): one Open-Meteo request (current, the last 24 hours, 7 days) for the point
// rounded to 0.05°, saved 30 minutes, from the visitors' share. Same shape as dc_data(), live = the model's estimate (live.est).
function dc_place(float $lat, float $lon, string $name, string $short): ?array {
  require_once __DIR__ . '/cache.php';
  $la = round($lat * 20) / 20; $lo = round($lon * 20) / 20;
  $url = "https://api.open-meteo.com/v1/forecast?latitude=$la&longitude=$lo&current=temperature_2m,weather_code,wind_speed_10m,wind_gusts_10m,is_day"
    . '&hourly=temperature_2m,precipitation&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,snowfall_sum,precipitation_probability_max&timezone=auto&past_days=1&forecast_days=7';
  $got = cache_remember("om:discord:p:$la,$lo", 'openmeteo', function () use ($url) {
    $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
    return is_string($r) && strpos($r, '"daily"') !== false && strpos($r, '"current"') !== false ? [$r, 1800] : null;
  }, []);
  $j = $got ? json_decode((string)$got['body'], true) : null; if (!is_array($j) || !isset($j['current'], $j['daily'], $j['hourly'])) return null;
  try { $tz = new DateTimeZone((string)($j['timezone'] ?? 'UTC')); } catch (Throwable $e) { $tz = new DateTimeZone('UTC'); }
  $now = new DateTime('now', $tz); $today = $now->format('Y-m-d'); $yd = (clone $now)->modify('-1 day')->format('Y-m-d'); $c = $j['current']; $hr = $j['hourly'];
  $d = ['place' => $name, 'short' => $short, 'model' => '', 'now' => $now->getTimestamp(), 'tz' => $tz->getName(), 'night' => (int)($c['is_day'] ?? 1) === 0,
    'fc' => [], 'fcsrc' => 'Open-Meteo', 'day24' => [], 'yday' => null, 'url' => '', 'est' => true];
  $hi = $lo = dc_num($c['temperature_2m'] ?? null); $rain = 0.0; $y = ['hi' => null, 'lo' => null, 'rain' => 0.0, 'n' => 0];
  foreach ((array)($hr['time'] ?? []) as $i => $t) {                  // local times "2026-12-17T14:00"
    $ts = (new DateTime((string)$t, $tz))->getTimestamp(); $v = dc_num($hr['temperature_2m'][$i] ?? null); $p = (float)($hr['precipitation'][$i] ?? 0); $day = substr((string)$t, 0, 10);
    if ($ts > $d['now'] || $v === null) continue;
    if ($ts >= $d['now'] - 86400) $d['day24'][] = [$ts, $v];
    if ($day === $today) { $hi = max($hi ?? $v, $v); $lo = min($lo ?? $v, $v); $rain += $p; }
    if ($day === $yd) { $y['hi'] = max($y['hi'] ?? $v, $v); $y['lo'] = min($y['lo'] ?? $v, $v); $y['rain'] += $p; $y['n']++; }
  }
  $d['live'] = ['t' => dc_num($c['temperature_2m'] ?? null), 'hi' => $hi, 'lo' => $lo, 'w' => dc_num($c['wind_speed_10m'] ?? null), 'g' => dc_num($c['wind_gusts_10m'] ?? null),
    'rain' => $rain, 'fresh' => true, 'fc' => '', 'tu' => 'C', 'est' => true];
  if ($y['n'] >= 20) $d['yday'] = ['hi' => $y['hi'], 'lo' => $y['lo'], 'rain' => $y['rain'], 'sun' => null];
  $dl = $j['daily'];
  foreach ((array)($dl['time'] ?? []) as $i => $day) if ((string)$day >= $today) $d['fc'][] = ['d' => (string)$day, 'hi' => dc_num($dl['temperature_2m_max'][$i] ?? null), 'lo' => dc_num($dl['temperature_2m_min'][$i] ?? null),
    'pop' => dc_num($dl['precipitation_probability_max'][$i] ?? null), 'mm' => dc_num($dl['precipitation_sum'][$i] ?? null), 'cm' => dc_num($dl['snowfall_sum'][$i] ?? null),
    'w' => dc_wmo((int)($dl['weather_code'][$i] ?? 0)), 'c' => dc_wmo_c((int)($dl['weather_code'][$i] ?? 0))];
  if ($d['live']['t'] === null || !$d['fc']) return null;
  $seo = (array)(dc_read('site.json')['seo'] ?? []); $u = (string)($seo['url'] ?? ''); if (preg_match('~^https?://[^\s<>"]+$~', $u)) $d['url'] = rtrim($u, '/') . '/';
  return $d;
}
function dc_dtz(array $d): DateTimeZone { try { return isset($d['tz']) ? new DateTimeZone((string)$d['tz']) : dc_tz(); } catch (Throwable $e) { return dc_tz(); } }   // the card's own place's zone
function dc_eve(array $d): array { $d['eve'] = true; $d['night'] = false; $d['fc'] = array_slice($d['fc'], 1); return $d; }   // the evening card: forecast from tomorrow
// Open-Meteo daily (no key): the forecast of every Discord card for the station. Saved for an hour in the shared cache.
function dc_openmeteo(): array {
  require_once __DIR__ . '/cache.php';
  $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . STATION_LAT . '&longitude=' . STATION_LON . '&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,snowfall_sum,precipitation_probability_max&timezone=' . rawurlencode(STATION_TZ) . '&forecast_days=7';
  $got = cache_remember('om:discord:' . STATION_PLACE, 'openmeteo', function () use ($url) {
    $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10, 'header' => PWS_UA]]));
    return is_string($r) && strpos($r, '"daily"') !== false ? [$r, 3600] : null;
  }, ['home' => true]);
  $j = $got ? json_decode((string)$got['body'], true) : null; $dl = (array)($j['daily'] ?? []); $out = [];
  foreach ((array)($dl['time'] ?? []) as $i => $day) $out[] = ['d' => (string)$day, 'hi' => dc_num($dl['temperature_2m_max'][$i] ?? null), 'lo' => dc_num($dl['temperature_2m_min'][$i] ?? null),
    'pop' => dc_num($dl['precipitation_probability_max'][$i] ?? null), 'mm' => dc_num($dl['precipitation_sum'][$i] ?? null), 'cm' => dc_num($dl['snowfall_sum'][$i] ?? null), 'w' => dc_wmo((int)($dl['weather_code'][$i] ?? 0)), 'c' => dc_wmo_c((int)($dl['weather_code'][$i] ?? 0))];
  return $out;
}
function dc_wmo_c(int $c): string {                                  // the same as an Xweather weather code (for translating it like the page)
  return '::' . match (true) { $c === 0 => 'CL', $c === 1 => 'FW', $c === 2 => 'SC', $c === 3 => 'OV', $c <= 48 => 'F', $c <= 55 => 'L', $c <= 57 => 'ZL', $c <= 65 => 'R', $c <= 67 => 'ZR', $c <= 77 => 'S', $c <= 82 => 'RW', $c <= 86 => 'SW', default => 'T' };
}
function dc_wmo(int $c): string {                                    // WMO weather codes (Open-Meteo) in the same words Xweather uses
  return match (true) { $c === 0 => 'Sunny', $c <= 2 => 'Partly cloudy', $c === 3 => 'Cloudy', $c <= 48 => 'Fog', $c <= 55 => 'Drizzle', $c <= 57 => 'Freezing drizzle',
    $c <= 65 => 'Rain', $c <= 67 => 'Freezing rain', $c <= 77 => 'Snow', $c <= 82 => 'Rain showers', $c <= 86 => 'Snow showers', default => 'Thunderstorms' };
}

// ---- languages (part 4, 2026-12-17): each channel has its own language (hook 'lang', a LANG_ALL code) ----
// dc_lang($l) sets the language of what is built next (the task does one channel at a time; the data is gathered once for all).
// dc_tl($s, $vars) = lib/discord/lang.php's own sentences first, then the page's language pack + the admin's own wording (seo_pack), else English.
$GLOBALS['DC_L'] = 'en';
function dc_lang(?string $l = null): string { if ($l !== null) $GLOBALS['DC_L'] = lang_code_ok($l) ? $l : 'en'; return $GLOBALS['DC_L']; }
function dc_tl(string $s, array $v = []): string {
  static $own = null; $l = $GLOBALS['DC_L'];
  if ($l !== 'en') { $own ??= (function () { return (array)(require __DIR__ . '/discord/lang.php'); })(); $t = (string)($own[$l][$s] ?? (seo_pack($l)[$s] ?? '')); if ($t !== '') $s = $t; }   // the file in its own scope: its loop variables must not touch $l
  foreach ($v as $k => $x) $s = str_replace('{' . $k . '}', (string)$x, $s);
  return $s;
}
function dc_cap(string $s): string { return $s === '' ? '' : mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1); }
function dc_nf(float $v, int $dp = 0): string {                       // numbers the way the language writes them (decimal comma in Europe)
  $l = $GLOBALS['DC_L']; $c = in_array($l, ['es', 'fr', 'de', 'it', 'nl', 'el'], true);
  return number_format($v, $dp, $c ? ',' : '.', $l === 'fr' ? "\u{A0}" : ($c ? '.' : ','));
}
const DC_DN = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']; const DC_MN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
function dc_dn(DateTime $x): string { return dc_tl(DC_DN[(int)$x->format('N') - 1]); }
function dc_when(DateTime $x): string { return dc_tl('{D} {d} {M} · {t}', ['D' => dc_dn($x), 'd' => $x->format('j'), 'M' => dc_tl(DC_MN[(int)$x->format('n') - 1]), 'm' => $x->format('n'), 't' => $x->format('H:i')]); }
// The forecast's weather in the channel's language, built from Xweather's weather code the same way as the page's wxShow() (forecast.js)
function dc_wx(array $f): string {
  $w = dc_word((string)($f['w'] ?? '')); $l = $GLOBALS['DC_L']; if ($l === 'en') return $w;
  $P = seo_pack($l);
  if (preg_match('/^([A-Z]*):([A-Z]*):([A-Z]+)$/', (string)($f['c'] ?? ''), $m)) {
    [, $cov, $int, $x] = $m;
    if ($cov === '' && $int === '' && !empty($P["wxc|$x"])) return $P["wxc|$x"];
    if (!empty($P["wxw|$x"])) {
      $ww = $P["wxw|$x"]; $iv = $int !== '' ? (string)($P["wxi|$int"] ?? '') : '';
      if ($iv !== '') $ww = str_contains($iv, '{w}') ? str_replace('{w}', $ww, $iv) : $iv . $ww;
      return $cov !== '' && !empty($P["wxv|$cov"]) ? str_replace('{w}', $ww, $P["wxv|$cov"]) : $ww;
    }
  }
  return $w === '' ? '' : dc_tl($w);
}
// CumulusMX's forecast sentence (a Davis console's sentences, in every page pack): the whole text, else each known sentence, longest first
function dc_fc_tr(string $s): string {
  $l = $GLOBALS['DC_L']; if ($l === 'en' || $s === '') return $s; $P = seo_pack($l);
  if (!empty($P[$s])) return $P[$s];
  $k = array_filter(array_keys($P), fn($k) => strlen((string)$k) >= 12 && $P[$k] !== '' && str_contains($s, (string)$k)); usort($k, fn($a, $b) => strlen((string)$b) - strlen((string)$a));
  foreach ($k as $x) if (str_contains($s, (string)$x)) $s = str_replace((string)$x, $P[$x], $s);
  return preg_replace('/([。！？])\s+/u', '$1', $s);                 // no space after a Japanese/Chinese full stop
}
function dc_dots(string $s): string { return preg_replace('/\.\.(?=\s|\*|$)/mu', '.', $s); }   // "17. Dez." + "." at the end of a sentence
function dc_ord(string $c): int {                                     // one UTF-8 character's code point (without mbstring)
  $b = array_values(unpack('C*', $c)); $n = count($b);
  return $n === 1 ? $b[0] : ($n === 2 ? (($b[0] & 31) << 6) | ($b[1] & 63) : ($n === 3 ? (($b[0] & 15) << 12) | (($b[1] & 63) << 6) | ($b[2] & 63) : (($b[0] & 7) << 18) | (($b[1] & 63) << 12) | (($b[2] & 63) << 6) | ($b[3] & 63)));
}

// ---- units and words ----
function dc_t(?float $c, string $u, int $dp = 1): string { if ($c === null) return '–'; $v = $u === 'us' ? $c * 9 / 5 + 32 : $c; if (round($v, $dp) == 0) $v = 0.0; return str_replace('-', '−', dc_nf($v, $dp)); }
function dc_tu(string $u): string { return $u === 'us' ? '°F' : '°C'; }
function dc_w(?float $k, string $u): string { return $k === null ? '–' : ($u === 'metric' ? round($k) . ' km/h' : round($k / 1.609344) . ' mph'); }
function dc_mm(?float $mm, string $u): string { return $u === 'us' ? dc_nf($mm / 25.4, 2) . ' in' : dc_nf($mm, $mm >= 10 ? 0 : 1) . ' mm'; }
function dc_cm(?float $cm, string $u): string { return $u === 'us' ? dc_nf($cm / 2.54, 1) . ' in' : dc_nf($cm, $cm >= 10 ? 0 : 1) . ' cm'; }
function dc_word(string $w): string { $w = trim(strtolower($w)); return $w === '' ? '' : ucfirst($w); }
function dc_icon(string $w, bool $night): string {                  // the page's weather-icon.js icon() rules, in the same order
  $t = strtolower($w);
  foreach (['snow|sleet|wintry|mix' => 'cloud-snow', 'freezing|ice' => 'cloud-hail', 'thunder|storm' => 'cloud-lightning', 'hail' => 'cloud-hail', 'drizzle' => 'cloud-drizzle',
    'rain|shower|precip' => 'cloud-rain', 'fog|mist' => 'cloud-fog', 'mostly cloudy|overcast|cloudy' => 'cloud'] as $re => $n) if (preg_match("/$re/", $t)) return $n;
  if (preg_match('/partly|fair|fine/', $t)) return $night ? 'cloud-moon' : 'cloud-sun';
  return $night ? 'moon' : 'sun';
}
function dc_wet(array $p, string $u): string {                      // a day's rain or snow, in words for the message
  if (($p['cm'] ?? 0) >= .1) return dc_tl('{v} of snow', ['v' => dc_cm($p['cm'], $u)]);
  if (($p['mm'] ?? 0) >= .1) return dc_tl('{v} of rain or snow', ['v' => dc_mm($p['mm'], $u)]);
  return $p['pop'] !== null ? dc_tl('{n}% chance of rain', ['n' => round($p['pop'])]) : '';
}
function dc_hm(?float $h): string { if ($h === null) return ''; $m = (int)round($h * 60); return $m < 60 ? dc_tl('{m} min', ['m' => $m]) : ($m % 60 ? dc_tl('{h} h {m} min', ['h' => intdiv($m, 60), 'm' => $m % 60]) : dc_tl('{h} h', ['h' => intdiv($m, 60)])); }

// ---- the message and the picture's description ----
function dc_text(array $d, string $u, bool $test = false): string {
  $h = (int)(new DateTime('@' . $d['now']))->setTimezone(dc_dtz($d))->format('G'); $eve = !empty($d['eve']);
  $l = ['**' . dc_tl($eve || $h >= 18 ? 'Good evening from {p}.' : ($h < 12 ? 'Good morning from {p}.' : 'Good afternoon from {p}.'), ['p' => $d['short']]) . '**'];
  if ($f = $d['fc'][0] ?? null) {
    $w = dc_wx($f); $v = ['w' => $w, 'hi' => dc_t($f['hi'], $u, 0), 'lo' => dc_t($f['lo'], $u, 0)];
    $s = dc_tl($w !== '' ? ($eve ? '{w} tomorrow, high {hi}°, low {lo}°' : '{w} today, high {hi}°, low {lo}°') : ($eve ? 'Tomorrow, high {hi}°, low {lo}°' : 'Today, high {hi}°, low {lo}°'), $v);
    if (($wet = dc_wet($f, $u)) !== '') $s = dc_tl('{a}, {b}', ['a' => $s, 'b' => $wet]);
    $l[0] = dc_tl('{a} {b}', ['a' => $l[0], 'b' => dc_cap(dc_tl('{s}.', ['s' => $s]))]);
  }
  if ($d['live'] && !$d['live']['fresh']) $l[] = dc_tl('The station hasn\'t sent a reading for a while, so the numbers may be old.');
  elseif ($d['live'] && $d['live']['fc'] !== '') $l[] = dc_tl('Station forecast: {f}', ['f' => mb_substr(dc_fc_tr($d['live']['fc']), 0, 300)]);
  $day = function (string $k, $hi, $lo, $rain, $sun) use ($u) {     // "Yesterday: high 7.7°, low −5.6°, no rain, 7 h 42 min of sunshine."
    $s = dc_tl($k, ['hi' => dc_t($hi, $u), 'lo' => dc_t($lo, $u)]);
    if ($rain !== null) $s = dc_tl('{a}, {b}', ['a' => $s, 'b' => $rain < .1 ? dc_tl('no rain') : dc_tl('{v} of rain', ['v' => dc_mm($rain, $u)])]);
    if ($sun !== null && $sun > 0) $s = dc_tl('{a}, {b}', ['a' => $s, 'b' => dc_tl('{v} of sunshine', ['v' => dc_hm($sun)])]);
    return dc_tl('{s}.', ['s' => $s]); };
  if ($eve && ($L = $d['live'])) $l[] = $day('Today: high {hi}°, low {lo}°', $L['hi'], $L['lo'], $L['rain'], null);
  elseif ($y = $d['yday']) $l[] = $day('Yesterday: high {hi}°, low {lo}°', $y['hi'], $y['lo'], $y['rain'], $y['sun']);
  if (!empty($d['est'])) $l[] = '-# ' . dc_tl('Estimated from computer weather models (Open-Meteo) for this area, not measured by a weather station.');
  $src = array_filter([$d['fcsrc'] !== '' ? dc_tl('Forecast: {s}', ['s' => $d['fcsrc']]) : '', $d['live'] && empty($d['est']) ? dc_tl('Station: {s}', ['s' => $d['model'] !== '' ? $d['model'] . ' (CumulusMX)' : 'CumulusMX']) : '', $d['url'] !== '' ? '<' . $d['url'] . '>' : '']);
  if ($src) $l[] = '-# ' . implode(' · ', $src);
  if ($test) $l[] = '-# ' . dc_tl('A test, sent from the weather page\'s admin area.');
  return dc_dots(implode("\n", $l));
}
function dc_alt(array $d, string $u): string {
  $x = (new DateTime('@' . $d['now']))->setTimezone(dc_dtz($d));
  $s = dc_tl('Weather card for {p}, {when}.', ['p' => $d['place'], 'when' => dc_when($x)]);
  if ($L = $d['live']) $s .= ' ' . dc_tl('Now {t} {u}, today so far between {lo}° and {hi}°, wind {w}.', ['t' => dc_t($L['t'], $u), 'u' => dc_tu($u), 'lo' => dc_t($L['lo'], $u), 'hi' => dc_t($L['hi'], $u), 'w' => dc_w($L['w'], $u)]);
  if ($d['day24']) { $v = array_column($d['day24'], 1); $s .= ' ' . dc_tl('Last 24 hours between {lo}° and {hi}°.', ['lo' => dc_t(min($v), $u), 'hi' => dc_t(max($v), $u)]); }
  $p = [];
  foreach (array_slice($d['fc'], 0, 5) as $i => $f) { $wx = dc_wx($f);
    $p[] = ($i ? dc_wday($f['d']) : dc_tl(empty($d['eve']) ? 'Today' : 'Tomorrow')) . ' ' . (dc_lang() === 'en' ? strtolower($wx) : $wx) . ' ' . dc_t($f['hi'], $u, 0) . '°/' . dc_t($f['lo'], $u, 0) . '°' . (($w = dc_wet($f, $u)) !== '' ? " ($w)" : ''); }
  if ($p) $s .= ' ' . dc_tl('Forecast: {list}.', ['list' => implode('; ', $p)]);
  return mb_substr(dc_dots($s), 0, 1000);
}

// ---- the picture (layout agreed with the owner 2026-12-17, "version 2"): 1100 × 740, drawn at twice the size and scaled down.
// Discord shows it about 550 px wide, so no text is under 24 px here (≈ 12 px on screen). Three layers: the card's gradient, the shapes
// (drawn without blending so overlapping corners never darken twice) and text/icons/graph on top.
// The drawing kit both cards share: the card's background (gradient, glow, rounded see-through corners), the shapes layer, the text layer,
// and helpers: $col colour, $rr rounded box, $tw text width, $tx text, $fit shrink-or-cut text, $ic icon, $fin = the finished PNG.
function dc_gd(): ?array {
  if (!function_exists('imagettftext') || !function_exists('imagepng')) return null;
  $K = 2; $W = 1100; $H = 740; $dir = __DIR__ . '/discord'; $tz = dc_tz();
  $F = fn($w) => "$dir/manrope-$w.ttf";
  $blank = function () use ($W, $H, $K) { $i = imagecreatetruecolor($W * $K, $H * $K); imagesavealpha($i, true); imagealphablending($i, false); imagefill($i, 0, 0, imagecolorallocatealpha($i, 0, 0, 0, 127)); return $i; };
  $bg = imagecreatetruecolor($W * $K, $H * $K); imagesavealpha($bg, true);
  for ($y = 0; $y < $H * $K; $y++) { $t = $y / ($H * $K); imageline($bg, 0, $y, $W * $K, $y, imagecolorallocate($bg, (int)(30 - 14 * $t), (int)(41 - 17 * $t), (int)(66 - 24 * $t))); }
  imagealphablending($bg, true); for ($i = 60; $i > 0; $i--) imagefilledellipse($bg, (int)($W * $K * .86), -60 * $K, $i * 11 * $K, $i * 7 * $K, imagecolorallocatealpha($bg, 120, 160, 230, 127 - (int)(16 * (60 - $i) / 60)));
  imagealphablending($bg, false); $tr = imagecolorallocatealpha($bg, 0, 0, 0, 127); $R = 28 * $K;      // rounded, see-through corners
  for ($y = 0; $y < $R; $y++) for ($x = 0; $x < $R; $x++) if (hypot($R - $x - .5, $R - $y - .5) > $R) foreach ([[$x, $y], [$W * $K - 1 - $x, $y], [$x, $H * $K - 1 - $y], [$W * $K - 1 - $x, $H * $K - 1 - $y]] as [$a, $b]) imagesetpixel($bg, $a, $b, $tr);
  imagealphablending($bg, true);
  $ov = $blank(); $im = $blank(); imagealphablending($im, true);
  $col = function ($hex, $a = 1, $on = null) use (&$im) { [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x'); return imagecolorallocatealpha($on ?? $im, $r, $g, $b, (int)round(127 * (1 - $a))); };
  $rr = function ($x, $y, $w, $h, $r, $hex, $a) use ($ov, $K, $col) { $cl = $col($hex, $a, $ov); [$x, $y, $w, $h, $r] = array_map(fn($v) => (int)round($v * $K), [$x, $y, $w, $h, $r]);
    imagefilledrectangle($ov, $x + $r, $y, $x + $w - $r - 1, $y + $h - 1, $cl); imagefilledrectangle($ov, $x, $y + $r, $x + $r - 1, $y + $h - $r - 1, $cl); imagefilledrectangle($ov, $x + $w - $r, $y + $r, $x + $w - 1, $y + $h - $r - 1, $cl);
    foreach ([[$x + $r, $y + $r], [$x + $w - $r - 1, $y + $r], [$x + $r, $y + $h - $r - 1], [$x + $w - $r - 1, $y + $h - $r - 1]] as [$cx, $cy]) imagefilledellipse($ov, $cx, $cy, 2 * $r, 2 * $r, $cl); };
  // A font for each script (part 4): Manrope for Latin, Inter for Greek, Noto Sans for Korean, and the channel's Noto Sans for Japanese and
  // Chinese (Han in any other channel, e.g. a Japanese place name, uses the Japanese one; the Korean font has no Han). Text is drawn in runs.
  $cj = in_array(dc_lang(), ['ja', 'zh', 'ko'], true) ? dc_lang() : 'ja';
  $FF = function (int $o, int $w) use ($dir, $F, $cj) {
    if (($o >= 0x370 && $o < 0x400) || ($o >= 0x1F00 && $o < 0x2000)) return "$dir/inter-greek-$w.ttf";
    $b = $w >= 700 ? 800 : 500;
    if (($o >= 0x1100 && $o < 0x1200) || ($o >= 0x3130 && $o < 0x3190) || ($o >= 0xAC00 && $o < 0xD7B0)) return dc_font("noto-ko-$b.ttf") ?: $F($w);
    if (($o >= 0x2E80 && $o < 0xA000) || ($o >= 0xF900 && $o < 0xFB00) || ($o >= 0xFF00 && $o < 0xFFF0)) return dc_font('noto-' . ($cj === 'ko' && $o >= 0x3400 ? 'ja' : $cj) . "-$b.ttf") ?: $F($w);
    return $F($w); };
  $runs = function (string $s, int $w) use ($FF) { $r = [];
    foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) { $f = $FF(dc_ord($ch), $w); if ($r && $r[count($r) - 1][0] === $f) $r[count($r) - 1][1] .= $ch; else $r[] = [$f, $ch]; }
    return $r; };
  // How far a run moves the pen: its full width with the space around the characters, not only the ink (the ink alone pushed 12月20日(日)
  // into each other, 2026-12-20). Measured as "run + its own first character" minus that character. The last run still counts as ink.
  $adv = function ($z, $f, $p) { preg_match("/^./us", $p, $m); $c = $m[0]; return imagettfbbox($z, 0, $f, $p . $c)[2] - imagettfbbox($z, 0, $f, $c)[2]; };
  $tw = function ($px, $w, $s) use ($runs, $K, $adv) { $t = 0; $z = $px * $K * .75; $R = $runs((string)$s, (int)$w); $n = count($R) - 1;
    foreach ($R as $i => [$f, $p]) { if ($i < $n) $t += $adv($z, $f, $p); else { $b = imagettfbbox($z, 0, $f, $p); $t += $b[2] - $b[0]; } } return $t / $K; };
  $tx = function ($px, $w, $x, $y, $s, $cl, $al = 'l') use (&$im, $K, $tw, $runs, $adv) { $s = (string)$s; if ($al !== 'l') $x -= $tw($px, $w, $s) / ($al === 'c' ? 2 : 1);
    $z = $px * $K * .75; foreach ($runs($s, (int)$w) as [$f, $p]) { imagettftext($im, $z, 0, (int)round($x * $K), (int)round($y * $K), $cl, $f, $p); $x += $adv($z, $f, $p) / $K; } };
  $fit = function ($s, $px, $min, $w, $max) use ($tw) {             // shrink to fit, then cut with an ellipsis
    while ($px > $min && $tw($px, $w, $s) > $max) $px -= 2;
    if ($tw($px, $w, $s) > $max) { while (mb_strlen($s) > 1 && $tw($px, $w, $s . '…') > $max) $s = mb_substr($s, 0, -1); $s = rtrim($s) . '…'; }
    return [$s, $px]; };
  $ic = function ($n, $x, $y, $s) use (&$im, $K, $dir) { $f = "$dir/icons/$n.png"; if (!is_file($f)) return; $p = imagecreatefrompng($f); imagecopyresampled($im, $p, (int)round($x * $K), (int)round($y * $K), 0, 0, (int)round($s * $K), (int)round($s * $K), imagesx($p), imagesy($p)); };
  $fg = $col('#f1f5f9'); $mut = $col('#c0cad8'); $blue = $col('#7dd3fc'); $chipC = ['#0b1222', .55]; $tileC = ['#ffffff', .07];
  $fin = function () use ($bg, $ov, &$im, $W, $H, $K) {
    imagecopy($bg, $ov, 0, 0, 0, 0, $W * $K, $H * $K); imagecopy($bg, $im, 0, 0, 0, 0, $W * $K, $H * $K);
    $out = imagecreatetruecolor($W, $H); imagesavealpha($out, true); imagealphablending($out, false); imagecopyresampled($out, $bg, 0, 0, 0, 0, $W, $H, $W * $K, $H * $K);
    ob_start(); imagepng($out, null, 9); return (string)ob_get_clean(); };
  return compact('K', 'W', 'H', 'tz', 'im', 'col', 'rr', 'tw', 'tx', 'fit', 'ic', 'fin', 'fg', 'mut', 'blue', 'chipC', 'tileC');
}
// Without the font add-on (lib/dcfonts.php) a Japanese, Korean or Chinese picture is drawn in English (the message itself stays in the
// channel's language), and a place whose own name needs those letters gets no picture instead of one full of empty boxes.
function dc_nofont(string $place, callable $draw): ?string {         // null = draw as usual
  if (dc_fonts_ok()) return null;
  if (dc_cjk($place)) return '';
  $l = dc_lang(); if (!in_array($l, DC_CJK, true)) return null;
  dc_lang('en'); try { return $draw(); } finally { dc_lang($l); }
}
function dc_card(array $d, string $u): string {
  $x = dc_nofont((string)$d['place'], fn() => dc_card($d, $u)); if ($x !== null) return $x;
  $g = dc_gd(); if (!$g) return ''; extract($g); $tz = dc_dtz($d);
  $L = $d['live']; $f0 = $d['fc'][0] ?? null; $eve = !empty($d['eve']); $now = (new DateTime('@' . $d['now']))->setTimezone($tz);

  // header: place, date and time, Live / Offline
  $chip = $L ? (!empty($L['est']) ? [dc_tl('Estimated'), '#94a3b8'] : ($L['fresh'] ? [dc_tl('Live'), '#34d399'] : [dc_tl('Offline'), '#fbbf24'])) : null; $lw = $chip ? $tw(24, 700, $chip[0]) + 62 : 0;
  $ic('map-pin', 40, 34, 34);
  [$pn, $pp] = $fit($d['place'], 38, 28, 800, $W - 84 - 40 - $lw - 24); $tx($pp, 800, 84, 66, $pn, $fg);
  $tx(24, 500, 86, 104, dc_when($now), $mut);
  if ($chip) { $rr($W - 40 - $lw, 32, $lw, 52, 26, ...$chipC); imagefilledellipse($im, (int)(($W - 40 - $lw + 26) * $K), 58 * $K, 14 * $K, 14 * $K, $col($chip[1])); $tx(24, 700, $W - 40 - $lw + 42, 67, $chip[0], $fg); }

  // now: the big temperature (or, with no station, today's forecast high), icon, today's words, chips
  $big = $L ? dc_t($L['t'], $u) : ($f0 ? dc_t($f0['hi'], $u, 0) : '–'); $px = 170;
  while ($px > 96 && $tw($px, 300, $big) + 8 + $tw($px / 3, 300, dc_tu($u)) > 350) $px -= 6;
  $tx($px, 300, 30, 290, $big, $fg); $tx(round($px / 3), 300, 30 + $tw($px, 300, $big) + 8, 290 - $px * .6, dc_tu($u), $mut);
  if (!$L && $f0) $tx(24, 500, 30 + $tw($px, 300, $big) + 12, 286, dc_tl($eve ? 'High tomorrow' : 'High today'), $mut);   // no station: the big number is the forecast high
  $ic(dc_icon($f0['w'] ?? '', $d['night']), 420, 146, 120);
  if ($f0) { $wx = dc_wx($f0); [$s, $sp] = $fit(dc_cap($wx !== '' ? dc_tl($eve ? '{w} tomorrow' : '{w} today', ['w' => $wx]) : dc_tl($eve ? 'Tomorrow' : 'Today')), 32, 24, 700, 520); $tx($sp, 700, 40, 350, $s, $fg); }
  $chips = $L ? [['arrow-up', dc_t($L['hi'], $u) . '°'], ['arrow-down', dc_t($L['lo'], $u) . '°'], ['wind', dc_w($L['w'], $u)]]
    : ($f0 ? [['arrow-down', dc_t($f0['lo'], $u, 0) . '°'], ['umbrella', $f0['pop'] !== null ? round($f0['pop']) . '%' : '–']] : []);
  $x = 40; foreach ($chips as [$i, $v]) { $w = $tw(26, 800, $v) + 76; $rr($x, 380, $w, 58, 29, ...$chipC); $ic($i, $x + 18, 395, 28); $tx(26, 800, $x + 56, 419, $v, $fg); $x += $w + 12; }

  // right: the last 24 hours (history database), else yesterday, else nothing
  $X0 = 580; $Y0 = 126; $GW = 480; $GH = 312; $pts = array_column($d['day24'], 1);
  if (count($pts) >= 12) {
    $rr($X0, $Y0, $GW, $GH, 24, ...$tileC); $tx(24, 700, $X0 + 24, $Y0 + 42, dc_tl('Last 24 hours'), $fg);
    $cv = fn($c) => $u === 'us' ? $c * 9 / 5 + 32 : $c; $pts = array_map($cv, $pts); $ts = array_column($d['day24'], 0);
    $mn = min($pts); $mx = max($pts); $lo = $mn - max(1.5, ($mx - $mn) * .3); $hi = $mx + max(.5, ($mx - $mn) * .06);   // room under the lowest point for its label
    $gx0 = $X0 + 24; $gx1 = $X0 + $GW - 24; $gy0 = $Y0 + 92; $gy1 = $Y0 + $GH - 52; $t0 = $d['now'] - 86400;
    $P = []; foreach ($pts as $i => $v) { $P[] = ($gx0 + ($gx1 - $gx0) * max(0, min(1, ($ts[$i] - $t0) / 86400))) * $K; $P[] = ($gy1 - ($gy1 - $gy0) * ($v - $lo) / ($hi - $lo)) * $K; }
    $fz = $u === 'us' ? 32 : 0;                                        // the freezing line
    if ($lo < $fz && $hi > $fz) { $zy = $gy1 - ($gy1 - $gy0) * ($fz - $lo) / ($hi - $lo); imagesetthickness($im, 2 * $K); for ($xx = $gx0; $xx < $gx1 - 50; $xx += 14) imageline($im, (int)($xx * $K), (int)($zy * $K), (int)(($xx + 7) * $K), (int)($zy * $K), $col('#7dd3fc', .6)); $tx(24, 700, $gx1, $zy + 9, $fz . '°', $blue, 'r'); }
    imagefilledpolygon($im, array_map('intval', array_merge($P, [$P[count($P) - 2], $gy1 * $K, $P[0], $gy1 * $K])), $col('#fb923c', .18));
    imagesetthickness($im, 4 * $K); for ($i = 0; $i < count($P) - 2; $i += 2) imageline($im, (int)$P[$i], (int)$P[$i + 1], (int)$P[$i + 2], (int)$P[$i + 3], $col('#fb923c')); imagesetthickness($im, 1);
    foreach ([[array_search($mx, $pts), $mx, -16], [array_search($mn, $pts), $mn, 34]] as [$i, $v, $dy]) { $px2 = $P[2 * $i] / $K; $py = $P[2 * $i + 1] / $K;
      imagefilledellipse($im, (int)($px2 * $K), (int)($py * $K), 14 * $K, 14 * $K, $fg); $tx(24, 800, min(max($px2, $gx0 + 34), $gx1 - 34), $py + $dy, str_replace('-', '−', dc_nf($v, 1)) . '°', $fg, 'c'); }
    $tx(24, 500, $gx0, $Y0 + $GH - 18, dc_tl('24 h ago'), $mut); $tx(24, 500, $gx1, $Y0 + $GH - 18, dc_tl('Now'), $mut, 'r');
  } elseif ($y = $d['yday']) {
    $rr($X0, $Y0, $GW, $GH, 24, ...$tileC); $tx(24, 700, $X0 + 24, $Y0 + 42, dc_tl('Yesterday'), $fg);
    $rows = [['arrow-up', dc_tl('High'), dc_t($y['hi'], $u) . '°'], ['arrow-down', dc_tl('Low'), dc_t($y['lo'], $u) . '°'], ['droplet', dc_tl('Rain'), $y['rain'] === null ? '–' : ($y['rain'] < .1 ? dc_tl('None') : dc_mm($y['rain'], $u))]];
    if ($y['sun'] !== null) $rows[] = ['sunrise', dc_tl('Sunshine'), dc_hm($y['sun']) ?: dc_tl('{m} min', ['m' => 0])];
    foreach ($rows as $k => [$i, $n, $v]) { $yy = $Y0 + 96 + $k * 54; $ic($i, $X0 + 24, $yy - 26, 30); $tx(26, 500, $X0 + 66, $yy, $n, $mut); $tx(28, 800, $X0 + $GW - 24, $yy, $v, $fg, 'r'); }
  }

  // the next five days
  $n5 = array_slice($d['fc'], 0, 5); $nn = max(1, count($n5)); $tw5 = ($W - 80 - ($nn - 1) * 14) / $nn;
  foreach ($n5 as $i => $p) { $x = 40 + $i * ($tw5 + 14); $y = 462; $rr($x, $y, $tw5, 238, 22, ...$tileC); $cx = $x + $tw5 / 2;
    $tx(26, 700, $cx, $y + 42, $i ? dc_wday($p['d']) : dc_tl($eve ? 'Tomorrow' : 'Today'), $i ? $mut : $fg, 'c');
    $ic(dc_icon($p['w'], false), $cx - 33, $y + 58, 66);
    $hs = dc_t($p['hi'], $u, 0) . '°'; $ls = dc_t($p['lo'], $u, 0) . '°'; $w1 = $tw(34, 800, $hs); $w2 = $tw(28, 500, $ls); $x0 = $cx - ($w1 + 12 + $w2) / 2;
    $tx(34, 800, $x0, $y + 166, $hs, $fg); $tx(28, 500, $x0 + $w1 + 12, $y + 166, $ls, $mut);
    if (($p['cm'] ?? 0) >= .1) [$s, $nm] = [dc_cm($p['cm'], $u), 'snowflake']; elseif (($p['mm'] ?? 0) >= .1) [$s, $nm] = [dc_mm($p['mm'], $u), 'droplet']; elseif ($p['pop'] !== null) [$s, $nm] = [round($p['pop']) . '%', 'umbrella']; else continue;
    $sw = $tw(24, 700, $s) + 32; $ic($nm, $cx - $sw / 2, $y + 192, 24); $tx(24, 700, $cx - $sw / 2 + 32, $y + 213, $s, $blue); }
  if (!$n5) $tx(26, 500, $W / 2, 590, dc_tl('No forecast available right now'), $mut, 'c');

  return $fin();
}

// ---- sending a card ----
function dc_send(string $id, bool $test = false, ?array $d = null, bool $eve = false): array {
  $h = dc_hooks()[$id] ?? null; $link = dc_link($id); if (!$h || $link === '') return [false, 'This channel has no webhook link saved.'];
  dc_lang($h['lang']); $d = $d ?? dc_data(); if ($eve) $d = dc_eve($d); $png = dc_card($d, $h['units']);
  [$ok, $m] = dc_post($link, dc_text($d, $h['units'], $test), $png, dc_alt($d, $h['units']));
  if ($ok && $png === '') $m = 'Sent as text only: the server\'s PHP has no GD extension to draw the picture.';
  $gone = !$ok && str_contains($m, 'doesn\'t exist'); $day = (new DateTime('now', dc_tz()))->format('Y-m-d');
  if ($test) dc_state_put($id, ['test' => ['at' => time(), 'ok' => $ok, 'err' => $m]] + ($gone ? ['gone' => true] : ($ok ? ['gone' => false] : [])));
  elseif ($eve) dc_state_put($id, $ok ? ['eday' => $day, 'eat' => time(), 'etry' => 0, 'gone' => false] : ['etry' => time(), 'ok' => false, 'err' => $m] + ($gone ? ['gone' => true] : []));
  else dc_state_put($id, $ok ? ['day' => $day, 'at' => time(), 'ok' => true, 'err' => $m, 'try' => 0, 'gone' => false] : ['ok' => false, 'err' => $m, 'try' => time()] + ($gone ? ['gone' => true] : []));
  return [$ok, $ok ? ($m ?: 'Sent.') : $m];
}

// ---- the weekly summary (owner's plan 2026-12-17: drawn on the server like the morning card, no browser needed) ----
// The 7 finished days before the day it is sent (sent on Monday = Monday to Sunday), from CumulusMX's Dayfile, plus the 7 before that
// for the comparison. Normalised to °C, mm, km/h. null without a station / history database or with fewer than 4 days of the 7 logged.
function dc_week(?int $at = null): ?array {
  if (!STATION_LIVE || !($c = db_hist())) return null;
  $tz = dc_tz(); $now = (new DateTime('@' . ($at ?? time())))->setTimezone($tz); $now->setTime(0, 0);
  $to = (clone $now)->modify('-1 day'); $from = (clone $now)->modify('-7 days'); $pfrom = (clone $now)->modify('-14 days');
  require_once __DIR__ . '/fclog.php'; [$tu, $ru] = fc_units();
  $f = dirname(__DIR__) . '/data/realtimegauges.txt'; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; $wu = STATION_SRC === 'link' ? 'mph' : strtolower((string)($j['windunit'] ?? 'mph'));   // our own history is always mph
  $T = fn($v) => $v === null ? null : ($tu === 'F' ? ($v - 32) * 5 / 9 : $v); $R = fn($v) => $v === null ? null : ($ru === 'in' ? $v * 25.4 : $v);
  $G = fn($v) => $v === null ? null : ($wu === 'mph' ? $v * 1.609344 : ($wu === 'm/s' ? $v * 3.6 : ($wu === 'kts' || $wu === 'knots' ? $v * 1.852 : $v)));
  try {
    $db = new PDO((string)$c['dsn'], (string)$c['user'], (string)$c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    $q = $db->prepare('SELECT LogDate, MaxTemp, MinTemp, TotRainFall, HoursSun, HighWindGust FROM Dayfile WHERE LogDate BETWEEN ? AND ? ORDER BY LogDate');
    $q->execute([$pfrom->format('Y-m-d'), $to->format('Y-m-d')]); $rows = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[substr((string)$r['LogDate'], 0, 10)] = $r;
  } catch (Throwable $e) { return null; }
  $st = seo_station(); $wk = ['place' => trim($st['name'] . ($st['region'] !== '' && $st['region'] !== $st['name'] ? ', ' . $st['region'] : '')), 'short' => $st['name'], 'model' => $st['model'],
    'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'days' => [], 'prev' => [], 'url' => ''];
  foreach ([['days', $from], ['prev', $pfrom]] as [$k, $d0]) for ($i = 0; $i < 7; $i++) {
    $d = (clone $d0)->modify("+$i day")->format('Y-m-d'); $r = $rows[$d] ?? null;
    $wk[$k][] = ['d' => $d, 'hi' => $T(dc_num($r['MaxTemp'] ?? null)), 'lo' => $T(dc_num($r['MinTemp'] ?? null)), 'rain' => $R(dc_num($r['TotRainFall'] ?? null)), 'sun' => dc_num($r['HoursSun'] ?? null), 'gust' => $G(dc_num($r['HighWindGust'] ?? null))];
  }
  if (count(array_filter($wk['days'], fn($x) => $x['hi'] !== null)) < 4) return null;
  $seo = (array)(dc_read('site.json')['seo'] ?? []); $u = (string)($seo['url'] ?? '');
  if (preg_match('~^https?://[^\s<>"]+$~', $u)) $wk['url'] = rtrim($u, '/') . '/';
  return $wk;
}
function dc_week_avail(): bool { return STATION_LIVE && db_hist() !== null; }   // a station with a history database (the week may still be too short)
function dc_wsum(array $days): array {                                 // a week in numbers: warmest/coldest day, rain total + wet days, sunshine, top gust, mean temperature
  $ok = array_values(array_filter($days, fn($x) => $x['hi'] !== null && $x['lo'] !== null)); $s = ['n' => count($ok)];
  if (!$ok) return $s;
  $hi = array_column($ok, 'hi'); $lo = array_column($ok, 'lo'); $s['hi'] = $ok[array_search(max($hi), $hi)]; $s['lo'] = $ok[array_search(min($lo), $lo)];
  $s['mean'] = (array_sum($hi) + array_sum($lo)) / (2 * count($ok));
  $rn = array_filter(array_column($days, 'rain'), fn($v) => $v !== null); $s['rain'] = $rn ? array_sum($rn) : null; $s['wet'] = count(array_filter($rn, fn($v) => $v >= .25));
  $sn = array_filter(array_column($days, 'sun'), fn($v) => $v !== null); $s['sun'] = $sn ? array_sum($sn) : null;
  $g = array_filter($days, fn($x) => $x['gust'] !== null); if ($g) { $gv = array_column($g = array_values($g), 'gust'); $s['gust'] = $g[array_search(max($gv), $gv)]; }
  return $s;
}
function dc_wrange(array $wk): string {                               // "8–14 Dec", or "29 Dec – 4 Jan" across months
  $a = new DateTime($wk['from']); $b = new DateTime($wk['to']);
  $v = ['a' => $a->format('j'), 'b' => $b->format('j'), 'M' => dc_tl(DC_MN[(int)$a->format('n') - 1]), 'N' => dc_tl(DC_MN[(int)$b->format('n') - 1]), 'm' => $a->format('n'), 'n' => $b->format('n')];
  return dc_tl($a->format('m') === $b->format('m') ? '{a}–{b} {M}' : '{a} {M} – {b} {N}', $v);
}
function dc_wday(string $d): string { return dc_dn(new DateTime($d)); }
function dc_week_text(array $wk, string $u, bool $test = false): string {
  $s = dc_wsum($wk['days']); $p = dc_wsum($wk['prev']); $j = fn(array $a) => array_reduce($a, fn($c, $x) => $c === null ? $x : dc_tl('{a} {b}', ['a' => $c, 'b' => $x]));
  $l = ['**' . dc_tl('Your week in {p}, {r}.', ['p' => $wk['short'], 'r' => dc_wrange($wk)]) . '**'];
  $a = [dc_tl('Warmest {v}° on {d}, coldest {w}° on {e}.', ['v' => dc_t($s['hi']['hi'], $u), 'd' => dc_wday($s['hi']['d']), 'w' => dc_t($s['lo']['lo'], $u), 'e' => dc_wday($s['lo']['d'])])];
  if ($s['rain'] !== null) $a[] = $s['rain'] < .25 ? dc_tl('A dry week.') : dc_tl($s['wet'] === 1 ? 'Rain {v} on 1 day.' : 'Rain {v} on {n} days.', ['v' => dc_mm($s['rain'], $u), 'n' => $s['wet']]);
  if ($s['sun'] !== null) $a[] = dc_tl('Sunshine {v}.', ['v' => dc_hm($s['sun']) ?: dc_tl('{m} min', ['m' => 0])]);
  if (isset($s['gust'])) $a[] = dc_tl('Strongest gust {v} on {d}.', ['v' => dc_w($s['gust']['gust'], $u), 'd' => dc_wday($s['gust']['d'])]);
  $l[] = $j($a);
  if ($p['n'] >= 4) {                                                // the week before, in words (temperature differences: no unit offset)
    $dt = ($s['mean'] - $p['mean']) * ($u === 'us' ? 1.8 : 1); $c = [];
    $c[] = abs($dt) < .5 ? dc_tl('about as warm') : dc_tl($dt > 0 ? '{v}° warmer on average' : '{v}° colder on average', ['v' => dc_nf(abs($dt), 1)]);
    if ($s['rain'] !== null && $p['rain'] !== null) $c[] = abs($s['rain'] - $p['rain']) < 1 ? dc_tl('about the same rain') : dc_tl($s['rain'] > $p['rain'] ? 'wetter ({v} then)' : 'drier ({v} then)', ['v' => dc_mm($p['rain'], $u)]);
    if ($s['sun'] !== null && $p['sun'] !== null) $c[] = abs($s['sun'] - $p['sun']) < 1 ? dc_tl('about as sunny') : dc_tl($s['sun'] > $p['sun'] ? 'sunnier' : 'less sunny');
    $l[] = dc_tl('Compared with the week before: {list}.', ['list' => implode(dc_tl(', '), $c)]);
  }
  $src = array_filter([dc_tl('Station: {s}', ['s' => $wk['model'] !== '' ? $wk['model'] . ' (CumulusMX)' : 'CumulusMX']), $wk['url'] !== '' ? '<' . $wk['url'] . '>' : '']);
  $l[] = '-# ' . implode(' · ', $src);
  if ($test) $l[] = '-# ' . dc_tl('A test, sent from the weather page\'s admin area.');
  return dc_dots(implode("\n", $l));
}
function dc_week_alt(array $wk, string $u): string {
  $p = [];
  foreach ($wk['days'] as $x) $p[] = dc_wday($x['d']) . ' ' . ($x['hi'] === null ? dc_tl('no data') : dc_t($x['hi'], $u) . '°/' . dc_t($x['lo'], $u) . '°' . ($x['rain'] !== null && $x['rain'] >= .25 ? ', ' . dc_mm($x['rain'], $u) : ''));
  return mb_substr(dc_dots(dc_tl('Weekly summary for {p}, {r}, with a chart of each day\'s high and low.', ['p' => $wk['place'], 'r' => dc_wrange($wk)]) . ' ' . implode('; ', $p) . '.'), 0, 1000);
}
// The weekly picture: header, four tiles (warmest, coldest, rain, sunshine or strongest gust), then each day's low→high bar on one scale.
function dc_week_card(array $wk, string $u): string {
  $x = dc_nofont(seo_station()['name'], fn() => dc_week_card($wk, $u)); if ($x !== null) return $x;
  $g = dc_gd(); if (!$g) return ''; extract($g);
  $s = dc_wsum($wk['days']); $p = dc_wsum($wk['prev']); $cv = fn($c) => $u === 'us' ? $c * 9 / 5 + 32 : $c;
  // header
  $lw = $tw(24, 700, dc_tl('Weekly')) + 48; $ic('map-pin', 40, 34, 34);
  [$pn, $pp] = $fit($wk['place'], 38, 28, 800, $W - 84 - 40 - $lw - 24); $tx($pp, 800, 84, 66, $pn, $fg);
  $tx(24, 500, 86, 104, dc_tl('Week of {r}', ['r' => dc_wrange($wk)]), $mut);
  $rr($W - 40 - $lw, 32, $lw, 52, 26, ...$chipC); $tx(24, 700, $W - 40 - $lw / 2, 67, dc_tl('Weekly'), $fg, 'c');
  // four tiles
  $wet = $s['rain'] === null ? '–' : ($s['rain'] < .25 ? dc_tl('Dry') : dc_mm($s['rain'], $u));
  $tiles = [['arrow-up', dc_tl('Warmest'), dc_t($s['hi']['hi'], $u) . '°', dc_wday($s['hi']['d'])], ['arrow-down', dc_tl('Coldest'), dc_t($s['lo']['lo'], $u) . '°', dc_wday($s['lo']['d'])],
    ['droplet', dc_tl('Rain'), $wet, $s['rain'] === null || $s['rain'] < .25 ? dc_tl('No rain') : dc_tl($s['wet'] === 1 ? 'on 1 day' : 'on {n} days', ['n' => $s['wet']])]];
  if ($s['sun'] !== null) { $d = $p['n'] >= 4 && $p['sun'] !== null ? $s['sun'] - $p['sun'] : null;
    $tiles[] = ['sun', dc_tl('Sunshine'), dc_tl('{h} h', ['h' => round($s['sun'])]), $d === null ? '' : (abs($d) < 1 ? dc_tl('Same as last week') : dc_tl('{v} vs last week', ['v' => ($d > 0 ? '+' : '−') . dc_tl('{h} h', ['h' => round(abs($d))])]))]; }
  elseif (isset($s['gust'])) $tiles[] = ['wind', dc_tl('Strongest gust'), dc_w($s['gust']['gust'], $u), dc_wday($s['gust']['d'])];
  $n = count($tiles); $tw4 = ($W - 80 - ($n - 1) * 14) / $n;
  foreach ($tiles as $i => [$icn, $lab, $val, $sub]) { $x = 40 + $i * ($tw4 + 14); $rr($x, 126, $tw4, 160, 22, ...$tileC);
    $ic($icn, $x + 22, 146, 28); $tx(24, 500, $x + 60, 169, $lab, $mut);
    [$vs, $vp] = $fit($val, 44, 30, 800, $tw4 - 44); $tx($vp, 800, $x + 22, 232, $vs, $fg);
    if ($sub !== '') { [$ss, $sp] = $fit($sub, 24, 24, 500, $tw4 - 44); $tx($sp, 500, $x + 22, 268, $ss, $mut); } }
  // the chart: one column a day
  $X0 = 40; $Y0 = 306; $GW = $W - 80; $GH = 394; $rr($X0, $Y0, $GW, $GH, 24, ...$tileC);
  $ok = array_filter($wk['days'], fn($x) => $x['hi'] !== null && $x['lo'] !== null);
  $mx = $cv(max(array_column($ok, 'hi'))); $mn = $cv(min(array_column($ok, 'lo'))); $sp = max($mx - $mn, $u === 'us' ? 9 : 5);
  $hi = $mx + $sp * .02; $lo = $mn - $sp * .02; $by0 = $Y0 + 112; $by1 = $Y0 + $GH - 116;         // bars between; labels above and below them
  $yy = fn($v) => $by1 - ($by1 - $by0) * ($v - $lo) / ($hi - $lo); $cw = $GW / 7;
  $fz = $u === 'us' ? 32 : 0; $gaps = [];                            // the freezing line leaves gaps where it would cross a day's labels
  foreach ($wk['days'] as $i => $x) if ($x['hi'] !== null && $x['lo'] !== null) { $cx = $X0 + $cw * ($i + .5); $t = $yy($cv($x['hi'])); $b = max($yy($cv($x['lo'])), $t + 12); $gaps[] = [$cx - 34, $cx + 34, $t - 36, $t - 4]; $gaps[] = [$cx - 34, $cx + 34, $b + 10, $b + 40]; }
  if ($lo < $fz && $hi > $fz) { $zy = $yy($fz); imagesetthickness($im, 2 * $K);
    for ($xx = $X0 + 24; $xx < $X0 + $GW - 64; $xx += 14) { foreach ($gaps as [$a, $b2, $c, $e]) if ($xx + 7 > $a && $xx < $b2 && $zy > $c && $zy < $e) continue 2;
      imageline($im, (int)($xx * $K), (int)($zy * $K), (int)(($xx + 7) * $K), (int)($zy * $K), $col('#7dd3fc', .6)); }
    imagesetthickness($im, 1); $tx(24, 700, $X0 + $GW - 20, $zy + 9, $fz . '°', $blue, 'r'); }
  foreach ($wk['days'] as $i => $x) { $cx = $X0 + $cw * ($i + .5);
    $tx(24, 700, $cx, $Y0 + 46, dc_wday($x['d']), $fg, 'c'); $tx(24, 500, $cx, $Y0 + 76, (new DateTime($x['d']))->format('j'), $mut, 'c');
    if ($x['hi'] === null || $x['lo'] === null) { $tx(24, 500, $cx, ($by0 + $by1) / 2 + 8, dc_tl('No data'), $mut, 'c'); $tx(24, 700, $cx, $Y0 + $GH - 22, '–', $mut, 'c'); continue; }
    $t = $yy($cv($x['hi'])); $b = max($yy($cv($x['lo'])), $t + 12); $bw = 36;
    $rr($cx - $bw / 2, $t, $bw, $b - $t, $bw / 2, $x['d'] === $s['hi']['d'] ? '#fb923c' : ($x['d'] === $s['lo']['d'] ? '#60a5fa' : '#94a3b8'), 1);
    $tx(26, 800, $cx, $t - 12, dc_t($x['hi'], $u, 0) . '°', $fg, 'c'); $tx(24, 500, $cx, $b + 32, dc_t($x['lo'], $u, 0) . '°', $mut, 'c');
    $r = $x['rain']; $rs = $r === null ? '–' : ($r < .25 ? '–' : ($u === 'us' ? dc_nf($r / 25.4, 2) : dc_nf($r, $r >= 10 ? 0 : 1)));
    $tx(24, 700, $cx, $Y0 + $GH - 22, $rs, $r !== null && $r >= .25 ? $blue : $mut, 'c'); }
  $tx(24, 500, $X0 + 20, $Y0 + $GH - 54, dc_tl('Rain ({u})', ['u' => $u === 'us' ? 'in' : 'mm']), $mut);
  return $fin();
}
function dc_send_week(string $id, bool $test = false, ?array $wk = null): array {
  $h = dc_hooks()[$id] ?? null; $link = dc_link($id); if (!$h || $link === '') return [false, 'This channel has no webhook link saved.'];
  dc_lang($h['lang']); $wk = $wk ?? dc_week(); $day = (new DateTime('now', dc_tz()))->format('Y-m-d');
  if (!$wk) { $m = 'No weekly summary: the history database has fewer than 4 of last week\'s days, or can\'t be reached.'; if (!$test) dc_state_put($id, ['wday' => $day, 'werr' => $m]); return [false, $m]; }
  $png = dc_week_card($wk, $h['units']);
  [$ok, $m] = dc_post($link, dc_week_text($wk, $h['units'], $test), $png, dc_week_alt($wk, $h['units']));
  $gone = !$ok && str_contains($m, 'doesn\'t exist');
  if (!$test) dc_state_put($id, $ok ? ['wday' => $day, 'wat' => time(), 'wtry' => 0, 'werr' => '', 'gone' => false] : ['wtry' => time(), 'werr' => $m] + ($gone ? ['gone' => true] : []));
  return [$ok, $ok ? ($m ?: 'Sent.') : $m];
}

// ---- warnings ----
// Where the station's warnings come from: JMA for a station in Japan (station settings jma_feed + jma_area), else Xweather's official
// alerts (needs a key; Xweather carries some 50 countries and answers "no alerts" the same for the others).
// 'nws' = a station in the USA or a US territory: the National Weather Service itself (2026-12-18), no key needed
// 'ma' = Europe without an Xweather key: MeteoAlarm (no switching between the two here: their warnings have different numbers, so everything would be posted twice)
function dc_warn_src(): string { require_once __DIR__ . '/health.php'; require_once __DIR__ . '/nws.php'; require_once __DIR__ . '/meteoalarm.php'; return JMA_FEED !== '' && JMA_AREA !== '' ? 'jma' : (nws_cc(seo_station()['cc']) ? 'nws' : (secrets_xw_set() ? 'xw' : (ma_cc(seo_station()['cc']) && !task_slow() ? 'ma' : ''))); }
// Europe without an Xweather key on a host that runs the task too rarely: MeteoAlarm's terms allow warnings at most 10 minutes behind, so none are sent
function dc_ma_slow(): bool { return task_slow() && dc_warn_src() === '' && ma_cc(seo_station()['cc']); }
function dc_warnings(): ?array {
  $src = dc_warn_src(); if ($src === 'jma') { require_once __DIR__ . '/jmawarn.php'; return jma_warn_now(); }
  if ($src === '') return null;
  if ($src === 'ma') {
    $j = ma_alerts(STATION_LAT, STATION_LON, seo_station()['cc'], true); if (!$j['ok'] || time() - $j['at'] > 600) return null;   // nothing certain: the messages stay as they are
    $out = []; foreach ($j['items'] as $a) $out[$a['id']] = ['lv' => $a['lv'], 'name' => '', 'jp' => '', 'note' => '', 'until' => $a['ends'], 'now' => $a['now'], 'ma' => $a];   // name and text in each channel's language: dc_wname(), dc_warn_embeds()
    return $out;
  }
  if ($src === 'nws') {
    $j = nws_alerts(STATION_LAT, STATION_LON, true); $fresh = $j && time() - (int)$j['at'] <= 600;   // a short gap: go on with the last answer
    if (!$fresh && !secrets_xw_set()) return null;                                                  // nothing certain: the messages stay as they are
    if ($fresh) {
      $out = [];
      foreach ($j['items'] as $a) { $end = strtotime((string)$a['ends']) ?: 0; if ($end && $end < time()) continue;
        $out[$a['id']] = ['lv' => $a['lv'], 'name' => $a['name'], 'jp' => '', 'note' => mb_substr($a['urg'] !== '' && $a['todo'] !== '' ? $a['todo'] : $a['body'], 0, 600), 'until' => $end, 'now' => $a['now']]; }
      return $out;
    }                                                                                                // else Xweather below, as the backup
  }
  // the station's Xweather alerts: same request, saved copy and shape as xweather.php?a=alerts (10 minutes; 1 access)
  require_once __DIR__ . '/cache.php'; require_once __DIR__ . '/xwreduce.php';
  $root = dirname(__DIR__); $cfg = secrets_apply('xweather', is_file("$root/xweather_config.php") ? (array)(require "$root/xweather_config.php") : []);
  $place = xw_place($cfg); $base = rtrim($cfg['base'] ?? 'https://data.api.xweather.com', '/');
  $url = "$base/alerts/$place?limit=10&client_id=" . rawurlencode((string)$cfg['client_id']) . '&client_secret=' . rawurlencode((string)$cfg['client_secret']);
  $got = cache_remember("xw:alerts:$place", 'xweather', function () use ($url) {
    $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]));
    $cost = cache_note_xweather($http_response_header ?? []); $j = is_string($res) ? json_decode($res, true) : null;
    if (!is_array($j)) return null; [$arr, $ttl] = xw_reduce('alerts', $j); return [json_encode($arr), $ttl, $cost];
  }, ['home' => true, 'failBody' => '{"ok":false,"reason":"unavailable"}']);
  $j = $got ? json_decode((string)$got['body'], true) : null; if (empty($j['ok'])) return null;
  $sev = ['EX' => 4, 'SV' => 3, 'W' => 3]; $out = []; $tz = dc_tz();
  foreach ((array)($j['items'] ?? []) as $a) {
    $n = (string)($a['name'] ?? 'Weather alert'); if ($n === strtoupper($n)) $n = ucfirst(strtolower($n));   // "MODERATE WIND" → "Moderate wind", like the page
    $k = (string)($a['type'] ?? '') . '|' . $n; $exp = strtotime((string)($a['expires'] ?? '')) ?: 0;
    $out[$k] = ['lv' => !empty($a['emergency']) ? 5 : ($sev[$a['sev'] ?? ''] ?? 2), 'name' => $n, 'jp' => (string)($a['local']['name'] ?? ''), 'note' => mb_substr((string)($a['body'] ?? ''), 0, 600), 'until' => $exp];
  }
  return $out;
}
const DC_LV = [2 => ['Advisory', 0xFACC15], 3 => ['Warning', 0xEF4444], 4 => ['Dangerous warning', 0xA855F7], 5 => ['Emergency warning', 0xF0ABFC]];
function dc_wname(array $w): string {
  if (isset($w['ma'])) { $k = 'wt|' . $w['ma']['t']; $t = dc_tl($k); return dc_tl(MA_NAME[$w['lv']], ['t' => $t === $k ? $w['ma']['t'] : $t]); }
  return dc_lang() === 'ja' && $w['jp'] !== '' ? $w['jp'] : dc_tl($w['name']);   // like the page's wName(): Japanese names on a Japanese page
}
function dc_warn_embeds(array $cur, string $src): array {
  uasort($cur, fn($a, $b) => $b['lv'] <=> $a['lv']); $e = [];
  foreach (array_slice($cur, 0, 10, true) as $w) { $nm = dc_wname($w);
    if (isset($w['ma'])) {                                           // the service's own title and text, unchanged; a very long one ends with the link (Discord allows 6,000 letters a message)
      $m = ma_pick($w['ma'], dc_lang()); $max = intdiv(4200, min(10, count($cur))); $x = trim($m['body'] . "\n" . $m['todo']); if (mb_strlen($x) > $max) $x = mb_substr($x, 0, $max) . '… https://www.meteoalarm.org';
      $e[] = ['title' => mb_substr($nm, 0, 250), 'color' => [2 => 0xFACC15, 3 => 0xFB923C, 4 => 0xEF4444][$w['lv']] ?? 0xFACC15, 'url' => 'https://www.meteoalarm.org/',
        'description' => trim(($m['own'] !== '' ? '**' . $m['own'] . "**\n" : '') . $x . ($m['begins'] > time() ? "\n" . dc_tl('From {a} until {b}', ['a' => "<t:{$m['begins']}:f>", 'b' => "<t:{$m['ends']}:f>"]) : ($m['ends'] ? "\n" . dc_tl('Until {t}', ['t' => "<t:{$m['ends']}:f>"]) : '')) . ($m['sent'] ? dc_tl(' · issued {t}', ['t' => "<t:{$m['sent']}:f>"]) : '')),
        'footer' => ['text' => dc_tl('Source: {s} via MeteoAlarm', ['s' => $m['by'] ?: 'EUMETNET'])]];
      continue;
    }
    $e[] = ['title' => mb_substr($nm, 0, 250), 'color' => DC_LV[$w['lv']][1] ?? 0xFACC15,
      'description' => mb_substr(trim(dc_tl($w['note']) . ($w['until'] ? "\n" . dc_tl('Until {t}', ['t' => "<t:{$w['until']}:f>"]) : '')), 0, 1000) ?: null,
      'footer' => ['text' => dc_tl(DC_LV[$w['lv']][0] ?? 'Alert') . ($w['jp'] !== '' && $w['jp'] !== $nm ? ' · ' . $w['jp'] : '') . ' · ' . dc_tl($src === 'jma' ? 'Japan Meteorological Agency' : ($src === 'nws' ? 'US National Weather Service' : ($src === 'ma' ? 'MeteoAlarm' : 'Official alert via Xweather')))]]; }
  if ($src === 'ma' && $e) $e[count($e) - 1]['footer']['text'] .= "\n" . dc_tl(MA_DELAY);   // their terms
  foreach ($e as &$x) if ($x['description'] === null) unset($x['description']);
  return $e;
}
// One channel, one minute. $cur = dc_warnings() (null = feed unreadable: nothing changes).
function dc_warn_step(string $id, array $h, array $s, ?array $cur, string $place, int $min, bool $v): void {
  if ($cur === null) return; dc_lang($h['lang']);
  if (!$h['adv']) $cur = array_filter($cur, fn($w) => $w['lv'] >= 3);
  $w = (array)($s['warn'] ?? []); $prev = (array)($w['set'] ?? []); $link = dc_link($id); if ($link === '') return;
  $new = array_filter($cur, fn($x, $k) => !isset($prev[$k]) || $x['lv'] > $prev[$k], ARRAY_FILTER_USE_BOTH);
  $set = array_map(fn($x) => $x['lv'], $cur); $unt = array_map(fn($x) => (int)($x['until'] ?? 0), $cur); $src = dc_warn_src();
  if ($new) {
    $top = max(array_column($new, 'lv'));
    $pass = $top >= 5 || array_filter($new, fn($x) => !empty($x['now']));   // emergencies, and US warnings that mean "act now" (a tornado at 3 am), never wait
    if (dc_quiet($h, $min) && !$pass) return;                      // waits for the end of the quiet hours (still in force → posted then)
    $sent = array_values(array_filter((array)($s['sent'] ?? []), fn($t) => $t > time() - 3600));
    if (count($sent) >= DC_PER_HOUR && !$pass) return;              // too many alert messages this hour: tried again next minute
    $ping = $h['role'] !== '' && $top >= 3;
    $nm = array_values(array_map('dc_wname', $new)); $upd = dc_tl('This message is updated when a warning ends.');
    $txt = ($top >= 3 ? '⚠️' : 'ℹ️') . ' ' . (count($nm) > 1 ? dc_tl('**New for {p}:** {names}', ['p' => $place, 'names' => implode(dc_tl(', '), $nm)]) : dc_tl('**{name}** for {p}', ['name' => $nm[0], 'p' => $place])) . ($ping ? ' <@&' . $h['role'] . '>' : '');
    $txt .= "\n-# " . (count($cur) > count($new) ? dc_tl('{a} {b}', ['a' => dc_tl('All {n} in force are listed below.', ['n' => count($cur)]), 'b' => $upd]) : $upd);
    [$ok, $mid] = dc_json('POST', $link, ['content' => $txt, 'embeds' => dc_warn_embeds($cur, $src), 'allowed_mentions' => ['parse' => [], 'roles' => $ping ? [$h['role']] : []]]);
    if ($v) echo "discord: {$h['name']}: warning message " . ($ok ? 'posted' : $mid) . "\n";
    if (!$ok) { dc_state_put($id, ['err' => $mid] + (str_contains($mid, 'doesn\'t exist') ? ['gone' => true] : [])); return; }
    if (!empty($w['id'])) dc_json('PATCH', "$link/messages/{$w['id']}", ['content' => '-# ' . dc_tl('Replaced by a newer warnings message below.'), 'embeds' => [], 'allowed_mentions' => ['parse' => []]]);   // never leave an old list standing
    $sent[] = time(); dc_state_put($id, ['sent' => $sent, 'warn' => ['id' => $mid, 'set' => $set, 'unt' => $unt, 'names' => array_map('dc_wname', $cur), 'at' => time()]]);
    return;
  }
  if (array_keys($prev) == array_keys($set) && (!in_array($src, ['nws', 'ma'], true) || ($w['unt'] ?? $unt) == $unt)) return;   // nothing ended, no new end time (the NWS extends warnings under the same number) (a weaker level of the same warning is not news)
  $gone = array_diff_key((array)($w['names'] ?? []), $cur); $mid = (string)($w['id'] ?? '');
  if ($mid !== '') {
    $tv = ['p' => $place, 't' => '<t:' . time() . ':t>', 'names' => implode(dc_tl(', '), $gone)];
    $p = $cur ? ['content' => '⚠️ ' . dc_tl($gone ? '**In force for {p}** ({names} ended {t})' : '**In force for {p}** (updated {t})', $tv), 'embeds' => dc_warn_embeds($cur, $src)]
      : ['content' => '✅ ' . dc_tl($h['adv'] ? '**All clear for {p}.** No warnings or advisories in force since {t}.' : '**All clear for {p}.** No warnings in force since {t}.', $tv) . ($gone ? "\n-# " . dc_tl('Ended: {list}', ['list' => $tv['names']]) : ''), 'embeds' => []];
    [$ok, $m] = dc_json('PATCH', "$link/messages/$mid", $p + ['allowed_mentions' => ['parse' => []]]);
    if ($v) echo "discord: {$h['name']}: warning message " . ($ok ? 'edited' : $m) . "\n";
  }
  dc_state_put($id, ['warn' => ['id' => $cur ? $mid : '', 'set' => $set, 'unt' => $unt, 'names' => array_map('dc_wname', $cur), 'at' => time()]]);
}

// ---- lightning ----
// The lightning log (pws_cache.lightning_strike, filled by the every-minute task while thunder is possible; needs the cache database
// and an Xweather key). null = no log here, so the option can't be offered.
function dc_lt_avail(): bool {
  if (!STATION_LIVE || !secrets_xw_set() || !db_cfg('cache')) return false;
  require_once __DIR__ . '/cache.php'; $db = cache_db(); if (!$db) return false;
  try { $db->query('SELECT 1 FROM lightning_strike LIMIT 1'); return true; } catch (Throwable $e) { return false; }
}
function dc_lt_now(): ?array {
  if (!dc_lt_avail()) return null; $db = cache_db(); $t = time();
  try {
    $q = $db->prepare('SELECT ts, km, bearing FROM lightning_strike WHERE ts >= ? AND km <= ? ORDER BY ts DESC LIMIT 1'); $q->execute([$t - 3600, DC_LT_KM]); $last = $q->fetch(PDO::FETCH_ASSOC) ?: null;
    $q = $db->prepare('SELECT COUNT(*) n, MIN(km) k FROM lightning_strike WHERE ts >= ? AND km <= ?'); $q->execute([$t - 900, DC_LT_KM]); $r15 = $q->fetch(PDO::FETCH_ASSOC);
    $q = $db->prepare('SELECT ts, km, bearing FROM lightning_strike WHERE ts >= ? AND km <= ? ORDER BY km, ts DESC LIMIT 1'); $q->execute([$t - 900, DC_LT_KM]); $near = $q->fetch(PDO::FETCH_ASSOC) ?: null;
    return ['last' => $last ? (int)$last['ts'] : 0, 'n15' => (int)$r15['n'], 'near' => $near];
  } catch (Throwable $e) { return null; }
}
function dc_lt_since(int $from): array {                            // [strikes within DC_LT_KM since $from, the closest {km, bearing}]
  require_once __DIR__ . '/cache.php'; $db = cache_db(); if (!$db) return [0, null];
  try {
    $q = $db->prepare('SELECT COUNT(*) FROM lightning_strike WHERE ts >= ? AND km <= ?'); $q->execute([$from, DC_LT_KM]); $n = (int)$q->fetchColumn();
    $q = $db->prepare('SELECT km, bearing FROM lightning_strike WHERE ts >= ? AND km <= ? ORDER BY km LIMIT 1'); $q->execute([$from, DC_LT_KM]);
    return [$n, $q->fetch(PDO::FETCH_ASSOC) ?: null];
  } catch (Throwable $e) { return [0, null]; }
}
function dc_dist(?float $km, string $u): string { return $km === null ? '–' : ($u === 'metric' ? round($km) . ' km' : round($km / 1.609344) . ' mi'); }
function dc_dir8($b): string { return $b === null || $b === '' ? '' : ' ' . ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'][intdiv(((int)$b + 22) % 360, 45)]; }
function dc_lt_payload(array $h, string $place, ?array $now, array $since, int $start, bool $done, int $end = 0): array {
  $R = dc_dist(DC_LT_KM, $h['units']); [$n, $cl] = $since; $closest = $cl ? dc_dist((float)$cl['km'], $h['units']) . dc_dir8($cl['bearing']) : '';
  if ($done) {
    $b = dc_tl('From {t}: {n}', ['t' => "<t:$start:t>", 'n' => $n === 1 ? dc_tl('1 strike') : dc_tl('{n} strikes', ['n' => dc_nf($n)])]);
    if ($closest !== '') $b = dc_tl('{a}, the closest {c}', ['a' => $b, 'c' => $closest]);
    return ['content' => '✅ ' . dc_tl('**Lightning has passed {p}.**', ['p' => $place]), 'embeds' => [['color' => 0x34D399,
      'description' => dc_tl('No strikes within {r} since {t}.', ['r' => $R, 't' => "<t:$end:t>"]) . "\n" . dc_tl('{s}.', ['s' => $b])]], 'allowed_mentions' => ['parse' => []]];
  }
  $nr = $now['near'] ?? null;
  $lines = [$nr ? dc_tl('Closest in the last 15 minutes: **{c}**, {t}', ['c' => dc_dist((float)$nr['km'], $h['units']) . dc_dir8($nr['bearing']), 't' => '<t:' . (int)$nr['ts'] . ':R>'])
      : dc_tl('No strike in the last 15 minutes; the last one {t}', ['t' => '<t:' . (int)($now['last'] ?? $start) . ':R>']),
    dc_tl('Strikes within {r}: {a} in the last 15 minutes, {b} since {t}', ['r' => $R, 'a' => (int)($now['n15'] ?? 0), 'b' => dc_nf($n), 't' => "<t:$start:t>"])];
  return ['content' => '⚡ ' . dc_tl('**Lightning near {p}**', ['p' => $place]), 'embeds' => [['color' => 0xFBBF24, 'description' => implode("\n", $lines),
    'footer' => ['text' => dc_tl('This message updates itself until the storm has passed · lightning data: Xweather')]]], 'allowed_mentions' => ['parse' => []]];
}
function dc_lt_step(string $id, array $h, array $s, ?array $now, string $place, int $min, bool $v): void {
  if ($now === null) return; $link = dc_link($id); if ($link === '') return; dc_lang($h['lang']);
  require_once __DIR__ . '/health.php'; $ev = task_every();          // a host that runs the task every 15 min sees only some of the strikes: wait longer before saying it's over
  $e = (array)($s['lt'] ?? []); $t = time(); $active = !empty($e['id']) && empty($e['done']);
  if (!$active) {
    if (!$now['last'] || $now['last'] < $t - max(600, min(1800, $ev + 60)) || $now['last'] <= (int)($e['end'] ?? 0)) return;   // no fresh strike, or still the storm that was called over
    if (dc_quiet($h, $min)) return;
    $sent = array_values(array_filter((array)($s['sent'] ?? []), fn($x) => $x > $t - 3600)); if (count($sent) >= DC_PER_HOUR) return;
    $start = $t - 900; $since = dc_lt_since($start);
    [$ok, $mid] = dc_json('POST', $link, dc_lt_payload($h, $place, $now, $since, $start, false));
    if ($v) echo "discord: {$h['name']}: lightning message " . ($ok ? 'posted' : $mid) . "\n";
    if (!$ok) { dc_state_put($id, ['err' => $mid] + (str_contains($mid, 'doesn\'t exist') ? ['gone' => true] : [])); return; }
    $sent[] = $t; dc_state_put($id, ['sent' => $sent, 'lt' => ['id' => $mid, 'start' => $start, 'upd' => $t, 'sig' => '', 'done' => false, 'end' => 0]]);
    return;
  }
  $start = (int)$e['start']; $since = dc_lt_since($start);
  if (!$now['last'] || $now['last'] < $t - max(1800, min(3300, 3 * $ev))) {   // 30 minutes (or 3 runs, at most 55 min: dc_lt_now() looks back an hour) without a strike nearby: all clear
    $end = $now['last'] ?: $t; [$ok, $m] = dc_json('PATCH', "$link/messages/{$e['id']}", dc_lt_payload($h, $place, $now, $since, $start, true, $end));
    if ($v) echo "discord: {$h['name']}: lightning all clear " . ($ok ? 'edited' : $m) . "\n";
    dc_state_put($id, ['lt' => ['done' => true, 'end' => $end] + $e]); return;
  }
  $sig = $since[0] . '|' . ($now['near']['ts'] ?? '') . '|' . $now['n15'];
  if ($sig === ($e['sig'] ?? '') || $t - (int)($e['upd'] ?? 0) < 120) return;
  [$ok, $m] = dc_json('PATCH', "$link/messages/{$e['id']}", dc_lt_payload($h, $place, $now, $since, $start, false));
  if ($v) echo "discord: {$h['name']}: lightning message " . ($ok ? 'updated' : $m) . "\n";
  if (!$ok && str_contains($m, 'deleted')) { dc_state_put($id, ['lt' => ['done' => true, 'end' => $t] + $e]); return; }   // someone deleted it: start afresh with the next storm
  dc_state_put($id, ['lt' => ['upd' => $t, 'sig' => $sig] + $e]);
}

// ---- samples for the admin page: what a warning and a lightning message look like (marked as tests, nobody pinged) ----
function dc_samples(string $id): array {
  $h = dc_hooks()[$id] ?? null; $link = dc_link($id); if (!$h || $link === '') return [false, 'This channel has no webhook link saved.'];
  dc_lang($h['lang']); require_once __DIR__ . '/jmawarn.php';
  $place = seo_station()['name']; $t = time(); $src = dc_warn_src() ?: 'xw'; $j = JMA_WT['06'];   // Heavy Snow Warning, with its explanation from the page
  $w = ['x' => ['lv' => 3, 'name' => $j[1], 'jp' => $src === 'jma' ? $j[2] : '', 'note' => $j[3], 'until' => 0]];
  [$ok, $m] = dc_json('POST', $link, ['content' => dc_tl('**Test, not a real warning.**') . "\n⚠️ " . dc_tl('**{name}** for {p}', ['name' => dc_wname($w['x']), 'p' => $place]) . "\n-# " . dc_tl('This message is updated when a warning ends.'),
    'embeds' => dc_warn_embeds($w, $src), 'allowed_mentions' => ['parse' => []]]);
  if (!$ok) return [false, $m];
  $p = dc_lt_payload($h, $place, ['last' => $t - 120, 'n15' => 12, 'near' => ['ts' => $t - 120, 'km' => 8, 'bearing' => 300]], [37, ['km' => 3, 'bearing' => 280]], $t - 1500, false);
  $p['content'] = dc_tl('**Test, not real lightning.**') . "\n" . $p['content'];
  [$ok, $m] = dc_json('POST', $link, $p);
  dc_state_put($id, ['test' => ['at' => $t, 'ok' => $ok, 'err' => $ok ? 'samples' : $m]]);
  return [$ok, $ok ? 'Sent a sample warning and a sample lightning message.' : $m];
}

// ---- site problems for the owner (2026-12-24, release 1.4.0) ----
// The troubleshooting checks (lib/health.php health_run, the first thing the every-minute task does) write each change to
// admin_data/health.jsonl: live data stopped / back, history database, an outside service not answering / again, console contact,
// battery. A channel with 'prob' gets those lines as they happen: one message per run of the task (all new lines together), at most
// DC_PROB_HOUR messages an hour (more lines wait and go together), silent in the channel's quiet hours (Discord's "silent message": it
// arrives without a notification sound). In English, like the admin area. What can't be reported this way: the task itself stopping,
// and Discord or the internet connection being down. State: 'pt' = time of the newest line sent (set to now when the box is ticked,
// so old lines are never sent), 'psent' = times of the messages in the last hour, 'pat' = the last one.
const DC_PROB_HOUR = 6;
const DC_PROB_LINES = 12;                                            // lines in one message (Discord allows 2,000 characters)
function dc_prob_events(): array { require_once __DIR__ . '/health.php'; return array_reverse(health_read()); }   // oldest first
function dc_prob_text(array $ev, string $place, int $more, bool $test = false): string {
  $l = []; foreach ($ev as $e) $l[] = ($e['k'] === 'down' ? '🔴 ' : '🟢 ') . '<t:' . (int)$e['t'] . ':t> ' . str_replace(['@', '<', '>'], ["@\u{200B}", '‹', '›'], (string)$e['what']);   // never a mention or a tag
  return ($test ? "**Test, not a real problem.**\n" : '') . '**' . ($ev && !array_filter($ev, fn($e) => $e['k'] === 'down') ? 'Fixed' : 'Problem') . " on the $place weather site**\n" . implode("\n", $l)
    . ($more ? "\n…and $more more: see Recent activity on the admin area's Status page." : '') . "\n-# From the site's every-minute troubleshooting checks. Settings: admin area → Discord.";
}
function dc_prob_step(string $id, array $h, array $s, array $ev, string $place, int $min, bool $v): void {
  if (!isset($s['pt'])) { dc_state_put($id, ['pt' => time()]); return; }   // just ticked: start from now
  $pt = (int)$s['pt']; $new = array_values(array_filter($ev, fn($e) => (int)$e['t'] > $pt)); if (!$new) return;
  $sent = array_values(array_filter((array)($s['psent'] ?? []), fn($t) => $t > time() - 3600)); if (count($sent) >= DC_PROB_HOUR) return;   // waits; sent together later
  $link = dc_link($id); if ($link === '') return;
  $show = array_slice($new, -DC_PROB_LINES); $more = count($new) - count($show);
  [$ok, $m] = dc_json('POST', $link, ['content' => dc_prob_text($show, $place, $more), 'allowed_mentions' => ['parse' => []]] + (dc_quiet($h, $min) ? ['flags' => 4096] : []));   // 4096 = silent
  if ($v) echo "discord: {$h['name']}: problem report " . ($ok ? 'posted (' . count($new) . ' line' . (count($new) > 1 ? 's' : '') . ')' : $m) . "\n";
  if (!$ok) { dc_state_put($id, ['err' => $m] + (str_contains($m, 'doesn\'t exist') ? ['gone' => true] : [])); return; }
  $sent[] = time(); dc_state_put($id, ['pt' => max(array_map(fn($e) => (int)$e['t'], $new)), 'psent' => $sent, 'pat' => time()]);
}
function dc_prob_test(string $id): array {                          // a sample for the admin page (marked as a test)
  $link = dc_link($id); if ($link === '') return [false, 'This channel has no webhook link saved.']; $t = time(); $tz = dc_tz();
  return dc_json('POST', $link, ['content' => dc_prob_text([['t' => $t - 600, 'k' => 'down', 'what' => 'Live data stopped: the last update from CumulusMX was at ' . (new DateTime('@' . ($t - 900)))->setTimezone($tz)->format('H:i') . '.'],
    ['t' => $t, 'k' => 'up', 'what' => 'Live data is back: updates were missing for about 15 min.']], seo_station()['name'], 0, true), 'allowed_mentions' => ['parse' => []]]);
}

// ---- every minute ----
function dc_run(bool $v = false): void {
  $hooks = array_filter(dc_hooks(), fn($h) => $h['on']); if (!$hooks) { if ($v) echo "discord: no channels switched on\n"; return; }
  $now = new DateTime('now', dc_tz()); $today = $now->format('Y-m-d'); $min = (int)$now->format('G') * 60 + (int)$now->format('i'); $st = dc_state();
  $d = null; $W = false; $LT = false; $WK = false; $EV = false; $place = seo_station()['name']; $did = false;
  foreach ($hooks as $id => $h) {
    $s = (array)($st[$id] ?? []); if (!empty($s['gone'])) continue;
    [$am, $pm, $wn, $lt, $wkw] = dc_wants($h);
    foreach ([[$am, 'day', 'try', $h['time'], false], [$pm, 'eday', 'etry', $h['eve'], true]] as [$want, $dk, $tk, $hm, $eve]) {
      $at = dc_min($hm);
      if (!$want || ($s[$dk] ?? '') === $today || $min < $at || $min > $at + 120 || time() - (int)($s[$tk] ?? 0) < 600) continue;
      $d = $d ?? dc_data();                                            // one look at the data for every channel this minute
      [$ok, $m] = dc_send($id, false, $d, $eve); $did = true; if ($v) echo "discord: {$h['name']}: " . ($eve ? 'evening' : 'morning') . ' card ' . ($ok ? 'sent' : $m) . "\n";
      $s = (array)(dc_state()[$id] ?? []);
    }
    if ($wkw && dc_week_avail() && (int)$now->format('N') === $h['wkday'] && ($s['wday'] ?? '') !== $today && $min >= ($at = dc_min($h['wkt'])) && $min <= $at + 120 && time() - (int)($s['wtry'] ?? 0) >= 600) {
      if ($WK === false) $WK = dc_week();                              // the week's numbers once for every channel
      [$ok, $m] = dc_send_week($id, false, $WK); $did = true; if ($v) echo "discord: {$h['name']}: weekly summary " . ($ok ? 'sent' : $m) . "\n";
      $s = (array)(dc_state()[$id] ?? []);
    }
    if ($wn) { if ($W === false) $W = dc_warnings(); dc_warn_step($id, $h, $s, $W, $place, $min, $v); $s = (array)(dc_state()[$id] ?? []); }
    if ($lt) { if ($LT === false) $LT = dc_lt_now(); dc_lt_step($id, $h, $s, $LT, $place, $min, $v); $s = (array)(dc_state()[$id] ?? []); }
    if ($h['prob']) { if ($EV === false) $EV = dc_prob_events(); dc_prob_step($id, $h, $s, $EV, $place, $min, $v); }
  }
  if ($v && !$did) echo 'discord: no card due' . ($W === false ? '' : ($W === null ? '; warnings: feed not readable' : '; warnings in force: ' . count($W))) . ($LT === false ? '' : ($LT === null ? '; no lightning log' : '; last strike within ' . DC_LT_KM . ' km: ' . ($LT['last'] ? date('H:i', $LT['last']) : 'none in the last hour'))) . "\n";
}
