<?php
/* =============================================================================
   lib/jmasnow.php — snow on the ground and precipitation from JMA's AMeDAS stations, for the home station (owner's request
   2026-12-05: the Davis rain gauge plugs with snow in winter, so it reads nothing while it snows). Web-blocked by lib/.htaccess.
   Two stations, set in station_config.php (Japan only; empty = off):
     jma_snow    the nearest AMeDAS station that MEASURES SNOW (Fujisato: 32126 Takanosu, 12 km): depth on the ground, new snow in
                 the last 1/6/12/24 h (hourly), plus today's normal, % of normal and its record from JMA's snow table (snc00_rct.csv)
     jma_precip  the nearest AMeDAS rain gauge (Fujisato: 32071, 3 km). In snowy regions JMA's gauges are HEATED, so snow is melted
                 and counted: what the Davis gauge would show if it weren't blocked
   Sources (free, no key; credit "JMA" in the footer; values are processed by this site):
     https://www.jma.go.jp/bosai/amedas/const/amedastable.json          station names + positions (kept 30 days)
     https://www.jma.go.jp/bosai/amedas/data/point/<code>/<YYYYMMDD>_<HH>.json   3-hour blocks of 10-minute readings (JST); snow
        values only on the hour. Each field is [value, quality]; quality 0 = normal, 1 = nearly normal, anything else ignored.
     https://www.data.jma.go.jp/stats/data/mdrr/snc_rct/alltable/snc00_rct.csv  every snow station's depth, normal, % and record
        (Shift_JIS, hourly)
   Everything goes through lib/cache.php (source 'jma', no request limit): finished blocks are kept 3 days (they never change),
   the current block 5 min, the combined answer (snow_data) 5 min.
   Logging (step 2): every hourly row seen is also written to pws_cache.snow_hour (tools/cache_setup.sql; INSERT IGNORE, so repeats
   cost nothing). tools/lightning_watch.php calls snow_data() every minute, so the log keeps going with no page open. JMA only keeps
   recent days online, which is why the log matters: it gives "Snowfall this winter" and "Deepest this winter".
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/cache.php';
const JMA_BASE = 'https://www.jma.go.jp/bosai/amedas/';
const JMA_SNC = 'https://www.data.jma.go.jp/stats/data/mdrr/snc_rct/alltable/snc00_rct.csv';

function jma_get(string $url): ?string {
  $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8, 'header' => PWS_UA, 'ignore_errors' => false]]));
  return $r === false || $r === '' ? null : $r;
}
function jma_v($f): ?float { return is_array($f) && isset($f[0]) && is_numeric($f[0]) && in_array((int)($f[1] ?? 0), [0, 1], true) ? (float)$f[0] : null; }   // [value, quality]
function jma_ms(string $k): int { return (int)(DateTime::createFromFormat('YmdHis', $k, new DateTimeZone('Asia/Tokyo'))->getTimestamp() * 1000); }

// Station names and distance from the home station (amedastable.json, kept 30 days)
function jma_station(string $code): ?array {
  $r = cache_remember('jma:amedastable', 'jma', function () { $b = jma_get(JMA_BASE . 'const/amedastable.json'); return $b && json_decode($b) ? [$b, 30 * 86400] : null; });
  $t = $r ? json_decode($r['body'], true) : null; $s = $t[$code] ?? null; if (!$s) return null;
  $la = $s['lat'][0] + $s['lat'][1] / 60; $lo = $s['lon'][0] + $s['lon'][1] / 60; $rad = M_PI / 180;
  $h = sin(($la - STATION_LAT) * $rad / 2) ** 2 + cos(STATION_LAT * $rad) * cos($la * $rad) * sin(($lo - STATION_LON) * $rad / 2) ** 2;
  return ['en' => (string)($s['enName'] ?? $code), 'ja' => (string)($s['kjName'] ?? ''), 'km' => round(2 * 6371 * asin(sqrt($h)), 1), 'alt' => (int)($s['alt'] ?? 0)];
}
// All readings of one station from $fromMs on: key "YYYYMMDDHHMMSS" (JST) => fields. Fetches the 3-hour blocks that cover it.
function jma_points(string $code, int $fromMs): array {
  $tz = new DateTimeZone('Asia/Tokyo'); $out = [];
  $t = (new DateTime('@' . intdiv($fromMs, 1000)))->setTimezone($tz); $t->setTime(intdiv((int)$t->format('G'), 3) * 3, 0);
  $now = new DateTime('now', $tz);
  for ($i = 0; $i < 12 && $t <= $now; $i++, $t->modify('+3 hours')) {
    $blk = $t->format('Ymd') . '_' . $t->format('H'); $end = (clone $t)->modify('+3 hours');
    $done = $end->getTimestamp() < time() - 1800;                     // finished half an hour ago: it won't change any more
    $r = cache_remember("jma:pt:$code:$blk", 'jma', function () use ($code, $blk, $done) {
      $b = jma_get(JMA_BASE . "data/point/$code/$blk.json"); return $b && json_decode($b) !== null ? [$b, $done ? 3 * 86400 : 300] : null; }, ['failBody' => '{}']);
    foreach ((array)json_decode($r['body'] ?? '{}', true) as $k => $v) if (is_array($v) && jma_ms((string)$k) >= $fromMs) $out[(string)$k] = $v;
  }
  ksort($out); return $out;
}
// JMA's snow table: today's normal, % of normal and the record for one station (hourly; Shift_JIS)
function jma_snow_table(string $code): ?array {
  $r = cache_remember('jma:snc00', 'jma', function () {
    $b = jma_get(JMA_SNC); if ($b === null) return null;
    $u = function_exists('mb_convert_encoding') ? @mb_convert_encoding($b, 'UTF-8', 'SJIS-win') : (function_exists('iconv') ? @iconv('CP932', 'UTF-8//IGNORE', $b) : null);
    return $u ? [$u, 3600] : null; }, ['failBody' => '']);
  if (!$r || $r['body'] === '') return null;
  foreach (explode("\n", $r['body']) as $line) {
    $c = str_getcsv(trim($line), ",", "\"", ""); if (($c[0] ?? '') !== $code) continue;
    $num = fn($i) => isset($c[$i]) && is_numeric($c[$i]) ? (float)$c[$i] : null;
    return ['normal' => $num(12), 'pct' => $num(11), 'rec' => $num(17) !== null ? ['v' => $num(17), 'd' => sprintf('%04d-%02d-%02d', (int)$c[19], (int)$c[20], (int)$c[21]), 'since' => (int)($c[27] ?? 0) ?: null] : null];   // record = highest up to LAST winter
  }
  return null;
}

// ---- the log (pws_cache.snow_hour) ----
function snow_log(PDO $db, string $st, array $rows): void {   // rows: [ts (s, end of the hour), depth|null, snow1h|null, prec1h|null]
  if (!$rows) return;
  try { $s = $db->prepare('INSERT IGNORE INTO snow_hour (st, ts, depth, snow1h, prec1h) VALUES (?,?,?,?,?)'); foreach ($rows as $r) $s->execute([(int)$st, ...$r]); } catch (Throwable $e) { /* table not made yet: no log */ }
}
function snow_season_start(): int {   // JMA's snow season ("cold-season year") runs from 1 August
  $t = new DateTime('now', new DateTimeZone('Asia/Tokyo')); $y = (int)$t->format('Y') - ((int)$t->format('n') < 8 ? 1 : 0);
  return (new DateTime("$y-08-01", new DateTimeZone('Asia/Tokyo')))->getTimestamp();
}
function snow_season(string $st): ?array {
  $db = cache_db(); if (!$db) return null;
  try {
    $a = snow_season_start(); $q = $db->prepare('SELECT SUM(snow1h) tot, MIN(ts) f, SUM(CASE WHEN ts >= ? THEN snow1h ELSE 0 END) wk FROM snow_hour WHERE st = ? AND ts >= ?');
    $q->execute([time() - 7 * 86400, (int)$st, $a]); $s = $q->fetch(PDO::FETCH_ASSOC); if (!$s || $s['f'] === null) return null;
    $m = $db->prepare('SELECT depth, ts FROM snow_hour WHERE st = ? AND ts >= ? AND depth IS NOT NULL ORDER BY depth DESC, ts ASC LIMIT 1'); $m->execute([(int)$st, $a]); $mx = $m->fetch(PDO::FETCH_ASSOC);
    $d = fn($ts) => (new DateTime('@' . $ts))->setTimezone(new DateTimeZone('Asia/Tokyo'))->format('Y-m-d');
    return ['total' => (float)$s['tot'], 'week' => (float)$s['wk'], 'from' => $d((int)$s['f']), 'max' => $mx ? (float)$mx['depth'] : null, 'maxd' => $mx ? $d((int)$mx['ts']) : null];
  } catch (Throwable $e) { return null; }   // table not made yet
}

// The combined answer for the page (snow.php) and the every-minute task. Saved 5 min; every refresh also writes the log.
function snow_data(): array {
  if (JMA_SNOW === '' && JMA_PRECIP === '') return ['ok' => false, 'off' => true];
  $r = cache_remember('jma:snow:v1', 'jma', function () {
    $now = time() * 1000; $from = $now - 26 * 36e5; $db = cache_db();
    $tz = new DateTimeZone('Asia/Tokyo'); $today = (new DateTime('now', $tz))->format('Ymd');
    $out = ['ok' => true, 'snow' => null, 'prec' => null, 'h' => [], 'at' => 0];
    if (JMA_SNOW !== '') {
      $P = jma_points(JMA_SNOW, (int)$from); $H = array_filter($P, fn($v, $k) => substr($k, 10) === '0000' && array_key_exists('snow', $v), ARRAY_FILTER_USE_BOTH);
      if ($H) {
        $lk = array_key_last($H); $L = $H[$lk]; $lms = jma_ms($lk); $ago = null; $max = null; $log = [];
        foreach ($H as $k => $v) {
          $ms = jma_ms($k); $dep = jma_v($v['snow'] ?? null); $n1 = jma_v($v['snow1h'] ?? null);
          if ($ms === $lms - 24 * 3600000) $ago = $v;
          if (substr($k, 0, 8) === $today && $k > $today . '000000' && $dep !== null) $max = max($max ?? 0, $dep);
          if ($ms >= $lms - 24 * 3600000) $out['h'][] = [$ms, $dep, $n1];
          $log[] = [intdiv($ms, 1000), $dep, $n1, null];
        }
        if ($db) snow_log($db, JMA_SNOW, $log);
        $tb = jma_snow_table(JMA_SNOW);
        $out['snow'] = ['st' => jma_station(JMA_SNOW), 'depth' => jma_v($L['snow'] ?? null), 'depth24' => $ago ? jma_v($ago['snow'] ?? null) : null,
          'n1' => jma_v($L['snow1h'] ?? null), 'n6' => jma_v($L['snow6h'] ?? null), 'n12' => jma_v($L['snow12h'] ?? null), 'n24' => jma_v($L['snow24h'] ?? null),
          'max' => $max, 'normal' => $tb['normal'] ?? null, 'pct' => $tb['pct'] ?? null, 'rec' => $tb['rec'] ?? null, 'at' => $lms];
        $out['at'] = $lms;
      }
    }
    if (JMA_PRECIP !== '') {
      $P = jma_points(JMA_PRECIP, (int)$from);
      if ($P) {
        $lk = array_key_last($P); $L = $P[$lk]; $tot = null; $log = [];
        foreach ($P as $k => $v) {
          if (substr($k, 0, 8) === $today && $k > $today . '000000' && ($x = jma_v($v['precipitation10m'] ?? null)) !== null) $tot = ($tot ?? 0) + $x;   // 00:10 … now: today's rain and melted snow
          if (substr($k, 10) === '0000') $log[] = [intdiv(jma_ms($k), 1000), null, null, jma_v($v['precipitation1h'] ?? null)];
        }
        if ($db) snow_log($db, JMA_PRECIP, $log);
        $out['prec'] = ['st' => jma_station(JMA_PRECIP), 'today' => $tot === null ? null : round($tot, 1), 'h1' => jma_v($L['precipitation1h'] ?? null), 'h24' => jma_v($L['precipitation24h'] ?? null), 'at' => jma_ms($lk)];
        $out['at'] = max($out['at'], jma_ms($lk));
      }
    }
    if (!$out['snow'] && !$out['prec']) return null;
    return [json_encode($out, JSON_UNESCAPED_UNICODE), 300];
  }, ['failBody' => '{"ok":false}']);
  $o = $r ? (json_decode($r['body'], true) ?: ['ok' => false]) : ['ok' => false];
  if (!empty($o['ok']) && JMA_SNOW !== '') $o['season'] = snow_season(JMA_SNOW);   // from the log (database), not saved with the rest: it grows every hour
  return $o;
}
