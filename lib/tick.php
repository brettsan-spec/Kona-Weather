<?php
/* =============================================================================
   lib/tick.php — the outside timer's secret address (2026-12-24, release 1.4.0). Web-blocked by lib/.htaccess.
   Many shared hosts run a "once per minute" cron job only every 15 minutes (Bluehost, found on the owner's test). A free outside timer
   service (cron-job.org and the like) can call https://<site>/tick.php?k=<code> every minute instead; tick.php then runs
   tools/every_minute.php. The code is 32 random hex characters (128 bits), made in the admin area (Scheduled task page), kept in
   admin_data/tick.json {key, made} (0600, web-blocked). No file = switched off: tick.php answers 404 to everyone.
   ============================================================================= */
function tick_file(): string { return dirname(__DIR__) . '/admin_data/tick.json'; }
function tick_read(): array { $j = is_file(tick_file()) ? json_decode((string)@file_get_contents(tick_file()), true) : null; return is_array($j) && preg_match('/^[a-f0-9]{32}$/', (string)($j['key'] ?? '')) ? $j : []; }
function tick_make(): bool {                                         // a new code (the old address stops working at once)
  $f = tick_file(); $t = "$f.tmp" . getmypid();
  if (@file_put_contents($t, json_encode(['key' => bin2hex(random_bytes(16)), 'made' => time()])) === false || !@rename($t, $f)) { @unlink($t); return false; }
  @chmod($f, 0600); return true;
}
function tick_off(): bool { return !is_file(tick_file()) || @unlink(tick_file()); }
