/* =============================================================================
   modern-assets/js/widgets/lightning-map.js
   LOAD ORDER: 11c (after widgets/outlook.js; added 3 Dec 2026)
   PURPOSE: Strike map popup (owner's request 2026-12-03), opened from the station's lightning totals chip in the Now card
            ("Lightning: 44 in the last hour · 44 today ▾", built by outlook.js as button #ltchip). Shows today's logged strikes
            around the station (radar-style: station in the centre, rings at 10/25/50 km or 5/15/30 mi, N/E/S/W), each strike a dot
            placed by its distance and direction; age by SIZE and colour together (last 15 min large with a ring, last hour medium,
            earlier today small; never faded), cloud-to-ground solid, in-cloud hollow; a strikes-per-hour bar strip, a key and a
            summary in words. Hover / tap a dot (or ←/→/Home/End on the focused map) for "15:42 · 6 km SE · cloud-to-ground".
            Data: xweather.php?a=ltday (our own database, no Xweather cost), refreshed every 5 min while open; dot ages every minute.
            Home station only (only it has a log). No map underneath: tiles would mean an outside service and hide the dots.
   DECLARES: LM, LM_C, LM_R, lmDist, lmXY, lmMapSvg, lmHoursSvg, lmHtml, lmRender, lmSel, lmLoad, lmOpen, lmClose, lmPlace
   NEEDS AT LOAD TIME: core.js ($), config.js (CFG)
   USES AT RUN TIME: core.js (D, distU, esc, tl, locHM, wall, placePop, U), quake-chip.js (hasPopover), outlook.js (hl, XW),
                     wind-rose.js (DIRN)
   DOM IDs TOUCHED: ltpop, ltchip, lmsvg, lmsel, lmread
   ============================================================================= */
const LM = { open:false, data:null, at:0, busy:false, sel:null, pin:false, u:'' };   // sel = the picked strike [ts, km, bearing, cg]
const LM_C = 150, LM_R = 124;                                                          // centre and 50 km radius in the 300 × 300 map
const lmDist = km => { const v = D(km); return v < 1 ? tl('under {d}', { d:'1 ' + distU() }) : Math.round(v) + ' ' + distU(); };
const lmXY = s => { const r = Math.min(s[1], 50) / 50 * LM_R, b = s[2] * Math.PI / 180; return [LM_C + r * Math.sin(b), LM_C - r * Math.cos(b)]; };
const lmAge = (s, now) => now - s[0] < 900 ? 'ltq' : now - s[0] < 3600 ? 'lth' : 'ltd';

function lmMapSvg(S, now) {
  const rings = U.w === 'mph' ? [5, 15, 30].map(m => [m * 1.609344, m + ' mi']) : [[10, '10 km'], [25, '25 km'], [50, '50 km']];
  let g = `<path d="M${LM_C} ${LM_C - LM_R}V${LM_C + LM_R}M${LM_C - LM_R} ${LM_C}H${LM_C + LM_R}" class="lmring"/>`, labs = '';
  // ring labels go on top of the dots (a storm used to hide them), outlined in the popup's background colour so they stay readable
  rings.forEach(([km, lab]) => { const r = km / 50 * LM_R, d = r * .7071;
    g += `<circle cx="${LM_C}" cy="${LM_C}" r="${r.toFixed(1)}" class="lmring"/>`; labs += `<text x="${(LM_C + d + 2).toFixed(1)}" y="${(LM_C + d + 10).toFixed(1)}" class="lmlab lmhalo2">${lab}</text>`; });
  g += `<text x="${LM_C}" y="${LM_C - LM_R - 7}" class="lmcmp">N</text><text x="${LM_C + LM_R + 10}" y="${LM_C + 4}" class="lmcmp">E</text>`
     + `<text x="${LM_C}" y="${LM_C + LM_R + 16}" class="lmcmp">S</text><text x="${LM_C - LM_R - 10}" y="${LM_C + 4}" class="lmcmp">W</text>`;
  // oldest first, so the newest strikes are drawn on top; dots shrink a little on very busy days so the storm's shape stays readable
  const k = S.length > 1500 ? .7 : S.length > 400 ? .85 : 1, R = { ltq:4.2, lth:3, ltd:2 };
  for (const s of S) {
    const [x, y] = lmXY(s), a = lmAge(s, now), r = R[a] * k, xy = `cx="${x.toFixed(1)}" cy="${y.toFixed(1)}"`;
    if (a === 'ltq') g += `<circle ${xy} r="${(r + 3).toFixed(1)}" class="lmhalo"/>`;
    g += `<circle ${xy} r="${r.toFixed(1)}" class="lmdot ${a}${s[3] ? '' : ' lmic'}"/>`;
  }
  g += labs + `<path d="M${LM_C} ${LM_C - 8}l8 7v8h-16v-8z" class="lmst"/><circle id="lmsel" r="9" class="lmsel" style="display:none"/>`;
  return `<svg viewBox="0 0 300 300" class="lmsvg" id="lmsvg" tabindex="0" role="img" aria-label="${esc(tl('Map of lightning strikes around the station today. Use the arrow keys to step through them.'))}">${g}</svg>`;
}

// Strikes per hour of the station's day (24 bars), with the busiest hour for the summary
function lmHoursSvg(S) {
  const cnt = Array(24).fill(0); S.forEach(s => cnt[wall(s[0] * 1000).getUTCHours()]++);
  const mx = Math.max(1, ...cnt), bw = 300 / 24, base = 50; let g = '', top = 0;
  cnt.forEach((c, h) => { if (c > cnt[top]) top = h; if (!c) return; const hh = Math.max(2, c / mx * 42);
    g += `<rect x="${(h * bw + 1).toFixed(1)}" y="${(base - hh).toFixed(1)}" width="${(bw - 2).toFixed(1)}" height="${hh.toFixed(1)}" class="lmbar"><title>${hl(h)}–${hl((h + 1) % 24)}: ${c}</title></rect>`; });
  g += `<path d="M0 ${base}H300" class="lmring"/>` + [0, 6, 12, 18].map(h => `<text x="${(h * bw + 1).toFixed(1)}" y="${base + 13}" class="lmlab">${hl(h)}</text>`).join('');
  return { svg:`<svg viewBox="0 0 300 66" class="lmhrs" role="img" aria-label="${esc(tl('Strikes per hour'))}">${g}</svg>`, top, n:cnt[top] };
}

function lmHtml() {
  const rTxt = U.w === 'mph' ? tl('about {d}', { d:'30 mi' }) : '50 km', d = LM.data;
  const head = `<div class="aphd tphd"><b id="lmh">${esc(tl('Lightning today within {r}', { r:rTxt }))}</b><button type="button" class="btn !py-0.5" data-lmclose aria-label="${esc(tl('Close the strike map'))}">✕</button></div>`;
  if (!d) return head + `<p class="m">${esc(LM.busy ? tl('Loading…') : tl('Strike map unavailable right now.'))}</p>`;
  const S = d.s || [], now = Date.now() / 1000;
  if (!S.length) return head + `<p class="m">${esc(tl('No strikes logged today yet.'))}</p>`;
  const H = lmHoursSvg(S), near = S.reduce((m, s) => s[1] < m[1] ? s : m, S[0]), cg = S.filter(s => s[3]).length;
  const dot = (c, ic) => `<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true">${c === 'ltq' ? '<circle cx="8" cy="8" r="7" class="lmhalo"/>' : ''}<circle cx="8" cy="8" r="${c === 'ltq' ? 4.2 : c === 'lth' ? 3 : 2.2}" class="lmdot ${c}${ic ? ' lmic' : ''}"/></svg>`;
  return head + lmMapSvg(S, now)
    + `<p id="lmread" class="lmread" aria-live="polite"></p>`
    + `<p class="m text-xs lmcap">${esc(tl('Strikes per hour'))}</p>` + H.svg
    + `<div class="lmleg"><span>${dot('ltq')}${esc(tl('Last 15 min'))}</span><span>${dot('lth')}${esc(tl('Last hour'))}</span><span>${dot('ltd')}${esc(tl('Earlier today'))}</span>`
    + `<span>${dot('lth')}${esc(tl('Solid = cloud-to-ground'))}</span><span>${dot('lth', 1)}${esc(tl('Ring = in-cloud'))}</span></div>`
    + `<ul class="lmsum"><li><b>${esc(tl('{n} strikes today · {c} cloud-to-ground', { n:S.length, c:cg }))}</b></li>`
    + `<li>${esc(tl('Closest: {d} {dir} at {t}', { d:lmDist(near[1]), dir:DIRN[Math.round(near[2] / 22.5) % 16], t:locHM(near[0] * 1000) }))}</li>`
    + `<li>${esc(tl('Busiest hour: {a}–{b} ({n})', { a:hl(H.top), b:hl((H.top + 1) % 24), n:H.n }))}</li>`
    + `<li class="m">${esc(tl('Counting started at {t}. Strikes are only counted while thunder is possible, so the real total may be higher.', { t:d.from ? locHM(d.from * 1000) : '?' }))}</li></ul>`;
}

// Rebuild the popup (data, minute tick, unit switch); keeps the picked strike and keyboard focus on the map
function lmRender() {
  if (!LM.open) return;
  const p = $('ltpop'), mapFocus = document.activeElement && document.activeElement.id === 'lmsvg', st = p.scrollTop;
  LM.u = U.w; p.innerHTML = lmHtml();
  if (LM.sel && LM.data && !(LM.data.s || []).some(s => s[0] === LM.sel[0] && s[1] === LM.sel[1])) LM.sel = null;
  lmSel(); lmPlace(); p.scrollTop = st; if (mapFocus && $('lmsvg')) $('lmsvg').focus({ preventScroll:true });
}
function lmSel() {
  const ring = $('lmsel'), rd = $('lmread'); if (!ring || !rd) return; const s = LM.sel;
  if (!s) { ring.style.display = 'none'; rd.textContent = tl('Hover or tap a strike for details'); return; }
  const [x, y] = lmXY(s); ring.setAttribute('cx', x.toFixed(1)); ring.setAttribute('cy', y.toFixed(1)); ring.style.display = '';
  rd.textContent = `${locHM(s[0] * 1000)} · ${lmDist(s[1])} ${DIRN[Math.round(s[2] / 22.5) % 16]} · ${tl(s[3] ? 'cloud-to-ground' : 'in-cloud')}`;
}
async function lmLoad() {
  if (LM.busy) return; LM.busy = true; if (!LM.data) lmRender();
  try { const j = await (await fetch(CFG.xw + '?a=ltday', { cache:'no-store' })).json(); if (j && j.ok) { LM.data = j; LM.at = Date.now(); } } catch (e) {}
  LM.busy = false; lmRender();
}

/* ---- Popup: same approach as the plain-language forecast (#tafpop): #ltpop is a child of <body> shown with the Popover API (top
   layer, no card can cover or clip it), placed by placePop next to the chip. Click / tap / Enter opens it (not hover: it is big);
   ✕, Esc, a click outside or tabbing out closes it. The chip is rebuilt by outlook.js, so it is looked up by id each time. ---- */
function lmOpen(kbd) {
  if (LM.open) return; LM.open = true; LM.sel = null; LM.pin = false;
  const p = $('ltpop'); p.hidden = false; p.scrollTop = 0; if (hasPopover) try { p.showPopover(); } catch (e) {}
  const c = $('ltchip'); if (c) c.setAttribute('aria-expanded', 'true');
  lmRender(); if (!LM.data || Date.now() - LM.at > 60e3) lmLoad();
  if (kbd) { const f = $('lmsvg') || p.querySelector('[data-lmclose]'); if (f) f.focus(); }
}
function lmClose(refocus) {
  if (!LM.open) return; LM.open = false;
  const p = $('ltpop'); if (hasPopover) try { p.hidePopover(); } catch (e) {} p.hidden = true;
  const c = $('ltchip'); if (c) { c.setAttribute('aria-expanded', 'false'); if (refocus) c.focus(); }
}
/* placePop puts it under (or over) the chip, but the popup is taller than the room there, so its key and summary were cut off at the
   bottom; scrolling the page to make room felt jumpy (owner, 2026-12-03). So when it would run off the screen it moves up instead,
   over whatever is above it (as far as the top edge); only a screen shorter than the popup still scrolls inside it. */
function lmPlace() {
  if (!LM.open) return; const c = $('ltchip'), p = $('ltpop'); if (!c || !placePop(p, c, 400)) { lmClose(); return; }
  const vh = document.documentElement.clientHeight, edge = 8, st = p.scrollTop, h = Math.min(p.scrollHeight + 2, vh - 2 * edge);
  if (p.getBoundingClientRect().top + h > vh - edge || p.clientHeight < p.scrollHeight) {
    p.style.maxHeight = h + 'px'; p.style.top = Math.max(edge, Math.min(parseFloat(p.style.top), vh - edge - h)) + 'px'; p.scrollTop = st;
  }
  p.style.overflowY = p.scrollHeight > p.clientHeight + 1 ? '' : 'hidden';   // no empty scroll bar when everything fits
}

(() => {
  const pop = $('ltpop'); if (!pop) return;
  $('outlook').addEventListener('click', e => { if (e.target.closest('#ltchip')) LM.open ? lmClose() : lmOpen(e.detail === 0); });
  pop.addEventListener('click', e => { if (e.target.closest('[data-lmclose]')) lmClose(true); });
  // Strike under the pointer (within ~16 screen pixels); mouse hover shows it, a click or tap pins it (tap empty space to clear)
  const pick = e => {
    const sv = $('lmsvg'); if (!sv || !LM.data) return null; const r = sv.getBoundingClientRect(), k = 300 / r.width;
    const x = (e.clientX - r.left) * k, y = (e.clientY - r.top) * k; let best = null, bd = (16 * k) ** 2;
    for (const s of LM.data.s || []) { const [sx, sy] = lmXY(s), d = (sx - x) ** 2 + (sy - y) ** 2; if (d <= bd) { bd = d; best = s; } }
    return best;
  };
  pop.addEventListener('pointerdown', e => { if (e.target.closest('#lmsvg')) e.preventDefault(); });   // no focus (black box, page scroll) on click / tap; Tab still focuses the map
  pop.addEventListener('pointermove', e => { if (e.pointerType !== 'mouse' || LM.pin || !e.target.closest('#lmsvg')) return; LM.sel = pick(e); lmSel(); });
  pop.addEventListener('pointerleave', e => { if (e.pointerType === 'mouse' && !LM.pin && LM.sel) { LM.sel = null; lmSel(); } });
  pop.addEventListener('click', e => { if (!e.target.closest('#lmsvg')) return; const s = pick(e); LM.sel = s; LM.pin = !!s; lmSel(); });
  pop.addEventListener('keydown', e => {
    const S = LM.data && LM.data.s || [];
    if (e.target.id === 'lmsvg' && S.length && ['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) {
      e.preventDefault(); let i = LM.sel ? S.findIndex(s => s === LM.sel || (s[0] === LM.sel[0] && s[1] === LM.sel[1])) : -1;
      i = e.key === 'Home' ? 0 : e.key === 'End' ? S.length - 1 : i < 0 ? (e.key === 'ArrowLeft' ? S.length - 1 : 0) : Math.max(0, Math.min(S.length - 1, i + (e.key === 'ArrowLeft' ? -1 : 1)));
      LM.sel = S[i]; LM.pin = true; lmSel(); return;
    }
    if (e.key !== 'Tab') return;                       // Tab walks ✕ ↔ map; past either end it leaves the popup, back to the chip
    const f = [pop.querySelector('[data-lmclose]'), $('lmsvg')].filter(Boolean), i = f.indexOf(document.activeElement), j = i + (e.shiftKey ? -1 : 1);
    e.preventDefault(); if (i >= 0 && j >= 0 && j < f.length) f[j].focus(); else lmClose(true);
  });
  document.addEventListener('click', e => { if (!LM.open) return; const p = e.composedPath(); if (!p.includes(pop) && !p.includes($('ltchip'))) lmClose(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && LM.open) { const a = document.activeElement; lmClose(a === $('ltchip') || pop.contains(a)); } });
  addEventListener('resize', lmPlace); addEventListener('scroll', lmPlace, { passive:true, capture:true });
  setInterval(() => { if (LM.open) { if (Date.now() - LM.at > 300e3) lmLoad(); else lmRender(); } }, 60000);   // new strikes every 5 min, ages every minute
})();
