<?php
/* =============================================================================
   admin/lib/lang.php — languages and the owner's own translations (admin step 3, 2026-12-04). Web-blocked by admin/lib/.htaccess.
   Used by the admin area (admin/index.php ?p=lang), site-settings.php (which languages are on) and lang-custom.php (the owner's
   wording for one language). Standalone: no admin.php functions here, so the public files can load it safely.
     admin_data/site.json   "lang": { "on": ["en", "ja", …], "def": "en" }     which languages visitors can pick, and the fallback
     admin_data/lang-xx.json { "v": 1, "t": { "English text": "own wording", … } } the owner's changes for language xx; the built-in
                            pack (modern-assets/js/lang/xx.js) stays untouched, so an update of the project never overwrites them.
   For English the "translation" is the owner's own wording of the original text.
   ============================================================================= */

// Must match LANGS / LANG_ALL in modern-assets/js/i18n-early.js (same codes, same order). name = shown in the language's own words.
// hl = the tag for search engines (hreflang, <html lang>) when it isn't the code itself; og = Open Graph locale (lib/seo.php).
const LANG_ALL = [
  'en' => ['name' => 'English',  'en' => 'English', 'og' => 'en_US'],
  'ja' => ['name' => '日本語',    'en' => 'Japanese', 'og' => 'ja_JP'],
  'es' => ['name' => 'Español',  'en' => 'Spanish', 'og' => 'es_ES'],
  'fr' => ['name' => 'Français', 'en' => 'French', 'og' => 'fr_FR'],
  'de' => ['name' => 'Deutsch',  'en' => 'German', 'og' => 'de_DE'],
  'it' => ['name' => 'Italiano', 'en' => 'Italian', 'og' => 'it_IT'],
  'nl' => ['name' => 'Nederlands', 'en' => 'Dutch', 'og' => 'nl_NL'],
  'zh' => ['name' => '繁體中文',  'en' => 'Chinese (traditional)', 'hl' => 'zh-Hant', 'og' => 'zh_TW'],
  'ko' => ['name' => '한국어',    'en' => 'Korean', 'og' => 'ko_KR'],
  'el' => ['name' => 'Ελληνικά', 'en' => 'Greek', 'og' => 'el_GR'],
];
const LANG_MAX_LEN = 1000;         // characters per translation
const LANG_MAX_KEYS = 3000;        // own entries per language (the packs have about 870)
const LANG_CTX_SLOTS = ['wxi' => ['w'], 'wxv' => ['w']];   // slots the page fills although the English has none: forecast.js wxShow() ({w} = the weather word)

function lang_code_ok($l): bool { return is_string($l) && isset(LANG_ALL[$l]); }

// Read a built-in pack (modern-assets/js/lang/xx.js: Object.assign(I18N, { 'English': 'translation', … });) without running it:
// a small reader for single-quoted JS strings that skips // and /* */ comments. English has no pack (returns []).
function lang_pack(string $l): array {
  static $memo = [];
  if (isset($memo[$l])) return $memo[$l];
  $f = dirname(__DIR__, 2) . '/modern-assets/js/lang/' . $l . '.js';
  if ($l === 'en' || !lang_code_ok($l) || !is_file($f)) return $memo[$l] = [];
  $s = (string)file_get_contents($f); $n = strlen($s); $a = strpos($s, 'Object.assign(I18N'); $tok = [];
  $i = $a === false ? false : strpos($s, '{', $a);                       // not the first "{": the header comment mentions {p}
  if ($i === false) return $memo[$l] = [];
  for ($i++; $i < $n; $i++) {
    $c = $s[$i];
    if ($c === '/' && ($s[$i + 1] ?? '') === '/') { $e = strpos($s, "\n", $i); $i = $e === false ? $n : $e; continue; }
    if ($c === '/' && ($s[$i + 1] ?? '') === '*') { $e = strpos($s, '*/', $i + 2); $i = $e === false ? $n : $e + 1; continue; }
    if ($c === "'" || $c === '"') {
      $q = $c; $v = '';
      for ($i++; $i < $n && $s[$i] !== $q; $i++) {
        if ($s[$i] !== '\\') { $v .= $s[$i]; continue; }
        $e = $s[++$i] ?? '';
        if ($e === 'n') $v .= "\n"; elseif ($e === 't') $v .= "\t";
        elseif ($e === 'u' && preg_match('/\G\{?([0-9a-fA-F]{4,6})\}?/', $s, $m, 0, $i + 1)) { $v .= mb_chr_safe(hexdec($m[1])); $i += strlen($m[0]); }
        else $v .= $e;                                                       // \' \" \\ and anything else: the character itself
      }
      $tok[] = ['s', $v]; continue;
    }
    if ($c === ':' || $c === ',') { $tok[] = [$c, '']; continue; }
    if ($c === '}') break;
  }
  $out = [];
  for ($k = 0; $k + 2 < count($tok); $k++) if ($tok[$k][0] === 's' && $tok[$k + 1][0] === ':' && $tok[$k + 2][0] === 's') { $out[$tok[$k][1]] = $tok[$k + 2][1]; $k += 2; }
  return $memo[$l] = $out;
}
function mb_chr_safe(int $cp): string {                                    // works without the mbstring extension
  if ($cp < 0x80) return chr($cp);
  if ($cp < 0x800) return chr(0xC0 | $cp >> 6) . chr(0x80 | $cp & 63);
  if ($cp < 0x10000) return chr(0xE0 | $cp >> 12) . chr(0x80 | $cp >> 6 & 63) . chr(0x80 | $cp & 63);
  return chr(0xF0 | $cp >> 18) . chr(0x80 | $cp >> 12 & 63) . chr(0x80 | $cp >> 6 & 63) . chr(0x80 | $cp & 63);
}
// Every English text the packs know, in Japanese-pack order (the most complete, grouped by card), then any extras of other packs
function lang_keys(): array {
  $k = array_keys(lang_pack('ja'));
  foreach (array_keys(LANG_ALL) as $l) if ($l !== 'ja') foreach (array_keys(lang_pack($l)) as $x) $k[] = $x;
  return array_values(array_unique($k));
}
// 'uv|Low' → ['uv', 'Low']: some words are translated differently depending on where they appear (core.js tlc)
function lang_split(string $key): array { return preg_match('/^([a-z0-9]{1,8})\|(.+)$/s', $key, $m) ? [$m[1], $m[2]] : ['', $key]; }
function lang_len(string $s): int { return (int)preg_match_all('/./su', $s); }
function mb_substr_safe(string $s, int $n): string { return preg_match('/^.{0,' . $n . '}/su', $s, $m) ? $m[0] : ''; }   // first n characters, without mbstring

// Is this own wording safe and usable? '' = fine, else the reason in plain words. The page puts some texts into HTML, so the
// characters < > & " are allowed only where the English text itself has them; {slots} must be ones the page fills in.
function lang_check(string $key, string $tr): string {
  [$ctx, $en] = lang_split($key);
  if (trim($tr) === '') return 'It is empty.';
  if (!preg_match('//u', $tr)) return 'It has characters the page cannot show.';
  if (lang_len($tr) > LANG_MAX_LEN) return 'It is too long (over ' . LANG_MAX_LEN . ' characters).';
  if (preg_match('/[\x00-\x1F\x7F]/', $tr)) return 'Remove the line breaks or tabs.';
  $bad = array_values(array_filter(['<', '>', '&', '"'], fn($c) => str_contains($tr, $c) && !str_contains($en, $c)));
  if ($bad) return 'Remove ' . implode(' ', $bad) . ': the English text has no such character here, and the page could read it as code.' . (in_array('"', $bad, true) ? ' Use other quotation marks, such as “ ” or 「 」.' : '') . (in_array('&', $bad, true) ? ' Write the word "and" instead of &.' : '');
  preg_match_all('/\{(\w+)\}/', $en, $a); preg_match_all('/\{(\w+)\}/', $tr, $b);
  $extra = array_diff(array_unique($b[1]), $a[1], LANG_CTX_SLOTS[$ctx] ?? []);
  if ($extra) return '{' . implode('}, {', $extra) . '} is not in the English text, so the page has nothing to put there.';
  return '';
}
// Slots of the English the own wording leaves out (allowed, but the value then never shows)
function lang_missing(string $key, string $tr): array {
  [, $en] = lang_split($key); preg_match_all('/\{(\w+)\}/', $en, $a); preg_match_all('/\{(\w+)\}/', $tr, $b);
  return array_values(array_diff(array_unique($a[1]), $b[1]));
}
// The owner's own wording for one language, re-checked on every read (the file could have been edited by hand)
function lang_custom_read(string $file): array {
  $j = is_file($file) ? json_decode((string)@file_get_contents($file), true) : null; $out = [];
  foreach ((array)($j['t'] ?? []) as $k => $v) if (is_string($k) && is_string($v) && $k !== '' && strlen($k) <= 4000 && lang_check($k, $v) === '') $out[$k] = $v;
  return array_slice($out, 0, LANG_MAX_KEYS, true);
}

// Which languages are on, and the default. Fresh install / nothing saved: all on, English default.
function site_clean_lang($l): array {
  $on = array_values(array_filter(array_keys(LANG_ALL), fn($c) => in_array($c, (array)($l['on'] ?? array_keys(LANG_ALL)), true)));
  if (!$on) $on = array_keys(LANG_ALL);
  $def = (string)($l['def'] ?? 'en');
  if (!in_array($def, $on, true)) $def = in_array('en', $on, true) ? 'en' : $on[0];
  return ['on' => $on, 'def' => $def];
}
