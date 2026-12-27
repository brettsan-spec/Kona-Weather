<?php
/* =============================================================================
   index.php — the dashboard's front door (owner's request 2026-12-13: search engines and link previews).
   Sends index.html with its <head> filled in by lib/seo.php for search engines and chat apps that read only the HTML
   (title, description, canonical, hreflang, Open Graph, JSON-LD, robots) and the heading / footer line already written,
   in the visitor's language. The page's own scripts are unchanged and still draw everything; index.html stays a complete page
   on its own (opened directly it simply lacks these tags). .htaccess: DirectoryIndex index.php index.html.
   Only exact, known pieces of index.html are replaced; one that has been edited away is left alone. No outside calls.
   ============================================================================= */
// A fresh download (release zip, no admin account, the example place still in the files): point the owner to the setup guide (2026-12-16)
if (is_file(__DIR__ . '/release.json') && !is_file(__DIR__ . '/admin_data/account.json')) {
  require_once __DIR__ . '/lib/station.php';
  if (STATION_UNSET) {
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
    exit('<!DOCTYPE html><html lang="en" class="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Weather page: not set up yet</title>'
      . '<link rel="icon" href="favicon.ico"><link rel="stylesheet" href="modern-assets/css/fonts.css"><link rel="stylesheet" href="admin/assets/admin.css"></head><body><main class="awrap wzhello"><section class="acard">'
      . '<h1>This weather page isn\'t set up yet</h1><p>If it is yours, the setup guide takes about five minutes: your admin account, your town, and where your weather comes from.</p>'
      . '<p><a class="abtn aprimary" href="admin/">Set up this page</a></p></section></main></body></html>');
  }
}
$html = (string)@file_get_contents(__DIR__ . '/index.html');
if ($html === '') { http_response_code(500); exit('index.html is missing'); }
$html = str_replace("\r\n", "\n", $html);   // Windows line ends (an editor, or Git's autocrlf) made the pieces below miss, 2026-12-23: no title or description
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');   // like .htaccess does for index.html: new ?v= tags are seen at once
try {
  require __DIR__ . '/lib/seo.php';
  $site = seo_site(); $on = $site['lang']['on'];
  [$l, $explicit] = seo_lang($site['lang']);
  $st = seo_station(); $tx = seo_texts($l, $st);
  $base = seo_base($site['seo']);
  $plain = seo_plain(); $index = $site['seo']['index'] && $plain;
  if ($plain && !request_is_home()) seo_seen_note(seo_base(['url' => ''] + $site['seo']));   // the address outsiders use, for the admin Search page
  header('Vary: Accept-Language');
  $rep = [
    '<html lang="en" class="">' => '<html lang="' . seo_h(seo_tag($l)) . '" class="">',
    "<title>Weather</title>\n" => '<title>' . seo_h($tx['title']) . "</title>\n" . seo_head($l, $explicit && $plain, $base, $index, $on, $tx, $st),
    '<link rel="canonical" href="./">' . "\n" => '',
    '<span id="station">Weather station</span>' => '<span id="station">' . seo_h($tx['place']) . '</span>',
    '<span id="nowtitle">Now</span>' => '<span id="nowtitle">' . seo_h($tx['now']) . '</span>',
    // the station model, as app.js showPlace() writes it: added later it widened the chip and moved the whole page down 34 px on phones
    '<span id="stmodel">CumulusMX</span>' => '<span id="stmodel">' . seo_h(defined('STATION_SRC') && STATION_SRC === 'link' ? ($st['model'] !== '' ? $st['model'] : 'Weather station')   // the station sends directly: no CumulusMX
      : ($st['model'] !== '' ? $st['model'] . ' • ' : '') . 'CumulusMX') . '</span>',
    '<span id="plwtxt" class="plwtxt"></span>' => '<span id="plwtxt" class="plwtxt">' . seo_h($tx['welcome']) . '</span>',
    '<p id="nojs" class="g p-4 text-center">' . SEO_NOJS . '</p>' => '<p id="nojs" class="g p-4 text-center">' . seo_h($tx['nojs']) . '</p>',
    // add to home screen (manifest.php): the name in this language, the season's iPhone icon, the short name under it
    '<link rel="manifest" href="manifest.php">' => '<link rel="manifest" href="manifest.php?lang=' . rawurlencode($l) . '">',
    '<link rel="apple-touch-icon" href="modern-assets/icons/app-summer-180.png">' => '<link rel="apple-touch-icon" href="modern-assets/icons/app-' . seo_season() . '-180.png">',
    '<meta name="apple-mobile-web-app-title" content="Weather">' => '<meta name="apple-mobile-web-app-title" content="' . seo_h(seo_short($l, $tx['name'])) . '">',
    '<div class="hereonly" id="ftabout"></div>' => '<div class="hereonly" id="ftabout">' . seo_h($tx['desc']) . '</div>',
  ];
  $html = strtr($html, $rep);
} catch (Throwable $e) { /* never let the extras stop the page itself */ }
$etag = '"' . substr(md5($html), 0, 16) . '"';
header('ETag: ' . $etag);
if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) { http_response_code(304); exit; }
echo $html;
