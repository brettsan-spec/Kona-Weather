<?php
// Copy this file to windy_config.php (same folder) and paste your Windy Stations API key (stations.windy.com, Keys).
// Used by pws.php (nearest Open-data personal weather station for a visitor's place, Now card) and lib/lists.php (the station list, renewed daily by tools/every_minute.php).
// windy_config.php is blocked from the web by .htaccess and is not part of the repo (.gitignore).
if (!defined('WINDY_API')) { http_response_code(403); exit; }   // blocks opening this file directly in a browser
return [
  'api_key' => 'PASTE_YOUR_WINDY_API_KEY',
  // Station ids whose operators asked to be removed (Windy's condition): never shown, left out of the list. Then run tools/windy_purge.php <id>.
  'exclude' => [],
];
