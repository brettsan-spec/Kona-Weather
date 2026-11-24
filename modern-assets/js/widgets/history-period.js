/* =============================================================================
   modern-assets/js/widgets/history-period.js
   LOAD ORDER: 17 of 21   (after widgets/wind-rose.js)
   PURPOSE: History & comparison widget (long-range charts, comparison period, summary tiles, custom date range).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (13): H, HM, histPk, hRange, cRange, dailyMock, mockPeriod, loadHist, histChart, hstats, histSummary, drawPeriod, initHist
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: R, T, W, rainU
      shared/range-picker.js: rangePicker
   USES AT RUN TIME (from other files):
      core.js: $, CB, CH, CL, CR, CT, CW, R, T, U, UTCd, W, addD, addY, fetchJ, mkTabs, monthsBack, rainU, set, span, locToday, val, yAxis, atHome, placeKey, statsUrl, tl
      config.js: CFG
      widgets/wind-rose.js: loadRose
   DOM IDs TOUCHED: cH, hc, hleg, hnote, hp, hsum
   ============================================================================= */
/* ================= LONG HISTORY + COMPARISON ================= */
const H = { preset:'30d', cmp:'year', metric:'temp', cur:null, prev:null, ranges:null };
const HM = {
  temp:{ n:'Temp range', hi:'MaxTemp', lo:'MinTemp', cv:T, u:() => '°' + U.t, dp:1, c:'#fb923c' },
  rain:{ n:'Rain',       hi:'TotRainFall',  cv:R, u:rainU, dp:() => U.t === 'C' ? 1 : 2, c:'#60a5fa' },
  gust:{ n:'Peak gust',  hi:'HighWindGust', cv:W, u:() => U.w, dp:0, c:'#fbbf24' },
  sun: { n:'Sunshine',   hi:'HoursSun',     cv:v => v, u:() => 'h', dp:1, c:'#facc15' },
  run: { n:'Wind run',   hi:'WindRun',      cv:v => U.w === 'mph' ? v : v * 1.609344, u:() => U.w === 'mph' ? 'mi' : 'km', dp:0, c:'#a78bfa' }   // Dayfile TotWindRun, in miles (station mph); hidden when stats.php does not return it
};
const histPk = rangePicker('hpick', { get:() => H.custom || [addD(locToday(), -29), locToday()], apply:(f, t) => { H.custom = [f, t]; loadHist(); }, keep:['hp'] });
function hRange() {
  const t = locToday();
  switch (H.preset) {
    case '30d': return [addD(t, -29), t]; case '90d': return [addD(t, -89), t]; case 'ytd': return [t.slice(0, 4) + '-01-01', t];
    case '12m': return [monthsBack(t, 11), t]; case '5y': return [monthsBack(t, 59), t]; case 'all': return ['2000-01-01', t];
    default: { let [f, e] = H.custom || [addD(t, -29), t]; if (f > e) [f, e] = [e, f]; return [f, e]; }
  }
}
function cRange(f, t) { if (H.cmp === 'year') return [addY(f, -1), addY(t, -1)]; if (H.cmp === 'prev') { const n = span(f, t); return [addD(f, -n), addD(f, -1)]; } return null; }
function dailyMock(date, k) {
  const doy = (UTCd(date) - UTCd(date.slice(0, 4) + '-01-01')) / 864e5, se = Math.sin((doy - 110) / 365 * 2 * Math.PI), yr = +date.slice(0, 4), n = Math.sin(doy * 7.3 + yr);
  const av = 50 + 25 * se + 3 * n + k * 2;
  return { LogDate:date, MaxTemp:av + 8 + 2 * Math.sin(doy * 3), MinTemp:av - 8 + 2 * Math.cos(doy * 3), AvgTemp:av, TotRainFall:Math.max(0, .5 * Math.sin(doy * 1.7 + yr) * (k ? 1.3 : 1)), HighWindGust:14 + 12 * Math.abs(Math.sin(doy * .9 + yr)), HoursSun:Math.max(0, 6 + 4 * se + 3 * Math.sin(doy * 2.1)), WindRun:60 + 50 * Math.abs(Math.sin(doy * .7 + yr)) };
}
function mockPeriod(f, t, k) {
  const n = span(f, t), rows = []; for (let i = 0; i < n; i++) rows.push(dailyMock(addD(f, i), k));
  if (n <= 200) return { gran:'day', rows };
  const g = {}; rows.forEach(r => (g[r.LogDate.slice(0, 7)] ||= []).push(r));
  const sum = (a, c) => a.reduce((x, r) => x + r[c], 0);
  return { gran:'month', rows:Object.entries(g).map(([m, a]) => ({ LogDate:m + '-01', MaxTemp:Math.max(...a.map(r => r.MaxTemp)), MinTemp:Math.min(...a.map(r => r.MinTemp)), AvgTemp:sum(a, 'AvgTemp') / a.length, TotRainFall:sum(a, 'TotRainFall'), HighWindGust:Math.max(...a.map(r => r.HighWindGust)), HoursSun:sum(a, 'HoursSun'), WindRun:sum(a, 'WindRun') })) };
}
async function loadHist() {
  const [f, t] = hRange(), c = cRange(f, t); H.ranges = { f, t, c };
  const key = placeKey(), get = (a, b) => fetchJ(statsUrl(`a=period&from=${a}&to=${b}`)).then(j => { if (!j.rows) throw 0; return j; });
  try {
    const [x, y] = await Promise.all([get(f, t), c ? get(...c) : null]); if (key !== placeKey()) return;
    [H.cur, H.prev] = [x, y];
    set('hnote', atHome() ? '' : tl('Model estimates for the area') + (x.partial || (y && y.partial) ? tl(' · some older years are still being added') : ''));
  } catch (e) {
    if (key !== placeKey()) return;
    if (atHome()) { H.cur = mockPeriod(f, t, 0); H.prev = c ? mockPeriod(c[0], c[1], -1) : null; set('hnote', 'Demo history: stats.php not reachable'); }
    else { H.cur = { gran:'day', rows:[] }; H.prev = null; set('hnote', tl('History unavailable right now')); }
  }
  drawPeriod();
}
function histChart() {
  const d = HM[H.metric], el = $('cH'), dp = val(d.dp), A = H.cur.rows, B = H.prev ? H.prev.rows : [];
  if (!A.length) { el.innerHTML = `<p class="m text-sm py-8 text-center">${tl('No data for this period')}</p>`; return; }
  const cv = (r, k) => r && r[k] != null ? d.cv(+r[k]) : null, month = H.cur.gran === 'month';
  const bars = A.map(r => ({ hi:cv(r, d.hi), lo:d.lo ? cv(r, d.lo) : null, date:r.LogDate }));
  const cmp = [d.hi, d.lo].filter(Boolean).map(k => B.map(r => cv(r, k)));
  const all = bars.flatMap(b => [b.hi, b.lo]).concat(cmp.flat()).filter(v => v != null);
  let lo = d.lo ? Math.min(...all) : 0, hi = Math.max(...all, lo + .01); const pad = (hi - lo) * .1; if (d.lo) lo -= pad; hi += pad;
  const N = Math.max(A.length, B.length), bw = (CW - CL - CR) / N, Y = v => CT + (1 - (v - lo) / (hi - lo)) * (CH - CT - CB), X = i => CL + (i + .5) * bw;
  let svg = yAxis(lo, hi, dp, Y);
  const stp = Math.max(1, Math.ceil(N / 8));
  bars.forEach((b, i) => {
    if (b.hi == null) return;
    const y1 = Y(b.hi), y2 = d.lo && b.lo != null ? Y(b.lo) : Y(0), cmpV = cmp[0] && cmp[0][i] != null ? tl(' (comparison {v})', { v:cmp[0][i].toFixed(dp) }) : '';
    svg += `<rect x="${(X(i) - bw * .36).toFixed(1)}" y="${y1.toFixed(1)}" width="${Math.max(bw * .72, .8).toFixed(1)}" height="${Math.max(y2 - y1, 1.5).toFixed(1)}" rx="${bw > 6 ? 3 : 0}" fill="${d.c}" opacity=".85"><title>${b.date}: ${b.lo != null ? tl('{a} to {b}', { a:b.lo.toFixed(dp), b:b.hi.toFixed(dp) }) : b.hi.toFixed(dp)} ${val(d.u)}${cmpV}</title></rect>`;
    if (i % stp === 0) svg += `<text x="${X(i)}" y="${CH - 6}" text-anchor="middle" font-size="10" fill="currentColor" opacity=".5">${month ? b.date.slice(2, 7) : b.date.slice(5)}</text>`;
  });
  cmp.forEach(s => { let p = ''; s.forEach((v, i) => { if (v != null) p += (p && s[i - 1] != null ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(v).toFixed(1); }); svg += `<path d="${p}" fill="none" stroke="currentColor" stroke-opacity=".75" stroke-width="1.8" stroke-dasharray="5 4" stroke-linejoin="round"/>`; });
  el.innerHTML = `<svg viewBox="0 0 ${CW} ${CH}" class="w-full" role="img" aria-label="${esc(tl('{n} history', { n:tl(d.n) }))}">${svg}</svg>`;
  const rg = H.ranges;
  $('hleg').innerHTML = `<span><i class="inline-block w-3 h-3 rounded-sm align-middle" style="background:${d.c}"></i> ${rg.f} → ${rg.t} (${tl(month ? 'monthly' : 'daily')}, ${val(d.u)})</span>` + (H.prev ? `<span><svg class="inline w-5 h-2" viewBox="0 0 20 4"><line x1="0" y1="2" x2="20" y2="2" stroke="currentColor" stroke-width="2" stroke-dasharray="5 3"/></svg> ${rg.c[0]} → ${rg.c[1]}</span>` : '');
}
function hstats(rows) {
  const g = k => rows.map(r => r[k]).filter(v => v != null).map(Number), sum = a => a.reduce((x, y) => x + y, 0), mxm = a => a.length ? Math.max(...a) : null, mnm = a => a.length ? Math.min(...a) : null;
  const t = g('AvgTemp'); return { avg:t.length ? sum(t) / t.length : null, max:mxm(g('MaxTemp')), min:mnm(g('MinTemp')), rain:sum(g('TotRainFall')), sun:sum(g('HoursSun')), gust:mxm(g('HighWindGust')) };
}
function histSummary() {
  const a = hstats(H.cur.rows), b = H.prev ? hstats(H.prev.rows) : null, k = U.t === 'C' ? 5 / 9 : 1, c = (fn, x) => x == null ? null : fn(x);
  const dT = (x, y) => b && x != null && y != null ? `${x >= y ? '+' : ''}${((x - y) * k).toFixed(1)}°` : '';
  const dP = (x, y) => b && y > 0 ? `${x >= y ? '+' : ''}${((x - y) / y * 100).toFixed(0)}%` : '';
  const tile = (l, v, u, dp, sub) => `<div class="rounded-2xl border border-white/10 bg-white/5 p-3"><div class="m text-xs">${tl(l)}</div><div class="text-2xl font-light">${v == null ? '--' : v.toFixed(dp)}<span class="text-sm m"> ${u}</span></div><div class="m text-xs">${sub ? tl('{v} vs comparison', { v:sub }) : '&nbsp;'}</div></div>`;
  $('hsum').innerHTML = [
    tile('Average temp', c(T, a.avg), '°' + U.t, 1, dT(a.avg, b && b.avg)), tile('Highest', c(T, a.max), '°' + U.t, 1, dT(a.max, b && b.max)), tile('Lowest', c(T, a.min), '°' + U.t, 1, dT(a.min, b && b.min)),
    tile('Rain total', R(a.rain), rainU(), U.t === 'C' ? 0 : 1, dP(a.rain, b && b.rain)), ...(H.cur.rows.some(r => r.HoursSun != null) ? [tile('Sunshine', a.sun, 'h', 0, dP(a.sun, b && b.sun))] : []), tile('Peak gust', c(W, a.gust), U.w, 0, dP(a.gust, b && b.gust))
  ].join('');
}
function drawPeriod() {
  if (!H.cur) return;
  const runOk = H.cur.rows.some(r => r.WindRun != null), sunOk = H.cur.rows.some(r => r.HoursSun != null);   // model data has no sunshine (wx.php)
  const tabs = Object.fromEntries(Object.entries(HM).filter(([k]) => (k !== 'run' || runOk) && (k !== 'sun' || sunOk)));
  if (!tabs[H.metric]) H.metric = 'temp';
  if (!tabs[H.metric]) H.metric = 'temp';                      // wind run is only offered when stats.php returns it
  mkTabs('tabsH', tabs, H.metric, k => { H.metric = k; drawPeriod(); });
  histChart(); histSummary();
}
function initHist() {
  $('hp').onchange = e => {
    const keep = hRange(); H.preset = e.target.value;
    if (H.preset === 'custom') { H.custom = H.custom || keep; histPk.bar(true); } else histPk.hide();
    loadHist();
  };
  $('hc').onchange = e => { H.cmp = e.target.value; loadHist(); };
  loadHist(); loadRose();
}

