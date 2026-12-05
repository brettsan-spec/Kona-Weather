<?php
/* =============================================================================
   hit.php — receives the page's anonymous messages for the admin area's Visitors page (owner's request 2026-12-05): "page viewed",
   "place looked at" and "a script failed" (site-early.js). POST only, at most 4 KB of JSON, always answers 204 (no content), so it
   tells a caller nothing. Counting and every check are in lib/visits.php. No outside service is called.
   Only from this site's own pages: a browser posting from another site (Origin / Sec-Fetch-Site) is ignored.
   ============================================================================= */
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex'); header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$orig = (string)($_SERVER['HTTP_ORIGIN'] ?? ''); $site = (string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');
$same = ($orig === '' || strtolower((string)parse_url($orig, PHP_URL_HOST) . (parse_url($orig, PHP_URL_PORT) ? ':' . parse_url($orig, PHP_URL_PORT) : '')) === $host)
     && ($site === '' || $site === 'same-origin');
if ($same) {
  $in = json_decode((string)file_get_contents('php://input', false, null, 0, 4096), true);
  if (is_array($in)) { try { require __DIR__ . '/lib/visits.php'; vis_hit($in); } catch (Throwable $e) { /* counting must never break anything */ } }
}
http_response_code(204);
