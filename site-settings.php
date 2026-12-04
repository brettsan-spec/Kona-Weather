<?php
/* =============================================================================
   site-settings.php — hands the admin area's public settings to the page (admin step 2, 2026-12-04).
   Loaded by index.html in <head> as a classic script: answers "var SITE = {...};" built from admin_data/site.json,
   with only the parts the page needs (site_public(): card layout, languages on + default + which have own wording) and only
   known ids (site_clean_cards(), site_clean_lang()). No input, no outside calls.
   Without a saved file (fresh install, admin area never used) it answers the default layout.
   Small and re-checked on every load (ETag), so a change in the admin area shows on the next page load.
   ============================================================================= */
require __DIR__ . '/admin/lib/site.php';
$f = __DIR__ . '/admin_data/site.json';
$s = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
$s = is_array($s) ? $s : [];
$body = '/* site settings from the admin area */ var SITE = ' . json_encode(site_public($s, __DIR__ . '/admin_data'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ";\n";
$etag = '"' . substr(md5($body), 0, 16) . '"';
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
header('ETag: ' . $etag);
if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) { http_response_code(304); exit; }
echo $body;
