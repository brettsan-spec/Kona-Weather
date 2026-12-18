<?php
/* =============================================================================
   lib/lists.php — the two big lists the site looks things up in, and who keeps them fresh (setup wizard step 3, 2026-12-16).
   Web-blocked (lib/.htaccess).

   Airport list   airport.php (search, nearest airport), lib/home.php (Station page). From OurAirports airports.csv (~13 MB) and
                  runways.csv (~4 MB), public domain, and aviationweather.gov stations.cache.json.gz (~350 KB: who sends METAR / TAF).
                    airports.json (+ .gz)  {"built":unix,"a":[[icao,iata,name,city,country,lat,lon,flags],...]}   flags: 1 = METAR, 2 = TAF
                    runways.json           {"RJSR":[["11",100],["29",280]],...}  true headings, only for airports that send METARs
                  A copy SHIPS WITH THE SITE in lib/airports/ (*.json.gz, in Git), so a new install works at once. The every-minute
                  task builds a newer one into airport_data/ when the newest copy is over a month old; the readers below use whichever
                  copy is newer. (Not shipped inside airport_data/: sites on release 1.0.0 refuse an update that holds such a path.)
   Windy list     pws.php (nearest personal weather station); only with a Windy key. windy_data/stations.json
                  {"built":unix,"s":[[id,lat,lon,elev_m,name,operator,operator_url],...]}. Windy's terms (email of 2026-12-02): keep the
                  list and reuse it, so once a day: ~34 requests of 100 stations, 1-2 minutes. Stations in windy_config.php 'exclude'
                  (an operator asked to be removed) are left out.

   lists_auto()   called at the end of tools/every_minute.php. At most one try a day (airports) / 3 hours (Windy) after a failure; the
                  try is noted in <folder>/build.json {try, err} BEFORE the download, so the next minute's run never starts a second one.
   By hand: tools/build_airports.php, tools/build_windy.php. The old separate monthly / daily tasks still work but aren't needed.
   Every build writes temporary files and swaps them in only when everything worked: a failed one keeps the old list.
   ============================================================================= */
require_once __DIR__ . '/station.php';
const AIRPORTS_EVERY = 32 * 86400;   // a little over a month / a day, so a site that still has the old separate tasks never builds twice
const WINDY_EVERY = 25 * 3600;

// ---------------- reading the airport list ----------------
function airports_dir(): string { return dirname(__DIR__) . '/airport_data'; }
function airports_built(string $f): int {      // the "built" time at the start of the file (gzopen also reads plain files)
  $h = is_file($f) ? @gzopen($f, 'rb') : false; if (!$h) return 0;
  $s = (string)gzread($h, 40); gzclose($h); return preg_match('/^\{"built":(\d+)/', $s, $m) ? (int)$m[1] : 0;
}
// ['built' => unix, 'own' => made on this server (else the copy that came with the site), 'json' / 'gz' => files, 'rw' => runways file] or null
function airports_src(): ?array {
  static $r = false; if ($r !== false) return $r;
  $d = airports_dir(); $b = __DIR__ . '/airports'; $own = airports_built("$d/airports.json"); $ship = airports_built("$b/airports.json.gz");
  if ($own && $own >= $ship) return $r = ['built' => $own, 'own' => true, 'json' => "$d/airports.json", 'gz' => is_file("$d/airports.json.gz") ? "$d/airports.json.gz" : null, 'rw' => "$d/runways.json"];
  return $r = $ship ? ['built' => $ship, 'own' => false, 'json' => null, 'gz' => "$b/airports.json.gz", 'rw' => "$b/runways.json.gz"] : null;
}
function lists_json(?string $f): array {
  if (!$f || !is_file($f)) return [];
  $s = (string)file_get_contents($f); if (str_ends_with($f, '.gz')) $s = (string)@gzdecode($s);
  $j = json_decode($s, true); return is_array($j) ? $j : [];
}
function airports_all(): array { $s = airports_src(); return $s ? (lists_json($s['json'] ?? $s['gz'])['a'] ?? []) : []; }
function airports_runways(): array { $s = airports_src(); return $s ? lists_json($s['rw']) : []; }

// ---------------- shared by the builders ----------------
// Keep files readable for the web server when the task runs as root (same owner as the site's folder)
function lists_own(string $f): void {
  @chmod($f, is_dir($f) ? 0755 : 0644);
  if (function_exists('posix_getuid') && posix_getuid() === 0) @chown($f, fileowner(dirname(__DIR__)));
}
function lists_mkdir(string $d): bool { if (is_dir($d)) return is_writable($d); if (!@mkdir($d, 0755, true)) return false; lists_own($d); return true; }
function lists_put(string $f, string $s): bool {
  $t = $f . '.' . getmypid() . '.tmp';
  if (@file_put_contents($t, $s) !== strlen($s) || !@rename($t, $f)) { @unlink($t); return false; }
  lists_own($f); return true;
}
function lists_ini(): void {                   // short numbers (40.192, not 40.192000000000000171) and room for the 13 MB list
  ini_set('serialize_precision', '-1'); @set_time_limit(900);
  $m = trim((string)ini_get('memory_limit')); $n = (int)$m * (['g' => 1024, 'm' => 1, 'k' => 1 / 1024][strtolower(substr($m, -1))] ?? 1 / 1048576);
  if ($n > 0 && $n < 256) @ini_set('memory_limit', '256M');
}

// ---------------- the airport list ----------------
// Returns ['ok' => bool, 'msg' => text]. $ship = true also renews the copy that ships with the site (owner's PC, before a release).
function airports_build(bool $ship = false): array {
  lists_ini(); $tmp = [];
  try {
    $dir = airports_dir(); if (!lists_mkdir($dir)) throw new RuntimeException("cannot write into $dir");
    $get = function (string $url) use (&$tmp): string {      // to a temporary file (streams, so memory stays small)
      $to = tempnam(sys_get_temp_dir(), 'pws'); if ($to === false) throw new RuntimeException('cannot make a temporary file'); $tmp[] = $to;
      $in = @fopen($url, 'rb', false, stream_context_create(['http' => ['timeout' => 60, 'header' => PWS_UA]]));
      if (!$in) throw new RuntimeException("could not download $url");
      $out = fopen($to, 'wb'); $n = stream_copy_to_stream($in, $out); fclose($in); fclose($out);
      if ($n < 1000) throw new RuntimeException("download too small: $url");
      return $to;
    };
    $csv = function (string $url, array $need) use ($get): array {
      $f = fopen($get($url), 'r'); $h = array_flip((array)fgetcsv($f, 0, ',', '"', ''));
      foreach ($need as $k) if (!isset($h[$k])) throw new RuntimeException(basename($url) . ": column $k missing (format changed?)");
      return [$f, $h];
    };

    // 1. Which stations report METAR / TAF (refreshed by aviationweather.gov once a day)
    $st = json_decode((string)@gzdecode((string)file_get_contents($get('https://aviationweather.gov/data/cache/stations.cache.json.gz'))), true);
    if (!is_array($st) || count($st) < 1000) throw new RuntimeException('station list unreadable');
    $flags = [];
    foreach ($st as $s) {
      $id = $s['icaoId'] ?? ''; if (!$id) continue; $t = $s['siteType'] ?? [];
      $flags[$id] = (in_array('METAR', $t, true) ? 1 : 0) | (in_array('TAF', $t, true) ? 2 : 0);
    }
    unset($st);

    // 2. Airports: large / medium / small fields that have an ICAO or IATA code (no heliports, seaplane bases or closed fields)
    [$f, $h] = $csv('https://davidmegginson.github.io/ourairports-data/airports.csv',
                    ['ident', 'type', 'name', 'latitude_deg', 'longitude_deg', 'iso_country', 'municipality', 'icao_code', 'iata_code', 'gps_code']);
    $A = []; $seen = [];
    while (($r = fgetcsv($f, 0, ',', '"', '')) !== false) {
      if (!in_array($r[$h['type']] ?? '', ['large_airport', 'medium_airport', 'small_airport'], true)) continue;
      $icao = strtoupper(trim($r[$h['icao_code']]));
      if ($icao === '' && preg_match('/^[A-Z]{4}$/', $r[$h['ident']]) && $r[$h['gps_code']] === $r[$h['ident']]) $icao = $r[$h['ident']];
      $iata = strtoupper(trim($r[$h['iata_code']]));
      if (!preg_match('/^[A-Z0-9]{4}$/', $icao)) $icao = '';
      if (!preg_match('/^[A-Z0-9]{3}$/', $iata)) $iata = '';
      if ($icao === '' && $iata === '') continue;
      if ($icao !== '') { if (isset($seen[$icao])) continue; $seen[$icao] = 1; }
      $A[] = [$icao, $iata, $r[$h['name']], $r[$h['municipality']], $r[$h['iso_country']], round((float)$r[$h['latitude_deg']], 3), round((float)$r[$h['longitude_deg']], 3), $flags[$icao] ?? 0];
    }
    fclose($f);
    if (count($A) < 5000) throw new RuntimeException('airport list suspiciously short (' . count($A) . ')');

    // 3. Runway headings (true) for airports that send METARs, used for the crosswind check
    $wanted = []; foreach ($A as $a) if ($a[0] !== '' && ($a[7] & 1)) $wanted[$a[0]] = 1;
    [$f, $h] = $csv('https://davidmegginson.github.io/ourairports-data/runways.csv', ['airport_ident', 'closed', 'le_ident', 'le_heading_degT', 'he_ident', 'he_heading_degT']);
    $R = [];
    while (($r = fgetcsv($f, 0, ',', '"', '')) !== false) {
      $ap = $r[$h['airport_ident']]; if (!isset($wanted[$ap]) || $r[$h['closed']] === '1') continue;
      foreach (['le', 'he'] as $e) {
        $id = $r[$h["{$e}_ident"]]; $hd = $r[$h["{$e}_heading_degT"]];
        if ($hd === '' && preg_match('/^(\d{1,2})[LRC]?$/', $id, $m)) $hd = $m[1] * 10;   // no heading listed: use the runway number (magnetic, close enough)
        if ($id !== '' && $hd !== '') $R[$ap][] = [$id, (int)round((float)$hd)];
      }
    }
    fclose($f);

    // 4. Save; airports.json last, because its "built" time is what the readers go by
    $js = json_encode(['built' => time(), 'a' => $A], JSON_UNESCAPED_UNICODE); $rj = json_encode($R); $gz = gzencode($js, 9);
    if (!lists_put("$dir/runways.json", $rj) || !lists_put("$dir/airports.json.gz", $gz) || !lists_put("$dir/airports.json", $js)) throw new RuntimeException("cannot write into $dir");
    if ($ship) {
      $b = __DIR__ . '/airports';
      if (!lists_mkdir($b) || !lists_put("$b/runways.json.gz", gzencode($rj, 9)) || !lists_put("$b/airports.json.gz", $gz)) throw new RuntimeException("cannot write into $b");
    }
    return ['ok' => true, 'msg' => count($A) . ' airports (' . count($wanted) . ' with METAR), runways for ' . count($R) . ', ' . round(strlen($js) / 1024) . ' KB (' . round(strlen($gz) / 1024) . ' KB gzipped)'
      . ($ship ? '; lib/airports/ renewed too (commit it)' : '')];
  } catch (Throwable $e) { return ['ok' => false, 'msg' => $e->getMessage()]; }
  finally { foreach ($tmp as $t) @unlink($t); }
}

// ---------------- the Windy station list ----------------
function windy_key(?array &$cfg = null): string {
  if (!defined('WINDY_API')) define('WINDY_API', 1);
  require_once __DIR__ . '/secrets.php'; $f = dirname(__DIR__) . '/windy_config.php';        // a key set in the admin area wins over the file
  $cfg = secrets_apply('windy', is_file($f) ? (array)(require $f) : []); $k = (string)($cfg['api_key'] ?? '');
  return strpos($k, 'PASTE') !== false ? '' : $k;
}
function windy_file(): string { return dirname(__DIR__) . '/windy_data/stations.json'; }
function windy_build(): array {
  lists_ini(); $cfg = []; $key = windy_key($cfg);
  if ($key === '') return ['ok' => false, 'msg' => 'no API key (admin area Keys page or windy_config.php)'];
  $skip = array_flip(array_map('strval', $cfg['exclude'] ?? []));
  $dir = dirname(windy_file()); if (!lists_mkdir($dir)) return ['ok' => false, 'msg' => "cannot write into $dir"];
  $ctx = stream_context_create(['http' => ['timeout' => 60, 'header' => "windy-api-key: $key\r\n" . PWS_UA]]);
  $out = []; $page = 0; $pages = 1;
  do {
    $raw = @file_get_contents("https://stations.windy.com/api/v2/opendata/station?status=online&page=$page", false, $ctx);
    $j = is_string($raw) ? json_decode($raw, true) : null;
    if (!$j || !isset($j['data'])) return ['ok' => false, 'msg' => "page $page failed: " . ($http_response_header[0] ?? 'no response')];
    if ($page === 0) { $pg = $j['pagination'] ?? []; $pages = max(1, (int)ceil(($pg['totalItems'] ?? 0) / max(1, $pg['pageSize'] ?? 100))); }   // Windy's totalPages is one short
    foreach ($j['data'] as $s) {
      if (!isset($s['id'], $s['lat'], $s['lon']) || isset($skip[(string)$s['id']])) continue;
      $out[] = [(string)$s['id'], round((float)$s['lat'], 5), round((float)$s['lon'], 5), isset($s['elev_m']) ? (int)round($s['elev_m']) : null,
                trim((string)($s['name'] ?? '')), trim((string)($s['operator_text'] ?? '')), trim((string)($s['operator_url'] ?? ''))];   // operator_logo (big base64) dropped
    }
    $page++;
    usleep(300000);   // be gentle: ~3 pages a second at most
  } while ($page < $pages && $page < 300);
  if (count($out) < 100) return ['ok' => false, 'msg' => 'only ' . count($out) . ' stations, keeping the old list'];
  if (!lists_put(windy_file(), json_encode(['built' => time(), 's' => $out], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))) return ['ok' => false, 'msg' => "cannot write into $dir"];
  return ['ok' => true, 'msg' => count($out) . " stations from $page pages"];
}

// ---------------- keeping them fresh ----------------
// What the last automatic try did: ['try' => unix|null, 'err' => text|null]
function lists_state(string $dir): array { $j = is_file("$dir/build.json") ? json_decode((string)@file_get_contents("$dir/build.json"), true) : null; return ['try' => $j['try'] ?? null, 'err' => $j['err'] ?? null]; }
// One list: build it when it is older than $every. When the try can't be noted (folder not writable) nothing is downloaded, or it would try every minute.
function lists_keep(string $name, string $dir, int $built, int $every, int $retry, callable $build, bool $v): void {
  if ($built && time() - $built < $every) return;
  $s = lists_state($dir);
  if ($s['try'] && time() - (int)$s['try'] < $retry) { if ($v) echo "$name: due, next automatic try in about " . max(1, (int)ceil(((int)$s['try'] + $retry - time()) / 3600)) . " h\n"; return; }
  $note = fn(?string $err) => lists_mkdir($dir) && lists_put("$dir/build.json", json_encode(['try' => time(), 'err' => $err]));
  if (!$note('the last build did not finish')) { if ($v) echo "$name: cannot write into $dir\n"; return; }
  $r = $build(); $note($r['ok'] ? null : $r['msg']);
  if ($v) echo "$name: " . $r['msg'] . "\n";
}
function lists_auto(bool $v = false): void {
  lists_keep('airport list', airports_dir(), airports_src()['built'] ?? 0, AIRPORTS_EVERY, 86400, fn() => airports_build(), $v);
  if (windy_key() !== '') lists_keep('Windy station list', dirname(windy_file()), is_file(windy_file()) ? (int)filemtime(windy_file()) : 0, WINDY_EVERY, 3 * 3600, fn() => windy_build(), $v);
  require_once __DIR__ . '/meteoalarm.php';                                  // which warning area is where in Europe (31 MB fetched only when MeteoAlarm has a newer list)
  if (ma_areas_wanted()) lists_keep('MeteoAlarm area map', ma_dir(), ma_areas_built(), MA_EVERY, 3 * 3600, fn() => ma_areas_build(), $v);
}
