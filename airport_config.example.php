<?php
// Copy this file to airport_config.php (same folder) only when you want REAL flight delays for the home airport (RJSR) from
// FlightAware AeroAPI. Not used yet: airport.php?a=delays answers "not configured" until this is filled in and that part is built.
// airport_config.php is blocked from the web by .htaccess and is not part of the repo (.gitignore).
if (!defined('AIRPORT_API')) { http_response_code(403); exit; }   // blocks opening this file directly in a browser

return [
  'aeroapi_key' => '',      // FlightAware AeroAPI key (paid per query; the page would ask for RJSR only, cached)
];
