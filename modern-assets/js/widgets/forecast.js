/* =============================================================================
   modern-assets/js/widgets/forecast.js
   LOAD ORDER: 11 of 21   (after widgets/astronomy.js)
   PURPOSE: Forecast & radar card: Aeris forecast cards (5 days or 2 weeks, switch #fcsw) and the hourly overlay (Aeris, with Open-Meteo fallback).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (32): fcSrc, aerisData, hourly, aSel, aShown, aKey, aStamp, hStamp, AH, FCLEN, HV, HS, PTYPES, PSHADE, PSNOW, flake, snowFlakes, ptype, pint, pdefs, loadAeris, wmo, loadHourly, aClosedH, DAVIS_FC, fcTranslate, renderForecastText, wxShow, renderAeris, fc14, fcHourly, hvPanel
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
   USES AT RUN TIME (from other files):
      core.js: $, R, T, U, UTCd, W, esc, f, rainU, locToday, atHome, isHome, xwOn, placeKey, placeQs, posQs, tl, tlc, lc, I18N, LANG, mkTabs, store
      config.js: CFG
      app.js: clock12
      shared/weather-icon.js: icon
      widgets/astronomy.js: astro
      widgets/wind-rose.js: DIRN (direction names in the Hourly view readout)
   ALSO: site-settings.php SITE.fc, forecast.php (the home forecast's source, admin Forecast check page)
   DOM IDs TOUCHED: aeris, aerish, ftfc, fchead, fcrow, fcsw, forecast, radarwrap
   ============================================================================= */
/* ================= AERISWEATHER 5-DAY FORECAST + HOURLY BREAKDOWN =================
   The first three day cards (today and the next two days) are buttons: click one to open its hours, click again to close.
   Hourly data is requested from your aeris.php proxy with ?filter=1hr&limit=96. If the proxy ignores those parameters
   (it returns daily periods again), the page falls back to Open-Meteo's free hourly forecast. */
let aerisData = null, hourly = null, aSel = -1, aShown = -1, aKey = '', aStamp = 0, hStamp = 0;
const AH = 3;
/* Forecast view (owner's requests 2026-12-02): 'hr' = hourly (rest of today + 2 days), 'd5' = the 5 tiles, 'd14' = 2 weeks (aeris.php / wx.php?a=daily send
   14 days for the same single request). The page always opens on 5 days and the choice is NOT remembered (owner's choice). */
let FCLEN = 'd5';
store.set('fclen', '');   // forget the choice older versions saved
const fcSrc = () => typeof SITE === 'object' && SITE && SITE.fc || '';   // 'jma' | 'ecmwf' | 'gfs' when the owner picked one (site-settings.php), else '' = as always
async function loadAeris() {
  const el = $('aeris');
  if (!CFG.aeris) { el.className = 'm text-xs'; el.textContent = 'Aeris forecast: set CFG.aeris to your proxy URL.'; return; }
  const key = placeKey();
  try {
    // Xweather (a visitor's place uses the visitors' share of the allowance); without a key, or when it is refused or down, Open-Meteo's free
    // daily forecast (since 2026-12-16 at home as well)
    let u = isHome() ? CFG.aeris : `${CFG.aeris}?${placeQs().slice(1)}`, j = {};
    // The owner picked one model for the home page (admin Forecast check, 2026-12-18): forecast.php first; it knows the source itself, m= only keeps browser copies apart
    const own = isHome() && fcSrc();
    if (own) try { const v = `forecast.php?a=daily&m=${own}`; j = await (await fetch(v)).json(); if (j.success) u = v; } catch (e) { j = {}; }
    if (!j.success && xwOn()) try { j = await (await fetch(u)).json(); } catch (e) { j = {}; }
    if (!j.success) { u = `${CFG.wx}?a=daily${posQs()}`; j = await (await fetch(u)).json(); }
    if (key !== placeKey()) return;                                   // the place changed meanwhile
    if (!j.success) throw 0;
    aerisData = j.response[0].periods; aStamp++;
    if (isHome()) $('ftfc').textContent = j.model ? '· ' + tl('Forecast: {m} through Open-Meteo, with gaps filled from its best match.', { m:j.model }) : '';   // footer, .hereonly
    // Diagnostics: open the browser console (F12) to compare these raw values with what the cards show
    console.info('[Forecast] raw daily values from ' + u, aerisData.map(p => ({ date:p.dateTimeISO, pop:p.pop, weather:p.weatherPrimary, precipIN:p.precipIN, snowIN:p.snowIN })));
    if (aerisData.length > 1 && aerisData.every(p => +p.pop === 100)) console.warn('[Forecast] every day reports pop = 100 in the data returned by ' + u + '. Open that URL directly: if the JSON shows 100 there, the request made by aeris.php is the cause, not this page.');
    renderAeris();
  } catch (e) { if (key !== placeKey()) return; el.className = 'm text-xs'; el.textContent = tl('Forecast unavailable right now.'); }
  loadHourly();
}
const wmo = c => c === 0 ? 'Clear' : c <= 2 ? 'Partly cloudy' : c === 3 ? 'Overcast' : c <= 48 ? 'Fog' : c === 56 || c === 57 ? 'Freezing drizzle' : c <= 55 ? 'Drizzle' : c === 66 || c === 67 ? 'Freezing rain' : c <= 65 ? 'Rain' : c <= 77 ? 'Snow' : c <= 82 ? 'Rain showers' : c <= 86 ? 'Snow showers' : c === 96 || c === 99 ? 'Thunderstorm with hail' : 'Thunderstorm';
async function loadHourly() {
  let rows = null, src = ''; const key = placeKey();
  const om = (oj, name) => {   // Open-Meteo's hourly JSON → rows; its times are local wall clock without a zone
    const h = oj.hourly, oOff = (oj.utc_offset_seconds || 0) * 1000;
    rows = h.time.map((t, i) => ({ ts:Date.parse(t + ':00Z') - oOff, date:t.slice(0, 10), h:+t.slice(11, 13), tF:h.temperature_2m[i], pop:h.precipitation_probability ? h.precipitation_probability[i] : null, txt:wmo(h.weather_code[i]), mph:h.wind_speed_10m[i], gust:h.wind_gusts_10m ? h.wind_gusts_10m[i] : null, dir:h.wind_direction_10m ? h.wind_direction_10m[i] : null, rainIn:h.precipitation[i] }));
    src = name;
  };
  if (isHome() && fcSrc()) try { const oj = await (await fetch(`forecast.php?a=hourly&m=${fcSrc()}`)).json(); om(oj, `${oj.model} · Open-Meteo`); } catch (e) { rows = null; }   // the model the owner picked
  if (!rows && CFG.aeris && xwOn()) {
    try {
      const u = CFG.aeris + (CFG.aeris.includes('?') ? '&' : '?') + 'filter=1hr&limit=96' + placeQs();
      const j = await (await fetch(u)).json(), ps = j.success && j.response && j.response[0] && j.response[0].periods;
      if (ps && ps.length > 24 && Date.parse(ps[1].dateTimeISO) - Date.parse(ps[0].dateTimeISO) <= 36e5 * 1.5) {
        rows = ps.map(p => ({ ts:Date.parse(p.dateTimeISO), date:p.dateTimeISO.slice(0, 10), h:+p.dateTimeISO.slice(11, 13), tF:p.tempF, pop:p.pop, txt:p.weatherPrimary || '', code:p.weatherPrimaryCoded || '', mph:p.windSpeedMPH, gust:p.windGustMPH, dir:p.windDirDEG ?? null, rainIn:p.precipIN, snowIN:p.snowIN }));
        src = 'Xweather';
      }
    } catch (e) { /* fall through to Open-Meteo */ }
  }
  if (!rows) {
    try {
      const u = isHome() ? CFG.ext + '?a=hourly' : `${CFG.wx}?a=hourly${placeQs()}`;   // Open-Meteo (extdata.php for the station, wx.php for a place)
      om(await (await fetch(u)).json(), 'Open-Meteo');
    } catch (e) { rows = []; src = 'unavailable'; }
  }
  if (key !== placeKey()) return;
  hourly = { rows:rows.filter(r => r.ts + 36e5 > Date.now()), src }; hStamp++;
  aKey = ''; renderAeris();
  if (typeof renderOutlook === 'function') renderOutlook(last);   // the Now widget's rain line comes from this hourly data
}
let aClosedH = 0;
// The Forecast card's text line (the station's own forecast sentence). Called by render(); it used to be written inside renderHero.
// The station's CumulusMX forecast: translated sentence by sentence (the pack lists the Davis forecast sentences; others stay English)
/* Every sentence a Davis console can send (CumulusMX Lang.cs DavisForecast1/2/3; the forecast is one from each group joined, 2026-12-03:
   18 were missing from the packs, e.g. "Precipitation possible and windy within 6 hours."). Known sentences are matched first, longest first,
   because "FORECAST REQUIRES 3 HRS. OF RECENT DATA" has a full stop inside; anything else is split on full stops as before. */
const DAVIS_FC = [
  'FORECAST REQUIRES 3 HRS. OF RECENT DATA',
  'Mostly cloudy with little temperature change.',
  'Mostly cloudy and cooler.',
  'Clearing, cooler and windy.',
  'Clearing and cooler.',
  'Increasing clouds and cooler.',
  'Increasing clouds with little temperature change.',
  'Increasing clouds and warmer.',
  'Mostly clear for 12 to 24 hours with little temperature change.',
  'Mostly clear for 6 to 12 hours with little temperature change.',
  'Mostly clear and warmer.',
  'Mostly clear for 12 to 24 hours and cooler.',
  'Mostly clear for 12 hours with little temperature change.',
  'Mostly clear with little temperature change.',
  'Mostly clear and cooler.',
  'Partially cloudy, Rain and/or snow possible or continuing.',
  'Partially cloudy, Snow possible or continuing.',
  'Partially cloudy, Rain possible or continuing.',
  'Mostly cloudy, Rain and/or snow possible or continuing.',
  'Mostly cloudy, Snow possible or continuing.',
  'Mostly cloudy, Rain possible or continuing.',
  'Mostly cloudy.',
  'Partially cloudy.',
  'Mostly clear.',
  'Partly cloudy with little temperature change.',
  'Partly cloudy and cooler.',
  'Unknown forecast rule.',
  'Precipitation possible within 48 hours.',
  'Precipitation possible within 24 to 48 hours.',
  'Precipitation possible within 24 hours.',
  'Precipitation possible within 12 to 24 hours.',
  'Precipitation possible within 12 hours, possibly heavy at times.',
  'Precipitation possible within 12 hours.',
  'Precipitation possible within 6 to 12 hours.',
  'Precipitation possible within 6 to 12 hours, possibly heavy at times.',
  'Precipitation possible and windy within 6 hours.',
  'Precipitation possible within 6 hours.',
  'Precipitation ending in 12 to 24 hours.',
  'Precipitation possibly heavy at times and ending within 12 hours.',
  'Precipitation ending within 12 hours.',
  'Precipitation ending within 6 hours.',
  'Precipitation likely, possibly heavy at times.',
  'Precipitation likely.',
  'Precipitation continuing, possibly heavy at times.',
  'Precipitation continuing.',
  'Windy with possible wind shift to the W, SW, or S.',
  'Possible wind shift to the W, SW, or S.',
  'Windy with possible wind shift to the W, NW, or N.',
  'Possible wind shift to the W, NW, or N.',
  'Windy.',
  'Increasing winds.'
].sort((a, b) => b.length - a.length);
function fcTranslate(s) {
  const out = []; let r = (s || '').trim();
  while (r) {
    const k = DAVIS_FC.find(x => r.startsWith(x));
    const seg = k || (r.match(/^.*?\.(?=\s|$)/) || [r])[0];
    out.push(tl(seg.trim())); r = r.slice(seg.length).trim();
  }
  return out.join(LANG === 'ja' || LANG === 'zh' ? '' : ' ');
}
function renderForecastText(d) { set('forecast', LANG === 'en' ? str(d, 'forecast') : fcTranslate(str(d, 'forecast'))); }
/* Xweather's weather wording, translated from its CODE (periods[].weatherPrimaryCoded, "coverage:intensity:weather", e.g. "C:L:RW" =
   chance of light rain showers, "::BK" = mostly cloudy) with the pack's wxw| (weather), wxi| (intensity), wxv| (coverage, a pattern
   with {w}) and wxc| (cloud) entries. English keeps Xweather's own text; anything the pack can't build stays as Xweather wrote it. */
function wxShow(txt, code) {
  if (LANG === 'en') return txt || '';
  const m = typeof code === 'string' ? code.match(/^([A-Z]*):([A-Z]*):([A-Z]+)$/) : null;
  if (m) {
    const [, cov, int, wx] = m, cloud = !cov && !int && I18N['wxc|' + wx];
    if (cloud) return cloud;
    const w = I18N['wxw|' + wx];
    if (w) {   // intensity: a plain prefix (Japanese 弱い雨) or a pattern with {w} for languages that put it after ('{w} ligera')
      const iv = int && I18N['wxi|' + int], ww = !iv ? w : iv.includes('{w}') ? tl('wxi|' + int, { w }) : iv + w;
      return cov && I18N['wxv|' + cov] ? tl('wxv|' + cov, { w:ww }) : ww;
    }
  }
  return tl(txt || '');
}
function renderAeris() {
  if (!aerisData) return;
  // After midnight (owner's report 2026-12-03): the forecast is only reloaded every hour, so yesterday's period can still be first; drop it
  const td = locToday();
  if (aerisData.length > 1 && aerisData[0].dateTimeISO.slice(0, 10) < td && aerisData.some(p => p.dateTimeISO.slice(0, 10) >= td)) { aerisData = aerisData.filter(p => p.dateTimeISO.slice(0, 10) >= td); aSel = -1; }
  // The place's clock hour is part of the key, so the card redraws on the hour even without new data: past hours drop off the Hourly
  // view and Today / Tomorrow move on at midnight (they used to stay on yesterday's names until the next hourly reload)
  const key = [U.t, U.w, aStamp, hStamp, aSel, clock12, FCLEN, atHome(), wall(Date.now()).toISOString().slice(0, 13)].join('|');
  if (key === aKey) return; aKey = key;                          // render() runs every poll; only rebuild when something changed
  // The switch: beside the station's forecast sentence at home, on the title line for a place; "2 weeks" only when more than a week came back
  const sw = $('fcsw'); sw.hidden = false; (atHome() ? $('fcrow') : $('fchead')).appendChild(sw);
  if (FCLEN === 'd14' && aerisData.length <= 7) FCLEN = 'd5';
  mkTabs('fcsw', Object.assign({ hr:{ n:'Hourly' }, d5:{ n:'5 days' } }, aerisData.length > 7 ? { d14:{ n:'2 weeks' } } : {}), FCLEN, k => { FCLEN = k; aSel = -1; Object.assign(HV, { sel:-1, sx:0, pin:false }); renderAeris(); });
  sw.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', b.dataset.k === FCLEN));
  const el = $('aeris'), long = FCLEN === 'd14', hrv = FCLEN === 'hr', noRadar = long || hrv;
  if (hrv) { aSel = -1; fcHourly(el); }
  else if (long) fc14(el);
  else { el.className = 'grid grid-cols-5 gap-2 text-center text-sm';
  el.innerHTML = aerisData.slice(0, 5).map((p, i) => {
    const day = UTCd(p.dateTimeISO.slice(0, 10)).toLocaleDateString(lc('en-US'), { weekday:'short', timeZone:'UTC' });   // the forecast's own local date, so no time-zone shift
    const pop = p.pop == null ? '--' : p.pop + '%', open = aSel === i, can = i < AH;
    const snowTxt = p.snowIN > 0.04 ? (U.t === 'C' ? (p.snowIN * 2.54).toFixed(1) + ' cm' : p.snowIN.toFixed(1) + ' in') : '';   // snowfall shows only on days with snow
    const rainTxt = !snowTxt && p.precipIN >= 0.01 ? `${f(R(p.precipIN), U.t === 'C' ? 1 : 2)} ${rainU()}` : '';   // rain amount shows on rain days; on snow days the model's figure is the snow's water content, so only snowfall is shown
    const tip = esc((wxShow(p.weatherPrimary, p.weatherPrimaryCoded) || tl('Forecast')) + '\n' + tl('Chance of precipitation: {v}', { v:pop }) + (snowTxt ? '\n' + tl('Snowfall: {v}', { v:snowTxt }) : '') + (p.precipIN ? '\n' + tl('Precipitation: {v}', { v:`${f(R(p.precipIN), U.t === 'C' ? 1 : 2)} ${rainU()}` }) : '') + (can ? '\n' + tl('Click for the hourly breakdown') : ''));
    const sm = aSel >= 0, py = sm ? 'py-1' : 'py-2';   // (5-day view only; the 2-week tiles are already compact)        // while an hourly sheet is open the cards shrink to day, icon and high/low, and the sheet gets the room
    const body = `<div class="m text-xs">${day}</div><i data-lucide="${icon(p.weatherPrimary || '', false)}" class="w-6 h-6 mx-auto my-1.5"></i><div><b>${Math.round(T(p.maxTempF))}°</b> <span class="m">${Math.round(T(p.minTempF))}°</span></div>` + (sm ? '' : `<div class="text-xs text-sky-400">${pop}</div>`) + (!sm && snowTxt ? `<div class="text-xs text-sky-400"><i data-lucide="snowflake" class="w-3.5 h-3.5 inline-block align-middle"></i> ${snowTxt}</div>` : '') + (!sm && rainTxt ? `<div class="text-xs text-sky-400"><i data-lucide="droplet" class="w-3.5 h-3.5 inline-block align-middle"></i> ${rainTxt}</div>` : '') + (can && !sm ? `<i data-lucide="chevron-down" class="w-3.5 h-3.5 mx-auto m"></i>` : '');
    return can ? `<button type="button" data-i="${i}" aria-expanded="${open}" title="${tip}" class="rounded-2xl border ${py} transition cursor-pointer ${open ? 'border-sky-400/60 bg-sky-500/20' : 'border-white/10 bg-white/5 hover:bg-white/10'}">${body}</button>`
               : `<div title="${tip}" class="rounded-2xl border border-white/10 bg-white/5 ${py}">${body}</div>`;
  }).join(''); }

  /* The radar box is 16 rem tall. When the cards shrink, the box grows by exactly the height they gave up, so the page height stays the same. */
  /* 2 weeks (owner's choice 2026-12-02): the radar is hidden (it shows now, not two weeks ahead) and the tiles grow into its space, so the card keeps
     the 5-day height and the Now card beside it doesn't jump. --fch = 5-day tiles (measured, else ~136 px) + the 12 px gap + the 16 rem radar.
     The hourly sheet then lives in the card itself and covers week 2, so the day you tapped stays in view. */
  const wrap = $('radarwrap'), ael = $('aeris'), hp = $('aerish'), sec = ael.closest('section');
  sec.classList.toggle('fc2w', noRadar); wrap.hidden = noRadar;   // hourly: the radar is hidden too and the chart takes its space
  if (noRadar) { if (hp.parentNode !== sec) sec.appendChild(hp); wrap.style.height = ''; ael.style.setProperty('--fch', ((aClosedH || 136) + 12 + 256) + 'px'); }
  else {
    lucide.createIcons();
    if (hp.parentNode !== wrap) { wrap.appendChild(hp); ['top', 'left', 'right', 'bottom'].forEach(k => hp.style[k] = ''); }
    if (aSel < 0) wrap.style.height = '';   // aClosedH is measured at the end, once the icons have their size
    else if (aClosedH) wrap.style.height = `calc(16rem + ${Math.max(0, aClosedH - ael.offsetHeight)}px)`;
  }
  if (aSel < 0 || !aerisData[aSel]) { hp.hidden = true; hp.innerHTML = ''; aShown = -1; }
  else {
    const p = aerisData[aSel], date = p.dateTimeISO.slice(0, 10), rows = hourly ? hourly.rows.filter(r => r.date === date) : [];
    const title = UTCd(date).toLocaleDateString(lc('en-US'), { weekday:'long', month:'short', day:'numeric', timeZone:'UTC' });
    if (aShown !== aSel) Object.assign(HS, { sel:-1, sx:0, pin:false });   // another day: start at its first hour
    hp.hidden = false;
    hp.innerHTML = `<div class="sheet${aShown !== aSel ? ' sheet-in' : ''} h-full rounded-2xl border border-white/10 p-3 flex flex-col gap-2 min-w-0"></div>`;
    aShown = aSel;
    if (long) {   // wide screens: under the compact week-1 row; phones: over the week-2 rows of the list (never shorter than 15 rem)
      const sb = sec.getBoundingClientRect(), g = sec.querySelector('.fc14g'), lb = sec.querySelector('.fc14l .fcwk'), pad = 20;
      const top = g && g.offsetParent ? g.getBoundingClientRect().bottom - sb.top + 10 : Math.max(0, Math.min(lb ? lb.getBoundingClientRect().top - sb.top : 0, sb.height - pad - 240));
      Object.assign(hp.style, { top:top + 'px', left:pad + 'px', right:pad + 'px', bottom:pad + 'px' });
    }
    hvPanel(hp.firstChild, rows, { multi:false, st:HS, fixed:true, title:esc(tl('{d} · hourly', { d:title })), close:true });   // drawn once the sheet has its final size
  }
  lucide.createIcons();
  if (!noRadar && aSel < 0 && aerisData.length) aClosedH = ael.offsetHeight;   // 5-day tiles, closed, icons drawn: the 2-week view and the open sheet size themselves from this
}
addEventListener('resize', () => { if ((aSel >= 0 && FCLEN === 'd14') || FCLEN === 'hr') { aKey = ''; renderAeris(); } });   // keep the sheet over week 2 / the hourly chart's size when the layout changes   // keep the sheet over week 2 when the layout changes
/* Hourly view (owner's requests 2026-12-02, redesigned the same day after a UI/UX review): the rest of today and the next two days in the radar's space.
   A: the columns fit the screen (24 hours on a computer, 8 on a phone), with Today / Tomorrow / … buttons to jump; the day button
      of the hours in view stays highlighted, so the day is always shown. B: temperature gets the top half (line + soft area), the chance of
      rain or snow a middle band (only where it is above 0), wind and gusts the bottom band with direction arrows every 3 h (pointing where
      the wind blows, like the Last 24 hours chart). C: the short colour key and the crosshair + readout in the header, as in Last 24 hours;
      ←/→/Home/End/Esc on the keyboard. D: "Now" on the first hour, no 0 % labels, the source as the title. E: night is shaded and sunrise /
      sunset are marked at their exact times. Drawn in two passes: the empty panel first, so the chart can be sized to the space it gets. */
const HV = { sel:-1, sx:0, pin:false }, HS = { sel:-1, sx:0, pin:false };   // Hourly view / day sheet: picked hour, scroll position, pinned by a tap
function fcHourly(el) {
  // The rest of today plus the next two whole days (owner's report 2026-12-03): a fixed 48 hours started at 00:xx covered exactly today and
  // tomorrow, so the third day button was missing after midnight, and later in the day the third day was a stub of a few hours.
  // Between 49 and 72 hours; aeris.php sends 96 and the Open-Meteo fallback 4 days, so the last day is always complete.
  const now = Date.now(), end = addD(locToday(), 2), rows = hourly ? hourly.rows.filter(r => r.ts + 36e5 > now && r.date <= end) : [];
  el.className = 'text-sm fchr';
  const sec = el.closest('section'); sec.classList.add('fc2w'); $('radarwrap').hidden = true; el.style.setProperty('--fch', ((aClosedH || 136) + 12 + 256) + 'px');   // the card's size must be set BEFORE measuring (renderAeris sets it again afterwards)
  el.innerHTML = '<div class="hvp rounded-2xl border border-white/10 bg-white/5 p-3 flex flex-col gap-2 min-w-0 h-full"></div>';
  hvPanel(el.firstChild, rows, { multi:true, st:HV, fixed:innerWidth >= 640 });
}
/* The hourly chart, shared by the Hourly view (o.multi: rest of today + 2 days, day buttons) and the day breakdown sheet (one day, its name as the
   title and a ✕; owner's request 2026-12-02 to give it the same style). o.st keeps the picked hour and scroll position through redraws;
   o.fixed = the panel already has its final height, so the chart is sized to fill it. The hover / tap readout takes the place of the colour key
   in a row of fixed height, so reading an hour never changes the card's size (owner's report 2026-12-02: the card used to grow on hover). */
/* Precipitation TYPE and INTENSITY in the hourly bars (owner's idea 2026-12-02, "make this site different"): the bar's height stays the chance;
   its texture shows the type and its depth of colour how much is expected. Type comes from Xweather's coded weather ("cov:int:WX", e.g.
   "C:L:R"), else the words (Open-Meteo), else snow when there is snowfall or it is freezing. Intensity from the code's L/VL/H/VH, else from
   the hourly amount (liquid: < 0.1 in/h light, < 0.3 moderate; snow: < 0.4 in/h light, < 1.2 moderate). Textures (not colour alone) keep
   the types apart for colour-blind visitors. */
const PTYPES = { rain:['Rain', '#38bdf8'], drizzle:['Drizzle', '#7dd3fc'], snow:['Snow', '#e2e8f0'], mix:['Sleet or wintry mix', '#38bdf8'],
                 frz:['Freezing rain', '#67e8f9'], thunder:['Thunderstorm', '#38bdf8'], hail:['Hail', '#93c5fd'] };
function ptype(r) {
  const wx = typeof r.code === 'string' ? (r.code.split(':')[2] || '') : '', t = (r.txt || '').toLowerCase();
  if (/^T/.test(wx) || /thunder/.test(t)) return /hail/.test(t) || wx === 'A' ? 'hail' : 'thunder';
  if (wx === 'A' || /hail/.test(t)) return 'hail';
  if (/^Z/.test(wx) || /freez/.test(t)) return 'frz';
  if (/^(IP|RS|SI|WM)$/.test(wx) || /sleet|wintry|mix/.test(t)) return 'mix';
  if (/^(S|SW|BS|SN)$/.test(wx) || /snow|flurr/.test(t)) return 'snow';
  if (wx === 'L' || /drizzle/.test(t)) return 'drizzle';
  if (/^(R|RW)$/.test(wx) || /rain|shower/.test(t)) return 'rain';
  return r.snowIN > 0.04 || (r.tF != null && r.tF <= 32) ? 'snow' : 'rain';
}
function pint(r, ty) {   // 0 light, 1 moderate, 2 heavy
  const i = typeof r.code === 'string' ? (r.code.split(':')[1] || '') : '';
  if (/^V?L$/.test(i)) return 0; if (/^V?H$/.test(i)) return 2;
  const sn = ty === 'snow' ? r.snowIN : null, liq = r.rainIn;
  if (sn != null && sn > 0) return sn < .4 ? 0 : sn < 1.2 ? 1 : 2;
  if (liq != null && liq > 0) return liq < .1 ? 0 : liq < .3 ? 1 : 2;
  return i === '' && typeof r.code === 'string' && /:/.test(r.code) && !/^C/.test(r.code) ? 1 : 0;   // a coded hour with no intensity letter is moderate; a mere chance stays light
}
// SVG patterns, one set per panel (id prefix): rain solid, drizzle dots, snow flakes, mix stripes, freezing rain icy hatch, hail pellets
function pdefs(id) {
  const P = (k, w, body, tr = '') => `<pattern id="${id}-${k}" width="${w}" height="${w}" patternUnits="userSpaceOnUse"${tr}>${body}</pattern>`;
  return `<defs>${P('rain', 4, `<rect width="4" height="4" fill="#38bdf8"/>`)}`
    + P('drizzle', 4, `<rect width="4" height="4" fill="#7dd3fc"/><circle cx="2" cy="2" r=".9" fill="#0369a1" opacity=".55"/>`)
    /* Snow = white, as the Now card draws it (owner's choice 2026-12-10: the lavender read as another kind of rain, and on the light theme's
       white card it nearly vanished, ~2:1): colours from CSS classes (overlays.css .psn / .psnf; dark: near-white with grey flakes, light: pale
       grey-white with slate flakes, plus the slate outline .hvsnow on the bar), so a theme switch needs no redraw. Sleet's snow stripes match. Since 2026-12-10 (owner: the tiled 8-armed flakes were cut off and
       off-centre) snow bars are plain, with whole 6-armed flakes centred on each bar (snowFlakes()). */
    + P('mix', 6, `<rect width="6" height="6" fill="#38bdf8"/><rect width="3" height="6" class="psn"/>`, ' patternTransform="rotate(45)"')
    + P('frz', 4, `<rect width="4" height="4" fill="#67e8f9"/><path d="M0 4L4 0" stroke="#ecfeff" stroke-width=".8"/>`)
    + P('thunder', 4, `<rect width="4" height="4" fill="#38bdf8"/>`)
    + P('hail', 6, `<rect width="6" height="6" fill="#93c5fd"/><circle cx="3" cy="3" r="1.4" fill="#fff" opacity=".85"/>`) + `</defs>`;
}
const PSHADE = [.38, .65, .95], PSNOW = [.7, .84, 1];
// A 6-armed snowflake at (x, y), arm length R; snowFlakes() puts as many whole ones as fit (15 px apart, ~3 px clear of
// each end) down a bar's centre line and centres the group vertically on the bar (a bar too short for one gets none)
const flake = (x, y, R) => { let d = ''; const f = v => v.toFixed(1);   // six arms, each with a small V of side branches at 60 % of its length
  for (let k = 0; k < 6; k++) { const a = k * Math.PI / 3, ux = Math.sin(a), uy = -Math.cos(a), bx = x + ux * R * .6, by = y + uy * R * .6, q = R * .38;
    d += `M${f(x)} ${f(y)}L${f(x + ux * R)} ${f(y + uy * R)}`;
    for (const s of [-1, 1]) { const b = a + s * Math.PI / 4; d += `M${f(bx)} ${f(by)}l${f(Math.sin(b) * q)} ${f(-Math.cos(b) * q)}`; } }
  return d; };
function snowFlakes(x, top, bot, bw, op) {
  const R = Math.min(3.8, (bw - 3) / 2), room = bot - top - 2 * R - 7; if (R < 2 || room < 0) return '';
  const n = Math.floor(room / 15) + 1, y0 = (top + bot) / 2 - (n - 1) * 7.5; let d = '';
  for (let k = 0; k < n; k++) d += flake(x, y0 + k * 15, R);
  return d ? `<path d="${d}" class="psnf" stroke-width="1" stroke-linecap="round" stroke-opacity="${Math.min(1, op + .2)}"/>` : '';
}   // light, moderate, heavy; snow keeps more of its white (at .38 white snow turned grey on the dark card)
function hvPanel(host, rows, o) {
  const st = o.st, close = o.close ? `<button type="button" class="btn !px-2" data-close aria-label="${esc(tl('Close hourly forecast'))}">✕</button>` : '';
  const srcName = hourly && hourly.src !== 'unavailable' ? hourly.src : '';
  if (!rows.length) { host.innerHTML = `<div class="flex justify-between items-center gap-2"><span class="text-sm font-semibold">${o.title || ''}</span>${close}</div><div class="m text-sm flex-1 flex items-center justify-center text-center py-8">${tl(!hourly ? 'Loading hourly forecast…' : hourly.src === 'unavailable' ? 'Hourly forecast unavailable right now.' : o.multi ? 'No hourly forecast available.' : 'No hourly data left for this day.')}</div>`; return; }
  const old = host.querySelector('.hvscroll'); if (old) st.sx = old.scrollLeft;
  const n = rows.length, days = [...new Set(rows.map(r => r.date))], today = UTCd(locToday());
  const dn = d => { const k = Math.round((UTCd(d) - today) / 864e5); return k === 0 ? tl('Today') : k === 1 ? tl('Tomorrow') : UTCd(d).toLocaleDateString(lc('en-GB'), { weekday:'short', day:'numeric', timeZone:'UTC' }); };
  const lab = h => clock12 ? tl(h < 12 ? '{h} AM' : '{h} PM', { h:h % 12 || 12 }) : String(h).padStart(2, '0') + ':00';
  const arrow = 'M0 -6L4 -1H1.3V6H-1.3V-1H-4Z';   // same arrow as the Last 24 hours wind chart
  const pid = o.multi ? 'hvp' : 'hsp', types = [...new Set(rows.filter(r => r.pop > 0).map(ptype))];
  const sw = k => `<svg width="12" height="10" aria-hidden="true">${k === 'snow' ? `<rect x=".5" y=".5" width="11" height="9" rx="2" class="psn hvsnow"/><path d="${flake(6, 5, 3.6)}" class="psnf" stroke-width=".9" stroke-linecap="round"/>` : `<rect width="12" height="10" rx="2" fill="url(#${pid}-${k})"/>`}${k === 'frz' ? '<rect x=".5" y=".5" width="11" height="9" rx="2" fill="none" stroke="#ecfeff"/>' : ''}${k === 'thunder' ? '<path d="M7 1L3.5 5.5H6L5 9L8.5 4.5H6Z" fill="#fbbf24"/>' : ''}</svg>`;
  const key = `<div class="lg24 hvkey"><span><i style="background:#fb923c"></i>${tl('Temperature')}</span>`
    + (types.length ? `<span>${tl('Bars: chance of rain or snow')}</span>` + types.map(k => `<span>${sw(k)}${tl(PTYPES[k][0])}</span>`).join('')
      + `<span class="lgopt"><svg width="24" height="10" aria-hidden="true">${PSHADE.map((a, j) => `<rect x="${j * 8}" width="8" height="10" fill="#38bdf8" opacity="${a}"/>`).join('')}</svg>${tl('Paler = light, darker = heavy')}</span>` : '')
    + `<span><i style="background:#94a3b8"></i>${tl('Wind')}</span><span><i class="dash"></i>${tl('Gusts')}</span>`
    + `<span class="lgopt"><svg viewBox="-6 -6 12 12" width="11" height="11" aria-hidden="true"><path d="${arrow}" class="w24dir"/></svg>${tl('Wind direction (points where it blows)')}</span><span class="lgopt"><i class="a" style="background:rgba(100,116,139,.45)"></i>${tl('Night')}</span></div>`;
  const left = o.multi ? `<div class="flex flex-wrap items-center gap-1.5">` + days.map(d => `<button type="button" class="btn" data-hd="${d}">${esc(dn(d))}</button>`).join('') + `</div>`   // ‹ › dropped (owner, 2026-12-02): the 2-3 day buttons already reach every hour
    : `<span class="text-sm font-semibold">${o.title}</span>`;
  const head = `<div class="flex flex-wrap items-center justify-between gap-2">${left}<span class="flex items-center gap-2"><span class="hvsrc m text-xs">${esc(srcName)}</span>${close}</span></div>`;
  host.innerHTML = head + `<div class="hvinfo">${key}<div class="hvread text-xs" aria-live="polite"></div></div>`
    + `<div class="hvscroll" tabindex="0" role="group" aria-label="${esc(tl(o.multi ? 'Hourly forecast for today and the next two days. Use the arrow keys to read each hour.' : 'Hourly forecast for this day. Use the arrow keys to read each hour.'))}"></div>`;
  const info = host.querySelector('.hvinfo'); info.style.height = info.firstChild.offsetHeight + 'px';   // fixed: the readout swaps with the key without moving anything
  const sc = host.querySelector('.hvscroll'), wide = innerWidth >= 640, vis = o.multi ? (wide ? 24 : 8) : (wide ? Math.max(6, n) : 8);
  const COL = Math.min(90, Math.max(24, sc.clientWidth / vis)), WD = n * COL, H = o.fixed ? Math.max(96, sc.clientHeight - 52) : 170;
  const X = ms => (ms - rows[0].ts) / 36e5 * COL, cx = i => (i + .5) * COL;   // a row's time is the start of its hour; its value is drawn mid-column
  const tTop = H < 140 ? 22 : 30, tBot = H * .56, pTop = H * .6, pBot = H * .76, wTop = H * .8, wBot = H - 6;
  const vs = rows.map(r => T(r.tF)), lo = Math.min(...vs), hi = Math.max(...vs), sp = (hi - lo) || 1, ty = v => tTop + 8 + (1 - (v - lo) / sp) * (tBot - tTop - 8);
  const ws = rows.map(r => r.mph == null ? null : W(r.mph)), gs = rows.map(r => r.gust == null ? null : W(r.gust));
  const wmax = Math.max(1e-9, ...ws.filter(v => v != null), ...gs.filter(v => v != null)), wy = v => wTop + (1 - v / wmax) * (wBot - wTop - 10);
  const step = COL >= 44 ? 1 : COL >= 30 ? 2 : 3, wd = U.w === 'm/s' ? 1 : 0, rd = U.t === 'C' ? 1 : 2;   // label every hour, 2nd or 3rd hour as the columns narrow
  // E: night shading and sunrise / sunset markers, from the same sun maths as the Astronomy card
  let night = '', sun = '';
  const dayMs = d => +UTCd(d) - tzOff(+UTCd(d)), ext = [...new Set([addD(days[0], -1), ...days, addD(days[days.length - 1], 1)])];
  const sunA = {}, sunDay = d => sunA[d] || (sunA[d] = astro(Math.round((UTCd(d) - today) / 864e5)));
  // midnight sun = up from solar midnight to solar midnight, polar night = set and risen at solar noon (dark right through); no markers on such days
  const sunOf = d => { const a = sunDay(d), h = a.pol ? a.len / 2 : null; return [dayMs(d) + (h == null ? a.rise : a.noon - h) * 6e4, dayMs(d) + (h == null ? a.set : a.noon + h) * 6e4]; };
  ext.forEach((d, i) => { if (i === ext.length - 1) return; const [, set] = sunOf(d), [rise] = sunOf(ext[i + 1]); const x1 = Math.max(0, X(set)), x2 = Math.min(WD, X(rise));
    if (x2 > x1 + 1) night += `<rect x="${x1.toFixed(1)}" y="0" width="${(x2 - x1).toFixed(1)}" height="${H}" class="hvnight"/>`; });
  days.filter(d => !sunDay(d).pol).forEach(d => sunOf(d).forEach((ms, j) => { const x = X(ms); if (x < 4 || x > WD - 4) return;
    sun += `<g transform="translate(${x.toFixed(1)} 11)" class="hvsun"><path d="M-6 2H6M-4 2A4 4 0 0 1 4 2"/><path d="${j ? 'M0 -7V-3M-2 -5L0 -3L2 -5' : 'M0 -3V-7M-2 -5L0 -7L2 -5'}"/></g>`
      + `<text x="${(x + 9).toFixed(1)}" y="14" font-size="9" fill="currentColor" opacity=".7">${locHM(ms)}</text>`; }));
  // B: temperature line + soft area, labels every hour (or every 2nd when narrow) and always on the highest and lowest
  const iHi = vs.indexOf(hi), iLo = vs.indexOf(lo);
  const line = vs.map((v, i) => (i ? 'L' : 'M') + cx(i).toFixed(1) + ' ' + ty(v).toFixed(1)).join('');
  let svg = night + `<path d="${line}L${cx(n - 1).toFixed(1)} ${tBot.toFixed(1)}L${cx(0).toFixed(1)} ${tBot.toFixed(1)}Z" class="hvarea"/><path d="${line}" fill="none" stroke="#fb923c" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>`
    + vs.map((v, i) => `<circle cx="${cx(i).toFixed(1)}" cy="${ty(v).toFixed(1)}" r="2.5" fill="#fb923c"/>` + (i % step === 0 || i === iHi || i === iLo ? `<text x="${cx(i).toFixed(1)}" y="${(ty(v) - 7).toFixed(1)}" text-anchor="middle" font-size="10" font-weight="700" fill="currentColor">${Math.round(v)}°</text>` : '')).join('');
  // B/D: chance of rain or snow, only where it is above 0 (snow in lilac)
  const bw = Math.min(18, COL * .55);
  svg += pdefs(pid) + rows.map((r, i) => { if (!r.pop) return '';
    const ty = ptype(r), sh = (ty === 'snow' ? PSNOW : PSHADE)[pint(r, ty)], h = r.pop / 100 * (pBot - pTop), y = pBot - h, x = cx(i) - bw / 2, zap = ty === 'thunder';
    return `<rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${bw.toFixed(1)}" height="${h.toFixed(1)}" rx="3" ${ty === 'snow' ? 'class="psn hvsnow"' : `fill="url(#${pid}-${ty})"`} fill-opacity="${sh}"${ty === 'frz' ? ' stroke="#ecfeff" stroke-width=".8" stroke-opacity=".9"' : ''}/>`
      + (ty === 'snow' ? snowFlakes(cx(i), y, pBot, bw, sh) : '')   // whole flakes centred on the bar
      + (zap ? `<path d="M${(cx(i) + 1.5).toFixed(1)} ${(y - 11).toFixed(1)}l-4 5.5h2.6l-1.2 4.5 4.2-5.6h-2.6z" fill="#fbbf24" stroke="rgba(15,23,42,.5)" stroke-width=".5"/>` : '')   // lightning flash on top
      + (i % step === 0 || r.pop >= 50 ? `<text x="${cx(i).toFixed(1)}" y="${(y - (zap ? 13 : 3)).toFixed(1)}" text-anchor="middle" font-size="9" fill="#38bdf8">${r.pop}%</text>` : ''); }).join('');
  svg += `<line x1="0" x2="${WD}" y1="${pBot.toFixed(1)}" y2="${pBot.toFixed(1)}" stroke="currentColor" stroke-opacity=".1"/>`;
  // B: wind and gusts, with direction arrows and speeds every 3 hours
  const path = a => { let d = '', pen = false; a.forEach((v, i) => { if (v == null) { pen = false; return; } d += (pen ? 'L' : 'M') + cx(i).toFixed(1) + ' ' + wy(v).toFixed(1); pen = true; }); return d; };
  const gd = path(gs), wl = path(ws);
  if (gd) svg += `<path d="${gd}" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="3 3" opacity=".6"/>`;
  if (wl) svg += `<path d="${wl}" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linejoin="round"/>`;
  svg += rows.map((r, i) => { const v = ws[i]; if (v == null || r.h % 3) return '';
    return (r.dir == null ? `<circle cx="${cx(i).toFixed(1)}" cy="${wy(v).toFixed(1)}" r="2" fill="#94a3b8"/>` : `<path d="${arrow}" transform="translate(${cx(i).toFixed(1)} ${(wy(v) - 9).toFixed(1)}) rotate(${((r.dir + 180) % 360).toFixed(0)})" class="w24dir"/>`)
      + `<text x="${cx(i).toFixed(1)}" y="${(wy(v) + 11).toFixed(1)}" text-anchor="middle" font-size="9" fill="currentColor" opacity=".8">${f(v, wd)}<tspan font-size="8" opacity=".7"> ${U.w}</tspan></text>`; }).join('');   // unit on every label (owner, 2026-12-02): the first one scrolls out of view
  // midnight lines, crosshair and the hit areas
  svg += rows.map((r, i) => r.h === 0 && i ? `<line x1="${(i * COL).toFixed(1)}" x2="${(i * COL).toFixed(1)}" y1="0" y2="${H}" stroke="currentColor" stroke-opacity=".22" stroke-dasharray="2 3"/>` : '').join('');
  svg += sun;   // sunrise / sunset marks on top
  svg += `<rect class="hvsel" y="0" width="${COL.toFixed(1)}" height="${H}" rx="6" style="display:none"/>`;
  const cols = rows.map((r, i) => { const nt = (() => { return sunAltAt((r.ts + 18e5 - dayMs(r.date)) / 6e4, sunDay(r.date)) < -.833; })();
    const isNow = i === 0 && r.ts <= Date.now() && Date.now() < r.ts + 36e5;   // only the hour we are in (not the first hour of tomorrow's sheet)
    return `<div class="hvcol${isNow ? ' hvnow' : ''}" style="width:${COL.toFixed(2)}px"><div class="m text-xs">${isNow ? tl('Now') : i % step === 0 ? lab(r.h) : '&nbsp;'}</div><i data-lucide="${icon(r.txt, nt)}" class="w-5 h-5 mx-auto mt-1"></i></div>`; }).join('');
  sc.innerHTML = `<div style="width:${WD.toFixed(1)}px"><div class="flex">${cols}</div><svg width="${WD.toFixed(1)}" height="${H.toFixed(0)}" viewBox="0 0 ${WD.toFixed(1)} ${H.toFixed(0)}" role="img" aria-label="${esc(tl('Hourly temperature, chance of precipitation and wind'))}">${svg}</svg></div>`;
  // C: crosshair + readout in the header (hover with a mouse, tap on a touch screen, arrow keys)
  const rdEl = host.querySelector('.hvread'), selR = sc.querySelector('.hvsel'), dirN = d => d == null ? '' : ` (${DIRN[Math.round(d / 22.5) % 16]})`;
  const read = r => `${o.multi ? dn(r.date) + ' ' : ''}${lab(r.h)} · ${wxShow(r.txt, r.code)} · ${Math.round(T(r.tF))}°${U.t} · ${r.pop == null ? '--' : r.pop + '%'}` + (r.pop > 0 ? ' ' + tl('{t}, {i}', { t:tl(PTYPES[ptype(r)][0]).toLowerCase(), i:tlc('pint', ['light', 'moderate', 'heavy'][pint(r, ptype(r))]) }) : '') + (r.snowIN > 0.04 ? tl(' · snow {v}', { v:U.t === 'C' ? (r.snowIN * 2.54).toFixed(1) + ' cm' : r.snowIN.toFixed(1) + ' in' }) : r.rainIn > 0 ? ` · ${f(R(r.rainIn), rd)} ${rainU()}` : '')
    + (r.mph == null ? '' : tl(' · wind {v}', { v:`${f(W(r.mph), wd)} ${U.w}` }) + dirN(r.dir)) + (r.gust == null ? '' : tl(', gust {v}', { v:f(W(r.gust), wd) }));
  const show = i => { st.sel = i;
    if (i < 0) { selR.style.display = 'none'; rdEl.textContent = ''; info.classList.remove('hot'); return; }
    selR.setAttribute('x', (i * COL).toFixed(1)); selR.style.display = ''; rdEl.textContent = read(rows[i]); info.classList.add('hot'); };
  const at = e => Math.max(0, Math.min(n - 1, Math.floor((e.clientX - sc.firstChild.getBoundingClientRect().left) / COL)));
  sc.onpointermove = e => { if (e.pointerType === 'mouse' && !st.pin) show(at(e)); };
  sc.onpointerleave = e => { if (e.pointerType === 'mouse' && !st.pin) show(-1); };
  sc.onclick = e => { const i = at(e); st.pin = !(st.pin && st.sel === i); show(st.pin ? i : -1); };   // tap / click pins an hour; again to let go
  sc.onkeydown = e => { const k = e.key; let i = st.sel < 0 ? -1 : st.sel;
    if (k === 'ArrowRight') i = Math.min(n - 1, i + 1); else if (k === 'ArrowLeft') i = Math.max(0, i - 1); else if (k === 'Home') i = 0; else if (k === 'End') i = n - 1; else if (k === 'Escape') i = -1; else return;
    e.preventDefault(); if (k === 'Escape' && st.sel >= 0) e.stopPropagation();   // Esc clears the hour first; a second Esc closes the sheet
    st.pin = i >= 0; show(i); if (i >= 0) { const x = i * COL; if (x < sc.scrollLeft || x + COL > sc.scrollLeft + sc.clientWidth) sc.scrollTo({ left:x - sc.clientWidth / 2, behavior:'smooth' }); } };
  // A: the day buttons jump to that day; the day of the hours in view stays highlighted (the last day once scrolled to the end)
  const mark = () => { st.sx = sc.scrollLeft; const end = sc.scrollLeft >= sc.scrollWidth - sc.clientWidth - 2;   // at the right end the LAST day is highlighted: its first hour can never reach the left edge
    const d = end ? rows[n - 1].date : rows[Math.min(n - 1, Math.floor((sc.scrollLeft + COL * .5) / COL))].date;
    host.querySelectorAll('[data-hd]').forEach(b => { const on = b.dataset.hd === d; b.classList.toggle('!bg-sky-500/30', on); b.setAttribute('aria-pressed', on); }); };
  sc.onscroll = mark;
  host.querySelectorAll('[data-hd]').forEach(b => b.onclick = () => { const i = rows.findIndex(r => r.date === b.dataset.hd); sc.scrollTo({ left:i <= 0 ? 0 : i * COL, behavior:'smooth' }); });
  sc.scrollLeft = st.sx; mark(); if (st.sel >= 0 && st.sel < n && st.pin) show(st.sel); else st.sel = -1;
}
/* 2 weeks: compact tiles in two rows of 7 on wider screens (.fc14g) and a one-line-per-day list with a low-to-high temperature bar on phones
   (.fc14l; 7 tiles across a phone would be unreadable). CSS shows one of the two. Week 2 is faded under a "less certain" label: forecasts
   8-14 days out change a lot. Days with hourly data (the first AH) still open the hourly sheet; the others are plain, with no arrow. */
function fc14(el) {
  const ds = aerisData.slice(0, 14), lo0 = Math.min(...ds.map(p => T(p.minTempF))), hi0 = Math.max(...ds.map(p => T(p.maxTempF))), sp = (hi0 - lo0) || 1;
  const wk = `<div class="fcwk m text-xs">${tl('Week 2 · less certain')}</div>`;
  const one = (p, i, list) => {
    const day = UTCd(p.dateTimeISO.slice(0, 10)).toLocaleDateString(lc('en-GB'), { weekday:'short', day:'numeric', timeZone:'UTC' });   // en-GB: "Wed 3" (en-US writes "3 Wed")
    const pop = p.pop == null ? '--' : p.pop + '%', can = i < AH, open = aSel === i, hi = Math.round(T(p.maxTempF)), lo = Math.round(T(p.minTempF));
    const snow = p.snowIN > 0.04, amt = snow ? `<i data-lucide="snowflake" class="w-3 h-3 inline-block align-middle"></i> ${U.t === 'C' ? (p.snowIN * 2.54).toFixed(1) + ' cm' : p.snowIN.toFixed(1) + ' in'}`
      : p.precipIN >= 0.01 ? `<i data-lucide="droplet" class="w-3 h-3 inline-block align-middle"></i> ${f(R(p.precipIN), U.t === 'C' ? 1 : 2)} ${rainU()}` : '';   // same rules as the 5-day tiles
    const tip = esc((wxShow(p.weatherPrimary, p.weatherPrimaryCoded) || tl('Forecast')) + '\n' + tl('Chance of precipitation: {v}', { v:pop }) + (p.precipIN ? '\n' + tl('Precipitation: {v}', { v:`${f(R(p.precipIN), U.t === 'C' ? 1 : 2)} ${rainU()}` }) : '') + (can ? '\n' + tl('Click for the hourly breakdown') : ''));
    const ic = `<i data-lucide="${icon(p.weatherPrimary || '', false)}" class="w-5 h-5${list ? '' : ' mx-auto my-1'}"></i>`, chev = can ? `<i data-lucide="chevron-down" class="w-3.5 h-3.5${list ? '' : ' mx-auto'} m"></i>` : (list ? '<span></span>' : '');
    const body = list
      ? `<span class="m text-xs">${day}</span>${ic}<span class="text-xs text-sky-400">${pop}</span><span class="m text-right">${lo}°</span><span class="fcbar"><i style="left:${((T(p.minTempF) - lo0) / sp * 100).toFixed(1)}%;right:${((hi0 - T(p.maxTempF)) / sp * 100).toFixed(1)}%"></i></span><b>${hi}°</b>${chev}`
      : `<div class="m text-xs">${day}</div>${ic}<div><b>${hi}°</b> <span class="m">${lo}°</span></div><div class="fcw">${esc(wxShow(p.weatherPrimary, p.weatherPrimaryCoded))}</div><div class="text-xs text-sky-400">${pop}</div>${amt ? `<div class="text-xs text-sky-400">${amt}</div>` : ''}${chev}`;
    const cls = `${list ? 'fcrw' : 'rounded-2xl py-1.5'} border ${i >= 7 ? 'fcl ' : ''}${open ? 'border-sky-400/60 bg-sky-500/20' : 'border-white/10 bg-white/5'}`;
    return (i === 7 ? wk : '') + (can ? `<button type="button" data-i="${i}" aria-expanded="${open}" title="${tip}" class="${cls} transition cursor-pointer${open ? '' : ' hover:bg-white/10'}">${body}</button>` : `<div title="${tip}" class="${cls}">${body}</div>`);
  };
  el.className = 'text-sm' + (aSel >= 0 ? ' fcopen' : '');   // hourly sheet open: on wide screens week 2 folds away and week 1 goes compact, as the 5-day tiles do
  el.innerHTML = `<div class="fc14g text-center">${ds.map((p, i) => one(p, i, false)).join('')}</div><div class="fc14l">${ds.map((p, i) => one(p, i, true)).join('')}</div>`;
}
$('aerish').addEventListener('click', e => { if (e.target.closest('[data-close]')) { aSel = -1; renderAeris(); } });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && aSel >= 0) { aSel = -1; renderAeris(); } });
$('aeris').addEventListener('click', e => { const b = e.target.closest('[data-i]'); if (!b) return; const i = +b.dataset.i; aSel = aSel === i ? -1 : i; renderAeris(); });

