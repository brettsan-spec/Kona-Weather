<?php
/* =============================================================================
   lib/cloud.php — copies of the weather history and the settings to the owner's Dropbox or Google Drive (owner's requests 2026-12-29). Web-blocked by
   lib/.htaccess. Used by admin/lib/cloudpage.php (connect, send now, disconnect), tools/every_minute.php (cloud_auto, after the weekly copy),
   lib/dbcopy.php (a finished upload counts for the reminder), lib/health.php and the Status page.
   Every site owner registers an app of their own (free), so nobody's backups pass through somebody else's account:
     dropbox  "App folder" app: sees only its own folder Apps/<app name>. Code flow with PKCE, no redirect address: the owner allows the app and
              pastes a code, so no app secret is needed and it also works on a site without a public address.
     gdrive   scope drive.file = only files this site made. Recommended: a project in Google's "Personal" mode (only the owner can use it: no
              publishing, no verification, no 7-day limit) with the "Desktop app" client its quick setup makes: Google sends the browser to
              GO_BACK, where nothing answers, and the owner pastes that page's address, which holds the code (PKCE + state).
              Also works: a client of the type "TVs and Limited Input devices" (device flow: a short code typed at google.com/device).
              god_start() tries the device flow first; Google refuses it for a Desktop client, and then the other way is used. A project of
              the type External must be published, or Google blocks it / ends the connection after 7 days (owner's test 2026-12-29).
   Secrets: admin_data/keys.json 'dropbox' {key, refresh, at} and 'gdrive' {id, secret, refresh, at}; short-lived access tokens are never saved.
   What is sent: the newest weekly copy of each set (admin_data/db-backups/), once; or, with "Send a copy now", one made at that moment. The
   Beside it the settings file (cloud_settings: the same file as "Download the settings file", so no secrets), at the same moments, but only
   when a setting has changed since the last one sent (compared by a checksum of its contents, 'sh'); so 12 kept copies = 12 different states.
   A site without a database sends just the settings, checked once a week. The
   answer must carry the right checksum. The newest CLOUD_KEEP of each set stay there; only files with our own names are ever removed
   (to the service's bin).
   State, in two files because the web pages and the task (often root) each write only their own; cloud_state() puts them together:
     cloud-web.json / cloud-task.json  {service: {try, ok, of (when the data is from) per set own|cumulus|settings, file, size,
                                       sh (checksum of the settings sent last), sc (settings last compared), err, gone}}
   'gone' = the connection was ended (at the service, or the app deleted): not tried again until it is connected anew.
   ============================================================================= */
require_once __DIR__ . '/station.php'; require_once __DIR__ . '/secrets.php'; require_once __DIR__ . '/dbcopy.php';
const CLOUD = ['dropbox' => 'Dropbox', 'gdrive' => 'Google Drive'];
const CLOUD_KEEP = 12;                                                // copies kept there of each set (about 3 months of weekly ones)
const CLOUD_MAX = 100 * 1048576;                                      // the file is held in memory while it is sent; a year of readings is about 1 MB
const CLOUD_RETRY = 6 * 3600;
const GO_BACK = 'http://127.0.0.1:47871';                              // the loopback address a Desktop client may use, any port; nothing listens there
const CLOUD_RE = '/^(?|(weather|cumulusmx)-history-\d{4}-\d\d-\d\d\.sql\.gz|weather-(settings)-\d{4}-\d\d-\d\d\.json)$/';   // group 1 = the set
foreach (['DBX_API' => 'https://api.dropboxapi.com', 'DBX_CONTENT' => 'https://content.dropboxapi.com', 'GO_AUTH' => 'https://oauth2.googleapis.com', 'GO_API' => 'https://www.googleapis.com'] as $k => $u) if (!defined($k)) define($k, $u);   // a test can point them at a stand-in

function cloud_http(string $method, string $url, array $head = [], string $body = '', int $wait = 20): array {   // [status (0 = no answer), decoded answer|null, Location]
  $head[] = 'User-Agent: weather-site-backup'; if ($body === '' && $method !== 'GET') $head[] = 'Content-Length: 0';
  $r = @file_get_contents($url, false, stream_context_create(['http' => ['method' => $method, 'timeout' => $wait, 'ignore_errors' => true, 'follow_location' => 0, 'header' => implode("\r\n", $head), 'content' => $body]]));
  $H = $http_response_header ?? []; $st = (int)preg_replace('/^\S+\s+(\d+).*$/s', '$1', (string)($H[0] ?? '')); $loc = '';
  foreach ($H as $x) if (stripos($x, 'Location:') === 0) $loc = trim(substr($x, 9));
  return [$r === false ? 0 : $st, is_string($r) ? json_decode($r, true) : null, $loc];
}
function cloud_form(string $url, array $f): array { return cloud_http('POST', $url, ['Content-Type: application/x-www-form-urlencoded'], http_build_query($f)); }

class CloudGone extends RuntimeException {}                           // connect again
// A refused request in plain words. Only the service's short error code is looked at, never shown raw with anything secret
function cloud_fail(string $s, int $st, $j, string $what): never {
  $n = CLOUD[$s]; $t = strtolower(is_array($j) ? (string)json_encode([$j['error'] ?? '', $j['error_summary'] ?? '', $j['error_description'] ?? '']) : '');
  if ($st === 0) throw new RuntimeException("$n could not be reached");
  if (preg_match('/invalid_grant|invalid_client|unauthorized_client|deleted_client/', $t)) throw new CloudGone("$n has ended the connection");
  if (preg_match('/missing_scope|insufficientpermissions|insufficient_scope/', $t)) throw new CloudGone($s === 'dropbox' ? 'the Dropbox app may not write files: tick files.content.write and files.metadata.read on its Permissions tab, press Submit' : 'Google Drive was not ticked when you allowed the app');
  if (preg_match('/accessnotconfigured|service_disabled|has not been used in project/', $t)) throw new RuntimeException('the Google Drive API is not switched on in your Google project');
  if (preg_match('/insufficient_space|storagequotaexceeded/', $t)) throw new RuntimeException("your $n is full");
  if ($st === 429) throw new RuntimeException("$n asked to wait a while");
  $c = preg_match('/[a-z][a-z_\/]{3,60}/', is_array($j) ? (string)(is_string($j['error'] ?? null) ? $j['error'] : ($j['error_summary'] ?? $j['error']['status'] ?? '')) : '', $m) ? ": $m[0]" : '';
  throw new RuntimeException("$n refused $what (answer $st$c)");
}
function cloud_cfg(string $s, bool $fresh = false): ?array { $c = secrets_admin($fresh)[$s] ?? null; return is_array($c) && !empty($c['refresh']) ? $c : null; }
function cloud_on(): array { return array_values(array_filter(array_keys(CLOUD), fn($s) => cloud_cfg($s) !== null)); }
function cloud_token(string $s): string {
  $c = cloud_cfg($s); if (!$c) throw new CloudGone(CLOUD[$s] . ' is not connected');
  [$st, $j] = $s === 'dropbox' ? cloud_form(DBX_API . '/oauth2/token', ['grant_type' => 'refresh_token', 'refresh_token' => $c['refresh'], 'client_id' => $c['key']])
    : cloud_form(GO_AUTH . '/token', ['grant_type' => 'refresh_token', 'refresh_token' => $c['refresh'], 'client_id' => $c['id'], 'client_secret' => $c['secret']]);
  if ($st !== 200 || !is_string($j['access_token'] ?? null)) cloud_fail($s, $st, $j, 'the connection');
  return $j['access_token'];
}
function cloud_folder(): string { $n = trim(preg_replace('/[\x00-\x1F\/\\\\:*?"<>|]+/u', ' ', STATION_NAME) ?? '', ' .'); return $n !== '' ? $n : 'Weather'; }

// ---- Dropbox ----
function dbx_call(string $tok, string $ep, ?array $arg, string $what): array {
  [$st, $j] = cloud_http('POST', DBX_API . "/2/$ep", array_merge(["Authorization: Bearer $tok"], $arg === null ? [] : ['Content-Type: application/json']), $arg === null ? '' : json_encode($arg));
  if ($st !== 200) cloud_fail('dropbox', $st, $j, $what); return is_array($j) ? $j : [];
}
function dbx_hash(string $b): string { $h = ''; foreach (str_split($b, 4194304) as $p) $h .= hash('sha256', $p, true); return hash('sha256', $h); }   // Dropbox's content_hash
function dbx_put(string $tok, string $name, string $b): void {
  [$st, $j] = cloud_http('POST', DBX_CONTENT . '/2/files/upload', ["Authorization: Bearer $tok", 'Content-Type: application/octet-stream',
    'Dropbox-API-Arg: ' . json_encode(['path' => '/' . cloud_folder() . "/$name", 'mode' => 'overwrite', 'mute' => true])], $b, 300);
  if ($st !== 200) cloud_fail('dropbox', $st, $j, 'the file');
  if (($j['content_hash'] ?? '') !== dbx_hash($b)) throw new RuntimeException('the file did not arrive complete in Dropbox');
}
function dbx_tidy(string $tok): void {
  $N = array_column(dbx_call($tok, 'files/list_folder', ['path' => '/' . cloud_folder(), 'limit' => 1000], 'the list of files')['entries'] ?? [], 'name');
  foreach (cloud_old($N) as $i) dbx_call($tok, 'files/delete_v2', ['path' => '/' . cloud_folder() . '/' . $N[$i]], 'removing an old copy');
}
// ---- Google Drive ----
function god_call(string $tok, string $method, string $path, ?array $arg, string $what): array {
  [$st, $j] = cloud_http($method, GO_API . "/drive/v3/$path", array_merge(["Authorization: Bearer $tok"], $arg === null ? [] : ['Content-Type: application/json']), $arg === null ? '' : json_encode($arg));
  if ($st < 200 || $st > 299) cloud_fail('gdrive', $st, $j, $what); return is_array($j) ? $j : [];
}
function god_folder(string $tok): string {                            // our folder "Weather backups <station>", made when it isn't there
  $n = 'Weather backups ' . cloud_folder(); $m = 'application/vnd.google-apps.folder';
  $f = god_call($tok, 'GET', 'files?' . http_build_query(['q' => "name = '" . addcslashes($n, "\\'") . "' and mimeType = '$m' and trashed = false", 'fields' => 'files(id)', 'orderBy' => 'createdTime']), null, 'the list of files')['files'][0]['id'] ?? '';
  return $f !== '' ? $f : (string)(god_call($tok, 'POST', 'files?fields=id', ['name' => $n, 'mimeType' => $m], 'making the folder')['id'] ?? '');
}
function god_put(string $tok, string $dir, string $name, string $b): void {
  [$st, $j, $loc] = cloud_http('POST', GO_API . '/upload/drive/v3/files?uploadType=resumable&fields=id,md5Checksum', ["Authorization: Bearer $tok", 'Content-Type: application/json; charset=UTF-8', 'X-Upload-Content-Type: ' . ($mt = str_ends_with($name, '.json') ? 'application/json' : 'application/gzip')],
    json_encode(['name' => $name, 'parents' => [$dir]]));
  if ($st !== 200) cloud_fail('gdrive', $st, $j, 'the file');
  if (!str_starts_with($loc, GO_API . '/')) throw new RuntimeException('Google Drive gave no address for the upload');
  [$st, $j] = cloud_http('PUT', $loc, ["Content-Type: $mt"], $b, 300);
  if ($st !== 200 && $st !== 201) cloud_fail('gdrive', $st, $j, 'the file');
  if (!isset($j['md5Checksum']) && !empty($j['id'])) $j = god_call($tok, 'GET', 'files/' . rawurlencode((string)$j['id']) . '?fields=md5Checksum', null, 'the check of the file');
  if (($j['md5Checksum'] ?? '') !== md5($b)) throw new RuntimeException('the file did not arrive complete in Google Drive');
}
function god_tidy(string $tok, string $dir): void {
  $F = god_call($tok, 'GET', 'files?' . http_build_query(['q' => "'" . addcslashes($dir, "\\'") . "' in parents and trashed = false", 'fields' => 'files(id,name)', 'orderBy' => 'createdTime desc', 'pageSize' => 200]), null, 'the list of files')['files'] ?? [];
  foreach (cloud_old(array_column($F, 'name')) as $i) god_call($tok, 'PATCH', 'files/' . rawurlencode((string)$F[$i]['id']) . '?fields=id', ['trashed' => true], 'removing an old copy');
}
// Which of these files (newest upload first where names are the same) can go: beyond CLOUD_KEEP of a set, or a second one of the same name (Drive allows that)
function cloud_old(array $names): array {
  $G = []; $o = []; foreach ($names as $i => $n) if (preg_match(CLOUD_RE, (string)$n, $m)) { if (isset($G[$m[1]][$n])) $o[] = $i; else $G[$m[1]][$n] = $i; }
  foreach ($G as $g) { krsort($g); $o = array_merge($o, array_slice(array_values($g), CLOUD_KEEP)); }
  return $o;
}

// ---- state ----
function cloud_state(string $s): array {                              // {since, try, ok, of: {own, cumulus, settings}, file, size, sh, sc, err, gone} since the present connection was made
  $since = (int)(cloud_cfg($s)['at'] ?? 0); $o = ['since' => $since, 'try' => 0, 'ok' => 0, 'of' => [], 'file' => '', 'size' => 0, 'sh' => '', 'sc' => 0, 'err' => '', 'gone' => false];
  foreach (['cloud-web.json', 'cloud-task.json'] as $f) { $a = dbk_rd($f)[$s] ?? null; if (!is_array($a) || (int)($a['try'] ?? 0) < $since) continue;
    if ((int)($a['of']['settings'] ?? 0) > ($o['of']['settings'] ?? 0)) $o['sh'] = (string)($a['sh'] ?? ''); $o['sc'] = max($o['sc'], (int)($a['sc'] ?? 0));
    foreach ((array)($a['of'] ?? []) as $w => $t) $o['of'][$w] = max($o['of'][$w] ?? 0, (int)$t);
    if (($a['ok'] ?? 0) > $o['ok']) { $o['ok'] = (int)$a['ok']; $o['file'] = (string)($a['file'] ?? ''); $o['size'] = (int)($a['size'] ?? 0); }
    if (($a['try'] ?? 0) > $o['try']) { $o['try'] = (int)$a['try']; $o['err'] = (string)($a['err'] ?? ''); $o['gone'] = !empty($a['gone']); } }
  return $o;
}
function cloud_note(string $s, array $a, bool $web): void {
  $f = $web ? 'cloud-web.json' : 'cloud-task.json'; $J = dbk_rd($f); $J[$s] = $a; $p = dbk_dir() . "/$f";
  @file_put_contents($p, json_encode($J), LOCK_EX); require_once __DIR__ . '/health.php'; health_own($p);
}
// When the data in the newest copy at a connected service is from (0 = none): counts like a download for the reminder
function cloud_of(string $w): int { $m = 0; foreach (cloud_on() as $s) $m = max($m, (int)(cloud_state($s)['of'][$w] ?? 0)); return $m; }

// The settings file as it would be downloaded now, and the checksum of what is in it (without the time it was made). Loads the admin area's own
// writer; the task may do that too (functions and constants only, nothing is sent or started)
function cloud_settings(): array {                                    // [json, checksum]
  @ini_set('serialize_precision', '-1');                              // some NAS command-line PHPs write 40.3 as 40.299999…: the task and the web pages must agree
  require_once dirname(__DIR__) . '/admin/lib/admin.php'; require_once dirname(__DIR__) . '/admin/lib/backup.php';
  $j = bk_file(); $h = json_encode(bk_now()); if (!is_string($j) || !is_string($h)) throw new RuntimeException('the settings could not be read');
  return [$j, md5($h)];
}
function cloud_set_file(int $t): array { return ['', 'weather-settings-' . dbk_day($t) . '.json', 'settings', $t]; }

// Sends files [[path, name, set, time of the data]…] (the settings have no path: made here); notes the result; returns '' or the reason it failed
function cloud_send(string $s, array $F, bool $web): string {
  $S = cloud_state($s); $a = ['try' => time()] + $S; unset($a['since']); $a['err'] = ''; $a['gone'] = false; @set_time_limit(900); dbk_memory();
  try {
    $tok = cloud_token($s); $dir = $s === 'gdrive' ? god_folder($tok) : '';
    $first = true; foreach ($F as [$p, $name, $w, $of]) {
      if ($w === 'settings') [$b, $sh] = cloud_settings(); else {
      $z = (int)@filesize($p); if ($z > CLOUD_MAX) throw new RuntimeException('the file is larger than ' . CLOUD_MAX / 1048576 . ' MB'); $b = @file_get_contents($p);
      if (!is_string($b) || $b === '') throw new RuntimeException('the copy on the server could not be read'); }
      if ($s === 'dropbox') dbx_put($tok, $name, $b); else god_put($tok, $dir, $name, $b);
      $a['of'][$w] = max($a['of'][$w] ?? 0, $of); $a['ok'] = $a['try']; if ($w === 'settings') { $a['sh'] = $sh; $a['sc'] = $a['try']; } elseif ($first || $w === dbk_main()) { $a['file'] = $name; $a['size'] = strlen($b); } $first = false;
    }
    try { $s === 'dropbox' ? dbx_tidy($tok) : god_tidy($tok, $dir); } catch (Throwable $e) {}   // the copy is safe; old ones go next time
  } catch (Throwable $e) { $a['err'] = mb_substr_safe200($e->getMessage()); $a['gone'] = $e instanceof CloudGone; }
  cloud_note($s, $a, $web); return $a['err'];
}
function mb_substr_safe200(string $t): string { return function_exists('mb_substr') ? mb_substr($t, 0, 200) : substr($t, 0, 200); }
// Made at this moment and sent (admin page): the history, when there is any, and the settings, changed or not. [error, bytes of the history (0 = none)]
function cloud_now(string $s): array {
  $F = []; $t = time(); $z = 0; @set_time_limit(900);
  try {
    foreach (array_unique(['own', dbk_main()]) as $w) { if (!db_cfg($w === 'own' ? 'cache' : 'stats')) continue;
      $p = tempnam(sys_get_temp_dir(), 'pwsdb'); if (!$p) throw new RuntimeException('the server has no place for a temporary file');
      $F[$p] = null; if (dbk_write($w, $p)) { clearstatcache(true, $p); $F[$p] = [$p, DBK_FILE[$w] . '-' . dbk_day($t) . '.sql.gz', $w, $t]; $z += (int)filesize($p); } }
    $e = cloud_send($s, array_merge(array_values(array_filter($F)), [cloud_set_file($t)]), true);
  } catch (Throwable $x) { $e = 'the copy could not be made: ' . mb_substr_safe200($x->getMessage()); }
  foreach (array_keys($F) as $p) @unlink($p); return [$e, $z];
}
// The every-minute task: the newest weekly copy of each set, when it isn't there yet; with it the settings, when they have changed. The settings
// also go when none were ever sent, after a failed try (that also shows whether it works again), and when 8 days went by without a weekly copy
function cloud_auto(bool $v = false): void {
  $db = db_cfg('cache') || db_cfg('stats'); $on = !$db || dbk_set()['auto']; $now = time();
  foreach (cloud_on() as $s) {
    $S = cloud_state($s); if ($S['gone'] || ($S['err'] !== '' && time() - $S['try'] < CLOUD_RETRY)) continue;
    $F = []; foreach (dbk_copies() as $c) if (!isset($F[$c[1]])) $F[$c[1]] = [dbk_dir() . "/db-backups/$c[0]", $c[0], $c[1], $c[3]];
    $F = array_values(array_filter($F, fn($f) => $f[3] > ($S['of'][$f[2]] ?? 0)));
    if ($on && ($F || $S['err'] !== '' || $now - $S['sc'] >= ($db ? 8 : 7) * 86400)) {
      try { $new = cloud_settings()[1] !== $S['sh']; } catch (Throwable $e) { $new = true; }   // cloud_send meets the same fault and notes it
      if ($new || $S['err'] !== '') $F[] = cloud_set_file($now);
      else { unset($S['since']); $S['sc'] = $now; cloud_note($s, $S, false); if ($v) echo CLOUD[$s] . ": settings unchanged\n"; }
    }
    if (!$F) continue;
    $e = cloud_send($s, $F, false); if ($v) echo CLOUD[$s] . ': ' . ($e !== '' ? $e : count($F) . ' file(s) sent') . "\n";
  }
}
// Is a connected service in trouble? '' = no. An ended connection counts at once, other faults when nothing got through for 9 days
function cloud_bad(): string {
  $o = []; foreach (cloud_on() as $s) { $S = cloud_state($s); if ($S['err'] !== '' && ($S['gone'] || time() - max($S['ok'], $S['since']) > 9 * 86400)) $o[] = 'Backup copies don\'t reach ' . CLOUD[$s] . ': ' . $S['err'] . '.' . ($S['gone'] ? ' Connect it again on the admin Backup page.' : ''); }
  return implode(' ', $o);
}

// ---- connecting (admin page) ----
function cloud_b64(string $b): string { return rtrim(strtr(base64_encode($b), '+/', '-_'), '='); }
function dbx_start(string $key): array { $v = cloud_b64(random_bytes(48));   // {key, ver, url}
  return ['key' => $key, 'ver' => $v, 'url' => 'https://www.dropbox.com/oauth2/authorize?' . http_build_query(['client_id' => $key, 'response_type' => 'code', 'token_access_type' => 'offline', 'code_challenge' => cloud_b64(hash('sha256', $v, true)), 'code_challenge_method' => 'S256'])]; }
function dbx_finish(array $p, string $code): array {                  // [what goes into keys.json|null, why not]
  [$st, $j] = cloud_form(DBX_API . '/oauth2/token', ['grant_type' => 'authorization_code', 'code' => $code, 'code_verifier' => $p['ver'], 'client_id' => $p['key']]);
  if ($st === 0) return [null, 'Dropbox could not be reached. Try again.'];
  if ($st !== 200 || empty($j['refresh_token'])) return [null, 'Dropbox didn\'t accept the code. A code works once and only for a few minutes: open the Dropbox link again and paste the new one.'];
  $sc = explode(' ', (string)($j['scope'] ?? '')); if (array_diff(['files.content.write', 'files.metadata.read'], $sc))
    return [null, 'The Dropbox app may not write files yet. On its Permissions tab tick files.metadata.read and files.content.write and press Submit; then open the Dropbox link here again and paste the new code.'];
  return [['key' => $p['key'], 'refresh' => (string)$j['refresh_token'], 'at' => time()], ''];
}
function god_start(string $id, string $sec): array {                  // [{id, secret, end, url} + {dev, code} (device flow) or {ver, st} (Desktop client)|null, why not]
  [$st, $j] = cloud_form(GO_AUTH . '/device/code', ['client_id' => $id, 'scope' => 'https://www.googleapis.com/auth/drive.file']);
  if ($st === 0) return [null, 'Google could not be reached. Try again.'];
  if ($st !== 200 || !preg_match('/^[A-Z0-9-]{4,20}$/i', (string)($j['user_code'] ?? '')) || empty($j['device_code'])) {
    $v = cloud_b64(random_bytes(48)); $s = cloud_b64(random_bytes(18));   // a Desktop client (a wrong ID shows on Google's own page)
    return [['id' => $id, 'secret' => $sec, 'ver' => $v, 'st' => $s, 'end' => time() + 1800, 'url' => 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => $id, 'redirect_uri' => GO_BACK, 'response_type' => 'code',
      'scope' => 'https://www.googleapis.com/auth/drive.file', 'access_type' => 'offline', 'prompt' => 'consent', 'state' => $s, 'code_challenge' => cloud_b64(hash('sha256', $v, true)), 'code_challenge_method' => 'S256'])], ''];
  }
  $u = (string)($j['verification_url'] ?? $j['verification_uri'] ?? ''); if (!preg_match('#^https://(www\.|accounts\.)?google\.com/#', $u)) $u = 'https://www.google.com/device';
  return [['id' => $id, 'secret' => $sec, 'dev' => (string)$j['device_code'], 'code' => (string)$j['user_code'], 'url' => $u, 'end' => time() + max(60, min(1800, (int)($j['expires_in'] ?? 1800)))], ''];
}
function god_finish(array $p, string $addr = ''): array {             // [keys.json entry|null, why not, start again?]; $addr = the pasted address (Desktop client)
  if (isset($p['ver'])) {
    parse_str((string)parse_url($addr, PHP_URL_QUERY), $q); $c = is_string($q['code'] ?? null) ? $q['code'] : '';
    if (($q['error'] ?? '') === 'access_denied') return [null, 'The request was refused on Google\'s page. Open the Google link again if that wasn\'t what you wanted.', false];
    if ($c === '') return [null, 'That isn\'t the right address. After you allow access, copy the whole address of the page that can\'t be opened: it starts with ' . GO_BACK . ' and has "code=" in it.', false];
    if (!hash_equals($p['st'], is_string($q['state'] ?? null) ? $q['state'] : '')) return [null, 'That address is from an earlier try. Open the Google link here again and paste the new address.', false];
    [$st, $j] = cloud_form(GO_AUTH . '/token', ['client_id' => $p['id'], 'client_secret' => $p['secret'], 'code' => $c, 'code_verifier' => $p['ver'], 'redirect_uri' => GO_BACK, 'grant_type' => 'authorization_code']);
    if (($j['error'] ?? '') === 'invalid_grant') return [null, 'Google didn\'t accept the code in that address. It works once and only for a few minutes: open the Google link again and paste the new address.', false];
  } else
  [$st, $j] = cloud_form(GO_AUTH . '/token', ['client_id' => $p['id'], 'client_secret' => $p['secret'], 'device_code' => $p['dev'], 'grant_type' => 'urn:ietf:params:oauth:grant-type:device_code']);
  $e = (string)($j['error'] ?? '');
  if ($st === 200 && !empty($j['refresh_token'])) return strpos((string)($j['scope'] ?? 'drive.file'), 'drive.file') === false ? [null, 'Google Drive wasn\'t ticked when you allowed the app. Start again and tick it.', true]
    : [['id' => $p['id'], 'secret' => $p['secret'], 'refresh' => (string)$j['refresh_token'], 'at' => time()], '', false];
  if ($st === 0) return [null, 'Google could not be reached. Try again.', false];
  if ($e === 'authorization_pending' || $e === 'slow_down') return [null, 'Google says you haven\'t allowed it yet. Type the code at the Google page, press Allow, wait a few seconds and press the button again.', false];
  if ($e === 'access_denied') return [null, 'The request was refused on Google\'s page. Start again if that wasn\'t what you wanted.', true];
  if ($e === 'expired_token') return [null, 'The code has run out. Start again for a new one.', true];
  return [null, 'Google didn\'t accept the client secret (or the client was deleted). Check both values and start again.', true];
}
function cloud_revoke(string $s): void {                              // tell the service too; forgetting it here works either way
  try { if ($s === 'dropbox') dbx_call(cloud_token($s), 'auth/token/revoke', null, 'ending the connection'); else cloud_form(GO_AUTH . '/revoke', ['token' => cloud_cfg($s)['refresh']]); } catch (Throwable $e) {}
}
