<?php
// Copy this file to windy_config.php (same folder) and paste your Windy Stations API key (stations.windy.com, Keys).
// Used to read Open-data personal weather stations near a visitor's place (planned; not used by the page yet).
// windy_config.php is blocked from the web by .htaccess and is not part of the repo (.gitignore).
if (!defined('WINDY_API')) { http_response_code(403); exit; }   // blocks opening this file directly in a browser
return [
  'api_key' => 'PASTE_YOUR_WINDY_API_KEY',
];
