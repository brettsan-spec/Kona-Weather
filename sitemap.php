<?php
/* =============================================================================
   sitemap.php — answers /sitemap.xml (.htaccess rewrites it here; owner's request 2026-12-13). lib/seo.php.
   One page in every language that is switched on (?lang=xx), each listing all the others (hreflang), plus the plain address
   (x-default: the page picks the visitor's language). Empty when search engines are switched off on the admin Search page.
   ============================================================================= */
require __DIR__ . '/lib/seo.php';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: max-age=3600');
header('X-Robots-Tag: noindex');
$site = seo_site(); $base = seo_base($site['seo'], (string)($_SERVER['SCRIPT_NAME'] ?? '/sitemap.php')); $on = $site['lang']['on'];
$x = fn($s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
if ($site['seo']['index']) {
  $alt = '';
  if (count($on) > 1) {
    foreach ($on as $c) $alt .= '    <xhtml:link rel="alternate" hreflang="' . $x(seo_tag($c)) . '" href="' . $x(seo_lurl($base, $c)) . '"/>' . "\n";
    $alt .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . $x($base) . '"/>' . "\n";
  }
  echo "  <url>\n    <loc>" . $x($base) . "</loc>\n" . $alt . "  </url>\n";
  if (count($on) > 1) foreach ($on as $c) echo "  <url>\n    <loc>" . $x(seo_lurl($base, $c)) . "</loc>\n" . $alt . "  </url>\n";
}
echo "</urlset>\n";
