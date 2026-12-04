<?php
/* =============================================================================
   admin/lib/qr.php — a small QR code maker for the authenticator setup (2026-12-04, owner's request). Web-blocked by admin/lib/.htaccess.
   Made on our own server on purpose: the QR holds the authenticator's secret key, so it must never be sent to an online QR service.
   Byte mode, error correction level M (15 %), versions 1–10 (up to 213 bytes; the otpauth:// address is ~110). Follows ISO/IEC 18004
   (structure as in Project Nayuki's reference generator). qr_svg($text) gives an <svg> string, or '' when the text is too long
   (the page then shows only the typed key).
   ============================================================================= */

// [error-correction codewords per block, data codewords of each block] for level M, versions 1–10
const QR_M = [1 => [10, [16]], [16, [28]], [26, [44]], [18, [32, 32]], [24, [43, 43]], [16, [27, 27, 27, 27]], [18, [31, 31, 31, 31]],
  [22, [38, 38, 39, 39]], [22, [36, 36, 36, 37, 37]], [26, [43, 43, 43, 43, 44]]];
const QR_ALIGN = [1 => [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];

function qr_gmul(int $x, int $y): int { $z = 0; for ($i = 7; $i >= 0; $i--) { $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF; $z ^= (($y >> $i) & 1) * $x; } return $z; }
function qr_rs(array $data, int $deg): array {          // Reed–Solomon error-correction codewords
  $div = array_fill(0, $deg, 0); $div[$deg - 1] = 1; $root = 1;
  for ($i = 0; $i < $deg; $i++) { for ($j = 0; $j < $deg; $j++) { $div[$j] = qr_gmul($div[$j], $root); if ($j + 1 < $deg) $div[$j] ^= $div[$j + 1]; } $root = qr_gmul($root, 2); }
  $res = array_fill(0, $deg, 0);
  foreach ($data as $b) { $f = $b ^ array_shift($res); $res[] = 0; for ($i = 0; $i < $deg; $i++) $res[$i] ^= qr_gmul($div[$i], $f); }
  return $res;
}

function qr_matrix(string $text): ?array {
  $len = strlen($text); $ver = 0;
  for ($v = 1; $v <= 10; $v++) if (4 + ($v < 10 ? 8 : 16) + 8 * $len <= 8 * array_sum(QR_M[$v][1])) { $ver = $v; break; }
  if (!$ver) return null;
  [$ecl, $blocks] = QR_M[$ver]; $cap = array_sum($blocks); $n = 17 + 4 * $ver;

  // data bits: mode 0100 (bytes), length, the bytes, terminator, pad to a byte, then pad bytes EC/11
  $bits = '0100' . str_pad(decbin($len), $ver < 10 ? 8 : 16, '0', STR_PAD_LEFT);
  for ($i = 0; $i < $len; $i++) $bits .= str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
  $bits .= str_repeat('0', min(4, $cap * 8 - strlen($bits))); $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
  $cw = array_map('bindec', str_split($bits, 8)); for ($p = 0; count($cw) < $cap; $p ^= 1) $cw[] = $p ? 0x11 : 0xEC;

  // split into blocks, add error correction, interleave
  $dat = []; $ecc = []; $o = 0;
  foreach ($blocks as $bl) { $d = array_slice($cw, $o, $bl); $o += $bl; $dat[] = $d; $ecc[] = qr_rs($d, $ecl); }
  $all = [];
  for ($i = 0; $i < max($blocks); $i++) foreach ($dat as $d) if ($i < count($d)) $all[] = $d[$i];
  for ($i = 0; $i < $ecl; $i++) foreach ($ecc as $e) $all[] = $e[$i];

  // fixed patterns ($m[y][x]: true = dark; $fn marks modules that are not data)
  $m = array_fill(0, $n, array_fill(0, $n, false)); $fn = $m;
  $set = function (int $x, int $y, bool $d) use (&$m, &$fn) { $m[$y][$x] = $d; $fn[$y][$x] = true; };
  for ($i = 0; $i < $n; $i++) { $set(6, $i, $i % 2 === 0); $set($i, 6, $i % 2 === 0); }
  foreach ([[3, 3], [$n - 4, 3], [3, $n - 4]] as [$cx, $cy])
    for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) { $x = $cx + $dx; $y = $cy + $dy; $dist = max(abs($dx), abs($dy));
      if ($x >= 0 && $x < $n && $y >= 0 && $y < $n) $set($x, $y, $dist !== 2 && $dist !== 4); }
  $al = QR_ALIGN[$ver]; $k = count($al);
  for ($i = 0; $i < $k; $i++) for ($j = 0; $j < $k; $j++) {
    if (($i === 0 && $j === 0) || ($i === 0 && $j === $k - 1) || ($i === $k - 1 && $j === 0)) continue;
    for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) $set($al[$i] + $dx, $al[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
  }
  $format = function (int $mask) use ($set, $n) {     // level M = 00, then the mask number; BCH(15,5) and the fixed XOR
    $d = $mask; $r = $d; for ($i = 0; $i < 10; $i++) $r = ($r << 1) ^ (($r >> 9) * 0x537);
    $b = (($d << 10) | $r) ^ 0x5412; $g = fn($i) => (($b >> $i) & 1) === 1;
    for ($i = 0; $i <= 5; $i++) $set(8, $i, $g($i));
    $set(8, 7, $g(6)); $set(8, 8, $g(7)); $set(7, 8, $g(8));
    for ($i = 9; $i < 15; $i++) $set(14 - $i, 8, $g($i));
    for ($i = 0; $i < 8; $i++) $set($n - 1 - $i, 8, $g($i));
    for ($i = 8; $i < 15; $i++) $set(8, $n - 15 + $i, $g($i));
    $set(8, $n - 8, true);
  };
  $format(0);
  if ($ver >= 7) { $r = $ver; for ($i = 0; $i < 12; $i++) $r = ($r << 1) ^ (($r >> 11) * 0x1F25); $b = ($ver << 12) | $r;
    for ($i = 0; $i < 18; $i++) { $d = (($b >> $i) & 1) === 1; $a = $n - 11 + $i % 3; $c = intdiv($i, 3); $set($a, $c, $d); $set($c, $a, $d); } }

  // data in the zig-zag order
  $i = 0; $nb = count($all) * 8;
  for ($right = $n - 1; $right >= 1; $right -= 2) {
    if ($right === 6) $right = 5;
    for ($vert = 0; $vert < $n; $vert++) for ($j = 0; $j < 2; $j++) {
      $x = $right - $j; $up = (($right + 1) & 2) === 0; $y = $up ? $n - 1 - $vert : $vert;
      if (!$fn[$y][$x] && $i < $nb) { $m[$y][$x] = (($all[$i >> 3] >> (7 - ($i & 7))) & 1) === 1; $i++; }
    }
  }

  // try the 8 masks, keep the one with the lowest penalty (easiest to scan)
  $best = null; $bestP = PHP_INT_MAX; $base = $m;
  for ($mask = 0; $mask < 8; $mask++) {
    $m = $base; $format($mask);
    for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) {
      if ($fn[$y][$x]) continue;
      switch ($mask) {
        case 0: $inv = ($x + $y) % 2 === 0; break;  case 1: $inv = $y % 2 === 0; break;
        case 2: $inv = $x % 3 === 0; break;          case 3: $inv = ($x + $y) % 3 === 0; break;
        case 4: $inv = (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0; break;
        case 5: $inv = $x * $y % 2 + $x * $y % 3 === 0; break;
        case 6: $inv = ($x * $y % 2 + $x * $y % 3) % 2 === 0; break;
        default: $inv = (($x + $y) % 2 + $x * $y % 3) % 2 === 0;
      }
      if ($inv) $m[$y][$x] = !$m[$y][$x];
    }
    $p = qr_penalty($m, $n);
    if ($p < $bestP) { $bestP = $p; $best = $m; }
  }
  return $best;
}

function qr_penalty(array $m, int $n): int {
  $p = 0; $dark = 0; $f1 = [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0]; $f2 = array_reverse($f1);
  for ($pass = 0; $pass < 2; $pass++) for ($a = 0; $a < $n; $a++) {
    $line = []; for ($b = 0; $b < $n; $b++) $line[] = ($pass ? $m[$b][$a] : $m[$a][$b]) ? 1 : 0;
    $run = 1; for ($b = 1; $b <= $n; $b++) { if ($b < $n && $line[$b] === $line[$b - 1]) $run++; else { if ($run >= 5) $p += $run - 2; $run = 1; } }   // rule 1
    for ($b = 0; $b + 11 <= $n; $b++) { $s = array_slice($line, $b, 11); if ($s === $f1 || $s === $f2) $p += 40; }                                    // rule 3
  }
  for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) {
    if ($m[$y][$x]) $dark++;
    if ($x + 1 < $n && $y + 1 < $n && $m[$y][$x] === $m[$y][$x + 1] && $m[$y][$x] === $m[$y + 1][$x] && $m[$y][$x] === $m[$y + 1][$x + 1]) $p += 3;   // rule 2
  }
  $p += 10 * max(0, (int)ceil(abs($dark * 20 - $n * $n * 10) / ($n * $n)) - 1);                                                                       // rule 4
  return $p;
}

// SVG, black on white with the standard 4-module quiet border (QR codes need dark-on-light, also in the dark theme)
function qr_svg(string $text, string $label = 'QR code'): string {
  $m = qr_matrix($text); if (!$m) return '';
  $n = count($m); $w = $n + 8; $d = '';
  foreach ($m as $y => $row) foreach ($row as $x => $on) if ($on) $d .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
  return '<svg class="aqr" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $w . '" width="200" height="200" role="img" aria-label="' . htmlspecialchars($label, ENT_QUOTES) . '" shape-rendering="crispEdges">'
    . '<rect width="' . $w . '" height="' . $w . '" fill="#fff"/><path fill="#000" d="' . $d . '"/></svg>';
}
