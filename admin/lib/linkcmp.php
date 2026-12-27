<?php
// The live comparison of the Station link page (moved here 2026-12-27 so the Move page can use it too): the received reading ($O, push-live.json,
// station units) next to CumulusMX's data/realtimegauges.txt ($cmx), both shown in °C / km/h / hPa / mm. Returns ['cu' => CumulusMX's file readable,
// 'tr' => the table rows' HTML, 'ok' => rows close or the same, 'bad' => labels of the rows that differ, 'n' => rows compared, 'xp' => labels of
// MOMENT readings that differ (owner's choice 2026-12-27: wind now, 10-minute gust, direction now, 10-minute range; CumulusMX reads the console
// every 2.5 s, the station sends every 30-60 s, so these catch different gusts: shown with a neutral 'Expected' badge, left out of ok/bad/n)].
require_once dirname(__DIR__, 2) . '/lib/pushin.php';
function link_cmp(array $O, $cmx): array {
  $nOk = 0; $bad = []; $xp = [];
  $MOM = ['wlatest', 'wgust', 'bearing', 'BearingRangeFrom10', 'BearingRangeTo10', 'SolarRad'];   // moment readings, see above (solar now jumps with every passing cloud, added after the first day's checks)
  $cu = is_array($cmx) ? [(string)($cmx['tempunit'] ?? 'F'), (string)($cmx['windunit'] ?? 'mph'), (string)($cmx['pressunit'] ?? 'in'), (string)($cmx['rainunit'] ?? 'in')] : null;
  $num = fn($v) => is_numeric($v) ? (float)$v : null;
  // everything to metric for showing: [label, key, kind, time key]
  $rows = [['Temperature', 'temp', 't'], ['Highest today', 'tempTH', 't', 'TtempTH'], ['Lowest today', 'tempTL', 't', 'TtempTL'], ['Humidity', 'hum', 'n'], ['Dew point', 'dew', 't'], ['Feels like', 'feelslike', 't'], ['Wind chill', 'wchill', 't'],
    ['Temperature trend (per hour)', 'temptrend', 'td'], ['Wind now', 'wlatest', 'w'], ['Wind average', 'wspeed', 'w'], ['Gust (10 min)', 'wgust', 'w'], ['Strongest gust today', 'wgustTM', 'w', 'TwgustTM'],
    ['Direction now', 'bearing', 'deg'], ['Average direction', 'avgbearing', 'deg'], ['10-minute range from', 'BearingRangeFrom10', 'deg'], ['10-minute range to', 'BearingRangeTo10', 'deg'], ['Dominant today', 'domwinddir', 's'],
    ['Beaufort', 'Tbeaufort', 's'], ['Wind run today', 'windrun', 'run'], ['Pressure', 'press', 'p'], ['Pressure trend (per hour)', 'presstrendval', 'pd'],
    ['Rain today', 'rfall', 'r'], ['Rain rate', 'rrate', 'r'], ['Highest rain rate today', 'rrateTM', 'r', 'TrrateTM'], ['Rain this month', 'rmonth', 'r'], ['Rain this year', 'ryear', 'r'], ['Last rain', 'LastRainTipISO', 'ts'],
    ['Solar', 'SolarRad', 'n'], ['Highest solar today', 'SolarTM', 'n'], ['Clear-sky solar maximum', 'CurrentSolarMax', 'sm'], ['UV', 'UV', 'n'], ['Highest UV today', 'UVTH', 'n'], ['Sunshine today (h)', 'sunhours', 'n'], ['Cloud base (ft)', 'cloudbasevalue', 'cb']];
  $tol = ['t' => .3, 'td' => .3, 'n' => 2, 'w' => 2, 'run' => 3, 'p' => .5, 'pd' => .3, 'r' => .3, 'deg' => 15, 'cb' => 150, 'sm' => 3];   // cloud base: 1000 ft per 4.5 °F of temperature − dew point, so the 0.3° allowed for each of them ≈ ±130 ft (50 flickered); sm: clear-sky maximum in % (a theoretical curve: 3 W/m² of 290 is the minute between the two readings)
  $unit = ['t' => ' °C', 'td' => ' °C', 'w' => ' km/h', 'run' => ' km', 'p' => ' hPa', 'pd' => ' hPa', 'r' => ' mm', 'deg' => '°', 'n' => '', 'sm' => '', 'cb' => '', 's' => '', 'ts' => ''];
  // station units → metric; $fromU = [temp, wind, press, rain] units of the value
  $met = function ($v, string $k, array $u) use ($num) {
    if (in_array($k, ['s', 'ts'], true)) return $v === null || $v === '' ? null : (string)$v;
    $x = $num($v); if ($x === null) return null;
    return match ($k) {
      't' => (push_tf($x, $u[0]) - 32) * 5 / 9, 'td' => (strtoupper($u[0]) === 'C' ? $x : $x * 5 / 9),
      'w' => push_mph($x, $u[1]) * 1.609344, 'run' => (in_array(strtolower($u[1]), ['mph'], true) ? $x * 1.609344 : (in_array(strtolower($u[1]), ['kts', 'kt', 'knots'], true) ? $x * 1.852 : $x)),
      'p', 'pd' => push_inhg($x, $u[2]) * HPA_IN, 'r' => push_in($x, $u[3]) * 25.4, default => $x };
  };
  $fmt = fn($v, $k) => $v === null ? '—' : (is_string($v) ? h($v) : h(number_format($v, in_array($k, ['n', 'sm', 'deg', 'cb'], true) ? ($k === 'n' && fmod($v, 1) ? 1 : 0) : ($k === 'p' || $k === 'pd' ? 1 : 1))) . $unit[$k]);
  $tr = '';
  foreach ($rows as $rw) {
    [$lab, $key, $k] = $rw; $tk = $rw[3] ?? null;
    $a = $cu ? $met($cmx[$key] ?? null, $k, $cu) : null; $b = $met($O[$key] ?? null, $k, ['F', 'mph', 'in', 'in']);
    $diff = ''; $cls = '';
    if ($a !== null && $b !== null && !is_string($a)) {
      $dv = $k === 'deg' ? abs(fmod($b - $a + 540, 360) - 180) : $b - $a; $ok = $k === 'sm' ? abs($dv) <= max(2, abs($a) * $tol[$k] / 100) : abs($dv) <= $tol[$k]; $mo = in_array($key, $MOM, true)
        || ($key === 'wchill' && array_filter([$cu && is_numeric($cmx['wspeed'] ?? null) ? push_mph((float)$cmx['wspeed'], $cu[1]) : null, $num($O['wspeed'] ?? null)], fn($s) => $s !== null && abs($s - 3.36) <= 1));   // wind chill starts at a 3.36 mph (5.4 km/h) average in both: with the wind near that line one side has chill and the other none
      if ($mo) { if (!$ok) $xp[] = $lab; } else $ok ? $nOk++ : $bad[] = $lab;
      $diff = '<span class="ast ast-' . ($ok ? 'ok' : ($mo ? 'info' : 'warn')) . '">' . ($ok ? 'Close' : ($mo ? 'Expected' : 'Differs')) . '</span> ' . ($k === 'deg' ? h(round($dv)) . '°' : h(($dv > 0 ? '+' : '') . number_format($dv, $k === 'n' || $k === 'sm' || $k === 'cb' ? 0 : 1)));
    } elseif ($k === 'ts' && is_string($a) && is_string($b) && ($ta = strtotime($a)) && ($tb = strtotime($b))) {   // times: readings arrive every 30 s or so, a minute or two apart is the same event
      $ok = abs($tb - $ta) <= 120; $ok ? $nOk++ : $bad[] = $lab; $diff = '<span class="ast ast-' . ($ok ? 'ok' : 'warn') . '">' . ($ok ? 'Close' : 'Differs') . '</span>' . ($ta !== $tb ? ' ' . h(($tb > $ta ? '+' : '−') . round(abs($tb - $ta) / 60)) . ' min' : '');
    } elseif (is_string($a) && is_string($b)) { $a === $b ? $nOk++ : $bad[] = $lab; $diff = '<span class="ast ast-' . ($a === $b ? 'ok' : 'warn') . '">' . ($a === $b ? 'Same' : 'Differs') . '</span>'; }
    $tm = fn($src) => $tk && !empty($src[$tk]) ? ' <span class="amuted">at ' . h($src[$tk]) . '</span>' : '';
    $tr .= '<tr><th scope="row">' . h($lab) . '</th><td>' . ($cu ? $fmt($a, $k) . $tm($cmx) : '—') . '</td><td>' . $fmt($b, $k) . $tm($O) . '</td><td>' . $diff . '</td></tr>';
  }
  return ['cu' => (bool)$cu, 'tr' => $tr, 'ok' => $nOk, 'bad' => $bad, 'n' => $nOk + count($bad), 'xp' => $xp];
}
