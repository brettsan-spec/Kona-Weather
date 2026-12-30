<?php
/* =============================================================================
   admin/lib/movepage.php — "Move away from CumulusMX" (admin ?p=move, owner's request 2026-12-27, design chosen: one guided page).
   For an owner whose station is read by CumulusMX and who wants the site itself to be the main feed: the station (or its Wi-Fi logger)
   sends straight to station-in.php (Station link, lib/pushin.php) and the site keeps its own history (lib/histlog.php).
   Five steps; each step's state comes from real data, never from ticking a box (except "these days look right" in step 4):
     1 Readings arrive       push.json + push-live.json < 10 min old; how often (push-raw.json times)
     2 Live check            link_cmp() (admin/lib/linkcmp.php) against CumulusMX's live file, ≥ 85 % close = done (moment wind readings not counted); not blocking
     3 Bring your history    tables (hist_tables_help), CumulusMX database, the copy: started here, run by the OPEN PAGE (POST do=step,
                             JSON, ~4 s a call, admin.js mvCopy()) and by the every-minute task when the page is closed (hist-import.lock
                             keeps them apart); done = hist-import.json done, with the proof hist_counts() (both databases counted)
     4 Compare full days     hist_cmp_days(): ≥ 3 days, none differing, or the owner's "they look right" (admin_data/move.json acc4)
     5 Switch over           source 'link' (station_check / station_save, same as the Station page), then what to do in CumulusMX /
                             the logger; "Go back to CumulusMX" undoes it
   States: done | now (the first not done) | wait (needs an earlier step) | skip (not needed here). Done steps fold away (<details>),
   the current one is open. Messages after a button go INTO that step (session 'mvmsg' = [step, text, ok]), with role=status.
   ============================================================================= */
require_once __DIR__ . '/histpage.php';
require_once __DIR__ . '/linkcmp.php';
require_once dirname(__DIR__, 2) . '/lib/pushin.php';

function mv_rd(): array { $f = dirname(__DIR__, 2) . '/admin_data/move.json'; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; return is_array($j) ? $j : []; }
function mv_wr(array $v): void { $f = dirname(__DIR__, 2) . '/admin_data/move.json'; @file_put_contents($f, json_encode($v)); @chmod($f, 0600); }
function mv_say(int $step, string $t, bool $ok = true): void { $_SESSION['mvmsg'] = [$step, $t, $ok]; }
// How often readings arrive: the middle gap between the last accepted messages (push-raw.json keeps 5), in seconds; 0 = unknown
function mv_every(): int {
  $t = array_values(array_filter(array_map(fn($x) => !empty($x['ok']) ? (int)($x['at'] ?? 0) : 0, (array)push_read('push-raw.json'))));
  rsort($t); $g = []; for ($i = 1; $i < count($t); $i++) if ($t[$i - 1] - $t[$i] > 0) $g[] = $t[$i - 1] - $t[$i];
  sort($g); return $g ? $g[intdiv(count($g), 2)] : 0;
}
function mv_secs(int $s): string { return $s < 90 ? $s . ' seconds' : round($s / 60) . ' minutes'; }

// POST: start / step / stop the copy, accept the days, switch the source. 'step' answers JSON for admin.js; the rest go back to the page
function mv_post(string $do): void {
  if ($do === 'step') {
    header('Content-Type: application/json'); header('Cache-Control: no-store');
    @set_time_limit(30); $got = hist_import_step(4); $I = hist_rd('hist-import.json');
    echo json_encode(['n' => $got, 'nm' => (int)($I['nm'] ?? 0), 'tm' => (int)($I['tm'] ?? 0), 'nd' => (int)($I['nd'] ?? 0), 'td' => (int)($I['td'] ?? 0), 'done' => !empty($I['done']), 'on' => !empty($I['on']), 'err' => (string)($I['err'] ?? '')]); exit;
  }
  if ($do === 'copy') { $e = hist_import_start($note); if ($e) mv_say(3, $e, false); elseif ($note) mv_say(3, $note); else admin_log('Move from CumulusMX: started copying the older history'); go('./?p=move#mv3'); }
  if ($do === 'stop') { $im = hist_rd('hist-import.json'); $im['on'] = 0; hist_wr('hist-import.json', $im); admin_log('Move from CumulusMX: stopped the copy'); mv_say(3, 'Stopped. What was copied stays; starting again goes on from there.'); go('./?p=move#mv3'); }
  if ($do === 'check') { $im = hist_rd('hist-import.json'); $im['chk'] = hist_counts(); hist_wr('hist-import.json', $im); mv_say(3, $im['chk'] ? 'Counted again.' : 'Couldn\'t count: is the database reachable?', (bool)$im['chk']); go('./?p=move#mv3'); }
  if ($do === 'acc4') { $m = mv_rd(); $m['acc4'] = time(); mv_wr($m); admin_log('Move from CumulusMX: the compared days look right to the owner'); mv_say(4, 'Noted. On to the last step.'); go('./?p=move#mv5'); }
  if ($do === 'switch' || $do === 'back') {
    require_once __DIR__ . '/stationform.php'; require_once dirname(__DIR__, 2) . '/lib/home.php';
    $was = home_now(); $lf = dirname(__DIR__, 2) . '/admin_data/push-live.json'; clearstatcache();
    if ($do === 'switch' && (!is_file($lf) || filemtime($lf) < time() - 600)) { mv_say(5, 'Nothing has arrived from your station in the last 10 minutes, so the site can\'t take over yet. See step 1.', false); go('./?p=move#mv5'); }
    [$new, $bad] = station_check(['source' => $do === 'switch' ? 'link' : 'cumulus'] + $was);
    if ($bad) { mv_say(5, 'The station details need a look first: open the Station page and press Save there.', false); go('./?p=move#mv5'); }
    if ($e = station_save($new, $was)) { mv_say(5, $e, false); go('./?p=move#mv5'); }
    $m = mv_rd(); $m[$do === 'switch' ? 'sw' : 'back'] = time(); mv_wr($m);
    mv_say(5, $do === 'switch' ? 'Done. The weather page now shows your station\'s own readings and the site\'s own history. Reload it to see.' : 'Done. The weather page uses CumulusMX again.');
    go('./?p=move#mv5');
  }
  go('./?p=move');
}

function mv_page(): string {
  hist_tables_fix();
  $K = push_key(); $I = push_read('push-in.json'); $O = push_read('push-live.json'); $at = (int)($I['at'] ?? 0); $fresh = $at && time() - $at < 600;
  $every = mv_every(); $wfl = ($I['fmt'] ?? '') === 'wfl'; $isLink = STATION_SRC === 'link'; $M = mv_rd();
  $n = fn($v) => number_format((int)$v); $days = fn($v) => $n($v) . ((int)$v === 1 ? ' day' : ' days');
  $msg = $_SESSION['mvmsg'] ?? null; unset($_SESSION['mvmsg']);
  $S = [];

  // 1 readings arrive
  $s1 = $fresh ? 'done' : 'now';
  $S[1] = ['Your station sends to this site', $s1,
    $fresh ? 'Arriving' . ($every ? ' about every ' . mv_secs($every) : '') . ($wfl ? ' from a WiFiLogger' : '') . '. Last one ' . ago_txt($at) . '.' : ($at ? 'Stopped: the last reading came ' . ago_txt($at) . '.' : ($K ? 'Waiting for the first reading.' : 'Not set up yet.')),
    $fresh ? '<p>Readings are arriving. Details, and what each message contained, are on the <a href="./?p=link#plin">Station link page</a>.</p>'
      : '<p>First the station, or the Wi-Fi logger in its console, must send its readings to this site\'s own secret address. CumulusMX keeps running meanwhile, so nothing visitors see changes.</p>'
      . '<p><a class="abtn aprimary" href="./?p=link#plk">' . ($K ? 'Open the sending steps' : 'Make the receiving address') . '</a></p>'
      . '<p class="ahint">The Station link page has the steps for a WiFiLogger, Ecowitt and other stations. Come back here when it says <b>Arriving</b>.</p>'];

  // 2 live check
  $cf = dirname(__DIR__, 2) . '/data/realtimegauges.txt'; $cm = is_file($cf) ? (int)filemtime($cf) : 0; $cmx = $cm ? json_decode((string)@file_get_contents($cf), true) : null;
  if (!$fresh) $S[2] = ['Live readings match CumulusMX', 'wait', 'After step 1.', '<p>When readings arrive, this step compares them with CumulusMX\'s at the same moment.</p>'];
  elseif (!$cm || $cm < time() - 900 || !$O) $S[2] = ['Live readings match CumulusMX', 'skip', $isLink ? 'CumulusMX is off, so there is nothing to compare any more.' : 'Not compared: CumulusMX\'s live file isn\'t up to date.', '<p>CumulusMX\'s live file is ' . ($cm ? 'from ' . h(ago_txt($cm)) : 'missing') . ', so there is nothing to compare at this moment. That is fine if CumulusMX is already switched off.</p>'];
  else {
    $LC = link_cmp($O, $cmx); $pct = $LC['n'] ? $LC['ok'] / $LC['n'] : 0;
    $S[2] = ['Live readings match CumulusMX', $pct >= .85 ? 'done' : 'now', ($LC['bad'] ? $n($LC['ok']) . ' of ' . $n($LC['n']) . ' readings close. Differ: ' . implode(', ', array_slice($LC['bad'], 0, 4)) . (count($LC['bad']) > 4 ? '…' : '') : 'All ' . $n($LC['n']) . ' readings close') . '.',
      '<p>Right now, ' . $n($LC['ok']) . ' of the ' . $n($LC['n']) . ' readings this site works out are close to CumulusMX\'s own' . ($pct >= .85 ? '' : '; this step is done from 85 %') . '.</p>'
      . '<p>Not counted: wind now, the 10-minute gust, the direction now, the 10-minute direction range and solar now. These are single moments, and CumulusMX reads the console every few seconds while your station sends every half minute or minute, so the two catch different gusts and clouds. Wind chill isn\'t counted either while the average wind is close to the speed where wind chill starts. A difference there is expected and doesn\'t mean anything is wrong' . ($LC['xp'] ? ' (right now: ' . h(implode(', ', $LC['xp'])) . ')' : '') . '.</p>'
      . '<p><a href="./?p=link#plcmp">See every reading side by side</a></p>'];
  }

  // 3 history
  $im = hist_rd('hist-import.json'); $hasDb = (bool)db_cfg('stats'); $H = hist_rd('hist-state.json'); $help = hist_tables_help();
  if ($help) $S[3] = ['Bring your history across', 'now', 'The site can\'t write its history yet.', $help];
  elseif (!$hasDb && !empty($im['done'])) $S[3] = ['Bring your history across', 'done', 'Copied ' . hist_local((int)$im['done'], 'j M Y') . ': ' . $n($im['chk']['om'] ?? $im['nm'] ?? 0) . ' readings and ' . $days($im['chk']['od'] ?? $im['nd'] ?? 0) . '.',
    '<p>Your history was copied on ' . h(hist_local((int)$im['done'], 'j M Y')) . '. CumulusMX\'s database is no longer connected (Database page), so it can\'t be counted or copied again; the site\'s own history carries on.</p>'];
  elseif (!$hasDb) $S[3] = ['Bring your history across', 'skip', 'No CumulusMX history database: the history starts with the first reading.', '<p>The Database page has no CumulusMX history database, so there is nothing to copy. The site\'s own history starts with your station\'s first reading here.</p>'];
  elseif (empty($H['first'])) $S[3] = ['Bring your history across', 'wait', 'Waits for the site\'s first own row (within 5 minutes of a reading).', '<p>The copy brings across everything CumulusMX recorded before the site\'s own first row, so that row has to exist first. It is written within 5 minutes of a reading.</p>'];
  elseif (!empty($im['done'])) {
    $ck = $im['chk'] ?? null; if (!$ck) { $ck = hist_counts(); if ($ck) { $im['chk'] = $ck; hist_wr('hist-import.json', $im); } }   // copied before this page existed: count once now
    $same = $ck && $ck['om'] >= $ck['cm'] && $ck['od'] >= $ck['cd'];
    $from = $ck && $ck['from'] ? hist_local(strtotime($ck['from'] . ' 12:00 ' . STATION_TZ), 'j M Y') : '';
    $S[3] = ['Bring your history across', $same ? 'done' : 'now',
      $same ? 'Copied: ' . $n($ck['om']) . ' readings and ' . $days($ck['od']) . ($from ? ', from ' . $from : '') . '.' : 'Copied, but some rows are missing.',
      '<div class="acall ' . ($same ? 'mvok' : 'acall-warn') . '"><span class="acic" aria-hidden="true">' . ($same ? '✓' : '!') . '</span><div>'
      . '<p><b>' . ($same ? 'Your history is here.' : 'Some rows didn\'t come across.') . '</b></p>'
      . ($ck ? '<p>CumulusMX has <b>' . $n($ck['cm']) . '</b> readings and <b>' . $days($ck['cd']) . '</b> before ' . h(substr($ck['before'], 0, 16)) . '. This site now has <b>' . $n($ck['om']) . '</b> and <b>' . $days($ck['od']) . '</b> for the same time' . ($same ? ': the same.' : '.') . '</p>' : '<p>The two databases couldn\'t be counted just now.</p>')
      . ($from ? '<p>The graphs, records and averages will go back to <b>' . h($from) . '</b>, like now.</p>' : '')
      . '<p class="ahint">Copied ' . h(hist_local((int)$im['done'], 'j M Y H:i')) . ', CumulusMX\'s units ' . h($im['u'] ?? '?') . (strpos((string)($im['u'] ?? ''), '°F, mph, in') === 0 ? ' (the same as the site\'s, nothing to convert)' : ', converted to °F, mph, inHg and inches') . '. Counted ' . h($ck ? ago_txt((int)$ck['at']) : '—') . '.'
      . (isset($im['am']) && ($im['am'] < $im['nm'] || $im['ad'] < $im['nd']) ? ' The last copy went through ' . $n($im['nm']) . ' readings and ' . $days($im['nd']) . '; ' . $n($im['am']) . ' readings and ' . $days($im['ad']) . ' of them were new here, the rest were already copied.' : '') . '</p>'
      . '</div></div>'
      . '<form method="post" action="./?p=move#mv3" class="mvacts">' . csrf_field()
      . ($same || !$ck ? '' : '<button class="abtn aprimary" type="submit" name="do" value="copy">Copy what is missing</button>')
      . '<button class="abtn" type="submit" name="do" value="check">Count again</button>'
      . '<span class="ahint">' . ($same ? 'Nothing to copy again. If CumulusMX fills a gap in its history later, press Count again: a button to copy what is missing then appears.'
          : ($ck ? 'Missing here: ' . $n(max(0, $ck['cm'] - $ck['om'])) . ' readings and ' . $days(max(0, $ck['cd'] - $ck['od'])) . '. Copying fills only those; nothing is copied twice.' : 'Press Count again when the databases can be reached.')) . '</span></form>'];
  } elseif (!empty($im['on'])) {
    $tm = (int)($im['tm'] ?? 0); $td = (int)($im['td'] ?? 0); $nm = (int)($im['nm'] ?? 0); $nd = (int)($im['nd'] ?? 0);
    $S[3] = ['Bring your history across', 'now', 'Copying now: ' . $n($nm) . ' of ' . ($tm ? $n($tm) : '?') . ' readings so far.',
      '<div class="mvcopy" data-mvcopy="1" data-csrf="' . h($_SESSION['csrf'] ?? '') . '">'
      . '<p><b>Copying your history from CumulusMX\'s database.</b> You can leave this page: the every-minute task carries on, a part each minute.</p>'
      . '<label class="mvbar" for="mvpm"><span>Readings (every 5 or 10 minutes)</span> <span id="mvpmt">' . $n($nm) . ' of ' . ($tm ? $n($tm) : '?') . '</span></label>'
      . '<progress id="mvpm" max="' . max(1, $tm) . '" value="' . min($nm, max(1, $tm)) . '"></progress>'
      . '<label class="mvbar" for="mvpd"><span>Days</span> <span id="mvpdt">' . $n($nd) . ' of ' . ($td ? $n($td) : '?') . '</span></label>'
      . '<progress id="mvpd" max="' . max(1, $td) . '" value="' . min($nd, max(1, $td)) . '"></progress>'
      . '<p class="ahint" id="mveta">' . (!empty($im['err']) ? h($im['err']) : 'Started ' . h(ago_txt((int)($im['start'] ?? time()))) . '. Working out how long it will take…') . '</p>'
      . '<p class="asr" role="status" id="mvsay"></p>'
      . '<noscript><p><a href="./?p=move#mv3">Reload to see how far it is</a></p></noscript></div>'
      . '<form method="post" action="./?p=move#mv3" class="mvacts" id="mvstop">' . csrf_field() . '<button class="abtn" type="submit" name="do" value="stop">Stop copying</button></form>'];
  } else {
    $ck = hist_counts();
    $S[3] = ['Bring your history across', 'now', 'Not copied yet.',
      '<p>Copy everything CumulusMX has recorded so far into the site\'s own history, so the graphs, records and averages keep all your years when you switch. CumulusMX\'s own database isn\'t changed, and the copy can be repeated.</p>'
      . ($ck ? '<p>To copy: <b>' . $n($ck['cm']) . '</b> readings and <b>' . $days($ck['cd']) . '</b>, everything before ' . h(substr($ck['before'], 0, 16)) . ' (from then on the site writes its own).</p>' : '')
      . '<form method="post" action="./?p=move#mv3" class="mvacts">' . csrf_field() . '<button class="abtn aprimary" type="submit" name="do" value="copy">Copy my history</button><span class="ahint">Usually a few minutes. A progress bar shows how far it is.</span></form>'];
  }

  // 4 full days
  $C = hist_cmp_days(); $ok4 = ($C['days'] >= 3 && !$C['bad']) || !empty($M['acc4']);
  if (!$hasDb) $S[4] = ['Compare whole days', 'skip', 'No CumulusMX history to compare with.', '<p>Without a CumulusMX history there is nothing to compare.</p>'];
  elseif ($S[3][1] !== 'done' && $S[3][1] !== 'skip' && !$C['days']) $S[4] = ['Compare whole days', 'wait', 'After step 3, and the first night.', '<p>' . 'Each night the site saves the finished day. This step puts it next to CumulusMX\'s day.' . '</p>'];
  else $S[4] = ['Compare whole days', $ok4 ? 'done' : 'now',
    $C['days'] ? $days($C['days']) . ' compared' . ($C['bad'] ? ', ' . $n($C['bad']) . ' with a difference' : ', all close') . (!empty($M['acc4']) && ($C['days'] < 3 || $C['bad']) ? '. You said they look right.' : '.') : 'Waiting for the first finished day (just after midnight).',
    '<p>Each night the site saves the finished day: its high and low, rain, strongest gust, wind run, pressure and sunshine. Here it stands next to CumulusMX\'s own day. Three days in a row without a difference are a good sign; a day with rain or strong wind is the best test.</p>'
    . $C['html']
    . (!$ok4 && $C['days'] ? '<form method="post" action="./?p=move#mv4" class="mvacts">' . csrf_field() . '<button class="abtn" type="submit" name="do" value="acc4">These look right to me</button><span class="ahint">Go on to the last step without waiting for three close days.</span></form>' : '')];

  // 5 switch
  $ready = $fresh && in_array($S[3][1], ['done', 'skip'], true);
  $cmOn = $cm && $cm > time() - 900; $slow = $wfl && (!$every || $every > 20);   // what is really left after the switch
  if ($isLink) $S[5] = ['Make the site the main feed', 'done', 'Done' . (!empty($M['sw']) ? ' (' . hist_local((int)$M['sw'], 'j M H:i') . ')' : '') . ': the weather page shows your station\'s own readings.',
    '<p>The weather page shows the readings your station sends and the site\'s own history. ' . ($cmOn || $slow ? 'What is left to do:</p><ol class="asteps">' : 'CumulusMX is off' . ($every ? ' and readings arrive about every ' . h(mv_secs($every)) : '') . ', so nothing is left to do here. The <a href="./">Status page</a> says when readings stop.</p>')
    . ($cmOn ? '<li><b>Stop CumulusMX</b> on the computer that runs it' . ($wfl ? ' (or at least its station connection)' : '') . '. Until then it keeps uploading its files, and the site falls back on them if your station goes quiet for 5 minutes.</li>' : '')
    . ($slow ? '<li><b>Make the logger send faster.</b> While CumulusMX is connected to it, the WiFiLogger only gets a fresh reading once a minute. Once CumulusMX has let go, open the logger\'s <b>Setup → Custom Export Setup</b> and set <b>Interval</b> to <b>5</b> seconds. Right now readings arrive ' . ($every ? 'about every ' . h(mv_secs($every)) : 'at an unknown rate') . '.</li>' : '')
    . ($cmOn || $slow ? '<li>Keep an eye on the <a href="./">Status page</a> for a day: it says when readings stop.</li></ol>' : '')
    . '<form method="post" action="./?p=move#mv5" class="mvacts">' . csrf_field() . '<button class="abtn" type="submit" name="do" value="back" data-confirm="Go back to CumulusMX? The weather page then uses CumulusMX\'s live file and history again (CumulusMX must be running and uploading).">Go back to CumulusMX</button></form>'];
  else $S[5] = ['Make the site the main feed', $ready ? 'now' : 'wait', $ready ? 'Ready when you are.' : 'After steps 1 and 3.',
    '<p>One button: the weather page then shows the readings your station sends, and its graphs, records and totals come from the site\'s own history. Nothing is deleted, and you can come back here and go back to CumulusMX at any time.</p>'
    . ($S[4][1] === 'now' ? '<p class="ahint">Step 4 isn\'t finished: it is safer to compare a few whole days first.</p>' : '')
    . '<form method="post" action="./?p=move#mv5" class="mvacts">' . csrf_field() . '<button class="abtn aprimary" type="submit" name="do" value="switch"' . ($ready ? '' : ' disabled aria-describedby="mv5why"') . '>Make the site the main feed</button>'
    . ($ready ? '' : '<span class="ahint" id="mv5why">Needs readings arriving (step 1) and your history copied (step 3).</span>') . '</form>'
    . '<p class="ahint">Afterwards this step lists what is left in CumulusMX' . ($wfl ? ' and the logger' : '') . '.</p>'];

  // the current step = the first one not done or skipped
  $cur = 0; foreach ($S as $i => $s) if (!in_array($s[1], ['done', 'skip'], true)) { $cur = $i; break; }
  $word = ['done' => 'Done', 'now' => 'To do', 'wait' => 'Waiting', 'skip' => 'Not needed'];
  $bar = '<ol class="mvsteps" aria-label="Steps">';
  foreach ($S as $i => $s) $bar .= '<li class="mv-' . $s[1] . '"' . ($i === $cur ? ' aria-current="step"' : '') . '><a href="#mv' . $i . '"><span class="mvn" aria-hidden="true">' . ($s[1] === 'done' ? '✓' : $i) . '</span><span class="mvl">' . h($s[0]) . '</span><span class="asr">: ' . $word[$s[1]] . '</span></a></li>';
  $bar .= '</ol>';
  $done = count(array_filter($S, fn($s) => in_array($s[1], ['done', 'skip'], true)));
  $o = '<p class="amuted">Move your weather site from CumulusMX to your station itself: the station sends its readings straight here, and the site keeps its own history. Every step can be undone, and nothing changes for visitors until step 5.</p>'
    . '<p class="mvsum">' . ($done === 5 ? '<b>All done.</b>' : '<b>' . $done . ' of 5 steps done.</b>' . ($cur ? ' Next: ' . h($S[$cur][0]) . '.' : '')) . '</p>' . $bar;
  foreach ($S as $i => [$title, $st, $sum, $body]) {
    $m = $msg && $msg[0] === $i ? '<p class="acall ' . ($msg[2] ? 'mvok' : 'acall-warn') . ' mvmsg" role="status"><span class="acic" aria-hidden="true">' . ($msg[2] ? '✓' : '!') . '</span><span>' . h($msg[1]) . '</span></p>' : '';
    $open = $i === $cur || $m !== '' || ($i === 3 && !empty($im['on']) && (empty($im['done']) || time() - (int)$im['done'] < 900));   // a copy that just finished stays open: its result card is the proof
    $o .= '<details class="acard mvstep mv-' . $st . '" id="mv' . $i . '"' . ($open ? ' open' : '') . '><summary><span class="mvn" aria-hidden="true">' . ($st === 'done' ? '✓' : $i) . '</span>'
      . '<span class="mvt"><b>' . h($title) . '</b><span class="mvs" id="mvs' . $i . '">' . h($sum) . '</span></span><span class="ast ast-' . ['done' => 'ok', 'now' => 'warn', 'wait' => 'info', 'skip' => 'info'][$st] . '">' . $word[$st] . '</span></summary>'
      . '<div class="mvbody">' . $m . $body . '</div></details>';
  }
  return $o;
}
