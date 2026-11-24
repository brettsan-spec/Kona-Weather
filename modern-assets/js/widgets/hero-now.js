/* =============================================================================
   modern-assets/js/widgets/hero-now.js
   LOAD ORDER: 6 of 21   (after widgets/wind.js)
   PURPOSE: "Now in Fujisato" numbers: renderHero() paints temperature, feels like, dew point, humidity, high/low, trend, summary
            and condition icon.
   STAGE B (new file): body of renderHero() is the "// Hero" block of the old render(), verbatim. Added: the function
   header and one destructuring line.
   DECLARES (1): renderHero
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $, T, U, f, num, set, str, tl, I18N
      shared/weather-icon.js: icon
   DOM IDs TOUCHED: cond, dew, feels, hi, hum, lo, summary, temp, ttrend, ttrendi, tunit
   ============================================================================= */
// "Now in Fujisato" numbers: temperature, feels like, dew point, humidity, high/low, hourly trend, summary line, condition icon.
// Called by render(). c = the unit-converting helpers built in render() (t = reading in F, deg = degree label).
function renderHero(d, c) {
  const { t, deg } = c;
  // Hero
  set('temp', f(T(t('temp')), 1)); set('tunit', deg);
  set('feels', f(T(t('feels')),1)+'°'); set('dew', f(T(t('dew')),1)+'°'); set('hum', f(num(d,'hum')));
  set('hi', f(T(t('tempHi')),1)+'°'); set('lo', f(T(t('tempLo')),1)+'°');
  const tt = num(d,'tempTrend') ?? 0, ttd = U.t === 'C' ? tt*5/9 : tt;
  set('ttrend', (ttd>0?'+':'')+ttd.toFixed(1)+'°');
  $('ttrendi').setAttribute('data-lucide', tt>0.2?'trending-up':tt<-0.2?'trending-down':'minus');
  const fc = str(d,'forecast');
  { const s1 = fc.split('.')[0]; set('summary', (I18N[s1 + '.'] ? tl(s1 + '.').replace(/[。.]$/, '') : tl(s1)) || '—'); }   // first sentence; translated when the pack knows it
  $('cond').innerHTML = `<i data-lucide="${icon(fc)}" class="w-20 h-20" stroke-width="1.2"></i>`;
}
