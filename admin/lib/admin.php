<?php
/* =============================================================================
   admin/lib/admin.php — shared code for the admin area (step 1, 2026-12-04). Web-blocked by admin/lib/.htaccess.
   Security layers (agreed with the owner, 2026-12-04; built for people who download the project, safe by default):
     0. Exception (2026-12-16): while NO admin account exists, the account page also answers from outside over HTTPS, because on rented web
        space the owner is always outside. Creating the account still needs the one-time code from a file on the server.
     1. Home network only: request_is_home() (lib/clientip.php) refuses anything not from a private address, or that passed through
        Cloudflare or another proxy (admin/.htaccess has an optional second lock). For rented web space
        (2026-12-05) the answer given while making the account from outside (admin_data/access.json), or station_config.php 'admin_from',
        can add addresses or allow anywhere (admin_allowed); then HTTPS is required from outside.
     2. Its own login, always on: password (password_hash) + 6-digit authenticator code (TOTP, RFC 6238), lockout after failed tries,
        session cookie HttpOnly + SameSite=Strict (+ Secure on HTTPS), idle 30 min / at most 12 h, a CSRF token on every form.
        "Remember this browser for 30 days" (2027-01-02, asked for on the forum; not ticked by itself): that browser logs in with the password
        alone. It holds a random cookie, admin_data/trusted.json only the cookie's SHA-256. Anything that asks for a code again still does.
     3. Limited damage: settings are stored as data in admin_data/ (JSON, never PHP or JS), the folder is web-blocked, files are 0600,
        and every admin action is written to a change log.
   First run: the site writes a one-time setup code to admin_data/setup-code-<random>.txt; only someone who can open that file on the server
   (File Station / SSH) can create the admin account. Lost the authenticator? Delete admin_data/account.json on the server and set up again.
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/station.php';
require_once dirname(__DIR__, 2) . '/lib/clientip.php';
require_once dirname(__DIR__, 2) . '/lib/release.php';      // the Updates page, and the version in the admin bar
define('ADMIN_DATA', dirname(__DIR__, 2) . '/admin_data');
define('ADMIN_V', '20270102');                 // version tag on the admin CSS/JS (same idea as the ?v= tags in index.html)
define('ADMIN_IDLE', 1800);                    // log out after 30 min without activity
define('ADMIN_MAX', 12 * 3600);                // and after 12 h in any case
define('ADMIN_FAILS_IP', 5);                   // wrong tries from one address within 15 min before it is locked out for 15 min
define('ADMIN_FAILS_ALL', 20);                 // wrong tries from everyone within 1 h before all logins pause (someone is guessing)

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
// HTTPS? Directly, or as told by a proxy we can trust: one inside the home network (Synology's nginx, a hosting company's front
// server) or Cloudflare (2026-12-05: needed once the admin area may be opened from outside, see admin_allowed)
function admin_https(): bool {
  if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (string)($_SERVER['SERVER_PORT'] ?? '') === '443') return true;
  $r = ip_unwrap((string)($_SERVER['REMOTE_ADDR'] ?? ''));
  if (!ip_in_any($r, PRIVATE_RANGES) && !ip_in_any($r, CLOUDFLARE_RANGES)) return false;
  return strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https'
      || str_contains((string)($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"https"');
}
// Layer 1 (2026-12-05: station_config.php 'admin_from'): the home network always; also the listed addresses, or anywhere.
// Outside the home network the login must travel over HTTPS (checked separately in index.php, so it can say so).
function admin_allowed(): bool {
  if (request_is_home()) return true;
  if (ADMIN_FROM === 'anywhere') return true;
  return is_array(ADMIN_FROM) && ADMIN_FROM && ip_in_any(client_ip(), ADMIN_FROM);
}
function admin_from_txt(): string { return ADMIN_FROM === 'anywhere' ? 'anywhere (password + code)' : (is_array(ADMIN_FROM) && ADMIN_FROM ? 'the home network and ' . implode(', ', ADMIN_FROM) : 'the home network only'); }

// Headers for every admin page: never cached, never shown inside another site's frame, scripts and styles only from this site.
function admin_headers(): void {
  header('Content-Type: text/html; charset=utf-8');
  header('Cache-Control: no-store, max-age=0');
  header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
  header('X-Frame-Options: DENY'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); /* not no-referrer: under it Chromium sends "Origin: null" on form posts, which post_ok() rightly refuses */ header('X-Robots-Tag: noindex, nofollow');
}

// ---- admin_data/ (JSON files; written to a temporary file first, then swapped in, so a failed write never leaves half a file) ----
function ad_ready(): bool { return is_dir(ADMIN_DATA) && is_writable(ADMIN_DATA); }
function ad_path(string $n): string { return ADMIN_DATA . '/' . $n; }
function ad_read(string $n): ?array { $f = ad_path($n); if (!is_file($f)) return null; $j = json_decode((string)@file_get_contents($f), true); return is_array($j) ? $j : null; }
function ad_write(string $n, array $v): bool {
  $f = ad_path($n); $t = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
  if (@file_put_contents($t, json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) return false;
  @chmod($t, 0600); if (@rename($t, $f)) return true; @unlink($t); return false;
}

// ---- change log: one JSON line per action in admin_data/log.jsonl (kept to ~1 MB: the older half moves to log.old.jsonl) ----
function admin_log(string $what): void {
  $f = ad_path('log.jsonl');
  if (is_file($f) && filesize($f) > 1048576) @rename($f, ad_path('log.old.jsonl'));
  @file_put_contents($f, json_encode(['t' => time(), 'ip' => client_ip(), 'what' => $what], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
  @chmod($f, 0600);
}
function admin_log_tail(int $n): array {
  $f = ad_path('log.jsonl'); if (!is_file($f)) return [];
  $lines = array_slice(file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -$n);
  return array_reverse(array_values(array_filter(array_map(fn($l) => json_decode($l, true), $lines), 'is_array')));
}

// ---- session ----
function admin_session(): void {
  $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php')), '/') . '/';
  ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1'); ini_set('session.use_trans_sid', '0');
  session_name('pws_admin');
  session_set_cookie_params(['lifetime' => 0, 'path' => $path, 'secure' => admin_https(), 'httponly' => true, 'samesite' => 'Strict']);
  session_start();
  $now = time();
  if (!empty($_SESSION['auth'])) {
    if ($now - (int)($_SESSION['seen'] ?? 0) > ADMIN_IDLE || $now - (int)($_SESSION['since'] ?? 0) > ADMIN_MAX) {
      $_SESSION = []; session_regenerate_id(true); $_SESSION['msg'] = 'You were logged out because the session timed out. Please log in again.';
    } else $_SESSION['seen'] = $now;
  }
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
// A login belongs to the account it was made with: deleting account.json (the way to reset it) also ends every open session (2026-12-16)
function admin_authed(): bool { return !empty($_SESSION['auth']) && ($a = admin_account()) && ($_SESSION['acc'] ?? null) === ($a['created'] ?? 0); }
function admin_login_now(): void { session_regenerate_id(true); unset($_SESSION['fresh']); $_SESSION['auth'] = true; $_SESSION['acc'] = admin_account()['created'] ?? 0; $_SESSION['since'] = $_SESSION['seen'] = time(); $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf'] ?? '') . '">'; }
// A form counts only with our own token, and (when the browser says where it came from) only from this same site
function post_ok(): bool {
  if (!is_string($_POST['csrf'] ?? null) || !hash_equals((string)($_SESSION['csrf'] ?? ''), $_POST['csrf'])) return false;
  $o = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
  if ($o === '') return true;                 // some browsers / privacy settings send no Origin: the token alone is then enough
  if ($o === 'null') return false;            // a sandboxed or file:// page
  $host = (string)parse_url($o, PHP_URL_HOST); $port = parse_url($o, PHP_URL_PORT);
  return strcasecmp($host . ($port ? ':' . $port : ''), (string)($_SERVER['HTTP_HOST'] ?? '')) === 0;
}
function go(string $to = './'): never { header('Location: ' . $to, true, 303); exit; }
function flash(string $m): void { $_SESSION['msg'] = $m; }
// A refused authenticator code (2026-12-24, owner's report: on a long page the message at the top went unseen): the message plus a mark
// for admin.js, which shows it beside the code box of the form that was sent, focuses that box and puts the form's other entries back.
const OTP_BAD = 'That code didn\'t work, so nothing was changed. Each code works only once and changes every 30 seconds: wait for the next code in your app, then type it.';
const OTP_WAIT = 'Too many wrong tries, so nothing was changed. Please wait a few minutes, then try again.';
function otp_bad(string $to, string $msg = OTP_BAD): never { $_SESSION['otpbad'] = $msg; flash($msg); go($to); }

// ---- account (admin_data/account.json: password hash, authenticator secret, last code step used) ----
function admin_account(): ?array { $a = ad_read('account.json'); return $a && !empty($a['hash']) && !empty($a['totp']) ? $a : null; }

function setup_code_files(): array { return array_values(array_filter(glob(ADMIN_DATA . '/setup-code-*.txt') ?: [], 'is_file')); }
function setup_code_clear(): void { foreach (setup_code_files() as $f) @unlink($f); @unlink(ad_path('setup-code.txt')); }
// What the site is called in the admin bar and the authenticator app: the station, or the address while no place is set (not the download's example town)
function admin_site(): string { if (!STATION_UNSET) return STATION_NAME; $h = preg_replace('/[^A-Za-z0-9.-]/', '', explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]); return $h !== '' ? substr($h, 0, 40) : 'New site'; }

// One-time setup code, written to admin_data/setup-code-<random>.txt the first time it is needed; deleted once the account exists.
function setup_code(): string {
  $f = setup_code_files()[0] ?? '';
  if ($f !== '' && preg_match('/CODE:\s*([0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4})/', (string)@file_get_contents($f), $m)) return $m[1];
  setup_code_clear(); $f = ad_path('setup-code-' . bin2hex(random_bytes(8)) . '.txt');   // unguessable name: a server that ignores .htaccess would otherwise hand the code to anyone who asks
  $c = implode('-', str_split(strtoupper(bin2hex(random_bytes(6))), 4));
  @file_put_contents($f, "One-time setup code for the weather site's admin area.\nType it on the admin setup page. It is deleted automatically once the admin account exists.\n\nCODE: $c\n", LOCK_EX);
  @chmod($f, 0644);                                     // readable in File Station (owner, 2026-12-04: 0600 could not be opened); still web-blocked by admin_data/.htaccess
  return $c;
}
function setup_code_ok(string $typed): bool { $n = fn($s) => strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $s)); return hash_equals($n(setup_code()), $n($typed)); }

// ---- password rules (NIST SP 800-63B rev. 4, for a password that is always used WITH a second factor): at least ADMIN_PW_MIN (8+)
// characters, no composition rules (no "must contain a symbol"), but refuse values that are common, predictable or built from the
// site's own words. Returns '' when fine, else the message to show. Used at setup (and by any later password change).
function pw_problem(string $pw): string {
  $len = (int)preg_match_all('/./su', $pw);                  // characters, not bytes (also without mbstring)
  if ($len < ADMIN_PW_MIN) return 'Please choose a password of at least ' . ADMIN_PW_MIN . ' characters.';
  $lo = function_exists('mb_strtolower') ? mb_strtolower($pw, 'UTF-8') : strtolower($pw);
  static $list = null;
  if ($list === null) { $list = []; foreach (@file(__DIR__ . '/common-passwords.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $w) if ($w[0] !== '#') $list[$w] = true; }
  $base = rtrim($lo, "0123456789!@#\$%^&*()-_=+.,?~ ");   // "sunshine2026!" → "sunshine"
  if (isset($list[$lo]) || isset($list[$base])) return 'That password is too common: it is on lists that attackers try first. Please choose another.';
  $ch = preg_split('//u', $lo, -1, PREG_SPLIT_NO_EMPTY);
  $ord = function_exists('mb_ord') ? fn($c) => mb_ord($c, 'UTF-8') : function ($c) {     // without mbstring: decode the UTF-8 bytes by hand
    $b = array_values(unpack('C*', $c)); $n = count($b);
    return $n === 1 ? $b[0] : ($n === 2 ? (($b[0] & 31) << 6) | ($b[1] & 63) : ($n === 3 ? (($b[0] & 15) << 12) | (($b[1] & 63) << 6) | ($b[2] & 63)
      : (($b[0] & 7) << 18) | (($b[1] & 63) << 12) | (($b[2] & 63) << 6) | ($b[3] & 63)));
  };
  $steps = []; for ($i = 1; $i < count($ch); $i++) $steps[$ord($ch[$i]) - $ord($ch[$i - 1])] = true;
  if (count(array_unique($ch)) <= 2 || (count($steps) === 1 && (isset($steps[1]) || isset($steps[-1]) || isset($steps[0]))))
    return 'That password is too easy to guess (repeated or in-a-row characters). Please choose another.';
  $words = array_filter(['weather', 'admin', 'password', 'cumulus', 'station', function_exists('mb_strtolower') ? mb_strtolower(STATION_NAME, 'UTF-8') : strtolower(STATION_NAME)], fn($w) => $w !== '');
  if (!preg_match('/\p{L}/u', str_replace($words, '', $lo)))
    return 'Please don\'t build the password only from the station name or words like "weather" and "admin": they are the first guesses.';
  return '';
}

// ---- lockout (admin_data/attempts.json: times of failed tries per scrambled address, kept 1 h) ----
function lock_key(): string { return substr(hash('sha256', 'pwsadmin|' . client_ip()), 0, 24); }
function lock_read(): array {
  $a = ad_read('attempts.json') ?? []; $cut = time() - 3600;
  foreach ($a as $k => $ts) { $a[$k] = array_values(array_filter((array)$ts, fn($t) => $t > $cut)); if (!$a[$k]) unset($a[$k]); }
  return $a;
}
// Seconds until logins are allowed again (0 = allowed)
function lock_wait(): int {
  $a = lock_read(); $now = time(); $mine = array_values(array_filter($a[lock_key()] ?? [], fn($t) => $t > $now - 900));
  $all = array_merge(...array_values($a ?: [[]]));
  $w = count($mine) >= ADMIN_FAILS_IP ? min($mine) + 900 - $now : 0;
  if (count($all) >= ADMIN_FAILS_ALL) { sort($all); $w = max($w, $all[count($all) - ADMIN_FAILS_ALL] + 3600 - $now); }
  return max(0, $w);
}
function lock_fail(): void { $a = lock_read(); $a[lock_key()][] = time(); ad_write('attempts.json', $a); }
function lock_clear(): void { $a = lock_read(); unset($a[lock_key()]); ad_write('attempts.json', $a); }

// ---- remembered browsers (admin_data/trusted.json: {sha256 of the cookie: {at, until, acc = the account it belongs to, br browser}}) ----
const TRUST_DAYS = 30; const TRUST_MAX = 10;
function trust_list(): array { $c = admin_account()['created'] ?? 0; return array_filter(ad_read('trusted.json') ?? [], fn($x) => is_array($x) && ($x['until'] ?? 0) > time() && ($x['acc'] ?? null) === $c); }
function trust_cookie(string $v, int $until): void {
  setcookie('pws_trust', $v, ['expires' => $until, 'path' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php')), '/') . '/', 'secure' => admin_https(), 'httponly' => true, 'samesite' => 'Strict']);
}
function trust_id(): string { $v = $_COOKIE['pws_trust'] ?? ''; return is_string($v) && preg_match('/^[0-9a-f]{64}$/', $v) ? hash('sha256', $v) : ''; }
function trust_now(): ?array { $i = trust_id(); return $i !== '' ? (trust_list()[$i] ?? null) : null; }        // this browser's entry, or null
function trust_add(): bool {                                                 // only after a right password AND a right code; the 30 days are never extended by themselves
  require_once dirname(__DIR__, 2) . '/lib/visits.php'; $v = bin2hex(random_bytes(32)); $L = trust_list(); unset($L[trust_id()]);
  $L[hash('sha256', $v)] = ['at' => time(), 'until' => $u = time() + TRUST_DAYS * 86400, 'acc' => admin_account()['created'] ?? 0, 'br' => vis_browser((string)($_SERVER['HTTP_USER_AGENT'] ?? ''))];
  if (!ad_write('trusted.json', array_slice($L, -TRUST_MAX, null, true))) return false; trust_cookie($v, $u); return true;
}
function trust_forget(bool $all = false): void { $L = trust_list(); unset($L[trust_id()]); ad_write('trusted.json', $all ? [] : $L); trust_cookie('', 1); }

// ---- authenticator codes (TOTP, RFC 6238: HMAC-SHA1, 30-second steps, 6 digits; what Google Authenticator, 1Password etc. use) ----
function b32_encode(string $bin): string {
  $al = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
  $o = ''; foreach (str_split($bits, 5) as $chunk) $o .= $al[bindec(str_pad($chunk, 5, '0'))]; return $o;
}
function b32_decode(string $s): string {
  $al = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = '';
  foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s))) as $c) $bits .= str_pad(decbin(strpos($al, $c)), 5, '0', STR_PAD_LEFT);
  $o = ''; foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $o .= chr(bindec($b)); return $o;
}
function totp_at(string $secretB32, int $step): string {
  $hm = hash_hmac('sha1', pack('J', $step), b32_decode($secretB32), true); $o = ord($hm[19]) & 0xf;
  $n = ((ord($hm[$o]) & 0x7f) << 24 | ord($hm[$o + 1]) << 16 | ord($hm[$o + 2]) << 8 | ord($hm[$o + 3])) % 1000000;
  return str_pad((string)$n, 6, '0', STR_PAD_LEFT);
}
// Accepts the current code or the one before/after (phone clocks drift); a code already used can't be used again ($last = its step)
function totp_check(string $secretB32, string $code, int &$last): bool {
  $code = preg_replace('/\D/', '', $code); if (strlen($code) !== 6) return false;
  $now = intdiv(time(), 30);
  for ($s = $now - 1; $s <= $now + 1; $s++) if ($s > $last && hash_equals(totp_at($secretB32, $s), $code)) { $last = $s; return true; }
  return false;
}
function totp_uri(string $secretB32): string {    // kept short so the QR code stays small and easy to scan: issuer "Weather admin", account = station name
  $iss = 'Weather admin'; $acc = rawurlencode(admin_site());
  return 'otpauth://totp/' . rawurlencode($iss) . ':' . $acc . '?secret=' . $secretB32 . '&issuer=' . rawurlencode($iss);   // 6 digits / 30 s are the defaults
}

// ---- times in the station's own zone ----
function st_time(int $ts, string $fmt = 'j M Y, H:i'): string { return (new DateTime('@' . $ts))->setTimezone(new DateTimeZone(STATION_TZ))->format($fmt); }
function ago_txt(int $ts): string {
  $s = max(0, time() - $ts);
  return $s < 90 ? ($s < 60 ? 'just now' : '1 min ago') : ($s < 5400 ? round($s / 60) . ' min ago' : ($s < 172800 ? round($s / 3600) . ' h ago' : round($s / 86400) . ' days ago'));
}

// ---- page frame: admin bar (indigo accent and the word "Admin" so it never looks like the public site), then the content ----
// admin pages: key => [label, address]; $GLOBALS['ADMIN_CUR'] marks the open one. Shown in a sidebar in three groups (owner's choice 2026-12-14:
// eleven tabs in one row ran off the screen); phones/tablets get the same list behind a "Menu" button (admin.js; without script it is simply shown)
const ADMIN_PAGES = ['status' => ['Status', './'], 'visits' => ['Visitors', './?p=visits'], 'feedback' => ['Feedback', './?p=feedback'], 'fccheck' => ['Forecast check', './?p=fccheck'], 'station' => ['Station', './?p=station'], 'link' => ['Station link', './?p=link'], 'move' => ['Move from CumulusMX', './?p=move'], 'uploads' => ['Uploads', './?p=uploads'], 'layout' => ['Layout', './?p=layout'], 'look' => ['Look', './?p=look'], 'notice' => ['Notice', './?p=notice'], 'lang' => ['Languages', './?p=lang'], 'seo' => ['Search', './?p=seo'], 'discord' => ['Discord', './?p=discord'], 'alerts' => ['Phone alerts', './?p=alerts'], 'privacy' => ['Privacy', './?p=privacy'], 'task' => ['Scheduled task', './?p=task'], 'db' => ['Database', './?p=db'], 'keys' => ['Keys', './?p=keys'], 'backup' => ['Backup', './?p=backup'], 'update' => ['Updates', './?p=update']];
const ADMIN_GROUPS = ['Monitor' => ['status', 'visits', 'feedback', 'fccheck'], 'Site' => ['station', 'link', 'move', 'uploads', 'layout', 'look', 'notice', 'lang', 'seo', 'discord', 'alerts', 'privacy'], 'System' => ['task', 'db', 'keys', 'backup', 'update']];
// the sidebar: group name, then its pages; Feedback shows how many messages are new, Updates a dot when the saved GitHub answer
// (admin_data/rel-latest.json, read only: no request from here) names a newer version than the installed one
function admin_nav(): string {
  $cur = $GLOBALS['ADMIN_CUR'] ?? ''; $o = ''; $gi = 0;
  $upd = false; try { $lat = rel_jr(REL_DATA . '/rel-latest.json'); $upd = !empty($lat['v']) && rel_newer(rel_installed(), $lat); } catch (Throwable $e) {}
  foreach (ADMIN_GROUPS as $g => $keys) {
    $id = 'ang' . (++$gi); $o .= '<div class="angrp"><p class="angh" id="' . $id . '">' . h($g) . '</p><ul aria-labelledby="' . $id . '">';
    foreach ($keys as $k) { $v = ADMIN_PAGES[$k]; if (in_array($k, ['move', 'uploads'], true) && defined('STATION_LIVE') && !STATION_LIVE) continue;   // nothing to move away from, or to send, without a station
      $o .= '<li><a href="' . $v[1] . '"' . ($cur === $k ? ' aria-current="page"' : '') . '><span>' . h($v[0]) . '</span>'
        . ($k === 'feedback' && ($fn = admin_fb_unread()) ? '<span class="atabn">' . $fn . '<span class="asr"> new</span></span>' : '')
        . ($k === 'fccheck' && admin_fc_advice()['show'] ? '<span class="anupd anrec" aria-hidden="true"></span><span class="asr"> (a closer forecast is recommended)</span>' : '')
        . ($k === 'backup' && admin_bk_due() ? '<span class="anupd anrec" aria-hidden="true"></span><span class="asr"> (backup has not been done)</span>' : '')
        . ($k === 'update' && $upd ? '<span class="anupd" aria-hidden="true"></span><span class="asr"> (a new version is available)</span>' : '') . '</a></li>'; }
    $o .= '</ul></div>';
  }
  $cl = isset(ADMIN_PAGES[$cur]) ? ADMIN_PAGES[$cur][0] : 'Pages';
  return '<nav class="aside" id="aside" aria-label="Admin pages"><button type="button" class="amtog" id="amtog" aria-expanded="false" aria-controls="anavl">'
    . '<span class="amtl">Menu</span><b>' . h($cl) . '</b><span class="amchev" aria-hidden="true"></span></button><div class="anavl" id="anavl">' . $o . '</div></nav>';
}
// New visitor messages, shown as a number on the Feedback tab (lib/feedback.php; 0 when the file can't be read)
function admin_fb_unread(): int { try { require_once dirname(__DIR__, 2) . '/lib/feedback.php'; return fb_unread(); } catch (Throwable $e) { return 0; } }
// Is another forecast source clearly closer than the one on the page? (lib/fclog.php fc_advice(), 2026-12-18): a dot in the menu and a notice
// on the Status and Forecast check pages, with Switch and Not now. Never switches by itself.
function admin_fc_advice(): array { try { require_once dirname(__DIR__, 2) . '/lib/fclog.php'; return fc_advice(); } catch (Throwable $e) { return ['show' => false]; } }
function admin_bk_due(): bool { try { require_once dirname(__DIR__, 2) . '/lib/dbcopy.php'; return (bool)dbk_due(); } catch (Throwable $e) { return false; } }
function admin_fc_notice(bool $F = false): string {
  $a = admin_fc_advice(); if (!$a['show']) return '';
  $n = FCS_NAMES[$a['lead']]; $c = FCS_NAMES[$a['cur']]; $deg = fn($x) => number_format($F ? $x * 1.8 : $x, 1) . '°' . ($F ? 'F' : 'C'); $pc = fn($x) => round($x * 100) . ' %';
  return '<div class="acall fcrec" role="note"><span class="acic" aria-hidden="true">i</span><div><b>Recommended: switch the forecast to ' . h($n) . '</b>'
    . '<p>Over the last ' . FC_ADV_DAYS . ' days compared, ' . h($n) . '\'s highs and lows were off by ' . $deg($a['l']['t']) . ' on average, against ' . $deg($a['c']['t']) . ' for ' . h($c) . ', which your page shows now (forecasts made 1 to 3 days ahead).'
    . ($a['c']['r'] !== null ? ' Rain or no rain: ' . $pc($a['l']['r']) . ' right, against ' . $pc($a['c']['r']) . '.' : '') . '</p>'
    . ($a['cut'] ? '<p>At least half of the difference is how the day is cut: Xweather\'s forecast days run from 7 am to 7 am, so the low on a tile is usually the next morning\'s.</p>' : '')
    . '<form method="post" action="./?p=fccheck" class="fcrecb">' . csrf_field() . '<input type="hidden" name="src" value="' . h($a['lead']) . '"><button class="abtn aprimary" type="submit" name="do" value="src">Switch to ' . h($n) . '</button>'
    . '<button class="abtn" type="submit" name="do" value="later">Not now</button><span class="ahint">Not now hides this for ' . FCS_QUIET_DAYS . ' days.</span></form></div></div>';
}
// Tab icon: the site's seasonal icon with a wrench badge (owner's request 2026-12-05). Same rule as modern-assets/js/season-icon.js,
// worked out here for the station (no inline scripts allowed by the admin's security policy): month in the station's zone, flipped south of the equator
function admin_icon(): string {
  try { $m = (int)(new DateTime('now', new DateTimeZone(STATION_TZ)))->format('n') - 1; } catch (Throwable $e) { $m = (int)gmdate('n') - 1; }
  if (STATION_LAT < 0) $m = ($m + 6) % 12;
  return 'assets/favicon-' . ['winter', 'winter', 'spring', 'spring', 'spring', 'summer', 'summer', 'summer', 'autumn', 'autumn', 'autumn', 'winter'][$m] . '.svg';
}
function page(string $title, string $body, int $code = 200): never {
  http_response_code($code);
  $wiz = $GLOBALS['ADMIN_WIZ'] ?? '';                                      // the setup guide: its row of steps instead of the sidebar
  $authed = admin_authed(); $side = $authed && $wiz === ''; $msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']); $ob = (string)($_SESSION['otpbad'] ?? ''); unset($_SESSION['otpbad']);
  echo '<!DOCTYPE html><html lang="en" class="light"' . ($ob !== '' ? ' data-otpbad="' . h($ob) . '"' : '') . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<meta name="robots" content="noindex, nofollow"><title>Admin – ' . h($title) . ' · ' . h(admin_site()) . '</title>'
    . '<link rel="icon" href="' . admin_icon() . '?v=' . ADMIN_V . '" type="image/svg+xml">'
    . '<link rel="stylesheet" href="../modern-assets/css/fonts.css?v=' . ADMIN_V . '"><link rel="stylesheet" href="assets/admin.css?v=' . ADMIN_V . '">'
    . '<script src="assets/admin.js?v=' . ADMIN_V . '"></script></head><body>'
    . '<header class="abar"><div class="awrap abarin' . ($side ? ' awide' : '') . '"><span class="abadge">Admin</span><b class="aname">' . h(admin_site()) . '</b>' . (($rv = rel_installed()) ? '<span class="aver">v' . h($rv['v']) . '</span>' : '') . '<nav class="anav">'
    . '<a class="abtn" href="../">View site</a><button type="button" class="abtn" id="themebtn" aria-pressed="false">Dark theme</button>'
    . ($authed ? '<form method="post" action="./?p=logout" class="ainline">' . csrf_field() . '<button class="abtn" type="submit">Log out</button></form>' : '')
    . '</nav></div>'
    . '</header>' . ($side ? '<div class="ashell">' . admin_nav() . '<main class="amain" id="main">' : '<main class="awrap' . ($wiz !== '' ? ' awiz' : '') . '" id="main">' . $wiz)
    . ($msg !== '' ? '<p class="amsg" role="status">' . h($msg) . '</p>' : '')
    . '<h1>' . h($title) . '</h1>' . $body . '</main>' . ($side ? '</div>' : '') . '</body></html>';
  exit;
}
