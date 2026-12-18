<?php
/* =============================================================================
   lib/fcsource.php — which forecast the home page shows (owner's request 2026-12-18). Web-blocked by lib/.htaccess.
   Chosen on the admin area's Forecast check page, kept in admin_data/site.json: "fc" { "src": "", "quiet": "" }
     src    '' = the site's usual forecast (Xweather with a key, else Open-Meteo's best match), or 'jma' | 'ecmwf' | 'gfs' (one model through
            Open-Meteo, served by /forecast.php). A site whose Xweather key goes away or comes back needs no change here.
     quiet  'Y-m-d' = no "another forecast is closer" notice before this day (set for 30 days by Switch, a manual change, or Not now)
   Only the owner's own place: visitors' places keep their usual forecast, because the scores are measured at the station only.
   ============================================================================= */
const FCS_MODELS = [                                                       // Open-Meteo's model name, the name the page shows
  'jma'   => ['jma_seamless', 'JMA'],
  'ecmwf' => ['ecmwf_ifs025', 'ECMWF'],
  'gfs'   => ['gfs_seamless', 'GFS (NOAA)'],
];
const FCS_QUIET_DAYS = 30;
function site_clean_fc($f): array {
  $s = is_array($f) ? ($f['src'] ?? '') : ''; $q = is_array($f) ? ($f['quiet'] ?? '') : '';
  return ['src' => is_string($s) && isset(FCS_MODELS[$s]) ? $s : '', 'quiet' => is_string($q) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $q) ? $q : ''];
}
function fcs_saved(): array {
  $f = dirname(__DIR__) . '/admin_data/site.json'; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  return site_clean_fc(is_array($j) ? ($j['fc'] ?? []) : []);
}
// The source in the forecast log's own names (lib/fclog.php FC_SRC): what the page shows now, so what the others are compared with
function fcs_default(): string { require_once __DIR__ . '/secrets.php'; return secrets_xw_set() ? 'xw' : 'om'; }
function fcs_current(): string { return fcs_saved()['src'] ?: fcs_default(); }
const FCS_NAMES = ['xw' => 'Xweather', 'om' => 'Open-Meteo\'s best match', 'jma' => 'JMA', 'ecmwf' => 'ECMWF', 'gfs' => 'GFS (NOAA)'];
