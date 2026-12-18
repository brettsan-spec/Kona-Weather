<?php
// lib/meteoalarm.php — official European warnings from MeteoAlarm (EUMETNET; free, no key; 2026-12-18, owner's request). Web-blocked.
// For sites without an Xweather key, and the backup when Xweather doesn't answer. Used by meteoalarm.php (the page) and lib/discord.php.
//   ma_cc($cc)                          is this one of the 39 countries?
//   ma_alerts($lat, $lon, $cc, $home)   → ['ok' => true, 'at' => time of the last real answer, 'items' => [...]], ['ok' => false, 'reason' => …]
//   ma_pick($item, $lang)               one item with its text in the best language (below), ready for the page
//   ma_areas_build()                    the area map (every-minute task, lib/lists.php)
// How it works: the country's ATOM feed (60 KB – 1 MB, 1–4 s; the full JSON is up to 5 MB and 24 s) is read at most every 3 minutes while someone looks,
//   the entries whose area holds the point are picked, and only their full texts (CAP) are fetched (they never change: kept 3 days).
// Areas: a polygon in the entry itself (NO SE CH EE LV SI UA …), or a code (EMMA_ID, NUTS3, …) looked up in MeteoAlarm's area list. That list is NOT shipped
//   with the site: the licence covers the warnings, not their downloadable maps. Each server fetches it itself (31 MB, once a month at most) and keeps
//   a small simplified copy per country in meteoalarm_data/.
// When an active warning can't be placed (unknown code, no area list yet) and nothing else is found, the answer is {"ok":false,"reason":"areas"}:
//   the page then never claims "No active warnings".
// MeteoAlarm's terms (read 2026-12-18): CC BY 4.0 plus: name the national service, show the time of issue, link to meteoalarm.org, show their "time delays"
//   sentence, the official text unchanged beside anything we change (our translated names), on average under 5 minutes behind and never over 10.
//   So: 3 min here + 2 min in the page, and after 10 min without an answer the page says "not confirmed" (WARN_OLD.ma).
// Item: id, lv (2 yellow, 3 orange, 4 red), t (what it is about, MA_TYPE; pack key 'wt|…'), begins, ends, sent, urg ('' = no banner; red only), now, info [{l, ev, hl, body, todo, by}]
require_once __DIR__ . '/station.php'; require_once __DIR__ . '/cache.php';
if (!defined('MA_FEED')) define('MA_FEED', 'https://feeds.meteoalarm.org');   // a test can point it at a stand-in
const MA_AREAS = 'https://gitlab.com/api/v4/projects/meteoalarm-pm-group%2Fdocuments/repository/tree?per_page=100', MA_AREA_RAW = 'https://gitlab.com/meteoalarm-pm-group/documents/-/raw/master/';
const MA_CC = ['AD' => 'andorra', 'AT' => 'austria', 'BE' => 'belgium', 'BA' => 'bosnia-herzegovina', 'BG' => 'bulgaria', 'HR' => 'croatia', 'CY' => 'cyprus', 'CZ' => 'czechia', 'DK' => 'denmark', 'EE' => 'estonia',
  'FI' => 'finland', 'FR' => 'france', 'DE' => 'germany', 'GR' => 'greece', 'HU' => 'hungary', 'IS' => 'iceland', 'IE' => 'ireland', 'IL' => 'israel', 'IT' => 'italy', 'LV' => 'latvia', 'LT' => 'lithuania', 'LU' => 'luxembourg',
  'MT' => 'malta', 'MD' => 'moldova', 'ME' => 'montenegro', 'NL' => 'netherlands', 'NO' => 'norway', 'PL' => 'poland', 'PT' => 'portugal', 'MK' => 'republic-of-north-macedonia', 'RO' => 'romania', 'RS' => 'serbia', 'SK' => 'slovakia',
  'SI' => 'slovenia', 'ES' => 'spain', 'SE' => 'sweden', 'CH' => 'switzerland', 'UA' => 'ukraine', 'GB' => 'united-kingdom'];
// awareness_type → [English words ('wt|' + them = a pack key), advice of the urgent banner (UB_DO)]; MA_WORD = the same types as the feed's titles write them
const MA_TYPE = [1 => ['wind', 'wind'], 2 => ['snow or ice', 'snow'], 3 => ['thunderstorm', 'storm'], 4 => ['fog', 'other'], 5 => ['high temperature', 'heat'], 6 => ['low temperature', 'cold'], 7 => ['coastal event', 'coast'],
  8 => ['forest fire danger', 'fire'], 9 => ['avalanches', 'slide'], 10 => ['rain', 'flood'], 11 => ['severe weather', 'other'], 12 => ['flooding', 'flood'], 13 => ['rain and flooding', 'flood']];
const MA_WORD = ['wind' => 1, 'snow-ice' => 2, 'thunderstorm' => 3, 'fog' => 4, 'high-temperature' => 5, 'low-temperature' => 6, 'coastalevent' => 7, 'forest-fire' => 8, 'avalanches' => 9, 'rain' => 10, 'flooding' => 12, 'flood' => 12, 'rain-flood' => 13];
const MA_EVERY = 30 * 86400;                                                 // how often the area list is looked up again
const MA_LV = ['yellow' => 2, 'orange' => 3, 'red' => 4], MA_NAME = [2 => 'Yellow warning: {t}', 3 => 'Orange warning: {t}', 4 => 'Red warning: {t}'];
const MA_DELAY = 'Time delays between this website and the www.meteoalarm.org website are possible. For the most up-to-date awareness information as published by the participating National Meteorological and Hydrological Services, please refer to www.meteoalarm.org.';   // their sentence, required; also in hero-warnings.js

function ma_cc(string $cc): bool { return isset(MA_CC[strtoupper($cc)]); }
function ma_dir(): string { return dirname(__DIR__) . '/meteoalarm_data'; }
function ma_tag(string $x, string $t): string { return preg_match("~<(?:cap:)?$t>(.*?)</(?:cap:)?$t>~s", $x, $m) ? trim(html_entity_decode($m[1], ENT_QUOTES | ENT_XML1, 'UTF-8')) : ''; }

// ---------------- the feed → a small list of one country's warnings ----------------
// [u (id of the full text), ix (which <info>), lv, ty, on, ex (unix), sent, c [codes], p [polygons as flat lists lat, lon, …]]; one row per warning, its areas together
function ma_feed(string $xml): array {
  $out = []; $at = 0; $ts = fn($s) => $s !== '' ? (strtotime($s) ?: 0) : 0;
  while (($a = strpos($xml, '<entry>', $at)) !== false && ($b = strpos($xml, '</entry>', $a)) !== false) {
    $e = substr($xml, $a, $b - $a); $at = $b;
    if (ma_tag($e, 'status') !== 'Actual' || ma_tag($e, 'message_type') === 'Cancel') continue;
    $ex = $ts(ma_tag($e, 'expires')); if ($ex && $ex < time()) continue;
    if (!preg_match('~^(\w+)\s+(.+?)\s+Warning issued~', ma_tag($e, 'title'), $t) || !($lv = MA_LV[strtolower($t[1])] ?? 0)) continue;   // "Green" = nothing to warn of
    if (!preg_match('~/warnings/feeds-[a-z-]+/([0-9a-f-]{36})\?index_info=(\d+)~', html_entity_decode(ma_tag($e, 'id')), $u)) continue;
    $ty = MA_WORD[strtolower(str_replace(' ', '-', $t[2]))] ?? 11; $on = $ts(ma_tag($e, 'onset')) ?: $ts(ma_tag($e, 'effective')); $k = "$u[1]|$on|$ex|$lv|$ty";
    $out[$k] ??= ['u' => $u[1], 'ix' => (int)$u[2], 'lv' => $lv, 'ty' => $ty, 'on' => $on, 'ex' => $ex, 'sent' => $ts(ma_tag($e, 'sent')), 'c' => [], 'p' => []];
    if (preg_match_all('~<(?:cap:)?value>(.*?)</(?:cap:)?value>~s', $e, $m)) foreach ($m[1] as $c) if (!in_array($c = trim($c), $out[$k]['c'], true)) $out[$k]['c'][] = $c;
    if (preg_match_all('~<(?:cap:)?polygon>(.*?)</(?:cap:)?polygon>~s', $e, $m)) foreach ($m[1] as $p) { $r = array_map(fn($v) => round((float)$v, 3), preg_split('~[\s,]+~', trim($p))); if (count($r) >= 6) $out[$k]['p'][] = $r; }
    if (preg_match('~<(?:cap:)?circle>\s*([-\d.]+),([-\d.]+)\s+([\d.]+)~', $e, $m)) $out[$k]['o'][] = [(float)$m[1], (float)$m[2], (float)$m[3]];
  }
  return array_values($out);
}

// ---------------- which areas hold a point ----------------
function ma_in(array $r, float $lat, float $lon): bool {                    // flat ring lat, lon, …; even-odd rule
  $in = false; $n = count($r) - count($r) % 2;
  for ($i = 0, $j = $n - 2; $i < $n; $j = $i, $i += 2) if (($r[$i] > $lat) !== ($r[$j] > $lat) && $lon < ($r[$j + 1] - $r[$i + 1]) * ($lat - $r[$i]) / ($r[$j] - $r[$i]) + $r[$i + 1]) $in = !$in;
  return $in;
}
function ma_km(array $r, float $lat, float $lon): float {                   // km from a point to a ring's edge (flat earth: only used for a few km)
  $kx = 111.32 * cos($lat * M_PI / 180); $best = 1e9; $n = count($r) - count($r) % 2;
  for ($i = 0, $j = $n - 2; $i < $n; $j = $i, $i += 2) {
    $ax = ($r[$j + 1] - $lon) * $kx; $ay = ($r[$j] - $lat) * 111.32; $dx = ($r[$i + 1] - $lon) * $kx - $ax; $dy = ($r[$i] - $lat) * 111.32 - $ay; $l = $dx * $dx + $dy * $dy;
    $t = $l > 0 ? max(0, min(1, -($ax * $dx + $ay * $dy) / $l)) : 0; $best = min($best, hypot($ax + $t * $dx, $ay + $t * $dy));
  }
  return $best;
}
// ['in' => codes whose area holds the point, 'all' => every code of the country]; null = no area list for this country (not built yet, or it sends polygons)
// The outlines are simplified (~200 m), so a point in a thin gap or on a quay gets the nearest area within 3 km.
function ma_codes(string $cc, float $lat, float $lon): ?array {
  $f = ma_dir() . "/$cc.json"; $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null; if (!is_array($j['a'] ?? null)) return null;
  $in = $all = []; $near = [3.0, []];
  foreach ($j['a'] as [$codes, $bb, $rings]) {
    foreach ($codes as $c) $all[$c] = 1;
    if ($lat < $bb[0] - .05 || $lon < $bb[1] - .08 || $lat > $bb[2] + .05 || $lon > $bb[3] + .08) continue;
    $odd = false; foreach ($rings as $r) if (ma_in($r, $lat, $lon)) $odd = !$odd;
    if ($odd) array_push($in, ...$codes); else foreach ($rings as $r) { $d = ma_km($r, $lat, $lon); if ($d < $near[0]) $near = [$d, $codes]; }
  }
  return ['in' => $in ?: $near[1], 'all' => $all];
}

// ---------------- the answer ----------------
function ma_get(string $url, int $to = 12): ?string {
  $res = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => $to, 'header' => PWS_UA]]));
  return is_string($res) && $res !== '' ? $res : null;
}
// The full text of one warning, every language it has (CAP; an unchanging document)
function ma_text(string $cc, string $u, bool $home): array {
  $got = cache_remember("ma:txt:$u", 'meteoalarm', function () use ($cc, $u) {
    $x = ma_get(MA_FEED . '/api/v1/warnings/feeds-' . MA_CC[$cc] . "/$u", 6); if (!$x || !str_contains($x, '<info>')) return null;
    $o = []; $ts = fn($s) => $s !== '' ? (strtotime($s) ?: 0) : 0;
    foreach (array_slice(explode('<info>', $x), 1) as $i) {
      $h = explode('<area>', $i)[0]; $pa = fn($n) => preg_match("~<valueName>$n</valueName>\s*<value>(.*?)</value>~s", $h, $m) ? $m[1] : '';
      $o[] = ['l' => strtolower(substr(ma_tag($h, 'language') ?: 'en', 0, 2)), 'lv' => MA_LV[trim(explode(';', $pa('awareness_level') . ';;')[1])] ?? 0, 'ty' => (int)$pa('awareness_type'), 'on' => $ts(ma_tag($h, 'onset')) ?: $ts(ma_tag($h, 'effective')), 'ex' => $ts(ma_tag($h, 'expires')),
        'ev' => mb_substr(ma_tag($h, 'event'), 0, 160), 'hl' => mb_substr(ma_tag($h, 'headline'), 0, 240), 'body' => mb_substr(ma_tag($h, 'description'), 0, 4000), 'todo' => mb_substr(ma_tag($h, 'instruction'), 0, 3000),
        'by' => mb_substr(ma_tag($h, 'senderName'), 0, 120), 'im' => ma_tag($h, 'urgency') === 'Immediate'];
    }
    return $o ? [json_encode($o, JSON_UNESCAPED_UNICODE), 3 * 86400] : null;
  }, ['home' => $home, 'failBody' => '[]']);
  return $got ? (array)json_decode((string)$got['body'], true) : [];
}
function ma_alerts(float $lat, float $lon, string $cc, bool $home): array {
  $cc = strtoupper($cc); $no = fn($r) => ['ok' => false, 'reason' => $r]; if (!ma_cc($cc)) return $no('country');
  $got = cache_remember("ma:feed:v1:$cc", 'meteoalarm', function () use ($cc) {
    $x = ma_get(MA_FEED . '/feeds/meteoalarm-legacy-atom-' . MA_CC[$cc]);
    if (!$x || !str_contains($x, '<feed') || !str_contains($x, '</feed>')) return null;         // cut short: keep the last copy, its 'at' shows how old it is
    return [json_encode(['at' => time(), 'w' => ma_feed($x)]), 180];
  }, ['home' => $home, 'ipLimit' => !$home, 'failBody' => '[]']);
  $j = $got ? json_decode((string)$got['body'], true) : null; if (!is_array($j['w'] ?? null)) return $no('unavailable');
  $hit = []; $gap = false; $A = $j['w'] ? ma_codes($cc, $lat, $lon) : null;
  foreach ($j['w'] as $w) {
    if ($w['ex'] && $w['ex'] < time()) continue;
    $in = false; foreach ($w['p'] as $p) if (ma_in($p, $lat, $lon)) { $in = true; break; }
    foreach ($w['o'] ?? [] as $o) if (hypot(($o[0] - $lat) * 111.32, ($o[1] - $lon) * 111.32 * cos($lat * M_PI / 180)) <= $o[2]) $in = true;
    if (!$in && $A) $in = (bool)array_intersect($w['c'], $A['in']);
    if ($in) $hit[] = $w; elseif (!$w['p'] && empty($w['o']) && (!$A || !array_filter($w['c'], fn($c) => isset($A['all'][$c])))) $gap = true;   // can't tell where this one is
  }
  if (!$hit && $gap) return $no('areas');
  usort($hit, fn($a, $b) => [$b['lv'], $a['on']] <=> [$a['lv'], $b['on']]); $items = []; $seen = []; $n = 0; $t0 = microtime(true);
  foreach (array_slice($hit, 0, 12) as $w) {
    $T = $n++ < 8 && microtime(true) - $t0 < 8 ? ma_text($cc, $w['u'], $home) : [];   // each is a request the first time: after 8 s the rest wait for the next round, shown without their text until then
    // a message can hold several parts (times, levels) in several languages: the ones of this part
    $same = array_values(array_filter($T, fn($i) => $i['ex'] === $w['ex'] && $i['on'] === $w['on'] && $i['lv'] === $w['lv'])) ?: (isset($T[$w['ix']]) ? [$T[$w['ix']]] : []);
    $k = "ma.$w[ty].$w[lv]"; $seen[$k] = ($seen[$k] ?? 0) + 1; if ($seen[$k] > 1) $k .= '.' . $seen[$k];     // the same through updates (each update has a new number), so a folded banner stays folded
    $ur = $w['lv'] >= 4 ? MA_TYPE[$w['ty']][1] : '';
    $items[] = ['id' => $k, 'lv' => $w['lv'], 't' => MA_TYPE[$w['ty']][0], 'begins' => $w['on'], 'ends' => $w['ex'], 'sent' => $w['sent'], 'urg' => $ur,
      'now' => $ur !== '' && !empty($same[0]['im']), 'info' => array_map(fn($i) => array_intersect_key($i, array_flip(['l', 'ev', 'hl', 'body', 'todo', 'by'])), $same)];
  }
  return ['ok' => true, 'at' => (int)$j['at'], 'items' => $items];
}
// The text in the reader's language, else English, else the country's own. 'own' / 'ol' = the title in the country's own language, and which that is.
function ma_pick(array $it, string $lang): array {
  $I = $it['info']; unset($it['info']); $by = fn($l) => array_values(array_filter($I, fn($i) => $i['l'] === $l))[0] ?? null;
  $t = $by($lang) ?? $by('en') ?? ($I[0] ?? ['l' => '', 'ev' => '', 'hl' => '', 'body' => '', 'todo' => '', 'by' => '']); $o = array_values(array_filter($I, fn($i) => $i['l'] !== 'en'))[0] ?? $t;
  return $it + ['l' => $t['l'], 'title' => $t['hl'] ?: $t['ev'], 'body' => $t['body'], 'todo' => $t['todo'], 'by' => $o['by'] ?: $t['by'], 'own' => $o['hl'] ?: $o['ev'], 'ol' => $o['l']];
}

// ---------------- the area list ----------------
function ma_areas_built(): int { $j = is_file($f = ma_dir() . '/built.json') ? json_decode((string)file_get_contents($f), true) : null; return (int)($j['built'] ?? 0); }
// Does this site need it? A station in one of the countries, or visitors who may pick a place there
function ma_areas_wanted(): bool {
  require_once __DIR__ . '/seo.php'; if (ma_cc(seo_station()['cc'])) return true;
  $f = dirname(__DIR__) . '/admin_data/site.json'; $s = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; return !in_array('places', (array)($s['cards']['off'] ?? []), true);
}
// Douglas-Peucker on a flat ring (lat, lon, …), without recursion; keeps points that stand out more than $tol degrees
function ma_thin(array $r, float $tol): array {
  $n = intdiv(count($r), 2); if ($n < 5) return $r; $keep = [0 => 1, $n - 1 => 1]; $mid = 0; $far = -1;
  for ($i = 1; $i < $n; $i++) { $d = hypot($r[2 * $i] - $r[0], $r[2 * $i + 1] - $r[1]); if ($d > $far) { $far = $d; $mid = $i; } }   // a ring closes on itself: split it at its far side first
  $keep[$mid] = 1; $st = [[0, $mid], [$mid, $n - 1]];
  while ($st) {
    [$a, $b] = array_pop($st); if ($b - $a < 2) continue; $ay = $r[2 * $a]; $ax = $r[2 * $a + 1]; $dy = $r[2 * $b] - $ay; $dx = $r[2 * $b + 1] - $ax; $l = hypot($dx, $dy) ?: 1e-9; $m = 0; $k = 0;
    for ($i = $a + 1; $i < $b; $i++) { $d = abs(($r[2 * $i + 1] - $ax) * $dy - ($r[2 * $i] - $ay) * $dx) / $l; if ($d > $m) { $m = $d; $k = $i; } }
    if ($m > $tol) { $keep[$k] = 1; $st[] = [$a, $k]; $st[] = [$k, $b]; }
  }
  ksort($keep); $o = []; foreach ($keep as $i => $_) { $o[] = round($r[2 * $i], 3); $o[] = round($r[2 * $i + 1], 3); } return $o;
}
function ma_areas_build(): array {
  require_once __DIR__ . '/lists.php'; lists_ini(); $dir = ma_dir(); $tmp = null;
  try {
    if (!lists_mkdir($dir)) throw new RuntimeException("cannot write into $dir");
    $tree = json_decode((string)ma_get(MA_AREAS, 20), true); $pick = function (string $re) use ($tree) { $n = array_values(array_filter(array_column(is_array($tree) ? $tree : [], 'name'), fn($x) => preg_match($re, $x))); sort($n); return end($n) ?: null; };
    $geo = $pick('~^MeteoAlarm_Geocodes_\d{4}_\d\d_\d\d\.json$~'); $alias = $pick('~^MeteoAlarm_Geocodes-Aliases_\d{4}_\d\d_\d\d\.csv$~'); if (!$geo || !$alias) throw new RuntimeException('MeteoAlarm\'s area list was not found');
    $old = is_file("$dir/built.json") ? json_decode((string)file_get_contents("$dir/built.json"), true) : null; $mark = fn($n) => lists_put("$dir/built.json", json_encode(['built' => time(), 'src' => [$geo, $alias], 'n' => $n]));
    if (($old['src'] ?? null) === [$geo, $alias]) { $mark($old['n'] ?? 0); return ['ok' => true, 'msg' => 'still the newest (' . $geo . ')']; }
    $al = []; foreach (explode("\n", (string)ma_get(MA_AREA_RAW . $alias, 30)) as $l) { $r = str_getcsv(trim($l), ',', '"', ''); if (count($r) >= 3) $al[$r[0]][] = $r[1]; }
    if (count($al) < 500) throw new RuntimeException('the list of other area codes is unreadable');
    $s = (string)@file_get_contents(MA_AREA_RAW . $geo, false, stream_context_create(['http' => ['timeout' => 120, 'header' => PWS_UA]])); if (strlen($s) < 5e6 || !str_ends_with(rtrim($s), '}')) throw new RuntimeException('could not download the area list');
    // one area at a time: decoding all 31 MB at once would need over 500 MB of memory
    $C = []; $n = 0; $a = strpos($s, '{"geometry":');
    while ($a !== false) {
      $b = strpos($s, ',{"geometry":', $a); $f = json_decode($b === false ? substr($s, $a, strrpos($s, ']') - $a) : substr($s, $a, $b - $a), true);
      if (!$f && $b === false) $f = json_decode(substr($s, $a, strrpos($s, '}]') + 1 - $a), true);
      $a = $b === false ? false : $b + 1; $g = $f['geometry'] ?? null; $p = $f['properties'] ?? []; if (!$g || !preg_match('/^[A-Z]{2}$/', $cc = (string)($p['country'] ?? ''))) continue;
      $rings = []; $bb = [90, 180, -90, -180];
      foreach ($g['type'] === 'MultiPolygon' ? $g['coordinates'] : [$g['coordinates']] as $poly) foreach ($poly as $ring) {
        $r = []; foreach ($ring as $q) { $r[] = $q[1]; $r[] = $q[0]; $bb = [min($bb[0], $q[1]), min($bb[1], $q[0]), max($bb[2], $q[1]), max($bb[3], $q[0])]; }
        $r = ma_thin($r, .002); if (count($r) >= 8) $rings[] = $r;
      }
      if ($rings) { $C[$cc][] = [array_values(array_unique([(string)$p['code'], ...($al[$p['code']] ?? [])])), array_map(fn($v) => round($v, 3), $bb), $rings]; $n++; }
    }
    unset($s); if ($n < 1000) throw new RuntimeException("only $n areas could be read (format changed?)");
    foreach ($C as $cc => $x) if (!lists_put("$dir/$cc.json", json_encode(['a' => $x]))) throw new RuntimeException("cannot write into $dir");
    foreach (glob("$dir/??.json") ?: [] as $f) if (!isset($C[basename($f, '.json')])) @unlink($f);                   // a country that now sends outlines itself
    if (!$mark($n)) throw new RuntimeException("cannot write into $dir");
    return ['ok' => true, 'msg' => "$n areas in " . count($C) . " countries ($geo)"];
  } catch (Throwable $e) { return ['ok' => false, 'msg' => $e->getMessage()]; }
}
