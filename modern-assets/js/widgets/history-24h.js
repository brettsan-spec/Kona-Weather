/* =============================================================================
   modern-assets/js/widgets/history-24h.js
   LOAD ORDER: 12 of 21   (after widgets/forecast.js)
   PURPOSE: Last 24 hours chart (with the zoom strip and quick-zoom chips), totals, records and "average year" (stats.php), and the shared history data object S.
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (17): S, tab24, tab30, D24, Z24, z24Step, z24Min, z24Span, z24Win, line24, main24, strip24, recs, avgTiles, drawHist, loadStats, histNote, mockStats
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: P, R, T, W, rainU
   USES AT RUN TIME (from other files):
      core.js: $, CB, CH, CL, CR, CT, CW, R, T, U, W, locHM, mkTabs, rainU, set, tzOff, val, wall, yAxis, atHome, placeKey, statsUrl, tl
      config.js: CFG
      widgets/barometer.js: seedPress
      render.js: last, render
   DOM IDs TOUCHED: br24, ch24, histnote, hv24, recs, rg24, zc24
   ============================================================================= */
/* ================= HISTORY (stats.php -> MySQL Monthly/Dayfile) ================= */
let S = null, tab24 = 'temp', tab30 = 'temp';
// Chart definitions: k = DB column(s), cv = unit converter, c = colour(s)
const D24 = {
  temp:  { n:'Temp',     k:['Temp'],                  cv:T, u:() => '°'+U.t, dp:1, c:['#f87171'] },
  press: { n:'Pressure', k:['Pressure'],              cv:P, u:() => U.p, dp:() => U.p==='hPa'?1:2, c:['#38bdf8'] },
  wind:  { n:'Wind',     k:['Windgust','Windspeed'],  cv:W, u:() => U.w, dp:() => U.w==='m/s'?1:0, c:['#fbbf24','#38bdf8'] },
  rain:  { n:'Rain',     k:['RainSinceMidnight'],     cv:R, u:rainU, dp:() => U.t==='C'?1:2, c:['#60a5fa'], zero:1 },
  solar: { n:'Solar',    k:['SolarRad'],              cv:v => v, u:() => 'W/m²', dp:0, c:['#facc15'], zero:1 },
  hum:   { n:'Humidity', k:['Humidity'],              cv:v => v, u:() => '%', dp:0, c:['#34d399'] }
};
/* Zoom (owner's request 2026-11-30): the big chart shows a window of the last 24 h, chosen with the strip under it (drag the window,
   drag either edge, tap to move it there, arrow keys) or the quick chips. Z24.end null = the window follows the newest reading. */
const Z24 = { span:24*36e5, end:null, drag:null, raf:0 };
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
  const rows = S.day24, d = D24[tab24], el = $('ch24'), rd = $('hv24');
  const empty = msg => { el.innerHTML = `<p class="m text-sm py-8 text-center">${msg}</p>`; $('br24').innerHTML = ''; $('zc24').innerHTML = ''; set('rg24', ''); rd.classList.remove('hot'); set('hv24', ''); };
  if (!rows.length) return empty(tl('No data in the last 24 h'));
  const sers = d.k.map(k => rows.map(r => r[k] == null || r[k] === '' || !isFinite(+r[k]) ? null : d.cv(+r[k])));
  if (!sers.flat().some(v => v != null && isFinite(v))) return empty(`No ${d.n.toLowerCase()} readings in the last 24 h`);
  main24(rows, d, sers); strip24(rows, d, sers);
}
// The big chart: only the window, with the y-axis fitted to it (that is what makes small changes visible when zoomed in)
function main24(rows, d, sers) {
  const el = $('ch24'), rd = $('hv24'), [w0, w1] = z24Win(rows), dp = val(d.dp);
  const inW = rows.map((r, i) => r.t >= w0 && r.t <= w1 ? i : -1).filter(i => i >= 0);
  const vis = inW.length ? [Math.max(0, inW[0] - 1), ...inW, Math.min(rows.length - 1, inW[inW.length - 1] + 1)] : [];   // one beyond each side so lines reach the edges
  const inVals = sers.flatMap(s => inW.map(i => s[i])).filter(v => v != null && isFinite(v));
  if (!inVals.length) { el.innerHTML = `<p class="m text-sm py-8 text-center">${tl('No readings in this part of the day')}</p>`; set('hv24', ''); return; }
  let lo = Math.min(...inVals), hi = Math.max(...inVals); if (hi - lo < 1e-6) hi = lo + 1;
  const pad = (hi-lo)*.1; lo = d.zero ? 0 : lo - pad; hi += pad;
  const X = ms => CL + (ms-w0)/((w1-w0)||1)*(CW-CL-CR), Y = v => CT + (1-(v-lo)/(hi-lo))*(CH-CT-CB);
  let svg = yAxis(lo, hi, dp, Y);
  const span = w1 - w0, step = span > 12*36e5 ? 6*36e5 : span > 6*36e5 ? 3*36e5 : span > 3*36e5 ? 36e5 : span > 1.5*36e5 ? 18e5 : 9e5, off = tzOff(w1);   // tick labels on round local times
  for (let ms = Math.ceil((w0+off)/step)*step - off; ms <= w1; ms += step)
    svg += `<text x="${X(ms)}" y="${CH-6}" text-anchor="middle" font-size="10" fill="currentColor" opacity=".5">${locHM(ms)}</text>`;
  svg += `<clipPath id="c24"><rect x="${CL}" y="0" width="${CW-CL-CR}" height="${CH}"/></clipPath><g clip-path="url(#c24)">`;
  sers.forEach((s, j) => {
    let p = '', prev = false; vis.forEach(i => { const v = s[i]; if (v == null) { prev = false; return; } p += (prev ? 'L' : 'M') + X(rows[i].t).toFixed(1) + ' ' + Y(v).toFixed(1); prev = true; });
    svg += `<path d="${p}" fill="none" stroke="${d.c[j]}" stroke-width="2" stroke-linejoin="round" ${j ? 'opacity=".7"' : ''}/>`;
    if (span <= 6*36e5) inW.forEach(i => { if (s[i] != null) svg += `<circle cx="${X(rows[i].t).toFixed(1)}" cy="${Y(s[i]).toFixed(1)}" r="1.8" fill="${d.c[j]}" ${j ? 'opacity=".7"' : ''}/>`; });   // zoomed in: mark each logged reading
  });
  svg += '</g>';
  // White crosshair + a dot on every series that follow the pointer
  svg += `<line id="hl" y1="${CT}" y2="${CH-CB}" stroke="currentColor" stroke-opacity=".9" stroke-width="1.5" style="display:none"/>`;
  sers.forEach((s, j) => { svg += `<circle class="hd" r="4.5" fill="${d.c[j]}" stroke="currentColor" stroke-width="1.5" style="display:none"/>`; });
  el.innerHTML = `<svg viewBox="0 0 ${CW} ${CH}" class="w-full" style="touch-action:pan-y" role="img" aria-label="${d.n} over the last 24 hours">${svg}</svg>`;
  const sv = el.firstChild, hl = sv.querySelector('#hl'), dots = [...sv.querySelectorAll('.hd')], unit = val(d.u), lastI = inW[inW.length - 1];
  const show = i => `${locHM(rows[i].t)} · ` + sers.map(s => s[i] == null ? '--' : s[i].toFixed(dp)).join(' / ') + ' ' + unit;
  const idle = () => { hl.style.display = 'none'; dots.forEach(c => c.style.display = 'none'); rd.classList.remove('hot');
    set('hv24', lastI === rows.length - 1 ? tl('Latest · {v}', { v:show(lastI) }) : show(lastI)); };
  const hover = e => {
    const bb = sv.getBoundingClientRect(), ms = w0 + (((e.clientX-bb.left)/bb.width*CW) - CL)/(CW-CL-CR)*(w1-w0);
    let i = inW[0], best = Infinity; inW.forEach(n => { const dd = Math.abs(rows[n].t-ms); if (dd < best) { best = dd; i = n; } });
    const x = X(rows[i].t); hl.setAttribute('x1', x); hl.setAttribute('x2', x); hl.style.display = '';
    dots.forEach((c, j) => { const v = sers[j][i]; if (v == null) { c.style.display = 'none'; return; } c.setAttribute('cx', x); c.setAttribute('cy', Y(v)); c.style.display = ''; });
    rd.classList.add('hot'); set('hv24', show(i));
  };
  sv.onpointermove = sv.onpointerdown = hover; sv.onpointerleave = sv.onpointercancel = idle;
  idle();
}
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
function recs() {
  const t = S.totals, r = S.records || {}, tile = (label, v, unit, dp, sub = '') =>
    `<div class="rounded-2xl border border-white/10 bg-white/5 p-3"><div class="m text-xs">${tl(label)}</div><div class="text-2xl font-light">${v == null || !isFinite(v) ? '--' : v.toFixed(dp)}<span class="text-sm m"> ${unit === 'days' ? tl('days') : unit}</span></div><div class="m text-xs">${sub || '&nbsp;'}</div></div>`;
  const g = (k, cv) => r[k] ? [cv(r[k].v), r[k].d] : [null, ''];
  const hot = g('maxTemp', T), cold = g('minTemp', T), gust = g('gust', W), wet = g('rain', R);
  $('recs').innerHTML = [
    tile('Rain this month', R(t.rainMonth), rainU(), 1), tile('Rain this year', R(t.rainYear), rainU(), 0),
    ...(t.sunMonth == null ? [] : [tile('Sunshine this month', t.sunMonth, 'h', 1), tile('Sunshine this year', t.sunYear, 'h', 0)]),   // none for model data
    tile('Hottest day', hot[0], '°'+U.t, 1, hot[1]), tile('Coldest day', cold[0], '°'+U.t, 1, cold[1]),
    tile('Highest gust', gust[0], U.w, 0, gust[1]), tile('Wettest day', wet[0], rainU(), U.t==='C'?1:2, wet[1]),
    ...avgTiles(S.avgYear, tile)
  ].join('');
}
/* "Average year" row: mean of the complete past calendar years in the MySQL history (stats.php avgYear; hidden until one exists) */
function avgTiles(a, tile) {
  if (!a) return [];
  const span = a.years > 1 ? tl('{a}–{b}, {n} years', { a:a.from, b:a.to, n:a.years }) : tl('{a} only', { a:a.from });
  return [tile('Average year: temperature', T(a.temp), '°'+U.t, 1, span), tile('Average year: rain', R(a.rain), rainU(), U.t==='C'?0:1, span),
          ...(a.sun == null ? [] : [tile('Average year: sunshine', a.sun, 'h', 0, span)]), tile('Average year: wet days', a.wetDays, 'days', 0, tl('{n} dry days · {s}', { n:a.dryDays, s:span }))];
}
function drawHist() {
  if (!S) return;
  mkTabs('tabs24', D24, tab24, k => { tab24 = k; drawHist(); });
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
    S = j; set('histnote', histNote(j));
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
      Windgust:12+8*Math.abs(Math.sin(i/14)), RainSinceMidnight:h>3&&h<14?Math.min(.26,(h-3)*.03):0, SolarRad:420*s*s, Humidity:70+15*Math.cos(h/24*2*Math.PI) });
  }
  for (let i = 29; i >= 0; i--) {
    const x = i*1.7, dt = new Date(wall(n) - i*864e5).toISOString().slice(0, 10);
    days30.push({ LogDate:dt, MaxTemp:52-i*.45+6*Math.sin(x), MinTemp:38-i*.4+4*Math.sin(x+1), TotRainFall:Math.max(0,.4*Math.sin(x*1.3)), HighWindGust:15+14*Math.abs(Math.sin(x)), HoursSun:Math.max(0,6*Math.sin(x+2)+2) });
  }
  return { day24, days30, totals:{ rainToday:.26, sunToday:3.2, rainMonth:3.1, rainYear:54.5, sunMonth:61.2, sunYear:1432 },
    records:{ maxTemp:{v:97.2,d:'2026-08-06'}, minTemp:{v:-2.1,d:'2026-02-09'}, gust:{v:58,d:'2026-04-03'}, rain:{v:3.8,d:'2026-07-28'} },
    avgYear:{ years:3, from:2023, to:2025, temp:51.8, rain:68.4, sun:1580, wetDays:182, dryDays:183 } };
}

