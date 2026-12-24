<?php
/* =============================================================================
   lib/seo.php — search engines and link previews (owner's request 2026-12-13). Web-blocked by lib/.htaccess. Standalone.
   Used by index.php (fills the page's <head> before it is sent), robots.php, sitemap.php and the admin area's Search page.
   The dashboard itself is drawn by JavaScript, so a search engine (or a chat app making a link preview) that reads only the
   HTML would see "Weather". index.php therefore writes, in the page's language:
     <html lang>, <title> "{p} Weather", meta description, canonical address, hreflang links to every language that is on,
     Open Graph / Twitter tags (title, description, share picture), JSON-LD (WebSite + Place with coordinates), meta robots,
     the heading "Fujisato, Akita, Japan" and the footer's one-line description.
   Station names come from config.js (LOC_HOME name / region / country, CFG.stationModel: the downloader edits only that file)
   and are translated with the language packs plus the owner's own wording (admin/lib/lang.php), like the page does.
   Settings (admin Search page) in admin_data/site.json:  "seo": { "index": true, "url": "" }
     index = false → every page says noindex (the site stays out of search results); url = the public address when the
     server can't see it itself (e.g. behind a proxy that changes the host name), e.g. "https://weather.example.com/pws/".
   Addresses: the plain address = x-default (the page picks the visitor's language); "?lang=xx" = that language. Anything else in
   the address (a visitor place ?lat=&lon=, ?snowdemo=1, ?season=…) is noindex with the plain address as canonical.
   ============================================================================= */
require_once dirname(__DIR__) . '/admin/lib/lang.php';
require_once __DIR__ . '/clientip.php';
require_once __DIR__ . '/station.php';

const SEO_IMG = 'modern-assets/icons/share.png';   // 1200 × 630 link-preview picture (no text in it, so one picture fits every language)
const SEO_DESC_NS = 'Weather for {p}: temperature, wind, rain, forecast, radar, warnings, history and records.';   // a site without its own station (STATION_LIVE false)
const SEO_DESC = 'Live weather from a personal weather station in {p}: temperature, wind, rain, forecast, radar, warnings, history and records.';
const SEO_NOJS = 'Turn on JavaScript to see the live readings and forecast.';

function seo_root(): string { return dirname(__DIR__); }
function seo_url_ok(string $u): bool {
  return strlen($u) <= 200 && (bool)preg_match('#^https?://[A-Za-z0-9.-]+(:\d{1,5})?(/[A-Za-z0-9._~%/-]*)?$#', $u) && filter_var($u, FILTER_VALIDATE_URL) !== false;
}
function site_clean_seo($s): array {
  $s = is_array($s) ? $s : [];
  $u = trim((string)($s['url'] ?? '')); if ($u !== '' && !seo_url_ok($u)) $u = '';
  if ($u !== '' && !str_ends_with($u, '/')) $u .= '/';
  return ['index' => !array_key_exists('index', $s) || !empty($s['index']), 'url' => $u];
}
// The parts of admin_data/site.json this file needs (read directly: admin.php's helpers are not loaded on public pages)
function seo_site(): array {
  $f = seo_root() . '/admin_data/site.json';
  $s = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; $s = is_array($s) ? $s : [];
  return ['seo' => site_clean_seo($s['seo'] ?? []), 'lang' => site_clean_lang($s['lang'] ?? [])];
}
// The station's names: the admin Station page's (admin_data/station.json), else from config.js (LOC_HOME) without running it; station_config.php's name if config.js can't be read
function seo_station(): array {
  if ($s = station_saved()) return ['name' => $s['name'], 'region' => $s['region'], 'country' => $s['country'], 'model' => $s['model'], 'lat' => $s['lat'], 'lon' => $s['lon'], 'cc' => (string)($s['cc'] ?? '')];   // admin Station page
  $js = (string)@file_get_contents(seo_root() . '/modern-assets/js/config.js');
  $o = ['name' => '', 'region' => '', 'country' => '', 'model' => '', 'cc' => ''];
  if (preg_match('/const\s+LOC_HOME\s*=\s*\{(.*?)\};/s', $js, $m))
    foreach (['name', 'region', 'country', 'cc'] as $k) if (preg_match('/\b' . $k . "\s*:\s*'((?:[^'\\\\]|\\\\.)*)'/", $m[1], $v)) $o[$k] = stripcslashes($v[1]);
  if (preg_match("/stationModel\s*:\s*'((?:[^'\\\\]|\\\\.)*)'/", $js, $v)) $o['model'] = stripcslashes($v[1]);
  if ($o['name'] === '') $o['name'] = STATION_NAME;
  $o['lat'] = STATION_LAT; $o['lon'] = STATION_LON;
  return $o;
}
// http or https as the visitor sees it: the server's own HTTPS, or (only from the local proxy / Cloudflare) the forwarded scheme
function seo_https(): bool {
  if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (string)($_SERVER['SERVER_PORT'] ?? '') === '443') return true;
  $r = ip_unwrap((string)($_SERVER['REMOTE_ADDR'] ?? ''));
  if (!ip_in_any($r, PRIVATE_RANGES) && !ip_in_any($r, CLOUDFLARE_RANGES)) return false;
  return strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https'
      || str_contains((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"https"');
}
// The page's public address, ending in "/": the admin's setting, else worked out from this request (host name checked)
function seo_base(array $seo, string $script = ''): string {
  if ($seo['url'] !== '') return $seo['url'];
  $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
  if (!preg_match('/^[a-z0-9.-]{1,190}(:\d{1,5})?$/', $host)) $host = 'localhost';
  $dir = str_replace('\\', '/', dirname($script !== '' ? $script : (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
  $dir = preg_replace('#[^A-Za-z0-9._~%/-]#', '', $dir); $dir = rtrim($dir, '/') . '/';
  return (seo_https() ? 'https' : 'http') . '://' . $host . $dir;
}
// One language's words: the built-in pack, then the owner's own wording on top (as the page does)
function seo_pack(string $l): array {
  static $memo = [];
  return $memo[$l] ??= array_merge($l === 'en' ? [] : lang_pack($l), lang_custom_read(seo_root() . '/admin_data/lang-' . $l . '.json'));
}
function seo_tl(string $l, string $s, array $vars = []): string {
  $p = seo_pack($l); $t = isset($p[$s]) && $p[$s] !== '' ? $p[$s] : $s;
  foreach ($vars as $k => $v) $t = str_replace('{' . $k . '}', $v, $t);
  return $t;
}
// The station's season now (the same months as season-icon.js and the admin area's icon; reversed south of the equator): app icons
function seo_season(): string {
  try { $m = (int)(new DateTime('now', new DateTimeZone(STATION_TZ)))->format('n') - 1; } catch (Throwable $e) { $m = (int)gmdate('n') - 1; }
  if (STATION_LAT < 0) $m = ($m + 6) % 12;
  return ['winter', 'winter', 'spring', 'spring', 'spring', 'summer', 'summer', 'summer', 'autumn', 'autumn', 'autumn', 'winter'][$m];
}
// The name under the app icon on a phone's home screen: the place when it is short enough not to be cut off, else "Weather"
function seo_short(string $l, string $name): string { return $name !== '' && (int)preg_match_all('/./su', $name) <= 12 ? $name : seo_tl($l, 'Weather'); }
function seo_tag(string $l): string { return LANG_ALL[$l]['hl'] ?? $l; }        // hreflang / <html lang> (zh = which Chinese)
// The language this answer is in: ?lang=xx (when on) → the browser's languages → the default (same order as i18n-early.js, minus
// the visitor's saved choice, which only the browser knows; the page still switches to it and rewrites the title itself)
function seo_lang(array $lang): array {
  $on = $lang['on']; $q = (string)($_GET['lang'] ?? '');
  if (in_array($q, $on, true)) return [$q, true];
  preg_match_all('/([a-z]{2})(?:-[a-z0-9]+)*\s*(?:;\s*q\s*=\s*([0-9.]+))?/i', (string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), $m, PREG_SET_ORDER);
  $al = []; foreach ($m as $i => $x) $al[] = [strtolower($x[1]), isset($x[2]) && $x[2] !== '' ? (float)$x[2] : 1.0, $i];
  usort($al, fn($a, $b) => $b[1] <=> $a[1] ?: $a[2] <=> $b[2]);
  foreach ($al as $x) if ($x[1] > 0 && in_array($x[0], $on, true)) return [$x[0], false];
  $def = in_array($lang['def'], $on, true) ? $lang['def'] : (in_array('en', $on, true) ? 'en' : $on[0]);
  return [$def, false];
}
// The texts for one language: title, description, the heading's full place name, the no-JavaScript line
function seo_texts(string $l, array $st): array {
  $nm = seo_tl($l, $st['name']);
  $full = implode(seo_tl($l, ', '), array_map(fn($x) => seo_tl($l, $x), array_filter([$st['name'], $st['region'], $st['country']], 'strlen')));
  return ['title' => seo_tl($l, '{p} Weather', ['p' => $nm]), 'desc' => seo_tl($l, STATION_LIVE ? SEO_DESC : SEO_DESC_NS, ['p' => $full]), 'place' => $full, 'name' => $nm,
          'now' => seo_tl($l, 'Now in {p}', ['p' => $nm]), 'nojs' => seo_tl($l, SEO_NOJS),
          // the first-visit welcome bar's sentence, so the bar has its final height from the first paint (place-picker.js plWelcome writes the same)
          'welcome' => seo_tl($l, STATION_LIVE ? "You're viewing live weather from a weather station in {p}." : "You're viewing the weather in {p}.", ['p' => $nm])];
}
function seo_h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function seo_lurl(string $base, string $l): string { return $base . '?lang=' . rawurlencode($l); }
// Everything that goes after <title>: robots, description, canonical, hreflang, Open Graph, Twitter, JSON-LD
function seo_head(string $l, bool $explicit, string $base, bool $index, array $on, array $tx, array $st): string {
  $canon = $explicit ? seo_lurl($base, $l) : $base;
  $o = '<meta name="description" content="' . seo_h($tx['desc']) . '">' . "\n";
  if (!$index) $o .= '<meta name="robots" content="noindex, follow">' . "\n";
  $o .= '<link rel="canonical" href="' . seo_h($canon) . '">' . "\n";
  if ($index && count($on) > 1) {
    foreach ($on as $c) $o .= '<link rel="alternate" hreflang="' . seo_h(seo_tag($c)) . '" href="' . seo_h(seo_lurl($base, $c)) . '">' . "\n";
    $o .= '<link rel="alternate" hreflang="x-default" href="' . seo_h($base) . '">' . "\n";
  }
  $img = $base . SEO_IMG; $og = LANG_ALL[$l]['og'] ?? '';
  $o .= '<meta property="og:type" content="website"><meta property="og:site_name" content="' . seo_h($tx['title']) . '">'
      . '<meta property="og:title" content="' . seo_h($tx['title']) . '"><meta property="og:description" content="' . seo_h($tx['desc']) . '">'
      . '<meta property="og:url" content="' . seo_h($canon) . '">' . ($og !== '' ? '<meta property="og:locale" content="' . seo_h($og) . '">' : '')
      . '<meta property="og:image" content="' . seo_h($img) . '"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">'
      . '<meta property="og:image:alt" content="' . seo_h($tx['title']) . '"><meta name="twitter:card" content="summary_large_image">' . "\n";
  $ld = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $tx['title'], 'url' => $canon, 'inLanguage' => seo_tag($l), 'description' => $tx['desc'],
         'about' => ['@type' => 'Place', 'name' => $tx['place'], 'geo' => ['@type' => 'GeoCoordinates', 'latitude' => round($st['lat'], 2), 'longitude' => round($st['lon'], 2)]]];
  $o .= '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . "</script>\n";
  return $o;
}
// Is this a plain page address (nothing in it but ?lang=)? Places and previews are never indexed.
function seo_plain(): bool { foreach (array_keys($_GET) as $k) if ($k !== 'lang') return false; return true; }
// The public address as real visitors from the internet use it (2026-12-13): the admin area opens only at home, so there it sees
// the home address (e.g. http://hina/pws/). index.php notes the address of every outside, plain visit here; the Search page shows
// it and uses it in its previews. Anyone can send a made-up host name, so one visit proves nothing: each address counts at most
// once an hour ("hours seen", which also keeps disk writes to one an hour) and the Search page picks the one seen in the most hours;
// entries unseen for 30 days are dropped, at most 6 kept. Only for display: public pages always use their own request's address.
const SEO_SEEN = '/admin_data/seo-seen.json';
function seo_seen_read(): array {
  $j = json_decode((string)@file_get_contents(seo_root() . SEO_SEEN), true);
  return is_array($j) ? array_filter($j, fn($v, $k) => is_array($v) && seo_url_ok((string)$k) && isset($v['h'], $v['last']), ARRAY_FILTER_USE_BOTH) : [];
}
function seo_seen_note(string $base): void {
  $host = (string)parse_url($base, PHP_URL_HOST);
  if (!str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) || preg_match('/\.(local|lan|home|internal|localdomain)$/', $host) || !seo_url_ok($base)) return;
  $dir = seo_root() . '/admin_data'; if (!is_dir($dir) || !is_writable($dir)) return;
  $all = seo_seen_read(); $now = time();
  if (isset($all[$base]) && $now - (int)$all[$base]['last'] < 3600) return;          // counted this hour already: no write
  $all[$base] = ['h' => (int)($all[$base]['h'] ?? 0) + 1, 'first' => (int)($all[$base]['first'] ?? $now), 'last' => $now];
  $all = array_filter($all, fn($v) => $now - (int)$v['last'] < 30 * 86400);
  uasort($all, fn($a, $b) => $b['h'] <=> $a['h'] ?: $b['last'] <=> $a['last']); $all = array_slice($all, 0, 6, true);
  $tmp = $dir . '/.seo-seen.' . getmypid() . '.tmp';
  if (@file_put_contents($tmp, json_encode($all, JSON_UNESCAPED_SLASHES)) !== false) { @chmod($tmp, 0644); @rename($tmp, seo_root() . SEO_SEEN) || @unlink($tmp); }
}
// The address seen in the most hours: ['url', 'h' hours, 'last' time, 'n' how many different addresses were seen] or null
function seo_seen(): ?array {
  $all = seo_seen_read(); if (!$all) return null;
  uasort($all, fn($a, $b) => $b['h'] <=> $a['h'] ?: $b['last'] <=> $a['last']);
  $u = array_key_first($all);
  return ['url' => $u, 'h' => (int)$all[$u]['h'], 'last' => (int)$all[$u]['last'], 'n' => count($all)];
}
