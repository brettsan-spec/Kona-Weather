<?php
/* =============================================================================
   tools/make_release.php — makes a signed release for the admin area's Updates page (owner's PC only; left out of the download zip
   by .gitattributes, web-blocked by tools/.htaccess). Needs PHP with the sodium and zip extensions, git, and for publishing the
   GitHub CLI (gh, signed in with `gh auth login`).

     php tools/make_release.php --keygen          once: makes the signing key in %USERPROFILE%\.pws-release\release.key (outside the
                                                  repo; BACK IT UP: without it no update can be signed for the sites already out there)
                                                  and writes the public half into lib/release.php (REL_PUBKEY), to commit
     php tools/make_release.php 1.2.0 [--notes=file.md] [--sql=file.sql] [--dry-run] [--out=folder]
                                                  checks: git clean, HEAD pushed, version higher than every v* tag, key matches lib/release.php;
                                                  builds pws-weather-<v>.zip = `git archive --worktree-attributes HEAD` + release.json
                                                  {v, date, php_min, files: {path: sha256}, keep, sql?}, signs it (.sig), checks the signature,
                                                  then `gh release create v<v> … --target <HEAD>`. --dry-run stops before publishing.
     php tools/make_release.php --fonts [--dry-run]
                                                  once (and again only when lib/dcfonts.php gets new fonts): publishes the optional
                                                  Japanese / Korean / Chinese fonts as their own GitHub pre-release (DC_FONT_TAG). A site
                                                  release refuses to publish while they are missing there.
   The signed message is "pws-weather release\n<v>\n<sha512 of the zip>" (lib/release.php checks the same), so an old release can't be
   passed off as a new one. Local test: PHP on the owner's PC needs -d extension_dir=C:/php8.4/ext -d extension=sodium -d extension=zip.
   PWS_RELEASE_KEY (environment) = another key file, for tests.
   ============================================================================= */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__); chdir($root);
$die = function (string $m) { fwrite(STDERR, "Stopped: $m\n"); exit(1); };
if (!function_exists('sodium_crypto_sign_detached') || !class_exists('ZipArchive')) $die('this PHP needs the sodium and zip extensions (php -d extension=sodium -d extension=zip …).');
$home = getenv('USERPROFILE') ?: getenv('HOME') ?: '.';
$keyFile = getenv('PWS_RELEASE_KEY') ?: "$home/.pws-release/release.key";
$args = array_slice($argv, 1); $opt = []; $pos = [];
foreach ($args as $a) if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
$run = function (string $cmd) use ($die): string { exec($cmd . ' 2>&1', $o, $rc); if ($rc !== 0) $die("`$cmd` failed:\n" . implode("\n", $o)); return trim(implode("\n", $o)); };
$relPhp = "$root/lib/release.php";

// ---------------- the signing key ----------------
if (!empty($opt['keygen'])) {
  if (is_file($keyFile)) $die("a key already exists at $keyFile. Never replace it: sites that are already installed only accept updates signed with it.");
  if (!is_dir(dirname($keyFile))) mkdir(dirname($keyFile), 0700, true);
  $kp = sodium_crypto_sign_keypair(); $pub = base64_encode(sodium_crypto_sign_publickey($kp));
  file_put_contents($keyFile, base64_encode(sodium_crypto_sign_secretkey($kp)) . "\n"); @chmod($keyFile, 0600);
  $s = file_get_contents($relPhp); $s2 = preg_replace("/define\('REL_PUBKEY', '[^']*'\)/", "define('REL_PUBKEY', '$pub')", $s, 1, $n);
  if ($n !== 1) $die('could not find the REL_PUBKEY line in lib/release.php');
  file_put_contents($relPhp, $s2);
  echo "Made the signing key: $keyFile\nPublic key (now in lib/release.php, commit it): $pub\n\nBACK UP the key file now (for example on a USB stick or in your password manager). If it is lost, sites already\ninstalled can't receive updates any more; if someone else gets it, they could sign fake updates.\n";
  exit(0);
}

// ---------------- the font add-on of the Discord pictures (lib/dcfonts.php) ----------------
require_once "$root/lib/dcfonts.php";
if (!empty($opt['fonts'])) {
  $fs = [];
  foreach (DC_FONT_FILES as $n => [$size, $sha]) { $f = "$root/lib/discord/$n"; if (!is_file($f) || filesize($f) !== $size || hash_file('sha256', $f) !== $sha) $die("lib/discord/$n is missing or not the file lib/dcfonts.php names."); $fs[] = escapeshellarg($f); }
  $fs[] = escapeshellarg("$root/lib/discord/OFL-NotoSans.txt");        // the licence goes with the fonts
  echo 'All ' . count(DC_FONT_FILES) . ' fonts match lib/dcfonts.php (' . round(array_sum(array_column(DC_FONT_FILES, 0)) / 1048576, 1) . " MB).\n";
  if (!empty($opt['dry-run'])) { echo "Dry run: nothing published.\n"; exit(0); }
  $up = trim((string)shell_exec('git rev-parse @{u} 2>&1'));            // the tag needs a commit GitHub already has
  echo $run('gh release create ' . DC_FONT_TAG . ' ' . implode(' ', $fs) . ' --target ' . escapeshellarg($up) . ' --prerelease --latest=false --title ' . escapeshellarg('Fonts for Discord pictures (Japanese, Korean, Chinese)')
    . ' --notes ' . escapeshellarg('Not a version of the site. The admin area downloads these files by itself: Discord page, Install the fonts. Noto Sans JP / TC / KR by Google, SIL Open Font License 1.1, common characters only.')), "\n";
  exit(0);
}

// ---------------- a release ----------------
$v = $pos[0] ?? ''; if (!preg_match('/^\d{1,4}\.\d{1,4}\.\d{1,4}$/', $v)) $die('give the version as three numbers, e.g. php tools/make_release.php 1.0.0');
if (!is_file($keyFile)) $die("no signing key at $keyFile. Run --keygen once first.");
$sk = base64_decode(trim((string)file_get_contents($keyFile)), true); if ($sk === false || strlen($sk) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) $die("$keyFile is not a signing key.");
$pub = base64_encode(sodium_crypto_sign_publickey_from_secretkey($sk));
if (!str_contains((string)file_get_contents($relPhp), "define('REL_PUBKEY', '$pub')")) $die('lib/release.php does not hold this key\'s public half, so installed sites would refuse the update. Did --keygen run on this PC, and is lib/release.php committed?');
if ($run('git status --porcelain') !== '') $die('there are changes that are not committed. Commit them first, so the release is exactly what is in Git.');
$head = $run('git rev-parse HEAD');
// The airport list that new installs start with (lib/lists.php). An old one still works, so this only warns.
require_once "$root/lib/lists.php"; $days = intdiv(time() - airports_built("$root/lib/airports/airports.json.gz"), 86400);
if ($days > 45) echo "Note: the airport list that ships with the site is $days days old. To renew it: php tools/build_airports.php --ship, commit, then run this again.\n";
$tags = array_filter(explode("\n", $run('git tag --list "v*"')), fn($t) => preg_match('/^v\d+\.\d+\.\d+$/', $t));
foreach ($tags as $t) if (version_compare(substr($t, 1), $v, '>=')) $die("version $v is not higher than the existing tag $t.");
if (empty($opt['dry-run'])) {
  $run('git fetch --quiet origin');
  $up = trim((string)shell_exec('git rev-parse @{u} 2>&1'));
  exec('gh release view ' . DC_FONT_TAG . ' 2>&1', $o0, $rc0); if ($rc0 !== 0) $die('the Discord fonts (' . DC_FONT_TAG . ') are not on GitHub, so the button in this version would fail. Run --fonts first.');
  if ($up !== $head) $die('this commit is not on GitHub yet (or GitHub has newer commits). Push first, then run this again.');
}
$out = is_string($opt['out'] ?? null) ? rtrim($opt['out'], '/\\') : sys_get_temp_dir() . '/pws-release-' . $v;
if (!is_dir($out)) mkdir($out, 0700, true);
$zipF = "$out/pws-weather-$v.zip"; @unlink($zipF);
$run('git archive --worktree-attributes --format=zip -o ' . escapeshellarg($zipF) . ' HEAD');
$z = new ZipArchive(); if ($z->open($zipF) !== true) $die('could not open the zip git made.');
$files = [];
for ($i = 0; $i < $z->numFiles; $i++) { $n = $z->getNameIndex($i); if (str_ends_with($n, '/')) continue; if ($n === 'release.json') $die('the repository must not contain release.json (it is made here).'); $files[$n] = hash('sha256', $z->getFromIndex($i)); }
ksort($files);
$rel = ['v' => $v, 'date' => date('Y-m-d'), 'php_min' => '8.0', 'commit' => $head, 'files' => $files, 'keep' => ['station_config.php', 'modern-assets/js/config.js', '.htaccess', 'admin/.htaccess']];
if (is_string($opt['sql'] ?? null)) { if (!is_file($opt['sql'])) $die('no such file: ' . $opt['sql']); $rel['sql'] = (string)file_get_contents($opt['sql']); }
$z->addFromString('release.json', json_encode($rel, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
$z->close();
$msg = "pws-weather release\n$v\n" . hash_file('sha512', $zipF);
$sig = sodium_crypto_sign_detached($msg, $sk);
if (!sodium_crypto_sign_verify_detached($sig, $msg, base64_decode($pub))) $die('the signature did not check out.');
file_put_contents("$zipF.sig", base64_encode($sig) . "\n");
printf("Built %s (%d files, %.1f MB) and its signature in %s\n", basename($zipF), count($files), filesize($zipF) / 1048576, $out);
if (!empty($opt['dry-run'])) { echo "Dry run: nothing published.\n"; exit(0); }
$notes = is_string($opt['notes'] ?? null) ? '--notes-file ' . escapeshellarg($opt['notes']) : '--generate-notes';
echo $run('gh release create ' . escapeshellarg("v$v") . ' ' . escapeshellarg($zipF) . ' ' . escapeshellarg("$zipF.sig") . ' --target ' . escapeshellarg($head) . ' --title ' . escapeshellarg("Version $v") . " $notes"), "\n";
$run('git fetch --tags --quiet origin');
echo "Published version $v. Sites with the Updates page will see it within 12 hours (or at once with \"Check now\").\n";
