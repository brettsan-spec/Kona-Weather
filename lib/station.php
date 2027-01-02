<?php
// Loads station_config.php once and turns it into constants, so every proxy (and code inside its functions) can use them:
// STATION_NAME, STATION_LAT, STATION_LON, STATION_PLACE ("40.30,140.27" for Xweather), STATION_TZ, PWS_UA_NAME, PWS_UA (a ready User-Agent
// header line), JMA_FEED, JMA_AREA, JMA_SNOW / JMA_PRECIP (AMeDAS station numbers for snow and precipitation), ADMIN_PW_MIN (shortest admin password, at least 8) and ADMIN_FROM (admin_data/access.json, the answer given during setup from outside, wins over the file) ('home', 'anywhere' or a list of
// addresses/ranges; anything unrecognised counts as 'home'). Web-blocked by lib/.htaccess.
// The admin area's Station page (2026-12-16) saves the same values as data in admin_data/station.json; a valid one wins over
// station_config.php for everything about the place (STATION_SAVED = true), so nobody has to edit a PHP file. admin_pw_min and admin_from stay in the file.
// STATION_UNSET = nothing saved yet and station_config.php still holds the download's own example place: the setup guide then starts empty and
// index.php shows "not set up yet" instead of somebody else's weather.
// source (2026-12-16): 'cumulus' = a station read by CumulusMX, 'none' = no station: the site runs on outside weather services only (STATION_LIVE = false;
// the page then fills its cards from wx.php / pws.php like for a visitor's place, but keeps the home page's share of the request limits).
// 'link' (2026-12-27) = the station sends its readings straight to station-in.php (admin Station link page, lib/pushin.php): the live reading is
// admin_data/push-live.json, served to the page by live.php; history still comes from the CumulusMX database while there is one. STATION_SRC = the
// source, station_live_file() = the file holding the live reading in realtimegauges.txt's shape (for every server-side reader).
// PHP's own messages never go into an answer: one line of "Warning: …" in front of the JSON broke the warnings on the page (2027-01-01) and shows
// server paths to everybody. They still go to the server's error log.
// Functions many rented web spaces switch off (php.ini disable_functions). Since PHP 8 calling one stops the whole page with a 500 error, @ or not
// (found 2027-01-02: disk_free_space on the Updates page). Each gets a harmless stand-in that says "didn't work", which every caller already copes with.
if (!function_exists('ini_set')) { function ini_set(string $o, $v) { return false; } }
if (!function_exists('set_time_limit')) { function set_time_limit(int $s): bool { return false; } }
if (!function_exists('ignore_user_abort')) { function ignore_user_abort(?bool $on = null): int { return 0; } }
if (!function_exists('disk_free_space')) { function disk_free_space(string $d) { return false; } }
if (!function_exists('getmypid')) { function getmypid() { static $n = null; return $n ??= random_int(100000, 999999); } }   // only used to make temporary file names unique
if (!function_exists('chmod')) { function chmod(string $f, int $m): bool { return false; } }
if (!function_exists('fsockopen')) { function fsockopen(...$a) { return false; } }
if (!function_exists('stream_socket_client')) { function stream_socket_client(...$a) { return false; } }
if (PHP_SAPI !== 'cli') @ini_set('display_errors', '0');
const STATION_FIELDS = ['source', 'name', 'region', 'country', 'cc', 'lat', 'lon', 'tz', 'model', 'horizon', 'airport', 'jma_feed', 'jma_area', 'jma_snow', 'jma_precip', 'live'];
const JMA_FEED_RE = '#^https://www\.jma\.go\.jp/bosai/warning/data/r8/\d{6}\.json$#';
// Where CumulusMX's live file already is on this server (2027-01-01): '' = the usual data/realtimegauges.txt, else a path from this site's folder
// (../default/realtimegauges.txt) or a full one. A folder gets the file name added. null = not usable: only a file with exactly this name may be
// chosen, and no web or stream addresses (http://, php://), so it can't be pointed at anything else. live_check() in lib/livefile.php looks at the file itself.
function station_live_path(string $p): ?string {
  $p = str_replace('\\', '/', trim($p)); if ($p === '') return '';
  if (strlen($p) > 300 || !preg_match('//u', $p) || preg_match('/[<>&"`\x00-\x1F\x7F]/', $p) || str_starts_with($p, '//') || strpos((string)preg_replace('#^[A-Za-z]:/#', '', $p), ':') !== false) return null;
  if (!preg_match('/\.txt$/i', $p)) $p = rtrim($p, '/') . '/realtimegauges.txt';
  if (basename($p) !== 'realtimegauges.txt') return null;
  $p = (string)preg_replace('#^(\./)+#', '', $p); return $p === 'data/realtimegauges.txt' ? '' : $p;
}
function station_live_full(string $p): string { return $p === '' ? dirname(__DIR__) . '/data/realtimegauges.txt' : (preg_match('#^(/|[A-Za-z]:/)#', $p) ? $p : dirname(__DIR__) . '/' . $p); }
// CumulusMX's live file: every server-side reader goes through this, never through data/realtimegauges.txt directly
function station_cmx_file(): string { return station_live_full(STATION_LIVE_PATH); }
// Checks every value (the names reach the page's HTML, so no < > & " or control characters). Returns [clean values, [field => what is wrong]]
function station_check(array $in): array {
  $o = []; $bad = []; $t = fn($k) => is_scalar($in[$k] ?? null) ? trim((string)$in[$k]) : '';
  foreach (['name' => ['the name', 60], 'region' => ['the region', 60], 'country' => ['the country', 60], 'model' => ['the station model', 60], 'horizon' => ['the skyline text', 80]] as $k => [$nm, $max]) {
    $o[$k] = $t($k);
    if (!preg_match('//u', $o[$k]) || (int)preg_match_all('/./su', $o[$k]) > $max) $bad[$k] = "Please keep $nm to $max characters or fewer.";
    elseif (preg_match('/[<>&"`\x00-\x1F\x7F]/', $o[$k])) $bad[$k] = 'Please leave out < > & " and line breaks.';
  }
  $o['source'] = in_array($t('source'), ['none', 'link'], true) ? $t('source') : 'cumulus';   // anything else, also a file saved before this existed = a CumulusMX station
  if ($o['name'] === '') $bad['name'] = 'Please type a name.';
  foreach (['lat' => ['latitude', 90], 'lon' => ['longitude', 180]] as $k => [$nm, $max]) {
    $v = $t($k); $o[$k] = is_numeric($v) ? round((float)$v, 2) : 0.0;      // 0.01° (about 1 km): the page is public, so never the exact house
    if (!is_numeric($v) || abs((float)$v) > $max) $bad[$k] = "The $nm must be a number from -$max to $max.";
  }
  $o['tz'] = $t('tz'); if (!in_array($o['tz'], timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)) $bad['tz'] = 'Please pick a time zone from the list, such as Europe/London.';
  $o['cc'] = strtoupper($t('cc')); if (!preg_match('/^[A-Z]{2}$/', $o['cc'])) $bad['cc'] = 'Please use the two-letter country code, such as US or JP.';
  $o['airport'] = strtoupper($t('airport')); if ($o['airport'] !== '' && !preg_match('/^[A-Z0-9]{4}$/', $o['airport'])) $bad['airport'] = 'An airport code has four letters or digits, such as KJFK.';
  $jp = $o['cc'] === 'JP';                                                  // JMA's data is for stations in Japan only
  $o['jma_feed'] = $jp ? $t('jma_feed') : ''; if ($o['jma_feed'] !== '' && !preg_match(JMA_FEED_RE, $o['jma_feed'])) $bad['jma_area'] = 'That is not a JMA warning feed address.';
  $o['jma_area'] = $jp ? $t('jma_area') : ''; if ($o['jma_area'] !== '' && !preg_match('/^\d{7}$/', $o['jma_area'])) $bad['jma_area'] = 'A JMA town code has seven digits.';
  foreach (['jma_snow', 'jma_precip'] as $k) { $o[$k] = $jp ? $t($k) : ''; if ($o[$k] !== '' && !preg_match('/^\d{5}$/', $o[$k])) $bad[$k] = 'A JMA station number has five digits.'; }
  $lp = station_live_path($t('live')); $o['live'] = $lp ?? $t('live');
  if ($lp === null) $bad['live'] = 'The file must be named realtimegauges.txt (not realtime.txt), and the path must be one on this server, such as ../default/realtimegauges.txt.';
  return [$o, $bad];
}
function station_file(): string { return dirname(__DIR__) . '/admin_data/station.json'; }
// The saved station, or null (none saved, unreadable, or a value that doesn't pass: then the settings files count)
function station_saved(): ?array {
  $f = station_file(); if (!is_file($f)) return null;
  $j = json_decode((string)@file_get_contents($f), true); if (!is_array($j)) return null;
  [$o, $bad] = station_check($j); return $bad ? null : $o;
}
// Without a station the home page asks wx.php / pws.php / tide.php for its own position: those requests are the owner's, not a visitor's
// (they may use the share of the limits kept back for the home page, and no per-visitor limit applies)
function place_is_home(float $lat, float $lon): bool { return !STATION_LIVE && abs($lat - STATION_LAT) < .006 && abs($lon - STATION_LON) < .006; }
if (!defined('STATION_LAT')) {
  $__st = require dirname(__DIR__) . '/station_config.php'; $__sv = station_saved();
  define('STATION_SAVED', $__sv !== null);
  define('STATION_UNSET', $__sv === null && ($__st['name'] ?? '') === 'Fujisato' && (float)$__st['lat'] === 40.30 && (float)$__st['lon'] === 140.27);
  define('STATION_LIVE', ($__sv['source'] ?? '') !== 'none');
  define('STATION_SRC', (string)($__sv['source'] ?? 'cumulus'));
  define('STATION_LIVE_PATH', (string)($__sv['live'] ?? ''));
  if ($__sv) {
    $__st = ['name' => $__sv['name'], 'lat' => $__sv['lat'], 'lon' => $__sv['lon'], 'timezone' => $__sv['tz'], 'jma_feed' => $__sv['jma_feed'], 'jma_area' => $__sv['jma_area'],
      'jma_snow' => $__sv['jma_snow'], 'jma_precip' => $__sv['jma_precip'],
      'user_agent' => (trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($__sv['name'])), '-') ?: 'pws') . '-weather-page'] + $__st;   // outside services see this site's own name, not the download's
  }
  define('STATION_NAME', (string)($__st['name'] ?? 'Weather station'));
  define('STATION_LAT', (float)$__st['lat']);
  define('STATION_LON', (float)$__st['lon']);
  define('STATION_PLACE', sprintf('%.2f,%.2f', STATION_LAT, STATION_LON));
  define('STATION_TZ', (string)($__st['timezone'] ?? 'UTC'));
  define('PWS_UA_NAME', (string)($__st['user_agent'] ?? 'pws-weather-page'));
  define('PWS_UA', 'User-Agent: ' . PWS_UA_NAME . "\r\n");
  define('JMA_FEED', (string)($__st['jma_feed'] ?? ''));
  define('JMA_AREA', (string)($__st['jma_area'] ?? ''));
  define('JMA_SNOW', preg_match('/^\d{5}$/', (string)($__st['jma_snow'] ?? '')) ? (string)$__st['jma_snow'] : '');       // AMeDAS station numbers (lib/jmasnow.php); '' = off
  define('JMA_PRECIP', preg_match('/^\d{5}$/', (string)($__st['jma_precip'] ?? '')) ? (string)$__st['jma_precip'] : '');
  define('ADMIN_PW_MIN', max(8, (int)($__st['admin_pw_min'] ?? 8)));   // never below 8, whatever the file says
  $__af = $__st['admin_from'] ?? 'home';
  $__ac = json_decode((string)@file_get_contents(dirname(__DIR__) . '/admin_data/access.json'), true);   // asked when the admin account was made from outside the home network (2026-12-16)
  if (is_array($__ac) && isset($__ac['from'])) $__af = $__ac['from'];
  define('ADMIN_FROM', $__af === 'anywhere' ? 'anywhere' : (is_array($__af) ? array_values(array_filter(array_map('strval', $__af), fn($r) => (bool)preg_match('~^[0-9a-fA-F.:]+(/\d{1,3})?$~', $r))) : 'home'));
  unset($__st, $__sv, $__af, $__ac);
}
// The file holding the station's live reading (realtimegauges.txt's shape): the Station link's own while that is the source and has sent within 5 minutes,
// else CumulusMX's (so a quiet link falls back by itself while CumulusMX still uploads; live.php does the same for the page).
function station_live_file(): string {
  $root = dirname(__DIR__); $cmx = station_cmx_file(); if (STATION_SRC !== 'link') return $cmx;
  $lk = "$root/admin_data/push-live.json"; clearstatcache(); $lm = is_file($lk) ? (int)filemtime($lk) : 0; $cm = @is_file($cmx) ? (int)@filemtime($cmx) : 0;
  return $lm < time() - 300 && $cm > $lm ? $cmx : $lk;
}
