<?php
// Lightning log for the home station (owner's request 2026-12-03): every strike Xweather reports within 50 km of the station is
// saved once (by its id) in the pws_cache database, together with each check that was made, so the page can say "140 in the last
// hour · 312 today" and the data stays for later analysis (storm days, months, directions, cloud-to-ground share). Tables
// lightning_strike and lightning_check (tools/cache_setup.sql) are never cleaned up: a busy year is only a few MB.
// Xweather's standard plan only gives the last 5 minutes, so strikes are counted only while someone checks: the page (while thunder
// is possible) or the NAS task tools/lightning_watch.php. lightning_check says which minutes were covered, so totals stay honest.
// Visitor places are not logged (nobody checks for them while the page is closed). Used by xweather.php and tools/lightning_watch.php.
// Every function quietly does nothing when the database or the tables are missing (e.g. on the owner's PC).
// History (2026-12-05): lt_range() / lt_best() for past days in the strike map popup and the Records panel's "Most lightning" row.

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

// ---------------- History (owner's request 2026-12-05): the strike map popup can show any past day or period ----------------
// Station-zone day 'YYYY-MM-DD' → [start, end) in Unix seconds (daylight saving included)
function lt_day_bounds(string $d): array { $tz = new DateTimeZone(STATION_TZ); $a = new DateTime($d, $tz); $b = (clone $a)->modify('+1 day'); return [$a->getTimestamp(), $b->getTimestamp()]; }
// Local date and hour of a time; the zone's offset is looked up once per hour of time, so 100,000 strikes stay quick
function lt_local(int $ts, array &$memo): array {
  $h = intdiv($ts, 3600);
  if (!isset($memo[$h])) { $memo[$h] = (new DateTimeZone(STATION_TZ))->getOffset(new DateTime('@' . $ts)); if (count($memo) > 5000) $memo = [$h => $memo[$h]]; }
  $l = $ts + $memo[$h]; return [gmdate('Y-m-d', $l), (int)gmdate('G', $l)];
}
const LT_CELL = 2.5;         // km: the density grid's squares (used when a period has too many strikes for dots)
const LT_LIST_MAX = 20000;   // strikes sent one by one (dots, replay); above this only the grid and the totals

// Everything the popup shows for the days $from..$to (station dates, inclusive):
//   n, cg, days {date: n}, hours [24] (by hour of the day), dirs [8] (N, NE … NW: where the strikes were), bands [<10, 10-25, 25-50 km],
//   near [ts, km, bearing, cg], busy [date, hour, n], s [[ts, km, bearing, cg] …] oldest first (null above LT_LIST_MAX),
//   grid [[ix, iy, n] …] (LT_CELL squares, x east / y north of the station; only when s is null), watch {date: share of the day the
//   every-minute task was running (lib/health.php)}, watchFrom (first day it was recorded), logFrom (first check ever).
function lt_range(string $from, string $to): ?array {
  if (!($db = cache_db())) return null;
  [$t0] = lt_day_bounds($from); [, $t1] = lt_day_bounds($to);
  try {
    $s = $db->prepare('SELECT ts, km, bearing, type FROM lightning_strike WHERE ts >= ? AND ts < ? AND km IS NOT NULL AND bearing IS NOT NULL ORDER BY ts');
    $s->execute([$t0, $t1]);
    $o = ['from' => $from, 'to' => $to, 'n' => 0, 'cg' => 0, 'days' => [], 'hours' => array_fill(0, 24, 0), 'dirs' => array_fill(0, 8, 0), 'bands' => [0, 0, 0], 'near' => null, 'busy' => null, 's' => [], 'grid' => null];
    $memo = []; $hk = []; $grid = [];
    while ($r = $s->fetch(PDO::FETCH_NUM)) {
      $ts = (int)$r[0]; $km = round((float)$r[1], 1); $b = (int)$r[2]; $cg = $r[3] === 'cg' ? 1 : 0;
      [$d, $h] = lt_local($ts, $memo);
      $o['n']++; $o['cg'] += $cg; $o['days'][$d] = ($o['days'][$d] ?? 0) + 1; $o['hours'][$h]++; $o['dirs'][intdiv(($b + 22) % 360, 45)]++;
      $o['bands'][$km < 10 ? 0 : ($km < 25 ? 1 : 2)]++;
      if (!$o['near'] || $km < $o['near'][1]) $o['near'] = [$ts, $km, $b, $cg];
      $k = $d . ' ' . $h; $hk[$k] = ($hk[$k] ?? 0) + 1;
      $x = $km * sin(deg2rad($b)); $y = $km * cos(deg2rad($b)); $g = (int)floor($x / LT_CELL) . ',' . (int)floor($y / LT_CELL); $grid[$g] = ($grid[$g] ?? 0) + 1;
      if ($o['s'] !== null) { if ($o['n'] > LT_LIST_MAX) $o['s'] = null; else $o['s'][] = [$ts, $km, $b, $cg]; }
    }
    if ($hk) { arsort($hk); $k = array_key_first($hk); [$bd, $bh] = explode(' ', $k); $o['busy'] = [$bd, (int)$bh, $hk[$k]]; }
    if ($o['s'] === null) foreach ($grid as $g => $n) { [$ix, $iy] = explode(',', $g); $o['grid'][] = [(int)$ix, (int)$iy, $n]; }
    $o['cell'] = LT_CELL;
    $f = $db->query('SELECT MIN(ts) FROM lightning_check')->fetchColumn(); $o['logFrom'] = $f ? (int)$f : null;
  } catch (Throwable $e) { return null; }
  $o['watch'] = []; $o['watchFrom'] = null;                       // how much of each day the every-minute task was running
  if (is_file(__DIR__ . '/health.php')) {
    require_once __DIR__ . '/health.php'; $W = (array)(health_state()['watch'] ?? []);
    if ($W) { $o['watchFrom'] = min(array_keys($W)); $today = health_time(time(), 'Y-m-d');
      for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) if (isset($W[$d])) {
        $slots = $d === $today ? max(1, intdiv(time() - lt_day_bounds($d)[0], 300)) : 288; $o['watch'][$d] = round(min(1, $W[$d] / $slots), 3); }
    }
  }
  return $o;
}
// The day with the most strikes ever (the Records panel's "Most lightning" row), the total, and the first day of the log
function lt_best(): ?array {
  if (!($db = cache_db())) return null;
  $c = cache_get('lt:best'); if ($c && $c['expires_at'] > time()) return json_decode((string)$c['body'], true);
  try {
    $s = $db->query('SELECT ts FROM lightning_strike'); $memo = []; $days = []; $n = 0;
    while ($r = $s->fetch(PDO::FETCH_NUM)) { [$d] = lt_local((int)$r[0], $memo); $days[$d] = ($days[$d] ?? 0) + 1; $n++; }
    $f = $db->query('SELECT MIN(ts) FROM lightning_check')->fetchColumn();
    $o = ['n' => $n, 'best' => null, 'from' => $f ? (new DateTime('@' . (int)$f))->setTimezone(new DateTimeZone(STATION_TZ))->format('Y-m-d') : null];
    if ($days) { arsort($days); $d = array_key_first($days); $o['best'] = ['d' => $d, 'n' => $days[$d]]; }
  } catch (Throwable $e) { return null; }
  cache_put('lt:best', 'local', json_encode($o), 600);
  return $o;
}

// Strikes saved in the last $sec seconds (the NAS task keeps watching for 30 min after the last one)
function lt_recent(int $sec): int {
  if (!($db = cache_db())) return 0;
  try { $s = $db->prepare('SELECT COUNT(*) FROM lightning_strike WHERE ts >= ?'); $s->execute([time() - $sec]); return (int)$s->fetchColumn(); }
  catch (Throwable $e) { return 0; }
}
