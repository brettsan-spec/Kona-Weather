<?php
/* =============================================================================
   admin/lib/cloudpage.php — "Send copies to the cloud" on the Backup page, its own part since it covers both the history and the settings (2026-12-29). Web-blocked by admin/lib/.htaccess. The work is in
   lib/cloud.php. Connecting takes two steps, kept in $_SESSION['cl'][service] for 30 minutes:
     do=clstart  s, app key (Dropbox) or Google's client file (JSON; or client ID + secret typed), authenticator code → the service's page to open and what to do there
     do=clfin    s, the pasted code (Dropbox) / nothing (Google: "I have allowed it") → saved in keys.json, and the first copy sent at once
     do=clstop   forget what was started     do=clnow  send a copy now     do=clend  disconnect
   Nothing here ever prints a key, secret or token.
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/cloud.php';

function cl_pending(string $s): ?array { $p = $_SESSION['cl'][$s] ?? null; if (!is_array($p) || $p['end'] < time()) { unset($_SESSION['cl'][$s]); return null; } return $p; }
// Google's "Download JSON" file: {"installed": {client_id, client_secret, …}} → [id, secret], or a reason. The file itself is never kept
function cl_json(): array {
  $f = $_FILES['json'] ?? null; $e = is_array($f) ? (int)($f['error'] ?? 4) : 4; if ($e === UPLOAD_ERR_NO_FILE) return ['', ''];
  if ($e !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name']) || (int)$f['size'] > 20000) return ['', '', 'That file could not be read. It should be the small JSON file from Google\'s "OAuth client created" window.'];
  $j = json_decode((string)file_get_contents((string)$f['tmp_name']), true); $c = is_array($j) ? ($j['installed'] ?? null) : null;
  if (!is_array($c) && isset($j['web'])) return ['', '', 'This client has another type. Make a new one of the type "Desktop app" and choose its file.'];
  if (!is_string($c['client_id'] ?? null) || !is_string($c['client_secret'] ?? null)) return ['', '', 'That isn\'t Google\'s client file. Its name starts with client_secret_ and ends in .json.'];
  return [trim($c['client_id']), trim($c['client_secret'])];
}
function cl_kept(): ?array { $k = $_SESSION['clj'] ?? null; if (!is_array($k) || $k['end'] < time()) { unset($_SESSION['clj']); return null; } return $k; }   // read from the file, waiting for a right authenticator code (30 min)
function cl_post(string $do): void {
  $s = (string)($_POST['s'] ?? ''); if (!isset(CLOUD[$s])) bk_say('bkcloud', 'Nothing was changed.', false); $n = CLOUD[$s];
  $say = fn(string $t, bool $ok) => bk_say("cl-$s", $t, $ok);
  $g = fn(string $k) => trim(is_string($_POST[$k] ?? null) ? $_POST[$k] : '');
  if ($do === 'clstart') { if ($s === 'dropbox') $_SESSION['clv'][$s] = $g('key');   // typed again into the box after a refused try 
    if ($s === 'dropbox') { if (!preg_match('/^[a-z0-9]{8,40}$/i', $g('key'))) $say('That doesn\'t look like an app key: it is about 15 letters and digits, on the Settings tab of your Dropbox app.', false); }
    else {
      $J = cl_json(); if (isset($J[2])) $say($J[2], false); [$id, $sec] = $J;
      if ($id === '' && $g('id') . $g('secret') !== '') { $id = $g('id'); $sec = $g('secret'); }
      if ($id === '' && ($k = cl_kept())) { $id = $k['id']; $sec = $k['secret']; }
      if ($id === '') $say('Choose the JSON file from Google first.', false);
      if (!preg_match('/^[\w.-]{10,200}\.apps\.googleusercontent\.com$/', $id)) $say('That doesn\'t look like a client ID: it ends in .apps.googleusercontent.com.', false);
      if (!preg_match('/^[\x21-\x7E]{10,200}$/', $sec)) $say('The client secret is missing: it is shown beside the client ID.', false);
      $_SESSION['clj'] = ['id' => $id, 'secret' => $sec, 'end' => time() + 1800];   // a wrong authenticator code doesn't mean choosing the file again
    }
    key_otp("./?p=backup#cl-$s", 'Backup: connect ' . $n);
    if ($s === 'dropbox') $p = dbx_start($g('key')) + ['end' => time() + 1800];
    else { if (!key_throttle()) $say('Too many tries in a short time; try again in a few minutes.', false); [$p, $why] = god_start($id, $sec); unset($_SESSION['clj']); if (!$p) $say($why, false); }
    $_SESSION['cl'][$s] = $p; go("./?p=backup#cl-$s");
  }
  if ($do === 'clstop') { unset($_SESSION['cl'][$s]); go("./?p=backup#cl-$s"); }
  if ($do === 'clfin') {
    $p = cl_pending($s); if (!$p) $say('That took longer than half an hour. Start again.', false);
    if (!key_throttle()) $say('Too many tries in a short time; try again in a few minutes.', false);
    if ($s === 'dropbox') { $c = $g('code'); if (!preg_match('/^[\w-]{8,500}$/', $c)) $say('Paste the whole code Dropbox shows after you press Allow.', false); [$new, $why] = dbx_finish($p, $c); }
    else { [$new, $why, $again] = god_finish($p, substr($g('addr'), 0, 3000)); if ($again) unset($_SESSION['cl'][$s]); }
    if (!$new) $say($why, false);
    $all = secrets_admin(true); $all[$s] = $new; if (!ad_write('keys.json', $all)) $say('Connected, but it could not be saved: is admin_data/ writable?', false);
    secrets_admin(true); unset($_SESSION['cl'][$s], $_SESSION['clv'][$s]); admin_log("Backup: connected $n");
    [$e, $z] = cloud_now($s); $say($e === '' ? 'Connected. ' . cl_sent($n, $z) : "$n is connected, but the first copy didn't get there: $e. It is tried again by itself.", $e === '');
  }
  if (!cloud_cfg($s, true)) $say("$n is not connected.", false);
  if ($do === 'clnow') {
    if (!key_throttle()) $say('Too many tries in a short time; try again in a few minutes.', false);
    [$e, $z] = cloud_now($s); admin_log("Backup: sent a copy to $n" . ($e !== '' ? " - failed: $e" : '')); $say($e === '' ? 'Sent. ' . cl_sent($n, $z) : 'The copy didn\'t get there: ' . $e . '.', $e === '');
  }
  if ($do === 'clend') {
    cloud_revoke($s); $all = secrets_admin(true); unset($all[$s]); if (!ad_write('keys.json', $all)) $say('Could not save: is admin_data/ writable?', false);
    secrets_admin(true); admin_log("Backup: disconnected $n"); $say("$n is disconnected. The copies already there stay in your account.", true);
  }
}
function cl_sent(string $n, int $z): string { return ($z ? 'The weather history (' . cl_mb($z) . ') and the settings file are' : 'The settings file is') . " in your $n."; }
function cl_mb(int $z): string { return number_format(max(.1, $z / 1048576), 1) . ' MB'; }

function cl_card(): string {
  $db = db_cfg('cache') || db_cfg('stats'); $now = bk_set_hash();
  $o = '<h2 class="bkh" id="bkc">Cloud copies</h2><section class="acard" id="bkcloud"><h3>Send copies to the cloud</h3>' . bk_msg('bkcloud') . '<p>The site can send ' . ($db ? 'both' : 'a copy') . ' to your own Dropbox or Google Drive by itself, so ' . ($db ? 'they are' : 'it is') . ' safe when the server is lost:</p><ul class="asteps">'
    . ($db ? '<li><b>The weather history</b>, each weekly copy. One that got there counts as a backup for the reminder.</li>' : '') . '<li><b>The settings file</b>, ' . ($db ? 'at the same time' : 'once a week') . ', but only when a setting has changed since the last one.</li></ul>'
    . '<ul class="dclist">';
  foreach (CLOUD as $s => $n) {
    $c = cloud_cfg($s); $p = $c ? null : cl_pending($s); $S = $c ? cloud_state($s) : null; $auto = !$db || dbk_set()['auto']; $H = $S ? array_diff_key($S['of'], ['settings' => 1]) : []; $sa = (int)($S['of']['settings'] ?? 0);
    [$b, $t] = !$c ? ($p ? ['warn', 'One step left'] : ['info', 'Not connected']) : ($S['gone'] ? ['bad', 'Connect again'] : ($S['err'] !== '' ? ['warn', 'Last try failed'] : ($auto ? ['ok', 'Every week'] : ['info', 'Only by hand'])));
    $open = !$c && !$p && ($_SESSION['bkmsg'][0] ?? '') === "cl-$s" && !$_SESSION['bkmsg'][2];
    $o .= '<li class="dcrow" id="cl-' . $s . '">' . bk_msg("cl-$s") . '<div class="dcrh"><div class="dcrm"><div class="dcrn"><b>' . $n . '</b> <span class="ast ast-' . $b . '">' . $t . '</span></div>';
    if ($c) $o .= '<p class="ahint">' . ($db ? '<b>Weather history:</b> ' . ($H ? 'data up to ' . h(dbk_day((int)max($H), 'j M Y, H:i')) . ' (' . cl_mb($S['size']) . ').' : 'not sent yet.') . '<br>' : '')
        . '<b>Settings:</b> ' . ($sa ? 'sent ' . h(ago_txt($sa)) . ($S['sh'] === $now ? ', nothing has changed since.' : ', changed since' . ($auto ? ': they go with the next copy.' : '.')) : 'not sent yet' . ($auto ? ': they go the next time the scheduled task runs.' : '.'))
        . ($auto ? '' : ' The weekly copy is off, so nothing goes by itself: switch it on under <a href="#bkset">Weekly copy and reminder</a>.') . '</p>'
        . ($S['err'] !== '' ? '<p class="ahint"><b>The last try ' . h(ago_txt($S['try'])) . ' failed:</b> ' . h($S['err']) . '.' . ($S['gone'] ? ' Press Disconnect, then connect it anew.' : ' It is tried again by itself.') . '</p>' : '');
    $o .= '</div>' . ($c ? '<form method="post" action="./?p=backup#cl-' . $s . '" class="dcra">' . csrf_field() . '<input type="hidden" name="s" value="' . $s . '">'
      . ($S['gone'] ? '' : '<button class="abtn" type="submit" name="do" value="clnow">Send a copy now<span class="asr"> to ' . $n . '</span></button>')
      . '<button class="abtn" type="submit" name="do" value="clend" data-confirm="Disconnect ' . $n . '? No more copies are sent there. The ones already there stay.">Disconnect<span class="asr"> ' . $n . '</span></button></form>' : '') . '</div>';
    if (!$c) $o .= $p ? cl_step2($s, $p) : cl_step1($s, $n, $open);
    $o .= '</li>';
  }
  return $o . '</ul><p class="ahint">No passwords, keys or Discord links are sent. The newest ' . CLOUD_KEEP . ' copies of each file stay there; older ones go to the service\'s bin. The site can only see files it put there itself. To restore, download the file you want from there and follow <a href="#bkhr">Restore the weather history</a> or <a href="#bkr">Restore the settings</a>.</p></section>';
}
function cl_form(string $s, string $in): string { return '<form method="post" action="./?p=backup#cl-' . $s . '" enctype="multipart/form-data" class="akform bkform">' . csrf_field() . '<input type="hidden" name="s" value="' . $s . '">' . $in . '</form>'; }
function cl_box(string $id, string $name, string $label, string $at = ' required'): string { return '<div class="stf"><label for="' . $id . '">' . $label . '</label><input id="' . $id . '" name="' . $name . '" autocomplete="off" spellcheck="false" autocapitalize="off"' . $at . '></div>'; }
function cl_step1(string $s, string $n, bool $open): string { $v = ' value="' . h($_SESSION['clv'][$s] ?? '') . '"';
  $a = fn($u, $t) => '<a href="' . $u . '" target="_blank" rel="noopener">' . $t . '</a>';
  $L = $s === 'dropbox' ? [
      'Open ' . $a('https://www.dropbox.com/developers/apps', 'your Dropbox apps') . ', log in and press <b>Create app</b>.',
      'Choose <b>Scoped access</b>, then <b>App folder</b>, and type any name nobody else uses, such as your town and "weather backup".',
      'On the <b>Permissions</b> tab tick <b>files.metadata.read</b> and <b>files.content.write</b>, then press <b>Submit</b>.',
      'On the <b>Settings</b> tab copy the <b>App key</b> into the box below. The app secret isn\'t needed.']
    : ['Open Google\'s ' . $a('https://console.cloud.google.com/auth/overview/personal', 'quick setup for personal use') . ' and log in with the account whose Drive you want to use. Let it make a <b>new</b> project.',
      'As <b>Application type</b> choose <b>Desktop app</b>, type any name, tick the terms and press <b>Continue</b>.',
      'In the window "OAuth client created" press <b>Download JSON</b>. Google offers it only this once.',
      'Open the ' . $a('https://console.cloud.google.com/apis/library/drive.googleapis.com', 'Google Drive API') . ', check that the new project is chosen at the top (Google calls it <b>personal-mode-app</b> unless you changed it) and press <b>Enable</b>.',
      'Choose the JSON file below. Delete it from your computer when you are connected: it holds a secret.'];
  return '<details class="adet amethod" name="clset"' . ($open ? ' open' : '') . '><summary>Connect ' . $n . '</summary><p>You make a free "app" of your own at ' . ($s === 'dropbox' ? 'Dropbox' : 'Google') . ' once, about 5 minutes. Then nobody else has anything to do with your copies. The buttons there may be named a little differently.</p>'
    . '<ol class="asteps"><li>' . implode('</li><li>', $L) . '</li></ol>'
    . cl_form($s, '<div class="stgrid">' . ($s === 'dropbox' ? cl_box('cl-key', 'key', 'App key', ' required maxlength="40"' . $v) : '<div class="stf"><label for="cl-json">JSON file from Google</label><input id="cl-json" type="file" name="json" accept=".json,application/json">' . (($k = cl_kept()) ? '<p class="ahint">Your file was read (client ' . h(substr($k['id'], 0, 14)) . '…): you don\'t need to choose it again.</p>' : '') . '</div>') . '</div>'
      . ($s === 'dropbox' ? '' : '<details class="adet amethod"><summary>No file? Type the two values instead</summary><div class="stgrid">' . cl_box('cl-id', 'id', 'Client ID', ' maxlength="230"') . cl_box('cl-sec', 'secret', 'Client secret', ' type="password" maxlength="200"') . '</div></details>')
      . '<div class="akfoot"><label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label><button class="abtn aprimary" type="submit" name="do" value="clstart">Next</button></div>') . '</details>';
}
function cl_step2(string $s, array $p): string {
  $stop = '<button class="abtn" type="submit" name="do" value="clstop" formnovalidate>Cancel</button>';
  if ($s === 'dropbox') return '<ol class="asteps"><li><a href="' . h($p['url']) . '" target="_blank" rel="noopener">Open Dropbox</a>, press <b>Continue</b> and <b>Allow</b>.</li><li>Copy the code it shows and paste it here.</li></ol>'
    . cl_form($s, '<div class="stgrid">' . cl_box('cl-code', 'code', 'Code from Dropbox', ' required maxlength="500"') . '</div><div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="clfin">Connect</button>' . $stop . '</div>');
  if (isset($p['ver'])) return '<ol class="asteps"><li><a href="' . h($p['url']) . '" target="_blank" rel="noopener">Open Google</a>, choose the account you made the app with and allow access.</li>'
    . '<li>Then your browser says that a page <b>can\'t be reached</b>. That is meant to happen: the address of that page holds the code.</li><li>Copy the <b>whole address</b> from the address bar (it starts with <code>127.0.0.1</code> or <code>' . GO_BACK . '</code>) and paste it here.</li></ol>'
    . cl_form($s, '<div class="stgrid">' . cl_box('cl-addr', 'addr', 'Address of the page that can\'t be reached', ' required maxlength="3000"') . '</div><div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="clfin">Connect</button>' . $stop . '</div>');
  return '<ol class="asteps"><li>Open <a href="' . h($p['url']) . '" target="_blank" rel="noopener">' . h(preg_replace('#^https://(www\.)?#', '', $p['url'])) . '</a> on any device.</li><li>Type this code: <code class="clcode" id="clcode">' . h($p['code']) . '</code> <button type="button" class="abtn asmall" data-copy="clcode">Copy</button></li>'
    . '<li>Choose your account and allow access. Google may warn that it hasn\'t checked this app: it is the one you just made, so you can go on (<b>Advanced</b>, then <b>Go to …</b>).</li><li>Come back here and press the button.</li></ol><p class="ahint">Does Google say "Access blocked"? Then the app is still in testing: press <b>Publish app</b> on the <a href="https://console.cloud.google.com/auth/audience" target="_blank" rel="noopener">Audience page</a>, then open the link above again.</p>'
    . cl_form($s, '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="clfin">I have allowed it</button>' . $stop . '</div>');
}
