<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// The home page's forecast from ONE weather model (JMA, ECMWF or GFS) through Open-Meteo, when the owner picked one on the admin area's
// Forecast check page (2026-12-18, lib/fcsource.php). Not used otherwise: the page then asks aeris.php / wx.php as always.
//   ?a=daily   14 days, Xweather-shaped like wx.php?a=daily ({success, response:[{periods:[…]}]}) + "model"          saved 1 h
//   ?a=hourly  4 days, Open-Meteo's own shape like extdata.php?a=hourly (the model's values under the plain names) + "model"   30 min
// Fixed requests for the station spot and the source is read here from the saved settings, so a visitor can't choose anything (no open relay).
// A model doesn't give everything (JMA: no chance of rain, no gusts, about 10 days): the same request also brings Open-Meteo's best match, which
// fills a missing value, or the whole day when the model has no high or low for it.
require_once __DIR__ . '/lib/fcsource.php';
header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');
$a = $_GET['a'] ?? ''; $src = fcs_saved()['src'];
if (($a !== 'daily' && $a !== 'hourly') || $src === '') { http_response_code($src === '' ? 404 : 400); echo '{"success":false}'; exit; }
require __DIR__ . '/lib/cache.php';
require __DIR__ . '/lib/wmo.php';
[$model, $name] = FCS_MODELS[$src];
$V = $a === 'daily' ? ['weather_code', 'temperature_2m_max', 'temperature_2m_min', 'precipitation_probability_max', 'precipitation_sum', 'snowfall_sum']
                    : ['temperature_2m', 'precipitation_probability', 'precipitation', 'weather_code', 'wind_speed_10m', 'wind_gusts_10m', 'wind_direction_10m'];
$url = 'https://api.open-meteo.com/v1/forecast?latitude=' . STATION_LAT . '&longitude=' . STATION_LON . '&timezone=' . urlencode(STATION_TZ)
     . '&temperature_unit=fahrenheit&wind_speed_unit=mph&precipitation_unit=inch&forecast_days=' . ($a === 'daily' ? 14 : 4) . "&models=$model,best_match&$a=" . implode(',', $V);
$got = cache_remember("om:fc:$a:$src:" . STATION_PLACE, 'openmeteo', function () use ($a, $url, $V, $model, $name) {
  $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10, 'header' => 'User-Agent: ' . PWS_UA_NAME . " (personal weather site)\r\n"]]));
  $j = is_string($res) ? json_decode($res, true) : null; $d = $j[$a] ?? null; $n = is_array($d) ? count($d['time'] ?? []) : 0;
  if (!$n || !empty($j['error'])) return null;
  $key = $a === 'daily' ? ['temperature_2m_max', 'temperature_2m_min'] : ['temperature_2m']; $o = ['time' => $d['time']]; $own = 0;
  for ($i = 0; $i < $n; $i++) {
    $at = fn($v, $m) => $d["{$v}_$m"][$i] ?? null;                         // with two models every variable carries the model as a suffix
    $has = !array_filter($key, fn($v) => $at($v, $model) === null); if ($has) $own++;
    foreach ($V as $v) $o[$v][$i] = $has ? ($at($v, $model) ?? $at($v, 'best_match')) : $at($v, 'best_match');
  }
  if (!$own) return null;                                                   // the model answered nothing at all: let the page use its usual forecast
  if ($a === 'hourly') return [json_encode(['utc_offset_seconds' => (int)($j['utc_offset_seconds'] ?? 0), 'model' => $name, 'hourly' => $o]), 1800, 2];
  $p = []; $tz = new DateTimeZone(STATION_TZ);
  foreach ($o['time'] as $i => $t) if ($o['temperature_2m_max'][$i] !== null) $p[] = ['dateTimeISO' => (new DateTime("$t 07:00", $tz))->format('c'), 'pop' => $o['precipitation_probability_max'][$i],
    'weatherPrimary' => wmo_text($o['weather_code'][$i] === null ? null : (int)$o['weather_code'][$i]), 'maxTempF' => $o['temperature_2m_max'][$i], 'minTempF' => $o['temperature_2m_min'][$i],
    'precipIN' => $o['precipitation_sum'][$i], 'snowIN' => $o['snowfall_sum'][$i]];
  return [json_encode(['success' => true, 'source' => 'Open-Meteo', 'model' => $name, 'own' => $own, 'response' => [['periods' => $p]]]), 3600, 2];   // 12 to 14 values = 2 Open-Meteo calls
}, ['home' => true]);
if (!$got) { http_response_code(502); echo '{"success":false}'; exit; }
echo $got['body'];
