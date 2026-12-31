/* =============================================================================
   modern-assets/js/widgets/home-screen.js
   LOAD ORDER: 20e of 21   (after widgets/feedback.js, before app.js)
   PURPOSE: "Add to Home Screen" help on an iPhone or iPad (owner's request 2026-12-31: there is no install button in Safari and Apple gives
            pages no way to offer one, so people don't find it). A closable bar #a2bar under the header + a link in the footer (#a2ft, always
            there on these devices) open the dialog #a2dlg with the three steps. Whether they show is decided by a2hs() in site-early.js,
            which also draws the bar from the first paint so the page doesn't jump; never inside the installed app. Android and
            computers have their browser's own install button. ?a2hs=1 previews it on any device. Closing the bar is remembered (localStorage a2hs=done).
   DECLARES (2): a2Open, a2Done
   NEEDS AT LOAD TIME (must already be loaded): core.js: $, store;  site-early.js: a2hs
   USES AT RUN TIME (from other files): none
   DOM IDs TOUCHED: sitecss (drops the early #a2bar rule), a2bar, a2how, a2x, a2ft, a2fb, a2dlg, a2new, a2old, a2dx, a2ok
   ============================================================================= */
function a2Done() { store.set('a2hs', 'done'); $('a2bar').hidden = true; }
function a2Open(e) {
  const d = $('a2dlg'), from = e.currentTarget; if (d.open) return;
  d.showModal();
  d.addEventListener('close', () => (from.offsetParent ? from : $('a2fb')).focus({ preventScroll:true }), { once:true });
}
(() => {
  const h = a2hs(), d = $('a2dlg'), st = $('sitecss');
  if (st) st.textContent = st.textContent.replace('#a2bar[hidden]{display:flex}', '');   // from here on the bar's own `hidden` decides
  if (!h || !d || typeof d.showModal !== 'function') return;
  $('a2bar').hidden = !h.bar; $('a2ft').hidden = false;
  $('a2new').hidden = !h.dots; $('a2old').hidden = h.dots;   // Safari 26 hides Share behind its ••• button
  $('a2how').addEventListener('click', a2Open); $('a2fb').addEventListener('click', a2Open);
  $('a2x').addEventListener('click', a2Done);
  const shut = () => d.close(); $('a2dx').addEventListener('click', shut); $('a2ok').addEventListener('click', shut);
  d.addEventListener('click', e => { if (e.target !== d) return; const r = d.getBoundingClientRect(); if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) shut(); });
})();
