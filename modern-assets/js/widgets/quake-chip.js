/* =============================================================================
   modern-assets/js/widgets/quake-chip.js
   LOAD ORDER: 18 of 21   (after widgets/history-period.js)
   PURPOSE: Header chip with the latest earthquake (magnitude, distance from the station, how long ago; only while it is under 7 days old) and a popup listing
            the earlier ones. Data comes from quakes.php (USGS: M2.5+, within 500 km, last 14 days, newest 5, cached 10 min).
            Replaced the old "Recent earthquakes" card (widgets/earthquakes.js, removed 2026-12-23).
   DECLARES (13): QK, QK_DAYS, QP, qMag, qWhen, qDist, qPopHtml, renderQuakeChip, loadQuakes, hasPopover, qOpen, qClose, placeQpop
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
   USES AT RUN TIME (from other files):
      site-early.js: cardOn
      core.js: $, D, distU, ago, esc, placePop, tzAb, isHome, placeKey, placeQs, tl
      config.js: CFG, LOC
   CALLED FROM: render.js (renderQuakeChip, every reading and on unit switches), app.js (loadQuakes, start-up + every 10 min)
   DOM IDs TOUCHED: qchip, qtxt, qdesc, qpop
   ============================================================================= */
/* ================= EARTHQUAKE CHIP ================= */
let QK = null;                                             // last quakes.php answer; null while loading
const QP = { open:false, pinned:false, tIn:0, tOut:0, chip:'', list:'' };
const qMag = m => `<span class="qmag qm${m >= 5 ? 5 : m >= 4 ? 4 : 3}">M${m.toFixed(1)}</span>`;   // colours per theme in overlays.css (.qm3/.qm4/.qm5): the old inline colours were unreadable on white
const qWhen = t => new Date(t).toLocaleString(lc('en-GB'), { timeZone:LOC.tz, month:'short', day:'numeric', hour:'2-digit', minute:'2-digit' });
const qDist = km => `${Math.round(D(km))} ${distU()}`;

function qPopHtml() {
  const q = QK && QK.ok ? QK.q : null;
  const row = x => `<li class="qrow">${qMag(x.mag)}<span class="min-w-0 flex-1"><b>${tl('{d} away', { d:qDist(x.km) })}</b> · ${/^https:\/\//.test(x.url) ? `<a href="${esc(x.url)}" target="_blank" rel="noopener">${esc(x.place)}</a>` : esc(x.place)}`
    + `<span class="m qsub">${qWhen(x.t)} ${tzAb()} · ${ago(x.t)}${x.depth != null ? tl(' · {d} deep', { d:qDist(x.depth) }) : ''}</span></span></li>`;
  let body;
  if (!QK) body = `<p class="m">${tl('Loading…')}</p>`;
  else if (!q) body = `<p class="m">${tl('Earthquake feed unavailable. Check JMA directly.')}</p>`;
  else if (!q.length) body = `<p class="m">${tl('No M2.5+ earthquakes in the last 14 days.')}</p>`;
  else body = `<p class="m text-xs">${tl('Latest: {p}, {t}', { p:esc(q[0].place), t:`${qWhen(q[0].t)} ${tzAb()}` })}</p>`
    + (q.length > 1 ? `<ul>${q.slice(1).map(row).join('')}</ul>` : `<p class="m">${tl('No other M2.5+ earthquakes in the last 14 days.')}</p>`);
  return `<div class="qhead"><b>${tl('Recent earthquakes')}</b><span class="m text-xs">${tl('M2.5+ within {d} · last 14 days', { d:qDist(500) })}${QK && QK.stale ? tl(' · (cached)') : ''}</span></div>${body}`
    + `<div class="qfoot">${LOC.cc === 'JP' ? '<a class="btn" href="https://www.jma.go.jp/bosai/map.html#contents=earthquake_map" target="_blank" rel="noopener">JMA</a>' : ''}<a class="btn" href="https://earthquake.usgs.gov/earthquakes/map/" target="_blank" rel="noopener">USGS</a></div>`;
}

/* Called from render() on every reading (keeps "x min ago" fresh) and on unit switches (mi / km follows the wind unit).
   The DOM is only touched when the text actually changes, so an open popup never loses its scroll position or focus. */
// The chip shows only while the newest quake is under QK_DAYS old (owner's request 2026-12-07: an old quake in the header is clutter).
// Hidden too while loading or when the feed fails (it starts hidden in index.html, so it never flashes up and vanishes);
// render() calls this on every reading, so it disappears by itself once the quake passes 7 days.
const QK_DAYS = 7;
function renderQuakeChip() {
  const q = QK && QK.ok ? QK.q : null, n = q && q[0], show = !!(n && Date.now() - n.t < QK_DAYS * 864e5);
  $('qchip').style.display = show ? '' : 'none'; if (!show && QP.open) qClose();
  const chip = !QK ? tl('Quakes…') : !q ? tl('Quakes unavailable') : !n ? tl('No M2.5+ quakes in 14 days') : `${qMag(n.mag)} <span>${qDist(n.km)} · ${ago(n.t)}</span>`;   // the space keeps "M4.2 120 km" apart for screen readers (flex hides it on screen)
  if (chip !== QP.chip) {
    QP.chip = chip; $('qtxt').innerHTML = chip;
    // The visible text is the button's name (voice control: "click M4.2"; audit 2026-12-23), the full sentence its description
    $('qdesc').textContent = ((n ? tl('Latest earthquake: magnitude {m}, {d} away, {a}.', { m:n.mag.toFixed(1), d:qDist(n.km), a:ago(n.t) }) : '') + ' ' + tl('Press for the list of recent earthquakes.')).trim();
  }
  const list = qPopHtml();
  if (list !== QP.list) { QP.list = list; $('qpop').innerHTML = list; placeQpop(); }
}

async function loadQuakes() {
  if (!cardOn('quakes')) return;   // chip switched off in the admin area: fetch nothing
  const key = placeKey(); let j;
  try { j = await (await fetch(CFG.quakes + (isHome() ? '' : '?' + placeQs().slice(1)), { cache:'no-store' })).json(); } catch (e) { j = { ok:false }; }
  if (key !== placeKey()) return;                                   // the place changed meanwhile
  QK = j;
  renderQuakeChip();
}

/* ---- Popup ----
   #qpop sits directly in <body> and is shown with the Popover API, which puts it in the browser's top layer: no card's
   z-index, backdrop blur or overflow:hidden can cover or clip it. Browsers without the API get a fixed layer at z-index 60. */
const hasPopover = typeof HTMLElement.prototype.showPopover === 'function';
function qOpen() {
  clearTimeout(QP.tOut); if (QP.open) return; QP.open = true;
  const p = $('qpop'); p.hidden = false; if (hasPopover) try { p.showPopover(); } catch (e) {}
  $('qchip').setAttribute('aria-expanded', 'true'); placeQpop();
}
function qClose(refocus) {
  clearTimeout(QP.tIn); clearTimeout(QP.tOut); if (!QP.open) return; QP.open = QP.pinned = false;
  const p = $('qpop'); if (hasPopover) try { p.hidePopover(); } catch (e) {} p.hidden = true;
  $('qchip').setAttribute('aria-expanded', 'false'); if (refocus) $('qchip').focus();
}
/* Below the chip (or above it when there is more room there), never wider than the screen, never past either edge (core.js placePop).
   If the chip has scrolled out of view there is nothing left to point at, so the popup closes. */
function placeQpop() { if (QP.open && !placePop($('qpop'), $('qchip'), 352)) qClose(); }

/* Mouse: hover opens after a short pause; leaving both the chip and the popup closes it (the pause lets the pointer
   cross the gap into the popup). Touch and keyboard: the chip is a <button>, so a tap / Enter / Space toggles it.
   A click while it is hover-open "pins" it open; the next click closes it. Outside click, Esc or tabbing away closes. */
(() => {
  const chip = $('qchip'), pop = $('qpop'), mouse = e => e.pointerType === 'mouse';
  [chip, pop].forEach(el => {
    el.addEventListener('pointerenter', e => { if (!mouse(e)) return; clearTimeout(QP.tOut); if (!QP.open) { clearTimeout(QP.tIn); QP.tIn = setTimeout(qOpen, 120); } });
    el.addEventListener('pointerleave', e => { if (!mouse(e)) return; clearTimeout(QP.tIn); if (QP.open && !QP.pinned) QP.tOut = setTimeout(qClose, 250); });
    el.addEventListener('focusout', e => { const t = e.relatedTarget; if (QP.open && t && !chip.contains(t) && !pop.contains(t)) qClose(); });
  });
  chip.addEventListener('click', () => { if (QP.open && QP.pinned) qClose(); else { QP.pinned = true; qOpen(); } });
  document.addEventListener('click', e => { if (!QP.open) return; const p = e.composedPath(); if (!p.includes(chip) && !p.includes(pop)) qClose(); });
  document.addEventListener('keydown', e => {
    if (!QP.open) return;
    const a = document.activeElement, links = [...pop.querySelectorAll('a')];
    if (e.key === 'Escape') { qClose(a === chip || pop.contains(a)); return; }
    if (e.key !== 'Tab' || !links.length) return;
    // The popup lives at the end of <body>, so walk Tab through it by hand: chip → links → back to the chip (then onward).
    if (a === chip && !e.shiftKey) { e.preventDefault(); QP.pinned = true; links[0].focus(); }
    else if (a === links[0] && e.shiftKey) { e.preventDefault(); chip.focus(); }
    else if (a === links[links.length - 1] && !e.shiftKey) { e.preventDefault(); qClose(true); }
  });
  addEventListener('resize', placeQpop); addEventListener('scroll', placeQpop, { passive:true, capture:true });
})();
