<?php
/* =============================================================================
   tick.php — runs the every-minute task when an outside timer service calls the site's secret timer address (2026-12-24).
   https://<site>/tick.php?k=<32 hex>, made on the admin area's Scheduled task page (lib/tick.php). For hosts whose own cron runs only
   every 15 minutes. Wrong or missing code, or the timer switched off: 404, nothing runs. Right code: answers "OK" at once (timer
   services stop waiting after ~30 s; the task can take longer) and then runs tools/every_minute.php, at most once in 45 seconds and never
   while another run (the server's own task) is busy. Plain text, never cached, not for search engines.
   ============================================================================= */
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
$root = __DIR__; require_once "$root/lib/tick.php";
$t = tick_read(); $k = (string)($_GET['k'] ?? '');
if (!$t || !preg_match('/^[a-f0-9]{32}$/', $k) || !hash_equals($t['key'], $k)) { http_response_code(404); echo "Not found\n"; exit; }
require_once "$root/lib/station.php"; require_once "$root/lib/health.php";
$ago = time() - (int)(health_state()['ran'] ?? 0);
if ($ago < 45) { echo "OK (it ran $ago seconds ago)\n"; exit; }
$lf = "$root/admin_data/every-minute.lock"; $lk = @fopen($lf, 'c') ?: @fopen($lf, 'r');
if ($lk && !flock($lk, LOCK_EX | LOCK_NB)) { echo "OK (a run is busy)\n"; exit; }
header('Content-Length: 3'); header('Connection: close'); echo "OK\n";
ignore_user_abort(true); @set_time_limit(300);                     // the caller may hang up: the run goes on
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request(); else { @ob_flush(); flush(); }
// After the answer has gone, the task's own header() calls (xweather.php) would only add "headers already sent" warnings to the log
set_error_handler(fn($no, $msg) => str_contains($msg, 'headers already sent') || str_contains($msg, 'Cannot modify header'), E_WARNING);
define('EM_VIA', 'web'); $argv = [];
ob_start(fn() => '');                                              // nothing more goes to the timer service
require "$root/tools/every_minute.php";
