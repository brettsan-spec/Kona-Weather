<?php
/* =============================================================================
   admin/lib/privacypage.php — the admin page "Privacy" (?p=privacy, 2026-12-31): the name and e-mail address visitors see on privacy.php.
   Kept in admin_data/site.json "priv" (site_clean_priv() in site.php). pp_post() saves; pp_page() = the page.
   ============================================================================= */
require_once __DIR__ . '/site.php';

function pp_post(): never {
  $in = ['name' => trim((string)($_POST['name'] ?? '')), 'email' => trim((string)($_POST['email'] ?? ''))]; $c = site_clean_priv($in);
  $bad = array_keys(array_filter($in, fn($x, $k) => $x !== '' && $c[$k] === '', ARRAY_FILTER_USE_BOTH));
  if ($bad) { $_SESSION['ppin'] = $in + ['bad' => $bad]; flash('Not saved: please check the box marked below.'); go('./?p=privacy'); }
  $s = site_read(); if ($s['priv'] === $c) { flash('Nothing changed.'); go('./?p=privacy'); }
  $s['priv'] = $c; if (!site_save($s)) { flash('Could not save: is admin_data/ writable?'); go('./?p=privacy'); }
  admin_log('Privacy: changed the contact on the privacy page'); flash($c['name'] === '' && $c['email'] === '' ? 'Saved. The privacy page shows no contact now.' : 'Saved. Visitors see it on the privacy page now.'); go('./?p=privacy');
}

function pp_page(): string {
  $s = site_read(); $in = $_SESSION['ppin'] ?? null; unset($_SESSION['ppin']); $v = $in ?? $s['priv']; $bad = $in['bad'] ?? []; $ok = $s['priv']['name'] !== '' && $s['priv']['email'] !== '';
  $f = fn(string $k, string $label, string $attr, string $hint, string $err) => '<div class="stf"><label for="pp' . $k . '">' . $label . '</label><input id="pp' . $k . '" name="' . $k . '" value="' . h($v[$k]) . '" ' . $attr . ' aria-describedby="pp' . $k . 'h"' . (in_array($k, $bad, true) ? ' aria-invalid="true"' : '') . '>'
    . '<span class="ahint" id="pp' . $k . 'h">' . (in_array($k, $bad, true) ? '<span class="aterr">' . $err . '</span> ' : '') . $hint . '</span></div>';
  return '<p class="amuted">Your weather page has a <a href="../privacy.php" target="_blank" rel="noopener">privacy page</a>. It tells visitors what is stored about them, why and for how long, and follows your settings by itself: alerts and feedback are only described while they are on.</p>'
    . '<section class="acard"><h2>Who runs this site <span class="ast ast-' . ($ok ? 'ok">On the page' : 'warn">Not complete') . '</span></h2>'
    . '<p>Privacy rules such as Europe\'s GDPR expect visitors to see who is responsible and how to reach them.</p>'
    . '<form method="post" action="./?p=privacy">' . csrf_field() . '<div class="stgrid">'
    . $f('name', 'Your name', 'maxlength="80" autocomplete="off"', 'Shown to everyone.', 'Up to 80 characters, without &lt; or &gt;.')
    . $f('email', 'Email address', 'type="email" maxlength="200" autocomplete="off" spellcheck="false"', 'Shown to everyone, so use a separate address for the site, not your personal one. Send it a test message first.', 'This doesn\'t look like an email address.')
    . '</div><div class="akfoot"><button class="abtn aprimary" type="submit">Save</button></div></form>'
    . '<p class="ahint">Not in a settings backup or a cloud copy: after a move to a new server, enter it again.</p></section>'
    . '<section class="acard"><h2>Good to know</h2><p>The privacy page describes what this software does. If you add something of your own that collects data (a visitor counter, advertising, a chat box), the page doesn\'t know about it.</p>'
    . '<p>It is a careful description, not legal advice. Rules differ by country, and some (Germany, for example) also expect a postal address on many sites.</p></section>';
}
