<?php
/* =============================================================================
   lang-custom.php?l=xx — the owner's own wording for one language (admin step 3, 2026-12-04), set in the admin area (Languages).
   Loaded by i18n-early.js right after that language's pack, only when site-settings.php lists xx in SITE.lang.custom.
   Answers "Object.assign(I18N, {...});" from admin_data/lang-xx.json; every entry is re-checked (lang_check: no < > & " the
   English doesn't have, only known {slots}), so a hand-edited file can't put code into the page. No outside calls.
   ============================================================================= */
require __DIR__ . '/admin/lib/lang.php';
$l = (string)($_GET['l'] ?? '');
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
if (!preg_match('/^[a-z]{2}$/', $l) || !lang_code_ok($l)) { http_response_code(400); echo "/* unknown language */\n"; exit; }
$t = lang_custom_read(__DIR__ . '/admin_data/lang-' . $l . '.json');
$body = '/* own wording from the admin area */ Object.assign(I18N, ' . json_encode((object)$t, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ");\n";
$etag = '"' . substr(md5($body), 0, 16) . '"';
header('ETag: ' . $etag);
if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) { http_response_code(304); exit; }
echo $body;
