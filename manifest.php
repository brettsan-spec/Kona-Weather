<?php
/* =============================================================================
   manifest.php — the web app manifest, so visitors can add the page to their phone's home screen or install it on a computer
   (release 1.4.0, 2026-12-24). Basic on purpose: nothing is stored for offline use and the page always loads fresh (sw.js, since
   2026-12-31, only shows phone alerts, for visitors who switched them on). Name and description in the page's language (?lang=xx, as index.php links it; else the visitor's browser), from
   the same texts as the page title (lib/seo.php). Icons follow the station's season, like the favicon; a phone keeps the one it
   got when the page was added. Relative addresses, so it works in a folder such as /pws/. No input besides ?lang, no outside calls.
   ============================================================================= */
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=86400');   // the name rarely changes; a day is soon enough for a new season's icon
try {
  require __DIR__ . '/lib/seo.php';
  $site = seo_site(); [$l] = seo_lang($site['lang']); $st = seo_station(); $tx = seo_texts($l, $st);
  $name = $tx['title']; $short = seo_short($l, $tx['name']); $desc = $tx['desc']; $tag = seo_tag($l); $se = seo_season();
} catch (Throwable $e) { $name = 'Weather'; $short = 'Weather'; $desc = ''; $tag = 'en'; $se = 'summer'; }
$ic = 'modern-assets/icons/app-' . $se;
echo json_encode([
  'id' => './', 'start_url' => './', 'scope' => './',
  'name' => $name, 'short_name' => $short, 'description' => $desc, 'lang' => $tag, 'dir' => 'ltr',
  'display' => 'standalone',                         // its own window, without the browser's address bar
  'background_color' => '#090d16', 'theme_color' => '#090d16',   // the dark page colour (base.css --bg1): the splash screen and the bar above the page
  'icons' => [
    ['src' => "$ic-192.png", 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
    ['src' => "$ic-512.png", 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
    ['src' => "$ic-mask-512.png", 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],   // square, edge to edge: Android cuts its own shape
  ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
