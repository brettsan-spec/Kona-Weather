<?php
// Copy this file to stats_config.php (same folder) and fill in your database details.
// stats_config.php is blocked from the web by .htaccess and is not part of the repo (.gitignore).
if (!defined('STATS_API')) { http_response_code(403); exit; }   // blocks opening this file directly in a browser

return [
  'dsn'   => 'mysql:host=localhost;dbname=cumuluspws;charset=utf8mb4',  // change host if your DB is not on localhost
  'user'  => 'your_readonly_db_user',
  'pass'  => 'your-db-password',
  'debug' => false,   // true ONLY while troubleshooting: shows the real error in the browser
];
