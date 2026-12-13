<?php
/* =============================================================================
   feedback.php — receives one message from the page's "Send feedback" form (widgets/feedback.js; owner's choice 2026-12-13).
   POST only, at most 8 KB of JSON {k kind, m message, e e-mail (optional), w hidden box, ms time the form was open, l language,
   pl place shown, v version, dv phone/tablet/computer, th theme, u units}. Answers {"ok":true} or {"ok":false,"err":"…"}.
   Checks and storage are in lib/feedback.php; the owner reads the messages in the admin area (Feedback page). No outside service is called.
   Only from this site's own pages (vis_same_site, strict: a message without Origin / Sec-Fetch-Site didn't come from a browser).
   ============================================================================= */
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex'); header('X-Content-Type-Options: nosniff'); header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit('{"ok":false,"err":"bad"}'); }
$res = 'nofolder';
try {
  require __DIR__ . '/lib/feedback.php';
  if (!vis_same_site(true)) $res = 'bad';
  else { $in = json_decode((string)file_get_contents('php://input', false, null, 0, 8192), true); $res = is_array($in) ? fb_add($in) : 'bad'; }
} catch (Throwable $e) { $res = 'nofolder'; }
// a robot is told it worked, so it learns nothing about the checks
echo json_encode($res === 'ok' || $res === 'robot' ? ['ok' => true] : ['ok' => false, 'err' => $res]);
