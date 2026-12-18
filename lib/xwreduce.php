<?php
// lib/xwreduce.php — xw_reduce(), moved out of xweather.php on 2026-12-17 so lib/discord.php can read the station's Xweather alerts
// with the same saved copy (cache key "xw:alerts:<place>") and the same shape as the page. Web-blocked by lib/.htaccess.
// Turns Xweather's answer into the small JSON the page reads, plus how long to keep it (errors are kept briefly).
// Does this alert get the page's urgent banner, and which advice? '' = no. (Owner's choice 2026-12-18; also used by lib/nws.php.)
// By name: tornado, extreme wind, tsunami, hurricane/typhoon and storm surge warnings, and evacuation orders; flash floods and thunderstorms only with the NWS's
// own damage tag ($dmg). Anything else only when its issuer marks it as an emergency or "Extreme" (EX). Kept short on purpose: a banner seen
// every week is ignored. The answer is a key of UB_DO in widgets/urgent-banner.js.
function warn_urgent(string $name, string $sev, bool $emergency, string $dmg = ''): string {
  $n = strtolower($name);
  foreach (['evac' => '/^evacuation\b.*\bimmediate/', 'tornado' => '/^tornado (warning|emergency)/', 'wind' => '/^extreme wind warning/', 'tsunami' => '/^tsunami warning/', 'cyclone' => '/^(hurricane|typhoon) warning/', 'surge' => '/^storm surge warning/'] as $k => $re) if (preg_match($re, $n)) return $k;
  if (preg_match('/^flash flood (warning|emergency)/', $n) && in_array($dmg, ['CONSIDERABLE', 'CATASTROPHIC'], true)) return 'flood';
  if (preg_match('/^severe thunderstorm warning/', $n) && $dmg === 'DESTRUCTIVE') return 'storm';
  if (!$emergency && $sev !== 'EX') return '';
  foreach (['tornado' => '/tornado/', 'tsunami' => '/tsunami/', 'cyclone' => '/hurricane|typhoon|cyclone|tropical/', 'surge' => '/surge|coast|wave|tide/', 'slide' => '/slide|avalanche|debris/', 'storm' => '/thunder|lightning|hail/',
    'snow' => '/snow|blizzard|winter|\bice|icing|freez/', 'flood' => '/flood|rain/', 'fire' => '/fire/', 'heat' => '/heat|high.?temp/', 'cold' => '/cold|low.?temp|frost|chill/', 'wind' => '/wind|gale|storm|squall/'] as $k => $re) if (preg_match($re, $n)) return $k;
  return 'other';
}
function xw_reduce(string $a, array $j): array {
$err = $j['error'] ?? null; $code = is_array($err) ? (string)($err['code'] ?? '') : '';
$r = $j['response'] ?? [];
if (empty($j['success']) && $code !== 'warn_no_data') {
  $denied = (bool)preg_match('/access|auth|premium|subscri|forbid|invalid_(client|access)|not_allowed|unauthor/i', $code . ' ' . (is_array($err) ? (string)($err['description'] ?? '') : ''));
  // 'detail' is Xweather's own error code and text (never contains the keys); it makes a wrong request easy to diagnose.
  $detail = trim($code . ': ' . (is_array($err) ? (string)($err['description'] ?? '') : ''), ': ');
  return [['ok' => false, 'reason' => $denied ? 'denied' : 'error', 'detail' => substr($detail, 0, 200)], $denied ? 3600 : 120];
}
if (isset($r['periods']) || isset($r['loc'])) $r = [$r];   // a single object instead of a list

if ($a === 'alerts') {
  // Only what the warnings strip shows. sev = severity from the type suffix (global: EX/SV/MD/MN; US/Canada: W warning, A watch,
  // Y advisory, S statement). local = the alert's own-language title (e.g. 藤里町に雷注意報) when that isn't English.
  $items = [];
  foreach ($r as $x) {
    $d = $x['details'] ?? []; $t = $x['timestamps'] ?? []; $type = (string)($d['type'] ?? '');
    $loc = null; $enBody = '';
    foreach (($x['localLanguages'] ?? []) as $l) {
      if (($l['language'] ?? '') === 'en') $enBody = (string)($l['body'] ?? '');
      elseif (!$loc && !empty($l['name'])) $loc = ['lang' => (string)$l['language'], 'name' => mb_substr((string)$l['name'], 0, 120)];
    }
    $body = trim((string)($d['body'] ?? '')) ?: trim($enBody);
    $items[] = ['type' => $type, 'sev' => preg_match('/\.([A-Z]{1,2})$/', $type, $m) ? $m[1] : '', 'name' => mb_substr((string)($d['name'] ?? 'Weather alert'), 0, 120),
      'color' => preg_match('/^[0-9A-Fa-f]{6}$/', (string)($d['color'] ?? '')) ? strtoupper($d['color']) : '', 'emergency' => !empty($d['emergency']),
      'prio' => (float)($d['priority'] ?? 999), 'cat' => (string)($d['cat'] ?? ''), 'issued' => $t['issuedISO'] ?? null, 'begins' => $t['beginsISO'] ?? null,
      'expires' => $t['expiresISO'] ?? null, 'body' => mb_substr(preg_replace('/\s+/u', ' ', $body), 0, 900), 'local' => $loc, 'src' => (string)($x['dataSource'] ?? ''),
      'urg' => warn_urgent((string)($d['name'] ?? '') . (preg_match('/\.EX$/', $type) ? ' ' . ($d['cat'] ?? '') : ''), $m[1] ?? '', !empty($d['emergency']))];
  }
  usort($items, fn($p, $q) => $p['prio'] <=> $q['prio']);
  return [['ok' => true, 'at' => time(), 'items' => $items], 600];
}

if ($a === 'aq') {
  $p = $r[0]['periods'][0] ?? null;
  if (!$p) return [['ok' => false, 'reason' => 'no data'], 300];
  $pol = []; foreach (($p['pollutants'] ?? []) as $x) $pol[$x['type'] ?? ''] = $x;
  return [['ok' => true, 'at' => $p['dateTimeISO'] ?? null, 'aqi' => $p['aqi'] ?? null, 'category' => $p['category'] ?? '', 'color' => $p['color'] ?? '',
          'dominant' => $p['dominant'] ?? '', 'pm25' => $pol['pm2.5']['valueUGM3'] ?? null, 'pm10' => $pol['pm10']['valueUGM3'] ?? null, 'o3' => $pol['o3']['valuePPB'] ?? null], 3600];
}
if ($a === 'nowcast') {
  // Summarise the first rain event in the next hour with absolute times (the page turns them into "in 25 min"), so a cached answer stays correct.
  $per = $r[0]['periods'] ?? [];
  if (!$per) return [['ok' => false, 'reason' => 'no data'], 300];
  $start = null; $stop = null; $tot = 0; $peak = 0; $snow = 0; $horizon = null;
  foreach ($per as $x) {
    $ts = $x['timestamp'] ?? null; if ($ts === null) continue;
    $horizon = $ts; $rate = (float)($x['precipRateMM'] ?? 0);
    $tot += (float)($x['precipMM'] ?? 0); $snow += (float)($x['snowCM'] ?? 0); if ($rate > $peak) $peak = $rate;
    $wet = $rate >= 0.3;                                   // 0.3 mm/h and up counts as rain (drizzle included; traces below that are ignored)
    if ($wet && $start === null) $start = $ts;
    if (!$wet && $start !== null && $stop === null) $stop = $ts;
  }
  return [['ok' => true, 'at' => time(), 'start' => $start, 'end' => $stop, 'horizon' => $horizon, 'totalMm' => round($tot, 2), 'peakMmh' => round($peak, 1), 'snow' => $snow > 0.05], 540];
}
if ($a === 'roads') {
  // Compact road forecast for the nearest road the model has: one row per period, plus the worst state and the first slippery period.
  $per = $r[0]['periods'] ?? [];
  if (!$per) return [['ok' => false, 'reason' => 'no data', 'detail' => 'no road forecast returned for this location'], 900];
  $rank = ['DRY' => 0, 'MOIST' => 1, 'WET' => 2, 'SLUSH' => 3, 'SNOW' => 4, 'ICE' => 5];
  $rows = []; $worst = null; $first = null; $minT = null;
  foreach ($per as $x) {
    $c = strtoupper((string)($x['roadSurface']['condition'] ?? '')); $t = $x['roadSurface']['tempC'] ?? null; $ts = $x['timestamp'] ?? null;
    $rows[] = [$ts, $c, $t, $x['summary'] ?? null];
    if ($c !== '' && ($worst === null || ($rank[$c] ?? 0) > ($rank[$worst] ?? 0))) $worst = $c;
    if ($first === null && in_array($c, ['SLUSH', 'SNOW', 'ICE'], true)) $first = ['ts' => $ts, 'condition' => $c];
    if ($t !== null && ($minT === null || $t < $minT)) $minT = $t;
  }
  $loc = $r[0]['road'] ?? ($r[0]['roadName'] ?? null);
  return [['ok' => true, 'at' => time(), 'road' => is_string($loc) ? $loc : null, 'worst' => $worst, 'slippery' => $first, 'minTempC' => $minT, 'periods' => array_slice($rows, 0, 30)], 1800];
}
// lightning: no strikes in the last 5 minutes is a normal answer ("warn_no_data" or an empty list)
$s = $r[0] ?? null;
if (!$s) return [['ok' => true, 'count' => 0, 'radiusKm' => 50], 240];
// count = every strike in those 5 minutes (closest first; 1000 is the most one answer holds, then 'more' is set), cg = cloud-to-ground ones
return [['ok' => true, 'count' => count($r), 'more' => count($r) >= 1000, 'cg' => count(array_filter($r, fn($x) => strtolower((string)($x['ob']['pulse']['type'] ?? '')) === 'cg')),
  'radiusKm' => 50, 'nearest' => [
  'km' => $s['relativeTo']['distanceKM'] ?? null, 'mi' => $s['relativeTo']['distanceMI'] ?? null, 'dir' => $s['relativeTo']['bearingENG'] ?? '',
  'age' => $s['ob']['age'] ?? null, 'type' => $s['ob']['pulse']['type'] ?? '']], 240];
}
