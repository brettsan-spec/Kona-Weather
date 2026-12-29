<?php
/* =============================================================================
   admin/lib/dbbackup.php — the Backup page's part about the databases (owner's requests 2026-12-29). Web-blocked by admin/lib/.htaccess.
   The work is in lib/dbcopy.php (writer, weekly copies, reminder); here: the downloads, the settings and the cards.
     ?p=backup&db=own|cumulus   made now: a temporary file first, sent only when complete, so a fault gives a message, never half a backup
     ?p=backup&copy=<file>      one of the weekly copies in admin_data/db-backups/
     POST do=dbset              weekly copy on/off, reminder on/off + days
   A download counts as done when the server has handed over the whole file (the browser may still fail to save it: that can't be seen here).
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/dbcopy.php';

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
  if ($on && (!ctype_digit($n) || (int)$n < 1 || (int)$n > 365)) { $_SESSION['dbmsg'] = ['Type a number of days from 1 to 365. Nothing was changed.', false]; go('./?p=backup#bkset'); }
  $J['auto'] = !empty($_POST['auto']); $J['remind'] = $on ? (int)$n : 0; if (!isset($J['since'])) $J['since'] = time();
  if (!ad_write('dbbackup.json', $J)) $_SESSION['dbmsg'] = ['Could not save: is admin_data/ writable?', false];
  else { $s = dbk_set(); if ($s !== $was) admin_log('Backup: weekly copy ' . ($s['auto'] ? 'on' : 'off') . ', reminder ' . ($s['remind'] ? 'after ' . $s['remind'] . ' days' : 'off'));
    $_SESSION['dbmsg'] = ['Saved. ' . ($s['auto'] ? 'The site keeps a copy every week' : 'No weekly copies') . ', and ' . ($s['remind'] ? 'you are reminded ' . $s['remind'] . ($s['remind'] === 1 ? ' day' : ' days') . ' after the last download.' : 'you are not reminded.'), true]; }
  go('./?p=backup#bkset');
}
// The reminder as a callout (Status page: with a button; Backup page: the button is just below)
function dbk_notice(bool $btn): string {
  $D = dbk_due(); if (!$D) return '';
  return '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><b>Backup has not been done</b><p>' . h(dbk_due_txt($D)) . ' If the server failed now, everything recorded since would be lost.</p>'
    . ($btn ? '<p><a class="abtn aprimary" href="./?p=backup#bkdb">Open the Backup page</a></p>' : '') . '<p class="ahint">The reminder is set to ' . $D['after'] . ($D['after'] === 1 ? ' day' : ' days') . '. <a href="./?p=backup#bkset">Change the reminder</a></p></div></div>';
}
// The card on the Backup page
function dbk_card(): string {
  $J = ad_read('dbbackup.json') ?? []; $n = fn($v) => number_format((int)$v); $own = dbk_info('own'); $cx = STATION_LIVE ? dbk_info('cumulus') : null;
  $last = fn($w) => !empty($J[$w]['at']) ? 'Last downloaded ' . ago_txt((int)$J[$w]['at']) . ' (' . number_format(max(.1, $J[$w]['size'] / 1048576), 1) . ' MB' . ($J[$w]['rows'] ? ', ' . $n($J[$w]['rows']) . ' rows' : '') . ').' . (isset($J[$w]['of']) && $J[$w]['at'] - $J[$w]['of'] > 86400 ? ' The newest data in it is from ' . dbk_day($J[$w]['of'], 'j M Y') . '.' : '') : 'Not downloaded yet.';
  $list = fn(array $I) => '<ul class="asteps">' . implode('', array_map(fn($r) => '<li>' . $n($r[1]) . ' ' . h($r[0]) . '</li>', array_filter($I, fn($r) => $r[1] > 0))) . '</ul>';
  $o = '<section class="acard" id="bkdb"><h2>Save your weather history</h2>' . dbk_notice(false);
  if ($own === null) $o .= '<p>' . (db_cfg('cache') ? 'The site\'s database can\'t be reached just now, so it can\'t be saved. See the <a href="./?p=db">Database page</a>.' : 'No database is set up, so there is no history here to save. See the <a href="./?p=db">Database page</a>.') . '</p>';
  elseif (!array_filter($own, fn($r) => $r[1] > 0)) $o .= '<p>There is nothing in the site\'s database to save yet.</p>';
  else $o .= '<p>What this site has recorded itself. These can\'t be downloaded again from anywhere, so keep a copy on another computer.</p>' . $list($own)
    . '<div class="akfoot"><a class="abtn aprimary" href="./?p=backup&amp;db=own" download>Download the weather history</a></div><p class="ahint">' . h($last('own')) . ' Making the file can take a minute. Saved copies of forecasts and the visitor limits are left out: the site makes them again.</p>';
  if ($cx) $o .= '<h3>CumulusMX\'s database</h3><p>' . (STATION_SRC === 'link' ? 'Its older history was copied into this site\'s own, but CumulusMX\'s tables hold a few more columns. One copy is enough: it doesn\'t change any more once CumulusMX is stopped.' : 'The graphs, records and totals on the weather page come from it.') . '</p>' . $list($cx)
    . '<div class="akfoot"><a class="abtn" href="./?p=backup&amp;db=cumulus" download>Download CumulusMX\'s database</a></div><p class="ahint">' . h($last('cumulus')) . '</p>';
  if ($own || $cx) $o .= '<details class="adet amethod"><summary>How to put a history file back</summary><ol class="asteps"><li>Open <b>phpMyAdmin</b> and log in as the database administrator.</li><li>Click the database on the left: the one named on the <a href="./?p=db">Database page</a> (usually <code>pws_cache</code> for the weather history). On a new server, make it first.</li>'
    . '<li>Open <b>Import</b>, choose the file as it is (ending in <code>.sql.gz</code>) and press <b>Go</b>.</li></ol><p class="ahint">Rows that are already there are kept and only missing ones are added, so nothing is lost if you do it twice. The file holds no passwords.</p></details>';
  return $o . '</section>' . dbk_set_card();
}
// Weekly copies and the reminder
function dbk_set_card(): string {
  if (!db_cfg('cache') && !db_cfg('stats')) return '';
  $S = dbk_set(); $A = dbk_rd('dbbackup-auto.json'); $C = dbk_copies(); $m = $_SESSION['dbmsg'] ?? null; unset($_SESSION['dbmsg']);
  $two = count(array_unique(array_column($C, 1))) > 1;
  $o = '<section class="acard" id="bkset"><h2>Weekly copy and reminder</h2>'
    . ($m ? '<p class="acall ' . ($m[1] ? 'mvok' : 'acall-warn') . ' mvmsg" role="status"><span class="acic" aria-hidden="true">' . ($m[1] ? '✓' : '!') . '</span><span>' . h($m[0]) . '</span></p>' : '')
    . '<form method="post" action="./?p=backup#bkset" class="akform bkform">' . csrf_field()
    . '<label class="xwchk"><input type="checkbox" name="auto" value="1"' . ($S['auto'] ? ' checked' : '') . '> <span><b>Keep a copy every week</b><br><span class="ahint">Made by the scheduled task at night, on this server; the newest ' . DBK_KEEP . ' are kept. It helps after a mistake or a database fault, not when the server itself is lost.</span></span></label>'
    . '<label class="xwchk"><input type="checkbox" name="remind" value="1"' . ($S['remind'] ? ' checked' : '') . '> <span><b>Remind me to download</b><br><span class="ahint">"Backup has not been done" then shows on the Status page, and goes to Discord channels that get site problems.</span></span></label>'
    . '<label class="xwcap">Days after the last download <input type="number" name="days" min="1" max="365" inputmode="numeric" value="' . ($S['remind'] ?: DBK_REMIND) . '"></label>'
    . '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="dbset">Save</button></div></form>';
  if ($S['auto'] || $C) {
    $o .= '<h3>Weekly copies on this server</h3>' . (($A['err'] ?? '') !== '' ? '<p class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><span>The last try ' . h(ago_txt((int)$A['try'])) . ' failed: ' . h($A['err']) . '. It is tried again after 6 hours.</span></p>' : '');
    $o .= $C ? '<ul class="asteps">' . implode('', array_map(fn($c) => '<li><a href="./?p=backup&amp;copy=' . h(rawurlencode($c[0])) . '" download>' . h(dbk_day($c[3], 'j M Y, H:i')) . '</a>' . ($two ? ', ' . ($c[1] === 'own' ? 'this site\'s history' : 'CumulusMX\'s database') : '') . ' <span class="amuted">(' . number_format(max(.1, $c[2] / 1048576), 1) . ' MB)</span></li>', $C)) . '</ul><p class="ahint">They are in <code>admin_data/db-backups/</code>. Downloading one counts as a download too.</p>'
      : '<p class="ahint">None yet. The first one is made the next time the <a href="./?p=task">scheduled task</a> runs.</p>';
  }
  return $o . '</section>';
}
