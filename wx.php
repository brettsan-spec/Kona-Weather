<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Weather for any place (visitor places chosen with the place picker), from Open-Meteo's free models. It answers in EXACTLY the
// shapes the page already reads for the station, so the cards work unchanged:
//   ?a=now&lat=&lon=                 like CumulusMX data/realtimegauges.txt (keys in config.js K; °F, mph, inHg, in)
//   ?a=live&lat=&lon=                like stats.php?a=live   (day24, days30, totals, records, avgYear) + "model":{since}
//   ?a=period&lat=&lon=&from=&to=    like stats.php?a=period (daily rows, monthly roll-up over 200 days)
//   ?a=rose&lat=&lon=&from=&to=      like stats.php?a=rose   (from each day's prevailing direction and mean speed)
//   ?a=day&lat=&lon=&d=YYYY-MM-DD    like stats.php?a=day: one day hour by hour (History card's day view)
//   ?a=aq | hourly | daily &lat=&lon= free stand-ins for Xweather air quality / hourly / daily forecast (see that section below)
// Values are MODEL ESTIMATES for a grid square, not a weather station. Sources:
//   recent  api.open-meteo.com forecast: current + hourly for yesterday/today, point rounded to 0.1° (~10 km), kept 10 min
//   history archive-api.open-meteo.com (ERA5 reanalysis): daily values one calendar year per request, point rounded to 0.25°
//           (ERA5's own grid), past years kept 180 days, the current year 6 h. Open-Meteo counts a year as ~26 calls, so older
//           years are filled in a few per page view (HIST_PER_VIEW) and only while the day's Open-Meteo use is under HIST_CAP:
//           records and the average year start short ("since 2025") and reach back to HIST_FROM over time.
// Input is checked strictly, every outside answer is saved in the pws_cache database (lib/cache.php), with per-visitor and
// per-service limits. SUNSHINE HOURS ARE LEFT OUT (sent as null): the models' sunshine_duration runs far too high (London
// ~2,800 h a year against ~1,500 measured), so the page hides those tiles for visitor places.
// Open-Meteo data is CC BY 4.0 (credit "Weather data by Open-Meteo.com").
header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');
const HIST_FROM = 2001, HIST_PER_VIEW = 2, HIST_CAP = 6000;
const UNITS = '&temperature_unit=fahrenheit&wind_speed_unit=mph&precipitation_unit=inch&timezone=auto';
$out = function ($arr, $code = 200) { http_response_code($code); echo json_encode($arr); exit; };
$a = $_GET['a'] ?? 'now';
if (!in_array($a, ['now', 'live', 'period', 'rose', 'aq', 'hourly', 'daily', 'day'], true)) $out(['ok' => false, 'reason' => 'bad request'], 400);
$lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
if ($lat === false || $lon === false || $lat === null || $lon === null || abs($lat) > 90 || abs($lon) > 180) $out(['ok' => false, 'reason' => 'bad request'], 400);
require __DIR__ . '/lib/cache.php';
// A site without a station shows its own home page from here: counted as the home page's requests, and at the exact position (0.01°) so the
// model's height correction fits the place. One day's history (a=day) keeps the per-visitor limit: its dates come from the request.
define('WX_HOME', place_is_home($lat, $lon)); const WX_OPT = WX_HOME ? ['home' => true] : ['ipLimit' => true];
function wx_at(float $v): string { return sprintf(WX_HOME ? '%.2f' : '%.1f', $v); }

function om_get(string $url): ?array {
  $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10, 'header' => 'User-Agent: ' . PWS_UA_NAME . " (personal weather site)\r\n"]]));
  $j = is_string($res) ? json_decode($res, true) : null;
  return is_array($j) && empty($j['error']) ? $j : null;
}
$r1 = fn($x) => $x === null ? null : round((float)$x, 1);
$r2 = fn($x) => $x === null ? null : round((float)$x, 2);
const HPA_IN = 33.8639;
const DIRS16 = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'];

// ---- recent: current conditions + hourly yesterday and today (0.1° grid) ----
function recent(float $lat, float $lon): ?array {
  $la = wx_at($lat); $lo = wx_at($lon);
  $got = cache_remember("om:recent:$la,$lo", 'openmeteo', function () use ($la, $lo) {
    $cur = 'temperature_2m,relative_humidity_2m,apparent_temperature,dew_point_2m,precipitation,weather_code,pressure_msl,wind_speed_10m,wind_direction_10m,wind_gusts_10m,shortwave_radiation,uv_index';
    $hr = 'temperature_2m,relative_humidity_2m,dew_point_2m,apparent_temperature,pressure_msl,precipitation,weather_code,wind_speed_10m,wind_direction_10m,wind_gusts_10m,shortwave_radiation,uv_index,sunshine_duration';
    $j = om_get("https://api.open-meteo.com/v1/forecast?latitude=$la&longitude=$lo&past_days=1&forecast_days=1&current=$cur&hourly=$hr" . UNITS);
    if (!$j || empty($j['current']['time']) || empty($j['hourly']['time'])) return null;
    return [json_encode(['off' => (int)($j['utc_offset_seconds'] ?? 0), 'tz' => $j['timezone'] ?? 'GMT', 'c' => $j['current'], 'h' => $j['hourly']]), 600, 3];   // 25 variables ≈ 3 calls
  }, WX_OPT);
  return $got ? json_decode($got['body'], true) : null;
}

// ---- history: one calendar year of daily values (0.25° grid). $fetch = false only reads what is already saved. ----
function year_block(int $y, float $lat, float $lon, bool $fetch): ?array {
  $la = sprintf('%.2f', round($lat * 4) / 4); $lo = sprintf('%.2f', round($lon * 4) / 4);
  $k = "om:y:$y:$la,$lo";
  if (!$fetch) { $row = cache_get($k); return $row ? json_decode($row['body'], true) : null; }
  $got = cache_remember($k, 'openmeteo', function () use ($y, $la, $lo) {
    $end = min("$y-12-31", gmdate('Y-m-d'));
    $v = 'temperature_2m_max,temperature_2m_min,temperature_2m_mean,precipitation_sum,wind_gusts_10m_max,wind_speed_10m_mean,wind_direction_10m_dominant,sunshine_duration';
    $j = om_get("https://archive-api.open-meteo.com/v1/archive?latitude=$la&longitude=$lo&start_date=$y-01-01&end_date=$end&daily=$v" . UNITS);
    $d = $j['daily'] ?? null;
    if (!$d || empty($d['time'])) return null;
    $b = ['y' => $y, 'd' => $d['time'], 'tx' => $d['temperature_2m_max'], 'tn' => $d['temperature_2m_min'], 'tm' => $d['temperature_2m_mean'],
          'p' => $d['precipitation_sum'], 'g' => $d['wind_gusts_10m_max'], 'ws' => $d['wind_speed_10m_mean'], 'wd' => $d['wind_direction_10m_dominant'],
          's' => array_map(fn($s) => $s === null ? null : round($s / 3600, 2), $d['sunshine_duration'])];
    $complete = $end === "$y-12-31" && gmdate('Y-m-d') > "$y-12-31";   // a finished year doesn't change any more
    return [json_encode($b), $complete ? 180 * 86400 : 6 * 3600, (int)ceil(count($d['time']) / 14)];
  }, WX_OPT + ['cap' => HIST_CAP]);
  return $got ? json_decode($got['body'], true) : null;
}
// Daily rows from a block, keyed by date
function block_rows(array $b): array {
  $o = [];
  foreach ($b['d'] as $i => $d) $o[$d] = ['tx' => $b['tx'][$i], 'tn' => $b['tn'][$i], 'tm' => $b['tm'][$i], 'p' => $b['p'][$i], 'g' => $b['g'][$i], 'ws' => $b['ws'][$i], 'wd' => $b['wd'][$i], 's' => $b['s'][$i]];
  return $o;
}
// Years $from..$to that are saved, fetching at most $max missing ones (newest first). Returns [rows by date, years present, fetches tried].
function gather(int $from, int $to, float $lat, float $lon, int $max): array {
  $rows = []; $have = []; $tried = 0;
  for ($y = $to; $y >= $from; $y--) {
    $b = year_block($y, $lat, $lon, false);
    if (!$b && $tried < $max) { $tried++; $b = year_block($y, $lat, $lon, true); }
    if ($b) { $rows += block_rows($b); $have[] = $y; }
  }
  ksort($rows);
  return [$rows, $have, $tried];
}

// ---- helpers for the "now" reading ----
// Hourly rows of the recent block with Unix time, local date, and only up to the current time
function hours(array $R): array {
  $h = $R['h']; $now = strtotime($R['c']['time'] . 'Z') - $R['off']; $o = [];
  foreach ($h['time'] as $i => $t) {
    $ts = strtotime($t . 'Z') - $R['off'];
    if ($ts > $now) break;
    $row = ['ts' => $ts, 'date' => substr($t, 0, 10), 'hm' => substr($t, 11, 5)];
    foreach ($h as $k => $v) if ($k !== 'time') $row[$k] = $v[$i];
    $o[] = $row;
  }
  return $o;
}
function wmo_text(?int $c): string {
  if ($c === null) return '';
  $m = [0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast', 45 => 'Fog', 48 => 'Freezing fog', 51 => 'Light drizzle', 53 => 'Drizzle',
        55 => 'Heavy drizzle', 56 => 'Light freezing drizzle', 57 => 'Freezing drizzle', 61 => 'Light rain', 63 => 'Rain', 65 => 'Heavy rain',
        66 => 'Light freezing rain', 67 => 'Freezing rain', 71 => 'Light snow', 73 => 'Snow', 75 => 'Heavy snow', 77 => 'Snow grains',
        80 => 'Light rain showers', 81 => 'Rain showers', 82 => 'Heavy rain showers', 85 => 'Snow showers', 86 => 'Heavy snow showers',
        95 => 'Thunderstorm', 96 => 'Thunderstorm with hail', 99 => 'Thunderstorm with heavy hail'];
  return $m[$c] ?? '';
}
// Clear-sky sunshine (W/m²) for the moment, Haurwitz model: stands in for CumulusMX's "CurrentSolarMax" (the sky logic compares against it)
function clear_sky(float $lat, float $lon, int $ts): float {
  $r = M_PI / 180; $n = (int)gmdate('z', $ts) + 1; $g = 2 * M_PI / 365 * ($n - 1 + ((int)gmdate('G', $ts) - 12) / 24);
  $dec = 0.006918 - 0.399912 * cos($g) + 0.070257 * sin($g) - 0.006758 * cos(2 * $g) + 0.000907 * sin(2 * $g) - 0.002697 * cos(3 * $g) + 0.00148 * sin(3 * $g);
  $eot = 229.18 * (0.000075 + 0.001868 * cos($g) - 0.032077 * sin($g) - 0.014615 * cos(2 * $g) - 0.040849 * sin(2 * $g));
  $min = (int)gmdate('G', $ts) * 60 + (int)gmdate('i', $ts) + $eot + 4 * $lon;
  $ha = ($min / 4 - 180) * $r;
  $cz = sin($lat * $r) * sin($dec) + cos($lat * $r) * cos($dec) * cos($ha);
  return $cz > 0.01 ? 1098 * $cz * exp(-0.057 / $cz) : 0.0;
}
// Speed-weighted average direction (like a station's "dominant direction")
function dom_dir(array $dirs, array $speeds): ?int {
  $x = 0; $y = 0;
  foreach ($dirs as $i => $d) { if ($d === null) continue; $s = (float)($speeds[$i] ?? 0); $x += $s * sin(deg2rad($d)); $y += $s * cos(deg2rad($d)); }
  return $x == 0 && $y == 0 ? null : (int)round(fmod(rad2deg(atan2($x, $y)) + 360, 360));
}
// Compass sector 0-15 (N, NNE, ...) for a direction in degrees
function dir16(float $deg): int { return (int)floor(fmod($deg + 11.25 + 360, 360) / 22.5) % 16; }

// ============ a=aq / hourly / daily: free Open-Meteo stand-ins for a visitor place (0.1° grid) ============
// aq     : same shape as xweather.php?a=aq (US AQI scale, Xweather's category names and colours) + dust, for the outlook chip and the
//          hero's haze/dust looks; replaces Xweather's air quality for visitor places (5 accesses per call there, free here). 1 h.
// hourly : same as extdata.php?a=hourly (Open-Meteo's own JSON), the hourly fallback when Xweather can't answer. 30 min.
// daily  : Xweather-shaped ({success, response:[{periods:[…]}]}) 14-day forecast (not 16: over 14 days Open-Meteo counts an extra call), used when the Xweather visitor share is used up. 1 h.
if (in_array($a, ['aq', 'hourly', 'daily'], true)) {
  $la = wx_at($lat); $lo = wx_at($lon);
  $got = cache_remember("om:$a:$la,$lo", 'openmeteo', function () use ($a, $la, $lo) {
    if ($a === 'aq') {
      $j = om_get("https://air-quality-api.open-meteo.com/v1/air-quality?latitude=$la&longitude=$lo&timezone=auto&current=us_aqi,us_aqi_pm2_5,us_aqi_pm10,us_aqi_ozone,us_aqi_nitrogen_dioxide,pm2_5,pm10,ozone,dust");
      $c = $j['current'] ?? null;
      if (!$c || !isset($c['us_aqi'])) return [json_encode(['ok' => false, 'reason' => 'no data']), 900, 1];
      $v = (int)round($c['us_aqi']);
      [$cat, $col] = $v <= 50 ? ['good', '00E400'] : ($v <= 100 ? ['moderate', 'FFFF00'] : ($v <= 150 ? ['usg', 'FF7E00'] : ($v <= 200 ? ['unhealthy', 'FF0000'] : ($v <= 300 ? ['very unhealthy', '8F3F97'] : ['hazardous', '7E0023']))));
      $sub = ['pm2.5' => $c['us_aqi_pm2_5'] ?? 0, 'pm10' => $c['us_aqi_pm10'] ?? 0, 'o3' => $c['us_aqi_ozone'] ?? 0, 'no2' => $c['us_aqi_nitrogen_dioxide'] ?? 0];
      arsort($sub);
      return [json_encode(['ok' => true, 'at' => $c['time'] ?? null, 'aqi' => $v, 'category' => $cat, 'color' => $col, 'dominant' => (string)array_key_first($sub),
        'pm25' => $c['pm2_5'] ?? null, 'pm10' => $c['pm10'] ?? null, 'o3' => isset($c['ozone']) ? round($c['ozone'] / 1.96, 1) : null,   // µg/m³ → ppb
        'dust' => $c['dust'] ?? null, 'src' => 'Open-Meteo']), 3600, 1];
    }
    if ($a === 'hourly') {
      $j = om_get("https://api.open-meteo.com/v1/forecast?latitude=$la&longitude=$lo&forecast_days=4&hourly=temperature_2m,precipitation_probability,precipitation,weather_code,wind_speed_10m,wind_gusts_10m,wind_direction_10m" . UNITS);
      return $j && !empty($j['hourly']['time']) ? [json_encode($j), 1800, 1] : null;
    }
    $j = om_get("https://api.open-meteo.com/v1/forecast?latitude=$la&longitude=$lo&forecast_days=14&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max,precipitation_sum,snowfall_sum" . UNITS);
    $d = $j['daily'] ?? null;
    if (!$d || empty($d['time'])) return null;
    $off = (int)($j['utc_offset_seconds'] ?? 0); $tz = sprintf('%s%02d:%02d', $off < 0 ? '-' : '+', intdiv(abs($off), 3600), intdiv(abs($off) % 3600, 60));
    $p = [];
    foreach ($d['time'] as $i => $t) $p[] = ['dateTimeISO' => $t . 'T07:00:00' . $tz, 'pop' => $d['precipitation_probability_max'][$i], 'weatherPrimary' => wmo_text($d['weather_code'][$i]),
      'maxTempF' => $d['temperature_2m_max'][$i], 'minTempF' => $d['temperature_2m_min'][$i], 'precipIN' => $d['precipitation_sum'][$i], 'snowIN' => $d['snowfall_sum'][$i]];
    return [json_encode(['success' => true, 'source' => 'Open-Meteo', 'response' => [['periods' => $p]]]), 3600, 1];
  }, WX_OPT);
  if (!$got) $out($a === 'daily' ? ['success' => false] : ['ok' => false, 'reason' => 'unavailable'], 502);
  echo $got['body']; exit;
}

$R = recent($lat, $lon);
if (!$R) $out(['ok' => false, 'reason' => 'unavailable'], 502);
$H = hours($R); $c = $R['c'];
$today = substr($c['time'], 0, 10); $nowTs = strtotime($c['time'] . 'Z') - $R['off'];
$T = array_values(array_filter($H, fn($r) => $r['date'] === $today));   // today's hours so far
$col = fn($rows, $k) => array_map(fn($r) => $r[$k], $rows);
$maxAt = function ($rows, $k) { $best = null; foreach ($rows as $r) if ($r[$k] !== null && ($best === null || $r[$k] > $best[$k])) $best = $r; return $best; };
$nz = fn($a) => array_values(array_filter($a, fn($v) => $v !== null));

// ============ a=now: a CumulusMX-style reading ============
// ---- one day hour by hour (History card's day view, 2026-12-06): 4 hourly variables for one day = 1 Open-Meteo call. Days in the last
// 60 days come from the forecast API (the ERA5 archive lags ~5 days), older ones from the archive at 0.25°; a finished day is kept 180 days.
if ($a === 'day') {
  $d = $_GET['d'] ?? ''; $dt = is_string($d) ? DateTime::createFromFormat('!Y-m-d', $d) : false;
  if (!$dt || $dt->format('Y-m-d') !== $d || $d < '1990-01-01' || $d > gmdate('Y-m-d', time() + 86400)) $out(['error' => 'bad date'], 400);
  $la = sprintf('%.2f', round($lat * 4) / 4); $lo = sprintf('%.2f', round($lon * 4) / 4);
  $recentDay = $d >= gmdate('Y-m-d', time() - 60 * 86400);
  $got = cache_remember("om:day:$d:$la,$lo", 'openmeteo', function () use ($d, $la, $lo, $recentDay) {
    $v = 'temperature_2m,precipitation,wind_speed_10m,wind_gusts_10m';
    $j = om_get(($recentDay ? 'https://api.open-meteo.com/v1/forecast' : 'https://archive-api.open-meteo.com/v1/archive') . "?latitude=$la&longitude=$lo&start_date=$d&end_date=$d&hourly=$v" . UNITS);
    $h = $j['hourly'] ?? null; if (!$h || empty($h['time'])) return null;
    $rows = []; $rain = 0;
    foreach ($h['time'] as $i => $t) {
      if ($h['temperature_2m'][$i] === null) continue;
      if ($i > 0) $rain += (float)($h['precipitation'][$i] ?? 0);   // Open-Meteo's value at hh:00 is the hour BEFORE it, so 00:00 belongs to the previous day
      $rows[] = ['t' => str_replace('T', ' ', $t) . ':00', 'Temp' => round($h['temperature_2m'][$i], 1), 'Windspeed' => round((float)$h['wind_speed_10m'][$i], 1),
                 'Windgust' => round((float)$h['wind_gusts_10m'][$i], 1), 'Rain' => round($rain, 2), 'Sun' => null];
    }
    $done = $d < gmdate('Y-m-d', time() - 2 * 86400);
    return [json_encode(['d' => $d, 'rows' => $rows, 'hourly' => true]), $done ? 180 * 86400 : 3600, 1];
  }, ['ipLimit' => true]);
  if (!$got) $out(['error' => 'unavailable'], 502);
  echo $got['body']; exit;
}

if ($a === 'now') {
  $back = function ($k, $h) use ($H, $nowTs) { foreach (array_reverse($H) as $r) if ($r['ts'] <= $nowTs - $h * 3600 + 900) return $r[$k]; return null; };
  $t3 = $back('temperature_2m', 3); $p3 = $back('pressure_msl', 3);
  $temps = $nz(array_merge($col($T, 'temperature_2m'), [$c['temperature_2m']]));
  $press = $nz(array_merge($col($T, 'pressure_msl'), [$c['pressure_msl']]));
  $g = $maxAt($T, 'wind_gusts_10m'); $rp = $maxAt($T, 'precipitation'); $uv = $nz($col($T, 'uv_index')); $sol = $nz($col($T, 'shortwave_radiation'));
  $rain = null; foreach (array_reverse($H) as $r) if (($r['precipitation'] ?? 0) >= 0.01) { $rain = $r['date'] . ' ' . $r['hm']; break; }
  $last24 = array_filter($H, fn($r) => $r['ts'] > $nowTs - 86400);
  $rose = array_fill(0, 16, 0.0);
  foreach ($last24 as $r) if ($r['wind_direction_10m'] !== null) $rose[dir16($r['wind_direction_10m'])] += (float)$r['wind_speed_10m'];
  $dom = dom_dir($col($T, 'wind_direction_10m'), $col($T, 'wind_speed_10m'));
  // today's hours by direction and speed band (station bins, mph; calm < 1 mph like the daily rose), so the rose card's "Today" gets its legend and calm share (2026-12-07)
  $rb = array_fill(0, 16, [0, 0, 0, 0, 0]); $rc = 0; $rn = 0;
  foreach ($T as $r) { $s = $r['wind_speed_10m'] ?? null; if ($s === null || $r['wind_direction_10m'] === null) continue; $rn++; $s = (float)$s;
    if ($s < 1) { $rc++; continue; } $rb[dir16($r['wind_direction_10m'])][$s < 3 ? 0 : ($s < 8 ? 1 : ($s < 15 ? 2 : ($s < 25 ? 3 : 4)))]++; }
  $out([
    'date' => substr($c['time'], 11, 5), 'tempunit' => 'F', 'windunit' => 'mph', 'pressunit' => 'in', 'rainunit' => 'in', 'version' => '', 'build' => '',
    'temp' => $r1($c['temperature_2m']), 'tempTH' => $temps ? $r1(max($temps)) : null, 'tempTL' => $temps ? $r1(min($temps)) : null,
    'feelslike' => $r1($c['apparent_temperature']), 'dew' => $r1($c['dew_point_2m']), 'hum' => $c['relative_humidity_2m'],
    'temptrend' => $t3 === null ? 0 : $r1(($c['temperature_2m'] - $t3) / 3),                                  // per hour, like CumulusMX
    'wspeed' => $r1($c['wind_speed_10m']), 'wlatest' => $r1($c['wind_speed_10m']), 'wgust' => $r1($c['wind_gusts_10m']),
    'wgustTM' => $g ? $r1(max($g['wind_gusts_10m'], $c['wind_gusts_10m'])) : $r1($c['wind_gusts_10m']), 'TwgustTM' => $g ? $g['hm'] : '',
    'windrun' => $r1(array_sum($nz($col($T, 'wind_speed_10m')))),                                              // miles: one hour at each hourly speed
    'bearing' => $c['wind_direction_10m'], 'avgbearing' => $c['wind_direction_10m'], 'domwinddir' => $dom === null ? '' : DIRS16[dir16($dom)],
    'press' => $r2($c['pressure_msl'] / HPA_IN), 'pressL' => $press ? $r2(min($press) / HPA_IN) : null, 'pressH' => $press ? $r2(max($press) / HPA_IN) : null,
    'presstrendval' => $p3 === null ? 0 : round(($c['pressure_msl'] - $p3) / 3 / HPA_IN, 3),                // inHg per hour
    'rfall' => $r2(array_sum($nz($col($T, 'precipitation')))), 'rrate' => $r2(($c['precipitation'] ?? 0) * 4),   // current = the last 15 minutes
    'rrateTM' => $rp ? $r2($rp['precipitation']) : 0, 'TrrateTM' => $rp && $rp['precipitation'] > 0 ? $rp['hm'] : '',
    'LastRainTipISO' => $rain ?? '', 'sunhours' => null,
    'UV' => $r1($c['uv_index']), 'UVTH' => $uv ? $r1(max($uv)) : null, 'SolarRad' => (int)round($c['shortwave_radiation'] ?? 0),
    'SolarTM' => $sol ? (int)round(max($sol)) : 0, 'CurrentSolarMax' => (int)round(clear_sky($lat, $lon, $nowTs)),
    'forecast' => wmo_text($c['weather_code'] ?? null), 'WindRoseData' => array_map(fn($v) => round($v, 1), $rose), 'roseBins' => $rn ? ['bins' => [0, 3, 8, 15, 25], 'dirs' => $rb, 'calm' => $rc, 'total' => $rn] : null,
    'model' => ['tz' => $R['tz'], 'at' => $nowTs],
  ]);
}

// ============ history (live / period / rose) ============
$Y = (int)substr($today, 0, 4);
$todayRow = function () use ($T, $col, $nz, $c) {
  $t = $nz(array_merge($col($T, 'temperature_2m'), [$c['temperature_2m']])); $g = $nz($col($T, 'wind_gusts_10m'));
  return ['tx' => $t ? max($t) : null, 'tn' => $t ? min($t) : null, 'tm' => $t ? array_sum($t) / count($t) : null, 'p' => array_sum($nz($col($T, 'precipitation'))),
          'g' => $g ? max($g) : null, 's' => array_sum($nz($col($T, 'sunshine_duration'))) / 3600, 'ws' => null, 'wd' => null];
};
$vdate = function ($s) { $d = is_string($s) ? DateTime::createFromFormat('!Y-m-d', $s) : false; return $d && $d->format('Y-m-d') === $s ? $s : null; };

if ($a === 'live') {
  // day24: the last 24 hourly values
  $day24 = []; $acc = 0; $accDate = '';
  foreach ($H as $r) {
    if ($r['date'] !== $accDate) { $acc = 0; $accDate = $r['date']; }
    $acc += (float)($r['precipitation'] ?? 0);
    if ($r['ts'] <= $nowTs - 86400) continue;
    $day24[] = ['LogDateTime' => gmdate('Y-m-d\TH:i:s\Z', $r['ts']), 'Temp' => $r1($r['temperature_2m']), 'Humidity' => $r['relative_humidity_2m'],
                'Pressure' => $r['pressure_msl'] === null ? null : $r2($r['pressure_msl'] / HPA_IN), 'Windspeed' => $r1($r['wind_speed_10m']),
                'Windgust' => $r1($r['wind_gusts_10m']), 'RainSinceMidnight' => $r2($acc), 'SolarRad' => (int)round($r['shortwave_radiation'] ?? 0), 'UVindex' => $r1($r['uv_index']),
                'RainRate' => $r2($r['precipitation'] ?? 0), 'Windbearing' => $r['wind_direction_10m']];   // rain rate = that hour's rain (in/h)
  }
  // Daily history: this year and last year (needed for the last 30 days in January), then older years a few per view
  [$rows, $have, $tried] = gather($Y - 1, $Y, $lat, $lon, HIST_PER_VIEW);
  [$old, $haveOld] = gather(HIST_FROM, $Y - 2, $lat, $lon, max(0, HIST_PER_VIEW - $tried));
  $rows += $old; ksort($rows); $have = array_merge($have, $haveOld);
  // Records and the average year only use an unbroken run of years back from this one, so "since" is honest
  $since = $Y; while (in_array($since - 1, $have, true)) $since--;
  if (!in_array($Y, $have, true)) $since = null;
  $tr = $todayRow(); $rows[$today] = $tr;
  $past = array_filter($rows, fn($k) => $k < $today && $since !== null && (int)substr($k, 0, 4) >= $since, ARRAY_FILTER_USE_KEY);
  $days30 = [];
  $d30 = (new DateTime($today))->modify('-29 days')->format('Y-m-d');
  foreach ($rows as $d => $r) if ($d >= $d30 && $d <= $today)
    $days30[] = ['LogDate' => $d, 'MaxTemp' => $r1($r['tx']), 'MinTemp' => $r1($r['tn']), 'TotRainFall' => $r2($r['p']), 'HighWindGust' => $r1($r['g']), 'HoursSun' => null];
  $sumFrom = function ($from, $k) use ($rows, $today) { $s = 0; foreach ($rows as $d => $r) if ($d >= $from && $d < $today) $s += (float)($r[$k] ?? 0); return $s; };
  $totals = ['rainToday' => $r2($tr['p']), 'sunToday' => null,
             'rainMonth' => $r2($sumFrom(substr($today, 0, 8) . '01', 'p') + $tr['p']), 'rainYear' => $r2($sumFrom("$Y-01-01", 'p') + $tr['p']),
             'sunMonth' => null, 'sunYear' => null];
  $rec = function ($k, $hi) use ($past) { $b = null; foreach ($past as $d => $r) if ($r[$k] !== null && ($b === null || ($hi ? $r[$k] > $b['v'] : $r[$k] < $b['v']))) $b = ['v' => round((float)$r[$k], 2), 'd' => $d]; return $b; };
  $records = ['maxTemp' => $rec('tx', true), 'minTemp' => $rec('tn', false), 'gust' => $rec('g', true), 'rain' => $rec('p', true), 'sun' => null];
  // Rain panel extras, as stats.php: wet days this year, the last day with rain (today counts), and this month so far against the same days last year
  $totals['wetYear'] = count(array_filter($rows, fn($r, $d) => $d >= "$Y-01-01" && $d <= $today && ($r['p'] ?? 0) >= 0.01, ARRAY_FILTER_USE_BOTH));
  $totals['lastRain'] = null; foreach (array_reverse($rows, true) as $d => $r) if ($d <= $today && ($r['p'] ?? 0) >= 0.01) { $totals['lastRain'] = ['d' => $d, 'v' => $r2($r['p'])]; break; }
  $ly0 = new DateTime(($Y - 1) . substr($today, 4, 4) . '01'); $lyDays = min((int)substr($today, 8, 2), (int)$ly0->format('t'));
  $lyN = 0; $lyR = 0.0; for ($i = 0; $i < $lyDays; $i++) { $d = (clone $ly0)->modify("+$i days")->format('Y-m-d'); if (isset($rows[$d])) { $lyN++; $lyR += (float)($rows[$d]['p'] ?? 0); } }
  $totals['rainMonthLY'] = $lyN >= max(1, $lyDays - 1) ? $r2($lyR) : null; $totals['sunMonthLY'] = null;
  // Average year: every complete year in the unbroken run (wet day = 0.01 in or more, as for the station)
  $yrs = [];
  foreach ($past as $d => $r) { $y = (int)substr($d, 0, 4); if ($y >= $Y) continue; $yrs[$y][] = $r; }
  $yrs = array_filter($yrs, fn($v) => count($v) >= 360);
  $avgYear = null; $lastYear = null;
  if ($yrs) {
    $per = array_map(function ($v) { $tm = array_filter(array_column($v, 'tm'), fn($x) => $x !== null); $wet = count(array_filter($v, fn($r) => ($r['p'] ?? 0) >= 0.01));
      return ['t' => $tm ? array_sum($tm) / count($tm) : 0, 'r' => array_sum(array_column($v, 'p')), 's' => array_sum(array_column($v, 's')), 'wet' => $wet, 'dry' => count($v) - $wet]; }, $yrs);
    $m = fn($k) => array_sum(array_column($per, $k)) / count($per);
    $ks = array_keys($yrs);
    $avgYear = ['years' => count($yrs), 'from' => min($ks), 'to' => max($ks), 'temp' => round($m('t'), 2), 'rain' => round($m('r'), 2), 'sun' => null,
                'wetDays' => (int)round($m('wet')), 'dryDays' => (int)round($m('dry'))];
    $ky = max($ks); $lp = $per[$ky];   // the newest complete year on its own (the card uses it until 3 years exist)
    $lastYear = ['year' => $ky, 'temp' => round($lp['t'], 2), 'rain' => round($lp['r'], 2), 'sun' => null, 'wetDays' => $lp['wet'], 'dryDays' => $lp['dry']];
  }
  $out(['generated' => date('c'), 'day24' => $day24, 'days30' => $days30, 'totals' => $totals, 'records' => $records, 'avgYear' => $avgYear, 'lastYear' => $lastYear,
        'model' => ['since' => $since, 'from' => HIST_FROM, 'complete' => $since !== null && $since <= HIST_FROM]]);
}

// period / rose: dates checked like stats.php, limited to HIST_FROM .. today
$from = $vdate($_GET['from'] ?? null); $to = $vdate($_GET['to'] ?? null);
if (!$from || !$to) $out(['error' => 'bad dates'], 400);
if ($from < HIST_FROM . '-01-01') $from = HIST_FROM . '-01-01';
if ($to > $today) $to = $today;
if ($from > $to) $out(['error' => 'bad range'], 400);
[$rows, $have] = gather((int)substr($from, 0, 4), (int)substr($to, 0, 4), $lat, $lon, 3);
if ($to === $today) $rows[$today] = array_merge($rows[$today] ?? [], array_filter($todayRow(), fn($v) => $v !== null));   // today so far; wind from the archive
$rows = array_filter($rows, fn($d) => $d >= $from && $d <= $to, ARRAY_FILTER_USE_KEY);
$partial = count($have) < (int)substr($to, 0, 4) - (int)substr($from, 0, 4) + 1;

if ($a === 'period') {
  $n = (int)((strtotime($to) - strtotime($from)) / 86400) + 1; $month = $n > 200;
  $o = [];
  foreach ($rows as $d => $r) {
    $k = $month ? substr($d, 0, 8) . '01' : $d;
    $run = $r['ws'] === null ? null : $r['ws'] * 24;
    if (!isset($o[$k])) { $o[$k] = ['LogDate' => $k, 'MaxTemp' => $r['tx'], 'MinTemp' => $r['tn'], 'AvgTemp' => $r['tm'], 'TotRainFall' => $r['p'], 'HighWindGust' => $r['g'], 'HoursSun' => $r['s'], 'WindRun' => $run, '_n' => 1]; continue; }
    $x = &$o[$k];
    $x['MaxTemp'] = max($x['MaxTemp'], $r['tx']); $x['MinTemp'] = $x['MinTemp'] === null ? $r['tn'] : ($r['tn'] === null ? $x['MinTemp'] : min($x['MinTemp'], $r['tn']));
    $x['AvgTemp'] = ($x['AvgTemp'] * $x['_n'] + ($r['tm'] ?? $x['AvgTemp'])) / ($x['_n'] + 1); $x['_n']++;
    $x['TotRainFall'] += (float)$r['p']; $x['HighWindGust'] = max($x['HighWindGust'], $r['g']); $x['HoursSun'] += (float)$r['s']; $x['WindRun'] = $x['WindRun'] === null ? $run : $x['WindRun'] + (float)$run;
    unset($x);
  }
  $o = array_map(function ($x) use ($r1, $r2) { unset($x['_n']); $x['HoursSun'] = null; foreach (['MaxTemp', 'MinTemp', 'AvgTemp', 'HighWindGust', 'HoursSun', 'WindRun'] as $k) $x[$k] = $r1($x[$k]); $x['TotRainFall'] = $r2($x['TotRainFall']); return $x; }, array_values($o));
  $out(['gran' => $month ? 'month' : 'day', 'from' => $from, 'to' => $to, 'rows' => $o, 'partial' => $partial]);
}

// rose: each day counts once, in the bin of its prevailing direction and mean speed (station bins, mph)
$dirs = array_fill(0, 16, [0, 0, 0, 0, 0]); $calm = 0; $total = 0;
foreach ($rows as $r) {
  if ($r['wd'] === null || $r['ws'] === null) continue;
  $total++; $s = (float)$r['ws'];
  if ($s < 1) { $calm++; continue; }
  $dirs[dir16((float)$r['wd'])][$s < 3 ? 0 : ($s < 8 ? 1 : ($s < 15 ? 2 : ($s < 25 ? 3 : 4)))]++;
}
$out(['bins' => [0, 3, 8, 15, 25], 'dirs' => $dirs, 'calm' => $calm, 'total' => $total, 'partial' => $partial, 'daily' => true]);
