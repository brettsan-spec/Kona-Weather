<?php
/* =============================================================================
   station-in.php — the address a weather station SENDS its readings to (our own data interface; 2026-12-24, first step: test mode).
   https://<site>/station-in.php?k=<code>  or  …/station-in.php/<code>  (for consoles whose path box takes no "?"), GET, POST or PUT (the WiFiLogger).
   The code is made on the admin area's "Station link" page; without it, or with a wrong one, the answer is 404 and nothing is kept.
   Formats and what is worked out: see lib/pushin.php. A JSON body (the WiFiLogger's "WFLEXP JSON" export, 2026-12-26) or a form field holding
   JSON is read as well, and the last few messages are kept as they came (private details blanked) for the admin page. Plain http is allowed on purpose: Ecowitt and Ambient consoles can't send https.
   Answers "success" (what Weather Underground-style senders expect). Never cached, not for search engines.
   ============================================================================= */
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'POST', 'PUT'], true)) { http_response_code(405); echo "Method not allowed\n"; exit; }   // PUT: the WiFiLogger2 sends its JSON that way (seen 2026-12-26)
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) { http_response_code(413); echo "Too large\n"; exit; }
require_once __DIR__ . '/lib/pushin.php';
$path = trim((string)($_SERVER['PATH_INFO'] ?? ''), '/'); $path = preg_match('/^[A-Fa-f0-9]{32}$/', $path) ? $path : '';
$body = (string)@file_get_contents('php://input', false, null, 0, 16384);
$st = push_receive(array_merge($_GET, $_POST, push_json($body, $_POST)), $path, ['m' => (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'), 'ct' => (string)($_SERVER['CONTENT_TYPE'] ?? ''), 'q' => (string)($_SERVER['QUERY_STRING'] ?? ''), 'b' => $body]);
$out = $st === 200 ? "success\n" : "Not found\n"; http_response_code($st);
if ($st !== 200) { echo $out; exit; }
// Answer the station first, then pass the reading on to the weather sites chosen on the admin Uploads page (lib/uploads.php, 2026-12-29)
ignore_user_abort(true); @set_time_limit(60); header('Content-Length: ' . strlen($out)); header('Connection: close'); echo $out;
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request(); else { while (ob_get_level()) ob_end_flush(); flush(); }
try { require_once __DIR__ . '/lib/uploads.php'; up_run(); } catch (Throwable $e) {}
