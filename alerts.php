<?php
/* =============================================================================
   alerts.php — a visitor's phone or computer signs up for alerts from the station (widgets/alerts.js and sw.js; release 1.6, 2026-12-31).
   POST only, at most 8 KB of JSON {a: action, …}, only from this site's own pages (vis_same_site, strict). Actions:
     info                                        what this site can send: {ok, warn: jma|nws|ma|xw|'', lt: bool, slow: bool}
     save  sub {endpoint, keys {p256dh, auth}}, opt {w, adv, lt, fr, q, qf, qt, l, u}, old = the device's former address (or '')
     off   e = the address                       test  e = the address
     got   e = the address, n = the alert's number: sw.js has shown it (2027-01-02)
   Answers {"ok":true} or {"ok":false,"err":"off|bad|full|limit|unknown|wait|gone|fail|nofolder"}. Everything is checked and kept by
   lib/alerts.php; the only outside addresses ever called are the browser makers' push services (AL_HOST_RE).
   ============================================================================= */
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex'); header('X-Content-Type-Options: nosniff'); header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit('{"ok":false,"err":"bad"}'); }
$out = ['ok' => false, 'err' => 'nofolder'];
try {
  require_once __DIR__ . '/lib/visits.php'; require_once __DIR__ . '/lib/alerts.php';
  $in = json_decode((string)file_get_contents('php://input', false, null, 0, 8192), true); $a = is_array($in) && is_string($in['a'] ?? null) ? $in['a'] : ''; $e = is_string($in['e'] ?? null) ? $in['e'] : '';
  $err = function () use ($a, $in, $e, &$out): string {
    if (!vis_same_site(true) || !in_array($a, ['info', 'save', 'off', 'test', 'got'], true)) return 'bad';
    if ($a === 'off') { if ($e !== '') al_off($e); return 'ok'; }    // always possible, also after the owner switched alerts off
    if (!al_site_on() || !al_keys()) return 'off';
    if ($a === 'info') { require_once __DIR__ . '/lib/health.php'; $out = ['warn' => dc_warn_src(), 'lt' => dc_lt_avail(), 'slow' => task_slow()]; return 'ok'; }
    // at most 40 of these an hour from one address (scrambled with the day's code, like the visitor counts); the home network isn't limited
    if (!request_is_home() && vis_dir()) { $k = substr(hash_hmac('sha256', client_ip(), vis_salt(vis_today())), 0, 16); $hr = gmdate('YmdH');
      $n = vis_locked(VIS_DIR . '/alerts-limit.json', function (array &$L) use ($k, $hr) { if (($L['h'] ?? '') !== $hr) $L = ['h' => $hr, 'u' => []]; return $L['u'][$k] = ($L['u'][$k] ?? 0) + 1; }); if ($n > 40) return 'limit'; }
    if ($a === 'got') return al_got($e, is_string($in['n'] ?? null) ? $in['n'] : '') ? 'ok' : 'unknown';
    if ($a === 'test') return al_test($e);
    return al_save((array)($in['sub'] ?? []), (array)($in['opt'] ?? []), is_string($in['old'] ?? null) ? $in['old'] : '');
  };
  $r = $err(); $out = $r === 'ok' ? ['ok' => true] + array_diff_key($out, ['ok' => 1, 'err' => 1]) : ['ok' => false, 'err' => $r];
} catch (Throwable $x) { $out = ['ok' => false, 'err' => 'nofolder']; }
echo json_encode($out);
