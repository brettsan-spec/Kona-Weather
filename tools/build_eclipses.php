<?php
require_once dirname(__DIR__) . '/lib/station.php';   // User-Agent name (station_config.php)
// Builds modern-assets/js/eclipse-data.js, the eclipse table the Astronomy & space card uses (widgets/eclipses.js), from NASA's
// published eclipse predictions (Fred Espenak, NASA's GSFC; credited in the page footer):
//   LEcat5/LE2001-2100.html                     every lunar eclipse: time of greatest eclipse, ΔT, type, gamma, magnitudes, durations
//   SEcat5/SE2001-2100.html                     every solar eclipse: date and type (to find the next file)
//   SEbeselm/SEbeselm2001/SE<date><T>beselm.html  each solar eclipse's Besselian elements (the numbers the page turns into local times)
// Only NASA's numbers are copied; the maths in eclipses.js is our own (NASA's JavaScript calculator is GPL, so it is not used).
// Command line only, by hand, NOT a NAS task: the table only needs extending every 10 years or so (it covers 2026-2045 now).
//   php tools/build_eclipses.php [firstYear] [lastYear]        (local PC: add -d extension_dir=C:/php8.4/ext -d extension=openssl)
// Writes a temporary file first and only swaps it in when everything was read, so a failed run keeps the old table.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
@set_time_limit(600);
ini_set('serialize_precision', '-1');
$Y0 = (int)($argv[1] ?? 2026); $Y1 = (int)($argv[2] ?? 2045);
if ($Y0 < 2001 || $Y1 > 2100 || $Y1 < $Y0) { fwrite(STDERR, "years must be within 2001-2100\n"); exit(1); }
$BASE = 'https://eclipse.gsfc.nasa.gov/';
$fail = function ($msg) { fwrite(STDERR, "build_eclipses: $msg\n"); exit(1); };
$get = function ($url) use ($fail) {
  $s = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 60, 'header' => PWS_UA]]));
  if (!is_string($s) || strlen($s) < 2000) $fail("could not download $url");
  usleep(300000);   // be gentle with NASA's server
  return html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
};
$MON = ['Jan'=>1,'Feb'=>2,'Mar'=>3,'Apr'=>4,'May'=>5,'Jun'=>6,'Jul'=>7,'Aug'=>8,'Sep'=>9,'Oct'=>10,'Nov'=>11,'Dec'=>12];

// ---- Lunar: one catalogue row each. Greatest eclipse in UT = TD − ΔT; contacts = greatest ± half of each duration ----
$L = [];
foreach (explode("\n", $get($BASE . 'LEcat5/LE2001-2100.html')) as $ln) {
  //  09715  2028 Dec 31  16:53:15     77    358  125   T   -p   0.3258  2.2742  1.2463  336.2  208.8   71.3   23N  108E
  if (!preg_match('/^\s*\d+\s+(\d{4}) (\w{3}) (\d\d)\s+(\d\d):(\d\d):(\d\d)\s+(-?\d+)\s+-?\d+\s+\d+\s+([NPT])\S*\s+\S+\s+(-?\d\.\d+)\s+(-?\d\.\d+)\s+(-?\d\.\d+)\s+([\d.]+)\s+([\d.]+|-)\s+([\d.]+|-)/', $ln, $m)) continue;
  if ($m[1] < $Y0 || $m[1] > $Y1) continue;
  $ms = gmmktime((int)$m[4], (int)$m[5], (int)$m[6], $MON[$m[2]], (int)$m[3], (int)$m[1]) * 1000 - (int)$m[7] * 1000;
  $L[] = [$ms, $m[8], (float)$m[9], (float)$m[10], (float)$m[11], (float)$m[12], $m[13] === '-' ? 0 : (float)$m[13], $m[14] === '-' ? 0 : (float)$m[14]];
}
if (count($L) < ($Y1 - $Y0 + 1)) $fail('lunar catalogue unreadable (' . count($L) . ' eclipses)');

// ---- Solar: the catalogue gives the dates and types, then each eclipse's Besselian elements page ----
$S = [];
foreach (explode("\n", $get($BASE . 'SEcat5/SE2001-2100.html')) as $ln) {
  //  09568  2027 Aug 02  10:07:50     76    341  136   T   nn   0.1421  1.0790  26N  33E  82  258  06m23s
  if (!preg_match('/^\s*\d+\s+(\d{4}) (\w{3}) (\d\d)\s+\d\d:\d\d:\d\d\s+-?\d+\s+-?\d+\s+\d+\s+([PATH])\S*\s+\S+\s+(-?\d\.\d+)\s+(\d\.\d+)/', $ln, $m)) continue;
  if ($m[1] < $Y0 || $m[1] > $Y1) continue;
  $tag = sprintf('%s%s%s%s', $m[1], $m[2], $m[3], $m[4]);
  $b = $get($BASE . 'SEbeselm/SEbeselm' . ($m[1] <= 2000 ? '1901' : '2001') . "/SE{$tag}beselm.html");
  if (!preg_match('/Polynomial Besselian Elements for:\s+\d{4} \w{3} \d\d\s+(\d\d):(\d\d):(\d\d(?:\.\d)?) TDT/', $b, $t0)) $fail("no t0 in $tag");
  if (!preg_match('/ΔT\s*=\s*(-?[\d.]+)\s*s/u', $b, $dt) && !preg_match('/T\s*=\s*(-?[\d.]+)\s*s/', $b, $dt)) $fail("no ΔT in $tag");
  if (!preg_match_all('/Tan\s*\S*\s*1\s*=\s*([\d.]+).*?Tan\s*\S*\s*2\s*=\s*([\d.]+)/su', $b, $tf)) $fail("no tan f in $tag");
  $rows = [];
  foreach (explode("\n", $b) as $r) if (preg_match('/^\s*([0-3])\s+(-?\d+\.\d+(?:\s+-?\d+\.\d+){1,5})\s*$/', $r, $q)) $rows[(int)$q[1]] = array_map('floatval', preg_split('/\s+/', trim($q[2])));
  if (count($rows) !== 4 || count($rows[0]) !== 6 || count($rows[1]) !== 6 || count($rows[2]) < 5 || count($rows[3]) < 2) $fail("elements table unreadable in $tag");
  $col = fn($i, $n) => array_map(fn($k) => $rows[$k][$i] ?? 0.0, range(0, $n - 1));
  $S[] = [sprintf('%04d-%02d-%02d', $m[1], $MON[$m[2]], $m[3]), $m[4], (int)$t0[1] + $t0[2] / 60 + $t0[3] / 3600, (float)$dt[1],
          $col(0, 4), $col(1, 4), $col(2, 3), $col(3, 3), $col(4, 3), $col(5, 2), (float)$tf[1][0], (float)$tf[2][0], (float)$m[5], (float)$m[6]];
  fwrite(STDOUT, "solar $tag ok\n");
}
if (count($S) < ($Y1 - $Y0 + 1)) $fail('solar catalogue unreadable (' . count($S) . ' eclipses)');

$out = dirname(__DIR__) . '/modern-assets/js/eclipse-data.js';
$js = "/* =============================================================================\n"
  . "   modern-assets/js/eclipse-data.js   (made by tools/build_eclipses.php on " . gmdate('Y-m-d') . ", years $Y0-$Y1: do not edit by hand)\n"
  . "   LOAD ORDER: 10c of 21   (before widgets/eclipses.js)\n"
  . "   PURPOSE: Eclipse predictions by Fred Espenak, NASA's GSFC (credited in the footer).\n"
  . "   DECLARES (2): ECL_L, ECL_S\n"
  . "      ECL_L lunar: [greatest eclipse (UT, ms), type N penumbral / P partial / T total, gamma, penumbral magnitude, umbral magnitude,\n"
  . "                    penumbral, partial, total duration (minutes, 0 = none)]\n"
  . "      ECL_S solar: ['YYYY-MM-DD', type P/A/T/H, t0 (TDT hours), ΔT (s), x[4], y[4], d[3], l1[3], l2[3], mu[2], tan f1, tan f2, gamma, magnitude]\n"
  . "   NEEDS AT LOAD TIME: none          USES AT RUN TIME: none          DOM IDs TOUCHED: none\n"
  . "   ============================================================================= */\n"
  . 'const ECL_L = ' . json_encode($L) . ";\n" . 'const ECL_S = [' . "\n" . implode(",\n", array_map('json_encode', $S)) . "\n];\n";
if (file_put_contents("$out.tmp", $js) === false || !rename("$out.tmp", $out)) $fail("cannot write $out");
fwrite(STDOUT, 'wrote ' . count($L) . ' lunar and ' . count($S) . " solar eclipses to $out\n");
