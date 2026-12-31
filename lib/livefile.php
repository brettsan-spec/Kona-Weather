<?php
/* =============================================================================
   lib/livefile.php — CumulusMX's live file when it already is somewhere else on this server (2027-01-01, idea from the CumulusMX forum: a site
   beside existing CumulusMX pages shouldn't need the same file sent twice). Web-blocked. For the admin Station page and the setup guide.
   The setting is station.json 'live' (lib/station.php checks its form; '' = the usual data/realtimegauges.txt), read through station_cmx_file().
   The page can't fetch a file outside its own folder, so live.php serves it then (core.js, SITE.station.file).
     live_find()      files like it in the folders around this site: [['path' => as to be saved, 'at' => time], …] newest first, at most 4
     live_check($p)   '' when $p can be used, else what is wrong, in words
   Safety: only a file named realtimegauges.txt can be chosen (station_live_path), and live.php only sends it when it is JSON with a temperature,
   so the setting can't be used to publish another file of the server.
   ============================================================================= */
require_once __DIR__ . '/station.php';

function live_read(string $f): ?array {                               // the reading, or null; one more try, CumulusMX may be writing it at this moment
  for ($i = 0; $i < 2; $i++) {
    if ($i) usleep(120000);
    $j = @is_file($f) && (int)@filesize($f) < 65536 ? json_decode((string)@file_get_contents($f), true) : null;
    if (is_array($j) && isset($j['temp']) && is_scalar($j['temp'])) return $j;
  }
  return null;
}
function live_find(): array {
  $root = str_replace('\\', '/', dirname(__DIR__)); $up = dirname($root); $n = '/realtimegauges.txt'; $o = [];
  // [folder to look in, what the path starts with]: this site's folder (it may be the web space's top folder) and the one above it
  foreach ([[$root, ''], [$up, '../']] as [$d, $pre]) foreach (['', '/*', '/*/data', '/*/web'] as $g)
    foreach (@glob(addcslashes($d, '[]{}*?\\') . $g . $n, GLOB_NOSORT) ?: [] as $f) $o[$pre . substr($f, strlen(rtrim($d, '/')) + 1)] = $f;
  foreach (array_merge(['/opt/CumulusMX/web', '/usr/local/CumulusMX/web', 'C:/CumulusMX/web'], @glob('/home/*/CumulusMX/web', GLOB_NOSORT) ?: []) as $d) $o[$d . $n] = $d . $n;   // CumulusMX itself on this machine
  $own = @realpath("$root/data/realtimegauges.txt"); $r = []; $seen = [];
  foreach ($o as $p => $f) {
    $rp = @realpath($f); if ($rp === false || $rp === $own || isset($seen[$rp])) continue; $seen[$rp] = 1;
    $q = station_live_path($p); if ($q !== null && $q !== '' && live_read($f)) $r[] = ['path' => $q, 'at' => (int)@filemtime($f)];
  }
  usort($r, fn($a, $b) => $b['at'] <=> $a['at']); return array_slice($r, 0, 4);
}
function live_check(string $p): string {
  if ($p === '') return '';
  $f = station_live_full($p); $here = str_replace('\\', '/', dirname(__DIR__)); clearstatcache();
  if (!@is_file($f)) return 'There is no such file, or this site may not look in that folder. This site is in ' . $here . '; a path can start from there, such as ../default/realtimegauges.txt (.. means one folder up).'
    . (ini_get('open_basedir') ? ' Your host only lets it read inside: ' . str_replace(PATH_SEPARATOR, ', ', (string)ini_get('open_basedir')) . '.' : '');
  if (!@is_readable($f)) return 'The file is there, but this site may not read it. Allow reading for the web server.';
  if (!live_read($f)) return 'The file is there, but it holds no readings. It must be the finished file CumulusMX sends, not the template (realtimegaugesT.txt).';
  return '';
}
