/* =============================================================================
   modern-assets/js/widgets/chip-maps.js
   LOAD ORDER: 11d (after widgets/lightning-map.js; added 2026-12-06)
   PURPOSE: Popups opened from three Now-card chips (owner's request 2026-12-06):
            - Air quality chip (#aqchip) → a map about 240 km across (Xweather Raster Maps via aqmap.php: grey land/sea background, the
              modelled US AQI colours over it at part strength, borders + city names on top), a "you are here" marker with today's AQI,
              a scale bar and a key that explains every colour in words. One picture = 4 accesses; aqmap.php keeps the colours 3 h and
              the background 30 days, so the station costs at most ~8 a day, and only when someone opens it.
            - Road chip (#rdchip) → the next 24 hours of the road-surface forecast we already have (XW.rd, no extra request): a strip of
              surface states, the surface temperature with the freezing line, a readout and a key. Xweather has no road map layer for
              Japan (its road layer covers US highways), so a timeline is the honest picture. Station in Japan: link to JMA's snow map.
            - Wildfire chip (#frchip) → the list of fires nearby (fireHtml() in fire-chip.js, 2026-12-18).
            One popup element #chippop (in <body>, Popover API like #ltpop), placed by placePop, moved up when it would run off-screen.
   DECLARES: mapOwn, mapTowns, mapFit (town names in the page's language, also used by radar.js), CP, CP_CHIP, AQ_CATS, RD_C, AQM_Z, AQM_OP, cpLight, rdWord, rdRows, cpKey, cpOpen, cpClose, cpPlace, cpSync, cpRender, aqmHtml, aqmLoad, aqmXY, rdHtml, rdSel
   NEEDS AT LOAD TIME: core.js ($), quake-chip.js (hasPopover)
   USES AT RUN TIME: i18n-early.js (LANG), core.js (esc, tl, tlc, lc, T, U, locHM, wall, placePop, isHome, xwOn, placeKey, placeQs), config.js (CFG, LOC, LOC_HOME), outlook.js (XW, XW_AQ, hl, roadChip), fire-chip.js (FIRE, fireHtml), lucide
   DOM IDs TOUCHED: chippop, aqchip, rdchip, frchip, cph, cpmap, rdsvg, rdsel, rdread
   ============================================================================= */
/* ---- Town names on the maps (owner's report 2026-12-19) ----
   Xweather writes its town names into the picture, in English only. On a page in another language the maps therefore ask for a picture with
   borders only (l=lin / a=lin) and write the names themselves: cities.php, the same towns in the page's language. English keeps Xweather's
   picture, and so does every language when the names can't be had. */
const mapOwn = () => LANG !== 'en';
const mapTowns = () => fetchJ(`cities.php?l=${LANG}${posQs()}`).then(a => a.length ? a : null).catch(() => null);   // null = none: use Xweather's names
// Which names fit: rows = [lat, lon, from zoom, name], most important first; xy(lat, lon) → [x, y]; px = text height; taken = boxes [x0, y0, x1, y1] to stay clear of
function mapFit(rows, z, xy, w, h, px, taken) {
  const g = mapFit.g || (mapFit.g = document.createElement('canvas').getContext('2d')), box = [...taken], out = []; g.font = `600 ${px}px ${getComputedStyle(document.body).fontFamily}`;
  for (const [la, lo, from, t] of rows) {
    if (from > z) continue; const [x, y] = xy(la, lo), a = g.measureText(t).width / 2 + 2, b = px * .65, r = [x - a, y - b, x + a, y + b];
    if (r[0] < 2 || r[1] < 2 || r[2] > w - 2 || r[3] > h - 2 || box.some(q => r[0] < q[2] && r[2] > q[0] && r[1] < q[3] && r[3] > q[1])) continue;
    box.push(r); out.push([x, y, t]);
  }
  return out;
}
const CP = { open:false, kind:'', from:'', maps:{}, busy:'', sel:null, pin:false, key:'' };
const CP_CHIP = { aq:'aqchip', road:'rdchip', fire:'frchip' };   // popup kind → the chip that opens it
// US AQI categories: Xweather's map colours (EPA), the range and what it means. The key repeats the words, so colour is never the only clue.
const AQ_CATS = [
  ['Good', '#00e400', '0–50', 'Air is clean; enjoy being outside.'],
  ['Moderate', '#ffff00', '51–100', 'Fine for most people; very sensitive people may notice it.'],
  ['Unhealthy for sensitive groups', '#ff7e00', '101–150', 'Children, older adults and people with heart or lung problems should take it easier outside.'],
  ['Unhealthy', '#ff0000', '151–200', 'Everyone may feel it; cut down long or hard activity outside.'],
  ['Very unhealthy', '#8f3f97', '201–300', 'Health alert: everyone should limit time outside.'],
  ['Hazardous', '#7e0023', '301+', 'Emergency conditions: stay indoors.']];
// Road surface states (Xweather's words), colours per theme (all >= 3:1 on the popup; snow in the light theme is white with a slate edge)
const RD_C = { DRY:['#a8a29e', '#78716c'], MOIST:['#5eead4', '#0d9488'], WET:['#38bdf8', '#2563eb'], SLUSH:['#a78bfa', '#7c3aed'], SNOW:['#f8fafc', '#f8fafc'], ICE:['#f472b6', '#db2777'] };
const AQM_Z = 8, AQM_OP = { d:.45, l:.5 };          // zoom 8 at 512 px ≈ 240 km across at 40°N (aqmap.php); colour strength over the grey background
const cpLight = () => document.documentElement.classList.contains('light');
const rdWord = c => { const w = tlc('road', String(c).toLowerCase()); return w.charAt(0).toLocaleUpperCase(lc('en-GB')) + w.slice(1); };   // 'Wet' in the key and readout (the chip uses it mid-sentence)

/* ---- Air-quality map ---- */
// Pixel position (in the 512 px picture) of a point, from the picture's centre: Web Mercator at zoom 8 (256 px tiles)
function aqmXY(c, lat, lon) {
  const n = 256 * 2 ** AQM_Z, x = l => (l + 180) / 360 * n, y = a => { const s = Math.sin(a * Math.PI / 180); return (.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI)) * n; };
  return [256 + x(lon) - x(c[1]), 256 + y(lat) - y(c[0])];
}
async function aqmLoad() {
  if (!xwOn()) return;                                                // no Xweather key: no map, only the key to the numbers
  const th = cpLight() ? 'l' : 'd', k = placeKey() + '|' + th, M = CP.maps[k] || (CP.maps[k] = {});
  const stale = !M.aq || Date.now() - M.at > 1800e3; if (CP.busy === k || (M.base && M.lab && !stale) || (M.fail && Date.now() - M.fail < 300e3)) return;
  CP.busy = k; cpRender();
  const get = async l => { const r = await fetch(`${CFG.aqmap || 'aqmap.php'}?l=${l}&t=${th}${placeQs()}`); if (!r.ok) throw new Error(l);
    return { u:URL.createObjectURL(await r.blob()), v:+r.headers.get('X-Map-Valid') || null, c:(r.headers.get('X-Map-Center') || '').split(',').map(Number) }; };
  if (mapOwn() && M.towns === undefined) M.towns = await mapTowns(); const own = !!M.towns;
  try {
    const [b, a, l] = await Promise.all([M.base ? M.base : get('base'), stale ? get('aq') : M.aq, M.lab ? M.lab : own ? get('lin').catch(() => get('lab')) : get('lab')]);
    if (stale && M.aq) URL.revokeObjectURL(M.aq.u);
    Object.assign(M, { base:b, aq:a, lab:l, at:Date.now(), fail:0 });
  } catch (e) { M.fail = Date.now(); }
  CP.busy = ''; cpRender();
}
function aqmHtml() {
  const th = cpLight() ? 'l' : 'd', M = CP.maps[placeKey() + '|' + th] || {}, a = XW.aq && XW.aq.aqi != null ? XW.aq : null;
  const cat = a ? (XW_AQ[String(a.category).toLowerCase()] || a.category) : '', km = U.w !== 'mph';
  let h = `<div class="aphd tphd"><b id="cph">${esc(tl('Air quality around {p}', { p:tl(LOC.name) }))}</b><button type="button" class="btn !py-0.5" data-cpclose aria-label="${esc(tl('Close the map'))}">✕</button></div>`;
  // visitor places get their number from Open-Meteo (wx.php?a=aq) but the map from Xweather: the two models can differ, so say where each comes from
  const other = !!(a && a.src && a.src !== 'Xweather');
  h += '<div class="aqbody"><div>';
  if (a) h += `<p class="aqnow"><span class="aqdot" style="background:#${esc(a.color || '9ca3af')}"></span>${esc(other ? tl('Here now ({s}): AQI {n} · {c}', { s:a.src, n:a.aqi, c:tlc('aq', cat) }) : tl('Here now: AQI {n} · {c}', { n:a.aqi, c:tlc('aq', cat) }))}</p>`;
  if (M.base && M.aq && M.lab && M.aq.c.length === 2) {
    const c = M.aq.c, [x, y] = aqmXY(c, LOC.lat, LOC.lon), mpp = 156543.034 * Math.cos(c[0] * Math.PI / 180) / 2 ** AQM_Z;
    const sb = (km ? 50000 : 48280.3) / mpp, lab = km ? '50 km' : '30 mi', tag = a && !other ? `AQI ${a.aqi}` : '', tw = tag.length * 11.5 + 22;   // SVG units: the 512 px picture is shown about 340 px wide, so text is drawn at 19–17 units
    const at = t => { const [p, q] = aqmXY(c, t[0], t[1]); return Math.hypot(p - x, q - y) < 20; }, near = (M.towns || []).find(t => t[2] <= AQM_Z && at(t));   // the city shown itself: its name beside the marker, not under it
    h += `<div class="aqmap" id="cpmap" role="img" aria-label="${esc(tl('Map of modelled air quality around {p}. The key below explains the colours.', { p:tl(LOC.name) }))}">`
      + `<img src="${M.base.u}" alt="" class="aqbase"><img src="${M.aq.u}" alt="" style="opacity:${AQM_OP[th]}"><img src="${M.lab.u}" alt=""${M.towns ? ' class="mapbd"' : ''}>`
      + `<svg viewBox="0 0 512 512" aria-hidden="true">${M.towns ? `<g class="aqtn">${near ? `<text x="${(x + 14).toFixed(1)}" y="${(y + 6).toFixed(1)}" style="text-anchor:start">${esc(near[3])}</text>` : ''}${mapFit(M.towns.filter(t => !at(t)), AQM_Z, (p, q) => aqmXY(c, p, q), 512, 512, 18, [[x - 12, y - 12, x + (near ? near[3].length * 18 : 0) + 12, y + 12], [x - tw / 2 - 4, y - 54, x + tw / 2 + 4, y - 16], [0, 450, sb + 48, 512]]).map(([p, q, t]) => `<text x="${p.toFixed(1)}" y="${(q + 6).toFixed(1)}">${esc(t)}</text>`).join('')}</g>` : ''}<g class="aqme"><circle cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="9" class="aqring"/><circle cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="4.5"/></g>`
      + (tag ? `<g class="aqtag"><rect x="${(x - tw / 2).toFixed(1)}" y="${(y - 50).toFixed(1)}" width="${tw.toFixed(1)}" height="30" rx="15"/><text x="${x.toFixed(1)}" y="${(y - 28.5).toFixed(1)}">${esc(tag)}</text></g>` : '')
      + `<g class="aqsb"><rect x="12" y="458" width="${(sb + 28).toFixed(1)}" height="42" rx="8"/><path d="M26 490v-9h${sb.toFixed(1)}v9"/><text x="${(26 + sb / 2).toFixed(1)}" y="477">${lab}</text></g></svg></div>`;
    h += `<p class="m aqvalid">${other ? esc(tl('The number above is from {s} and the map from Xweather; the two models can differ.', { s:a.src })) + ' ' : ''}${esc(M.aq.v ? tl('Model estimate for {t} (US Air Quality Index, Xweather). Each colour is an average over a wide area, so the air right next to a busy road or a fire can be worse than shown.', { t:locHM(M.aq.v * 1000) }) : tl('Model estimate (US Air Quality Index, Xweather). Each colour is an average over a wide area, so the air right next to a busy road or a fire can be worse than shown.'))}</p>`;
  } else if (xwOn()) h += `<div class="aqmap aqwait"><p class="m">${esc(CP.busy || !M.fail ? tl('Loading the map…') : tl("The map isn't available right now. Please try again later."))}</p></div>`;
  h += '</div><div>';
  h += `<ul class="aqleg" aria-label="${esc(tl('What the colours mean'))}">` + AQ_CATS.map(([n, col, rng, mean]) =>
    `<li${n === cat ? ' class="aqcur" aria-current="true"' : ''}><span class="aqsw"><i style="background:${col};opacity:${AQM_OP[th]}"></i></span><span><b>${esc(tlc('aq', n))}</b> <span class="m">${rng}</span>${n === cat ? ` <span class="aqhere">${esc(tl('now here'))}</span>` : ''}<span class="m aqadv">${esc(tl(mean))}</span></span></li>`).join('') + '</ul>';
  return h + (xwOn() ? `<p class="lmcredit m">${esc(tl('Map and air quality: Xweather.'))}</p>` : '') + '</div></div>';
}

/* ---- Road timeline ---- */
function rdRows() { const d = XW.rd, nowS = Date.now() / 1000; return d && d.ok ? (d.periods || []).filter(p => p[0] >= nowS - 1800).slice(0, 25) : []; }
function rdHtml() {
  const rows = rdRows(), d = XW.rd || {}, li = cpLight() ? 1 : 0, deg = c => Math.round(T(c * 9 / 5 + 32)), jh = ts => hl(wall(ts * 1000).getUTCHours());
  let h = `<div class="aphd tphd"><b id="cph">${esc(tl('Road surface, next 24 hours'))}</b><button type="button" class="btn !py-0.5" data-cpclose aria-label="${esc(tl('Close the road forecast'))}">✕</button></div>`;
  if (d.road) h += `<p class="m">${esc(d.road)}</p>`;
  if (!rows.length) return h + `<p class="m">${esc(tl('No road forecast right now.'))}</p>`;
  const W = 340, x0 = 8, x1 = W - 30, n = rows.length, cw = (x1 - x0) / n, X = i => x0 + cw * (i + .5);
  const ts = rows.map(r => r[2]).filter(v => v != null), lo = Math.min(0, ...ts) - 1, hi = Math.max(2, ...ts) + 1, Y = c => 112 - (c - lo) / (hi - lo) * 62;
  let s = `<svg viewBox="0 0 ${W} 150" class="rdsvg" id="rdsvg" tabindex="0" role="img" aria-label="${esc(tl('Road surface state and temperature for the next 24 hours. Use the arrow keys to read each hour.'))}">`;
  rows.forEach((r, i) => { const c = RD_C[r[1]]; s += `<rect x="${(x0 + cw * i + .5).toFixed(1)}" y="8" width="${(cw - 1).toFixed(1)}" height="22" rx="2" fill="${c ? c[li] : 'none'}"${li && r[1] === 'SNOW' ? ' stroke="#475569"' : ''}/>`; });
  const fz = Y(0);   // 0 °C: below it wet roads can freeze
  s += `<line x1="${x0}" x2="${x1}" y1="${fz.toFixed(1)}" y2="${fz.toFixed(1)}" class="rdfz"/><text x="${x1 + 4}" y="${(fz + 3.5).toFixed(1)}" class="rdlab">${deg(0)}°</text>`;
  const pts = rows.map((r, i) => r[2] == null ? null : `${X(i).toFixed(1)},${Y(r[2]).toFixed(1)}`).filter(Boolean);
  s += `<polyline points="${pts.join(' ')}" class="rdline"/>`;
  rows.forEach((r, i) => { const hr = wall(r[0] * 1000).getUTCHours(); if (hr % (n > 16 ? 6 : 3) === 0) s += `<text x="${X(i).toFixed(1)}" y="140" class="rdlab" text-anchor="middle">${esc(hl(hr))}</text>`; });
  s += `<g id="rdsel"></g></svg>`;
  const lw = rows.reduce((m, r) => r[2] != null && (m == null || r[2] < m[2]) ? r : m, null);
  h += s + `<p class="lmread" id="rdread" aria-live="polite"></p>`;
  const seen = Object.keys(RD_C).filter(k => rows.some(r => r[1] === k));
  h += `<div class="lmleg">${seen.map(k => `<span><svg width="14" height="10" aria-hidden="true"><rect x=".5" y=".5" width="13" height="9" rx="2" fill="${RD_C[k][li]}"${li && k === 'SNOW' ? ' stroke="#475569"' : ''}/></svg>${esc(rdWord(k))}</span>`).join('')}`
    + `<span><svg width="18" height="10" aria-hidden="true"><line x1="0" x2="18" y1="5" y2="5" class="rdline"/></svg>${esc(tl('Surface temperature'))}</span><span><svg width="18" height="10" aria-hidden="true"><line x1="0" x2="18" y1="5" y2="5" class="rdfz"/></svg>${esc(tl('Freezing'))}</span></div>`;
  if (lw) h += `<p>${esc(tl('Lowest surface temperature {v} around {h}.', { v:`${deg(lw[2])}°${U.t}`, h:jh(lw[0]) }))}</p>`;
  h += `<p class="m">${esc(tl('Dry, moist, wet, slush, snow or ice are modelled states, not observations.'))}</p>`;
  if (isHome() && LOC_HOME.cc === 'JP') h += `<p><a href="https://www.jma.go.jp/bosai/snow/" target="_blank" rel="noopener" class="cplink">${esc(tl('Snow depth and snowfall map (JMA)'))}<i data-lucide="external-link" class="w-3 h-3"></i></a></p>`;
  return h + `<p class="lmcredit m">${esc(tl('Road forecast: Xweather.'))}</p>`;
}
function rdSel() {
  const g = $('rdsel'), out = $('rdread'), rows = rdRows(); if (!g || !out) return;
  const i = CP.sel, r = i == null ? null : rows[i];
  if (!r) { g.innerHTML = ''; out.textContent = tl(matchMedia('(hover: hover)').matches ? 'Hover over the strip to read each hour' : 'Tap the strip to read each hour'); return; }
  const W = 340, x0 = 8, x1 = W - 30, cw = (x1 - x0) / rows.length, x = x0 + cw * (i + .5);
  g.innerHTML = `<line x1="${x.toFixed(1)}" x2="${x.toFixed(1)}" y1="4" y2="120" class="rdx"/>`;
  out.textContent = [hl(wall(r[0] * 1000).getUTCHours()), r[1] ? rdWord(r[1]) : '?', r[2] != null ? tl('surface {v}', { v:`${Math.round(T(r[2] * 9 / 5 + 32))}°${U.t}` }) : ''].filter(Boolean).join(' · ');
}

/* ---- Popup ---- */
function cpRender() {
  const p = $('chippop'); if (!p || !CP.open) return;
  const st = p.scrollTop, foc = document.activeElement && p.contains(document.activeElement) ? (document.activeElement.id || (document.activeElement.matches('[data-cpclose]') ? 'x' : '')) : '';
  p.innerHTML = CP.kind === 'aq' ? aqmHtml() : CP.kind === 'fire' ? fireHtml() : rdHtml(); lucide.createIcons();
  CP.key = cpKey(); if (CP.kind === 'road') rdSel();
  const f = foc === 'x' ? p.querySelector('[data-cpclose]') : foc && $(foc); if (f) f.focus();
  p.scrollTop = st; cpPlace();
}
const cpKey = () => [CP.kind, placeKey(), cpLight(), U.t, U.w, LANG, CP.kind === 'aq' ? XW.aq && XW.aq.aqi : CP.kind === 'fire' ? FIRE.d && FIRE.d.at : XW.rd && XW.rd.at].join('|');
function cpOpen(kind, kbd) {
  if (CP.open) cpClose();
  Object.assign(CP, { open:true, kind, from:CP_CHIP[kind], sel:null, pin:false });
  const p = $('chippop'); p.hidden = false; p.scrollTop = 0; p.setAttribute('aria-labelledby', 'cph'); if (hasPopover) try { p.showPopover(); } catch (e) {}
  const c = $(CP.from); if (c) c.setAttribute('aria-expanded', 'true');
  cpRender(); if (kind === 'aq') aqmLoad();
  if (kbd) { const f = $('rdsvg') || p.querySelector('[data-cpclose]'); if (f) f.focus(); }
}
function cpClose(refocus) {
  if (!CP.open) return; CP.open = false;
  const p = $('chippop'); if (hasPopover) try { p.hidePopover(); } catch (e) {} p.hidden = true;
  const c = $(CP.from); if (c) { c.setAttribute('aria-expanded', 'false'); if (refocus) c.focus(); }
}
// Same placement as the strike map: under / over the chip; when too tall it moves up over what is above it
function cpPlace() {
  if (!CP.open) return; const c = $(CP.from), p = $('chippop'), wide = CP.kind === 'aq' && xwOn() && document.documentElement.clientWidth >= 720;
  p.classList.toggle('aqwide', wide);   // air-quality map on wide screens: map left, key right (no scrolling); phones: compact key under the map
  if (!c || !placePop(p, c, wide ? 700 : 400)) { cpClose(); return; }
  const vh = document.documentElement.clientHeight, edge = 8, st = p.scrollTop, h = Math.min(p.scrollHeight + 2, vh - 2 * edge);
  if (p.getBoundingClientRect().top + h > vh - edge || p.clientHeight < p.scrollHeight) {
    p.style.maxHeight = h + 'px'; p.style.top = Math.max(edge, Math.min(parseFloat(p.style.top), vh - edge - h)) + 'px'; p.scrollTop = st;
  }
  p.style.overflowY = p.scrollHeight > p.clientHeight + 1 ? '' : 'hidden';
}
// Called by renderOutlook after every redraw: follow the rebuilt chip, close when it has gone, redraw after a theme / unit / data change
function cpSync() {
  if (!CP.open) return; const c = $(CP.from); if (!c) { cpClose(); return; }
  c.setAttribute('aria-expanded', 'true');
  if (cpKey() !== CP.key) { cpRender(); if (CP.kind === 'aq') aqmLoad(); } else cpPlace();
}

(() => {
  const pop = $('chippop'); if (!pop) return;
  $('outlook').addEventListener('click', e => {
    const b = e.target.closest('#aqchip, #rdchip, #frchip'); if (!b) return;
    const k = Object.keys(CP_CHIP).find(x => CP_CHIP[x] === b.id);
    if (CP.open && CP.kind === k) cpClose(); else cpOpen(k, e.detail === 0);
  });
  pop.addEventListener('click', e => { if (e.target.closest('[data-cpclose]')) cpClose(true); });
  const pick = e => { const sv = $('rdsvg'), n = rdRows().length; if (!sv || !n) return null; const r = sv.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * 340;
    return x < 8 || x > 310 ? null : Math.max(0, Math.min(n - 1, Math.floor((x - 8) / (302 / n)))); };
  pop.addEventListener('pointerdown', e => { if (e.target.closest('#rdsvg')) e.preventDefault(); });   // no focus box / page jump on a click or tap
  pop.addEventListener('pointermove', e => { if (e.pointerType !== 'mouse' || CP.pin || !e.target.closest('#rdsvg')) return; CP.sel = pick(e); rdSel(); });
  pop.addEventListener('pointerleave', e => { if (e.pointerType === 'mouse' && !CP.pin && CP.sel != null) { CP.sel = null; rdSel(); } });
  pop.addEventListener('click', e => { if (!e.target.closest('#rdsvg')) return; const i = pick(e); CP.pin = i != null && !(CP.pin && CP.sel === i); CP.sel = CP.pin ? i : null; rdSel(); });
  pop.addEventListener('keydown', e => {
    const n = rdRows().length;
    if (e.target.id === 'rdsvg' && n && ['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) {
      e.preventDefault(); const i = CP.sel;
      CP.sel = e.key === 'Home' ? 0 : e.key === 'End' ? n - 1 : i == null ? (e.key === 'ArrowLeft' ? n - 1 : 0) : Math.max(0, Math.min(n - 1, i + (e.key === 'ArrowLeft' ? -1 : 1)));
      CP.pin = true; rdSel(); return;
    }
    if (e.key !== 'Tab') return;                      // Tab walks through the popup; past either end it closes, back to the chip
    const f = [...pop.querySelectorAll('button, a[href], [tabindex="0"]')].filter(x => x.offsetParent !== null);
    const i = f.indexOf(document.activeElement), j = i + (e.shiftKey ? -1 : 1);
    e.preventDefault(); if (i >= 0 && j >= 0 && j < f.length) f[j].focus(); else cpClose(true);
  });
  document.addEventListener('click', e => { if (!CP.open) return; const p = e.composedPath(); if (!p.includes(pop) && !p.includes($(CP.from))) cpClose(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && CP.open) { const a = document.activeElement; cpClose(a === $(CP.from) || pop.contains(a)); } });
  addEventListener('resize', cpPlace); addEventListener('scroll', cpPlace, { passive:true, capture:true });
})();
