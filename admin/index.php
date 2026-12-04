<?php
/* =============================================================================
   admin/index.php — the admin area's only page address (admin step 1, 2026-12-04). See admin/lib/admin.php for the security layers.
     (no account yet)  first-time setup: one-time code from admin_data/setup-code.txt + new password → authenticator app → done
     (logged out)      login: password + 6-digit authenticator code
     (logged in)       status page (read-only); ?p=layout cards on/off and order (step 2); POST ?p=logout logs out
   ============================================================================= */
require __DIR__ . '/lib/admin.php';
admin_headers();

// Layer 1: home network only. Kept short on purpose: no details for a stranger.
if (!request_is_home()) {
  // what the check saw, so the owner can tell why (File Station: admin_data/denied.log, last 30; web-blocked). Addresses only.
  if (ad_ready()) { $s = ['t' => date('c'), 'remote' => (string)($_SERVER['REMOTE_ADDR'] ?? '')];
    foreach (['HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_FORWARDED', 'HTTP_CF_CONNECTING_IP', 'HTTP_CF_RAY', 'HTTP_TRUE_CLIENT_IP', 'HTTP_X_CLIENT_IP', 'HTTP_X_CLUSTER_CLIENT_IP'] as $k)
      if (!empty($_SERVER[$k])) $s[strtolower(substr($k, 5))] = substr(preg_replace('/[^\w.:,;=\[\] "-]/', '?', (string)$_SERVER[$k]), 0, 200);
    $f = ad_path('denied.log'); $old = is_file($f) ? array_slice(file($f, FILE_IGNORE_NEW_LINES) ?: [], -29) : [];
    @file_put_contents($f, implode("\n", array_merge($old, [json_encode($s, JSON_UNESCAPED_SLASHES)])) . "\n", LOCK_EX); @chmod($f, 0644); }   // 0644: the owner opens it in File Station; web-blocked
  $base = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php', 2)), '/'); $base = $base === '' ? '' : '/' . $base;
  page('Not available here', '<p>The admin area only opens from the home network the weather station is on.</p>'
    . '<p class="amuted">Owner: open it with the server\'s home-network address, for example <code>http://192.168.1.20' . h($base) . '/admin/</code>, not the public web address (which goes through the internet, and through Cloudflare if you use it).</p>', 403);
}
if (!ad_ready()) page('One more step', '<p>The folder <code>admin_data/</code> is missing, or the web server is not allowed to write to it.</p>'
  . '<p>Create the folder next to <code>index.html</code> (File Station) and give the web server (user <b>http</b>) read/write permission, then reload this page.</p>', 500);

admin_session();
$p = (string)($_GET['p'] ?? '');
$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($post && !post_ok()) { flash('That form had expired, so nothing was changed. Please try again.'); go('./'); }
$acc = admin_account();

// ---------------- first-time setup ----------------
if (!$acc) {
  setup_code();                                          // make sure the code file exists before anyone is asked for it
  $wait = lock_wait();
  if ($post && $p === 'restart') { unset($_SESSION['pending']); go('./'); }
  if ($post && $p === 'setup1') {
    $pw = (string)($_POST['pw'] ?? ''); $pw2 = (string)($_POST['pw2'] ?? '');
    if ($wait) { flash('Too many wrong tries. Please wait ' . ceil($wait / 60) . ' min.'); go('./'); }
    if (!setup_code_ok((string)($_POST['code'] ?? ''))) { lock_fail(); admin_log('Setup: wrong setup code'); flash('That setup code is not right. Check admin_data/setup-code.txt.'); go('./'); }
    if (($why = pw_problem($pw)) !== '') { flash($why); go('./'); }   // length, common-password list, predictable patterns
    if ($pw !== $pw2) { flash('The two passwords are not the same.'); go('./'); }
    $_SESSION['pending'] = ['hash' => password_hash($pw, PASSWORD_DEFAULT), 'totp' => b32_encode(random_bytes(20))];
    go('./');
  }
  if ($post && $p === 'setup2' && !empty($_SESSION['pending'])) {
    $pend = $_SESSION['pending']; $last = 0;
    if (!totp_check($pend['totp'], (string)($_POST['otp'] ?? ''), $last)) { flash('That code did not match. Check that the phone\'s clock is right, and type the newest code.'); go('./'); }
    if (!ad_write('account.json', ['hash' => $pend['hash'], 'totp' => $pend['totp'], 'last' => $last, 'created' => time()])) { flash('Could not save the account: is admin_data/ writable?'); go('./'); }
    @unlink(ad_path('setup-code.txt')); unset($_SESSION['pending']); lock_clear();
    admin_login_now(); admin_log('Admin account created'); flash('All set. Your admin account is ready.'); go('./');
  }
  if (!empty($_SESSION['pending'])) {
    $sec = $_SESSION['pending']['totp'];
    require __DIR__ . '/lib/qr.php';
    $qr = qr_svg(totp_uri($sec), 'QR code for your authenticator app');   // made here on the server: the key never goes to an online QR service
    $manual = '<dl class="akv"><dt>Account</dt><dd>Weather admin: ' . h(STATION_NAME) . '</dd>'
      . '<dt>Key</dt><dd><code class="akey" id="otpkey">' . h(trim(chunk_split($sec, 4, ' '))) . '</code> <button type="button" class="abtn" data-copy="otpkey">Copy</button></dd><dt>Type</dt><dd>Time-based</dd></dl>';
    page('Set up your authenticator', '<ol class="asteps"><li>Open an authenticator app on your phone (Google Authenticator, Microsoft Authenticator, 1Password, Authy…).</li>'
      . ($qr !== '' ? '<li>Add an account and choose <b>Scan a QR code</b>, then point the phone at this:<div class="aqrbox">' . $qr . '</div>'
          . '<details class="adet"><summary>Can&#39;t scan it? Type the key instead</summary><p class="amuted">Choose "Enter a setup key" (or "enter code manually") and use:</p>' . $manual . '</details></li>'
        : '<li>Add an account by <b>entering a setup key</b> (sometimes called "enter code manually"), using:' . $manual . '</li>')
      . '<li>Type the 6-digit code the app now shows:</li></ol>'
      . '<form method="post" action="./?p=setup2" class="aform">' . csrf_field()
      . '<label>Code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus></label>'
      . '<button class="abtn aprimary" type="submit">Finish setup</button></form>'
      . '<form method="post" action="./?p=restart" class="aform">' . csrf_field() . '<button class="abtn" type="submit">Start again</button></form>'
      . '<p class="amuted">Keep the key somewhere safe (a password manager; it is under "Can&#39;t scan it?" above). If you lose the phone, delete <code>admin_data/account.json</code> on the server and set up again.</p>');
  }
  page('Set up the admin area', '<p>No admin account exists yet. To prove you are the owner, you need the <b>one-time setup code</b> the site just saved on the server:</p>'
    . '<p class="amuted">Open <code>admin_data/setup-code.txt</code> in the site\'s folder (Synology: File Station, or over SSH). The file is deleted once setup is done.</p>'
    . '<form method="post" action="./?p=setup1" class="aform">' . csrf_field()
    . '<label>Setup code <input name="code" autocomplete="off" required autofocus placeholder="XXXX-XXXX-XXXX"></label>'
    . '<label>New password <span class="amuted">(at least ' . ADMIN_PW_MIN . ' characters; a few words in a row work well)</span><input name="pw" type="password" autocomplete="new-password" minlength="' . ADMIN_PW_MIN . '" required></label>'
    . '<label>Password again <input name="pw2" type="password" autocomplete="new-password" minlength="' . ADMIN_PW_MIN . '" required></label>'
    . '<button class="abtn aprimary" type="submit">Next: authenticator app</button></form>'
    . ($wait ? '<p class="amsg">Too many wrong tries. Please wait ' . ceil($wait / 60) . ' min.</p>' : ''));
}
@unlink(ad_path('setup-code.txt'));                      // an account exists: no setup code may linger

// ---------------- login / logout ----------------
if ($post && $p === 'logout') { if (admin_authed()) admin_log('Logged out'); $_SESSION = []; session_regenerate_id(true); flash('You are logged out.'); go('./'); }
if (!admin_authed()) {
  $wait = lock_wait();
  if ($post && $p === 'login') {
    if ($wait) { flash('Too many wrong tries. Please wait ' . ceil($wait / 60) . ' min.'); go('./'); }
    $last = (int)($acc['last'] ?? 0);
    // both are always checked, and the message never says which one was wrong
    $okPw = password_verify((string)($_POST['pw'] ?? ''), $acc['hash']); $okCode = totp_check($acc['totp'], (string)($_POST['otp'] ?? ''), $last);
    if ($okPw && $okCode) {
      $acc['last'] = $last; if (password_needs_rehash($acc['hash'], PASSWORD_DEFAULT)) $acc['hash'] = password_hash((string)$_POST['pw'], PASSWORD_DEFAULT);
      ad_write('account.json', $acc); lock_clear(); admin_login_now(); admin_log('Logged in'); go('./');
    }
    lock_fail(); admin_log('Failed login'); flash('Wrong password or code.'); go('./');
  }
  page('Log in', '<form method="post" action="./?p=login" class="aform">' . csrf_field()
    . '<label>Password <input name="pw" type="password" autocomplete="current-password" required autofocus></label>'
    . '<label>6-digit code from your authenticator app <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required></label>'
    . '<button class="abtn aprimary" type="submit"' . ($wait ? ' disabled' : '') . '>Log in</button></form>'
    . ($wait ? '<p class="amsg">Too many wrong tries. Please wait ' . ceil($wait / 60) . ' min.</p>' : ''));
}

// ---------------- layout: which cards show, and in what order (admin step 2) ----------------
if ($p === 'layout') {
  require __DIR__ . '/lib/site.php';
  $GLOBALS['ADMIN_CUR'] = 'layout';
  $s = site_read(); $was = $s['cards'];
  if ($post) {
    if (!empty($_POST['reset'])) $new = site_clean_cards([]);
    else {
      $show = array_filter((array)($_POST['show'] ?? []), 'is_string'); $extra = array_filter((array)($_POST['extra'] ?? []), 'is_string');
      $off = array_merge(array_values(array_filter(array_keys(SITE_CARDS), fn($id) => !SITE_CARDS[$id]['keep'] && !in_array($id, $show, true))),
                         array_values(array_filter(array_keys(SITE_EXTRAS), fn($id) => !in_array($id, $extra, true))));
      $new = site_clean_cards(['order' => (array)($_POST['order'] ?? []), 'off' => $off]);
    }
    // a short, readable note for the change log: what was hidden / shown, and whether the order changed
    $nm = fn($id) => (SITE_CARDS[$id] ?? SITE_EXTRAS[$id])['name'];
    $hid = array_diff($new['off'], $was['off']); $sho = array_diff($was['off'], $new['off']); $what = [];
    if ($hid) $what[] = 'hid ' . implode(', ', array_map($nm, $hid));
    if ($sho) $what[] = 'showed ' . implode(', ', array_map($nm, $sho));
    if ($new['order'] !== $was['order']) $what[] = 'changed the order';
    if (!$what) { flash('Nothing was changed.'); go('./?p=layout'); }
    $s['cards'] = $new;
    if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go('./?p=layout'); }
    admin_log('Layout: ' . (!empty($_POST['reset']) ? 'back to the original (' . implode('; ', $what) . ')' : implode('; ', $what)));
    flash('Saved. Visitors see the new layout the next time they load the page.'); go('./?p=layout');
  }
  $rows = '';
  foreach ($s['cards']['order'] as $id) {
    $c = SITE_CARDS[$id]; $on = !in_array($id, $s['cards']['off'], true); $n = h($c['name']);
    $rows .= '<li class="acrow" data-id="' . h($id) . '" data-wide="' . $c['wide'] . '"><input type="hidden" name="order[]" value="' . h($id) . '">'
      . '<span class="agrip" title="Drag to move" aria-hidden="true"></span>'
      . '<span class="acmain"><label class="acshow"><input type="checkbox" name="show[]" value="' . h($id) . '"' . ($on ? ' checked' : '') . ($c['keep'] ? ' checked disabled' : '') . '> <span class="acname">' . $n . '</span></label>'
      . ($c['note'] !== '' ? '<span class="ahint">' . h($c['note']) . '</span>' : '') . '</span>'
      . '<span class="acbtns"><button type="button" class="abtn aicon" data-mv="-1" aria-label="Move ' . $n . ' up">↑</button><button type="button" class="abtn aicon" data-mv="1" aria-label="Move ' . $n . ' down">↓</button></span></li>';
  }
  $ext = '';
  foreach (SITE_EXTRAS as $id => $x) $ext .= '<li class="acrow acfix"><span class="acmain"><label class="acshow"><input type="checkbox" name="extra[]" value="' . h($id) . '"' . (in_array($id, $s['cards']['off'], true) ? '' : ' checked') . '> <span class="acname">' . h($x['name']) . '</span></label><span class="ahint">' . h($x['note']) . '</span></span></li>';
  page('Layout', '<p class="amuted">Choose which cards your visitors see, and in what order. Changes apply when you press <b>Save layout</b>.</p>'
    . '<form method="post" action="./?p=layout" class="alay" id="layform">' . csrf_field()
    . '<div class="alaycols"><section class="acard"><h2>Cards</h2><p class="amuted">Untick a card to hide it. Move cards with the arrow buttons, or drag them by the handle on the left. Phones show the cards one under another in this order.</p>'
    . '<ol class="acards" id="cardlist">' . $rows . '</ol></section>'
    . '<section class="acard aprevcard"><h2>Preview</h2><div class="aseg" role="group" aria-label="Screen size"><button type="button" class="abtn" data-cols="4" aria-pressed="true">Wide screen</button><button type="button" class="abtn" data-cols="2" aria-pressed="false">Tablet</button></div>'
    . '<div class="aprev" id="aprev" data-cols="4" aria-hidden="true"></div><p class="amsg" id="agap" hidden></p>'
    . '<noscript><p class="amuted">The preview and the move buttons need JavaScript. Ticking and unticking cards still works.</p></noscript></section></div>'
    . '<section class="acard"><h2>Header extras</h2><ul class="acards">' . $ext . '</ul></section>'
    . '<div class="aactions"><button class="abtn aprimary" type="submit">Save layout</button><a class="abtn" href="./?p=layout">Undo changes</a>'
    . '<button class="abtn" type="submit" name="reset" value="1" data-confirm="Put every card back in its original place and show them all again?">Back to the original layout</button></div>'
    . '<p class="asr" id="alive" aria-live="polite"></p></form>');
}

// ---------------- status page (read-only) ----------------
require __DIR__ . '/lib/status.php'; $GLOBALS['ADMIN_CUR'] = 'status';
$lab = ['ok' => 'OK', 'warn' => 'Check', 'bad' => 'Problem', 'info' => 'Info'];
$html = '<p class="amuted">A read-only overview of everything the site depends on. Checked just now, ' . h(st_time(time(), 'H:i')) . ' station time. Reload to check again.</p>';
$counts = ['bad' => 0, 'warn' => 0];
foreach (status_sections() as [$title, $items]) {
  $html .= '<section class="acard"><h2>' . h($title) . '</h2><ul class="alist">';
  foreach ($items as $it) {
    if (isset($counts[$it['state']])) $counts[$it['state']]++;
    $html .= '<li><span class="ast ast-' . h($it['state']) . '">' . $lab[$it['state']] . '</span><span class="aname2">' . h($it['name']) . '</span><span class="aval">' . h($it['text'])
      . ($it['hint'] !== '' ? '<span class="ahint">' . h($it['hint']) . '</span>' : '') . '</span></li>';
  }
  $html .= '</ul></section>';
}
$sum = $counts['bad'] ? $counts['bad'] . ' problem' . ($counts['bad'] > 1 ? 's' : '') . ($counts['warn'] ? ' and ' . $counts['warn'] . ' to check' : '') : ($counts['warn'] ? $counts['warn'] . ' thing' . ($counts['warn'] > 1 ? 's' : '') . ' to check' : 'Everything is working');
$html = '<p class="asum ast-' . ($counts['bad'] ? 'bad' : ($counts['warn'] ? 'warn' : 'ok')) . '">' . h($sum) . '</p>' . $html;
$log = admin_log_tail(15);
$html .= '<section class="acard"><h2>Recent admin activity</h2>' . ($log ? '<ul class="alist alog">' . implode('', array_map(fn($e) => '<li><span class="aname2">' . h(st_time((int)$e['t'])) . '</span><span class="aval">' . h($e['what']) . ' <span class="amuted">from ' . h($e['ip']) . '</span></span></li>', $log)) . '</ul>' : '<p class="amuted">Nothing yet.</p>') . '</section>';
page('Status', $html);
