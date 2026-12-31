/* =============================================================================
   modern-assets/js/widgets/history-24h.js
   LOAD ORDER: 12 of 21   (after widgets/forecast.js)
   PURPOSE: Last 24 hours chart (with the zoom strip and quick-zoom chips), totals, records and "average year" (stats.php), and the shared history data object S.
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (20): S, tab24, tab30, D24, Z24, z24Step, z24Min, z24Span, z24Win, line24, main24, natH, fit24, strip24, RECK, recs, drawHist, loadStats, histNote, mockStats
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: P, R, T, W, rainU, cbU, cbV
   USES AT RUN TIME (from other files):
      widgets/rain-sunshine.js: sunHM (sunshine rows in hours + minutes)
      widgets/snow.js: SNOW, snowOn, snowU, snowV (Snow tab; "Snowfall / Deepest this winter" rows)
      core.js: $, CB, CH, CL, CR, CT, CW, P, R, T, U, W, locHM, mkTabs, rainU, set, tzOff, val, wall, yAxis, atHome, isHome, placeKey, statsUrl, tl, lc, locToday, UTCd, LANG, cbFt, cbDew
      lucide (icons in the panel titles)
      widgets/wind-rose.js: DIRN (direction names in the Wind chart)
      config.js: CFG
      widgets/barometer.js: seedPress
      render.js: last, render
   DOM IDs TOUCHED: br24, ch24, histnote, hv24, recs, rectitle, rg24, zc24 (+ the panels' rc… and sc… ids built inside #recs (snow rows rcsnw,
      rcsnd, rcsndd, rcsnwn), and the
      "Most lightning" row ltrec / rclt / rcltd, whose data LMB comes from widgets/lightning-map.js, loaded before this file)
   ============================================================================= */
/* ================= HISTORY (stats.php -> MySQL Monthly/Dayfile) ================= */
let S = null, tab24 = 'temp', tab30 = 'temp';
// Chart definitions: k = DB column(s), cv = unit converter, c = colour(s), ln = legend names (charts with more than one line).
// ax2 = the series from index `from` on use their own scale on the right (rain rate in in/h next to today's total; UV next to W/m²).
// area = index of the series drawn as a soft filled area instead of a line (rain rate, solar), so two lines that rise and fall together stay apart.
// dir = DB column with the wind direction: small arrows along the top (owner's request 2026-12-01).
const D24 = {
  temp:  { n:'Temp',     k:['Temp'],                  cv:T, u:() => '°'+U.t, dp:1, c:['#f87171'] },
  press: { n:'Pressure', k:['Pressure'],              cv:P, u:() => U.p, dp:() => U.p==='hPa'?1:2, c:['#38bdf8'] },
  wind:  { n:'Wind',     k:['Windgust','Windspeed'],  cv:W, u:() => U.w, dp:() => U.w==='m/s'?1:0, c:['#fbbf24','#38bdf8'], ln:['Gust','Average'], dir:'Windbearing', lim:[0] },
  rain:  { n:'Rain',     k:['RainSinceMidnight','RainRate'], cv:R, u:rainU, dp:() => U.t==='C'?1:2, c:['#60a5fa','#2dd4bf'], zero:1, ln:['Rain today','Rate'], area:1,
           ax2:{ from:1, cv:R, u:() => rainU()+'/h', dp:() => U.t==='C'?1:2, lab:'Rate' } },
  // Snow (2026-12-05, widgets/snow.js): JMA's hourly snow depth (area) and new snow per hour (right scale). Own rows (hourly, from
  // snow.php) instead of S.day24; the tab only exists while there is snow (on).
  snow:  { n:'Snow', k:['depth','n1'], cv:v => U.t==='F' ? v/2.54 : v, u:() => snowU(), dp:() => U.t==='F'?1:0, c:['#a78bfa','#38bdf8'], zero:1, lim:[0], area:0,
           ln:['On the ground','New snow per hour'], rows:() => SNOW.h.map(r => ({ t:r[0], depth:r[1], n1:r[2] })), on:() => snowOn() && SNOW.h && SNOW.h.length > 1 && !(SNOW.est && isHome()),   // no estimates among the station's own measurements
          
           ax2:{ from:1, cv:v => U.t==='F' ? v/2.54 : v, u:() => snowU()+'/h', dp:() => U.t==='F'?1:0, lab:'New snow' } },
  solar: { n:'Solar / UV', k:['SolarRad','UVindex'],  cv:v => v, u:() => 'W/m²', dp:0, c:['#facc15','#c084fc'], zero:1, ln:['Solar','UV'], area:0,
           ax2:{ from:1, cv:v => v, u:() => '', dp:1, lab:'UV', int:1 } },
  hum:   { n:'Humidity', k:['Humidity'],              cv:v => v, u:() => '%', dp:0, c:['#34d399'], lim:[0, 100] },
  // Cloud base (owner's request 2026-12-08): estimated from each logged temperature + humidity (core.js cbDew/cbFt, the CumulusMX rule),
  // nothing extra stored or fetched; feet with mph, metres otherwise
  cloud: { n:'Cloud base', k:['Cb'], cv:cbV, u:cbU, dp:0, c:['#94a3b8'], lim:[0], rows:() => S.day24.map(r => ({ t:r.t, Cb:cbFt(+r.Temp, cbDew(+r.Temp, +r.Humidity)) })) }
};
/* Zoom (owner's request 2026-11-30): the big chart shows a window of the last 24 h, chosen with the strip under it (drag the window,
   drag either edge, tap to move it there, arrow keys) or the quick chips. Z24.end null = the window follows the newest reading. */
const Z24 = { span:24*36e5, end:null, drag:null, raf:0, ch:0, ft:0 };   // ch = the big chart's height when grown by fit24 (0 = CH)
// Typical gap between readings (median); chips/zoom stop at about 6 readings, so hourly model data stops at 6 h, 15-min logs at 1.5 h
const z24Step = rows => { const g = []; for (let i = 1; i < rows.length; i++) g.push(rows[i].t - rows[i-1].t); g.sort((a, b) => a - b); return g.length ? g[g.length >> 1] : 36e5; };
const z24Min = rows => Math.max(36e5, 6 * z24Step(rows));
const z24Span = ms => ms >= 36e5 ? tl('{n} h', { n:+(ms / 36e5).toFixed(ms % 36e5 ? 1 : 0) }) : tl('{n} min', { n:Math.round(ms / 6e4) });
function z24Win(rows) {   // [start, end] of the window, kept inside the data
  const t0 = rows[0].t, t1 = rows[rows.length-1].t, full = Math.max(t1 - t0, 1), span = Math.min(Math.max(Z24.span, z24Min(rows)), full);
  const e = Z24.end == null ? t1 : Math.min(t1, Math.max(t0 + span, Z24.end));
  return [e - span, e];
}
function line24() {
  const d = D24[tab24], rows = d.rows ? d.rows() : S.day24, el = $('ch24'), rd = $('hv24');
  const empty = msg => { el.innerHTML = `<p class="m text-sm py-8 text-center">${msg}</p>`; $('br24').innerHTML = ''; $('zc24').innerHTML = ''; set('rg24', ''); rd.classList.remove('hot'); set('hv24', ''); };
  if (!rows.length) return empty(tl('No data in the last 24 h'));
  const sers = d.k.map((k, j) => rows.map(r => r[k] == null || r[k] === '' || !isFinite(+r[k]) ? null : (d.ax2 && j >= d.ax2.from ? d.ax2.cv : d.cv)(+r[k])));
  if (!sers.flat().some(v => v != null && isFinite(v))) return empty(`No ${d.n.toLowerCase()} readings in the last 24 h`);
  main24(rows, d, sers); strip24(rows, d, sers);
}
// The big chart: only the window, with the y-axis fitted to it (that is what makes small changes visible when zoomed in)
function main24(rows, d, sers) {
  const ch = Z24.ch || CH;   // chart height in viewBox units: CH, or taller when the card beside it in the row is taller (fit24)
  const el = $('ch24'), rd = $('hv24'), [w0, w1] = z24Win(rows), dp = val(d.dp);
  const inW = rows.map((r, i) => r.t >= w0 && r.t <= w1 ? i : -1).filter(i => i >= 0);
  const vis = inW.length ? [Math.max(0, inW[0] - 1), ...inW, Math.min(rows.length - 1, inW[inW.length - 1] + 1)] : [];   // one beyond each side so lines reach the edges
  const inVals = sers.flatMap(s => inW.map(i => s[i])).filter(v => v != null && isFinite(v));
  if (!inVals.length) { el.innerHTML = `<p class="m text-sm py-8 text-center">${tl('No readings in this part of the day')}</p>`; set('hv24', ''); return; }
  const a2 = d.ax2 && sers.slice(d.ax2.from).some(s => inW.some(i => s[i] != null)) ? d.ax2 : null, j2 = a2 ? a2.from : (d.ax2 ? d.ax2.from : sers.length);   // no right scale when that sensor sent nothing
  // lim = what the quantity can physically reach (wind >= 0, humidity 0-100 %): the 10 % breathing room never goes past it (the wind
  // scale showed -1.0, owner's report 2026-12-05)
  const range = (ss, zero) => { const v = ss.flatMap(s => inW.map(i => s[i])).filter(x => x != null && isFinite(x)); if (!v.length) return [0, 1];
    let a = Math.min(...v), b = Math.max(...v); if (b - a < 1e-6) b = a + 1; const pd = (b-a)*.1, L = d.lim || []; return [zero ? 0 : Math.max(a - pd, L[0] ?? -Infinity), Math.min(b + pd, L[1] ?? Infinity)]; };
  const [lo, hi] = range(sers.slice(0, j2), d.zero); let [lo2, hi2] = a2 ? range(sers.slice(j2), 1) : [0, 1];
  if (a2 && a2.int) hi2 = Math.max(3, 3 * Math.ceil((hi2 / 1.1) * 1.05 / 3));   // UV: 0-3, 0-6, 0-9 … so the scale shows whole numbers
  const cr = a2 ? 34 : CR, top = CT + (d.dir ? 16 : 0);   // room for the right-hand scale / the row of direction triangles
  const X = ms => CL + (ms-w0)/((w1-w0)||1)*(CW-CL-cr), Ys = (l, h) => v => top + (1-(v-l)/(h-l))*(ch-top-CB);
  const Y = Ys(lo, hi), Y2 = Ys(lo2, hi2), YJ = j => j >= j2 ? Y2 : Y;
  let svg = yAxis(lo, hi, dp, Y).split(`x2="${CW-CR}"`).join(`x2="${CW-cr}"`);
  if (a2) { const dp2 = val(a2.dp); for (let i = 0; i <= 3; i++) { const v = lo2 + (hi2-lo2)*i/3;   // same 4 heights as the left scale, so they share its grid lines
    svg += `<text x="${CW-cr+5}" y="${Y2(v)+4}" font-size="10" fill="${d.c[j2]}" opacity=".85">${v.toFixed(a2.int ? 0 : dp2)}</text>`; } }
  const span = w1 - w0, step = span > 12*36e5 ? 6*36e5 : span > 6*36e5 ? 3*36e5 : span > 3*36e5 ? 36e5 : span > 1.5*36e5 ? 18e5 : 9e5, off = tzOff(w1);   // tick labels on round local times
  for (let ms = Math.ceil((w0+off)/step)*step - off; ms <= w1; ms += step)
    svg += `<text x="${X(ms)}" y="${ch-6}" text-anchor="middle" font-size="10" fill="currentColor" opacity=".5">${locHM(ms)}</text>`;
  svg += `<clipPath id="c24"><rect x="${CL}" y="0" width="${CW-CL-cr}" height="${ch}"/></clipPath><g clip-path="url(#c24)"><!--A-->`;
  sers.forEach((s, j) => {
    if (j >= j2 && !a2) return;
    const Yj = YJ(j), op = j && !a2 ? 'opacity=".7"' : '';
    let p = '', prev = false, a = '', seg = []; const base = (ch-CB).toFixed(1);
    const close = () => { if (seg.length) a += `M${seg[0][0]} ${base}` + seg.map(q => `L${q[0]} ${q[1]}`).join('') + `L${seg[seg.length-1][0]} ${base}Z`; seg = []; };
    vis.forEach(i => { const v = s[i]; if (v == null) { prev = false; close(); return; } const x = X(rows[i].t).toFixed(1), y = Yj(v).toFixed(1); p += (prev ? 'L' : 'M') + x + ' ' + y; seg.push([x, y]); prev = true; });
    close();
    if (j === d.area) svg = svg.replace('<!--A-->', `<path d="${a}" fill="${d.c[j]}" fill-opacity=".22" stroke="none"/><path d="${p}" fill="none" stroke="${d.c[j]}" stroke-width="1.2" stroke-linejoin="round" opacity=".8"/>`);   // areas go under the lines
    else svg += `<path d="${p}" fill="none" stroke="${d.c[j]}" stroke-width="2" stroke-linejoin="round" ${op}/>`;
    if (span <= 6*36e5) inW.forEach(i => { if (s[i] != null) svg += `<circle cx="${X(rows[i].t).toFixed(1)}" cy="${Yj(s[i]).toFixed(1)}" r="1.8" fill="${d.c[j]}" ${op}/>`; });   // zoomed in: mark each logged reading
  });
  svg += '</g>';
  /* Wind direction: the window is cut into at most 12 equal parts; each gets one small arrow (owner asked for triangles; an arrow with a tail cannot be read backwards) for its prevailing direction (speed-weighted average
     of the logged directions), pointing the way the wind blows, like the Modern compass. One row serves both lines: CumulusMX logs one
     direction, not a separate gust direction. Calm parts get no triangle. */
  const dirAt = [];
  if (d.dir) {
    const nb = Math.min(12, Math.max(1, inW.length)), bw = (w1 - w0) / nb;
    for (let b = 0; b < nb; b++) {
      let sx = 0, sy = 0, n = 0;
      inW.forEach(i => { const r = rows[i], dg = +r[d.dir], sp = +r.Windspeed; if (r.t < w0 + b*bw || r.t > w0 + (b+1)*bw || r[d.dir] == null || r[d.dir] === '' || !isFinite(dg)) return;
        const wt = isFinite(sp) ? sp : 0; sx += Math.sin(dg*Math.PI/180)*wt; sy += Math.cos(dg*Math.PI/180)*wt; n++; });
      if (!n || Math.hypot(sx, sy) / n < .5) continue;   // calm (average under ½ mph)
      const dg = (Math.atan2(sx, sy)*180/Math.PI + 360) % 360, x = X(w0 + (b + .5)*bw);
      dirAt.push([w0 + b*bw, w0 + (b+1)*bw, dg]);
      svg += `<path d="M0 -6L4 -1H1.3V6H-1.3V-1H-4Z" transform="translate(${x.toFixed(1)} ${CT+5}) rotate(${((dg+180)%360).toFixed(0)})" class="w24dir"><title>${tl('From {d}', { d:DIRN[Math.round(dg/22.5)%16] })}</title></path>`;
    }
  }
  // White crosshair + a dot on every series that follow the pointer
  svg += `<line id="hl" y1="${top}" y2="${ch-CB}" stroke="currentColor" stroke-opacity=".9" stroke-width="1.5" style="display:none"/>`;
  sers.forEach((s, j) => { svg += `<circle class="hd" r="4.5" fill="${d.c[j]}" stroke="currentColor" stroke-width="1.5" style="display:none"/>`; });
  // Legend (only for charts with more than one line): which colour is which, and what the triangles mean
  const leg = d.ln ? `<div class="lg24">${d.ln.map((n, j) => j < j2 || a2 ? `<span><i style="background:${d.c[j]}"${j === d.area ? ' class="a"' : ''}></i>${tl(n)}</span>` : '').join('')}${d.dir ? `<span><svg viewBox="-6 -6 12 12" width="11" height="11" aria-hidden="true"><path d="M0 -6L4 -1H1.3V6H-1.3V-1H-4Z" class="w24dir"/></svg>${tl('Wind direction (points where it blows)')}</span>` : ''}</div>` : '';
  el.innerHTML = leg + `<svg viewBox="0 0 ${CW} ${ch}" class="w-full" style="touch-action:pan-y" role="img" aria-label="${d.n} over the last 24 hours">${svg}</svg>`;
  const sv = el.lastElementChild, hl = sv.querySelector('#hl'), dots = [...sv.querySelectorAll('.hd')], unit = val(d.u), lastI = inW[inW.length - 1];
  const show = i => { const t = rows[i].t, dd = dirAt.find(b => t >= b[0] && t <= b[1]);
    let s = `${locHM(t)} · ` + sers.slice(0, j2).map(s => s[i] == null ? '--' : s[i].toFixed(dp)).join(' / ') + (unit ? ' ' + unit : '');
    if (a2) { const v = sers[j2][i], u2 = val(a2.u); s += ` · ${tl(a2.lab)} ` + (v == null ? '--' : v.toFixed(val(a2.dp))) + (u2 ? ' ' + u2 : ''); }
    return s + (dd ? ' · ' + tl('From {d}', { d:DIRN[Math.round(dd[2]/22.5)%16] }) : ''); };
  const idle = () => { hl.style.display = 'none'; dots.forEach(c => c.style.display = 'none'); rd.classList.remove('hot');
    set('hv24', lastI === rows.length - 1 ? tl('Latest · {v}', { v:show(lastI) }) : show(lastI)); };
  const hover = e => {
    const bb = sv.getBoundingClientRect(), ms = w0 + (((e.clientX-bb.left)/bb.width*CW) - CL)/(CW-CL-cr)*(w1-w0);
    let i = inW[0], best = Infinity; inW.forEach(n => { const dd = Math.abs(rows[n].t-ms); if (dd < best) { best = dd; i = n; } });
    const x = X(rows[i].t); hl.setAttribute('x1', x); hl.setAttribute('x2', x); hl.style.display = '';
    dots.forEach((c, j) => { const v = sers[j][i]; if (v == null || (j >= j2 && !a2)) { c.style.display = 'none'; return; } c.setAttribute('cx', x); c.setAttribute('cy', YJ(j)(v)); c.style.display = ''; });
    rd.classList.add('hot'); set('hv24', show(i));
  };
  sv.onpointermove = sv.onpointerdown = hover; sv.onpointerleave = sv.onpointercancel = idle;
  idle();
  requestAnimationFrame(fit24);
}
/* Same height as the card beside it (owner's request 2026-12-07): on wide screens the Astronomy card with its Tides section is taller than
   this card, which left an empty band at the bottom. The big chart then grows by the difference (in viewBox units, so text keeps its size)
   instead. "Natural" heights are measured from each card's own children (padding + visible children + gaps), so the extra is always
   worked out from the chart at its normal CH height and never keeps itself alive after the neighbour shrinks again. */
const natH = el => { const cs = getComputedStyle(el), k = [...el.children].filter(c => c.getClientRects().length);
  return parseFloat(cs.paddingTop) + parseFloat(cs.paddingBottom) + k.reduce((t, c) => t + c.getBoundingClientRect().height, 0) + (k.length - 1) * (parseFloat(cs.rowGap) || 0); };
function fit24() {
  const sec = $('ch24').closest('section'), sv = $('ch24').querySelector('svg'); if (!sec || !sv || !S || !S.day24 || $('hv24').classList.contains('hot') || Z24.drag) return;   // no history yet (e.g. just after switching place): nothing to redraw
  const w = sv.getBoundingClientRect().width, cur = Z24.ch || CH; if (!w) return;
  let want = CH;
  if (innerWidth >= 1280) {
    const top = Math.round(sec.getBoundingClientRect().top), mine = natH(sec) - (cur - CH) * w / CW;   // this card with the chart at CH
    const row = [...sec.parentElement.children].filter(o => o !== sec && o.tagName === 'SECTION' && o.getClientRects().length && Math.abs(Math.round(o.getBoundingClientRect().top) - top) < 2);
    const other = Math.max(0, ...row.map(natH)), extra = other - mine;
    if (extra > 8) want = Math.min(CH * 2, CH + extra * CW / w);
  }
  if (Math.abs(want - cur) > 1) { Z24.ch = want; line24(); }
}
addEventListener('resize', () => { clearTimeout(Z24.ft); Z24.ft = setTimeout(fit24, 200); });
// The zoom strip: the whole 24 h in miniature with the chosen window highlighted, plus the quick chips and the "12:00–15:00 · 3 h" label.
// It is rebuilt only when not dragging (rebuilding would drop the pointer); while dragging, only the window and the big chart are redrawn.
function strip24(rows, d, sers) {
  const box = $('br24'), t0 = rows[0].t, t1 = rows[rows.length-1].t, SW = CW, SH = 40, step = z24Step(rows), minSpan = z24Min(rows);
  const X = ms => CL + (ms-t0)/((t1-t0)||1)*(SW-CL-CR), s = sers[0], vals = s.filter(v => v != null);
  let lo = Math.min(...vals), hi = Math.max(...vals); if (hi - lo < 1e-6) hi = lo + 1; if (d.zero) lo = 0;
  const Y = v => 4 + (1-(v-lo)/(hi-lo))*(SH-8);
  let p = '', prev = false; rows.forEach((r, i) => { const v = s[i]; if (v == null) { prev = false; return; } p += (prev ? 'L' : 'M') + X(r.t).toFixed(1) + ' ' + Y(v).toFixed(1); prev = true; });
  if (!Z24.drag) {
    box.innerHTML = `<svg viewBox="0 0 ${SW} ${SH}" preserveAspectRatio="none" class="z24" role="presentation">
      <rect x="${CL}" y="0" width="${SW-CL-CR}" height="${SH}" rx="6" class="z24bg"/>
      <path d="${p}" fill="none" stroke="${d.c[0]}" stroke-width="1.5" vector-effect="non-scaling-stroke" opacity=".85"/>
      <rect class="z24dim" id="z24l" y="0" height="${SH}"/><rect class="z24dim" id="z24r" y="0" height="${SH}"/>
      <rect class="z24win" id="z24w" y="1" height="${SH-2}" rx="5" vector-effect="non-scaling-stroke"/>
      <rect class="z24h" id="z24a" y="${SH/2-10}" width="7" height="20" rx="3"/><rect class="z24h" id="z24b" y="${SH/2-10}" width="7" height="20" rx="3"/></svg>`;
    box.setAttribute('aria-label', tl('Zoom: drag the window or its edges, tap to move it, or use the arrow keys'));
    const sv = box.firstChild, msAt = e => { const bb = sv.getBoundingClientRect(); return t0 + ((e.clientX-bb.left)/bb.width*SW - CL)/(SW-CL-CR)*(t1-t0); };
    const setWin = (a, b) => {   // apply a new window, snapping back to "follow the newest reading" when it reaches the end
      Z24.span = Math.min(Math.max(b - a, minSpan), t1 - t0); Z24.end = b >= t1 - step / 2 ? null : Math.max(t0 + Z24.span, b);
      cancelAnimationFrame(Z24.raf); Z24.raf = requestAnimationFrame(() => { paint(); main24(rows, d, sers); });
    };
    sv.onpointerdown = e => {
      let [a, b] = z24Win(rows); const bb = sv.getBoundingClientRect(), px = (t1 - t0) / (bb.width * (SW-CL-CR) / SW), ms = msAt(e), grab = 16 * px;   // ~16 screen px to grab an edge
      let mode = Math.abs(ms - a) <= grab ? 'a' : Math.abs(ms - b) <= grab ? 'b' : ms > a && ms < b ? 'move' : 'jump';
      if (mode === 'jump') { const w = b - a; a = Math.min(Math.max(ms - w / 2, t0), t1 - w); b = a + w; setWin(a, b); mode = 'move'; }   // tap outside: centre the window there, then keep dragging it
      Z24.drag = { mode, ms, a, b }; sv.setPointerCapture(e.pointerId); sv.classList.add('drag'); e.preventDefault();
    };
    sv.onpointermove = e => {
      const g = Z24.drag; if (!g) { const [a, b] = z24Win(rows), bb = sv.getBoundingClientRect(), px = (t1 - t0) / (bb.width * (SW-CL-CR) / SW), ms = msAt(e);
        sv.style.cursor = Math.abs(ms - a) <= 16 * px || Math.abs(ms - b) <= 16 * px ? 'ew-resize' : ms > a && ms < b ? 'grab' : 'pointer'; return; }
      const dm = msAt(e) - g.ms;
      if (g.mode === 'move') { const w = g.b - g.a, a = Math.min(Math.max(g.a + dm, t0), t1 - w); setWin(a, a + w); }
      else if (g.mode === 'a') setWin(Math.min(Math.max(g.a + dm, t0), g.b - minSpan), g.b);
      else setWin(g.a, Math.max(Math.min(g.b + dm, t1), g.a + minSpan));
    };
    sv.onpointerup = sv.onpointercancel = () => { Z24.drag = null; sv.classList.remove('drag'); chips(); };
    box.onkeydown = e => {   // ←/→ move by a sixth of the window, ↑ zoom in, ↓ zoom out, Home earliest, End = newest (follow)
      const [a, b] = z24Win(rows), w = b - a, k = e.key;
      if (k === 'ArrowLeft' || k === 'ArrowRight') { const sh = (k === 'ArrowLeft' ? -1 : 1) * w / 6, na = Math.min(Math.max(a + sh, t0), t1 - w); setWin(na, na + w); }
      else if (k === 'ArrowUp' || k === 'ArrowDown') { const nw = Math.min(Math.max(k === 'ArrowUp' ? w / 2 : w * 2, minSpan), t1 - t0), c = Z24.end == null ? t1 : (a + b) / 2, nb = Z24.end == null ? t1 : Math.min(Math.max(c + nw / 2, t0 + nw), t1); setWin(nb - nw, nb); }
      else if (k === 'Home') setWin(t0, t0 + w); else if (k === 'End') setWin(t1 - w, t1); else return;
      e.preventDefault(); setTimeout(chips, 0);
    };
  }
  function paint() {   // window, dimmed outside parts, edge handles and the label
    const sv = box.firstChild; if (!sv) return; const [a, b] = z24Win(rows), xa = X(a), xb = X(b);
    const at = (id, o) => { const n = sv.querySelector('#' + id); for (const k in o) n.setAttribute(k, o[k]); };
    at('z24l', { x:CL, width:Math.max(0, xa - CL) }); at('z24r', { x:xb, width:Math.max(0, SW - CR - xb) });
    at('z24w', { x:xa, width:Math.max(1, xb - xa) }); at('z24a', { x:xa - 3.5 }); at('z24b', { x:xb - 3.5 });
    set('rg24', b - a >= t1 - t0 - 6e4 ? tl('Whole day') : `${locHM(a)}–${locHM(b)} · ${z24Span(b - a)}`);   // the full day needs no times
  }
  function chips() {   // quick zoom: newest N hours; chips that would show fewer than ~6 readings are left out
    const defs = {}; [24, 12, 6, 3, 1].forEach(h => { if (h * 36e5 >= minSpan || h === 24) defs['h' + h] = { n:tl('{n} h', { n:h }) }; });   // 'h' keys keep 24 h first (number keys would sort)
    const [a, b] = z24Win(rows), cur = Z24.end == null ? Object.keys(defs).find(k => Math.abs(Math.min(+k.slice(1) * 36e5, t1 - t0) - (b - a)) < 6e4) || '' : '';
    mkTabs('zc24', defs, cur, k => { Z24.span = +k.slice(1) * 36e5; Z24.end = null; line24(); });
  }
  paint(); if (!Z24.drag) chips();
}
/* Totals, records & average year (owner's request 2026-12-03, replaced 8–12 one-number tiles): three panels in the Rain & sunshine
   card's list style. Rain: this month, this year, a bar "this year so far as % of an average year" with a white mark for how much of the
   year has passed (bar past the mark = more than usual so far), the average year and its wet days. Sunshine: the same (left out for
   places: model sunshine is sent as null). Records: hottest / coldest / highest gust / wettest day with readable dates, the average
   temperature (of the average year), "Records since …" (stats.php `since` = first Dayfile day). Extra rows so Rain and Sunshine match the Records
   panel (owner's request 2026-12-03): wet days this year, last rain ("Yesterday" + amount), daily sunshine average this month (completed days),
   sunniest day (records.sun, with its date) and "By this date last year" (totals.rainMonthLY / sunMonthLY: the same days of last year's month;
   null = not enough logged days, row left out). The panels are rebuilt only when their shape changes
   (sunshine / average present, units, language); values then go through set() so they flash (FLASH). */
let RECK = '';
function recs() {
  /* Fewer than 3 complete years (owner's choice 2026-12-03): compare with the newest complete year BY NAME ("Total in 2026", "85% of 2026's rain")
     instead of calling one or two years an "average year"; from 3 years on, the real average. `one` = that year (S.lastYear), else null. */
  const av = S.avgYear, one = av && av.years < 3 && S.lastYear ? S.lastYear : null, a = av && (one || av), yN = one ? one.year : 0;
  const t = S.totals || {}, r = S.records || {}, sun = t.sunMonth != null, sunA = !!(a && a.sun != null && sun), ru = rainU();
  const lt = isHome() && typeof LMB !== 'undefined' && LMB && LMB.best ? LMB : null;   // "Most lightning" (lightning-map.js lmBest, home station only)
  // Snow this winter (JMA log, widgets/snow.js; home only, from the first logged snow until 1 August)
  const sw = isHome() && SNOW && SNOW.season && (SNOW.season.total > 0 || SNOW.season.max > 0) ? SNOW.season : null;
  const has = x => x != null, k = [!!sw, sun, !!a, sunA, yN, U.t, U.w, LANG, has(t.wetYear), has(t.lastRain), has(t.rainMonthLY), has(t.sunMonthLY), has(r.sun), !!lt, has(r.pressHi), U.p].join('|'), el = $('recs');
  // Records rows (owner's report 2026-12-03: value + unit + "2 Sept 2025" squeezed the right-hand side): the date gets its own aligned middle
  // column (.rc3; the name cell is display:contents there), and goes under the name when the panel is narrow (container query in overlays.css).
  // date: 1 = this row has a date, 2 = an empty date slot so the 3 columns stay aligned
  const row = (label, id, unit, date) => `<div class="rcn"><span class="m" id="${id}n">${tl(label)}</span>${date ? `<span${date === 1 ? ` id="${id}d"` : ''} class="rcdt"></span>` : ''}</div><div class="rcv"><span id="${id}">--</span> <span class="m">${unit === 'days' ? tl('days') : unit}</span></div>`;
  const bar = id => `<div class="rcbar tip" tabindex="0" id="${id}box" data-tip=""><div class="rctrk trk"><div id="${id}bar" class="bar" style="width:0"></div><i id="${id}mk"></i></div><div class="m text-xs mt-1" id="${id}">--</div></div>`;
  const head = (ic, cls, n) => `<div class="rchd"><i data-lucide="${ic}" class="w-4 h-4 ${cls}"></i>${tl(n)}</div>`;
  if (k !== RECK || !el.querySelector('#rcm')) {
    RECK = k;
    el.className = 'rcg' + (sun ? '' : ' rc2');
    el.innerHTML = `<div class="rcp rcrain">${head('cloud-rain', 'text-sky-400', 'Rain')}<div class="rcl">${row('This month', 'rcm', ru)}${row('This year', 'rcy', ru)}`
        + (has(t.wetYear) ? row('Wet days this year', 'rcwy', 'days') : '')
        + (has(t.lastRain) ? `<div class="rcn"><span class="m">${tl('Last rain')}</span></div><div class="rcv"><span id="rclr">--</span> <span class="m" id="rclra"></span></div>` : '')
        + (has(t.rainMonthLY) ? row('By this date last year', 'rcly', ru) : '')
        + (sw ? row('Snowfall this winter', 'rcsnw', snowU()) + `<div class="rcn"><span class="m">${tl('Deepest this winter')}</span></div><div class="rcv"><span id="rcsnd">--</span> <span class="m">${snowU()}</span> <span class="m" id="rcsndd"></span></div>` : '') + `</div>`
        + (a ? bar('rcp') + `<div class="rcl">${row(one ? tl('Total in {y}', { y:yN }) : 'Average year', 'rca', ru)}${row(one ? tl('Wet days in {y}', { y:yN }) : 'Wet days in an average year', 'rcwet', 'days')}</div>` : '') + `</div>`
      + (sun ? `<div class="rcp rcsun">${head('sun', 'text-amber-400', 'Sunshine')}<div class="rcl rc3">${row('This month', 'scm', '', 2)}${row('This year', 'scy', 'h', 2)}${row('Daily average this month', 'scda', '', 2)}`
        + (has(r.sun) ? row('Sunniest day', 'scsd', '', 1) : '') + (has(t.sunMonthLY) ? row('By this date last year', 'scly', '', 2) : '') + `</div>`
        + (sunA ? bar('scp') + `<div class="rcl">${row(one ? tl('Total in {y}', { y:yN }) : 'Average year', 'sca', 'h')}</div>` : '') + `</div>` : '')
      + `<div class="rcp">${head('trophy', 'text-amber-400', 'Records')}<div class="rcl rc3">`
        + row('Hottest day', 'rch', '°' + U.t, 1) + row('Coldest day', 'rcc', '°' + U.t, 1) + row('Highest gust', 'rcg', U.w, 1) + row('Wettest day', 'rcw', ru, 1)
        // highest / lowest pressure ever (stats.php MaxPress / MinPress, home station only; owner's request 2026-12-25)
        + (has(r.pressHi) ? row('Highest pressure', 'rcph', U.p, 1) : '') + (has(r.pressLo) ? row('Lowest pressure', 'rcpl', U.p, 1) : '')
        // the busiest lightning day; the name is a button that opens the strike map on that day (owner's choice 2026-12-05)
        + (lt ? `<div class="rcn"><button type="button" id="ltrec" class="rclink" aria-haspopup="dialog" aria-expanded="false"><i data-lucide="zap" class="w-3.5 h-3.5"></i><span>${tl('Most lightning')}</span></button><span id="rcltd" class="rcdt"></span></div><div class="rcv"><span id="rclt">--</span> <span class="m">${tl('strikes')}</span></div>` : '')
        + (a ? row(one ? tl('Average temperature in {y}', { y:yN }) : 'Average temperature', 'rcat', '°' + U.t, 2) : '') + `</div><div class="m text-xs rcfoot" id="rcsince"></div></div>`;
    lucide.createIcons();
  }
  const fx = (v, dp) => v == null || !isFinite(v) ? '--' : v.toFixed(dp), td = locToday(), yr = td.slice(0, 4);
  const dt = d => d ? UTCd(d.slice(0, 10)).toLocaleDateString(lc('en-GB'), Object.assign({ day:'numeric', month:'short', timeZone:'UTC' }, d.slice(0, 4) === yr ? {} : { year:'numeric' })) : '';
  set('rcm', fx(R(t.rainMonth), 1)); set('rcy', fx(R(t.rainYear), U.t === 'C' ? 0 : 1));
  if (sun) {
    // hours and minutes, not decimal hours (owner's request 2026-12-05; sunHM in rain-sunshine.js); year totals stay whole hours ("1432 h")
    const hm = v => v == null || !isFinite(v) ? '--' : sunHM(v);
    set('scm', hm(t.sunMonth)); set('scy', fx(t.sunYear, 0));
    const dom = +td.slice(8); set('scda', hm(dom > 1 ? (t.sunMonth - (t.sunToday || 0)) / (dom - 1) : t.sunToday));   // completed days only: this morning's few minutes would drag the average down
    if (has(r.sun)) { set('scsd', hm(r.sun.v)); $('scsdd').textContent = dt(r.sun.d); }
    if (has(t.sunMonthLY)) set('scly', hm(t.sunMonthLY));
  }
  if (has(t.wetYear)) set('rcwy', fx(t.wetYear, 0));
  if (has(t.lastRain)) {   // "Today" / "Yesterday" / "12 days ago", with that day's amount
    const n = Math.round((UTCd(td) - UTCd(t.lastRain.d.slice(0, 10))) / 864e5);
    set('rclr', n <= 0 ? tl('Today') : n === 1 ? tl('Yesterday') : tl('{n} days ago', { n }));
    $('rclra').textContent = fx(R(t.lastRain.v), U.t === 'C' ? 1 : 2) + ' ' + ru;
  }
  if (has(t.rainMonthLY)) set('rcly', fx(R(t.rainMonthLY), U.t === 'C' ? 1 : 2));
  if (sw) {   // sum of JMA's hourly new snow since the log (or the season) began; tooltip says where and since when
    set('rcsnw', snowV(sw.total)); set('rcsnd', sw.max == null ? '--' : snowV(sw.max)); $('rcsndd').textContent = sw.maxd ? dt(sw.maxd) : '';
    const e = $('rcsnwn'); if (e) { e.classList.add('tip'); e.tabIndex = 0; e.dataset.tip = tl('New snow added up hour by hour, measured by JMA at {st}. Counted since {d}.', { st:LANG === 'ja' && SNOW.snow && SNOW.snow.st && SNOW.snow.st.ja ? SNOW.snow.st.ja : (SNOW.snow && SNOW.snow.st ? SNOW.snow.st.en : 'JMA'), d:dt(sw.from) }); }
  }
  // Tooltip on "By this date last year": which days are compared
  const dom1 = +td.slice(8), lyY = +yr - 1, lyM = td.slice(5, 7), lyLast = new Date(Date.UTC(lyY, +lyM, 0)).getUTCDate();
  const lyTxt = d => UTCd(`${lyY}-${lyM}-${String(d).padStart(2, '0')}`).toLocaleDateString(lc('en-GB'), { day:'numeric', month:'short', year:'numeric', timeZone:'UTC' });
  ['rclyn', 'sclyn'].forEach(id => { const e = $(id); if (e) { e.classList.add('tip'); e.tabIndex = 0; e.dataset.tip = tl('{a} to {b}, to compare with this month so far.', { a:lyTxt(1), b:lyTxt(Math.min(dom1, lyLast)) }); } });
  const g = (id, rec, cv, dp) => { set(id, rec ? fx(cv(rec.v), dp) : '--'); $(id + 'd').textContent = rec ? dt(rec.d) : ''; };
  g('rch', r.maxTemp, T, 1); g('rcc', r.minTemp, T, 1); g('rcg', r.gust, W, 0); g('rcw', r.rain, R, U.t === 'C' ? 1 : 2);
  if (has(r.pressHi)) g('rcph', r.pressHi, P, U.p === 'hPa' ? 1 : 2); if (has(r.pressLo)) g('rcpl', r.pressLo, P, U.p === 'hPa' ? 1 : 2);
  if (lt) { set('rclt', lt.best.n.toLocaleString(lc('en-GB'))); $('rcltd').textContent = dt(lt.best.d); $('ltrec').title = tl('Show the strike map for {d}', { d:dt(lt.best.d) }); }
  // How much of the year has passed (the place's calendar), for the white mark on the bars
  const y0 = UTCd(yr + '-01-01'), gone = Math.min(1, ((UTCd(td) - y0) / 864e5 + 1) / ((UTCd((+yr + 1) + '-01-01') - y0) / 864e5));
  const pct = (id, now, avg, what) => {
    if (!(avg > 0) || now == null) return;
    const p = Math.round(now / avg * 100);
    set(id, tl(what, { n:p, y:yN }));
    $(id + 'bar').style.width = Math.min(100, p) + '%'; $(id + 'mk').style.left = (gone * 100).toFixed(1) + '%';
    $(id + 'box').dataset.tip = one ? tl('The white mark shows how much of the year has passed ({n}%). A bar past the mark means more than in {y} by this point.', { n:Math.round(gone * 100), y:yN })
      : tl('The white mark shows how much of the year has passed ({n}%). A bar past the mark means more than usual so far.', { n:Math.round(gone * 100) });
  };
  const since = S.since ? tl('Records since {d}', { d:UTCd(S.since.slice(0, 10)).toLocaleDateString(lc('en-GB'), { day:'numeric', month:'short', year:'numeric', timeZone:'UTC' }) }) : '';
  if (a) {
    const span = a.years > 1 ? tl('{a}–{b}, {n} years', { a:a.from, b:a.to, n:a.years }) : tl('{a} only', { a:a.from });
    set('rca', fx(R(a.rain), U.t === 'C' ? 0 : 1)); set('rcwet', fx(a.wetDays, 0)); set('rcat', fx(T(a.temp), 1));
    pct('rcp', t.rainYear, a.rain, one ? '{n}% of {y}’s rain' : '{n}% of an average year’s rain');
    if (sunA) { set('sca', fx(a.sun, 0)); pct('scp', t.sunYear, a.sun, one ? '{n}% of {y}’s sunshine' : '{n}% of an average year’s sunshine'); }
    $('rcsince').textContent = [since, one ? tl('Averages start once 3 full years are recorded.') : tl('Averages: {s}', { s:span })].filter(Boolean).join(' · ');
  } else $('rcsince').textContent = [since, atHome() ? tl('Averages appear after the first full calendar year of records.') : ''].filter(Boolean).join(' · ');
  set('rectitle', one ? tl('Totals, records & {y}', { y:yN }) : tl(a ? 'Totals, records & average year' : 'Totals & records'));   // the title follows the data: "average year" only once there is one
}
function drawHist() {
  if (!S) return;
  const tabs = Object.fromEntries(Object.entries(D24).filter(([, d]) => !d.on || d.on()));   // the Snow tab only while there is snow
  if (!tabs[tab24]) tab24 = 'temp';
  mkTabs('tabs24', tabs, tab24, k => { tab24 = k; drawHist(); });
  if (!$('hv24').classList.contains('hot') && !Z24.drag) line24(); recs();   // don't redraw under the pointer while hovering or dragging the zoom window
  
}
async function loadStats() {
  const key = placeKey();
  try {
    const j = await (await fetch(statsUrl('a=live'))).json();
    if (!j.day24) throw 0;
    if (key !== placeKey()) return;                                   // answer for a place that is no longer shown
    j.day24.forEach(r => { let s = String(r.LogDateTime).trim().replace(' ', 'T'); if (!/[zZ]|[+-]\d\d:?\d\d$/.test(s)) s += '+09:00'; r.t = Date.parse(s); });   // station log times are JST (CumulusMX on the NAS), whatever place is shown
    j.day24 = j.day24.filter(r => isFinite(r.t)).sort((a, b) => a.t - b.t);
    S = j; set('histnote', histNote(j)); document.querySelectorAll('[data-card=day24],[data-card=records]').forEach(c => setTimeout(() => c.classList.remove('plwait')));   // after the redraw below (place-picker.js plSwap)
  } catch (e) {
    if (key !== placeKey()) return;
    if (atHome()) { if (!S) S = mockStats(); set('histnote', 'Demo history: stats.php not reachable'); }
    else set('histnote', tl('History unavailable right now'));
  }
  seedPress(); render(last);
}
// Visitor places: say the numbers are model estimates, and how far back the records reach so far (wx.php fills in older years over time)
function histNote(j) {
  const m = j.model; if (!m) return '';
  return tl('Model estimates for the area') + (m.since ? tl(' · records since {y}', { y:m.since }) + (m.complete ? '' : tl(' (more years are added over time)')) : '');
}
function mockStats() {
  const n = Date.now(), day24 = [], days30 = [];
  for (let i = 0; i < 288; i++) {
    const t = n - (287-i)*3e5, h = ((t + tzOff(t)) % 864e5)/36e5, s = Math.max(0, Math.sin((h-6)/12*Math.PI));
    day24.push({ t, Temp:40+8*Math.sin((h-9)/24*2*Math.PI)+Math.sin(i/2)*.3, Pressure:29.6+.12*Math.sin(i/80), Windspeed:6+4*Math.sin(i/18),
      Windgust:12+8*Math.abs(Math.sin(i/14)), RainSinceMidnight:h>3&&h<14?Math.min(.26,(h-3)*.03):0, RainRate:h>3&&h<11.7?.03+.05*Math.abs(Math.sin(i/9)):0,
      SolarRad:420*s*s, UVindex:+(3.2*s*s).toFixed(1), Humidity:70+15*Math.cos(h/24*2*Math.PI), Windbearing:Math.round(290+40*Math.sin(i/40)) });
  }
  for (let i = 29; i >= 0; i--) {
    const x = i*1.7, dt = new Date(wall(n) - i*864e5).toISOString().slice(0, 10);
    days30.push({ LogDate:dt, MaxTemp:52-i*.45+6*Math.sin(x), MinTemp:38-i*.4+4*Math.sin(x+1), TotRainFall:Math.max(0,.4*Math.sin(x*1.3)), HighWindGust:15+14*Math.abs(Math.sin(x)), HoursSun:Math.max(0,6*Math.sin(x+2)+2) });
  }
  return { day24, days30, totals:{ rainToday:.26, sunToday:3.2, rainMonth:3.1, rainYear:54.5, sunMonth:61.2, sunYear:1432, wetYear:142, lastRain:{ d:new Date(n).toISOString().slice(0, 10), v:.26 }, rainMonthLY:2.4, sunMonthLY:48, sunYday:5.4, sunYdayNow:2.1 },
    since:'2023-01-01', records:{ maxTemp:{v:97.2,d:'2026-08-06'}, minTemp:{v:-2.1,d:'2026-02-09'}, gust:{v:58,d:'2026-04-03'}, rain:{v:3.8,d:'2026-07-28'}, sun:{v:11.4,d:'2026-07-12'}, pressHi:{v:30.74,d:'2026-01-19'}, pressLo:{v:28.91,d:'2026-10-21'} },
    press:{ hi:{v:30.61,d:'2026-02-03'}, lo:{v:28.91,d:'2026-10-21'}, days:365 },
    avgYear:{ years:3, from:2023, to:2025, temp:51.8, rain:68.4, sun:1580, wetDays:182, dryDays:183 } };
}

