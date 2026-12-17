<?php
/* =============================================================================
   lib/discord.php — a weather card in Discord channels (owner's request 2026-12-17; part 1 = the morning card). Web-blocked by lib/.htaccess.
   A Discord "webhook" is a secret link that posts into one channel of one server: anyone who has it can post there, so it is kept like an
   API key, in admin_data/keys.json ('discord' => {id: link}, 0600, web-blocked) and never shown again. The rest:
     admin_data/discord.json        {v, hooks: {id: {name, time 'HH:MM' station time, units metric|us|uk, on, added}}}   (admin page)
     admin_data/discord-state.json  {id: {day, at, ok, err, try, gone, test: {at, ok, err}}}                     (task + "Send a test")
   Functions:
     dc_hooks() / dc_hooks_save()   the channels and their settings
     dc_link($id)                   the secret link of one channel ('' = none)
     dc_link_ok($u)                 is it a Discord webhook link (discord.com, discordapp.com, ptb., canary.) → normalised link or ''
     dc_probe($u)                   asks Discord about the link (GET, posts nothing) → [ok, webhook name or the reason]
     dc_data()                      what the card shows: CumulusMX's live file, the forecast (Xweather daily, the page's own saved copy;
                                    else Open-Meteo), the last 24 hours and yesterday from the history database. Every part may be missing.
     dc_card($d, $units)            the picture, PNG bytes (PHP GD with FreeType; Manrope TTF + Lucide icons as PNG in lib/discord/), or ''
     dc_text($d, $units, $test)     the message: the main facts in words too, so they read without the picture (and in notifications)
     dc_alt($d, $units)             the picture's description (Discord shows it to screen readers; ≤ 1024 characters)
     dc_send($id, $test)            one card to one channel → [ok, message]; the result goes to the state file
     dc_run($v)                     tools/every_minute.php: each switched-on channel gets the card once a day at its time (up to 2 hours late
                                    when the server was off; a failed send is tried again every 10 minutes in that window)
   English only for now: Japanese/Chinese/Korean would need a 5–10 MB font on the server.
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/secrets.php';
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
function dc_hooks(): array {
  $h = (array)(dc_read('discord.json')['hooks'] ?? []); $out = [];
  foreach ($h as $id => $x) if (is_string($id) && preg_match('/^[a-f0-9]{8}$/', $id) && is_array($x)) $out[$id] = [
    'name' => dc_clean_name((string)($x['name'] ?? '')) ?: 'Discord', 'time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($x['time'] ?? '')) ? $x['time'] : '07:00',
    'units' => isset(DC_UNITS[$x['units'] ?? '']) ? $x['units'] : 'metric', 'on' => !empty($x['on']), 'added' => (int)($x['added'] ?? 0)];
  return $out;
}
function dc_hooks_save(array $h): bool { return dc_write('discord.json', ['v' => 1, 'hooks' => $h]); }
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
function dc_http(string $method, string $url, string $type = '', string $body = ''): array {   // [status, decoded answer|null, Retry-After]
  $h = ($type !== '' ? "Content-Type: $type\r\n" : '') . PWS_UA;
  $r = @file_get_contents($url, false, stream_context_create(['http' => ['method' => $method, 'timeout' => 20, 'ignore_errors' => true, 'header' => $h, 'content' => $body]]));
  $st = (int)preg_replace('/^\S+\s+(\d+).*$/s', '$1', (string)($http_response_header[0] ?? '')); $ra = 0;
  foreach ($http_response_header ?? [] as $x) if (stripos($x, 'Retry-After:') === 0) $ra = (int)ceil((float)trim(substr($x, 12)));
  return [$r === false ? 0 : $st, is_string($r) ? json_decode($r, true) : null, $ra];
}
function dc_why(int $st, $j, int $ra): string {                     // Discord's answer in plain words (never the link: it holds the secret)
  if ($st === 0) return 'Discord could not be reached. Check the server\'s internet connection.';
  if ($st === 404 || $st === 401) return 'Discord says this webhook doesn\'t exist any more (it was deleted or reset in Discord). Make a new one and add it again.';
  if ($st === 429) return 'Discord asked to wait' . ($ra ? " $ra seconds" : '') . ' (too many messages). It will be tried again.';
  if ($st === 413) return 'Discord refused the picture as too large.';
  $m = is_array($j) ? preg_replace('/[^\w .,:\'()-]/u', '', (string)($j['message'] ?? '')) : '';
  return 'Discord refused it (answer ' . $st . ($m !== '' ? ': ' . mb_substr($m, 0, 120) : '') . ').';
}
function dc_probe(string $u): array {
  [$st, $j, $ra] = dc_http('GET', $u);
  if ($st === 200 && is_array($j) && isset($j['id'])) return [true, mb_substr(preg_replace('/[\x00-\x1F<>&"`]+/u', '', (string)($j['name'] ?? '')), 0, 60)];
  return [false, dc_why($st, $j, $ra)];
}
function dc_post(string $u, string $content, string $png, string $alt): array {   // [ok, message]
  $p = ['content' => $content, 'allowed_mentions' => ['parse' => []]];   // never pings anyone (no @everyone, no roles)
  if ($png !== '') $p['attachments'] = [['id' => 0, 'filename' => 'weather.png', 'description' => mb_substr($alt, 0, 1024)]];
  $b = '----pwsweather' . bin2hex(random_bytes(8));
  $body = "--$b\r\nContent-Disposition: form-data; name=\"payload_json\"\r\nContent-Type: application/json\r\n\r\n" . json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\r\n"
    . ($png !== '' ? "--$b\r\nContent-Disposition: form-data; name=\"files[0]\"; filename=\"weather.png\"\r\nContent-Type: image/png\r\n\r\n$png\r\n" : '') . "--$b--\r\n";
  [$st, $j, $ra] = dc_http('POST', $u . '?wait=true', "multipart/form-data; boundary=$b", $body);
  return $st >= 200 && $st < 300 ? [true, ''] : [false, dc_why($st, $j, $ra)];
}

// ---- the data ----
function dc_num($v): ?float { return $v === null || $v === '' || !is_numeric($v) ? null : (float)$v; }
function dc_data(): array {
  $root = dirname(__DIR__); $tz = dc_tz(); $now = new DateTime('now', $tz); $st = seo_station();
  $d = ['place' => trim($st['name'] . ($st['region'] !== '' && $st['region'] !== $st['name'] ? ', ' . $st['region'] : '')), 'short' => $st['name'], 'model' => $st['model'],
    'now' => $now->getTimestamp(), 'live' => null, 'fc' => [], 'fcsrc' => '', 'day24' => [], 'yday' => null, 'url' => ''];
  $sun = date_sun_info($now->getTimestamp(), STATION_LAT, STATION_LON);
  $d['night'] = is_int($sun['sunrise'] ?? null) && ($now->getTimestamp() < $sun['sunrise'] || $now->getTimestamp() > $sun['sunset']);
  // CumulusMX's live file, in the station's own units (normalised here to °C, km/h, mm)
  $f = "$root/data/realtimegauges.txt"; $j = STATION_LIVE && is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  $tc = fn($v, $u) => $v === null ? null : ($u === 'F' ? ($v - 32) * 5 / 9 : $v);
  $wk = function ($v, $u) { if ($v === null) return null; $u = strtolower($u); return $u === 'mph' ? $v * 1.609344 : ($u === 'm/s' ? $v * 3.6 : ($u === 'kts' || $u === 'knots' ? $v * 1.852 : $v)); };
  if (is_array($j) && dc_num($j['temp'] ?? null) !== null) {
    $tu = strtoupper((string)($j['tempunit'] ?? 'F')) === 'C' ? 'C' : 'F'; $wu = (string)($j['windunit'] ?? 'mph'); $ru = strtolower((string)($j['rainunit'] ?? 'in'));
    $d['live'] = ['t' => $tc(dc_num($j['temp']), $tu), 'hi' => $tc(dc_num($j['tempTH'] ?? null), $tu), 'lo' => $tc(dc_num($j['tempTL'] ?? null), $tu),
      'w' => $wk(dc_num($j['wspeed'] ?? null), $wu), 'g' => $wk(dc_num($j['wgust'] ?? null), $wu), 'rain' => ($r = dc_num($j['rfall'] ?? null)) === null ? null : ($ru === 'in' ? $r * 25.4 : $r),
      'fresh' => time() - (int)@filemtime($f) < 900, 'fc' => trim((string)($j['forecast'] ?? '')), 'tu' => $tu];
  }
  // the forecast: Xweather daily exactly as the page's tiles (same saved copy as aeris.php; refreshed only when over 3 hours old), else Open-Meteo
  $xc = secrets_apply('xweather', is_file("$root/xweather_config.php") ? (array)(require "$root/xweather_config.php") : []);
  if (secrets_xw_set()) {
    require_once __DIR__ . '/fclog.php';
    $b = fc_xw_body('day', 14, 10800, $xc); $x = $b ? json_decode($b, true) : null;
    foreach ((array)($x['response'][0]['periods'] ?? []) as $p) {
      $day = substr((string)($p['dateTimeISO'] ?? ''), 0, 10); if ($day < $now->format('Y-m-d')) continue;
      $d['fc'][] = ['d' => $day, 'hi' => dc_num($p['maxTempC'] ?? null), 'lo' => dc_num($p['minTempC'] ?? null), 'pop' => dc_num($p['pop'] ?? null),
        'mm' => dc_num($p['precipMM'] ?? null), 'cm' => dc_num($p['snowCM'] ?? null), 'w' => (string)($p['weatherPrimary'] ?? '')];
    }
    if ($d['fc']) $d['fcsrc'] = 'Xweather';
  }
  if (!$d['fc']) { $d['fc'] = dc_openmeteo(); if ($d['fc']) $d['fcsrc'] = 'Open-Meteo'; }
  // the last 24 hours and yesterday, from CumulusMX's history database (only with a station)
  if (STATION_LIVE && ($c = db_cfg('stats'))) {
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
// Open-Meteo daily (no key): when there is no Xweather key. Saved for an hour in the shared cache.
function dc_openmeteo(): array {
  require_once __DIR__ . '/cache.php';
  $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . STATION_LAT . '&longitude=' . STATION_LON . '&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,snowfall_sum,precipitation_probability_max&timezone=' . rawurlencode(STATION_TZ) . '&forecast_days=7';
  $got = cache_remember('om:discord:' . STATION_PLACE, 'openmeteo', function () use ($url) {
    $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10, 'header' => PWS_UA]]));
    return is_string($r) && strpos($r, '"daily"') !== false ? [$r, 3600] : null;
  }, ['home' => true]);
  $j = $got ? json_decode((string)$got['body'], true) : null; $dl = (array)($j['daily'] ?? []); $out = [];
  foreach ((array)($dl['time'] ?? []) as $i => $day) $out[] = ['d' => (string)$day, 'hi' => dc_num($dl['temperature_2m_max'][$i] ?? null), 'lo' => dc_num($dl['temperature_2m_min'][$i] ?? null),
    'pop' => dc_num($dl['precipitation_probability_max'][$i] ?? null), 'mm' => dc_num($dl['precipitation_sum'][$i] ?? null), 'cm' => dc_num($dl['snowfall_sum'][$i] ?? null), 'w' => dc_wmo((int)($dl['weather_code'][$i] ?? 0))];
  return $out;
}
function dc_wmo(int $c): string {                                    // WMO weather codes (Open-Meteo) in the same words Xweather uses
  return match (true) { $c === 0 => 'Sunny', $c <= 2 => 'Partly cloudy', $c === 3 => 'Cloudy', $c <= 48 => 'Fog', $c <= 55 => 'Drizzle', $c <= 57 => 'Freezing drizzle',
    $c <= 65 => 'Rain', $c <= 67 => 'Freezing rain', $c <= 77 => 'Snow', $c <= 82 => 'Rain showers', $c <= 86 => 'Snow showers', default => 'Thunderstorms' };
}

// ---- units and words ----
function dc_t(?float $c, string $u, int $dp = 1): string { if ($c === null) return '–'; $v = $u === 'us' ? $c * 9 / 5 + 32 : $c; $s = number_format($v, $dp); return str_replace('-', '−', $s === '-0' || $s === '-0.0' ? ltrim($s, '-') : $s); }
function dc_tu(string $u): string { return $u === 'us' ? '°F' : '°C'; }
function dc_w(?float $k, string $u): string { return $k === null ? '–' : ($u === 'metric' ? round($k) . ' km/h' : round($k / 1.609344) . ' mph'); }
function dc_mm(?float $mm, string $u): string { return $u === 'us' ? number_format($mm / 25.4, 2) . ' in' : number_format($mm, $mm >= 10 ? 0 : 1) . ' mm'; }
function dc_cm(?float $cm, string $u): string { return $u === 'us' ? number_format($cm / 2.54, 1) . ' in' : number_format($cm, $cm >= 10 ? 0 : 1) . ' cm'; }
function dc_word(string $w): string { $w = trim(strtolower($w)); return $w === '' ? '' : ucfirst($w); }
function dc_icon(string $w, bool $night): string {                  // the page's weather-icon.js icon() rules, in the same order
  $t = strtolower($w);
  foreach (['snow|sleet|wintry|mix' => 'cloud-snow', 'freezing|ice' => 'cloud-hail', 'thunder|storm' => 'cloud-lightning', 'hail' => 'cloud-hail', 'drizzle' => 'cloud-drizzle',
    'rain|shower|precip' => 'cloud-rain', 'fog|mist' => 'cloud-fog', 'mostly cloudy|overcast|cloudy' => 'cloud'] as $re => $n) if (preg_match("/$re/", $t)) return $n;
  if (preg_match('/partly|fair|fine/', $t)) return $night ? 'cloud-moon' : 'cloud-sun';
  return $night ? 'moon' : 'sun';
}
function dc_wet(array $p, string $u): string {                      // a day's rain or snow, in words for the message
  if (($p['cm'] ?? 0) >= .1) return dc_cm($p['cm'], $u) . ' of snow';
  if (($p['mm'] ?? 0) >= .1) return dc_mm($p['mm'], $u) . ' of rain or snow';
  return $p['pop'] !== null ? round($p['pop']) . '% chance of rain' : '';
}
function dc_hm(?float $h): string { if ($h === null) return ''; $m = (int)round($h * 60); return $m < 60 ? "$m min" : intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . ($m % 60) . ' min' : ''); }

// ---- the message and the picture's description ----
function dc_text(array $d, string $u, bool $test = false): string {
  $h = (int)(new DateTime('@' . $d['now']))->setTimezone(dc_tz())->format('G');
  $hi = $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
  $l = ["**$hi from {$d['short']}.**"]; $f = $d['fc'][0] ?? null;
  if ($f) { $w = dc_word($f['w']); $wet = dc_wet($f, $u);
    $l[0] .= ' ' . ($w !== '' ? "$w today" : 'Today') . ', high ' . dc_t($f['hi'], $u, 0) . '°, low ' . dc_t($f['lo'], $u, 0) . '°' . ($wet !== '' ? ", $wet" : '') . '.'; }
  if ($d['live'] && !$d['live']['fresh']) $l[] = 'The station hasn\'t sent a reading for a while, so the numbers may be old.';
  elseif ($d['live'] && $d['live']['fc'] !== '') $l[] = 'Station forecast: ' . mb_substr($d['live']['fc'], 0, 300);
  if ($y = $d['yday']) {
    $r = $y['rain'] === null ? '' : ($y['rain'] < .1 ? ', no rain' : ', ' . dc_mm($y['rain'], $u) . ' of rain');
    $s = $y['sun'] !== null && $y['sun'] > 0 ? ', ' . dc_hm($y['sun']) . ' of sunshine' : '';
    $l[] = 'Yesterday: high ' . dc_t($y['hi'], $u) . '°, low ' . dc_t($y['lo'], $u) . '°' . $r . $s . '.';
  }
  $src = array_filter([$d['fcsrc'] !== '' ? 'Forecast: ' . $d['fcsrc'] : '', $d['live'] ? 'Station: ' . ($d['model'] !== '' ? $d['model'] . ' (CumulusMX)' : 'CumulusMX') : '', $d['url'] !== '' ? '<' . $d['url'] . '>' : '']);
  if ($src) $l[] = '-# ' . implode(' · ', $src);
  if ($test) $l[] = '-# A test, sent from the weather page\'s admin area.';
  return implode("\n", $l);
}
function dc_alt(array $d, string $u): string {
  $tz = dc_tz(); $when = (new DateTime('@' . $d['now']))->setTimezone($tz)->format('D j M, H:i');
  $s = "Weather card for {$d['place']}, $when.";
  if ($L = $d['live']) $s .= ' Now ' . dc_t($L['t'], $u) . ' ' . dc_tu($u) . ', today so far between ' . dc_t($L['lo'], $u) . '° and ' . dc_t($L['hi'], $u) . '°, wind ' . dc_w($L['w'], $u) . '.';
  if ($d['day24']) { $v = array_column($d['day24'], 1); $s .= ' Last 24 hours between ' . dc_t(min($v), $u) . '° and ' . dc_t(max($v), $u) . '°.'; }
  $p = [];
  foreach (array_slice($d['fc'], 0, 5) as $i => $f) $p[] = ($i ? (new DateTime($f['d'], $tz))->format('D') : 'Today') . ' ' . strtolower(dc_word($f['w'])) . ' ' . dc_t($f['hi'], $u, 0) . '°/' . dc_t($f['lo'], $u, 0) . '°' . (($w = dc_wet($f, $u)) !== '' ? " ($w)" : '');
  if ($p) $s .= ' Forecast: ' . implode('; ', $p) . '.';
  return $s;
}

// ---- the picture (layout agreed with the owner 2026-12-17, "version 2"): 1100 × 740, drawn at twice the size and scaled down.
// Discord shows it about 550 px wide, so no text is under 24 px here (≈ 12 px on screen). Three layers: the card's gradient, the shapes
// (drawn without blending so overlapping corners never darken twice) and text/icons/graph on top.
function dc_card(array $d, string $u): string {
  if (!function_exists('imagettftext') || !function_exists('imagepng')) return '';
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
  $tw = function ($px, $w, $s) use ($F, $K) { $b = imagettfbbox($px * $K * .75, 0, $F($w), $s); return ($b[2] - $b[0]) / $K; };
  $tx = function ($px, $w, $x, $y, $s, $cl, $al = 'l') use (&$im, $F, $K, $tw) { if ($al !== 'l') $x -= $tw($px, $w, $s) / ($al === 'c' ? 2 : 1); imagettftext($im, $px * $K * .75, 0, (int)round($x * $K), (int)round($y * $K), $cl, $F($w), $s); };
  $fit = function ($s, $px, $min, $w, $max) use ($tw) {             // shrink to fit, then cut with an ellipsis
    while ($px > $min && $tw($px, $w, $s) > $max) $px -= 2;
    if ($tw($px, $w, $s) > $max) { while (mb_strlen($s) > 1 && $tw($px, $w, $s . '…') > $max) $s = mb_substr($s, 0, -1); $s = rtrim($s) . '…'; }
    return [$s, $px]; };
  $ic = function ($n, $x, $y, $s) use (&$im, $K, $dir) { $f = "$dir/icons/$n.png"; if (!is_file($f)) return; $p = imagecreatefrompng($f); imagecopyresampled($im, $p, (int)round($x * $K), (int)round($y * $K), 0, 0, (int)round($s * $K), (int)round($s * $K), imagesx($p), imagesy($p)); };
  $fg = $col('#f1f5f9'); $mut = $col('#c0cad8'); $blue = $col('#7dd3fc'); $chipC = ['#0b1222', .55]; $tileC = ['#ffffff', .07];
  $L = $d['live']; $f0 = $d['fc'][0] ?? null; $now = (new DateTime('@' . $d['now']))->setTimezone($tz);

  // header: place, date and time, Live / Offline
  $chip = $L ? ($L['fresh'] ? ['Live', '#34d399'] : ['Offline', '#fbbf24']) : null; $lw = $chip ? $tw(24, 700, $chip[0]) + 62 : 0;
  $ic('map-pin', 40, 34, 34);
  [$pn, $pp] = $fit($d['place'], 38, 28, 800, $W - 84 - 40 - $lw - 24); $tx($pp, 800, 84, 66, $pn, $fg);
  $tx(24, 500, 86, 104, $now->format('D j M · H:i'), $mut);
  if ($chip) { $rr($W - 40 - $lw, 32, $lw, 52, 26, ...$chipC); imagefilledellipse($im, (int)(($W - 40 - $lw + 26) * $K), 58 * $K, 14 * $K, 14 * $K, $col($chip[1])); $tx(24, 700, $W - 40 - $lw + 42, 67, $chip[0], $fg); }

  // now: the big temperature (or, with no station, today's forecast high), icon, today's words, chips
  $big = $L ? dc_t($L['t'], $u) : ($f0 ? dc_t($f0['hi'], $u, 0) : '–'); $px = 170;
  while ($px > 96 && $tw($px, 300, $big) + 8 + $tw($px / 3, 300, dc_tu($u)) > 350) $px -= 6;
  $tx($px, 300, 30, 290, $big, $fg); $tx(round($px / 3), 300, 30 + $tw($px, 300, $big) + 8, 290 - $px * .6, dc_tu($u), $mut);
  if (!$L && $f0) $tx(24, 500, 30 + $tw($px, 300, $big) + 12, 286, 'High today', $mut);   // no station: the big number is the forecast high
  $ic(dc_icon($f0['w'] ?? '', $d['night']), 420, 146, 120);
  if ($f0) { [$s, $sp] = $fit(dc_word($f0['w']) !== '' ? dc_word($f0['w']) . ' today' : 'Today', 32, 24, 700, 520); $tx($sp, 700, 40, 350, $s, $fg); }
  $chips = $L ? [['arrow-up', dc_t($L['hi'], $u) . '°'], ['arrow-down', dc_t($L['lo'], $u) . '°'], ['wind', dc_w($L['w'], $u)]]
    : ($f0 ? [['arrow-down', dc_t($f0['lo'], $u, 0) . '°'], ['umbrella', $f0['pop'] !== null ? round($f0['pop']) . '%' : '–']] : []);
  $x = 40; foreach ($chips as [$i, $v]) { $w = $tw(26, 800, $v) + 76; $rr($x, 380, $w, 58, 29, ...$chipC); $ic($i, $x + 18, 395, 28); $tx(26, 800, $x + 56, 419, $v, $fg); $x += $w + 12; }

  // right: the last 24 hours (history database), else yesterday, else nothing
  $X0 = 580; $Y0 = 126; $GW = 480; $GH = 312; $pts = array_column($d['day24'], 1);
  if (count($pts) >= 12) {
    $rr($X0, $Y0, $GW, $GH, 24, ...$tileC); $tx(24, 700, $X0 + 24, $Y0 + 42, 'Last 24 hours', $fg);
    $cv = fn($c) => $u === 'us' ? $c * 9 / 5 + 32 : $c; $pts = array_map($cv, $pts); $ts = array_column($d['day24'], 0);
    $mn = min($pts); $mx = max($pts); $lo = $mn - max(1.5, ($mx - $mn) * .3); $hi = $mx + max(.5, ($mx - $mn) * .06);   // room under the lowest point for its label
    $gx0 = $X0 + 24; $gx1 = $X0 + $GW - 24; $gy0 = $Y0 + 92; $gy1 = $Y0 + $GH - 52; $t0 = $d['now'] - 86400;
    $P = []; foreach ($pts as $i => $v) { $P[] = ($gx0 + ($gx1 - $gx0) * max(0, min(1, ($ts[$i] - $t0) / 86400))) * $K; $P[] = ($gy1 - ($gy1 - $gy0) * ($v - $lo) / ($hi - $lo)) * $K; }
    $fz = $u === 'us' ? 32 : 0;                                        // the freezing line
    if ($lo < $fz && $hi > $fz) { $zy = $gy1 - ($gy1 - $gy0) * ($fz - $lo) / ($hi - $lo); imagesetthickness($im, 2 * $K); for ($xx = $gx0; $xx < $gx1 - 50; $xx += 14) imageline($im, (int)($xx * $K), (int)($zy * $K), (int)(($xx + 7) * $K), (int)($zy * $K), $col('#7dd3fc', .6)); $tx(24, 700, $gx1, $zy + 9, $fz . '°', $blue, 'r'); }
    imagefilledpolygon($im, array_map('intval', array_merge($P, [$P[count($P) - 2], $gy1 * $K, $P[0], $gy1 * $K])), $col('#fb923c', .18));
    imagesetthickness($im, 4 * $K); for ($i = 0; $i < count($P) - 2; $i += 2) imageline($im, (int)$P[$i], (int)$P[$i + 1], (int)$P[$i + 2], (int)$P[$i + 3], $col('#fb923c')); imagesetthickness($im, 1);
    foreach ([[array_search($mx, $pts), $mx, -16], [array_search($mn, $pts), $mn, 34]] as [$i, $v, $dy]) { $px2 = $P[2 * $i] / $K; $py = $P[2 * $i + 1] / $K;
      imagefilledellipse($im, (int)($px2 * $K), (int)($py * $K), 14 * $K, 14 * $K, $fg); $tx(24, 800, min(max($px2, $gx0 + 34), $gx1 - 34), $py + $dy, str_replace('-', '−', number_format($v, 1)) . '°', $fg, 'c'); }
    $tx(24, 500, $gx0, $Y0 + $GH - 18, '24 h ago', $mut); $tx(24, 500, $gx1, $Y0 + $GH - 18, 'Now', $mut, 'r');
  } elseif ($y = $d['yday']) {
    $rr($X0, $Y0, $GW, $GH, 24, ...$tileC); $tx(24, 700, $X0 + 24, $Y0 + 42, 'Yesterday', $fg);
    $rows = [['arrow-up', 'High', dc_t($y['hi'], $u) . '°'], ['arrow-down', 'Low', dc_t($y['lo'], $u) . '°'], ['droplet', 'Rain', $y['rain'] === null ? '–' : ($y['rain'] < .1 ? 'None' : dc_mm($y['rain'], $u))]];
    if ($y['sun'] !== null) $rows[] = ['sunrise', 'Sunshine', dc_hm($y['sun']) ?: '0 min'];
    foreach ($rows as $k => [$i, $n, $v]) { $yy = $Y0 + 96 + $k * 54; $ic($i, $X0 + 24, $yy - 26, 30); $tx(26, 500, $X0 + 66, $yy, $n, $mut); $tx(28, 800, $X0 + $GW - 24, $yy, $v, $fg, 'r'); }
  }

  // the next five days
  $n5 = array_slice($d['fc'], 0, 5); $nn = max(1, count($n5)); $tw5 = ($W - 80 - ($nn - 1) * 14) / $nn;
  foreach ($n5 as $i => $p) { $x = 40 + $i * ($tw5 + 14); $y = 462; $rr($x, $y, $tw5, 238, 22, ...$tileC); $cx = $x + $tw5 / 2;
    $tx(26, 700, $cx, $y + 42, $i ? (new DateTime($p['d'], $tz))->format('D') : 'Today', $i ? $mut : $fg, 'c');
    $ic(dc_icon($p['w'], false), $cx - 33, $y + 58, 66);
    $hs = dc_t($p['hi'], $u, 0) . '°'; $ls = dc_t($p['lo'], $u, 0) . '°'; $w1 = $tw(34, 800, $hs); $w2 = $tw(28, 500, $ls); $x0 = $cx - ($w1 + 12 + $w2) / 2;
    $tx(34, 800, $x0, $y + 166, $hs, $fg); $tx(28, 500, $x0 + $w1 + 12, $y + 166, $ls, $mut);
    if (($p['cm'] ?? 0) >= .1) [$s, $nm] = [dc_cm($p['cm'], $u), 'snowflake']; elseif (($p['mm'] ?? 0) >= .1) [$s, $nm] = [dc_mm($p['mm'], $u), 'droplet']; elseif ($p['pop'] !== null) [$s, $nm] = [round($p['pop']) . '%', 'umbrella']; else continue;
    $sw = $tw(24, 700, $s) + 32; $ic($nm, $cx - $sw / 2, $y + 192, 24); $tx(24, 700, $cx - $sw / 2 + 32, $y + 213, $s, $blue); }
  if (!$n5) $tx(26, 500, $W / 2, 590, 'No forecast available right now', $mut, 'c');

  imagecopy($bg, $ov, 0, 0, 0, 0, $W * $K, $H * $K); imagecopy($bg, $im, 0, 0, 0, 0, $W * $K, $H * $K);
  $out = imagecreatetruecolor($W, $H); imagesavealpha($out, true); imagealphablending($out, false); imagecopyresampled($out, $bg, 0, 0, 0, 0, $W, $H, $W * $K, $H * $K);
  ob_start(); imagepng($out, null, 9); return (string)ob_get_clean();
}

// ---- sending ----
function dc_send(string $id, bool $test = false, ?array $d = null): array {
  $h = dc_hooks()[$id] ?? null; $link = dc_link($id); if (!$h || $link === '') return [false, 'This channel has no webhook link saved.'];
  $d = $d ?? dc_data(); $png = dc_card($d, $h['units']);
  [$ok, $m] = dc_post($link, dc_text($d, $h['units'], $test), $png, dc_alt($d, $h['units']));
  if ($ok && $png === '') $m = 'Sent as text only: the server\'s PHP has no GD extension to draw the picture.';
  $gone = !$ok && str_contains($m, 'doesn\'t exist');
  if ($test) dc_state_put($id, ['test' => ['at' => time(), 'ok' => $ok, 'err' => $ok ? $m : $m]] + ($gone ? ['gone' => true] : ($ok ? ['gone' => false] : [])));
  else dc_state_put($id, $ok ? ['day' => (new DateTime('now', dc_tz()))->format('Y-m-d'), 'at' => time(), 'ok' => true, 'err' => $m, 'try' => 0, 'gone' => false] : ['ok' => false, 'err' => $m, 'try' => time()] + ($gone ? ['gone' => true] : []));
  return [$ok, $ok ? ($m ?: 'Sent.') : $m];
}
function dc_run(bool $v = false): void {
  $hooks = array_filter(dc_hooks(), fn($h) => $h['on']); if (!$hooks) { if ($v) echo "discord: no channels switched on\n"; return; }
  $now = new DateTime('now', dc_tz()); $today = $now->format('Y-m-d'); $min = (int)$now->format('G') * 60 + (int)$now->format('i'); $st = dc_state(); $d = null;
  foreach ($hooks as $id => $h) {
    $s = (array)($st[$id] ?? []); [$hh, $mm] = array_map('intval', explode(':', $h['time'])); $at = $hh * 60 + $mm;
    if (($s['day'] ?? '') === $today || !empty($s['gone']) || $min < $at || $min > $at + 120 || time() - (int)($s['try'] ?? 0) < 600) continue;
    $d = $d ?? dc_data();                                              // one look at the data for every channel this minute
    [$ok, $m] = dc_send($id, false, $d); if ($v) echo "discord: {$h['name']}: " . ($ok ? 'sent' : $m) . "\n";
  }
  if ($v && !$d) echo "discord: nothing due\n";
}
