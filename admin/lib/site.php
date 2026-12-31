<?php
/* =============================================================================
   admin/lib/site.php — the site settings the admin area edits (admin step 2, 2026-12-04). Web-blocked by admin/lib/.htaccess.
   Stored as plain data in admin_data/site.json (never as PHP or JS); the public page receives the safe parts through
   /site-settings.php. Every save first copies the old file to admin_data/backups/ (newest 20 kept).
     { "v": 1, "cards": { "order": ["now", "forecast", …], "off": ["rose", …] }, "lang": { "on": ["en", "ja", …], "def": "en" } }
   "lang" (step 3) is cleaned by lang.php site_clean_lang(); the owner's own translations live in admin_data/lang-xx.json.
   "look" (step 4: default theme, accent, font) is cleaned by look.php site_clean_look().
   "seo" (2026-12-13: { "index": true, "url": "" }, admin Search page) is cleaned by lib/seo.php site_clean_seo().
   "fc" (2026-12-18: { "src": "", "quiet": "" }, the home forecast's source) is cleaned by lib/fcsource.php site_clean_fc().
   "radar" (2026-12-19: { "home": true, "places": false }) = show the place's name beside the dot on the site's own radar map, for the
     station and for places visitors pick (Layout page). Places start off: the map prints big cities' names itself, so London showed twice.
   "alerts" (2026-12-31: { "on": false }) = alerts on visitors' phones (lib/alerts.php, admin Alerts page). Not in the settings backup.
   "priv" (2026-12-31: { "name": "", "email": "" }) = who runs the site, shown on privacy.php (admin Privacy page). Not in the settings backup either.
   "notice" (2026-12-05): a short note under the page header, e.g. "Site maintenance on Sunday from 10:00".
     { "on": true, "text": "…", "kind": "info"|"warn", "from": "2026-12-07T10:00"|"", "to": "…"|"" }   (times in the station's zone)
     The text is stored as typed; **bold**, *italic* and __underline__ marks are turned into formatting by notice_html(), after
     everything else is escaped, so no HTML can ever be typed in. site_public() sends it only while it should show.
   ============================================================================= */
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/look.php';
require_once dirname(__DIR__, 2) . '/lib/seo.php';   // site_clean_seo(): "seo" { index, url } (admin Search page, 2026-12-13)
require_once dirname(__DIR__, 2) . '/lib/xwplan.php';    // site_clean_xw(): "xw" { over, cap } (admin Keys page, 2026-12-24)
require_once dirname(__DIR__, 2) . '/lib/fcsource.php';   // site_clean_fc(): "fc" { src, quiet } (admin Forecast check page, 2026-12-18)

// The dashboard's cards in their original order (= index.html). Each card's <section> carries data-card="<id>".
//   name, wide = columns on a wide screen (of 4; tablets have 2, phones 1), keep = can't be hidden, note = what hiding it changes
const SITE_CARDS = [
  'now'      => ['name' => 'Now (current conditions)',       'wide' => 2, 'keep' => true,  'note' => 'Always shown: it carries the warnings, the place picker\'s notes and the outlook chips.'],
  'forecast' => ['name' => 'Forecast & radar',               'wide' => 2, 'keep' => false, 'note' => 'Hidden: the radar map is not loaded. The forecast is still fetched, because the Now card uses it.'],
  'wind'     => ['name' => 'Wind',                           'wide' => 1, 'keep' => false, 'note' => ''],
  'pressure' => ['name' => 'Barometer',                      'wide' => 1, 'keep' => false, 'note' => ''],
  'rain'     => ['name' => 'Rain & snow',                'wide' => 1, 'keep' => false, 'note' => ''],
  'uv'       => ['name' => 'Sun & UV',                     'wide' => 1, 'keep' => false, 'note' => ''],
  'astro'    => ['name' => 'Astronomy & space',              'wide' => 2, 'keep' => false, 'note' => 'Hidden: the aurora (Kp) data is not fetched.'],
  'day24'    => ['name' => 'Last 24 hours',                  'wide' => 2, 'keep' => false, 'note' => ''],
  'rose'     => ['name' => 'Wind rose',                      'wide' => 2, 'keep' => false, 'note' => 'Hidden: its history is not fetched.'],
  'airport'  => ['name' => 'Local airport information',      'wide' => 2, 'keep' => false, 'note' => 'Hidden: no airport reports are fetched.'],
  'history'  => ['name' => 'History & comparison',           'wide' => 4, 'keep' => false, 'note' => 'Hidden: its history is not fetched.'],
  'records'  => ['name' => 'Totals, records & average year', 'wide' => 4, 'keep' => false, 'note' => ''],
];
// Extras in the page header that can be switched off (not movable)
const SITE_EXTRAS = [
  'quakes' => ['name' => 'Earthquake chip',           'note' => 'The latest earthquake nearby, in the header. Hidden: no earthquake data is fetched.'],
  'fires'  => ['name' => 'Wildfire chip (USA)',        'note' => 'For a station or a visitor’s place in the USA: the nearest reported wildfire, in the Now card. Off: no fire data is fetched.'],
  'tides'  => ['name' => 'Tides for coastal places',  'note' => 'Visitors who pick a place within about 25 km of the sea see the day’s tides in the Astronomy & space card (never your own station). Off: no tide data is fetched.'],
  'places' => ['name' => 'Other places for visitors', 'note' => 'The "See your local weather" button: visitors can pick any town, see estimated weather there and save up to 8 places (kept only in their own browser). Off: only your station is shown.'],
  'reports' => ['name' => 'Climate reports',           'note' => 'The "Climate reports" link in the History & comparison card: your station’s record of any month or year as a table to read, print or save. Off: the link is gone and the page answers "not available".'],
  'feedback' => ['name' => 'Feedback form',          'note' => 'The "Send feedback" link at the bottom of the page: visitors can send you a short message, which you read on the Feedback page here. Off: the link is gone and no messages are accepted.'],
];

function site_read(): array { $s = ad_read('site.json'); return site_clean(is_array($s) ? $s : []); }
function site_clean(array $s): array {                               // every part checked (also a settings file being restored, admin/lib/backup.php)
  $s['cards'] = site_clean_cards($s['cards'] ?? []); $s['lang'] = site_clean_lang($s['lang'] ?? []); $s['look'] = site_clean_look($s['look'] ?? []);
  $s['notice'] = site_clean_notice($s['notice'] ?? []); $s['seo'] = site_clean_seo($s['seo'] ?? []); $s['fc'] = site_clean_fc($s['fc'] ?? []);
  $s['radar'] = site_clean_radar($s['radar'] ?? []); $s['xw'] = site_clean_xw($s['xw'] ?? []); $s['alerts'] = ['on' => ($s['alerts']['on'] ?? false) === true]; $s['priv'] = site_clean_priv($s['priv'] ?? []);
  return $s;
}
// The contact on the privacy page: one line each, an address that looks like one, else empty
function site_clean_priv($p): array {
  $n = is_string($p['name'] ?? null) ? trim($p['name']) : ''; $e = is_string($p['email'] ?? null) ? trim($p['email']) : '';
  return ['name' => preg_match('/^[^\x00-\x1F\x7F<>]{1,80}$/u', $n) ? $n : '', 'email' => strlen($e) <= 200 && filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : ''];
}
// The name beside the dot on the radar map: missing values = the defaults (station on, visitors' places off)
function site_clean_radar($r): array { return ['home' => !is_array($r) || ($r['home'] ?? true) !== false, 'places' => is_array($r) && ($r['places'] ?? false) === true]; }
// Keep only known ids: the order lists every card once (unknown ones dropped; cards a newer version adds go in their default place),
// and "off" holds hideable cards and extras only.
function site_clean_cards($c): array {
  $ids = array_keys(SITE_CARDS); $order = [];
  foreach ((array)($c['order'] ?? []) as $id) if (is_string($id) && isset(SITE_CARDS[$id]) && !in_array($id, $order, true)) $order[] = $id;
  foreach ($ids as $i => $id) if (!in_array($id, $order, true)) {          // missing: put it right after the card before it in the default order
    $prev = $i ? $ids[$i - 1] : null; $at = $prev === null ? 0 : array_search($prev, $order, true);
    array_splice($order, $at === false ? count($order) : ($prev === null ? 0 : $at + 1), 0, [$id]);
  }
  $off = [];
  foreach ((array)($c['off'] ?? []) as $id) if (is_string($id) && ((isset(SITE_CARDS[$id]) && !SITE_CARDS[$id]['keep']) || isset(SITE_EXTRAS[$id])) && !in_array($id, $off, true)) $off[] = $id;
  return ['order' => $order, 'off' => $off];
}
// ---- header notice ----
const NOTICE_MAX = 200;   // characters: one or two lines on a phone
function notice_dt($v): string { return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $v) && DateTime::createFromFormat('!Y-m-d\TH:i', $v) ? $v : ''; }
function notice_ts(string $v): ?int { return $v === '' ? null : (new DateTime($v, new DateTimeZone(STATION_TZ)))->getTimestamp(); }
// '' when the text can be used, else the reason in plain words
function notice_problem(string $t): string {
  if (!preg_match('//u', $t)) return 'It has characters the page cannot show.';
  if (preg_match('/[\x00-\x1F\x7F]/', $t)) return 'Please keep it on one line (no line breaks or tabs).';
  if ((int)preg_match_all('/./su', $t) > NOTICE_MAX) return 'Please keep it to ' . NOTICE_MAX . ' characters or fewer.';
  return '';
}
function site_clean_notice($n): array {
  $t = is_string($n['text'] ?? null) ? trim($n['text']) : ''; if (notice_problem($t) !== '') $t = '';
  $from = notice_dt($n['from'] ?? ''); $to = notice_dt($n['to'] ?? '');
  return ['on' => !empty($n['on']) && $t !== '', 'text' => $t, 'kind' => ($n['kind'] ?? '') === 'warn' ? 'warn' : 'info', 'from' => $from, 'to' => $to];
}
// Escape everything, then turn the three marks into <b>, <i>, <u> (only around text that doesn't start or end with a space)
function notice_html(string $t): string {
  $h = htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $h = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/su', '<b>$1</b>', $h);
  $h = preg_replace('/__(?=\S)(.+?)(?<=\S)__/su', '<u>$1</u>', $h);
  return preg_replace('/(?<![*\w])\*(?=[^\s*])(.+?)(?<=[^\s*])\*(?![*\w])/su', '<i>$1</i>', $h);
}
// 'on' (showing now), 'off', 'soon' (before its start time) or 'over' (after its end time)
function notice_when(array $n, ?int $now = null): string {
  $now ??= time(); if (!$n['on']) return 'off';
  $f = notice_ts($n['from']); $e = notice_ts($n['to']);
  return $f !== null && $now < $f ? 'soon' : ($e !== null && $now >= $e ? 'over' : 'on');
}
// What the page gets: only while it shows. id changes with the text, so a visitor who closed one notice still sees the next one.
function notice_public(array $n): ?array {
  $n = site_clean_notice($n); if (notice_when($n) !== 'on') return null;
  $e = notice_ts($n['to']);
  return ['html' => notice_html($n['text']), 'kind' => $n['kind'], 'id' => substr(md5($n['text'] . '|' . $n['from'] . '|' . $n['to']), 0, 10), 'until' => $e ? $e * 1000 : null];
}

// Copy admin_data/<name>.json to admin_data/backups/<name>-<time>.json before it is changed; keep the newest 20 of each
function site_backup(string $name): void {
  $old = ad_path($name . '.json'); if (!is_file($old)) return;
  $dir = ad_path('backups'); if (!is_dir($dir)) @mkdir($dir, 0700);
  @copy($old, $dir . '/' . $name . '-' . date('Ymd-His') . '.json');
  $all = glob($dir . '/' . $name . '-*.json') ?: []; sort($all); foreach (array_slice($all, 0, max(0, count($all) - 20)) as $f) @unlink($f);
}
function site_save(array $s): bool {
  site_backup('site');
  $s['v'] = 1;
  return ad_write('site.json', $s);
}
// The owner's own wording for one language: backup, then write (or delete the file when nothing is left, so the page stops asking for it)
function lang_save(string $l, array $t): bool {
  site_backup('lang-' . $l);
  if (!$t) { $f = ad_path('lang-' . $l . '.json'); return !is_file($f) || @unlink($f); }
  return ad_write('lang-' . $l . '.json', ['v' => 1, 't' => $t]);
}
// What the public page may see (never anything else from site.json). lang.custom = languages that have own wording
// (admin_data/lang-xx.json), so the page asks lang-custom.php only for those.
function site_public(array $s, string $dataDir): array {
  $l = site_clean_lang($s['lang'] ?? []);
  $l['custom'] = array_values(array_filter($l['on'], fn($c) => is_file($dataDir . '/lang-' . $c . '.json')));
  // Alerts on visitors' devices (lib/alerts.php): the site's PUBLIC key, only while the owner has them on
  $o = ($s['alerts']['on'] ?? false) === true && ($ak = json_decode((string)@file_get_contents($dataDir . '/alerts-keys.json'), true)) && preg_match('/^[\w-]{80,100}$/', (string)($ak['pub'] ?? '')) ? ['alerts' => $ak['pub']] : [];
  $o += ['cards' => site_clean_cards($s['cards'] ?? []), 'lang' => $l, 'look' => look_public($s['look'] ?? []), 'radar' => site_clean_radar($s['radar'] ?? [])];
  if ($nt = notice_public($s['notice'] ?? [])) $o['notice'] = $nt;
  if ($fc = site_clean_fc($s['fc'] ?? [])['src']) $o['fc'] = $fc;        // the home forecast comes from forecast.php (one Open-Meteo model) instead of aeris.php
  // The station saved on the admin Station page (admin_data/station.json); core.js siteStation() puts it over config.js. Nothing secret: it is all shown on the page.
  if ($st = station_saved()) $o['station'] = array_intersect_key($st, array_flip(['name', 'region', 'country', 'cc', 'lat', 'lon', 'tz', 'model', 'horizon', 'airport']))
    + ($st['source'] === 'none' ? ['none' => 1] : []) + ($st['source'] === 'link' ? ['link' => 1] : ($st['live'] !== '' ? ['file' => 1] : [])) + ['warnJma' => $st['jma_feed'], 'warnArea' => $st['jma_area'], 'snow' => $st['jma_snow'] !== '' || $st['jma_precip'] !== ''];
  require_once dirname(__DIR__, 2) . '/lib/secrets.php'; if (!secrets_xw_set()) $o['noxw'] = 1;   // no Xweather key: the page uses Open-Meteo and leaves the Xweather-only parts out
  return $o;
}
