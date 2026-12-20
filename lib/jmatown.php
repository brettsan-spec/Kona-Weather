<?php
/* =============================================================================
   lib/jmatown.php — JMA's own warnings for a visitor's place in Japan (owner's request 2026-12-20; warnings.php?lat=&lon=). Web-blocked.
   Before, places used Xweather's copy of them: names like "Severe snow or ice" for a Heavy Snow Warning, and a fog advisory for Nagano
   city was missing. Xweather is now the backup. Free, no key.
     jma_town($lat,$lon)          the JMA towns at a position: [['c' code, 'f' office file, 'en', 'ja'], …]; several when JMA splits a city
                                  (Nagano: the plain / Togakushi); [] = not in Japan; null = couldn't be read. Kept 30 days per 0.01°.
     jma_town_codes($muni,$area)  municipality number (GSI) → JMA town codes; also used by lib/home.php (admin Station page)
     jma_place_warnings($lat,$lon) {ok, at, rep, town, items:[{code, status, part:{en,ja}|null}]}; 'at' = when JMA last really answered;
                                  part = the warning counts for only that part of a split city (the position alone doesn't say which part it is)
   Sources: GSI Japan (position → municipality number), JMA area.json, JMA's warning file of the prefecture (reduced to town → warnings, 2 min).
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/cache.php';
const JMA_OFFICE_IN = ['014030' => '014100', '460040' => '460100'];        // two offices have also published inside a neighbour's file: looked at when the town isn't in its own (2026-12-20: it is)

function jma_json(string $u): ?array {
  $b = @file_get_contents($u, false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
  $j = is_string($b) ? json_decode($b, true) : null; return is_array($j) ? $j : null;
}
function jma_town_codes(string $m, array $A): array {
  $hit = fn($pre) => array_values(array_filter(array_map('strval', array_keys($A['class20s'])), fn($c) => str_starts_with($c, $pre)));
  $codes = $hit($m);
  if (!$codes) {                                                          // a ward of a big city (14104): JMA warns for the city (14100), the nearest lower number
    $low = ''; foreach ($A['class20s'] as $c => $_) { $c5 = substr(str_pad((string)$c, 7, '0', STR_PAD_LEFT), 0, 5); if (substr($c5, 0, 2) === substr($m, 0, 2) && $c5 < $m && $c5 > $low) $low = $c5; }
    if ($low !== '' && $low[4] === '0') $codes = $hit($low);
  }
  return $codes;
}
function jma_office(string $c, array $A): string { $x = $A['class20s'][$c] ?? []; return (string)($A['class10s'][$A['class15s'][$x['parent'] ?? '']['parent'] ?? '']['parent'] ?? ''); }

function jma_town(float $lat, float $lon): ?array {
  $p = sprintf('%.2f,%.2f', $lat, $lon);
  $r = cache_remember("jma:town:v2:$p", 'jma', function () use ($lat, $lon) {
    $g = jma_json(sprintf('https://mreversegeocoder.gsi.go.jp/reverse-geocoder/LonLatToAddress?lat=%.2f&lon=%.2f', $lat, $lon)); if ($g === null) return null;
    if (!isset($g['results']['muniCd'])) return ['[]', 86400];             // the sea, or another country
    $a = cache_remember('jma:area', 'jma', function () { $j = jma_json('https://www.jma.go.jp/bosai/common/const/area.json'); return isset($j['class20s'], $j['offices']) ? [json_encode($j, JSON_UNESCAPED_UNICODE), 7 * 86400] : null; });
    $A = $a ? json_decode($a['body'], true) : null; if (!isset($A['class20s'])) return null;
    $o = [];
    foreach (jma_town_codes(str_pad((string)$g['results']['muniCd'], 5, '0', STR_PAD_LEFT), $A) as $c) if (($f = jma_office($c, $A)) !== '')
      $o[] = ['c' => $c, 'f' => $f, 'en' => (string)($A['class20s'][$c]['enName'] ?? ''), 'ja' => (string)$A['class20s'][$c]['name']];
    return [json_encode($o, JSON_UNESCAPED_UNICODE), $o ? 30 * 86400 : 86400];
  }, ['ipLimit' => true]);
  $j = $r ? json_decode($r['body'], true) : null; return is_array($j) ? $j : null;
}
// One prefecture's warnings: {rep, t: {town code: {warning code: status}}}. Every town is listed, also without warnings ({}).
// The same reading as parseWarn() in hero-warnings.js: the file holds several announcements, a warning counts unless it says lifted (解除).
function jma_office_warnings(string $f): ?array {
  $r = cache_remember("jma:warn:v1:$f", 'jma', function () use ($f) {
    $j = jma_json("https://www.jma.go.jp/bosai/warning/data/r8/$f.json"); if (!$j) return null;
    $t = []; $rep = '';
    foreach (isset($j[0]) ? $j : [$j] as $el) {
      $rep = max($rep, (string)($el['reportDatetime'] ?? ''));
      foreach ((array)($el['warning']['class20Items'] ?? []) as $it) {
        $c = (string)($it['areaCode'] ?? ''); $t[$c] ??= [];
        foreach ((array)($it['kinds'] ?? []) as $k) if (isset($k['code']) && ($k['status'] ?? '') !== '' && !preg_match('/解除|発表警報・注意報はなし/u', (string)$k['status'])) $t[$c]['k' . str_pad((string)$k['code'], 2, '0', STR_PAD_LEFT)] = (string)$k['status'];
      }
    }
    return $t ? [json_encode(['rep' => $rep, 't' => $t], JSON_UNESCAPED_UNICODE), 120] : null;
  }, ['ipLimit' => true]);
  $j = $r ? json_decode($r['body'], true) : null; return isset($j['t']) ? $j + ['at' => $r['at']] : null;
}
function jma_place_warnings(float $lat, float $lon): array {
  $T = jma_town($lat, $lon); if ($T === null) return ['ok' => false, 'reason' => 'unavailable']; if (!$T) return ['ok' => false, 'reason' => 'outside'];
  $by = []; $rep = ''; $at = time();
  foreach ($T as $i => $t) {
    $w = jma_office_warnings($t['f']); if (!isset($w['t'][$t['c']]) && isset(JMA_OFFICE_IN[$t['f']])) $w = jma_office_warnings(JMA_OFFICE_IN[$t['f']]);
    if (!$w || !isset($w['t'][$t['c']])) return ['ok' => false, 'reason' => 'unavailable'];   // never "no warnings" for a town the file doesn't name
    $rep = max($rep, $w['rep']); $at = min($at, $w['at']);
    foreach ($w['t'][$t['c']] as $k => $st) { $by[$k]['st'] ??= $st; $by[$k]['in'][] = $i; }
  }
  $items = [];
  foreach ($by as $k => $b) {
    $nm = fn(string $l) => implode($l === 'ja' ? '、' : '; ', array_map(fn($i) => $T[$i][$l], $b['in']));
    $items[] = ['code' => substr($k, 1), 'status' => $b['st'], 'part' => count($b['in']) < count($T) ? ['en' => $nm('en'), 'ja' => $nm('ja')] : null];
  }
  return ['ok' => true, 'at' => $at, 'rep' => $rep, 'town' => $T[0]['c'], 'items' => $items];
}
