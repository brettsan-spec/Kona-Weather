<?php
/* =============================================================================
   lib/jmafeed.php — two JMA files read for the home station (2027-01-01). Web-blocked. Free, no key; only used when the station is in Japan.
     jma_feed()     the prefecture's warning file as JMA sends it: ['body' JSON text, 'at' when JMA last really answered] or null. For warnings.php,
                    lib/jmawarn.php (Discord, phone alerts). Saved 2 min in the shared cache (lib/cache.php). It used to be a file, jma_warn_cache.json:
                    when the scheduled task (root) had made it, the web server could not write it any more, and PHP's "Permission denied" text in front
                    of the JSON made the page say "Warnings unavailable" (owner's report 2027-01-01). The database has no file owners.
     jma_strikes()  lightning in the last LT_JMA_SEC all over Japan: [[ts, lat, lon], …], or null when it can't be read. JMA's own detection network
                    (LIDEN, the "liden" layer of its nowcast map): one small file every 5 minutes, about 2 minutes behind.
     lt_quiet()     true = no need to ask Xweather about lightning at the station: JMA saw no strike within LT_JMA_KM and our own log has none in the
                    last 30 minutes. false = ask. null = JMA can't say (not in Japan, or unreadable): the caller goes by forecast and advisory as before.
   Why: a Xweather lightning check costs 10 accesses. A thunderstorm advisory can last for days on the Sea of Japan coast in winter, and asking
   every 5 minutes all that time cost up to 3,080 of 5,000 accesses a day for 0 to 13 strikes (17 to 28 December 2026).
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/cache.php';
require_once __DIR__ . '/lightning.php';
const JMA_NOWC = 'https://www.jma.go.jp/bosai/jmatile/data/nowc/';
const LT_JMA_KM = 75;       // a strike this close makes us ask Xweather (which looks 50 km around): a storm moves about 7 km while JMA's file is on its way
const LT_JMA_SEC = 900;     // how far back JMA's strikes count

function jma_fetch(string $u): ?string {
  $b = @file_get_contents($u, false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA]]));
  if (is_string($b) && str_starts_with($b, "\x1f\x8b")) $b = @gzdecode($b);   // the strike files are stored compressed and come that way whatever we ask for
  return is_string($b) && $b !== '' && is_array(json_decode($b, true)) ? $b : null;
}
function jma_feed(): ?array {
  if (JMA_FEED === '') return null;
  $r = cache_remember('jma:feed:' . basename(JMA_FEED), 'jma', function () { $b = jma_fetch(JMA_FEED); return $b !== null ? [$b, 120] : null; });
  return $r ? ['body' => $r['body'], 'at' => $r['at']] : null;
}
function jma_strikes(): ?array {
  $r = cache_remember('jma:liden:v1', 'jma', function () {
    $j = json_decode((string)jma_fetch(JMA_NOWC . 'targetTimes_N3.json'), true); if (!is_array($j)) return null;
    $T = [];
    foreach ($j as $e) if (in_array('liden', (array)($e['elements'] ?? []), true) && preg_match('/^\d{14}$/', (string)($e['basetime'] ?? '')) && ($e['validtime'] ?? '') === $e['basetime']) $T[] = $e['basetime'];
    rsort($T); if (!$T) return null;
    $ts = fn($t) => (int)DateTime::createFromFormat('YmdHis', $t, new DateTimeZone('UTC'))->getTimestamp();
    $new = $ts($T[0]); $s = [];
    foreach (array_slice($T, 0, 4) as $i => $t) {
      if ($new - $ts($t) > LT_JMA_SEC) break;                              // 5-minute files: the newest and what is needed before it
      $f = cache_remember("jma:liden:$t", 'jma', function () use ($t) {
        $g = json_decode((string)jma_fetch(JMA_NOWC . "$t/none/$t/surf/liden/data.geojson?id=liden"), true); if (!isset($g['features']) || !is_array($g['features'])) return null;
        $o = [];
        foreach ($g['features'] as $x) {
          $c = $x['geometry']['coordinates'] ?? null; $at = strtotime(str_replace('/', '-', substr((string)($x['properties']['obstimeJST'] ?? ''), 0, 19)) . ' +0900');
          if (isset($c[0], $c[1]) && $at) $o[] = [$at, round((float)$c[1], 2), round((float)$c[0], 2)];
        }
        return [json_encode($o), 3600];                                    // finished files never change
      });
      if (!$f) { if ($i === 0) return null; continue; }                     // the newest one is needed; an older gap is not worth 10 accesses a look
      $s = array_merge($s, json_decode($f['body'], true) ?: []);
    }
    return [json_encode(['new' => $new, 's' => $s]), max(60, min(300, $new + 300 + 130 - time()))];   // until the next file should be there
  });
  $j = $r ? json_decode($r['body'], true) : null;
  if (!is_array($j) || time() - (int)($j['new'] ?? 0) > 1200) return null;  // older than 20 minutes says nothing about now
  return array_values(array_filter($j['s'], fn($x) => $x[0] >= time() - LT_JMA_SEC - 300));
}
function lt_quiet(): ?bool {
  if (JMA_FEED === '') return null;
  $s = jma_strikes(); if ($s === null) return null;
  $r = M_PI / 180;
  foreach ($s as [, $la, $lo]) {
    $h = sin(($la - STATION_LAT) * $r / 2) ** 2 + cos(STATION_LAT * $r) * cos($la * $r) * sin(($lo - STATION_LON) * $r / 2) ** 2;
    if (12742 * asin(min(1, sqrt($h))) <= LT_JMA_KM) return false;
  }
  if (lt_recent(1800) > 0) return false;
  $k = 'jma:ltnote'; $c = cache_get($k);                                   // the log notes that this time was watched (the page says since when strikes are counted today), every 15 minutes
  if (!$c || $c['expires_at'] <= time()) { cache_put($k, 'jma', '1', 900); lt_record([], 'jma'); }
  return true;
}
