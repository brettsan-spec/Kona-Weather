/* =============================================================================
   modern-assets/js/widgets/rain-sunshine.js
   LOAD ORDER: 7 of 21   (after widgets/hero-now.js)
   PURPOSE: the Rain card (called "Rain & snow" while there is snow, snow.js rainView): renderRainSunshine() paints it from one reading (plus
            history totals), and the "Sunshine today" line, which stands in the Sun & UV card since 2026-12-20.
   STAGE B (new file): body of renderRainSunshine() is the "// Rain & sunshine" block of the old render(), verbatim.
   Added: the function header and one destructuring line.
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: R, U, f, lc, locToday, num, set, str, tl, $, LANG (i18n-early.js)
      widgets/history-24h.js: S
   DECLARES (4): renderRainSunshine, R7K, rain7, sunHM
   DOM IDs TOUCHED: r7, r7b, r7t, rmonth, rpeak, rpeakt, rrate, rtoday, ryear, sundiff, sunh
   ============================================================================= */
// Rain card + the sunshine line of the Sun & UV card. Called by render(). c.r = reading in inches. Reads history totals from S (widgets/history-24h.js).
function renderRainSunshine(d, c) {
  const { r } = c;
  // Rain & sunshine
  document.querySelectorAll('.runit').forEach(e => e.textContent = U.t==='C'?'mm':'in');
  const rd = U.t==='C'?1:2;
  set('rtoday', f(R(r('rain')), rd)); set('rrate', f(R(r('rate')), rd)); set('rpeak', f(R(r('ratePeak')), rd)); set('rpeakt', str(d,'ratePeakT') ? '(' + str(d,'ratePeakT') + ')' : '');
  rain7(r('rain'), rd);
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
/* Last 7 days of rain (owner's choice 2026-12-12, fills the card's spare height): one bar a day from the daily history (S.days30, Dayfile or
   wx.php for places; today = the live total), heights against the week's wettest day, weekday names (today bold; one letter when the short
   name doesn't fit), the week's total in the header; dry days get a faint stub. Rebuilt only when the numbers, units, language or width change; hidden without the daily history. */
let R7K = '';
function rain7(todayIn, rd) {
  rain7.a = [todayIn, rd];   // kept for the resize redraw
  const box = $('r7'), D = S && S.days30, td = locToday();
  if (!D || D.length < 2) { box.hidden = true; R7K = ''; return; }
  let days = D.filter(x => x.LogDate < td).map(x => ({ d:x.LogDate, v:+x.TotRainFall || 0 }));
  days.push({ d:td, v:Number.isFinite(todayIn) ? todayIn : +(D.find(x => x.LogDate === td) || {}).TotRainFall || 0 }); days = days.slice(-7);
  const u = U.t === 'C' ? 'mm' : 'in', k = JSON.stringify(days) + u + LANG + Math.round(box.clientWidth / 10); box.hidden = false;
  set('r7t', f(R(days.reduce((a, x) => a + x.v, 0)), rd));
  if (k === R7K) return; R7K = k;
  const mx = Math.max(.04, ...days.map(x => x.v)), wd = (d, n) => new Date(d + 'T12:00Z').toLocaleDateString(lc('en-GB'), { weekday:n ? 'narrow' : 'short', timeZone:'UTC' });
  const lab = x => `${new Date(x.d + 'T12:00Z').toLocaleDateString(lc('en-GB'), { weekday:'long', day:'numeric', month:'short', timeZone:'UTC' })}: ${f(R(x.v), rd)} ${u}`;
  const draw = n => $('r7b').innerHTML = days.map(x => `<div title="${lab(x)}" style="--v:${(x.v / mx).toFixed(3)}"><i${x.v ? '' : ' class="z"'}></i><span class="${x.d === td ? 'r7d' : 'm'}">${wd(x.d, n)}</span></div>`).join('');
  draw(false); if ([...$('r7b').querySelectorAll('span')].some(e => e.scrollWidth > e.clientWidth + 1)) draw(true);   // "Mon" doesn't fit (large text, narrow card): "M"
  $('r7b').setAttribute('aria-label', tl('Rain on each of the last 7 days') + ': ' + days.map(lab).join(', '));
}
addEventListener('resize', () => { clearTimeout(rain7.t); rain7.t = setTimeout(() => rain7.a && rain7(...rain7.a), 150); });   // the weekday names may need one letter
// 3.25 -> "3 h 15 min", 48 -> "48 h", 0.4 -> "24 min", 0 -> "0 min". Also used by the records card and the History chart (no decimal hours anywhere).
function sunHM(h) { const m = Math.round(h * 60); return m < 60 ? tl('{n} min', { n:m }) : m % 60 ? tl('{h} h {m} min', { h:Math.floor(m / 60), m:m % 60 }) : tl('{n} h', { n:m / 60 }); }
