/* =============================================================================
   modern-assets/js/widgets/hero-sky.js
   LOAD ORDER: 13 of 21   (after widgets/history-24h.js)
   PURPOSE: "Now in Fujisato" condition logic: sky/fog/precipitation/thunder/haze/heat/frost detection, air quality fetch, labels
            and icon, the animation preview menu, and renderHeroSky() which feeds a live reading into the logic.
   STAGE A: original code moved verbatim. STAGE B: added at the end - renderHeroSky() whose body is the
   precipUpdate({...}) call of the old render(), verbatim, plus a destructuring line.
   DECLARES (21): PV_GROUPS, PV_ALL, PV_MODES, PV_LABEL, pvI, SKY, liveSky, condHint, fogLevel, AQ, loadAQ, precipElse, SKYW, skyWaitStart, skyWaiting, HINT, precipKind, precipUpdate, pvClose, pvDraw, renderHeroSky
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
   USES AT RUN TIME (from other files):
      widgets/forecast.js: hourly
      widgets/outlook.js: XW, ncGate (nowcast, typeof-checked)
      core.js: xwOn (typeof-checked)
      widgets/snow.js: SNOW, SNOWT, snowHere (JMA gauges, typeof-checked)
      widgets/hero-warnings.js: WARN, wClose
      config.js: CFG
      app.js: thAuto (typeof-checked: the night look follows the Auto theme)
      widgets/astronomy.js: astro
      widgets/eclipses.js: eclOff, eclDark (a ?eclipse= preview's time; darkness near totality)
      core.js: $, FL, R, U, num, rainU, set, str, isHome, placeKey, placeQs, tl
      render.js: last, render
   DOM IDs TOUCHED: hero (data-look, data-sky…, classes wet / nite), pv, pvl, pvsheet, summary
   ============================================================================= */
/* ================= SKY & WEATHER ANIMATION (hero card) ================= */
const PV_GROUPS = [
  ['Live', [[null, 'Live conditions']]],
  ['Sky', [['sunny', 'Sunny'], ['partly', 'Partly sunny'], ['overcast', 'Overcast'], ['windy', 'Windy'], ['vwindy', 'Very windy']]],
  ['Rain & storms', [['drizzle', 'Drizzle'], ['light', 'Light rain'], ['heavy', 'Heavy rain'], ['thunder', 'Thunderstorm'], ['hail', 'Hail']]],
  ['Winter', [['snow', 'Snow'], ['blizzard', 'Blizzard'], ['sleet', 'Sleet'], ['frz', 'Freezing rain'], ['frost', 'Frost']]],
  ['Air & heat', [['fog', 'Fog'], ['dense', 'Dense fog'], ['haze', 'Haze'], ['dust', 'Dust'], ['hot', 'Heat']]]
];
const PV_ALL = PV_GROUPS.flatMap(g => g[1]), PV_MODES = PV_ALL.map(x => x[0]);
const PV_LABEL = PV_ALL.map(x => x[0] == null ? 'Live' : x[1]);
let pvI = 0;
const SKY = { kind:'sunny', night:false, wind:0, type:'none', level:0, mph:0, gust:0, cross:1, dir:1, reset:false, snap:false, fog:0, storm:0, fine:0, blz:0, haze:0, hot:0, cold:0, icy:0, tF:null, hum:null, snowcm:0 };   // tF / hum: for the summer fireflies (hero-sky-canvas.js)   // snowcm: snow lying at the JMA station (widgets/snow.js), drawn as snowy ground
/* How "cloudy" is it? By day we compare measured solar radiation with the clear-sky maximum CumulusMX reports;
   at night / low sun we fall back to the forecast text. Thresholds have hysteresis so it doesn't flicker. */
function liveSky(o, night) {
  const prev = SKY.kind;
  if (!night && o.theory >= 50 && o.solar != null) {
    const x = o.solar / o.theory, t1 = prev === 'sunny' ? .62 : .78, t2 = prev === 'overcast' ? .42 : .30;
    return x >= t1 ? 'sunny' : x >= t2 ? 'partly' : 'overcast';
  }
  const f = (o.fc || '').toLowerCase();
  return /partly|variable|intervals/.test(f) ? 'partly' : /overcast|cloud/.test(f) ? 'overcast' : 'sunny';
}
/* Text that can hint at fog / freezing rain: the CumulusMX forecast, the current hour of the hourly forecast,
   and an active JMA dense-fog advisory. (The CumulusMX forecast itself never mentions fog or ice.) */
function condHint(fc) {
  let h = (fc || '').toLowerCase();
  if (typeof hourly !== 'undefined' && hourly && hourly.rows && hourly.rows[0] && Math.abs(Date.now() - hourly.rows[0].ts) < 90 * 6e4) h += ' ' + String(hourly.rows[0].txt || '').toLowerCase();
  if (WARN.src === 'jma' && WARN.codes.has('20')) h += ' dense fog advisory';   // JMA: the station's town, or a place in Japan
  return h;
}
/* Fog has no sensor of its own. It is inferred from the station: air at (or almost at) its dew point, very high humidity,
   light wind, no rain. Thresholds are looser to stay in fog than to enter it, so it does not flicker.
   0 = none, 1 = fog, 2 = dense fog. */
function fogLevel(o, night) {
  const prev = SKY.fog || 0, spread = o.dewF == null ? null : o.tF - o.dewF, hum = o.hum;
  if (o.rate > 0 || spread == null || hum == null) return 0;
  const hint = o.hint || '', said = /\bfog|\bmist\b/.test(hint), denseSaid = /dense fog|thick fog/.test(hint);
  const x = !night && o.theory >= 50 && o.solar != null ? o.solar / o.theory : null;      // strong sun by day = the fog has lifted
  const A = prev === 2, B = prev >= 1, sunny = x != null && x > .6;
  if (hum >= (A ? 97 : 98) && spread <= (A ? 1.4 : .9) && o.mph <= (A ? 7 : 5) && !sunny) return 2;
  if (denseSaid && hum >= 93 && spread <= 2.7 && o.mph <= 8 && !sunny) return 2;
  if (hum >= (B ? 93 : 95) && spread <= (B ? 2.7 : 1.8) && o.mph <= (B ? 11 : 8)) return 1;
  if (said && hum >= 90 && spread <= 3.6 && o.mph <= 11) return 1;
  return 0;
}
/* Air quality (Open-Meteo via extdata.php, no key): fine particles and Asian dust drive the Haze / Dust looks */
const AQ = { pm:null, dust:null, at:0 };
async function loadAQ() {
  const key = placeKey();
  try {
    // Station: extdata.php (Open-Meteo's own JSON, .current.pm2_5/.dust). Place: wx.php?a=aq (.pm25/.dust, the same Open-Meteo data)
    const j = await (await fetch(isHome() ? CFG.ext + '?a=aq' : `${CFG.wx}?a=aq${placeQs()}`)).json(), c = j.current || {};
    if (key !== placeKey()) return;
    const pm = c.pm2_5 ?? j.pm25, du = c.dust ?? j.dust;
    AQ.pm = Number.isFinite(+pm) && pm !== null ? +pm : null; AQ.dust = Number.isFinite(+du) && du !== null ? +du : null; AQ.at = Date.now();
  } catch (e) { /* keep the last values */ }
}
/* Precipitation the rain gauge can miss (owner's report 2026-12-26: "Sunny" under a "Snowing now" chip in heavy snow; snow plugs the Davis gauge,
   so it reads 0). Other evidence, used only for "now": the Xweather minute-by-minute nowcast (outlook.js XW.nc, the same one the "Snowing now"
   chip reads; ≤ 15 min old and wet at this minute), and at home in Japan JMA's heated rain gauge / snow gauge (snow.js SNOW: last hour,
   ≤ 80 min old). Returns null or {mmh (mm/h, for the strength), snow (one of them says snow)}. */
function precipElse() {
  const t = Date.now(), out = { mmh:0, snow:false, on:false };
  const nc = typeof XW !== 'undefined' && XW.nc && XW.nc.ok && t - XW.ncAt < 15 * 60e3 ? XW.nc : null, ts = t / 1000;
  if (nc && nc.start != null && nc.start <= ts + 30 && (nc.end == null || nc.end > ts)) { out.on = true; out.mmh = Math.max(out.mmh, nc.peakMmh || 0); out.snow = out.snow || !!nc.snow; }
  if (typeof SNOW !== 'undefined' && SNOW && SNOW.ok && typeof snowHere === 'function' && snowHere()) {
    const sn = SNOW.snow, pr = SNOW.prec, fresh = x => x && x.at && t - x.at < 80 * 60e3;
    if (fresh(sn) && sn.n1 > 0) { out.on = true; out.snow = true; out.mmh = Math.max(out.mmh, sn.n1); }        // 1 cm of new snow ≈ 1 mm of water
    if (fresh(pr) && pr.h1 >= .5) { out.on = true; out.mmh = Math.max(out.mmh, pr.h1); }
  }
  return out.on ? out : null;
}
/* Wait for the rain/snow sources before showing the first sky (owner's request 2026-12-26: on a snowy morning the card showed the sun for a few
   seconds, until the nowcast / JMA snow data arrived and it switched to snow; the station gauge is plugged by snow). Only on cold days
   (≤ 39 °F), at most 8 s after the page opens or the place changes, and only while a source that could say "snow" hasn't answered: JMA's
   snow.php where snowJma(), the Xweather nowcast while the hourly forecast hasn't come or says rain/snow is likely (ncGate). Meanwhile the
   card shows an overcast sky and "—", so it never claims sun first. Nothing on the page waits for it: no layout change, first paint as before. */
const SKYW = { until:Date.now() + 8000 };
function skyWaitStart() { SKYW.until = Date.now() + 8000; }
function skyWaiting(tF) {
  if (Date.now() > SKYW.until || tF == null || tF > 39) return false;
  const snowPend = typeof snowJma === 'function' && snowJma() && typeof SNOWT !== 'undefined' && !SNOWT;
  const ncPend = typeof xwOn === 'function' && xwOn() && typeof XW !== 'undefined' && !XW.ncDone && (!hourly || (typeof ncGate === 'function' && ncGate()));
  return snowPend || ncPend;
}
setInterval(() => { if (SKYW.until && Date.now() > SKYW.until && typeof last !== 'undefined' && last) { SKYW.until = 0; render(last); } }, 1000);   // the wait ran out: draw the real sky now, not at the next poll (10 s)
const HINT = { thunder:/thunder|lightning|t-?storm/, hail:/\bhail/, sleet:/sleet|ice pellets?|wintry mix|rain and snow|snow and rain|rain\/snow/, frz:/freezing (rain|drizzle)|glaze/, drizzle:/drizzle/ };
/* What is falling: one rule for the headline (precipUpdate) and the rain chip under it (outlook.js rainLine), so the card never says "Snow" and
   "Raining now" together (owner's request 2027-01-01, seen at 33 °F). rate in/h; gauge = measured by the station; saysSnow = the nowcast or JMA says snow.
   The rain gauge ticking near or below freezing is read as snow unless the hint text says freezing rain or sleet; hail needs the hint text too.
   Up to 39 °F it is snow too when another source says snow (wet snow falls at a few degrees above freezing; 34.5 °F said "Rain"). */
function precipKind(tF, hint, rate, gauge, saysSnow) {
  const type = tF <= 34 || (saysSnow && tF <= 39) ? (HINT.frz.test(hint) ? 'frz' : HINT.sleet.test(hint) ? 'sleet' : 'snow')
    : tF <= 40 && HINT.sleet.test(hint) ? 'sleet' : HINT.hail.test(hint) ? 'hail' : 'rain';
  return { type, fine:type === 'rain' && rate < .1 && !HINT.thunder.test(hint) && (HINT.drizzle.test(hint) || (gauge && rate < .02)) ? 1 : 0 };
}
function precipUpdate(o) {
  // Night, or the darkness of a (nearly) total solar eclipse; a ?eclipse= preview shows the sky at the eclipse's time (eclipses.js)
  const m = PV_MODES[pvI], ecl = typeof eclOff === 'function', hint = o.hint || '';
  /* Auto theme on (app.js thAuto): the card's night look follows the page's theme, so both change in the same moment, inside the theme's
     cross-fade (owner's report 2026-12-10: the card turned dark first and the page followed later, which looked odd). Both switch at sunrise /
     sunset; the page may wait while someone is using it (app.js thBusy), and the card now waits with it. Not during an eclipse preview. */
  const au = typeof thAuto === 'function' && thAuto() && !(ecl && eclOff()), night = (au ? !document.documentElement.classList.contains('light') : astro(ecl ? eclOff() : 0).night) || (ecl && eclDark());
  const skyPrev = ['sunny', 'partly', 'overcast'].includes(m), fogPrev = m === 'fog' || m === 'dense', clearPrev = ['hot', 'frost', 'haze', 'dust'].includes(m);
  const PV = { light:['rain', 1], heavy:['rain', 3], drizzle:['rain', 1], thunder:['rain', 3], hail:['hail', 2], snow:['snow', 2], blizzard:['snow', 3], sleet:['sleet', 2], frz:['frz', 2] };
  let type = 'none', level = 0, storm = 0, fine = 0;
  const ex = m ? null : precipElse(), gauge = !m && o.rate > 0, rate = gauge ? o.rate : ex ? ex.mmh / 25.4 : 0;   // in/h
  const hold = !m && !gauge && !ex && skyWaiting(o.tF);   // skyWaiting: the snow/rain sources haven't answered yet
  if (m && PV[m]) { [type, level] = PV[m]; storm = m === 'thunder' ? 1 : 0; fine = m === 'drizzle' ? 1 : 0; }
  else if (gauge || ex) {
    level = rate >= .3 ? 3 : rate >= .1 ? 2 : 1;
    const pk = precipKind(o.tF, hint, rate, gauge, !!(ex && ex.snow)); type = pk.type; fine = pk.fine;
    if (type === 'rain' || type === 'hail') {
      storm = (HINT.thunder.test(hint) || (WARN.src === 'jma' && WARN.codes.has('14') && rate >= .1 && o.gust >= 20)) ? 1 : 0;
      if (storm) level = Math.max(level, 2);
    }
  }
  const fog = fogPrev ? (m === 'dense' ? 2 : 1) : (m || level) ? 0 : fogLevel(o, night);
  const haze = m === 'haze' ? 1 : m === 'dust' ? 2 : (m || level || fog) ? 0 : AQ.dust >= 50 ? 2 : AQ.pm >= 35 ? 1 : 0;
  const hot = m === 'hot' ? 1 : (m || level) ? 0 : o.tF >= 95 ? 1 : 0;
  const cold = m === 'frost' ? 1 : (m || level || fog) ? 0 : o.tF <= 28 ? 1 : 0;
  const icy = ['frost', 'snow', 'blizzard', 'frz'].includes(m) ? 1 : m ? 0 : o.tF != null && o.tF <= 32 ? 1 : 0;   // frost crystals on the card edges (canvas): at or below freezing, snowing included (2026-12-06)
  const kind = skyPrev ? m : (level || fog || hold) ? 'overcast' : clearPrev ? 'sunny' : liveSky(o, night);
  // Wind: Windy ≈ 14+ mph average or 30+ mph gusts; Very windy ≈ 24+ mph average or 45+ mph gusts (a bit lower to stay windy once started)
  const lo = SKY.wind ? .85 : 1;
  const wind = m === 'windy' ? 1 : (m === 'vwindy' || m === 'blizzard') ? 2 : (skyPrev || fogPrev) ? 0 : (o.mph >= 24 * lo || o.gust >= 45 * lo) ? 2 : (o.mph >= 14 * lo || o.gust >= 30 * lo) ? 1 : 0;
  const blz = type === 'snow' && wind === 2 && level >= 2 ? 1 : 0;
  if (SKY.type !== type || SKY.fine !== fine) SKY.reset = true;
  const east = -Math.sin(o.bearing * Math.PI / 180);               // >0: air moving toward the east
  Object.assign(SKY, { kind, night, wind, type, level, fog, storm, fine, blz, haze, hot, cold, icy, tF:o.tF, hum:o.hum,
    // How hard rain and snow are driven (canvas): the real average and gust, not the three wind steps (owner's report 2027-01-01: 29 mph gusts stayed under
    // "Windy" and the snow fell gently). cross = how much of it is seen from the side; never under .55, so a gale from due north doesn't look calm.
    mph:m === 'blizzard' ? 28 : +o.mph || 0, gust:m === 'blizzard' ? 45 : Math.max(+o.gust || 0, +o.mph || 0), cross:.55 + .45 * Math.abs(east || 0),
    dir:SKY.dir > 0 ? (east < -.26 ? -1 : 1) : (east > .26 ? 1 : -1) });   // flips only once the wind is ~15° past due north/south, so a wind wavering around N or S doesn't swap the animations back and forth (2026-12-07)

  let skyN = fog ? (fog === 2 ? 'Dense fog' : 'Fog') : { sunny:night ? 'Clear' : 'Sunny', partly:night ? 'Partly cloudy' : 'Partly sunny', overcast:'Overcast' }[kind];
  if (haze && !level) skyN += haze === 2 ? ' · Dust' : ' · Haze';
  if (hot && !level) skyN += ' · Heat';
  if (cold && !level) skyN += ' · Frost';
  const pn = storm ? (type === 'hail' ? 'Thunderstorm with hail' : level === 3 ? 'Heavy thunderstorm' : 'Thunderstorm')
    : type === 'hail' ? 'Hail' : type === 'sleet' ? 'Sleet'
    : type === 'snow' ? (blz ? 'Blizzard' : wind ? 'Blowing snow' : ['', 'Light snow', 'Snow', 'Heavy snow'][level])
    : type === 'frz' ? ['', 'Light freezing rain', 'Freezing rain', 'Heavy freezing rain'][level]
    : fine ? 'Drizzle' : ['', 'Light rain', 'Rain', 'Heavy rain'][level];
  let label = level ? pn + (m || !gauge ? '' : ' · ' + o.rateShown.toFixed(U.t === 'C' ? 1 : 2) + ' ' + rainU() + '/h') : skyN;
  if (wind && !blz && !(type === 'snow' && level)) label += wind === 2 ? ' · Very windy' : ' · Windy';
  if (m) label += ' (preview)';
  // The Now card's headline (owner's choice 2026-12-01): what is happening now, worked out from the sensors. It replaced the first sentence of
  // the CumulusMX forecast (that is a forecast, and the Forecast card already shows it) and the small chip that used to sit by the title.
  if (hold) label = '—';
  set('summary', label.replace(/ \(preview\)$/, '').split(' · ').map(x => tl(x)).join(' · ') + (m ? ' ' + tl('(preview)') : ''));
  const hero = $('hero'); hero.dataset.sky = kind + (night ? '-night' : ''); hero.dataset.fog = fog; hero.dataset.ptype = type; hero.dataset.storm = storm; hero.dataset.haze = haze; hero.dataset.hot = hot; hero.dataset.cold = cold;
  hero.classList.toggle('wet', level > 0); hero.classList.toggle('nite', !!night);   // night sky in the light theme too (hero.css #hero.nite, hero-sky-canvas.js; owner's request 2026-12-07) set('pvl', tl(PV_LABEL[pvI]));
  /* One look per condition (owner's request 2026-12-03: many conditions looked the same grey): the card's background colour family comes
     from this single value (hero.css [data-look]), so each condition is recognisable even before the particles show. Priority: storm,
     precipitation type, fog, dust/haze, heat, frost, then the sky (with its night version). Wind only strengthens the streaks. */
  hero.dataset.look = storm ? 'storm' : level ? (type === 'hail' ? 'hail' : type === 'frz' ? 'frz' : type === 'sleet' ? 'sleet' : type === 'snow' ? (blz ? 'blizzard' : 'snow') : fine ? 'drizzle' : 'rain')
    : fog ? (fog === 2 ? 'fogd' : 'fog') : haze ? (haze === 2 ? 'dust' : 'haze') : hot ? 'hot' : cold ? 'frost' : kind + (night ? '-night' : '');
  // No condition icon any more (owner's choice 2026-12-02): the sky animation and the headline above already say it.
}
/* Preview menu: a sheet over the card listing every look; pick one to try it, pick "Live conditions" to go back */
function pvClose() { const s = $('pvsheet'); s.hidden = true; s.innerHTML = ''; }
function pvDraw() {
  wClose(true); const s = $('pvsheet'); s.hidden = false;
  s.innerHTML = `<div class="sheet sheet-in h-full p-4 flex flex-col gap-3 border border-white/10"><div class="flex justify-between items-center gap-2"><span class="text-sm font-semibold">${tl('Preview weather animations')}</span><button type="button" class="btn !px-2" data-pvclose aria-label="${tl('Close preview menu')}">✕</button></div><div class="flex flex-col gap-3 overflow-y-auto min-h-0">`
    + PV_GROUPS.map(([g, items]) => `<div><div class="m text-xs mb-1.5">${tl(g)}</div><div class="flex flex-wrap gap-1.5">${items.map(([k, l]) => { const i = PV_MODES.indexOf(k); return `<button type="button" class="btn ${i === pvI ? '!bg-sky-500/30' : ''}" data-pv="${i}">${tl(l)}</button>`; }).join('')}</div></div>`).join('')
    + '</div></div>';
}
$('pv').addEventListener('click', () => { if ($('pvsheet').hidden) pvDraw(); else pvClose(); });
$('pvsheet').addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  if ('pvclose' in b.dataset) { pvClose(); return; }
  if (b.dataset.pv != null) { pvI = +b.dataset.pv; pvClose(); FL.quiet = 1; render(last); FL.quiet = 0; }
});
document.addEventListener('keydown', e => { if (e.key === 'Escape') pvClose(); });
// Feeds the live reading into the condition logic above. Called by render(); b = wind bearing returned by renderWind().
function renderHeroSky(d, c, b) {
  const { t, w, r } = c;
  precipUpdate({ rate:r('rate') ?? 0, rateShown:R(r('rate') ?? 0), tF:t('temp') ?? 50, mph:w('wavg') ?? 0, gust:w('wgust') ?? 0, bearing:b, solar:num(d,'solar'), theory:num(d,'solarTheory'), fc:str(d,'forecast'), hum:num(d,'hum'), dewF:t('dew'), hint:condHint(str(d,'forecast')) });
  if (t('temp') == null) set('summary', '—');   // no reading yet (page start, switching place): don't guess a sky
}
