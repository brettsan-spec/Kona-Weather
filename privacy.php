<?php
/* =============================================================================
   privacy.php — "Privacy and your data" (2026-12-31, before phone alerts go public): who runs the site, what is stored, why, how long, who else is
   involved and the visitor's rights, as Europe's GDPR (Art. 13) asks. Linked from the footer, the Alerts window and the feedback form. &lang=xx.
   Only what applies HERE is shown: alerts and feedback only while they are on, places only while visitors may pick them, Cloudflare only when this visit
   came through it. The owner's name and address: admin area → Privacy (admin_data/site.json "priv"), never in a file of the project.
   Drawn in PHP, works without JavaScript; privacy.js only brings the language chosen on the weather page. Words: lib/privacy-lang.php.
   KEEP IT TRUE: whoever adds something that stores data about visitors changes this page, its words and PV_DATE. .htaccess says noindex.
   ============================================================================= */
const PV_DATE = '2027-01-02';
require __DIR__ . '/lib/seo.php'; require_once __DIR__ . '/lib/station.php'; require_once __DIR__ . '/lib/clientip.php';
$site = seo_site(); [$l] = seo_lang($site['lang']); $st = seo_station(); $h = 'seo_h';
$raw = json_decode((string)@file_get_contents(__DIR__ . '/admin_data/site.json'), true); $raw = is_array($raw) ? $raw : [];
$off = (array)($raw['cards']['off'] ?? []); $on = fn(string $k): bool => !in_array($k, $off, true); $al = ($raw['alerts']['on'] ?? false) === true;
$who = trim((string)($raw['priv']['name'] ?? '')); $mail = filter_var((string)($raw['priv']['email'] ?? ''), FILTER_VALIDATE_EMAIL) ?: '';
const PV_LANGS = ['ja', 'es', 'fr', 'de', 'it', 'nl', 'zh', 'ko', 'el'];
$words = require __DIR__ . '/lib/privacy-lang.php'; $rw = require __DIR__ . '/lib/reports-lang.php'; $li = array_search($l, PV_LANGS, true);
$tl = function (string $s, array $v = []) use ($words, $rw, $li, $l): string { $t = $li === false ? '' : ($words[$s][$li] ?? $rw[$s][$li] ?? ''); if ($t === '') $t = seo_tl($l, $s); foreach ($v as $k => $x) $t = str_replace('{' . $k . '}', (string)$x, $t); return $t; };
[$y, $m, $d] = array_map('intval', explode('-', PV_DATE)); $MD = $li === false ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] : explode(',', $rw['months of a date'][$li] !== '' ? $rw['months of a date'][$li] : $rw['months'][$li]);
$date = $tl('{d} {M} {y}', ['d' => $d, 'M' => $MD[$m - 1], 'n' => $m, 'y' => $y]);
$ent = fn(string $s): string => implode('', array_map(fn($c) => '&#' . ord($c) . ';', str_split($s)));   // the address as character codes: the simplest address collectors miss it

// [title, what, why, how long]
$I = [['When you open the page', 'Your internet address reaches this site’s server, as with every website. A scrambled form of it is kept. The server may also write an ordinary technical log. If someone tries to open the owner’s private admin area from outside, the address is noted (the last 30).', 'To show the page and to prevent abuse.', 'The scrambled form: about a day.'],
  ['Your settings', 'Your language, units, theme and the places you choose or save are stored by your browser on your own device, not on this site.', 'To remember your choices.', 'Until you delete this site’s data in your browser.']];
if ($on('places')) $I[] = ['Places you look up', 'Weather services receive a rounded position (to about 1 to 10 km), and place-name services receive the name you type. This site asks them for you, so they don’t see your internet address. “Use my location” rounds your position in your browser before it is sent.', 'To show the weather there.', 'The answers are kept for the place, without any link to you.'];
$I[] = ['Page counts', 'Daily totals of language, units, theme, kind of device, browser, country, the place looked at and the site that linked here. To tell visitors apart within one day, a scrambled form of your internet address and browser is used. If part of the page fails, the error message and your browser’s name are sent. If your browser asks not to be tracked, none of this happens.', 'So the owner sees how the site is used and can fix faults.', 'The scrambled form: about a day. The totals: about 13 months. Error messages: until the owner deletes them or newer ones replace them.'];
if ($on('feedback')) $I[] = ['Feedback you send', 'Your message, your email address if you give one, and with it the language, units, theme, place shown, browser, kind of device and country.', 'To read your message and answer it.', 'At most 12 months.'];
if ($al) $I[] = ['Alerts you switch on', 'The address your browser gives for notifications and its two keys, your choices with language and units, when you signed up and last opened the page, which alerts were sent, and whether they arrived. No name, no email, not where you are.', 'To send you the alerts you asked for.', 'Until you switch alerts off. Also deleted after a year without opening the page, or when the address no longer works.'];
$X = []; if (via_cloudflare()) $X[] = 'Cloudflare delivers the pages of this site and sees your internet address.';
if ($al) $X[] = 'The push service of your browser’s maker (Apple, Google, Mozilla or Microsoft) delivers the alerts. It can’t read them.';
if ($on('forecast')) $X[] = 'Windy.com, only if you press the button that shows its map. It then sees your internet address and may store data in your browser.';
$R = ['Under European privacy law (GDPR) and similar laws you can ask to see, correct, delete or receive your data, have its use limited, or object to it. Write to the contact above.'];
if ($al) $R[] = 'Switching alerts off deletes that data at once.';
array_push($R, 'Most of what is stored carries no name, so the owner may not be able to tell which entry is yours.', 'You can also complain to the data protection authority where you live.', 'You don’t have to give any data to see the weather, and nothing is decided about you automatically.');
if ($al || $on('feedback')) $R[] = 'If you are under 16, please ask a parent before you send your email address or switch on alerts.';
$B = $al ? ['Alerts: your consent. You can withdraw it at any time by switching them off.', 'Everything else: the owner’s legitimate interest in running a safe site that works and in answering you.'] : null;
$slot = ['b' => seo_tl($l, 'Use my location')]; $ul = fn(array $a) => '<ul class="pvul">' . implode('', array_map(fn($s) => '<li>' . $h($tl($s, $slot)) . '</li>', $a)) . '</ul>';
header('Vary: Accept-Language'); header('Cache-Control: no-cache'); header('Content-Type: text/html; charset=utf-8'); header('Referrer-Policy: same-origin');
$v = '20270101';
?><!DOCTYPE html>
<html lang="<?= $h(seo_tag($l)) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title><?= $h($tl('Privacy and your data') . ' · ' . seo_tl($l, $st['name'])) ?></title>
<script src="modern-assets/js/privacy.js?v=<?= $v ?>"></script>
<script src="modern-assets/js/theme-early.js?v=<?= $v ?>"></script><script src="site-settings.php"></script><script src="modern-assets/js/site-early.js?v=<?= $v ?>"></script>
<link rel="icon" href="favicon.ico" sizes="16x16 32x32 48x48 256x256"><link rel="icon" href="modern-assets/icons/favicon-<?= seo_season() ?>.svg" type="image/svg+xml">
<link rel="stylesheet" href="modern-assets/css/fonts.css?v=<?= $v ?>"><link rel="stylesheet" href="modern-assets/css/base.css?v=<?= $v ?>"><link rel="stylesheet" href="modern-assets/css/reports.css?v=<?= $v ?>">
</head>
<body class="rp pv">
<div class="rpw">
<header>
  <a class="rpback" href="./"><span aria-hidden="true">←</span> <?= $h($tl('Back to the weather page')) ?></a>
  <h1><?= $h($tl('Privacy and your data')) ?></h1>
  <p class="rpm"><?= $h($tl('What this site stores about you, why, and for how long.')) ?></p>
</header>
<main>
<section class="rpc"><h2><?= $h($tl('In short')) ?></h2><?= $ul(['No cookies, no advertising, no account and no tracking.', 'Your settings stay in your own browser.', 'Nothing is sold or passed on for advertising.']) ?></section>
<section class="rpc"><h2><?= $h($tl('Who runs this site')) ?></h2>
<?php
  if ($who !== '' || $mail !== '') echo '<dl class="pvdl">' . ($who !== '' ? '<div><dt>' . $h($tl('Name')) . '</dt><dd translate="no">' . $h($who) . '</dd></div>' : '') . ($mail !== '' ? '<div><dt>' . $h($tl('Email')) . '</dt><dd translate="no"><a href="' . $ent("mailto:$mail") . '">' . $ent($mail) . '</a></dd></div>' : '') . '</dl>';
  else echo '<p>' . $h($tl('The owner hasn’t entered a contact here yet.')) . '</p>';
  if ($on('feedback')) echo '<p>' . $h($tl('You can also use “Send feedback” at the bottom of the weather page.', ['b' => seo_tl($l, 'Send feedback')])) . '</p>';
?>
</section>
<section class="rpc"><h2><?= $h($tl('What is stored')) ?></h2>
<?php foreach ($I as [$t, $w, $y1, $hl]) echo '<div class="pvit"><h3>' . $h($tl($t)) . '</h3><p>' . $h($tl($w, $slot)) . '</p><dl class="pvdl"><div><dt>' . $h($tl('Why')) . '</dt><dd>' . $h($tl($y1)) . '</dd></div><div><dt>' . $h($tl('How long')) . '</dt><dd>' . $h($tl($hl)) . '</dd></div></dl></div>'; ?>
</section>
<?php if ($X) echo '<section class="rpc"><h2>' . $h($tl('Who else is involved')) . '</h2>' . $ul($X) . '<p>' . $h($tl('These companies can handle data in other countries, such as the USA. Their own privacy policies apply.')) . '</p></section>'; ?>
<section class="rpc"><h2><?= $h($tl('Your rights')) ?></h2><?= $ul($R) ?><h3><?= $h($tl('Legal basis')) ?></h3><?php
  if ($B) echo $ul($B);
  else { $b = (string)preg_replace('/^[^:：]+[:：]\s*/u', '', $tl('Everything else: the owner’s legitimate interest in running a safe site that works and in answering you.')); echo '<p>' . $h(function_exists('mb_substr') ? mb_strtoupper(mb_substr($b, 0, 1)) . mb_substr($b, 1) : ucfirst($b)) . '</p>'; }   // no alerts here: the same sentence without "Everything else:"
?></section>
<p class="rpm"><?= $h($tl('Last changed: {d}', ['d' => $date])) ?></p>
</main>
</div>
</body>
</html>
