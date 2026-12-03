<?php
// Lightning log for the home station (owner's request 2026-12-03): every strike Xweather reports within 50 km of the station is
// saved once (by its id) in the pws_cache database, together with each check that was made, so the page can say "140 in the last
// hour · 312 today" and the data stays for later analysis (storm days, months, directions, cloud-to-ground share). Tables
// lightning_strike and lightning_check (tools/cache_setup.sql) are never cleaned up: a busy year is only a few MB.
// Xweather's standard plan only gives the last 5 minutes, so strikes are counted only while someone checks: the page (while thunder
// is possible) or the NAS task tools/lightning_watch.php. lightning_check says which minutes were covered, so totals stay honest.
// Visitor places are not logged (nobody checks for them while the page is closed). Used by xweather.php and tools/lightning_watch.php.
// Every function quietly does nothing when the database or the tables are missing (e.g. on the owner's PC).

// Save the strikes of one Xweather /lightning/closest answer ($r = its 'response' list) and the check itself.
function lt_record(array $r, string $src): void {
  if (!($db = cache_db())) return;
  try {
    $ins = $db->prepare('INSERT IGNORE INTO lightning_strike (id, ts, lat, lon, km, bearing, type, peak_a, sensors) VALUES (?,?,?,?,?,?,?,?,?)');
    $n = 0;
    foreach ($r as $s) {
      $id = (string)($s['id'] ?? ''); $ts = (int)($s['ob']['timestamp'] ?? 0);
      if ($id === '' || strlen($id) > 40 || $ts <= 0) continue;
      $p = $s['ob']['pulse'] ?? []; $rel = $s['relativeTo'] ?? [];
      $type = strtolower((string)($p['type'] ?? '')); $type = in_array($type, ['cg', 'ic'], true) ? $type : null;
      $ins->execute([$id, $ts, $s['loc']['lat'] ?? null, $s['loc']['long'] ?? null, isset($rel['distanceKM']) ? round((float)$rel['distanceKM'], 1) : null,
                     isset($rel['bearing']) ? (int)round((float)$rel['bearing']) % 360 : null, $type,
                     isset($p['peakamp']) ? (int)round((float)$p['peakamp']) : null, isset($p['numSensors']) ? min(255, (int)$p['numSensors']) : null]);
      $n++;
    }
    // one row per check, also when nothing was found: that is what shows the time was watched
    $db->prepare('INSERT IGNORE INTO lightning_check (ts, found, src) VALUES (?,?,?)')->execute([time(), $n, substr($src, 0, 4)]);
  } catch (Throwable $e) { /* tables not made yet: the live chip still works, only the log is missing */ }
}

// Totals for the page: strikes in the last hour and since local midnight (station time zone), cloud-to-ground share, newest strike,
// and the first check today (the tooltip says counting started then). null when there is no database / no tables.
function lt_tally(): ?array {
  if (!($db = cache_db())) return null;
  try {
    $now = time(); $mid = (new DateTime('today', new DateTimeZone(STATION_TZ)))->getTimestamp();
    $s = $db->prepare("SELECT COUNT(*) n, COALESCE(SUM(type = 'cg'), 0) cg, MAX(ts) last FROM lightning_strike WHERE ts >= ?"); $s->execute([$mid]); $d = $s->fetch(PDO::FETCH_ASSOC);
    $s = $db->prepare('SELECT COUNT(*) FROM lightning_strike WHERE ts >= ?'); $s->execute([$now - 3600]); $h = (int)$s->fetchColumn();
    $s = $db->prepare('SELECT MIN(ts) FROM lightning_check WHERE ts >= ?'); $s->execute([$mid]); $from = $s->fetchColumn();
    return ['hour' => $h, 'today' => (int)$d['n'], 'cg' => (int)$d['cg'], 'last' => $d['last'] ? (int)$d['last'] : null, 'from' => $from ? (int)$from : null, 'at' => $now];
  } catch (Throwable $e) { return null; }
}

// Today's strikes (since local midnight) for the strike map popup (lightning-map.js): [[ts, km, bearing, cg 1/0], ...] oldest first.
// At most 20,000 (the newest; a very big storm day), so the answer stays small enough for a phone (~25 bytes a strike).
function lt_day(): ?array {
  if (!($db = cache_db())) return null;
  try {
    $mid = (new DateTime('today', new DateTimeZone(STATION_TZ)))->getTimestamp();
    $s = $db->prepare('SELECT ts, km, bearing, type FROM lightning_strike WHERE ts >= ? AND km IS NOT NULL AND bearing IS NOT NULL ORDER BY ts DESC LIMIT 20000');
    $s->execute([$mid]); $out = [];
    foreach ($s->fetchAll(PDO::FETCH_NUM) as $r) $out[] = [(int)$r[0], round((float)$r[1], 1), (int)$r[2], $r[3] === 'cg' ? 1 : 0];
    return array_reverse($out);
  } catch (Throwable $e) { return null; }
}

// Strikes saved in the last $sec seconds (the NAS task keeps watching for 30 min after the last one)
function lt_recent(int $sec): int {
  if (!($db = cache_db())) return 0;
  try { $s = $db->prepare('SELECT COUNT(*) FROM lightning_strike WHERE ts >= ?'); $s->execute([time() - $sec]); return (int)$s->fetchColumn(); }
  catch (Throwable $e) { return 0; }
}
