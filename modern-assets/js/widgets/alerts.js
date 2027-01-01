/* =============================================================================
   modern-assets/js/widgets/alerts.js
   LOAD ORDER: 20f of 21   (after widgets/home-screen.js, before app.js)
   PURPOSE: Alerts on a visitor's phone or computer (release 1.6, 2026-12-31; always about the station, whatever place is shown). The bell #alchip
            in the header (station view only) and the footer link #albtn open the dialog #aldlg: what to be told, quiet hours, switch on, test,
            switch off. Switching on asks the browser for permission, installs sw.js and hands the device's address to alerts.php
            (lib/alerts.php keeps and uses it). While on, every change is saved at once. On an iPhone / iPad in Safari the dialog explains that Apple allows this only
            in the Home Screen app and opens those steps. Shown only when the site owner switched alerts on (SITE.alerts = the site's public key)
            and the browser can do it: alSup() in site-early.js, class .alonly.
            alSync() (5 s after loading): registers again when the browser changed the address, the language / units changed, or 7 days passed
            (so the site knows the device is still used; it forgets one after a year).
   DECLARES (18): AL, alLs, alPut, alOpt, alPost, alSay, alKey, alSub, alSave, alOn, alOff, alTest, alChange, alShow, alFill, alOpen, alSync, alWhy
   NEEDS AT LOAD TIME (must already be loaded): core.js: $;  site-early.js: alSup, SITE
   USES AT RUN TIME (from other files): core.js: tl, U, D, distU;  config.js: LOC_HOME;  i18n-early.js: LANG;  site-early.js: SITE_V
   DOM IDs TOUCHED: alchip, albtn, aldlg, alh, alx, alform, alw, aladv, allt, alfr, alq, alqf, alqt, alwd, alltd, alfrd, alqd, alwrow, aladvrow, alltrow,
            alslow, algo, altest, aloff, alst, alios, alhow, a2dlg, a2new, a2old
   ============================================================================= */
const AL = { info:null, busy:false, t:0 };
const alLs = () => { try { return JSON.parse(localStorage.getItem('alerts') || 'null') || {}; } catch (e) { return {}; } };   // {on, opt, ep (address), sig, at}
const alPut = o => { try { localStorage.setItem('alerts', JSON.stringify(o)); } catch (e) {} const c = $('alchip'); c.classList.toggle('alset', !!o.on); c.setAttribute('aria-label', tl(o.on ? 'Alerts are on. Change or switch off.' : 'Alerts: get weather warnings on this device')); };
const alOpt = () => ({ w:$('alw').checked, adv:$('aladv').checked && $('alw').checked, lt:$('allt').checked, fr:$('alfr').checked, q:$('alq').checked, qf:$('alqf').value || '22:00', qt:$('alqt').value || '07:00', l:LANG, u:U.t === 'F' ? 'us' : U.w === 'mph' ? 'uk' : 'metric' });
const alPost = async o => { try { return await (await fetch('alerts.php', { method:'POST', headers:{ 'Content-Type':'application/json' }, body:JSON.stringify(o) })).json(); } catch (e) { return { ok:false, err:'net' }; } };
function alSay(s, bad) { const e = $('alst'); e.textContent = s; e.classList.toggle('fberr', !!bad); }
const alWhy = k => tl({ off:'Alerts are switched off on this site.', limit:'Too many tries. Please wait an hour.', full:'This site has no room for more devices right now.', wait:'Please wait a few seconds before the next test.',
  gone:'This device was no longer registered. Please switch alerts on again.', unknown:'This device was no longer registered. Please switch alerts on again.', fail:'The push service did not take the message. Please try again later.',
  deny:'Notifications are blocked for this page. Allow them in the browser\'s or phone\'s settings, then try again.', ask:'Without permission this page can\'t send alerts.' }[k] || 'That didn\'t work. Please try again later.');
const alKey = () => Uint8Array.from(atob(SITE.alerts.replace(/-/g, '+').replace(/_/g, '/')), c => c.charCodeAt(0));
// This device's registration at its push service; made new when there is none or it belongs to another key (the site was set up again)
async function alSub(make) {
  let r = await navigator.serviceWorker.getRegistration('./'); if (!r && !make) return null;
  if (make) { await navigator.serviceWorker.register('sw.js?v=' + (SITE_V || '1')); r = await navigator.serviceWorker.ready; }
  let s = await r.pushManager.getSubscription(); const k = alKey();
  if (s) { const o = s.options && s.options.applicationServerKey, a = o ? new Uint8Array(o) : k; if (a.length !== k.length || a.some((x, i) => x !== k[i])) { await s.unsubscribe(); s = null; } }
  return s || (make ? r.pushManager.subscribe({ userVisibleOnly:true, applicationServerKey:k }) : null);
}
async function alSave(s, opt) {
  const was = alLs(), j = await alPost({ a:'save', sub:s.toJSON(), opt, old:was.ep && was.ep !== s.endpoint ? was.ep : '' });
  if (j.ok) alPut({ on:1, opt, ep:s.endpoint, sig:opt.l + opt.u, at:Date.now() }); return j;
}
async function alOn() {
  if (AL.busy) return; AL.busy = true; $('algo').disabled = true; let err = '';
  try {
    const p = await Notification.requestPermission();                // first of all: iPhones only allow the question straight after the tap
    if (p !== 'granted') err = p === 'denied' ? 'deny' : 'ask';
    else { alSay(tl('Switching on…')); const s = await Promise.race([alSub(true), new Promise((_, no) => setTimeout(() => no(new Error('slow')), 25000))]), j = await alSave(s, alOpt()); if (!j.ok) err = j.err || 'x'; }
  } catch (e) { err = 'x'; }
  AL.busy = false; $('algo').disabled = false; alShow();
  if (err) alSay(alWhy(err), true); else { alSay(tl('Alerts are on. Try a test to see one.')); $('altest').focus(); }
}
async function alOff() {
  if (AL.busy) return; AL.busy = true; const w = alLs(); let ep = w.ep; const j0 = [];
  try { const s = await alSub(false); if (s) { ep = s.endpoint; j0.push(s.unsubscribe()); } } catch (e) {}
  const j = ep ? await alPost({ a:'off', e:ep }) : { ok:true }; await Promise.allSettled(j0);
  try { const r = await navigator.serviceWorker.getRegistration('./'); if (r) await r.unregister(); } catch (e) {}
  alPut({ on:0, opt:w.opt }); AL.busy = false; alShow(); $('algo').focus();
  // the device's address is dead from here on in any case: the site removes it with the next alert it can't deliver
  alSay(tl(j.ok ? 'Alerts are off, and this device was removed from the site.' : 'Alerts are off on this device.'));
}
async function alTest() {
  if (AL.busy) return; AL.busy = true; alSay(tl('Sending…')); const j = await alPost({ a:'test', e:alLs().ep || '' }); AL.busy = false;
  if (j.ok) return alSay(tl('Sent. It should appear within a few seconds.'));
  if (j.err === 'gone' || j.err === 'unknown') { alPut({ on:0, opt:alLs().opt }); alShow(); } alSay(alWhy(j.err), true);
}
// A changed choice while alerts are on: saved at once (0.6 s after the last change)
function alChange() {
  $('aladv').disabled = !$('alw').checked; $('alqf').disabled = $('alqt').disabled = !$('alq').checked;
  if (!alLs().on) return; clearTimeout(AL.t); alSay('');
  AL.t = setTimeout(async () => { let j = { ok:false }; try { const s = await alSub(true); j = await alSave(s, alOpt()); } catch (e) {} alSay(j.ok ? tl('Saved.') : alWhy(j.err), !j.ok); }, 600);
}
function alShow() { const on = !!alLs().on; $('algo').hidden = on; $('altest').hidden = $('aloff').hidden = !on; }
function alFill() {
  const o = Object.assign({ w:true, adv:false, lt:true, fr:true, q:false, qf:'22:00', qt:'07:00' }, alLs().opt), i = AL.info, p = tl(LOC_HOME.name);
  $('alh').textContent = tl('Alerts for {p}', { p }); $('alw').checked = o.w; $('aladv').checked = o.adv; $('allt').checked = o.lt; $('alfr').checked = o.fr; $('alq').checked = o.q; $('alqf').value = o.qf; $('alqt').value = o.qt;
  $('alltd').textContent = tl('Within {d}, once for each storm', { d:Math.round(D(25)) + ' ' + distU() });
  $('alwrow').hidden = $('aladvrow').hidden = !!i && !i.warn; $('alltrow').hidden = !!i && !i.lt; $('alslow').hidden = !(i && i.slow);
  $('aladv').disabled = !o.w; $('alqf').disabled = $('alqt').disabled = !o.q;
}
async function alOpen(e) {
  const d = $('aldlg'), from = e.currentTarget, ios = alSup() === 'ios'; if (d.open) return;
  alPut(alLs()); alFill(); alShow(); alSay(''); $('alform').hidden = ios; $('alios').hidden = !ios; d.showModal(); (ios ? $('alhow') : $('alx')).focus();
  d.addEventListener('close', () => { if (!$('a2dlg').open) (from.offsetParent ? from : $('albtn')).focus({ preventScroll:true }); }, { once:true });
  if (ios) return;
  const j = await alPost({ a:'info' }); if (j.ok) { AL.info = j; const w = document.activeElement; alFill(); if (w && w.id && !w.disabled) w.focus(); } else alSay(alWhy(j.err), true);
}
async function alSync() {
  const w = alLs(); if (!w.on) return;
  if (Notification.permission !== 'granted') { if (w.ep) alPost({ a:'off', e:w.ep }); alPut({ on:0, opt:w.opt }); return; }   // taken back in the settings
  try { const s = await alSub(true), o = Object.assign({}, w.opt, { l:LANG, u:alOpt().u });
    if (s.endpoint !== w.ep || w.sig !== o.l + o.u || Date.now() - (w.at || 0) > 6048e5) await alSave(s, o); } catch (e) {}
}
(() => {
  const d = $('aldlg'), s = alSup(); if (!s || !d || typeof d.showModal !== 'function') return;
  alPut(alLs()); $('alchip').addEventListener('click', alOpen); $('albtn').addEventListener('click', alOpen);
  const shut = () => d.close(); $('alx').addEventListener('click', shut);
  d.addEventListener('click', e => { if (e.target !== d) return; const r = d.getBoundingClientRect(); if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) shut(); });
  if (s === 'ios') { $('alhow').addEventListener('click', () => { const h = a2hs(), a = $('a2dlg'), n = !h || h.dots; shut(); $('a2new').hidden = !n; $('a2old').hidden = n; ['a2dx', 'a2ok'].forEach(i => { $(i).onclick = () => a.close(); }); a.addEventListener('close', () => ($('alchip').offsetParent ? $('alchip') : $('albtn')).focus({ preventScroll:true }), { once:true }); a.showModal(); }); return; }
  $('alform').addEventListener('submit', e => e.preventDefault());
  $('algo').addEventListener('click', alOn); $('aloff').addEventListener('click', alOff); $('altest').addEventListener('click', alTest);
  $('alform').addEventListener('change', alChange);
  setTimeout(alSync, 5000);
})();
