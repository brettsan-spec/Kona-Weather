/* =============================================================================
   modern-assets/js/widgets/quake-chip.js
   LOAD ORDER: 18 of 20   (after widgets/history-period.js)
   PURPOSE: Header chip with the latest earthquake (magnitude, distance from the station, how long ago) and a popup listing
            the earlier ones. Data comes from quakes.php (USGS: M2.5+, within 500 km, last 14 days, newest 5, cached 10 min).
            Replaces the old "Recent earthquakes" card (widgets/earthquakes.js, kept in the repo but no longer loaded).
   DECLARES (12): QK, QP, qMag, qWhen, qDist, qPopHtml, renderQuakeChip, loadQuakes, hasPopover, qOpen, qClose, placeQpop
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
   USES AT RUN TIME (from other files):
      core.js: $, D, distU, ago, esc
      config.js: CFG
   CALLED FROM: render.js (renderQuakeChip, every reading and on unit switches), app.js (loadQuakes, start-up + every 10 min)
   DOM IDs TOUCHED: qchip, qtxt, qpop
   ============================================================================= */
/* ================= EARTHQUAKE CHIP ================= */
let QK = null;                                             // last quakes.php answer; null while loading
const QP = { open:false, pinned:false, tIn:0, tOut:0, chip:'', list:'' };
const qMag = m => { const c = m >= 5 ? '#ef4444' : m >= 4 ? '#fb923c' : '#facc15'; return `<span class="qmag" style="background:${c}33;color:${c}">M${m.toFixed(1)}</span>`; };
const qWhen = t => new Date(t).toLocaleString('en-GB', { timeZone:'Asia/Tokyo', month:'short', day:'numeric', hour:'2-digit', minute:'2-digit' });
const qDist = km => `${Math.round(D(km))} ${distU()}`;

function qPopHtml() {
  const q = QK && QK.ok ? QK.q : null;
  const row = x => `<li class="qrow">${qMag(x.mag)}<span class="min-w-0 flex-1"><b>${qDist(x.km)} away</b> · ${/^https:\/\//.test(x.url) ? `<a href="${esc(x.url)}" target="_blank" rel="noopener">${esc(x.place)}</a>` : esc(x.place)}`
    + `<span class="m qsub">${qWhen(x.t)} JST · ${ago(x.t)}${x.depth != null ? ` · ${qDist(x.depth)} deep` : ''}</span></span></li>`;
  let body;
  if (!QK) body = '<p class="m">Loading…</p>';
  else if (!q) body = '<p class="m">Earthquake feed unavailable. Check JMA directly.</p>';
  else if (!q.length) body = '<p class="m">No M2.5+ earthquakes in the last 14 days.</p>';
  else body = `<p class="m text-xs">Latest: ${esc(q[0].place)}, ${qWhen(q[0].t)} JST</p>`
    + (q.length > 1 ? `<ul>${q.slice(1).map(row).join('')}</ul>` : '<p class="m">No other M2.5+ earthquakes in the last 14 days.</p>');
  return `<div class="qhead"><b>Recent earthquakes</b><span class="m text-xs">M2.5+ within ${qDist(500)} · last 14 days${QK && QK.stale ? ' · (cached)' : ''}</span></div>${body}`
    + `<div class="qfoot"><a class="btn" href="https://www.jma.go.jp/bosai/map.html#contents=earthquake_map" target="_blank" rel="noopener">JMA</a><a class="btn" href="https://earthquake.usgs.gov/earthquakes/map/" target="_blank" rel="noopener">USGS</a></div>`;
}

/* Called from render() on every reading (keeps "x min ago" fresh) and on unit switches (mi / km follows the wind unit).
   The DOM is only touched when the text actually changes, so an open popup never loses its scroll position or focus. */
function renderQuakeChip() {
  const q = QK && QK.ok ? QK.q : null, n = q && q[0];
  const chip = !QK ? 'Quakes…' : !q ? 'Quakes unavailable' : !n ? 'No M2.5+ quakes in 14 days' : `${qMag(n.mag)}<span>${qDist(n.km)} · ${ago(n.t)}</span>`;
  if (chip !== QP.chip) {
    QP.chip = chip; $('qtxt').innerHTML = chip;
    $('qchip').setAttribute('aria-label', (n ? `Latest earthquake: magnitude ${n.mag.toFixed(1)}, ${qDist(n.km)} away, ${ago(n.t)}.` : $('qtxt').textContent + '.') + ' Press for the list of recent earthquakes.');
  }
  const list = qPopHtml();
  if (list !== QP.list) { QP.list = list; $('qpop').innerHTML = list; placeQpop(); }
}

async function loadQuakes() {
  try { QK = await (await fetch(CFG.quakes, { cache:'no-store' })).json(); } catch (e) { QK = { ok:false }; }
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
/* Below the chip (or above it when there is more room there), never wider than the screen, never past either edge. */
function placeQpop() {
  if (!QP.open) return;
  const p = $('qpop'), r = $('qchip').getBoundingClientRect(), vw = document.documentElement.clientWidth, vh = innerHeight, gap = 8, edge = 8;
  if (r.bottom < 0 || r.top > vh) { qClose(); return; }    // chip scrolled out of view: nothing left to point at
  const w = Math.min(352, vw - 2 * edge); p.style.width = w + 'px'; p.style.maxHeight = 'none';
  const h = p.offsetHeight, below = vh - r.bottom - gap - edge, above = r.top - gap - edge, down = h <= below || below >= above;
  const room = Math.max(120, down ? below : above), hh = Math.min(h, room);
  p.style.maxHeight = room + 'px';
  p.style.left = Math.max(edge, Math.min(r.left, vw - w - edge)) + 'px';
  p.style.top = Math.max(edge, down ? r.bottom + gap : r.top - gap - hh) + 'px';
}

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
