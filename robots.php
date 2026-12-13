<?php
/* =============================================================================
   robots.php — answers /robots.txt (.htaccess rewrites it here; owner's request 2026-12-13). lib/seo.php.
   Search engines only read robots.txt at the ROOT of a domain: when the dashboard lives in a folder (e.g. /pws/), this file is
   never read there, and the admin Search page shows the lines to add to the domain's own robots.txt instead.
   The admin area and tools/ are left out (they refuse outsiders anyway); everything the page needs to draw (scripts, the small
   PHP answers) stays allowed, because search engines draw the page like a browser. Switching search engines off (admin Search
   page) is done with "noindex" on the page itself, not here: a page blocked here can't be read, so its noindex would be missed.
   ============================================================================= */
require __DIR__ . '/lib/seo.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: max-age=3600');
$site = seo_site(); $base = seo_base($site['seo'], (string)($_SERVER['SCRIPT_NAME'] ?? '/robots.php'));
$dir = (string)parse_url($base, PHP_URL_PATH);
echo "User-agent: *\nDisallow: {$dir}admin/\nDisallow: {$dir}tools/\n";
if ($site['seo']['index']) echo "\nSitemap: {$base}sitemap.xml\n";
