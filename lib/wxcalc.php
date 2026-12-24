<?php
/* =============================================================================
   lib/wxcalc.php — small weather formulas shared by wx.php (visitor places) and lib/pushin.php (readings a station sends us).
   Moved out of wx.php 2026-12-24. Web-blocked by lib/.htaccess. No input, no output.
   ============================================================================= */
const HPA_IN = 33.8639;
const DIRS16 = ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'];
// Clear-sky sunshine (W/m²) for the moment: stands in for CumulusMX's "CurrentSolarMax" (the sky logic compares against it)
function clear_sky(float $lat, float $lon, int $ts, float $elev = 0): float {   // $elev = metres above sea level
  $r = M_PI / 180; $n = (int)gmdate('z', $ts) + 1; $g = 2 * M_PI / 365 * ($n - 1 + ((int)gmdate('G', $ts) - 12) / 24);
  $dec = 0.006918 - 0.399912 * cos($g) + 0.070257 * sin($g) - 0.006758 * cos(2 * $g) + 0.000907 * sin(2 * $g) - 0.002697 * cos(3 * $g) + 0.00148 * sin(3 * $g);
  $eot = 229.18 * (0.000075 + 0.001868 * cos($g) - 0.032077 * sin($g) - 0.014615 * cos(2 * $g) - 0.040849 * sin(2 * $g));
  $min = (int)gmdate('G', $ts) * 60 + (int)gmdate('i', $ts) + $eot + 4 * $lon;
  $ha = ($min / 4 - 180) * $r;
  $cz = sin($lat * $r) * sin($dec) + cos($lat * $r) * cos($dec) * cos($ha);
  if ($cz <= 0.01) return 0.0;
  // Ryan-Stolzenbach, CumulusMX's default clear-sky model (AstroLib RyanStolzSolar, transmission 0.8): matches its CurrentSolarMax, which
  // decides when the light counts as sunshine. Haurwitz (used until 2026-12-25) gave 127 W/m² where CumulusMX said 63 on a December morning.
  $e0 = 1.000110 + 0.034221 * cos($g) + 0.00128 * sin($g) + 0.000719 * cos(2 * $g) + 0.000077 * sin(2 * $g);   // (1 AU / sun distance)²
  $el = rad2deg(asin($cz));
  $am = (($z = max(0.0, $elev)) ? ((288 - 0.0065 * $z) / 288) ** 5.256 : 1.0) / ($cz + 0.15 * ($el + 3.885) ** -1.253);   // air mass, thinner air higher up
  return 1360 * $cz * $e0 * 0.8 ** $am;
}
// Speed-weighted average direction (like a station's "dominant direction")
function dom_dir(array $dirs, array $speeds): ?int {
  $x = 0; $y = 0;
  foreach ($dirs as $i => $d) { if ($d === null) continue; $s = (float)($speeds[$i] ?? 0); $x += $s * sin(deg2rad($d)); $y += $s * cos(deg2rad($d)); }
  return $x == 0 && $y == 0 ? null : (int)round(fmod(rad2deg(atan2($x, $y)) + 360, 360));
}
// Compass sector 0-15 (N, NNE, ...) for a direction in degrees
function dir16(float $deg): int { return (int)floor(fmod($deg + 11.25 + 360, 360) / 22.5) % 16; }
