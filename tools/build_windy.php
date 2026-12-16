<?php
// Builds the list of Windy personal weather stations by hand (lib/lists.php windy_build, where Windy's terms and the file format are
// described). Normally not needed: tools/every_minute.php renews it once a day when a Windy key is set. Command line only, 1-2 minutes:
//   php /path/to/site/tools/build_windy.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }    // never from the web
require_once dirname(__DIR__) . '/lib/lists.php';
$r = windy_build();
fwrite($r['ok'] ? STDOUT : STDERR, 'build_windy: ' . $r['msg'] . "\n");
exit($r['ok'] ? 0 : 1);
