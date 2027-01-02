<?php
/* =============================================================================
   lib/release.php — updating the website from signed GitHub releases (owner's request 2026-12-12, for people who download the project).
   Web-blocked by lib/.htaccess. Used by the admin area (admin/index.php ?p=update, Status page "Website version").

   A release (made on the owner's PC by tools/make_release.php) is a zip with every site file plus release.json
   {v, date, php_min, files: {path: sha256}, keep: [...], sql?}, and a .sig file: an Ed25519 signature (PHP's sodium) of
   "pws-weather release\n<version>\n<sha512 of the zip>". Only the matching public key REL_PUBKEY is here; the private key never
   leaves the owner's PC. A zip that was changed, or an old release offered as a new one, fails the check and nothing is installed.

   Updating (all from the admin page, the authenticator code asked again before anything is written):
     1. rel_latest()   GitHub's newest release (cached 12 h, 1 h after a failure).
     2. rel_prepare()  download zip + signature, check the signature, unpack into admin_data/update/stage/, check every file's hash,
                       the version (newer than installed) and the PHP version, then rel_plan(): per file, comparing the installed
                       release.json (what the last update shipped), the file here now and the new one:
                         same     already identical                         add      new in this release (or missing here)
                         replace  unchanged here → the new one              keep     changed here, not in the release → yours stays
                         new      changed here AND in the release, a settings file (REL_KEEP + the release's keep): yours stays,
                                  the release's copy goes to admin_data/update-new/<path> to compare (web-blocked)
                         conflict changed here AND in the release, any other file: the new one (yours stays in the backup)
                         delete   gone from the release, unchanged here      leave    gone from the release but changed here: left alone
     3. rel_apply()    backup of every file it changes into admin_data/backups/update-<old>-<time>/, a journal so an interrupted
                       update is put back (rel_recover, run on every admin page load), each file written to a temporary name then
                       renamed into place (rel_put), index.html and release.json last. The newest 3 update backups are kept.
     4. rel_rollback() puts the last update's backup back and removes the files it added (once).
   Never touched: anything not in a release (admin_data/, data/, caches, the *_config.php settings files with keys and passwords,
   airport_data/, windy_data/, lightning_data/…); REL_NEVER refuses a release that would contain such a path, except the empty-folder
   markers (rel_placeholder: <folder>/.gitkeep or .htaccess, only created when missing).
   Tests may define REL_API / REL_DL_PREFIX / REL_PUBKEY / REL_ROOT before this file is loaded (a test router; never a web request).
   ============================================================================= */
require_once __DIR__ . '/station.php';
// The same stand-ins as in lib/station.php, repeated so this one file also works copied into a 1.5.1 or older site whose Updates page gives a 500 error
if (!function_exists('disk_free_space')) { function disk_free_space(string $d) { return false; } }
if (!function_exists('set_time_limit')) { function set_time_limit(int $s): bool { return false; } }
if (!function_exists('ignore_user_abort')) { function ignore_user_abort(?bool $on = null): int { return 0; } }
if (!function_exists('chmod')) { function chmod(string $f, int $m): bool { return false; } }
if (!defined('REL_REPO')) define('REL_REPO', 'brettsan-spec/Kona-Weather');
if (!defined('REL_API')) define('REL_API', 'https://api.github.com/repos/' . REL_REPO . '/releases/latest');
if (!defined('REL_DL_PREFIX')) define('REL_DL_PREFIX', 'https://github.com/' . REL_REPO . '/releases/download/');
if (!defined('REL_PUBKEY')) define('REL_PUBKEY', 'rDiznyFWvxHt5464fnXHmBdk5dRTXsuwhU5T5E0FXfQ=');   // base64 Ed25519 public key; tools/make_release.php --keygen writes it here
if (!defined('REL_ROOT')) define('REL_ROOT', dirname(__DIR__));
define('REL_DATA', REL_ROOT . '/admin_data');
define('REL_WORK', REL_DATA . '/update');
define('REL_NEWDIR', REL_DATA . '/update-new');
define('REL_BACKUPS', REL_DATA . '/backups');
define('REL_KEEP', ['station_config.php', 'modern-assets/js/config.js', '.htaccess', 'admin/.htaccess']);   // files downloaders edit themselves
define('REL_NEVER', '#^(admin_data|data|xw_cache|airport_cache|airport_data|stats_cache|windy_data|lightning_data|meteoalarm_data)/|(^|/)(stats|cache|airport|xweather|windy)_config\.php$|^\.git/#');
define('REL_ZIP_MAX', 30 * 1048576);           // the release zip (about 3 MB today)
define('REL_UNZIP_MAX', 120 * 1048576);        // everything in it, unpacked
define('REL_KEEP_BACKUPS', 3);

// ---------------- small helpers ----------------
function rel_jr(string $f): ?array { if (!is_file($f)) return null; $j = json_decode((string)@file_get_contents($f), true); return is_array($j) ? $j : null; }
function rel_jw(string $f, array $v): bool {
  if (!is_dir(dirname($f)) && !@mkdir(dirname($f), 0700, true)) return false;
  $t = $f . '.tmp' . bin2hex(random_bytes(3));
  if (@file_put_contents($t, json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) return false;
  @chmod($t, 0600); return @rename($t, $f);
}
function rel_vok(string $v): bool { return (bool)preg_match('/^\d{1,4}\.\d{1,4}\.\d{1,4}$/', $v); }
function rel_path_ok(string $p): bool {        // a safe relative path inside the site: no .., no absolute paths, no drive letters, no backslashes
  return $p !== '' && strlen($p) < 300 && !preg_match('#(^/|\\\\|:|(^|/)\.\.?(/|$)|//|[\x00-\x1F])#', $p);
}
function rel_rmtree(string $d): void {
  if (!is_dir($d)) return;
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
  @rmdir($d);
}
// The empty-folder markers a release carries for fresh installs (admin_data/.gitkeep, admin_data/.htaccess = its web block, xw_cache/.gitkeep…):
// allowed inside the protected folders, created when missing, never replaced (rel_plan 'same')
function rel_placeholder(string $p): bool { return preg_match(REL_NEVER, $p) && preg_match('#^[\w-]+/\.(gitkeep|htaccess)$#', $p); }
function rel_hash(string $f): ?string { return is_file($f) ? hash_file('sha256', $f) : null; }
// GET with a size limit (the body is read in pieces and refused when it grows past $max). [HTTP status, body] or [0, null].
function rel_fetch(string $url, int $max, string $accept = ''): array {
  $ctx = stream_context_create(['http' => ['timeout' => 30, 'ignore_errors' => true, 'follow_location' => 1, 'max_redirects' => 5,
    'header' => PWS_UA . ($accept !== '' ? "Accept: $accept\r\n" : '')], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
  $fh = @fopen($url, 'rb', false, $ctx); if (!$fh) return [0, null];
  $st = 0; foreach ((array)(stream_get_meta_data($fh)['wrapper_data'] ?? []) as $l) if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string)$l, $m)) $st = (int)$m[1];   // the last one counts (after redirects)
  $b = ''; while (!feof($fh)) { $c = fread($fh, 65536); if ($c === false) break; $b .= $c; if (strlen($b) > $max) { fclose($fh); return [$st, null]; } }
  fclose($fh); return [$st, $b];
}

// ---------------- what is installed, what is new ----------------
function rel_installed(): ?array { $j = rel_jr(REL_ROOT . '/release.json'); return $j && rel_vok((string)($j['v'] ?? '')) && is_array($j['files'] ?? null) ? $j : null; }
// 32 = SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES, written as a number: without PHP's sodium that constant doesn't exist, and the Updates page died (500) before it could say so
function rel_pubkey(): ?string { $k = base64_decode(REL_PUBKEY, true); return $k !== false && strlen($k) === 32 ? $k : null; }
// GitHub's newest release: ['v', 'date', 'notes', 'page', 'zip', 'sig'] or null. $force = "Check now" (still at most once a minute).
function rel_latest(bool $force = false): ?array {
  $f = REL_DATA . '/rel-latest.json'; $c = rel_jr($f) ?: []; $tried = (int)($c['tried'] ?? 0);
  $wait = $force ? 60 : ($tried && $tried === (int)($c['at'] ?? 0) ? 43200 : 3600);   // last try worked: 12 h; it failed: 1 h
  if ($tried && time() - $tried < $wait) return !empty($c['v']) ? $c : null;
  [$st, $r] = rel_fetch(REL_API, 2097152, 'application/vnd.github+json'); $j = $st === 200 && is_string($r) ? json_decode($r, true) : null; $now = time();
  if (is_array($j) && preg_match('/^v?(\d{1,4}\.\d{1,4}\.\d{1,4})$/', (string)($j['tag_name'] ?? ''), $m) && empty($j['draft']) && empty($j['prerelease'])) {
    $v = $m[1]; $zip = $sig = null;
    foreach ((array)($j['assets'] ?? []) as $a) {
      $u = (string)($a['browser_download_url'] ?? ''); if (!str_starts_with($u, REL_DL_PREFIX)) continue;
      if (($a['name'] ?? '') === "pws-weather-$v.zip") $zip = $u; elseif (($a['name'] ?? '') === "pws-weather-$v.zip.sig") $sig = $u;
    }
    $page = (string)($j['html_url'] ?? ''); if (!preg_match('#^https://github\.com/#', $page)) $page = 'https://github.com/' . REL_REPO . '/releases';
    $c = ['v' => $v, 'date' => substr((string)($j['published_at'] ?? ''), 0, 10), 'notes' => mb_substr((string)($j['body'] ?? ''), 0, 20000), 'page' => $page, 'zip' => $zip, 'sig' => $sig, 'at' => $now, 'tried' => $now];
  } else { $c['tried'] = $now; $c['err'] = $st ? "GitHub answered $st" : 'no answer from GitHub'; }
  rel_jw($f, $c);
  return !empty($c['v']) ? $c : null;
}
function rel_newer(?array $inst, ?array $lat): bool { return $inst && $lat && version_compare($lat['v'], $inst['v'], '>'); }

// ---------------- can this server update itself? ----------------
// [[ok bool, what, how to fix], …]. With a plan: every file it would write is tested too.
function rel_checks(?array $plan = null): array {
  $c = [];
  $c[] = [class_exists('ZipArchive'), 'PHP can open zip files', 'Switch on PHP\'s "zip" extension (Synology: Web Station → Script Language Settings → your PHP profile → Extensions → zip; rented web space: the PHP settings in your host\'s control panel, under PHP extensions).'];
  $c[] = [function_exists('sodium_crypto_sign_verify_detached'), 'PHP can check signatures', 'Switch on PHP\'s "sodium" extension (Synology: Web Station → Script Language Settings → your PHP profile → Extensions → sodium; rented web space: the PHP settings in your host\'s control panel, under PHP extensions).'];
  $c[] = [rel_pubkey() !== null, 'This copy knows the release signing key', 'lib/release.php has no signing key. Download the site again from the official releases page.'];
  $c[] = [is_dir(REL_DATA) && is_writable(REL_DATA), 'admin_data/ is writable', 'Give the web server (Synology: user http) Read & Write on admin_data/.'];
  $bad = [];
  foreach (['', 'admin', 'lib', 'modern-assets', 'modern-assets/js', 'modern-assets/js/widgets', 'modern-assets/js/lang', 'modern-assets/css', 'tools'] as $d) if (is_dir(REL_ROOT . "/$d") && !is_writable(REL_ROOT . "/$d")) $bad[] = $d === '' ? 'the site folder' : "$d/";
  foreach ((array)($plan['items'] ?? []) as $it) {
    if (!in_array($it['a'], ['add', 'replace', 'conflict', 'delete'], true)) continue;
    $f = REL_ROOT . '/' . $it['p']; $d = dirname($f); while (!is_dir($d) && $d !== REL_ROOT) $d = dirname($d);
    if ((is_file($f) && !is_writable($f)) || !is_writable($d)) $bad[] = $it['p'];
  }
  $bad = array_values(array_unique($bad));
  $c[] = [!$bad, $bad ? 'Some files and folders can\'t be changed by the web server: ' . implode(', ', array_slice($bad, 0, 8)) . (count($bad) > 8 ? ' and ' . (count($bad) - 8) . ' more' : '') : 'The web server may change the site\'s files',
    'Give the web server Read & Write on the whole site folder (Synology: File Station → right-click the site folder → Properties → Permission → user http: Read & Write, "Apply to this folder, sub-folders and files").'];
  $free = @disk_free_space(REL_ROOT);
  $c[] = [$free === false || $free > 3 * REL_ZIP_MAX, 'Enough free disk space', 'Free some space on the server: an update needs about 100 MB while it runs.'];
  return $c;
}

// ---------------- 2. prepare: download, check, unpack, plan ----------------
// Returns ['ok' => true, 'plan' => …] or ['ok' => false, 'err' => 'plain-language reason'].
function rel_prepare(array $lat): array {
  $no = fn($e) => ['ok' => false, 'err' => $e];
  $inst = rel_installed(); $pk = rel_pubkey();
  if (!$inst) return $no('This copy has no release.json, so it was not installed from a release and can\'t be updated here.');
  if (!$pk || !class_exists('ZipArchive') || !function_exists('sodium_crypto_sign_verify_detached')) return $no('This server can\'t check or unpack updates yet: see "Ready to update?" below.');
  if (!rel_newer($inst, $lat)) return $no('There is no newer version.');
  if (empty($lat['zip']) || empty($lat['sig'])) return $no('The newest release on GitHub has no update files (pws-weather-' . $lat['v'] . '.zip and .sig). Update by hand, or wait for the next release.');
  rel_rmtree(REL_WORK); if (!@mkdir(REL_WORK . '/stage', 0700, true)) return $no('Could not create admin_data/update/. Is admin_data/ writable?');
  [$s1, $sig] = rel_fetch($lat['sig'], 4096); [$s2, $zip] = rel_fetch($lat['zip'], REL_ZIP_MAX);
  if ($s1 !== 200 || $s2 !== 200 || !is_string($sig) || !is_string($zip)) return $no('Could not download the update from GitHub (' . ($s2 ?: $s1 ?: 'no answer') . '). Try again later.');
  $sb = base64_decode(trim($sig), true);
  $msg = "pws-weather release\n" . $lat['v'] . "\n" . hash('sha512', $zip);
  if ($sb === false || strlen($sb) !== SODIUM_CRYPTO_SIGN_BYTES || !sodium_crypto_sign_verify_detached($sb, $msg, $pk)) {
    rel_rmtree(REL_WORK); return $no('The download did not pass the signature check, so it was thrown away and nothing was changed. It may have been damaged on the way, or it is not an official release.');
  }
  file_put_contents(REL_WORK . '/release.zip', $zip); unset($zip);
  $z = new ZipArchive(); if ($z->open(REL_WORK . '/release.zip') !== true) return $no('The update file could not be opened.');
  $tot = 0; $names = [];
  for ($i = 0; $i < $z->numFiles; $i++) {
    $st = $z->statIndex($i); $n = (string)$st['name'];
    if (str_ends_with($n, '/')) continue;                                    // folder entries
    if (!rel_path_ok($n) || (preg_match(REL_NEVER, $n) && !rel_placeholder($n))) { $z->close(); rel_rmtree(REL_WORK); return $no('The update contains a file it may not contain (' . $n . '), so it was refused.'); }
    $tot += (int)$st['size']; if ($tot > REL_UNZIP_MAX) { $z->close(); rel_rmtree(REL_WORK); return $no('The update is far larger than expected, so it was refused.'); }
    $to = REL_WORK . '/stage/' . $n; if (!is_dir(dirname($to))) @mkdir(dirname($to), 0700, true);
    if (@file_put_contents($to, $z->getFromIndex($i)) === false) { $z->close(); return $no('Could not unpack the update into admin_data/update/.'); }
    $names[$n] = true;
  }
  $z->close();
  $new = rel_jr(REL_WORK . '/stage/release.json');
  if (!$new || ($new['v'] ?? '') !== $lat['v'] || !is_array($new['files'] ?? null)) { rel_rmtree(REL_WORK); return $no('The update\'s release.json is missing or names another version, so it was refused.'); }
  if (!empty($new['php_min']) && version_compare(PHP_VERSION, (string)$new['php_min'], '<')) { rel_rmtree(REL_WORK); return $no('Version ' . $new['v'] . ' needs PHP ' . $new['php_min'] . ' or newer; this server has ' . PHP_VERSION . '. Choose a newer PHP in Web Station first.'); }
  unset($names['release.json']);
  foreach ($new['files'] as $p => $hsh) {
    if (!isset($names[$p]) || rel_hash(REL_WORK . '/stage/' . $p) !== $hsh) { rel_rmtree(REL_WORK); return $no('A file in the update does not match its list (' . $p . '), so it was refused.'); }
    unset($names[$p]);
  }
  if ($names) { rel_rmtree(REL_WORK); return $no('The update contains files that are not on its list, so it was refused.'); }
  $plan = rel_plan($inst, $new);
  rel_jw(REL_WORK . '/plan.json', $plan);
  return ['ok' => true, 'plan' => $plan];
}
function rel_plan(array $inst, array $new): array {
  $old = (array)$inst['files']; $keep = array_unique(array_merge(REL_KEEP, array_filter((array)($new['keep'] ?? []), 'is_string'))); $items = [];
  foreach ($new['files'] as $p => $n) {
    $cur = rel_hash(REL_ROOT . '/' . $p); $o = $old[$p] ?? null;
    if ($cur === $n || ($cur !== null && rel_placeholder($p))) $a = 'same';
    elseif ($cur === null) $a = 'add';
    elseif ($o !== null && $cur === $o) $a = 'replace';
    elseif ($o !== null && $o === $n) $a = 'keep';
    else $a = in_array($p, $keep, true) ? 'new' : 'conflict';
    $items[] = ['p' => $p, 'a' => $a];
  }
  foreach ($old as $p => $o) {
    if (isset($new['files'][$p]) || !rel_path_ok($p) || preg_match(REL_NEVER, $p)) continue;
    $cur = rel_hash(REL_ROOT . '/' . $p); if ($cur === null) continue;
    $items[] = ['p' => $p, 'a' => $cur === $o ? 'delete' : 'leave'];
  }
  $n = array_count_values(array_column($items, 'a'));
  return ['v' => $new['v'], 'from' => $inst['v'], 'date' => (string)($new['date'] ?? ''), 'sql' => is_string($new['sql'] ?? null) ? mb_substr($new['sql'], 0, 20000) : '', 'items' => $items, 'n' => $n, 'at' => time()];
}

// ---------------- 3. apply, with a journal and an automatic undo ----------------
// Puts the finished temporary file $t in the place of $f. Windows refuses to replace a file while PHP is running it (admin/index.php is
// running during an update: every update stopped there on a Windows server, found 2027-01-02), but lets it be moved aside first.
function rel_put(string $t, string $f): bool {
  if (@rename($t, $f)) return true;
  if (!is_file($f)) return false;
  $o = dirname($f) . '/.upd-' . bin2hex(random_bytes(4)); if (!@rename($f, $o)) return false;
  if (!@rename($t, $f)) { @rename($o, $f); return false; }
  @unlink($o); return true;
}
function rel_apply(): array {
  $plan = rel_jr(REL_WORK . '/plan.json'); $inst = rel_installed();
  if (!$plan || !$inst || $plan['from'] !== $inst['v'] || !is_file(REL_WORK . '/stage/release.json')) return ['ok' => false, 'err' => 'The prepared update is gone or out of date. Prepare it again.'];
  foreach (rel_checks($plan) as [$ok, $what]) if (!$ok) return ['ok' => false, 'err' => 'Not ready: ' . $what . '. Nothing was changed.'];
  $bk = REL_BACKUPS . '/update-' . $plan['from'] . '-' . date('Ymd-His'); if (!@mkdir($bk, 0700, true)) return ['ok' => false, 'err' => 'Could not create the backup folder in admin_data/backups/. Nothing was changed.'];
  $j = ['v' => $plan['v'], 'from' => $plan['from'], 'bk' => $bk, 'state' => 'running', 'done' => [], 'at' => time()];
  $jf = REL_WORK . '/journal.json'; rel_jw($jf, $j);
  $todo = array_values(array_filter($plan['items'], fn($i) => in_array($i['a'], ['add', 'replace', 'conflict', 'delete', 'new'], true)));
  usort($todo, fn($a, $b) => ($a['p'] === 'index.html') <=> ($b['p'] === 'index.html'));   // index.html last (it names the new ?v= tags), release.json after it
  $todo[] = ['p' => 'release.json', 'a' => 'manifest'];
  try {
    foreach ($todo as $it) {
      $p = $it['p'];
      if ($it['a'] === 'new') {                                              // the release's copy of a settings file you changed: beside nothing, in admin_data/update-new/
        $to = REL_NEWDIR . '/' . $p; if (!is_dir(dirname($to)) && !@mkdir(dirname($to), 0700, true)) throw new RuntimeException("folder for $p");
        if (!@copy(REL_WORK . '/stage/' . $p, $to)) throw new RuntimeException("copy of $p"); continue;
      }
      $f = REL_ROOT . '/' . $p; $had = is_file($f);
      if ($had) { $b = $bk . '/' . $p; if (!is_dir(dirname($b))) @mkdir(dirname($b), 0700, true); if (!@copy($f, $b)) throw new RuntimeException("backup of $p"); }
      $j['done'][] = ['p' => $p, 'had' => $had]; rel_jw($jf, $j);           // noted BEFORE the change, so an interruption can always be undone
      if ($it['a'] === 'delete') { if (!@unlink($f)) throw new RuntimeException("delete $p"); continue; }
      if (!is_dir(dirname($f)) && !@mkdir(dirname($f), 0755, true)) throw new RuntimeException("folder for $p");
      $t = dirname($f) . '/.upd-' . bin2hex(random_bytes(4));
      if (!@copy(REL_WORK . '/stage/' . $p, $t)) throw new RuntimeException("write $p");
      @chmod($t, $had ? (fileperms($f) & 0777) : 0644);
      if (!rel_put($t, $f)) { @unlink($t); throw new RuntimeException("replace $p"); }
    }
  } catch (Throwable $e) {
    rel_undo($j); @unlink($jf);
    return ['ok' => false, 'err' => 'The update stopped part-way (' . $e->getMessage() . '), so every file was put back as it was. Nothing changed.'];
  }
  $added = array_values(array_map(fn($d) => $d['p'], array_filter($j['done'], fn($d) => !$d['had'])));
  rel_jw(REL_DATA . '/update-last.json', ['v' => $plan['v'], 'from' => $plan['from'], 'bk' => $bk, 'added' => $added, 'at' => time(),
    'new' => array_values(array_map(fn($i) => $i['p'], array_filter($plan['items'], fn($i) => $i['a'] === 'new')))]);
  @unlink($jf); rel_rmtree(REL_WORK);
  $old = glob(REL_BACKUPS . '/update-*', GLOB_ONLYDIR) ?: []; usort($old, fn($a, $b) => filemtime($b) <=> filemtime($a));
  foreach (array_slice($old, REL_KEEP_BACKUPS) as $d) rel_rmtree($d);
  if (function_exists('opcache_reset')) @opcache_reset();                   // PHP must not keep running the old copies of changed .php files
  return ['ok' => true, 'v' => $plan['v'], 'from' => $plan['from']];
}
function rel_undo(array $j): void {                                         // puts back everything the journal says was touched, newest first
  foreach (array_reverse($j['done']) as $d) {
    $f = REL_ROOT . '/' . $d['p'];
    if ($d['had']) { $b = $j['bk'] . '/' . $d['p']; if (is_file($b)) { $t = dirname($f) . '/.upd-' . bin2hex(random_bytes(4)); if (!is_dir(dirname($f))) @mkdir(dirname($f), 0755, true); if (@copy($b, $t) && !rel_put($t, $f)) @unlink($t); } }
    else @unlink($f);
  }
  foreach (['', '*/', '*/*/', '*/*/*/'] as $g) foreach (glob(REL_ROOT . '/' . $g . '.upd-*') ?: [] as $t) @unlink($t);   // leftovers of a write cut short (no GLOB_BRACE: missing on some systems)
}
// An update cut short (server restarted, PHP timed out): put everything back. Called on every admin page load; one file check when nothing happened.
function rel_recover(): bool {
  $jf = REL_WORK . '/journal.json'; if (!is_file($jf)) return false;
  $j = rel_jr($jf); if ($j && ($j['state'] ?? '') === 'running') rel_undo($j);
  @unlink($jf); rel_rmtree(REL_WORK); return true;
}

// ---------------- 4. roll back the last update ----------------
function rel_last(): ?array { $l = rel_jr(REL_DATA . '/update-last.json'); return $l && is_dir((string)($l['bk'] ?? '')) ? $l : null; }
function rel_rollback(): array {
  $l = rel_last(); if (!$l) return ['ok' => false, 'err' => 'There is no update to roll back.'];
  $bad = [];
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($l['bk'], FilesystemIterator::SKIP_DOTS)) as $b) {
    $p = str_replace('\\', '/', substr($b->getPathname(), strlen($l['bk']) + 1)); if (!rel_path_ok($p)) continue;
    $f = REL_ROOT . '/' . $p; if (!is_dir(dirname($f))) @mkdir(dirname($f), 0755, true);
    $t = dirname($f) . '/.upd-' . bin2hex(random_bytes(4));
    if (!@copy($b->getPathname(), $t) || !rel_put($t, $f)) { @unlink($t); $bad[] = $p; }
  }
  foreach ((array)$l['added'] as $p) if (rel_path_ok($p) && $p !== 'release.json') @unlink(REL_ROOT . '/' . $p);
  foreach ((array)($l['new'] ?? []) as $p) if (rel_path_ok($p)) @unlink(REL_NEWDIR . '/' . $p);
  @unlink(REL_DATA . '/update-last.json');
  if (function_exists('opcache_reset')) @opcache_reset();
  return $bad ? ['ok' => false, 'err' => 'Most files were put back, but these could not be: ' . implode(', ', array_slice($bad, 0, 8)) . '. Copy them from ' . str_replace(REL_ROOT . '/', '', $l['bk']) . '/ by hand.']
              : ['ok' => true, 'v' => $l['from'], 'from' => $l['v']];
}
// The release's own copies of settings files you changed (admin_data/update-new/), to compare with yours.
function rel_new_files(): array {
  if (!is_dir(REL_NEWDIR)) return [];
  $o = []; foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(REL_NEWDIR, FilesystemIterator::SKIP_DOTS)) as $f) $o[] = str_replace('\\', '/', substr($f->getPathname(), strlen(REL_NEWDIR) + 1));
  sort($o); return $o;
}
