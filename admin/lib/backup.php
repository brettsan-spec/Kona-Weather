<?php
/* =============================================================================
   admin/lib/backup.php — settings backup and restore (2026-12-24, release 1.4.0). Web-blocked by admin/lib/.htaccess.
   One JSON file the owner downloads (?p=backup&dl=1) and can upload again, here or on a new server. It holds the SETTINGS made in the
   admin area, never secrets: no password, authenticator key, API keys, database logins, Discord webhook links or /weather secret, no
   timer address, no logs, visitor counts, feedback or forecast-check data.
     {kind: 'pws-settings', v: 1, made: ISO time, from: station name, version: installed release or '',
      parts: {site: {cards, radar, look, lang, notice, seo, fc}, station: {…} (only when saved in the admin area),
              wording: {code: {key: text}} (own wording per language), discord: {hooks: {id: {…}}, app: {on, places, lang, id}}}}
   Restoring is chosen per part (BK_PARTS); every value goes through the same checks as when it is typed in the admin area
   (site_clean, station_check, lang_check, dc_hooks_full), and the current files are copied to admin_data/backups/ first (site_backup).
   Discord channels: the file has their settings but not their links. A channel whose link is saved here gets its settings back; one
   that isn't (a new server) comes back marked "Link no longer works", so its settings wait for "Replace the link". Channels here that the
   file doesn't have are left alone. /weather: its settings only when the same Discord app is set up here.
   ============================================================================= */
require_once __DIR__ . '/site.php'; require_once __DIR__ . '/stationform.php';
require_once dirname(__DIR__, 2) . '/lib/home.php'; require_once dirname(__DIR__, 2) . '/lib/discord.php'; require_once dirname(__DIR__, 2) . '/lib/dcapp.php';
const BK_KIND = 'pws-settings';
const BK_MAX = 4194304;                                              // bytes an uploaded file may have (own wording in ten languages fits many times)
// The parts offered when restoring: id => [name, what it covers]
const BK_PARTS = ['layout' => ['Layout', 'which cards show, their order, the extras and the names on the radar map'], 'look' => ['Look', 'theme for new visitors, accent colour and font'],
  'lang' => ['Languages', 'which languages are offered, the default, and your own wording'], 'notice' => ['Notice', 'the note under the page header'],
  'seo' => ['Search', 'listing in search engines and the public address'], 'fc' => ['Forecast source', 'which forecast your page shows'],
  'xw' => ['Xweather limits', 'whether the site may go past your Xweather plan, and your own daily ceiling'],
  'station' => ['Station', 'name, place, time zone, weather source and the JMA settings'], 'discord' => ['Discord', 'each channel\'s settings and the /weather settings (not the links)']];

function bk_wording(): array { $o = []; foreach (array_keys(LANG_ALL) as $l) { $t = lang_custom_read(ad_path('lang-' . $l . '.json')); if ($t) $o[$l] = $t; } return $o; }
function bk_hooks(): array { return array_map(fn($h) => array_diff_key($h, ['added' => 1]), dc_hooks()); }
// What would be saved now (also what a restored file is compared with)
function bk_now(): array {
  $s = site_read(); $a = dc_app();
  return ['site' => array_intersect_key($s, array_flip(['cards', 'radar', 'look', 'lang', 'notice', 'seo', 'fc', 'xw'])), 'station' => station_saved(), 'wording' => bk_wording(),
    'discord' => ['hooks' => bk_hooks(), 'app' => $a['id'] !== '' ? ['id' => $a['id'], 'on' => $a['on'], 'places' => $a['places'], 'lang' => $a['lang']] : null]];
}
function bk_file(): string {
  $v = ''; try { require_once dirname(__DIR__, 2) . '/lib/release.php'; $v = (string)(rel_installed()['v'] ?? ''); } catch (Throwable $e) {}
  return json_encode(['kind' => BK_KIND, 'v' => 1, 'made' => date('c'), 'from' => STATION_NAME, 'version' => $v, 'parts' => bk_now()], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

// An uploaded file → [parts cleaned like the admin area would, made, from] or a reason it can't be used
function bk_parse(string $raw): array {
  if (strlen($raw) > BK_MAX) return [null, 'The file is too large to be a settings file from this site.'];
  $j = json_decode($raw, true);
  if (!is_array($j) || ($j['kind'] ?? '') !== BK_KIND || !is_array($j['parts'] ?? null)) return [null, 'This is not a settings file from this site\'s admin area (Backup page).'];
  if ((int)($j['v'] ?? 0) > 1) return [null, 'This settings file was made by a newer version of the site. Update this site first (Updates page).'];
  $P = $j['parts']; $o = [];
  if (is_array($P['site'] ?? null)) { $o['site'] = array_intersect_key(site_clean(array_intersect_key($P['site'], array_flip(['cards', 'radar', 'look', 'lang', 'notice', 'seo', 'fc', 'xw']))), array_flip(['cards', 'radar', 'look', 'lang', 'notice', 'seo', 'fc', 'xw']));
    if (!isset($P['site']['xw'])) unset($o['site']['xw']); }   // files made before 1.4.0 have no Xweather limits: "Not in the file", not the defaults
  if (is_array($P['station'] ?? null)) { [$st, $bad] = station_check($P['station']); $o['station'] = $bad ? false : $st; }   // false = in the file but not valid
  $o['wording'] = [];
  foreach ((array)($P['wording'] ?? []) as $l => $t) if (lang_code_ok($l) && is_array($t)) {
    $ok = []; foreach ($t as $k => $v) if (is_string($k) && is_string($v) && $k !== '' && strlen($k) <= 4000 && lang_check($k, $v) === '') $ok[$k] = $v;
    if ($ok) $o['wording'][$l] = array_slice($ok, 0, LANG_MAX_KEYS, true);
  }
  if (is_array($P['discord'] ?? null)) {
    $h = array_slice(dc_hooks_full((array)($P['discord']['hooks'] ?? [])), 0, DC_MAX, true); $a = $P['discord']['app'] ?? null;
    $o['discord'] = ['hooks' => array_map(fn($x) => array_diff_key($x, ['added' => 1]), $h), 'app' => is_array($a) && preg_match('/^\d{15,22}$/', (string)($a['id'] ?? ''))
      ? ['id' => (string)$a['id'], 'on' => !empty($a['on']), 'places' => !empty($a['places']), 'lang' => ($a['lang'] ?? '') === 'user' || lang_code_ok($a['lang'] ?? '') ? (string)$a['lang'] : 'user'] : null];
  }
  return [['parts' => $o, 'made' => is_string($j['made'] ?? null) ? substr($j['made'], 0, 30) : '', 'from' => dc_clean_name((string)($j['from'] ?? ''))], ''];
}

// Per part: [state same|change|none|bad, what it would change, in words]
function bk_diff(array $f): array {
  $n = bk_now(); $p = $f['parts']; $S = $p['site'] ?? null; $out = [];
  $site = function (array $keys, string $none) use ($S, $n) { if (!$S) return ['none', $none];
    return array_intersect_key($S, array_flip($keys)) == array_intersect_key($n['site'], array_flip($keys)) ? ['same', 'Same as now.'] : ['change', '']; };
  $out['layout'] = $site(['cards', 'radar'], 'Not in the file.');
  if ($out['layout'][0] === 'change') { $w = []; if ($S['cards']['order'] != $n['site']['cards']['order']) $w[] = 'the order of the cards';
    if ($S['cards']['off'] != $n['site']['cards']['off']) $w[] = 'hidden: ' . ($S['cards']['off'] ? implode(', ', array_map(fn($c) => SITE_CARDS[$c]['name'] ?? SITE_EXTRAS[$c]['name'] ?? $c, $S['cards']['off'])) : 'nothing');
    if ($S['radar'] != $n['site']['radar']) $w[] = 'names on the radar map'; $out['layout'][1] = 'Changes ' . implode('; ', $w ?: ['the layout']) . '.'; }
  $out['look'] = $site(['look'], 'Not in the file.'); if ($out['look'][0] === 'change') $out['look'][1] = 'Theme ' . $S['look']['mode'] . ', accent ' . ($S['look']['accent'] === 'custom' ? $S['look']['custom'] : $S['look']['accent']) . ', font ' . $S['look']['font'] . '.';
  $lw = $p['wording'] ?? []; $lsame = (!$S || $S['lang'] == $n['site']['lang']) && $lw == $n['wording'];
  $out['lang'] = !$S && !$lw ? ['none', 'Not in the file.'] : ($lsame ? ['same', 'Same as now.'] : ['change', ($S ? 'Offered: ' . implode(', ', array_map(fn($l) => LANG_ALL[$l]['en'], $S['lang']['on'])) . ' (default ' . LANG_ALL[$S['lang']['def']]['en'] . '). ' : '')
    . ($lw ? 'Own wording: ' . implode(', ', array_map(fn($l, $t) => LANG_ALL[$l]['en'] . ' (' . count($t) . (count($t) === 1 ? ' entry)' : ' entries)'), array_keys($lw), $lw)) . '; it replaces the own wording here.' : 'No own wording: any own wording here is removed.')]);
  $out['notice'] = $site(['notice'], 'Not in the file.'); if ($out['notice'][0] === 'change') $out['notice'][1] = ($S['notice']['on'] ? 'On: ' : 'Off: ') . '"' . mb_substr_safe($S['notice']['text'], 80) . '"';
  $out['seo'] = $site(['seo'], 'Not in the file.'); if ($out['seo'][0] === 'change') $out['seo'][1] = ($S['seo']['index'] ? 'Listed in search engines' : 'Not listed') . ($S['seo']['url'] !== '' ? ', address ' . $S['seo']['url'] : '') . '.';
  $out['fc'] = $site(['fc'], 'Not in the file.'); if ($out['fc'][0] === 'change') $out['fc'][1] = 'Forecast: ' . (FCS_NAMES[$S['fc']['src'] ?: fcs_default()] ?? $S['fc']['src']) . '.';
  $out['xw'] = $S && isset($S['xw']) ? $site(['xw'], '') : ['none', 'Not in the file.'];
  if ($out['xw'][0] === 'change') $out['xw'][1] = ($S['xw']['over'] ? 'May go past the plan' : 'Never goes past the plan') . ($S['xw']['cap'] ? ', at most ' . number_format($S['xw']['cap']) . ' a day' : '') . '.';
  $st = $p['station'] ?? null;
  $out['station'] = $st === null ? ['none', 'Not in the file (it was set in the settings files there).'] : ($st === false ? ['bad', 'In the file, but its values don\'t pass the checks, so it can\'t be restored.']
    : ($n['station'] == $st ? ['same', 'Same as now.'] : ['change', ($w = station_changes($st, home_now())) ? 'Changes ' . implode('; ', $w) . '.' : 'Saves the same place in the admin area.']));
  $d = $p['discord'] ?? null;
  if (!$d || (!$d['hooks'] && !$d['app'])) $out['discord'] = ['none', 'No Discord settings in the file.'];
  else {
    $here = $n['discord']['hooks']; $same = 0; $upd = []; $new = [];
    foreach ($d['hooks'] as $id => $h) { if (!isset($here[$id])) $new[] = $h['name']; elseif ($here[$id] == $h) $same++; else $upd[] = $h['name']; }
    $app = $d['app'] && $n['discord']['app'] && $d['app']['id'] === $n['discord']['app']['id'] ? ($d['app'] == $n['discord']['app'] ? 0 : 1) : ($d['app'] ? -1 : 0);
    $w = []; if ($upd) $w[] = 'settings of ' . implode(', ', $upd); if ($new) $w[] = 'channels without a link here, to link again: ' . implode(', ', $new); if ($app === 1) $w[] = 'the /weather settings';
    if ($app === -1) $w[] = '(the /weather settings only when the same Discord app is set up here first)';
    $out['discord'] = !$upd && !$new && $app < 1 ? ['same', 'Same as now.' . ($app === -1 ? ' The /weather settings need the same Discord app set up here first.' : '')] : ['change', 'Restores ' . implode('; ', $w) . '.'];
  }
  return $out;
}

// Restores the chosen parts → [what was restored (names), problems]
function bk_apply(array $f, array $pick): array {
  $p = $f['parts']; $did = []; $err = []; $D = bk_diff($f); $pick = array_values(array_filter($pick, fn($k) => isset(BK_PARTS[$k]) && ($D[$k][0] ?? '') === 'change'));
  $sk = ['layout' => ['cards', 'radar'], 'look' => ['look'], 'lang' => ['lang'], 'notice' => ['notice'], 'seo' => ['seo'], 'fc' => ['fc'], 'xw' => ['xw']];
  if (!empty($p['site']) && array_intersect($pick, array_keys($sk))) {
    $s = site_read(); foreach ($pick as $k) if (isset($sk[$k])) foreach ($sk[$k] as $x) $s[$x] = $p['site'][$x];
    if (site_save($s)) foreach ($pick as $k) { if (isset($sk[$k])) $did[] = BK_PARTS[$k][0]; } else $err[] = 'Could not save the site settings: is admin_data/ writable?';
  }
  if (in_array('lang', $pick, true)) foreach (array_keys(LANG_ALL) as $l) {   // own wording: the file's, per language (none = removed)
    $t = $p['wording'][$l] ?? []; if ($t != lang_custom_read(ad_path('lang-' . $l . '.json')) && !lang_save($l, $t)) $err[] = 'Could not save the own wording for ' . LANG_ALL[$l]['en'] . '.';
  }
  if (in_array('station', $pick, true) && is_array($p['station'] ?? null)) { $e = station_save($p['station'], home_now()); if ($e === '') $did[] = 'Station'; else $err[] = $e; }
  if (in_array('discord', $pick, true) && !empty($p['discord'])) {
    $H = dc_hooks(); $links = (array)(secrets_admin(true)['discord'] ?? []); site_backup('discord'); $nolink = [];
    foreach ($p['discord']['hooks'] as $id => $h) {
      if (!isset($H[$id]) && count($H) >= DC_MAX) { $err[] = 'Discord: "' . $h['name'] . '" was left out (' . DC_MAX . ' channels at most).'; continue; }
      $H[$id] = $h + ['added' => (int)($H[$id]['added'] ?? time())]; if (empty($links[$id])) $nolink[] = $id;
    }
    $ok = dc_hooks_save(dc_hooks_full($H));
    if ($ok) foreach ($nolink as $id) dc_state_put($id, ['gone' => true]);   // no link here: the list says "Link no longer works" and Settings offers "Replace the link" (after the save: the state keeps only known channels)
    $a = $p['discord']['app']; $here = dc_app();
    if ($ok && $a && $here['id'] === $a['id']) $ok = dc_app_save(['on' => $a['on'], 'places' => $a['places'], 'lang' => $a['lang']] + $here);
    if ($ok) $did[] = 'Discord'; else $err[] = 'Could not save the Discord settings: is admin_data/ writable?';
  }
  if (in_array('lang', $pick, true) && !in_array('Languages', $did, true) && !$err) $did[] = 'Languages';
  return [array_values(array_unique($did)), $err];
}
