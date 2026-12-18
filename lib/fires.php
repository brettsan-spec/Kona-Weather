<?php
// lib/fires.php — current wildfires in the USA from the interagency fire list (NIFC / WFIGS "Incident Locations Current", an open ArcGIS
// layer: free, no key; 2026-12-18, owner's request). Web-blocked; used by fires.php (the page's wildfire chip).
//   fires_us()                  → ['ok' => true, 'at' => last real answer, 'f' => every counted fire in the country] or null. ONE request every 15 min for
//                                 everybody, so no visitor's position ever leaves this server
//   fires_reduce($features)     NIFC records → the small list (which fires count: below)
//   fires_near($list, $lat, $lon)  the ones near a point, nearest first
// Which fires count (real data checked 2026-12-18):
//   - wildfires only (planned burns and complexes are other categories), not out, controlled or 100 % contained
//   - found in the last FIRE_DAYS days, or with an official situation report (ICS-209) that recent. NOT the record's "modified" date: office
//     edits keep half-year-old forgotten fires "modified 2 days ago".
//   - size = the current size, else the size at discovery (Los Angeles logs several 0.01-acre calls a day with no current size); no size at all =
//     "not known yet", only for the first FIRE_NEW_DAYS days
// Owner's distances: 100 acres or more within 50 km, 10 acres or more (or size not known yet) within 15 km.
require_once __DIR__ . '/station.php'; require_once __DIR__ . '/cache.php';
if (!defined('FIRES_API')) define('FIRES_API', 'https://services3.arcgis.com/T4QMspbfLg3qTGWY/arcgis/rest/services/WFIGS_Incident_Locations_Current/FeatureServer/0/query');   // a test can point it at a stand-in
const FIRE_DAYS = 7, FIRE_NEW_DAYS = 2, FIRE_FAR = 50, FIRE_NEAR = 15, FIRE_BIG = 100, FIRE_MIN = 10, FIRE_OLD = 21600;   // FIRE_OLD: a copy older than 6 h is not shown

function fires_reduce(array $features, ?int $now = null): array {
  $now = $now ?? time(); $out = []; $s = fn($v) => is_numeric($v) && $v > 0 ? intdiv((int)$v, 1000) : 0;
  foreach ($features as $f) {
    $a = (array)($f['attributes'] ?? []); $g = (array)($f['geometry'] ?? []);
    if (($a['IncidentTypeCategory'] ?? '') !== 'WF' || !is_numeric($g['x'] ?? null) || !is_numeric($g['y'] ?? null)) continue;
    if ($s($a['FireOutDateTime'] ?? null) || $s($a['ControlDateTime'] ?? null) || $s($a['ContainmentDateTime'] ?? null)) continue;
    $pc = is_numeric($a['PercentContained'] ?? null) ? (int)round($a['PercentContained']) : null; if ($pc !== null && $pc >= 100) continue;
    $t = $s($a['FireDiscoveryDateTime'] ?? null); $rep = $s($a['ICS209ReportDateTime'] ?? null); if ($rep > $now + 3600) $rep = 0;
    if (!$t || $now - max($t, $rep) > FIRE_DAYS * 86400) continue;
    $ac = is_numeric($a['IncidentSize'] ?? null) ? (float)$a['IncidentSize'] : (is_numeric($a['DiscoveryAcres'] ?? null) ? (float)$a['DiscoveryAcres'] : null);
    if ($ac === null ? $now - $t > FIRE_NEW_DAYS * 86400 : $ac < FIRE_MIN) continue;
    $n = trim(preg_replace('/\s+/', ' ', (string)($a['IncidentName'] ?? ''))); if ($n !== '' && $n === strtoupper($n)) $n = ucwords(strtolower($n), " -(/");   // "BEE HAVEN" → "Bee Haven"
    $out[] = ['n' => substr(preg_replace('/[^\x20-\x7E]/', '', $n), 0, 60), 'la' => round((float)$g['y'], 3), 'lo' => round((float)$g['x'], 3), 'ac' => $ac === null ? null : (int)round($ac), 'pc' => $pc, 't' => $t, 'rep' => $rep];
  }
  return $out;
}
function fires_us(): ?array {
  $got = cache_remember('nifc:fires:v1', 'nifc', function () {
    $q = ['where' => "IncidentTypeCategory='WF' AND FireOutDateTime IS NULL AND (PercentContained<100 OR PercentContained IS NULL) AND (IncidentSize>=" . FIRE_MIN . " OR IncidentSize IS NULL)"
            . ' AND (FireDiscoveryDateTime > CURRENT_TIMESTAMP - INTERVAL \'' . FIRE_DAYS . "' DAY OR ICS209ReportDateTime > CURRENT_TIMESTAMP - INTERVAL '" . FIRE_DAYS . "' DAY)",
          'outFields' => 'IncidentName,IncidentTypeCategory,IncidentSize,DiscoveryAcres,PercentContained,FireDiscoveryDateTime,ICS209ReportDateTime,FireOutDateTime,ControlDateTime,ContainmentDateTime',
          'outSR' => 4326, 'orderByFields' => 'OBJECTID', 'resultRecordCount' => 2000, 'f' => 'json'];
    $all = [];
    for ($p = 0; $p < 3; $p++) {                                                      // one answer holds 2,000; a busy August needs one page, rarely two
      $res = @file_get_contents(FIRES_API . '?' . http_build_query($q + ['resultOffset' => $p * 2000]), false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
      $j = is_string($res) ? json_decode($res, true) : null; if (!is_array($j) || !is_array($j['features'] ?? null)) return null;   // ArcGIS sends its errors as 200 {"error":…}
      $all = array_merge($all, $j['features']); if (empty($j['exceededTransferLimit'])) break;
    }
    return [json_encode(['ok' => true, 'at' => time(), 'f' => fires_reduce($all)]), 900, $p + 1];
  }, ['home' => true, 'failBody' => '{"ok":false}']);
  $j = $got ? json_decode((string)$got['body'], true) : null; return !empty($j['ok']) && time() - (int)$j['at'] < FIRE_OLD ? $j : null;
}
function fires_near(array $list, float $lat, float $lon): array {
  $r = M_PI / 180; $out = [];
  foreach ($list as $f) {
    if (abs($f['la'] - $lat) > 1) continue;
    $dl = ($f['lo'] - $lon) * $r; $a = sin(($f['la'] - $lat) * $r / 2) ** 2 + cos($lat * $r) * cos($f['la'] * $r) * sin($dl / 2) ** 2; $km = 12742 * asin(min(1, sqrt($a)));
    if ($km > ($f['ac'] !== null && $f['ac'] >= FIRE_BIG ? FIRE_FAR : FIRE_NEAR)) continue;
    $b = atan2(sin($dl) * cos($f['la'] * $r), cos($lat * $r) * sin($f['la'] * $r) - sin($lat * $r) * cos($f['la'] * $r) * cos($dl)) / $r;
    $out[] = ['n' => $f['n'], 'km' => round($km, 1), 'b' => ((int)round($b) + 360) % 360, 'ac' => $f['ac'], 'pc' => $f['pc'], 't' => $f['t'], 'rep' => $f['rep']];
  }
  usort($out, fn($x, $y) => $x['km'] <=> $y['km']); return array_slice($out, 0, 8);
}
