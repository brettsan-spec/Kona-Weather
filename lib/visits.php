<?php
/* =============================================================================
   lib/visits.php — anonymous visitor counts and browser error reports for the admin area's Visitors page (owner's request
   2026-12-05). Written by hit.php (the page sends one small message after it has loaded, one when a visitor switches to another
   place, and one when a script fails), read by admin/index.php ?p=visits. Web-blocked by lib/.htaccess.
   Privacy (the footer note says so): no cookies, nothing stored about a person, only each day's totals. To count roughly how many
   DIFFERENT visitors came, the internet address + browser name is scrambled (HMAC) with a random code that is replaced every day
   (salt.json), so one person can't be followed from one day to the next; once the day is over its list is reduced to a plain number
   (vis_compact). The same list limits one visitor to VIS_PER_DAY messages a day (stops anyone inflating the counts).
   Not counted: the home network (only as "own visits"), known robot names, other sites posting here (Origin check in hit.php),
   and browsers that send Do Not Track / Global Privacy Control (site-early.js sends nothing then).
   Files in admin_data/visits/ (web-blocked by admin_data/.htaccess, 0600): YYYY-MM-DD.json per station-zone day (kept VIS_KEEP
   days), errors.json (newest VIS_ERR_MAX different errors), salt.json.
   ============================================================================= */
require_once __DIR__ . '/station.php';
require_once __DIR__ . '/clientip.php';
require_once dirname(__DIR__) . '/admin/lib/lang.php';      // LANG_ALL: only real language codes are counted
define('VIS_DIR', dirname(__DIR__) . '/admin_data/visits');
const VIS_KEEP = 400;          // days of totals kept (a year to compare with, plus a little)
const VIS_PER_DAY = 50;        // messages one visitor may send in a day (a busy reader reloads perhaps 20 times)
const VIS_MAXKEYS = 200;       // different values kept per list per day (places, referrers…); the rest count as "other"
const VIS_ERR_MAX = 100;       // different script errors kept
const VIS_BOTS = '/bot|crawl|spider|slurp|headless|lighthouse|pagespeed|preview|python|curl|wget|phantom|selenium|puppeteer|playwright/i';

function vis_dir(): bool { return is_dir(VIS_DIR) || (is_writable(dirname(VIS_DIR)) && @mkdir(VIS_DIR, 0700)); }
function vis_today(): string { return (new DateTime('now', new DateTimeZone(STATION_TZ)))->format('Y-m-d'); }
function vis_clip($s, int $n): string { $s = trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$s)); return preg_match('/^.{0,' . $n . '}/su', $s, $m) ? trim($m[0]) : ''; }

// Read a JSON file, let $fn change it, write it back, all under one lock (several visitors at once never lose a count).
// $fn returns false to leave the file as it was.
function vis_locked(string $f, callable $fn) {
  $h = @fopen($f, 'c+'); if (!$h) return null;
  flock($h, LOCK_EX);
  $d = json_decode((string)stream_get_contents($h), true); if (!is_array($d)) $d = [];
  $res = $fn($d);
  if ($res !== false) { ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); fflush($h); }
  flock($h, LOCK_UN); fclose($h); @chmod($f, 0600);
  return $res;
}
// Same site? Browsers send Sec-Fetch-Site themselves (a page can't fake it): when present it decides. Otherwise compare Origin with
// the host the visitor used. NOT with Host alone: behind Cloudflare / the NAS's own proxy the server may see an internal name, which made
// every real visit look like another site's (owner's first test, 2026-12-05). $strict (feedback.php): a message with neither header
// (not sent by a browser at all) is refused too; hit.php lets those through (old browsers send no Origin with a beacon).
function vis_same_site(bool $strict = false): bool {
  $site = (string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''); $orig = strtolower((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
  if ($site !== '') return $site === 'same-origin';
  if ($orig === '') return !$strict;
  $hosts = array_filter(array_map(fn($h) => strtolower(trim(explode(',', (string)$h)[0])), [$_SERVER['HTTP_HOST'] ?? '', $_SERVER['HTTP_X_FORWARDED_HOST'] ?? '', $_SERVER['SERVER_NAME'] ?? '']));
  $oh = (string)parse_url($orig, PHP_URL_HOST) . (parse_url($orig, PHP_URL_PORT) ? ':' . parse_url($orig, PHP_URL_PORT) : '');
  return in_array($oh, $hosts, true) || in_array(preg_replace('/:\d+$/', '', $oh), array_map(fn($h) => preg_replace('/:\d+$/', '', $h), $hosts), true);
}
function vis_inc(array &$m, string $k): void { if ($k === '') return; if (!isset($m[$k]) && count($m) >= VIS_MAXKEYS) $k = 'other'; $m[$k] = ($m[$k] ?? 0) + 1; }

// Today's scrambling code; a new day gets a new one and the old one is gone (that is what makes old lists unlinkable)
function vis_salt(string $day): string {
  return (string)vis_locked(VIS_DIR . '/salt.json', function (array &$s) use ($day) {
    if (($s['day'] ?? '') === $day && !empty($s['salt'])) return $s['salt'];
    $s = ['day' => $day, 'salt' => bin2hex(random_bytes(16))]; return $s['salt'];
  });
}
// Days that are over: the scrambled list becomes a number. Very old days are deleted. Runs when a new day's file is started.
function vis_compact(string $today): void {
  $old = (new DateTime($today))->modify('-' . VIS_KEEP . ' days')->format('Y-m-d');
  foreach (glob(VIS_DIR . '/????-??-??.json') ?: [] as $f) {
    $d = basename($f, '.json');
    if ($d < $old) { @unlink($f); continue; }
    if ($d < $today) vis_locked($f, function (array &$x) { if (!isset($x['u'])) return false; $x['uv'] = count($x['u']); unset($x['u']); return true; });
  }
}

// The scheduled task calls this (2026-12-31): once a day is over its scrambled addresses go, also when no visitor comes to start the new day.
function vis_tidy(): void {
  if (!is_dir(VIS_DIR)) return; $t = vis_today(); $mk = VIS_DIR . '/salt.json'; $s = is_file($mk) ? json_decode((string)@file_get_contents($mk), true) : null;
  if (!is_array($s) || ($s['day'] ?? $t) >= $t) return;           // the code is today's (or none): nothing is left over
  vis_compact($t);
  foreach (['feedback-limit.json', 'alerts-limit.json'] as $n) if (is_file(VIS_DIR . "/$n")) vis_locked(VIS_DIR . "/$n", function (array &$x) { $x = []; return true; });
  vis_locked($mk, function (array &$x) use ($t) { if (($x['day'] ?? $t) >= $t) return false; $x = []; return true; });   // the old day's code; the next visitor makes a new one
}

// "Chrome 131 · Android" from the browser's own name (only this short label is kept, never the full text)
function vis_browser(string $ua): string {
  $os = preg_match('/Android/i', $ua) ? 'Android' : (preg_match('/iPhone|iPad|iPod/', $ua) ? 'iOS' : (preg_match('/CrOS/', $ua) ? 'ChromeOS'
      : (preg_match('/Windows/', $ua) ? 'Windows' : (preg_match('/Macintosh|Mac OS X/', $ua) ? 'macOS' : (preg_match('/Linux/', $ua) ? 'Linux' : 'other')))));
  foreach (['/Edg(?:e|A|iOS)?\/(\d+)/' => 'Edge', '/SamsungBrowser\/(\d+)/' => 'Samsung Internet', '/OPR\/(\d+)/' => 'Opera', '/(?:Firefox|FxiOS)\/(\d+)/' => 'Firefox',
            '/(?:CriOS|Chrome)\/(\d+)/' => 'Chrome', '/Version\/(\d+)[\d.]*.*Safari/' => 'Safari'] as $re => $nm)
    if (preg_match($re, $ua, $m)) return "$nm {$m[1]} · $os";
  return "Other · $os";
}

// Troubleshooting (2026-12-05, the owner's first real visit wasn't counted): the last 30 messages and what happened to each, in
// admin_data/visits/recent.json, shown on the Visitors page. Only the outcome, the kind, the browser label and the time: no address.
function vis_note(string $res, string $t = ''): void {
  if (!vis_dir()) return;
  $br = vis_browser((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
  $cc = via_cloudflare() ? (cf_country() ?: '-') : '';   // for troubleshooting the Countries list: '-' = came through Cloudflare but no country header (IP Geolocation off)
  vis_locked(VIS_DIR . '/recent.json', function (array &$R) use ($res, $t, $br, $cc) { $R[] = ['at' => time(), 'r' => $res, 't' => $t, 'br' => $br] + ($cc !== '' ? ['cc' => $cc] : []); $R = array_slice($R, -30); return true; });
}
function vis_recent(): array { return is_file($f = VIS_DIR . '/recent.json') ? array_reverse(json_decode((string)@file_get_contents($f), true) ?: []) : []; }

// One message from the page. $in = {t: 'v' view | 'p' place | 'e' error, …} (see site-early.js siteHit / the error reporter).
// Returns what happened: counted | own | robot | limit | bad | nofolder (also written by vis_note for the Visitors page).
function vis_hit(array $in): string {
  if (!vis_dir()) return 'nofolder';
  $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? ''); if ($ua === '' || preg_match(VIS_BOTS, $ua)) return 'robot';
  $t = (string)($in['t'] ?? ''); if (!in_array($t, ['v', 'p', 'e'], true)) return 'bad';
  $day = vis_today(); $f = VIS_DIR . "/$day.json"; $home = request_is_home();
  if (!is_file($f)) vis_compact($day);
  $hash = $home ? '' : substr(hash_hmac('sha256', client_ip() . '|' . $ua, vis_salt($day)), 0, 16);
  $ok = vis_locked($f, function (array &$d) use ($t, $in, $home, $hash, $ua) {
    $d += ['v' => 1, 'views' => 0, 'own' => 0, 'home' => 0, 'place' => 0, 'u' => []];
    if ($home) { if ($t === 'v') { $d['own']++; return 'own'; } return $t === 'e' ? 'own' : false; }   // own visits: a number only; own errors are still useful
    $n = ($d['u'][$hash] ?? 0) + 1; if ($n > VIS_PER_DAY) return 'limit';
    $d['u'][$hash] = $n;
    if ($t === 'v') {
      $d['views']++; $d[!empty($in['pl']) ? 'place' : 'home']++;
      $l = (string)($in['l'] ?? ''); if (isset(LANG_ALL[$l])) { $d['lang'] ??= []; vis_inc($d['lang'], $l); }
      $u = (string)($in['u'] ?? ''); if (preg_match('/^(C|F) (mph|km\/h|m\/s)$/', $u)) { $d['unit'] ??= []; vis_inc($d['unit'], $u); }
      $th = (string)($in['th'] ?? ''); if ($th === 'dark' || $th === 'light') { $d['theme'] ??= []; vis_inc($d['theme'], $th); }
      $dv = (string)($in['dv'] ?? ''); if (in_array($dv, ['phone', 'tablet', 'computer'], true)) { $d['dev'] ??= []; vis_inc($d['dev'], $dv); }
      $cc = cf_country(); if ($cc !== '') { $d['cc'] ??= []; vis_inc($d['cc'], $cc); }
      $r = strtolower((string)($in['r'] ?? '')); $host = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
      if (preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $r) && strlen($r) <= 100 && $r !== $host) { $d['ref'] ??= []; vis_inc($d['ref'], preg_replace('/^www\./', '', $r)); }
      $d['br'] ??= []; vis_inc($d['br'], preg_replace('/ \d+ · /', ' · ', vis_browser($ua)));   // browser family + system, no version
    }
    if (($t === 'v' || $t === 'p') && ($pl = vis_clip($in['pl'] ?? '', 60)) !== '') { $d['pl'] ??= []; vis_inc($d['pl'], $pl); }
    return 'counted';
  });
  if ($ok === null) return 'nofolder';                                 // the day's file could not be opened
  if ($ok === 'limit') return 'limit';                                 // (vis_locked writes nothing back when the callback returns false only)
  if ($t === 'e' && $ok !== false) vis_error($in, $ua, $home);
  return $ok === false ? 'own' : (string)$ok;
}

// A script error from a visitor's browser: same message + file + line = one entry, counted, with the browsers it happened in
function vis_error(array $in, string $ua, bool $home): void {
  $m = vis_clip($in['m'] ?? '', 300); if ($m === '') return;
  $s = vis_clip($in['s'] ?? '', 120); if (!preg_match('#^[\w./-]*$#', $s)) $s = '';
  $l = max(0, min(999999, (int)($in['ln'] ?? 0))); $c = max(0, min(999999, (int)($in['c'] ?? 0)));
  $v = preg_match('/^[\w.-]{1,20}$/', (string)($in['v'] ?? '')) ? (string)$in['v'] : '';
  $lg = isset(LANG_ALL[(string)($in['l'] ?? '')]) ? (string)$in['l'] : '';
  $k = substr(md5("$m|$s|$l"), 0, 12); $br = vis_browser($ua); $now = time();
  vis_locked(VIS_DIR . '/errors.json', function (array &$E) use ($k, $m, $s, $l, $c, $v, $lg, $br, $now, $home) {
    $e = $E[$k] ?? ['m' => $m, 's' => $s, 'l' => $l, 'c' => $c, 'n' => 0, 'first' => $now, 'br' => [], 'lang' => []];
    $e['n']++; $e['last'] = $now; if ($v !== '') $e['v'] = $v; if ($home) $e['home'] = true;
    if (isset($e['br'][$br]) || count($e['br']) < 8) $e['br'][$br] = ($e['br'][$br] ?? 0) + 1;
    if ($lg !== '' && (isset($e['lang'][$lg]) || count($e['lang']) < 8)) $e['lang'][$lg] = ($e['lang'][$lg] ?? 0) + 1;
    $E[$k] = $e;
    if (count($E) > VIS_ERR_MAX) { uasort($E, fn($a, $b) => $b['last'] <=> $a['last']); $E = array_slice($E, 0, VIS_ERR_MAX, true); }
    return true;
  });
}

// ---- for the admin page ----
// The last $n days (today included), oldest first: date => day totals (missing days = zeros; today's unique count from its list)
function vis_days(int $n): array {
  $out = []; $d = new DateTime(vis_today());
  $d->modify('-' . ($n - 1) . ' days');
  for ($i = 0; $i < $n; $i++, $d->modify('+1 day')) {
    $k = $d->format('Y-m-d'); $x = is_file($f = VIS_DIR . "/$k.json") ? (json_decode((string)@file_get_contents($f), true) ?: []) : [];
    $x += ['views' => 0, 'own' => 0, 'home' => 0, 'place' => 0];
    $x['uv'] = isset($x['u']) ? count($x['u']) : (int)($x['uv'] ?? 0); unset($x['u']);
    $out[$k] = $x;
  }
  return $out;
}
// Totals over those days, lists added up and sorted largest first
function vis_sum(array $days): array {
  $t = ['views' => 0, 'uv' => 0, 'own' => 0, 'home' => 0, 'place' => 0];
  $lists = ['pl', 'cc', 'lang', 'dev', 'unit', 'theme', 'ref', 'br'];
  foreach ($lists as $l) $t[$l] = [];
  foreach ($days as $x) {
    foreach (['views', 'uv', 'own', 'home', 'place'] as $k) $t[$k] += (int)($x[$k] ?? 0);
    foreach ($lists as $l) foreach ((array)($x[$l] ?? []) as $k => $v) $t[$l][$k] = ($t[$l][$k] ?? 0) + (int)$v;
  }
  foreach ($lists as $l) arsort($t[$l]);
  return $t;
}
function vis_first(): string { $f = glob(VIS_DIR . '/????-??-??.json') ?: []; sort($f); return $f ? basename($f[0], '.json') : ''; }
function vis_errors(): array { $E = is_file($f = VIS_DIR . '/errors.json') ? (json_decode((string)@file_get_contents($f), true) ?: []) : []; uasort($E, fn($a, $b) => ($b['last'] ?? 0) <=> ($a['last'] ?? 0)); return $E; }
function vis_errors_clear(): bool { $f = VIS_DIR . '/errors.json'; return !is_file($f) || @unlink($f); }
