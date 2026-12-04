<?php
/* =============================================================================
   lib/secrets.php — API keys (admin step 5, 2026-12-04). Web-blocked by lib/.htaccess.
   A key saved in the admin area (Keys page) is kept as plain data in admin_data/keys.json (web-blocked, file 0600, never PHP);
   otherwise the gitignored config file's value is used, so an existing setup keeps working without the admin area.
     secrets_apply('xweather', $cfg)  → $cfg with client_id / client_secret from the admin area where set
     secrets_apply('windy', $cfg)     → $cfg with api_key from the admin area where set
   Only these fields; everything else in the config files (place, roadPlace, exclude…) stays there. Nothing here ever prints a key.
   ============================================================================= */
const SECRET_FIELDS = ['xweather' => ['client_id', 'client_secret'], 'windy' => ['api_key']];

function secrets_file(): string { return dirname(__DIR__) . '/admin_data/keys.json'; }
function secrets_admin(bool $fresh = false): array {
  static $j = null;
  if ($j === null || $fresh) { $f = secrets_file(); $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null; $j = is_array($d) ? $d : []; }
  return $j;
}
function secrets_apply(string $svc, array $cfg): array {
  foreach (SECRET_FIELDS[$svc] ?? [] as $k) { $v = secrets_admin()[$svc][$k] ?? null; if (is_string($v) && $v !== '') $cfg[$k] = $v; }
  return $cfg;
}
