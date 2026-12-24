<?php
/* =============================================================================
   station-in.php — the address a weather station SENDS its readings to (our own data interface; 2026-12-24, first step: test mode).
   https://<site>/station-in.php?k=<code>  or  …/station-in.php/<code>  (for consoles whose path box takes no "?"), GET or POST.
   The code is made on the admin area's "Station link" page; without it, or with a wrong one, the answer is 404 and nothing is kept.
   Formats and what is worked out: see lib/pushin.php. Plain http is allowed on purpose: Ecowitt and Ambient consoles can't send https.
   Answers "success" (what Weather Underground-style senders expect). Never cached, not for search engines.
   ============================================================================= */
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'POST'], true)) { http_response_code(405); echo "Method not allowed\n"; exit; }
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) { http_response_code(413); echo "Too large\n"; exit; }
require_once __DIR__ . '/lib/pushin.php';
$path = trim((string)($_SERVER['PATH_INFO'] ?? ''), '/'); $path = preg_match('/^[A-Fa-f0-9]{32}$/', $path) ? $path : '';
$st = push_receive(array_merge($_GET, $_POST), $path);
http_response_code($st); echo $st === 200 ? "success\n" : "Not found\n";
