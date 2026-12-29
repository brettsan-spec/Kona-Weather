<?php
/* =============================================================================
   admin/lib/uploadpage.php — the "Uploads" page (?p=uploads, 2026-12-29): send the station's readings on to ten weather sites (UP_SITES).
   Web-blocked by admin/lib/.htaccess. The work is in lib/uploads.php. POST do=
     connect  s, id, key, (new = make the station at OpenWeatherMap), authenticator code → checked with the site first, saved in keys.json (never when refused), switched on
     pause / resume  s     every  s, m (minutes, 0 = Rapid Fire)     fill  s, from, to = send missed readings from our own history     stopfill  s
     now  s = send now     end  s = forget the login
   Answers are shown inside the site's own row ($_SESSION['upmsg'] [site, text, ok]). Nothing here ever prints a password.
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/uploads.php';
require_once __DIR__ . '/keys.php';

// [what it is, ID label, key label ('' = none), where to find them, sun and UV]
function upl_info(): array {
  $a = fn($u, $t) => '<a href="' . $u . '" target="_blank" rel="noopener">' . $t . '</a>'; $both = 'Takes sun and UV.'; $none = 'Takes no sun or UV readings.';
  return ['wu' => ['Your station on wunderground.com and in its app.', 'Station ID', 'Station key', 'Both are under ' . $a('https://www.wunderground.com/member/devices', 'My Devices') . ' in your Weather Underground account. The key is not your account password.', $both],
    'windy' => ['Your station on the Windy.com map.', 'Station ID', 'Station password', 'Both are shown with your station under ' . $a('https://stations.windy.com/stations', 'My Stations') . ' at Windy. The password belongs to the station: it is not an API key and not your account password.', $both],
    'pws' => ['Keeps your free Xweather "PWS contributor" key alive.', 'Station ID', 'Password or API key', 'The same two values CumulusMX or your console used. They are in your ' . $a('https://dashboard.pwsweather.com/', 'PWSweather dashboard') . ', with your station.', $both],
    'wcloud' => ['Your station\'s own page and app at weathercloud.net.', 'Weathercloud ID', 'Key', 'At ' . $a('https://app.weathercloud.net/', 'Weathercloud') . ' open your device\'s settings and choose <b>Link</b>: it shows the ID and the key. A free account takes a reading every 10 minutes.', $both],
    'cwop' => ['Citizen Weather Observer Program: passes readings to weather services and researchers.', 'Station ID', 'Passcode', 'Your ID looks like CW1234 or is your amateur radio call sign; new stations ' . $a('https://madis.ncep.noaa.gov/madis_cwop.shtml', 'sign up here') . '. <b>Leave the passcode empty</b> unless you are a licensed radio amateur. The station\'s position goes along with each reading, rounded to about 1 km.', 'Takes sun, but no UV.'],
    'awekas' => ['Weather map and station pages, widely used in Austria, Germany and Italy.', 'User name', 'Password', 'The user name and password you log in with at ' . $a('https://www.awekas.at/', 'awekas.at') . '.', $both],
    'owm' => ['Your station in your OpenWeatherMap account. OpenWeatherMap has no public page for it.', 'Station ID', 'API key', 'The key is under ' . $a('https://home.openweathermap.org/api_keys', 'API keys') . ' in your OpenWeatherMap account. <b>Leave the station ID empty:</b> the site looks it up with the key.', $none],
    'windguru' => ['For wind sports: your live wind on windguru.cz.', 'Station UID', 'Upload password', 'The UID you chose and the password when you added the station at ' . $a('https://stations.windguru.cz/', 'Windguru Stations') . ' (station type <b>Other (upload API)</b>).', $none],
    'wowbe' => ['Belgium\'s network, run by its weather service. The British WOW closed in 2026.', 'Site ID', 'Authentication key', 'Both are with your station at ' . $a('https://wow.meteo.be/', 'wow.meteo.be') . '. The site ID is long, with dashes.', 'Takes sun, but no UV.'],
    'neverin' => ['Weather map for Croatia and its neighbours.', '', 'Station key', 'The key Neverin gave you for your station; see ' . $a('https://www.neverin.hr/', 'neverin.hr') . '.', $both]];
}
function upl_save(string $s, ?array $c): bool { $u = push_read('uploads.json'); if ($c === null) unset($u[$s]); else $u[$s] = $c; return push_write('uploads.json', $u); }

function upl_post(string $do): never {
  $s = (string)($_POST['s'] ?? ''); if (!isset(UP_SITES[$s])) go('./?p=uploads'); $n = UP_SITES[$s]; $to = "./?p=uploads#up-$s";
  $say = function (string $t, bool $ok = true) use ($s, $to): never { $_SESSION['upmsg'] = [$s, $t, $ok]; go($to); };
  $busy = 'Too many tries in a short time; try again in a few minutes.'; $c = up_set($s);
  if ($do === 'connect') {
    if (STATION_SRC !== 'link') $say('The site doesn\'t read your station directly yet, so there is nothing to send.', false);
    $id = trim((string)(is_string($_POST['id'] ?? null) ? $_POST['id'] : '')); $key = trim((string)(is_string($_POST['key'] ?? null) ? $_POST['key'] : '')); $_SESSION['upid'][$s] = substr($id, 0, 40);
    $lab = upl_info()[$s]; if (in_array($s, UP_NOID, true)) $id = '-'; if ($s === 'cwop') { $id = strtoupper($id); if ($key === '') $key = '-1'; }
    if (!($s === 'owm' && $id === '') && !in_array($s, UP_NOID, true) && !preg_match($s === 'cwop' ? '/^[A-Z0-9]{3,9}(-[A-Z0-9]{1,2})?$/' : ($s === 'awekas' ? '/^[^\x00-\x1F;&<>"]{2,40}$/u' : '/^[\w.-]{2,40}$/'), $id)) $say('That doesn\'t look right as the ' . $lab[1] . ($s === 'awekas' ? '.' : ' (letters and digits, no spaces).'), false);
    if ($s === 'cwop' && !preg_match('/^(-1|\d{1,5})$/', $key)) $say('The passcode is a number of up to 5 digits. Leave it empty if you are not a radio amateur.', false);
    if (!preg_match($s === 'cwop' ? '/^-?\d+$/' : '/^[\x20-\x7E]{3,200}$/', $key)) $say('Type the ' . ($s === 'owm' ? 'API key' : strtolower($lab[2])) . ' too.', false);
    key_otp($to, "Uploads: connect $n"); if (!key_throttle()) $say($busy, false);
    if ($s === 'owm' && $id === '') {
      [$r, $w] = up_owm_station($key, !empty($_POST['new'])); if ($r === 'ok') $id = $w;
      elseif ($r === 'pick') { $_SESSION['upid'][$s] = ''; $say('Not saved yet: this account has several stations. Copy the ID of yours into the Station ID box: ' . $w . '.', false); }
      elseif ($r === 'none') $say('Not saved yet: the key works, but this account has no station. Tick "Make the station" and try again.', false);
      else $say('Not saved: ' . ($r === 'no' ? 'OpenWeatherMap says that ' : 'OpenWeatherMap: ') . $w . '.', false);
    }
    $k = ['id' => $id, 'key' => $key]; [$r, $why] = up_check($s, $k);
    if ($r === 'no') $say("Not saved: $n says that " . $why . '.', false);
    $all = secrets_admin(true); $all["up_$s"] = $k; if (!ad_write('keys.json', $all) || !upl_save($s, ['on' => true, 'every' => $c['every']])) $say('Could not save: is admin_data/ writable?', false);
    secrets_admin(true); unset($_SESSION['upid'][$s]); up_state_put($s, []); admin_log("Uploads: connected $n");
    if ($r === 'ok' && $s !== 'windy') up_state_put($s, up_after([], ['ok', '', 0], $c['every'], time(), $s));
    $say($r === 'ok' ? ($s === 'windy' ? 'Connected: Windy accepted the password. The first reading goes with your station\'s next message.' : ($s === 'cwop' ? 'Connected: the first reading was handed to the network. It never confirms readings: look at your station\'s page (link below) in about 15 minutes.' : "Connected: $n accepted the first reading.")) . ' If your logger, console or CumulusMX also sends to ' . $n . ', switch that off now.'
      : 'Saved, but it could not be checked yet (' . ($r === 'none' ? 'no reading arrived in the last 2 minutes' : $why) . '). It is tried with the next reading.', $r === 'ok');
  }
  if (!up_key($s, true)) $say("$n is not connected.", false);
  if ($do === 'pause' || $do === 'resume') { $c['on'] = $do === 'resume'; if (!upl_save($s, $c)) $say('Could not save: is admin_data/ writable?', false); if ($c['on']) up_state_put($s, []); admin_log("Uploads: $n " . ($c['on'] ? 'resumed' : 'paused')); $say($c['on'] ? 'Sending again, starting with the next reading.' : 'Paused. Nothing is sent until you press Resume.'); }
  if ($do === 'every') { $m = $_POST['m'] ?? ''; $m = is_string($m) && ctype_digit($m) ? (int)$m : -1; if (!in_array($m, UP_EVERY[$s], true)) go($to); $c['every'] = $m; if (!upl_save($s, $c)) $say('Could not save: is admin_data/ writable?', false);
    $x = push_read('uploads-state.json')[$s] ?? []; if ($x && empty($x['no'])) { $x['next'] = 0; up_state_put($s, $x); }   // the new pace starts with the next reading
    admin_log("Uploads: $n " . up_ev($m)); $say($m ? 'Saved: a reading ' . up_ev($m) . '.' : 'Rapid Fire is on: every reading goes out as it arrives.'); }
  if ($do === 'fill') {
    if (STATION_SRC !== 'link' || !$c['on']) $say('Nothing is sent while this is paused or your station doesn\'t send directly to the site.', false); $tz = new DateTimeZone(STATION_TZ);
    $t = fn(string $f) => is_string($_POST[$f] ?? null) && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d/', $_POST[$f]) ? ((DateTime::createFromFormat('!Y-m-d\TH:i', substr($_POST[$f], 0, 16), $tz) ?: null)?->getTimestamp() ?? 0) : 0;
    if (!$t('from') || !$t('to')) $say('Give both a start and an end.', false); $e = up_fill($s, $t('from'), $t('to')); if ($e !== '') $say($e, false);
    admin_log("Uploads: missed readings to $n, " . st_time($t('from'), 'j M H:i') . ' to ' . st_time($t('to'), 'j M H:i')); $say('Started: a few missed readings go out with each new one. This row shows how far it is.');
  }
  if ($do === 'stopfill') { $x = push_read('uploads-state.json')[$s] ?? []; unset($x['cu']); if ($x) up_state_put($s, $x); $say('Stopped sending missed readings.'); }
  if ($do === 'now') {
    if (STATION_SRC !== 'link') $say('The site doesn\'t read your station directly, so nothing is sent.', false); if (!key_throttle()) $say($busy, false);
    [$r, $why] = up_run($s, true) ?? ['fail', 'the list of uploads could not be opened']; admin_log("Uploads: sent a reading to $n" . ($r === 'ok' ? '' : ' - failed'));
    $say($r === 'ok' ? ($s === 'cwop' ? 'Handed to the network, which never confirms readings.' : "Sent. $n accepted it.") : ($r === 'none' ? 'Not sent: no reading arrived from your station in the last 2 minutes.' : 'Not accepted: ' . $why . '.'), $r === 'ok');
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
    [$what, $lId, $lKey, $where, $sun] = upl_info()[$s]; $k = up_key($s); $c = up_set($s); $x = up_state($s); $m = $M && $M[0] === $s ? $M : null;
    [$b, $t] = !$k ? ['info', 'Not connected'] : (!$link ? ['info', 'Not in use'] : (!$c['on'] ? ['info', 'Paused'] : ($x['no'] ? ['bad', 'Refused'] : ($x['err'] !== '' ? ['warn', 'Last try failed'] : ($x['ok'] ? ['ok', ucfirst(up_ev($c['every']))] : ['info', 'Waiting for a reading'])))));
    $f = fn(string $in, string $cl = '') => '<form method="post" action="./?p=uploads#up-' . $s . '"' . ($cl ? ' class="' . $cl . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="s" value="' . $s . '">' . $in . '</form>';
    $o .= '<li class="dcrow" id="up-' . $s . '">' . ($m ? '<div class="amsg" role="status">' . h($m[1]) . '</div>' : '') . '<div class="dcrh"><div class="dcrm"><div class="dcrn"><b>' . $n . '</b> <span class="ast ast-' . $b . '">' . $t . '</span></div><p class="ahint">' . h($what) . ' ' . $sun . '</p>';
    if ($k) $o .= '<p class="ahint">' . (in_array($s, UP_NOID, true) ? '' : 'Station <b>' . h($k['id']) . '</b> · ') . ($x['ok'] ? ($s === 'cwop' ? 'last handed over ' : 'last accepted ') . h(ago_txt($x['ok'])) . ' (' . h(st_time($x['ok'], 'H:i')) . ')' : 'nothing accepted yet') . ($s === 'cwop' ? ' · <a href="https://aprs.fi/weather/a/' . rawurlencode($k['id']) . '" target="_blank" rel="noopener">see what arrived</a>' : '') . '</p>'
      . ($x['cu'] ? '<p class="ahint"><b>Sending missed readings:</b> ' . (int)$x['cu'][2] . ' sent, now at ' . h(st_time((int)$x['cu'][0], 'j M H:i')) . ' of ' . h(st_time((int)$x['cu'][1], 'j M H:i')) . '.</p>' : ($x['cud'] ? '<p class="ahint">' . h((string)$x['cud'][0]) . ' (' . h(ago_txt((int)$x['cud'][1])) . ')</p>' : ''))
      . ($x['err'] !== '' && $c['on'] ? '<p class="ahint"><b>The last try ' . h(ago_txt($x['try'])) . ' failed:</b> ' . h($x['err']) . '. ' . ($x['no'] ? 'It is tried again every hour; to type them again press Disconnect and connect it anew.' : 'It is tried again by itself.') . '</p>' : '');
    $o .= '</div>' . ($k ? $f(($link && $c['on'] ? '<button class="abtn" type="submit" name="do" value="now">Send now<span class="asr"> to ' . $n . '</span></button>' : '')
        . '<button class="abtn" type="submit" name="do" value="' . ($c['on'] ? 'pause">Pause' : 'resume">Resume') . '<span class="asr"> ' . $n . '</span></button>'
        . '<button class="abtn" type="submit" name="do" value="end" data-confirm="Disconnect ' . $n . '? Its password is forgotten here and nothing more is sent.">Disconnect<span class="asr"> ' . $n . '</span></button>', 'dcra') : '') . '</div>';
    if ($k) $o .= '<details class="dcset"><summary>' . ($s === 'wu' ? 'How often, Rapid Fire' : 'How often') . (in_array($s, UP_CATCH, true) ? ', missed readings' : '') . '<span class="asr"> for ' . $n . '</span></summary><div class="dcsetb">' . $f('<div class="stf"><label for="up-m-' . $s . '">Send a reading</label><select id="up-m-' . $s . '" name="m" class="upsel">'
        . implode('', array_map(fn($e) => '<option value="' . $e . '"' . ($e === $c['every'] ? ' selected' : '') . '>' . ($e ? up_ev($e) : 'Rapid Fire: every reading as it arrives') . '</option>', (function ($l) { sort($l); return $l; })(UP_EVERY[$s]))) . '</select></div>'
        . ($s === 'wu' ? '<p class="ahint">Rapid Fire shows your station live, as fast as your station sends to this site: every few seconds from a WiFiLogger set to 5 seconds, once a minute from a station that sends once a minute.</p>' : '') . '<div class="akfoot"><button class="abtn" type="submit" name="do" value="every">Save</button></div>', 'akform')
        . (in_array($s, UP_CATCH, true) && $link && $c['on'] ? $f('<h3>Missed readings</h3><p class="ahint">After a break (no internet, or ' . $n . ' was down) the readings this site recorded meanwhile are sent afterwards by themselves. Here you can fill an earlier gap, up to ' . UP_FILL_DAYS . ' days back. They go with their own times; ' . $n . ' decides whether it shows them.</p>'
          . ($x['cu'] ? '<div class="akfoot"><button class="abtn" type="submit" name="do" value="stopfill">Stop sending missed readings</button></div>'
            : '<div class="stgrid"><div class="stf"><label for="up-f-' . $s . '">From (station time)</label><input id="up-f-' . $s . '" name="from" type="datetime-local" required min="' . st_time(time() - UP_FILL_DAYS * 86400 + 3600, 'Y-m-d\TH:i') . '" max="' . st_time(time(), 'Y-m-d\TH:i') . '"></div>'
              . '<div class="stf"><label for="up-t-' . $s . '">To</label><input id="up-t-' . $s . '" name="to" type="datetime-local" required max="' . st_time(time(), 'Y-m-d\TH:i') . '" value="' . st_time(time(), 'Y-m-d\TH:i') . '"></div></div><div class="akfoot"><button class="abtn" type="submit" name="do" value="fill">Send missed readings</button></div>'), 'akform') : '') . '</div></details>';
    elseif ($link) $o .= '<details class="adet amethod" name="upset"' . ($m && !$m[2] || !empty($_SESSION['otpbad']) && isset($_SESSION['upid'][$s]) ? ' open' : '') . '><summary>Connect ' . $n . '</summary><p>' . $where . '</p>'
        . $f('<div class="stgrid">' . ($lId === '' ? '' : '<div class="stf"><label for="up-id-' . $s . '">' . $lId . ($s === 'owm' ? ' (may stay empty)' : '') . '</label><input id="up-id-' . $s . '" name="id" autocomplete="off" spellcheck="false" autocapitalize="off"' . ($s === 'owm' ? '' : ' required') . ' maxlength="40" value="' . h($_SESSION['upid'][$s] ?? '') . '"></div>')
          . '<div class="stf"><label for="up-key-' . $s . '">' . $lKey . ($s === 'cwop' ? ' (radio amateurs only)' : '') . '</label><input id="up-key-' . $s . '" name="key" type="password" autocomplete="off"' . ($s === 'cwop' ? '' : ' required') . ' maxlength="200"></div></div>'
          . ($s === 'owm' ? '<label class="xwchk"><input type="checkbox" name="new" value="1"> <span>Make the station if my account has none (OpenWeatherMap then gets its name, position to about 1 km, and height)</span></label>' : '')
          . '<div class="akfoot"><label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label><button class="abtn aprimary" type="submit" name="do" value="connect">Check and connect</button></div>', 'akform bkform') . '</details>';
    $o .= '</li>';
  }
  return $o . '</ul><p class="ahint">The list runs from the most to the least widely used (our estimate). Sent: temperature, humidity, dew point, pressure, wind, gusts and rain, and by themselves sun and UV when your station has them and the site takes them. Nothing can be sent for times when this server or your station was off. A site that keeps refusing is shown on the Status page and, with <b>Site problems</b> on, in Discord.</p></section>';
}
