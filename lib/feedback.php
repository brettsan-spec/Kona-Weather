<?php
/* =============================================================================
   lib/feedback.php — visitor feedback (owner's choice 2026-12-13: messages stay in the admin area, nothing is e-mailed or sent to
   an outside service). Written by feedback.php (the page's "Send feedback" form, widgets/feedback.js), read and deleted on the admin
   area's Feedback page (admin/index.php ?p=feedback). Web-blocked by lib/.htaccess.
   File admin_data/feedback.json (web-blocked, 0600): {seen: time the owner last opened the page, items: [{id, at, k, m, e, l, pl, br, v,
   dv, th, u, home, cc}]}, newest last, at most FB_MAX (oldest dropped). Kinds k: bug | idea | lang | other.
   Limits against floods: FB_PER_DAY messages per visitor per day (scrambled address + browser with the visits salt, as lib/visits.php),
   FB_ALL_DAY from everyone in a day; robots (VIS_BOTS), a filled-in hidden "website" box, or a form sent within 3 s are dropped silently.
   ============================================================================= */
require_once __DIR__ . '/visits.php';
const FB_MAX = 500;          // messages kept (the owner deletes them after reading; the oldest go first)
const FB_KEEP = 365;         // days a message is kept (2026-12-31; the privacy page promises at most 12 months): fb_tidy()
const FB_LEN = 1000;         // characters per message
const FB_PER_DAY = 5;        // messages one visitor may send in a day
const FB_ALL_DAY = 100;      // messages from everyone in a day (a flood can't fill the disk or bury real messages)
const FB_KINDS = ['bug' => 'Something is wrong', 'idea' => 'An idea', 'lang' => 'A translation could be better', 'other' => 'Something else'];
function fb_file(): string { return dirname(__DIR__) . '/admin_data/feedback.json'; }
function fb_read(): array { $d = is_file(fb_file()) ? json_decode((string)@file_get_contents(fb_file()), true) : null; return is_array($d) ? $d + ['seen' => 0, 'items' => []] : ['seen' => 0, 'items' => []]; }
function fb_unread(): int { $d = fb_read(); return count(array_filter($d['items'], fn($i) => ($i['at'] ?? 0) > $d['seen'])); }
function fb_on(): bool {                                     // the admin's Layout page can switch the form off (SITE_EXTRAS 'feedback')
  $s = is_file($f = dirname(__DIR__) . '/admin_data/site.json') ? json_decode((string)@file_get_contents($f), true) : null;
  return !in_array('feedback', (array)($s['cards']['off'] ?? []), true);
}

// Remove messages older than FB_KEEP days. Called by the scheduled task (tools/every_minute.php) and when the Feedback page is opened.
function fb_tidy(): int {
  $cut = time() - FB_KEEP * 86400; if (!array_filter(fb_read()['items'], fn($i) => ($i['at'] ?? 0) < $cut)) return 0;
  return (int)vis_locked(fb_file(), function (array &$d) use ($cut) { $n = count($d['items'] ?? []); $d['items'] = array_values(array_filter($d['items'] ?? [], fn($i) => ($i['at'] ?? 0) >= $cut)); return $n - count($d['items']); });
}

// One message from the page. Returns ok | robot | off | bad | short | email | limit | busy | nofolder (the page shows a sentence for each).
function fb_add(array $in): string {
  if (!fb_on()) return 'off';
  if (!vis_dir()) return 'nofolder';
  $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? ''); if ($ua === '' || preg_match(VIS_BOTS, $ua)) return 'robot';
  if (trim((string)($in['w'] ?? '')) !== '' || (int)($in['ms'] ?? 0) < 3000) return 'robot';   // hidden box filled, or typed faster than a person can
  $k = (string)($in['k'] ?? ''); if (!isset(FB_KINDS[$k])) return 'bad';
  // keep line breaks, drop other control characters; count characters, not bytes
  $m = trim((string)preg_replace(['/\r\n?/', '/[\x00-\x09\x0B-\x1F\x7F]+/u'], ["\n", ' '], (string)($in['m'] ?? '')));
  if (!preg_match('//u', $m)) return 'bad';
  if (preg_match_all('/./su', $m) < 5) return 'short';
  $m = preg_match('/^.{0,' . FB_LEN . '}/su', $m, $mm) ? $mm[0] : '';
  $e = vis_clip($in['e'] ?? '', 200); if ($e !== '' && !filter_var($e, FILTER_VALIDATE_EMAIL)) return 'email';
  $day = vis_today(); $home = request_is_home();
  $hash = substr(hash_hmac('sha256', client_ip() . '|' . $ua, vis_salt($day)), 0, 16);
  $lim = vis_locked(VIS_DIR . '/feedback-limit.json', function (array &$L) use ($day, $hash, $home) {   // per day: counts only, reset each day
    if (($L['day'] ?? '') !== $day) $L = ['day' => $day, 'all' => 0, 'u' => []];
    if ($L['all'] >= FB_ALL_DAY) return 'busy';
    if (!$home && ($L['u'][$hash] ?? 0) >= FB_PER_DAY) return 'limit';   // the owner testing at home is never limited
    $L['all']++; if (!$home) $L['u'][$hash] = ($L['u'][$hash] ?? 0) + 1; return 'ok';
  });
  if ($lim !== 'ok') return $lim ?? 'nofolder';
  $it = ['id' => bin2hex(random_bytes(6)), 'at' => time(), 'k' => $k, 'm' => $m, 'e' => $e,
    'l' => lang_code_ok($in['l'] ?? '') ? $in['l'] : '', 'pl' => vis_clip($in['pl'] ?? '', 80), 'br' => vis_browser($ua),
    'v' => vis_clip($in['v'] ?? '', 20), 'dv' => in_array($in['dv'] ?? '', ['phone', 'tablet', 'computer'], true) ? $in['dv'] : '',
    'th' => in_array($in['th'] ?? '', ['light', 'dark'], true) ? $in['th'] : '', 'u' => vis_clip($in['u'] ?? '', 12), 'home' => $home, 'cc' => cf_country()];
  $ok = vis_locked(fb_file(), function (array &$d) use ($it) { $d += ['seen' => 0, 'items' => []]; $d['items'][] = $it; $d['items'] = array_slice($d['items'], -FB_MAX); return true; });
  return $ok ? 'ok' : 'nofolder';
}
// Admin page: mark everything as read / delete one or all (under the same lock as fb_add, so a message arriving meanwhile is kept)
function fb_seen(): void { vis_locked(fb_file(), function (array &$d) { $d += ['seen' => 0, 'items' => []]; $d['seen'] = time(); return true; }); }
function fb_delete(string $id): bool { return (bool)vis_locked(fb_file(), function (array &$d) use ($id) { $d += ['seen' => 0, 'items' => []]; $n = count($d['items']);
  $d['items'] = array_values(array_filter($d['items'], fn($i) => $id === '*' || ($i['id'] ?? '') !== $id)); return count($d['items']) < $n ? true : false; }); }
