<?php
/* =============================================================================
   lib/secrets.php — API keys (admin step 5, 2026-12-04). Web-blocked by lib/.htaccess.
   A key saved in the admin area (Keys page) is kept as plain data in admin_data/keys.json (web-blocked, file 0600, never PHP);
   otherwise the gitignored config file's value is used, so an existing setup keeps working without the admin area.
     secrets_apply('xweather', $cfg)  → $cfg with client_id / client_secret from the admin area where set
     secrets_apply('windy', $cfg)     → $cfg with api_key from the admin area where set
     db_cfg('stats'|'cache')          → the login for the history / cache database: {dsn, user, pass, debug, salt?, src 'here'|'file'} or null.
                                        Typed on the setup guide's Connect screen or the Database page (2026-12-16; kept in the same keys.json),
                                        else from stats_config.php / cache_config.php. EVERY reader of a database login goes through it.
   Only these fields; everything else in the config files (place, roadPlace, exclude…) stays there. Nothing here ever prints a key.
   ============================================================================= */
const SECRET_FIELDS = ['xweather' => ['client_id', 'client_secret'], 'windy' => ['api_key']];

const DB_FILES = ['stats' => ['stats_config.php', 'STATS_API'], 'cache' => ['cache_config.php', 'CACHE_API']];
const DB_HOST_RE = '/^[A-Za-z0-9._-]{1,120}(:\d{1,5})?$/';                    // "localhost", "192.168.1.5:3307"; nothing that could add to the dsn
const DB_NAME_RE = '/^[A-Za-z0-9_$-]{1,64}$/';

function db_dsn(array $a): string { [$h, $p] = explode(':', $a['host'] . ':', 3); return "mysql:host=$h;" . ($p !== '' ? "port=$p;" : '') . "dbname={$a['name']};charset=utf8mb4"; }
// The weather HISTORY's database (2026-12-27): ours (cache database, tables Monthly / Dayfile written by lib/histlog.php) while the Station
// page's source is 'link' (the station sends directly), else CumulusMX's. Every reader of Monthly / Dayfile goes through this.
function db_hist(): ?array { return defined('STATION_SRC') && STATION_SRC === 'link' ? db_cfg('cache') : db_cfg('stats'); }
function db_cfg(string $w): ?array {
  $a = secrets_admin()["db_$w"] ?? null;
  if (is_array($a) && preg_match(DB_HOST_RE, (string)($a['host'] ?? '')) && preg_match(DB_NAME_RE, (string)($a['name'] ?? '')) && (string)($a['user'] ?? '') !== '')
    return ['dsn' => db_dsn($a), 'user' => (string)$a['user'], 'pass' => (string)($a['pass'] ?? ''), 'debug' => false, 'src' => 'here'];
  [$file, $guard] = DB_FILES[$w]; $f = dirname(__DIR__) . "/$file"; if (!is_file($f)) return null;
  if (!defined($guard)) define($guard, true);
  try { $c = require $f; } catch (Throwable $e) { return null; }
  return is_array($c) && isset($c['dsn']) ? ['src' => 'file', 'user' => (string)($c['user'] ?? ''), 'pass' => (string)($c['pass'] ?? '')] + $c : null;
}
function secrets_file(): string { return dirname(__DIR__) . '/admin_data/keys.json'; }
function secrets_admin(bool $fresh = false): array {
  static $j = null;
  if ($j === null || $fresh) { $f = secrets_file(); $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; $j = is_array($d) ? $d : []; }
  return $j;
}
// The point Xweather is asked about: the station, or the 'place' line in xweather_config.php. A line left over from another station (more than
// 25 km from the place saved on the admin Station page) is ignored, or the page would show one town's name with another town's forecast (2026-12-16).
function xw_place(array $cfg): string {
  $p = trim((string)($cfg['place'] ?? '')); if ($p === '') return STATION_PLACE;
  if (STATION_SAVED && preg_match('/^(-?[\d.]+),\s*(-?[\d.]+)$/', $p, $m)
    && hypot((float)$m[1] - STATION_LAT, ((float)$m[2] - STATION_LON) * cos(STATION_LAT * M_PI / 180)) * 111.2 > 25) return STATION_PLACE;
  return $p;
}
// Is there a usable Xweather key? The page is told when there is none (site_public 'noxw'), so it doesn't ask for things that can't come
function secrets_xw_set(): bool {
  $f = dirname(__DIR__) . '/xweather_config.php'; $c = secrets_apply('xweather', is_file($f) ? (array)(require $f) : []);
  $id = (string)($c['client_id'] ?? ''); $s = (string)($c['client_secret'] ?? '');
  return $id !== '' && $s !== '' && strpos($id . $s, 'PASTE') === false;
}
function secrets_apply(string $svc, array $cfg): array {
  foreach (SECRET_FIELDS[$svc] ?? [] as $k) { $v = secrets_admin()[$svc][$k] ?? null; if (is_string($v) && $v !== '') $cfg[$k] = $v; }
  return $cfg;
}
