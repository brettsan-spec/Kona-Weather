<?php
/* =============================================================================
   admin/index.php — the admin area's only page address (admin step 1, 2026-12-04). See admin/lib/admin.php for the security layers.
     (no account yet)  first-time setup: one-time code from a file in admin_data/ + new password → authenticator app → the setup guide
                       (?p=setup&s=home|weather|connect|keys|finish, admin/lib/setup.php; &wait=live|task = JSON for its waiting lines)
     (logged out)      login: password + 6-digit authenticator code
     (logged in)       status page (read-only); ?p=layout cards on/off and order (step 2); ?p=lang languages on/off, default and
                       own wording (step 3: &l=xx language, &q= find, &f=mine|todo, &pg= page, &export=1 download); ?p=look default theme,
                       accent colour, font (step 4; &derive=%23rrggbb = JSON preview of a custom colour); ?p=station where the station is and its name
                       (2026-12-16; &at=lat,lon&cc=XX = JSON of nearby airports and JMA stations); ?p=keys API keys, write-only;
                       ?p=db the two databases: state, login, what each is for (2026-12-17; they were on the Keys page)
                       (step 5: POST do=save|remove need the authenticator code again, do=test makes one real request); ?p=update signed updates from GitHub
                       (lib/release.php; POST do=check|prepare|cancel|install|rollback|clearnew, install/rollback need the code again); POST ?p=logout logs out
                       ?p=discord the daily weather card in Discord channels (2026-12-17, lib/discord.php; &img=metric|us|uk = the picture,
                       &u= units of the preview; &open=<id> = that channel's settings unfolded; POST do=add|relink (need the authenticator code) |save|test|samples|pause|remove|checkall|fonts)
   ============================================================================= */
require __DIR__ . '/lib/admin.php';
admin_headers();

// Layer 1: home network only (or what station_config.php 'admin_from' allows, admin_allowed). Kept short on purpose: no details for a stranger.
$noacc = ad_ready() && !is_file(ad_path('account.json'));   // a site without an account yet can be set up from outside (rented web space): the code is in a file only its owner can open
if (!admin_allowed() && !$noacc) {
  // what the check saw, so the owner can tell why (File Station: admin_data/denied.log, last 30; web-blocked). Addresses only.
  if (ad_ready()) { $s = ['t' => date('c'), 'remote' => (string)($_SERVER['REMOTE_ADDR'] ?? '')];
    foreach (['HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_FORWARDED', 'HTTP_CF_CONNECTING_IP', 'HTTP_CF_RAY', 'HTTP_TRUE_CLIENT_IP', 'HTTP_X_CLIENT_IP', 'HTTP_X_CLUSTER_CLIENT_IP'] as $k)
      if (!empty($_SERVER[$k])) $s[strtolower(substr($k, 5))] = substr(preg_replace('/[^\w.:,;=\[\] "-]/', '?', (string)$_SERVER[$k]), 0, 200);
    $f = ad_path('denied.log'); $old = is_file($f) ? array_slice(file($f, FILE_IGNORE_NEW_LINES) ?: [], -29) : [];
    @file_put_contents($f, implode("\n", array_merge($old, [json_encode($s, JSON_UNESCAPED_SLASHES)])) . "\n", LOCK_EX); @chmod($f, 0644); }   // 0644: the owner opens it in File Station; web-blocked
  $base = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php', 2)), '/'); $base = $base === '' ? '' : '/' . $base;
  page('Not available here', '<p>The admin area only opens from the home network the weather station is on.</p>'
    . '<p class="amuted">Owner: open it with the server\'s home-network address, for example <code>http://192.168.1.20' . h($base) . '/admin/</code>, not the public web address (which goes through the internet, and through Cloudflare if you use it).</p>'
    . '<p><a class="abtn aprimary" href="../">Go to the weather page</a></p>', 403);   // a way out for visitors who landed here (owner's choice 2026-12-05: a page, not a silent redirect)
}
// Allowed from outside the home network ('admin_from'): the password and code must never travel unencrypted
if (!request_is_home() && !admin_https()) page('Use a secure address', '<p>Outside your home network the admin area only opens over a secure connection, so your password and code are never sent unencrypted.</p>'
  . '<p>Open it with <code>https://</code> at the start of the address.</p><p><a class="abtn aprimary" href="../">Go to the weather page</a></p>', 403);
if (!ad_ready()) page('One more step', '<p>The folder <code>admin_data/</code> is missing, or the web server is not allowed to write to it.</p>'
  . '<p>Create the folder next to <code>index.html</code> (File Station) and give the web server (user <b>http</b>) read/write permission, then reload this page.</p>', 500);

admin_session();
rel_recover();                                           // an update cut short (server restart, timeout): put every file back first (lib/release.php)
$p = (string)($_GET['p'] ?? '');
$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($post && !post_ok()) { flash('That form had expired, so nothing was changed. Please try again.'); go('./'); }
$acc = admin_account();

// ---------------- first-time setup ----------------
if (!$acc) {
  require __DIR__ . '/lib/setup.php'; $GLOBALS['ADMIN_WIZ'] = wiz_bar('account'); $out = !request_is_home();
  $pub = filter_var(client_ip(), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) ? client_ip() : '';   // '' = only the host's own proxy is visible: "only this address" would then mean everyone
  setup_code();                                          // make sure the code file exists before anyone is asked for it
  $wait = lock_wait();
  if ($post && $p === 'restart') { unset($_SESSION['pending']); go('./'); }
  if ($post && $p === 'setup1') {
    $pw = (string)($_POST['pw'] ?? ''); $pw2 = (string)($_POST['pw2'] ?? '');
    if ($wait) { flash('Too many wrong tries. Please wait ' . ceil($wait / 60) . ' min.'); go('./'); }
    if (!setup_code_ok((string)($_POST['code'] ?? ''))) { lock_fail(); admin_log('Setup: wrong setup code'); flash('That setup code is not right. Check the file again.'); go('./'); }
    if (($why = pw_problem($pw)) !== '') { flash($why); go('./'); }   // length, common-password list, predictable patterns
    if ($pw !== $pw2) { flash('The two passwords are not the same.'); go('./'); }
    $_SESSION['pending'] = ['hash' => password_hash($pw, PASSWORD_DEFAULT), 'totp' => b32_encode(random_bytes(20)),
      'from' => $out ? (($_POST['from'] ?? '') === 'here' && $pub !== '' ? [$pub] : 'anywhere') : null];
    go('./');
  }
  if ($post && $p === 'setup2' && !empty($_SESSION['pending'])) {
    $pend = $_SESSION['pending']; $last = 0;
    if (!totp_check($pend['totp'], (string)($_POST['otp'] ?? ''), $last)) otp_bad('./', 'That code did not match. Check that the phone\'s clock is right, and type the newest code.');
    if (!ad_write('account.json', ['hash' => $pend['hash'], 'totp' => $pend['totp'], 'last' => $last, 'created' => time()])) { flash('Could not save the account: is admin_data/ writable?'); go('./'); }
    if (!empty($pend['from'])) ad_write('access.json', ['from' => $pend['from']]);   // made from outside: that is where the admin area has to open from
    setup_code_clear(); unset($_SESSION['pending']); lock_clear();
    admin_login_now(); $_SESSION['fresh'] = time(); admin_log('Admin account created' . (!empty($pend['from']) ? ' (opens from ' . (is_array($pend['from']) ? $pend['from'][0] : 'anywhere') . ')' : ''));
    if (!STATION_SAVED) { wiz_put(['open' => true, 'src' => false, 'seen' => []]); go('./?p=setup'); }
    flash('All set. Your admin account is ready.'); go('./');
  }
  if (!empty($_SESSION['pending'])) {
    $sec = $_SESSION['pending']['totp'];
    require __DIR__ . '/lib/qr.php';
    $qr = qr_svg(totp_uri($sec), 'QR code for your authenticator app');   // made here on the server: the key never goes to an online QR service
    $keyRow = fn(string $id) => '<dt>Key</dt><dd><code class="akey" id="' . $id . '">' . h(trim(chunk_split($sec, 4, ' '))) . '</code> <button type="button" class="abtn" data-copy="' . $id . '">Copy</button></dd>';
    $manual = '<dl class="akv"><dt>Account</dt><dd>Weather admin: ' . h(admin_site()) . '</dd>' . $keyRow('otpkey') . '<dt>Type</dt><dd>Time-based</dd></dl>';
    // direct links to the real apps: someone searching a store for "authenticator" got a harmful lookalike (forum, 2027-01-01)
    $app = fn(string $n, string $by, string $ios, string $and) => '<li><span><b>' . $n . '</b> <span class="amuted">by ' . $by . '</span></span><span class="aappl">'
      . '<a class="abtn" href="https://apps.apple.com/app/' . $ios . '" target="_blank" rel="noopener">iPhone<span class="asr">: ' . $n . '</span></a>'
      . '<a class="abtn" href="https://play.google.com/store/apps/details?id=' . $and . '" target="_blank" rel="noopener">Android<span class="asr">: ' . $n . '</span></a></span></li>';
    $apps = '<ul class="aapps">' . $app('Google Authenticator', 'Google LLC', 'google-authenticator/id388497605', 'com.google.android.apps.authenticator2')
      . $app('Microsoft Authenticator', 'Microsoft Corporation', 'microsoft-authenticator/id983156458', 'com.azure.authenticator') . '</ul>';
    $pc = '<details class="adet amethod"><summary>No phone? Use your computer</summary><p>A password manager that makes 6-digit codes does the same job. With KeePassXC, which is free:</p><ol class="asteps">'
      . '<li>Install it from <a href="https://keepassxc.org/download/" target="_blank" rel="noopener">keepassxc.org</a>, open it and create a database (its own protected file).</li>'
      . '<li>Add an entry, for example "Weather admin", and save it.</li>'
      . '<li>Right-click the entry, choose <b>TOTP</b>, then <b>Set up TOTP</b>, and paste this key. Leave the other settings as they are.<dl class="akv">' . $keyRow('otpkey2') . '</dl></li>'
      . '<li>Right-click it again and choose <b>TOTP</b>, then <b>Show TOTP</b>. Skip the QR code and type that code in step 3.</li></ol>'
      . '<p class="ahint">You need this program each time you log in, so keep a copy of its database file.</p></details>';
    page('Set up your authenticator', '<p class="wzintro">An app then shows you a new 6-digit code every 30 seconds. Nobody can log in with the password alone.</p><section class="acard">'
      . '<ol class="asteps"><li>Open an authenticator app on your phone. Don\'t have one? These two are free:' . $apps
      . '<span class="ahint">Use these links, or check the maker\'s name in the store: a search also finds lookalikes with ads or costly subscriptions. An authenticator you already use, such as 1Password or Authy, is fine too.</span>' . $pc . '</li>'
      . ($qr !== '' ? '<li>In the app, add an account and choose <b>Scan a QR code</b>, then point the phone at this:<div class="aqrbox">' . $qr . '</div><span class="ahint">Scan it inside the app, not with the phone\'s camera. It only holds a name and a key: it opens no website and installs nothing.</span>'
          . '<details class="adet"><summary>Can&#39;t scan it? Type the key instead</summary><p class="amuted">Choose "Enter a setup key" (or "enter code manually") and use:</p>' . $manual . '</details></li>'
        : '<li>Add an account by <b>entering a setup key</b> (sometimes called "enter code manually"), using:' . $manual . '</li>')
      . '<li>Type the 6-digit code it now shows:</li></ol>'
      . '<form method="post" action="./?p=setup2" class="aform">' . csrf_field()
      . '<label>Code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus></label>'
      . '<button class="abtn aprimary" type="submit">Continue</button></form>'
      . '<form method="post" action="./?p=restart" class="aform">' . csrf_field() . '<button class="abtn" type="submit">Start again</button></form>'
      . '<p class="amuted">Keep the key somewhere safe (a password manager; it is under "Can&#39;t scan it?" above). If you lose the phone or the program\'s file, delete <code>admin_data/account.json</code> on the server and set up again.</p></section>');
  }
  page('Set up your weather page', '<p class="wzintro">This takes about five minutes. First your admin account, so nobody else can change your page.</p>' . wiz_probe()
    . '<section class="acard"><h2>1. Find your setup code</h2><p>The site just saved a one-time code in a file on your server, to check that you are the owner.</p>'
    . '<p>Open your host\'s <b>File Manager</b> (Synology: File Station), go to the site\'s folder, then <code>admin_data</code>, and open the file whose name starts with <code>setup-code</code>. It is deleted once your account is ready.</p></section>'
    . '<section class="acard"><h2>2. Make your account</h2>'
    . '<form method="post" action="./?p=setup1" class="aform">' . csrf_field()
    . '<label>Setup code <input name="code" autocomplete="off" required placeholder="XXXX-XXXX-XXXX"></label>'
    . '<label>New password <span class="amuted">(at least ' . ADMIN_PW_MIN . ' characters; a few words in a row work well)</span><input name="pw" type="password" autocomplete="new-password" minlength="' . ADMIN_PW_MIN . '" required></label>'
    . '<label>Password again <input name="pw2" type="password" autocomplete="new-password" minlength="' . ADMIN_PW_MIN . '" required></label>'
    . ($out && $pub === '' ? '<p class="ahint">The admin area will open from anywhere, with your password and a 6-digit code, over https.</p>' : '') . ($out && $pub !== '' ? '<fieldset class="wzfrom"><legend>Where may the admin area be opened from?</legend>'
        . '<label class="aopt"><input type="radio" name="from" value="anywhere" checked><span><b>Anywhere</b><span class="ahint">With your password and a 6-digit code, over https.</span></span></label>'
        . '<label class="aopt"><input type="radio" name="from" value="here"><span><b>Only this internet address</b><span class="ahint">' . h($pub) . '. Safer, but many home addresses change now and then, and you would then be locked out.</span></span></label></fieldset>' : '')
    . '<p class="ahint">Next you set up the 6-digit codes for logging in, with a free phone app or on your computer. Nothing is saved until that is done, so you can stop and start again with the same setup code.</p>'
    . '<button class="abtn aprimary" type="submit">Next: 6-digit codes</button></form></section>'
    . ($wait ? '<p class="amsg">Too many wrong tries. Please wait ' . ceil($wait / 60) . ' min.</p>' : ''));
}
setup_code_clear();                                      // an account exists: no setup code may linger

// ---------------- login / logout ----------------
if ($post && $p === 'logout') { if (admin_authed()) admin_log('Logged out'); $_SESSION = []; session_regenerate_id(true); flash('You are logged out.'); go('./'); }
if (!admin_authed()) {
  $wait = lock_wait(); $tr = trust_now();                 // a remembered browser needs only the password
  if ($post && $p === 'forget') { trust_forget(); admin_log('Login: a browser is no longer remembered'); flash('This browser is no longer remembered.'); go('./'); }
  if ($post && $p === 'login') {
    if ($wait) { flash('Too many wrong tries. Please wait ' . ceil($wait / 60) . ' min.'); go('./'); }
    $last = (int)($acc['last'] ?? 0);
    // both are always checked, and the message never says which one was wrong
    $okPw = password_verify((string)($_POST['pw'] ?? ''), $acc['hash']); $okCode = $tr ? true : totp_check($acc['totp'], (string)($_POST['otp'] ?? ''), $last);
    if ($okPw && $okCode) {
      $acc['last'] = $last; if (password_needs_rehash($acc['hash'], PASSWORD_DEFAULT)) $acc['hash'] = password_hash((string)$_POST['pw'], PASSWORD_DEFAULT);
      ad_write('account.json', $acc); lock_clear(); admin_login_now(); $rem = !$tr && !empty($_POST['remember']);
      if ($rem && !trust_add()) { $rem = false; flash('You are logged in, but this browser could not be remembered: is admin_data/ writable?'); }
      admin_log('Logged in' . ($tr ? ' (remembered browser)' : ($rem ? ', browser remembered for ' . TRUST_DAYS . ' days' : ''))); go('./');
    }
    lock_fail(); admin_log('Failed login'); flash($tr ? 'Wrong password.' : 'Wrong password or code.'); go('./');
  }
  page('Log in', '<form method="post" action="./?p=login" class="aform">' . csrf_field()
    . '<label>Password <input name="pw" type="password" autocomplete="current-password" required autofocus></label>'
    . ($tr ? '<p class="amuted">This browser is remembered until ' . h(st_time((int)$tr['until'], 'j M Y')) . ', so no code is needed.</p>'
      : '<label>6-digit code from your authenticator app <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required></label>'
        . '<label class="arem"><input type="checkbox" name="remember" value="1"><span>Remember this browser for ' . TRUST_DAYS . ' days<span class="ahint">Next time the password is enough. Only on your own device, never on a shared one. If your browser deletes cookies when it closes, or in a private window, you will be asked for the code again.</span></span></label>')
    . '<button class="abtn aprimary" type="submit"' . ($wait ? ' disabled' : '') . '>Log in</button></form>'
    . ($tr ? '<form method="post" action="./?p=forget">' . csrf_field() . '<button class="abtn asmall" type="submit">Forget this browser</button></form>' : '')
    . ($wait ? '<p class="amsg">Too many wrong tries. Please wait ' . ceil($wait / 60) . ' min.</p>' : ''));
}

// ---------------- Discord: a weather card in Discord channels every morning (owner's request 2026-12-17, part 1; lib/discord.php) ----------------
// Each channel = one webhook link (a secret: kept in keys.json, never shown again, adding one asks for the authenticator code) + its own
// name, time and units. "Send a test" posts the card at once. ?p=discord&img=metric|us|uk = the preview picture.
if ($p === 'discord') {
  require_once __DIR__ . '/lib/keys.php'; require_once dirname(__DIR__) . '/lib/discord.php';
  $GLOBALS['ADMIN_CUR'] = 'discord'; $HK = dc_hooks();
  require_once __DIR__ . '/lib/site.php'; $sdef = site_read()['lang']['def'] ?? 'en';   // a new channel starts in the site's own default language
  $pl = lang_code_ok($_GET['l'] ?? '') ? (string)$_GET['l'] : $sdef; dc_lang($pl);   // the preview's language (&l=)
  if (!$post && isset($_GET['img'])) {
    $png = dc_card(dc_data(), isset(DC_UNITS[$_GET['img']]) ? (string)$_GET['img'] : 'metric'); if ($png === '') { http_response_code(404); exit; }
    header('Content-Type: image/png'); header('Cache-Control: no-store'); echo $png; exit;
  }
  if (!$post && isset($_GET['wimg'])) {                               // the weekly summary's preview picture
    $wk = dc_week(); $png = $wk ? dc_week_card($wk, isset(DC_UNITS[$_GET['wimg']]) ? (string)$_GET['wimg'] : 'metric') : ''; if ($png === '') { http_response_code(404); exit; }
    header('Content-Type: image/png'); header('Cache-Control: no-store'); echo $png; exit;
  }
  $do = $post ? (string)($_POST['do'] ?? '') : ''; $id = (string)($_POST['id'] ?? ''); $to = './?p=discord#dc-' . $id;
  // The /weather command (lib/dcapp.php): one Discord application for the whole site
  require_once dirname(__DIR__) . '/lib/dcapp.php'; $AP = dc_app();
  // where the next message is shown (2026-12-17): beside what was pressed, not at the top of a long page (dcat = a channel id, dclist, dcadd or dcapp)
  if ($do !== '') $_SESSION['dcat'] = in_array($do, ['app', 'appset', 'appreg', 'appdel'], true) ? 'dcapp' : ($do === 'add' ? 'dcadd' : (in_array($do, ['checkall', 'remove'], true) ? 'dclist' : ($do === 'fonts' ? 'dcfont' : $id)));
  if (in_array($do, ['app', 'appset', 'appreg', 'appdel'], true)) {
    $to = './?p=discord#dcapp';
    if ($do === 'app') {
      $aid = preg_replace('/\s+/', '', (string)($_POST['appid'] ?? '')); $pub = strtolower(preg_replace('/\s+/', '', (string)($_POST['pub'] ?? ''))); $sec = trim((string)($_POST['secret'] ?? ''));
      if (!preg_match('/^\d{15,22}$/', $aid)) { flash('The Application ID is a long number (15 to 22 digits), on the Developer Portal\'s General Information page. Nothing was changed.'); go($to); }
      if (!preg_match('/^[0-9a-f]{64}$/', $pub)) { flash('The Public Key is 64 characters (digits and the letters a to f), on the same page. Nothing was changed.'); go($to); }
      if ($sec === '' && (dc_app_secret() === '' || $aid !== $AP['id'])) { flash('Type the Client Secret too (OAuth2 page → Reset Secret). Nothing was changed.'); go($to); }
      if ($sec !== '' && !preg_match('/^[A-Za-z0-9_-]{16,128}$/', $sec)) { flash('That doesn\'t look like a Client Secret. Copy it again from the OAuth2 page. Nothing was changed.'); go($to); }
      key_otp($to, 'Discord /weather'); $use = $sec !== '' ? $sec : dc_app_secret();
      [$ok, $m] = dc_app_register($aid, $use);                        // proves that the ID and the secret belong together
      if (!$ok) { flash($m . ' Nothing was saved.'); go($to); }
      $all = secrets_admin(true); $all['discord_app'] = $use;
      if (!ad_write('keys.json', $all) || !dc_app_save(['id' => $aid, 'pub' => $pub, 'on' => $AP['on'], 'lang' => $AP['lang']])) { flash('Could not save: is admin_data/ writable?'); go($to); }
      dc_app_note(function ($s) { $s['reg'] = ['h' => dc_app_hash(), 'at' => time(), 'err' => '', 'try' => time()]; return $s; });
      admin_log('Discord: set up the /weather command');
      flash('Saved, and /weather is registered with Discord. Next: paste the address below into the Developer Portal (step 4).'); go($to);
    }
    if (!dc_app_ready()) go($to);
    if ($do === 'appset') {
      $l = (string)($_POST['alang'] ?? 'user'); $n = ['on' => !empty($_POST['aon']), 'places' => !empty($_POST['aplaces']), 'lang' => $l === 'user' || lang_code_ok($l) ? $l : 'user'] + $AP;
      if ($n === $AP) { flash('Nothing was changed.'); go($to); }
      dc_app_save($n); admin_log('Discord: changed the /weather settings');
      $rm = ''; if ($n['places'] !== $AP['places']) { [$ok, $m] = dc_app_sync(true); $rm = $ok ? ' Discord was told about the ' . ($n['places'] ? 'new place box' : 'removed place box') . '; it may take a minute to show.' : ' ' . $m; }
      flash(($n['on'] ? 'Saved.' : 'Saved. /weather now answers that it is switched off.') . $rm); go($to);
    }
    if ($do === 'appreg') {
      if (!key_throttle()) { flash('Too many tries in a short time; try again in a few minutes.'); go($to); }
      [$ok, $m] = dc_app_sync(true); flash($ok ? 'Registered with Discord again. Discord may take a minute to show the change.' : ($m ?: 'The Client Secret is missing: type the app\'s details again.')); go($to);
    }
    if ($do === 'appdel') {
      $sec = dc_app_secret(); if ($sec !== '') dc_app_register($AP['id'], $sec, []);   // an empty list takes /weather out of Discord
      $all = secrets_admin(true); unset($all['discord_app']); ad_write('keys.json', $all); dc_app_save(null); @unlink(dc_dir() . '/discord-app.json');
      admin_log('Discord: removed the /weather command'); flash('Removed. Discord stops offering /weather within a minute or so. You can also delete the app in the Developer Portal.'); go($to);
    }
  }
  if ($do === 'fonts') {                                               // the Japanese / Korean / Chinese fonts (lib/dcfonts.php); hash-checked, so no authenticator code
    [$ok, $m] = dc_fonts_install(); if ($ok) admin_log('Discord: installed the Japanese, Korean and Chinese fonts'); flash($m); go('./?p=discord#dcfont');
  }
  if ($do === 'checkall') {                                            // asks Discord about every link (GET: posts nothing); marks dead ones, fills the "Open in Discord" numbers
    if (!key_throttle()) { flash('Too many checks in a short time; try again in a few minutes.'); go('./?p=discord#dclist'); }
    $good = 0; $bad = []; $odd = []; $ch = false;
    foreach ($HK as $hid => $hk) {
      $l = dc_link($hid); if ($l === '') { $bad[] = $hk['name']; dc_state_put($hid, ['gone' => true, 'chk' => time()]); continue; }
      [$ok, $m, $x] = dc_probe($l);
      if ($ok) { $good++; dc_state_put($hid, ['gone' => false, 'chk' => time()]); if ($x['cid'] !== '' && ($x['gid'] !== $hk['gid'] || $x['cid'] !== $hk['cid'])) { $HK[$hid]['gid'] = $x['gid']; $HK[$hid]['cid'] = $x['cid']; $ch = true; } }
      elseif (in_array($x['st'], [401, 404], true)) { $bad[] = $hk['name']; dc_state_put($hid, ['gone' => true, 'err' => $m, 'chk' => time()]); }
      else $odd[] = $hk['name'] . ' (' . $m . ')';
    }
    if ($ch) dc_hooks_save($HK);
    admin_log('Discord: checked all links (' . $good . ' work' . ($bad ? ', ' . count($bad) . ' no longer work' : '') . ')');
    flash(($good ? ($good === 1 ? '1 link works' : $good . ' links work') : 'No link works') . ($bad ? '. No longer working: ' . implode(', ', $bad) . '. Replace the link in that channel\'s settings, or remove it' : '')
      . ($odd ? '. Couldn\'t check: ' . implode('; ', $odd) : '') . '. Nothing was posted.'); go('./?p=discord#dclist');
  }
  if ($do !== '' && $do !== 'add' && !isset($HK[$id])) go('./?p=discord');
  if ($do === 'add') {
    $link = dc_link_ok((string)($_POST['link'] ?? '')); $_SESSION['dcadd'] = mb_substr((string)($_POST['name'] ?? ''), 0, 40);
    if (count($HK) >= DC_MAX) { flash('You already have ' . DC_MAX . ' channels. Remove one first.'); go('./?p=discord#dcadd'); }
    if ($link === '') { flash('That doesn\'t look like a Discord webhook link. It starts with https://discord.com/api/webhooks/ and is copied from the channel\'s Integrations settings.'); go('./?p=discord#dcadd'); }
    foreach (array_keys($HK) as $o) if (dc_link($o) === $link) { $_SESSION['dcat'] = $o; flash('That channel is already in the list.'); go('./?p=discord#dc-' . $o); }
    key_otp('./?p=discord#dcadd', 'Discord');
    [$ok, $m, $x] = dc_probe($link); if (!$ok) { flash($m); go('./?p=discord#dcadd'); }
    $id = bin2hex(random_bytes(4)); $all = secrets_admin(true); $all['discord'] = array_merge((array)($all['discord'] ?? []), [$id => $link]);
    if (!ad_write('keys.json', $all)) { flash('Could not save: is admin_data/ writable?'); go('./?p=discord'); }
    $cc = strtoupper((string)(station_saved()['cc'] ?? ''));
    $HK[$id] = ['name' => dc_clean_name((string)($_POST['name'] ?? '')) ?: ($m !== '' ? dc_clean_name($m) : 'Discord'), 'time' => '07:00', 'units' => $cc === 'US' ? 'us' : ($cc === 'GB' ? 'uk' : 'metric'), 'lang' => $sdef, 'on' => true, 'added' => time(), 'preset' => 'standard', 'gid' => $x['gid'], 'cid' => $x['cid']];
    $HK = dc_hooks_full($HK);
    dc_hooks_save($HK); unset($_SESSION['dcadd']); admin_log('Discord: added the channel "' . $HK[$id]['name'] . '"'); $_SESSION['dcat'] = $id;
    flash('Added with the Standard choice: the card every day at ' . $HK[$id]['time'] . ', warnings and lightning. Press "Send a test card" to see it in your channel.'); go('./?p=discord&open=' . $id . '#dc-' . $id);
  }
  $gets = function (array $hk) { [$a, $p, $w, $l, $k] = dc_wants($hk); $o = [];
    if ($a) $o[] = 'the morning card at ' . $hk['time']; if ($p) $o[] = 'the evening card at ' . $hk['eve'];
    if ($k) $o[] = 'the weekly summary on ' . DC_DAYS[$hk['wkday']] . 's at ' . $hk['wkt'] . (dc_week_avail() ? '' : ' (not available here)');
    if ($w) $o[] = ($hk['adv'] ? 'warnings and advisories' : 'warnings') . (dc_warn_src() === '' ? ' (not available here)' : '');
    if ($l) $o[] = 'lightning nearby' . (dc_lt_avail() ? '' : ' (not available here)');
    if ($hk['prob']) $o[] = 'site problems (in English)';
    return ($o ? implode(', ', $o) : 'nothing') . ($o && $hk['lang'] !== 'en' ? ', in ' . LANG_ALL[$hk['lang']]['en'] : ''); };
  if ($do === 'pause') {                                               // one click both ways (it is undone by the same button), so no question first
    $HK[$id]['on'] = !$HK[$id]['on']; if (!dc_hooks_save($HK)) { flash('Could not save: is admin_data/ writable?'); go($to); }
    admin_log('Discord: ' . ($HK[$id]['on'] ? 'resumed' : 'paused') . ' the channel "' . $HK[$id]['name'] . '"');
    flash($HK[$id]['on'] ? 'Resumed. It gets ' . $gets($HK[$id]) . ' again.' : 'Paused. Nothing is sent here until you press Resume; the settings are kept.'); go($to);
  }
  $to = './?p=discord&open=' . $id . '#dc-' . $id;                     // the other channel actions come from its settings: keep them open
  if ($do === 'relink') {                                              // a new webhook link for the same channel entry: every setting stays (2026-12-17)
    $link = dc_link_ok((string)($_POST['link'] ?? ''));
    if ($link === '') { flash('That doesn\'t look like a Discord webhook link. It starts with https://discord.com/api/webhooks/. Nothing was changed.'); go($to); }
    if ($link === dc_link($id)) { flash('That is already this channel\'s link. Nothing was changed.'); go($to); }
    foreach (array_keys($HK) as $o) if ($o !== $id && dc_link($o) === $link) { flash('That link belongs to "' . $HK[$o]['name'] . '" already. Nothing was changed.'); go($to); }
    key_otp($to, 'Discord');
    [$ok, $m, $x] = dc_probe($link); if (!$ok) { flash($m . ' Nothing was changed.'); go($to); }
    $all = secrets_admin(true); $all['discord'][$id] = $link; if (!ad_write('keys.json', $all)) { flash('Could not save: is admin_data/ writable?'); go($to); }
    $HK[$id]['gid'] = $x['gid']; $HK[$id]['cid'] = $x['cid']; dc_hooks_save($HK);
    dc_state_put($id, ['gone' => false, 'ok' => true, 'err' => '', 'try' => 0, 'etry' => 0, 'wtry' => 0, 'werr' => '', 'warn' => [], 'lt' => [], 'chk' => time()]);   // the old link's messages can't be edited by the new one: warnings in force are posted afresh
    admin_log('Discord: replaced the link of "' . $HK[$id]['name'] . '"');
    flash('The new link works and is saved. Everything else about this channel stays as it was.'); go($to);
  }
  if ($do === 'save') {
    $hm = fn($k) => (string)($_POST[$k] ?? ''); $okT = fn($t) => (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
    foreach (['time' => 'morning card', 'eve' => 'evening card', 'wkt' => 'weekly summary', 'qf' => 'quiet hours', 'qt' => 'quiet hours'] as $k => $what)
      if (!$okT($hm($k))) { flash('Type the time of the ' . $what . ' as hours and minutes, for example 07:00.'); go($to); }
    $role = preg_replace('/[\s<>@&]/', '', $hm('role'));
    if ($role !== '' && !preg_match('/^\d{15,22}$/', $role)) { flash('A role ID is a long number (15 to 22 digits), copied with "Copy Role ID". Nothing was changed.'); go($to); }
    $pr = isset(DC_PRESETS[$hm('preset')]) ? $hm('preset') : $HK[$id]['preset']; $u = $hm('units');
    $new = ['name' => dc_clean_name($hm('name')) ?: $HK[$id]['name'], 'preset' => $pr,   // paused / active is the list's Pause button
      'am' => !empty($_POST['am']), 'pm' => !empty($_POST['pm']), 'warn' => !empty($_POST['warn']), 'lt' => !empty($_POST['lt']), 'wk' => !empty($_POST['wk']), 'adv' => !empty($_POST['adv']),
      'time' => $hm('time'), 'eve' => $hm('eve'), 'wkday' => isset(DC_DAYS[(int)$hm('wkday')]) ? (int)$hm('wkday') : $HK[$id]['wkday'], 'wkt' => $hm('wkt'), 'units' => isset(DC_UNITS[$u]) ? $u : $HK[$id]['units'], 'lang' => lang_code_ok($hm('lang')) ? $hm('lang') : $HK[$id]['lang'],
      'quiet' => !empty($_POST['quiet']), 'qf' => $hm('qf'), 'qt' => $hm('qt'), 'role' => $role, 'prob' => !empty($_POST['prob'])] + $HK[$id];
    if ($pr === 'custom' && !in_array(true, [$new['am'], $new['pm'], $new['warn'], $new['lt'], $new['wk'], $new['prob']], true)) { flash('Custom: tick at least one thing to send, or use Pause in the list to stop this channel for a while. Nothing was changed.'); go($to); }
    if ($new === $HK[$id]) { flash('Nothing was changed.'); go($to); }
    $pon = $new['prob'] && !$HK[$id]['prob'];
    $HK[$id] = $new; if (!dc_hooks_save($HK)) { flash('Could not save: is admin_data/ writable?'); go($to); }
    if ($pon) dc_state_put($id, ['pt' => time(), 'psent' => []]);   // problems from now on, never the old ones
    admin_log('Discord: changed the settings of "' . $new['name'] . '"');
    flash('Saved. ' . ($new['on'] ? 'This channel now gets ' . $gets($new) . '. Nothing is sent right now: the cards go out at their times, warnings and lightning when they happen. The test buttons show what they look like.' : 'It is paused, so nothing is sent until you press Resume.')); go($to);
  }
  if ($do === 'samples') {
    if (!key_throttle()) { flash('Too many tests in a short time; try again in a few minutes.'); go($to); }
    [$ok, $m] = dc_samples($id); admin_log('Discord: sample alerts to "' . $HK[$id]['name'] . '" (' . ($ok ? 'sent' : 'failed') . ')');
    flash($ok ? $m . ' Have a look in the channel; they say they are tests.' : $m); go($to);
  }
  if ($do === 'probtest') {
    if (!key_throttle()) { flash('Too many tests in a short time; try again in a few minutes.'); go($to); }
    [$ok, $m] = dc_prob_test($id); dc_state_put($id, ['test' => ['at' => time(), 'ok' => $ok, 'err' => $ok ? 'samples' : $m]] + (!$ok && str_contains($m, 'doesn\'t exist') ? ['gone' => true] : []));
    admin_log('Discord: sample problem report to "' . $HK[$id]['name'] . '" (' . ($ok ? 'sent' : 'failed') . ')');
    flash($ok ? 'Sent a sample problem report. Have a look in the channel; it says it is a test.' : $m); go($to);
  }
  if ($do === 'test') {
    if (!key_throttle()) { flash('Too many tests in a short time; try again in a few minutes.'); go($to); }
    $wn = dc_wants($HK[$id]); $eve = $wn[1]; $wkw = $wn[4] && dc_week_avail();   // the evening card and the weekly summary too, when this channel gets them
    [$ok, $m] = dc_send($id, true); $sent = ['the morning card']; $note = $m !== 'Sent.' ? ' ' . $m : '';
    if ($ok && $eve) { [$ok, $m] = dc_send($id, true, null, true); if ($ok) $sent[] = 'the evening card'; }
    if ($ok && $wkw) { [$wok, $wm] = dc_send_week($id, true); if ($wok) $sent[] = 'the weekly summary'; else $note .= ' ' . $wm; }
    admin_log('Discord: test cards to "' . $HK[$id]['name'] . '" (' . ($ok ? implode(', ', $sent) : 'failed') . ')');
    $ls = count($sent) > 1 ? implode(', ', array_slice($sent, 0, -1)) . ' and ' . end($sent) : $sent[0];
    flash($ok ? 'Sent ' . $ls . '. Have a look in the channel.' . $note : $m); go($to);
  }
  if ($do === 'remove') {
    $nm = $HK[$id]['name']; unset($HK[$id]); $all = secrets_admin(true); unset($all['discord'][$id]); if (empty($all['discord'])) unset($all['discord']);
    if (!ad_write('keys.json', $all) || !dc_hooks_save($HK)) { flash('Could not save: is admin_data/ writable?'); go('./?p=discord'); }
    admin_log('Discord: removed the channel "' . $nm . '"'); flash('Removed "' . $nm . '". The site no longer posts there. To be safe, also delete the webhook in Discord (Server Settings → Integrations → Webhooks).'); go('./?p=discord#dclist');
  }

  $st = dc_state(); $d = dc_data(); $cc = strtoupper((string)(station_saved()['cc'] ?? '')); $pu = isset(DC_UNITS[$_GET['u'] ?? '']) ? (string)$_GET['u'] : ($cc === 'US' ? 'us' : ($cc === 'GB' ? 'uk' : 'metric'));
  $place = seo_station()['name']; $tz = new DateTimeZone(STATION_TZ);
  $when = function (int $t) use ($tz) { $x = (new DateTime('@' . $t))->setTimezone($tz); $day = $x->format('Y-m-d');
    return ($day === (new DateTime('now', $tz))->format('Y-m-d') ? 'today' : ($day === (new DateTime('yesterday', $tz))->format('Y-m-d') ? 'yesterday' : $x->format('j M'))) . ' at ' . $x->format('H:i'); };
  $msg = function (string $s) { return implode('', array_map(fn($l) => str_starts_with($l, '-# ') ? '<small>' . preg_replace('/&lt;(https?:[^&]+)&gt;/', '$1', h(substr($l, 3))) . '</small>'
    : '<span>' . preg_replace('/\*\*(.+?)\*\*/', '<b>$1</b>', h($l)) . '</span>', explode("\n", $s))); };
  $html = '<p class="amuted">Your weather card in Discord: in your own server, and in friends\' servers that give you a link. Each channel chooses what it gets: the card below every morning (and evening), official warnings, and a message while lightning is near. '
    . 'Nobody is pinged unless you choose a role for warnings; @everyone is never used. Each channel can have its own language.</p>';
  if (!function_exists('imagettftext')) $html .= '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>The server can\'t draw the picture.</b> PHP\'s <b>GD</b> extension is switched off, so the cards go out as text only.</p>'
    . '<p>Synology: Web Station → Script Language Settings → your PHP profile → Edit → Extensions: tick <b>gd</b>. Rented web space (cPanel): Select PHP Version → Extensions: tick <b>gd</b>.</p></div></div>';
  // the font add-on: which channels (or /weather, or the station's own name) need it
  $fok = dc_fonts_ok(); $fwho = array_column(array_filter($HK, fn($x) => in_array($x['lang'], DC_CJK, true)), 'name');
  if ($AP['on'] && dc_app_ready() && in_array($AP['lang'], DC_CJK, true)) $fwho[] = '/weather';
  if (!$fok && ($fwho || dc_cjk($place)) && function_exists('imagettftext')) $html .= '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>The fonts for Japanese, Korean and Chinese are not installed.</b> '
    . (dc_cjk($place) ? 'Your station\'s name needs them, so messages go out without a picture.' : 'Until they are, the pictures for ' . h(implode(', ', $fwho)) . ' are in English; the messages themselves are not affected.') . ' <a href="#dcfont">Install the fonts</a></p></div></div>';
  $wsrc = dc_warn_src(); $ltok = dc_lt_avail();
  // the next message, shown where the action was (dcat; the page's own top message otherwise)
  $dat = (string)($_SESSION['dcat'] ?? ''); unset($_SESSION['dcat']); $dm = '';
  if ($dat !== '' && (isset($HK[$dat]) || in_array($dat, ['dclist', 'dcadd', 'dcapp', 'dcfont'], true)) && isset($_SESSION['msg'])) { $dm = (string)$_SESSION['msg']; unset($_SESSION['msg']); }
  $note = fn(string $k) => $dat === $k && $dm !== '' ? '<p class="amsg" role="status">' . h($dm) . '</p>' : '';
  $open = (string)($_GET['open'] ?? '');
  // the channels: one list (2026-12-17, owner's report: the page of long cards was confusing). Each row = name, state, what it gets, last
  // message, "Open in Discord", Pause / Remove; its settings fold out under it (one at a time: <details name>).
  $html .= '<section class="acard" id="dclist"><h2>Your channels' . ($HK ? ' <span class="amuted wzopt">' . count($HK) . ' of ' . DC_MAX . '</span>' : '') . '</h2>' . $note('dclist');
  if (!$HK) $html .= '<p>No channels yet. Add one below: it takes a webhook link from Discord and your authenticator code.</p>';
  else {
    $html .= '<ul class="dclist">'; $noid = false; $chk = 0;
    foreach ($HK as $hid => $hk) {
      $s = (array)($st[$hid] ?? []); $link = dc_link($hid); [$wam, $wpm, $wwn, $wlt, $wwk] = dc_wants($hk); $gone = !empty($s['gone']); $chk = max($chk, (int)($s['chk'] ?? 0));
      $badge = $gone ? ['bad', 'Link no longer works'] : ($hk['on'] ? ['ok', 'Active'] : ['info', 'Paused']);
      $lt = max((int)($s['at'] ?? 0), (int)($s['eat'] ?? 0), (int)($s['wat'] ?? 0), (int)($s['pat'] ?? 0), (int)($s['warn']['at'] ?? 0), (int)($s['lt']['start'] ?? 0));
      $durl = $hk['cid'] !== '' && $hk['gid'] !== '' ? 'https://discord.com/channels/' . $hk['gid'] . '/' . $hk['cid'] : ''; if ($durl === '') $noid = true;
      $last = [];
      if ($wam || !empty($s['at'])) $last[] = !empty($s['at']) ? 'Morning card ' . $when((int)$s['at']) . '.' : 'No morning card sent yet.';
      if ($wpm || !empty($s['eat'])) $last[] = !empty($s['eat']) ? 'Evening card ' . $when((int)$s['eat']) . '.' : 'No evening card sent yet.';
      if ($wwk || !empty($s['wat'])) $last[] = !empty($s['wat']) ? 'Weekly summary ' . $when((int)$s['wat']) . '.' : 'No weekly summary sent yet.';
      if (!empty($s['werr'])) $last[] = $s['werr'];
      if (!empty($s['warn']['set'])) $last[] = count($s['warn']['set']) . ' warning' . (count($s['warn']['set']) > 1 ? 's' : '') . ' in force, posted ' . $when((int)$s['warn']['at']) . '.';
      if (!empty($s['lt']['id']) && empty($s['lt']['done'])) $last[] = 'Lightning message running since ' . $when((int)$s['lt']['start']) . '.';
      if ($hk['prob']) $last[] = !empty($s['pat']) ? 'Last problem report ' . $when((int)$s['pat']) . '.' : 'No site problems reported yet.';
      if (isset($s['ok']) && !$s['ok'] && !empty($s['err'])) $last[] = 'Last problem: ' . $s['err'];
      $tst = (array)($s['test'] ?? []); $f = fn($n) => 'dc' . $n . '-' . $hid; $nm = h($hk['name']); $sr = '<span class="asr"> ' . $nm . '</span>';
      $do7 = ''; foreach (DC_DAYS as $k => $n) $do7 .= '<option value="' . $k . '"' . ($hk['wkday'] === $k ? ' selected' : '') . '>' . $n . '</option>';
      $lg = ''; foreach (LANG_ALL as $k => $x) $lg .= '<option value="' . $k . '" lang="' . $k . '"' . ($hk['lang'] === $k ? ' selected' : '') . '>' . h($x['name']) . ($k !== 'en' ? ' (' . h($x['en']) . ')' : '') . '</option>';
      $uo = ''; foreach (DC_UNITS as $k => $n) $uo .= '<option value="' . $k . '"' . ($hk['units'] === $k ? ' selected' : '') . '>' . h($n) . '</option>';
      $pre = ''; foreach (DC_PRESETS as $k => [$pn, $pd]) $pre .= '<label class="aopt"><input type="radio" name="preset" value="' . $k . '"' . ($hk['preset'] === $k ? ' checked' : '') . '><span><b>' . h($pn) . '</b><span class="ahint">' . h($pd) . '</span></span></label>';
      $cb = fn($n, $on, $label, $ok = true, $why = '') => '<label class="aopt"><input type="checkbox" name="' . $n . '" value="1"' . ($on ? ' checked' : '') . ($ok ? '' : ' disabled') . '> <span>' . $label . ($why !== '' ? ' <span class="ahint">' . $why . '</span>' : '') . '</span></label>';
      $post1 = '<form method="post" action="./?p=discord#dc-' . $hid . '">' . csrf_field() . '<input type="hidden" name="id" value="' . $hid . '">';
      $html .= '<li class="dcrow' . ($gone ? ' dcgone' : '') . '" id="dc-' . $hid . '">' . $note($hid) . '<div class="dcrh"><div class="dcrm">'
        . '<p class="dcrn"><b>' . $nm . '</b> <span class="ast ast-' . $badge[0] . '">' . h($badge[1]) . '</span></p>'
        . '<p class="dcrg">' . ($gone ? 'Discord no longer accepts this link (the webhook was deleted or reset). Open Settings and replace the link, or remove the channel.'
          : ($hk['on'] ? h(DC_PRESETS[$hk['preset']][0]) . ': ' . h($gets($hk)) . '.' : 'Paused: gets nothing. The settings are kept.')) . '</p>'
        . '<p class="amuted dcrl"><span>' . ($lt ? 'Last message ' . $when($lt) : 'Nothing sent yet') . '</span>'
        . ($durl !== '' ? '<a href="' . $durl . '" target="_blank" rel="noopener">Open in Discord<span class="asr"> (' . $nm . ', opens in a new tab)</span></a>' : '') . '</p></div>'
        . '<div class="dcra">' . $post1 . '<button class="abtn" type="submit" name="do" value="pause"' . ($gone ? ' disabled' : '') . '>' . ($hk['on'] ? 'Pause' : 'Resume') . $sr . '</button></form>'
        . $post1 . '<button class="abtn dcrm-x" type="submit" name="do" value="remove" data-confirm="Remove the channel &quot;' . $nm . '&quot;? This site stops posting there and forgets its link, so adding it again needs the webhook link. To stop it for a while, use Pause instead.">Remove' . $sr . '</button></form></div></div>'
        . '<details class="dcset" name="dcset"' . ($open === $hid || ($open === '' && $gone) ? ' open' : '') . '><summary>Settings<span class="asr"> for ' . $nm . '</span></summary><div class="dcsetb">'
        . '<p class="amuted">' . h(implode(' ', $last) ?: 'Nothing sent yet.') . '</p>'
        . ($tst ? '<p class="amuted">Test ' . $when((int)$tst['at']) . ': ' . ($tst['ok'] ? 'sent' . (!empty($tst['err']) && $tst['err'] !== 'samples' ? ' (' . h($tst['err']) . ')' : '') : h($tst['err'])) . '</p>' : '')
        . '<form method="post" action="./?p=discord&amp;open=' . $hid . '#dc-' . $hid . '" class="akform dcform">' . csrf_field() . '<input type="hidden" name="id" value="' . $hid . '">'
        . '<h3>What to send</h3><div class="stsrc dcpre" role="radiogroup" aria-label="What to send">' . $pre . '</div>'
        . '<fieldset class="dccustom"><legend>Custom choice</legend><div class="aopts">' . $cb('am', $hk['am'], 'Morning card') . $cb('pm', $hk['pm'], 'Evening card')
          . $cb('warn', $hk['warn'], 'Warnings', $wsrc !== '', $wsrc !== '' ? '' : '(not available here)') . $cb('lt', $hk['lt'], 'Lightning nearby', $ltok, $ltok ? '' : '(not available here)')
          . $cb('wk', $hk['wk'], 'Weekly summary', dc_week_avail(), dc_week_avail() ? '' : '(not available here)') . '</div></fieldset>'
        . '<div class="aopts">' . $cb('adv', $hk['adv'], 'Advisories too', true, 'the lighter alerts' . ($wsrc === 'jma' ? ' (注意報), such as dry air or snow on power lines: in winter there are many' : '')) . '</div>'
        // site problems for the owner (2026-12-24): the troubleshooting checks' lines, beside whatever the preset sends
        . '<h3>Site problems <span class="amuted wzopt">for you</span></h3><div class="aopts">' . $cb('prob', $hk['prob'], 'Tell me about problems with the site', true, 'and again when each is fixed: ' . (STATION_LIVE ? 'live data from CumulusMX stopping, the history database, ' : '') . 'an outside service not answering' . (STATION_LIVE ? ', contact with the console and its battery' : '') . '. The same lines as Recent activity on the Status page, in English.') . '</div>'
        . '<p class="ahint">Use a channel only you (and anyone who looks after the site) can see. For a channel with nothing else, choose Custom above and untick the rest. In the quiet hours they arrive without a notification sound. At most ' . DC_PROB_HOUR . ' an hour; more wait and come together. The every-minute task itself stopping, or the server losing its internet connection, can\'t be reported this way.</p>'
        . '<h3>Times, units and language</h3><div class="stgrid dctimes"><div class="stf"><label for="' . $f('n') . '">Name (only you see it)</label><input id="' . $f('n') . '" name="name" maxlength="40" value="' . $nm . '"></div>'
        . '<div class="stf"><label for="' . $f('t') . '">Morning card at (' . h($place) . ' time)</label><input id="' . $f('t') . '" class="stshort" type="time" name="time" required value="' . h($hk['time']) . '"></div>'
        . '<div class="stf"><label for="' . $f('e') . '">Evening card at</label><input id="' . $f('e') . '" class="stshort" type="time" name="eve" required value="' . h($hk['eve']) . '"><span class="ahint">Weather fan, or Custom with the evening card</span></div>'
        . '<div class="stf"><label for="' . $f('wd') . '">Weekly summary on</label><select id="' . $f('wd') . '" name="wkday">' . $do7 . '</select><span class="ahint">Weather fan, or Custom with the weekly summary</span></div>'
        . '<div class="stf"><label for="' . $f('wt') . '">Weekly summary at</label><input id="' . $f('wt') . '" class="stshort" type="time" name="wkt" required value="' . h($hk['wkt']) . '"></div>'
        . '<div class="stf"><label for="' . $f('u') . '">Units</label><select id="' . $f('u') . '" name="units">' . $uo . '</select></div>'
        . '<div class="stf"><label for="' . $f('lg') . '">Language</label><select id="' . $f('lg') . '" name="lang">' . $lg . '</select><span class="ahint">of the cards, messages and alerts</span></div></div>'
        . '<h3>Quiet hours</h3><div class="aopts">' . $cb('quiet', $hk['quiet'], 'No new alerts at night') . '</div>'
        . '<div class="stgrid dcq"><div class="stf"><label for="' . $f('qf') . '">From</label><input id="' . $f('qf') . '" class="stshort" type="time" name="qf" required value="' . h($hk['qf']) . '"></div>'
        . '<div class="stf"><label for="' . $f('qt') . '">Until</label><input id="' . $f('qt') . '" class="stshort" type="time" name="qt" required value="' . h($hk['qt']) . '"></div></div>'
        . '<p class="ahint">A warning issued in the quiet hours is posted when they end, if it is still in force; an emergency warning is posted at once' . ($wsrc === 'nws' ? ', and so are warnings that mean "act now", such as a tornado warning' : ($wsrc === 'ma' ? ', and so are red warnings that call for action at once' : '')) . '. A lightning message isn\'t started. The cards still go out at their own times. At most ' . DC_PER_HOUR . ' new alert messages an hour.</p>'
        . '<h3>Ping a role for warnings <span class="amuted wzopt">optional</span></h3><div class="stgrid"><div class="stf"><label for="' . $f('r') . '">Role ID</label><input id="' . $f('r') . '" class="dcrole" name="role" inputmode="numeric" maxlength="30" value="' . h($hk['role']) . '" placeholder="Empty = nobody is pinged"></div></div>'
        . '<p class="ahint">Members with that role get a notification for warnings (not advisories, cards or lightning). In Discord: User Settings → Advanced → <b>Developer Mode</b> on, then Server Settings → Roles → right-click the role → <b>Copy Role ID</b>. The role must allow being mentioned.</p>'
        . '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="save">Save</button>'
        . '<button class="abtn" type="submit" name="do" value="test" formnovalidate' . ($gone ? ' disabled' : '') . '>Send ' . ($wpm || ($wwk && dc_week_avail()) ? 'test cards' : 'a test card') . '</button>'
        . '<button class="abtn" type="submit" name="do" value="samples" formnovalidate' . ($gone ? ' disabled' : '') . '>Send sample alerts</button>'
        . ($hk['prob'] ? '<button class="abtn" type="submit" name="do" value="probtest" formnovalidate' . ($gone ? ' disabled' : '') . '>Send a sample problem report</button>' : '') . '</div></form>'
        // a new webhook link for this entry: after the webhook was deleted or reset in Discord, or to move everything to another channel
        . '<h3>Replace the link</h3><p class="ahint">Link now: <code class="akmask" aria-label="ends in ' . h(substr($link, -4)) . '">•••• ' . h(substr($link, -4)) . '</code>. Use a new webhook link when this one was deleted or reset in Discord, or to send to another channel. Everything above stays as it is.</p>'
        . '<form method="post" action="./?p=discord&amp;open=' . $hid . '#dc-' . $hid . '" class="akform">' . csrf_field() . '<input type="hidden" name="id" value="' . $hid . '"><input type="hidden" name="do" value="relink">'
        . '<div class="stgrid"><div class="stf"><label for="' . $f('nl') . '">New webhook link</label><input id="' . $f('nl') . '" type="password" name="link" required autocomplete="off" spellcheck="false" autocapitalize="off" maxlength="300" placeholder="https://discord.com/api/webhooks/…"></div></div>'
        . '<div class="akfoot"><label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label>'
        . '<button class="abtn" type="submit">Replace the link</button></div></form></div></details></li>';
    }
    $html .= '</ul><div class="akfoot dclfoot"><form method="post" action="./?p=discord#dclist">' . csrf_field() . '<button class="abtn" type="submit" name="do" value="checkall">Check all links</button></form>'
      . (count($HK) < DC_MAX ? '<a class="abtn" href="#dcadd">Add a channel</a>' : '') . '</div>'
      . '<p class="ahint">"Check all links" asks Discord whether each link still works and posts nothing' . ($chk ? '; last checked ' . $when($chk) : '') . '.'
      . ($noid ? ' It also adds the "Open in Discord" links for channels added before 17 December 2026.' : '') . ' Discord tells this site the channel\'s number, not its name, so the names here are the ones you typed.</p>';
  }
  $html .= '</section>';
  // adding a channel
  $nm = (string)($_SESSION['dcadd'] ?? ''); unset($_SESSION['dcadd']);
  $html .= '<section class="acard" id="dcadd"><h2>' . ($HK ? 'Add another channel' : 'Add a channel') . '</h2>' . $note('dcadd')
    . (count($HK) >= DC_MAX ? '<p>You have ' . DC_MAX . ' channels, the most this page keeps. Remove one to add another.</p>' : '<details class="adet amethod"' . ($HK ? '' : ' open') . '><summary>How to get a webhook link</summary><ol class="asteps">'
      . '<li>In Discord, open the server, then <b>Server Settings → Integrations → Webhooks → New Webhook</b>. You need the <b>Manage Webhooks</b> permission.</li>'
      . '<li>Give it a name (for example "' . h($place) . ' Weather"), an avatar if you like, and choose the channel.</li>'
      . '<li>Press <b>Copy Webhook URL</b> and paste it below.</li>'
      . '<li>For a friend\'s server: they make the webhook and send you the link in a private message. Anyone with the link can post in that channel, so it should never be shared in public.</li></ol></details>'
      . '<form method="post" action="./?p=discord#dcadd" class="akform">' . csrf_field() . '<input type="hidden" name="do" value="add">'
      . '<div class="stgrid"><div class="stf"><label for="dcan">Name (only you see it)</label><input id="dcan" name="name" maxlength="40" placeholder="Empty = the webhook\'s own name" value="' . h($nm) . '"></div>'
      . '<div class="stf"><label for="dcal">Webhook link</label><input id="dcal" type="password" name="link" required autocomplete="off" spellcheck="false" autocapitalize="off" maxlength="300" placeholder="https://discord.com/api/webhooks/…"></div></div>'
      . '<div class="akfoot"><label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label>'
      . '<button class="abtn aprimary" type="submit">Add the channel</button></div></form>'
      . '<p class="ahint">The link is checked with Discord first (nothing is posted). It is kept in <code>admin_data/keys.json</code>, which the web can\'t open, and is never shown again.</p>') . '</section>';
  // the /weather command
  $AS = dc_app_state(); $ar = (array)($AS['reg'] ?? []); $aok = dc_app_ready(); $asec = dc_app_secret() !== '';
  $seo = site_read()['seo']; $pubu = $seo['url'] !== '' ? $seo['url'] : (string)(seo_seen()['url'] ?? '');
  $eurl = ($pubu !== '' ? rtrim($pubu, '/') . '/' : 'https://your-site-address/') . 'discord-command.php';
  $abadge = !dc_app_sodium() ? ['bad', 'Needs PHP sodium'] : (!$aok ? ['info', 'Not set up'] : (!empty($ar['err']) ? ['bad', 'Check'] : (!$AP['on'] ? ['info', 'Off'] : (empty($AS['ping']) ? ['warn', 'Waiting for Discord'] : ['ok', 'Ready']))));
  $n30 = array_sum((array)($AS['n'] ?? [])); $ntd = (int)(($AS['n'] ?? [])[(new DateTime('now', $tz))->format('Y-m-d')] ?? 0);
  $add = fn(int $t) => 'https://discord.com/oauth2/authorize?client_id=' . $AP['id'] . '&amp;scope=applications.commands&amp;integration_type=' . $t;
  $html .= '<section class="acard" id="dcapp"><h2>The /weather command</h2>'
    . '<p class="wzres"><span class="ast ast-' . $abadge[0] . '">' . h($abadge[1]) . '</span> <span>' . ($aok ? ($AP['on'] ? 'Anyone where your app is added can type <b>/weather</b>.' : 'Switched off: /weather answers only that it is off.') : 'Set up once, then anyone in a server where your app is added can type <b>/weather</b>.') . '</span></p>'
    . '<p class="amuted">The answer is the weather card (or the weekly summary), for ' . h($place) . ' or, when you allow it, any other town or city, in each person\'s own Discord language and units unless you choose one language below. Every forecast in Discord comes from Open-Meteo. After 18:00 it looks at tomorrow, like the evening card. People can choose "only you see the answer". At most ' . DC_APP_USER . ' answers a minute per person and ' . DC_APP_MIN . ' in all.</p>';
  if (!dc_app_sodium()) $html .= '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>The server\'s PHP can\'t check Discord\'s signatures.</b> It needs the <b>sodium</b> extension.</p>'
    . '<p>Synology: Web Station → Script Language Settings → your PHP profile → Edit → Extensions: tick <b>sodium</b>. Rented web space (cPanel): <b>Select PHP Version → Extensions</b>: tick <b>sodium</b>.</p></div></div>';
  if (!preg_match('~^https://~', $eurl) || $pubu === '') $html .= '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>Discord needs your site\'s public https:// address.</b> '
    . ($pubu === '' ? 'This page doesn\'t know it yet: type it on the <a href="./?p=seo">Search</a> page.' : 'The address this page knows starts with http://; set the https:// one on the <a href="./?p=seo">Search</a> page.') . '</p></div></div>';
  if ($aok) {
    $html .= '<dl class="akv"><dt>Command</dt><dd>' . (!empty($ar['err']) ? h($ar['err']) : (!empty($ar['at']) ? 'Registered with Discord ' . $when((int)$ar['at']) : 'Not registered yet')) . '</dd>'
      . '<dt>Address for Discord</dt><dd><code id="dcurl">' . h($eurl) . '</code> <button type="button" class="abtn asmall" data-copy="dcurl">Copy</button></dd>'
      . '<dt>Address checked</dt><dd>' . (!empty($AS['ping']) ? 'Discord checked it ' . $when((int)$AS['ping']) : 'Not yet: paste the address into the Developer Portal (step 4 below)') . '</dd>'
      . '<dt>Used</dt><dd>' . $ntd . ' today, ' . $n30 . ' in the last 30 days' . (!empty($AS['last']) ? ', last ' . $when((int)$AS['last']) : '') . (!empty($AS['err']) ? '. ' . h($AS['err']) : '') . '</dd>'
      . '<dt>Picture</dt><dd>' . (dc_app_fin() ? 'Attached, like the cards' : 'Sent as a link to this site (this server\'s PHP can\'t answer first and draw afterwards); it still shows in Discord') . '</dd></dl>'
      . '<p class="dcapl"><a class="abtn aprimary" href="' . $add(0) . '" target="_blank" rel="noopener">Add to a server</a> <a class="abtn" href="' . $add(1) . '" target="_blank" rel="noopener">Add to your own account</a></p>'
      . '<p class="ahint">"Add to a server" needs the Manage Server permission in that server; send the link to a friend for theirs. "Add to your own account" lets you use /weather anywhere, also in direct messages.</p>';
    $alo = '<option value="user"' . ($AP['lang'] === 'user' ? ' selected' : '') . '>Each person\'s own Discord language</option>';
    foreach (LANG_ALL as $k => $x) $alo .= '<option value="' . $k . '" lang="' . $k . '"' . ($AP['lang'] === $k ? ' selected' : '') . '>' . h($x['name']) . ($k !== 'en' ? ' (' . h($x['en']) . ')' : '') . '</option>';
    $html .= '<form method="post" action="./?p=discord#dcapp" class="akform dcform">' . csrf_field()
      . '<div class="aopts"><label class="aopt"><input type="checkbox" name="aon" value="1"' . ($AP['on'] ? ' checked' : '') . '> <span>Answer /weather</span></label>'
      . '<label class="aopt"><input type="checkbox" name="aplaces" value="1"' . ($AP['places'] ? ' checked' : '') . '> <span>Allow other places <span class="ahint">a place box in /weather: any town or city, estimated from weather models (Open-Meteo); empty = ' . h($place) . '</span></span></label></div>'
      . '<div class="stgrid"><div class="stf"><label for="dcalang">Language of the answers</label><select id="dcalang" name="alang">' . $alo . '</select></div></div>'
      . '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="appset">Save</button>'
      . '<button class="abtn" type="submit" name="do" value="appreg"' . ($asec ? '' : ' disabled') . '>Register again</button>'
      . '<button class="abtn" type="submit" name="do" value="appdel" data-confirm="Remove /weather? Discord stops offering it, and the app\'s details are deleted from this site.">Remove</button></div></form>';
  }
  $html .= '<details class="adet amethod"' . ($aok && !empty($AS['ping']) ? '' : ' open') . '><summary>' . ($aok ? 'How it is set up' : 'How to set it up') . '</summary><ol class="asteps">'
    . '<li>Open the <a href="https://discord.com/developers/applications" target="_blank" rel="noopener">Discord Developer Portal</a> and press <b>New Application</b>. Its name is what people see, for example "' . h($place) . ' Weather".</li>'
    . '<li>On <b>General Information</b>, copy the <b>Application ID</b> and the <b>Public Key</b> into the boxes below.</li>'
    . '<li>On <b>OAuth2</b>, press <b>Reset Secret</b> and copy the <b>Client Secret</b> into the box below. Type your authenticator code and press <b>Save</b>: this page registers /weather with Discord.</li>'
    . '<li>Back on <b>General Information</b>, paste <code>' . h($eurl) . '</code> into <b>Interactions Endpoint URL</b> and press <b>Save Changes</b>. Discord checks it at once; this page then says "Discord checked it".</li>'
    . '<li>On <b>Installation</b>, tick <b>Guild Install</b> (and <b>User Install</b> to let people add it to their own account), choose the <b>Discord Provided Link</b>, and under Default Install Settings choose the scope <b>applications.commands</b>. No bot is needed.</li>'
    . '<li>Use <b>Add to a server</b> above. Before adding it to friends\' servers, check that your forecast provider\'s terms allow sharing its forecast there.</li></ol></details>';
  $html .= ($aok ? '<details class="adet"><summary>Change the app\'s details</summary>' : '') . '<form method="post" action="./?p=discord#dcapp" class="akform">' . csrf_field() . '<input type="hidden" name="do" value="app">'
    . '<div class="stgrid"><div class="stf"><label for="dcaid">Application ID</label><input id="dcaid" name="appid" inputmode="numeric" required maxlength="30" autocomplete="off" spellcheck="false" value="' . h($AP['id']) . '"></div>'
    . '<div class="stf"><label for="dcapk">Public Key</label><input id="dcapk" name="pub" required maxlength="80" autocomplete="off" spellcheck="false" autocapitalize="off" value="' . h($AP['pub']) . '"></div>'
    . '<div class="stf"><label for="dcasc">Client Secret</label><input id="dcasc" type="password" name="secret" maxlength="130" autocomplete="off" spellcheck="false" autocapitalize="off"' . ($asec ? ' placeholder="Saved: empty = keep it"' : ' required') . '></div></div>'
    . '<div class="akfoot"><label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label>'
    . '<button class="abtn aprimary" type="submit">Save</button></div></form>'
    . '<p class="ahint">The Public Key isn\'t secret. The Client Secret is kept in <code>admin_data/keys.json</code>, never shown again, and only used to register the command.</p>' . ($aok ? '</details>' : '') . '</section>';
  // the font add-on (2026-12-18)
  $html .= '<section class="acard" id="dcfont"><h2>Fonts for Japanese, Korean and Chinese</h2>' . $note('dcfont')
    . '<p class="wzres"><span class="ast ast-' . ($fok ? 'ok' : 'info') . '">' . ($fok ? 'Installed' : 'Not installed') . '</span> <span>' . ($fok ? 'Pictures can be drawn in all ten languages.' : 'Only needed for pictures in these three languages, or for places whose names are written in their letters.') . '</span></p>';
  if (!$fok) $html .= '<p>They are about 14 MB, so they don\'t come with the site. Without them everything still works: messages are in the chosen language, and the picture is in English. With <b>/weather</b>, people whose Discord is in one of these languages get that too, and a place with a Japanese, Korean or Chinese name comes without a picture.</p>'
    . '<form method="post" action="./?p=discord#dcfont" class="akform">' . csrf_field() . '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="fonts">Install the fonts (14 MB)</button></div></form>'
    . '<p class="ahint">Downloaded once from this project\'s page on GitHub, checked, and kept in <code>admin_data/discord-fonts/</code>. This can take a minute. If it doesn\'t work, you can copy the six files there yourself (see the installation guide).</p>';
  $html .= '</section>';
  // the preview: the same picture and message a channel gets
  $seg = ''; foreach (DC_UNITS as $k => $n) $seg .= '<a class="abtn" href="./?p=discord&amp;u=' . $k . '&amp;l=' . $pl . '#dcpv"' . ($k === $pu ? ' aria-current="true"' : '') . '>' . h($n) . '</a>';
  $lo = ''; foreach (LANG_ALL as $k => $x) $lo .= '<option value="' . $k . '" lang="' . $k . '"' . ($k === $pl ? ' selected' : '') . '>' . h($x['name']) . ($k !== 'en' ? ' (' . h($x['en']) . ')' : '') . '</option>';
  $html .= '<section class="acard" id="dcpv"><h2>What it looks like</h2><details class="adet amethod"' . (isset($_GET['u']) || isset($_GET['l']) ? ' open' : '') . '><summary>Show the card and its message</summary><div class="actls"><div class="actl"><span class="actll">Units in the preview</span><div class="aseg ajoin">' . $seg . '</div></div>'
    . '<form class="actl dcpl" method="get" action="./#dcpv"><input type="hidden" name="p" value="discord"><input type="hidden" name="u" value="' . $pu . '"><label class="actll" for="dcpl">Language in the preview</label>'
    . '<span class="dcplr"><select id="dcpl" name="l">' . $lo . '</select><button class="abtn">Show</button></span></form></div>'
    . '<div class="dcmsg" lang="' . $pl . '"><p class="dctext">' . $msg(dc_text($d, $pu)) . '</p>'
    . (function_exists('imagettftext') ? '<img class="dcimg" src="./?p=discord&amp;img=' . $pu . '&amp;l=' . $pl . '" width="550" height="370" alt="' . h(dc_alt($d, $pu)) . '">' : '') . '</div>'
    . '<p class="ahint">Made now from the latest readings' . ($d['fcsrc'] !== '' ? ' and the ' . h($d['fcsrc']) . ' forecast' : '') . '. Discord shows the picture about this size; tapping it opens it larger.</p>';
  $wk = dc_week_avail() ? dc_week() : null;
  if ($wk) $html .= '<h3>The weekly summary</h3><div class="dcmsg" lang="' . $pl . '"><p class="dctext">' . $msg(dc_week_text($wk, $pu)) . '</p>'
    . (function_exists('imagettftext') ? '<img class="dcimg" src="./?p=discord&amp;wimg=' . $pu . '&amp;l=' . $pl . '" width="550" height="370" alt="' . h(dc_week_alt($wk, $pu)) . '" loading="lazy">' : '') . '</div>'
    . '<p class="ahint">The last 7 finished days from the history database, compared with the 7 before. On the chosen day it covers the 7 days before that day.</p>';
  $html .= '</details></section>';
  // what this site can send at all
  $wwhy = $wsrc === 'jma' ? 'from the Japan Meteorological Agency, for your station\'s town' : ($wsrc === 'nws' ? 'from the US National Weather Service, for your station\'s position' : ($wsrc === 'xw' ? 'Xweather\'s official alerts for your station (about 50 countries; one Xweather access every 10 minutes while a channel wants them)' : ($wsrc === 'ma' ? 'from your country\'s weather service through MeteoAlarm, for your station\'s position' : '')));
  $lwhy = $ltok ? 'from the site\'s lightning log (strikes closer than ' . DC_LT_KM . ' km)' : '';
  $html .= '<section class="acard"><h2>What this site can send</h2><dl class="akv"><dt>Weather card</dt><dd>Yes' . (function_exists('imagettftext') ? '' : ' (as text only, see above)') . '</dd>'
    . '<dt>Warnings</dt><dd>' . ($wwhy !== '' ? 'Yes, ' . h($wwhy) : (dc_ma_slow() ? 'No: your server runs the scheduled task only ' . h(task_every_txt(task_every())) . ', and MeteoAlarm\'s rules allow warnings at most 10 minutes late. The weather page shows them as usual. With an Xweather key (<a href="./?p=keys">Keys</a>) they come from Xweather instead' : 'No: needs an Xweather key (<a href="./?p=keys">Keys</a>), or a station in Japan, the USA or Europe')) . '</dd>'
    . '<dt>Weekly summary</dt><dd>' . (dc_week_avail() ? 'Yes, from your station\'s history database' : 'No: needs your own station and its history database (<a href="./?p=db">Database</a>)') . '</dd>'
    . '<dt>Lightning</dt><dd>' . ($lwhy !== '' ? 'Yes, ' . h($lwhy) : 'No: needs your own station, an Xweather key and the cache database with its lightning tables (<a href="./?p=db">Database</a>)') . '</dd></dl></section>';
  page('Discord', $html);
}

// ---------------- updates: install a newer signed release from GitHub (owner's request 2026-12-12, for people who download the project) ----------------
// lib/release.php does the work; this page explains, asks for the authenticator code before anything is written, and logs every step.
if ($p === 'update') {
  $GLOBALS['ADMIN_CUR'] = 'update';
  $inst = rel_installed(); $do = $post ? (string)($_POST['do'] ?? '') : '';
  $code = function (string $what) {                                          // the authenticator code again, as on the Keys page
    $acc = admin_account(); $last = (int)($acc['last'] ?? 0);
    if (lock_wait()) otp_bad('./?p=update', OTP_WAIT);
    if (!totp_check($acc['totp'], (string)($_POST['otp'] ?? ''), $last)) { lock_fail(); admin_log('Updates: wrong authenticator code (' . $what . ')'); otp_bad('./?p=update'); }
    $acc['last'] = $last; ad_write('account.json', $acc);
  };
  if ($do === 'check') { rel_latest(true); go('./?p=update'); }
  if ($do === 'prepare') {
    $lat = rel_latest(); $r = $lat ? rel_prepare($lat) : ['ok' => false, 'err' => 'Could not reach GitHub to find the newest version. Try again later.'];
    if ($r['ok']) admin_log('Updates: downloaded and checked version ' . $r['plan']['v']); else { admin_log('Updates: preparing failed: ' . $r['err']); flash($r['err']); }
    go('./?p=update' . ($r['ok'] ? '#plan' : ''));
  }
  if ($do === 'cancel') { rel_rmtree(REL_WORK); flash('The downloaded update was thrown away. Nothing was changed.'); go('./?p=update'); }
  if ($do === 'install') {
    $code('install'); @set_time_limit(300); ignore_user_abort(true);         // a closed browser tab must not stop it half-way
    $r = rel_apply();
    admin_log($r['ok'] ? 'Updates: installed version ' . $r['v'] . ' (was ' . $r['from'] . ')' : 'Updates: installing failed: ' . $r['err']);
    flash($r['ok'] ? 'Version ' . $r['v'] . ' is installed. Open the weather page to check it (reload it once). If something is wrong, roll back below.' : $r['err']);
    go('./?p=update');
  }
  if ($do === 'rollback') {
    $code('roll back'); @set_time_limit(300); ignore_user_abort(true);
    $r = rel_rollback();
    admin_log($r['ok'] ? 'Updates: rolled back to version ' . $r['v'] . ' (from ' . $r['from'] . ')' : 'Updates: rolling back failed: ' . $r['err']);
    flash($r['ok'] ? 'Rolled back: version ' . $r['v'] . ' is in place again.' : $r['err']); go('./?p=update');
  }
  if ($do === 'clearnew') { rel_rmtree(REL_NEWDIR); admin_log('Updates: removed the compared settings-file copies'); flash('Removed the copies in admin_data/update-new/.'); go('./?p=update'); }

  $lat = $inst ? rel_latest() : null; $plan = rel_jr(REL_WORK . '/plan.json'); $last = rel_last(); $newf = rel_new_files();
  if ($plan && (!$inst || $plan['from'] !== $inst['v'])) $plan = null;
  $md = function (string $t): string {                                       // release notes: escaped, then headings, list items and **bold** only
    $o = ''; $ul = false;
    foreach (preg_split('/\r?\n/', $t) as $l) {
      $l = rtrim($l); $e = preg_replace('/\*\*(.+?)\*\*/', '<b>$1</b>', h($l));
      if (preg_match('/^\s*[-*] (.*)$/', $l)) { if (!$ul) { $o .= '<ul>'; $ul = true; } $o .= '<li>' . preg_replace('/^\s*[-*] /', '', $e) . '</li>'; continue; }
      if ($ul) { $o .= '</ul>'; $ul = false; }
      if (preg_match('/^#{1,6} /', $l)) $o .= '<h3>' . preg_replace('/^#{1,6} /', '', $e) . '</h3>'; elseif ($l !== '') $o .= '<p>' . $e . '</p>';
    }
    return $o . ($ul ? '</ul>' : '');
  };
  $otp = '<label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label>';
  $form = fn(string $inner, string $hash = '') => '<form method="post" action="./?p=update' . $hash . '" class="akform">' . csrf_field() . $inner . '</form>';
  $html = '<p class="amuted">Updates come from the official releases on GitHub. Each one is <b>signed</b>: the site checks the signature and every file before it changes anything, and refuses anything else. '
    . 'Your settings, keys, saved data and admin account are never touched, every file that changes is backed up first, and you can roll back the last update.</p>';
  // this copy
  $html .= '<section class="acard"><h2>This site</h2>' . ($inst
      ? '<p>Version <b>' . h($inst['v']) . '</b>' . (!empty($inst['date']) ? ' <span class="amuted">(released ' . h($inst['date']) . ')</span>' : '') . '</p>'
        . ($last ? '<p class="amuted">Updated from ' . h($last['from']) . ' on ' . h(st_time((int)$last['at'])) . '.</p>' : '')
      : '<p>This copy has <b>no release information</b> (<code>release.json</code>), so it was not installed from a release zip, for example copied from Git. It can\'t update itself: to use updates, install the newest release from the releases page.</p>')
    . '</section>';
  // the newest release
  if ($inst) {
    $lc = rel_jr(REL_DATA . '/rel-latest.json');
    $html .= '<section class="acard"><h2>Newest version</h2>';
    if (!$lat) $html .= '<p><span class="ast ast-warn">Check</span> Could not find out the newest version' . (!empty($lc['err']) ? ' (' . h($lc['err']) . ')' : '') . '. Try again later.</p>';
    elseif (!rel_newer($inst, $lat)) $html .= '<p><span class="ast ast-ok">OK</span> You have the newest version (' . h($lat['v']) . ').</p>';
    else $html .= '<p><span class="ast ast-bad">Update</span> Version <b>' . h($lat['v']) . '</b>' . ($lat['date'] ? ' <span class="amuted">(released ' . h($lat['date']) . ')</span>' : '') . ' is available.</p>'
      . ($lat['notes'] !== '' ? '<details class="adet" open><summary>What\'s new</summary><div class="anotes">' . $md($lat['notes']) . '</div></details>' : '');
    $html .= '<p class="ahint">Checked ' . (!empty($lc['tried']) ? h(ago_txt((int)$lc['tried'])) : 'never') . '. The site looks twice a day.'
      . ($lat ? ' <a href="' . h($lat['page']) . '" target="_blank" rel="noopener noreferrer">All releases<span class="asr"> (opens in a new tab)</span> ↗</a>' : '') . '</p>'
      . $form('<button class="abtn" type="submit" name="do" value="check">Check now</button>') . '</section>';
  }
  // readiness and the prepared plan
  if ($inst && ($plan || rel_newer($inst, $lat))) {
    $chk = rel_checks($plan); $ready = !in_array(false, array_column($chk, 0), true);
    $html .= '<section class="acard"><h2>Ready to update?</h2><ul class="alist aupl">' . implode('', array_map(fn($c) => '<li><span class="ast ast-' . ($c[0] ? 'ok' : 'bad') . '">' . ($c[0] ? 'OK' : 'Problem') . '</span><span class="aval">' . h($c[1])
      . ($c[0] ? '' : '<span class="ahint">' . h($c[2]) . '</span>') . '</span></li>', $chk)) . '</ul>';
    if (!$plan) $html .= '<p class="amuted">Step 1 downloads the update and checks it. Nothing on the site changes yet: you see exactly what would change first.</p>'
      . $form('<button class="abtn aprimary" type="submit" name="do" value="prepare"' . ($ready ? '' : ' disabled') . '>Download and check version ' . h($lat['v']) . '</button>');
    $html .= '</section>';
  }
  if ($plan) {
    $g = []; foreach ($plan['items'] as $it) $g[$it['a']][] = $it['p'];
    $grp = [
      'add' => ['New files', 'Added.'], 'replace' => ['Updated files', 'Replaced with the new version.'],
      'conflict' => ['Files you changed that this update replaces', 'Your copy is kept in the backup (admin_data/backups/), so you can copy your change back afterwards.'],
      'new' => ['Settings files you changed that this update also changes', 'Your file stays as it is. The new version is saved in admin_data/update-new/ so you can compare the two and copy across anything new.'],
      'keep' => ['Files you changed (this update leaves them alone)', 'This update has no changes for them, so your copy stays.'],
      'delete' => ['Files no longer needed', 'Removed (they are in the backup).'], 'leave' => ['Old files you changed', 'No longer part of the site, but you changed them, so they are left where they are.'],
    ];
    $html .= '<section class="acard" id="plan"><h2>What version ' . h($plan['v']) . ' changes</h2><p>The download passed the signature check and every file matches its list.</p><ul class="alist aupl">';
    foreach ($grp as $k => [$t, $why]) if (!empty($g[$k])) $html .= '<li><span class="ast ast-' . (in_array($k, ['conflict', 'new'], true) ? 'warn' : 'info') . '">' . count($g[$k]) . '</span><span class="aval"><b>' . h($t) . '</b><span class="ahint">' . h($why) . '</span>'
      . '<details class="adet"><summary>Show the files</summary><ul class="afiles">' . implode('', array_map(fn($f) => '<li><code>' . h($f) . '</code></li>', $g[$k])) . '</ul></details></span></li>';
    $html .= '</ul><p class="amuted">' . (int)($plan['n']['same'] ?? 0) . ' files are already the same and are left alone.</p>'
      . ($plan['sql'] !== '' ? '<div class="amsg"><b>One step by hand:</b> this version needs a change to the cache database. After installing, open phpMyAdmin, log in as root, choose the SQL tab and run:<pre class="asql">' . h($plan['sql']) . '</pre></div>' : '')
      . $form('<div class="akfoot">' . $otp . '<button class="abtn aprimary" type="submit" name="do" value="install">Install version ' . h($plan['v']) . '</button>'
        . '<button class="abtn" type="submit" name="do" value="cancel" formnovalidate>Cancel</button></div><p class="ahint">Takes a few seconds. Keep this page open until it says it is done.</p>', '#plan')
      . '</section>';
  }
  if ($newf) $html .= '<section class="acard"><h2>Settings files to compare</h2><p>You had changed these settings files, and the update brought new versions of them too. Yours were kept. The new versions are in <code>admin_data/update-new/</code>: open both (File Station) and copy any new lines into yours.</p>'
    . '<ul class="afiles">' . implode('', array_map(fn($f) => '<li><code>' . h($f) . '</code></li>', $newf)) . '</ul>'
    . $form('<button class="abtn" type="submit" name="do" value="clearnew" data-confirm="Remove the copies in admin_data/update-new/? Your own files are not affected.">I have compared them: remove the copies</button>') . '</section>';
  if ($last && !$plan) $html .= '<section class="acard"><h2>Roll back</h2><p>Puts back version <b>' . h($last['from']) . '</b> exactly as it was before the last update (from its backup), and removes the files that update added.</p>'
    . $form('<div class="akfoot">' . $otp . '<button class="abtn" type="submit" name="do" value="rollback" data-confirm="Go back to version ' . h($last['from']) . '?">Roll back to version ' . h($last['from']) . '</button></div>') . '</section>';
  page('Updates', $html);
}

// ---------------- languages: which are on, the default, and the owner's own wording (admin step 3) ----------------
if ($p === 'lang') {
  require __DIR__ . '/lib/site.php';
  $GLOBALS['ADMIN_CUR'] = 'lang';
  $s = site_read(); $on = $s['lang']['on'];
  $nm = fn($c) => LANG_ALL[$c]['name'] . ($c !== 'en' ? ' (' . LANG_ALL[$c]['en'] . ')' : '');
  $firstOther = array_values(array_diff($on, ['en']))[0] ?? 'en';
  $l = lang_code_ok($_GET['l'] ?? null) ? (string)$_GET['l'] : ($s['lang']['def'] !== 'en' ? $s['lang']['def'] : $firstOther);
  $q = mb_substr_safe(trim((string)($_GET['q'] ?? '')), 100); $f = in_array($_GET['f'] ?? '', ['mine', 'todo'], true) ? (string)$_GET['f'] : 'all';
  if ($l === 'en' && $f === 'todo') $f = 'all';
  $pg = max(1, (int)($_GET['pg'] ?? 1));
  $self = function (array $o = [], string $hash = '#tr') use ($l, $q, $f, &$pg): string {   // this view's address (by reference: $pg is clamped later)
    return './?' . http_build_query(array_filter(array_merge(['p' => 'lang', 'l' => $l, 'q' => $q, 'f' => $f === 'all' ? '' : $f, 'pg' => $pg > 1 ? $pg : ''], $o), fn($v) => $v !== '' && $v !== null)) . $hash; };
  $pack = lang_pack($l); $mine = lang_custom_read(ad_path('lang-' . $l . '.json'));
  $orig = fn(string $k) => $l === 'en' ? lang_split($k)[1] : ($pack[$k] ?? '');
  // line breaks typed in a box become spaces; NOT trimmed: some texts start or end with a space that joins them to the next part (" · issued {t}")
  $clean = function ($t) { if (!is_string($t)) return ''; $t = (string)preg_replace('/\s*[\r\n\t]+\s*/u', ' ', $t); return trim($t) === '' ? '' : $t; };
  $do = $post ? (string)($_POST['do'] ?? '') : '';

  if ($do === 'on') {                                                       // which languages visitors can pick, and the default
    $want = array_values(array_filter(array_keys(LANG_ALL), fn($c) => in_array($c, (array)($_POST['on'] ?? []), true)));
    $def = (string)($_POST['def'] ?? '');
    if (!$want) { flash('Keep at least one language switched on.'); go('./?p=lang'); }
    if (!in_array($def, $want, true)) { flash('The default language must be one of the languages that are switched on. Nothing was changed.'); go('./?p=lang'); }
    $was = $s['lang']; $new = site_clean_lang(['on' => $want, 'def' => $def]); $what = [];
    if ($x = array_diff($new['on'], $was['on'])) $what[] = 'switched on ' . implode(', ', array_map(fn($c) => LANG_ALL[$c]['en'], $x));
    if ($x = array_diff($was['on'], $new['on'])) $what[] = 'switched off ' . implode(', ', array_map(fn($c) => LANG_ALL[$c]['en'], $x));
    if ($new['def'] !== $was['def']) $what[] = 'default ' . LANG_ALL[$new['def']]['en'];
    if (!$what) { flash('Nothing was changed.'); go('./?p=lang'); }
    $s['lang'] = $new;
    if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go('./?p=lang'); }
    admin_log('Languages: ' . implode('; ', $what));
    flash('Saved. Visitors see it the next time they load the page.'); go('./?p=lang');
  }
  if ($do === 'tr' || $do === 'add') {                                     // own wording: a page of the list, or one new entry
    $known = array_flip(lang_keys()); $err = []; $warn = []; $chg = 0; $back = 0;
    if ($do === 'tr') {
      $ks = (array)($_POST['k'] ?? []); $ts = (array)($_POST['t'] ?? []);
      foreach ($ks as $i => $k) {
        if (!is_string($k) || (!isset($known[$k]) && !isset($mine[$k]))) continue;   // only texts the page uses (or added earlier)
        $t = $clean($ts[$i] ?? null);
        if ($t === '' || $t === $orig($k)) { if (isset($mine[$k])) { unset($mine[$k]); $back++; } continue; }
        if (($why = lang_check($k, $t)) !== '') { $err[$k] = [$t, $why]; continue; }
        if (($mine[$k] ?? null) === $t) continue;
        $mine[$k] = $t; $chg++; if ($m = lang_missing($k, $t)) $warn[$k] = $m;
      }
    } else {
      $k = trim($clean($_POST['en'] ?? null)); $t = trim($clean($_POST['tr'] ?? null));
      $why = $k === '' ? 'Type the English text exactly as the page shows it.' : (!preg_match('//u', $k) || lang_len($k) > 300 || preg_match('/[\x00-\x1F\x7F]/', $k) ? 'The English text is too long or has characters the page cannot show.' : lang_check($k, $t));
      if ($why !== '') { $_SESSION['ladd'] = ['en' => $k, 'tr' => $t, 'why' => $why]; flash('Not added: ' . $why); go($self([], '#add')); }
      if (count($mine) >= LANG_MAX_KEYS && !isset($mine[$k])) { flash('Not added: this language already has ' . LANG_MAX_KEYS . ' own entries.'); go($self([], '#add')); }
      if (($mine[$k] ?? null) !== $t) { $mine[$k] = $t; $chg++; if ($m = lang_missing($k, $t)) $warn[$k] = $m; }
    }
    $_SESSION['lerr'] = ['l' => $l, 'e' => $err, 'w' => $warn];
    if (!$chg && !$back) { flash($err ? 'Nothing was saved: please check the boxes marked below.' : 'Nothing was changed.'); go($do === 'add' ? $self(['q' => '', 'f' => 'mine', 'pg' => '']) : $self()); }
    if (!lang_save($l, $mine)) { flash('Could not save: is admin_data/ writable?'); go($self()); }
    $sum = implode(', ', array_filter([$chg ? $chg . ' changed' : '', $back ? $back . ' back to the original' : '']));
    admin_log('Translations (' . LANG_ALL[$l]['en'] . '): ' . ($do === 'add' ? 'added "' . mb_substr_safe($k, 60) . '"' : $sum));
    flash('Saved (' . $sum . '). Visitors see it the next time they load the page.' . ($err ? ' ' . count($err) . ' could not be saved: see the boxes marked below.' : ''));
    go($do === 'add' ? $self(['q' => '', 'f' => 'mine', 'pg' => '']) : $self());
  }
  if ($do === 'clear') {
    if (!$mine) { flash('There was nothing to remove.'); go($self(['q' => '', 'f' => '', 'pg' => ''])); }
    if (!lang_save($l, [])) { flash('Could not save: is admin_data/ writable?'); go($self()); }
    admin_log('Translations (' . LANG_ALL[$l]['en'] . '): removed all ' . count($mine) . ' own entries');
    flash('All your changes for ' . LANG_ALL[$l]['en'] . ' were removed; the original wording is back. (A copy was kept in admin_data/backups/.)'); go($self(['q' => '', 'f' => '', 'pg' => '']));
  }
  if (!$post && !empty($_GET['export'])) {                                  // download the own wording, e.g. to send it to the project for everyone
    header('Content-Type: application/json; charset=utf-8'); header('Content-Disposition: attachment; filename="translations-' . $l . '.json"');
    echo json_encode(['language' => $l, 'name' => LANG_ALL[$l]['en'], 'exported' => date('c'), 'texts' => (object)$mine], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); exit;
  }

  // ---- 1. languages on the site ----
  $rows = '';
  foreach (LANG_ALL as $c => $x) {
    $n = count(lang_custom_read(ad_path('lang-' . $c . '.json')));
    $info = $c === 'en' ? 'The original text' : count(lang_pack($c)) . ' texts translated (a draft, not yet checked by a native speaker)';
    $rows .= '<tr><td><label class="acshow"><input type="checkbox" name="on[]" value="' . $c . '"' . (in_array($c, $on, true) ? ' checked' : '') . '> <span lang="' . $c . '">' . h($x['name']) . '</span>'
      . ($c !== 'en' ? ' <span>' . h($x['en']) . '</span>' : '') . '<b class="aloff" aria-hidden="true">Off</b></label></td>'
      . '<td><label class="acshow"><input type="radio" name="def" value="' . $c . '"' . ($s['lang']['def'] === $c ? ' checked' : '') . '> <span class="asr">Default: ' . h($x['en']) . '</span><span aria-hidden="true">Default</span></label></td>'
      . '<td class="amuted">' . h($info) . ($n ? '; <a href="./?p=lang&amp;l=' . $c . '&amp;f=mine#tr">' . $n . ' changed by you</a>' : '') . '</td></tr>';
  }
  $html = '<p class="amuted">Choose the languages your visitors can pick, and improve any text in your own words.</p>'
    . '<section class="acard"><h2>Languages on your site</h2>'
    . '<p class="amuted">A visitor sees the language their browser asks for, when it is switched on here; everyone else sees the default language. Visitors can still change it with the language button in the header. With only one language switched on, that button is hidden.</p>'
    . '<form method="post" action="./?p=lang" class="alay">' . csrf_field() . '<input type="hidden" name="do" value="on">'
    . '<div class="atblwrap"><table class="atbl alangtbl"><thead><tr><th scope="col">Language</th><th scope="col">Default</th><th scope="col">Texts</th></tr></thead><tbody>' . $rows . '</tbody></table></div>'
    . '<div class="aactions"><button class="abtn aprimary" type="submit">Save languages</button></div></form></section>';

  // ---- 2. the editor ----
  $le = $_SESSION['lerr'] ?? null; unset($_SESSION['lerr']); if (($le['l'] ?? '') !== $l) $le = null;
  $errs = $le['e'] ?? []; $warns = $le['w'] ?? [];
  $keys = lang_keys(); $ks = array_flip($keys); foreach (array_keys($mine) as $k) if (!isset($ks[$k])) $keys[] = $k;
  $lo = function_exists('mb_strtolower') ? fn($x) => mb_strtolower($x, 'UTF-8') : fn($x) => strtolower($x);
  $qq = $lo($q);
  $list = array_values(array_filter($keys, function ($k) use ($f, $mine, $pack, $qq, $lo, $l, $errs) {
    if (isset($errs[$k])) return true;                                     // a box that could not be saved always stays in view
    if ($f === 'mine' && !isset($mine[$k])) return false;
    if ($f === 'todo' && (isset($pack[$k]) || isset($mine[$k]))) return false;
    return $qq === '' || str_contains($lo(lang_split($k)[1] . "\n" . ($pack[$k] ?? '') . "\n" . ($mine[$k] ?? '')), $qq);
  }));
  $per = 25; $pages = max(1, (int)ceil(count($list) / $per)); $pg = min($pg, $pages); $shown = array_slice($list, ($pg - 1) * $per, $per);
  $ctxName = ['uv' => 'UV level', 'aq' => 'air quality', 'road' => 'road chip', 'sev' => 'warning level', 'delay' => 'airport delays', 'warn' => 'warnings',
              'wxw' => 'forecast: weather', 'wxi' => 'forecast: strength', 'wxv' => 'forecast: pattern ({w} = the weather)', 'wxc' => 'forecast: clouds', 'pint' => 'hourly bars: strength'];
  $items = '';
  foreach ($shown as $i => $k) {
    [$ctx, $en] = lang_split($k); $o = $orig($k); $has = isset($mine[$k]); $e = $errs[$k] ?? null;
    $val = $e ? $e[0] : ($mine[$k] ?? $o); $id = 't' . $i;
    $rowsN = max(1, min(6, (int)ceil(lang_len($val ?: $en) / 70)));
    $note = '';
    if ($e) $note .= '<p class="aterr" id="' . $id . 'e"><b>Not saved:</b> ' . h($e[1]) . '</p>';
    if (!$e && isset($warns[$k])) $note .= '<p class="atwarn">Saved, but it leaves out {' . h(implode('}, {', $warns[$k])) . '}, so that value never shows.</p>';
    if ($has) $note .= '<p class="atmeta"><span class="atbadge">Your wording</span> ' . ($o !== '' ? 'Original: <span lang="' . $l . '">' . h($o) . '</span>' : ($l === 'en' ? '' : 'Not in the built-in translation.'))
      . ' <button type="button" class="abtn asmall" data-useorig="' . $id . '">' . ($o !== '' ? 'Use the original' : 'Clear') . '</button></p>';
    elseif ($l !== 'en' && !isset($pack[$k])) $note .= '<p class="atmeta">Not translated yet: the page shows the English.</p>';
    if (preg_match('/^\s|\s$/u', $en)) $note .= '<p class="atmeta">' . (preg_match('/^\s/u', $en) ? 'Starts' : 'Ends') . ' with a space (␣) that joins it to the text next to it'
      . ($o !== '' && !preg_match('/^\s|\s$/u', $o) ? '; this translation doesn&#39;t need one.' : ': keep it in your wording.') . '</p>';
    $items .= '<li class="atrow' . ($has ? ' amine' : '') . ($e ? ' aerrrow' : '') . '"><input type="hidden" name="k[' . $i . ']" value="' . h($k) . '">'
      . '<label class="aten" for="' . $id . '">' . ($ctx !== '' ? '<span class="atctx" title="This word is translated separately where it is used for: ' . h($ctxName[$ctx] ?? $ctx) . '">' . h($ctxName[$ctx] ?? $ctx) . '</span> ' : '') . '<span lang="en">' . preg_replace('/^ | $/', '<span class="atsp" title="space">␣</span>', h($en)) . '</span></label>'
      . '<textarea id="' . $id . '" name="t[' . $i . ']" lang="' . $l . '" rows="' . $rowsN . '" maxlength="' . LANG_MAX_LEN . '" data-orig="' . h($o) . '"' . ($e ? ' aria-invalid="true" aria-describedby="' . $id . 'e"' : '') . ($o === '' && $l !== 'en' ? ' placeholder="(shows the English)"' : '') . '>' . h($val) . '</textarea>'
      . $note . '</li>';
  }
  $tabs = ''; foreach (LANG_ALL as $c => $x) $tabs .= '<a class="abtn" href="./?p=lang&amp;l=' . $c . '#tr"' . ($c === $l ? ' aria-current="true"' : '') . ' lang="' . $c . '">' . h($x['name']) . (in_array($c, $on, true) ? '' : ' <span class="amuted">(off)</span>') . '</a>';
  $fl = ['all' => 'All texts', 'mine' => 'Changed by you'] + ($l !== 'en' ? ['todo' => 'Not translated yet'] : []);
  $pager = $pages > 1 ? '<nav class="apager" aria-label="Pages">' . ($pg > 1 ? '<a class="abtn" href="' . h($self(['pg' => $pg - 1])) . '">‹ Previous</a>' : '') . '<span class="amuted">Page ' . $pg . ' of ' . $pages . '</span>'
    . ($pg < $pages ? '<a class="abtn" href="' . h($self(['pg' => $pg + 1])) . '">Next ›</a>' : '') . '</nav>' : '';
  $add = $_SESSION['ladd'] ?? ['en' => '', 'tr' => '', 'why' => '']; unset($_SESSION['ladd']);
  $html .= '<section class="acard" id="tr"><h2>Translations</h2>'
    . '<p class="amuted">' . ($l === 'en' ? 'Reword any English text. ' : 'Improve the wording of any text. ') . 'Your wording is kept separately, so updating the project never overwrites it, and you can always go back to the original. Leave a box empty to use the original again.</p>'
    . '<nav class="aseg alangs" aria-label="Language to edit">' . $tabs . '</nav>'
    . '<form method="get" action="./" class="asearch" role="search"><input type="hidden" name="p" value="lang"><input type="hidden" name="l" value="' . $l . '">'
    . '<label>Find <input type="search" name="q" value="' . h($q) . '" placeholder="English or translated words" maxlength="100"></label>'
    . '<label>Show <select name="f">' . implode('', array_map(fn($k, $v) => '<option value="' . $k . '"' . ($k === $f ? ' selected' : '') . '>' . $v . '</option>', array_keys($fl), $fl)) . '</select></label>'
    . '<button class="abtn" type="submit">Search</button>' . ($q !== '' || $f !== 'all' ? '<a class="abtn" href="./?p=lang&amp;l=' . $l . '#tr">Show all</a>' : '') . '</form>'
    . '<p class="amuted" aria-live="polite">' . (count($list) ? count($list) . ' text' . (count($list) > 1 ? 's' : '') . ($pages > 1 ? ', showing ' . (($pg - 1) * $per + 1) . '–' . (($pg - 1) * $per + count($shown)) : '') : 'Nothing matches.') . '</p>'
    . ($shown ? '<form method="post" action="' . h($self()) . '" id="trform">' . csrf_field() . '<input type="hidden" name="do" value="tr"><ol class="atrlist">' . $items . '</ol>'
      . '<div class="aactions"><button class="abtn aprimary" type="submit">Save this page</button><a class="abtn" href="' . h($self()) . '">Undo changes</a></div></form>' : '')
    . $pager . '</section>'
    . '<section class="acard" id="add"><h2>Add a text that is not in the list</h2>'
    . '<p class="amuted">For example the name of your town or region in ' . h($l === 'en' ? 'other words' : LANG_ALL[$l]['en']) . '. Type the English exactly as the page shows it (capital letters and punctuation too).</p>'
    . '<form method="post" action="' . h($self([], '#add')) . '" class="aform">' . csrf_field() . '<input type="hidden" name="do" value="add">'
    . '<label>English text <input name="en" value="' . h($add['en']) . '" maxlength="300" required lang="en"></label>'
    . '<label>' . h($l === 'en' ? 'Your wording' : LANG_ALL[$l]['en']) . ' <input name="tr" value="' . h($add['tr']) . '" maxlength="' . LANG_MAX_LEN . '" required lang="' . $l . '"' . ($add['why'] !== '' ? ' aria-invalid="true"' : '') . '></label>'
    . '<button class="abtn" type="submit">Add</button></form></section>'
    . '<section class="acard"><h2>Your changes for ' . h(LANG_ALL[$l]['en']) . '</h2>'
    . ($mine ? '<p class="amuted">' . count($mine) . ' own entr' . (count($mine) > 1 ? 'ies' : 'y') . '. Download them to keep a copy, or to send them to the project so everyone gets the better wording.</p>'
      . '<div class="aactions"><a class="abtn" href="./?p=lang&amp;l=' . $l . '&amp;export=1">Download my changes</a>'
      . '<form method="post" action="' . h($self(['q' => '', 'f' => '', 'pg' => ''])) . '" class="ainline">' . csrf_field() . '<input type="hidden" name="do" value="clear"><button class="abtn" type="submit" data-confirm="Remove all ' . count($mine) . ' of your changes for ' . h(LANG_ALL[$l]['en']) . ' and go back to the original wording? (A copy is kept in admin_data/backups/.)">Remove all my changes</button></form></div>'
      : '<p class="amuted">None yet.</p>')
    . '</section>';
  page('Languages', $html);
}

// ---------------- the setup guide (admin/lib/setup.php, 2026-12-16) ----------------
if ($p === 'setup') { require __DIR__ . '/lib/setup.php'; wiz_run($post); }

// ---------------- keys: API keys, write-only (admin step 5) ----------------
if ($p === 'keys') {
  require_once __DIR__ . '/lib/keys.php';                                // services, tests and saving; shared with the setup guide and the Database page
  $GLOBALS['ADMIN_CUR'] = 'keys'; $SV = key_services();
  $do = $post ? (string)($_POST['do'] ?? '') : ''; $id = (string)($_POST['svc'] ?? '');
  if ($do === 'forgetall') { trust_forget(true); admin_log('Login: all remembered browsers forgotten'); flash('Done: every browser needs the 6-digit code again at its next login.'); go('./?p=keys'); }
  if ($do !== '' && !isset($SV[$id])) go('./?p=keys');
  if ($do === 'xwlim') {                                                     // Xweather limits (lib/xwplan.php): not a secret, so no authenticator code
    require_once __DIR__ . '/lib/site.php'; $s = site_read(); $was = $s['xw'];
    $cap = trim((string)($_POST['cap'] ?? '')); $s['xw'] = site_clean_xw(['over' => empty($_POST['never']), 'cap' => $cap === '' ? 0 : (int)preg_replace('/\D/', '', $cap)]);
    if ($s['xw'] == $was) { flash('Nothing changed.'); go('./?p=keys#xwlim'); }
    if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go('./?p=keys#xwlim'); }
    admin_log('Keys: Xweather limits: ' . ($s['xw']['over'] ? 'may go past the plan' : 'never goes past the plan') . ($s['xw']['cap'] ? ', own ceiling ' . $s['xw']['cap'] . ' a day' : ', no own ceiling'));
    flash('Saved. It applies to the next request.'); go('./?p=keys#xwlim');
  }
  if ($do === 'test') { [$ok, $m] = key_test($id); flash($m); $_SESSION['kres'] = [$id, $ok]; admin_log('Keys: tested the ' . $SV[$id]['name'] . ' key (' . ($ok ? 'accepted' : 'not accepted') . ')'); go('./?p=keys#k-' . $id); }
  if ($do === 'save' || $do === 'remove') {
    key_otp('./?p=keys#k-' . $id, 'Keys');
    $all = secrets_admin(true); $cur = (array)($all[$id] ?? []);
    if ($do === 'remove') {
      if (!$cur) { flash('No key was saved here.'); go('./?p=keys#k-' . $id); }
      unset($all[$id]);
      if (!ad_write('keys.json', $all)) { flash('Could not save: is admin_data/ writable?'); go('./?p=keys'); }
      admin_log('Keys: removed the ' . $SV[$id]['name'] . ' key saved here'); flash('Removed. The site now uses the key from ' . $SV[$id]['file'] . ', if it has one.');
      go('./?p=keys#k-' . $id);
    }
    [$ok, $m] = key_save($id, (array)($_POST['v'] ?? [])); if (!$ok) { flash($m); go('./?p=keys#k-' . $id); }
    [$ok, $m] = key_test($id); $_SESSION['kres'] = [$id, $ok];                   // check at once, so a wrong paste shows now, not when the forecast stops
    flash('Saved. ' . $m . ($ok ? '' : ' The new key is in use anyway; fix it here, or remove it to go back to the one in ' . $SV[$id]['file'] . '.')); go('./?p=keys#k-' . $id);
  }
  $res = $_SESSION['kres'] ?? null; unset($_SESSION['kres']);
  $mask = fn($v) => '•••• ' . h(substr($v, -4));
  $html = '<p class="amuted">The keys the site uses to fetch outside data. A key you type here is <b>never shown again</b> (only its last 4 characters, so you can tell which one is in use). '
    . 'It is kept on the server in <code>admin_data/keys.json</code>, which the web cannot open, and replaces the one in the settings file. Saving or removing a key asks for your authenticator code again.</p>';
  // Xweather's plan, read from its own answers, and the owner's two choices (release 1.4.0 item 5, lib/xwplan.php)
  $xwlim = function (): string {
    require_once dirname(__DIR__) . '/lib/cache.php'; $A = cache_limits('xweather'); [$wp, $wt] = xw_words($A, STATION_TZ); $C = $A['cfg'];
    return '<div class="xwlim" id="xwlim"><h3>Plan and limits</h3><dl class="akv"><dt>Your plan</dt><dd>' . h($wp) . '</dd><dt>Today</dt><dd>' . h($wt) . '</dd></dl>'
      . '<p class="ahint">Xweather sends its limits with every answer, so the site follows any plan by itself: a daily one as it is, a monthly one spread over the days left, so it never runs out early. Visitors\' places may use ' . round(XW_VIS * 100) . ' % of a day; the rest is kept for your own page.</p>'
      . '<form method="post" action="./?p=keys#xwlim">' . csrf_field() . '<input type="hidden" name="svc" value="xweather">'
      . '<label class="xwchk"><input type="checkbox" name="never" value="1"' . ($C['over'] ? '' : ' checked') . '><span><b>Never go past my plan</b> (recommended)<br><span class="amuted">Some paid plans go on past their limit, and Xweather bills what goes past it. Untick only if you want that.</span></span></label>'
      . '<label class="xwcap">Most a day <span class="amuted">(optional)</span> <input name="cap" inputmode="numeric" pattern="[0-9 ,.]*" maxlength="10" value="' . ($C['cap'] ? (int)$C['cap'] : '') . '" placeholder="no own ceiling"></label>'
      . '<p class="ahint">Empty = no ceiling of your own. While "Never go past my plan" is ticked it can only lower the day\'s share; untick it and this becomes the day\'s amount, also past the plan.</p>'
      . '<button class="abtn" type="submit" name="do" value="xwlim">Save the limits</button></form></div>';
  };
  foreach ($SV as $sid => $s) {
    $file = key_file_cfg($sid); $mine = (array)(secrets_admin()[$sid] ?? []); $rows = ''; $any = false;
    foreach ($s['fields'] as $f => $label) {
      $src = !empty($mine[$f]) ? ['here', $mine[$f]] : (key_real($file[$f] ?? '') ? ['file', $file[$f]] : ['none', '']);
      if ($src[0] !== 'none') $any = true;
      $rows .= '<div class="akrow"><span class="aname2">' . h($label) . '</span><span>' . ($src[0] === 'none' ? '<span class="ast ast-' . 'info' . '">Not set</span>'
          : '<code class="akmask" aria-label="ends in ' . h(substr($src[1], -4)) . '">' . $mask($src[1]) . '</code> <span class="amuted">' . ($src[0] === 'here' ? 'saved here' : 'from ' . h($s['file'])) . '</span>') . '</span>'
        . '<label class="akin"><span class="asr">New ' . h($label) . '</span><input type="password" name="v[' . $f . ']" autocomplete="new-password" spellcheck="false" autocapitalize="off" maxlength="4096" placeholder="New ' . h(strtolower($label)) . ' (empty = keep)"></label></div>';
    }
    $html .= '<section class="acard" id="k-' . $sid . '"><h2>' . h($s['name']) . '</h2><p class="amuted">' . h($s['what']) . ' <br>Where to find it: ' . h($s['get']) . '</p>'
      . '<ul class="aklinks">' . implode('', array_map(fn($l) => '<li><a href="' . h($l[1]) . '" target="_blank" rel="noopener noreferrer">' . h($l[0]) . '<span class="asr"> (opens in a new tab)</span> ↗</a></li>', $s['links'])) . '</ul>'
      . ($res && $res[0] === $sid ? '<p class="asum ast-' . ($res[1] ? 'ok' : 'bad') . '">' . ($res[1] ? 'Test passed' : 'Test failed: see the message above') . '</p>' : '')
      . '<form method="post" action="./?p=keys#k-' . $sid . '" class="akform">' . csrf_field() . '<input type="hidden" name="svc" value="' . $sid . '">' . $rows
      . '<div class="akfoot"><label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" placeholder="6 digits"></label>'
      . '<button class="abtn aprimary" type="submit" name="do" value="save">Save new key</button>'
      . ($any ? '<button class="abtn" type="submit" name="do" value="test" formnovalidate>Test the key in use</button>' : '')
      . (!empty($mine) ? '<button class="abtn" type="submit" name="do" value="remove" data-confirm="Remove the ' . h($s['name']) . ' key saved here? The site then uses the one in ' . h($s['file']) . ', if it has one.">Remove the key saved here</button>' : '')
      . '</div></form>' . ($sid === 'xweather' && $any ? $xwlim() : '') . '</section>';
  }
  $html .= '<p class="amuted">A key test makes one real request (Xweather counts it as one access). The logins of the databases are on the <a href="./?p=db">Database page</a>.</p>';
  $tl = trust_list(); $ti = trust_id();                                        // browsers that log in without the code (2027-01-02)
  $html .= '<section class="acard" id="trusted"><h2>Remembered browsers</h2><p class="amuted">They log in with the password alone for ' . TRUST_DAYS . ' days. Tick <b>Remember this browser</b> when you log in to add one. Saving keys and installing updates still ask for a code.</p>';
  if (!$tl) $html .= '<p>None: every login asks for a code.</p>';
  else { $html .= '<ul>'; foreach ($tl as $k => $x) $html .= '<li><b>' . h($x['br'] ?? '') . '</b>' . ($k === $ti ? ' (this browser)' : '') . ', until ' . h(st_time((int)$x['until'], 'j M Y')) . '</li>';
    $html .= '</ul><form method="post" action="./?p=keys">' . csrf_field() . '<div class="akfoot"><button class="abtn" type="submit" name="do" value="forgetall" data-confirm="Forget all remembered browsers? Each one needs a code again at its next login.">Forget all</button></div></form>'; }
  $html .= '</section>';
  page('Keys', $html);
}

// ---------------- the two databases: needed or not, connected or not, and their logins (owner's request 2026-12-17; they were on the Keys page) ----------------
// Opening the page really connects (db_check), so the badge is today's truth; a password is never shown. Both databases are always listed:
// without a station the history one says that it isn't needed and why, instead of being left out without a word.
// ---------------- station link: the address a station SENDS readings to (our own data interface; 2026-12-24, first step = test mode; lib/pushin.php, station-in.php) ----------------
// The results go to admin_data/push-live.json and are compared here with CumulusMX's own data/realtimegauges.txt. They are the weather page's
// live reading only when the Station page's source is 'link' (2026-12-27, STATION_SRC); else this is a test. Logging history is the next step.
// ---------------- move away from CumulusMX: one guided page of 5 steps (2026-12-27, admin/lib/movepage.php) ----------------
if ($p === 'move') {
  require_once __DIR__ . '/lib/movepage.php'; $GLOBALS['ADMIN_CUR'] = 'move';
  // the progress call (do=step) needs no session: closing it keeps other admin tabs from waiting
  if ($post) { $do = (string)($_POST['do'] ?? ''); if ($do === 'step') session_write_close(); mv_post($do); }
  page('Move from CumulusMX', mv_page());
}
// ---------------- phone alerts (release 1.6, 2026-12-31: admin/lib/alertspage.php, lib/alerts.php) ----------------
if ($p === 'alerts') {
  require_once __DIR__ . '/lib/alertspage.php'; $GLOBALS['ADMIN_CUR'] = 'alerts';
  if ($post) ap_post((string)($_POST['do'] ?? ''));
  page('Phone alerts', ap_page());
}
// ---------------- privacy: the contact shown on privacy.php (2026-12-31, admin/lib/privacypage.php) ----------------
if ($p === 'privacy') {
  require_once __DIR__ . '/lib/privacypage.php'; $GLOBALS['ADMIN_CUR'] = 'privacy';
  if ($post) pp_post();
  page('Privacy', pp_page());
}
// ---------------- uploads: the readings go on to PWSweather, Weather Underground and Windy (2026-12-29, admin/lib/uploadpage.php, lib/uploads.php) ----------------
if ($p === 'uploads') {
  if (!STATION_LIVE) go('./');
  require_once __DIR__ . '/lib/uploadpage.php'; $GLOBALS['ADMIN_CUR'] = 'uploads';
  if ($post) upl_post((string)($_POST['do'] ?? ''));
  page('Uploads', upl_page());
}
if ($p === 'link') {
  require_once dirname(__DIR__) . '/lib/pushin.php'; require_once __DIR__ . '/lib/histpage.php'; require_once __DIR__ . '/lib/linkcmp.php'; require_once dirname(__DIR__) . '/lib/rxcheck.php';
  $GLOBALS['ADMIN_CUR'] = 'link';
  // reception check (2026-12-29, lib/rxcheck.php): save the logger's address and ask at once, ask again, switch off; the answer is shown in its own card
  if ($post && in_array($_POST['do'] ?? '', ['rx', 'rxoff'], true)) {
    $say = fn(string $t, bool $ok = true) => $_SESSION['rxmsg'] = [$t, $ok];
    if ($_POST['do'] === 'rxoff') { @unlink(ad_path('logger.json')); @unlink(ad_path('rxcheck.json')); admin_log('Station link: switched the reception check off'); $say('Switched off.'); go('./?p=link#plrx'); }
    $ip = rx_ip((string)($_POST['ip'] ?? ''));
    if ($ip === '') $say('That isn\'t an address on a home network. It looks like 192.168.1.50 (four numbers with dots).', false);
    elseif ($ip !== rx_set() && !rx_wr('logger.json', ['ip' => $ip])) $say('Could not save: is admin_data/ writable?', false);
    else {
      if ($ip !== ($_SESSION['rxip'] ?? '')) { admin_log('Station link: reception check on'); $_SESSION['rxip'] = $ip; }
      if (STATION_SRC !== 'link') $say('Saved. The check starts when the site reads your station directly.');
      elseif (rx_cmx()) $say('Saved, but not asked: CumulusMX is running and uses the same logger. The check starts once CumulusMX is stopped.', false);
      else { $a = rx_now($ip); if ($a === null) $say('Saved. It is being asked right now; reload in a moment.');
        elseif (isset($a['v'])) $say('It works: ' . number_format($a['v'][0]) . ' packets received and ' . number_format($a['v'][1]) . ' missed today' . (array_sum(array_slice($a['v'], 0, 2)) ? ' (' . number_format($a['v'][0] / ($a['v'][0] + $a['v'][1]) * 100, 1) . ' %)' : '') . '. The Status page shows it from now on.');
        else $say('Saved, but no answer this time. ' . rx_why(rx_rd('rxcheck.json')) . ' The site tries again every 15 minutes.', false); }
    }
    go('./?p=link#plrx');
  }
  if ($post) {
    $do = (string)($_POST['do'] ?? ''); $had = (bool)push_key();
    if ($do === 'make') { if (!push_make()) { flash('Could not save: is admin_data/ writable?'); go('./?p=link#plk'); }
      admin_log($had ? 'Station link: made a new receiving address (the old one stopped working)' : 'Station link: made a receiving address');
      flash($had ? 'Made a new address. The old one no longer works: put the new one into your station or CumulusMX.' : 'Made. Now give the address to your station or CumulusMX (steps below).'); }
    elseif ($do === 'off') { push_off(); admin_log('Station link: switched the receiving address off'); flash('Switched off. The address no longer works and the received readings were deleted.' . (STATION_SRC === 'link' ? ' The weather page now uses CumulusMX\'s file while it still uploads one; choose CumulusMX on the Station page to make that permanent.' : '')); }
    go('./?p=link#plk');
  }
  $K = push_key(); $I = push_read('push-in.json'); $O = push_read('push-live.json');
  $base = (admin_https() ? 'https' : 'http') . '://' . preg_replace('/[^A-Za-z0-9.:\[\]-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'your-site')) . rtrim(str_replace('\\', '/', dirname(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php')))), '/') . '/';
  $cmOn = STATION_SRC !== 'link' || rx_cmx() > 0;                      // once the site reads the station itself and CumulusMX is off, its last file is only old figures: nothing to compare with
  $html = '<p class="amuted">Many weather stations can\'t write files like CumulusMX does, but they can <b>send</b> their readings to an address. This page gives your site such an address. The site then works out the rest itself: today\'s highs and lows, average wind and gusts, wind run, the wind rose, pressure trend, rain for the month and year, feels-like and so on.</p>'
    . (STATION_SRC === 'link'
      ? '<div class="acall"><span class="acic" aria-hidden="true">i</span><div><p><b>In use.</b> The weather page shows the readings that arrive here (chosen on the <a href="./?p=station">Station page</a>). ' . ($cmOn ? 'CumulusMX is still running: its figures are compared below, and the page uses them if nothing arrives here for 5 minutes.' : '') . '</p></div></div>'
      : '<div class="acall"><span class="acic" aria-hidden="true">i</span><div><p><b>Test mode.</b> What arrives here is only compared with CumulusMX\'s own figures below. The weather page keeps using CumulusMX, so nothing visitors see changes. When the figures look right, choose <b>Sending directly</b> on the <a href="./?p=station">Station page</a>.</p></div></div>');
  // the address
  $html .= '<section class="acard" id="plk"><h2>Receiving address</h2>';
  if (!$K) $html .= '<p>Make a secret address first. Only senders that know it can deliver readings.</p><form method="post" action="./?p=link#plk">' . csrf_field() . '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="make">Make a receiving address</button></div></form>';
  else {
    $url = $base . 'station-in.php?k=' . $K['key'];
    $html .= '<div class="wzcmd"><code id="plurl">' . h($url) . '</code><button type="button" class="abtn asmall" data-copy="plurl">Copy</button></div>'
      . '<p class="ahint">Made ' . h(ago_txt((int)$K['made'])) . '. This is the address as you opened this page: a station or computer on your home network can use it as it is. Keep it private; if it gets out, make a new one.</p>'
      . '<form method="post" action="./?p=link#plk">' . csrf_field() . '<div class="akfoot"><button class="abtn" type="submit" name="do" value="make" data-confirm="Make a new address? The current one stops working at once.">Make a new address</button>'
      . '<button class="abtn" type="submit" name="do" value="off" data-confirm="Switch the receiving address off? It stops working at once and the test results are deleted.">Switch off</button></div></form>';
  }
  $html .= '</section>';
  if ($K) {
    // what arrived
    $fmtN = ['wfl' => 'WiFiLogger (Davis console)', 'ecowitt' => 'Ecowitt format', 'wu' => 'Weather Underground format', 'plain' => 'CumulusMX template (plain names)', 'other' => 'Unknown format'];
    $at = (int)($I['at'] ?? 0); $fresh = $at && time() - $at < 600;
    $html .= '<section class="acard" id="plin"><h2>Readings received</h2><p class="wzres"><span class="ast ast-' . ($fresh ? 'ok' : ($at ? 'warn' : 'info')) . '">' . ($fresh ? 'Arriving' : ($at ? 'Stopped' : 'Nothing yet')) . '</span> <span>'
      . ($at ? 'Last reading ' . h(ago_txt($at)) . ', ' . h($fmtN[$I['fmt'] ?? 'other'] ?? '') . '. ' . (int)($I['c'] ?? 0) . ' today.' : 'Waiting for the first reading.') . '</span></p>'
      . (!empty($I['bad']) && time() - (int)$I['bad'] < 86400 ? '<p class="ahint">A reading with a wrong or missing code arrived ' . h(ago_txt((int)$I['bad'])) . ' and was refused. Check the address in your station or CumulusMX.</p>' : '')
      . (!empty($I['empty']) && (int)$I['empty'] >= $at ? '<p class="ahint">The last message had the right code but no readings this site recognises. The list below shows what came.</p>' : '')
      . (!empty($I['f']) ? '<details class="adet amethod"><summary>What the last message contained</summary><dl class="akv">' . implode('', array_map(fn($k, $v) => '<dt><code>' . h($k) . '</code></dt><dd>' . h($v) . '</dd>', array_keys($I['f']), $I['f'])) . '</dl><p class="ahint">The code and the station\'s own ID and password are never kept.</p></details>' : '')
      . (($RW = array_values(array_filter(push_read('push-raw.json'), 'is_array'))) ? '<details class="adet amethod"><summary>The last ' . count($RW) . ' messages exactly as they came</summary><p class="ahint">Useful when a station sends in a format this page doesn\'t recognise yet. The code, passwords, keys and the device\'s own addresses are blanked (•).</p>'
        . implode('', array_map(fn($x) => '<p><b>' . h(ago_txt((int)($x['at'] ?? 0))) . '</b>: ' . (!empty($x['ok']) ? 'accepted' : 'refused (wrong or missing code)') . ', ' . h($x['m'] ?? '') . ($x['ct'] ?? '' ? ', ' . h($x['ct']) : '') . '</p>'
          . ($x['q'] ?? '' ? '<pre class="asql">' . h($x['q']) . '</pre>' : '') . ($x['b'] ?? '' ? '<pre class="asql">' . h($x['b']) . '</pre>' : ''), $RW)) . '</details>' : '')
      . '<p><a class="abtn asmall" href="./?p=link#plin">Refresh</a></p></section>';
    // the comparison
    $cmx = json_decode((string)@file_get_contents(station_cmx_file()), true);
    if ($O && $cmOn) {
      $LC = link_cmp($O, $cmx); $cu = $LC['cu']; $tr = $LC['tr'];   // admin/lib/linkcmp.php
      $html .= '<section class="acard" id="plcmp"><h2>Compared with CumulusMX</h2>'
        . ($cu ? '<p class="ahint">CumulusMX\'s file is from ' . h($cmx['date'] ?? '?') . ', the received reading from ' . h($O['date'] ?? '?') . ' (station time). Readings a few seconds apart can differ a little, especially wind: <b>Expected</b> marks a single-moment reading (wind now, 10-minute gust, direction now, 10-minute range, solar now) that differs because the two caught different gusts or clouds, and wind chill while the average wind is near the speed where it starts. ' . (($I['fmt'] ?? '') === 'wfl' ? 'Today\'s highs and lows come from the console itself, so they can be compared at once; wind run, sunshine and the wind rose start at the first reading received today. Rain this year is worked out here from the first day received: the console\'s own year total isn\'t used, because its rain year can start in any month.' : 'Highs, lows and totals start at the first reading received today, so they are only comparable on the first full day.') . ' The 10-minute direction range is usually a little narrower here: CumulusMX sees the console\'s reading every 2.5 seconds, this site only what is sent.</p>'
          : '<p class="ahint">CumulusMX\'s own file (data/realtimegauges.txt) can\'t be read, so only the received figures are shown.</p>')
        . '<div class="atblwrap"><table class="fctbl plcmp"><thead><tr><th scope="col">Reading</th><th scope="col">CumulusMX</th><th scope="col">Received here</th><th scope="col">Difference</th></tr></thead><tbody>' . $tr . '</tbody></table></div></section>';
    }
    if (($I['fmt'] ?? '') === 'wfl') {
      $ipS = rx_set(); $ipL = rx_ip((string)($I['ip'] ?? '')); $rx = rx_rd('rxcheck.json'); $rm = $_SESSION['rxmsg'] ?? null; unset($_SESSION['rxmsg']);
      $html .= '<section class="acard" id="plrx"><h2>Reception check</h2><p>Every 15 minutes the site asks the console, through the WiFiLogger, how many of the outdoor sensors\' radio messages it received and missed today. The figures appear in the console chip on the <a href="./">Status page</a>. The question only reads and takes a few seconds.</p>'
        . ($rm ? '<p class="acall ' . ($rm[1] ? 'mvok' : 'acall-warn') . ' mvmsg" role="status"><span class="acic" aria-hidden="true">' . ($rm[1] ? '✓' : '!') . '</span><span>' . h($rm[0]) . '</span></p>' : '')
        . (rx_cmx() ? '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>Waiting: CumulusMX is running.</b></p><p>Only one program at a time can use the logger, so the site doesn\'t ask while CumulusMX runs. Stop CumulusMX, and the check goes on by itself.</p></div></div>' : '') . '<p class="wzres"><span class="ast ast-' . ($ipS === '' ? 'info">Off' : (!empty($rx['err']) ? 'warn">No answer' : (!empty($rx['at']) ? 'ok">On' : 'info">Waiting'))) . '</span> <span>' . ($ipS === '' ? 'Save the logger\'s address to switch it on.' : (!empty($rx['at']) ? 'Last answer ' . h(ago_txt((int)$rx['at'])) . '.' : 'No answer yet.') . (!$rm && !empty($rx['err']) ? ' ' . h(rx_why($rx)) : '')) . '</span></p>'
        . '<form method="post" action="./?p=link#plrx" class="akform">' . csrf_field() . '<div class="stgrid"><div class="stf"><label for="rxip">Address of the logger on your home network</label><input id="rxip" type="text" name="ip" required autocomplete="off" spellcheck="false" maxlength="15" placeholder="192.168.1.50" value="' . h($ipL !== '' && ($ipS === '' || !empty($rx['err'])) ? $ipL : $ipS) . '"></div></div>'
        . ($ipS === '' && $ipL !== '' ? '<p class="ahint">Filled in from the logger\'s own messages.</p>' : '')
        . '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="rx">' . ($ipS === '' ? 'Switch on and ask now' : 'Save and ask now') . '</button>' . ($ipS !== '' ? '<button class="abtn" type="submit" name="do" value="rxoff">Switch off</button>' : '') . '</div></form>'
        . '<p class="ahint">This works only when the web server is on the same home network as the logger. While another program, such as CumulusMX or WeatherLink, is connected to the logger, the check gets no answer.</p></section>';
    }
    $html .= hist_section();                                             // our own history: tables, rows, copy of CumulusMX's, day-by-day comparison (admin/lib/histpage.php)
    // how to send
    $tpl = $base . 'station-in.php?k=' . $K['key'] . '&tunit=<#tempunitnodeg>&wunit=<#windunit>&punit=<#pressunit>&runit=<#rainunit>&temp=<#temp rc=y>&hum=<#hum>&dew=<#dew rc=y>&wlatest=<#wlatest rc=y>&wgust=<#wgust rc=y>&bearing=<#bearing>&press=<#press rc=y>&rfall=<#rfall rc=y>&rrate=<#rrate rc=y>&solarrad=<#SolarRad>&uv=<#UV rc=y>';
    $html .= '<section class="acard" id="plcmx"><h2>Sending from CumulusMX</h2><p>CumulusMX can send its readings with its <b>Custom HTTP</b> upload. The line below sends only what a weather station\'s console would, so the test shows how well this site works out the rest by itself.</p>'
      . '<div class="wzcmd"><code id="pltpl">' . h($tpl) . '</code><button type="button" class="abtn asmall" data-copy="pltpl">Copy</button></div>'
      . '<ol class="asteps"><li>In CumulusMX open <b>Settings → Third Party Uploads → Custom HTTP</b>.</li>'
      . '<li>Open <b>Custom HTTP call - Seconds Interval</b> and tick <b>Enabled</b>.</li>'
      . '<li>Under <b>HTTP URLs</b>: paste the line above into the <b>URL</b> box. Leave <b>Use POST rather than GET</b> unticked (either works, GET is simpler). Set <b>Interval (seconds)</b> to <b>30</b> (a typical station sends every 16 to 60 seconds).</li>'
      . '<li>Press <b>Save</b>. Within a minute "Readings received" above shows <b>Arriving</b>, and the comparison appears.</li></ol>'
      . '<p class="ahint">Your real data keeps coming from CumulusMX\'s files as before. To stop the test, untick Enabled in CumulusMX or switch the address off here.</p></section>'
      . '<section class="acard" id="plwfl"><h2>Sending from a WiFiLogger</h2><p>A <b>WiFiLogger</b> or <b>WiFiLogger2</b> in a Davis console can send its readings, including the console\'s own highs and lows for the day, straight to this site.</p>'
      . '<div class="wzcmd"><code id="plwurl">' . h($base . 'station-in.php/' . $K['key']) . '</code><button type="button" class="abtn asmall" data-copy="plwurl">Copy</button></div>'
      . '<ol class="asteps"><li>Open the logger\'s own page in a browser (its address on your home network) and go to <b>Setup → Custom Export Setup</b>.</li>'
      . '<li>Under <b>HTTP -&gt; PHP -&gt; MySQL export settings</b>: set <b>Mode</b> to <b>WFLEXP JSON</b>, paste the address above into <b>Your Server</b> and set <b>Interval</b> to <b>60</b> seconds. The logger can only send to the normal web port: an address with <code>:port</code> in it doesn\'t work.</li>'
      . '<li>Press <b>Save</b>. Within a minute or two "Readings received" above shows <b>Arriving</b>. If it says the format isn\'t recognised, open "The last messages exactly as they came".</li></ol>'
      . '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>Is CumulusMX connected to the same logger?</b></p><p>With the logger\'s <b>TCP Port</b> setting on <b>Pause</b> (System page), a connected CumulusMX stops all of the logger\'s own work: its readings freeze and it sends nothing. In CumulusMX, set <b>Settings → Station settings → Davis VP/VP2/Vue → TCP/IP settings → Disconnect period</b> to <b>10</b>: once a minute CumulusMX then lets go for 10 seconds and the logger takes its turn.</p></div></div>'
      . '<p class="ahint">Only one sender at a time: switch CumulusMX\'s Custom HTTP test off while the logger sends, or the two mix in the results.</p></section>'
      . '<section class="acard"><h2>Other stations</h2><dl class="akv">'
      . '<dt>Ecowitt and similar</dt><dd>In the WS View Plus or Ecowitt app: <b>Customized</b>, protocol <b>Ecowitt</b>, server = your site\'s name, path = <code>' . h(parse_url($base, PHP_URL_PATH) . 'station-in.php/' . $K['key']) . '</code>, port 80, every 60 seconds. These consoles can only send plain http, not https.</dd>'
      . '<dt>Weather Underground style</dt><dd>Ambient\'s custom server, WeeWX, Meteobridge and others: send to the address above; the code may also go in the password field.</dd></dl>'
      . '<p class="ahint">Readings from outside your home network need your site\'s public address instead of the one shown here.</p></section>';
  }
  page('Station link', $html);
}

// ---------------- scheduled task: how it runs, the command, and the outside timer's secret address (2026-12-24, release 1.4.0; lib/tick.php, tick.php) ----------------
if ($p === 'task') {
  require_once dirname(__DIR__) . '/lib/health.php'; require_once dirname(__DIR__) . '/lib/tick.php'; require_once __DIR__ . '/lib/setup.php'; require_once __DIR__ . '/lib/site.php';
  $GLOBALS['ADMIN_CUR'] = 'task';
  if ($post) {
    $do = (string)($_POST['do'] ?? ''); $had = (bool)tick_read();
    if ($do === 'make') { if (!tick_make()) { flash('Could not save: is admin_data/ writable?'); go('./?p=task#tick'); }
      admin_log($had ? 'Scheduled task: made a new outside timer address (the old one stopped working)' : 'Scheduled task: made an outside timer address');
      flash($had ? 'Made a new address. The old one no longer works: paste the new one into your timer service.' : 'Made. Now paste the address into a timer service (steps below).'); }
    elseif ($do === 'off') { tick_off(); admin_log('Scheduled task: switched the outside timer address off'); flash('Switched off. The address no longer works; also delete the job in your timer service.'); }
    go('./?p=task#tick');
  }
  $HS = health_state(); $ts = task_state($HS); $ev = $ts['every']; $tk = tick_read();
  $when = fn(int $t) => $t ? ago_txt($t) : 'never';
  $badge = ['none' => ['info', 'Not running yet'], 'ok' => [$ev > 330 ? 'warn' : 'ok', $ev > 330 ? 'Runs rarely' : 'Runs'], 'late' => ['warn', 'Late'], 'stopped' => ['bad', 'Stopped']][$ts['state']];
  $html = '<p class="amuted">One small program, <code>tools/every_minute.php</code>, should run every minute. It notices problems, keeps the ' . (STATION_LIVE ? 'lightning log, ' : '') . 'airport and station lists up to date, and sends the Discord messages. The weather page works without it, but those parts then stand still.</p>'
    . '<section class="acard"><h2>How it runs now</h2><p class="wzres"><span class="ast ast-' . $badge[0] . '">' . $badge[1] . '</span> <span>' . ($ts['ran'] ? 'Last run ' . ago_txt($ts['ran']) . ($ev ? ', ' . task_every_txt($ev) : '') . '.' : 'It hasn\'t run yet.') . '</span></p>'
    . '<dl class="akv"><dt>By your server\'s own task</dt><dd>Last run ' . h($when((int)($HS['cliat'] ?? 0))) . '</dd><dt>By the outside timer</dt><dd>' . ($tk ? 'Last run ' . h($when((int)($HS['webat'] ?? 0))) : 'Not set up') . '</dd></dl>'
    . ($ev > 330 ? '<p class="ahint">Your host runs it only ' . h(task_every_txt($ev)) . '. Many shared hosts do that, whatever you choose in their control panel. An outside timer (below) can run it every minute.</p>' : '') . '</section>';
  // the outside timer
  $seo = site_read()['seo']; $pubu = $seo['url'] !== '' ? $seo['url'] : (string)(seo_seen()['url'] ?? '');
  $html .= '<section class="acard" id="tick"><h2>Outside timer <span class="amuted wzopt">optional</span></h2>'
    . '<p>A free timer service on the internet, such as <b>cron-job.org</b>, can open a secret address of your site every minute, and the site then runs the task. Useful when your host runs it only every 15 minutes. Your host\'s own task can stay as it is: the two never run at the same time.</p>';
  if (!$tk) $html .= '<form method="post" action="./?p=task#tick">' . csrf_field() . '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="make">Make a timer address</button></div></form>';
  else {
    $url = ($pubu !== '' ? rtrim($pubu, '/') . '/' : 'https://your-site-address/') . 'tick.php?k=' . $tk['key'];
    if ($pubu === '') $html .= '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>This page doesn\'t know your site\'s public address yet.</b> Type it on the <a href="./?p=seo">Search</a> page, or replace the beginning of the address below with it.</p></div></div>';
    $html .= '<div class="wzcmd"><code id="tkurl">' . h($url) . '</code><button type="button" class="abtn asmall" data-copy="tkurl">Copy</button></div>'
      . '<p class="ahint">Made ' . h(ago_txt((int)$tk['made'])) . '. Keep it private: anyone who has it can make your site run its checks (at most once a minute, nothing else). If it gets out, make a new one.</p>'
      . '<details class="adet amethod"' . (empty($HS['webat']) ? ' open' : '') . '><summary>How to set up cron-job.org (free)</summary><ol class="asteps">'
      . '<li>Make an account at <a href="https://cron-job.org" target="_blank" rel="noopener noreferrer">cron-job.org<span class="asr"> (opens in a new tab)</span> ↗</a> and confirm your email.</li>'
      . '<li>Press <b>Create cronjob</b>. Title: for example "Weather site". URL: paste the address above.</li>'
      . '<li>Execution schedule: <b>Every 1 minute</b>. Press <b>Create</b>.</li>'
      . '<li>Within a few minutes, "By the outside timer" above shows a run. The timer service only sees "OK"; nothing else about your site.</li></ol>'
      . '<p class="ahint">Other timer services work the same way: they only need to open the address once a minute (a plain GET request).</p></details>'
      . '<form method="post" action="./?p=task#tick">' . csrf_field() . '<div class="akfoot"><button class="abtn" type="submit" name="do" value="make" data-confirm="Make a new address? The current one stops working at once, so the timer service needs the new one.">Make a new address</button>'
      . '<button class="abtn" type="submit" name="do" value="off" data-confirm="Switch the outside timer off? The address stops working at once.">Switch off</button></div></form>';
  }
  $html .= '</section>';
  // the server's own task
  $root = dirname(__DIR__); $ds = DIRECTORY_SEPARATOR; $q = fn(string $x) => preg_match('/^[\w.\/:\\\\-]+$/', $x) ? $x : '"' . $x . '"'; $cmd = $q(wiz_php()) . ' ' . $q($root . $ds . 'tools' . $ds . 'every_minute.php');
  $html .= '<section class="acard"><h2>Your server\'s own task</h2><p>In your host\'s <b>Cron Jobs</b> page (or the NAS\'s <b>Task Scheduler</b>, as root), every minute or as often as it allows:</p>'
    . '<div class="wzcmd"><code id="tkcmd">' . h($cmd) . '</code><button type="button" class="abtn asmall" data-copy="tkcmd">Copy</button></div>'
    . '<p class="ahint">On rented web space add <code>&gt;/dev/null 2&gt;&amp;1</code> at the end, so the host doesn\'t email you every minute. The installation guide has the details.</p></section>';
  page('Scheduled task', $html);
}

// ---------------- backup: the admin area's settings as one file, and restoring them (2026-12-24, release 1.4.0; admin/lib/backup.php) ----------------
if ($p === 'backup') {
  require_once __DIR__ . '/lib/keys.php'; require_once __DIR__ . '/lib/backup.php'; require_once __DIR__ . '/lib/dbbackup.php'; require_once __DIR__ . '/lib/cloudpage.php';
  $GLOBALS['ADMIN_CUR'] = 'backup'; $to = './?p=backup#bkr'; $say = fn(string $t, bool $ok = false) => bk_say('bkr', $t, $ok);
  if (!$post && in_array($_GET['db'] ?? '', ['own', 'cumulus'], true)) bk_say('bkdb', dbk_send($_GET['db']), false);
  if (!$post && is_string($_GET['copy'] ?? null)) bk_say('bkset', dbk_send_copy($_GET['copy']), false);   // a database as .sql.gz (2026-12-29); comes back only with the reason it failed
  if (!$post && isset($_GET['dl'])) {                                  // the file itself (no secrets in it)
    admin_log('Backup: downloaded the settings file'); $J = ad_read('dbbackup.json') ?? []; $J['settings'] = ['at' => time(), 'h' => bk_set_hash()]; ad_write('dbbackup.json', $J);
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    header('Content-Disposition: attachment; filename="weather-settings-' . (new DateTime('now', new DateTimeZone(STATION_TZ)))->format('Y-m-d') . '.json"'); echo bk_file(); exit;
  }
  if ($post) {
    $do = (string)($_POST['do'] ?? '');
    if ($do === 'dbset') dbk_post();                                     // weekly copy and reminder (admin/lib/dbbackup.php)
    if (in_array($do, ['clstart', 'clfin', 'clstop', 'clnow', 'clend'], true)) cl_post($do);   // Dropbox / Google Drive (admin/lib/cloudpage.php)
    if ($do === 'cancel') { unset($_SESSION['bk']); go($to); }
    if ($do === 'read') {
      $f = $_FILES['f'] ?? null; $e = is_array($f) ? (int)($f['error'] ?? 4) : 4;
      if ($e === UPLOAD_ERR_NO_FILE) $say('Choose the settings file first.');
      if ($e === UPLOAD_ERR_OK && is_uploaded_file((string)$f['tmp_name']) && (preg_match('/\.(sql|gz)$/i', (string)$f['name']) || file_get_contents((string)$f['tmp_name'], false, null, 0, 2) === "\x1f\x8b")) $say('That is a weather history file, not a settings file. It goes back through phpMyAdmin: see "Restore the weather history" above. Nothing was changed.');
      if ($e === UPLOAD_ERR_INI_SIZE || $e === UPLOAD_ERR_FORM_SIZE || (int)($f['size'] ?? 0) > BK_MAX) $say('The file is too large to be a settings file from this site.');
      if ($e !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) $say('The file could not be read (upload error ' . $e . '). Try again.');
      [$bk, $why] = bk_parse((string)file_get_contents((string)$f['tmp_name']));
      if (!$bk) $say($why . ' Nothing was changed.');
      $_SESSION['bk'] = $bk; go($to);
    }
    if ($do === 'restore') {
      $bk = $_SESSION['bk'] ?? null; if (!is_array($bk)) $say('Read the settings file again first.');
      $pick = array_map('strval', (array)($_POST['part'] ?? [])); if (!$pick) $say('Tick at least one part to restore. Nothing was changed.');
      key_otp($to, 'Backup');
      [$did, $err] = bk_apply($bk, $pick); unset($_SESSION['bk']);
      if ($did) admin_log('Backup: restored ' . implode(', ', $did) . ' from a settings file' . ($bk['made'] !== '' ? ' made ' . substr($bk['made'], 0, 10) : ''));
      $say(($did ? 'Restored: ' . implode(', ', $did) . '. The weather page shows it the next time it is loaded. The settings before are kept in admin_data/backups/.' : 'Nothing needed restoring.') . ($err ? ' ' . implode(' ', $err) : '')
        . (in_array('Discord', $did, true) ? ' Discord channels without a link here say "Link no longer works": open their Settings and use "Replace the link".' : ''), !$err);
    }
    go($to);
  }
  $html = bk_top() . dbk_cards();
  $html .= '<h2 class="bkh" id="bks">Settings</h2><section class="acard"><h3>Download the settings</h3><p>One small file with the layout, look, languages and your own wording, the notice, search, forecast source, Xweather limits, station and Discord settings.</p>'
    . '<div class="akfoot bkgo"><a class="abtn aprimary" href="./?p=backup&amp;dl=1" download>Download the settings file</a></div>'
    . '<details class="adet amethod"><summary>What isn\'t in it</summary><p>Nothing secret: no password or authenticator key, no API keys or database logins, no Discord links, no cloud connections, no weather-site passwords (Uploads page), no timer address. Those are typed again on a new server.</p><p>No weather readings, and no logs, visitor counts, feedback or forecast check either.</p>'
    . '<p>Each change made in the admin area also keeps the file before it in <code>admin_data/backups/</code> (the newest 20 of each), on the server itself.</p></details></section>';
  $html .= '<section class="acard" id="bkr"><h3>Restore the settings</h3>' . bk_msg('bkr');
  $bk = $_SESSION['bk'] ?? null;
  if (!is_array($bk)) $html .= '<p>Puts back the settings from a <b>settings file</b> (<code>weather-settings-….json</code>), downloaded here or from your cloud folder. Your weather history isn\'t touched.</p><p class="ahint">Nothing changes yet: the next step shows what is in the file, and you choose what to put back.</p>'
    . '<form method="post" action="./?p=backup#bkr" enctype="multipart/form-data" class="akform">' . csrf_field() . '<input type="hidden" name="do" value="read">'
    . '<div class="stgrid"><div class="stf"><label for="bkf">Settings file</label><input id="bkf" type="file" name="f" accept=".json,application/json" required></div></div>'
    . '<div class="akfoot"><button class="abtn aprimary" type="submit">Show what is in it</button></div></form>';
  else {
    $D = bk_diff($bk); $made = ''; try { $made = $bk['made'] !== '' ? (new DateTime($bk['made']))->setTimezone(new DateTimeZone(STATION_TZ))->format('j M Y, H:i') : ''; } catch (Throwable $e) {}
    $B = ['change' => ['warn', 'Will change'], 'same' => ['ok', 'Same as now'], 'none' => ['info', 'Not in the file'], 'bad' => ['bad', 'Can\'t be used']]; $any = false; $rows = '';
    foreach (BK_PARTS as $k => [$nm, $what]) { [$st, $txt] = $D[$k]; $on = $st === 'change'; $any = $any || $on;
      $rows .= '<label class="aopt"><input type="checkbox" name="part[]" value="' . $k . '"' . ($on ? ' checked' : ' disabled') . '> <span><b>' . h($nm) . '</b> <span class="ast ast-' . $B[$st][0] . '">' . $B[$st][1] . '</span>'
        . '<span class="ahint">' . h(ucfirst($what)) . '.' . (in_array($txt, ['Same as now.', 'Not in the file.'], true) ? '' : ' ' . h($txt)) . '</span></span></label>'; }
    $html .= '<p class="wzres"><span class="ast ast-info">Read</span> <span>Settings file' . ($bk['from'] !== '' ? ' from <b>' . h($bk['from']) . '</b>' : '') . ($made !== '' ? ', saved ' . h($made) : '') . '. Untick what you want to keep as it is now.</span></p>'
      . '<form method="post" action="./?p=backup#bkr" class="akform">' . csrf_field() . '<fieldset class="bkparts"><legend class="asr">Parts to restore</legend><div class="aopts">' . $rows . '</div></fieldset>'
      . ($any ? '<p class="ahint">The settings here now are copied to <code>admin_data/backups/</code> first.</p><div class="akfoot"><label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label>'
        . '<button class="abtn aprimary" type="submit" name="do" value="restore">Restore</button><button class="abtn" type="submit" name="do" value="cancel" formnovalidate>Cancel</button></div>'
        : '<p>Everything in this file is the same as now (or not in it), so there is nothing to restore.</p><div class="akfoot"><button class="abtn" type="submit" name="do" value="cancel">Choose another file</button></div>') . '</form>';
  }
  page('Backup', $html . '</section>' . cl_card());
}

if ($p === 'db') {
  require_once __DIR__ . '/lib/keys.php';
  $GLOBALS['ADMIN_CUR'] = 'db'; $DB = db_services();
  $do = $post ? (string)($_POST['do'] ?? '') : ''; $w = (string)($_POST['db'] ?? ''); $to = './?p=db#db-' . $w;
  if ($do !== '' && !isset($DB[$w])) go('./?p=db');
  if ($do === 'save' || $do === 'remove') {
    $v = (array)($_POST['v'] ?? []); $keep = array_map(fn($x) => is_string($x) ? substr($x, 0, 200) : '', array_intersect_key($v, array_flip(['host', 'name', 'user'])));
    if ($do === 'save') $_SESSION['dbform'] = [$w, $keep, ['', '']];        // a wrong code or login keeps what was typed (never the password)
    key_otp('./?p=db', 'Database');                                         // a wrong code: admin.js shows it beside the code box
    if ($do === 'save') {                                                   // connects first; only a login that works is saved
      [$st, $m, $box] = db_save($w, $v); flash(($st === 'bad' ? '' : 'Saved. ') . $m);
      if ($st === 'bad') $_SESSION['dbform'] = [$w, $keep, [$box, $m]]; else unset($_SESSION['dbform']);
      go($st === 'bad' && $box === '' ? './?p=db' : $to);
    }
    $all = secrets_admin(true); if (empty($all["db_$w"])) { flash('No login was saved here.'); go($to); }
    unset($all["db_$w"]); if (!ad_write('keys.json', $all)) { flash('Could not save: is admin_data/ writable?'); go($to); }
    secrets_admin(true); db_fresh($w); admin_log('Database: removed the ' . $DB[$w]['name'] . ' login saved here');
    flash('Removed.' . (db_cfg($w) ? ' The site now uses the login from ' . DB_FILES[$w][0] . '.' : '')); go($to);
  }
  [$fw, $ft, $fe] = $_SESSION['dbform'] ?? ['', [], []]; unset($_SESSION['dbform']);
  $otp = '<label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" placeholder="6 digits"></label>';
  $html = '<p class="amuted">' . (STATION_LIVE ? 'The site can use two databases: one with your station\'s history, and an optional one of its own.'
      : 'Your site runs without a weather station, so it <b>needs no database</b>. One optional database adds a few extras.')
    . ' A password you type here is <b>never shown again</b>. Saving a login asks for your authenticator code again, and only a login that works is saved.</p>';
  foreach ($DB as $w => $s) {
    $b = db_boxes($w); $set = $b['src'] !== ''; $unused = $w === 'stats' && !STATION_LIVE; $mine = $fw === $w;
    [$st, $m] = $unused || !$set ? ['', ''] : db_check($w, db_cfg($w));
    $badge = $unused ? ['info', 'Not needed'] : (!$set ? ($w === 'cache' ? ['info', 'Not used'] : ['warn', 'Not set up']) : [$st, ['ok' => 'Connected', 'warn' => 'Check', 'bad' => 'Problem'][$st]]);
    $say = $unused ? 'Your site has no CumulusMX station, so its history comes from Open-Meteo. If you add a station later on the <a href="./?p=station">Station page</a>, the boxes for the login appear here.'
      : (!$set ? ($w === 'cache' ? 'The site works without it.' : 'Until it is connected, the history cards show sample data.') : h($st === 'ok' ? trim(preg_replace('/^Connected[.,]?\s*/', '', $m)) : $m));
    $rm = $b['src'] === 'here' ? '<button class="abtn" type="submit" name="do" value="remove" formnovalidate data-confirm="Remove the login saved here? The site then uses ' . h(DB_FILES[$w][0]) . ', if that file exists.">Remove the login saved here</button>' : '';
    $form = '<form method="post" action="./?p=db" class="akform wzdb">' . csrf_field() . '<input type="hidden" name="db" value="' . $w . '">';
    $html .= '<section class="acard" id="db-' . $w . '"><h2>' . h($s['name']) . ($w === 'cache' ? ' <span class="amuted wzopt">optional</span>' : '') . '</h2>'
      . '<p class="wzres"><span class="ast ast-' . $badge[0] . '">' . $badge[1] . '</span> <span>' . ucfirst($say) . '</span></p><p class="amuted">' . h($s['what']) . '</p>';
    if ($set && !$unused) $html .= '<dl class="akv"><dt>Database</dt><dd>' . h($b['name']) . '</dd><dt>User</dt><dd>' . h($b['user']) . '</dd><dt>Server</dt><dd>' . h($b['host']) . '</dd><dt>Login</dt><dd>' . ($b['src'] === 'here' ? 'saved here' : 'from ' . h(DB_FILES[$w][0])) . '</dd></dl>';
    if ($unused) $html .= $rm ? '<details class="adet amethod"><summary>An old login is still saved</summary><p>The site no longer uses it, so you can remove it.</p>' . $form . '<div class="akfoot">' . $otp . $rm . '</div></form></details>' : '';
    else $html .= (!$set ? '<details class="adet amethod"><summary>How to make this database</summary><ol class="asteps"><li>On rented web space, open <b>MySQL Databases</b> in the control panel. At home, use phpMyAdmin.</li><li>Create a database and a user' . ($w === 'cache' ? ', separate from your station\'s history' : '') . ', and give the user <b>All privileges</b> on it.</li>'
          . ($w === 'cache' ? '<li>Type the login below. The site makes its own tables.</li>' : '<li>Type the same login in CumulusMX\'s MySQL settings, and switch on the <b>Dayfile</b> and <b>Monthly</b> tables.</li><li>Type the login below.</li>') . '</ol></details>' : '')
      . '<details class="adet amethod"' . ($mine || $st === 'bad' || (!$set && $w === 'stats') ? ' open' : '') . '><summary>' . ($set ? 'Change the login' : 'Add the login') . '</summary>' . $form . db_fields($w, $mine ? $ft : [], $mine ? $fe : [])
      . '<div class="akfoot">' . $otp . '<button class="abtn aprimary" type="submit" name="do" value="save">Test and save</button>' . $rm . '</div></form></details>';
    $html .= '</section>';
  }
  page('Database', $html . '<p class="amuted">The connections are checked each time you open this page. <a href="./?p=db">Check again</a></p>');
}

// ---------------- visitors: anonymous page-view counts, script errors, outside-service use (owner's request 2026-12-05) ----------------
// Data from lib/visits.php (hit.php) and the cache database's daily request counters (api_budget, kept 40 days). Read-only except
// "Clear the list" for errors. Charts are plain SVG with attributes and classes (the admin's security policy allows no inline styles).
// ---------------- forecast check: how close each forecast source came to the station's real days (owner's request 2026-12-13; lib/fclog.php) ----------------
if ($p === 'fccheck') {
  require_once dirname(__DIR__) . '/lib/fclog.php';
  $GLOBALS['ADMIN_CUR'] = 'fccheck';
  if ($post) {                                                             // the source the home page shows, or "Not now" on the notice (2026-12-18; lib/fcsource.php)
    require_once __DIR__ . '/lib/site.php'; $s = site_read(); $do = $_POST['do'] ?? ''; $was = fcs_current(); $until = fc_today(FCS_QUIET_DAYS);
    if ($do === 'later') { $s['fc']['quiet'] = $until; $ok = site_save($s); if ($ok) admin_log('Forecast check: not now (no notice before ' . $until . ')'); flash($ok ? 'All right: no new recommendation for ' . FCS_QUIET_DAYS . ' days.' : 'Could not save: is admin_data/ writable?'); }
    elseif ($do === 'src') {
      $new = (string)($_POST['src'] ?? ''); if (!isset(FCS_MODELS[$new]) && $new !== fcs_default()) { flash('Please pick one of the sources in the list.'); go('./?p=fccheck'); }
      if ($new === $was) { flash('Nothing was changed.'); go('./?p=fccheck'); }
      $s['fc'] = ['src' => isset(FCS_MODELS[$new]) ? $new : '', 'quiet' => $until];   // quiet: a fresh choice gets 30 days before anything else is recommended
      if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go('./?p=fccheck'); }
      admin_log('Forecast check: the page\'s forecast comes from ' . FCS_NAMES[$new] . ' now (was ' . FCS_NAMES[$was] . ')');
      flash('Saved. Your page shows the ' . FCS_NAMES[$new] . ' forecast the next time it is loaded.');
    }
    go('./?p=fccheck');
  }
  $n = (int)($_GET['d'] ?? 30); if (!in_array($n, [14, 30, 90, 365], true)) $n = 30;
  $lead = (int)($_GET['l'] ?? 1); if (!in_array($lead, [0, 1, 2, 3, 5], true)) $lead = 1;
  $F = ($_GET['u'] ?? '') === 'f';                                               // °F / in instead of °C / mm
  [$rows, $st] = fc_compare($n, $lead); $S = fc_read('state.json');
  $LEADS = [0 => 'Today', 1 => 'Tomorrow', 2 => 'In 2 days', 3 => 'In 3 days', 5 => 'In 5 days'];
  $LW = [0 => 'the same day', 1 => 'the next day', 2 => '2 days ahead', 3 => '3 days ahead', 5 => '5 days ahead'];
  $qs = fn(array $o) => './?' . http_build_query(array_merge(['p' => 'fccheck', 'd' => $n, 'l' => $lead] + ($F ? ['u' => 'f'] : []), $o));
  $deg = fn($c) => $c === null ? '–' : number_format($F ? $c * 1.8 : $c, 1) . '°';                      // a difference
  $tmp = fn($c) => $c === null ? '–' : number_format($F ? $c * 1.8 + 32 : $c, 1) . '°';                // a temperature
  $mm = fn($v) => $v === null ? '–' : ($F ? number_format($v / 25.4, 2) . ' in' : number_format($v, 1) . ' mm');
  $bias = fn($b) => $b === null ? '' : (abs($b) < .3 ? 'about right on average' : $deg(abs($b)) . ' too ' . ($b > 0 ? 'warm' : 'cold') . ' on average');
  $pct = fn($v) => $v === null ? '–' : round($v * 100) . ' %';
  $chip = fn(string $lab, array $o, bool $on) => '<a class="abtn" href="' . h($qs($o)) . '"' . ($on ? ' aria-current="true"' : '') . '>' . h($lab) . '</a>';

  $html = '<p class="amuted">Which forecast comes closest at your station, measured instead of going by impression.</p>'
    . '<details class="adet amethod"><summary>How the check works</summary><p>Every morning at ' . FC_HOUR . ':00 the every-minute task saves what each forecast says for the next 7 days. After each day it compares them with what your station really measured.</p><p>Differences are <b>forecast minus real</b>: a positive high means the forecast was too warm.</p></details>';
  // the source on the page, and how the comparison stands (2026-12-18)
  $ad = fc_advice(); $cur = $ad['cur']; $nm = fn($s) => h(FCS_NAMES[$s]); $html .= admin_fc_notice($F);
  $why = ['xw' => 'The usual source. Its days run from 7 am to 7 am.', 'om' => 'The usual source without an Xweather key: Open-Meteo picks a model for your area.',
    'jma' => 'Japan Meteorological Agency: detailed in Japan, coarse elsewhere. It has no chance of rain, no gusts and only about 10 days.', 'ecmwf' => 'The European centre\'s global model.', 'gfs' => 'The US weather service\'s global model.'];
  $opt = ''; foreach ([fcs_default(), ...array_keys(FCS_MODELS)] as $k) $opt .= '<label class="aopt"><input type="radio" name="src" value="' . $k . '"' . ($k === $cur ? ' checked' : '') . '><span><b>' . $nm($k) . '</b>' . ($k === $cur ? ' <span class="fcnow">on your page now</span>' : '') . '<span class="ahint">' . h($why[$k]) . '</span></span></label>';
  $prog = '';
  if (STATION_LIVE) {
    $l = $ad['lead']; $cmp = $l ? $nm($l) . ': off by ' . $deg($ad['l']['t']) . ' on average, ' . $nm($cur) . ': ' . $deg($ad['c']['t']) : ''; $ahead = $l && $ad['c']['t'] - $ad['l']['t'] >= .05;
    if (!$l) $prog = 'Nothing to compare yet: it needs forecasts saved by the every-minute task and the real days that follow them.';
    elseif ($ad['n'] < FC_ADV_DAYS) $prog = '<b>' . $ad['n'] . ' of ' . FC_ADV_DAYS . ' days compared.</b> ' . ($ahead ? $nm($l) . ' is ahead so far (' . $cmp . '), but it is too early to say.' : 'No other source is closer so far (' . $cmp . ').');
    elseif ($ad['ready']) $prog = $ad['quiet'] !== '' ? '<b>' . $nm($l) . ' is clearly closer</b> (' . $cmp . ').' : '';
    elseif ($ad['run']) $prog = '<b>' . $nm($l) . ' is clearly closer</b> (' . $cmp . '). Recommended once that holds for ' . FC_ADV_RUN . ' daily checks in a row: ' . $ad['run'] . ' so far.';
    else $prog = '<b>No change recommended.</b> ' . ($ahead ? $nm($l) . ' is the closest other source (' . $cmp . '), but not clearly better.' : 'No other source is closer (' . $cmp . ').');
    if ($ad['quiet'] !== '') $prog .= ' No recommendation is shown before ' . h(DateTime::createFromFormat('!Y-m-d', $ad['quiet'])->format('j M Y')) . ', because you changed the source or chose Not now.';
  }
  $html .= '<section class="acard"><h2>Forecast on your page</h2><p>Used for the 5-day, 2-week and hourly forecasts of your own place. Places visitors look up keep the usual source.</p>'
    . '<form method="post" action="./?p=fccheck">' . csrf_field() . '<div class="aopts dcpre" role="radiogroup" aria-label="Forecast source">' . $opt . '</div>'
    . '<div class="aactions fcsave"><button class="abtn aprimary" type="submit" name="do" value="src">Save source</button></div></form>' . ($prog !== '' ? '<p>' . $prog . '</p>' : '')
    . '<details class="adet amethod"><summary>When another source is recommended, and what happens when one fails</summary>'
    . (STATION_LIVE ? '<p>Every day the site compares the forecasts made 1 to 3 days ahead with your station\'s real highs and lows, over the last ' . FC_ADV_DAYS . ' days that both sources have. It recommends a switch when another source was at least ' . ($F ? '0.9 °F' : '0.5 °C') . ' and 15 % closer, no worse at "rain or no rain", and all of that for ' . FC_ADV_RUN . ' days in a row. Nothing changes until you press Switch.</p>' : '')
    . '<p>Values a model doesn\'t give (such as JMA\'s chance of rain, or days it doesn\'t reach) come from Open-Meteo\'s best match. If your choice can\'t be reached, the page shows the usual source until it answers again. JMA, ECMWF and GFS come through Open-Meteo, free and without a key.</p></details></section>';
  // state of the log
  $first = $S['first'] ?? null; $made = $S['made'] ?? null;
  if (!STATION_LIVE) $html .= '<section class="acard"><p><span class="ast ast-info">Off</span> This check compares forecasts with your own station\'s readings, and this site runs without a station (Station page).' . ($made ? ' Days checked earlier are still shown below.' : '') . '</p></section>';
  if (!$made && !STATION_LIVE) { page('Forecast check', $html); exit; }
  if (!$made) $html .= '<section class="acard"><p><span class="ast ast-info">Not started</span> No forecasts saved yet. The first ones are saved at the first run of the every-minute task after ' . FC_HOUR . ':00 (station time), and the first comparison is possible the day after. Needs the every-minute task (see Status).' . (!empty($S['err']) ? ' Last try: ' . h($S['err']) : '') . '</p></section>';
  else {
    $old = $made < fc_today(-1);
    $html .= '<p class="ahint">' . ($old ? '<span class="ast ast-warn">Check</span> ' : '') . 'Saving since ' . h(DateTime::createFromFormat('!Y-m-d', $first ?? $made)->format('j M Y')) . '; last saved ' . h(DateTime::createFromFormat('!Y-m-d', $made)->format('j M')) . '.'
      . (!empty($S['miss']) ? ' Missing that morning: ' . h(implode(', ', array_map(fn($s) => FC_SRC[$s] ?? $s, $S['miss']))) . '.' : '')
      . ($old ? ' Nothing was saved since: is the every-minute task running?' : '') . (!empty($S['aerr']) ? ' Real values could not be read: ' . h($S['aerr']) : '') . '</p>';
  }
  // three labelled control groups (2026-12-14): how far ahead (main choice, filled), period (outlined), units (small switch on the right)
  $html .= '<div class="actls"><div class="actl"><span class="actll" id="fcl-l">How far ahead</span><div class="aseg ajoin fcseg" role="group" aria-labelledby="fcl-l">' . implode('', array_map(fn($l) => $chip($LEADS[$l], ['l' => $l], $l === $lead), array_keys($LEADS))) . '</div></div>'
    . '<div class="actl"><span class="actll" id="fcl-d">Period</span><div class="aseg ajoin aline fcseg" role="group" aria-labelledby="fcl-d">' . implode('', array_map(fn($d) => $chip($d === 365 ? '1 year' : "$d days", ['d' => $d], $d === $n), [14, 30, 90, 365])) . '</div></div>'
    . '<div class="actl aunits"><span class="actll" id="fcl-u">Units</span><div class="aseg ajoin" role="group" aria-labelledby="fcl-u">' . $chip('°C, mm', ['u' => null], !$F) . $chip('°F, in', ['u' => 'f'], $F) . '</div></div></div>';

  // the verdict, in words, once a source has a week of days
  $ok = array_filter($st, fn($x) => $x['n'] >= 7 && $x['hiMae'] !== null && $x['loMae'] !== null);
  $html .= '<section class="acard"><h2>Forecasts for ' . h($LW[$lead]) . ($lead ? '' : ' (made at ' . FC_HOUR . ':00)') . ', last ' . ($n === 365 ? 'year' : "$n days") . '</h2>';
  if (!$ok) $html .= '<div class="acall" role="note"><span class="acic" aria-hidden="true">i</span><div><b>Too few days to judge yet</b><p>A verdict appears once at least a week of days has been compared. So far: ' . max(0, ...array_column($st, 'n')) . ' for ' . h($LW[$lead]) . '.</p></div></div>';
  else {
    uasort($ok, fn($a, $b) => ($a['hiMae'] + $a['loMae']) <=> ($b['hiMae'] + $b['loMae'])); $best = array_key_first($ok); $b = $ok[$best];
    $html .= '<p class="fcverd">Closest so far: <b>' . h(FC_SRC[$best]) . '</b>. Its highs were typically ' . $deg($b['hiMae']) . ' off and its lows ' . $deg($b['loMae']) . ' (' . $b['n'] . ' days).';
    foreach ([$cur] as $s) if ($s !== $best && isset($ok[$s])) $html .= ' ' . h(FC_SRC[$s]) . ': ' . $deg($ok[$s]['hiMae']) . ' and ' . $deg($ok[$s]['loMae']) . '.';
    $html .= '</p>';
    if (isset($ok['xw'], $ok['xwh']) && $ok['xw']['loMae'] - $ok['xwh']['loMae'] >= .5)
      $html .= '<div class="acall" role="note"><span class="acic" aria-hidden="true">i</span><div><b>Part of Xweather\'s low miss is how the day is cut</b><p>Xweather\'s forecast days run from 7 am to 7 am, so the low on its tiles is usually the next morning\'s. Counted midnight to midnight like your station, the same forecast\'s lows were ' . $deg($ok['xwh']['loMae']) . ' off instead of ' . $deg($ok['xw']['loMae']) . '.</p></div></div>';
  }
  // the scores
  $cols = ['hiMae', 'loMae', 'rMae']; $low = [];
  foreach ($cols as $c) { $v = array_filter(array_map(fn($x) => $x['n'] >= 3 ? $x[$c] : null, $st), fn($x) => $x !== null); $low[$c] = $v ? min($v) : null; }
  $vHit = array_filter(array_map(fn($x) => $x['n'] >= 3 ? $x['rHit'] : null, $st), fn($x) => $x !== null); $low['rHit'] = $vHit ? max($vHit) : null;
  $isb = fn($c, $v) => $v !== null && $low[$c] !== null && abs($v - $low[$c]) < 1e-9;
  $mark = fn($c, $v) => $isb($c, $v) ? ' class="fcbest"' : '';
  $bm = fn($c, $v) => $isb($c, $v) ? '<span class="fcbm" aria-hidden="true">✓</span><span class="asr"> (best)</span>' : '';   // not by colour alone
  $html .= '<div class="fcscroll"><table class="fctbl fcsc"><thead><tr><th scope="col">Source</th><th scope="col" class="vr">Days</th><th scope="col">High: typical miss</th><th scope="col">Low: typical miss</th><th scope="col">Rain or not: right</th><th scope="col">Rain amount: typical miss</th></tr></thead><tbody>';
  foreach (FC_SRC as $s => $name) {
    $x = $st[$s]; if (!$x['n'] && in_array($s, ['xw', 'xwh', 'om'], true) && $s !== $cur) continue;   // Xweather without a key, best match with one: never saved
    if ($s === 'xwh' && !in_array($lead, [1, 2], true)) continue;   // the 96 hourly values only cover tomorrow and the day after whole
    $html .= '<tr><th scope="row"><span class="fck fc-' . $s . '" aria-hidden="true"></span>' . h($name) . ($s === $cur ? '<span class="fcnow">on your page now</span>' : '') . '</th><td class="vr fcn" data-l="Days">' . $x['n'] . '</td>'
      . '<td data-l="High"' . $mark('hiMae', $x['hiMae']) . '>' . $deg($x['hiMae']) . $bm('hiMae', $x['hiMae']) . '<span class="ahint">' . h($bias($x['hiBias'])) . ($x['hiW2'] !== null ? ' · ' . $pct($x['hiW2']) . ' within ' . ($F ? '4°' : '2°') : '') . '</span></td>'
      . '<td data-l="Low"' . $mark('loMae', $x['loMae']) . '>' . $deg($x['loMae']) . $bm('loMae', $x['loMae']) . '<span class="ahint">' . h($bias($x['loBias'])) . ($x['loW2'] !== null ? ' · ' . $pct($x['loW2']) . ' within ' . ($F ? '4°' : '2°') : '') . '</span></td>'
      . '<td data-l="Rain or not"' . $mark('rHit', $x['rHit']) . '>' . $pct($x['rHit']) . $bm('rHit', $x['rHit']) . '</td><td data-l="Rain amount"' . $mark('rMae', $x['rMae']) . '>' . $mm($x['rMae']) . $bm('rMae', $x['rMae']) . '</td></tr>';
  }
  $html .= '</tbody></table></div><details class="adet amethod"><summary>How these scores work</summary><p><b>Typical miss</b>: the average size of the error, whichever way.</p><p><b>Rain or not</b>: how often the forecast was right about whether there would be at least 1 mm.</p><p>The best in each column is marked with ✓. Rain is compared with '
    . (defined('JMA_PRECIP') && JMA_PRECIP !== '' ? 'JMA\'s heated rain gauge nearby when it has the whole day (your station\'s gauge under-reads when snow plugs it), else your station' : 'your station\'s rain gauge') . '.</p><p>A forecast is a best guess for an area of a few kilometres: a valley, hill or coast near the station can make a steady difference for every source.</p></details></section>';

  // highs and lows of the last (up to) 45 days as lines: the real values thick, each source thin
  $last = array_slice($rows, -45, null, true);
  if (count($last) >= 2) {
    $line = function (int $i, string $title) use ($last, $F): string {
      $W = 860; $H = 220; $L = 40; $R = 10; $T = 10; $B = 26; $k = array_keys($last); $c = count($k); $vals = [];
      foreach ($last as $r) foreach ($r as $s => $v) if ($v[$i] !== null) $vals[] = $v[$i];
      $lo = floor(min($vals)) - 1; $hi = ceil(max($vals)) + 1; $x = fn($j) => round($L + ($W - $L - $R) * ($c > 1 ? $j / ($c - 1) : .5), 1); $y = fn($v) => round($T + ($H - $T - $B) * (1 - ($v - $lo) / max(1, $hi - $lo)), 1);
      $o = '<div class="vscroll"><svg class="vchart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . h($title) . '">';
      $step = max(1, (int)ceil(($hi - $lo) / 5));
      for ($g = (int)ceil($lo); $g <= $hi; $g += $step) $o .= '<line class="vgrid" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y($g) . '" y2="' . $y($g) . '"/><text class="vax" x="' . ($L - 6) . '" y="' . ($y($g) + 4) . '" text-anchor="end">' . round($F ? $g * 1.8 + 32 : $g) . '°</text>';
      foreach (array_merge(array_keys(FC_SRC), ['act']) as $s) {
        $seg = []; $cur = [];
        foreach ($k as $j => $d) { $v = $last[$d][$s][$i] ?? null; if ($v === null) { if ($cur) $seg[] = $cur; $cur = []; } else $cur[] = $x($j) . ',' . $y($v); }
        if ($cur) $seg[] = $cur;
        foreach ($seg as $pts) $o .= count($pts) > 1 ? '<polyline class="fcl fc-' . $s . '" points="' . implode(' ', $pts) . '"/>' : '<circle class="fcd fc-' . $s . '" cx="' . explode(',', $pts[0])[0] . '" cy="' . explode(',', $pts[0])[1] . '" r="2.5"/>';
      }
      foreach (array_unique([0, intdiv($c - 1, 2), $c - 1]) as $j) $o .= '<text class="vax" x="' . $x($j) . '" y="' . ($H - 8) . '" text-anchor="' . ($j === 0 ? 'start' : ($j === $c - 1 ? 'end' : 'middle')) . '">' . DateTime::createFromFormat('!Y-m-d', $k[$j])->format('j M') . '</text>';
      return $o . '</svg></div>';
    };
    $have = array_values(array_filter(array_keys(FC_SRC), fn($s) => (bool)array_filter($last, fn($r) => isset($r[$s]))));   // only sources with a line
    $key = '<p class="vkey fckey"><span><span class="fck fc-act" aria-hidden="true"></span>Your station</span>' . implode('', array_map(fn($s) => '<span><span class="fck fc-' . $s . '" aria-hidden="true"></span>' . h(FC_SRC[$s]) . '</span>', $have)) . '</p>';
    $html .= '<section class="acard"><h2>Highs: forecast and real</h2>' . $key . $line(0, 'Daily highs: your station and each forecast') . '</section>'
      . '<section class="acard"><h2>Lows: forecast and real</h2>' . $key . $line(1, 'Daily lows: your station and each forecast') . '<p class="ahint">Xweather\'s tile low (the dashed line) belongs to its 7 am to 7 am day, so it often follows the next night.</p></section>';
  }
  // every day in numbers
  if ($rows) {
    $cs = array_values(array_filter(array_keys(FC_SRC), fn($s) => $st[$s]['n'] || isset(FCS_MODELS[$s])));
    $html .= '<details class="acard adet"><summary><b>Every day in numbers</b> <span class="amuted">(newest first)</span></summary><div class="fcscroll"><table class="fctbl fcdays"><thead><tr><th scope="col">Day</th><th scope="col">Real</th>'
      . implode('', array_map(fn($s) => '<th scope="col"><span class="fck fc-' . $s . '" aria-hidden="true"></span>' . h(FC_SRC[$s]) . '</th>', $cs)) . '</tr></thead><tbody>';
    foreach (array_reverse($rows, true) as $d => $r) {
      $a = $r['act']; $ra = $a[3] ?? null;
      $html .= '<tr><th scope="row">' . h(DateTime::createFromFormat('!Y-m-d', $d)->format('D j M')) . '</th><td><b>' . $tmp($a[0]) . ' / ' . $tmp($a[1]) . '</b><span class="ahint">' . $mm($ra ?? $a[2]) . ($ra !== null && $a[2] !== null && abs($ra - $a[2]) >= 1 ? ' (JMA gauge; station ' . $mm($a[2]) . ')' : '') . '</span></td>';
      foreach ($cs as $s) { $v = $r[$s] ?? null; $html .= '<td>' . ($v ? $tmp($v[0]) . ' / ' . $tmp($v[1]) . '<span class="ahint">' . $mm($v[2]) . ($v[3] !== null ? ' · ' . $v[3] . ' %' : '') . '</span>' : '–') . '</td>'; }
      $html .= '</tr>';
    }
    $html .= '</tbody></table></div><p class="ahint">High / low, and rain under it (with the chance of rain the forecast gave). Forecasts as saved ' . h($LW[$lead]) . ($lead ? ' at ' . FC_HOUR . ':00' : ', at ' . FC_HOUR . ':00 the same morning') . '.</p></details>';
  }
  page('Forecast check', $html);
}

if ($p === 'visits') {
  require_once dirname(__DIR__) . '/lib/visits.php';
  $GLOBALS['ADMIN_CUR'] = 'visits';
  if ($post && ($_POST['do'] ?? '') === 'clearerr') { vis_errors_clear(); admin_log('Visitors: cleared the list of script errors'); flash('The list of script errors is empty now.'); go('./?p=visits#errors'); }
  $n = (int)($_GET['d'] ?? 30); if (!in_array($n, [7, 30, 90, 365], true)) $n = 30;
  $days = vis_days($n); $S = vis_sum($days); $first = vis_first();
  $nf = fn($v) => number_format((int)$v);
  $dl = fn(string $d, string $f = 'j M') => DateTime::createFromFormat('!Y-m-d', $d)->format($f);
  $nice = function (float $v): float { if ($v <= 0) return 1; $p = 10 ** floor(log10($v)); foreach ([1, 2, 2.5, 5, 10] as $m) if ($m * $p >= $v) return $m * $p; return 10 * $p; };
  // bars (views) + line with dots (visitors), one column per day; <title> gives each day's numbers on hover; the table below has them all
  $chart = function (array $rows, string $label, string $kA, string $kB = '', ?float $limit = null) use ($nice, $dl, $nf): string {
    $W = 860; $H = 190; $L = 44; $R = 8; $T = 10; $B = 26; $k = array_keys($rows); $c = count($rows);
    $max = $nice(max(1, $limit ?? 0, ...array_values(array_map(fn($r) => max((int)($r[$kA] ?? 0), $kB !== '' ? (int)($r[$kB] ?? 0) : 0), $rows))));
    $cw = ($W - $L - $R) / $c; $y = fn($v) => round($T + ($H - $T - $B) * (1 - $v / $max), 1);
    $o = '<div class="vscroll"><svg class="vchart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . h($label) . '">';
    foreach ([0, .5, 1] as $g) { $yy = $y($max * $g); $o .= '<line class="vgrid" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $yy . '" y2="' . $yy . '"/><text class="vax" x="' . ($L - 6) . '" y="' . ($yy + 4) . '" text-anchor="end">' . $nf($max * $g) . '</text>'; }
    if ($limit) { $yy = $y($limit); $o .= '<line class="vlim" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $yy . '" y2="' . $yy . '"/>'; }
    $pts = [];
    foreach ($k as $i => $d) {
      $a = (int)($rows[$d][$kA] ?? 0); $x = $L + $i * $cw; $bw = max(1, $cw * .72);
      $tip = ($rows[$d]['tip'] ?? $dl($d, 'D j M Y')) . ': ' . $nf($a) . ($kB !== '' ? ' views, ' . $nf($rows[$d][$kB] ?? 0) . ' visitors' : ' requests');
      $o .= '<g><title>' . h($tip) . '</title><rect class="vhit" x="' . round($x, 1) . '" y="' . $T . '" width="' . round($cw, 1) . '" height="' . ($H - $T - $B) . '"/>'
        . ($a ? '<rect class="vbar" x="' . round($x + ($cw - $bw) / 2, 1) . '" y="' . $y($a) . '" width="' . round($bw, 1) . '" height="' . round($H - $B - $y($a), 1) . '" rx="' . min(3, round($bw / 3, 1)) . '"/>' : '') . '</g>';
      if ($kB !== '') $pts[] = round($x + $cw / 2, 1) . ',' . $y((int)($rows[$d][$kB] ?? 0));
    }
    if ($pts) { $o .= '<polyline class="vline" points="' . implode(' ', $pts) . '"/>'; if ($c <= 31) foreach ($pts as $pt) { [$px, $py] = explode(',', $pt); $o .= '<circle class="vdot" cx="' . $px . '" cy="' . $py . '" r="3"/>'; } }
    foreach (array_unique([0, intdiv($c - 1, 2), $c - 1]) as $i) $o .= '<text class="vax" x="' . round($L + ($i + .5) * $cw, 1) . '" y="' . ($H - 8) . '" text-anchor="' . ($i === 0 ? 'start' : ($i === $c - 1 ? 'end' : 'middle')) . '">' . h($rows[$k[$i]]['ax'] ?? $dl($k[$i])) . '</text>';
    return $o . '</svg></div>';
  };
  // a list with a small bar per row (bar width as an SVG attribute). The top 10 show; the rest (.vx) are in the page too and the button under
  // the list opens them in the same card (admin.js vlists; without script all rows show). More than 25 rows: also a Find box (owner's report
  // 2027-01-01: "and 15 more" was plain text, so the other places and countries could never be seen).
  $vi = 0;
  $list = function (string $title, array $m, callable $name, string $empty = 'Nothing yet.', string $find = 'Find in this list') use ($nf, &$vi): string {
    $tot = array_sum($m); $c = count($m); $top = $m ? max($m) : 1; $id = 'vl' . (++$vi); $i = 0;
    $o = '<section class="acard vlist"><h3>' . h($title) . '</h3>';
    if (!$tot) return $o . '<p class="amuted">' . h($empty) . '</p></section>';
    if ($c > 25) $o .= '<div class="vfind"><input type="search" aria-label="' . h($find) . '" placeholder="' . h($find) . '" maxlength="60" autocomplete="off" aria-controls="' . $id . '"><span class="ahint" role="status"></span></div>';
    $o .= '<div class="vbox" id="' . $id . '"' . ($c > 10 ? ' role="region" aria-label="' . h($title) . '"' : '') . '><table class="atbl vtbl"><tbody>';
    foreach ($m as $k => $v) $o .= '<tr' . (++$i > 10 ? ' class="vx"' : '') . '><td' . ($name((string)$k) === (string)$k && preg_match('/^[A-Z]{2}$/', (string)$k) ? ' data-cc="' . h($k) . '"' : '') . '>' . h($k === 'other' ? 'Others' : $name((string)$k)) . '</td><td class="vnum">' . $nf($v) . '</td><td class="vpct">' . ($v / $tot < .005 ? '&lt;1' : round($v / $tot * 100)) . ' %</td>'
      . '<td class="vbarc" aria-hidden="true"><svg viewBox="0 0 100 8" preserveAspectRatio="none"><rect class="vtrack" width="100" height="8" rx="4"/><rect class="vbar" width="' . max(2, round($v / $top * 100)) . '" height="8" rx="4"/></svg></td></tr>';
    return $o . '</tbody></table></div>' . ($c > 10 ? '<button type="button" class="abtn vall" aria-expanded="false" aria-controls="' . $id . '" data-n="' . $nf($c) . '"><span>Show all ' . $nf($c) . '</span><span class="asr">: ' . h($title) . '</span></button>' : '') . '</section>';
  };
  // Days grouped into weeks (Monday first) or calendar months, newest last; each group knows its days, its sums and whether it is
  // partial (the period starts or ends inside it). Owner's request 2026-12-05: a year as 365 table rows was too long.
  $group = function (array $days, string $by) use ($dl): array {
    $g = []; $today = vis_today();
    foreach ($days as $d => $x) {
      $dt = DateTime::createFromFormat('!Y-m-d', $d);
      $key = $by === 'month' ? $dt->format('Y-m-01') : ($by === 'week' ? (clone $dt)->modify('monday this week')->format('Y-m-d') : $d);
      $g[$key] ??= ['days' => [], 'views' => 0, 'uv' => 0, 'home' => 0, 'place' => 0, 'own' => 0];
      $g[$key]['days'][] = $d; foreach (['views', 'uv', 'home', 'place', 'own'] as $k) $g[$key][$k] += (int)($x[$k] ?? 0);
    }
    foreach ($g as $key => &$r) {
      $a = $r['days'][0]; $b = end($r['days']); $r['n'] = count($r['days']);
      $full = $by === 'day' || ($by === 'week' ? $r['n'] === 7 : $r['n'] === (int)DateTime::createFromFormat('!Y-m-d', $key)->format('t'));
      $yr = substr($b, 0, 4) !== substr($today, 0, 4) || substr($a, 0, 4) !== substr($b, 0, 4);
      $r['label'] = $by === 'month' ? $dl($key, 'F Y') : ($by === 'day' ? $dl($a, 'D j M') : (substr($a, 0, 7) === substr($b, 0, 7) ? $dl($a, 'j') . '–' . $dl($b, 'j M') : $dl($a, 'j M') . ' – ' . $dl($b, 'j M')) . ($yr ? ' ' . substr($b, 0, 4) : ''));
      $r['note'] = $full ? '' : (in_array($today, $r['days'], true) ? 'so far, ' . $r['n'] . ' day' . ($r['n'] > 1 ? 's' : '') : $r['n'] . ' day' . ($r['n'] > 1 ? 's' : ''));
      $r['tip'] = $r['label'] . ($r['note'] !== '' ? ' (' . $r['note'] . ')' : ''); $r['ax'] = $by === 'month' ? $dl($key, 'M Y') : $dl($a, 'j M');
    }
    unset($r); return $g;
  };
  $cBy = $n <= 30 ? 'day' : 'week';                                   // chart: days up to 30, then weeks (13 or 53 bars)
  $tBy = $n === 7 ? 'day' : ($n === 365 ? 'month' : 'week');          // table: 7 days, 5 or 13 weeks, 12-13 months
  $cRows = $cBy === 'day' ? $days : $group($days, 'week');
  $tRows = array_reverse($group($days, $tBy), true);                  // newest first
  $perDay = fn($r) => $r['views'] / max(1, $r['n'] ?? 1);
  $maxPd = max(1, ...array_values(array_map($perDay, $tRows)));
  $cells = fn($r, bool $grp) => '<td class="vnum">' . $nf($r['views']) . '</td>'
    . '<td class="vpd">' . ($grp ? '<span>' . (($r['n'] ?? 1) > 1 ? number_format($perDay($r), $perDay($r) < 10 ? 1 : 0) : $nf($r['views'])) . '</span>' : '')   // a day's own row: the same as its page views, so left empty
    . ($grp ? '<svg viewBox="0 0 100 8" preserveAspectRatio="none" aria-hidden="true"><rect class="vtrack" width="100" height="8" rx="4"/><rect class="vbar" width="' . max(2, round($perDay($r) / $maxPd * 100)) . '" height="8" rx="4"/></svg>' : '') . '</td>'
    . '<td class="vnum">' . $nf($r['uv']) . '</td><td class="vopt">' . $nf($r['home']) . '</td><td class="vopt">' . $nf($r['place']) . '</td><td class="vopt">' . $nf($r['own']) . '</td>';
  $tbl = '<div class="atblwrap"><table class="atbl vnums"><thead><tr><th>' . ['day' => 'Day', 'week' => 'Week', 'month' => 'Month'][$tBy] . '</th><th class="vr">Page views</th><th>Views a day</th><th class="vr">Visitors</th>'
    . '<th class="vopt">At the station</th><th class="vopt">Other places</th><th class="vopt">Your own</th></tr></thead>';
  $gi = 0;
  foreach ($tRows as $r) {
    $gi++; $ids = []; $sub = '';
    if ($tBy !== 'day') foreach (array_reverse($r['days']) as $j => $d) { $ids[] = "vd$gi-$j"; $x = $days[$d]; $x['n'] = 1;
      $sub .= '<tr class="vday" id="vd' . $gi . '-' . $j . '" hidden><td>' . h($dl($d, 'D j M')) . '</td>' . $cells($x, false) . '</tr>'; }
    $name = h($r['label']) . ($r['note'] !== '' ? ' <span class="ahint vnote">' . h($r['note']) . '</span>' : '');
    $tbl .= '<tbody><tr class="vgrp"><th scope="row">' . ($tBy === 'day' ? $name : '<button type="button" class="vexp" aria-expanded="false" aria-controls="' . implode(' ', $ids) . '"><span class="vchev" aria-hidden="true">▸</span><span class="vlab">' . $name . '</span><span class="asr"> (show the days)</span></button>') . '</th>'
      . $cells($r, true) . '</tr>' . $sub . '</tbody>';
  }
  $tbl .= '</table></div>';
  $ccName = fn($c) => class_exists('Locale') ? (Locale::getDisplayRegion('-' . $c, 'en') ?: $c) : $c;   // without PHP's intl the two letters stay, and admin.js names them (data-cc)
  $langName = fn($c) => isset(LANG_ALL[$c]) ? LANG_ALL[$c]['en'] : $c;
  $per = '<div class="aseg achips ajoin" role="group" aria-label="Period">' . implode('', array_map(fn($d) => '<a class="abtn" href="./?p=visits&amp;d=' . $d . '"' . ($d === $n ? ' aria-current="true"' : '') . '>' . ($d === 365 ? '1 year' : $d . ' days') . '</a>', [7, 30, 90, 365])) . '</div>';
  $tile = fn($v, $l, $hint = '') => '<div class="vtile"><b>' . $v . '</b><span>' . h($l) . '</span>' . ($hint !== '' ? '<span class="ahint">' . h($hint) . '</span>' : '') . '</div>';
  $html = '<p class="amuted">How the site is doing. Counted anonymously: only daily totals are kept, nothing that identifies a visitor (no cookies, no addresses). Browsers that ask not to be tracked, robots, and your own visits from the home network are left out.</p>'
    . $per
    . '<div class="vtiles">' . $tile($nf($S['views']), 'page views') . $tile($nf($S['uv']), 'visitors', 'added up day by day: someone who came on 3 days counts 3 times')
    . $tile($nf(round($S['views'] / $n)), 'views a day on average') . $tile($nf($S['own']), 'your own visits', 'from the home network, not in the other numbers') . '</div>'
    . '<section class="acard"><h2>Page views and visitors per ' . $cBy . '</h2>'
    . '<p class="vkey"><span class="vk vkb" aria-hidden="true"></span> Page views <span class="vk vkl" aria-hidden="true"></span> Visitors</p>'
    . $chart($cRows, "Page views and visitors per $cBy, last $n days", 'views', 'uv')
    . '<details class="adet"><summary>Show the numbers' . ($tBy !== 'day' ? ' by ' . $tBy : '') . '</summary>'
    . ($tBy !== 'day' ? '<p class="ahint">Newest first. Open a ' . $tBy . ' to see its days. "Views a day" compares ' . $tBy . 's fairly when one is only partly in the period.</p>' : '') . $tbl . '</details>'
    . ($first !== '' ? '<p class="ahint">Counting started on ' . h($dl($first, 'j M Y')) . '. Days are station time (' . h(STATION_TZ) . '); totals are kept for ' . VIS_KEEP . ' days.</p>' : '<p class="ahint">Nothing counted yet: the first visit after this update starts it.</p>')
    . '</section>'
    . '<h2 class="vh2">What visitors look at and use</h2><div class="vlists"><div>'   // two columns of their own: an opened list only moves the cards below it
    . $list('The station or another place', array_filter(['At the station' => $S['home'], 'Another place' => $S['place']]), fn($k) => $k)
    . $list('Places looked at', $S['pl'], fn($k) => $k, 'No visitor has looked at another place yet.', 'Find a place')
    . $list('Countries', $S['cc'], $ccName, 'Shown when the site is behind Cloudflare, which tells the server each visitor\'s country.', 'Find a country')
    . $list('Came from another site', $S['ref'], fn($k) => $k, 'Nobody has followed a link from another site yet (visits by typing the address or from a bookmark aren\'t listed).')
    . '</div><div>'
    . $list('Languages', $S['lang'], $langName)
    . $list('Devices', $S['dev'], fn($k) => ucfirst($k))
    . $list('Browsers', $S['br'], fn($k) => $k)
    . $list('Units', $S['unit'], fn($k) => str_replace(['C ', 'F '], ['°C · ', '°F · '], $k))
    . $list('Theme', $S['theme'], fn($k) => ucfirst($k))
    . '</div></div>';

  // ---- troubleshooting: the last messages that reached hit.php and what happened to each (lib/visits.php vis_note) ----
  $RC = vis_recent(); $rw = ['counted' => ['ok', 'Counted'], 'own' => ['info', 'From your home network: counted as your own'], 'robot' => ['info', 'A robot or test tool: not counted'],
    'limit' => ['warn', 'Over the daily limit for one visitor: not counted'], 'bad' => ['warn', 'Unreadable message'], 'othersite' => ['bad', 'Refused: looked like it came from another site'],
    'nofolder' => ['bad', 'Could not write to admin_data/visits/']];
  $html .= '<details class="acard adet vrecent"' . (!$S['views'] ? ' open' : '') . '><summary><b>Last messages received</b> <span class="amuted">(troubleshooting)</span></summary>'
    . '<p class="amuted">The last ' . count($RC) . ' messages from visitors&#39; browsers and what happened to each. Only the time, the kind, the browser name and (when the site is behind Cloudflare) the country are kept.</p>'
    . ($RC ? '<ul class="alist alog">' . implode('', array_map(function ($e) use ($rw) {
        $x = $rw[$e['r']] ?? (str_starts_with((string)$e['r'], 'error') ? ['bad', 'Server ' . $e['r']] : ['info', (string)$e['r']]);
        return '<li><span class="aname2">' . h(st_time((int)$e['at'], 'j M, H:i:s')) . '</span><span class="aval"><span class="ast ast-' . $x[0] . '">' . h(['v' => 'Page view', 'p' => 'Place', 'e' => 'Script error'][$e['t'] ?? ''] ?? 'Message') . '</span> ' . h($x[1]) . ' <span class="amuted">· ' . h($e['br'] ?? '')
          . (($e['cc'] ?? '') === '-' ? ' · via Cloudflare, no country sent' : (($e['cc'] ?? '') !== '' ? ' · country <span data-cc="' . h($e['cc']) . '">' . h($e['cc']) . '</span>' : '')) . '</span></span></li>'; }, $RC)) . '</ul>'
      : '<p>No messages have arrived yet. If you have just visited the site, check that the browser does not ask sites not to track it ("Do Not Track" in Chrome&#39;s privacy settings, or Global Privacy Control in Firefox / Brave): then it sends nothing, on purpose. The message goes a few seconds after the page opens, so stay on the page for a moment.</p>')
    . '</details>';

  // ---- script errors from visitors' browsers ----
  $E = vis_errors();
  $html .= '<section class="acard" id="errors"><h2>Script errors in visitors\' browsers</h2>'
    . '<p class="amuted">When part of the page fails in someone\'s browser, the browser reports the error message, which file and line, and its name (for example "Chrome · Android"), at most 5 different errors per visit. Same error = one row. Errors from browser add-ons are left out.</p>';
  if (!$E) $html .= '<p class="amuted">No errors reported. 🎉</p>';
  else {
    $html .= '<div class="atblwrap"><table class="atbl verr"><thead><tr><th>Last seen</th><th>Times</th><th>Error</th><th>Browsers</th></tr></thead><tbody>';
    foreach ($E as $e) {
      arsort($e['br']);
      $html .= '<tr><td>' . h(ago_txt((int)$e['last'])) . '<span class="ahint">first ' . h(st_time((int)$e['first'], 'j M')) . '</span></td><td class="vnum">' . $nf($e['n']) . '</td>'
        . '<td><code class="verrm">' . h($e['m']) . '</code><span class="ahint">' . h(($e['s'] !== '' ? $e['s'] : 'unknown file') . ($e['l'] ? ' line ' . $e['l'] . ($e['c'] ? ':' . $e['c'] : '') : '')) . (!empty($e['v']) ? ' · version ' . h($e['v']) : '') . (!empty($e['home']) ? ' · also on your home network' : '') . '</span></td>'
        . '<td>' . implode('<br>', array_map(fn($b, $c) => h($b) . ' <span class="amuted">×' . $nf($c) . '</span>', array_keys($e['br']), $e['br'])) . '</td></tr>';
    }
    $html .= '</tbody></table></div><form method="post" action="./?p=visits" class="aactions">' . csrf_field() . '<input type="hidden" name="do" value="clearerr">'
      . '<button class="abtn" type="submit" data-confirm="Empty the list of script errors? Do this after a fix, so only new reports show.">Clear the list</button><span class="ahint">After fixing something, clear the list so only new reports show.</span></form>';
  }
  $html .= '</section>';

  // ---- requests to outside services (the cache database keeps 40 days of daily counters, UTC days like the services' own limits) ----
  require_once dirname(__DIR__) . '/lib/cache.php';
  $db = cache_db(); $html .= '<section class="acard"><h2>Requests to outside services</h2>';
  if (!$db) $html .= '<p class="amuted">Not available: the cache database is not reachable (see Status).</p>';
  else {
    try {
      $from = gmdate('Ymd', time() - 29 * 86400); $q = $db->prepare("SELECT src, period, calls FROM api_budget WHERE period LIKE 'd%' AND period >= ?"); $q->execute(["d$from"]);
      $use = []; foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $use[$r['src']][substr($r['period'], 1)] = (int)$r['calls'];
      $html .= '<p class="amuted">Requests per day over the last 30 days (UTC days, the services\' own counting); when a day comes near the daily limit, a dashed line shows the limit. Saved copies are shared by all visitors, so this grows much more slowly than page views.</p>';
      $any = false;
      foreach (CACHE_LIMITS as $src => $lim) {
        if (empty($use[$src])) continue; $any = true;
        if ($src === 'xweather') $lim = ['day' => cache_limits('xweather')['day']];   // today's allowance from the key's own plan (lib/xwplan.php)
        $rows = []; for ($i = 29; $i >= 0; $i--) { $d = gmdate('Ymd', time() - $i * 86400); $rows[substr($d, 0, 4) . '-' . substr($d, 4, 2) . '-' . substr($d, 6)] = ['n' => $use[$src][$d] ?? 0]; }
        $nm = ['xweather' => 'Xweather', 'openmeteo' => 'Open-Meteo', 'nominatim' => 'OpenStreetMap place names', 'windy' => 'Windy stations', 'noaa' => 'NOAA tides', 'nws' => 'US National Weather Service', 'nifc' => 'US wildfire list (NIFC)', 'meteoalarm' => 'MeteoAlarm (European warnings)'][$src] ?? $src;
        $mx = max(array_column($rows, 'n'));
        $html .= '<h3>' . h($nm) . ' <span class="amuted vsub">busiest day ' . $nf($mx) . ' of ' . $nf($lim['day']) . ' (' . round($mx / max(1, $lim['day']) * 100) . ' %)</span></h3>'
          . $chart($rows, "$nm requests per day, last 30 days", 'n', '', $mx > $lim['day'] * .25 ? (float)$lim['day'] : null);
      }
      if (!$any) $html .= '<p class="amuted">No requests counted yet.</p>';
    } catch (Throwable $e) { $html .= '<p class="amuted">Could not read the counters.</p>'; }
  }
  $html .= '</section>';
  page('Visitors', $html);
}

// ---------------- feedback: messages from the weather page's "Send feedback" form (owner's choice 2026-12-13; lib/feedback.php) ----------------
if ($p === 'feedback') {
  require_once dirname(__DIR__) . '/lib/feedback.php';
  $GLOBALS['ADMIN_CUR'] = 'feedback';
  if ($post) {
    $id = (string)($_POST['id'] ?? ''); $all = ($_POST['do'] ?? '') === 'delall';
    if (!$all && !preg_match('/^[0-9a-f]{12}$/', $id)) { flash('Nothing was deleted.'); go('./?p=feedback'); }
    $done = fb_delete($all ? '*' : $id);
    if ($done) admin_log($all ? 'Feedback: deleted all messages' : 'Feedback: deleted one message');
    flash($done ? ($all ? 'All messages are deleted.' : 'The message is deleted.') : 'Nothing was deleted (already gone).');
    go('./?p=feedback');
  }
  fb_tidy(); $d = fb_read(); $seen = (int)$d['seen']; $items = array_reverse($d['items']);
  $kf = isset(FB_KINDS[$_GET['k'] ?? '']) ? $_GET['k'] : '';
  $cnt = array_count_values(array_map(fn($i) => $i['k'] ?? 'other', $items));
  $show = $kf === '' ? $items : array_values(array_filter($items, fn($i) => ($i['k'] ?? '') === $kf));
  $badge = ['bug' => 'bad', 'idea' => 'ok', 'lang' => 'warn', 'other' => 'info'];
  $short = ['bug' => 'Problem', 'idea' => 'Idea', 'lang' => 'Translation', 'other' => 'Other'];
  $html = '<p class="amuted">Messages visitors sent with the <b>Send feedback</b> link at the bottom of the weather page. They stay here until you delete them, at most 12 months (and the newest ' . FB_MAX . '). Nothing is sent anywhere else.</p>';
  if (!fb_on()) $html .= '<p class="asum ast-info">The feedback form is switched off, so visitors can\'t send new messages. Switch it on under <a href="./?p=layout">Layout</a> (Extras).</p>';
  $chip = fn($v, $l, $n) => '<a class="abtn" href="./?p=feedback' . ($v !== '' ? '&amp;k=' . $v : '') . '" aria-current="' . ($kf === $v ? 'true' : 'false') . '">' . h($l) . ' <span class="amuted">' . $n . '</span></a>';
  if ($items) {
    $html .= '<nav class="aseg achips afbk" aria-label="Show">' . $chip('', 'All', count($items));
    foreach ($short as $k => $l) if (!empty($cnt[$k])) $html .= $chip($k, $l, $cnt[$k]);
    $html .= '</nav>';
  }
  if (!$show) $html .= '<section class="acard"><p class="amuted">' . ($items ? 'No messages of this kind.' : 'No messages yet.') . '</p></section>';
  foreach ($show as $i) {
    $k = isset(FB_KINDS[$i['k'] ?? '']) ? $i['k'] : 'other'; $new = ($i['at'] ?? 0) > $seen;
    $meta = array_filter([
      isset(LANG_ALL[$i['l'] ?? '']) ? 'Language: ' . LANG_ALL[$i['l']]['en'] : '',
      ($i['pl'] ?? '') !== '' ? 'Looking at: ' . $i['pl'] : 'Looking at: your station',
      trim(($i['dv'] ?? '') . (($i['br'] ?? '') !== '' ? ', ' . $i['br'] : ''), ', '),
      ($i['th'] ?? '') !== '' ? ucfirst($i['th']) . ' theme' . (($i['u'] ?? '') !== '' ? ', °' . str_replace(' ', ', ', $i['u']) : '') : '',
      ($i['v'] ?? '') !== '' ? 'Page version ' . $i['v'] : '',
      ($i['cc'] ?? '') !== '' && $i['cc'] !== '-' ? 'Country ' . $i['cc'] : '',
      !empty($i['home']) ? 'Sent from your home network' : '',
    ]);
    $subj = rawurlencode('Your feedback on the ' . STATION_NAME . ' weather page');
    $html .= '<article class="acard afb' . ($new ? ' afbnew' : '') . '"><div class="afbhd"><span class="ast ast-' . $badge[$k] . '">' . h($short[$k]) . '</span>'
      . ($new ? '<span class="ast ast-info">New</span>' : '') . '<span class="aname2">' . h(st_time((int)$i['at'])) . '</span><span class="amuted">' . h(ago_txt((int)$i['at'])) . '</span></div>'
      . '<p class="afbmsg">' . h($i['m'] ?? '') . '</p>'
      . '<p class="ahint">' . h(implode(' · ', $meta)) . '</p>'
      . '<div class="aactions">' . (($i['e'] ?? '') !== '' ? '<a class="abtn aprimary" href="mailto:' . h(rawurlencode($i['e'])) . '?subject=' . h($subj) . '">Reply to ' . h($i['e']) . '</a>' : '<span class="amuted">No email address given.</span>')
      . '<form method="post" action="./?p=feedback" class="ainline">' . csrf_field() . '<input type="hidden" name="id" value="' . h($i['id'] ?? '') . '"><button class="abtn" type="submit" data-confirm="Delete this message?">Delete</button></form></div></article>';
  }
  if ($items) $html .= '<form method="post" action="./?p=feedback" class="aactions">' . csrf_field() . '<input type="hidden" name="do" value="delall">'
    . '<button class="abtn" type="submit" data-confirm="Delete all ' . count($items) . ' messages? This can\'t be undone.">Delete all messages</button></form>';
  // problems with the software itself go to the project's GitHub page (issue forms in .github/ISSUE_TEMPLATE), version filled in
  require_once dirname(__DIR__) . '/lib/release.php';
  $rv = rel_installed(); $gh = 'https://github.com/' . REL_REPO . '/issues/new?' . http_build_query(['template' => 'bug_report.yml', 'version' => $rv['v'] ?? 'not installed from a release', 'php' => PHP_VERSION]);
  $html .= '<section class="acard"><h2>A problem with the software itself?</h2><p class="amuted">If something in the weather page or this admin area doesn\'t work as it should (not the weather data), you can report it to the project on GitHub. You need a free GitHub account; your website version and PHP version are filled in for you.</p>'
    . '<p class="alinks"><a href="' . h($gh) . '" target="_blank" rel="noopener noreferrer">Report a problem on GitHub<span class="asr"> (opens in a new tab)</span> ↗</a>'
    . '<a href="https://github.com/' . h(REL_REPO) . '/issues/new/choose" target="_blank" rel="noopener noreferrer">Suggest an idea or a better translation<span class="asr"> (opens in a new tab)</span> ↗</a></p></section>';
  fb_seen();                                                   // seen now: the "New" marks show this once, and the tab's number goes
  page('Feedback', $html);
}

// ---------------- seo: search engines and link previews (2026-12-13) ----------------
if ($p === 'seo') {
  require __DIR__ . '/lib/site.php';
  $GLOBALS['ADMIN_CUR'] = 'seo';
  $s = site_read(); $was = $s['seo'];
  if ($post) {
    $u = trim((string)($_POST['url'] ?? ''));
    if ($u !== '' && !seo_url_ok($u)) { flash('The public address must look like https://weather.example.com/ or https://example.com/pws/ (no ? or #). Nothing was changed.'); go('./?p=seo'); }
    $new = site_clean_seo(['index' => !empty($_POST['index']), 'url' => $u]);
    $what = [];
    if ($new['index'] !== $was['index']) $what[] = $new['index'] ? 'search engines may list the site' : 'hidden from search engines';
    if ($new['url'] !== $was['url']) $what[] = 'public address: ' . ($new['url'] ?: 'worked out from each visit');
    if (!$what) { flash('Nothing was changed.'); go('./?p=seo'); }
    $s['seo'] = $new;
    if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go('./?p=seo'); }
    admin_log('Search: ' . implode('; ', $what));
    flash('Saved. Search engines see the change the next time they visit, usually within days.');
    go('./?p=seo');
  }
  $sn = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php'));
  $base = seo_base($was, rtrim(dirname(dirname($sn)), '/') . '/index.php');
  $host = (string)parse_url($base, PHP_URL_HOST); $dir = (string)parse_url($base, PHP_URL_PATH);
  $local = $was['url'] === '' && (!str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) || preg_match('/\.(local|lan|home|internal|localdomain)$/', $host));
  // The address real visitors from the internet use (lib/seo.php seo_seen, noted by index.php): previews show it instead of the home address
  $seen = seo_seen(); $seenTxt = '';
  if ($seen) {
    $seenTxt = '<p class="ahint"><b>Visitors from the internet use:</b> <a href="' . h($seen['url']) . '" target="_blank" rel="noopener">' . h($seen['url']) . '<span class="asr"> (opens in a new tab)</span></a>'
      . ' (seen in ' . $seen['h'] . ' hour' . ($seen['h'] === 1 ? '' : 's') . ', last ' . h(st_time($seen['last'], 'j M, H:i')) . ').'
      . ($was['url'] !== '' && $was['url'] !== $seen['url'] ? ' This differs from the public address saved above: check which one is right.' : '')
      . ($seen['n'] > 1 ? ' Other addresses were seen too; this is the one seen most.' : '') . '</p>';
    if ($local) { $base = $seen['url']; $host = (string)parse_url($base, PHP_URL_HOST); $dir = (string)parse_url($base, PHP_URL_PATH); $local = false; }
  }
  $st = seo_station(); $on = $s['lang']['on'];
  $ht = (string)@file_get_contents(dirname(__DIR__) . '/.htaccess');
  $front = (bool)preg_match('/^\s*DirectoryIndex\s+index\.php\b/mi', $ht);
  $html = '<p class="amuted">Search engines and chat apps read the page before its scripts run. The page\'s front door (index.php) therefore writes the station\'s name, a short description, the language versions and a share picture into it, in each visitor\'s language. This page controls that.</p>'
    . '<p class="asum ast-' . ($was['index'] ? 'ok' : 'info') . '">' . ($was['index'] ? 'Search engines may list the site' : 'Hidden from search engines: every page says "noindex"') . '</p>'
    . '<form method="post" action="./?p=seo" class="alay">' . csrf_field()
    . '<section class="acard"><h2>Search engines</h2>'
    . '<label class="acshow anon"><input type="checkbox" name="index" value="1"' . ($was['index'] ? ' checked' : '') . '> <span class="acname">Let search engines list the site</span></label>'
    . '<p class="ahint">Off: the page asks search engines not to show it in results (a page that is already listed drops out after their next visit). Visitors with the address can still open it.</p>'
    . '<div class="asearch"><label>Public address (optional) <input type="url" name="url" value="' . h($was['url']) . '" placeholder="' . h($base) . '" maxlength="200" aria-describedby="seourlh"></label></div>'
    . '<p class="ahint" id="seourlh">The address people use from the internet, for example https://weather.example.com/ or https://example.com/pws/. Leave it empty and the page works it out from each visit, which is right in most cases. Fill it in when the address search engines should show differs from the one the server sees (some proxies change it), or to see the right address in the previews below.</p>'
    . $seenTxt
    . ($local ? '<p class="amsg">You opened the admin area with a home-network address (' . h($host) . '), so the previews below show that address for now. Visitors from the internet get their own address, and once one has visited, this page shows it and uses it in the previews. You don\'t need to fill in the box for that.</p>' : '')
    . '</section><div class="aactions"><button class="abtn aprimary" type="submit">Save</button></div></form>';
  // Search result previews, one per language that is on
  $pv = '';
  foreach ($on as $c) {
    $tx = seo_texts($c, $st); $u = count($on) > 1 ? seo_lurl($base, $c) : $base;
    $pv .= '<div class="serp" lang="' . h(seo_tag($c)) . '"><span class="serpl">' . h(LANG_ALL[$c]['en']) . '</span><span class="serpu">' . h($u) . '</span><span class="serpt">' . h($tx['title']) . '</span><span class="serpd">' . h($tx['desc']) . '</span></div>';
  }
  $html .= '<section class="acard"><h2>How it may look in search results</h2><p class="amuted">Search engines choose their own wording at times; this is what the page offers them. The place names come from the Station page and the language packs (change a name\'s translation on the Languages page, e.g. "' . h($st['name']) . '"). The description: Languages page, search for "Live weather from".</p><div class="serps">' . $pv . '</div></section>';
  // robots.txt and the sitemap
  $lines = "User-agent: *\nDisallow: {$dir}admin/\nDisallow: {$dir}tools/" . ($was['index'] ? "\nSitemap: {$base}sitemap.xml" : '');   // = robots.php
  $html .= '<section class="acard"><h2>robots.txt and sitemap</h2>'
    . ($dir === '/' ? '<p>The site is at the root of its address, so search engines read its own <a href="' . h($base) . 'robots.txt" target="_blank" rel="noopener">robots.txt<span class="asr"> (opens in a new tab)</span></a>, which points them to the <a href="' . h($base) . 'sitemap.xml" target="_blank" rel="noopener">sitemap<span class="asr"> (opens in a new tab)</span></a> (the page in every language).</p>'
      : '<p>The site is in a folder (' . h($dir) . '). Search engines read robots.txt only at the root of an address, so the site\'s own copy is never read there. If you manage the root of this address, add these lines to its robots.txt; if not, nothing is lost: the page and its <a href="' . h($base) . 'sitemap.xml" target="_blank" rel="noopener">sitemap<span class="asr"> (opens in a new tab)</span></a> still work.</p><pre class="asql">' . h($lines) . '</pre>')
    . (!$front ? '<p class="amsg"><b>Check .htaccess:</b> its DirectoryIndex line doesn\'t start with index.php, so visitors may get index.html without these tags. The project\'s .htaccess has <code>DirectoryIndex index.php index.html</code>.</p>' : '')
    . '</section>';
  $html .= '<section class="acard"><h2>Getting found</h2><ul class="aseotips">'
    . '<li><b>Google:</b> add the site in <a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer">Google Search Console<span class="asr"> (opens in a new tab)</span> ↗</a> (with Cloudflare the DNS check is the easiest way to prove it\'s yours), then send it the sitemap address: <code>' . h($base) . 'sitemap.xml</code>. It shows which searches found you and any problems it saw.</li>'
    . '<li><b>Bing</b> (also used by DuckDuckGo and others): <a href="https://www.bing.com/webmasters" target="_blank" rel="noopener noreferrer">Bing Webmaster Tools<span class="asr"> (opens in a new tab)</span> ↗</a> can copy the site over from Google Search Console.</li>'
    . '<li>Links from other sites help most: a local community page, a weather network (Windy, PWSweather, CWOP) or a club that lists stations.</li>'
    . '<li>Cloudflare\'s bot protection lets the known search engines through. Robots and test tools never count as visitors on the Visitors page.</li>'
    . '<li>It takes days to weeks before a new or changed site shows in results.</li></ul></section>';
  page('Search', $html);
}

// ---------------- station: where it is and what it is called (setup step 1, 2026-12-16; replaces editing station_config.php and config.js by hand) ----------------
// GET &at=lat,lon&cc=XX = JSON for admin.js: nearest airports and, in Japan, JMA's town and stations (lib/home.php). Town search and names come from
// the site's own place.php. Every box is a normal form field, so the page also works without script.
if ($p === 'station') {
  require __DIR__ . '/lib/stationform.php';                                // with lib/home.php and site.php
  $GLOBALS['ADMIN_CUR'] = 'station';
  if (isset($_GET['at'])) {
    session_write_close(); header('Content-Type: application/json; charset=utf-8');
    if (!preg_match('/^(-?\d{1,2}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)$/', (string)$_GET['at'], $m) || abs((float)$m[1]) > 90 || abs((float)$m[2]) > 180) { http_response_code(400); echo '{"ok":false}'; exit; }
    $la = round((float)$m[1], 2); $lo = round((float)$m[2], 2);
    echo json_encode(['ok' => true, 'airports' => home_airports($la, $lo), 'jma' => ($_GET['cc'] ?? '') === 'JP' ? home_jma($la, $lo) : null], JSON_UNESCAPED_UNICODE); exit;
  }
  $was = home_now();
  if ($post && ($_POST['do'] ?? '') === 'files') {                         // back to the settings files (a copy stays in admin_data/backups/)
    site_backup('station'); if (is_file(station_file()) && !@unlink(station_file())) { flash('Could not remove the saved station: is admin_data/ writable?'); go('./?p=station'); }
    home_drop_caches(); admin_log('Station: back to the settings files'); flash('Done. The site uses station_config.php and config.js again.'); go('./?p=station');
  }
  if ($post) {
    [$new, $bad] = station_check($_POST);
    if ($new['source'] === 'link' && $was['source'] !== 'link') {         // switching to the Station link: only once readings are really arriving
      $lf = dirname(__DIR__) . '/admin_data/push-live.json'; clearstatcache();
      if (!is_file($lf) || filemtime($lf) < time() - 600) $bad['source'] = 'Nothing has arrived through the Station link in the last 10 minutes. Set it up on the Station link page first, then choose this again.';
    }
    if ($new['live'] !== ($was['live'] ?? '') && !isset($bad['live']) && ($le = live_check($new['live'])) !== '') $bad['live'] = $le;
    if ($new['airport'] === '' && !isset($bad['airport'])) $bad['airport'] = 'Please enter an airport code. You can hide the airport card on the Layout page.';
    if ($bad) { $_SESSION['stform'] = [array_intersect_key(array_map(fn($v) => is_string($v) ? substr($v, 0, 300) : '', $_POST), array_flip(STATION_FIELDS)), $bad]; go('./?p=station'); }
    if (!station_changes($new, $was) && STATION_SAVED) { flash('Nothing was changed.'); go('./?p=station'); }
    if ($e = station_save($new, $was)) { flash($e); go('./?p=station'); }
    flash('Saved. The weather page uses it the next time it loads.'); go('./?p=station');
  }
  [$cur, $bad] = $_SESSION['stform'] ?? [$was, []]; unset($_SESSION['stform']); $cur += array_fill_keys(STATION_FIELDS, '');
  $xc = home_xw_place();
  $P = station_parts($cur, $bad);                                          // the boxes (admin/lib/stationform.php, shared with the setup guide)
  $html = '<p class="amuted">Tell the site where home is and what to call it. The forecast, warnings, radar, sunrise times and page title all follow from this page. <a href="./?p=setup">Go through the setup guide again</a> to check every step.</p>'
    . '<p class="asum ast-' . (STATION_SAVED ? 'ok' : 'info') . '">' . (STATION_SAVED ? 'Saved on this page' : 'Not saved here yet: using the settings files') . '</p>'
    . ($bad ? '<p class="amsg astbad" role="alert"><b>Not saved.</b> ' . h(implode(' ', array_unique($bad))) . '</p>' : '')
    . ($xc !== '' ? '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><b>Xweather is asked about another place</b><p>The <code>place</code> line in xweather_config.php (' . h($xc) . ') wins over this page for Xweather\'s forecast and alerts. Remove that line to use the location below.</p></div></div>' : '')
    . '<form method="post" action="./?p=station" id="stform">' . csrf_field()
    . '<section class="acard"><h2>Where does the weather come from?</h2>' . $P['source'] . '</section>'
    . '<section class="acard"><h2>Location</h2>' . $P['location'] . '</section>'
    . '<section class="acard"><h2>Name</h2>' . $P['name'] . '</section>'
    . '<section class="acard"><h2>Airport</h2>' . $P['airport'] . '</section>'
    . '<section class="acard" id="stjma"' . ($cur['cc'] === 'JP' ? '' : ' hidden') . '><h2>Japan: warnings and snow</h2>' . $P['jma'] . '</section>'
    . '<div class="aactions"><button class="abtn aprimary" type="submit">Save station</button><a class="abtn" href="./?p=station">Undo changes</a></div></form>'
    . (STATION_SAVED ? '<form method="post" action="./?p=station">' . csrf_field() . '<input type="hidden" name="do" value="files"><p class="amuted">This page wins over station_config.php and config.js. <button class="abtn asmall" type="submit" data-confirm="Use the values in station_config.php and config.js again? A copy of this page\'s values is kept in admin_data/backups.">Use the files instead</button></p></form>' : '');
  page('Station', $html);
}

// ---------------- notice: a short note under the page header (2026-12-05) ----------------
if ($p === 'notice') {
  require __DIR__ . '/lib/site.php';
  $GLOBALS['ADMIN_CUR'] = 'notice';
  $s = site_read(); $was = $s['notice'];
  if ($post) {
    $txt = trim((string)($_POST['text'] ?? ''));
    $bad = notice_problem($txt);
    $from = (string)($_POST['from'] ?? ''); $to = (string)($_POST['to'] ?? '');
    if ($bad === '' && (($from !== '' && notice_dt($from) === '') || ($to !== '' && notice_dt($to) === ''))) $bad = 'A start or end time is not a date and time.';
    if ($bad === '' && !empty($_POST['on']) && $txt === '') $bad = 'Type the notice first, then switch it on.';
    $new = site_clean_notice(['on' => !empty($_POST['on']), 'text' => $txt, 'kind' => $_POST['kind'] ?? '', 'from' => $from, 'to' => $to]);
    if ($bad === '' && $new['from'] !== '' && $new['to'] !== '' && notice_ts($new['to']) <= notice_ts($new['from'])) $bad = 'The end time must be after the start time.';
    if ($bad !== '') { $_SESSION['nform'] = ['on' => !empty($_POST['on']), 'text' => $txt, 'kind' => $new['kind'], 'from' => $from, 'to' => $to]; flash($bad . ' Nothing was changed.'); go('./?p=notice'); }
    $what = [];
    if ($new['on'] !== $was['on']) $what[] = $new['on'] ? 'switched on' : 'switched off';
    if ($new['text'] !== $was['text']) $what[] = 'text: "' . (preg_match('/^.{0,80}/su', $new['text'], $m) ? $m[0] : '') . (strlen($new['text']) > strlen($m[0] ?? '') ? '…' : '') . '"';
    if ($new['kind'] !== $was['kind']) $what[] = $new['kind'] === 'warn' ? 'colour: warning' : 'colour: information';
    if ($new['from'] !== $was['from'] || $new['to'] !== $was['to']) $what[] = 'times: ' . ($new['from'] ?: 'now') . ' to ' . ($new['to'] ?: 'until switched off');
    if (!$what) { flash('Nothing was changed.'); go('./?p=notice'); }
    $s['notice'] = $new;
    if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go('./?p=notice'); }
    admin_log('Notice: ' . implode('; ', $what));
    $w = notice_when($new);
    flash('Saved. ' . ['on' => 'Visitors see the notice the next time they load the page.', 'off' => 'The notice is off: visitors don\'t see it.', 'soon' => 'It will show from ' . str_replace('T', ' ', $new['from']) . '.', 'over' => 'Its end time has passed, so visitors don\'t see it. Change or clear the end time to show it again.'][$w]);
    go('./?p=notice');
  }
  $cur = $_SESSION['nform'] ?? $was; unset($_SESSION['nform']);
  $w = notice_when(site_clean_notice($was));
  $state = ['on' => ['ok', 'Showing now' . ($was['to'] !== '' ? ', until ' . str_replace('T', ' ', $was['to']) : '')], 'off' => ['info', 'Off: visitors don\'t see a notice'],
            'soon' => ['warn', 'Switched on, shows from ' . str_replace('T', ' ', $was['from'])], 'over' => ['info', 'Ended at ' . str_replace('T', ' ', $was['to']) . ': visitors don\'t see it']][$w];
  $kinds = ''; foreach (['info' => 'Information (your accent colour)', 'warn' => 'Warning (amber)'] as $k => $l) $kinds .= '<label class="aopt"><input type="radio" name="kind" value="' . $k . '"' . ($cur['kind'] === $k ? ' checked' : '') . '> <span>' . $l . '</span></label>';
  page('Notice', '<p class="amuted">A short note shown to every visitor under the page header, for example "Site maintenance on Sunday from 10:00 to 12:00". Visitors can close it; a changed notice shows again.</p>'
    . '<p class="asum ast-' . $state[0] . '">' . h($state[1]) . '</p>'
    . '<form method="post" action="./?p=notice" class="alay" id="ntform">' . csrf_field()
    . '<section class="acard"><h2>Notice</h2>'
    . '<label class="acshow anon"><input type="checkbox" name="on" value="1"' . (!empty($cur['on']) ? ' checked' : '') . '> <span class="acname">Show the notice</span></label>'
    . '<div class="nttop"><div class="ntbar" role="toolbar" aria-label="Formatting" aria-controls="nttext"><button type="button" class="abtn aicon" data-mark="**" aria-label="Bold" title="Bold: wraps the selected words in **"><b>B</b></button>'
    . '<button type="button" class="abtn aicon" data-mark="*" aria-label="Italic" title="Italic: wraps the selected words in *"><i>I</i></button>'
    . '<button type="button" class="abtn aicon" data-mark="__" aria-label="Underline" title="Underline: wraps the selected words in __"><u>U</u></button></div><span id="ntcount" class="ntcount"></span><span id="ntlive" class="asr" aria-live="polite"></span></div>'
    . '<label for="nttext" class="asr">Notice text</label><textarea id="nttext" name="text" rows="2" maxlength="' . NOTICE_MAX . '" class="nttext" aria-describedby="nthelp ntcount">' . h($cur['text']) . '</textarea>'
    . '<p class="ahint" id="nthelp">One line, up to ' . NOTICE_MAX . ' characters, in the page\'s own font. Select words and press B, I or U, or type the marks yourself: **bold**, *italic*, __underline__.</p>'
    . '<p class="ahint">Preview:</p><div class="ntprev ntprev-' . h($cur['kind']) . '" id="ntprev"><span class="ntic" aria-hidden="true">' . ($cur['kind'] === 'warn' ? '!' : 'i') . '</span><span id="ntprevtxt">' . ($cur['text'] !== '' ? notice_html($cur['text']) : '<span class="amuted">Your notice appears here.</span>') . '</span></div>'
    . '</section>'
    . '<section class="acard"><h2>Colour</h2><div class="aopts" role="radiogroup" aria-label="Colour">' . $kinds . '</div></section>'
    . '<section class="acard"><h2>When (optional)</h2><p class="amuted">Station time (' . h(STATION_TZ) . '). Leave both empty to show it as long as it is switched on. With an end time it hides itself, also on pages that are already open.</p>'
    . '<div class="asearch"><label>Show from <input type="datetime-local" name="from" value="' . h($cur['from']) . '"></label><label>Until <input type="datetime-local" name="to" value="' . h($cur['to']) . '"></label></div></section>'
    . '<div class="aactions"><button class="abtn aprimary" type="submit">Save notice</button><a class="abtn" href="./?p=notice">Undo changes</a></div></form>'
    . '<p class="amuted">The notice is shown as typed in every language (it is not translated).</p>');
}

// ---------------- look: default theme, accent colour, font (admin step 4) ----------------
if ($p === 'look') {
  require __DIR__ . '/lib/site.php';
  $GLOBALS['ADMIN_CUR'] = 'look';
  if (!$post && isset($_GET['derive'])) {                                   // live preview of a custom colour (admin.js); same maths as saving
    header('Content-Type: application/json; charset=utf-8'); $hx = look_hex((string)$_GET['derive']);
    if (!$hx) { echo '{"ok":false}'; exit; }
    $d = look_derive($hx); echo json_encode(['ok' => true, 'shades' => $d, 'checks' => look_checks($d)]); exit;
  }
  $s = site_read(); $was = $s['look'];
  if ($post) {
    if (!empty($_POST['reset'])) $new = site_clean_look([]);
    else {
      $acc = (string)($_POST['accent'] ?? ''); $cus = look_hex($_POST['custom'] ?? '');
      if ($acc === 'custom' && !$cus) { flash('That custom colour is not a colour code such as #1e88e5. Nothing was changed.'); go('./?p=look'); }
      $new = site_clean_look(['mode' => $_POST['mode'] ?? '', 'accent' => $acc, 'custom' => $cus ?? $was['custom'], 'font' => $_POST['font'] ?? '', 'sunauto' => !empty($_POST['sunauto'])]);
    }
    if (array_filter(look_checks(look_shades($new)), fn($c) => !$c['ok'])) { flash('That colour would not be readable enough, so nothing was changed.'); go('./?p=look'); }   // never happens with the derived shades; a last guard
    $what = [];
    if ($new['mode'] !== $was['mode']) $what[] = 'theme for new visitors: ' . LOOK_MODES[$new['mode']];
    if ($new['accent'] !== $was['accent'] || ($new['accent'] === 'custom' && $new['custom'] !== $was['custom'])) $what[] = 'accent: ' . ($new['accent'] === 'custom' ? 'custom ' . $new['custom'] : LOOK_PRESETS[$new['accent']]['name']);
    if ($new['font'] !== $was['font']) $what[] = 'font: ' . LOOK_FONTS[$new['font']]['name'];
    if ($new['sunauto'] !== $was['sunauto']) $what[] = 'Auto theme (sunrise/sunset) ' . ($new['sunauto'] ? 'offered' : 'switched off');
    if (!$what) { flash('Nothing was changed.'); go('./?p=look'); }
    $s['look'] = $new;
    if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go('./?p=look'); }
    admin_log('Look: ' . (!empty($_POST['reset']) ? 'back to the original (' . implode('; ', $what) . ')' : implode('; ', $what)));
    flash('Saved. Visitors see the new look the next time they load the page.'); go('./?p=look');
  }
  $cur = $was;
  // small picture of the accent in use: a dark card and a light card, each with a selected chip, a link and a button
  $svg = function (array $a, string $id = '') {
    $half = function (int $x, bool $dark) use ($a) {
      $bg = $dark ? '#111827' : '#ffffff'; $fg = $dark ? '#f1f5f9' : '#0f172a'; $ac = $dark ? $a['d'] : $a['l'];
      return '<rect x="' . $x . '" y="0" width="150" height="74" rx="10" fill="' . $bg . '"' . ($dark ? '' : ' stroke="#cbd5e1"') . '/>'
        . '<rect x="' . ($x + 10) . '" y="10" width="42" height="22" rx="11" fill="' . $a['t'] . '" fill-opacity=".4" class="pv-t"/>'
        . '<text x="' . ($x + 31) . '" y="25.5" text-anchor="middle" font-size="12" font-weight="700" fill="' . $fg . '">°C</text>'
        . '<text x="' . ($x + 62) . '" y="25.5" font-size="12" font-weight="600" fill="' . $ac . '" text-decoration="underline" class="' . ($dark ? 'pv-d' : 'pv-l') . '">A link</text>'
        . '<rect x="' . ($x + 10) . '" y="40" width="84" height="24" rx="12" fill="' . $a['l'] . '" class="pv-b"/>'
        . '<text x="' . ($x + 52) . '" y="56.5" text-anchor="middle" font-size="12" font-weight="600" fill="#ffffff">Button</text>'
        . '<rect x="' . ($x + 104) . '" y="40" width="36" height="24" rx="8" fill="none" stroke="' . $ac . '" stroke-width="2" class="' . ($dark ? 'pv-ds' : 'pv-ls') . '"/>';
    };
    return '<svg class="apv" viewBox="0 0 310 74" role="img" aria-label="Example: dark theme on the left, light theme on the right"' . ($id ? ' id="' . $id . '"' : '') . '>' . $half(0, true) . $half(160, false) . '</svg>';
  };
  $chk = fn(array $a) => implode('', array_map(fn($c) => '<li class="' . ($c['ok'] ? 'aok' : 'abad') . '"><b>' . ($c['ok'] ? '✓' : '✗') . '</b> ' . h($c['what']) . ': ' . number_format($c['ratio'], 1) . ':1 <span class="amuted">(needs ' . $c['need'] . ':1)</span></li>', look_checks($a)));
  $modes = ''; foreach (LOOK_MODES as $k => $n) $modes .= '<label class="aopt"><input type="radio" name="mode" value="' . $k . '"' . ($cur['mode'] === $k ? ' checked' : '') . '> <span>' . h($n) . '</span></label>';
  $accs = '';
  foreach (LOOK_PRESETS as $k => $pz) $accs .= '<label class="aopt aacc"><span class="aoptt"><input type="radio" name="accent" value="' . $k . '"' . ($cur['accent'] === $k ? ' checked' : '') . '> ' . h($pz['name']) . '</span>' . $svg($pz) . '</label>';
  $cd = look_derive($cur['custom']);
  $accs .= '<div class="aopt aacc acustom"><label class="aoptt"><input type="radio" name="accent" value="custom" id="acccustom"' . ($cur['accent'] === 'custom' ? ' checked' : '') . '> Your own colour</label>'
    . '<label class="acolor">Colour <input type="color" name="custom" id="acccolor" value="' . h($cur['custom']) . '"> <code id="acchex">' . h($cur['custom']) . '</code></label>'
    . $svg($cd, 'accpv') . '<p class="ahint">Shown a little lighter or darker where needed, so it stays readable in both themes:</p><ul class="achk" id="accchk" aria-live="polite">' . $chk($cd) . '</ul></div>';
  $fonts = ''; foreach (LOOK_FONTS as $k => $f) $fonts .= '<label class="aopt afont"><span class="aoptt"><input type="radio" name="font" value="' . $k . '"' . ($cur['font'] === $k ? ' checked' : '') . '> ' . h($f['name']) . '</span>'
    . '<span class="afs afs-' . $k . '">Partly sunny · 18° · Wind 12 km/h · Il1 O0</span><span class="ahint">' . h($f['note']) . '</span></label>';
  page('Look', '<p class="amuted">Choose how the site looks to your visitors. Every choice here has been checked to stay readable (WCAG AA contrast) in both the dark and the light theme.</p>'
    . '<form method="post" action="./?p=look" class="alay">' . csrf_field()
    . '<section class="acard"><h2>Theme for new visitors</h2><p class="amuted">What a visitor sees on their first visit. They can still switch with the Theme button, and their choice is remembered.</p><div class="aopts" role="radiogroup" aria-label="Theme for new visitors">' . $modes . '</div>'
      . '<h3>Auto by sunrise and sunset</h3><div class="aopts"><label class="aopt"><input type="checkbox" name="sunauto" value="1"' . ($cur['sunauto'] ? ' checked' : '') . '> <span>Offer <b>Auto</b> in the Theme button</span></label></div>'
      . '<p class="ahint">Auto turns the page light at sunrise and dark at sunset at the place being shown, at the same moment as the Now card\'s day and night sky, with a gentle fade (it waits while the visitor is using the page). Switched off, the button is hidden and visitors who had chosen Auto get the theme for new visitors above. When that theme is Auto, new visitors still get it until they pick Light or Dark.</p></section>'
    . '<section class="acard"><h2>Accent colour</h2><p class="amuted">Used for buttons, selected choices, links and the outline that shows keyboard focus. Weather colours (rain blue, wind strength, warnings) never change, so they keep their meaning. Red, amber and green already mean warnings on the page, so another colour is clearer.</p>'
    . '<div class="aaccs" role="radiogroup" aria-label="Accent colour">' . $accs . '</div><noscript><p class="amuted">The live check of your own colour needs JavaScript; it is checked again when you save.</p></noscript></section>'
    . '<section class="acard"><h2>Font</h2><p class="amuted">All fonts are stored on your own site, so visitors\' browsers never contact a font service. Japanese, Chinese and Korean text always uses the visitor\'s own font.</p><div class="aopts afonts" role="radiogroup" aria-label="Font">' . $fonts . '</div></section>'
    . '<div class="aactions"><button class="abtn aprimary" type="submit">Save look</button><a class="abtn" href="./?p=look">Undo changes</a>'
    . '<button class="abtn" type="submit" name="reset" value="1" data-confirm="Go back to the original look (dark theme, Auto offered, sky blue, Manrope)?">Back to the original look</button></div></form>');
}

// ---------------- layout: which cards show, and in what order (admin step 2) ----------------
if ($p === 'layout') {
  require __DIR__ . '/lib/site.php';
  $GLOBALS['ADMIN_CUR'] = 'layout';
  $s = site_read(); $was = $s['cards']; $rwas = $s['radar'];
  if ($post) {
    if (!empty($_POST['reset'])) $new = site_clean_cards([]);
    else {
      $show = array_filter((array)($_POST['show'] ?? []), 'is_string'); $extra = array_filter((array)($_POST['extra'] ?? []), 'is_string');
      $off = array_merge(array_values(array_filter(array_keys(SITE_CARDS), fn($id) => !SITE_CARDS[$id]['keep'] && !in_array($id, $show, true))),
                         array_values(array_filter(array_keys(SITE_EXTRAS), fn($id) => !in_array($id, $extra, true))));
      $new = site_clean_cards(['order' => (array)($_POST['order'] ?? []), 'off' => $off]);
      $s['radar'] = ['home' => !empty($_POST['rmhome']), 'places' => !empty($_POST['rmplaces'])];   // ("Back to the original layout" leaves these alone: it is about the cards)
    }
    // a short, readable note for the change log: what was hidden / shown, and whether the order changed
    $nm = fn($id) => (SITE_CARDS[$id] ?? SITE_EXTRAS[$id])['name'];
    $hid = array_diff($new['off'], $was['off']); $sho = array_diff($was['off'], $new['off']); $what = [];
    if ($hid) $what[] = 'hid ' . implode(', ', array_map($nm, $hid));
    if ($sho) $what[] = 'showed ' . implode(', ', array_map($nm, $sho));
    if ($new['order'] !== $was['order']) $what[] = 'changed the order';
    foreach (['home' => 'your station', 'places' => 'visitors’ places'] as $k => $t) if ($s['radar'][$k] !== $rwas[$k]) $what[] = 'name on the radar map for ' . $t . ($s['radar'][$k] ? ' on' : ' off');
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
  // the radar map's name label: what on and off look like, for a city the map names itself and a small town it doesn't (owner's idea 2026-12-19)
  $opt = fn($n, $on, $t, $note) => '<li class="acrow acfix acopt"><span class="acmain"><label class="acshow"><input type="checkbox" name="' . $n . '" value="1"' . ($on ? ' checked' : '') . '> <span class="acname">' . $t . '</span></label><span class="ahint">' . $note . '</span></span></li>';
  $fig = fn($f, $cap, $alt) => '<figure><img src="assets/radar-' . $f . '.webp?v=' . ADMIN_V . '" width="260" height="110" loading="lazy" alt="' . $alt . '"><figcaption>' . $cap . '</figcaption></figure>';
  $rad = '<section class="acard" id="radarname"><h2>Name on the radar map</h2><p class="amuted">A dot always marks the place shown. Here you choose whether its name stands beside the dot.</p><ul class="acards">'
    . $opt('rmhome', $s['radar']['home'], 'Show the name of your own station', 'On is best for a small place the map doesn’t name. If your town’s name is already printed on the map, switch this off so it isn’t there twice.')
    . $opt('rmplaces', $s['radar']['places'], 'Show the name of places visitors pick', 'On: every place gets its name, also small towns, but a big city’s name appears twice and the dot covers part of the first one. Off: no doubled names, but a small town is only a dot; its name is still in the page’s heading.')
    . '</ul><div class="arnx"><div><h3>A big city, which the map names itself</h3><div class="arnp">' . $fig('city-on', '<b>On:</b> the name is there twice', 'Radar map of London with the name on: the map’s own word London is half covered by the dot, with a second London beside it') . $fig('city-off', '<b>Off:</b> only the map’s own name', 'Radar map of London with the name off: the dot lies on the map’s own word London') . '</div></div>'
    . '<div><h3>A small town, which the map doesn’t name</h3><div class="arnp">' . $fig('town-on', '<b>On:</b> the town is named', 'Radar map of Fujisato with the name on: the word Fujisato beside the dot') . $fig('town-off', '<b>Off:</b> only a dot', 'Radar map of Fujisato with the name off: a dot without a name') . '</div></div></div>'
    . '<p class="ahint">This is for the site’s own radar map, which needs an Xweather key. The Windy map shown without a key isn’t affected. Doubled names only happen on the English page: in other languages the page writes the town names itself, and never one twice.</p></section>';
  page('Layout', '<p class="amuted">Choose which cards your visitors see, and in what order. Changes apply when you press <b>Save layout</b>.</p>'
    . '<form method="post" action="./?p=layout" class="alay" id="layform">' . csrf_field()
    . '<div class="alaycols"><section class="acard"><h2>Cards</h2><p class="amuted">Untick a card to hide it. Move cards with the arrow buttons, or drag them by the handle on the left. Phones show the cards one under another in this order.</p>'
    . '<ol class="acards" id="cardlist">' . $rows . '</ol></section>'
    . '<section class="acard aprevcard"><h2>Preview</h2><div class="aseg" role="group" aria-label="Screen size"><button type="button" class="abtn" data-cols="4" aria-pressed="true">Wide screen</button><button type="button" class="abtn" data-cols="2" aria-pressed="false">Tablet</button></div>'
    . '<div class="aprev" id="aprev" data-cols="4" aria-hidden="true"></div><p class="amsg" id="agap" hidden></p>'
    . '<noscript><p class="amuted">The preview and the move buttons need JavaScript. Ticking and unticking cards still works.</p></noscript></section></div>'
    . '<section class="acard"><h2>Header extras</h2><ul class="acards">' . $ext . '</ul></section>' . $rad
    . '<div class="aactions"><button class="abtn aprimary" type="submit">Save layout</button><a class="abtn" href="./?p=layout">Undo changes</a>'
    . '<button class="abtn" type="submit" name="reset" value="1" data-confirm="Put every card back in its original place and show them all again?">Back to the original layout</button></div>'
    . '<p class="asr" id="alive" aria-live="polite"></p></form>');
}

// ---------------- status page (read-only) ----------------
require __DIR__ . '/lib/status.php'; $GLOBALS['ADMIN_CUR'] = 'status';
$lab = ['ok' => 'OK', 'warn' => 'Check', 'bad' => 'Problem', 'info' => 'Info', 'upd' => 'Update'];
$html = '<p class="amuted">A read-only overview of everything the site depends on. Checked just now, ' . h(st_time(time(), 'H:i')) . ' station time. Reload to check again.</p>';
$counts = ['bad' => 0, 'warn' => 0];
$ext = fn(array $l) => str_starts_with($l[1], './') ? '<a href="' . h($l[1]) . '">' . h($l[0]) . '</a>'   // a page of this admin area
  : '<a href="' . h($l[1]) . '" target="_blank" rel="noopener noreferrer">' . h($l[0]) . '<span class="asr"> (opens in a new tab)</span> ↗</a>';
// the red "Update" badge looks like a button, so it is one: it opens the row's first link (a forum user pressed it and nothing happened, 2027-01-02)
$upd = fn(array $it) => '<a class="ast ast-bad" href="' . h($it['links'][0][1]) . '"' . (str_starts_with($it['links'][0][1], './') ? '' : ' target="_blank" rel="noopener noreferrer"') . '>Update<span class="asr">: ' . h($it['name'] . ', ' . $it['links'][0][0]) . '</span></a>';
foreach (status_sections() as [$title, $items]) {
  $html .= '<section class="acard"><h2>' . h($title) . '</h2><ul class="alist">';
  foreach ($items as $it) {
    if (isset($counts[$it['state']])) $counts[$it['state']]++;            // 'upd' (a newer CumulusMX) is shown red but is not a problem
    $html .= '<li>' . ($it['state'] === 'upd' && $it['links'] ? $upd($it) : '<span class="ast ast-' . ($it['state'] === 'upd' ? 'bad' : h($it['state'])) . '">' . $lab[$it['state']] . '</span>') . '<span class="aname2">' . h($it['name']) . '</span><span class="aval">' . h($it['text'])
      . ($it['hint'] !== '' ? '<span class="ahint">' . h($it['hint']) . '</span>' : '')
      . ($it['links'] ? '<span class="alinks">' . implode('', array_map($ext, $it['links'])) . '</span>' : '') . '</span></li>';
  }
  $html .= '</ul></section>';
}
$sum = $counts['bad'] ? $counts['bad'] . ' problem' . ($counts['bad'] > 1 ? 's' : '') . ($counts['warn'] ? ' and ' . $counts['warn'] . ' to check' : '') : ($counts['warn'] ? $counts['warn'] . ' thing' . ($counts['warn'] > 1 ? 's' : '') . ' to check' : 'Everything is working');
// console chip (owner's request 2026-12-05): details CumulusMX sends in data/console.txt (tools/cumulusmx/console.txt), or the WiFiLogger with the Station link (console_link); a <details> so
// it opens by click, tap or keyboard without script (admin.js adds hover and closes it on Esc / outside click)
$con = STATION_LIVE ? console_read(dirname(__DIR__)) : null;
if ($con) {
  $cs = console_summary($con);
  $chip = '<details class="acon" id="acon"><summary class="ast ast-' . h($cs['state']) . '">' . h($cs['chip']) . '</summary><div class="aconpop"><ul class="aconl">'
    . implode('', array_map(fn($r) => '<li><span class="aname2">' . h($r[0]) . '</span><span' . ($r[2] === 'bad' || $r[2] === 'warn' ? ' class="acon-' . $r[2] . '"' : '') . '>' . h($r[1]) . '</span></li>', $cs['rows'])) . '</ul>'
    . '<p class="ahint">Sent by ' . (STATION_SRC === 'link' ? 'the station\'s logger ' : 'CumulusMX ') . h(ago_txt($con['at'])) . ' (' . h(st_time($con['at'], 'H:i')) . '). Battery red below 3.6 V, amber below 4.0 V' . (STATION_SRC === 'link' ? '; the transmitter only says fine or low.' . (!empty($con['rxat']) ? ' Reception was asked at ' . h(st_time($con['rxat'], 'H:i')) . ' and counts since midnight: amber below 90 %, red below 75 %.' : '') : '; reception amber below 90 %, red below 75 %.') . '</p></div></details>';
} elseif (!STATION_LIVE) $chip = '';
elseif (STATION_SRC === 'link') $chip = '<details class="acon" id="acon"><summary class="ast ast-info">Console: no details</summary><div class="aconpop"><p>Your station\'s messages say nothing about its batteries. So far this works with a WiFiLogger in a Davis console.</p></div></details>';
else $chip = '<details class="acon" id="acon"><summary class="ast ast-info">Console: no details yet</summary><div class="aconpop"><p>Battery and reception details appear here once CumulusMX sends the small extra file <code>data/console.txt</code>. '
    . 'The template is <code>tools/cumulusmx/console.txt</code>; the installation guide ("Console details for the admin area") shows the few settings in CumulusMX.</p></div></details>';
$wz = ad_read('setup.json');                                                // started, not finished: offer to go on
require_once __DIR__ . '/lib/dbbackup.php'; $html = dbk_notice(true) . admin_fc_notice() . $html;                                          // another forecast is clearly closer (2026-12-18)
if (!empty($wz['open'])) $html = '<div class="acall"><span class="acic" aria-hidden="true">i</span><div><b>Setup isn\'t finished</b><p>Pick up where you left off. <a href="./?p=setup">Continue the setup guide</a></p></div></div>' . $html;
$html = '<div class="asumrow"><p class="asum ast-' . ($counts['bad'] ? 'bad' : ($counts['warn'] ? 'warn' : 'ok')) . '">' . h($sum) . '</p>' . $chip . '</div>' . $html;

// ---- Recent activity: admin changes and sign-ins + the troubleshooting log (lib/health.php). Without filters the 5 newest;
// with filters every match, 25 a page. Filters are a plain GET form (chips, dates, type, search), so links can be bookmarked.
$tz = new DateTimeZone(STATION_TZ); $dOk = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && DateTime::createFromFormat('!Y-m-d', $d, $tz) ? $d : '';
$r = in_array($_GET['r'] ?? '', ['today', '7', '30', 'all'], true) ? $_GET['r'] : '';
$from = $dOk($_GET['from'] ?? ''); $to = $dOk($_GET['to'] ?? '');
$t = in_array($_GET['t'] ?? '', ['adm', 'prob'], true) ? $_GET['t'] : '';
$q = preg_match('/^.{0,100}/su', trim((string)($_GET['q'] ?? '')), $qm) ? trim($qm[0]) : ''; $pg = max(1, (int)($_GET['pg'] ?? 1));
$today = (new DateTime('today', $tz));
if ($r === 'all') $from = $to = '';
elseif ($r !== '') { $from = (clone $today)->modify('-' . ['today' => 0, '7' => 6, '30' => 29][$r] . ' days')->format('Y-m-d'); $to = $today->format('Y-m-d'); }
elseif ($from !== '' || $to !== '') { if ($from !== '' && $to !== '' && $from > $to) [$from, $to] = [$to, $from]; }
$filtered = $r !== '' || $from !== '' || $to !== '' || $t !== '' || $q !== '';
$t0 = $from !== '' ? (new DateTime($from, $tz))->getTimestamp() : 0; $t1 = $to !== '' ? (new DateTime($to, $tz))->modify('+1 day')->getTimestamp() : PHP_INT_MAX;
$low = fn($s) => function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
$all = act_entries();
$hits = array_values(array_filter($all, fn($e) => $e['t'] >= $t0 && $e['t'] < $t1 && ($t === '' || ($t === 'adm') === ($e['k'] === 'adm'))
  && ($q === '' || str_contains($low($e['what'] . ' ' . $e['ip']), $low($q)))));
$per = $filtered ? 25 : 5; $pages = max(1, (int)ceil(count($hits) / $per)); $pg = min($pg, $pages); $show = array_slice($hits, ($pg - 1) * $per, $per);
$kind = ['adm' => ['info', 'Admin'], 'down' => ['bad', 'Problem'], 'up' => ['ok', 'Fixed']];
$chipB = fn($v, $l) => '<button class="abtn" type="submit" name="r" value="' . $v . '" aria-pressed="' . ($r === $v ? 'true' : 'false') . '">' . $l . '</button>';
$qs = fn($p) => './?' . http_build_query(array_filter(['r' => $r === '' ? null : $r, 'from' => $r === '' ? $from : null, 'to' => $r === '' ? $to : null, 't' => $t ?: null, 'q' => $q ?: null, 'pg' => $p > 1 ? $p : null], fn($x) => $x !== null && $x !== '')) . '#activity';
$html .= '<section class="acard" id="activity"><h2>Recent activity</h2>'
  . '<p class="amuted">Changes and sign-ins in the admin area, and problems the every-minute checks noticed: ' . (STATION_SRC === 'link' ? 'readings that stop' : 'missed uploads from CumulusMX') . ', the history database, outside services that stop answering, the console. Each problem gets a second line when it is fixed.</p>'
  . '<form method="get" action="./#activity" class="asearch afilt" role="search" aria-label="Filter the activity">'
  . '<button type="submit" class="asr" tabindex="-1" aria-hidden="true">Apply</button>'   // first button: Enter in a box applies the dates, not a chip
  . '<div class="aseg achips ajoin" role="group" aria-label="Time period">' . $chipB('today', 'Today') . $chipB('7', '7 days') . $chipB('30', '30 days') . $chipB('all', 'All') . '</div>'
  . '<label>From <input type="date" name="from" value="' . h($from) . '" max="' . $today->format('Y-m-d') . '"></label>'
  . '<label>To <input type="date" name="to" value="' . h($to) . '" max="' . $today->format('Y-m-d') . '"></label>'
  . '<label>Show <select name="t"><option value="">Everything</option><option value="adm"' . ($t === 'adm' ? ' selected' : '') . '>Admin changes and sign-ins</option><option value="prob"' . ($t === 'prob' ? ' selected' : '') . '>Problems and fixes</option></select></label>'
  . '<label class="agrow">Search <input type="search" name="q" value="' . h($q) . '" maxlength="100" placeholder="for example Xweather, Layout, stopped"></label>'
  . '<span class="abtns"><button class="abtn aprimary" type="submit">Apply</button>' . ($filtered ? ' <a class="abtn" href="./#activity">Clear</a>' : '') . '</span></form>'
  . '<p class="amuted" role="status">' . ($filtered ? count($hits) . ' entr' . (count($hits) === 1 ? 'y matches' : 'ies match') . ($pages > 1 ? ' · page ' . $pg . ' of ' . $pages : '') : 'The ' . min(5, count($all)) . ' newest of ' . count($all) . '. Use the filters to see older ones.') . '</p>'
  . ($show ? '<ul class="alist alog aact">' . implode('', array_map(fn($e) => '<li><span class="aname2">' . h(st_time($e['t'])) . '</span><span class="aval"><span class="ast ast-' . $kind[$e['k']][0] . '">' . $kind[$e['k']][1] . '</span> ' . h($e['what'])
      . ($e['ip'] !== '' ? ' <span class="amuted">from ' . h($e['ip']) . '</span>' : '') . '</span></li>', $show)) . '</ul>' : '<p class="amuted">' . ($filtered ? 'Nothing matches. Try a longer period or another word.' : 'Nothing yet.') . '</p>')
  . ($pages > 1 ? '<nav class="aactions" aria-label="Pages">' . ($pg > 1 ? '<a class="abtn" href="' . h($qs($pg - 1)) . '">‹ Newer</a>' : '') . ($pg < $pages ? '<a class="abtn" href="' . h($qs($pg + 1)) . '">Older ›</a>' : '') . '</nav>' : '')
  . '<p class="ahint">Both logs keep themselves small: each moves to a single older copy at about 1 MB (admin) or 0.5 MB (problems), which is years of entries.</p></section>';
page('Status', $html);
