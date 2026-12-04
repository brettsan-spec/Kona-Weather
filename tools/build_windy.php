<?php
require_once dirname(__DIR__) . '/lib/station.php';   // User-Agent name (station_config.php)
// Builds the list of Windy "Open" personal weather stations that pws.php searches for a visitor's nearest station.
// Windy's terms (email of 2026-12-02): cache the station list separately and reuse it, don't poll it all the time. So this runs once a
// day from the NAS (Synology DSM > Control Panel > Task Scheduler > Create > Scheduled Task > User-defined script), e.g.:
//   php /volume1/web/pws/tools/build_windy.php
// About 33 requests (100 stations per page), ~1-2 minutes. Writes ../windy_data/stations.json (gitignored, and blocked from direct
// download by the root .htaccess *.json rule): {"built":unix,"s":[[id,lat,lon,elev_m,name,operator,operator_url],...]}.
// Stations listed in windy_config.php 'exclude' (an operator asked to be removed) are left out. Writes a temp file and swaps it in
// only when the download worked, so a failed run keeps yesterday's list.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }    // never from the web
@set_time_limit(900); ini_set('memory_limit', '256M'); ini_set('serialize_precision', '-1');

define('WINDY_API', 1);
$cfgFile = dirname(__DIR__) . '/windy_config.php';
require_once dirname(__DIR__) . '/lib/secrets.php';                          // a key set in the admin area wins over the file
$cfg = secrets_apply('windy', is_file($cfgFile) ? (array)(require $cfgFile) : []);
$key = (string)($cfg['api_key'] ?? '');
$fail = function ($msg) { fwrite(STDERR, "build_windy: $msg\n"); exit(1); };
if ($key === '' || strpos($key, 'PASTE') !== false) $fail('no API key (admin area Keys page or windy_config.php)');
$skip = array_flip(array_map('strval', $cfg['exclude'] ?? []));

$DIR = dirname(__DIR__) . '/windy_data';
if (!is_dir($DIR) && !@mkdir($DIR, 0775, true)) $fail("cannot create $DIR");
$ctx = stream_context_create(['http' => ['timeout' => 60, 'header' => "windy-api-key: $key\r\n" . PWS_UA]]);

$out = []; $page = 0; $pages = 1;
do {
  $raw = @file_get_contents("https://stations.windy.com/api/v2/opendata/station?status=online&page=$page", false, $ctx);
  $j = is_string($raw) ? json_decode($raw, true) : null;
  if (!$j || !isset($j['data'])) $fail("page $page failed: " . ($http_response_header[0] ?? 'no response'));
  if ($page === 0) { $pg = $j['pagination'] ?? []; $pages = max(1, (int)ceil(($pg['totalItems'] ?? 0) / max(1, $pg['pageSize'] ?? 100))); }   // Windy's totalPages is one short
  foreach ($j['data'] as $s) {
    if (!isset($s['id'], $s['lat'], $s['lon']) || isset($skip[(string)$s['id']])) continue;
    $out[] = [(string)$s['id'], round((float)$s['lat'], 5), round((float)$s['lon'], 5), isset($s['elev_m']) ? (int)round($s['elev_m']) : null,
              trim((string)($s['name'] ?? '')), trim((string)($s['operator_text'] ?? '')), trim((string)($s['operator_url'] ?? ''))];   // operator_logo (big base64) dropped
  }
  $page++;
  usleep(300000);   // be gentle: ~3 pages a second at most
} while ($page < $pages && $page < 300);
if (count($out) < 100) $fail('only ' . count($out) . ' stations, keeping the old list');

$tmp = "$DIR/stations.json.tmp";
file_put_contents($tmp, json_encode(['built' => time(), 's' => $out], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) || $fail('cannot write');
rename($tmp, "$DIR/stations.json") || $fail('cannot replace stations.json');
echo 'build_windy: ' . count($out) . " stations from $page pages\n";
