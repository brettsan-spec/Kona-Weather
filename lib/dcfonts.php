<?php
/* =============================================================================
   lib/dcfonts.php — the Japanese, Korean and Chinese fonts for the Discord pictures, as an optional add-on (owner's request 2026-12-18:
   one small download of the site instead of one with and one without them). Web-blocked by lib/.htaccess. Used by lib/discord.php and the
   admin Discord page ("Install the fonts").
   Everything else the pictures need (Manrope for Latin letters, Inter for Greek, the icons: ~0.3 MB) is part of every download. These six
   files are ~14 MB, so release zips leave them out (.gitattributes export-ignore); they stay in Git and go to the owner's NAS as before.
   Looked for in lib/discord/ (Git copies) first, then in admin_data/discord-fonts/ (where the button puts them: always writable, and
   updates of the site never touch it).
   Safety: each file's SHA-256 is written here, and this file is itself part of a signed release, so a changed download is refused
   without a second signature. They come from one fixed GitHub release (DC_FONT_TAG, made once by tools/make_release.php --fonts; it is
   marked as a pre-release, so the Updates page never takes it for a new version of the site).
   New or changed fonts: new sizes and hashes here + a new number in DC_FONT_TAG, then --fonts again.
     dc_font($n)          full path of one font, '' when it isn't here (or is the wrong size: a copy that was cut short)
     dc_fonts_ok()        are all six here?      dc_fonts_own()  do they come with the site's own files (a Git copy)?
     dc_fonts_install()   downloads the missing ones → [ok, message]; after a failure the next try goes on where it stopped
     dc_cjk($s)           does the text have letters that need these fonts?
   ============================================================================= */
require_once __DIR__ . '/release.php';                               // rel_fetch(), REL_DL_PREFIX
const DC_FONT_TAG = 'discord-fonts-1';
const DC_FONT_FILES = [                                              // file => [bytes, sha256]
  'noto-ja-500.ttf' => [2276180, 'e65fef020a3162f9625098ac5e8734ea77cad747ee35f0c70ee3e67f738c449d'],
  'noto-ja-800.ttf' => [2276412, '23ea17722b12fbd53c95af6e79fb01d4e90a64a9186677e4bfae035174bbc845'],
  'noto-ko-500.ttf' => [2580236, '707be27729f261301686f75b26c903e68c14a5d3fd583e8f69df8091628d02d1'],
  'noto-ko-800.ttf' => [2584300, 'dd30bcb05a6f72d3c2657798f7c65d745ec3e31524d384d0af9e297b246feaba'],
  'noto-zh-500.ttf' => [2035172, '2b5ec772f30c1cab935f86299a408ac6a9f86b241678b7428f9c8e3956490939'],
  'noto-zh-800.ttf' => [2036136, 'fc1fd0d3eb42cebfa7dd4077f3488a28a53bc04f615392f3c5711edd1ab01894'],
];
const DC_CJK = ['ja', 'zh', 'ko'];                                   // the languages whose pictures need them

function dc_font_dir(): string { return dirname(__DIR__) . '/admin_data/discord-fonts'; }
function dc_font(string $n): string {
  static $c = []; if (!empty($c[$n])) return $c[$n];
  foreach ([__DIR__ . '/discord', dc_font_dir()] as $d) if (is_file("$d/$n") && filesize("$d/$n") === (DC_FONT_FILES[$n][0] ?? -1)) return $c[$n] = "$d/$n";
  return '';
}
function dc_fonts_ok(): bool { foreach (DC_FONT_FILES as $n => $_) if (dc_font($n) === '') return false; return true; }
function dc_fonts_own(): bool { foreach (DC_FONT_FILES as $n => $_) if (!is_file(__DIR__ . "/discord/$n")) return false; return true; }
function dc_cjk(string $s): bool { return (bool)preg_match('/[\x{1100}-\x{11FF}\x{2E80}-\x{9FFF}\x{AC00}-\x{D7AF}\x{F900}-\x{FAFF}\x{FF00}-\x{FFEF}]/u', $s); }
function dc_fonts_install(): array {
  $dir = dc_font_dir();
  if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return [false, 'Could not make the folder admin_data/discord-fonts/. Is admin_data/ writable?'];
  ignore_user_abort(true); $new = 0;
  foreach (DC_FONT_FILES as $n => [$size, $sha]) {
    if (dc_font($n) !== '') continue;
    @set_time_limit(120);
    [$st, $b] = rel_fetch(REL_DL_PREFIX . DC_FONT_TAG . "/$n", $size);
    $got = $new ? " Files already here are kept ($new new); press the button again to go on." : ' Nothing was changed.';
    if ($st !== 200 || !is_string($b) || $b === '') return [false, 'Could not download the fonts from GitHub (' . ($st === 404 ? 'they are not published there, or not for everyone yet' : ($st && $st !== 200 ? "it answered $st" : 'no complete answer')) . ').' . $got];
    if (strlen($b) !== $size || !hash_equals($sha, hash('sha256', $b))) return [false, 'A downloaded file is not the one this site expects, so it was thrown away. Try again later.' . $got];
    $t = "$dir/$n.tmp" . bin2hex(random_bytes(3));
    if (@file_put_contents($t, $b) !== $size || !@rename($t, "$dir/$n")) { @unlink($t); return [false, 'Could not save a font in admin_data/discord-fonts/: is there enough free space (14 MB), and is the folder writable?' . $got]; }
    @chmod("$dir/$n", 0644); $new++;
  }
  return [true, $new ? 'The fonts are installed. Pictures in Japanese, Korean and Chinese work from now on.' : 'The fonts were already here.'];
}
