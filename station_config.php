<?php
// Station settings for the PHP files: where the weather station is and how this site names itself to outside services.
// No passwords or keys here (those go only in the gitignored *_config.php files), so this file is part of the download.
// The page's own copy of these settings is in modern-assets/js/config.js (CFG.lat / CFG.lon, LOC_HOME.tz, CFG.warnJma):
// keep the two files in step. Read through lib/station.php; blocked from the web by .htaccess.
return [
  'name'       => 'Fujisato',   // short station name, shown in the admin area (the page's own copy is LOC_HOME.name in config.js)
  'lat'        => 40.30,        // station latitude  (north +, south -), same as CFG.lat
  'lon'        => 140.27,       // station longitude (east +, west -),  same as CFG.lon
  'timezone'   => 'Asia/Tokyo', // station time zone (IANA name), same as LOC_HOME.tz; the CumulusMX history is in this zone
  'user_agent' => 'fujisato-weather-page',   // short name sent to outside services (aviationweather.gov asks for a custom one)
  // JMA warning feed for the station's prefecture (Japan only; stations elsewhere use Xweather alerts), same as CFG.warnJma
  'jma_feed'   => 'https://www.jma.go.jp/bosai/warning/data/r8/050000.json',
  // JMA town code inside that feed (Fujisato), same as CFG.warnArea; tools/every_minute.php reads the thunder advisory for it
  'jma_area'   => '0534600',
  // Snow and precipitation from JMA's AMeDAS stations (Japan only; leave both '' elsewhere). Station numbers: see the installation
  // guide ("Snow from JMA"). jma_snow = the nearest station that measures snow depth; jma_precip = the nearest rain gauge (heated in
  // snowy regions, so it still counts precipitation when snow blocks the Davis gauge). Same switch on the page: CFG.snowJma in config.js.
  'jma_snow'   => '32126',      // Takanosu (鷹巣), 12 km
  'jma_precip' => '32071',      // Fujisato (藤里), 3 km
  // shortest admin password allowed (8 or more; the admin login also needs an authenticator code and only opens at home,
  // so 8 meets NIST SP 800-63B for a login with a second factor). Raise it if you like; values under 8 count as 8.
  'admin_pw_min' => 8,
  // Where the admin area (admin/) may be opened from:
  //   'home'      only from the home network the server is on (the safest; right for a NAS or PC at home)
  //   ['203.0.113.7', '198.51.100.0/24']   the home network plus these internet addresses (e.g. your home's fixed address)
  //   'anywhere'  from any address (for rented web space, where you are never on the server's network); the password, the
  //               authenticator code and the lockout still apply, and outside the home network HTTPS is required.
  // The setup guide asks this by itself when the admin account is made from outside, and its answer (admin_data/access.json) wins over this line.
  'admin_from' => 'home',
];
