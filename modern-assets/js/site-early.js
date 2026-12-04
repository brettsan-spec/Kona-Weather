/* =============================================================================
   modern-assets/js/site-early.js
   LOAD ORDER: in <head>, right after site-settings.php (which declares SITE) and before the dashboard scripts.
   DECLARES (3): SITE (kept if site-settings.php already set it, else {} = the original layout), cardOn, siteOrder
   NEEDS AT LOAD TIME: nothing (SITE is optional: without PHP or a saved layout the page keeps its original order).
   USES AT RUN TIME: nothing.
   DOM IDs TOUCHED: sitecss (the <style> it adds); every <section data-card> in <main> (moved by siteOrder); qchip via CSS.
   PURPOSE (admin step 2, 2026-12-04): the admin area's card layout. Before the page is drawn, a <style> puts the cards in the saved
            order (CSS order) and hides switched-off cards and header extras, so nothing jumps. siteOrder() (first thing app.js does,
            before the radar iframe exists: moving an iframe reloads it) then moves the cards in the page itself too, so keyboard
            Tab order and screen readers follow the order seen on screen. cardOn(id) lets widgets skip loading data for a hidden card.
            Ids come from site-settings.php, which only passes known ones (admin/lib/site.php SITE_CARDS / SITE_EXTRAS).
   ============================================================================= */
var SITE = window.SITE || {};
function cardOn(id) { return !((SITE.cards || {}).off || []).includes(id); }
(() => {
  const c = SITE.cards || {}, css = ['main{grid-auto-flow:row dense}'];   // dense: a smaller card later in the list fills a gap left by a hidden one
  (c.order || []).forEach((id, i) => css.push('[data-card="' + id + '"]{order:' + i + '}'));
  (c.off || []).forEach(id => css.push('[data-card="' + id + '"]{display:none!important}'));
  const st = document.createElement('style'); st.id = 'sitecss'; st.textContent = css.join('\n'); document.head.appendChild(st);
})();
function siteOrder() {
  const m = document.querySelector('main'), ord = (SITE.cards || {}).order || []; if (!m) return;
  ord.forEach(id => { const el = m.querySelector(':scope > [data-card="' + id + '"]'); if (el) m.appendChild(el); });
}
