<?php
// Builds the strike map's background by hand: coastline, state/prefecture borders and towns around the station, from OpenStreetMap
// (lib/ltmap.php, saved as lightning_data/map.json). Usually NOT needed: the every-minute task (tools/lightning_watch.php) builds it by
// itself when it is missing or the station has moved (2026-12-05). Use this to build it at once, or to see what was found:
//   php /volume1/web/pws/tools/build_lightning_map.php        (-v prints the coast lines, borders and town names found)
// Any PHP works (no database needed). Command line only (tools/.htaccess blocks the web).
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
ini_set('serialize_precision', '-1'); ini_set('memory_limit', '512M');
require_once dirname(__DIR__) . '/lib/ltmap.php';
$r = ltmap_build(in_array('-v', $argv, true));
if (!$r['ok']) { fwrite(STDERR, 'build_lightning_map: ' . $r['msg'] . "\n"); exit(1); }
echo $r['msg'] . "\n";
