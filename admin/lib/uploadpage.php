<?php
/* =============================================================================
   admin/lib/uploadpage.php — the "Uploads" page (?p=uploads, 2026-12-29): send the station's readings on to PWSweather, Weather Underground and Windy.
   Web-blocked by admin/lib/.htaccess. The work is in lib/uploads.php. POST do=
     connect  s, id, key, authenticator code → checked with the site first, saved in keys.json (never when refused), switched on
     pause / resume  s     every  s, m (minutes)     now  s = send now     end  s = forget the login
   Answers are shown inside the site's own row ($_SESSION['upmsg'] [site, text, ok]). Nothing here ever prints a password.
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/uploads.php';
require_once __DIR__ . '/keys.php';

function upl_info(): array {
  return ['pws' => ['Keeps your free Xweather "PWS contributor" key alive.', 'Station ID', 'Password or API key', 'The same two values CumulusMX or your console used. They are in your <a href="https://dashboard.pwsweather.com/" target="_blank" rel="noopener">PWSweather dashboard</a>, with your station.'],
    'wu' => ['Your station on wunderground.com and in its app.', 'Station ID', 'Station key', 'Both are under <a href="https://www.wunderground.com/member/devices" target="_blank" rel="noopener">My Devices</a> in your Weather Underground account. The key is not your account password.'],
    'windy' => ['Your station on the Windy.com map.', 'Station ID', 'Station password', 'Both are shown with your station under <a href="https://stations.windy.com/stations" target="_blank" rel="noopener">My Stations</a> at Windy. The password belongs to the station: it is not an API key and not your account password.']];
}
function upl_save(string $s, ?array $c): bool { $u = push_read('uploads.json'); if ($c === null) unset($u[$s]); else $u[$s] = $c; return push_write('uploads.json', $u); }

function upl_post(string $do): never {
  $s = (string)($_POST['s'] ?? ''); if (!isset(UP_SITES[$s])) go('./?p=uploads'); $n = UP_SITES[$s]; $to = "./?p=uploads#up-$s";
  $say = function (string $t, bool $ok = true) use ($s, $to): never { $_SESSION['upmsg'] = [$s, $t, $ok]; go($to); };
  $busy = 'Too many tries in a short time; try again in a few minutes.'; $c = up_set($s);
  if ($do === 'connect') {
    if (STATION_SRC !== 'link') $say('The site doesn\'t read your station directly yet, so there is nothing to send.', false);
    $id = trim((string)(is_string($_POST['id'] ?? null) ? $_POST['id'] : '')); $key = trim((string)(is_string($_POST['key'] ?? null) ? $_POST['key'] : '')); $_SESSION['upid'][$s] = substr($id, 0, 40);
    if (!preg_match('/^[\w.-]{2,40}$/', $id)) $say('That doesn\'t look like a station ID (letters and digits, no spaces).', false);
    if (!preg_match('/^[\x20-\x7E]{3,200}$/', $key)) $say('Type the ' . strtolower(upl_info()[$s][2]) . ' too.', false);
    key_otp($to, "Uploads: connect $n"); if (!key_throttle()) $say($busy, false);
    $k = ['id' => $id, 'key' => $key]; [$r, $why] = up_check($s, $k);
    if ($r === 'no') $say("Not saved: $n says that " . $why . '.', false);
    $all = secrets_admin(true); $all["up_$s"] = $k; if (!ad_write('keys.json', $all) || !upl_save($s, ['on' => true, 'every' => $c['every']])) $say('Could not save: is admin_data/ writable?', false);
    secrets_admin(true); unset($_SESSION['upid'][$s]); up_state_put($s, []); admin_log("Uploads: connected $n");
    if ($r === 'ok' && $s !== 'windy') up_state_put($s, up_after([], ['ok', '', 0], $c['every'], time()));
    $say($r === 'ok' ? ($s === 'windy' ? 'Connected: Windy accepted the password. The first reading goes with your station\'s next message.' : "Connected: $n accepted the first reading.") . ' If your logger, console or CumulusMX also sends to ' . $n . ', switch that off now.'
      : 'Saved, but it could not be checked yet (' . ($r === 'none' ? 'no reading arrived in the last 2 minutes' : $why) . '). It is tried with the next reading.', $r === 'ok');
  }
  if (!up_key($s, true)) $say("$n is not connected.", false);
  if ($do === 'pause' || $do === 'resume') { $c['on'] = $do === 'resume'; if (!upl_save($s, $c)) $say('Could not save: is admin_data/ writable?', false); if ($c['on']) up_state_put($s, []); admin_log("Uploads: $n " . ($c['on'] ? 'resumed' : 'paused')); $say($c['on'] ? 'Sending again, starting with the next reading.' : 'Paused. Nothing is sent until you press Resume.'); }
  if ($do === 'every') { $m = (int)($_POST['m'] ?? 0); if (!in_array($m, UP_EVERY, true)) go($to); $c['every'] = $m; if (!upl_save($s, $c)) $say('Could not save: is admin_data/ writable?', false); admin_log("Uploads: $n every $m minutes"); $say("Saved: a reading every $m minutes."); }
  if ($do === 'now') {
    if (STATION_SRC !== 'link') $say('The site doesn\'t read your station directly, so nothing is sent.', false); if (!key_throttle()) $say($busy, false);
    [$r, $why] = up_run($s, true) ?? ['fail', 'the list of uploads could not be opened']; admin_log("Uploads: sent a reading to $n" . ($r === 'ok' ? '' : ' - failed'));
    $say($r === 'ok' ? "Sent. $n accepted it." : ($r === 'none' ? 'Not sent: no reading arrived from your station in the last 2 minutes.' : 'Not accepted: ' . $why . '.'), $r === 'ok');
  }
  if ($do === 'end') { $all = secrets_admin(true); unset($all["up_$s"]); if (!ad_write('keys.json', $all)) $say('Could not save: is admin_data/ writable?', false); secrets_admin(true); upl_save($s, null); up_state_put($s, []); admin_log("Uploads: disconnected $n"); $say("$n is disconnected and its password is forgotten. Your station's page there stays."); }
  go($to);
}

function upl_page(): string {
  $link = STATION_SRC === 'link'; $M = $_SESSION['upmsg'] ?? null; unset($_SESSION['upmsg']);
  $call = fn($t, $w = false) => '<div class="acall' . ($w ? ' acall-warn' : '') . '"><span class="acic" aria-hidden="true">' . ($w ? '!' : 'i') . '</span><div><p>' . $t . '</p></div></div>';
  $o = '<p class="amuted">Share your station\'s readings with other weather sites. The site sends them on as they arrive, whatever make your station is.</p>'
    . ($link ? $call('<b>Only one sender for each site.</b> If your logger, console or CumulusMX already sends to one of these, switch it off there when you connect it here. Two senders give double or conflicting readings.')
      : $call('<b>Not in use: your readings come from CumulusMX.</b> CumulusMX can send to these sites itself (its Third Party Uploads settings). This page is for stations that send directly to this site: see <a href="./?p=move">Move from CumulusMX</a>.', true));
  if ($link && !up_live(time())) $o .= $call('<b>No reading in the last 2 minutes.</b> Nothing is sent until your station\'s readings arrive again. See <a href="./?p=link">Station link</a>.', true);
  $o .= '<section class="acard"><h2>Weather sites</h2><ul class="dclist">';
  foreach (UP_SITES as $s => $n) {
    [$what, $lId, $lKey, $where] = upl_info()[$s]; $k = up_key($s); $c = up_set($s); $x = up_state($s); $m = $M && $M[0] === $s ? $M : null;
    [$b, $t] = !$k ? ['info', 'Not connected'] : (!$link ? ['info', 'Not in use'] : (!$c['on'] ? ['info', 'Paused'] : ($x['no'] ? ['bad', 'Refused'] : ($x['err'] !== '' ? ['warn', 'Last try failed'] : ($x['ok'] ? ['ok', "Every {$c['every']} minutes"] : ['info', 'Waiting for a reading'])))));
    $f = fn(string $in, string $cl = '') => '<form method="post" action="./?p=uploads#up-' . $s . '"' . ($cl ? ' class="' . $cl . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="s" value="' . $s . '">' . $in . '</form>';
    $o .= '<li class="dcrow" id="up-' . $s . '">' . ($m ? '<div class="amsg" role="status">' . h($m[1]) . '</div>' : '') . '<div class="dcrh"><div class="dcrm"><div class="dcrn"><b>' . $n . '</b> <span class="ast ast-' . $b . '">' . $t . '</span></div><p class="ahint">' . h($what) . '</p>';
    if ($k) $o .= '<p class="ahint">Station <b>' . h($k['id']) . '</b> · ' . ($x['ok'] ? 'last accepted ' . h(ago_txt($x['ok'])) . ' (' . h(st_time($x['ok'], 'H:i')) . ')' : 'nothing accepted yet') . '</p>'
      . ($x['err'] !== '' && $c['on'] ? '<p class="ahint"><b>The last try ' . h(ago_txt($x['try'])) . ' failed:</b> ' . h($x['err']) . '. ' . ($x['no'] ? 'It is tried again every hour; to type them again press Disconnect and connect it anew.' : 'It is tried again by itself.') . '</p>' : '');
    $o .= '</div>' . ($k ? $f(($link && $c['on'] ? '<button class="abtn" type="submit" name="do" value="now">Send now<span class="asr"> to ' . $n . '</span></button>' : '')
        . '<button class="abtn" type="submit" name="do" value="' . ($c['on'] ? 'pause">Pause' : 'resume">Resume') . '<span class="asr"> ' . $n . '</span></button>'
        . '<button class="abtn" type="submit" name="do" value="end" data-confirm="Disconnect ' . $n . '? Its password is forgotten here and nothing more is sent.">Disconnect<span class="asr"> ' . $n . '</span></button>', 'dcra') : '') . '</div>';
    if ($k) $o .= '<details class="dcset"><summary>How often<span class="asr"> to send to ' . $n . '</span></summary><div class="dcsetb">' . $f('<div class="stf"><label for="up-m-' . $s . '">Send a reading</label><select id="up-m-' . $s . '" name="m" class="upsel">'
        . implode('', array_map(fn($e) => '<option value="' . $e . '"' . ($e === $c['every'] ? ' selected' : '') . ">every $e minutes</option>", UP_EVERY)) . '</select></div><div class="akfoot"><button class="abtn" type="submit" name="do" value="every">Save</button></div>', 'akform') . '</div></details>';
    elseif ($link) $o .= '<details class="adet amethod" name="upset"' . ($m && !$m[2] || !empty($_SESSION['otpbad']) && isset($_SESSION['upid'][$s]) ? ' open' : '') . '><summary>Connect ' . $n . '</summary><p>' . $where . '</p>'
        . $f('<div class="stgrid"><div class="stf"><label for="up-id-' . $s . '">' . $lId . '</label><input id="up-id-' . $s . '" name="id" autocomplete="off" spellcheck="false" autocapitalize="off" required maxlength="40" value="' . h($_SESSION['upid'][$s] ?? '') . '"></div>'
          . '<div class="stf"><label for="up-key-' . $s . '">' . $lKey . '</label><input id="up-key-' . $s . '" name="key" type="password" autocomplete="off" required maxlength="200"></div></div>'
          . '<div class="akfoot"><label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label><button class="abtn aprimary" type="submit" name="do" value="connect">Check and connect</button></div>', 'akform bkform') . '</details>';
    $o .= '</li>';
  }
  return $o . '</ul><p class="ahint">Sent: temperature, humidity, dew point, pressure, wind, gusts, rain, and sun and UV when your station has them. Readings missed while the server or your station was off are not sent later. A site that keeps refusing is shown on the Status page and, with <b>Site problems</b> on, in Discord.</p></section>';
}
