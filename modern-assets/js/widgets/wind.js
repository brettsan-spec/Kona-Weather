/* =============================================================================
   modern-assets/js/widgets/wind.js
   LOAD ORDER: 5 of 21   (after shared/weather-icon.js)
   PURPOSE: Wind widget: Beaufort scale and colours, fast 2-second "Now" wind polling, the fading trail behind the wind-direction
            dot, and renderWind() which paints the wind card from one reading.
   STAGE A: original code moved verbatim. STAGE B: added at the end - "let cardinal = 0;" (moved from render.js) and
   renderWind() whose body is the "// Wind" block of the old render(), verbatim, plus a destructuring line and "return
   b;".
   DECLARES (19): BFT, WCOL, beaufort, windTint, WN, paintWindNow, windChill, pollWindNow, TR, trailStart, trailFrame, cardinal, windHot, wArc, wRangePic, windRange, wgridCv, wgridFit, renderWind
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $, U, W, num, reduced, set, str, toMph, tween, atHome, tl, T
      config.js: CFG, K
      render.js: render
      widgets/wind-rose.js: DIRN (compass words: "NW 309°" in the Modern centre, the Simple readout and the range tooltip)
   DOM IDs TOUCHED: bft, needle, ticks, wavg, wchill, wchillu, wdeg, wdir, wdot, wgust, wgrid, wdeg2, wnow, wnowc, wpk, wpkt, wrange, wrangeg, wread, wrun, wrunu, wtrail
   ============================================================================= */
/* ================= WIND STRENGTH COLOURS + FAST "NOW" =================
   Five colours from the Beaufort scale: blue (calm to gentle, 0-3), green (moderate / fresh, 4-5),
   yellow (strong breeze, 6), orange (near gale / gale, 7-8), red (strong gale or worse, 9+). */
const BFT = [[0,'Calm'],[1,'Light air'],[4,'Light breeze'],[8,'Gentle breeze'],[13,'Moderate breeze'],[19,'Fresh breeze'],[25,'Strong breeze'],[32,'Near gale'],[39,'Gale'],[47,'Strong gale'],[55,'Storm'],[64,'Violent storm'],[73,'Hurricane force']];
const WCOL = { dark:['#38bdf8', '#4ade80', '#facc15', '#fb923c', '#ef4444'], light:['#0369a1', '#15803d', '#a16207', '#c2410c', '#b91c1c'] };   // light theme: deeper shades, each ≥ 4.5:1 on white (WCAG AA; owner's request 2026-12-03)
function beaufort(mph) {
  let n = 0; BFT.forEach((b, i) => { if (mph >= b[0]) n = i; });
  return { n, name:BFT[n][1], lvl:mph < 13 ? 0 : mph < 25 ? 1 : mph < 32 ? 2 : mph < 47 ? 3 : 4 };
}
function windTint(id, mph) {
  const el = $(id); if (!el || mph == null) return null;
  const b = beaufort(mph), c = WCOL[document.documentElement.classList.contains('light') ? 'light' : 'dark'][b.lvl];
  el.parentElement.style.color = c; el.parentElement.title = tl('Beaufort {n}: {name}', { n:b.n, name:tl(b.name) });
  return c;
}
const WN = { mph:null, t:0, busy:false };     // latest instantaneous wind (mph) and when it was read
function paintWindNow() {
  const v = WN.mph == null ? null : W(WN.mph), fmt = x => x.toFixed(U.w === 'm/s' ? 1 : 0);
  tween('wnow', v, fmt, 80, W(1)); tween('wnowc', v, fmt, 80, W(1));   // Simple: the "Now" figure under the compass; Modern: the compass centre
  const c = windTint('wnow', WN.mph); windTint('wnowc', WN.mph); if (c) $('needle').firstElementChild.setAttribute('fill', c);
}
/* Wind chill in °F from air °F and wind mph (US NWS / Environment Canada formula). Only defined at or below 50 °F with wind of
   3 mph or more; otherwise it is the air temperature (CumulusMX does the same). Used for visitor places; the station sends its own. */
const windChill = (tF, mph) => tF == null ? null : mph == null || tF > 50 || mph < 3 ? tF : 35.74 + .6215 * tF - 35.75 * mph ** .16 + .4275 * tF * mph ** .16;
/* Re-reads the (tiny) realtime file every CFG.windInterval ms and updates ONLY the wind "Now" figure,
   its colour and the compass fill. It pauses while the tab is hidden and never overlaps itself. */
async function pollWindNow() {
  if (!atHome() || document.hidden || WN.busy) return;           // only the station has a 2-second wind reading
  WN.busy = true; const t = Date.now();
  try {
    const r = await fetch(CFG.dataUrl + '?_=' + t, { cache:'no-store', signal:AbortSignal.timeout ? AbortSignal.timeout(5000) : undefined });
    if (!r.ok) throw 0;
    const d = await r.json(), v = parseFloat(d[K.wlatest]);
    if (isFinite(v) && t >= WN.t) { WN.t = t; WN.mph = toMph(v, str(d, 'wUnit') || 'mph'); paintWindNow(); }
  } catch (e) { /* keep the last value; the regular poll reports connection problems */ }
  WN.busy = false;
}
document.addEventListener('visibilitychange', () => { if (!document.hidden) pollWindNow(); });

/* Fading trail behind the wind-direction dot: samples the dot's animated position each frame and draws the recent path */
const TR = { pts:[], raf:0, on:false, off:0 };
function trailStart() { TR.on = true; clearTimeout(TR.off); TR.off = setTimeout(() => { TR.on = false; }, 2100); if (!TR.raf) TR.raf = requestAnimationFrame(trailFrame); }
function trailFrame(now) {
  TR.raf = 0; const g = $('wtrail'), m = /matrix\(([^)]+)\)/.exec(getComputedStyle($('wdot')).transform || ''), LIFE = 650;
  if (m && TR.on) { const p = m[1].split(',').map(Number), th = Math.atan2(p[1], p[0]); TR.pts.push({ x:100 + 92 * Math.sin(th), y:100 - 92 * Math.cos(th), t:now }); }
  TR.pts = TR.pts.filter(q => now - q.t < LIFE);
  let s = '';
  for (let i = 1; i < TR.pts.length; i++) {
    const a = TR.pts[i - 1], b = TR.pts[i], k = 1 - (now - b.t) / LIFE; if (Math.hypot(b.x - a.x, b.y - a.y) < .05) continue;
    s += `<path d="M${a.x.toFixed(1)} ${a.y.toFixed(1)}L${b.x.toFixed(1)} ${b.y.toFixed(1)}" stroke-opacity="${(k * .75).toFixed(2)}" stroke-width="${(1 + 2 * k).toFixed(2)}"/>`;
  }
  g.innerHTML = s;
  if (TR.on || TR.pts.length) TR.raf = requestAnimationFrame(trailFrame);
}
/* Compass dial (owner's request 2026-12-11, a more modern look): a bezel of ticks every 5°, longer every 30°, longest at N/E/S/W,
   drawn once (the dial never changes; the markup has the letters inside the ring). */
(() => { const g = $('ticks'); if (!g) return; let s = '';
  for (let a = 0; a < 360; a += 5) { const k = a % 90 ? a % 30 ? 1 : 2 : 3, q = a * Math.PI / 180, x = Math.sin(q), y = -Math.cos(q), r2 = 91 - [0, 4.5, 8, 11][k];
    s += `<line class="tk${k}" x1="${(100 + x * 91).toFixed(2)}" y1="${(100 + y * 91).toFixed(2)}" x2="${(100 + x * r2).toFixed(2)}" y2="${(100 + y * r2).toFixed(2)}"/>`; }
  g.innerHTML = s; })();
// An arc on the ring from bearing a0 clockwise to a1 (degrees), radius r
const wArc = (a0, a1, r) => { const p = a => { const q = a * Math.PI / 180; return `${(100 + r * Math.sin(q)).toFixed(2)} ${(100 - r * Math.cos(q)).toFixed(2)}`; }, sp = ((a1 - a0) % 360 + 360) % 360;
  return `M${p(a0)}A${r} ${r} 0 ${sp > 180 ? 1 : 0} 1 ${p(a0 + sp)}`; };
/* How far the wind has swung in the last 10 minutes: CumulusMX's BearingRangeFrom10 → BearingRangeTo10 (clockwise), as a band under
   the ticks (#wrangeg: a picture worked out pixel by pixel on a canvas, so the fade is smooth; drawing it from short arcs showed seams, and
   the CSS conic gradient in a <foreignObject> it used until 2026-12-24 wasn't scaled with the dial by Safari/iPad, owner's report).
   Owner's choice 2026-12-11: brightest at the 10-minute average direction (avgbearing; the middle of the range if it's missing or
   outside), fading to each end, in the wind-strength colour of the average wind (WCOL, like the speed figures). Station only (visitor
   places have no such reading); hidden when calm (< 1 mph average: the bearing means nothing) or with no spread. A swing of nearly the
   whole circle is drawn as 359°. #wrange (transparent arc on top) carries the tooltip. */
// The band as a PNG: the <image> spans dial units 8…192 (ring r 92 round 100,100), drawn at 3 px a unit (sharp up to ~3× screens at 11rem).
// Each pixel of the ring r 80–91 gets the fade's alpha for its bearing; edges eased over ~0.4 unit / 0.6° so they look smooth.
function wRangePic(f, sp, pk, rgb, mx) {
  const K = 3, N = 184 * K, cv = document.createElement('canvas'); cv.width = cv.height = N;
  const cx = cv.getContext('2d'), im = cx.createImageData(N, N), a = im.data, R0 = 80, R1 = 91, E = .4;
  for (let y = 0; y < N; y++) { const dy = (y + .5) / K - 92; for (let x = 0; x < N; x++) { const dx = (x + .5) / K - 92, r = Math.hypot(dx, dy);
    if (r < R0 - E || r > R1 + E) continue;
    const m = (((Math.atan2(dx, -dy) * 180 / Math.PI - f) % 360) + 360) % 360; if (m > sp + .6) continue;
    const u = m <= pk ? (pk - m) / Math.max(pk, 1) : (m - pk) / Math.max(sp - pk, 1);
    const ed = Math.min(1, (r - R0 + E) / (2 * E), (R1 + E - r) / (2 * E), (sp + .6 - m) / 1.2, (m + .6) / 1.2);
    const al = (.1 + .9 * (1 - Math.min(1, u)) ** 1.6) * mx * ed, i = (y * N + x) * 4;
    a[i] = rgb[0]; a[i + 1] = rgb[1]; a[i + 2] = rgb[2]; a[i + 3] = Math.round(al * 255); } }
  cx.putImageData(im, 0, 0); return cv.toDataURL();
}
function windRange(d, avgMph) {
  const el = $('wrange'), g = $('wrangeg'); if (!el || !g) return;
  const f = num(d, 'brFrom'), t = num(d, 'brTo'), sp = Math.min(359, f == null || t == null ? 0 : ((t - f) % 360 + 360) % 360);
  if (!sp || avgMph == null || avgMph < 1) { el.setAttribute('d', ''); el.firstChild.textContent = ''; g.classList.add('off'); return; }
  const L = document.documentElement.classList.contains('light'), c = WCOL[L ? 'light' : 'dark'][beaufort(avgMph).lvl], rgb = [1, 3, 5].map(i => parseInt(c.substr(i, 2), 16)).join(','), mx = L ? .55 : .62;
  const ab = num(d, 'avgBearing'); let pk = ab == null ? sp / 2 : ((ab - f) % 360 + 360) % 360; if (pk > sp) pk = sp / 2;
  const key = [f, sp, pk, c, mx].join('|'); if (g.dataset.k !== key) { g.dataset.k = key; g.setAttribute('href', wRangePic(f, sp, pk, rgb.split(',').map(Number), mx)); }
  g.classList.remove('off');
  el.setAttribute('d', wArc(f, f + sp, 85.5));
  el.firstChild.textContent = tl('Wind direction in the last 10 minutes: from {a} to {b} ({x}° to {y}°)', { a:DIRN[Math.round(f / 22.5) % 16], b:DIRN[Math.round(t / 22.5) % 16], x:Math.round(f), y:Math.round(t) });
}
/* Same card height in both compass styles (owner's report 2026-12-11: switching Modern ↔ Simple made the page jump). A label under the
   figures that needs two lines (e.g. French "Refroidissement éolien °C" in a phone-width cell) only exists in one style, so: measure every
   label of both styles on one line (canvas, so hidden ones count too) against the narrowest cell either style uses, and if any would wrap,
   both styles reserve two label lines (#wgrid.w2l). Run after each render, on a style switch and on resize. */
let wgridCv = null;
function wgridFit() {
  const g = $('wgrid'); if (!g) return;
  const labs = [...g.children].map(c => c.lastElementChild).filter(Boolean), vis = labs.find(l => l.offsetParent); if (!vis) return;
  const cs = getComputedStyle(vis), gs = getComputedStyle(g), n = atHome() || !g.classList.contains('nochill') ? 3 : 2, gap = parseFloat(gs.columnGap) || 0;
  const cw = (g.clientWidth - gap * (n - 1)) / n, cx = (wgridCv ||= document.createElement('canvas').getContext('2d'));
  cx.font = `${cs.fontWeight} ${cs.fontSize} ${cs.fontFamily}`;
  g.classList.toggle('w2l', labs.some(l => cx.measureText(l.textContent.replace(/\s+/g, ' ').trim()).width > cw - 1));
  // Peak gust | Wind run strip (.tpair): when either label won't fit its half on one line (el, fr, es: "Διαδρομή ανέμου σήμερα"), stack the two
  // as full-width "label … value" rows (.tp1) instead of letting both wrap: the card stays near its old height (owner's choice 2026-12-14)
  const tp = g.parentElement.querySelector('.tpair'); if (tp) { const tl2 = [...tp.querySelectorAll(':scope > div > div:first-child')], ts = getComputedStyle(tp);
    const hw = (tp.clientWidth - (parseFloat(ts.columnGap) || 0)) / 2, ls = getComputedStyle(tl2[0]); cx.font = `${ls.fontWeight} ${ls.fontSize} ${ls.fontFamily}`;
    tp.classList.toggle('tp1', tl2.some(l => cx.measureText(l.textContent.replace(/\s+/g, ' ').trim()).width > hw - 1)); }
}
addEventListener('resize', () => { clearTimeout(wgridFit.t); wgridFit.t = setTimeout(wgridFit, 150); });
// Wind widget painting. Called by render(). c.w = reading in mph. Returns the wind bearing, which render() passes on to the sky logic.
let cardinal = 0;
let windHot = 0;                                  // timer id: switches the dot/readout highlight off after the 2 s glide (was stored on render.wt)
function renderWind(d, c) {
  const { w, t, deg } = c;
  // Wind chill (Modern card): the station's own CumulusMX value, else worked out from the temperature and average wind
  // Whole degrees; coloured like Average/Gust (by the average wind's strength, no Beaufort title so the cell's own tooltip shows); flashes via FLASH
  { const tf = t('temp'), av = w('wavg'), on = tf != null && av != null && tf <= 50 && av >= 3;   // only meaningful when cold (≤ 10 °C / 50 °F) and windy (≥ 3 mph); otherwise the box is hidden
    $('wgrid').classList.toggle('nochill', !on);
    const wc = t('wchill') ?? windChill(tf, av); set('wchill', wc == null ? '--' : String(Math.round(T(wc)) || 0)); set('wchillu', deg);
    if (av != null) $('wchill').parentElement.style.color = WCOL[document.documentElement.classList.contains('light') ? 'light' : 'dark'][beaufort(av).lvl]; }
  // Wind
  const wf = v => v.toFixed(U.w === 'm/s' ? 1 : 0), Wn = v => v == null ? null : W(v), wk = W(1);   // wk = display units per mph
  if (WN.mph == null) WN.mph = w('wlatest') ?? w('wavg');     // after that, only pollWindNow() changes it
  tween('wavg', Wn(w('wavg')), wf, 80, wk); tween('wgust', Wn(w('wgust')), wf, 80, wk);
  paintWindNow(); windTint('wavg', w('wavg')); windTint('wgust', w('wgust'));
  // today's peak gust (with the time Cumulus recorded it) and today's wind run; Cumulus reports wind run in mi / km / nm to match its wind unit
  const gm = w('wgustMax'); set('wpk', gm == null ? '--' : wf(W(gm))); windTint('wpk', gm); set('wpkt', str(d,'wgustMaxT') ? '(' + str(d,'wgustMaxT') + ')' : '');
  const wr = num(d,'windrun'), wmi = wr == null ? null : (str(d,'wUnit') || 'mph') === 'mph' ? wr : str(d,'wUnit') === 'kts' ? wr * 1.15078 : wr / 1.609344;
  set('wrun', wmi == null ? '--' : (U.w === 'mph' ? wmi : wmi * 1.609344).toFixed(1)); set('wrunu', U.w === 'mph' ? 'mi' : 'km');
  document.querySelectorAll('.wu').forEach(e => e.textContent = U.w);
  const b = num(d,'bearing') ?? 0;
  let diff = ((b - cardinal) % 360 + 540) % 360 - 180; cardinal += diff;   // shortest rotation
  const wms = reduced() ? 0 : 2000, ease = `transform ${wms}ms cubic-bezier(.22,.8,.3,1)`, dot = $('wdot');
  $('needle').style.transition = ease; $('needle').style.transform = `rotate(${cardinal}deg)`;
  dot.style.transition = ease; dot.style.transform = `rotate(${cardinal}deg)`;
  if (wms && Math.abs(diff) >= .5) {                                // the dot is travelling: light it and the readout for the 2 s
    dot.classList.add('moving'); $('wread').classList.add('hot'); $('wdeg2').classList.add('hot'); clearTimeout(windHot); trailStart();
    windHot = setTimeout(() => { dot.classList.remove('moving'); $('wread').classList.remove('hot'); $('wdeg2').classList.remove('hot'); }, wms);
  }
  const dg = v => ((Math.round(v) % 360) + 360) % 360, dn = v => DIRN[Math.round(dg(v) / 22.5) % 16];   // compass word of the CURRENT bearing (the Simple line used to show today's most common direction next to the current degrees: "NE • 309°", owner 2026-12-11)
  tween('wdeg2', cardinal, v => `${dn(v)} ${dg(v)}°`, 80);   // Modern compass centre "NW 309°": same glide logic as the Now speed
  tween('wdeg', cardinal, v => String(dg(v)), 1e4);   // large factor = always the full 2 s glide
  tween('wdir', cardinal, dn, 1e4);
  windRange(d, w('wavg')); wgridFit(); { const av = w('wavg'); if (av == null) set('bft', '--'); else { const bf = beaufort(av); set('bft', `${bf.n} · ${tl(bf.name)}`); } }
  return b;
}
