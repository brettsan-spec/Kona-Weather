<?php
// Removes everything this site has saved from one Windy station, for when its operator asks to be removed (Windy's condition, email
// 2026-12-02). Command line only:   php /volume1/web/pws/tools/windy_purge.php <station id>
// Steps for a removal request (also in documentation/installation-guide.md):
//   1. add the id to 'exclude' in windy_config.php  -> pws.php never shows it again and tools/build_windy.php leaves it out of the list
//   2. run this script                               -> deletes the saved readings and any saved "nearest station" answers that name it
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$id = (string)($argv[1] ?? '');
if (!preg_match('/^[A-Za-z0-9_-]{3,40}$/', $id)) { fwrite(STDERR, "usage: php windy_purge.php <station id>\n"); exit(1); }
require dirname(__DIR__) . '/lib/cache.php';
$n = 0;
if ($db = cache_db()) {
  $s = $db->prepare("DELETE FROM api_cache WHERE k LIKE ? OR (k LIKE 'windy:near:%' AND body LIKE ?)");
  $s->execute(['windy:obs:' . $id . ':%', '%' . $id . '%']); $n += $s->rowCount();
}
// Files are only used when the database is unreachable; readings are saved under one key per day, the answers mention the id
$dir = dirname(__DIR__) . '/xw_cache';
if (is_dir($dir)) {
  for ($i = -2; $i <= 9; $i++) { $f = "$dir/c_" . md5("windy:obs:$id:" . date('Y-m-d', time() - $i * 86400)) . '.json'; if (is_file($f) && @unlink($f)) $n++; }
  foreach (glob("$dir/c_*.json") ?: [] as $f) { $b = (string)@file_get_contents($f); if (strpos($b, 'windy.com/station/pws-' . $id) !== false && @unlink($f)) $n++; }
}
echo "windy_purge: removed $n saved item(s) for station $id. Make sure it is also listed in 'exclude' in windy_config.php.\n";
