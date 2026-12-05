/* =============================================================================
   modern-assets/js/widgets/rain-sunshine.js
   LOAD ORDER: 7 of 21   (after widgets/hero-now.js)
   PURPOSE: "Rain & sunshine" card: renderRainSunshine() paints it from one reading (plus history totals).
   STAGE B (new file): body of renderRainSunshine() is the "// Rain & sunshine" block of the old render(), verbatim.
   Added: the function header and one destructuring line.
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: R, U, f, num, set, str, tl, $
      widgets/history-24h.js: S
   DECLARES (2): renderRainSunshine, sunHM
   DOM IDs TOUCHED: rmonth, rpeak, rpeakt, rrate, rtoday, ryear, sundiff, sunh
   ============================================================================= */
// "Rain & sunshine" card. Called by render(). c.r = reading in inches. Reads history totals from S (widgets/history-24h.js).
function renderRainSunshine(d, c) {
  const { r } = c;
  // Rain & sunshine
  document.querySelectorAll('.runit').forEach(e => e.textContent = U.t==='C'?'mm':'in');
  const rd = U.t==='C'?1:2;
  set('rtoday', f(R(r('rain')), rd)); set('rrate', f(R(r('rate')), rd)); set('rpeak', f(R(r('ratePeak')), rd)); set('rpeakt', str(d,'ratePeakT') ? '(' + str(d,'ratePeakT') + ')' : '');
  set('rmonth', f(R(S ? S.totals.rainMonth : r('rainMonth')), 1)); set('ryear', f(R(S ? S.totals.rainYear : r('rainYear')), 1));
  // Sunshine as hours and minutes, not decimal hours (owner's request 2026-12-05), and today vs YESTERDAY AT THIS TIME (stats.php
  // sunYdayNow, the running total 24 h ago): comparing a morning with yesterday's whole day would say "less" every morning.
  // Within 5 min counts as the same. Tooltip gives both of yesterday's figures. Colours = the history summary's sunny / dull (AA both themes).
  const sh = S ? S.totals.sunToday : num(d,'sunHours'); set('sunh', sh == null || isNaN(sh) ? '--' : sunHM(sh));
  const yn = S && S.totals.sunYdayNow, el = $('sundiff');
  if (yn == null || sh == null || isNaN(sh)) { el.textContent = ''; el.className = 'tip text-xs'; return; }
  const df = Math.round((sh - yn) * 60);
  set('sundiff', Math.abs(df) <= 5 ? tl('About the same as yesterday at this time') : tl(df > 0 ? '▲ {d} more than yesterday at this time' : '▼ {d} less than yesterday at this time', { d:sunHM(Math.abs(df) / 60) }));
  el.className = 'tip text-xs ' + (Math.abs(df) <= 5 ? 'm' : df > 0 ? 'hsunny' : 'hdull');
  el.dataset.tip = tl('Yesterday by this time: {a}', { a:sunHM(yn) }) + (S.totals.sunYday != null ? '\n' + tl('Yesterday, whole day: {a}', { a:sunHM(S.totals.sunYday) }) : '');
}
// 3.25 -> "3 h 15 min", 48 -> "48 h", 0.4 -> "24 min", 0 -> "0 min". Also used by the records card and the History chart (no decimal hours anywhere).
function sunHM(h) { const m = Math.round(h * 60); return m < 60 ? tl('{n} min', { n:m }) : m % 60 ? tl('{h} h {m} min', { h:Math.floor(m / 60), m:m % 60 }) : tl('{n} h', { n:m / 60 }); }
