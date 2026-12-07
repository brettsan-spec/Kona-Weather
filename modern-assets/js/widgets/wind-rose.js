/* =============================================================================
   modern-assets/js/widgets/wind-rose.js
   LOAD ORDER: 16 of 21   (after widgets/barometer.js)
   PURPOSE: Wind rose widget: rose drawing, period tabs, and the "Selected period" range selection.
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (15): DIRN, BINC, ROSE_T, ROSE, ROSE_REFRESH, roseToday, roseSetToday, roseTodayLoad, drawRose, mockRose, roseReq, loadRose, roseRange, rosePk, roseBar
   NEEDS AT LOAD TIME (must already be loaded):
      shared/range-picker.js: rangePicker
   USES AT RUN TIME (from other files):
      site-early.js: cardOn
      config.js: CFG, K
      core.js: $, U, W, addD, fetchJ, mkTabs, locToday, atHome, placeKey, statsUrl, tl
      app.js: poll (poll.live = a real reading has arrived)
   DOM IDs TOUCHED: rleg, rose
   ============================================================================= */
/* ================= WIND ROSE ================= */
const DIRN = ['N','NNE','NE','ENE','E','ESE','SE','SSE','S','SSW','SW','WSW','W','WNW','NW','NNW'];
const BINC = ['#38bdf8', '#34d399', '#fbbf24', '#fb923c', '#f43f5e'];
const ROSE_T = { today:{ n:'Today' }, '7d':{ n:'7 days' }, '30d':{ n:'30 days' }, '60d':{ n:'60 days' }, '90d':{ n:'90 days' }, '12m':{ n:'12 months' }, period:{ n:'Selected period' } };
const ROSE = { mode:'today', data:null, today:null, note:'', stamp:0, key:'', animated:-1, todayAt:0 };
const ROSE_REFRESH = 15 * 60e3;   // the rose redraws (and plays its animation) at most once per 15 minutes
// "Today" with speed bands and calm (owner's request 2026-12-07): at home stats.php?a=rose for today (Monthly rows since midnight, 5-min cache),
// for a place wx.php's now answer carries roseBins (today's model hours). CumulusMX's WindRoseData (direction only, no calm) stays the
// fallback until that arrives or when it fails; it never replaces banded data.
function roseSetToday(D) {
  if (D.bins || !ROSE.today || !ROSE.today.bins) ROSE.today = D;
  if (ROSE.mode === 'today') { ROSE.data = ROSE.today; ROSE.stamp++; drawRose(); }
}
async function roseTodayLoad() {
  const k = placeKey(), t = locToday();
  try { const j = await fetchJ(statsUrl(`a=rose&from=${t}&to=${t}`)); if (!j.dirs) throw 0; if (k === placeKey()) roseSetToday(j); }
  catch (x) { if (k === placeKey() && !poll.live) roseSetToday(mockRose()); }   // local demo page: no stats.php, show the look with made-up bands
}
function roseToday(d) {
  const a = d[K.rose];
  if (Array.isArray(a) && (!ROSE.today || Date.now() - ROSE.todayAt >= ROSE_REFRESH)) {
    ROSE.todayAt = Date.now();
    roseSetToday(d.roseBins && d.roseBins.dirs ? d.roseBins : { bins:null, dirs:a.map(v => [+v]), calm:null, total:a.reduce((x, y) => x + (+y), 0) });
    if (atHome() && cardOn('rose')) roseTodayLoad();
  }
  drawRose();
}
function drawRose() {
  const D = ROSE.data, el = $('rose'); if (!D) return;
  const key = ROSE.stamp + '|' + U.w; if (key === ROSE.key) return;      // nothing changed: leave the chart alone
  const anim = ROSE.stamp !== ROSE.animated; ROSE.key = key; ROSE.animated = ROSE.stamp;
  const nb = D.dirs[0].length, tot = D.total || D.dirs.flat().reduce((x, y) => x + y, 0) || 1;
  const pct = D.dirs.map(b => b.map(c => c / tot * 100)), mx = Math.max(...pct.map(b => b.reduce((x, y) => x + y, 0)), .1);
  const st = [1, 2, 5, 10, 20, 25, 50].find(x => mx / x <= 4) || 50, top = Math.ceil(mx / st) * st;
  const r0 = 22, Rm = 108, rr = v => r0 + v / top * (Rm - r0), pol = (a, r) => [(150 + r * Math.sin(a)).toFixed(1), (150 - r * Math.cos(a)).toFixed(1)];
  let s = '';
  for (let v = st; v <= top; v += st) { const r = rr(v); s += `<circle cx="150" cy="150" r="${r}" fill="none" stroke="currentColor" stroke-opacity=".12"/><text x="153" y="${150-r-2}" font-size="8" fill="currentColor" opacity=".45">${v}%</text>`; }
  ['N','NE','E','SE','S','SW','W','NW'].forEach((n, i) => {
    const a = i * Math.PI / 4, [x1, y1] = pol(a, r0), [x2, y2] = pol(a, Rm), [x, y] = pol(a, Rm + 15);
    s += `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="currentColor" stroke-opacity=".1"/><text x="${x}" y="${+y + 4}" text-anchor="middle" font-size="11" font-weight="700" fill="${i ? 'currentColor' : '#f87171'}" opacity="${i ? .65 : 1}">${n}</text>`;
  });
  const hw = 9.8 * Math.PI / 180;
  pct.forEach((bins, i) => {
    const c = i * Math.PI / 8, a0 = c - hw, a1 = c + hw; let acc = 0;
    bins.forEach((v, j) => {
      if (v <= 0) return;
      const ra = rr(acc), rb = rr(acc + v); acc += v;
      const [ax, ay] = pol(a0, ra), [bx, by] = pol(a0, rb), [cx2, cy2] = pol(a1, rb), [dx, dy] = pol(a1, ra);
      s += `<path class="petal" style="animation-delay:${i * 25}ms" d="M${ax} ${ay}L${bx} ${by}A${rb} ${rb} 0 0 1 ${cx2} ${cy2}L${dx} ${dy}A${ra} ${ra} 0 0 0 ${ax} ${ay}Z" fill="${nb > 1 ? BINC[j] : '#38bdf8'}" fill-opacity=".9" stroke="rgba(0,0,0,.25)" stroke-width=".5"><title>${DIRN[i]}: ${v.toFixed(1)}%</title></path>`;
    });
  });
  s += `<circle cx="150" cy="150" r="${r0}" fill="none" stroke="currentColor" stroke-opacity=".25"/>`;
  if (D.calm != null) s += `<text x="150" y="148" text-anchor="middle" font-size="7" fill="currentColor" opacity=".6">${tl('CALM')}</text><text x="150" y="158" text-anchor="middle" font-size="9" font-weight="700" fill="currentColor">${(D.calm / tot * 100).toFixed(0)}%</text>`;
  el.innerHTML = `<svg viewBox="0 0 300 300" class="w-full max-w-sm${anim ? '' : ' noanim'}" role="img" aria-label="${tl('Wind rose')}">${s}</svg>`;
  const fx = U.w === 'm/s' ? 1 : 0;
  $('rleg').innerHTML = (nb > 1 && D.bins ? D.bins.map((b, i) => `<span><i class="inline-block w-3 h-3 rounded-sm align-middle" style="background:${BINC[i]}"></i> ${i < nb - 1 ? W(b).toFixed(fx) + '–' + W(D.bins[i + 1]).toFixed(fx) : W(b).toFixed(fx) + '+'} ${U.w}</span>`).join('') : `<span>${tl('Share of readings today, all speeds')}</span>`) + (ROSE.note ? `<span class="text-amber-400">${ROSE.note}</span>` : '');
}
function mockRose(f, t) {
  let hs = 0; for (const ch of (f || '') + (t || '')) hs = (hs * 31 + ch.charCodeAt(0)) % 997;   // demo data shifts with the dates so you can see the picker working
  const peak = f ? 10 + hs % 7 : 13, amp = f ? .6 + (hs % 9) / 10 : 1, dirs = []; let sum = 0;
  for (let i = 0; i < 16; i++) { const dd = Math.min(Math.abs(i - peak), 16 - Math.abs(i - peak)), w = Math.exp(-dd * dd / 6) + .12; const row = [.35, .3, .2, .1, .05].map(q => Math.round(q * w * 600 * amp)); sum += row.reduce((x, y) => x + y, 0); dirs.push(row); }
  return { bins:[0, 3, 8, 15, 25], dirs, calm:900, total:sum + 900 };
}
let roseReq = 0;
async function loadRose() {
  if (!cardOn('rose')) return;   // card hidden in the admin area: fetch nothing
  mkTabs('tabsR', ROSE_T, ROSE.mode, k => { ROSE.mode = k; roseBar(k === 'period'); loadRose(); });
  if (ROSE.mode === 'today') { ROSE.data = ROSE.today; ROSE.note = ''; ROSE.stamp++; drawRose(); return; }
  const t = locToday(), [f, e] = { '7d':[addD(t, -6), t], '30d':[addD(t, -29), t], '60d':[addD(t, -59), t], '90d':[addD(t, -89), t], '12m':[addD(t, -364), t], period:roseRange() }[ROSE.mode], my = ++roseReq;
  let data, note = '';
  try { const j = await fetchJ(statsUrl(`a=rose&from=${f}&to=${e}`)); if (!j.dirs) throw 0; data = j; if (j.daily) note = tl("Model estimate: each day's prevailing wind"); }
  catch (x) { if (atHome()) { data = mockRose(f, e); note = 'Demo data: stats.php not reachable'; } else { data = null; note = tl('Wind history unavailable right now'); } }
  if (my !== roseReq) return;                                   // a newer request replaced this one
  ROSE.data = data; ROSE.note = note; ROSE.stamp++; drawRose();
}

const roseRange = () => ROSE.range || (ROSE.range = [addD(locToday(), -29), locToday()]);
const rosePk = rangePicker('rpick', { get:roseRange, apply:(f, t) => { ROSE.range = [f, t]; loadRose(); }, keep:['tabsR'] });
function roseBar(openIt) { if (ROSE.mode !== 'period') rosePk.hide(); else rosePk.bar(openIt); }

