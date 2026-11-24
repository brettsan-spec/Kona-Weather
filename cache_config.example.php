<?php
// Copy this file to cache_config.php (same folder) and fill in the password you chose in tools/cache_setup.sql.
// cache_config.php is blocked from the web by .htaccess and is not part of the repo (.gitignore).
// This is the read/WRITE account for the pws_cache database only; stats_config.php keeps the read-only history account.
if (!defined('CACHE_API')) { http_response_code(403); exit; }   // blocks opening this file directly in a browser

return [
  'dsn'   => 'mysql:host=localhost;dbname=pws_cache;charset=utf8mb4',  // same host as in stats_config.php
  'user'  => 'pws_cache_rw',
  'pass'  => 'your-cache-db-password',
  'salt'  => 'any-long-random-text',   // scrambles visitors' internet addresses in the rate_ip table; make up your own
  'debug' => false,   // true ONLY while troubleshooting: shows the real error in the browser
];
