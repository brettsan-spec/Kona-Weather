<?php
/* =============================================================================
   admin/lib/alertspage.php — the admin page "Phone alerts" (?p=alerts; release 1.6, 2026-12-31): switch the bell on the weather page on or
   off, what is needed, numbers only (never an address or a visitor's choices), delete every registration.
   ap_post($do) on | off | clear; ap_page() = the page; ap_checks() = [[state, name, text, hint html], …]; ap_status() = the Status page's row or null.
   The work itself is in lib/alerts.php. Switching off keeps the registrations (nothing is sent), so switching on again needs nothing from
   visitors; the page says so and offers to delete them.
   ============================================================================= */
require_once __DIR__ . '/site.php'; require_once dirname(__DIR__, 2) . '/lib/alerts.php'; require_once dirname(__DIR__, 2) . '/lib/health.php'; require_once dirname(__DIR__, 2) . '/lib/seo.php';

function ap_post(string $do): never {
  $to = './?p=alerts'; $s = site_read();
  if ($do === 'on') {
    if (al_missing() !== '' || !al_keys(true)) { flash('Could not switch on: ' . (al_missing() !== '' ? 'this server lacks ' . al_missing() . '.' : 'the signing key could not be made. Is admin_data/ writable?')); go($to); }
    $s['alerts'] = ['on' => true]; if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go($to); }
    admin_log('Phone alerts: switched on'); flash('Switched on. Visitors now see the Alerts button on the weather page (over https).');
  } elseif ($do === 'off') {
    $s['alerts'] = ['on' => false]; if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go($to); }
    admin_log('Phone alerts: switched off'); flash('Switched off. The button is gone from the weather page and nothing is sent.');
  } elseif ($do === 'clear') {
    $n = 0; $r = al_locked(function (array &$d) use (&$n) { $n = count($d['subs']); $d['subs'] = []; unset($d['st']); return true; });
    if ($r === null) { flash('Nothing was deleted: the list could not be opened.'); go($to); }
    admin_log('Phone alerts: deleted all registrations (' . $n . ')'); flash($n === 1 ? 'Deleted 1 device.' : "Deleted $n devices.");
  }
  go($to);
}

function ap_url(): string { $c = site_read()['seo']; if ($c['url'] !== '') return $c['url']; $x = seo_seen(); return (string)($x['url'] ?? ''); }

function ap_checks(): array {
  $L = []; $m = al_missing(); $u = ap_url(); $ts = task_state(); $src = dc_warn_src(); $n = count(al_read()['subs']);
  $L[] = $m === '' ? ['ok', 'Encryption', 'ready', ''] : ['bad', 'Encryption', 'not possible', 'This server lacks ' . h($m) . '. Switch it on in your host\'s PHP settings.'];
  $L[] = str_starts_with($u, 'https://') ? ['ok', 'Secure address', h($u), 'The button only shows at this https address, not when the page is opened over plain http (for example by a name on your home network).']
    : ['warn', 'Secure address', $u === '' ? 'not known' : h($u), 'Browsers allow alerts only on pages opened with https. If your site has an https address, enter it on the <a href="./?p=seo">Search page</a>.'];
  $L[] = $ts['state'] === 'none' ? ['bad', 'Scheduled task', 'not running', 'It checks and sends the alerts. See <a href="./?p=task">Scheduled task</a>.']
    : [$ts['state'] === 'ok' ? (task_slow() ? 'warn' : 'ok') : ($ts['state'] === 'late' ? 'warn' : 'bad'), 'Scheduled task', 'last run ' . h(ago_txt($ts['ran'])) . ($ts['every'] ? ', runs ' . h(task_every_txt($ts['every'])) : ''),
      task_slow() ? 'Alerts can come that much later. An outside timer can run it every minute: see <a href="./?p=task">Scheduled task</a>.' : ''];
  $L[] = $src !== '' ? ['ok', 'Official warnings', ['jma' => 'Japan Meteorological Agency', 'nws' => 'US National Weather Service', 'ma' => 'MeteoAlarm', 'xw' => 'Xweather'][$src] ?? h($src), '']
    : ['info', 'Official warnings', 'not available', 'No warning service covers this station without an Xweather key, or MeteoAlarm needs the scheduled task to run more often. Visitors don\'t see this choice.'];
  $L[] = dc_lt_avail() ? ['ok', 'Lightning', 'within ' . DC_LT_KM . ' km', ''] : ['info', 'Lightning', 'not available', 'Needs a station, an Xweather key and the site\'s own database. Visitors don\'t see this choice.'];
  $L[] = ['ok', 'Frost', 'forecast by Open-Meteo', ''];
  $pv = site_read()['priv']; $L[] = $pv['name'] !== '' && $pv['email'] !== '' ? ['ok', 'Privacy page', 'your contact is on it', '<a href="../privacy.php" target="_blank" rel="noopener">Read it</a>']
    : ['warn', 'Privacy page', 'no contact yet', 'Privacy rules expect visitors to see who runs the site and how to reach them. Enter it on the <a href="./?p=privacy">Privacy page</a>.'];
  $ran = (int)(al_read()['ran'] ?? 0);
  if ($n && al_site_on() && $ts['state'] === 'ok' && $ran < time() - max(1800, 3 * $ts['every'])) $L[] = ['bad', 'Sending', $ran ? 'last ' . h(ago_txt($ran)) : 'never', 'The scheduled task runs but can\'t open the list of devices. It must run as the web server\'s user or as root.'];
  return $L;
}
function ap_status(): ?array {
  if (!al_site_on()) return null; $n = count(al_read()['subs']);
  $w = array_filter(ap_checks(), fn($c) => $c[0] === 'bad' || ($c[0] === 'warn' && $c[1] !== 'Scheduled task')); $c = reset($w);
  return st_item('Phone alerts', $c ? $c[0] : 'ok', $c ? $c[1] . ': ' . html_entity_decode(strip_tags($c[2]), ENT_QUOTES) : ($n === 1 ? '1 device' : "$n devices"), $c ? 'See the Phone alerts page.' : '');
}

function ap_page(): string {
  $on = al_site_on(); $d = al_read(); $n = count($d['subs']); $form = fn(string $do, string $btn, string $x = '', string $c = '') => '<form method="post" action="./?p=alerts">' . csrf_field() . '<button class="abtn' . $c . '" type="submit" name="do" value="' . $do . '"' . $x . '>' . $btn . '</button></form>';
  $o = '<p class="amuted">Visitors can get a notification on their phone, tablet or computer about the weather at your station, even when the page is closed. They choose what they want; nobody is signed up by itself.</p>'
    . '<section class="acard"><h2>Alerts on the weather page <span class="ast ast-' . ($on ? 'ok">On' : 'info">Off') . '</span></h2>';
  if ($on) $o .= '<p>The <b>Alerts</b> button is in the header of your weather page and in its footer.</p>'
    . '<div class="akfoot">' . $form('off', 'Switch off') . '</div><p class="ahint">Switching off stops everything at once. The devices stay on the list, so nobody has to sign up again if you switch it back on.</p>';
  else $o .= '<p>What visitors can choose: official warnings, advisories, lightning nearby and frost tonight, and quiet hours if they want them. You can\'t set these for others.</p>'
    . '<div class="acall"><span class="acic" aria-hidden="true">i</span><div><p><b>You keep data about visitors when this is on.</b> For each device that signs up, this site stores the address its browser gives for notifications, two keys and the choices made. No names, e-mail addresses or positions. Privacy rules such as Europe\'s GDPR can still apply to it. Visitors can read this before they switch alerts on, with a link to your <a href="../privacy.php" target="_blank" rel="noopener">privacy page</a>.</p></div></div>'
    . '<div class="akfoot">' . $form('on', 'Switch on', al_missing() !== '' ? ' disabled' : '', ' aprimary') . '</div>';
  $o .= '</section><section class="acard"><h2>What is needed</h2><ul class="alist">';
  foreach (ap_checks() as [$st, $nm, $t, $hint]) $o .= '<li><span class="ast ast-' . $st . '">' . ['ok' => 'OK', 'warn' => 'Check', 'bad' => 'Problem', 'info' => 'Info'][$st] . '</span><span class="aname2">' . $nm . '</span><span class="aval">' . $t . ($hint !== '' ? '<span class="ahint">' . $hint . '</span>' : '') . '</span></li>';
  $o .= '</ul></section><section class="acard"><h2>Devices</h2><p><b>' . ($n === 1 ? '1 device</b> is' : "$n devices</b> are") . ' signed up' . ($n >= AL_MAX ? ' (the most this site takes)' : '') . ', ' . count(array_filter($d['subs'], fn($s) => !empty($s['rc']))) . ' of them confirm their alerts.</p>';
  $sum = fn(int $days) => array_reduce(array_keys(array_filter($d['n'], fn($k) => $k > (new DateTime("-$days days", dc_tz()))->format('Y-m-d'), ARRAY_FILTER_USE_KEY)), function ($a, $k) use ($d) { foreach ($d['n'][$k] as $t => $x) $a[$t] = ($a[$t] ?? 0) + $x; return $a; }, []);
  $a = $sum(1); $b = $sum(7); $c = $sum(30);
  $o .= '<table class="aptbl"><caption class="asr">Alerts sent</caption><thead><tr><th scope="col">Alerts sent</th><th scope="col">Today</th><th scope="col">7 days</th><th scope="col">30 days</th></tr></thead><tbody>';
  foreach (['w' => 'Official warnings', 'lt' => 'Lightning', 'fr' => 'Frost', 'g' => 'Confirmed by the device', 'ag' => 'Sent again', 'lo' => 'Never confirmed'] as $k => $t) $o .= "<tr><th scope=\"row\">$t</th><td>" . (int)($a[$k] ?? 0) . '</td><td>' . (int)($b[$k] ?? 0) . '</td><td>' . (int)($c[$k] ?? 0) . '</td></tr>';
  return $o . '</tbody></table><p class="ahint">One alert to 10 devices counts as 10. <b>Sent</b> means the browser maker\'s push service took it for delivery; <b>Confirmed by the device</b> means it was handed to the phone\'s or computer\'s notifications (Do Not Disturb can still keep it quiet). A warning or frost alert that isn\'t confirmed is sent again after 10 and 40 minutes. A device starts to confirm once its owner has opened the weather page after this was added and received one alert or test. Each device gets only what its owner chose, so an advisory goes only to those with <b>Advisories too</b> ticked. You see only these numbers. A device leaves the list when its owner switches alerts off, when the browser\'s push service says it is gone, or after a year without opening the page. The list is never in a settings backup or a cloud copy.</p>'
    . ($n ? '<div class="akfoot">' . $form('clear', 'Delete all devices', ' data-confirm="Delete all ' . $n . ' signed-up devices? They get no more alerts until their owners switch them on again."', '') . '</div>' : '') . '</section>';
}
