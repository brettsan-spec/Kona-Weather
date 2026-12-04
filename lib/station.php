<?php
// Loads station_config.php once and turns it into constants, so every proxy (and code inside its functions) can use them:
// STATION_NAME, STATION_LAT, STATION_LON, STATION_PLACE ("40.30,140.27" for Xweather), STATION_TZ, PWS_UA_NAME, PWS_UA (a ready User-Agent
// header line), JMA_FEED and JMA_AREA. Web-blocked by lib/.htaccess.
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
  unset($__st);
}
