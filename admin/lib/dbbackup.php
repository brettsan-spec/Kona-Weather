<?php
/* =============================================================================
   admin/lib/dbbackup.php — the Backup page's part about the databases (owner's requests 2026-12-29). Web-blocked by admin/lib/.htaccess.
   The work is in lib/dbcopy.php (writer, weekly copies, reminder); here: the downloads, the settings and the cards.
     ?p=backup&db=own|cumulus   made now: a temporary file first, sent only when complete, so a fault gives a message, never half a backup
     ?p=backup&copy=<file>      one of the weekly copies in admin_data/db-backups/
     POST do=dbset              weekly copy on/off, reminder on/off + days
     bk_say / bk_msg            the answer to a button, shown inside the card (or row) it belongs to, not at the top of the long page
   The page has two halves, never mixed (owner, 2026-12-29: "jumbled together"): the weather history (database) and the settings (one small file).
   bk_top() names both, says how safe each is and jumps to it; a third part, Cloud copies (cloudpage.php), serves both; every card title says which of the two it is about.
   A download counts as done when the server has handed over the whole file (the browser may still fail to save it: that can't be seen here).
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/dbcopy.php'; require_once dirname(__DIR__, 2) . '/lib/cloud.php';

function bk_say(string $at, string $t, bool $ok): never { $_SESSION['bkmsg'] = [$at, $t, $ok]; go('./?p=backup#' . $at); }
function bk_msg(string $at): string {
  $m = $_SESSION['bkmsg'] ?? null; if (!$m || $m[0] !== $at) return ''; unset($_SESSION['bkmsg']);
  return '<p class="acall ' . ($m[2] ? 'mvok' : 'acall-warn') . ' mvmsg" role="status"><span class="acic" aria-hidden="true">' . ($m[2] ? '✓' : '!') . '</span><span>' . h($m[1]) . '</span></p>';
}

// Send a finished file and note the download. $of = when the data in it is from
function dbk_out(string $w, string $f, string $name, int $rows, int $of, bool $tmp): never {
  clearstatcache(true, $f); $z = (int)filesize($f); @set_time_limit(600); ignore_user_abort(true); session_write_close();
  while (ob_get_level()) ob_end_clean();
  if (function_exists('apache_setenv')) @apache_setenv('no-gzip', '1'); @ini_set('zlib.output_compression', '0');   // it is compressed already
  header('Content-Type: application/gzip'); header('Cache-Control: no-store'); header('Content-Length: ' . $z); header('Content-Disposition: attachment; filename="' . $name . '"');
  $h = fopen($f, 'rb'); $sent = 0; while ($h && !feof($h) && !connection_aborted()) { $b = fread($h, 262144); if ($b === false) break; echo $b; flush(); $sent += strlen($b); } if ($h) fclose($h); if ($tmp) @unlink($f);
  if ($sent === $z && !connection_aborted()) {                         // cancelled half-way = not downloaded
    $J = ad_read('dbbackup.json') ?? []; $J[$w] = ['at' => time(), 'of' => max($of, (int)($J[$w]['of'] ?? $J[$w]['at'] ?? 0)), 'rows' => $rows, 'size' => $z]; ad_write('dbbackup.json', $J);
    admin_log('Backup: downloaded the ' . ($w === 'own' ? 'weather history and logs' : 'CumulusMX database') . ($tmp ? ' (' . number_format($rows) . ' rows)' : ' (' . $name . ')'));
  }
  exit;
}
// Makes and sends a set, or returns why not
function dbk_send(string $w): string {
  @set_time_limit(600); $f = tempnam(sys_get_temp_dir(), 'pwsdb'); if (!$f) return 'The server has no place for a temporary file.';
  $t = time(); try { $n = dbk_write($w, $f); } catch (Throwable $e) { @unlink($f); return 'The backup could not be made: ' . substr($e->getMessage(), 0, 200); }
  dbk_out($w, $f, DBK_FILE[$w] . '-' . dbk_day($t) . '.sql.gz', $n, $t, true);
}
function dbk_send_copy(string $name): string {
  foreach (dbk_copies() as $c) if ($c[0] === $name) { if (is_readable(dbk_dir() . "/db-backups/$name")) dbk_out($c[1], dbk_dir() . "/db-backups/$name", $name, 0, $c[3], false); return 'The web server can\'t read this copy.'; }
  return 'This copy isn\'t there any more.';
}
function dbk_post(): void {                                              // do=dbset
  $J = ad_read('dbbackup.json') ?? []; $was = dbk_set(); $n = trim((string)($_POST['days'] ?? '')); $on = !empty($_POST['remind']);
  if ($on && (!ctype_digit($n) || (int)$n < 1 || (int)$n > 365)) bk_say('bkset', 'Type a number of days from 1 to 365. Nothing was changed.', false);
  $J['auto'] = !empty($_POST['auto']); $J['remind'] = $on ? (int)$n : 0; if (!isset($J['since'])) $J['since'] = time();
  if (!ad_write('dbbackup.json', $J)) bk_say('bkset', 'Could not save: is admin_data/ writable?', false);
  $s = dbk_set(); if ($s !== $was) admin_log('Backup: weekly copy ' . ($s['auto'] ? 'on' : 'off') . ', reminder ' . ($s['remind'] ? 'after ' . $s['remind'] . ' days' : 'off'));
  bk_say('bkset', 'Saved. ' . ($s['auto'] ? 'The site keeps a copy every week' : 'No weekly copies') . ', and ' . ($s['remind'] ? 'you are reminded when the newest copy outside this server is ' . $s['remind'] . ($s['remind'] === 1 ? ' day' : ' days') . ' old.' : 'you are not reminded.'), true);
}
// The reminder as a callout (Status page: with a button; Backup page: the button is just below)
function dbk_notice(bool $btn): string {
  $D = dbk_due(); if (!$D) return '';
  return '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><b>Backup has not been done</b><p>' . h(dbk_due_txt($D)) . ' If the server failed now, everything recorded since would be lost.</p>'
    . ($btn ? '<p><a class="abtn aprimary" href="./?p=backup#bkdb">Open the Backup page</a></p>' : '') . '<p class="ahint">The reminder is set to ' . $D['after'] . ($D['after'] === 1 ? ' day' : ' days') . '. <a href="./?p=backup#bkset">Change the reminder</a></p></div></div>';
}
// ---- the page ----
function bk_set_hash(): string { static $h = null; if ($h === null) try { $h = cloud_settings()[1]; } catch (Throwable $e) { $h = '-'; } return $h; }   // the settings as they are now
function bk_top(): string {
  $J = ad_read('dbbackup.json') ?? []; $of = dbk_of(dbk_main()); $D = dbk_due(); $has = db_cfg('cache') || db_cfg('stats'); $C = cloud_on();
  // the settings: is any copy outside this server the same as now? [time, checksum, words] of the last download and of the newest one at each service
  $P = !empty($J['settings']['at']) ? [[(int)$J['settings']['at'], (string)($J['settings']['h'] ?? ''), 'downloaded']] : [];
  foreach ($C as $s) { $S = cloud_state($s); if (!empty($S['of']['settings'])) $P[] = [(int)$S['of']['settings'], $S['sh'], 'sent to ' . CLOUD[$s]]; }
  rsort($P); $h = bk_set_hash(); $same = array_values(array_filter($P, fn($x) => $x[1] === $h)); $q = $same[0] ?? $P[0] ?? null;
  [$sb, $sbt, $sst] = !$q ? ['info', 'Not saved yet', 'Worth saving after bigger changes'] : ($same ? ['ok', 'Saved', 'Unchanged since the copy ' . $q[2] . ' ' . h(ago_txt($q[0]))] : ['info', $q[1] === '' ? 'Saved' : 'Changed since', 'Last copy ' . $q[2] . ' ' . h(ago_txt($q[0]))]);
  $tile = fn($to, $t, $what, $b, $bt, $st) => '<a class="bktile" href="#' . $to . '"><b class="bktt">' . $t . '</b><span class="bkwh">' . $what . '</span><span class="bkst"><span class="ast ast-' . $b . '">' . $bt . '</span> ' . $st . '</span></a>';
  return '<p class="amuted">This page saves two separate things. Saving or restoring one never touches the other.</p><div class="bktop">'
    . $tile('bkh', 'Weather history', 'Every reading, record and lightning strike: the database. It can\'t be got back from anywhere else.', !$has ? 'info' : ($D ? 'warn' : ($of ? 'ok' : 'info')), !$has ? 'No database' : ($D ? 'Save it now' : ($of ? 'Saved' : 'Not saved yet')), $of ? 'Newest copy outside this server: ' . h(ago_txt($of)) : ($has ? 'No copy outside this server yet' : 'Nothing to save'))
    . $tile('bks', 'Settings', 'What you set in this admin area: layout, look, languages, station, Discord. One small file.', $sb, $sbt, $sst) . '</div>'
    . '<p class="ahint">' . ($C ? ($has ? 'Both also go' : 'The settings also go') . ' to your ' . implode(' and ', array_map(fn($s) => CLOUD[$s], $C)) . ': <a href="#bkc">Cloud copies</a>.' : ($has ? 'Both' : 'The settings') . ' can also go to your own Dropbox or Google Drive: <a href="#bkc">Cloud copies</a>.') . '</p>';
}
// First half: the weather history
function dbk_cards(): string {
  $J = ad_read('dbbackup.json') ?? []; $n = fn($v) => number_format((int)$v); $own = dbk_info('own'); $cx = STATION_LIVE ? dbk_info('cumulus') : null; $has = $own && array_filter($own, fn($r) => $r[1] > 0);
  $last = fn($w) => !empty($J[$w]['at']) ? 'Last downloaded ' . ago_txt((int)$J[$w]['at']) . ' (' . number_format(max(.1, $J[$w]['size'] / 1048576), 1) . ' MB' . ($J[$w]['rows'] ? ', ' . $n($J[$w]['rows']) . ' rows' : '') . ').' . (isset($J[$w]['of']) && $J[$w]['at'] - $J[$w]['of'] > 86400 ? ' The newest data in it is from ' . dbk_day($J[$w]['of'], 'j M Y') . '.' : '') : 'Not downloaded yet.';
  $list = fn(array $I) => implode(', ', array_map(fn($r) => $n($r[1]) . ' ' . h($r[0]), array_filter($I, fn($r) => $r[1] > 0)));
  $o = '<h2 class="bkh" id="bkh">Weather history</h2>' . dbk_notice(false) . '<section class="acard" id="bkdb"><h3>Download the weather history</h3>' . bk_msg('bkdb');
  if ($own === null) $o .= '<p>' . (db_cfg('cache') ? 'The site\'s database can\'t be reached just now, so it can\'t be saved. See the <a href="./?p=db">Database page</a>.' : 'No database is set up, so there is no history here to save. See the <a href="./?p=db">Database page</a>.') . '</p>';
  elseif (!$has) $o .= '<p>There is nothing in the site\'s database to save yet.</p>';
  else $o .= '<p>One file with everything this site has recorded, to keep on another computer.</p><div class="akfoot bkgo"><a class="abtn aprimary" href="./?p=backup&amp;db=own" download>Download the weather history</a></div><p class="ahint">' . h($last('own')) . ' Making the file can take a minute.</p>'
    . '<p class="ahint">In it: ' . $list($own) . '.</p>';
  if ($cx) { $c = '<p>' . (STATION_SRC === 'link' ? 'Its older history was copied into this site\'s own, but CumulusMX\'s tables hold a few more columns. One copy is enough: it doesn\'t change any more once CumulusMX is stopped.' : 'The graphs, records and totals on the weather page come from it.') . '</p><p class="ahint">In it: ' . $list($cx) . '. ' . h($last('cumulus')) . '</p>'
      . '<p><a class="abtn" href="./?p=backup&amp;db=cumulus" download>Download CumulusMX\'s database</a></p>';
    $o .= STATION_SRC === 'link' ? '<details class="adet amethod"><summary>CumulusMX\'s old database</summary>' . $c . '</details>' : '<h4>CumulusMX\'s database</h4>' . $c; }
  $o .= '</section>'; if (!db_cfg('cache') && !db_cfg('stats')) return $o;
  $db = STATION_LIVE && STATION_SRC !== 'link' ? 'the one named on the <a href="./?p=db">Database page</a>: CumulusMX\'s own for its file, the cache database (usually <code>pws_cache</code>) for the weather history file' : 'the one named on the <a href="./?p=db">Database page</a>, usually <code>pws_cache</code>';
  return $o . dbk_set_card() . '<section class="acard" id="bkhr"><h3>Restore the weather history</h3><p>For a new server, or after data was lost. This is done in <b>phpMyAdmin</b>, not on this page.</p>'
    . '<details class="adet amethod"><summary>Show the steps</summary><ol class="asteps"><li>Open <b>phpMyAdmin</b> and log in as the database administrator.</li><li>Click the database on the left: ' . $db . '. On a new server, make it first.</li>'
    . '<li>Open <b>Import</b>, choose the file as it is (ending in <code>.sql.gz</code>) and press <b>Go</b>.</li></ol><p>Rows that are already there are kept and only missing ones are added, so nothing is lost if you do it twice. Your settings don\'t change.</p></details></section>';
}
// Weekly copies and the reminder
function dbk_set_card(): string {
  $S = dbk_set(); $A = dbk_rd('dbbackup-auto.json'); $C = dbk_copies(); $two = count(array_unique(array_column($C, 1))) > 1;
  $o = '<section class="acard" id="bkset"><h3>Weekly copy and reminder</h3>' . bk_msg('bkset') . '<form method="post" action="./?p=backup#bkset" class="akform bkform">' . csrf_field()
    . '<label class="xwchk"><input type="checkbox" name="auto" value="1"' . ($S['auto'] ? ' checked' : '') . '> <span><b>Make a copy of the weather history every week</b><br><span class="ahint">At night, on this server; the newest ' . DBK_KEEP . ' are kept. On its own it helps after a mistake or a database fault, not when the server is lost.</span></span></label>'
    . '<label class="xwchk"><input type="checkbox" name="remind" value="1"' . ($S['remind'] ? ' checked' : '') . '> <span><b>Remind me when no copy has left this server</b><br><span class="ahint">"Backup has not been done" then shows on the Status page, and goes to Discord channels that get site problems.</span></span></label>'
    . '<label class="xwcap">Days after the last download or cloud copy <input type="number" name="days" min="1" max="365" inputmode="numeric" value="' . ($S['remind'] ?: DBK_REMIND) . '"></label>'
    . '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="dbset">Save</button></div></form>';
  if (($A['err'] ?? '') !== '' && $S['auto']) $o .= '<p class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><span>The last weekly copy ' . h(ago_txt((int)$A['try'])) . ' failed: ' . h($A['err']) . '. It is tried again after 6 hours.</span></p>';
  if ($C) $o .= '<details class="adet amethod"><summary>Copies on this server (' . count($C) . ', newest ' . h(dbk_day($C[0][3], 'j M')) . ')</summary><ul class="asteps">' . implode('', array_map(fn($c) => '<li><a href="./?p=backup&amp;copy=' . h(rawurlencode($c[0])) . '" download>' . h(dbk_day($c[3], 'j M Y, H:i')) . '</a>' . ($two ? ', ' . ($c[1] === 'own' ? 'this site\'s history' : 'CumulusMX\'s database') : '') . ' <span class="amuted">(' . number_format(max(.1, $c[2] / 1048576), 1) . ' MB)</span></li>', $C)) . '</ul><p>They are in <code>admin_data/db-backups/</code>. Downloading one counts as a download too.</p></details>';
  elseif ($S['auto']) $o .= '<p class="ahint">No copy yet. The first one is made the next time the <a href="./?p=task">scheduled task</a> runs.</p>';
  return $o . '</section>';
}
