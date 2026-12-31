<?php
/* =============================================================================
   lib/snowworld.php — snow on the ground outside Japan (owner's request 2026-12-31; Japan = lib/jmasnow.php). Used by snow.php. Web-blocked.
     snow_world($lat, $lon, $cc, $home)  → the same shape as snow_place() (lib/jmasnow.php), plus 'src':
       acis  USA: the nearest suitable station of the Applied Climate Information System (NOAA's Regional Climate Centers: weather service,
             mountain snow stations and volunteers), free, no key, POST data.rcc-acis.org/MultiStnData. ONE reading a day (most in the morning),
             preliminary; asked at most hourly per place. A trace counts as 0.
       eccc  Canada: Environment and Climate Change Canada's automatic stations (api.weather.gc.ca, SWOB), hourly; licence asks for the credit
             "Data Source: Environment and Climate Change Canada" + a named User-Agent (PWS_UA), < 1 request a second. Only their own (MSC)
             stations are used, and only depths their own check passed (qa 100). Slow (2 to 18 s), so saved for an hour.
       slf   Switzerland (and Liechtenstein): WSL Institute for Snow and Avalanche Research SLF, observers' plots (daily) + automatic mountain
             stations (half-hourly). CC BY 4.0; their terms ask for a visible credit with a link to www.slf.ch.
       smhi  Sweden: SMHI, one reading a day at 06 UTC. CC BY 4.0; name SMHI and say the data was processed.
       fmi   Finland: Finnish Meteorological Institute, hourly. CC BY 4.0; limits 20,000 a day, 600 in 5 minutes.
       om    everywhere else, and where no station is near: ESTIMATE from weather models (Open-Meteo): the middle value of four models.
             'est' => true. Left out (snow null) in hilly country, where models are often far off, and when the models disagree:
             see SNOW_RELIEF / snow_agree().
   A station counts within SNOW_KM (25 km) and SNOW_DZ (300 m), nearest by km + height difference / 20, as in Japan.
   Depths in cm. n1 / n6 / n12 stay null: only JMA's hourly figures may say "it is snowing now" (hero-sky.js precipElse).
   ============================================================================= */
require_once __DIR__ . '/jmasnow.php'; require_once __DIR__ . '/elev.php';
const SNOW_US = ['US'];                                 // ACIS: the 50 states
if (!defined('ACIS_API')) define('ACIS_API', 'https://data.rcc-acis.org/MultiStnData');                          // tests can point these at a stand-in
if (!defined('SLF_API')) define('SLF_API', 'https://measurement-api.slf.ch/public/api/');
if (!defined('SMHI_API')) define('SMHI_API', 'https://opendata-download-metobs.smhi.se/api/version/1.0/parameter/8');
if (!defined('FMI_API')) define('FMI_API', 'https://opendata.fmi.fi/wfs');
if (!defined('ECCC_API')) define('ECCC_API', 'https://api.weather.gc.ca/collections/swob-realtime/items');

function snow_km(float $la, float $lo, float $lat, float $lon): float {
  $r = M_PI / 180; $h = sin(($la - $lat) * $r / 2) ** 2 + cos($lat * $r) * cos($la * $r) * sin(($lo - $lon) * $r / 2) ** 2; return round(2 * 6371 * asin(sqrt($h)), 1);
}
function snow_box(float $lat, float $lon): string { $a = SNOW_KM / 111; $b = $a / max(.2, cos($lat * M_PI / 180)); return sprintf('%.3f,%.3f,%.3f,%.3f', $lon - $b, $lat - $a, $lon + $b, $lat + $a); }
// "SILVERTHORNE 2.1 WSW" → "Silverthorne", "DILLON 1 E" → "Dillon", "BUFFALO NIAGARA INTL" → "Buffalo Niagara Intl"
function snow_name(string $s): string {
  $s = preg_replace('/\s+\d+(\.\d+)?\s*[NSEW]{1,3}$/', '', trim($s));
  return preg_replace_callback("/[A-Z][A-Z']+/", fn($m) => in_array($m[0], ['CDA', 'RCS', 'CS', 'AP', 'AWOS'], true) ? $m[0] : ucfirst(strtolower($m[0])), preg_replace('/^(.{0,60}).*$/us', '$1', $s));
}
// The suitable ones of [name, lat, lon, height m, …] for a place, best first: [[row, km, metres higher (+) / lower], …]; $row[7] = extra weight
function snow_near(array $rows, float $lat, float $lon, ?float $e): array {
  $b = [];
  foreach ($rows as $r) {
    $km = snow_km($r[1], $r[2], $lat, $lon); $dz = $e === null || $r[3] === null ? null : (int)round($r[3] - $e);
    if ($km > SNOW_KM || ($dz === null ? $km > 10 : abs($dz) > SNOW_DZ)) continue;
    $b[] = [$r, $km, $dz, $km + abs($dz ?? 0) / 20 + ($r[7] ?? 0)];
  }
  usort($b, fn($x, $y) => $x[3] <=> $y[3]); return array_map(fn($x) => array_slice($x, 0, 3), $b);
}
function snow_best(array $rows, float $lat, float $lon, ?float $e): ?array { return snow_near($rows, $lat, $lon, $e)[0] ?? null; }
function snow_out(string $src, array $st, array $v, array $h = []): array {
  return ['ok' => true, 'src' => $src, 'snow' => ['st' => $st] + $v + ['depth' => null, 'depth24' => null, 'n1' => null, 'n6' => null, 'n12' => null, 'n24' => null, 'max' => null, 'normal' => null, 'pct' => null, 'rec' => null, 'at' => null],
    'prec' => null, 'h' => $h, 'at' => $v['at'] ?? null];
}
function snow_ttl(?float $d, ?float $n): int { return $d > 0 || $n > 0 ? 3600 : 10800; }   // no snow: every 3 hours is enough

// ---- USA ----
function snow_acis(float $lat, float $lon, ?float $e, array $o): ?array {
  $k = sprintf('%.2f,%.2f', $lat, $lon);
  $r = cache_remember("acis:snow:v1:$k", 'acis', function () use ($lat, $lon, $e) {
    $q = json_encode(['bbox' => snow_box($lat, $lon), 'sdate' => gmdate('Y-m-d', time() - 3 * 86400), 'edate' => gmdate('Y-m-d'), 'elems' => [['name' => 'snwd'], ['name' => 'snow']], 'meta' => ['name', 'll', 'elev']]);
    $b = @file_get_contents(ACIS_API, false, stream_context_create(['http' => ['method' => 'POST', 'timeout' => 10, 'header' => PWS_UA . "Content-Type: application/json\r\n", 'content' => $q]]));
    $j = is_string($b) ? json_decode($b, true) : null; if (!is_array($j) || !isset($j['data'])) return null;
    $v = function ($x): ?float { $x = trim((string)$x); if ($x === '' || $x[0] === 'M' || $x[0] === 'S') return null; if ($x[0] === 'T') return 0.0; return preg_match('/^(\d+(?:\.\d+)?)A?$/', $x, $m) ? round($m[1] * 2.54, 1) : null; };   // "S" = counted later, "A" = several days together
    $rows = [];
    foreach ($j['data'] as $s) {
      $m = $s['meta'] ?? []; if (!isset($m['ll'][1]) || !is_array($s['data'] ?? null)) continue; $n = count($s['data']);
      for ($i = $n - 1; $i >= max(0, $n - 3); $i--) {                    // the newest day with a depth, at most two days ago
        if (($d = $v($s['data'][$i][0] ?? '')) === null) continue;
        $acc = str_ends_with((string)($s['data'][$i][1] ?? ''), 'A');
        $rows[] = [(string)($m['name'] ?? ''), (float)$m['ll'][1], (float)$m['ll'][0], isset($m['elev']) ? $m['elev'] * .3048 : null, $d, $i > 0 ? $v($s['data'][$i - 1][0] ?? '') : null, $acc ? null : $v($s['data'][$i][1] ?? ''), ($n - 1 - $i) * 5, gmdate('Y-m-d', time() - ($n - 1 - $i) * 86400)];   // [7] a day older counts like 5 km further away
        break;
      }
    }
    $b = snow_best($rows, $lat, $lon, $e); if (!$b) return ['{}', 10800];
    [$s, $km, $dz] = $b;
    return [json_encode(['st' => ['en' => snow_name($s[0]), 'ja' => '', 'km' => $km, 'alt' => $s[3] === null ? null : (int)round($s[3]), 'dz' => $dz], 'depth' => $s[4], 'depth24' => $s[5], 'n24' => $s[6], 'day' => $s[8]], JSON_UNESCAPED_UNICODE), snow_ttl($s[4], $s[6])];
  }, $o);
  $j = $r ? json_decode($r['body'], true) : null; if (empty($j['st'])) return null;
  if ($j['day'] < gmdate('Y-m-d', time() - 3 * 86400)) return null;       // an old saved copy
  $st = $j['st']; unset($j['st']); return snow_out('acis', $st, $j);
}

// ---- Canada ----
function snow_eccc_hour(float $lat, float $lon, int $t, int $ttl, array $o): ?array {   // [name, lat, lon, height, depth] of every station around at one full hour
  $k = sprintf('%.2f,%.2f', $lat, $lon); $h = gmdate('Y-m-d\TH:00:00\Z', $t);
  $r = cache_remember("eccc:snow:v1:$k:$h", 'eccc', function () use ($lat, $lon, $h, $ttl) {
    $b = @file_get_contents(ECCC_API . '?bbox=' . snow_box($lat, $lon) . "&datetime=$h&limit=300&f=json&properties=stn_nam-value,msc_id-value,data_pvdr-value,avg_snw_dpth_pst5mts,avg_snw_dpth_pst5mts-qa", false, stream_context_create(['http' => ['timeout' => 20, 'header' => PWS_UA]]));
    $j = is_string($b) ? json_decode($b, true) : null; if (!is_array($j) || !isset($j['features'])) return null;
    $R = [];
    foreach ($j['features'] as $f) {
      $p = $f['properties'] ?? []; $d = $p['avg_snw_dpth_pst5mts'] ?? null; $c = $f['geometry']['coordinates'] ?? [];
      if (!is_numeric($d) || ($p['data_pvdr-value'] ?? '') !== 'MSC' || count($c) < 2 || $d < -5) continue;
      if ($d > 2 && (int)($p['avg_snw_dpth_pst5mts-qa'] ?? 0) !== 100) continue;   // bare ground reads -2 to 2 cm, often marked doubtful: that is "no snow"
      $R[(string)($p['msc_id-value'] ?? '')] = [(string)($p['stn_nam-value'] ?? ''), (float)$c[1], (float)$c[0], isset($c[2]) ? (float)$c[2] : null, max(0.0, (float)$d)];
    }
    return [json_encode($R, JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT), $ttl];
  }, $o);
  $j = $r ? json_decode($r['body'], true) : null; return is_array($j) ? array_map('array_values', $j) : null;
}
function snow_eccc(float $lat, float $lon, ?float $e, array $o): ?array {
  $t = intdiv(time() - 900, 3600) * 3600;                                 // the last full hour, once its reports are in (15 min)
  $R = snow_eccc_hour($lat, $lon, $t, 7200, $o); if (!$R) return null;
  $b = snow_best($R, $lat, $lon, $e); if (!$b) return null; [$s, $km, $dz] = $b;
  $ago = null; if ($s[4] > 0) foreach (snow_eccc_hour($lat, $lon, $t - 86400, 86400, $o) ?? [] as $x) if ($x[0] === $s[0] && $x[1] === $s[1]) $ago = $x[4];
  return snow_out('eccc', ['en' => snow_name($s[0]), 'ja' => '', 'km' => $km, 'alt' => $s[3] === null ? null : (int)round($s[3]), 'dz' => $dz], ['depth' => $s[4], 'depth24' => $ago, 'at' => $t * 1000]);
}

// ---- Switzerland (SLF): observers' snow plots in and above the villages (one reading a day, about 7 am) and automatic mountain stations (every 30 min).
// The lists are small, so they are shared by all places; of the automatic stations only the chosen one is asked (their terms: no heavy use).
function snow_slf_get(string $p): ?array {
  $b = @file_get_contents(SLF_API . $p, false, stream_context_create(['http' => ['timeout' => 10, 'header' => PWS_UA]])); $j = is_string($b) ? json_decode($b, true) : null; return is_array($j) && $j ? $j : null;
}
function snow_slf(float $lat, float $lon, ?float $e, array $o): ?array {
  $list = function (string $kind) use ($o): array {                       // code => [name, lat, lon, height]
    $r = cache_remember("slf:stations:v1:$kind", 'slf', function () use ($kind) { if (!($j = snow_slf_get("$kind/stations"))) return null; $R = [];
      foreach ($j as $s) if (($s['type'] ?? 'SNOW_FLAT') === 'SNOW_FLAT' && isset($s['code'], $s['lat'], $s['lon'])) $R[$s['code']] = [str_replace(' (SLF)', '', (string)$s['label']), (float)$s['lat'], (float)$s['lon'], isset($s['elevation']) ? (float)$s['elevation'] : null];
      return $R ? [json_encode($R, JSON_UNESCAPED_UNICODE), 7 * 86400] : null; }, $o);
    return $r ? (json_decode($r['body'], true) ?: []) : []; };
  $k = 'slf:plots:v1'; $r = cache_remember($k, 'slf', function () use ($k) {                                   // code => [time, depth, new snow]. Only today's readings are served and they
    if (!($j = snow_slf_get('study-plot/measurements'))) return null;                                          // come in one by one, so the last one of each plot is kept until its next
    $R = json_decode(cache_get($k)['body'] ?? '', true) ?: [];
    foreach ($j as $m) if (is_numeric($m['HS'] ?? null) && ($t = strtotime((string)($m['measure_date'] ?? '')))) $R[$m['station_code']] = [$t, round($m['HS'], 1), is_numeric($m['HN_1D'] ?? null) ? round($m['HN_1D'], 1) : null];
    return [json_encode(array_filter($R, fn($x) => $x[0] > time() - 50 * 3600)), 1800]; }, $o);
  $P = $r ? (json_decode($r['body'], true) ?: []) : []; $rows = [];
  foreach ($P ? $list('study-plot') : [] as $c => $s) if (isset($P[$c]) && ($age = time() - $P[$c][0]) < 50 * 3600) $rows[] = [...$s, $c, $P[$c], null, $age > 26 * 3600 ? 5 : 0];
  foreach ($list('imis') as $c => $s) $rows[] = [...$s, $c, null, null, 0];
  foreach (array_slice(snow_near($rows, $lat, $lon, $e), 0, 3) as [$s, $km, $dz]) {
    $st = ['en' => $s[0], 'ja' => '', 'km' => $km, 'alt' => $s[3] === null ? null : (int)round($s[3]), 'dz' => $dz];
    if ($s[5]) return snow_out('slf', $st, ['depth' => $s[5][1], 'n24' => $s[5][2], 'day' => gmdate('Y-m-d', $s[5][0])]);
    $r = cache_remember("slf:imis:v1:$s[4]", 'slf', function () use ($s) { if (!($j = snow_slf_get("imis/station/$s[4]/measurements"))) return null; $h = []; $warm = -99;
      foreach ($j as $m) { $t = strtotime((string)($m['measure_date'] ?? '')); if (is_numeric($m['TSS_30MIN_MEAN'] ?? null)) $warm = max($warm, $m['TSS_30MIN_MEAN']); if ($t && $t % 3600 === 0 && is_numeric($m['HS'] ?? null)) $h[$t] = max(0, round($m['HS'])); }
      if ($warm > 3 || ($warm == -99 && in_array((int)gmdate('n'), [6, 7, 8, 9, 10], true))) $h = array_map(fn() => 0, $h);   // a snow surface can't be warmer than 0 °C: this is bare ground, the sensor sees grass
      ksort($h); $R = []; foreach ($h as $t => $d) $R[] = [$t * 1000, $d, null]; return [json_encode(array_slice($R, -25)), $h && end($h) > 0 ? 3600 : 10800]; }, $o);
    if ($v = snow_hourly($r)) return snow_out('slf', $st, $v[0], $v[1]);
  }
  return null;
}
// [[ms, depth, null], …] of one automatic station → [values, the hours], or null when the newest is more than 5 hours old
function snow_hourly(?array $r): ?array {
  $h = $r ? (json_decode($r['body'], true) ?: []) : []; $z = $h ? end($h) : null; if (!$z || $z[0] < (time() - 5 * 3600) * 1000) return null;
  $ago = null; foreach ($h as $x) if (abs($x[0] - $z[0] + 86400000) <= 3600000) { $ago = $x[1]; break; }
  return [['depth' => $z[1], 'depth24' => $ago, 'at' => $z[0]], $h];
}

// ---- Sweden (SMHI): one reading a day at 06 UTC, in metres. The list of all stations is 1.4 MB, so only the active ones are kept, for a week.
function snow_smhi(float $lat, float $lon, ?float $e, array $o): ?array {
  $get = function (string $p): ?array { $b = @file_get_contents(SMHI_API . $p, false, stream_context_create(['http' => ['timeout' => 15, 'header' => PWS_UA]])); $j = is_string($b) ? json_decode($b, true) : null; return is_array($j) ? $j : null; };
  $r = cache_remember('smhi:stations:v1', 'smhi', function () use ($get) { $R = [];
    foreach ($get('.json')['station'] ?? [] as $s) if (!empty($s['active'])) $R[] = [trim(preg_replace('/ (Aut|A|D|Mo)$/', '', (string)$s['name'])), (float)$s['latitude'], (float)$s['longitude'], isset($s['height']) ? (float)$s['height'] : null, (int)$s['id']];
    return $R ? [json_encode($R, JSON_UNESCAPED_UNICODE), 7 * 86400] : null; }, $o);
  foreach (array_slice(snow_near($r ? (json_decode($r['body'], true) ?: []) : [], $lat, $lon, $e), 0, 4) as [$s, $km, $dz]) {   // not every station reports every day: the next one then
    $r = cache_remember("smhi:snow:v1:$s[4]", 'smhi', function () use ($get, $s) { if (($j = $get("/station/$s[4]/period/latest-months/data.json")) === null) return null; $V = [];
      foreach ($j['value'] ?? [] as $x) if (is_numeric($x['value'] ?? null)) $V[gmdate('Y-m-d', intdiv($x['date'], 1000))] = round($x['value'] * 100);
      ksort($V); $V = array_slice($V, -4, null, true); return [json_encode((object)$V), $V && end($V) > 0 ? 3600 : 10800]; }, $o);
    $V = $r ? (json_decode($r['body'], true) ?: []) : []; $d = array_key_last($V); if ($d === null || $d < gmdate('Y-m-d', time() - 2 * 86400)) continue;
    return snow_out('smhi', ['en' => $s[0], 'ja' => '', 'km' => $km, 'alt' => $s[3] === null ? null : (int)round($s[3]), 'dz' => $dz], ['depth' => $V[$d], 'depth24' => $V[gmdate('Y-m-d', strtotime($d) - 86400)] ?? null, 'day' => $d]);
  }
  return null;
}

// ---- Finland (FMI): automatic stations, hourly, cm; -1 = no snow, 0 = patches. The answer (WFS, XML) has no heights: those come from place_elev().
function snow_fmi(float $lat, float $lon, ?float $e, array $o): ?array {
  $r = cache_remember(sprintf('fmi:snow:v1:%.2f,%.2f', $lat, $lon), 'fmi', function () use ($lat, $lon, $e) {
    $b = @file_get_contents(FMI_API . '?service=WFS&version=2.0.0&request=getFeature&storedquery_id=fmi::observations::weather::multipointcoverage&parameters=snow_aws&timestep=60&bbox=' . snow_box($lat, $lon) . '&starttime=' . gmdate('Y-m-d\TH:00:00\Z', time() - 25 * 3600), false, stream_context_create(['http' => ['timeout' => 12, 'header' => PWS_UA, 'ignore_errors' => true]]));
    if (!is_string($b) || !str_contains($b, 'FeatureCollection')) return null;
    $R = $H = []; preg_match_all('~<gml:Point [^>]*>\s*<gml:name>([^<]*)</gml:name>\s*<gml:pos>\s*([\d.-]+)\s+([\d.-]+)~', $b, $M, PREG_SET_ORDER);
    foreach ($M as $m) $R["$m[2] $m[3]"] = [html_entity_decode($m[1], ENT_QUOTES | ENT_XML1), (float)$m[2], (float)$m[3], null, "$m[2] $m[3]"];
    if (preg_match('~<gmlcov:positions>(.*?)</gmlcov:positions>~s', $b, $p) && preg_match('~TupleList>(.*?)</gml:doubleOrNil~s', $b, $v)) {
      $p = preg_split('/\s+/', trim($p[1])); $v = preg_split('/\s+/', trim($v[1]));
      if (count($p) === 3 * count($v)) foreach ($v as $i => $x) if (is_numeric($x)) $H[$p[3 * $i] . ' ' . $p[3 * $i + 1]][] = [(int)$p[3 * $i + 2] * 1000, max(0, round($x)), null];
    }
    $R = array_filter($R, fn($s) => isset($H[$s[4]]) && end($H[$s[4]])[0] > (time() - 5 * 3600) * 1000);
    uasort($R, fn($a, $c) => snow_km($a[1], $a[2], $lat, $lon) <=> snow_km($c[1], $c[2], $lat, $lon)); $R = array_slice($R, 0, 5);
    foreach ($R as &$s) $s[3] = place_elev(sprintf('%.2f', $s[1]), sprintf('%.2f', $s[2])); unset($s);
    if (!($n = snow_best($R, $lat, $lon, $e))) return ['{}', 10800]; [$s, $km, $dz] = $n; $h = array_slice($H[$s[4]], -25);
    return [json_encode(['st' => ['en' => $s[0], 'ja' => '', 'km' => $km, 'alt' => $s[3] === null ? null : (int)round($s[3]), 'dz' => $dz], 'h' => $h], JSON_UNESCAPED_UNICODE), end($h)[1] > 0 ? 3600 : 10800];
  }, $o);
  $j = $r ? json_decode($r['body'], true) : null; if (empty($j['st']) || !($v = snow_hourly(['body' => json_encode($j['h'])]))) return null;
  return snow_out('fmi', $j['st'], $v[0], $v[1]);
}

// ---- estimate, worldwide ----
const SNOW_MODELS = ['best_match', 'ecmwf_ifs025', 'gfs_seamless', 'icon_seamless'];
// Limits set from a comparison with 131 US stations on 2026-12-30 (one day only): where a figure is shown it was typically 3 cm out, mostly too low,
// and about 8 in 10 were within 5 cm or 40 %. Looser limits (400 m, 8 cm / 80 %) gave 7 in 10.
const SNOW_RELIEF = 300;                                  // metres between the highest and lowest of 9 points up to ~14 km around
function snow_relief(float $lat, float $lon): ?float {    // kept 180 days: hills don't move
  $k = sprintf('%.1f,%.1f', $lat, $lon); [$a, $b] = array_map('floatval', explode(',', $k));
  $r = cache_remember("om:relief:v1:$k", 'openmeteo', function () use ($a, $b) {
    $la = $lo = []; $w = .09 / max(.2, cos($a * M_PI / 180)); foreach ([-1, 0, 1] as $i) foreach ([-1, 0, 1] as $j) { $la[] = sprintf('%.3f', max(-90, min(90, $a + $i * .09))); $lo[] = sprintf('%.3f', fmod($b + $j * $w + 540, 360) - 180); }
    $x = @file_get_contents('https://api.open-meteo.com/v1/elevation?latitude=' . implode(',', $la) . '&longitude=' . implode(',', $lo), false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
    $j = is_string($x) ? json_decode($x, true) : null; $E = array_filter((array)($j['elevation'] ?? []), 'is_numeric');
    return count($E) === 9 ? [json_encode(['r' => max($E) - min($E)]), 180 * 86400] : null; });
  return $r ? (json_decode($r['body'], true)['r'] ?? null) : null;
}
function snow_mid(array $v): float { sort($v); $n = count($v); return $n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2; }
function snow_agree(array $v): bool { return count($v) >= 2 && max($v) - min($v) <= max(5, .5 * snow_mid($v)); }
function snow_om(float $lat, float $lon, array $o): ?array {
  $k = sprintf('%.1f,%.1f', $lat, $lon); [$la, $lo] = explode(',', $k);
  $r = cache_remember("om:snow:v2:$k", 'openmeteo', function () use ($la, $lo) {
    $b = @file_get_contents("https://api.open-meteo.com/v1/forecast?latitude=$la&longitude=$lo&hourly=snow_depth,snowfall&models=" . implode(',', SNOW_MODELS) . '&past_days=2&forecast_days=1&timeformat=unixtime&timezone=UTC', false, stream_context_create(['http' => ['timeout' => 10, 'header' => PWS_UA]]));
    $j = is_string($b) ? json_decode($b, true) : null; $H = $j['hourly'] ?? null; if (!isset($H['time'])) return null;
    $i = array_search(intdiv(time(), 3600) * 3600, $H['time']); if ($i === false || $i < 24) return null;
    $at = function (int $i) use ($H): array { $v = []; foreach (SNOW_MODELS as $m) if (is_numeric($H["snow_depth_$m"][$i] ?? null)) $v[] = $H["snow_depth_$m"][$i] * 100; return $v; };
    $now = $at($i); if (!$now) return null; $h = []; $n = 0;
    for ($x = $i - 24; $x <= $i; $x++) { $f = (float)($H['snowfall_best_match'][$x] ?? 0); if ($x > $i - 24) $n += $f; $v = $at($x); $h[] = [$H['time'][$x] * 1000, $v ? round(snow_mid($v), 1) : null, round($f, 1)]; }
    $d = snow_mid($now); $d = $d < 1 ? 0.0 : round($d);                   // under 1 cm: patches at most
    return [json_encode(['ok' => snow_agree($now), 'depth' => $d, 'depth24' => round($h[0][1] ?? 0), 'n24' => $n < .5 ? 0 : round($n), 'at' => $H['time'][$i] * 1000, 'h' => $h]), snow_ttl($d, $n)];
  }, $o);
  $j = $r ? json_decode($r['body'], true) : null; if (!$j || $j['at'] < (time() - 12 * 3600) * 1000) return null;   // nothing, or an old saved copy
  if (!($j['depth'] > 0 || $j['n24'] > 0)) return ['ok' => true, 'src' => 'om', 'snow' => null];
  if (!$j['ok'] || ($rl = snow_relief($lat, $lon)) === null || $rl > SNOW_RELIEF) return ['ok' => true, 'src' => 'om', 'snow' => null, 'unsure' => true];   // better no number than a wrong one
  $h = $j['h']; unset($j['ok'], $j['h']); return ['est' => true] + snow_out('om', ['en' => '', 'ja' => '', 'km' => 0, 'alt' => null], $j, $h);
}

function snow_world(float $lat, float $lon, string $cc, bool $home): array {
  if (abs($lat) < 20) return ['ok' => true, 'snow' => null];              // tropics: only on high mountains, where estimates are left out anyway
  $o = ['home' => $home, 'ipLimit' => !$home, 'failBody' => '{}']; $r = null;   // failBody: a dead service isn't asked again for 2 min
  if (in_array($cc, SNOW_US, true) || in_array($cc, ['CA', 'CH', 'LI', 'SE', 'FI'], true)) {
    $e = place_elev(sprintf('%.2f', $lat), sprintf('%.2f', $lon));
    $r = match ($cc) { 'CA' => snow_eccc($lat, $lon, $e, $o), 'CH', 'LI' => snow_slf($lat, $lon, $e, $o), 'SE' => snow_smhi($lat, $lon, $e, $o), 'FI' => snow_fmi($lat, $lon, $e, $o), default => snow_acis($lat, $lon, $e, $o) };
  }
  return $r ?? snow_om($lat, $lon, $o) ?? ['ok' => false, 'reason' => 'unavailable'];
}
