<?php
/* =============================================================================
   lib/reports.php — the climate reports behind reports.php (owner's request 2026-12-29: CumulusMX wrote "NOAA" monthly and yearly text reports, and it is
   switched off). Web-blocked by lib/.htaccess. Our own code and layout; only the idea and the usual columns of a US climate summary are shared.
   Source: the Dayfile table (one row a finished day) through db_hist(), so CumulusMX's history or our own (lib/histlog.php). Today is never in a report.
     rp_range()            [first day, last day] with a row, or null (nothing logged); throws when the database can't be read and no copy is saved
     rp_year($y)           that year's days {date: row}, always °F, mph, inches, whatever units the history is in (rp_norm)
     rp_sum($days)         the summary of any set of days (a month, a year): averages, extremes with date and time, totals, day counts per unit set
     rp_text($r, $u)       the plain-text report (English, fixed columns)
   Rules: day's average = AvgTemp, else the middle of high and low; heating / cooling degree days = degrees the day's average is below / above 65 °F (18.3 °C);
   average wind = the day's wind run ÷ 24 hours; main direction = the days' directions added as arrows, longer wind run = longer arrow.
   Saved copies: stats_cache/rp_*.json (15 minutes for the running year, a day for older ones; an old copy when the database is away). No outside calls.
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/secrets.php';
require_once __DIR__ . '/wxcalc.php';
require_once __DIR__ . '/fclog.php';   // fc_units()

const RP_BASE = 65.0;   // °F, degree-day base (18.3 °C)
// Day counts: [°: hot day, never above, frost, deep frost; rain of at least (3)], in the reader's units
const RP_LIM = ['F' => [90, 32, 32, 0, [.01, .1, 1]], 'C' => [30, 0, 0, -18, [.2, 2, 20]]];

function rp_cached(string $k, int $ttl, callable $get) {
  $f = dirname(__DIR__) . '/stats_cache/rp_' . md5(STATION_SRC . "|v1|$k") . '.json';
  if (is_file($f) && time() - filemtime($f) < $ttl && is_array($j = json_decode((string)@file_get_contents($f), true))) return $j[0];
  try { $v = $get(); } catch (Throwable $e) { if (is_file($f) && is_array($j = json_decode((string)@file_get_contents($f), true))) return $j[0]; throw $e; }
  @file_put_contents($f, json_encode([$v]), LOCK_EX); return $v;
}
function rp_db(): PDO {
  static $db = null; if ($db) return $db; $c = db_hist(); if (!$c) throw new RuntimeException('no history database');
  return $db = new PDO((string)$c['dsn'], (string)$c['user'], (string)$c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 6]);
}
function rp_range(): ?array {
  return rp_cached('range', 900, function () { $q = rp_db()->prepare('SELECT MIN(LogDate), MAX(LogDate) FROM Dayfile WHERE LogDate < ?'); $q->execute([rp_today()]);
    $r = $q->fetch(PDO::FETCH_NUM); return $r && $r[0] ? [substr((string)$r[0], 0, 10), substr((string)$r[1], 0, 10)] : null; });
}
function rp_today(): string { return (new DateTime('now', new DateTimeZone(STATION_TZ)))->format('Y-m-d'); }
function rp_year(int $y): array {
  return rp_cached("y$y", $y >= (int)substr(rp_today(), 0, 4) ? 900 : 86400, function () use ($y) {
    [$tu, $ru] = fc_units(); $j = STATION_SRC === 'link' ? null : json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/realtimegauges.txt'), true); $wu = strtolower((string)($j['windunit'] ?? 'mph'));
    $q = rp_db()->prepare('SELECT * FROM Dayfile WHERE LogDate >= ? AND LogDate < ? ORDER BY LogDate'); $q->execute(["$y-01-01", min(($y + 1) . '-01-01', rp_today())]); $o = [];   // * : an old table may lack a column; it is then simply empty here
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $o[substr((string)$r['LogDate'], 0, 10)] = rp_norm($r, $tu, $ru, $wu); return $o; });
}
// One Dayfile row → {a average, h/ht high + time, l/lt low + time, r rain, s sun, w average wind, g/gt gust + time, d direction}
function rp_norm(array $r, string $tu, string $ru, string $wu): array {
  $n = fn(string $k) => isset($r[$k]) && is_numeric($r[$k]) ? (float)$r[$k] : null; $T = fn($v) => $v === null ? null : ($tu === 'C' ? $v * 1.8 + 32 : $v); $k = $wu === 'mph' ? 1 : ($wu === 'm/s' ? 2.236936 : (in_array($wu, ['kts', 'knots'], true) ? 1.150779 : .621371));
  $t = fn(string $c) => preg_match('/^\s*(\d{1,2}):(\d\d)/', (string)($r[$c] ?? ''), $m) ? sprintf('%02d:%s', $m[1], $m[2]) : '';
  $h = $T($n('MaxTemp')); $l = $T($n('MinTemp')); $a = $T($n('AvgTemp')) ?? ($h !== null && $l !== null ? ($h + $l) / 2 : null); $run = $n('TotWindRun'); $d = $n('DomWindDir') ?? (($i = array_search(strtoupper(trim((string)($r['DomWindDir'] ?? ''))), DIRS16, true)) === false ? null : ($i * 22.5 ?: 360.0));   // degrees (ours) or a compass point such as WNW (CumulusMX)
 
  return ['a' => $a, 'h' => $h, 'ht' => $t('TMaxTemp'), 'l' => $l, 'lt' => $t('TMinTemp'), 'r' => ($v = $n('TotRainFall')) === null ? null : ($ru === 'mm' ? $v / 25.4 : $v), 's' => $n('HoursSun'),
    'w' => $run === null ? null : $run * ($wu === 'mph' ? 1 : (in_array($wu, ['kts', 'knots'], true) ? 1.150779 : .621371)) / 24, 'g' => ($v = $n('HighWindGust')) === null ? null : $v * $k, 'gt' => $t('THWindG'), 'd' => $d === null || $d == 0 ? null : fmod($d, 360)];   // CumulusMX counts wind run in miles with mph and in km with km/h and m/s, in nautical miles with knots
}
function rp_hdd(array $d): ?float { return $d['a'] === null ? null : max(0, RP_BASE - $d['a']); }
function rp_cdd(array $d): ?float { return $d['a'] === null ? null : max(0, $d['a'] - RP_BASE); }
function rp_dir(?float $d): string { return $d === null ? '' : DIRS16[dir16($d)]; }
// $days {date: row} → n (days with data) and the figures; an extreme = [value, date, time]; null = no reading at all
function rp_sum(array $days): array {
  $col = fn(string $k) => array_filter(array_map(fn($d) => $d[$k], $days), fn($v) => $v !== null); $avg = fn(array $v) => $v ? array_sum($v) / count($v) : null; $tot = fn(array $v) => $v ? array_sum($v) : null;
  $ext = function (string $k, bool $max, string $t = '') use ($col, $days) { $v = $col($k); if (!$v) return null; $d = array_search($max ? max($v) : min($v), $v, true); return [$v[$d], $d, $t ? $days[$d][$t] : '']; };
  $x = $y = 0; foreach ($days as $d) if ($d['d'] !== null) { $w = $d['w'] ?: .01; $x += $w * sin(deg2rad($d['d'])); $y += $w * cos(deg2rad($d['d'])); }
  $C = []; foreach (RP_LIM as $u => [$hot, $ice, $fr, $deep, $rain]) { $t = fn($v) => $u === 'C' ? ($v - 32) / 1.8 : $v; $c = fn(string $k, callable $f) => count(array_filter($col($k), $f));   // .049 / .0004: a reading that shows as the limit counts as reaching it
    $C[$u] = ['hot' => $c('h', fn($v) => $t($v) >= $hot - .049), 'ice' => $c('h', fn($v) => $t($v) <= $ice + .049), 'frost' => $c('l', fn($v) => $t($v) <= $fr + .049), 'deep' => $c('l', fn($v) => $t($v) <= $deep + .049),
      'rain' => array_map(fn($m) => $c('r', fn($v) => $v * ($u === 'C' ? 25.4 : 1) >= $m - .0004), $rain)]; }
  return ['n' => count($days), 'a' => $avg($col('a')), 'ah' => $avg($col('h')), 'al' => $avg($col('l')), 'h' => $ext('h', true, 'ht'), 'l' => $ext('l', false, 'lt'), 'hdd' => $tot(array_filter(array_map('rp_hdd', $days), fn($v) => $v !== null)), 'cdd' => $tot(array_filter(array_map('rp_cdd', $days), fn($v) => $v !== null)),
    'r' => $tot($col('r')), 'rm' => ($m = $ext('r', true)) && $m[0] > 0 ? $m : null, 's' => $tot($col('s')), 'w' => $avg($col('w')), 'g' => $ext('g', true, 'gt'), 'd' => $x || $y ? fmod(rad2deg(atan2($x, $y)) + 360, 360) : null, 'c' => $C];
}
/* The report: $per 'YYYY-MM' or 'YYYY'. {per, year (bool), days, months {1..12: summary | null}, sum, want (days that should be there by now), last (newest day), so (still running)} */
function rp_make(string $per, array $rg): array {
  $y = (int)substr($per, 0, 4); $yr = strlen($per) === 4; $all = rp_year($y); $days = $yr ? $all : array_filter($all, fn($d) => str_starts_with($d, $per), ARRAY_FILTER_USE_KEY);
  $a = max($yr ? "$y-01-01" : "$per-01", $rg[0]); $end = $yr ? "$y-12-31" : (new DateTime("$per-01"))->format('Y-m-t'); $yd = (new DateTime(rp_today()))->modify('-1 day')->format('Y-m-d'); $b = min($end, $yd);
  $M = []; if ($yr) for ($m = 1; $m <= 12; $m++) { $p = sprintf('%04d-%02d', $y, $m); $x = array_filter($all, fn($d) => str_starts_with($d, $p), ARRAY_FILTER_USE_KEY); $M[$m] = $x ? rp_sum($x) : null; }
  return ['per' => $per, 'year' => $yr, 'days' => $days, 'months' => $M, 'sum' => rp_sum($days), 'want' => $a <= $b ? (int)((new DateTime($a))->diff(new DateTime($b))->days) + 1 : 0, 'so' => $end > $yd, 'late' => $a > ($yr ? "$y-01-01" : "$per-01") ? $a : '', 'last' => $days ? array_key_last($days) : ''];
}
// ---- the reader's units: $u = ['t' => 'C'|'F', 'w' => 'mph'|'km/h'|'m/s'] (rain follows the temperature, like the page) ----
function rp_t(?float $v, array $u): ?float { return $v === null ? null : ($u['t'] === 'C' ? ($v - 32) / 1.8 : $v); }
function rp_dt(?float $v, array $u): ?float { return $v === null ? null : ($u['t'] === 'C' ? $v / 1.8 : $v); }      // a difference (degree days)
function rp_w(?float $v, array $u): ?float { return $v === null ? null : $v * ['mph' => 1, 'km/h' => 1.609344, 'm/s' => .44704][$u['w']]; }
function rp_r(?float $v, array $u): ?float { return $v === null ? null : ($u['t'] === 'C' ? $v * 25.4 : $v); }
function rp_rdp(array $u): int { return $u['t'] === 'C' ? 1 : 2; }

// Plain text, fixed columns, English on purpose (the usual form of these files, readable by old tools)
function rp_text(array $r, array $u, string $place): string {
  $n = fn(?float $v, int $w, int $dp = 1) => str_pad($v === null ? '--' : number_format(round($v, $dp) == 0 ? 0 : $v, $dp, '.', ''), $w, ' ', STR_PAD_LEFT); $s = fn(string $t, int $w) => str_pad($t === '' ? '--' : $t, $w, ' ', STR_PAD_LEFT);
  $S = $r['sum']; $y = substr($r['per'], 0, 4); $rd = rp_rdp($u); $ru = $u['t'] === 'C' ? 'mm' : 'in'; $L = RP_LIM[$u['t']]; $c = $S['c'][$u['t']]; $mn = fn(int $m) => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][$m - 1];
  $co = fn(float $v, int $w, string $p, string $m) => sprintf("%0{$w}.2f %s", abs($v), $v < 0 ? $m : $p); $o = []; $sun = $S['s'] !== null;
  $o[] = 'CLIMATE REPORT for ' . ($r['year'] ? $y : $mn((int)substr($r['per'], 5, 2)) . ". $y") . ($r['so'] && $r['last'] ? " (so far, up to {$r['last']})" : ''); $o[] = '';
  $o[] = 'STATION: ' . $place . '    LAT: ' . $co((float)STATION_LAT, 5, 'N', 'S') . '    LONG: ' . $co((float)STATION_LON, 6, 'E', 'W');
  $o[] = "UNITS: temperature deg {$u['t']}, rain $ru, wind {$u['w']}" . ($sun ? ', sunshine hours' : '') . '    DEGREE DAY BASE: ' . ($u['t'] === 'C' ? '18.3' : '65.0'); $o[] = '';
  if (!$r['year']) {
    $h = 'DAY   MEAN   HIGH   TIME    LOW   TIME   HEAT   COOL    RAIN' . ($sun ? '   SUN' : '') . '   AVG WIND   GUST   TIME   DIR'; $o[] = $h; $o[] = str_repeat('-', strlen($h));
    foreach ($r['days'] as $d => $x) $o[] = $s(substr($d, 8), 3) . $n(rp_t($x['a'], $u), 7) . $n(rp_t($x['h'], $u), 7) . $s($x['ht'], 7) . $n(rp_t($x['l'], $u), 7) . $s($x['lt'], 7) . $n(rp_dt(rp_hdd($x), $u), 7) . $n(rp_dt(rp_cdd($x), $u), 7) . $n(rp_r($x['r'], $u), 8, $rd)
      . ($sun ? $n($x['s'], 6) : '') . $n(rp_w($x['w'], $u), 11) . $n(rp_w($x['g'], $u), 7) . $s($x['gt'], 7) . $s(rp_dir($x['d']), 6);
    $o[] = str_repeat('-', strlen($h)); $at = fn($e) => $e ? $s('(' . substr($e[1], 8) . ')', 7) : $s('', 7);
    $o[] = '   ' . $n(rp_t($S['a'], $u), 7) . $n(rp_t($S['h'][0] ?? null, $u), 7) . $at($S['h']) . $n(rp_t($S['l'][0] ?? null, $u), 7) . $at($S['l']) . $n(rp_dt($S['hdd'], $u), 7) . $n(rp_dt($S['cdd'], $u), 7) . $n(rp_r($S['r'], $u), 8, $rd)
      . ($sun ? $n($S['s'], 6) : '') . $n(rp_w($S['w'], $u), 11) . $n(rp_w($S['g'][0] ?? null, $u), 7) . $at($S['g']) . $s(rp_dir($S['d']), 6);
  } else {
    $h = 'MONTH  AVG HIGH  AVG LOW   MEAN    HEAT    COOL   HIGH  DAY    LOW  DAY     RAIN  WETTEST  DAY' . ($sun ? '     SUN' : '') . '   AVG WIND   GUST  DAY   DIR'; $o[] = $h; $o[] = str_repeat('-', strlen($h));
    $row = fn(string $m, array $x, callable $D) => str_pad($m, 5) . $n(rp_t($x['ah'], $u), 10) . $n(rp_t($x['al'], $u), 9) . $n(rp_t($x['a'], $u), 7) . $n(rp_dt($x['hdd'], $u), 8) . $n(rp_dt($x['cdd'], $u), 8) . $n(rp_t($x['h'][0] ?? null, $u), 7) . $s($D($x['h']), 5) . $n(rp_t($x['l'][0] ?? null, $u), 7) . $s($D($x['l']), 5)
      . $n(rp_r($x['r'], $u), 9, $rd) . $n(rp_r($x['rm'][0] ?? null, $u), 9, $rd) . $s($D($x['rm']), 5) . ($sun ? $n($x['s'], 8) : '') . $n(rp_w($x['w'], $u), 11) . $n(rp_w($x['g'][0] ?? null, $u), 7) . $s($D($x['g']), 5) . $s(rp_dir($x['d']), 6);
    foreach ($r['months'] as $m => $x) if ($x) $o[] = $row($mn($m), $x, fn($e) => $e ? (string)(int)substr($e[1], 8) : '');
    $o[] = str_repeat('-', strlen($h)); $o[] = $row('', $S, fn($e) => $e ? $mn((int)substr($e[1], 5, 2)) : '');
  }
  $o[] = ''; $o[] = "Days with high >= {$L[0]}: {$c['hot']}    high <= {$L[1]}: {$c['ice']}    low <= {$L[2]}: {$c['frost']}    low <= {$L[3]}: {$c['deep']}";
  $o[] = 'Days with rain >= ' . implode('    ', array_map(fn($v, $k) => number_format($v, $rd) . " $ru: $k", $L[4], $c['rain']));
  if ($S['rm']) $o[] = 'Wettest day: ' . trim($n(rp_r($S['rm'][0], $u), 1, $rd)) . " $ru on {$S['rm'][1]}";
  if ($S['n'] < $r['want']) $o[] = 'Days without data: ' . ($r['want'] - $S['n']);
  return implode("\r\n", $o) . "\r\n";
}
