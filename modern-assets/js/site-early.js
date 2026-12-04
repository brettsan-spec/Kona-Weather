/* =============================================================================
   modern-assets/js/site-early.js
   LOAD ORDER: in <head>, right after site-settings.php (which declares SITE) and before the dashboard scripts.
   DECLARES (4): SITE (kept if site-settings.php already set it, else {} = the original layout and look), cardOn, siteOrder, siteNotice
   NEEDS AT LOAD TIME: nothing (SITE is optional: without PHP or a saved layout the page keeps its original order).
   USES AT RUN TIME: nothing.
   DOM IDs TOUCHED: sitecss (the <style> it adds); every <section data-card> in <main> (moved by siteOrder); qchip via CSS; the
                    <html> class "light" (look.mode, only when the visitor has never picked a theme); sitenote, sitenotetxt, sitenotex
                    (the header notice, siteNotice(), called by app.js after applyI18n).
   PURPOSE (admin step 2, 2026-12-04): the admin area's card layout. Before the page is drawn, a <style> puts the cards in the saved
            order (CSS order) and hides switched-off cards and header extras, so nothing jumps. siteOrder() (first thing app.js does,
            before the radar iframe exists: moving an iframe reloads it) then moves the cards in the page itself too, so keyboard
            Tab order and screen readers follow the order seen on screen. cardOn(id) lets widgets skip loading data for a hidden card.
            Ids come from site-settings.php, which only passes known ones (admin/lib/site.php SITE_CARDS / SITE_EXTRAS).
            Look (admin step 4): SITE.look.acc = accent shades (CSS variables, see base.css), .font = the --font value, .mode = the
            theme for a visitor who has never chosen one (theme-early.js already applied a saved choice): dark, light, or auto =
            the device's light/dark setting. Values are checked again here (hex colours, plain font names) before going into CSS.
   ============================================================================= */
var SITE = window.SITE || {};
function cardOn(id) { return !((SITE.cards || {}).off || []).includes(id); }
(() => {
  const c = SITE.cards || {}, css = ['main{grid-auto-flow:row dense}'];   // dense: a smaller card later in the list fills a gap left by a hidden one
  (c.order || []).forEach((id, i) => css.push('[data-card="' + id + '"]{order:' + i + '}'));
  (c.off || []).forEach(id => css.push('[data-card="' + id + '"]{display:none!important}'));
  const L = SITE.look || {}, a = L.acc || {}, hx = v => /^#[0-9a-f]{6}$/.test(v || '');
  // "html:root" (more specific than base.css :root, which loads after this <style>)
  if (['d', 't', 'l', 'bh'].every(k => hx(a[k]))) css.push(`html:root{--accd:${a.d};--acct:${a.t};--accl:${a.l};--accb:${a.l};--accbh:${a.bh}}`);
  if (/^[\w '-]{1,60}$/.test(L.font || '')) css.push(`html:root{--font:${L.font}}`);
  let saved = null; try { saved = localStorage.getItem('theme'); } catch (e) {}
  if (!saved && (L.mode === 'light' || (L.mode === 'auto' && window.matchMedia && matchMedia('(prefers-color-scheme: light)').matches))) document.documentElement.classList.add('light');
  const st = document.createElement('style'); st.id = 'sitecss'; st.textContent = css.join('\n'); document.head.appendChild(st);
})();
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
function siteOrder() {
  const m = document.querySelector('main'), ord = (SITE.cards || {}).order || []; if (!m) return;
  ord.forEach(id => { const el = m.querySelector(':scope > [data-card="' + id + '"]'); if (el) m.appendChild(el); });
}
