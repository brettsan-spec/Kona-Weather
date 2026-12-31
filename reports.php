<?php
/* =============================================================================
   reports.php — "Climate reports": the station's record of a month (a line a day) or a year (a line a month), for everyone to read, print or save
   (owner's request 2026-12-29; it takes over from CumulusMX's NOAA-style text reports). Linked from the History card.
     ?m=YYYY-MM | ?y=YYYY     the report (default: this month, or last month on the 1st)       &f=txt = the plain-text file
     &t=C|F  &w=km/h|mph|m/s  units (default like the page: by language and country)          &lang=xx
   Drawn here in PHP, so it works without JavaScript; reports.js only brings the units and language the visitor chose on the weather page, and prints.
   Figures: lib/reports.php. Words: lib/reports-lang.php, then the page's packs. Nothing here comes from the visitor's input except checked dates and codes.
   Off (404) without a station or when the admin's Layout page hides 'reports' (admin/lib/site.php SITE_EXTRAS). .htaccess says noindex, like every other .php.
   ============================================================================= */
require __DIR__ . '/lib/seo.php'; require __DIR__ . '/lib/reports.php';
$site = seo_site(); [$l] = seo_lang($site['lang']); $st = seo_station(); $h = 'seo_h';
const RP_LANGS = ['ja', 'es', 'fr', 'de', 'it', 'nl', 'zh', 'ko', 'el'];
$words = require __DIR__ . '/lib/reports-lang.php'; $li = array_search($l, RP_LANGS, true);
$tl = function (string $s, array $v = []) use ($words, $li, $l): string { $t = $li === false ? '' : ($words[$s][$li] ?? ''); if ($t === '') $t = seo_tl($l, $s); foreach ($v as $k => $x) $t = str_replace('{' . $k . '}', (string)$x, $t); return $t; };
$MN = $li === false ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] : explode(',', $words['months'][$li]);
$MD = $li !== false && $words['months of a date'][$li] !== '' ? explode(',', $words['months of a date'][$li]) : $MN;
$date = function (string $d, bool $yr = false) use ($tl, $MD): string { [$y, $m, $k] = array_map('intval', explode('-', $d)); return $tl($yr ? '{d} {M} {y}' : '{d} {M}', ['d' => $k, 'M' => $MD[$m - 1], 'n' => $m, 'y' => $y]); };
$name = function (string $p) use ($tl, $MN): string { return strlen($p) === 4 ? $p : $tl('{M} {y}', ['M' => $MN[(int)substr($p, 5) - 1], 'n' => (int)substr($p, 5), 'y' => substr($p, 0, 4)]); };
$comma = in_array($l, ['es', 'fr', 'de', 'it', 'nl', 'el'], true); $nf = fn(?float $v, int $dp = 1): string => $v === null ? '–' : str_replace('-', '−', number_format(round($v, $dp) == 0 ? 0 : $v, $dp, $comma ? ',' : '.', $l === 'fr' ? "\u{A0}" : ($comma ? '.' : ',')));

// Units: as asked, else by country and language like the page (core.js unitsFor)
$cc = preg_match('/^\s*[a-z]{2,3}-([a-z]{2})\b/i', (string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), $m) ? strtoupper($m[1]) : '';
$u = $cc === 'US' ? ['t' => 'F', 'w' => 'mph'] : ($cc === 'GB' ? ['t' => 'C', 'w' => 'mph'] : ['t' => 'C', 'w' => in_array($l, ['ja', 'zh', 'ko'], true) ? 'm/s' : 'km/h']);
if (in_array($_GET['t'] ?? '', ['C', 'F'], true)) $u['t'] = $_GET['t']; if (in_array($_GET['w'] ?? '', ['km/h', 'mph', 'm/s'], true)) $u['w'] = $_GET['w'];
$deg = '°' . $u['t']; $ru = $u['t'] === 'C' ? 'mm' : 'in'; $rd = rp_rdp($u);

$s = json_decode((string)@file_get_contents(__DIR__ . '/admin_data/site.json'), true); $off = !STATION_LIVE || in_array('reports', (array)($s['cards']['off'] ?? []), true);
$rg = null; $R = null; $bad = $off ? 'Climate reports aren’t available on this site.' : ''; $per = '';
if (!$off) try {
  $rg = rp_range();
  if (!$rg) $bad = 'Nothing was recorded in this time.';
  else {
    $ask = $_GET['y'] ?? $_GET['m'] ?? ''; $ask = is_string($ask) ? $ask : ''; $per = isset($_GET['y']) ? (preg_match('/^\d{4}$/', $ask) ? $ask : substr($rg[1], 0, 4)) : (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ask) ? $ask : substr($rg[1], 0, 7));
    $n = strlen($per); $per = max(substr($rg[0], 0, $n), min(substr($rg[1], 0, $n), $per));   // outside the records: the nearest report there is
    $R = rp_make($per, $rg); if (!$R['days']) $bad = 'Nothing was recorded in this time.';
  }
} catch (Throwable $e) { $bad = 'The station’s history can’t be read right now. Please try again later.'; }
if ($bad !== '') http_response_code($off ? 404 : ($R ? 200 : 503));
$place = implode(', ', array_filter([$st['name'], $st['region'], $st['country']], 'strlen'));
header('Vary: Accept-Language'); header($bad === '' ? 'Cache-Control: public, max-age=300' : 'Cache-Control: no-store');
if (($_GET['f'] ?? '') === 'txt' && $bad === '') {
  header('Content-Type: text/plain; charset=utf-8'); header('Content-Disposition: attachment; filename="climate-' . $per . '.txt"'); header('X-Content-Type-Options: nosniff'); exit(rp_text($R, $u, $place));
}
header('Content-Type: text/html; charset=utf-8');
$yr = strlen($per) === 4; $url = fn(array $q = []) => 'reports.php?' . http_build_query($q + ($yr ? ['y' => $per] : ['m' => $per]) + ['t' => $u['t'], 'w' => $u['w'], 'lang' => $l]);
$to = function (string $p) use ($u, $l) { return 'reports.php?' . http_build_query([strlen($p) === 4 ? 'y' : 'm' => $p, 't' => $u['t'], 'w' => $u['w'], 'lang' => $l]); };
// All periods with records, newest first, and the neighbours
$list = []; if ($rg) { if ($yr) $list = array_map('strval', range((int)substr($rg[1], 0, 4), (int)substr($rg[0], 0, 4))); else for ($d = new DateTime(substr($rg[1], 0, 7) . '-01'), $e = substr($rg[0], 0, 7); $d->format('Y-m') >= $e; $d->modify('-1 month')) $list[] = $d->format('Y-m'); }
$i = (int)array_search($per, $list, true); $prev = $list[$i + 1] ?? ''; $next = $i > 0 ? $list[$i - 1] : '';
$hm = function (?float $v) use ($tl): string { if ($v === null) return '–'; $m = (int)round($v * 60); return $m % 60 ? $tl('{h} h {m} min', ['h' => intdiv($m, 60), 'm' => $m % 60]) : $tl('{h} h', ['h' => intdiv($m, 60)]); };
$hc = fn(?float $v): string => $v === null ? '–' : sprintf('%d:%02d', intdiv((int)round($v * 60), 60), (int)round($v * 60) % 60);   // table: 3:12
$v = '20261231g';
?><!DOCTYPE html>
<html lang="<?= $h(seo_tag($l)) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= $h($tl('Climate reports') . ($per !== '' ? ' · ' . $name($per) : '') . ' · ' . seo_tl($l, $st['name'])) ?></title>
<script src="modern-assets/js/reports.js?v=<?= $v ?>"></script>
<script src="modern-assets/js/theme-early.js?v=<?= $v ?>"></script><script src="site-settings.php"></script><script src="modern-assets/js/site-early.js?v=<?= $v ?>"></script>
<link rel="icon" href="favicon.ico" sizes="16x16 32x32 48x48 256x256"><link rel="icon" href="modern-assets/icons/favicon-<?= seo_season() ?>.svg" type="image/svg+xml">
<link rel="stylesheet" href="modern-assets/css/fonts.css?v=<?= $v ?>"><link rel="stylesheet" href="modern-assets/css/base.css?v=<?= $v ?>"><link rel="stylesheet" href="modern-assets/css/reports.css?v=<?= $v ?>">
</head>
<body class="rp">
<div class="rpw">
<header>
  <a class="rpback" href="./"><span aria-hidden="true">←</span> <?= $h($tl('Back to the weather page')) ?></a>
  <h1><?= $h($tl('Climate reports')) ?></h1>
  <p class="rpm"><?= $h($tl('What this weather station in {p} recorded, day by day and month by month.', ['p' => seo_texts($l, $st)['place']])) ?></p>
</header>
<main>
<?php if ($rg): $seg = fn(string $label, array $items) => '<div class="rpseg" role="group" aria-label="' . $h($label) . '">' . implode('', array_map(fn($x) => '<a href="' . $h($x[1]) . '"' . ($x[2] ? ' aria-current="true"' : '') . '>' . $h($x[0]) . '</a>', $items)) . '</div>'; ?>
<nav class="rpbar" aria-label="<?= $h($tl('Climate reports')) ?>">
  <?= $seg($tl('Kind of report'), [[$tl('Month'), $to($yr ? max(substr($rg[0], 0, 7), min(substr($rg[1], 0, 7), "$per-12")) : $per), !$yr], [$tl('Year'), $to(substr($per, 0, 4)), $yr]]) ?>
  <form method="get" action="reports.php" class="rppick">
    <?= $prev !== '' ? '<a class="rpb" href="' . $h($to($prev)) . '" aria-label="' . $h($tl('Earlier') . ': ' . $name($prev)) . '">‹</a>' : '<span class="rpb rpno" aria-hidden="true">‹</span>' ?>
    <select name="<?= $yr ? 'y' : 'm' ?>" aria-label="<?= $h($tl($yr ? 'Year' : 'Month')) ?>"><?php foreach ($list as $p) echo '<option value="' . $p . '"' . ($p === $per ? ' selected' : '') . '>' . $h($name($p)) . '</option>'; ?></select>
    <?= $next !== '' ? '<a class="rpb" href="' . $h($to($next)) . '" aria-label="' . $h($tl('Later') . ': ' . $name($next)) . '">›</a>' : '<span class="rpb rpno" aria-hidden="true">›</span>' ?>
    <input type="hidden" name="t" value="<?= $u['t'] ?>"><input type="hidden" name="w" value="<?= $u['w'] ?>"><input type="hidden" name="lang" value="<?= $l ?>">
    <button class="rpb" type="submit"><?= $h($tl('Show')) ?></button>
  </form>
  <div class="rpend"><?= $seg($tl('Units'), [['°C', $url(['t' => 'C']), $u['t'] === 'C'], ['°F', $url(['t' => 'F']), $u['t'] === 'F']]) . $seg($tl('Units'), array_map(fn($x) => [$x, $url(['w' => $x]), $u['w'] === $x], ['km/h', 'mph', 'm/s'])) ?></div>
</nav>
<?php endif;
if ($bad !== '') echo '<section class="rpc"><p role="status">' . $h($tl($bad)) . '</p></section>';
else {
  $S = $R['sum']; $T = fn($x) => $nf(rp_t($x, $u)); $D = fn($x) => $nf(rp_dt($x, $u)); $W = fn($x) => $nf(rp_w($x, $u)); $P = fn($x) => $nf(rp_r($x, $u), $rd); $sun = $S['s'] !== null; $base = ($u['t'] === 'C' ? $nf(18.3) : '65') . ' ' . $deg;
  $note = []; if ($R['so']) $note[] = $tl('So far, up to {d}.', ['d' => $date($R['last'], true)]); if ($R['late'] !== '') $note[] = $tl('Records here begin on {d}.', ['d' => $date($R['late'], true)]);
  if (($miss = $R['want'] - $S['n']) > 0) $note[] = $miss === 1 ? $tl('1 day has no data.') : $tl('{n} days have no data.', ['n' => $miss]);
  $tile = fn(string $k, string $val, string $unit, $e = null) => '<div><dt>' . $h($tl($k)) . '</dt><dd><b>' . $h($val) . '</b>' . ($unit !== '' ? ' ' . $h($unit) : '') . ($e ? '<span class="rpm">' . $h($date($e[1]) . ($e[2] !== '' ? (in_array($l, ['ja', 'zh', 'ko'], true) ? ' ' : ', ') . $e[2] : '')) . '</span>' : '') . '</dd></div>';
  echo '<section class="rpc" aria-labelledby="rpt"><div class="rphd"><h2 id="rpt">' . $h($name($per)) . '</h2><div class="rpact"><button type="button" class="rpb" id="rpprint" hidden>' . $h($tl('Print')) . '</button><a class="rpb" href="' . $h($url(['f' => 'txt'])) . '" download>' . $h($tl('Download as text')) . '</a></div></div>'
    . ($note ? '<p class="rpm">' . $h(implode($li === false || !in_array($l, ['ja', 'zh'], true) ? ' ' : '', $note)) . '</p>' : '')
    . '<dl class="rptiles">' . $tile('Average temperature', $T($S['a']), $deg) . $tile('Highest', $T($S['h'][0] ?? null), $deg, $S['h']) . $tile('Lowest', $T($S['l'][0] ?? null), $deg, $S['l']) . $tile('Rain', $P($S['r']), $ru)
    . ($sun ? $tile('Sunshine', $hm($S['s']), '') : '') . $tile('Strongest gust', $W($S['g'][0] ?? null), $u['w'], $S['g']) . '</dl></section>';
  // The table. A column = [heading, unit under it, function(row) → text, small second line, class]
  $sm = fn(string $t) => $t === '' ? '' : '<span class="rpm">' . $h($t) . '</span>'; $C = $S['c'][$u['t']];
  $th = fn(string $a, string $b = '') => '<th scope="col">' . $h($tl($a)) . ($b !== '' ? '<span class="rpm">' . $h($b) . '</span>' : '') . '</th>'; $td = fn(string $x, string $y = '', bool $top = false) => '<td' . ($top ? ' class="rptop"' : '') . '>' . $h($x) . $sm($y) . '</td>';
  $dd = $tl('degree days');
  echo '<section class="rpc" aria-labelledby="rpd"><h2 id="rpd">' . $h($tl($yr ? 'Month by month' : 'Day by day')) . '</h2><div class="rpx" tabindex="0" role="region" aria-labelledby="rpd"><table class="' . ($yr ? 'rpy' : 'rpdy') . '"><thead><tr>';
  if (!$yr) {
    echo $th('Day') . $th('Average', $deg) . $th('Highest', $deg) . $th('Lowest', $deg) . $th('Heating', $dd) . $th('Cooling', $dd) . $th('Rain', $ru) . ($sun ? $th('Sunshine') : '') . $th('Average wind', $u['w']) . $th('Strongest gust', $u['w']) . $th('Main direction') . '</tr></thead><tbody>';
    foreach ($R['days'] as $d => $x) echo '<tr><th scope="row">' . (int)substr($d, 8) . '</th>' . $td($T($x['a'])) . $td($T($x['h']), $x['ht'], $d === ($S['h'][1] ?? '')) . $td($T($x['l']), $x['lt'], $d === ($S['l'][1] ?? '')) . $td($D(rp_hdd($x))) . $td($D(rp_cdd($x)))
      . $td($P($x['r']), '', $d === ($S['rm'][1] ?? '')) . ($sun ? $td($hc($x['s'])) : '') . $td($W($x['w'])) . $td($W($x['g']), $x['gt'], $d === ($S['g'][1] ?? '')) . $td(rp_dir($x['d']) ?: '–') . '</tr>';
    echo '</tbody><tfoot><tr><th scope="row">' . $h($tl('All')) . '</th>' . $td($T($S['a'])) . $td($T($S['h'][0] ?? null)) . $td($T($S['l'][0] ?? null)) . $td($D($S['hdd'])) . $td($D($S['cdd'])) . $td($P($S['r'])) . ($sun ? $td($hc($S['s'])) : '') . $td($W($S['w'])) . $td($W($S['g'][0] ?? null)) . $td(rp_dir($S['d']) ?: '–') . '</tr></tfoot>';
  } else {
    echo $th('Month') . $th('Average', $deg) . $th('Average high', $deg) . $th('Average low', $deg) . $th('Highest', $deg) . $th('Lowest', $deg) . $th('Heating', $dd) . $th('Cooling', $dd) . $th('Rain', $ru) . $th('Wettest day', $ru) . $th('Rain days') . ($sun ? $th('Sunshine') : '') . $th('Average wind', $u['w']) . $th('Strongest gust', $u['w']) . $th('Main direction') . '</tr></thead><tbody>';
    $row = fn(array $x, bool $all) => $td($T($x['a'])) . $td($T($x['ah'])) . $td($T($x['al'])) . implode('', array_map(fn($k) => $td($T($x[$k][0] ?? null), $x[$k] ? $date($x[$k][1]) : '', !$all && ($x[$k][1] ?? '-') === ($S[$k][1] ?? '')), ['h', 'l'])) . $td($D($x['hdd'])) . $td($D($x['cdd'])) . $td($P($x['r']))
      . $td($P($x['rm'][0] ?? null), $x['rm'] ? $date($x['rm'][1]) : '', !$all && ($x['rm'][1] ?? '-') === ($S['rm'][1] ?? '')) . $td((string)$x['c'][$u['t']]['rain'][0]) . ($sun ? $td($hc($x['s'])) : '') . $td($W($x['w'])) . $td($W($x['g'][0] ?? null), $x['g'] ? $date($x['g'][1]) : '', !$all && ($x['g'][1] ?? '-') === ($S['g'][1] ?? '')) . $td(rp_dir($x['d']) ?: '–');
    foreach ($R['months'] as $m => $x) if ($x) echo '<tr><th scope="row"><a href="' . $h($to(sprintf('%s-%02d', $per, $m))) . '">' . $h($MN[$m - 1]) . '</a></th>' . $row($x, false) . '</tr>';
    echo '</tbody><tfoot><tr><th scope="row">' . $h($tl('All')) . '</th>' . $row($S, true) . '</tr></tfoot>';
  }
  $L = RP_LIM[$u['t']]; $cnt = [['High of {v} or more', "$L[0] $deg", $C['hot']], ['Never above {v}', "$L[1] $deg", $C['ice']], ['Low of {v} or less', "$L[2] $deg", $C['frost']]]; if ($C['deep']) $cnt[] = ['Low of {v} or less', str_replace('-', '−', (string)$L[3]) . " $deg", $C['deep']];
  foreach ($L[4] as $k => $x) $cnt[] = ['Rain of {v} or more', $nf($x, $u['t'] === 'C' ? ($x < 1 ? 1 : 0) : ($x < .1 ? 2 : ($x < 1 ? 1 : 0))) . " $ru", $C['rain'][$k]];
  echo '</table></div></section><section class="rpc" aria-labelledby="rpn"><h2 id="rpn">' . $h($tl('Number of days')) . '</h2><dl class="rpcnt">' . implode('', array_map(fn($x) => '<div><dt>' . $h($tl($x[0], ['v' => $x[1]])) . '</dt><dd>' . $x[2] . '</dd></div>', $cnt)) . '</dl>'
    . '<p class="rpm">' . $h($tl('Degree days show how much heating or cooling the weather called for: each day adds the degrees its average was below (heating) or above (cooling) {v}.', ['v' => $base])) . '</p><p class="rpm">' . $h($tl('Times are in the station’s local time ({z}). Today is added after midnight.', ['z' => (new DateTime('now', new DateTimeZone(STATION_TZ)))->format('T')])) . '</p></section>';
}
?>
</main>
</div>
</body>
</html>
