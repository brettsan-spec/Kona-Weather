<?php
// live.php — the station's live reading for the page when the admin Station page's source is 'link' (2026-12-27): the readings the
// station sends to station-in.php, worked out by lib/pushin.php into realtimegauges.txt's shape (admin_data/push-live.json, web-blocked,
// so it is served from here). core.js points CFG.dataUrl here only in that mode; with CumulusMX the page keeps reading the static file.
// No input. Fallback: when the link has sent nothing for 5 minutes and CumulusMX's own data/realtimegauges.txt is newer, that one is served
// (station_live_file() in lib/station.php, the same rule the server-side readers use). While CumulusMX still uploads (≤ 15 min old), its
// forecast sentence is copied in: a Davis console only sends the forecast RULE number, and the table that turns it into words is
// CumulusMX's (GPL), so it isn't copied here. `src` in the answer = 'link' | 'cumulus' (which file it came from).
// Also used with a CumulusMX station whose live file is elsewhere on this server (Station page, 2027-01-01, lib/livefile.php): the browser can't fetch that one itself.
require __DIR__ . '/lib/livefile.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('X-Content-Type-Options: nosniff');
$f = station_live_file(); $cmx = station_cmx_file();
$j = STATION_LIVE ? live_read($f) : null;
if (!is_array($j)) { http_response_code(404); echo '{"ok":false}'; exit; }
$j['src'] = $f === $cmx ? 'cumulus' : 'link';
if ($j['src'] === 'link' && trim((string)($j['forecast'] ?? '')) === '' && (int)@filemtime($cmx) > time() - 900) {
  $c = json_decode((string)@file_get_contents($cmx), true);
  if (is_array($c) && is_string($c['forecast'] ?? null)) $j['forecast'] = $c['forecast'];
}
echo json_encode($j, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
