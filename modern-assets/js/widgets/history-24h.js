/* =============================================================================
   modern-assets/js/widgets/history-24h.js
   LOAD ORDER: 12 of 21   (after widgets/forecast.js)
   PURPOSE: Last 24 hours chart, totals, records and "average year" (stats.php), and the shared history data object S.
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (11): S, tab24, tab30, D24, line24, recs, avgTiles, drawHist, loadStats, histNote, mockStats
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: P, R, T, W, rainU
   USES AT RUN TIME (from other files):
      core.js: $, CB, CH, CL, CR, CT, CW, R, T, U, W, locHM, mkTabs, rainU, set, tzOff, val, wall, yAxis, atHome, placeKey, statsUrl, tl
      config.js: CFG
      widgets/barometer.js: seedPress
      render.js: last, render
   DOM IDs TOUCHED: ch24, histnote, hv24, recs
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
function line24() {
  const rows = S.day24, d = D24[tab24], el = $('ch24'), rd = $('hv24');
  const empty = msg => { el.innerHTML = `<p class="m text-sm py-8 text-center">${msg}</p>`; rd.classList.remove('hot'); set('hv24', ''); };
  if (!rows.length) return empty('No data in the last 24 h');
  const sers = d.k.map(k => rows.map(r => r[k] == null || r[k] === '' || !isFinite(+r[k]) ? null : d.cv(+r[k])));
  const all = sers.flat().filter(v => v != null && isFinite(v)), dp = val(d.dp);
  if (!all.length) return empty(`No ${d.n.toLowerCase()} readings in the last 24 h`);
  let lo = Math.min(...all), hi = Math.max(...all); if (hi - lo < 1e-6) hi = lo + 1;
  const pad = (hi-lo)*.1; lo = d.zero ? 0 : lo - pad; hi += pad;
  const t0 = rows[0].t, t1 = rows[rows.length-1].t;
  const X = ms => CL + (ms-t0)/((t1-t0)||1)*(CW-CL-CR), Y = v => CT + (1-(v-lo)/(hi-lo))*(CH-CT-CB);
  let svg = yAxis(lo, hi, dp, Y);
  const step = 6*36e5, off = tzOff(t1);   // ticks on the place's 00/06/12/18 h
  for (let ms = Math.ceil((t0+off)/step)*step - off; ms <= t1; ms += step)
    svg += `<text x="${X(ms)}" y="${CH-6}" text-anchor="middle" font-size="10" fill="currentColor" opacity=".5">${locHM(ms)}</text>`;
  sers.forEach((s, j) => {
    let p = ''; s.forEach((v, i) => { if (v == null) return; p += (p && s[i-1] != null ? 'L' : 'M') + X(rows[i].t).toFixed(1) + ' ' + Y(v).toFixed(1); });
    svg += `<path d="${p}" fill="none" stroke="${d.c[j]}" stroke-width="2" stroke-linejoin="round" ${j ? 'opacity=".7"' : ''}/>`;
  });
  // White crosshair + a dot on every series that follow the pointer
  svg += `<line id="hl" y1="${CT}" y2="${CH-CB}" stroke="currentColor" stroke-opacity=".9" stroke-width="1.5" style="display:none"/>`;
  sers.forEach((s, j) => { svg += `<circle class="hd" r="4.5" fill="${d.c[j]}" stroke="currentColor" stroke-width="1.5" style="display:none"/>`; });
  el.innerHTML = `<svg viewBox="0 0 ${CW} ${CH}" class="w-full" style="touch-action:pan-y" role="img" aria-label="${d.n} over the last 24 hours">${svg}</svg>`;
  const sv = el.firstChild, hl = sv.querySelector('#hl'), dots = [...sv.querySelectorAll('.hd')], unit = val(d.u);
  const show = i => `${locHM(rows[i].t)} · ` + sers.map(s => s[i] == null ? '--' : s[i].toFixed(dp)).join(' / ') + ' ' + unit;
  const idle = () => { hl.style.display = 'none'; dots.forEach(c => c.style.display = 'none'); rd.classList.remove('hot'); set('hv24', 'Latest · ' + show(rows.length-1)); };
  const hover = e => {
    const bb = sv.getBoundingClientRect(), ms = t0 + (((e.clientX-bb.left)/bb.width*CW) - CL)/(CW-CL-CR)*(t1-t0);
    let i = 0, best = Infinity; rows.forEach((r, n) => { const dd = Math.abs(r.t-ms); if (dd < best) { best = dd; i = n; } });
    const x = X(rows[i].t); hl.setAttribute('x1', x); hl.setAttribute('x2', x); hl.style.display = '';
    dots.forEach((c, j) => { const v = sers[j][i]; if (v == null) { c.style.display = 'none'; return; } c.setAttribute('cx', x); c.setAttribute('cy', Y(v)); c.style.display = ''; });
    rd.classList.add('hot'); set('hv24', show(i));
  };
  sv.onpointermove = sv.onpointerdown = hover; sv.onpointerleave = sv.onpointercancel = idle;
  idle();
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
  if (!$('hv24').classList.contains('hot')) line24(); recs();   // don't redraw under the pointer while hovering
  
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
  for (let i = 0; i < 144; i++) {
    const t = n - (143-i)*6e5, h = ((t + tzOff(t)) % 864e5)/36e5, s = Math.max(0, Math.sin((h-6)/12*Math.PI));
    day24.push({ t, Temp:40+8*Math.sin((h-9)/24*2*Math.PI)+Math.sin(i)*.3, Pressure:29.6+.12*Math.sin(i/40), Windspeed:6+4*Math.sin(i/9),
      Windgust:12+8*Math.abs(Math.sin(i/7)), RainSinceMidnight:h>3&&h<14?Math.min(.26,(h-3)*.03):0, SolarRad:420*s*s, Humidity:70+15*Math.cos(h/24*2*Math.PI) });
  }
  for (let i = 29; i >= 0; i--) {
    const x = i*1.7, dt = new Date(wall(n) - i*864e5).toISOString().slice(0, 10);
    days30.push({ LogDate:dt, MaxTemp:52-i*.45+6*Math.sin(x), MinTemp:38-i*.4+4*Math.sin(x+1), TotRainFall:Math.max(0,.4*Math.sin(x*1.3)), HighWindGust:15+14*Math.abs(Math.sin(x)), HoursSun:Math.max(0,6*Math.sin(x+2)+2) });
  }
  return { day24, days30, totals:{ rainToday:.26, sunToday:3.2, rainMonth:3.1, rainYear:54.5, sunMonth:61.2, sunYear:1432 },
    records:{ maxTemp:{v:97.2,d:'2026-08-06'}, minTemp:{v:-2.1,d:'2026-02-09'}, gust:{v:58,d:'2026-04-03'}, rain:{v:3.8,d:'2026-07-28'} },
    avgYear:{ years:3, from:2023, to:2025, temp:51.8, rain:68.4, sun:1580, wetDays:182, dryDays:183 } };
}

