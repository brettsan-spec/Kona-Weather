<?php
// lib/nws.php — official US warnings straight from the National Weather Service (api.weather.gov; 2026-12-18, owner's request). Web-blocked.
// Used by nws.php (the page) and lib/discord.php. Free, no key, no published limit (a custom User-Agent is required: PWS_UA).
//   nws_cc($cc)                     is this country code served by the NWS? (USA and its territories)
//   nws_alerts($lat, $lon, $home)   → ['ok' => true, 'at' => time of the last real answer, 'items' => [...]] or null when it can't be read
//   nws_reduce($json)               the NWS answer → items (below), worst first
// Point lookups follow the storm's own outline, not the county (checked 2026-12-18), so a place just outside a warning isn't warned.
// Item: id (VTEC office.phenomenon.significance.number: the same through every update of one warning), name, lv 2–5 (5 = emergency,
//   4 = urgent), kind W|A|Y|S (warning, watch, advisory, statement), begins / ends (ISO or null: open-ended), exp (when the message
//   lapses), body, todo (official "what to do"), urg (warn_urgent(), '' = no banner), now (act at once, not "expected later").
// Cancelled warnings arrive as urgency "Past" / response "AllClear" and are dropped.
require_once __DIR__ . '/station.php'; require_once __DIR__ . '/cache.php'; require_once __DIR__ . '/xwreduce.php';
const NWS_CC = ['US', 'PR', 'GU', 'VI', 'AS', 'MP'];
if (!defined('NWS_API')) define('NWS_API', 'https://api.weather.gov');   // a test can point it at a stand-in
function nws_cc(string $cc): bool { return in_array(strtoupper($cc), NWS_CC, true); }
function nws_text($s, int $max): string {
  $s = preg_replace_callback('/\*\s*([A-Z][A-Z ]+?)\.\.\.\s*/', fn($m) => ucfirst(strtolower($m[1])) . ': ', (string)$s);   // "* WHAT...West winds" → "What: West winds"
  return mb_substr(trim(preg_replace('/\s+/u', ' ', $s)), 0, $max);
}
function nws_reduce(array $j): array {
  $items = [];
  foreach ((array)($j['features'] ?? []) as $f) {
    $p = (array)($f['properties'] ?? []); $P = (array)($p['parameters'] ?? []); $name = mb_substr(trim((string)($p['event'] ?? '')), 0, 120);
    if ($name === '' || ($p['status'] ?? '') !== 'Actual' || ($p['messageType'] ?? '') === 'Cancel' || ($p['urgency'] ?? '') === 'Past' || ($p['response'] ?? '') === 'AllClear') continue;
    $low = strtolower($name); $tag = fn($k) => strtoupper((string)($P[$k][0] ?? ''));
    $dmg = str_starts_with($low, 'tornado') ? $tag('tornadoDamageThreat') : (str_starts_with($low, 'flash flood') ? $tag('flashFloodDamageThreat') : $tag('thunderstormDamageThreat'));
    $emg = $dmg === 'CATASTROPHIC'; $urg = warn_urgent($name, '', $emg, $dmg);
    if ($emg && str_starts_with($low, 'tornado')) $name = 'Tornado Emergency'; elseif ($emg && str_starts_with($low, 'flash flood')) $name = 'Flash Flood Emergency';
    $kind = preg_match('/(warning|emergency|immediate)$/i', $name) ? 'W' : (preg_match('/watch$/i', $name) ? 'A' : (preg_match('/advisory$/i', $name) ? 'Y' : 'S'));
    $id = preg_match('~^/[A-Z]\.[A-Z]{3}\.([A-Z]{4}\.[A-Z]{2}\.[A-Z]\.\d{4})\.~', (string)($P['VTEC'][0] ?? ''), $m) ? $m[1] : $low;
    $evac = $urg === 'evac'; if ($evac && $id === $low) $id .= '.' . crc32((string)($p['areaDesc'] ?? ''));   // evacuation orders have no VTEC: two orders for different areas are two warnings
    $it = ['id' => $id, 'name' => $name, 'lv' => $emg ? 5 : ($urg !== '' ? 4 : ($kind === 'W' ? 3 : 2)), 'kind' => $kind, 'begins' => $p['onset'] ?? ($p['effective'] ?? null),
      'ends' => $p['ends'] ?? null, 'exp' => $p['expires'] ?? null, 'sent' => (string)($p['sent'] ?? ''), 'body' => $evac ? '' : nws_text($p['description'] ?? '', 900),
      'todo' => $evac ? nws_text(($p['description'] ?? '') . "\n" . ($p['instruction'] ?? ''), 1500) : nws_text($p['instruction'] ?? '', 700),   // an order's streets are in its description, and it often covers only part of the county it is sent for
      'urg' => $urg, 'now' => $urg !== '' && ($p['urgency'] ?? '') === 'Immediate'];
    if (!isset($items[$id]) || strtotime($items[$id]['sent']) < strtotime($it['sent'])) $items[$id] = $it;   // the newest message about one warning
  }
  $items = array_values($items); usort($items, fn($a, $b) => [$b['lv'], $b['now']] <=> [$a['lv'], $a['now']]);
  return array_slice($items, 0, 20);
}
function nws_alerts(float $lat, float $lon, bool $home): ?array {
  $pt = round($lat, 2) . ',' . round($lon, 2);
  $got = cache_remember("nws:alerts:v1:$pt", 'nws', function () use ($pt) {
    $res = @file_get_contents(NWS_API . "/alerts/active?status=actual&point=$pt", false, stream_context_create(['http' => ['timeout' => 6, 'ignore_errors' => true, 'header' => PWS_UA . "Accept: application/geo+json\r\n"]]));
    $st = preg_match('~^HTTP/\S+\s+(\d+)~', (string)(($http_response_header ?? [])[0] ?? ''), $m) ? (int)$m[1] : 0; $j = is_string($res) ? json_decode($res, true) : null;
    if ($st === 400 && is_array($j) && str_contains((string)($j['detail'] ?? ''), 'out of bounds')) return ['{"ok":false,"reason":"outside"}', 86400];   // a point the NWS doesn't serve
    if ($st !== 200 || !is_array($j) || !isset($j['features'])) return null;              // keep the last copy; its 'at' shows how old it is
    return [json_encode(['ok' => true, 'at' => time(), 'items' => nws_reduce($j)], JSON_UNESCAPED_UNICODE), 55];   // under a minute: pages ask once a minute
  }, ['home' => $home, 'ipLimit' => !$home, 'failBody' => '{"ok":false,"reason":"unavailable"}']);
  $j = $got ? json_decode((string)$got['body'], true) : null; return !empty($j['ok']) ? $j : null;
}
