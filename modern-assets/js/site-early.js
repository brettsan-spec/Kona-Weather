/* =============================================================================
   modern-assets/js/site-early.js
   LOAD ORDER: in <head>, right after site-settings.php (which declares SITE) and before the dashboard scripts.
   DECLARES (9): SITE (kept if site-settings.php already set it, else {} = the original layout and look), cardOn, siteOrder, siteNotice, a2hs, alSup,
             SITE_V, siteSend, siteHit (anonymous visitor counts + error reports to hit.php, 2026-12-05)
   NEEDS AT LOAD TIME: nothing (SITE is optional: without PHP or a saved layout the page keeps its original order).
   USES AT RUN TIME: siteHit only: core.js isHome, U; config.js LOC; i18n-early.js LANG (all checked with typeof).
   DOM IDs TOUCHED: sitecss (the <style> it adds); every <section data-card> in <main> (moved by siteOrder); qchip via CSS; the
                    <html> class "light" (look.mode, only when the visitor has never picked a theme); sitenote, sitenotetxt, sitenotex
                    (the header notice, siteNotice(), called by app.js after applyI18n).
   PURPOSE (admin step 2, 2026-12-04): the admin area's card layout. Before the page is drawn, a <style> puts the cards in the saved
            order (CSS order) and hides switched-off cards and header extras, so nothing jumps. siteOrder() (first thing app.js does,
            before the radar iframe exists: moving an iframe reloads it) then moves the cards in the page itself too, so keyboard
            Tab order and screen readers follow the order seen on screen. cardOn(id) lets widgets skip loading data for a hidden card.
            Ids come from site-settings.php, which only passes known ones (admin/lib/site.php SITE_CARDS / SITE_EXTRAS).
            Look (admin step 4): SITE.look.acc = accent shades (CSS variables, see base.css), .font = the --font value, .mode = the
            theme for a visitor who has never chosen one (theme-early.js already applied a saved choice): dark, light, auto =
            the device's light/dark setting, or sun = the Theme chip's Auto by sunrise/sunset (.sun = the station's switch moments); .noauto = the admin switched the Theme chip's Auto (sunrise/sunset) off. Values are checked again here (hex colours, plain font names) before going into CSS.
   ============================================================================= */
var SITE = window.SITE || {};
function cardOn(id) { return !((SITE.cards || {}).off || []).includes(id); }
(() => {
  const c = SITE.cards || {}, css = ['main{grid-auto-flow:row dense}'];   // dense: a smaller card later in the list fills a gap left by a hidden one
  (c.order || []).forEach((id, i) => css.push('[data-card="' + id + '"]{order:' + i + '}'));
  (c.off || []).forEach(id => css.push('[data-card="' + id + '"]{display:none!important}'));
  // The place-picker button and (for a first visit) the welcome bar are drawn from the first paint: the dashboard scripts are `defer`,
  // and showing them later pushed the whole page down 89 + 100 px on phones (audit 2026-12-23). Same test as place-picker.js initPlace(),
  // which removes these two rules (plEarlyOff) and then shows or hides both itself; index.php fills the bar's sentence.
  if (cardOn('places')) {
    css.push('#plbtn[hidden],#plstar[hidden]{display:inline-flex}');   // the star shows at the station too (locked) since 2026-12-25
    const ls = k => { try { return localStorage.getItem(k); } catch (e) { return null; } };   // blocked storage = a first visit
    const q = new URLSearchParams(location.search);
    if (!ls('loc') && !(q.get('lat') && q.get('lon')) && ls('plwelcome') !== 'done') css.push('#plwelcome[hidden]{display:flex}');
  }
  { const h = a2hs(); if (h && h.bar) css.push('#a2bar[hidden]{display:flex}'); }   // drawn from the first paint too; home-screen.js removes this rule
  if (!alSup()) css.push('.alonly{display:none!important}');   // alerts (widgets/alerts.js): switched off here, or this browser can't
  const L = SITE.look || {}, a = L.acc || {}, hx = v => /^#[0-9a-f]{6}$/.test(v || '');
  // "html:root" (more specific than base.css :root, which loads after this <style>)
  if (['d', 't', 'l', 'bh'].every(k => hx(a[k]))) css.push(`html:root{--accd:${a.d};--acct:${a.t};--accl:${a.l};--accb:${a.l};--accbh:${a.bh}}`);
  if (/^[\w '-]{1,60}$/.test(L.font || '')) css.push(`html:root{--font:${L.font}}`);
  let saved = null; try { saved = localStorage.getItem('theme'); } catch (e) {}
  if (saved === 'auto' && L.noauto) { saved = null; document.documentElement.classList.remove('light'); }   // Auto switched off in the admin area: as if never chosen
  // sun (2026-12-09) = Auto by sunrise/sunset for a visitor who never chose: this browser's own 'themesun' (the place it last showed) when it
  // covers now, else the station's moments from site-settings.php (L.sun), else the device setting; app.js themeTick() keeps it right after that
  const dev = () => !!(window.matchMedia && matchMedia('(prefers-color-scheme: light)').matches), cov = s => Array.isArray(s) && s.length && Date.now() >= s[0][0] - 864e5 && Date.now() < s[s.length - 1][1] + 864e5;
  const sunL = () => { let s = null; try { s = JSON.parse(localStorage.getItem('themesun') || 'null'); } catch (e) {} if (!cov(s)) s = L.sun; return cov(s) ? s.some(p => Date.now() >= p[0] && Date.now() < p[1]) : dev(); };
  if (!saved && (L.mode === 'light' || (L.mode === 'auto' && dev()) || (L.mode === 'sun' && sunL()))) document.documentElement.classList.add('light');
  if (SITE.noxw) document.documentElement.classList.add('noxw');   // no Xweather key: hides its credit (.xwonly, overlays.css)
  const st = document.createElement('style'); st.id = 'sitecss'; st.textContent = css.join('\n'); document.head.appendChild(st);
})();
// "Add to Home Screen" help (2026-12-31, widgets/home-screen.js): null = not wanted here, else {bar: show the bar, dots: Share is behind Safari's •••}.
// iPhone / iPad only (an iPad calls itself a Mac, but has a touch screen), not in the installed app, not in another app's built-in browser
// (no "Safari/" in its name: those can't add pages). The bar waits until the first-visit welcome bar is gone: one invitation at a time.
// Version/ and not the iOS number: Safari 26 still reports iOS 18.
function a2hs() {
  const n = navigator, ua = n.userAgent, q = new URLSearchParams(location.search), pv = q.has('a2hs');
  const ls = k => { try { return localStorage.getItem(k); } catch (e) { return null; } };
  const ios = (/iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && n.maxTouchPoints > 1)) && /Safari\//.test(ua) && !/FBA[NV]|Instagram|Line\/|GSA\//.test(ua);
  if (!pv && (!ios || n.standalone || matchMedia('(display-mode:standalone)').matches)) return null;
  const welcome = cardOn('places') && !ls('loc') && !ls('plstart') && !(q.get('lat') && q.get('lon')) && ls('plwelcome') !== 'done';
  const v = +((ua.match(/Version\/(\d+)/) || [])[1] || 0);
  return { bar: pv || (!welcome && ls('a2hs') !== 'done'), dots: pv && !ios ? true : v >= 26 && !/CriOS|FxiOS|EdgiOS/.test(ua) };
}
// Alerts on this device (2026-12-31, widgets/alerts.js): '' = not offered, 'ok', or 'ios' = an iPhone / iPad browser tab, where Apple allows them only in the
// Home Screen app. Needs https, a service worker and the Push API; SITE.alerts = the site's public key, only sent while the owner has alerts on.
function alSup() {
  if (!SITE.alerts || !window.isSecureContext) return '';
  const n = navigator; if ('serviceWorker' in n && 'PushManager' in window && 'Notification' in window) return 'ok';
  const app = n.standalone || matchMedia('(display-mode:standalone)').matches;
  return !app && (/iPhone|iPad|iPod/.test(n.userAgent) || (/Macintosh/.test(n.userAgent) && n.maxTouchPoints > 1)) && /Safari\//.test(n.userAgent) ? 'ios' : '';
}
// Header notice from the admin area (2026-12-05): SITE.notice = {html, kind 'info'|'warn', id, until (ms) | null}, sent only while it
// should show. html is built by admin/lib/site.php notice_html() (everything escaped, then only <b> <i> <u>); checked again here and
// shown as plain text if anything else is in it. Closing it is remembered per notice (localStorage noticeclosed = id).
function siteNotice() {
  const n = SITE.notice, el = document.getElementById('sitenote'), tx = document.getElementById('sitenotetxt'); if (!el || !tx) return;
  let closed = ''; try { closed = localStorage.getItem('noticeclosed') || ''; } catch (e) {}
  if (!n || !n.html || n.id === closed || (n.until && Date.now() >= n.until)) { el.hidden = true; return; }
  if (/<(?!\/?[biu]>)/.test(n.html)) tx.textContent = n.html.replace(/<[^>]*>/g, ''); else tx.innerHTML = n.html;
  el.classList.toggle('snwarn', n.kind === 'warn'); el.hidden = false;
  document.getElementById('sitenotex').onclick = () => { el.hidden = true; try { localStorage.setItem('noticeclosed', n.id); } catch (e) {} };
  if (n.until) { const ms = n.until - Date.now(); if (ms < 2147483647) setTimeout(() => { el.hidden = true; }, ms); }   // end time reached while the page is open
}
// ---- Anonymous counting for the admin's Visitors page (owner's request 2026-12-05; lib/visits.php explains what is kept) ----
// Sent to hit.php on this site (never an outside service). Nothing is sent when the browser asks not to be tracked (Global Privacy
// Control / Do Not Track) or is driven by automation (navigator.webdriver: test tools). sendBeacon survives the page closing.
var SITE_V = (((document.currentScript || {}).src || '').match(/[?&]v=([\w.-]+)/) || [])[1] || '';   // this release's ?v= tag, sent with error reports
function siteSend(o) {
  if (navigator.globalPrivacyControl || navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.webdriver) return;
  try { const b = new Blob([JSON.stringify(o)], { type:'text/plain' }); if (!(navigator.sendBeacon && navigator.sendBeacon('hit.php', b))) fetch('hit.php', { method:'POST', body:b, keepalive:true }).catch(() => {}); } catch (e) {}
}
// kind 'v' = the page was viewed (app.js, a few seconds after start-up, so a remembered place is known); 'p' = the visitor switched
// to another place (place-picker.js setPlace), sent only after the view, so a place opened from a link isn't counted twice.
// Only these choices go: place name + country (never a position), language, units, theme, phone/tablet/computer, the site that linked here.
function siteHit(kind) {
  const pl = typeof isHome === 'function' && !isHome() ? [(LOC.near ? 'Near ' : '') + LOC.name, LOC.country].filter(Boolean).join(', ') : '';
  if (kind === 'p') { if (siteHit.done && pl) siteSend({ t:'p', pl }); return; }
  if (siteHit.done) return; siteHit.done = true;
  const touch = window.matchMedia && matchMedia('(pointer:coarse)').matches, sw = Math.min(screen.width, screen.height);
  let r = ''; try { r = document.referrer ? new URL(document.referrer).hostname : ''; } catch (e) {}
  siteSend({ t:'v', pl, l:typeof LANG === 'string' ? LANG : '', u:typeof U === 'object' ? U.t + ' ' + U.w : '', th:document.documentElement.classList.contains('light') ? 'light' : 'dark',
    dv:touch ? (sw < 600 ? 'phone' : 'tablet') : 'computer', r:r === location.hostname ? '' : r });
}
// Script errors (this site's own files only: browser add-ons and other sites' scripts are ignored), at most 5 different ones per page load
(() => {
  const here = location.origin, seen = new Set();
  const send = (m, s, ln, c) => { const k = m + '|' + s + '|' + ln; if (seen.size >= 5 || seen.has(k)) return; seen.add(k);
    siteSend({ t:'e', m:String(m).slice(0, 300), s:String(s).replace(here, '').replace(/[?#].*$/, ''), ln:ln || 0, c:c || 0, v:SITE_V, l:typeof LANG === 'string' ? LANG : '' }); };
  addEventListener('error', e => { if (e.filename && e.filename.startsWith(here)) send(e.message, e.filename, e.lineno, e.colno); });
  addEventListener('unhandledrejection', e => { const r = e.reason, st = String((r && r.stack) || ''), m = st.match(/(https?:\/\/[^\s)]+?):(\d+):(\d+)/);
    if (m && m[1].startsWith(here)) send('Unhandled promise: ' + ((r && r.message) || r), m[1], +m[2], +m[3]); });
})();
function siteOrder() {
  const m = document.querySelector('main'), ord = (SITE.cards || {}).order || []; if (!m) return;
  ord.forEach(id => { const el = m.querySelector(':scope > [data-card="' + id + '"]'); if (el) m.appendChild(el); });
}
