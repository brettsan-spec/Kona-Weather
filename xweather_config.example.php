<?php
// Copy this file to xweather_config.php (same folder) and fill in the two values from your Xweather dashboard.
// Used by both aeris.php and xweather.php.
// xweather_config.php must never be readable from the web (the .htaccess blocks it) and is not part of the repo (.gitignore).
return [
  'client_id'     => 'PASTE_YOUR_CLIENT_ID',
  'client_secret' => 'PASTE_YOUR_CLIENT_SECRET',
  'place'         => '40.30,140.27',     // the station; fixed so the proxy can't be used as an open relay
  // 'roadPlace'  => '40.20118,140.14220', // optional: the road location for xweather.php?a=roads
];
