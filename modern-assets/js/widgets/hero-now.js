/* =============================================================================
   modern-assets/js/widgets/hero-now.js
   LOAD ORDER: 6 of 21   (after widgets/wind.js)
   PURPOSE: "Now in Fujisato" numbers: renderHero() paints temperature, feels like, dew point, humidity, high/low, trend, summary
            (no condition icon since 2026-12-02).
   STAGE B (new file): body of renderHero() is the "// Hero" block of the old render(), verbatim. Added: the function
   header and one destructuring line.
   DECLARES (3): renderHero, hourAgo, CBNOW
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $, T, U, f, num, set, tl, atHome, cbFt, cbU, cbV
      widgets/history-24h.js: S (temperature an hour ago, for the trend)
   DOM IDs TOUCHED: cbase, dew, feels, hi, hum, lo, temp, ttrend, ttrendbox, ttrendi, tunit
   ============================================================================= */
// "Now in Fujisato" numbers: temperature, feels like, dew point, humidity, high/low, hourly trend.
// Called by render(). c = the unit-converting helpers built in render() (t = reading in F, deg = degree label).
let CBNOW = null;   // latest cloud base estimate in ft (or null), shown beside the airport's cloud report (airport.js)
function renderHero(d, c) {
  const { t, deg } = c;
  // Hero
  set('temp', f(T(t('temp')), 1)); set('tunit', deg);
  set('feels', f(T(t('feels')),1)+'°'); set('dew', f(T(t('dew')),1)+'°'); set('hum', f(num(d,'hum')));
  const cb = CBNOW = cbFt(t('temp'), t('dew'));   // cloud base estimate (core.js), rounded: 10s up to 1000, then 100s (it is only an estimate); CBNOW also feeds the airport card
  set('cbase', cb == null ? '--' : (v => '~' + Math.round(v / (v < 1000 ? 10 : 100)) * (v < 1000 ? 10 : 100) + ' ' + cbU())(cbV(cb)));
  set('hi', f(T(t('tempHi')),1)+'°'); set('lo', f(T(t('tempLo')),1)+'°');
  /* Trend (owner's request 2026-12-01): the real change over the LAST HOUR = live temperature minus the logged reading closest to an hour ago
     (stats.php 5-minute log at home, hourly model rows for a place). CumulusMX's own temptrend is the 3-hour change ÷ 3, which hid a sharp
     drop in the last hour; it is only the fallback while the history hasn't loaded. */
  const pt = parseFloat(d.pwsTrend), h1 = isFinite(pt) ? pt : d.pws ? null : hourAgo(t('temp'));   // a nearby station's own last-hour change (pws.js); never station-now minus model-then
  const tt = h1 ?? num(d,'tempTrend') ?? 0, ttd = U.t === 'C' ? tt*5/9 : tt;
  set('ttrend', (ttd>0?'+':'')+ttd.toFixed(1)+'°');
  $('ttrendi').setAttribute('data-lucide', tt>0.2?'trending-up':tt<-0.2?'trending-down':'minus');
  $('ttrendbox').dataset.tip = h1 != null ? tl('Temperature change over the last hour') : tl('Average change per hour over the last 3 hours');
  // The summary line is written by precipUpdate() (hero-sky.js). The big white condition icon in the top-right corner was removed
  // (owner's choice 2026-12-02): the animated sky and the headline text already show the condition.
}
// Change in °F since about an hour ago, from the history rows (S.day24); null when there is no reading close enough to an hour ago
function hourAgo(nowF) {
  if (nowF == null || !S || !S.day24 || !S.day24.length) return null;
  const want = Date.now() - 36e5, tol = atHome() ? 10 * 6e4 : 35 * 6e4;   // 5-minute log at the station, hourly rows for a place
  let best = null; S.day24.forEach(r => { if (r.Temp != null && r.Temp !== '' && (!best || Math.abs(r.t - want) < Math.abs(best.t - want))) best = r; });
  if (!best || Math.abs(best.t - want) > tol) return null;
  return (nowF - +best.Temp) * 36e5 / (Date.now() - best.t);   // per hour, scaled in case the nearest reading is a few minutes off
}
