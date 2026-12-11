<?php
// Who is really asking? Shared by the per-visitor limit (lib/cache.php) and the admin area's home-network check (admin/lib/admin.php).
// Web-blocked by lib/.htaccess.
//
// Behind Cloudflare (the owner's site, 2026-12-04) every request reaches the NAS from a Cloudflare server, so REMOTE_ADDR is
// Cloudflare's address, not the visitor's: the per-visitor limit was counting whole groups of visitors together. Cloudflare passes the
// real address in the CF-Connecting-IP header, but anyone can send that header, so it is believed ONLY when the request really comes
// from one of Cloudflare's published address ranges (https://www.cloudflare.com/ips/ , checked 2026-12-04; they change rarely).
const CLOUDFLARE_RANGES = ['173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
  '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14',
  '172.64.0.0/13', '131.0.72.0/22', '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
  '2a06:98c0::/29', '2c0f:f248::/32'];
// Addresses that can only come from inside a home network: private IPv4, loopback, IPv6 unique-local / link-local, and
// 100.64.0.0/10 (Tailscale gives its VPN devices addresses there; nothing on the public internet can reach a server from them).
const PRIVATE_RANGES = ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '127.0.0.0/8', '169.254.0.0/16', '100.64.0.0/10',
  '::1/128', 'fc00::/7', 'fe80::/10'];

function ip_in_range(string $ip, string $cidr): bool {
  [$net, $bits] = explode('/', $cidr) + [1 => null];
  $a = @inet_pton($ip); $b = @inet_pton($net);
  if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;      // bad address, or IPv4 against IPv6
  $bits = $bits === null ? strlen($a) * 8 : (int)$bits;
  $full = intdiv($bits, 8); $rest = $bits % 8;
  if (substr($a, 0, $full) !== substr($b, 0, $full)) return false;
  if (!$rest) return true;
  $m = (0xff << (8 - $rest)) & 0xff;
  return (ord($a[$full]) & $m) === (ord($b[$full]) & $m);
}
function ip_in_any(string $ip, array $ranges): bool { foreach ($ranges as $r) if (ip_in_range($ip, $r)) return true; return false; }
function ip_unwrap(string $ip): string { return preg_match('/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', $ip, $m) ? $m[1] : $ip; }   // IPv4 written as IPv6

// Addresses a proxy says it forwarded for: X-Real-IP, every X-Forwarded-For entry, Forwarded "for=", and similar. Anything that isn't a
// plain IP address (e.g. "unknown", or Forwarded's hidden "_name" form) comes back as '' so callers can treat it as "can't tell".
function ip_forwarded(): array {
  $out = [];
  foreach (['HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_TRUE_CLIENT_IP', 'HTTP_X_CLIENT_IP', 'HTTP_X_CLUSTER_CLIENT_IP'] as $h)
    foreach (explode(',', (string)($_SERVER[$h] ?? '')) as $v) { $v = trim($v); if ($v !== '') $out[] = $v; }
  if (preg_match_all('/for=("?)\[?([^;,"\]]+)/i', (string)($_SERVER['HTTP_FORWARDED'] ?? ''), $m)) foreach ($m[2] as $v) $out[] = preg_replace('/:\d+$/', '', $v);
  return array_map(fn($v) => filter_var($v = ip_unwrap($v), FILTER_VALIDATE_IP) ? $v : '', $out);
}

// The address that connected to us: REMOTE_ADDR, or X-Real-IP when a home-network proxy passed it on (Synology's DSM puts its own
// nginx in front of Web Station's Apache, found 2026-12-04).
function ip_peer(): string {
  $r = ip_unwrap((string)($_SERVER['REMOTE_ADDR'] ?? ''));
  $xr = ip_unwrap(trim((string)($_SERVER['HTTP_X_REAL_IP'] ?? '')));
  return $xr !== '' && filter_var($xr, FILTER_VALIDATE_IP) && ip_in_any($r, PRIVATE_RANGES) ? $xr : $r;   // only believed from a proxy inside the home network
}
// Did this request come through Cloudflare, so its CF-* headers can be believed? Either straight from one of Cloudflare's servers, or
// through a Cloudflare Tunnel: cloudflared runs on the home network (the owner's: a Docker container, 172.17.0.2, found 2026-12-11 when
// the Countries list stayed empty and every visitor shared that one address), so the connection is private AND carries CF-Ray. A visitor
// from the internet can't reach the server from a private address, so they can't fake this; a device at home could, but home is trusted.
function via_cloudflare(): bool {
  $p = ip_peer();
  return ip_in_any($p, CLOUDFLARE_RANGES) || (ip_in_any($p, PRIVATE_RANGES) && trim((string)($_SERVER['HTTP_CF_RAY'] ?? '')) !== '');
}
// The visitor's real address: Cloudflare's CF-Connecting-IP when (and only when) the request came through Cloudflare, else the peer.
function client_ip(): string {
  $cf = ip_unwrap(trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '')));
  return $cf !== '' && filter_var($cf, FILTER_VALIDATE_IP) && via_cloudflare() ? $cf : ip_peer();
}

// The visitor's country as Cloudflare sees it (CF-IPCountry, two letters), for the admin's anonymous visitor counts (lib/visits.php).
// Believed only when the connection really came from Cloudflare (directly, or through the home-network proxy), like CF-Connecting-IP.
// '' when unknown (no Cloudflare, "XX" = unknown, "T1" = Tor).
function cf_country(): string {
  $c = strtoupper(trim((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '')));
  return via_cloudflare() && preg_match('/^[A-Z]{2}$/', $c) && $c !== 'XX' && $c !== 'T1' ? $c : '';
}

// True only for a request from the home network: the connection AND every address any proxy says it forwarded for are private,
// and nothing came through Cloudflare (CF-Ray / CF-Connecting-IP, also set by a Cloudflare Tunnel on the NAS). Why this is safe:
// each proxy writes down the address that connected to IT, so a visitor from the internet always leaves a public address in the
// chain (Synology's nginx sets X-Real-IP itself, overwriting a fake one). Fake private entries added by a visitor don't help them,
// because ALL entries must be private. The first version refused any forwarding header at all, which shut out the owner at home,
// since DSM's nginx adds them to every request (2026-12-04). The admin login still applies on top of this.
function request_is_home(): bool {
  $r = ip_unwrap((string)($_SERVER['REMOTE_ADDR'] ?? ''));
  if (!ip_in_any($r, PRIVATE_RANGES)) return false;
  if (!empty($_SERVER['HTTP_CF_RAY']) || !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return false;
  foreach (ip_forwarded() as $ip) if ($ip === '' || !ip_in_any($ip, PRIVATE_RANGES)) return false;
  return true;
}
