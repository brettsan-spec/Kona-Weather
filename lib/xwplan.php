<?php
// Xweather plan awareness (2026-12-24, release 1.4.0 item 5). Every Xweather answer carries the key's own limits in headers
// (seen with the owner's PWSweather contributor key: X-Ratelimit-Limit-Period-Type "1d", -Limit-Period 5000, -Limit-Minute 100,
// -Remaining-Period, -Reset-Period "Fri, 25 Dec 2026 00:00:00 GMT"). Xweather's free developer key = 15,000 a MONTH, reset on the
// account's creation date, stops at the limit; the paid subscription = 1,000,000 a month with optional billed overage. The site used to
// assume 5,000 a day for every key, so a free key could spend its month in 3 days and a paid one used a seventh of what it pays for.
//
//   xw_note($headers)   inside every Xweather fetch (via cache_note_xweather): saves the plan in xw_cache/_xwplan.json (no extra request)
//   xw_plan()           the saved plan {per 'day'|'month'|'?', type, lim, min, left, reset, at, ds:{d, l, u0}} or null before the first answer
//   xw_allow($usedToday) what the site may use today: {day, min, visitors, hard (left ≤ margin and never-go-over on), used, how}
//   xw_cfg()            the owner's choice from admin_data/site.json "xw": {over (false = never go past the plan), cap (0 = none)}
//
// A monthly (or any longer) period is spread over the days until its reset: today's share = what was left at the start of today
// (UTC day, like the site's counters) ÷ the days left, worked out again every day, so the allowance can't run out early.
// Standalone: no admin code; the admin area's site.php uses site_clean_xw from here.

const XW_DEF = ['lim' => 5000, 'min' => 100];   // before the first answer: the PWS contributor plan (what this site was built with)
const XW_VIS = 0.7;                              // share visitor places may use (was 3,500 of 5,000)

function site_clean_xw($x): array {
  $x = is_array($x) ? $x : [];
  return ['over' => ($x['over'] ?? false) === true, 'cap' => max(0, min(10000000, (int)($x['cap'] ?? 0)))];
}
function xw_cfg(): array {
  static $c = null; if ($c !== null) return $c;
  $f = dirname(__DIR__) . '/admin_data/site.json'; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
  return $c = site_clean_xw(is_array($j) ? ($j['xw'] ?? []) : []);
}
function xw_file(): string { return dirname(__DIR__) . '/xw_cache/_xwplan.json'; }
// "1d" / "24h" / "1M" / "30d" / "1mo" → seconds (a month = 30 days); a lone "m" for a period limit can only mean a month
function xw_type_sec(string $t): int {
  if (!preg_match('/^\s*(\d+)\s*([a-zA-Z]+)\s*$/', $t, $m)) return 0;
  $n = max(1, (int)$m[1]); $u = $m[2];
  $s = ['s' => 1, 'sec' => 1, 'h' => 3600, 'hr' => 3600, 'hour' => 3600, 'd' => 86400, 'day' => 86400, 'w' => 604800, 'week' => 604800, 'wk' => 604800,
        'M' => 2592000, 'm' => 2592000, 'mo' => 2592000, 'mon' => 2592000, 'month' => 2592000, 'y' => 31536000, 'yr' => 31536000, 'year' => 31536000][$u] ?? (['month' => 2592000, 'day' => 86400, 'week' => 604800, 'year' => 31536000, 'hour' => 3600][strtolower(rtrim($u, 'sS'))] ?? 0);
  return $n * $s;
}
function xw_plan(): ?array {
  $j = json_decode((string)@file_get_contents(xw_file()), true);
  return is_array($j) && !empty($j['lim']) ? $j : null;
}
// Called with an answer's headers; $cost = what it cost, $usedToday = our own count for today BEFORE this request (for u0)
function xw_note(array $headers, int $cost, int $usedToday = 0): void {
  $H = [];
  foreach ($headers as $h) if (preg_match('/^X-Ratelimit-(Limit-Period-Type|Limit-Period|Remaining-Period|Reset-Period|Limit-Minute):\s*(.+?)\s*$/i', $h, $m)) $H[strtolower($m[1])] = $m[2];
  if (!isset($H['limit-period'], $H['remaining-period'])) return;
  $d = dirname(xw_file()); if (!is_dir($d) || !is_writable($d)) return;
  $fh = @fopen(xw_file(), 'c+'); if (!$fh) return;
  try {
    if (!flock($fh, LOCK_EX)) return;
    $P = json_decode((string)stream_get_contents($fh), true); $was = $P; if (!is_array($P)) $P = [];
    $now = time(); $day = gmdate('Ymd', $now);
    $lim = (int)$H['limit-period']; $left = (int)$H['remaining-period'];
    $reset = isset($H['reset-period']) ? (int)strtotime($H['reset-period']) : 0;
    $type = (string)($H['limit-period-type'] ?? ''); $sec = xw_type_sec($type);
    $per = $sec ? ($sec <= 86400 ? 'day' : 'month') : '?';
    $newPeriod = !empty($P['reset']) && $reset && $reset > (int)$P['reset'] + 60;   // the plan's period started again (monthly: maybe mid-day)
    // what was left at the start of today (or at the start of a period that began today): the spread works from it
    $ds = $P['ds'] ?? null;
    if (!is_array($ds) || ($ds['d'] ?? '') !== $day || $newPeriod) $ds = ['d' => $day, 'l' => $left + $cost, 'u0' => ($ds['d'] ?? '') === $day ? $usedToday : 0];
    $P = ['per' => $per, 'type' => substr($type, 0, 12), 'sec' => $sec, 'lim' => $lim, 'min' => isset($H['limit-minute']) ? (int)$H['limit-minute'] : (int)($P['min'] ?? XW_DEF['min']),
          'left' => $left, 'reset' => $reset, 'at' => $now, 'ds' => $ds, 'first' => (int)($P['first'] ?? $now)];
    if ($P !== $was) { ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($P)); fflush($fh); }
  } finally { flock($fh, LOCK_UN); fclose($fh); }
}
// Today's allowance. $used = the site's own count of accesses today (UTC day).
function xw_allow(int $used): array {
  $P = xw_plan(); $C = xw_cfg(); $now = time(); $day = gmdate('Ymd', $now);
  $fresh = $P && (!$P['reset'] || $P['reset'] > $now);                 // the saved "left" still belongs to the running period
  $lim = $P ? (int)$P['lim'] : XW_DEF['lim']; $minL = $P ? max(1, (int)$P['min']) : XW_DEF['min'];
  $min = max(1, (int)floor($minL * .95));                              // 95 of 100: other users of the key (tests, Discord) need room too
  $left = $fresh ? (int)$P['left'] : null; $how = 'day';
  if (!$P || $P['per'] === 'day') {                                     // a daily plan: the whole allowance is today's (as before)
    $A = $lim; if ($left !== null && !$C['over']) $used = max($used, $lim - $left);
  } else {                                                              // monthly or unknown: spread what is left over the days to the reset
    $how = 'spread';
    $ds = ($P['ds']['d'] ?? '') === $day ? $P['ds'] : null;
    $start = $ds ? (int)$ds['l'] : (int)($left ?? $lim);
    $dayStart = strtotime(gmdate('Y-m-d 00:00:00', $now) . ' UTC');
    $days = $fresh && $P['reset'] ? max(1, (int)ceil(($P['reset'] - $dayStart) / 86400)) : 30;
    $A = (int)floor($start / $days);
    if ($ds && $left !== null) $used = max($used - (int)($ds['u0'] ?? 0), (int)$ds['l'] - $left);
    if ($C['over']) $A = max($A, (int)round($lim / max(1, ($P['sec'] ?: 2592000) / 86400)));   // over allowed: at least an even share of the plan
  }
  if ($C['cap']) $A = $C['over'] ? $C['cap'] : min($A, $C['cap']);    // own daily ceiling: lower only, or (going over allowed) the day's amount
  $margin = max(1, min(20, intdiv(max(0, $A), 25)));                   // the last few are kept back (20 of 5,000)
  $hard = !$C['over'] && $left !== null && $left <= $margin;           // the plan itself is used up: never go past it
  return ['day' => max(0, $A), 'min' => $min, 'visitors' => (int)floor(max(0, $A) * XW_VIS), 'margin' => $margin, 'used' => $used, 'left' => $left,
          'hard' => $hard, 'how' => $how, 'plan' => $P, 'cfg' => $C];
}
// Plain words for the admin area (Status and Keys pages): [plan, today, share used 0..1, state ok|warn|bad]. $tz = the station's zone.
function xw_words(array $a, string $tz): array {
  $P = $a['plan']; $nf = fn($n) => number_format((int)$n);
  $at = function (int $t, bool $date) use ($tz) { $d = new DateTime('@' . $t); $d->setTimezone(new DateTimeZone($tz)); return $d->format($date ? 'j M, H:i' : 'H:i'); };
  if (!$P) $plan = 'Not known yet: it shows after the site\'s first request to Xweather (until then the site assumes ' . $nf(XW_DEF['lim']) . ' a day).';
  else {
    $per = $P['per'] === 'day' ? ($P['sec'] && $P['sec'] < 86400 ? 'every ' . round($P['sec'] / 3600) . ' hours' : 'a day') : ($P['per'] === 'month' ? ($P['sec'] >= 2500000 && $P['sec'] <= 2700000 ? 'a month' : 'every ' . round($P['sec'] / 86400) . ' days') : 'a period (' . ($P['type'] !== '' ? $P['type'] : 'length not given') . ')');
    $plan = $nf($P['lim']) . ' ' . $per . ', ' . $nf($P['min']) . ' a minute' . ($P['reset'] ? '; starts again ' . ($P['per'] === 'day' ? 'at ' . $at((int)$P['reset'], false) : 'on ' . $at((int)$P['reset'], true)) . ' (station time)' : '');
    if ($a['left'] !== null && $P['per'] !== 'day') $plan .= '; ' . $nf($a['left']) . ' left in this period';
  }
  $today = $nf($a['used']) . ' of ' . $nf($a['day']) . ' used today';
  if ($a['how'] === 'spread') $today .= ' (today\'s share: what was left this morning spread over the days until the plan starts again)';
  if ($a['cfg']['cap']) $today .= '; your own ceiling ' . $nf($a['cfg']['cap']) . ' a day';
  if ($a['hard']) $today = 'The plan is used up. The site waits until it starts again' . ($P && $P['reset'] ? ' (' . $at((int)$P['reset'], true) . ')' : '') . ' and shows saved copies, Open-Meteo or nothing meanwhile.';
  $pct = $a['day'] ? $a['used'] / $a['day'] : 1;
  return [$plan, $today, $pct, $a['hard'] ? 'bad' : ($pct < .7 ? 'ok' : ($pct < .9 ? 'warn' : 'bad'))];
}
