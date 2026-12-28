/* =============================================================================
   modern-assets/js/widgets/barometer.js
   LOAD ORDER: 15 of 21   (after widgets/hero-sky-canvas.js)
   PURPOSE: Barometer widget: 12-hour pressure graph, and renderBarometer() which paints the numbers and trend arrow from one
            reading.
   STAGE A: original code moved verbatim. STAGE B: added at the end - renderBarometer() whose body is the "// Pressure"
   block of the old render(), verbatim, plus a destructuring line.
   DECLARES (8): PWIN, pbuf, seedPress, pressPush, drawPress, press3h, renderBarometer, renderPressYear
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      widgets/history-24h.js: S
      widgets/history-period.js: hDate (dates under the 12-month bar)
      core.js: $, P, U, f, locHM, num, set, tzOff, tl, tlc, atHome, locToday
   DOM IDs TOUCHED: p3h, pgraph, ph, pl, press, ptbadge, ptrend, ptxt, punit, pyr, pyrst, pyrbox, pyrday, pyrnow, pyrnt, pyrnw, pyrnv, pylw, pyhw, pylo, pylod, pyhi, pyhid
   ============================================================================= */
/* ================= BAROMETER: 12-hour graph =================
   History comes from stats.php (Monthly table, 10-min buckets). Live readings only nudge the newest point and add a
   new one every 10 minutes, so the line no longer twitches every refresh. */
const PWIN = 12 * 36e5; let pbuf = [];
function seedPress() {
  if (!S) return; const cut = Date.now() - PWIN;
  const pts = S.day24.filter(r => r.t >= cut && r.Pressure != null).map(r => ({ t:r.t, v:+r.Pressure }));
  if (pts.length > 2) pbuf = pts;
}
function pressPush(v) {
  if (v == null) return; const now = Date.now(), last = pbuf[pbuf.length - 1];
  if (last && now - last.t < 6e5) last.v = v; else pbuf.push({ t:now, v });
  const cut = now - PWIN; while (pbuf.length && pbuf[0].t < cut) pbuf.shift();
}
/* Drawn at the box's real pixel size (owner's choice 2026-12-12: the graph now fills the card's spare height, CSS #pgraph flex:1), so text
   stays 10 px whatever the shape; redrawn on resize. A dotted line marks 3 hours ago, the start of the change shown in the header. */
function drawPress() {
  const el = $('pgraph'); if (!el || pbuf.length < 2) return;
  // Real box height (floor 40): a fixed 84 px minimum was scaled down whole into the 3rem box the 12-month bar allows, so the graph
  // came out narrow and centred (owner's report 2026-12-28).
  const w = Math.round(el.clientWidth) || 240, h = Math.max(40, Math.round(el.clientHeight) || 84);
  const now = Date.now(), t0 = now - PWIN, l = 4, r = 8, tp = 8, bt = 16, dp = U.p === 'hPa' ? 1 : 2;
  const vs = pbuf.map(p => P(p.v)), lo0 = Math.min(...vs), hi0 = Math.max(...vs), mid = (lo0 + hi0) / 2, sp = Math.max(hi0 - lo0, U.p === 'hPa' ? 2 : .06);
  const lo = mid - sp * .6, hi = mid + sp * .6, X = t => l + (t - t0) / PWIN * (w - l - r), Y = v => tp + (1 - (v - lo) / (hi - lo)) * (h - tp - bt);
  let s = '<defs><linearGradient id="pgf" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#38bdf8" stop-opacity=".25"/><stop offset="1" stop-color="#38bdf8" stop-opacity="0"/></linearGradient></defs>';
  s += `<line x1="${l}" x2="${w - r}" y1="${h - bt}" y2="${h - bt}" stroke="currentColor" stroke-opacity=".12"/>`;
  const step = 3 * 36e5, off = tzOff(now);   // ticks on the place's 00/03/06… hours
  for (let ms = Math.ceil((t0 + off) / step) * step - off; ms <= now; ms += step) {
    const x = X(ms).toFixed(1), an = x < 15 ? 'start' : x > w - 15 ? 'end' : 'middle';   // a time near either edge is aligned inwards (centred, "21:00" / "09:00" were cut off)
    s += `<line x1="${x}" x2="${x}" y1="${tp}" y2="${h - bt}" stroke="currentColor" stroke-opacity=".07"/><text x="${x}" y="${h - 4}" text-anchor="${an}" font-size="10" fill="currentColor" opacity=".4">${locHM(ms)}</text>`;
  }
  if (press3h() != null) { const x = X(now - 3 * 36e5).toFixed(1); s += `<line x1="${x}" x2="${x}" y1="${tp}" y2="${h - bt}" stroke="currentColor" stroke-opacity=".3" stroke-dasharray="2 2"/>`; }
  const path = pbuf.map((p, i) => (i ? 'L' : 'M') + X(p.t).toFixed(1) + ' ' + Y(P(p.v)).toFixed(1)).join('');
  const a = pbuf[0], z = pbuf[pbuf.length - 1], ex = X(z.t).toFixed(1), ey = Y(P(z.v)).toFixed(1);
  s += `<path d="${path}L${ex} ${h - bt}L${X(a.t).toFixed(1)} ${h - bt}Z" fill="url(#pgf)"/><path d="${path}" fill="none" stroke="#38bdf8" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/>`;
  s += `<circle class="pdot" cx="${ex}" cy="${ey}" r="2.5" fill="#38bdf8"/><circle cx="${ex}" cy="${ey}" r="2.5" fill="#38bdf8"/>`;
  el.innerHTML = `<svg viewBox="0 0 ${w} ${h}" role="img" aria-label="${tl('Pressure over the last 12 hours')}">${s}</svg>`;
  set('pl', lo0.toFixed(dp)); set('ph', hi0.toFixed(dp));
}
addEventListener('resize', () => { clearTimeout(drawPress.t); drawPress.t = setTimeout(drawPress, 150); });
/* Change over the last 3 hours in inHg (the forecaster's pressure tendency), from the reading nearest 3 h ago (within 40 min: places have
   hourly rows), or null without one. */
function press3h() {
  if (pbuf.length < 2) return null; const z = pbuf[pbuf.length - 1], t3 = z.t - 3 * 36e5;
  const b = pbuf.reduce((q, p) => Math.abs(p.t - t3) < Math.abs(q.t - t3) ? p : q);
  return Math.abs(b.t - t3) <= 24e5 ? z.v - b.v : null;
}
// Barometer numbers and trend arrow. Called by render(). c.p = reading in inHg.
function renderBarometer(d, c) {
  const { p } = c;
  // Pressure
  const pr = p('press'); set('press', f(P(pr), U.p==='hPa'?1:2)); set('punit', U.p);
  if (pbuf.length < 2) { set('pl', f(P(p('pressLo')), U.p==='hPa'?0:2)); set('ph', f(P(p('pressHi')), U.p==='hPa'?0:2)); }
  pressPush(pr);
  // Trend word and arrow from the 3-hour change when the history has a reading 3 h ago (owner's choice 2026-12-12: the header shows that
  // change, so word, arrow and number must agree), else from CumulusMX's own trend (per hour). Steady = under 0.005 inHg an hour (~0.5 hPa in 3 h).
  const d3 = press3h(), pt = d3 != null ? d3 / 3 : num(d,'pressTrend') ?? 0, dp = U.p === 'hPa' ? 1 : 2;
  $('ptrend').setAttribute('data-lucide', pt>0.005?'arrow-up-right':pt<-0.005?'arrow-down-right':'arrow-right');
  set('ptxt', tl(pt>0.005?'Rising':pt<-0.005?'Falling':'Steady'));
  // Badge colour (2026-12-14 redesign): rising = accent, steady/falling = neutral, falling fast = warning yellow: ≥ 3.6 hPa (0.106 inHg) in 3 h,
  // the marine "falling quickly" threshold; only judged from a real 3-hour change, never from CumulusMX's hourly trend.
  $('ptbadge').dataset.tr = d3 != null && d3 <= -0.106 ? 'fast' : pt>0.005 ? 'rising' : pt<-0.005 ? 'falling' : 'steady';
  const a3 = d3 == null ? '' : Math.abs(P(d3)).toFixed(dp); set('p3h', d3 == null ? '' : tl('{v} in 3 h', { v:(+a3 ? d3 < 0 ? '−' : '+' : '') + a3 }));   // no sign on 0.0
  renderPressYear(pr, p('pressHi'), p('pressLo'));
}
/* Past 12 months (owner's request 2026-12-25, UI/UX choice: one bar answers "is this high or low?" without reading a chart): the track runs
   from the lowest to the highest pressure of the past 12 months, the blue part is today's low → high, the needle labelled "Now {v}" is now (a ball hid the exact place, owner 2026-12-25). stats.php live.press =
   the range BEFORE today; today's live high / low (CumulusMX pressH / pressL) are merged in here, so a new 12-month high or low shows at
   once (status badge, "Today" under that end) and the dot never runs off the bar. Rolling 12 months, not the calendar year, so it means
   something on 2 January too. Home station only: S.press is null for places (Open-Meteo's daily data has no pressure) and with < 30 days. */
function renderPressYear(now, th, tlo) {
  const el = $('pyr'), pr = typeof S !== 'undefined' && S ? S.press : null; if (!el) return;
  if (!atHome() || !pr || !pr.hi || !pr.lo || now == null) { el.hidden = true; return; }
  const td = locToday(), tH = Math.max(th ?? now, now), tL = Math.min(tlo ?? now, now), dp = U.p === 'hPa' ? 1 : 2;
  let hi = pr.hi, lo = pr.lo, st = '';
  if (tH > hi.v) { hi = { v:tH, d:td }; st = 'New high today'; }
  if (tL < lo.v) { lo = { v:tL, d:td }; st = 'New low today'; }
  const sp = Math.max(hi.v - lo.v, .01), q = v => Math.min(1, Math.max(0, (v - lo.v) / sp)), pos = q(now), rec = !!st;
  // short words: the strip's heading already says "Past 12 months" (long languages wrapped and made the row 18 px taller)
  if (!rec) st = pos >= .85 ? 'Near the high' : pos <= .15 ? 'Near the low' : '';
  el.hidden = false;
  $('pyrday').style.left = (q(tL) * 100).toFixed(2) + '%'; $('pyrday').style.width = ((q(tH) - q(tL)) * 100).toFixed(2) + '%'; $('pyrnow').style.left = (pos * 100).toFixed(2) + '%';
  const nt = $('pyrnt'); nt.style.left = (pos * 100).toFixed(2) + '%'; nt.style.transform = 'translateX(' + (-pos * 100).toFixed(2) + '%)';   // label over the needle: left-aligned at the low end, centred mid-way, right-aligned at the high end, so it always fits
  $('pyrnw').textContent = tlc('pyr', 'Now'); set('pyrnv', f(P(now), dp));
  const dt = x => x === td ? tl('Today') : hDate(x, Object.assign({ day:'numeric', month:'short' }, x.slice(0, 4) === td.slice(0, 4) ? {} : { year:'numeric' }));
  set('pylo', f(P(lo.v), dp)); set('pyhi', f(P(hi.v), dp)); $('pylod').textContent = dt(lo.d); $('pylw').textContent = tlc('pyr', 'Low'); $('pyhw').textContent = tlc('pyr', 'High'); $('pyhid').textContent = dt(hi.d);   // short words: ~120 px a side at 1280 ("Lowest" wrapped)
  const s = $('pyrst'); set('pyrst', st ? tl(st) : ''); s.classList.toggle('m', !rec); s.toggleAttribute('data-rec', rec);   // muted words, or a badge for a new 12-month high / low
  const u = ' ' + U.p, b = $('pyrbox');
  b.setAttribute('aria-label', tl('Past 12 months: lowest {lo} on {ld}, highest {hi} on {hd}. Now {v}.', { lo:f(P(lo.v), dp) + u, ld:dt(lo.d), hi:f(P(hi.v), dp) + u, hd:dt(hi.d), v:f(P(now), dp) + u }));
  b.dataset.tip = tl('The bar runs from the lowest to the highest pressure of the past 12 months. The line marked Now is the current reading, the blue part today’s range. Low pressure often brings unsettled weather, high pressure settled weather.');
}
