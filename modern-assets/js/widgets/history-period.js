/* =============================================================================
   modern-assets/js/widgets/history-period.js
   LOAD ORDER: 17 of 21   (after widgets/wind-rose.js)
   PURPOSE: History & comparison widget (long-range charts, comparison period, summary tiles, custom date range).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (19): H, HM, histPk, hRange, cRange, dailyMock, mockPeriod, loadHist, HSEL, niceScale, hDate, hSpan, hPair, histChart, fmtV, hstats, histSummary, drawPeriod, initHist
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: R, T, W, rainU
      shared/range-picker.js: rangePicker
   USES AT RUN TIME (from other files):
      widgets/rain-sunshine.js: sunHM (sunshine values in fmtV)
      site-early.js: cardOn
      core.js: $, R, T, U, UTCd, W, addD, addY, esc, fetchJ, lc, mkTabs, monthsBack, rainU, set, span, locToday, val, atHome, placeKey, statsUrl, tl
      config.js: CFG
      widgets/wind-rose.js: loadRose
   DOM IDs TOUCHED: cH, hc, hleg, hnote, hp, hread, hsum
   ============================================================================= */
/* ================= LONG HISTORY + COMPARISON ================= */
const H = { preset:'30d', cmp:'year', metric:'temp', cur:null, prev:null, ranges:null };
const HM = {
  temp:{ n:'Temp range', hi:'MaxTemp', lo:'MinTemp', cv:T, u:() => '°' + U.t, dp:1, c:'#fb923c' },
  rain:{ n:'Rain',       hi:'TotRainFall',  sum:1, lc:['#bfdbfe', '#1d4ed8'], cv:R, u:rainU, dp:() => U.t === 'C' ? 1 : 2, c:'#60a5fa' },
  gust:{ n:'Peak gust',  hi:'HighWindGust', cv:W, u:() => U.w, dp:0, c:'#fbbf24' },
  sun: { n:'Sunshine',   hi:'HoursSun',     sum:1, lc:['#fef08a', '#d97706'], cv:v => v, u:() => 'h', dp:1, c:'#facc15' },
  run: { n:'Wind run',   hi:'WindRun',      sum:1, lc:['#ddd6fe', '#6d28d9'], cv:v => U.w === 'mph' ? v : v * 1.609344, u:() => U.w === 'mph' ? 'mi' : 'km', dp:0, c:'#a78bfa' }   // Dayfile TotWindRun, in miles (station mph); hidden when stats.php does not return it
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
  if (!cardOn('history')) return;   // card hidden in the admin area: fetch nothing
  const [f, t] = hRange(), c = cRange(f, t); H.ranges = { f, t, c };
  const po = $('hc').querySelector('option[value=prev]'); if (po) po.textContent = tl('Compare with the previous {n} days', { n:span(f, t) });   // was the vague "previous period"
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
/* History chart (owner's request 2026-12-03, options A, B, C and E of a UI/UX review):
   A: round axis numbers with the unit above the scale, friendly dates ("4 Nov", "Nov 25"), a plain key, and the chart drawn at the size it
      is shown (viewBox = real pixels), so the text stays readable on phones instead of shrinking to ~5 px.
   B: the comparison is a hollow outlined "ghost" bar behind each day's / month's solid bar, on every tab (it used to be unlabelled dashed
      lines). Rain / sunshine / wind run (HM.sum) also get RUNNING TOTALS on a right-hand scale sharing the grid lines: solid in the bars'
      colour = this period, dashed grey = the comparison (owner's choice 2026-12-03; a version with the daily amounts in a separate strip
      under the totals was dropped as confusing).
   C: crosshair + readout (#hread, like Last 24 hours / Hourly): mouse hover, tap (stays on touch), ←/→/Home/End/Esc on the keyboard. */
const HSEL = { i:-1 };   // the picked day / month (keyboard and touch keep it)
function niceScale(lo, hi, n = 4) {   // round tick values: steps of 1, 2, 2.5 or 5 × 10^k
  if (!(hi - lo > 1e-9)) hi = lo + 1;
  const raw = (hi - lo) / n, p = 10 ** Math.floor(Math.log10(raw)), m = raw / p, st = (m <= 1 ? 1 : m <= 2 ? 2 : m <= 2.5 ? 2.5 : m <= 5 ? 5 : 10) * p;
  const a = Math.floor(lo / st + 1e-9) * st, b = Math.ceil(hi / st - 1e-9) * st, ticks = [];
  for (let v = a; v <= b + st / 2; v += st) ticks.push(+v.toFixed(10));
  return { a, b, ticks, dp:st >= 1 ? 0 : st >= .1 ? 1 : 2 };
}
const hDate = (s, o) => UTCd(s.slice(0, 10)).toLocaleDateString(lc('en-GB'), Object.assign({ timeZone:'UTC' }, o));
function hSpan(f, t) {   // "4 Nov – 3 Dec 2026" (the year once when both ends share it)
  try { return new Intl.DateTimeFormat(lc('en-GB'), { day:'numeric', month:'short', year:'numeric', timeZone:'UTC' }).formatRange(UTCd(f), UTCd(t)); }
  catch (e) { return hDate(f, { day:'numeric', month:'short', year:'numeric' }) + ' – ' + hDate(t, { day:'numeric', month:'short', year:'numeric' }); }
}
/* Each day (month) of the period paired with its comparison day BY DATE (owner's report 2026-12-03: bars were paired by position and nothing
   said which date an outline belonged to; the 80 °F outline behind 12 Nov was really 13 Oct). Slots run from the first day with data to the
   end of the range, leaving out TODAY, whose daily summary is only written at midnight (it left an outline without a partner). Comparison
   date = the same date last year, or that many days (months) earlier for "the previous N days". H.slots = [{d, a, bd, b}]. */
function hPair() {
  const A = H.cur.rows, B = H.prev ? H.prev.rows : [], month = H.cur.gran === 'month', rg = H.ranges, td = locToday();
  const key = s => month ? s.slice(0, 7) : s.slice(0, 10);
  const ma = new Map(A.map(r => [key(r.LogDate), r])), mb = new Map(B.map(r => [key(r.LogDate), r]));
  const shM = (s, k) => { let y = +s.slice(0, 4), m = +s.slice(5, 7) - 1 - k; y += Math.floor(m / 12); m = ((m % 12) + 12) % 12; return `${y}-${String(m + 1).padStart(2, '0')}-01`; };
  const mo = s => +s.slice(0, 4) * 12 + +s.slice(5, 7);
  const back = !rg.c ? null : H.cmp === 'year' ? (s => addY(s, -1)) : month ? (k => s => shM(s, k))(mo(rg.f) - mo(rg.c[0])) : (n => s => addD(s, -n))(span(rg.f, rg.t));
  const slots = [];
  if (A.length) {
    const first = A.map(r => r.LogDate.slice(0, 10)).sort()[0];
    if (month) { for (let s = first.slice(0, 7) + '-01'; s <= rg.t; s = shM(s, -1)) slots.push(s); }
    else { const end = rg.t >= td ? addD(td, -1) : rg.t; for (let s = first; s <= end; s = addD(s, 1)) slots.push(s); }
  }
  H.slots = slots.map(s => { const bd = back ? back(s) : null; return { d:s, a:ma.get(key(s)) || null, bd, b:bd ? mb.get(key(bd)) || null : null }; });
}
function histChart() {
  const d = HM[H.metric], el = $('cH'), rd = $('hread'), SL = H.slots || [];
  if (!SL.some(x => x.a)) { el.innerHTML = `<p class="m text-sm py-8 text-center">${tl('No data for this period')}</p>`; $('hleg').innerHTML = ''; rd.textContent = ''; rd.classList.remove('hot'); return; }
  const dp = val(d.dp), u = val(d.u), month = H.cur.gran === 'month', cmpN = H.cmp === 'year' ? tl('last year') : tl('the previous {n} days', { n:span(H.ranges.f, H.ranges.t) });
  const cv = (r, k) => r && r[k] != null && r[k] !== '' ? d.cv(+r[k]) : null;
  const cur = SL.map(x => ({ d:x.d, hi:cv(x.a, d.hi), lo:d.lo ? cv(x.a, d.lo) : null })), prv = H.prev ? SL.map(x => ({ d:x.bd, hi:cv(x.b, d.hi), lo:d.lo ? cv(x.b, d.lo) : null })) : [];
  // Rain / sunshine / wind run (HM.sum): running totals too (owner's choice 2026-12-03, on top of the paired bars), on a RIGHT-hand scale
  const run = sr => { let t = 0, any = false; return sr.map(x => { if (x.hi != null) { t += x.hi; any = true; } return any ? t : null; }); };
  const ca = d.sum ? run(cur) : null, cb = d.sum && prv.length ? run(prv) : null;
  // The solid total line: a lighter shade of the bar colour (a darker one in the light theme), so it stands out where it crosses the bars
  // without an outline (owner, 2026-12-03: a dark edge looked odd; white would be confused with the grey dashed comparison line)
  const lcol = d.lc ? d.lc[document.documentElement.classList.contains('light') ? 1 : 0] : d.c;
  // Drawn at the size it is shown: width = the card's inner width, height in proportion (230–340 px)
  const Wd = Math.max(300, Math.round(el.clientWidth || 640)), Hh = Math.round(Math.min(340, Math.max(230, Wd * .28))), L = 46, Rm = d.sum ? 48 : 14, Tp = 22, Bm = 26;
  const fs = Wd > 700 ? 12 : 11, N = Math.max(cur.length, prv.length), bw = (Wd - L - Rm) / N, X = i => L + (i + .5) * bw, pb = Hh - Bm;
  const vv = [...cur, ...prv].flatMap(x => [x.hi, x.lo]).filter(v => v != null && isFinite(v));
  const s = niceScale(d.lo ? Math.min(...vv) : 0, Math.max(...vv, d.lo ? -Infinity : .01));
  const Y = v => Tp + (1 - (v - s.a) / (s.b - s.a)) * (pb - Tp);
  let svg = `<text x="4" y="12" font-size="${fs}" fill="currentColor" opacity=".55">${esc(u)}</text>`;
  s.ticks.forEach(v => { const y = Y(v).toFixed(1); svg += `<line x1="${L}" x2="${Wd - Rm}" y1="${y}" y2="${y}" stroke="currentColor" stroke-opacity=".1"/><text x="${L - 8}" y="${+y + 4}" text-anchor="end" font-size="${fs}" fill="currentColor" opacity=".55">${v.toFixed(s.dp)}</text>`; });
  // Right-hand scale for the running totals, on the SAME grid lines: its step is a round number and its top = step × (number of gaps)
  let Y2 = null;
  if (d.sum) {
    const gaps = s.ticks.length - 1, mt = Math.max(...ca, ...(cb || []).filter(v => v != null), .01), raw = mt / gaps, p10 = 10 ** Math.floor(Math.log10(raw)), m10 = raw / p10;
    const st2 = (m10 <= 1 ? 1 : m10 <= 2 ? 2 : m10 <= 2.5 ? 2.5 : m10 <= 5 ? 5 : 10) * p10, top2 = st2 * gaps, dp2 = st2 >= 1 ? 0 : st2 >= .1 ? 1 : 2;
    Y2 = v => Tp + (1 - v / top2) * (pb - Tp);
    svg += `<text x="${Wd - 4}" y="12" text-anchor="end" font-size="${fs}" fill="currentColor" opacity=".55">${esc(tl('Total ({u})', { u }))}</text>`;
    for (let g = 0; g <= gaps; g++) svg += `<text x="${Wd - Rm + 8}" y="${(Y2(g * st2) + 4).toFixed(1)}" font-size="${fs}" fill="currentColor" opacity=".55">${(g * st2).toFixed(dp2)}</text>`;
  }
  // Date labels at least ~70 px apart
  const stp = Math.max(1, Math.ceil(70 / bw)), xl = i => month ? hDate(cur[i].d, { month:'short', year:'2-digit' }) : hDate(cur[i].d, { day:'numeric', month:'short' });
  for (let i = 0; i < cur.length; i += stp) svg += `<text x="${X(i).toFixed(1)}" y="${Hh - 8}" text-anchor="middle" font-size="${fs}" fill="currentColor" opacity=".55">${esc(xl(i))}</text>`;
  // Every tab the same way (owner's choice 2026-12-03): a solid bar per day / month, the comparison's same day as a hollow outlined bar behind it.
  // Temperature bars span low to high; the others rise from 0.
  const base = Y(Math.max(s.a, 0)), wide = prv.length ? .84 : .72, thin = prv.length ? .5 : .72;
  prv.forEach((x, i) => { if (x.hi == null || i >= N) return; const y1 = Y(x.hi), y2 = d.lo && x.lo != null ? Y(x.lo) : base;
    if (!d.lo && !(x.hi > 0)) return;   // a dry / sunless / calm day has no outline
    svg += `<rect x="${(X(i) - bw * wide / 2).toFixed(1)}" y="${y1.toFixed(1)}" width="${Math.max(bw * wide, 1).toFixed(1)}" height="${Math.max(y2 - y1, 1.5).toFixed(1)}" rx="${bw > 8 ? 3 : 0}" fill="currentColor" fill-opacity="${bw > 5 ? .05 : .16}" ${bw > 5 ? 'stroke="currentColor" stroke-opacity=".5" stroke-width="1"' : ''}/>`; });
  cur.forEach((x, i) => { if (x.hi == null) return; const y1 = Y(x.hi), y2 = d.lo && x.lo != null ? Y(x.lo) : base;
    if (!d.lo && !(x.hi > 0)) return;
    svg += `<rect x="${(X(i) - bw * thin / 2).toFixed(1)}" y="${y1.toFixed(1)}" width="${Math.max(bw * thin, .8).toFixed(1)}" height="${Math.max(y2 - y1, 1.5).toFixed(1)}" rx="${bw > 8 ? 2.5 : 0}" fill="${d.c}" opacity=".9"/>`; });
  if (d.sum) {   // running totals over the bars: solid in the bars' colour = this period, dashed grey = the comparison (like its outlines)
    const line = (c, st) => { let p = ''; c.forEach((v, i) => { if (v != null) p += (p ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y2(v).toFixed(1); }); return `<path d="${p}" fill="none" ${st} stroke-linejoin="round" stroke-linecap="round"/>`; };
    if (cb) svg += line(cb, 'stroke="currentColor" stroke-opacity=".75" stroke-width="2" stroke-dasharray="6 4"');
    svg += line(ca, `stroke="${lcol}" stroke-width="2.6"`);
  }
  svg += `<line id="hxl" y1="${Tp}" y2="${pb}" stroke="currentColor" stroke-opacity=".9" stroke-width="1.5" style="display:none"/>`;
  if (d.sum) svg += `<circle id="hxa" r="4.5" fill="${lcol}" stroke="currentColor" stroke-width="1.5" style="display:none"/>` + (cb ? `<circle id="hxb" r="4" fill="none" stroke="currentColor" stroke-width="1.5" style="display:none"/>` : '');
  el.innerHTML = `<svg viewBox="0 0 ${Wd} ${Hh}" width="100%" class="hsvg" tabindex="0" style="touch-action:pan-y" role="img" aria-label="${esc(tl('{n} history', { n:tl(d.n) }) + '. ' + tl('Use the arrow keys to read each day.'))}">${svg}</svg>`;
  // Key in words
  const rg = H.ranges, gran = tl(month ? 'monthly' : 'daily');
  const sw = (st) => `<svg width="22" height="10" aria-hidden="true">${st}</svg>`;
  const sp = (a, b) => month ? hSpan(a, b) : hSpan(a, b), last = cur.length - 1;
  $('hleg').innerHTML = `<span>${sw(`<rect x="6" y="0" width="10" height="10" rx="2" fill="${d.c}"/>`)}${esc(month ? hSpan(rg.f, rg.t) : sp(cur[0].d, cur[last].d))} (${gran}, ${esc(u)})</span>`
    + (H.prev ? `<span>${sw('<rect x="3.5" y=".5" width="15" height="9" rx="2" fill="currentColor" fill-opacity=".06" stroke="currentColor" stroke-opacity=".6"/>')}${esc(tl('Outline: {r}', { r:month ? hSpan(rg.c[0], rg.c[1]) : sp(prv[0].d, prv[last].d) }))}</span>` : '')
    + (d.sum ? `<span>${sw(`<line x1="1" y1="5" x2="21" y2="5" stroke="${lcol}" stroke-width="2.6"/>`)}${esc(tl('Running total (right scale): {v}', { v:fmtV(ca[ca.length - 1], dp, u) }))}</span>`
      + (cb ? `<span>${sw('<line x1="1" y1="5" x2="21" y2="5" stroke="currentColor" stroke-width="2" stroke-dasharray="5 3"/>')}${esc(tl('Running total, {c}: {v}', { c:cmpN, v:fmtV(cb[Math.min(cb.length, cur.length) - 1], dp, u) }))}</span>` : '') : '');
  // Crosshair + readout
  const sv = el.firstChild, hx = sv.querySelector('#hxl'), da = sv.querySelector('#hxa'), db = sv.querySelector('#hxb'), yr = locToday().slice(0, 4);
  const dLab = i => month ? hDate(cur[i].d, { month:'long', year:'numeric' }) : hDate(cur[i].d, Object.assign({ weekday:'short', day:'numeric', month:'short' }, cur[i].d.slice(0, 4) === yr ? {} : { year:'numeric' }));
  const one = x => !x || x.hi == null ? '--' : d.lo && x.lo != null ? `${x.lo.toFixed(dp)}–${x.hi.toFixed(dp)} ${u}` : fmtV(x.hi, dp, u);
  const cLab = i => { const s = prv[i].d; return month ? hDate(s, { month:'short', year:'numeric' })
    : hDate(s, Object.assign({ day:'numeric', month:'short' }, H.cmp === 'year' || s.slice(0, 4) !== cur[i].d.slice(0, 4) ? { year:'numeric' } : {})); };
  const show = i => `${dLab(i)} · ${one(cur[i])}` + (prv[i] && prv[i].d ? ` · ${cLab(i)}: ${one(prv[i])}` : '')   // e.g. "Thu 12 Nov · 32.1–50.5 °F · 13 Oct: 48.7–80.0 °F"
    + (d.sum && ca[i] != null ? ` · ${tl('total {v}', { v:fmtV(ca[i], dp, u) })}` + (cb && cb[i] != null ? ` (${cLab(i)}: ${fmtV(cb[i], dp, u)})` : '') : '');
  const dot = (c, v, x) => { if (!c) return; if (v == null) { c.style.display = 'none'; return; } c.setAttribute('cx', x); c.setAttribute('cy', Y2(v)); c.style.display = ''; };
  const pick = i => {
    i = Math.max(0, Math.min(cur.length - 1, i)); HSEL.i = i; const x = X(i).toFixed(1);
    hx.setAttribute('x1', x); hx.setAttribute('x2', x); hx.style.display = '';
    if (d.sum) { dot(da, ca[i], x); dot(db, cb && cb[i], x); }
    rd.classList.add('hot'); rd.textContent = show(i);
  };
  const idle = () => { HSEL.i = -1; hx.style.display = 'none'; if (da) da.style.display = 'none'; if (db) db.style.display = 'none'; rd.classList.remove('hot');
    rd.textContent = tl(month ? 'Hover or tap the chart to read a month' : 'Hover or tap the chart to read a day'); };
  const at = e => { const bb = sv.getBoundingClientRect(); return Math.floor(((e.clientX - bb.left) / bb.width * Wd - L) / bw); };
  sv.onpointermove = e => { if (e.pointerType !== 'touch' || e.buttons) pick(at(e)); };
  sv.onpointerdown = e => pick(at(e));
  sv.onpointerleave = e => { if (e.pointerType === 'mouse') idle(); };   // a tap keeps its reading on touch screens
  sv.onkeydown = e => {
    const k = e.key, i = HSEL.i < 0 ? cur.length - 1 : HSEL.i;
    if (k === 'ArrowLeft') pick(HSEL.i < 0 ? i : i - 1); else if (k === 'ArrowRight') pick(HSEL.i < 0 ? i : i + 1);
    else if (k === 'Home') pick(0); else if (k === 'End') pick(cur.length - 1); else if (k === 'Escape') idle(); else return;
    e.preventDefault();
  };
  if (HSEL.i >= 0 && HSEL.i < cur.length) pick(HSEL.i); else idle();
}
const fmtV = (v, dp, u) => v == null || !isFinite(v) ? '--' : u === 'h' ? sunHM(v) : `${v.toFixed(dp)}${u ? (u[0] === '°' ? '' : ' ') + u : ''}`;
function hstats(rows) {
  const g = k => rows.map(r => r[k]).filter(v => v != null && v !== '').map(Number), sum = a => a.reduce((x, y) => x + y, 0), mxm = a => a.length ? Math.max(...a) : null, mnm = a => a.length ? Math.min(...a) : null;
  const t = g('AvgTemp'); return { avg:t.length ? sum(t) / t.length : null, max:mxm(g('MaxTemp')), min:mnm(g('MinTemp')), rain:sum(g('TotRainFall')), sun:sum(g('HoursSun')), gust:mxm(g('HighWindGust')) };
}
/* E: the summary as one compact list in plain words ("1.9° warmer", "27% drier"), coloured warm / cold / wet / dry, saying what it is
   compared with; percentage changes only where they mean something (rain, sunshine), the gust as a difference in its own unit. */
function histSummary() {
  const SL = H.slots || [], a = hstats(SL.map(x => x.a).filter(Boolean)), b = H.prev ? hstats(SL.map(x => x.b).filter(Boolean)) : null, k = U.t === 'C' ? 5 / 9 : 1, c = (fn, x) => x == null ? null : fn(x);
  const same = `<span class="hsd m">${tl('About the same')}</span>`;
  const dT = (x, y, up, dn) => { if (!b || x == null || y == null) return ''; const v = (x - y) * k; if (Math.abs(v) < .05) return same;
    return `<span class="hsd ${v > 0 ? 'hwarm' : 'hcold'}">${tl(v > 0 ? up : dn, { v:Math.abs(v).toFixed(1) + '°' })}</span>`; };
  const dP = (x, y, up, dn, cu, cd) => { if (!b || x == null || y == null) return ''; if (!(y > 0)) return x > 0 ? `<span class="hsd ${cu}">${tl(up, { v:'' }).trim()}</span>` : same;
    const p = (x - y) / y * 100; if (Math.abs(p) < 1) return same; return `<span class="hsd ${p > 0 ? cu : cd}">${tl(p > 0 ? up : dn, { v:Math.abs(p).toFixed(0) + '%' })}</span>`; };
  const dW = (x, y) => { if (!b || x == null || y == null) return ''; const v = W(x) - W(y); if (Math.abs(v) < .5) return same;
    return `<span class="hsd m">${tl(v > 0 ? '{v} stronger' : '{v} weaker', { v:Math.abs(v).toFixed(0) + ' ' + U.w })}</span>`; };
  const item = (l, v, u, dp, dd) => `<div class="hsi"><span class="m">${tl(l)}</span><span class="hsv"><b>${v == null || !isFinite(v) ? '--' : v.toFixed(dp)}</b> <span class="m">${u}</span></span>${dd || '<span></span>'}</div>`;
  const n = span(H.ranges.f, H.ranges.t);
  const vs = !b ? '' : `<div class="hsvs m text-xs">${tl(H.cmp === 'year' ? 'Compared with the same days last year' : 'Compared with the previous {n} days', { n })}</div>`;
  const el = $('hsum'); el.className = 'hsl';
  el.innerHTML = vs + `<div class="hsg">` + [
    item('Average temperature', c(T, a.avg), '°' + U.t, 1, dT(a.avg, b && b.avg, '{v} warmer', '{v} colder')),
    item('Highest', c(T, a.max), '°' + U.t, 1, dT(a.max, b && b.max, '{v} higher', '{v} lower')),
    item('Lowest', c(T, a.min), '°' + U.t, 1, dT(a.min, b && b.min, '{v} higher', '{v} lower')),
    item('Rain total', R(a.rain), rainU(), U.t === 'C' ? 0 : 1, dP(a.rain, b && b.rain, '{v} wetter', '{v} drier', 'hwet', 'hdry')),
    ...(H.cur.rows.some(r => r.HoursSun != null) ? [item('Sunshine', a.sun, 'h', 0, dP(a.sun, b && b.sun, '{v} more sun', '{v} less sun', 'hsunny', 'hdull'))] : []),
    item('Peak gust', c(W, a.gust), U.w, 0, dW(a.gust, b && b.gust))
  ].join('') + `</div>`;
}
function drawPeriod() {
  if (!H.cur) return;
  const runOk = H.cur.rows.some(r => r.WindRun != null), sunOk = H.cur.rows.some(r => r.HoursSun != null);   // model data has no sunshine (wx.php)
  const tabs = Object.fromEntries(Object.entries(HM).filter(([k]) => (k !== 'run' || runOk) && (k !== 'sun' || sunOk)));
  if (!tabs[H.metric]) H.metric = 'temp';
  if (!tabs[H.metric]) H.metric = 'temp';                      // wind run is only offered when stats.php returns it
  mkTabs('tabsH', tabs, H.metric, k => { H.metric = k; HSEL.i = -1; drawPeriod(); });
  hPair(); histChart(); histSummary();
}
function initHist() {
  if (!cardOn('history')) return;
  $('hp').onchange = e => {
    const keep = hRange(); H.preset = e.target.value;
    if (H.preset === 'custom') { H.custom = H.custom || keep; histPk.bar(true); } else histPk.hide();
    loadHist();
  };
  $('hc').onchange = e => { H.cmp = e.target.value; loadHist(); };
  let rz = 0; addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(() => { if (H.cur) histChart(); }, 150); });   // the chart is drawn at its real size, so redraw when that changes
  loadHist(); loadRose();
}

