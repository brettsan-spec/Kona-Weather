<?php
// Builds the airport list by hand (lib/lists.php airports_build, where the sources and file formats are described). Normally not
// needed: a copy ships with the site and tools/every_minute.php renews it once a month. Command line only:
//   php /path/to/site/tools/build_airports.php           writes airport_data/
//   php tools/build_airports.php --ship                  also renews lib/airports/, the copy that ships with the site (owner's PC, before a release)
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }    // never from the web: it downloads ~17 MB each run
require_once dirname(__DIR__) . '/lib/lists.php';
$r = airports_build(in_array('--ship', $argv, true));
fwrite($r['ok'] ? STDOUT : STDERR, 'build_airports: ' . $r['msg'] . "\n");
exit($r['ok'] ? 0 : 1);
