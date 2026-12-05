<?php
// Loads station_config.php once and turns it into constants, so every proxy (and code inside its functions) can use them:
// STATION_NAME, STATION_LAT, STATION_LON, STATION_PLACE ("40.30,140.27" for Xweather), STATION_TZ, PWS_UA_NAME, PWS_UA (a ready User-Agent
// header line), JMA_FEED, JMA_AREA, JMA_SNOW / JMA_PRECIP (AMeDAS station numbers for snow and precipitation), ADMIN_PW_MIN (shortest admin password, at least 8) and ADMIN_FROM ('home', 'anywhere' or a list of
// addresses/ranges; anything unrecognised counts as 'home'). Web-blocked by lib/.htaccess.
if (!defined('STATION_LAT')) {
  $__st = require dirname(__DIR__) . '/station_config.php';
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
  define('ADMIN_FROM', $__af === 'anywhere' ? 'anywhere' : (is_array($__af) ? array_values(array_filter(array_map('strval', $__af), fn($r) => (bool)preg_match('~^[0-9a-fA-F.:]+(/\d{1,3})?$~', $r))) : 'home'));
  unset($__st, $__af);
}
