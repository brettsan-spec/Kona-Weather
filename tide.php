<?php
// tide.php — high and low tides for visitor places near the sea, for the Tides section of the Astronomy & space card
// (widgets/tides.js; owner's request 2026-12-07: visitor places only, within about 25 km of the sea, own on/off switch in the admin area).
//   ?lat=&lon=&tz=   place (rounded to 0.05° here, so the exact point is never sent on or saved) and its IANA time zone
// Sources, best first (all free, no key):
//   1. JMA tide tables (潮位表, Japan, ~240 harbours): a tide station within TIDE_KM. One text file per station and year
//      (https://www.data.jma.go.jp/kaiyou/data/db/tide/suisan/txt/<year>/<code>.txt, fixed columns: 24 hourly heights, date,
//      code, then 4 high and 4 low tides as hhmm + cm, 9999/999 = none), kept 30 days (predictions never change).
//      Heights in cm above the table's datum (about the lowest tides). Station list from station<year>.php (30 days), English
//      names from AMeDAS's list (same Japanese name nearby, else the nearest AMeDAS station within 20 km).
//   2. NOAA CO-OPS predictions (USA and its territories, ~3,500 stations): a station within TIDE_KM. High/low only (subordinate
//      stations have nothing else), metric, MLLW datum (mean lower low water), GMT; kept 7 days. Station list kept 30 days.
//   3. Open-Meteo Marine (anywhere else): the model's sea level (tide included, ~8 km grid) at the place; the grid reaches roughly
//      10–25 km inland along coasts, nothing further, so "no values" = not near the sea. Hourly values turned into highs and lows
//      (parabola through the 3 hours around each turn). Relative to mean sea level. Labelled as an estimate, not for navigation.
// Tides whose usual range (median rise/fall between turns) is under TIDE_MIN_RANGE (e.g. the Baltic) are left out: nothing worth showing.
// Answer: {"ok":true,"src":"jma|noaa|om","st":{"ja","en","km"}|null,"ref":"cd|mllw|msl","hl":[[ms, metres, 1 = high / 0 = low], …]}
//   (from the place's yesterday to 3 days ahead), {"ok":true,"none":true} when the place isn't near the sea, {"ok":false} on failure.
require_once __DIR__ . '/lib/station.php';
require_once __DIR__ . '/lib/jmasnow.php';   // jma_get(), JMA_BASE and the shared AMeDAS station list (cache key jma:amedastable)
header('Content-Type: application/json');
$out = function ($a, $code = 200) { http_response_code($code); header('Cache-Control: ' . ($code === 200 ? 'public, max-age=1800' : 'no-store')); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; };
const TIDE_KM = 25, TIDE_MIN_RANGE = 0.1;

$lat = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT); $lon = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT); $tz = (string)($_GET['tz'] ?? '');
if ($lat === false || $lon === false || $lat === null || $lon === null || abs($lat) > 90 || abs($lon) > 180 || !in_array($tz, timezone_identifiers_list(), true)) $out(['ok' => false, 'reason' => 'bad request'], 400);
define('TIDE_OPT', place_is_home($lat, $lon) ? ['home' => true] : ['ipLimit' => true]);   // the home page of a site without a station isn't a visitor
$lat = round($lat * 20) / 20; $lon = round($lon * 20) / 20;

function tide_km(float $a, float $b, float $c, float $d): float {
  $r = M_PI / 180; $h = sin(($c - $a) * $r / 2) ** 2 + cos($a * $r) * cos($c * $r) * sin(($d - $b) * $r / 2) ** 2; return 2 * 6371 * asin(min(1, sqrt($h)));
}
function tide_get(string $url, int $timeout = 12): ?string {
  $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => $timeout, 'header' => PWS_UA]])); return $r === false || $r === '' ? null : $r;
}

// ---- JMA: station list [[code, ja, en, lat, lon], …] ----
function tide_jma_list(): array {
  $y = (new DateTime('now', new DateTimeZone('Asia/Tokyo')))->format('Y');
  $r = cache_remember("tide:jma:list:v1:$y", 'jma', function () use ($y) {
    $h = tide_get("https://www.data.jma.go.jp/kaiyou/db/tide/suisan/station$y.php"); if (!$h) return null;
    preg_match_all("~<td>\d+</td>\s*<td>(\w\w)</td>\s*<td><a[^>]*>([^<]+)</a></td>\s*<td>(\d+)゜(\d+)'</td>\s*<td>(\d+)゜(\d+)'</td>~u", $h, $m, PREG_SET_ORDER);
    if (count($m) < 50) return null;   // the page changed: keep the last list
    $a = cache_remember('jma:amedastable', 'jma', function () { $b = jma_get(JMA_BASE . 'const/amedastable.json'); return $b && json_decode($b) ? [$b, 30 * 86400] : null; });
    $am = []; foreach ((array)json_decode($a['body'] ?? '{}', true) as $s) if (isset($s['lat'], $s['lon'])) $am[] = [(string)($s['kjName'] ?? ''), (string)($s['enName'] ?? ''), $s['lat'][0] + $s['lat'][1] / 60, $s['lon'][0] + $s['lon'][1] / 60];
    $L = [];
    foreach ($m as $x) {
      $la = $x[3] + $x[4] / 60; $lo = $x[5] + $x[6] / 60; $ja = html_entity_decode($x[2], ENT_QUOTES, 'UTF-8'); $en = ''; $bd = 20;
      foreach ($am as $s) { $d = tide_km($la, $lo, $s[2], $s[3]); if ($s[0] === $ja && $d < 30) { $en = $s[1]; break; } if ($d < $bd) { $bd = $d; $en = $s[1]; } }
      $L[] = [$x[1], $ja, $en, round($la, 4), round($lo, 4)];
    }
    return [json_encode($L, JSON_UNESCAPED_UNICODE), 30 * 86400];
  }, ['failBody' => '[]']);
  return (array)json_decode($r['body'] ?? '[]', true);
}
// ---- NOAA: station list [[id, name, lat, lon], …] (the full list is 2 MB, so only these four fields are kept) ----
function tide_noaa_list(): array {
  $r = cache_remember('tide:noaa:list:v2', 'noaa', function () {
    $j = json_decode((string)tide_get('https://api.tidesandcurrents.noaa.gov/mdapi/prod/webapi/stations.json?type=tidepredictions', 30), true);
    if (!is_array($j) || count($j['stations'] ?? []) < 500) return null;
    $cap = fn($t) => preg_replace_callback('/\b[A-Z][A-Z.]{2,}\b/', fn($m) => ucfirst(strtolower($m[0])), $t);   // NOAA writes many names in capitals: "SAN FRANCISCO (Golden Gate)"
    $L = []; foreach ($j['stations'] as $s) if (isset($s['id'], $s['lat'], $s['lng'])) $L[] = [(string)$s['id'], trim($cap((string)($s['name'] ?? '')) . (!empty($s['state']) ? ', ' . $s['state'] : '')), round((float)$s['lat'], 4), round((float)$s['lng'], 4)];
    return [json_encode($L, JSON_UNESCAPED_UNICODE), 30 * 86400];
  }, ['failBody' => '[]']);
  return (array)json_decode($r['body'] ?? '[]', true);
}
function tide_nearest(array $L, float $la, float $lo, int $i): ?array {   // $i = index of lat in each row
  $b = null; foreach ($L as $s) { $d = tide_km($la, $lo, (float)$s[$i], (float)$s[$i + 1]); if (!$b || $d < $b[1]) $b = [$s, $d]; } return $b;
}

// ---- the window: the place's yesterday 00:00 to 3 days ahead ----
$z = new DateTimeZone($tz); $d0 = new DateTime('today', $z); $from = ($d0->getTimestamp() - 86400) * 1000; $to = ($d0->getTimestamp() + 4 * 86400) * 1000;
$hl = []; $src = null; $st = null; $ref = null;

// 1. JMA (only looked at inside a box around Japan)
if ($lat > 20 && $lat < 46.5 && $lon > 122 && $lon < 154 && ($n = tide_nearest(tide_jma_list(), $lat, $lon, 3)) && $n[1] <= TIDE_KM) {
  [$s, $km] = $n; $jst = new DateTimeZone('Asia/Tokyo'); $ys = array_unique([gmdate('Y', intdiv($from, 1000) + 32400), gmdate('Y', intdiv($to, 1000) + 32400)]);
  foreach ($ys as $y) {
    $r = cache_remember("tide:jma:{$s[0]}:$y", 'jma', function () use ($s, $y) {
      $t = tide_get("https://www.data.jma.go.jp/kaiyou/data/db/tide/suisan/txt/$y/{$s[0]}.txt"); return $t && strlen($t) > 5000 ? [$t, 30 * 86400] : null; }, TIDE_OPT);
    foreach (preg_split('/\r?\n/', (string)($r['body'] ?? '')) as $ln) {
      if (strlen($ln) < 136 || substr($ln, 78, 2) !== $s[0]) continue;
      $date = sprintf('20%02d-%02d-%02d', (int)substr($ln, 72, 2), (int)substr($ln, 74, 2), (int)substr($ln, 76, 2));
      foreach ([[80, 1], [108, 0]] as [$c, $hi]) for ($k = 0; $k < 4; $k++) {
        $t = substr($ln, $c + 7 * $k, 4); $v = substr($ln, $c + 7 * $k + 4, 3); if ($t === '9999' || trim($v) === '999') continue;
        $ms = (new DateTime(sprintf('%s %02d:%02d', $date, (int)substr($t, 0, 2), (int)substr($t, 2, 2)), $jst))->getTimestamp() * 1000;
        if ($ms >= $from && $ms <= $to) $hl[] = [$ms, round((int)$v / 100, 2), $hi];
      }
    }
  }
  if ($hl) { $src = 'jma'; $ref = 'cd'; $st = ['ja' => $s[1], 'en' => $s[2], 'km' => round($km, 1)]; }
}
// 2. NOAA
if (!$src && ($n = tide_nearest(tide_noaa_list(), $lat, $lon, 2)) && $n[1] <= TIDE_KM) {
  [$s, $km] = $n; $b = gmdate('Ymd', intdiv($from, 1000));
  $r = cache_remember("tide:noaa:{$s[0]}:$b", 'noaa', function () use ($s, $b) {
    $j = json_decode((string)tide_get('https://api.tidesandcurrents.noaa.gov/api/prod/datagetter?product=predictions&interval=hilo&datum=MLLW&units=metric&time_zone=gmt&format=json'
      . "&station={$s[0]}&begin_date=$b&range=144&application=" . rawurlencode(PWS_UA_NAME)), true);
    return is_array($j) && !empty($j['predictions']) ? [json_encode($j['predictions']), 7 * 86400] : null; }, TIDE_OPT);
  foreach ((array)json_decode($r['body'] ?? '[]', true) as $p) {
    if (!isset($p['t'], $p['v'], $p['type']) || !is_numeric($p['v'])) continue;
    $ms = strtotime($p['t'] . ' UTC') * 1000; if ($ms >= $from && $ms <= $to) $hl[] = [$ms, round((float)$p['v'], 2), $p['type'] === 'H' ? 1 : 0];
  }
  if ($hl) { $src = 'noaa'; $ref = 'mllw'; $st = ['ja' => '', 'en' => $s[1], 'km' => round($km, 1)]; }
}
// 3. Open-Meteo Marine
if (!$src) {
  $k = sprintf('%.2f,%.2f', $lat, $lon);
  $r = cache_remember("tide:om:$k", 'openmeteo', function () use ($lat, $lon) {
    $j = json_decode((string)tide_get(sprintf('https://marine-api.open-meteo.com/v1/marine?latitude=%.2f&longitude=%.2f&hourly=sea_level_height_msl&past_days=1&forecast_days=4&timeformat=unixtime', $lat, $lon)), true);
    if (!is_array($j) || !isset($j['hourly']['time'])) return null;
    $v = $j['hourly']['sea_level_height_msl'] ?? []; $any = array_filter($v, fn($x) => $x !== null);
    return [json_encode(['t' => $j['hourly']['time'], 'v' => $v]), $any ? 6 * 3600 : 30 * 86400];   // nothing = inland: that doesn't change
  }, TIDE_OPT);
  $j = json_decode($r['body'] ?? 'null', true);
  if (!is_array($j)) $out(['ok' => false]);
  $T = $j['t'] ?? []; $V = $j['v'] ?? [];
  for ($i = 1; $i < count($V) - 1; $i++) {
    [$a, $b, $c] = [$V[$i - 1], $V[$i], $V[$i + 1]]; if ($a === null || $b === null || $c === null) continue;
    $hi = $b >= $a && $b > $c; $lo = $b <= $a && $b < $c; if (!$hi && !$lo) continue;
    $den = $a - 2 * $b + $c; $off = $den != 0 ? max(-.5, min(.5, .5 * ($a - $c) / $den)) : 0;   // where the parabola through the 3 hours turns
    $ms = (int)round(($T[$i] + $off * 3600) * 1000); if ($ms >= $from && $ms <= $to) $hl[] = [$ms, round($b - .25 * ($a - $c) * $off, 2), $hi ? 1 : 0];
  }
  // The model also wobbles with wind and pressure: keep highs and lows alternating (two highs in a row → the higher one) and drop
  // high/low pairs less than 3 cm apart, so only the tide's real turns remain.
  for ($ch = true; $ch;) {
    $ch = false; $n = count($hl);
    for ($i = 1; $i < $n; $i++) if ($hl[$i][2] === $hl[$i - 1][2]) { $hi = $hl[$i][2]; $drop = ($hi ? $hl[$i][1] > $hl[$i - 1][1] : $hl[$i][1] < $hl[$i - 1][1]) ? $i - 1 : $i; array_splice($hl, $drop, 1); $ch = true; break; }
    if ($ch) continue;
    for ($i = 1; $i < $n - 2; $i++) if (abs($hl[$i][1] - $hl[$i + 1][1]) < .03) { array_splice($hl, $i, 2); $ch = true; break; }
  }
  if ($hl) { $src = 'om'; $ref = 'msl'; }
}
if (!$src) $out(['ok' => true, 'none' => true]);
usort($hl, fn($x, $y) => $x[0] <=> $y[0]);
// The usual tide range = the middle value of the rises and falls between one turn and the next
$rg = []; for ($i = 1; $i < count($hl); $i++) $rg[] = abs($hl[$i][1] - $hl[$i - 1][1]); sort($rg);
if (count($hl) < 4 || $rg[intdiv(count($rg), 2)] < TIDE_MIN_RANGE) $out(['ok' => true, 'none' => true, 'small' => true]);
$out(['ok' => true, 'src' => $src, 'st' => $st, 'ref' => $ref, 'hl' => $hl]);
