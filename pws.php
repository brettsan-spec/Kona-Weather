<?php
require_once __DIR__ . '/lib/station.php';   // User-Agent name (station_config.php)
// Nearest personal weather station for a visitor's place (Windy Stations API, "Open" stations only), for the Now card.
//   pws.php?lat=&lon=&tz=Area/City   ->  {"ok":true, "at":ms, "tempF", "dewF", "hum", "hiF", "loF", "hilo":bool, "trend":°F per hour|null,
//                                         "station":{"id","name","op","opUrl","km","url"}}   or {"ok":false,"reason":...}
// Windy's permission (email 2026-12-02): current readings + the day's high/low from the station's own observations; fetched when a visitor
// opens a place and shared through a 10-minute cache; only shown on this site; cached data must be removable when an operator asks
// (windy_config.php 'exclude' + tools/windy_purge.php); station list cached separately (tools/build_windy.php, daily); no bulk history.
// Owner's rules (2026-12-02): within 5 km, at most 150 m higher or lower than the place, newest reading at most 30 minutes old.
// A site without its own station (admin Station page, 2026-12-16) uses this for its home page too. Only there, when Windy has nothing: the nearest
// station Xweather reports (key needed, 1 access, kept 10 min; within 15 km and 150 m in height, reading at most 60 min old) -> "src":"xw", no high/low or trend.
// The API key stays here on the server (windy_config.php, gitignored, blocked by .htaccess).
header('Content-Type: application/json');
header('Cache-Control: public, max-age=120');
$out = function ($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; };

const PWS_KM = 5, PWS_DZ = 150, PWS_FRESH = 1800, PWS_TTL = 600, PWS_XW_KM = 15, PWS_XW_FRESH = 3600;
$lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
$tz = (string)($_GET['tz'] ?? '');
if ($lat === false || $lon === false || $lat === null || $lon === null || abs($lat) > 90 || abs($lon) > 180) $out(['ok' => false, 'reason' => 'bad request'], 400);
if (!in_array($tz, DateTimeZone::listIdentifiers(), true)) $out(['ok' => false, 'reason' => 'bad request'], 400);

require_once __DIR__ . '/lib/cache.php'; require_once __DIR__ . '/lib/secrets.php';
$la = sprintf('%.2f', round($lat, 2)); $lo = sprintf('%.2f', round($lon, 2));   // ~1 km: neighbours share one answer
$home = place_is_home((float)$lat, (float)$lon); $opt = $home ? ['home' => true] : ['ipLimit' => true];
// Height of the place (Open-Meteo elevation, free, kept 30 days): a station on a hill or in a valley can read very differently
function pws_elev(string $la, string $lo): ?float {
  $el = cache_remember("om:elev:$la,$lo", 'openmeteo', function () use ($la, $lo) {
    $r = @file_get_contents("https://api.open-meteo.com/v1/elevation?latitude=$la&longitude=$lo", false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
    $j = is_string($r) ? json_decode($r, true) : null;
    return isset($j['elevation'][0]) ? [json_encode(['e' => (float)$j['elevation'][0]]), 30 * 86400] : null;
  });
  return $el ? (json_decode($el['body'], true)['e'] ?? null) : null;
}
// The nearest station in Xweather's observations (airport, road, mesonet or personal), or null
function pws_xw(string $la, string $lo): ?array {
  if (!secrets_xw_set()) return null;
  $got = cache_remember("xw:obs:$la,$lo", 'xweather', function () use ($la, $lo) {
    $f = __DIR__ . '/xweather_config.php'; $c = secrets_apply('xweather', is_file($f) ? (array)(require $f) : []);
    $r = @file_get_contents('https://data.api.xweather.com/observations/closest?p=' . rawurlencode("$la,$lo") . '&radius=' . PWS_XW_KM . 'km&limit=10&filter=allstations'
      . '&client_id=' . urlencode($c['client_id']) . '&client_secret=' . urlencode($c['client_secret']), false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]));
    $cost = cache_note_xweather($http_response_header ?? []); $j = is_string($r) ? json_decode($r, true) : null;
    if (!is_array($j)) return null;
    $elev = pws_elev($la, $lo); $R = (array)($j['response'] ?? []); if (isset($R['ob'])) $R = [$R];
    foreach ($R as $s) {                                                                // nearest first
      $o = $s['ob'] ?? []; $ts = (int)($o['timestamp'] ?? 0); $T = $o['tempF'] ?? null; $h = $o['humidity'] ?? null; $e = $s['profile']['elevM'] ?? null;
      if (!is_numeric($T) || !is_numeric($h) || $h <= 0 || $h > 100 || $T < -130 || $T > 140 || time() - $ts > PWS_XW_FRESH) continue;
      if ($elev !== null && (!is_numeric($e) || abs($e - $elev) > PWS_DZ)) continue;
      return [json_encode(['ok' => true, 'src' => 'xw', 'at' => $ts * 1000, 'tempF' => round((float)$T, 1), 'dewF' => is_numeric($o['dewpointF'] ?? null) ? round((float)$o['dewpointF'], 1) : null, 'hum' => (int)round($h),
        'hiF' => null, 'loF' => null, 'hilo' => false, 'trend' => null,
        'station' => ['id' => (string)($s['id'] ?? ''), 'name' => trim(mb_convert_case(mb_substr((string)($s['place']['name'] ?? ''), 0, 60), MB_CASE_TITLE, 'UTF-8') . ' (' . preg_replace('/^(MID|PWS)_/', '', (string)($s['id'] ?? '')) . ')'),
                      'km' => round((float)($s['relativeTo']['distanceKM'] ?? 0), 1)]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PWS_TTL, $cost];
    }
    return ['{"ok":false}', 1800, $cost];                                               // nobody near enough: ask again in half an hour
  }, ['home' => true, 'failBody' => '{"ok":false}']);
  $a = $got ? json_decode($got['body'], true) : null;
  return !empty($a['ok']) && time() - intdiv($a['at'], 1000) <= PWS_XW_FRESH + PWS_TTL ? $a : null;
}
// Nothing from Windy: for the owner's own place try Xweather, else say why
$none = function (string $why, int $code = 200) use ($out, $home, $la, $lo) { $x = $home ? pws_xw($la, $lo) : null; $out($x ?? ['ok' => false, 'reason' => $why], $x ? 200 : $code); };

define('WINDY_API', 1);
$cfgFile = __DIR__ . '/windy_config.php';
$cfg = secrets_apply('windy', is_file($cfgFile) ? (array)(require $cfgFile) : []);   // a key set in the admin area wins over the file
$key = (string)($cfg['api_key'] ?? '');
if ($key === '' || strpos($key, 'PASTE') !== false) $none('not set up');
$skip = array_flip(array_map('strval', $cfg['exclude'] ?? []));   // operators who asked to be removed: never shown, even from an older list
$listFile = __DIR__ . '/windy_data/stations.json';
if (!is_file($listFile)) $none('no station list');   // made by the every-minute task (lib/lists.php), a minute or two after the key is set

$day = (new DateTime('now', new DateTimeZone($tz)))->format('Y-m-d');
$got = cache_remember("windy:near:$la,$lo:$day", 'windy', function () use ($la, $lo, $tz, $day, $key, $skip, $listFile, $opt) {
  $km = function ($a, $b, $c, $d) { $r = M_PI / 180; $x = sin(($c - $a) * $r / 2) ** 2 + cos($a * $r) * cos($c * $r) * sin(($d - $b) * $r / 2) ** 2; return 12742 * asin(sqrt(min(1, $x))); };
  $L = json_decode((string)file_get_contents($listFile), true)['s'] ?? [];
  $near = [];
  foreach ($L as $s) {
    if (abs($s[1] - $la) > .06 || abs($s[2] - $lo) > .06 / max(.1, cos($la * M_PI / 180)) || isset($skip[$s[0]])) continue;   // quick box first
    $d = $km((float)$la, (float)$lo, $s[1], $s[2]); if ($d <= PWS_KM) $near[] = [$d, $s];
  }
  if (!$near) return [json_encode(['ok' => false, 'reason' => 'none nearby']), PWS_TTL];
  usort($near, fn($a, $b) => $a[0] <=> $b[0]);
  $elev = pws_elev($la, $lo);
  $from = (new DateTime($day . ' 00:00:00', new DateTimeZone($tz)))->getTimestamp();   // local midnight of the place (fromTs is in SECONDS)
  $tried = 0;
  foreach ($near as [$d, $s]) {
    if ($elev !== null && ($s[3] === null || abs($s[3] - $elev) > PWS_DZ)) continue;
    if (++$tried > 3) break;                                                               // at most 3 stations per place and 10 minutes
    $obs = cache_remember("windy:obs:{$s[0]}:$day", 'windy', function () use ($s, $from, $key) {   // one station's readings since midnight, shared by every place near it
      $ctx = stream_context_create(['http' => ['timeout' => 10, 'ignore_errors' => true, 'header' => "windy-api-key: $key\r\n" . PWS_UA]]);
      $r = @file_get_contents('https://stations.windy.com/api/v2/opendata/station/' . rawurlencode($s[0]) . "/observation?fromTs=$from", false, $ctx);
      $j = is_string($r) ? json_decode($r, true) : null;
      if (!isset($j['data']['ts'])) return null;
      $D = $j['data']; $keep = [];
      foreach (['ts', 'temp', 'dew_point', 'rh'] as $k) $keep[$k] = $D[$k] ?? [];         // only what the Now card uses is saved
      return [json_encode($keep), PWS_TTL];
    }, $opt + ['failBody' => '{}']);
    $D = $obs ? json_decode($obs['body'], true) : null;
    if (empty($D['ts'])) continue;
    $T = []; foreach ($D['ts'] as $i => $t) { $k = $D['temp'][$i] ?? null; if ($k !== null && $k > 180 && $k < 340) $T[(int)$t] = $k * 9 / 5 - 459.67; }   // Kelvin -> °F; drops impossible values
    if (!$T) continue;
    ksort($T); $tsN = array_key_last($T);
    if (time() - intdiv($tsN, 1000) > PWS_FRESH) continue;                                // newest reading more than 30 minutes old
    $iN = array_search($tsN, $D['ts']); $dk = $D['dew_point'][$iN] ?? null; $rh = $D['rh'][$iN] ?? null;
    $hour = null; foreach ($T as $t => $v) if (abs($t - ($tsN - 3600000)) <= 600000 && ($hour === null || abs($t - ($tsN - 3600000)) < abs($hour[0] - ($tsN - 3600000)))) $hour = [$t, $v];
    $first = array_key_first($T);
    $hum = $rh !== null && $rh > 0 && $rh <= 100 ? (int)round($rh) : null;
    $dew = $dk !== null && $dk > 180 && $dk < 340 ? $dk * 9 / 5 - 459.67 : null;
    if ($dew === null && $hum !== null) { $c = ($T[$tsN] - 32) * 5 / 9; $g = log($hum / 100) + 17.62 * $c / (243.12 + $c); $dew = 243.12 * $g / (17.62 - $g) * 9 / 5 + 32; }   // Magnus formula when the station sends no dew point
    return [json_encode(['ok' => true, 'at' => $tsN, 'tempF' => round($T[$tsN], 1), 'dewF' => $dew === null ? null : round($dew, 1), 'hum' => $hum,
      'hiF' => round(max($T), 1), 'loF' => round(min($T), 1), 'hilo' => intdiv($first, 1000) - $from <= 3600,   // high/low only count when the readings start within an hour of midnight
      'trend' => $hour ? round(($T[$tsN] - $hour[1]) * 3600000 / ($tsN - $hour[0]), 1) : null,
      'station' => ['id' => $s[0], 'name' => $s[4] !== '' ? $s[4] : $s[0], 'op' => $s[5], 'opUrl' => preg_match('~^https?://~i', $s[6]) ? $s[6] : '',
                    'km' => round($d, 1), 'url' => 'https://www.windy.com/station/pws-' . rawurlencode($s[0])]],
      JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PWS_TTL];
  }
  return [json_encode(['ok' => false, 'reason' => 'none usable']), PWS_TTL];
}, $opt + ['failBody' => '{"ok":false,"reason":"unavailable"}']);
if (!$got) $none('unavailable', 502);
$a = json_decode($got['body'], true);
if (empty($a['ok'])) $none((string)($a['reason'] ?? 'none usable'));
if (isset($skip[$a['station']['id']]) || time() - intdiv($a['at'], 1000) > PWS_FRESH + PWS_TTL) $none('none usable');   // removed since, or a stale saved copy
echo $got['body'];
