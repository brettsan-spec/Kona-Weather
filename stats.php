<?php
require_once __DIR__ . '/lib/station.php';   // station position, time zone, User-Agent (station_config.php)
// Read-only history API for the dashboard (fixed queries only, validated inputs, cached).
// Settings (database login, debug): typed in the admin area, or in stats_config.php (lib/secrets.php db_cfg), so updating this file never overwrites them.
require_once __DIR__ . '/lib/secrets.php';
$cfg = db_hist();   // CumulusMX's database, or ours when the station sends directly (lib/secrets.php)
if (!$cfg) { http_response_code(500); header('Content-Type: application/json'); exit('{"error":"history database not set up"}'); }
define('DB_DSN', $cfg['dsn']); define('DB_USER', $cfg['user']); define('DB_PASS', $cfg['pass']); define('DEBUG', !empty($cfg['debug']));
// Values are returned in station units (°F, mph, in, inHg). The page converts for display.
//   ?a=live                      today, last 24 h, totals, records, average year, 12-month pressure range   (default)
//   ?a=period&from=&to=          Dayfile rows; monthly roll-up when the range is > 200 days
//   ?a=rose&from=&to=            wind-direction x speed-bin counts from the Monthly table
//   ?a=day&d=YYYY-MM-DD          one day's Monthly readings in 10-minute steps (History card's day view, 2026-12-06)

date_default_timezone_set(STATION_TZ);   // the CumulusMX history is in the station's time zone (station_config.php)
header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');
$fail = function ($code, $msg) { http_response_code($code); exit(json_encode(['error' => $msg])); };

$a = $_GET['a'] ?? 'live'; $today = date('Y-m-d');
if (!in_array($a, ['live', 'period', 'rose', 'day'], true)) $fail(400, 'bad request');
$vd = function ($s) { $d = is_string($s) ? DateTime::createFromFormat('!Y-m-d', $s) : false; return $d && $d->format('Y-m-d') === $s ? $s : null; };
$from = $to = '';
if ($a === 'day') {
  $from = $to = $vd($_GET['d'] ?? null);
  if (!$from || $from < '1990-01-01' || $from > $today) $fail(400, 'bad date');
} elseif ($a !== 'live') {
  $from = $vd($_GET['from'] ?? null); $to = $vd($_GET['to'] ?? null);
  if (!$from || !$to) $fail(400, 'bad dates');
  if ($from < '1990-01-01') $from = '1990-01-01';
  if ($to > $today) $to = $today;
  if ($from > $to) $fail(400, 'bad range');
}
$dir = __DIR__ . '/stats_cache'; if (!is_dir($dir)) @mkdir($dir, 0755);
$cache = "$dir/" . md5("v10|$a|$from|$to") . '.json';   // v10: period rows add MaxPress / MinPress / AvgPress, day rows Pressure, live adds press (12-month range) and records pressHi / pressLo (pressure history, 2026-12-25); v9: totals add sunYday / sunYdayNow (sunshine card compares with yesterday, 2026-12-05); v8: live adds lastYear (newest complete year on its own, shown instead of the average until 3 years exist, 2026-12-03); v7: totals add wetYear, lastRain, rainMonthLY/sunMonthLY, records add sun (2026-12-03); v6: live adds since (first Dayfile day, for "Records since …", 2026-12-03); v5: day24 adds RainRate and Windbearing (2026-12-01); v4: day24 in 5-minute steps (CumulusMX logs every 5 min since 2026-11-30, so the zoomed chart shows every reading); v3 added avgYear
$ttl = ($a === 'live' || $to >= $today) ? 300 : 86400;
if (is_file($cache) && time() - filemtime($cache) < $ttl) { readfile($cache); exit; }

try {
  $db = new PDO(DB_DSN, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]);
  $q = function ($sql, $args = []) use ($db) { $s = $db->prepare($sql); $s->execute($args); return $s->fetchAll(PDO::FETCH_ASSOC); };
  $rnd = fn($rows) => array_map(fn($r) => array_map(fn($v) => is_numeric($v) && !preg_match('/^\d{4}-/', (string)$v) ? round((float)$v, 2) : $v, $r), $rows);

  if ($a === 'period') {
    $n = (int)((strtotime($to) - strtotime($from)) / 86400) + 1; $month = $n > 200;
    // Wind run (Cumulus column TotWindRun): only requested when the column exists, so a different column name can never break the history.
    $hasRun = (bool)$q("SHOW COLUMNS FROM Dayfile LIKE 'TotWindRun'");
    $runM = $hasRun ? ', SUM(TotWindRun) AS WindRun' : ''; $runD = $hasRun ? ', TotWindRun AS WindRun' : '';
    // Pressure (Cumulus columns MaxPress / MinPress, the day's extremes; 2026-12-25): same guard. 0 = not logged, never a reading.
    // AvgPress = midpoint of the day's high and low (Dayfile keeps no average); the month's = the mean of its days' midpoints.
    $hasP = (bool)$q("SHOW COLUMNS FROM Dayfile LIKE 'MaxPress'");
    $pM = $hasP ? ', MAX(NULLIF(MaxPress,0)) AS MaxPress, MIN(NULLIF(MinPress,0)) AS MinPress, AVG((NULLIF(MaxPress,0) + NULLIF(MinPress,0)) / 2) AS AvgPress' : '';
    $pD = $hasP ? ', NULLIF(MaxPress,0) AS MaxPress, NULLIF(MinPress,0) AS MinPress, (NULLIF(MaxPress,0) + NULLIF(MinPress,0)) / 2 AS AvgPress' : '';
    $rows = $month
      ? $q("SELECT DATE_FORMAT(LogDate,'%Y-%m-01') AS LogDate, MAX(MaxTemp) AS MaxTemp, MIN(MinTemp) AS MinTemp, AVG(AvgTemp) AS AvgTemp,
            SUM(TotRainFall) AS TotRainFall, MAX(HighWindGust) AS HighWindGust, SUM(HoursSun) AS HoursSun" . $runM . $pM . "
            FROM Dayfile WHERE LogDate BETWEEN ? AND ? GROUP BY DATE_FORMAT(LogDate,'%Y-%m-01') ORDER BY MIN(LogDate)", [$from, $to])
      : $q("SELECT LogDate, MaxTemp, MinTemp, AvgTemp, TotRainFall, HighWindGust, HoursSun" . $runD . $pD . " FROM Dayfile WHERE LogDate BETWEEN ? AND ? ORDER BY LogDate", [$from, $to]);
    $out = json_encode(['gran' => $month ? 'month' : 'day', 'from' => $from, 'to' => $to, 'rows' => $rnd($rows)]);

  } elseif ($a === 'day') {
    // One day, 10-minute steps (CumulusMX logged every 10 min before 2026-11-30, every 5 since): temperature, wind, rain so far today,
    // sunshine so far today. Cumulative columns (RainSinceMidnight, HrsSunShine) take the step's MAX.
    $lo = "$from 00:00:00"; $hi = date('Y-m-d', strtotime("$from +1 day")) . ' 00:00:00';
    $rows = $rnd($q("SELECT MIN(LogDateTime) AS t, AVG(Temp) AS Temp, AVG(Windspeed) AS Windspeed, MAX(Windgust) AS Windgust,
        MAX(RainSinceMidnight) AS Rain, MAX(HrsSunShine) AS Sun, AVG(NULLIF(Pressure,0)) AS Pressure
      FROM Monthly WHERE LogDateTime >= ? AND LogDateTime < ? GROUP BY FLOOR(UNIX_TIMESTAMP(LogDateTime)/600) ORDER BY t", [$lo, $hi]));
    $out = json_encode(['d' => $from, 'rows' => $rows]);

  } elseif ($a === 'rose') {
    $lo = "$from 00:00:00"; $hi = date('Y-m-d', strtotime("$to +1 day")) . ' 00:00:00';
    $rows = $q("SELECT FLOOR(MOD(CAST(Windbearing AS UNSIGNED)+11.25,360)/22.5) AS d,
        CASE WHEN Windspeed < 3 THEN 0 WHEN Windspeed < 8 THEN 1 WHEN Windspeed < 15 THEN 2 WHEN Windspeed < 25 THEN 3 ELSE 4 END AS b, COUNT(*) AS c
        FROM Monthly WHERE LogDateTime >= ? AND LogDateTime < ? AND Windspeed > 0 AND Windbearing REGEXP '^[0-9]+$' GROUP BY d, b", [$lo, $hi]);
    $dirs = array_fill(0, 16, [0, 0, 0, 0, 0]);
    foreach ($rows as $r) $dirs[((int)$r['d']) % 16][(int)$r['b']] += (int)$r['c'];
    $t = $q("SELECT COUNT(*) AS total, SUM(Windspeed = 0) AS calm FROM Monthly WHERE LogDateTime >= ? AND LogDateTime < ?", [$lo, $hi])[0];
    $out = json_encode(['bins' => [0, 3, 8, 15, 25], 'dirs' => $dirs, 'calm' => (int)$t['calm'], 'total' => (int)$t['total']]);

  } else {
    $monthStart = date('Y-m-01'); $yearStart = date('Y-01-01');
    $day24 = $rnd($q("SELECT MIN(LogDateTime) AS LogDateTime, AVG(Temp) AS Temp, AVG(Humidity) AS Humidity, AVG(Pressure) AS Pressure,
        AVG(Windspeed) AS Windspeed, MAX(Windgust) AS Windgust, MAX(RainSinceMidnight) AS RainSinceMidnight, AVG(SolarRad) AS SolarRad, MAX(UVindex) AS UVindex,
        MAX(RainRate) AS RainRate, MAX(CASE WHEN Windbearing REGEXP '^[0-9]+$' THEN CAST(Windbearing AS UNSIGNED) END) AS Windbearing
      FROM Monthly WHERE LogDateTime >= ? GROUP BY FLOOR(UNIX_TIMESTAMP(LogDateTime)/300) ORDER BY LogDateTime", [date('Y-m-d H:i:s', time() - 86400)]));
    $last = $q("SELECT LogDateTime, TodayRainSoFar, HrsSunShine FROM Monthly ORDER BY LogDateTime DESC LIMIT 1")[0] ?? [];
    $isToday = isset($last['LogDateTime']) && substr($last['LogDateTime'], 0, 10) === $today;
    $rainToday = $isToday ? (float)$last['TodayRainSoFar'] : 0; $sunToday = $isToday ? (float)$last['HrsSunShine'] : 0;
    $tp = $q("SELECT MAX(Temp) AS MaxTemp, MIN(Temp) AS MinTemp, MAX(Windgust) AS HighWindGust FROM Monthly WHERE LogDateTime >= ?", [$today . ' 00:00:00'])[0] ?? [];
    $days30 = $rnd($q("SELECT LogDate, MaxTemp, MinTemp, TotRainFall, HighWindGust, HoursSun FROM Dayfile WHERE LogDate >= ? AND LogDate < ? ORDER BY LogDate", [date('Y-m-d', time() - 29 * 86400), $today]));
    if ($tp && $tp['MaxTemp'] !== null)
      $days30[] = ['LogDate' => $today, 'MaxTemp' => round((float)$tp['MaxTemp'], 1), 'MinTemp' => round((float)$tp['MinTemp'], 1), 'TotRainFall' => $rainToday, 'HighWindGust' => (float)$tp['HighWindGust'], 'HoursSun' => $sunToday];
    $sum = fn($f) => $q("SELECT COALESCE(SUM(TotRainFall),0) AS r, COALESCE(SUM(HoursSun),0) AS s FROM Dayfile WHERE LogDate >= ? AND LogDate < ?", [$f, $today])[0];
    $m = $sum($monthStart); $y = $sum($yearStart);
    $totals = ['rainToday' => $rainToday, 'sunToday' => $sunToday, 'rainMonth' => round($m['r'] + $rainToday, 2), 'rainYear' => round($y['r'] + $rainToday, 2),
               'sunMonth' => round($m['s'] + $sunToday, 1), 'sunYear' => round($y['s'] + $sunToday, 1)];
    // Yesterday's sunshine (owner's request 2026-12-05): the whole day from Dayfile, and the running total at this time of day from the
    // Monthly row nearest 24 h ago (HrsSunShine counts up from midnight), so the card compares like with like, not a morning with a full day.
    // null when yesterday has no row, or no Monthly row within 30 min of 24 h ago (logging gap).
    $yd = date('Y-m-d', time() - 86400);
    $totals['sunYday'] = ($v = $q("SELECT HoursSun AS v FROM Dayfile WHERE LogDate = ?", [$yd])[0]['v'] ?? null) !== null ? round((float)$v, 2) : null;
    $yn = $q("SELECT LogDateTime, HrsSunShine FROM Monthly WHERE LogDateTime <= ? AND LogDateTime >= ? ORDER BY LogDateTime DESC LIMIT 1",
             [date('Y-m-d H:i:s', time() - 86400), date('Y-m-d H:i:s', time() - 88200)])[0] ?? null;
    $totals['sunYdayNow'] = $yn && substr($yn['LogDateTime'], 0, 10) === $yd && $yn['HrsSunShine'] !== null ? round((float)$yn['HrsSunShine'], 2) : null;
    // $w = extra condition (pressure: 0 means not logged); $f..$t = only those days (the 12-month pressure range)
    $rec = function ($col, $dir, $w = '', $a = []) use ($q) { $r = $q("SELECT LogDate, $col AS v FROM Dayfile WHERE $col IS NOT NULL$w ORDER BY $col $dir, LogDate DESC LIMIT 1", $a)[0] ?? null; return $r ? ['v' => (float)$r['v'], 'd' => $r['LogDate']] : null; };
    $records = ['maxTemp' => $rec('MaxTemp', 'DESC'), 'minTemp' => $rec('MinTemp', 'ASC'), 'gust' => $rec('HighWindGust', 'DESC'), 'rain' => $rec('TotRainFall', 'DESC'), 'sun' => $rec('HoursSun', 'DESC')];
    /* Pressure history (owner's request 2026-12-25): the highest and lowest ever (Records card) and the range of the past 12 months before
       today (Barometer card's range bar; the page adds today's live high / low, so a new 12-month high shows at once). Rolling 12 months, not
       the calendar year, so the bar is useful on 2 January too. press = null with fewer than 30 logged days (a range of a few days says little). */
    $press = null;
    if ($q("SHOW COLUMNS FROM Dayfile LIKE 'MaxPress'")) {
      $records['pressHi'] = $rec('MaxPress', 'DESC', ' AND MaxPress > 0'); $records['pressLo'] = $rec('MinPress', 'ASC', ' AND MinPress > 0');
      $p0 = date('Y-m-d', strtotime('-1 year', strtotime($today))); $pa = [$p0, $today];
      $pn = (int)($q("SELECT COUNT(*) AS n FROM Dayfile WHERE LogDate >= ? AND LogDate < ? AND MaxPress > 0 AND MinPress > 0", $pa)[0]['n'] ?? 0);
      if ($pn >= 30) $press = ['hi' => $rec('MaxPress', 'DESC', ' AND MaxPress > 0 AND LogDate >= ? AND LogDate < ?', $pa),
                              'lo' => $rec('MinPress', 'ASC', ' AND MinPress > 0 AND LogDate >= ? AND LogDate < ?', $pa), 'days' => $pn, 'from' => $p0];
    }
    /* Extra rows for the Rain and Sunshine panels (owner's request 2026-12-03). Wet day = 0.01 in or more (one tip of a Davis gauge), as for avgYear.
       Last rain = the newest day with rain (today counts). "By this date last year" = the same month last year, day 1 to today's day of
       the month; null unless last year has a row for (almost) every one of those days, so a half-logged month is never compared. */
    $totals['wetYear'] = (int)($q("SELECT COALESCE(SUM(TotRainFall >= 0.01),0) AS n FROM Dayfile WHERE LogDate >= ? AND LogDate < ?", [$yearStart, $today])[0]['n'] ?? 0) + ($rainToday >= 0.01 ? 1 : 0);
    $lr = $rainToday >= 0.01 ? ['LogDate' => $today, 'v' => $rainToday] : ($q("SELECT LogDate, TotRainFall AS v FROM Dayfile WHERE TotRainFall >= 0.01 AND LogDate < ? ORDER BY LogDate DESC LIMIT 1", [$today])[0] ?? null);
    $totals['lastRain'] = $lr ? ['d' => $lr['LogDate'], 'v' => round((float)$lr['v'], 2)] : null;
    $ly0 = new DateTime(date('Y-m-01', strtotime('-1 year', strtotime($monthStart))));
    $lyDays = min((int)date('j'), (int)$ly0->format('t')); $ly1 = (clone $ly0)->modify('+' . ($lyDays - 1) . ' days');
    $ly = $q("SELECT COUNT(*) AS n, SUM(TotRainFall) AS r, SUM(HoursSun) AS s FROM Dayfile WHERE LogDate BETWEEN ? AND ?", [$ly0->format('Y-m-d'), $ly1->format('Y-m-d')])[0] ?? null;
    $lyOk = $ly && (int)$ly['n'] >= max(1, $lyDays - 1);
    $totals['rainMonthLY'] = $lyOk ? round((float)$ly['r'], 2) : null; $totals['sunMonthLY'] = $lyOk && $ly['s'] !== null ? round((float)$ly['s'], 1) : null;
    // Average year: mean of every COMPLETE past calendar year (>= 360 days in Dayfile, the same rule as CumulusMX 5.2's
    // <#AllYears...Avg> tags). A wet day has >= 0.01 in of rain (one tip of a Davis gauge). null until a full year exists.
    $yrs = $q("SELECT YEAR(LogDate) AS y, COUNT(*) AS n, AVG(AvgTemp) AS t, SUM(TotRainFall) AS r, SUM(HoursSun) AS s, SUM(TotRainFall >= 0.01) AS wet
               FROM Dayfile WHERE LogDate < ? GROUP BY YEAR(LogDate) HAVING COUNT(*) >= 360 ORDER BY y", [$yearStart]);
    $avg = fn($k) => round(array_sum(array_map(fn($r) => (float)$r[$k], $yrs)) / count($yrs), 2);
    $avgYear = $yrs ? ['years' => count($yrs), 'from' => (int)$yrs[0]['y'], 'to' => (int)end($yrs)['y'], 'temp' => $avg('t'), 'rain' => $avg('r'),
                       'sun' => $avg('s'), 'wetDays' => round($avg('wet')), 'dryDays' => round(array_sum(array_map(fn($r) => $r['n'] - $r['wet'], $yrs)) / count($yrs))] : null;
    $since = $q("SELECT MIN(LogDate) AS d FROM Dayfile")[0]['d'] ?? null;   // first day on record: the records card says "Records since …"
    // The newest complete year on its own: with fewer than 3 complete years the card compares with that year by name, not an "average year"
    $ly = $yrs ? end($yrs) : null;
    $lastYear = $ly ? ['year' => (int)$ly['y'], 'temp' => round((float)$ly['t'], 2), 'rain' => round((float)$ly['r'], 2), 'sun' => round((float)$ly['s'], 1),
                       'wetDays' => (int)$ly['wet'], 'dryDays' => (int)$ly['n'] - (int)$ly['wet']] : null;
    $out = json_encode(['generated' => date('c'), 'day24' => $day24, 'days30' => $days30, 'totals' => $totals, 'records' => $records, 'avgYear' => $avgYear, 'since' => $since, 'lastYear' => $lastYear, 'press' => $press]);
  }
  file_put_contents($cache, $out, LOCK_EX);
  foreach (glob("$dir/*.json") ?: [] as $f) if (time() - filemtime($f) > 172800) @unlink($f);   // prune old cache files
  echo $out;
} catch (Throwable $e) {
  if (DEBUG) $fail(500, get_class($e) . ': ' . $e->getMessage());
  if (is_file($cache)) { readfile($cache); exit; }   // stale data beats no data
  $fail(500, 'unavailable');
}
/* One-time setup in phpMyAdmin (SQL tab), then put the user/password above:
   CREATE USER 'dash_ro'@'localhost' IDENTIFIED BY 'a-long-random-password';
   GRANT SELECT ON cumuluspws.Monthly TO 'dash_ro'@'localhost';
   GRANT SELECT ON cumuluspws.Dayfile TO 'dash_ro'@'localhost';
*/
