/* =============================================================================
   modern-assets/js/widgets/feedback.js
   LOAD ORDER: 20d of 21   (after widgets/pws.js, before app.js)
   PURPOSE: "Send feedback" (owner's choice 2026-12-13): the footer link #fbbtn opens the modal <dialog> #fbdlg (markup in index.html,
            translated at start-up by applyI18n): kind (bug / idea / translation / other), message (≤ 1000 characters, counter), optional
            e-mail, a hidden "website" box robots fill in. Posted to feedback.php on this site (lib/feedback.php checks and keeps it for the
            admin area's Feedback page); nothing goes to an outside service. A <dialog> and not a .qpop popover: a form must not close
            when the phone keyboard scrolls the page, and showModal keeps focus inside and closes on Esc by itself. The typed text stays
            when the dialog is closed, until it has been sent. Hidden (link and all) when the admin switched 'feedback' off (data-card).
   DECLARES (6): FB, fbOpen, fbClose, fbCount, fbSay, fbSend
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $, tl, isHome, U;  config.js: LOC;  i18n-early.js: LANG;  site-early.js: cardOn, SITE_V
   DOM IDs TOUCHED: fbbtn, fbdlg, fbform, fbx, fbm, fbcnt, fbe, fbw, fbsend, fbst, fbdone, fbok
   ============================================================================= */
const FB = { at:0, busy:false, max:1000 };
function fbCount() { const n = FB.max - [...$('fbm').value].length; $('fbcnt').textContent = tl('{n} characters left', { n:Math.max(0, n) }); }
function fbSay(s, bad) { const st = $('fbst'); st.textContent = s; st.classList.toggle('fberr', !!bad); }
function fbOpen() {
  const d = $('fbdlg'); if (d.open) return;
  $('fbform').hidden = false; $('fbdone').hidden = true; fbSay(''); fbCount(); FB.at = Date.now();
  d.showModal();
  d.querySelector('input[name=fbk]:checked').focus();          // the first question, not the text box: on a phone that would open the keyboard over it
}
function fbClose() { const d = $('fbdlg'); if (d.open) d.close(); }   // the browser puts focus back on the link
async function fbSend(e) {
  e.preventDefault(); if (FB.busy) return;
  const m = $('fbm'), em = $('fbe'), txt = m.value.trim();
  m.removeAttribute('aria-invalid'); em.removeAttribute('aria-invalid');
  if ([...txt].length < 5) { m.setAttribute('aria-invalid', 'true'); m.focus(); return fbSay(tl('Please write a few words first.'), true); }
  if (em.value.trim() && !em.checkValidity()) { em.setAttribute('aria-invalid', 'true'); em.focus(); return fbSay(tl('That email address doesn\'t look right.'), true); }
  const touch = window.matchMedia && matchMedia('(pointer:coarse)').matches, sw = Math.min(screen.width, screen.height);
  const body = { k:($('fbform').querySelector('input[name=fbk]:checked') || {}).value || 'other', m:txt, e:em.value.trim(), w:$('fbw').value, ms:Date.now() - FB.at,
    l:typeof LANG === 'string' ? LANG : '', pl:isHome() ? '' : [(LOC.near ? 'Near ' : '') + LOC.name, LOC.country].filter(Boolean).join(', '), v:typeof SITE_V === 'string' ? SITE_V : '',
    dv:touch ? (sw < 600 ? 'phone' : 'tablet') : 'computer', th:document.documentElement.classList.contains('light') ? 'light' : 'dark', u:U.t + ' ' + U.w };
  FB.busy = true; $('fbsend').disabled = true; fbSay(tl('Sending…'));
  let j = null; try { j = await (await fetch('feedback.php', { method:'POST', headers:{ 'Content-Type':'application/json' }, body:JSON.stringify(body) })).json(); } catch (x) {}
  FB.busy = false; $('fbsend').disabled = false;
  if (j && j.ok) { $('fbform').reset(); fbSay(''); $('fbform').hidden = true; $('fbdone').hidden = false; $('fbok').focus(); return; }
  const why = { limit:'You have already sent several messages today. Please try again tomorrow.', busy:'The site has received a lot of messages today. Please try again tomorrow.',
    off:'Feedback is switched off on this site.', short:'Please write a few words first.', email:'That email address doesn\'t look right.' }[j && j.err];
  fbSay(tl(why || 'Sorry, the message could not be sent. Please try again later.'), true);
}
(() => {
  const d = $('fbdlg'), b = $('fbbtn'); if (!d || !b) return;
  if (typeof cardOn === 'function' && !cardOn('feedback')) return;   // switched off in the admin area (CSS hides the link)
  if (typeof d.showModal !== 'function') { b.parentNode.hidden = true; return; }   // very old browser without <dialog>: no link rather than a broken one
  b.addEventListener('click', fbOpen);
  d.addEventListener('close', () => b.focus({ preventScroll:true }));   // back to the link also after Esc / a click outside (a link pressed by a script never had focus)
  $('fbx').addEventListener('click', fbClose); $('fbok').addEventListener('click', fbClose);
  $('fbform').addEventListener('submit', fbSend);
  $('fbm').addEventListener('input', fbCount);
  // a click on the dimmed page around the dialog closes it (the click lands on the <dialog> itself, outside its box)
  d.addEventListener('click', e => { if (e.target !== d) return; const r = d.getBoundingClientRect(); if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) fbClose(); });
})();
