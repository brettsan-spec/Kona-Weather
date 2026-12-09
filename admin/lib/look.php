<?php
/* =============================================================================
   admin/lib/look.php — the site's look (admin step 4, 2026-12-04): default theme for first-time visitors, accent colour, font.
   Web-blocked by admin/lib/.htaccess. Standalone (no admin.php calls), loaded by site.php, so site-settings.php can use it too.
     admin_data/site.json  "look": { "mode": "dark"|"light"|"auto", "accent": "sky"|…|"custom", "custom": "#rrggbb", "font": "manrope"|…, "sunauto": true|false }
   No free colour pickers for everything (owner's decision): an accent is one of a few presets, or ONE custom colour from which the
   shades for both themes are worked out so that every use passes WCAG AA (look_derive); look_checks() lists those checks for the
   admin page. Only buttons, selected chips, links, focus outlines and the place button use the accent; data colours never do.
   The page receives the finished shades (look_public → SITE.look → site-early.js → CSS variables --accd/--acct/--accl/--accb/--accbh
   and --font, see base.css).
   ============================================================================= */

// Presets = Tailwind shades: d 400 (accent on the dark theme), t 500 (tint for selected/hover backgrounds), l 700 (accent on the
// light theme, also the solid button with white text), bh 800 (button hover). All pass look_checks() (checked 2026-12-04).
const LOOK_PRESETS = [
  'sky'    => ['name' => 'Sky blue (original)', 'd' => '#38bdf8', 't' => '#0ea5e9', 'l' => '#0369a1', 'bh' => '#075985'],
  'teal'   => ['name' => 'Teal',                'd' => '#2dd4bf', 't' => '#14b8a6', 'l' => '#0f766e', 'bh' => '#115e59'],
  'indigo' => ['name' => 'Indigo',              'd' => '#818cf8', 't' => '#6366f1', 'l' => '#4338ca', 'bh' => '#3730a3'],
  'violet' => ['name' => 'Violet',              'd' => '#a78bfa', 't' => '#8b5cf6', 'l' => '#6d28d9', 'bh' => '#5b21b6'],
  'slate'  => ['name' => 'Slate grey',          'd' => '#94a3b8', 't' => '#64748b', 'l' => '#334155', 'bh' => '#1e293b'],
  'fuchsia'=> ['name' => 'Fuchsia',             'd' => '#e879f9', 't' => '#d946ef', 'l' => '#a21caf', 'bh' => '#86198f'],   // 6th (2026-12-05): fills the grid; not pink/rose, which reads as the red of warnings
];
// Fonts: all self-hosted (modern-assets/fonts, OFL 1.1) except "system" (the visitor's own). css = the --font value (fixed text,
// never typed by anyone). Japanese, Chinese and Korean always come from the visitor's device (no web font has them at a sensible size).
const LOOK_FONTS = [
  'manrope'  => ['name' => 'Manrope (original)',        'css' => 'Manrope',                       'note' => 'Rounded and modern.'],
  'atkinson' => ['name' => 'Atkinson Hyperlegible Next', 'css' => "'Atkinson Hyperlegible Next'",  'note' => 'Made by the Braille Institute to be easy to read, also for people with low vision. Letters that look alike elsewhere (l, I, 1) are clearly different.'],
  'inter'    => ['name' => 'Inter',                      'css' => 'Inter',                         'note' => 'Plain and compact; also has Greek letters.'],
  'nunito'   => ['name' => 'Nunito',                     'css' => 'Nunito',                        'note' => 'Soft and friendly, with rounded letter ends. Greek text uses the visitor\'s own font.'],
  'slab'     => ['name' => 'Roboto Slab',                'css' => "'Roboto Slab'",                 'note' => 'A slab serif: small block-shaped feet on the letters give a classic, newspaper-like look. Also has Greek letters.'],
  'system'   => ['name' => 'The visitor\'s own font',    'css' => 'system-ui',                     'note' => 'Whatever the visitor\'s phone or computer uses (for example Segoe UI on Windows, San Francisco on Apple). Nothing to download.'],
];
const LOOK_MODES = ['dark' => 'Dark (original)', 'light' => 'Light', 'sun' => 'Auto: light by day, dark at night (sunrise and sunset)', 'auto' => 'Follow the visitor\'s device'];   // sun = the Theme chip's Auto (owner's request 2026-12-09)

// Backgrounds the accent is checked against (worst cases on the page): dark theme cards/chips ≤ #1e293b, popups #0f172a;
// light theme cards #ffffff, page #d3dceb (base.css --bg1)
const LOOK_BG = ['dcard' => '#1e293b', 'dpop' => '#0f172a', 'lcard' => '#ffffff', 'lpage' => '#d3dceb'];

function look_hex($h): ?string { return is_string($h) && preg_match('/^#?([0-9a-fA-F]{6})$/', trim($h), $m) ? '#' . strtolower($m[1]) : null; }
function look_rgb(string $h): array { return [hexdec(substr($h, 1, 2)), hexdec(substr($h, 3, 2)), hexdec(substr($h, 5, 2))]; }
function look_lum(array $c): float { $f = fn($x) => ($x /= 255) <= .03928 ? $x / 12.92 : (($x + .055) / 1.055) ** 2.4; return .2126 * $f($c[0]) + .7152 * $f($c[1]) + .0722 * $f($c[2]); }
function look_ratio(array $a, array $b): float { $x = look_lum($a); $y = look_lum($b); return (max($x, $y) + .05) / (min($x, $y) + .05); }
function look_mix(array $top, float $a, array $bot): array { return array_map(fn($t, $b) => $t * $a + $b * (1 - $a), $top, $bot); }   // top colour at opacity a over bot
function look_hsl(array $c): array {
  [$r, $g, $b] = array_map(fn($x) => $x / 255, $c); $mx = max($r, $g, $b); $mn = min($r, $g, $b); $l = ($mx + $mn) / 2; $d = $mx - $mn;
  if ($d < 1e-9) return [0, 0, $l];
  $s = $d / (1 - abs(2 * $l - 1));
  $h = $mx === $r ? fmod(($g - $b) / $d + 6, 6) : ($mx === $g ? ($b - $r) / $d + 2 : ($r - $g) / $d + 4);
  return [$h * 60, $s, $l];
}
function look_from_hsl(float $h, float $s, float $l): string {
  $c = (1 - abs(2 * $l - 1)) * $s; $x = $c * (1 - abs(fmod($h / 60, 2) - 1)); $m = $l - $c / 2;
  [$r, $g, $b] = $h < 60 ? [$c, $x, 0] : ($h < 120 ? [$x, $c, 0] : ($h < 180 ? [0, $c, $x] : ($h < 240 ? [0, $x, $c] : ($h < 300 ? [$x, 0, $c] : [$c, 0, $x]))));
  return sprintf('#%02x%02x%02x', round(($r + $m) * 255), round(($g + $m) * 255), round(($b + $m) * 255));
}
// Move the colour's lightness (same hue and saturation) step by step until $ok says yes; dir +1 lighter, -1 darker
function look_walk(string $hex, int $dir, callable $ok): string {
  [$h, $s, $l] = look_hsl(look_rgb($hex));
  for ($i = 0; $i <= 200; $i++) { $c = look_from_hsl($h, $s, max(0, min(1, $l + $dir * $i * .005))); if ($ok(look_rgb($c))) return $c; }
  return $dir > 0 ? '#ffffff' : '#000000';
}
// One custom colour → the five shades. Each starts from the colour itself and only moves as far as needed to pass.
function look_derive(string $hex): array {
  $B = array_map('look_rgb', LOOK_BG); $W = [255, 255, 255];
  $d = look_walk($hex, 1, fn($c) => look_ratio($c, $B['dcard']) >= 4.6);                                   // accent text on dark cards
  $l = look_walk($hex, -1, fn($c) => look_ratio($c, $B['lcard']) >= 4.6 && look_ratio($c, $B['lpage']) >= 3.1 && look_ratio($W, $c) >= 4.6);   // light accent = button with white text
  $bh = look_walk($l, -1, fn($c) => look_lum($c) <= look_lum(look_rgb($l)) * .72);                          // hover: visibly darker
  $lt = look_lum(look_rgb($hex));                                                                          // tint: a mid colour, like the 500 shades
  $t = $lt > .42 ? look_walk($hex, -1, fn($c) => look_lum($c) <= .42) : ($lt < .14 ? look_walk($hex, 1, fn($c) => look_lum($c) >= .14) : $hex);
  return ['d' => $d, 't' => $t, 'l' => $l, 'bh' => $bh];
}
// Every place the accent is used, with the ratio it reaches and what WCAG AA needs
function look_checks(array $a): array {
  $B = array_map('look_rgb', LOOK_BG); $W = [255, 255, 255]; $c = fn($k) => look_rgb($a[$k]);
  $chipD = look_mix($c('t'), .4, $B['dpop']); $chipL = look_mix($c('t'), .4, $W);
  $r = [
    ['Dark theme: links and icons', look_ratio($c('d'), $B['dcard']), 4.5],
    ['Dark theme: focus outline',   look_ratio($c('d'), $B['dpop']), 3],
    ['Dark theme: text on a selected chip', look_ratio([241, 245, 249], $chipD), 4.5],
    ['Light theme: links and icons', look_ratio($c('l'), $B['lcard']), 4.5],
    ['Light theme: focus outline on the page', look_ratio($c('l'), $B['lpage']), 3],
    ['Light theme: text on a selected chip', look_ratio([15, 23, 42], $chipL), 4.5],
    ['White text on buttons', look_ratio($W, $c('l')), 4.5],
    ['White text on buttons (pointer over)', look_ratio($W, $c('bh')), 4.5],
  ];
  return array_map(fn($x) => ['what' => $x[0], 'ratio' => round($x[1], 2), 'need' => $x[2], 'ok' => $x[1] >= $x[2]], $r);
}

function site_clean_look($l): array {
  $mode = isset(LOOK_MODES[$l['mode'] ?? '']) ? $l['mode'] : 'dark';
  $acc = $l['accent'] ?? 'sky'; $cus = look_hex($l['custom'] ?? '') ?? '#0ea5e9';
  if ($acc !== 'custom' && !isset(LOOK_PRESETS[$acc])) $acc = 'sky';
  $font = isset(LOOK_FONTS[$l['font'] ?? '']) ? $l['font'] : 'manrope';
  return ['mode' => $mode, 'accent' => $acc, 'custom' => $cus, 'font' => $font, 'sunauto' => ($l['sunauto'] ?? true) !== false];   // sunauto: the Theme chip offers Auto (sunrise/sunset), on unless switched off
}
function look_shades(array $l): array { $p = $l['accent'] === 'custom' ? look_derive($l['custom']) : LOOK_PRESETS[$l['accent']]; return ['d' => $p['d'], 't' => $p['t'], 'l' => $p['l'], 'bh' => $p['bh']]; }
/* Theme 'sun' for new visitors: the station's switch moments yesterday..+3 days, [[lightFrom, darkFrom] ms]… (15 min before sunrise to
   15 min after sunset, as app.js sunTimes()), so site-early.js picks the right theme before the first paint even on a first visit, when the
   browser has no saved 'themesun' yet. Midnight sun = light all day, polar night = no entry (dark). site-settings.php is no-cache. */
function look_sun_times(): array {
  if (!defined('STATION_LAT')) @include_once dirname(__DIR__, 2) . '/lib/station.php';
  if (!defined('STATION_LAT')) return [];
  try { $tz = new DateTimeZone(STATION_TZ); } catch (Exception $e) { $tz = new DateTimeZone('UTC'); }
  $out = []; $d0 = new DateTimeImmutable('today 12:00', $tz);
  for ($o = -1; $o <= 3; $o++) {
    $noon = $d0->modify(($o >= 0 ? '+' : '') . $o . ' day'); $i = date_sun_info($noon->getTimestamp(), STATION_LAT, STATION_LON);
    if (is_int($i['sunrise'] ?? null) && is_int($i['sunset'] ?? null)) $out[] = [($i['sunrise'] - 900) * 1000, ($i['sunset'] + 900) * 1000];
    elseif (($i['sunrise'] ?? null) === true) { $m = $noon->setTime(0, 0); $out[] = [$m->getTimestamp() * 1000, $m->modify('+1 day')->getTimestamp() * 1000]; }
  }
  return $out;
}
// What the page gets: finished values only (the original look sends nothing extra, so base.css defaults apply)
function look_public(array $l): array {
  $l = site_clean_look($l); $o = ['mode' => $l['mode']];
  if ($l['accent'] !== 'sky') $o['acc'] = look_shades($l);
  if ($l['font'] !== 'manrope') $o['font'] = LOOK_FONTS[$l['font']]['css'];
  if (!$l['sunauto']) $o['noauto'] = 1;   // site-early.js / app.js: no Auto button, a saved 'auto' counts as no choice
  if ($l['mode'] === 'sun') $o['sun'] = look_sun_times();
  return $o;
}
