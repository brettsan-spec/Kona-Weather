/* =============================================================================
   modern-assets/js/widgets/rain-sunshine.js
   LOAD ORDER: 7 of 21   (after widgets/hero-now.js)
   PURPOSE: "Rain & sunshine" card: renderRainSunshine() paints it from one reading (plus history totals).
   STAGE B (new file): body of renderRainSunshine() is the "// Rain & sunshine" block of the old render(), verbatim.
   Added: the function header and one destructuring line.
   DECLARES (1): renderRainSunshine
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: R, U, f, num, set, str
      widgets/history-24h.js: S
   DOM IDs TOUCHED: rmonth, rpeak, rpeakt, rrate, rtoday, ryear, sunh
   ============================================================================= */
// "Rain & sunshine" card. Called by render(). c.r = reading in inches. Reads history totals from S (widgets/history-24h.js).
function renderRainSunshine(d, c) {
  const { r } = c;
  // Rain & sunshine
  document.querySelectorAll('.runit').forEach(e => e.textContent = U.t==='C'?'mm':'in');
  const rd = U.t==='C'?1:2;
  set('rtoday', f(R(r('rain')), rd)); set('rrate', f(R(r('rate')), rd)); set('rpeak', f(R(r('ratePeak')), rd)); set('rpeakt', str(d,'ratePeakT') ? '(' + str(d,'ratePeakT') + ')' : '');
  set('rmonth', f(R(S ? S.totals.rainMonth : r('rainMonth')), 1)); set('ryear', f(R(S ? S.totals.rainYear : r('rainYear')), 1));
  set('sunh', f(S ? S.totals.sunToday : num(d,'sunHours'), 1));
}
