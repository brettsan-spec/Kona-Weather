<?php
/* =============================================================================
   admin/lib/setup.php — the setup guide (?p=setup&s=…, setup wizard step 4, 2026-12-16). Web-blocked by admin/lib/.htaccess.
     account  (before anyone is logged in; admin/index.php) one-time code, password, authenticator app
     home     where the site is: place search, name; airport and (Japan) JMA stations are filled in by the site
     weather  own CumulusMX station, or none
     connect  only with a station: waits for the live file, history database login, cache database login
     keys     Xweather and Windy keys, both optional
     finish   the one scheduled task as a ready-made line (and a check that it runs), what is set up, open the page
   Opens by itself after the admin account is made while no station is saved, and any time later from the Station page. Each step saves
   on its own, with the same checks as the Station, Database and Keys pages, so it can be left and picked up again. admin_data/setup.json
   {open, src, seen: [steps]}: open = started and not finished (the Status page offers to continue), src = the weather question was answered.
   Keys and database logins need the authenticator code, except in the first hour after the account was made (the code was just typed).
   ============================================================================= */
require_once __DIR__ . '/stationform.php';
require_once __DIR__ . '/keys.php';
require_once dirname(__DIR__, 2) . '/lib/health.php';

const WIZ_STEPS = ['account' => 'Account', 'home' => 'Home', 'weather' => 'Weather', 'connect' => 'Connect', 'keys' => 'Extras', 'finish' => 'Finish'];
function wiz_state(): array { return (ad_read('setup.json') ?? []) + ['open' => false, 'src' => false, 'seen' => []]; }
function wiz_put(array $a): void { ad_write('setup.json', $a + wiz_state()); }
function wiz_steps(): array { $s = WIZ_STEPS; $w = wiz_state(); if (STATION_SAVED && !STATION_LIVE && (!$w['open'] || $w['src'])) unset($s['connect']); return $s; }
function wiz_next(string $s): string { $k = array_keys(wiz_steps()); return $k[min(count($k) - 1, (int)array_search($s, $k, true) + 1)]; }
function wiz_go(string $s, string $hash = ''): never { go('./?p=setup&s=' . $s . $hash); }

// The row of steps above the page. $cur = open step; earlier ones carry a tick; all are links once the place is known
function wiz_bar(string $cur): string {
  $st = wiz_steps(); $k = array_keys($st); $n = (int)array_search($cur, $k, true); $o = '';
  foreach ($k as $i => $s) {
    $c = $i < $n ? 'done' : ($i === $n ? 'now' : '');
    $in = '<span class="wzn" aria-hidden="true">' . ($c === 'done' ? '✓' : $i + 1) . '</span><span class="wzl">' . $st[$s] . '</span>' . ($c === 'done' ? '<span class="asr"> (done)</span>' : '');
    $o .= '<li class="' . $c . '"' . ($c === 'now' ? ' aria-current="step"' : '') . '>'
      . (admin_authed() && $s !== 'account' && $i !== $n && STATION_SAVED ? '<a href="./?p=setup&amp;s=' . $s . '">' . $in . '</a>' : '<span class="wzi">' . $in . '</span>') . '</li>';
  }
  return '<nav class="wzbar" aria-label="Setup steps"><p class="wzph">Step ' . ($n + 1) . ' of ' . count($k) . '</p><ol>' . $o . '</ol></nav>';
}

// What the server still lacks: [[what, what to do]…]; shown on the Home step
function wiz_server(): array {
  $r = dirname(__DIR__, 2); $o = [];
  if (version_compare(PHP_VERSION, '8.0', '<')) $o[] = ['PHP ' . PHP_VERSION . ' is too old', 'Choose PHP 8.0 or newer in the control panel.'];
  foreach (['openssl' => 'nothing can be fetched from weather services', 'mbstring' => 'text in other languages can break', 'zlib' => 'the airport list can\'t be read'] as $e => $why)
    if (!extension_loaded($e)) $o[] = ["The PHP extension $e is off", "Without it, $why. Switch it on in the control panel's PHP settings."];
  if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) $o[] = ['The PHP setting allow_url_fopen is off', 'Without it, nothing can be fetched from weather services.'];
  foreach (['xw_cache', 'airport_cache', 'stats_cache'] as $d) {
    if (!is_dir("$r/$d")) @mkdir("$r/$d", 0755);
    if (!is_dir("$r/$d") || !is_writable("$r/$d")) $o[] = ["The site can't write into the folder $d/", 'Create it if it is missing, and give the web server read and write permission.'];
  }
  return $o;
}
// The browser looks whether .htaccess is respected (admin.js): station_config.php must answer "forbidden". Hidden unless it isn't.
function wiz_probe(): string {
  return '<div class="acall acall-warn" data-probe="../station_config.php" hidden role="alert"><span class="acic" aria-hidden="true">!</span><div><b>This server does not protect your settings files</b>'
    . '<p>It ignores the site\'s <code>.htaccess</code> files, so keys and passwords you type could be read by strangers. Use a server with Apache or LiteSpeed, or copy the rules into the server\'s own configuration, before you go on.</p></div></div>';
}

// Live checks the page repeats every few seconds: [state ok|wait|bad, text]
function wiz_live(): array {
  $f = station_cmx_file(); clearstatcache();
  if (!@is_file($f)) return ['wait', 'Waiting for your station… nothing has arrived yet.'];
  $j = json_decode((string)@file_get_contents($f), true); $t = (int)filemtime($f); $a = time() - $t;
  if (!is_array($j) || !isset($j['temp'])) return ['bad', 'A file arrived, but it does not look like CumulusMX\'s realtimegauges.txt.'];
  if ($a > 600) return ['bad', 'The last reading arrived ' . ago_txt($t) . '. Is CumulusMX still sending?'];
  $u = preg_match('/F/i', (string)($j['tempunit'] ?? '')) ? '°F' : '°C';
  return ['ok', 'Your station is connected: ' . substr((string)preg_replace('/[^\d.,-]/', '', (string)$j['temp']), 0, 6) . ' ' . $u . ', received ' . ($a < 60 ? 'just now' : ago_txt($t)) . '.'];
}
function wiz_task(): array {
  $s = task_state(); $t = $s['ran'];
  if (!$t) return ['wait', 'Waiting for its first run… Some hosts take up to 15 minutes; you can finish meanwhile, the Status page shows it too.'];
  return $s['state'] === 'ok' ? ['ok', 'It works: last run ' . ago_txt($t) . ($s['every'] ? ', runs ' . task_every_txt($s['every']) : '') . '.'] : ['bad', 'It ran ' . ago_txt($t) . ', but not since.'];
}
function wiz_wait(string $w): string {
  [$s, $t] = $w === 'live' ? wiz_live() : wiz_task();
  return '<p class="wzwait" data-wait="' . $w . '" data-state="' . $s . '"><span class="wzdot" aria-hidden="true"></span><span role="status">' . h($t) . '</span></p>';
}
// PHP for the scheduled task: the command-line one that belongs to the website's own version, where the server lets us look
function wiz_php(): string {
  $v = PHP_MAJOR_VERSION . PHP_MINOR_VERSION; $d = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
  foreach (["/usr/local/bin/php$v", PHP_BINDIR . '/php', '/usr/local/bin/php', "/usr/bin/php$d", '/usr/bin/php'] as $b) if (DIRECTORY_SEPARATOR === '/' && @is_file($b)) return $b;
  return 'php';
}

function wiz_fresh(): bool { return time() - (int)($_SESSION['fresh'] ?? 0) < 3600; }
// The authenticator code again, unless the account was made within the hour: error text or ''
function wiz_code(): string {
  if (wiz_fresh()) return '';
  if (lock_wait()) return OTP_WAIT;
  $acc = admin_account(); $last = (int)($acc['last'] ?? 0);
  if (!totp_check($acc['totp'], (string)($_POST['otp'] ?? ''), $last)) { lock_fail(); admin_log('Setup guide: wrong authenticator code'); return OTP_BAD; }   // shown in the card beside its code box
  $acc['last'] = $last; ad_write('account.json', $acc); return '';
}
function wiz_otp(): string {
  return wiz_fresh() ? '' : '<label class="akotp">Authenticator code <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required placeholder="6 digits"></label>';
}

function wiz_page(string $s, string $title, string $intro, string $body): never {
  $GLOBALS['ADMIN_WIZ'] = wiz_bar($s); page($title, '<p class="wzintro">' . $intro . '</p>' . $body
    . (STATION_SAVED ? '<p class="wzleave"><a href="./">Leave the setup guide</a> <span class="amuted">Finished steps stay saved.</span></p>' : '')); exit;
}
// Buttons at the foot of a step: a submit button, or a link when nothing has to be saved
function wiz_foot(string $s, string $next, bool $submit): string {
  $k = array_keys(wiz_steps()); $i = (int)array_search($s, $k, true); $back = $i > 1 ? $k[$i - 1] : '';
  return '<div class="wzfoot">' . ($back ? '<a class="abtn" href="./?p=setup&amp;s=' . $back . '">Back</a>' : '<span></span>')
    . ($submit ? '<button class="abtn aprimary" type="submit">' . $next . '</button>' : '<a class="abtn aprimary" href="./?p=setup&amp;s=' . wiz_next($s) . '">' . $next . '</a>') . '</div>';
}

function wiz_run(bool $post): never {
  if (isset($_GET['wait'])) {
    session_write_close(); header('Content-Type: application/json');
    echo json_encode(array_combine(['state', 'text'], $_GET['wait'] === 'live' ? wiz_live() : wiz_task())); exit;
  }
  $W = wiz_state(); $s = (string)($_GET['s'] ?? ''); $steps = wiz_steps();
  if (!isset($steps[$s]) || $s === 'account') {                             // no step named: the first one not seen yet
    $s = 'home';
    if (STATION_SAVED && $W['open']) foreach (array_keys($steps) as $k) if ($k !== 'account' && !in_array($k, $W['seen'], true)) { $s = $k; break; }
  }
  if (!STATION_SAVED && $s !== 'home') wiz_go('home');
  if ($s === 'connect' && !STATION_LIVE) wiz_go('weather');                  // not answered yet, or no station
  $seen = function (string $s) use ($W) { if ($W['open'] && !in_array($s, $W['seen'], true)) wiz_put(['seen' => array_merge($W['seen'], [$s])]); };
  $form = '<form method="post" action="./?p=setup&amp;s=' . $s . '"';

  // ---------------- home ----------------
  if ($s === 'home') {
    $blank = STATION_UNSET; $was = home_now();                              // a new download holds another station's place: start empty
    if ($post) {
      $in = array_intersect_key($_POST, array_flip(STATION_FIELDS)); $in['source'] = $blank ? 'none' : $was['source']; $in['model'] = $blank ? '' : $was['model'];
      [$new, $bad] = station_check($in);
      if (trim((string)($in['lat'] ?? '')) === '' || trim((string)($in['lon'] ?? '')) === '') $bad = ['lat' => 'Find your place first, or type its position here.'];
      elseif (!$bad) {                                                      // filled in by the browser; worked out here when it wasn't
        if ($new['airport'] === '') $new['airport'] = home_airports($new['lat'], $new['lon'], 1)[0]['icao'] ?? '';
        if ($new['cc'] === 'JP' && $new['jma_area'] === '' && $new['jma_feed'] === '') {
          $j = home_jma($new['lat'], $new['lon']);
          if ($j['area']) { $new['jma_area'] = $j['area'][0]['code']; $new['jma_feed'] = $j['area'][0]['feed']; }
          foreach (['snow', 'precip'] as $k) if ($new["jma_$k"] === '') $new["jma_$k"] = $j[$k][0]['code'] ?? '';
        }
      }
      if ($bad) { $_SESSION['wzhome'] = [array_map(fn($v) => is_string($v) ? substr($v, 0, 300) : '', $in), $bad]; wiz_go('home'); }
      if ((!STATION_SAVED || station_changes($new, $was)) && ($e = station_save($new, $was))) { flash($e); wiz_go('home'); }
      $seen('home'); wiz_go('weather');
    }
    [$cur, $bad] = $_SESSION['wzhome'] ?? [$blank ? [] : $was, []]; unset($_SESSION['wzhome']);
    $cur += array_fill_keys(STATION_FIELDS, ''); $P = station_parts($cur, $bad, true); $sv = wiz_server();
    $more = (bool)array_intersect_key($bad, array_flip(['region', 'country', 'horizon', 'airport', 'jma_area', 'jma_snow', 'jma_precip']));
    wiz_page('home', 'Where is home?', 'Search for your town. The site works out the rest: time zone, forecast, sunrise, warnings and the nearest airport.',
      wiz_probe()
      . ($sv ? '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><b>Your server needs a small change</b><ul class="wzsrv">' . implode('', array_map(fn($x) => '<li><b>' . h($x[0]) . '.</b> ' . h($x[1]) . '</li>', $sv)) . '</ul></div></div>' : '')
      . ($bad ? '<p class="amsg astbad" role="alert">' . h(implode(' ', array_unique($bad))) . '</p>' : '')
      . $form . ' id="stform" data-next="Continue" novalidate>' . csrf_field()
      . '<section class="acard"><h2>Location</h2>' . $P['location'] . '</section>'
      . '<section class="acard"><h2>Name</h2>' . $P['name']
      . '<details class="adet amethod"' . ($more ? ' open' : '') . '><summary>More details (filled in for you)</summary>' . $P['more'] . '<h3 class="wzh3">Airport</h3>' . $P['airport']
      . '<div id="stjma"' . ($cur['cc'] === 'JP' ? '' : ' hidden') . '><h3 class="wzh3">Japan: warnings and snow</h3>' . $P['jma'] . '</div></details></section>'
      . wiz_foot('home', 'Continue', true) . '</form>');
  }

  // ---------------- weather ----------------
  if ($s === 'weather') {
    $was = station_saved();
    if ($post) {
      if (!in_array($_POST['source'] ?? '', ['cumulus', 'none'], true)) { flash('Please pick one of the two.'); wiz_go('weather'); }
      [$new, $bad] = station_check(['source' => $_POST['source'], 'model' => $_POST['source'] === 'none' ? ($was['model'] ?? '') : ($_POST['model'] ?? '')] + $was);
      if ($bad) { flash(implode(' ', $bad)); wiz_go('weather'); }
      if (station_changes($new, $was) && ($e = station_save($new, $was))) { flash($e); wiz_go('weather'); }
      wiz_put(['src' => true, 'seen' => array_values(array_unique(array_merge($W['seen'], ['weather'])))]);
      wiz_go($new['source'] === 'none' ? 'keys' : 'connect');
    }
    $P = station_parts(['source' => $W['open'] && !$W['src'] ? '' : $was['source']] + $was, [], true);
    wiz_page('weather', 'Where does your weather come from?', 'You can change this later on the Station page.',
      $form . ' id="stform">' . csrf_field() . '<section class="acard">' . $P['source'] . '<div class="stcum wzmodel">' . $P['model'] . '</div></section>' . wiz_foot('weather', 'Continue', true) . '</form>');
  }

  // ---------------- connect: live file + two databases ----------------
  if ($s === 'connect') {
    if ($post && ($_POST['do'] ?? '') === 'live') {                         // the live file is already on this server (2027-01-01): a found one (pick) or a typed path
      $was = home_now(); $in = (string)($_POST['pick'] ?? $_POST['live'] ?? ''); [$new, $bad] = station_check(['live' => $in] + $was);
      $e = $bad['live'] ?? ($bad ? 'Please finish the Home step first.' : live_check($new['live']));
      if ($e === '' && station_changes($new, $was)) $e = station_save($new, $was);
      $_SESSION['wzlive'] = [$e === '', $e !== '' ? $e : ($new['live'] !== '' ? 'Saved. The site reads ' . $new['live'] . '.' : 'Saved. The site uses its own data folder.'), $e !== '' ? substr($in, 0, 300) : null];
      wiz_go('connect', '#wzlive');
    }
    if ($post) {
      $w = (string)($_POST['db'] ?? ''); if (!isset(db_services()[$w])) wiz_go('connect');
      $v = (array)($_POST['v'] ?? []); $keep = array_map(fn($x) => is_string($x) ? substr($x, 0, 200) : '', array_intersect_key($v, array_flip(['host', 'name', 'user'])));
      $e = wiz_code(); [$st, $m, $box] = $e !== '' ? ['bad', $e, ''] : db_save($w, $v);
      $_SESSION['wzdb'] = [$w, $st, $m, $st === 'bad' ? $keep : [], $box]; wiz_go('connect', '#db-' . $w);
    }
    if (!is_dir(dirname(__DIR__, 2) . '/data')) @mkdir(dirname(__DIR__, 2) . '/data', 0755);   // not in the download: CumulusMX's files land here
    $seen('connect'); [$rw, $rs, $rm, $rt, $rb] = $_SESSION['wzdb'] ?? ['', '', '', [], '']; unset($_SESSION['wzdb']);
    [$lok, $lmsg, $lval] = $_SESSION['wzlive'] ?? [true, '', null]; unset($_SESSION['wzlive']); $lcur = (string)(home_now()['live'] ?? ''); $lfs = live_find(); $lval ??= $lcur;
    $lform = '<details class="adet amethod" id="wzlive"' . ($lmsg !== '' || $lcur !== '' || $lfs ? ' open' : '') . '><summary>The file is already on this server</summary>'
      . '<p>If CumulusMX already sends <code>realtimegauges.txt</code> to other pages on this server, this site can read that file. Then you don\'t have to send it twice.</p>'
      . ($lmsg !== '' ? '<p class="wzres" role="status"><span class="ast ast-' . ($lok ? 'ok">OK' : 'bad">Problem') . '</span> <span>' . h($lmsg) . '</span></p>' : '')
      . $form . '>' . csrf_field() . '<input type="hidden" name="do" value="live">'
      . '<div class="stf"><label for="wzlf">Where the file is</label><input id="wzlf" name="live" value="' . h($lval) . '" maxlength="300" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="../default/realtimegauges.txt" aria-describedby="wzlfh"' . ($lok ? '' : ' aria-invalid="true"') . '>'
      . '<p class="ahint" id="wzlfh">From this site\'s folder (<code>' . h(str_replace('\\', '/', dirname(__DIR__, 2))) . '</code>; <code>..</code> means one folder up), or the full path on the server. Empty: the site\'s own <code>data</code> folder.</p></div>'
      . '<p><button class="abtn" type="submit">Check and save</button></p></form>'
      . ($lfs ? $form . '>' . csrf_field() . '<input type="hidden" name="do" value="live"><p>Found on this server:</p><div class="stsug">' . implode('', array_map(fn($x) => '<button class="abtn" type="submit" name="pick" value="' . h($x['path']) . '"' . ($x['path'] === $lcur ? ' aria-pressed="true"' : '') . '>' . ($x['path'] === $lcur ? 'In use: ' : 'Use ') . h($x['path']) . ' · updated ' . h(ago_txt($x['at'])) . '</button>', $lfs)) . '</div></form>' : '')
      . '</details>';
    $card = function (string $w, string $intro) use ($form, $rw, $rs, $rm, $rt, $rb) {
      $b = db_boxes($w); $mine = $rw === $w;
      return $intro . ($mine ? '<p class="wzres" role="status"><span class="ast ast-' . $rs . '">' . ['ok' => 'OK', 'warn' => 'Check', 'bad' => 'Problem'][$rs] . '</span> <span>' . h($rb !== '' ? 'Nothing was saved. Please look at the marked box.' : $rm) . '</span></p>'
          : ($b['src'] !== '' ? '<p class="wzres"><span class="ast ast-ok">Set</span> <span class="amuted">' . h($b['name']) . ' · ' . ($b['src'] === 'here' ? 'saved here' : 'from ' . h(DB_FILES[$w][0])) . '</span></p>' : ''))
        . $form . ' class="wzdb">' . csrf_field() . '<input type="hidden" name="db" value="' . $w . '">' . db_fields($w, $mine ? $rt : [], $mine && $rb !== '' ? [$rb, $rm] : [])
        . '<div class="akfoot">' . wiz_otp() . '<button class="abtn" type="submit">Test and save</button></div></form>';
    };
    wiz_page('connect', 'Connect your station', 'Two connections: the live readings, and the database with your history. Not ready yet? Continue, and add the database later on the Database page.',
      '<section class="acard"><h2>Live readings</h2>' . wiz_wait('live')
      . '<ol class="asteps"><li>In CumulusMX, open the Internet settings and let it send <code>realtimegauges.txt</code> every few seconds (every 10 to 30 seconds over FTP).</li>'
      . '<li>Send it to this folder: <code id="wzdir">' . h(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'data') . '</code> <button type="button" class="abtn asmall" data-copy="wzdir">Copy</button><span class="ahint">For FTP, use the <code>data</code> folder inside the site\'s folder, the way your FTP program shows it.</span></li></ol>'
      . $lform
      // a second copy beside another site (forum question 2026-12-31): Extra Web Files takes the TEMPLATE (…T.txt) + Process, not the finished file
      . '<details class="adet amethod"><summary>CumulusMX sends its file to a website on another server?</summary><p>Leave that as it is and send a second copy here. In CumulusMX, open the <b>Extra Web Files</b> settings and add a line:</p>'
      . '<ol class="asteps"><li><b>Local filename:</b> <code id="wzxl">web/realtimegaugesT.txt</code> <button type="button" class="abtn asmall" data-copy="wzxl">Copy</button><span class="ahint">Note the T: this is the template that comes with CumulusMX, not the finished file.</span></li>'
      . '<li><b>Destination filename:</b> <code id="wzxd">' . h(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'realtimegauges.txt') . '</code> <button type="button" class="abtn asmall" data-copy="wzxd">Copy</button><span class="ahint">For FTP, use the path the way your FTP program shows it, ending in <code>data/realtimegauges.txt</code>. With CumulusMX\'s PHP upload, start from the folder <code>upload.php</code> is in, such as <code>../' . h(basename(dirname(__DIR__, 2))) . '/data/realtimegauges.txt</code>, and set <code>$limitPath = false;</code> in <code>upload.php</code> (version 5.3.3 or newer).</span></li>'
      . '<li>Tick <b>Process</b> and <b>Realtime</b>, and <b>Enable</b> if your version has it. Tick <b>FTP</b> only if CumulusMX uploads to this server by FTP.</li>'
      . '<li>Check that the real-time interval is switched on in the Internet settings (and real-time FTP, if you use FTP).</li></ol></details>'
      . '<p class="ahint">This check repeats by itself.</p></section>'
      . '<section class="acard" id="db-stats"><h2>History database</h2>' . $card('stats', '<p class="amuted">CumulusMX saves your history in a MySQL database (its MySQL settings: switch on the Dayfile and Monthly tables). Type a login that may read it. Until it is connected, the history cards show sample data.</p>')
      . '</section><section class="acard" id="db-cache"><h2>Cache database <span class="amuted wzopt">optional</span></h2>' . $card('cache', '<p class="amuted">A second, empty database for the site itself. It keeps the lightning and snow logs. The site makes its own tables, so this user needs all privileges on it. Without it, the site uses small files.</p>') . '</section>'
      . wiz_foot('connect', 'Continue', false));
  }

  // ---------------- keys ----------------
  if ($s === 'keys') {
    $SV = key_services();
    if ($post) {
      $id = (string)($_POST['svc'] ?? ''); if (!isset($SV[$id])) wiz_go('keys');
      $ok = false; $m = wiz_code();
      if ($m === '') { [$ok, $m] = key_save($id, (array)($_POST['v'] ?? [])); if ($ok) { [$ok, $m] = key_test($id); $m = 'Saved. ' . $m; } }
      $_SESSION['wzkey'] = [$id, $ok, $m]; wiz_go('keys', '#k-' . $id);
    }
    $seen('keys'); [$ri, $rok, $rm] = $_SESSION['wzkey'] ?? ['', false, '']; unset($_SESSION['wzkey']); $jp = (station_saved()['cc'] ?? '') === 'JP';
    $adds = ['xweather' => ['Xweather', 'Adds rain in the next hour, lightning' . ($jp ? '' : ', official weather warnings (the USA and Europe have them without a key)') . ', an air-quality map and a radar map that tells rain from snow. Station owners who share their data can get a free plan; otherwise it is a paid service.'],
             'windy' => ['Windy', STATION_LIVE ? 'Free. When visitors look at another place, the page shows real readings from a station near there, if there is one.' : 'Free. Adds temperature and humidity measured by a personal weather station near you, if there is one within 5 km.']];
    $o = '';
    foreach (STATION_LIVE ? ['xweather', 'windy'] : ['windy', 'xweather'] as $id) {
      $v = $SV[$id]; $set = key_set($id);
      $o .= '<section class="acard" id="k-' . $id . '"><h2>' . $adds[$id][0] . ' <span class="amuted wzopt">optional</span></h2><p>' . $adds[$id][1] . '</p>'
        . ($ri === $id ? '<p class="wzres" role="status"><span class="ast ast-' . ($rok ? 'ok">OK' : 'bad">Problem') . '</span> <span>' . h($rm) . '</span></p>' : ($set ? '<p class="wzres"><span class="ast ast-ok">Set</span></p>' : ''))
        . '<details class="adet amethod"' . ($ri === $id && !$rok ? ' open' : '') . '><summary>' . ($set ? 'Change the key' : 'Add a key') . '</summary><p>' . h($v['get']) . '</p><ul class="aklinks">'
        . implode('', array_map(fn($l) => '<li><a href="' . h($l[1]) . '" target="_blank" rel="noopener noreferrer">' . h($l[0]) . '<span class="asr"> (opens in a new tab)</span> ↗</a></li>', $v['links'])) . '</ul>'
        . $form . ' class="wzdb">' . csrf_field() . '<input type="hidden" name="svc" value="' . $id . '"><div class="stgrid">'
        . implode('', array_map(fn($f, $l) => '<div class="stf"><label for="kv-' . $f . '">' . h($l) . '</label><input id="kv-' . $f . '" type="password" name="v[' . $f . ']" autocomplete="new-password" spellcheck="false" autocapitalize="off" maxlength="4096"></div>', array_keys($v['fields']), $v['fields']))
        . '</div><div class="akfoot">' . wiz_otp() . '<button class="abtn" type="submit">Save and test</button></div></form></details></section>';
    }
    wiz_page('keys', 'Extras', 'The page already works without any of these. Add them now, or any time later on the Keys page.', $o . wiz_foot('keys', 'Continue', false));
  }

  // ---------------- finish ----------------
  if ($post) { if ($W['open']) { wiz_put(['open' => false]); admin_log('Setup guide finished'); } go(($_POST['to'] ?? '') === 'status' ? './' : '../'); }
  $seen('finish'); $n = station_saved(); $root = dirname(__DIR__, 2); $ds = DIRECTORY_SEPARATOR; $syn = @is_dir('/usr/syno');
  $q = fn(string $x) => preg_match('/^[\w.\/:\\\\-]+$/', $x) ? $x : '"' . $x . '"'; $cmd = $q(wiz_php()) . ' ' . $q($root . $ds . 'tools' . $ds . 'every_minute.php');
  $row = fn(string $state, string $name, string $txt, string $to) => '<li><span class="ast ast-' . $state . '">' . ['ok' => 'OK', 'warn' => 'To do', 'info' => 'Not used'][$state] . '</span><span class="aname2">' . $name . '</span><span class="aval">' . h($txt)
    . ' <a href="./?p=setup&amp;s=' . $to . '">Change<span class="asr"> ' . $name . '</span></a></span></li>';
  $live = STATION_LIVE ? wiz_live() : null; $ks = array_filter(['Xweather' => key_set('xweather'), 'Windy' => key_set('windy')]); $hdb = STATION_LIVE && db_cfg('stats');
  $cmdBox = fn(string $id, string $c) => '<div class="wzcmd"><code id="' . $id . '">' . h($c) . '</code><button type="button" class="abtn asmall" data-copy="' . $id . '">Copy</button></div>';
  wiz_page('finish', 'Almost done', 'One last thing to set up on your server, and your page is ready.',
    '<section class="acard"><h2>The scheduled task</h2><p>Your server should run one small program every minute. It keeps the ' . (STATION_LIVE ? 'lightning log, ' : '') . 'airport and station lists up to date and notices problems. The page works without it, but these parts then stand still.</p>'
    . wiz_wait('task')
    . '<details class="adet amethod"' . ($syn ? '' : ' open') . '><summary>On rented web space (cPanel or similar)</summary><ol class="asteps"><li>In the control panel, open <b>Cron Jobs</b>.</li><li>Choose <b>Once per minute</b>, or the shortest time your host allows.</li><li>Paste this command and add the job:' . $cmdBox('wzc1', $cmd . ' >/dev/null 2>&1') . '</li></ol><p class="ahint">Many shared hosts run it only every 5 to 15 minutes, even when you choose every minute. That is fine: ' . (STATION_LIVE ? 'only the lightning log has gaps, and ' : '') . 'Discord alerts come a little later. The Status page shows how often it really runs, and the admin area\'s Scheduled task page offers an outside timer that runs it every minute.</p></details>'
    . '<details class="adet amethod"' . ($syn ? ' open' : '') . '><summary>On a Synology NAS</summary><ol class="asteps"><li>Open <b>Control Panel → Task Scheduler → Create → Scheduled Task → User-defined script</b>, with user <b>root</b>.</li><li>Schedule: daily, repeating <b>every minute</b>, last run time <b>23:59</b>.</li><li>Paste this command under Task Settings:' . $cmdBox('wzc2', $cmd) . '</li></ol></details></section>'
    . '<section class="acard"><h2>Your setup</h2><ul class="alist">' . $row('ok', 'Home', $n['name'] . ' · ' . $n['tz'], 'home')
    . $row('ok', 'Weather', STATION_LIVE ? 'your own station (CumulusMX)' : 'outside weather services', 'weather')
    . (STATION_LIVE ? $row($live[0] === 'ok' ? 'ok' : 'warn', 'Live readings', $live[0] === 'ok' ? 'arriving' : 'nothing is arriving', 'connect')
      . $row($hdb ? 'ok' : 'warn', 'History', $hdb ? 'database set' : 'no database yet: sample data is shown', 'connect') : $row('info', 'History database', 'not needed: the history comes from Open-Meteo', 'weather'))
    . $row($ks ? 'ok' : 'info', 'Extra keys', $ks ? implode(', ', array_keys($ks)) : 'none', 'keys') . '</ul></section>'
    . $form . '>' . csrf_field() . '<div class="wzfoot"><a class="abtn" href="./?p=setup&amp;s=keys">Back</a><span class="wzend"><button class="abtn" type="submit" name="to" value="status">Go to the admin area</button><button class="abtn aprimary" type="submit" name="to" value="site">Finish and open my weather page</button></span></div></form>');
}
