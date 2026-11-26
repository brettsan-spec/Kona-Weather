<?php
require_once dirname(__DIR__) . '/lib/station.php';   // User-Agent name (station_config.php)
// Builds the small airport files the Local Airport Information widget needs, from three public sources:
//   OurAirports airports.csv (~13 MB) and runways.csv (~4 MB)   names, codes, positions and runway headings (public domain)
//   aviationweather.gov stations.cache.json.gz (~350 KB)       which airports send METAR and/or TAF reports
// Writes (into ../airport_data/, gitignored, and blocked from direct download by the root .htaccess *.json rule):
//   airports.json (+ .gz)   {"built":unix,"a":[[icao,iata,name,city,country,lat,lon,flags],...]}   flags: 1 = METAR, 2 = TAF
//   runways.json            {"RJSR":[["11",100],["29",280]],...}  true headings, only for airports that send METARs
// Run from the command line only, once a month by the NAS (Synology DSM > Control Panel > Task Scheduler > Create >
// Scheduled Task > User-defined script), e.g.:   php /volume1/web/pws/tools/build_airports.php
// It writes temporary files first and only swaps them in when everything worked, so a failed run keeps last month's files.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }    // never from the web: it downloads ~17 MB each run
@set_time_limit(600); ini_set('memory_limit', '256M');
ini_set('serialize_precision', '-1');   // write 40.192, not 40.192000000000000171 (some PHP setups default to 17 digits: ~25% bigger file)

$DIR = dirname(__DIR__) . '/airport_data';
$UA = PWS_UA;
$fail = function ($msg) { fwrite(STDERR, "build_airports: $msg\n"); exit(1); };
$get = function ($url, $to) use ($UA, $fail) {           // download to a temp file (streams, so memory stays small)
  $in = @fopen($url, 'rb', false, stream_context_create(['http' => ['timeout' => 60, 'header' => $UA]]));
  if (!$in) $fail("could not download $url");
  $out = fopen($to, 'wb'); $n = stream_copy_to_stream($in, $out); fclose($in); fclose($out);
  if ($n < 1000) $fail("download too small: $url");
  return $to;
};
if (!is_dir($DIR) && !@mkdir($DIR, 0775, true)) $fail("cannot create $DIR");
$tmp = sys_get_temp_dir();

// 1. Which stations report METAR / TAF (aviationweather.gov, refreshed by them once a day)
$st = json_decode((string)@gzdecode((string)file_get_contents($get('https://aviationweather.gov/data/cache/stations.cache.json.gz', "$tmp/aw_stations.gz"))), true);
if (!is_array($st) || count($st) < 1000) $fail('station list unreadable');
$flags = [];
foreach ($st as $s) {
  $id = $s['icaoId'] ?? ''; if (!$id) continue; $t = $s['siteType'] ?? [];
  $flags[$id] = (in_array('METAR', $t, true) ? 1 : 0) | (in_array('TAF', $t, true) ? 2 : 0);
}

// 2. Airports: large / medium / small fields that have an ICAO or IATA code (no heliports, seaplane bases or closed fields)
$f = fopen($get('https://davidmegginson.github.io/ourairports-data/airports.csv', "$tmp/oa_airports.csv"), 'r');
$h = array_flip(fgetcsv($f, 0, ',', '"', '')); $need = ['ident', 'type', 'name', 'latitude_deg', 'longitude_deg', 'iso_country', 'municipality', 'icao_code', 'iata_code', 'gps_code'];
foreach ($need as $k) if (!isset($h[$k])) $fail("airports.csv: column $k missing (format changed?)");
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
if (count($A) < 5000) $fail('airport list suspiciously short (' . count($A) . ')');

// 3. Runway headings (true) for airports that send METARs, used for the crosswind check
$wanted = []; foreach ($A as $a) if ($a[0] !== '' && ($a[7] & 1)) $wanted[$a[0]] = 1;
$f = fopen($get('https://davidmegginson.github.io/ourairports-data/runways.csv', "$tmp/oa_runways.csv"), 'r');
$h = array_flip(fgetcsv($f, 0, ',', '"', ''));
foreach (['airport_ident', 'closed', 'le_ident', 'le_heading_degT', 'he_ident', 'he_heading_degT'] as $k) if (!isset($h[$k])) $fail("runways.csv: column $k missing");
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

// 4. Write temp files, then swap them in together
$js = json_encode(['built' => time(), 'a' => $A], JSON_UNESCAPED_UNICODE);
$ok = file_put_contents("$DIR/airports.json.tmp", $js) && file_put_contents("$DIR/airports.json.gz.tmp", gzencode($js, 9))
   && file_put_contents("$DIR/runways.json.tmp", json_encode($R));
if (!$ok) $fail("cannot write into $DIR");
foreach (['airports.json', 'airports.json.gz', 'runways.json'] as $n) rename("$DIR/$n.tmp", "$DIR/$n");
foreach (['aw_stations.gz', 'oa_airports.csv', 'oa_runways.csv'] as $n) @unlink("$tmp/$n");
echo 'build_airports: ' . count($A) . ' airports (' . count($wanted) . ' with METAR), runways for ' . count($R) . ', ' . round(strlen($js) / 1024) . ' KB (' . round(filesize("$DIR/airports.json.gz") / 1024) . " KB gzipped)\n";
