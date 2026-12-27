<?php
// The site's own history in the admin area (2026-12-27; lib/histlog.php). Shared by the Station link page (section "History": tables,
// rows, the day-by-day comparison) and the Move page (admin/lib/movepage.php, which runs the copy of CumulusMX's older history).
//   hist_tables_fix()       tables still missing: look again now (no 10-minute wait after the admin gave the right to make them)
//   hist_tables_help()      the callout with the GRANT line when the tables can't be made, '' when they are there
//   hist_cmp_days()         our finished days next to CumulusMX's: ['days' => compared, 'bad' => days with a figure that differs, 'html' => table]
//   hist_section()          the Station link page's section
require_once dirname(__DIR__, 2) . '/lib/histlog.php';

function hist_tables_fix(): void {
  if (($db = cache_db()) && ($cc = db_cfg('cache')) && array_uintersect(['Monthly', 'Dayfile'], cache_tables($db, $cc)['miss'], 'strcasecmp')) cache_tables($db, $cc, true);
}
function hist_tables_help(): string {
  $c = db_cfg('cache');
  if (!$c) return '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>No cache database is set up.</b></p><p>The site keeps its history in the cache database. Set it up on the <a href="./?p=db">Database page</a>, then come back here.</p></div></div>';
  if (hist_db()) return '';
  $u = preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$c['user']); $err = (string)(hist_rd('hist-state.json')['err'] ?? '');
  return '<div class="acall acall-warn"><span class="acic" aria-hidden="true">!</span><div><p><b>The tables for the history aren\'t there yet.</b></p>'
    . '<p>The site makes them itself when its database account may create tables. Yours may not yet. Give it that right once: in phpMyAdmin, logged in as the database administrator (root), open <b>SQL</b>, paste this line and press <b>Go</b>. Then reload this page.</p>'
    . '<div class="wzcmd"><code id="plgrant">GRANT CREATE ON pws_cache.* TO \'' . h($u) . '\'@\'localhost\';</code><button type="button" class="abtn asmall" data-copy="plgrant">Copy</button></div>'
    . '<p class="ahint">Your database may have another name than pws_cache: use the one on the Database page. Pasting the <code>Monthly</code> and <code>Dayfile</code> parts of <code>tools/cache_setup.sql</code> works too.' . ($err ? ' Last try: ' . h($err) : '') . '</p></div></div>';
}

function hist_section(): string {
  hist_tables_fix(); $I = hist_info(); $im = $I['imp'];
  $o = '<section class="acard" id="plhist"><h2>History</h2>'
    . '<p>While readings arrive, the site also keeps its own history: a row every 5 minutes and a summary of each day, in the same shape as CumulusMX\'s database. '
    . (STATION_SRC === 'link' ? 'The graphs, records and totals on the weather page come from it now.' : 'The weather page still uses CumulusMX\'s history; this one is kept so the two can be compared before you switch.') . '</p>';
  if ($help = hist_tables_help()) return $o . $help . '</section>';
  $n = fn($v) => number_format((int)$v); $days = fn($v) => $n($v) . ((int)$v === 1 ? ' day' : ' days'); $dd = fn($s) => $s ? h(substr((string)$s, 0, 16)) : '—';
  $o .= '<dl class="akv"><dt>Every 5 minutes</dt><dd>' . $n($I['m']['n'] ?? 0) . ' rows' . (!empty($I['m']['n']) ? ', ' . $dd($I['m']['first']) . ' to ' . $dd($I['m']['last']) : '') . '</dd>'
    . '<dt>Days</dt><dd>' . $days($I['d']['n'] ?? 0) . (!empty($I['d']['n']) ? ', ' . $dd($I['d']['first']) . ' to ' . $dd($I['d']['last']) : ' (the first one is written just after midnight)') . '</dd>'
    . '<dt>Written by this site since</dt><dd>' . ($I['own'] ? $dd($I['own']) : 'nothing yet: the first row comes within 5 minutes of a reading') . '</dd>'
    . ($I['q'] ? '<dt>Waiting</dt><dd>' . $n($I['q']) . ' rows couldn\'t be written yet and are tried again with each reading' . ($I['err'] ? ' (' . h($I['err']) . ')' : '') . '</dd>' : '')
    . '<dt>Older history from CumulusMX</dt><dd>' . (!db_cfg('stats') ? 'no CumulusMX database, nothing to copy'
      : (!empty($im['done']) ? 'copied (' . $n($im['nm'] ?? 0) . ' rows, ' . $days($im['nd'] ?? 0) . ')' : (!empty($im['on']) ? 'being copied' : 'not copied yet'))
      . ' · <a href="./?p=move#mv3">Move away from CumulusMX</a>') . '</dd>'
    . '</dl>';
  $C = hist_cmp_days();
  return $o . '<h3>Compared with CumulusMX\'s history</h3>' . $C['html'] . '</section>';
}

// Finished days written by this site (from its first own day), next to CumulusMX's Dayfile; up to 10, newest first
function hist_cmp_days(): array {
  $none = fn($t) => ['days' => 0, 'bad' => 0, 'html' => '<p class="ahint">' . $t . '</p>'];
  $H = hist_rd('hist-state.json'); $first = substr((string)($H['first'] ?? ''), 0, 10); $sc = db_cfg('stats'); $u = hist_units();
  if ($first === '' || !($db = hist_db())) return $none('The first finished day appears here just after midnight.');
  if (!$sc || !$u) return $none('There is no CumulusMX history (or its live file) to compare with.');
  try {
    $s = $db->prepare('SELECT * FROM Dayfile WHERE LogDate >= ? ORDER BY LogDate DESC LIMIT 10'); $s->execute([$first]); $ours = $s->fetchAll(PDO::FETCH_ASSOC);
    if (!$ours) return $none('The first day written entirely by this site is saved just after midnight.');
    $cx = new PDO($sc['dsn'], $sc['user'], $sc['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    $s = $cx->prepare('SELECT * FROM Dayfile WHERE LogDate BETWEEN ? AND ?'); $s->execute([end($ours)['LogDate'], $ours[0]['LogDate']]);
    $theirs = []; foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) $theirs[$r['LogDate']] = hist_conv($r, 'Dayfile', $u);
  } catch (Throwable $e) { return $none('The comparison couldn\'t be made: ' . h(substr($e->getMessage(), 0, 160))); }
  // shown in °C, km/h, hPa, mm, km; tolerance for "Close" in those units
  $F = ['MaxTemp' => ['High', 'C', .3], 'MinTemp' => ['Low', 'C', .3], 'AvgTemp' => ['Average', 'C', .5], 'TotRainFall' => ['Rain', 'mm', .3], 'HighWindGust' => ['Top gust', 'kmh', 2],
    'TotWindRun' => ['Wind run', 'km', 5], 'MaxPress' => ['Pressure high', 'hpa', .4], 'MinPress' => ['Pressure low', 'hpa', .4], 'HoursSun' => ['Sunshine', 'h', .3]];
  $cv = ['C' => fn($v) => ($v - 32) * 5 / 9, 'mm' => fn($v) => $v * 25.4, 'kmh' => fn($v) => $v * 1.609344, 'km' => fn($v) => $v * 1.609344, 'hpa' => fn($v) => $v * 33.8639, 'h' => fn($v) => $v];
  $lab = ['C' => '°C', 'mm' => 'mm', 'kmh' => 'km/h', 'km' => 'km', 'hpa' => 'hPa', 'h' => 'h'];
  $th = ''; foreach ($F as [$l, $k]) $th .= '<th scope="col">' . h($l) . ' <span class="amuted">' . $lab[$k] . '</span></th>';
  $tr = ''; $days = 0; $bad = 0;
  foreach ($ours as $r) {
    $t = $theirs[$r['LogDate']] ?? null; $td = ''; $off = false; if ($t) $days++;
    foreach ($F as $col => [$l, $k, $tol]) {
      $a = isset($r[$col]) && is_numeric($r[$col]) ? $cv[$k]((float)$r[$col]) : null; $b = $t && isset($t[$col]) && is_numeric($t[$col]) ? $cv[$k]((float)$t[$col]) : null;
      $dp = $k === 'h' ? 2 : 1;
      $txt = $a === null ? '—' : number_format($a, $dp); $vs = $b === null ? '' : '<br><span class="amuted">' . number_format($b, $dp) . '</span>';
      $dif = $a !== null && $b !== null && abs($a - $b) > $tol + 1e-9; $off = $off || $dif;
      $td .= '<td>' . $txt . $vs . ($dif ? ' <span class="ast ast-warn">Differs</span>' : '') . '</td>';
    }
    if ($off) $bad++;
    $tr .= '<tr><th scope="row">' . h($r['LogDate']) . ($t ? '' : ' <span class="amuted">(no CumulusMX day)</span>') . '</th>' . $td . '</tr>';
  }
  return ['days' => $days, 'bad' => $bad, 'html' => '<p class="ahint">Each day: this site\'s figure, with CumulusMX\'s under it in grey. "Differs" marks a gap bigger than a reading\'s normal spread.</p>'
    . '<div class="atblwrap"><table class="fctbl plhcmp"><thead><tr><th scope="col">Day</th>' . $th . '</tr></thead><tbody>' . $tr . '</tbody></table></div>'];
}
