<?php
/* =============================================================================
   admin/lib/keys.php — API keys and database logins, shared by the Keys page, the Database page (2026-12-17) and the setup guide (moved out of admin/index.php and
   extended 2026-12-16). Web-blocked by admin/lib/.htaccess. Everything is saved in admin_data/keys.json (0600, web-blocked) and read
   back through lib/secrets.php; nothing here ever prints a key or a password.
     key_services()                 Xweather and Windy: names, boxes, where to find the key
     key_test($id)                  one small real request with the key in use → [ok, message]
     key_save($id, $values)         checks and saves ('' = keep) → [ok, message]
     key_otp($to, $log)             the authenticator code again before a change; sends the page back to $to when it is wrong
     db_services()                  the two databases: history (CumulusMX's, only ever read) and cache (the site's own)
     db_save($w, $values)           connects first and saves only when that works → [state 'ok'|'warn'|'bad', message, box in error]
     db_check($w, db_cfg($w))       the same check for the login in use (the Database page, each time it opens)
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/secrets.php';
require_once dirname(__DIR__, 2) . '/lib/cache.php';

function key_services(): array {
  return [
    'xweather' => ['name' => 'Xweather', 'file' => 'xweather_config.php', 'guard' => 'XWEATHER_API',
      'what' => 'Forecasts, air quality, lightning, rain in the next hour, and warnings outside Japan, the USA and Europe (there it is the first source, MeteoAlarm the backup).',
      'get' => 'Your Xweather account → Apps: the Client ID and Client secret of your app. No account yet? See the plans; station owners who share their data on PWSweather may qualify for a free contributor plan.',
      'links' => [['Xweather plans and sign-up', 'https://www.xweather.com/pricing'], ['Your Xweather account (apps and keys)', 'https://account.xweather.com/'], ['PWSweather', 'https://www.pwsweather.com/']],
      'fields' => ['client_id' => 'Client ID', 'client_secret' => 'Client secret']],
    'windy' => ['name' => 'Windy stations (optional)', 'file' => 'windy_config.php', 'guard' => 'WINDY_API',
      'what' => 'For visitors\' places' . (STATION_LIVE ? '' : ' and your own') . ': a real personal weather station nearby, when there is one, for the Now card.',
      'get' => 'Log in at stations.windy.com (free Windy account) → Keys: an API key for the Stations API.',
      'links' => [['Windy Stations (log in, then Keys)', 'https://stations.windy.com/'], ['Stations API documentation', 'https://stations.windy.com/api-reference']],
      'fields' => ['api_key' => 'API key']],
  ];
}
function key_file_cfg(string $id): array {                                 // the values in the settings file, if there is one
  $s = key_services()[$id]; $f = dirname(__DIR__, 2) . '/' . $s['file']; if (!is_file($f)) return [];
  if (!defined($s['guard'])) define($s['guard'], true);
  try { $c = require $f; return is_array($c) ? $c : []; } catch (Throwable $e) { return []; }
}
function key_real($v): bool { return is_string($v) && $v !== '' && !preg_match('/PASTE|your[-_]/i', $v); }
function key_set(string $id): bool { $c = secrets_apply($id, key_file_cfg($id)); foreach (key_services()[$id]['fields'] as $f => $l) if (!key_real($c[$f] ?? '')) return false; return true; }
function key_throttle(): bool {                                             // at most 10 tests in 10 minutes
  $_SESSION['ktests'] = array_values(array_filter((array)($_SESSION['ktests'] ?? []), fn($t) => $t > time() - 600));
  if (count($_SESSION['ktests']) >= 10) return false;
  $_SESSION['ktests'][] = time(); return true;
}
// Second lock for the most sensitive pages: the authenticator code again (a used code is never accepted twice; wrong codes count towards the lockout)
function key_otp(string $to, string $log): void {
  $acc = admin_account(); $last = (int)($acc['last'] ?? 0);
  if (lock_wait()) { flash('Too many wrong tries. Please wait a few minutes.'); go($to); }
  if (!totp_check($acc['totp'], (string)($_POST['otp'] ?? ''), $last)) { lock_fail(); admin_log($log . ': wrong authenticator code'); flash('That authenticator code is not right, so nothing was changed. Type the newest code.'); go($to); }
  $acc['last'] = $last; ad_write('account.json', $acc);
}
// test the key in use with one small request; never prints the key or the address (it holds the key)
function key_test(string $id): array {
  $c = secrets_apply($id, key_file_cfg($id));
  if (!key_throttle()) return [false, 'Too many tests in a short time; try again in a few minutes.'];
  if ($id === 'xweather') {
    if (empty($c['client_id']) || empty($c['client_secret'])) return [false, 'No key is set.'];
    $r = @file_get_contents('https://data.api.xweather.com/observations/' . STATION_PLACE . '?limit=1&fields=id&client_id=' . rawurlencode($c['client_id']) . '&client_secret=' . rawurlencode($c['client_secret']),
      false, stream_context_create(['http' => ['timeout' => 10, 'ignore_errors' => true, 'header' => PWS_UA]]));
    $j = is_string($r) ? json_decode($r, true) : null;
    if (!is_array($j)) return [false, 'Could not reach Xweather (no answer). Check the server\'s internet connection and try again.'];
    $code = preg_replace('/[^\w.-]/', '', (string)($j['error']['code'] ?? ''));
    if (!empty($j['success']) || str_starts_with($code, 'warn_')) return [true, 'Xweather accepted the key.'];
    return [false, 'Xweather refused the key' . ($code !== '' ? ' (' . $code . ')' : '') . '. Check that both values were copied completely.'];
  }
  if (empty($c['api_key'])) return [false, 'No key is set.'];
  $r = @file_get_contents('https://stations.windy.com/api/v2/opendata/station?status=online&page=1', false,
    stream_context_create(['http' => ['timeout' => 15, 'ignore_errors' => true, 'header' => 'windy-api-key: ' . $c['api_key'] . "\r\n" . PWS_UA]]));
  $st = (int)preg_replace('/^\S+\s+(\d+).*$/', '$1', (string)($http_response_header[0] ?? ''));
  if ($r === false || !$st) return [false, 'Could not reach Windy (no answer). Check the server\'s internet connection and try again.'];
  $j = json_decode((string)$r, true);
  return $st === 200 && isset($j['data']) ? [true, 'Windy accepted the key.'] : [false, 'Windy refused the key (answer ' . $st . '). Check that it was copied completely.'];
}
function key_save(string $id, array $val): array {
  $s = key_services()[$id]; $all = secrets_admin(true); $new = (array)($all[$id] ?? []); $chg = [];
  foreach ($s['fields'] as $f => $label) {
    $v = trim(is_string($val[$f] ?? null) ? $val[$f] : ''); if ($v === '') continue;            // empty = keep what is there
    if (!preg_match('/^[\x21-\x7E]{8,4096}$/', $v)) return [false, $label . ' does not look like a key (it should be at least 8 letters, digits or symbols, without spaces). Nothing was changed.'];
    $new[$f] = $v; $chg[] = $label;
  }
  if (!$chg) return [false, 'Type the new key first; empty boxes keep the current one.'];
  $eff = secrets_apply($id, key_file_cfg($id));
  foreach ($s['fields'] as $f => $label) if (empty($new[$f]) && !key_real($eff[$f] ?? '')) return [false, $label . ' is missing: ' . $s['name'] . ' needs all of ' . implode(' and ', $s['fields']) . '. Nothing was changed.'];
  $all[$id] = $new;
  if (!ad_write('keys.json', $all)) return [false, 'Could not save: is admin_data/ writable?'];
  secrets_admin(true); admin_log('Keys: changed the ' . $s['name'] . ' ' . implode(' and ', $chg));
  return [true, ''];
}

// ---------------- the two databases ----------------
function db_services(): array {
  return [
    'stats' => ['name' => 'History database', 'what' => 'The MySQL or MariaDB database CumulusMX writes your history into. The site only ever reads it.', 'ph' => 'cumuluspws'],
    'cache' => ['name' => 'Cache database', 'what' => 'A second, empty database of the site\'s own: it keeps the lightning and snow logs and counts requests day by day. Without it the site uses small files instead.', 'ph' => 'pws_cache'],
  ];
}
// The login in use as the four boxes (never the password): from here, or read out of the settings file's dsn
function db_boxes(string $w): array {
  $a = secrets_admin()["db_$w"] ?? null; if (is_array($a)) return ['host' => (string)$a['host'], 'name' => (string)$a['name'], 'user' => (string)$a['user'], 'src' => 'here'];
  $c = db_cfg($w); if (!$c) return ['host' => 'localhost', 'name' => '', 'user' => '', 'src' => ''];
  $g = fn($k) => preg_match('/[:;]' . $k . '=([^;]*)/', (string)$c['dsn'], $m) ? $m[1] : '';
  return ['host' => $g('host') . ($g('port') !== '' ? ':' . $g('port') : ''), 'name' => $g('dbname'), 'user' => $c['user'], 'src' => 'file'];
}
// Connect and look: [state, message, box in error]. A wrong login is explained in words; the database's own text could name things, so it isn't shown.
function db_check(string $w, array $c): array {
  if (!extension_loaded('pdo_mysql')) return ['bad', 'This server\'s PHP can\'t talk to MySQL yet: switch on the extension pdo_mysql in the control panel\'s PHP settings.', ''];
  try { $db = new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]); }
  catch (PDOException $e) {
    $n = preg_match('/\[(\d{4})\]/', $e->getMessage(), $m) ? (int)$m[1] : (int)$e->getCode();
    if ($n === 1045 || $n === 1698) return ['bad', 'The database refused the user name or password.', 'pass'];
    if ($n === 1044) return ['bad', 'The login works, but this user may not use that database. In the control panel, add the user to the database.', 'user'];
    if ($n === 1049) return ['bad', 'There is no database with that name. On rented web space the full name starts with your account name, e.g. abcd1234_weather.', 'name'];
    if ($n === 2002 || $n === 2003 || $n === 2005) return ['bad', 'No database server answers at that address. On most web space it is localhost.', 'host'];
    return ['bad', 'Could not connect (error ' . $n . ').', ''];
  }
  try {
    if ($w === 'cache') {
      $t = cache_tables($db, $c, true);
      if ($t['miss'] && array_intersect(CACHE_CORE, $t['miss'])) return ['bad', 'Connected, but this user may not make tables. Give it all privileges on this database (at least CREATE, SELECT, INSERT, UPDATE and DELETE).', 'user'];
      return $t['miss'] ? ['warn', 'Connected, but these tables could not be made: ' . implode(', ', $t['miss']) . '. See the Status page.', ''] : ['ok', 'Connected' . ($t['made'] ? ', and the site made its ' . count($t['made']) . ' tables.' : '. All tables are there.'), ''];
    }
    $have = array_map('strtolower', $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)); $miss = array_diff(['dayfile', 'monthly'], $have);
    if ($miss) return ['warn', 'Connected, but CumulusMX has not made its ' . (count($miss) === 2 ? 'Dayfile and Monthly tables' : ucfirst(reset($miss)) . ' table') . ' here yet. Switch on both tables in CumulusMX\'s MySQL settings; the history then fills by itself.', ''];
    $n = (int)$db->query('SELECT COUNT(*) FROM Dayfile')->fetchColumn();
    return ['ok', 'Connected. ' . ($n ? number_format($n) . ' day' . ($n === 1 ? '' : 's') . ' of history found.' : 'No finished day in the history yet; the first one appears after midnight.'), ''];
  } catch (Throwable $e) { return ['bad', 'Connected, but the tables could not be read. Give this user the SELECT right on the database.', 'user']; }
}
function db_save(string $w, array $val): array {
  $g = fn($k) => trim(is_string($val[$k] ?? null) ? $val[$k] : ''); $s = db_services()[$w]; $cur = db_cfg($w);
  $a = ['host' => $g('host') ?: 'localhost', 'name' => $g('name'), 'user' => $g('user'), 'pass' => is_string($val['pass'] ?? null) ? $val['pass'] : ''];
  if (!preg_match(DB_HOST_RE, $a['host'])) return ['bad', 'The server is usually localhost, or an address such as 192.168.1.5:3306.', 'host'];
  if (!preg_match(DB_NAME_RE, $a['name'])) return ['bad', 'Type the database name (letters, digits, _ or -).', 'name'];
  if ($a['user'] === '' || !preg_match('/^[^\x00-\x1F\x7F]{1,128}$/u', $a['user'])) return ['bad', 'Type the database user\'s name.', 'user'];
  if (strlen($a['pass']) > 512 || preg_match('/[\x00-\x1F\x7F]/', $a['pass'])) return ['bad', 'That password can\'t be right: it is too long or has line breaks in it.', 'pass'];
  if ($a['pass'] === '' && $cur && $cur['user'] === $a['user']) {           // empty = keep, but never send a saved password to another server
    if (db_boxes($w)['host'] !== $a['host']) return ['bad', 'Type the password again: the server address changed.', 'pass'];
    $a['pass'] = $cur['pass'];
  }
  if (!key_throttle()) return ['bad', 'Too many tries in a short time; try again in a few minutes.', ''];
  [$st, $m, $f] = db_check($w, ['dsn' => db_dsn($a), 'user' => $a['user'], 'pass' => $a['pass']]);
  if ($st === 'bad') { admin_log("Database: the {$s['name']} login typed did not work, nothing saved"); return [$st, $m . ' Nothing was saved.', $f]; }
  $all = secrets_admin(true); $all["db_$w"] = $a;
  if (!ad_write('keys.json', $all)) return ['bad', 'Could not save: is admin_data/ writable?', ''];
  secrets_admin(true); db_fresh($w); admin_log("Database: changed the {$s['name']} login");
  return [$st, $m, ''];
}
function db_fresh(string $w): void {                                        // the next request uses the new login at once
  $r = dirname(__DIR__, 2); if ($w === 'cache') { @unlink("$r/xw_cache/_db_down"); return; }
  foreach (glob("$r/stats_cache/*.json") ?: [] as $f) @unlink($f);
}
// The four boxes, with hints and the reason after a refused try ($t = typed values without the password, $err = [box, message])
function db_fields(string $w, array $t, array $err = []): string {
  $s = db_services()[$w]; $b = $t + db_boxes($w); $o = '';
  $has = db_cfg($w) !== null;
  foreach (['name' => ['Database name', '', ' placeholder="' . $s['ph'] . '" maxlength="64"'], 'user' => ['User name', '', ' maxlength="128"'],
            'pass' => ['Password', $has ? 'Empty keeps the one in use.' : '', ' type="password" maxlength="512"'], 'host' => ['Server', 'Almost always localhost.', ' maxlength="130"']] as $k => [$l, $hint, $at]) {
    $e = ($err[0] ?? '') === $k ? $err[1] : ''; $id = "db-$w-$k";
    $o .= '<div class="stf"><label for="' . $id . '">' . $l . '</label><input id="' . $id . '" name="v[' . $k . ']"' . $at . ($k === 'pass' ? ' autocomplete="new-password"' : ' value="' . h($b[$k] ?? '') . '" autocomplete="off"')
      . ' spellcheck="false" autocapitalize="off"' . ($hint || $e ? ' aria-describedby="' . $id . '-h"' : '') . ($e ? ' aria-invalid="true"' : '') . '>'
      . ($hint || $e ? '<p class="ahint" id="' . $id . '-h">' . ($e ? '<span class="aterr">' . h($e) . '</span> ' : '') . $hint . '</p>' : '') . '</div>';
  }
  return '<div class="stgrid">' . $o . '</div>';
}
