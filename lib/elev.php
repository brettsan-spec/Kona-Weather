<?php
// lib/elev.php — height of a place above the sea in metres (Open-Meteo elevation, free, kept 30 days), or null. Used by pws.php (is a nearby
// station at about the same height?) and lib/jmasnow.php (snow depth changes quickly with height). $la / $lo = 'sprintf %.2f' strings. Web-blocked.
require_once __DIR__ . '/station.php'; require_once __DIR__ . '/cache.php';
function place_elev(string $la, string $lo): ?float {
  $el = cache_remember("om:elev:$la,$lo", 'openmeteo', function () use ($la, $lo) {
    $r = @file_get_contents("https://api.open-meteo.com/v1/elevation?latitude=$la&longitude=$lo", false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
    $j = is_string($r) ? json_decode($r, true) : null;
    return isset($j['elevation'][0]) ? [json_encode(['e' => (float)$j['elevation'][0]]), 30 * 86400] : null;
  });
  return $el ? (json_decode($el['body'], true)['e'] ?? null) : null;
}
