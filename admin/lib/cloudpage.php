<?php
/* =============================================================================
   admin/lib/cloudpage.php — "Send copies to the cloud" on the Backup page (2026-12-29). Web-blocked by admin/lib/.htaccess. The work is in
   lib/cloud.php. Connecting takes two steps, kept in $_SESSION['cl'][service] for 30 minutes:
     do=clstart  s, app key (Dropbox) or client ID + secret (Google), authenticator code → the service's page to open and what to do there
     do=clfin    s, the pasted code (Dropbox) / nothing (Google: "I have allowed it") → saved in keys.json, and the first copy sent at once
     do=clstop   forget what was started     do=clnow  send a copy now     do=clend  disconnect
   Nothing here ever prints a key, secret or token.
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/cloud.php';

function cl_pending(string $s): ?array { $p = $_SESSION['cl'][$s] ?? null; if (!is_array($p) || $p['end'] < time()) { unset($_SESSION['cl'][$s]); return null; } return $p; }
function cl_post(string $do): void {
  $s = (string)($_POST['s'] ?? ''); if (!isset(CLOUD[$s])) bk_say('bkcloud', 'Nothing was changed.', false); $n = CLOUD[$s];
  $say = fn(string $t, bool $ok) => bk_say("cl-$s", $t, $ok);
  $g = fn(string $k) => trim(is_string($_POST[$k] ?? null) ? $_POST[$k] : '');
  if ($do === 'clstart') { $_SESSION['clv'][$s] = $g($s === 'dropbox' ? 'key' : 'id');   // typed again into the box after a refused try (never the secret)
    if ($s === 'dropbox') { if (!preg_match('/^[a-z0-9]{8,40}$/i', $g('key'))) $say('That doesn\'t look like an app key: it is about 15 letters and digits, on the Settings tab of your Dropbox app.', false); }
    elseif (!preg_match('/^[\w.-]{10,200}\.apps\.googleusercontent\.com$/', $g('id'))) $say('That doesn\'t look like a client ID: it ends in .apps.googleusercontent.com.', false);
    elseif (!preg_match('/^[\x21-\x7E]{10,200}$/', $g('secret'))) $say('Type the client secret too: it is shown beside the client ID.', false);
    key_otp("./?p=backup#cl-$s", 'Backup: connect ' . $n);
    if ($s === 'dropbox') $p = dbx_start($g('key')) + ['end' => time() + 1800];
    else { if (!key_throttle()) $say('Too many tries in a short time; try again in a few minutes.', false); [$p, $why] = god_start($g('id'), $g('secret')); if (!$p) $say($why, false); }
    $_SESSION['cl'][$s] = $p; go("./?p=backup#cl-$s");
  }
  if ($do === 'clstop') { unset($_SESSION['cl'][$s]); go("./?p=backup#cl-$s"); }
  if ($do === 'clfin') {
    $p = cl_pending($s); if (!$p) $say('That took longer than half an hour. Start again.', false);
    if (!key_throttle()) $say('Too many tries in a short time; try again in a few minutes.', false);
    if ($s === 'dropbox') { $c = $g('code'); if (!preg_match('/^[\w-]{8,500}$/', $c)) $say('Paste the whole code Dropbox shows after you press Allow.', false); [$new, $why] = dbx_finish($p, $c); }
    else { [$new, $why, $again] = god_finish($p); if ($again) unset($_SESSION['cl'][$s]); }
    if (!$new) $say($why, false);
    $all = secrets_admin(true); $all[$s] = $new; if (!ad_write('keys.json', $all)) $say('Connected, but it could not be saved: is admin_data/ writable?', false);
    secrets_admin(true); unset($_SESSION['cl'][$s], $_SESSION['clv'][$s]); admin_log("Backup: connected $n");
    [$e, $z] = cloud_now($s); $say($e === '' ? "Connected, and the first copy is in your $n (" . cl_mb($z) . ').' : "$n is connected, but the first copy didn't get there: $e. It is tried again by itself.", $e === '');
  }
  if (!cloud_cfg($s, true)) $say("$n is not connected.", false);
  if ($do === 'clnow') {
    if (!key_throttle()) $say('Too many tries in a short time; try again in a few minutes.', false);
    [$e, $z] = cloud_now($s); admin_log("Backup: sent a copy to $n" . ($e !== '' ? " - failed: $e" : '')); $say($e === '' ? "Sent: a copy of this moment is in your $n (" . cl_mb($z) . ').' : 'The copy didn\'t get there: ' . $e . '.', $e === '');
  }
  if ($do === 'clend') {
    cloud_revoke($s); $all = secrets_admin(true); unset($all[$s]); if (!ad_write('keys.json', $all)) $say('Could not save: is admin_data/ writable?', false);
    secrets_admin(true); admin_log("Backup: disconnected $n"); $say("$n is disconnected. The copies already there stay in your account.", true);
  }
}
function cl_mb(int $z): string { return number_format(max(.1, $z / 1048576), 1) . ' MB'; }

function cl_card(): string {
  $o = '<section class="acard" id="bkcloud"><h3>Send copies to the cloud</h3><p>Each weekly copy then also goes to your own Dropbox or Google Drive by itself, so it is safe when the server is lost. A copy that got there counts as a backup for the reminder.</p>'
    . '<ul class="dclist">';
  foreach (CLOUD as $s => $n) {
    $c = cloud_cfg($s); $p = $c ? null : cl_pending($s); $S = $c ? cloud_state($s) : null; $auto = dbk_set()['auto'];
    [$b, $t] = !$c ? ($p ? ['warn', 'One step left'] : ['info', 'Not connected']) : ($S['gone'] ? ['bad', 'Connect again'] : ($S['err'] !== '' ? ['warn', 'Last try failed'] : ($auto ? ['ok', 'Every week'] : ['info', 'Only by hand'])));
    $open = !$c && !$p && ($_SESSION['bkmsg'][0] ?? '') === "cl-$s" && !$_SESSION['bkmsg'][2];
    $o .= '<li class="dcrow" id="cl-' . $s . '">' . bk_msg("cl-$s") . '<div class="dcrh"><div class="dcrm"><div class="dcrn"><b>' . $n . '</b> <span class="ast ast-' . $b . '">' . $t . '</span></div>';
    if ($c) $o .= '<p class="ahint">' . ($S['ok'] ? 'Last copy sent ' . h(ago_txt($S['ok'])) . ' (' . cl_mb($S['size']) . ', data up to ' . h(dbk_day((int)max($S['of'] ?: [0]), 'j M Y, H:i')) . ').' : 'No copy sent yet.')
        . ($auto ? '' : ' The weekly copy is off, so nothing goes by itself: switch it on above.') . '</p>'
        . ($S['err'] !== '' ? '<p class="ahint"><b>The last try ' . h(ago_txt($S['try'])) . ' failed:</b> ' . h($S['err']) . '.' . ($S['gone'] ? ' Press Disconnect, then connect it anew.' : ' It is tried again by itself.') . '</p>' : '');
    $o .= '</div>' . ($c ? '<form method="post" action="./?p=backup#cl-' . $s . '" class="dcra">' . csrf_field() . '<input type="hidden" name="s" value="' . $s . '">'
      . ($S['gone'] ? '' : '<button class="abtn" type="submit" name="do" value="clnow">Send a copy now<span class="asr"> to ' . $n . '</span></button>')
      . '<button class="abtn" type="submit" name="do" value="clend" data-confirm="Disconnect ' . $n . '? No more copies are sent there. The ones already there stay.">Disconnect<span class="asr"> ' . $n . '</span></button></form>' : '') . '</div>';
    if (!$c) $o .= $p ? cl_step2($s, $p) : cl_step1($s, $n, $open);
    $o .= '</li>';
  }
  return $o . '</ul><p class="ahint">What is sent: the weather history file only, which holds no passwords. The newest ' . CLOUD_KEEP . ' copies stay there; older ones go to the service\'s bin. The site can only see files it put there itself.</p></section>';
}
function cl_form(string $s, string $in): string { return '<form method="post" action="./?p=backup#cl-' . $s . '" class="akform bkform">' . csrf_field() . '<input type="hidden" name="s" value="' . $s . '">' . $in . '</form>'; }
function cl_box(string $id, string $name, string $label, string $at = ''): string { return '<div class="stf"><label for="' . $id . '">' . $label . '</label><input id="' . $id . '" name="' . $name . '" autocomplete="off" spellcheck="false" autocapitalize="off" required' . $at . '></div>'; }
function cl_step1(string $s, string $n, bool $open): string { $v = ' value="' . h($_SESSION['clv'][$s] ?? '') . '"';
  $a = fn($u, $t) => '<a href="' . $u . '" target="_blank" rel="noopener">' . $t . '</a>';
  $L = $s === 'dropbox' ? [
      'Open ' . $a('https://www.dropbox.com/developers/apps', 'your Dropbox apps') . ', log in and press <b>Create app</b>.',
      'Choose <b>Scoped access</b>, then <b>App folder</b>, and type any name nobody else uses, such as your town and "weather backup".',
      'On the <b>Permissions</b> tab tick <b>files.metadata.read</b> and <b>files.content.write</b>, then press <b>Submit</b>.',
      'On the <b>Settings</b> tab copy the <b>App key</b> into the box below. The app secret isn\'t needed.']
    : ['Open the ' . $a('https://console.cloud.google.com/projectcreate', 'Google Cloud console') . ', log in and make a project with any name.',
      'Open the ' . $a('https://console.cloud.google.com/apis/library/drive.googleapis.com', 'Google Drive API') . ' and press <b>Enable</b>.',
      'Open the ' . $a('https://console.cloud.google.com/auth/overview', 'Google Auth Platform') . ', press <b>Get started</b>, type a name and your e-mail address, and choose <b>External</b>.',
      'Under <b>Audience</b> press <b>Publish app</b>. While it says "Testing", Google ends the connection after 7 days.',
      'Under <b>Clients</b> press <b>Create client</b> and choose the type <b>TVs and Limited Input devices</b>. Copy the <b>Client ID</b> and the <b>Client secret</b> into the boxes below.'];
  return '<details class="adet amethod" name="clset"' . ($open ? ' open' : '') . '><summary>Connect ' . $n . '</summary><p>You make a free "app" of your own at ' . ($s === 'dropbox' ? 'Dropbox' : 'Google') . ' once, about ' . ($s === 'dropbox' ? '5' : '10') . ' minutes. Then nobody else has anything to do with your copies. The buttons there may be named a little differently.</p>'
    . '<ol class="asteps"><li>' . implode('</li><li>', $L) . '</li></ol>'
    . cl_form($s, '<div class="stgrid">' . ($s === 'dropbox' ? cl_box('cl-key', 'key', 'App key', ' maxlength="40"' . $v) : cl_box('cl-id', 'id', 'Client ID', ' maxlength="230"' . $v) . cl_box('cl-sec', 'secret', 'Client secret', ' type="password" maxlength="200"')) . '</div>'
      . '<div class="akfoot"><label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label><button class="abtn aprimary" type="submit" name="do" value="clstart">Next</button></div>') . '</details>';
}
function cl_step2(string $s, array $p): string {
  $stop = '<button class="abtn" type="submit" name="do" value="clstop" formnovalidate>Cancel</button>';
  if ($s === 'dropbox') return '<ol class="asteps"><li><a href="' . h($p['url']) . '" target="_blank" rel="noopener">Open Dropbox</a>, press <b>Continue</b> and <b>Allow</b>.</li><li>Copy the code it shows and paste it here.</li></ol>'
    . cl_form($s, '<div class="stgrid">' . cl_box('cl-code', 'code', 'Code from Dropbox', ' maxlength="500"') . '</div><div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="clfin">Connect</button>' . $stop . '</div>');
  return '<ol class="asteps"><li>Open <a href="' . h($p['url']) . '" target="_blank" rel="noopener">' . h(preg_replace('#^https://(www\.)?#', '', $p['url'])) . '</a> on any device.</li><li>Type this code: <code class="clcode" id="clcode">' . h($p['code']) . '</code> <button type="button" class="abtn asmall" data-copy="clcode">Copy</button></li>'
    . '<li>Choose your account and allow access. Google may warn that it hasn\'t checked this app: it is the one you just made, so you can go on (<b>Advanced</b>, then <b>Go to …</b>).</li><li>Come back here and press the button.</li></ol>'
    . cl_form($s, '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="clfin">I have allowed it</button>' . $stop . '</div>');
}
