/* =============================================================================
   modern-assets/js/widgets/history-period.js
   LOAD ORDER: 17 of 21   (after widgets/wind-rose.js)
   PURPOSE: History & comparison widget (long-range charts, comparison period, summary tiles, custom date range).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (31): H, HM, histPk, hRange, cRange, dailyMock, mockPeriod, loadHist, HSEL, niceScale, hDate, hSpan, hPair, histChart, fmtV, hstats, histSummary, drawPeriod, initHist, hTm, dayMock, hDayLoad, hDaySeries, hDayKey, hDayFocus, hDayOpen, hDayClose, dayChart, hDims, hDayNext, hDayStep
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: P, R, T, W, rainU
      shared/range-picker.js: rangePicker
   USES AT RUN TIME (from other files):
      widgets/rain-sunshine.js: sunHM (sunshine values in fmtV)
      site-early.js: cardOn
      core.js: $, P, R, T, U, UTCd, W, addD, addY, esc, fetchJ, lc, mkTabs, monthsBack, rainU, set, span, locToday, val, atHome, placeKey, statsUrl, tl
      config.js: CFG
      widgets/wind-rose.js: loadRose
      app.js: clock12 (12 / 24 h times in the day view)
      lucide (icon in the day view's Back button)
   DOM IDs TOUCHED: cH, hc, hleg, hnote, hp, hread, hsum, hback, hdprev, hdnext, hdsvg, hdx, hdxa, hdxb
   ============================================================================= */
/* ================= LONG HISTORY + COMPARISON ================= */
const H = { preset:'30d', cmp:'year', metric:'temp', cur:null, prev:null, ranges:null, day:null, dd:null, dm:null, dcm:-1 };   // day = index of the slot opened in the day view (null = the period chart); dd = its loaded readings; dcm = the day view's reading minute (-1 none), dm = the minute to restore after ‹ ›
const HM = {
  temp:{ n:'Temp range', hi:'MaxTemp', lo:'MinTemp', cv:T, u:() => '°' + U.t, dp:1, c:'#fb923c' },
  rain:{ n:'Rain',       hi:'TotRainFall',  sum:1, lc:['#bfdbfe', '#1d4ed8'], cv:R, u:rainU, dp:() => U.t === 'C' ? 1 : 2, c:'#60a5fa' },
  gust:{ n:'Peak gust',  hi:'HighWindGust', cv:W, u:() => U.w, dp:0, c:'#fbbf24' },
  sun: { n:'Sunshine',   hi:'HoursSun',     sum:1, lc:['#fef08a', '#d97706'], cv:v => v, u:() => 'h', dp:1, c:'#facc15' },
  run: { n:'Wind run',   hi:'WindRun',      sum:1, lc:['#ddd6fe', '#6d28d9'], cv:v => U.w === 'mph' ? v : v * 1.609344, u:() => U.w === 'mph' ? 'mi' : 'km', dp:0, c:'#a78bfa' },   // Dayfile TotWindRun, in miles (station mph); hidden when stats.php does not return it
  // Pressure (owner's request 2026-12-25): each day's low→high like temperature, the same blue as the Barometer card's graph; hidden when
  // stats.php has no MaxPress (older Dayfile, visitor places: Open-Meteo's daily data has no pressure)
  press:{ n:'Pressure',  hi:'MaxPress', lo:'MinPress', cv:P, u:() => U.p, dp:() => U.p === 'hPa' ? 1 : 2, c:'#38bdf8' }
};
const histPk = rangePicker('hpick', { get:() => H.custom || [addD(locToday(), -29), locToday()], apply:(f, t) => { H.custom = [f, t]; loadHist(); }, keep:['hp'] });
function hRange() {
  const t = locToday();
  switch (H.preset) {
    case '30d': return [addD(t, -29), t]; case '60d': return [addD(t, -59), t]; case '90d': return [addD(t, -89), t]; case 'ytd': return [t.slice(0, 4) + '-01-01', t];
    case '12m': return [monthsBack(t, 11), t]; case '5y': return [monthsBack(t, 59), t]; case 'all': return ['2000-01-01', t];
    default: { let [f, e] = H.custom || [addD(t, -29), t]; if (f > e) [f, e] = [e, f]; return [f, e]; }
  }
}
function cRange(f, t) { if (H.cmp === 'year') return [addY(f, -1), addY(t, -1)]; if (H.cmp === 'prev') { const n = span(f, t); return [addD(f, -n), addD(f, -1)]; } return null; }
function dailyMock(date, k) {
  const doy = (UTCd(date) - UTCd(date.slice(0, 4) + '-01-01')) / 864e5, se = Math.sin((doy - 110) / 365 * 2 * Math.PI), yr = +date.slice(0, 4), n = Math.sin(doy * 7.3 + yr);
  const av = 50 + 25 * se + 3 * n + k * 2;
  const ph = 29.95 + .28 * Math.sin(doy * .41 + yr) + .08 * k, pl = ph - .08 - .22 * Math.abs(Math.sin(doy * 1.3 + yr));   // demo pressure, inHg
  return { LogDate:date, MaxTemp:av + 8 + 2 * Math.sin(doy * 3), MinTemp:av - 8 + 2 * Math.cos(doy * 3), AvgTemp:av, TotRainFall:Math.max(0, .5 * Math.sin(doy * 1.7 + yr) * (k ? 1.3 : 1)), HighWindGust:14 + 12 * Math.abs(Math.sin(doy * .9 + yr)), HoursSun:Math.max(0, 6 + 4 * se + 3 * Math.sin(doy * 2.1)), WindRun:60 + 50 * Math.abs(Math.sin(doy * .7 + yr)), MaxPress:ph, MinPress:pl, AvgPress:(ph + pl) / 2 };
}
function mockPeriod(f, t, k) {
  const n = span(f, t), rows = []; for (let i = 0; i < n; i++) rows.push(dailyMock(addD(f, i), k));
  if (n <= 200) return { gran:'day', rows };
  const g = {}; rows.forEach(r => (g[r.LogDate.slice(0, 7)] ||= []).push(r));
  const sum = (a, c) => a.reduce((x, r) => x + r[c], 0);
  return { gran:'month', rows:Object.entries(g).map(([m, a]) => ({ LogDate:m + '-01', MaxTemp:Math.max(...a.map(r => r.MaxTemp)), MinTemp:Math.min(...a.map(r => r.MinTemp)), AvgTemp:sum(a, 'AvgTemp') / a.length, TotRainFall:sum(a, 'TotRainFall'), HighWindGust:Math.max(...a.map(r => r.HighWindGust)), HoursSun:sum(a, 'HoursSun'), WindRun:sum(a, 'WindRun'), MaxPress:Math.max(...a.map(r => r.MaxPress)), MinPress:Math.min(...a.map(r => r.MinPress)), AvgPress:sum(a, 'AvgPress') / a.length })) };
}
async function loadHist() {
  if (!cardOn('history')) return;   // card hidden in the admin area: fetch nothing
  const [f, t] = hRange(), c = cRange(f, t); H.ranges = { f, t, c }; H.day = null; H.dd = null;   // a new period / comparison / place closes the day view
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
      lines). Rain / sunshine / wind run (HM.sum) had running-total lines on a right-hand scale (2026-12-03); removed at the owner's
      request 2026-12-06, the totals stay in the readout.
   C: crosshair + readout (#hread, like Last 24 hours / Hourly): mouse hover, tap (stays on touch), ←/→/Home/End/Esc on the keyboard. */
const HSEL = { i:-1 };   // the picked day / month (keyboard and touch keep it)
function niceScale(lo, hi, n = 4) {   // round tick values: steps of 1, 2, 2.5 or 5 × 10^k
  if (!(hi - lo > 1e-9)) hi = lo + 1;
  const raw = (hi - lo) / n, p = 10 ** Math.floor(Math.log10(raw)), m = raw / p, st = (m <= 1 ? 1 : m <= 2 ? 2 : m <= 2.5 ? 2.5 : m <= 5 ? 5 : 10) * p;
  const a = Math.floor(lo / st + 1e-9) * st, b = Math.ceil(hi / st - 1e-9) * st, ticks = [];
  for (let v = a; v <= b + st / 2; v += st) ticks.push(+v.toFixed(10));
  return { a, b, ticks, dp:(String(+st.toFixed(10)).split('.')[1] || '').length };   // decimals of the step itself: a 0.25 or 2.5 step showed as 29.3 / 29.5 or 3 / 5 (found 2026-12-25)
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
// The chart's height depends on the card width only, and #cH keeps it as a minimum in every state (period, day, loading, no data), so
// switching tabs or opening a day never changes the card's size (owner's request 2026-12-06)
const hDims = el => { const Wd = Math.max(300, Math.round(el.clientWidth || 640)); return [Wd, Math.round(Math.min(340, Math.max(230, Wd * .28)))]; };
function histChart() {
  $('cH').style.minHeight = hDims($('cH'))[1] + 'px';
  if (H.day != null && H.cur && H.cur.gran === 'day' && H.slots && H.slots[H.day]) return dayChart();
  H.day = null;
  const d = HM[H.metric], el = $('cH'), rd = $('hread'), SL = H.slots || [];
  if (!SL.some(x => x.a)) { el.innerHTML = `<p class="m text-sm py-8 text-center">${tl('No data for this period')}</p>`; $('hleg').innerHTML = ''; rd.textContent = ''; rd.classList.remove('hot'); return; }
  const dp = val(d.dp), u = val(d.u), month = H.cur.gran === 'month';
  const cv = (r, k) => r && r[k] != null && r[k] !== '' ? d.cv(+r[k]) : null;
  const cur = SL.map(x => ({ d:x.d, hi:cv(x.a, d.hi), lo:d.lo ? cv(x.a, d.lo) : null })), prv = H.prev ? SL.map(x => ({ d:x.bd, hi:cv(x.b, d.hi), lo:d.lo ? cv(x.b, d.lo) : null })) : [];
  // Rain / sunshine / wind run (HM.sum): running totals, now only in the readout ("total …"): the total lines and their right-hand scale
  // were removed at the owner's request 2026-12-06 (the bars alone read more clearly)
  const run = sr => { let t = 0, any = false; return sr.map(x => { if (x.hi != null) { t += x.hi; any = true; } return any ? t : null; }); };
  const ca = d.sum ? run(cur) : null, cb = d.sum && prv.length ? run(prv) : null;
  // Drawn at the size it is shown: width = the card's inner width, height in proportion (230–340 px)
  const [Wd, Hh] = hDims(el), L = 46, Rm = 14, Tp = 22, Bm = 26;
  const fs = Wd > 700 ? 12 : 11, N = Math.max(cur.length, prv.length), bw = (Wd - L - Rm) / N, X = i => L + (i + .5) * bw, pb = Hh - Bm;
  const vv = [...cur, ...prv].flatMap(x => [x.hi, x.lo]).filter(v => v != null && isFinite(v));
  const s = niceScale(d.lo ? Math.min(...vv) : 0, Math.max(...vv, d.lo ? -Infinity : .01));
  const Y = v => Tp + (1 - (v - s.a) / (s.b - s.a)) * (pb - Tp);
  let svg = `<text x="4" y="12" font-size="${fs}" fill="currentColor" opacity=".55">${esc(u)}</text>`;
  s.ticks.forEach(v => { const y = Y(v).toFixed(1); svg += `<line x1="${L}" x2="${Wd - Rm}" y1="${y}" y2="${y}" stroke="currentColor" stroke-opacity=".1"/><text x="${L - 8}" y="${+y + 4}" text-anchor="end" font-size="${fs}" fill="currentColor" opacity=".55">${v.toFixed(s.dp)}</text>`; });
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
  svg += `<line id="hxl" y1="${Tp}" y2="${pb}" stroke="currentColor" stroke-opacity=".9" stroke-width="1.5" style="display:none"/>`;
  el.innerHTML = `<svg viewBox="0 0 ${Wd} ${Hh}" width="100%" class="hsvg" tabindex="0" style="touch-action:pan-y" role="img" aria-label="${esc(tl('{n} history', { n:tl(d.n) }) + '. ' + tl(month ? 'Use the arrow keys to read each day.' : 'Use the arrow keys to read each day, Enter to see it hour by hour.'))}">${svg}</svg>`;
  // Key in words
  const rg = H.ranges, gran = tl(month ? 'monthly' : 'daily');
  const sw = (st) => `<svg width="22" height="10" aria-hidden="true">${st}</svg>`;
  const sp = (a, b) => month ? hSpan(a, b) : hSpan(a, b), last = cur.length - 1;
  $('hleg').innerHTML = `<span>${sw(`<rect x="6" y="0" width="10" height="10" rx="2" fill="${d.c}"/>`)}${esc(month ? hSpan(rg.f, rg.t) : sp(cur[0].d, cur[last].d))} (${gran}, ${esc(u)})</span>`
    + (H.prev ? `<span>${sw('<rect x="3.5" y=".5" width="15" height="9" rx="2" fill="currentColor" fill-opacity=".06" stroke="currentColor" stroke-opacity=".6"/>')}${esc(tl('Outline: {r}', { r:month ? hSpan(rg.c[0], rg.c[1]) : sp(prv[0].d, prv[last].d) }))}</span>` : '');
  // Crosshair + readout
  const sv = el.firstChild, hx = sv.querySelector('#hxl'), yr = locToday().slice(0, 4);
  const dLab = i => month ? hDate(cur[i].d, { month:'long', year:'numeric' }) : hDate(cur[i].d, Object.assign({ weekday:'short', day:'numeric', month:'short' }, cur[i].d.slice(0, 4) === yr ? {} : { year:'numeric' }));
  const one = x => !x || x.hi == null ? '--' : d.lo && x.lo != null ? `${x.lo.toFixed(dp)}–${x.hi.toFixed(dp)} ${u}` : fmtV(x.hi, dp, u);
  const cLab = i => { const s = prv[i].d; return month ? hDate(s, { month:'short', year:'numeric' })
    : hDate(s, Object.assign({ day:'numeric', month:'short' }, H.cmp === 'year' || s.slice(0, 4) !== cur[i].d.slice(0, 4) ? { year:'numeric' } : {})); };
  const show = i => `${dLab(i)} · ${one(cur[i])}` + (prv[i] && prv[i].d ? ` · ${cLab(i)}: ${one(prv[i])}` : '')   // e.g. "Thu 12 Nov · 32.1–50.5 °F · 13 Oct: 48.7–80.0 °F"
    + (d.sum && ca[i] != null ? ` · ${tl('total {v}', { v:fmtV(ca[i], dp, u) })}` + (cb && cb[i] != null ? ` (${cLab(i)}: ${fmtV(cb[i], dp, u)})` : '') : '');
  const pick = i => {
    i = Math.max(0, Math.min(cur.length - 1, i)); HSEL.i = i; const x = X(i).toFixed(1);
    hx.setAttribute('x1', x); hx.setAttribute('x2', x); hx.style.display = '';
    rd.classList.add('hot'); rd.textContent = show(i);
  };
  const idle = () => { HSEL.i = -1; hx.style.display = 'none'; rd.classList.remove('hot');
    rd.textContent = tl(month ? 'Hover or tap the chart to read a month' : 'Hover to read a day, click it to see the day hour by hour'); };
  const at = e => { const bb = sv.getBoundingClientRect(); return Math.floor(((e.clientX - bb.left) / bb.width * Wd - L) / bw); };
  sv.onpointermove = e => { if (e.pointerType !== 'touch' || e.buttons) pick(at(e)); };
  let dn = null;
  sv.onpointerdown = e => { dn = [e.clientX, e.clientY]; pick(at(e)); };
  // A click (not a drag) on a day opens it hour by hour (owner's request 2026-12-06); monthly views have no day view
  sv.onclick = e => { if (month || !dn || Math.hypot(e.clientX - dn[0], e.clientY - dn[1]) > 8) return; const i = at(e); if (i >= 0 && i < cur.length && SL[i] && SL[i].a) hDayOpen(i); };
  sv.onpointerleave = e => { if (e.pointerType === 'mouse') idle(); };   // a tap keeps its reading on touch screens
  sv.onkeydown = e => {
    const k = e.key, i = HSEL.i < 0 ? cur.length - 1 : HSEL.i;
    if (k === 'ArrowLeft') pick(HSEL.i < 0 ? i : i - 1); else if (k === 'ArrowRight') pick(HSEL.i < 0 ? i : i + 1);
    else if (k === 'Home') pick(0); else if (k === 'End') pick(cur.length - 1); else if (k === 'Escape') idle();
    else if (k === 'Enter' && !month && HSEL.i >= 0 && SL[HSEL.i] && SL[HSEL.i].a) hDayOpen(HSEL.i); else return;
    e.preventDefault();
  };
  if (HSEL.i >= 0 && HSEL.i < cur.length) pick(HSEL.i); else idle();
}
/* ================= DAY VIEW (owner's request 2026-12-06) =================
   Clicking a day in a daily view (30 / 60 / 90 days, custom ≤ 200 days) swaps the chart for that day, midnight to midnight, against the
   comparison's day (same date last year, or N days earlier): lines instead of bars, this day solid in the tab's colour, the comparison
   dashed grey (like its outlines). Temperature = the curve with high / low marked; rain, sunshine and wind run = how the total built up
   through the day; peak gust = the gusts. Hover / tap / ←→ read both at a time of day; a second click, the Back button or Esc returns
   to the period with the day still picked. Data: stats.php?a=day (station, 10-minute steps) or wx.php?a=day (places, hourly). */
const hTm = m => { const h = Math.floor(m / 60) % 24, mi = String(Math.round(m % 60)).padStart(2, '0'); return clock12 ? `${h % 12 || 12}:${mi} ${h < 12 ? 'AM' : 'PM'}` : `${String(h).padStart(2, '0')}:${mi}`; };
function dayMock(r, d) {   // demo day (stats.php not reachable, e.g. on the owner's PC): shaped from that day's Dayfile row
  if (!r) return [];
  const o = [], n = Math.sin(+d.slice(8, 10) * 2.3) * .5 + .5, lo = +r.MinTemp, hi = +r.MaxTemp;
  for (let m = 0; m < 1440; m += 10) {
    const dy = m < 300 ? .1 * (1 - m / 300) : .5 - .5 * Math.cos(2 * Math.PI * (m - 300) / 1440), g = (+r.HighWindGust || 10) * (.45 + .55 * Math.abs(Math.sin(m / 1440 * Math.PI * (1.5 + n))));
    o.push({ t:`${d} ${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}:00`, Temp:lo + (hi - lo) * dy, Windspeed:g * .45, Windgust:g,
      Rain:(+r.TotRainFall || 0) * Math.min(1, Math.max(0, (m - 400 * n) / 600)), Sun:r.HoursSun == null ? null : (+r.HoursSun || 0) * Math.min(1, Math.max(0, (m - 360) / 720)),
      Pressure:r.MaxPress == null ? null : +r.MinPress + (r.MaxPress - r.MinPress) * (.5 + .5 * Math.cos(m / 1440 * Math.PI * (1 + n))) });
  }
  return o;
}
const hDayKey = sl => placeKey() + '|' + sl.d + '|' + (H.prev && sl.bd || '');
async function hDayLoad(sl) {
  const k = hDayKey(sl);
  if (H.dd && H.dd.k === k) return H.dd;
  const get = d => fetchJ(statsUrl(`a=day&d=${d}`)).then(j => Array.isArray(j.rows) ? j.rows : null).catch(() => null);
  let [a, b] = await Promise.all([get(sl.d), H.prev && sl.bd ? get(sl.bd) : null]);
  if (a == null && atHome()) { a = dayMock(sl.a, sl.d); b = H.prev && sl.bd ? dayMock(sl.b, sl.bd) : null; }   // local demo
  H.dd = { k, a:a || [], b:b || null }; return H.dd;
}
function hDaySeries(rows, metric) {   // [{m (minutes after midnight), v (display units)}]
  const d = HM[metric], o = []; let run = 0, pm = null;
  for (const r of rows || []) {
    if (!r || typeof r.t !== 'string') continue;
    const m = +r.t.slice(11, 13) * 60 + +r.t.slice(14, 16), n = k => r[k] == null || r[k] === '' ? null : +r[k];
    let v = null;
    if (metric === 'temp') v = n('Temp'); else if (metric === 'rain') v = n('Rain'); else if (metric === 'gust') v = n('Windgust'); else if (metric === 'sun') v = n('Sun'); else if (metric === 'press') v = n('Pressure');
    else if (metric === 'run') { const w = n('Windspeed'); if (w != null) run += w * (pm == null ? 0 : m - pm) / 60; v = w == null ? null : run; }   // miles = mph × hours
    pm = m; if (v != null && isFinite(v)) o.push({ m, v:metric === 'sun' ? v : d.cv(v) });
  }
  return o;
}
function hDayFocus() { const sv = $('cH').querySelector('svg.hsvg'); if (sv) sv.focus({ preventScroll:true }); }
function hDayOpen(i) { H.day = i; HSEL.i = i; drawPeriod(); hDayFocus(); }
// ‹ › beside the date (owner's request 2026-12-06): the previous / next day of the period that has data; the comparison day moves with it,
// the reading line stays at the same time of day, and Back returns with the day you ended on marked. Page Up / Page Down do the same.
const hDayNext = dir => { const SL = H.slots || []; for (let i = H.day + dir; i >= 0 && i < SL.length; i += dir) if (SL[i] && SL[i].a) return i; return -1; };
function hDayStep(dir, fid) {
  const i = H.day == null ? -1 : hDayNext(dir); if (i < 0) return;
  H.dm = H.dcm >= 0 ? H.dcm : null; H.day = i; HSEL.i = i; drawPeriod();
  const f = fid && $(fid); if (f && !f.disabled) f.focus({ preventScroll:true }); else hDayFocus();
}
// Back to the period chart. Keyboard / mouse: the day you were on stays marked and the chart keeps focus (arrow keys carry on).
// Touch (owner's report 2026-12-07): nothing stays picked or focused, else the pinned reading line waited for another tap and made it hard to move on.
function hDayClose(e) {
  const i = H.day, touch = !!(e && e.pointerType === 'touch'); H.day = null; HSEL.i = touch || i == null ? -1 : i; drawPeriod();
  if (!touch) hDayFocus(); else if ($('cH').contains(document.activeElement) || document.activeElement === $('hback')) document.activeElement.blur();
}
async function dayChart() {
  const d = HM[H.metric], el = $('cH'), rd = $('hread'), sl = H.slots[H.day], idx = H.day, metric = H.metric;
  const full = s => hDate(s, { weekday:'short', day:'numeric', month:'short', year:'numeric' }), per = ($('hp').selectedOptions[0] || {}).textContent || '';
  const head = `<div class="hdayh"><button type="button" class="btn" id="hback"><i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>${esc(tl('Back to {p}', { p:per }))}</button>`
    + `<span class="hdstep"><button type="button" class="btn hdarr" id="hdprev" aria-label="${esc(tl('Previous day'))}" title="${esc(tl('Previous day'))}"${hDayNext(-1) < 0 ? ' disabled' : ''}>‹</button>`
    + `<b>${esc(full(sl.d))}</b><button type="button" class="btn hdarr" id="hdnext" aria-label="${esc(tl('Next day'))}" title="${esc(tl('Next day'))}"${hDayNext(1) < 0 ? ' disabled' : ''}>›</button></span>`
    + `<span>${H.prev && sl.bd ? ` <span class="m hdcmp">${esc(tl('compared with {d}', { d:full(sl.bd) }))}</span>` : ''}</span></div>`;
  const pg = e => { if (e.key !== 'PageUp' && e.key !== 'PageDown') return false; e.preventDefault(); hDayStep(e.key === 'PageUp' ? -1 : 1, e.target.id === 'hdprev' || e.target.id === 'hdnext' ? e.target.id : ''); return true; };
  const wire = () => { const b = $('hback'); if (b) b.onclick = hDayClose;   // a click's event says whether it was a touch const hd = el.querySelector('.hdayh'); if (hd) hd.onkeydown = pg;
    [['hdprev', -1], ['hdnext', 1]].forEach(([id, d]) => { const x = $(id); if (x) x.onclick = () => hDayStep(d, id); });
    if (typeof lucide !== 'undefined') lucide.createIcons(); };
  if (!(H.dd && H.dd.k === hDayKey(sl))) {
    const want = el.contains(document.activeElement) ? document.activeElement.id || 'hdsvg' : '';   // keep focus on the same control (or the chart) across the reload
    el.innerHTML = head + `<p class="m text-sm py-8 text-center">${esc(tl('Loading {d}…', { d:full(sl.d) }))}</p>`; wire(); rd.textContent = ''; rd.classList.remove('hot'); $('hleg').innerHTML = '';
    if (want) { const f = $(want); (f && !f.disabled ? f : $('hback')).focus({ preventScroll:true }); }
    await hDayLoad(sl); if (H.day !== idx || H.metric !== metric || !H.slots || H.slots[idx] !== sl) return;
    histChart();
    if (want) { const f = $(want); if (f && !f.disabled) f.focus({ preventScroll:true }); else hDayFocus(); } return;
  }
  const A = hDaySeries(H.dd.a, metric), B = H.dd.b ? hDaySeries(H.dd.b, metric) : [];
  if (!A.length && !B.length) { el.innerHTML = head + `<p class="m text-sm py-8 text-center">${esc(tl('No readings for this day'))}</p>`; wire(); $('hleg').innerHTML = ''; rd.textContent = ''; rd.classList.remove('hot'); return; }
  const dp = val(d.dp), u = val(d.u), lcol = d.lc ? d.lc[document.documentElement.classList.contains('light') ? 1 : 0] : d.c, col = d.sum ? lcol : d.c;
  // the Back / dates row sits inside the same height: the day chart is drawn that much shorter, so the card keeps its size
  el.innerHTML = head; const hd = Math.ceil(el.firstElementChild.getBoundingClientRect().height + parseFloat(getComputedStyle(el.firstElementChild).marginBottom));
  const [Wd, H0] = hDims(el), Hh = Math.max(150, H0 - hd), L = 46, Rm = 14, Tp = 22, Bm = 26, pb = Hh - Bm;
  const fs = Wd > 700 ? 12 : 11, X = m => L + m / 1440 * (Wd - L - Rm);
  const vv = [...A, ...B].map(p => p.v), vlo = Math.min(...vv), vhi = Math.max(...vv), pad = metric === 'temp' ? Math.max(1, (vhi - vlo) * .2) : 0;   // temp: room above the highs and below the lows for their labels
  // pressure: fitted to the day (a scale from 0 would flatten it), at least 2 hPa / 0.06 inHg tall like the Barometer card's graph
  const pp = metric === 'press' ? Math.max((vhi - vlo) * .15, (U.p === 'hPa' ? 2 : .06) - (vhi - vlo) / 2, 0) : 0;
  const s = metric === 'press' ? niceScale(vlo - pp, vhi + pp) : niceScale(metric === 'temp' ? vlo - pad : 0, metric === 'temp' ? vhi + pad : Math.max(vhi, .01));
  const Y = v => Tp + (1 - (v - s.a) / (s.b - s.a)) * (pb - Tp);
  let svg = `<text x="4" y="12" font-size="${fs}" fill="currentColor" opacity=".55">${esc(d.sum ? tl('Total ({u})', { u }) : u)}</text>`;
  s.ticks.forEach(v => { const y = Y(v).toFixed(1); svg += `<line x1="${L}" x2="${Wd - Rm}" y1="${y}" y2="${y}" stroke="currentColor" stroke-opacity=".1"/><text x="${L - 8}" y="${+y + 4}" text-anchor="end" font-size="${fs}" fill="currentColor" opacity=".55">${v.toFixed(s.dp)}</text>`; });
  const hs = Wd < 520 ? 6 : 3;
  for (let h = 0; h <= 24; h += hs) svg += `<text x="${X(h * 60).toFixed(1)}" y="${Hh - 8}" text-anchor="${h === 0 ? 'start' : h === 24 ? 'end' : 'middle'}" font-size="${fs}" fill="currentColor" opacity=".55">${esc(hTm(h * 60))}</text>`
    + (h > 0 && h < 24 ? `<line x1="${X(h * 60).toFixed(1)}" x2="${X(h * 60).toFixed(1)}" y1="${Tp}" y2="${pb}" stroke="currentColor" stroke-opacity=".06"/>` : '');
  const path = P => P.map((p, i) => (i ? 'L' : 'M') + X(p.m).toFixed(1) + ' ' + Y(p.v).toFixed(1)).join('');
  if (B.length) svg += `<path d="${path(B)}" fill="none" stroke="currentColor" stroke-opacity=".75" stroke-width="2" stroke-dasharray="6 4" stroke-linejoin="round"/>`;
  if (A.length) svg += `<path d="${path(A)}" fill="none" stroke="${col}" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"/>`;
  if (metric === 'temp') {   // the day's high and low marked, and the comparison day's too (hollow dots, labels in its dashed-line grey; owner 2026-12-06)
    const mk = P => P.length ? [P.reduce((m, p) => p.v > m.v ? p : m), P.reduce((m, p) => p.v < m.v ? p : m)] : null, ma = mk(A), mb = mk(B);
    const dot = (p, cmp) => `<circle cx="${X(p.m).toFixed(1)}" cy="${Y(p.v).toFixed(1)}" r="4" ${cmp ? 'fill="var(--pbg)" stroke="currentColor" stroke-opacity=".8"' : `fill="${col}" stroke="currentColor"`} stroke-width="1.4"/>`;
    const txt = (p, y, cmp) => `<text x="${Math.min(Wd - Rm - 20, Math.max(L + 20, X(p.m))).toFixed(1)}" y="${Math.min(pb - 4, Math.max(Tp + 10, y)).toFixed(1)}" text-anchor="middle" font-size="${fs}" font-weight="${cmp ? 600 : 700}" fill="currentColor"${cmp ? ' opacity=".8"' : ''}>${p.v.toFixed(dp)}°</text>`;
    // Highs above their dots, lows below (the scale has room for them). When the two days' highs (or lows) are close, both labels are
    // stacked on the outside of the pair, the more extreme value outermost, so neither sits on the lines (owner's screenshot 2026-12-06).
    const pair = (a, b, up) => {
      if (b && Wd < 520) return (a ? dot(a[0]) + txt(a[0], Y(a[0].v) + (up ? -10 : 19)) : '') + dot(b[0], 1);   // phones: the short chart has no room for four labels; last year's high/low is in the summary below
      if (!a || !b) return (a ? dot(a[0]) + txt(a[0], Y(a[0].v) + (up ? -10 : 19)) : '') + (b ? dot(b[0], 1) + txt(b[0], Y(b[0].v) + (up ? -10 : 19), 1) : '');
      const pa = a[0], pb2 = b[0], near = Math.abs(X(pa.m) - X(pb2.m)) < 44 && Math.abs(Y(pa.v) - Y(pb2.v)) < 18;
      if (!near) return dot(pa) + txt(pa, Y(pa.v) + (up ? -10 : 19)) + dot(pb2, 1) + txt(pb2, Y(pb2.v) + (up ? -10 : 19), 1);
      const [o, n] = (up ? pa.v >= pb2.v : pa.v <= pb2.v) ? [[pa, 0], [pb2, 1]] : [[pb2, 1], [pa, 0]], edge = up ? Math.min(Y(pa.v), Y(pb2.v)) : Math.max(Y(pa.v), Y(pb2.v));
      return dot(pa) + dot(pb2, 1) + txt(n[0], edge + (up ? -10 : 19), n[1]) + txt(o[0], edge + (up ? -25 : 34), o[1]);
    };
    svg += pair(ma && [ma[0]], mb && [mb[0]], true) + pair(ma && [ma[1]], mb && [mb[1]], false);
  }
  svg += `<line id="hdx" y1="${Tp}" y2="${pb}" stroke="currentColor" stroke-opacity=".9" stroke-width="1.5" style="display:none"/><circle id="hdxa" r="4.5" fill="${col}" stroke="currentColor" stroke-width="1.5" style="display:none"/><circle id="hdxb" r="4" fill="none" stroke="currentColor" stroke-width="1.5" style="display:none"/>`;
  el.innerHTML = head + `<svg viewBox="0 0 ${Wd} ${Hh}" width="100%" class="hsvg" id="hdsvg" tabindex="0" style="touch-action:pan-y" role="img" aria-label="${esc(tl('{n} on {d}', { n:tl(d.n), d:full(sl.d) }) + '. ' + tl('Use the arrow keys to read the day, Page Up and Page Down for the day before or after. Enter or Escape goes back.'))}">${svg}</svg>`;
  wire();
  // Key
  const sw = st => `<svg width="22" height="10" aria-hidden="true">${st}</svg>`;
  $('hleg').innerHTML = `<span>${sw(`<line x1="1" y1="5" x2="21" y2="5" stroke="${col}" stroke-width="2.6"/>`)}${esc(full(sl.d))}${d.sum ? ' · ' + esc(tl('running total through the day')) : ''}</span>`
    + (B.length ? `<span>${sw('<line x1="1" y1="5" x2="21" y2="5" stroke="currentColor" stroke-width="2" stroke-dasharray="5 3"/>')}${esc(full(sl.bd))}</span>` : '')
    + (H.prev && sl.bd && !B.length ? `<span>${esc(tl('No readings for {d}', { d:full(sl.bd) }))}</span>` : '')
    + (!atHome() ? `<span>${esc(tl('Hourly model values'))}</span>` : '');
  // Crosshair + readout
  const sv = el.querySelector('svg.hsvg'), hx = sv.querySelector('#hdx'), ca = sv.querySelector('#hdxa'), cb = sv.querySelector('#hdxb');
  const near = (P, m) => { let b = null; for (const p of P) if (!b || Math.abs(p.m - m) < Math.abs(b.m - m)) b = p; return b && Math.abs(b.m - m) <= 70 ? b : null; };
  const steps = [...new Set([...A, ...B].map(p => p.m))].sort((x, y) => x - y);
  let cm = -1;
  const pick = m => {
    cm = m; H.dcm = m; const pa = near(A, m), pbb = near(B, m), x = X(m).toFixed(1);
    hx.setAttribute('x1', x); hx.setAttribute('x2', x); hx.style.display = '';
    [[ca, pa], [cb, pbb]].forEach(([c, p]) => { if (!p) { c.style.display = 'none'; return; } c.setAttribute('cx', X(p.m)); c.setAttribute('cy', Y(p.v)); c.style.display = ''; });
    rd.classList.add('hot');
    rd.textContent = `${hTm(m)} · ${pa ? fmtV(pa.v, dp, u) : '--'}` + (H.prev && sl.bd ? ` · ${hDate(sl.bd, { day:'numeric', month:'short', year:'numeric' })}: ${pbb ? fmtV(pbb.v, dp, u) : '--'}` : '');
  };
  const idle = () => { cm = -1; H.dcm = -1; hx.style.display = ca.style.display = cb.style.display = 'none'; rd.classList.remove('hot'); rd.textContent = tl('Hover to read the day, click again to go back'); };
  const at = e => { const bb = sv.getBoundingClientRect(), m = ((e.clientX - bb.left) / bb.width * Wd - L) / (Wd - L - Rm) * 1440; return steps.reduce((b, x) => Math.abs(x - m) < Math.abs(b - m) ? x : b, steps[0]); };
  let dn = null;
  sv.onpointermove = e => { if (e.pointerType !== 'touch' || e.buttons) pick(at(e)); };
  sv.onpointerdown = e => { dn = [e.clientX, e.clientY, e.pointerType]; };
  sv.onpointerleave = e => { if (e.pointerType === 'mouse') idle(); };
  sv.onclick = e => { if (dn && Math.hypot(e.clientX - dn[0], e.clientY - dn[1]) <= 8) hDayClose({ pointerType:dn[2] }); };   // a second click goes back (a drag only reads)
  sv.onkeydown = e => {
    const k = e.key, i = cm < 0 ? -1 : steps.indexOf(cm);
    if (k === 'ArrowLeft') pick(steps[Math.max(0, i < 0 ? steps.length - 1 : i - 1)]); else if (k === 'ArrowRight') pick(steps[Math.min(steps.length - 1, i + 1)]);
    else if (k === 'Home') pick(steps[0]); else if (k === 'End') pick(steps[steps.length - 1]); else if (k === 'Escape' || k === 'Enter' || k === 'Backspace') hDayClose(); else if (k === 'PageUp' || k === 'PageDown') { e.preventDefault(); hDayStep(k === 'PageUp' ? -1 : 1); return; } else return;
    e.preventDefault();
  };
  idle();
  if (H.dm != null && steps.length) { const want = H.dm; H.dm = null; pick(steps.reduce((b, x) => Math.abs(x - want) < Math.abs(b - want) ? x : b, steps[0])); }   // after ‹ ›: same time of day
}
const fmtV = (v, dp, u) => v == null || !isFinite(v) ? '--' : u === 'h' ? sunHM(v) : `${v.toFixed(dp)}${u ? (u[0] === '°' ? '' : ' ') + u : ''}`;
function hstats(rows) {
  const g = k => rows.map(r => r[k]).filter(v => v != null && v !== '').map(Number), sum = a => a.reduce((x, y) => x + y, 0), mxm = a => a.length ? Math.max(...a) : null, mnm = a => a.length ? Math.min(...a) : null;
  const t = g('AvgTemp'), pa = g('AvgPress'); return { pavg:pa.length ? sum(pa) / pa.length : null, avg:t.length ? sum(t) / t.length : null, max:mxm(g('MaxTemp')), min:mnm(g('MinTemp')), rain:sum(g('TotRainFall')), sun:sum(g('HoursSun')), gust:mxm(g('HighWindGust')) };
}
/* E: the summary as one compact list in plain words ("1.9° warmer", "27% drier"), coloured warm / cold / wet / dry, saying what it is
   compared with; percentage changes only where they mean something (rain, sunshine), the gust as a difference in its own unit. */
function histSummary() {
  const one = H.day != null && H.slots && H.slots[H.day], SL = one ? [one] : H.slots || [], a = hstats(SL.map(x => x.a).filter(Boolean)), b = H.prev ? hstats(SL.map(x => x.b).filter(Boolean)) : null, k = U.t === 'C' ? 5 / 9 : 1, c = (fn, x) => x == null ? null : fn(x);
  const same = `<span class="hsd m">${tl('About the same')}</span>`;
  const dT = (x, y, up, dn) => { if (!b || x == null || y == null) return ''; const v = (x - y) * k; if (Math.abs(v) < .05) return same;
    return `<span class="hsd ${v > 0 ? 'hwarm' : 'hcold'}">${tl(v > 0 ? up : dn, { v:Math.abs(v).toFixed(1) + '°' })}</span>`; };
  const dP = (x, y, up, dn, cu, cd) => { if (!b || x == null || y == null) return ''; if (!(y > 0)) return x > 0 ? `<span class="hsd ${cu}">${tl(up, { v:'' }).trim()}</span>` : same;
    const p = (x - y) / y * 100; if (Math.abs(p) < 1) return same; return `<span class="hsd ${p > 0 ? cu : cd}">${tl(p > 0 ? up : dn, { v:Math.abs(p).toFixed(0) + '%' })}</span>`; };
  const dW = (x, y) => { if (!b || x == null || y == null) return ''; const v = W(x) - W(y); if (Math.abs(v) < .5) return same;
    return `<span class="hsd m">${tl(v > 0 ? '{v} stronger' : '{v} weaker', { v:Math.abs(v).toFixed(0) + ' ' + U.w })}</span>`; };
  const dPr = (x, y) => { if (!b || x == null || y == null) return ''; const v = P(x) - P(y), q = U.p === 'hPa' ? 1 : 2; if (Math.abs(v) < (U.p === 'hPa' ? .5 : .015)) return same;
    return `<span class="hsd m">${tl(v > 0 ? '{v} higher' : '{v} lower', { v:Math.abs(v).toFixed(q) + ' ' + U.p })}</span>`; };
  const item = (l, v, u, dp, dd) => `<div class="hsi"><span class="m">${tl(l)}</span><span class="hsv"><b>${v == null || !isFinite(v) ? '--' : v.toFixed(dp)}</b> <span class="m">${u}</span></span>${dd || '<span></span>'}</div>`;
  const n = span(H.ranges.f, H.ranges.t);
  const fd = x => hDate(x, { weekday:'short', day:'numeric', month:'short', year:'numeric' });
  const vs = !b ? '' : `<div class="hsvs m text-xs">${one ? tl('{a} compared with {b}', { a:fd(one.d), b:fd(one.bd) }) : tl(H.cmp === 'year' ? 'Compared with the same days last year' : 'Compared with the previous {n} days', { n })}</div>`;
  const el = $('hsum'); el.className = 'hsl';
  el.innerHTML = vs + `<div class="hsg">` + [
    item('Average temperature', c(T, a.avg), '°' + U.t, 1, dT(a.avg, b && b.avg, '{v} warmer', '{v} colder')),
    item('Highest', c(T, a.max), '°' + U.t, 1, dT(a.max, b && b.max, '{v} higher', '{v} lower')),
    item('Lowest', c(T, a.min), '°' + U.t, 1, dT(a.min, b && b.min, '{v} higher', '{v} lower')),
    item('Rain total', R(a.rain), rainU(), U.t === 'C' ? 0 : 1, dP(a.rain, b && b.rain, '{v} wetter', '{v} drier', 'hwet', 'hdry')),
    ...(H.cur.rows.some(r => r.HoursSun != null) ? [item('Sunshine', a.sun, 'h', 0, dP(a.sun, b && b.sun, '{v} more sun', '{v} less sun', 'hsunny', 'hdull'))] : []),
    item('Peak gust', c(W, a.gust), U.w, 0, dW(a.gust, b && b.gust)),
    // average pressure (mean of each day's midpoint): higher on average = more settled weather; a neutral colour, neither is good or bad
    ...(H.cur.rows.some(r => r.AvgPress != null) ? [item('Average pressure', c(P, a.pavg), U.p, U.p === 'hPa' ? 1 : 2, dPr(a.pavg, b && b.pavg))] : [])
  ].join('') + `</div>`;
}
function drawPeriod() {
  if (!H.cur) return;
  const runOk = H.cur.rows.some(r => r.WindRun != null), sunOk = H.cur.rows.some(r => r.HoursSun != null), prOk = H.cur.rows.some(r => r.MaxPress != null);   // model data has no sunshine or daily pressure (wx.php)
  const tabs = Object.fromEntries(Object.entries(HM).filter(([k]) => (k !== 'run' || runOk) && (k !== 'sun' || sunOk) && (k !== 'press' || prOk)));
  if (!tabs[H.metric]) H.metric = 'temp';
  if (!tabs[H.metric]) H.metric = 'temp';                      // wind run is only offered when stats.php returns it
  mkTabs('tabsH', tabs, H.metric, k => { H.metric = k; if (H.day == null) HSEL.i = -1; drawPeriod(); });   // the day view stays open on another tab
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

