<?php
/* =============================================================================
   lib/rxcheck.php — how well a Davis console hears its outdoor transmitter, asked through a WiFiLogger (owner's request 2026-12-29).
   Web-blocked by lib/.htaccess. Why: with the Station link as the source the logger's messages say nothing about reception, which
   CumulusMX used to report. The console counts it itself and answers Davis's own question RXCHECK (read-only, changes nothing) on the
   logger's TCP port 22222: "14728 185 0 661 101" = packets received, missed, re-synchronisations, most in a row, CRC errors, all since
   the console's midnight.
   Only ONE program at a time can use that port, and (logger setting TCP Port = Pause) the logger rests while somebody is connected:
     - so we connect for a few seconds every 15 minutes only; measured 2026-12-29: no gap in uploads every 5 s
     - never while the source isn't 'link', and never while CumulusMX still uploads its live file (rx_cmx): the two would fight over the port
   Used by tools/every_minute.php (rx_run), lib/health.php (console details, overlap warning), the admin Station link and Status pages.
   Files (admin_data/): logger.json {ip} = the setting (home-network IPv4 only, port fixed, so it can't be pointed at the internet);
   rxcheck.json {try, at (last answer), v [received, missed, resyncs, most in a row, crc], err, n (failures in a row)}
   ============================================================================= */
require_once __DIR__ . '/station.php';

const RX_EVERY = 900;           // seconds between questions
const RX_FAILS = 3;             // questions in a row without an answer before it counts as a problem (about 45 min)
const RX_CMX = 600;             // CumulusMX's live file younger than this = CumulusMX is running

function rx_path(string $n): string { return dirname(__DIR__) . '/admin_data/' . $n; }
function rx_rd(string $n): array { $j = json_decode((string)@file_get_contents(rx_path($n)), true); return is_array($j) ? $j : []; }
function rx_wr(string $n, array $v): bool {
  $f = rx_path($n); $t = $f . '.' . getmypid() . '.tmp';
  if (@file_put_contents($t, json_encode($v)) === false || !@rename($t, $f)) { @unlink($t); return false; }
  @chmod($f, 0644); if (function_exists('posix_geteuid') && posix_geteuid() === 0) @chown($f, (int)@fileowner(dirname($f)));   // written by the task as root: the web pages must read it, and the folder's owner needn't be the web server's user (hence 0644, 2026-12-30; no secrets, admin_data/ is web-blocked)
  return true;
}
// A home-network IPv4 address (10.x, 172.16-31.x, 192.168.x), else ''
function rx_ip(string $s): string {
  $s = trim($s); if (!filter_var($s, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) return '';
  return preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $s) ? $s : '';
}
function rx_set(): string { return rx_ip((string)(rx_rd('logger.json')['ip'] ?? '')); }

// CumulusMX runs although the site reads the station itself: the time of its newest live file, else 0
function rx_cmx(): int {
  if (!STATION_LIVE || STATION_SRC !== 'link') return 0;
  $f = dirname(__DIR__) . '/data/realtimegauges.txt'; clearstatcache(true, $f); $m = is_file($f) ? (int)filemtime($f) : 0;
  return $m > time() - RX_CMX ? $m : 0;
}

// Ask once: ['v' => five numbers] or ['err' => 'connect' | 'silent' | 'odd']. At most about 10 seconds
function rx_ask(string $ip, int $port = 22222): array {
  $s = @fsockopen($ip, $port, $no, $str, 3); if (!$s) return ['err' => 'connect'];
  stream_set_blocking($s, false);
  $read = function (string $re, float $sec) use ($s): array {
    $b = ''; $end = microtime(true) + $sec;
    while (($left = $end - microtime(true)) > 0) {
      $r = [$s]; $w = $e = null; if (!@stream_select($r, $w, $e, 0, (int)min(200000, $left * 1e6))) continue;
      $x = fread($s, 512); if ($x === false || ($x === '' && feof($s))) break;
      $b .= $x; if (strlen($b) > 4096) break; if (preg_match($re, $b, $m)) return [$m, $b];
    }
    return [null, $b];
  };
  $out = ['err' => 'silent'];
  for ($i = 0; $i < 3; $i++) {                                          // Davis: a line feed wakes the console, up to three tries
    if (@fwrite($s, "\n") === false) break; if (!$read('/\n\r/', 1.2)[0]) continue;
    @fwrite($s, "RXCHECK\n"); [$m, $b] = $read('/OK\s+(\d{1,6}) (\d{1,6}) (\d{1,6}) (\d{1,6}) (\d{1,6})\s/', 3.0);
    $out = $m ? ['v' => array_map('intval', array_slice($m, 1))] : ['err' => trim($b) === '' ? 'silent' : 'odd']; break;
  }
  @fclose($s); return $out;
}
// Ask now and keep the answer; one question at a time (the task and the admin page's button). null = somebody else is asking
function rx_now(string $ip): ?array {
  $lf = rx_path('rxcheck.lock'); $lk = @fopen($lf, 'c') ?: @fopen($lf, 'r'); if ($lk && !flock($lk, LOCK_EX | LOCK_NB)) return null;
  $a = rx_ask($ip); $S = rx_rd('rxcheck.json'); $S['try'] = time();
  if (isset($a['v'])) $S = ['try' => time(), 'at' => time(), 'v' => $a['v'], 'err' => '', 'n' => 0]; else { $S['err'] = $a['err']; $S['n'] = ($S['n'] ?? 0) + 1; }
  rx_wr('rxcheck.json', $S); return $a;
}
// The every-minute task's part
function rx_run(bool $v = false): void {
  $ip = rx_set(); if ($ip === '' || !STATION_LIVE || STATION_SRC !== 'link') return;
  if (time() - (int)(rx_rd('rxcheck.json')['try'] ?? 0) < RX_EVERY - 20) return;
  if (rx_cmx()) { if ($v) echo "reception: not asked, CumulusMX is running\n"; return; }
  $a = rx_now($ip); if ($v) echo 'reception: ' . ($a === null ? 'busy' : (isset($a['v']) ? implode(' ', $a['v']) : 'no answer (' . $a['err'] . ')')) . "\n";
}
// Why the last question failed, in words ('' = it didn't)
function rx_why(array $S): string {
  if (empty($S['err'])) return '';
  $new = rx_ip((string)(rx_rd('push-in.json')['ip'] ?? '')); $ip = rx_set();
  if ($new !== '' && $ip !== '' && $new !== $ip) return "The logger now has another address on your home network: $new instead of $ip. Save the new one on the Station link page.";
  return ['connect' => 'The logger didn\'t accept the connection. Another program (such as CumulusMX or WeatherLink) may be connected to it, or this server can\'t reach it.',
    'silent' => 'The logger accepted the connection, but the console didn\'t answer. Another program (such as CumulusMX or WeatherLink) may be using it.'][$S['err']] ?? 'The console\'s answer wasn\'t understood. It is asked again in 15 minutes.';
}
// The last answer while it is fresh (an hour), else null
function rx_last(): ?array { $S = rx_rd('rxcheck.json'); return rx_set() !== '' && !empty($S['v']) && time() - (int)($S['at'] ?? 0) < 3600 ? $S : null; }
