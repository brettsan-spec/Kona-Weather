<?php
/* =============================================================================
   hit.php — receives the page's anonymous messages for the admin area's Visitors page (owner's request 2026-12-05): "page viewed",
   "place looked at" and "a script failed" (site-early.js). POST only, at most 4 KB of JSON, always answers 204 (no content), so it
   tells a caller nothing. Counting and every check are in lib/visits.php. No outside service is called.
   Only from this site's own pages: a browser posting from another site (Origin / Sec-Fetch-Site) is ignored.
   ============================================================================= */
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex'); header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
// Same site? Browsers send Sec-Fetch-Site themselves (a page can't fake it): when present it decides. Otherwise compare Origin with
// the host the visitor used. NOT with Host alone: behind Cloudflare / the NAS's own proxy the server may see an internal name, which made
// every real visit look like another site's (owner's first test, 2026-12-05).
$site = (string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''); $orig = strtolower((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
$hosts = array_filter(array_map(fn($h) => strtolower(trim(explode(',', (string)$h)[0])), [$_SERVER['HTTP_HOST'] ?? '', $_SERVER['HTTP_X_FORWARDED_HOST'] ?? '', $_SERVER['SERVER_NAME'] ?? '']));
$oh = $orig === '' ? '' : (string)parse_url($orig, PHP_URL_HOST) . (parse_url($orig, PHP_URL_PORT) ? ':' . parse_url($orig, PHP_URL_PORT) : '');
$same = $site !== '' ? $site === 'same-origin' : ($orig === '' || in_array($oh, $hosts, true) || in_array(preg_replace('/:\d+$/', '', $oh), array_map(fn($h) => preg_replace('/:\d+$/', '', $h), $hosts), true));
try {
  require __DIR__ . '/lib/visits.php';
  if (!$same) vis_note('othersite');
  else {
    $in = json_decode((string)file_get_contents('php://input', false, null, 0, 4096), true);
    if (!is_array($in)) vis_note('bad'); else vis_note(vis_hit($in), (string)($in['t'] ?? ''));
  }
} catch (Throwable $e) { try { vis_note('error: ' . substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 120)); } catch (Throwable $e2) {} }   // counting must never break anything
http_response_code(204);
