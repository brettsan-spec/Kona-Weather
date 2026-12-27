<?php
// The "History" section of the admin Station link page (2026-12-27; lib/histlog.php): are our Monthly / Dayfile tables there, how many
// rows, the one-time copy of CumulusMX's old history (start + progress), and each finished day of OUR Dayfile next to CumulusMX's,
// in °C / km/h / hPa / mm like the live comparison above it. POST do=histcopy | histstop come back here (admin/index.php, p=link).
require_once dirname(__DIR__, 2) . '/lib/histlog.php';

function hist_section(): string {
  // tables still missing: look again now instead of waiting up to 10 minutes for the next try (an admin may just have given the right to make them; 2026-12-27)
  if (($db = cache_db()) && ($cc = db_cfg('cache')) && array_uintersect(['Monthly', 'Dayfile'], cache_tables($db, $cc)['miss'], 'strcasecmp')) cache_tables($db, $cc, true);
  $I = hist_info(); $im = $I['imp']; $c = db_cfg('cache');
  $o = '<section class="acard" id="plhist"><h2>History</h2>'
    . '<p>While readings arrive, the site also keeps its own history: a row every 5 minutes and a summary of each day, in the same shape as CumulusMX\'s database. '
    . (STATION_SRC === 'link' ? 'The graphs, records and totals on the weather page come from it now.' : 'The weather page still uses CumulusMX\'s history; this one is kept so the two can be compared before you switch.') . '</p>';
  if (!$c) return $o . '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>No cache database is set up.</b></p><p>The history is kept in the cache database. Set it up on the <a href="./?p=db">Database page</a>.</p></div></div></section>';
  if (!$I['db']) {
    $u = preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$c['user']);
    return $o . '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>The tables for the history aren\'t there yet.</b></p>'
      . '<p>The site makes them itself when its database account may create tables. Yours may not yet. Give it that right once: in phpMyAdmin, logged in as the database administrator (root), open <b>SQL</b>, paste this line and press <b>Go</b>:</p>'
      . '<div class="wzcmd"><code id="plgrant">GRANT CREATE ON pws_cache.* TO \'' . h($u) . '\'@\'localhost\';</code><button type="button" class="abtn asmall" data-copy="plgrant">Copy</button></div>'
      . '<p class="ahint">The tables then appear within 10 minutes (or paste the <code>Monthly</code> and <code>Dayfile</code> parts of <code>tools/cache_setup.sql</code> instead). Your database may have another name than pws_cache: use the one on the Database page.</p>'
      . ($I['err'] ? '<p class="ahint">Last try: ' . h($I['err']) . '</p>' : '') . '</div></div></section>';
  }
  $n = fn($v) => number_format((int)$v); $days = fn($v) => $n($v) . ((int)$v === 1 ? ' day' : ' days'); $dd = fn($s) => $s ? h(substr((string)$s, 0, 16)) : '—';
  $o .= '<dl class="akv"><dt>Every 5 minutes</dt><dd>' . $n($I['m']['n'] ?? 0) . ' rows' . (!empty($I['m']['n']) ? ', ' . $dd($I['m']['first']) . ' to ' . $dd($I['m']['last']) : '') . '</dd>'
    . '<dt>Days</dt><dd>' . $days($I['d']['n'] ?? 0) . (!empty($I['d']['n']) ? ', ' . $dd($I['d']['first']) . ' to ' . $dd($I['d']['last']) : ' (the first one is written just after midnight)') . '</dd>'
    . '<dt>Written by this site since</dt><dd>' . ($I['own'] ? $dd($I['own']) : 'nothing yet: the first row comes within 5 minutes of a reading') . '</dd>'
    . ($I['q'] ? '<dt>Waiting</dt><dd>' . $n($I['q']) . ' rows couldn\'t be written yet and are tried again with each reading' . ($I['err'] ? ' (' . h($I['err']) . ')' : '') . '</dd>' : '')
    . '</dl>';
  // the copy of the old history
  $o .= '<h3>Your older history from CumulusMX</h3>';
  if (!db_cfg('stats')) $o .= '<p class="ahint">There is no CumulusMX history database on the Database page, so there is nothing to copy.</p>';
  elseif (!empty($im['done'])) $o .= '<p><span class="ast ast-ok">Copied</span> ' . $n($im['nm'] ?? 0) . ' five-minute rows and ' . $days($im['nd'] ?? 0) . ' (CumulusMX\'s units: ' . h($im['u'] ?? '?') . ', converted). Finished ' . h(hist_local((int)$im['done'], 'Y-m-d H:i')) . '.</p>'
    . '<form method="post" action="./?p=link#plhist">' . csrf_field() . '<div class="akfoot"><button class="abtn" type="submit" name="do" value="histcopy">Copy again</button><span class="ahint">Fills only what is missing, for example after CumulusMX filled a gap. Nothing is copied twice.</span></div></form>';
  elseif (!empty($im['on'])) $o .= '<p><span class="ast ast-info">Copying</span> ' . $n($im['nm'] ?? 0) . ' five-minute rows' . (!empty($im['m']) ? ' (up to ' . $dd($im['m']) . ')' : '') . ' and ' . $days($im['nd'] ?? 0) . ' so far. The every-minute task copies a part each minute; reload this page to see it move on.'
    . (!empty($im['err']) ? ' <span class="aterr">' . h($im['err']) . '</span>' : '') . '</p>'
    . '<form method="post" action="./?p=link#plhist">' . csrf_field() . '<div class="akfoot"><button class="abtn" type="submit" name="do" value="histstop">Stop copying</button></div></form>';
  else $o .= '<p>Copy the history CumulusMX has recorded so far (everything before this site\'s own first row) into this site\'s history, so the graphs, records and averages keep all your years when you switch. CumulusMX\'s own database isn\'t changed.</p>'
    . '<form method="post" action="./?p=link#plhist">' . csrf_field() . '<div class="akfoot"><button class="abtn aprimary" type="submit" name="do" value="histcopy">Copy the older history</button><span class="ahint">Runs in the background, a part every minute (about 15,000 rows a minute).</span></div></form>';
  // our days next to CumulusMX's
  $o .= hist_cmp_table();
  return $o . '</section>';
}

// Finished days written by this site (from its first own day), next to CumulusMX's Dayfile; up to 10, newest first
function hist_cmp_table(): string {
  $H = hist_rd('hist-state.json'); $first = substr((string)($H['first'] ?? ''), 0, 10); $sc = db_cfg('stats'); $u = hist_units();
  if ($first === '' || !$sc || !$u || !($db = hist_db())) return '';
  try {
    $s = $db->prepare('SELECT * FROM Dayfile WHERE LogDate >= ? ORDER BY LogDate DESC LIMIT 10'); $s->execute([$first]); $ours = $s->fetchAll(PDO::FETCH_ASSOC);
    if (!$ours) return '<h3>Compared with CumulusMX\'s history</h3><p class="ahint">The first finished day appears here after midnight.</p>';
    $cx = new PDO($sc['dsn'], $sc['user'], $sc['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    $s = $cx->prepare('SELECT * FROM Dayfile WHERE LogDate BETWEEN ? AND ?'); $s->execute([end($ours)['LogDate'], $ours[0]['LogDate']]);
    $theirs = []; foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) $theirs[$r['LogDate']] = hist_conv($r, 'Dayfile', $u);
  } catch (Throwable $e) { return '<p class="ahint">The comparison couldn\'t be made: ' . h(substr($e->getMessage(), 0, 160)) . '</p>'; }
  // shown in °C, km/h, hPa, mm, km; tolerance for "Close" in those units
  $F = ['MaxTemp' => ['High', 'C', .3], 'MinTemp' => ['Low', 'C', .3], 'AvgTemp' => ['Average', 'C', .5], 'TotRainFall' => ['Rain', 'mm', .3], 'HighWindGust' => ['Top gust', 'kmh', 2],
    'TotWindRun' => ['Wind run', 'km', 5], 'MaxPress' => ['Pressure high', 'hpa', .4], 'MinPress' => ['Pressure low', 'hpa', .4], 'HoursSun' => ['Sunshine', 'h', .3]];
  $cv = ['C' => fn($v) => ($v - 32) * 5 / 9, 'mm' => fn($v) => $v * 25.4, 'kmh' => fn($v) => $v * 1.609344, 'km' => fn($v) => $v * 1.609344, 'hpa' => fn($v) => $v * 33.8639, 'h' => fn($v) => $v];
  $lab = ['C' => '°C', 'mm' => 'mm', 'kmh' => 'km/h', 'km' => 'km', 'hpa' => 'hPa', 'h' => 'h'];
  $th = ''; foreach ($F as [$l, $k]) $th .= '<th scope="col">' . h($l) . ' <span class="amuted">' . $lab[$k] . '</span></th>';
  $tr = '';
  foreach ($ours as $r) {
    $t = $theirs[$r['LogDate']] ?? null; $td = '';
    foreach ($F as $col => [$l, $k, $tol]) {
      $a = isset($r[$col]) && is_numeric($r[$col]) ? $cv[$k]((float)$r[$col]) : null; $b = $t && isset($t[$col]) && is_numeric($t[$col]) ? $cv[$k]((float)$t[$col]) : null;
      $dp = in_array($k, ['hpa', 'kmh', 'km'], true) ? 1 : ($k === 'h' ? 2 : 1);
      $txt = $a === null ? '—' : number_format($a, $dp); $vs = $b === null ? '' : '<br><span class="amuted">' . number_format($b, $dp) . '</span>';
      $mark = $a !== null && $b !== null ? (abs($a - $b) <= $tol + 1e-9 ? '' : ' <span class="ast ast-warn">Differs</span>') : '';
      $td .= '<td>' . $txt . $vs . $mark . '</td>';
    }
    $tr .= '<tr><th scope="row">' . h($r['LogDate']) . '</th>' . $td . '</tr>';
  }
  return '<h3>Compared with CumulusMX\'s history</h3><p class="ahint">Each day: this site\'s figure, with CumulusMX\'s under it in grey. "Differs" marks a gap bigger than a reading\'s normal spread.</p>'
    . '<div class="atblwrap"><table class="fctbl plhcmp"><thead><tr><th scope="col">Day</th>' . $th . '</tr></thead><tbody>' . $tr . '</tbody></table></div>';
}
