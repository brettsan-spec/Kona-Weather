/* =============================================================================
   modern-assets/js/widgets/forecast.js
   LOAD ORDER: 11 of 21   (after widgets/astronomy.js)
   PURPOSE: Forecast & radar card: Aeris 5-day forecast cards and the hourly overlay (Aeris, with Open-Meteo fallback).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (15): aerisData, hourly, aSel, aShown, aKey, aStamp, hStamp, AH, loadAeris, wmo, loadHourly, aClosedH, renderForecastText, wxShow, renderAeris
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
   USES AT RUN TIME (from other files):
      core.js: $, R, T, U, UTCd, W, esc, f, rainU, locToday, atHome, placeKey, placeQs, tl, lc, I18N, LANG
      config.js: CFG
      app.js: clock12
      shared/weather-icon.js: icon
      widgets/astronomy.js: astro
   DOM IDs TOUCHED: aeris, aerish, forecast, radarwrap
   ============================================================================= */
/* ================= AERISWEATHER 5-DAY FORECAST + HOURLY BREAKDOWN =================
   The first three day cards (today and the next two days) are buttons: click one to open its hours, click again to close.
   Hourly data is requested from your aeris.php proxy with ?filter=1hr&limit=96. If the proxy ignores those parameters
   (it returns daily periods again), the page falls back to Open-Meteo's free hourly forecast. */
let aerisData = null, hourly = null, aSel = -1, aShown = -1, aKey = '', aStamp = 0, hStamp = 0;
const AH = 3;
async function loadAeris() {
  const el = $('aeris');
  if (!CFG.aeris) { el.className = 'm text-xs'; el.textContent = 'Aeris forecast: set CFG.aeris to your proxy URL.'; return; }
  const key = placeKey();
  try {
    // Visitor place: Xweather for that place (visitors' share of the allowance); when that is refused, Open-Meteo's free daily forecast
    const u = atHome() ? CFG.aeris : `${CFG.aeris}?${placeQs().slice(1)}`;
    let j = await (await fetch(u)).json();
    if (!j.success && !atHome()) j = await (await fetch(`${CFG.wx}?a=daily${placeQs()}`)).json();
    if (key !== placeKey()) return;                                   // the place changed meanwhile
    if (!j.success) throw 0;
    aerisData = j.response[0].periods; aStamp++;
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
  if (CFG.aeris) {
    try {
      const u = CFG.aeris + (CFG.aeris.includes('?') ? '&' : '?') + 'filter=1hr&limit=96' + placeQs();
      const j = await (await fetch(u)).json(), ps = j.success && j.response && j.response[0] && j.response[0].periods;
      if (ps && ps.length > 24 && Date.parse(ps[1].dateTimeISO) - Date.parse(ps[0].dateTimeISO) <= 36e5 * 1.5) {
        rows = ps.map(p => ({ ts:Date.parse(p.dateTimeISO), date:p.dateTimeISO.slice(0, 10), h:+p.dateTimeISO.slice(11, 13), tF:p.tempF, pop:p.pop, txt:p.weatherPrimary || '', code:p.weatherPrimaryCoded || '', mph:p.windSpeedMPH, gust:p.windGustMPH, rainIn:p.precipIN, snowIN:p.snowIN }));
        src = 'AerisWeather';
      }
    } catch (e) { /* fall through to Open-Meteo */ }
  }
  if (!rows) {
    try {
      const u = atHome() ? CFG.ext + '?a=hourly' : `${CFG.wx}?a=hourly${placeQs()}`;   // Open-Meteo (extdata.php for the station, wx.php for a place)
      const oj = await (await fetch(u)).json(), h = oj.hourly, oOff = (oj.utc_offset_seconds || 0) * 1000;   // its times are local wall clock without a zone
      rows = h.time.map((t, i) => ({ ts:Date.parse(t + ':00Z') - oOff, date:t.slice(0, 10), h:+t.slice(11, 13), tF:h.temperature_2m[i], pop:h.precipitation_probability ? h.precipitation_probability[i] : null, txt:wmo(h.weather_code[i]), mph:h.wind_speed_10m[i], gust:h.wind_gusts_10m ? h.wind_gusts_10m[i] : null, rainIn:h.precipitation[i] }));
      src = 'Open-Meteo';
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
function renderForecastText(d) { set('forecast', LANG === 'en' ? str(d, 'forecast') : str(d, 'forecast').split(/(?<=\.)\s+/).map(s => tl(s)).join(LANG === 'ja' || LANG === 'zh' ? '' : ' ')); }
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
  const key = [U.t, U.w, aStamp, hStamp, aSel, clock12].join('|');
  if (key === aKey) return; aKey = key;                          // render() runs every poll; only rebuild when something changed
  const el = $('aeris'); el.className = 'grid grid-cols-5 gap-2 text-center text-sm';
  el.innerHTML = aerisData.map((p, i) => {
    const day = UTCd(p.dateTimeISO.slice(0, 10)).toLocaleDateString(lc('en-US'), { weekday:'short', timeZone:'UTC' });   // the forecast's own local date, so no time-zone shift
    const pop = p.pop == null ? '--' : p.pop + '%', open = aSel === i, can = i < AH;
    const snowTxt = p.snowIN > 0.04 ? (U.t === 'C' ? (p.snowIN * 2.54).toFixed(1) + ' cm' : p.snowIN.toFixed(1) + ' in') : '';   // snowfall shows only on days with snow
    const rainTxt = !snowTxt && p.precipIN >= 0.01 ? `${f(R(p.precipIN), U.t === 'C' ? 1 : 2)} ${rainU()}` : '';   // rain amount shows on rain days; on snow days the model's figure is the snow's water content, so only snowfall is shown
    const tip = esc((wxShow(p.weatherPrimary, p.weatherPrimaryCoded) || tl('Forecast')) + '\n' + tl('Chance of precipitation: {v}', { v:pop }) + (snowTxt ? '\n' + tl('Snowfall: {v}', { v:snowTxt }) : '') + (p.precipIN ? '\n' + tl('Precipitation: {v}', { v:`${f(R(p.precipIN), U.t === 'C' ? 1 : 2)} ${rainU()}` }) : '') + (can ? '\n' + tl('Click for the hourly breakdown') : ''));
    const sm = aSel >= 0, py = sm ? 'py-1' : 'py-2';        // while an hourly sheet is open the cards shrink to day, icon and high/low, and the sheet gets the room
    const body = `<div class="m text-xs">${day}</div><i data-lucide="${icon(p.weatherPrimary || '', false)}" class="w-6 h-6 mx-auto my-1.5"></i><div><b>${Math.round(T(p.maxTempF))}°</b> <span class="m">${Math.round(T(p.minTempF))}°</span></div>` + (sm ? '' : `<div class="text-xs text-sky-400">${pop}</div>`) + (!sm && snowTxt ? `<div class="text-xs text-sky-400"><i data-lucide="snowflake" class="w-3.5 h-3.5 inline-block align-middle"></i> ${snowTxt}</div>` : '') + (!sm && rainTxt ? `<div class="text-xs text-sky-400"><i data-lucide="droplet" class="w-3.5 h-3.5 inline-block align-middle"></i> ${rainTxt}</div>` : '') + (can && !sm ? `<i data-lucide="chevron-down" class="w-3.5 h-3.5 mx-auto m"></i>` : '');
    return can ? `<button type="button" data-i="${i}" aria-expanded="${open}" title="${tip}" class="rounded-2xl border ${py} transition cursor-pointer ${open ? 'border-sky-400/60 bg-sky-500/20' : 'border-white/10 bg-white/5 hover:bg-white/10'}">${body}</button>`
               : `<div title="${tip}" class="rounded-2xl border border-white/10 bg-white/5 ${py}">${body}</div>`;
  }).join('');

  /* The radar box is 16 rem tall. When the cards shrink, the box grows by exactly the height they gave up, so the page height stays the same. */
  const wrap = $('radarwrap'), ael = $('aeris');
  if (aSel < 0) { wrap.style.height = ''; aClosedH = ael.offsetHeight; }
  else if (aClosedH) wrap.style.height = `calc(16rem + ${Math.max(0, aClosedH - ael.offsetHeight)}px)`;
  const hp = $('aerish');
  if (aSel < 0 || !aerisData[aSel]) { hp.hidden = true; hp.innerHTML = ''; aShown = -1; }
  else {
    const p = aerisData[aSel], date = p.dateTimeISO.slice(0, 10), rows = hourly ? hourly.rows.filter(r => r.date === date) : [];
    const a = astro(Math.round((UTCd(date) - UTCd(locToday())) / 864e5)), wd = U.w === 'm/s' ? 1 : 0, rd = U.t === 'C' ? 1 : 2;
    const title = UTCd(date).toLocaleDateString(lc('en-US'), { weekday:'long', month:'short', day:'numeric', timeZone:'UTC' });
    const lab = h => clock12 ? tl(h < 12 ? '{h} AM' : '{h} PM', { h:h % 12 || 12 }) : String(h).padStart(2, '0') + ':00';
    const COL = 58, n = rows.length, vs = rows.map(r => T(r.tF)), lo = Math.min(...vs), hi = Math.max(...vs), sp = (hi - lo) || 1;
    const cx = i => (i + .5) * COL, cy = v => 14 + (1 - (v - lo) / sp) * 20;
    const ws = rows.map(r => r.mph == null ? null : W(r.mph)), gs = rows.map(r => r.gust == null ? null : W(r.gust));
    const wmax = Math.max(1e-9, ...ws.filter(v => v != null), ...gs.filter(v => v != null)), wy = v => 60 + (1 - v / wmax) * 13;   // wind band: one shared scale for wind and gust, 0 at the bottom, strongest gust at the top
    const path = (a, close) => { let d = '', pen = false; a.forEach((v, i) => { if (v == null) { pen = false; return; } d += (pen ? 'L' : 'M') + cx(i).toFixed(1) + ' ' + wy(v).toFixed(1); pen = true; }); return d; };
    const snowV = r => U.t === 'C' ? (r.snowIN * 2.54).toFixed(1) + ' cm' : r.snowIN.toFixed(1) + ' in';
    const lineFor = r => `${lab(r.h)} · ${wxShow(r.txt, r.code)} · ${Math.round(T(r.tF))}°${U.t} · ${r.pop == null ? '--' : r.pop + '%'}` + (r.rainIn > 0 ? ` · ${f(R(r.rainIn), rd)} ${rainU()}` : '') + (r.snowIN > 0.04 ? tl(' · snow {v}', { v:snowV(r) }) : '') + (r.mph == null ? '' : tl(' · wind {v}', { v:`${f(W(r.mph), wd)} ${U.w}` })) + (r.gust == null ? '' : tl(', gust {v}', { v:f(W(r.gust), wd) }));
    const tipFor = r => esc(`${lab(r.h)} · ${wxShow(r.txt, r.code)}\n` + tl('Temperature: {v}', { v:`${Math.round(T(r.tF))}°${U.t}` }) + '\n' + tl('Chance of precipitation: {v}', { v:r.pop == null ? '--' : r.pop + '%' }) + (r.rainIn > 0 ? '\n' + tl('Precipitation: {v}', { v:`${f(R(r.rainIn), rd)} ${rainU()}` }) : '') + (r.snowIN > 0.04 ? '\n' + tl('Snowfall: {v}', { v:snowV(r) }) : '') + (r.mph == null ? '' : '\n' + tl('Wind: {v}', { v:`${f(W(r.mph), wd)} ${U.w}` })) + (r.gust == null ? '' : tl(', gust {v}', { v:f(W(r.gust), wd) })));
    let body;
    if (!n) body = `<div class="m text-sm flex-1 flex items-center justify-center text-center">${tl(!hourly ? 'Loading hourly forecast…' : hourly.src === 'unavailable' ? 'Hourly forecast unavailable right now.' : 'No hourly data left for this day.')}</div>`;
    else {
      const bars = rows.map((r, i) => r.pop ? `<rect x="${(cx(i) - 9).toFixed(1)}" y="${(56 - r.pop / 100 * 18).toFixed(1)}" width="18" height="${(r.pop / 100 * 18).toFixed(1)}" rx="3" fill="#38bdf8" opacity=".4"/>` : '').join('');
      const line = `<path d="M${rows.map((r, i) => cx(i).toFixed(1) + ' ' + cy(vs[i]).toFixed(1)).join('L')}" fill="none" stroke="#fb923c" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>`;
      const dots = rows.map((r, i) => `<circle cx="${cx(i).toFixed(1)}" cy="${cy(vs[i]).toFixed(1)}" r="3" fill="#fb923c"/><text x="${cx(i).toFixed(1)}" y="${(cy(vs[i]) - 7).toFixed(1)}" text-anchor="middle" font-size="10" font-weight="700" fill="currentColor">${Math.round(vs[i])}°</text>`).join('');
      const gd = path(gs), wd2 = path(ws);                      // gust: faint dashed line above the grey wind line; a gap in the data breaks the line
      const wline = (gd ? `<path d="${gd}" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="3 3" opacity=".6" stroke-linecap="round"/>` : '') + (wd2 ? `<path d="${wd2}" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>` : '')
        + ws.map((v, i) => v == null ? '' : `<circle cx="${cx(i).toFixed(1)}" cy="${wy(v).toFixed(1)}" r="2" fill="#94a3b8"/>` + (rows[i].h % 3 === 0 ? `<text x="${cx(i).toFixed(1)}" y="${(wy(v) + 11).toFixed(1)}" text-anchor="middle" font-size="9" fill="currentColor" opacity=".8">${f(v, wd)}</text>` : '')).join('');
      const hover = rows.map((r, i) => `<rect data-hr="${i}" data-line="${esc(lineFor(r))}" x="${i * COL}" y="0" width="${COL}" height="86" fill="transparent"><title>${tipFor(r)}</title></rect>`).join('');
      const sel = rows.map((r, i) => `<rect data-hc="${i}" x="${i * COL + 2}" y="0" width="${COL - 4}" height="86" rx="6" fill="currentColor" opacity="0"/>`).join('');
      const head = rows.map(r => { const mid = (r.h + .5) * 60, night = mid < a.rise || mid > a.set; return `<div style="width:${COL}px" class="text-center cursor-pointer" data-hr="${rows.indexOf(r)}" data-line="${esc(lineFor(r))}" title="${tipFor(r)}"><div class="m text-xs">${lab(r.h)}</div><i data-lucide="${icon(r.txt, night)}" class="w-5 h-5 mx-auto mt-1"></i></div>`; }).join('');
      const foot = rows.map(r => `<div style="width:${COL}px" class="text-center cursor-pointer" data-hr="${rows.indexOf(r)}" data-line="${esc(lineFor(r))}" title="${tipFor(r)}"><div class="text-xs text-sky-400">${r.pop == null ? '–' : r.pop + '%'}</div>${r.rainIn >= 0.004 && !(r.snowIN > 0.04) ? `<div class="text-xs text-sky-400">${f(R(r.rainIn), rd)}</div>` : ''}</div>`).join('');
      body = `<div class="overflow-x-auto min-w-0" style="scrollbar-width:thin"><div style="width:${n * COL}px"><div class="flex">${head}</div><svg width="${n * COL}" height="86" viewBox="0 0 ${n * COL} 86" role="img" aria-label="${tl('Hourly temperature, chance of precipitation and wind')}">${sel}${bars}${line}${dots}${wline}${hover}</svg><div class="flex">${foot}</div></div></div>`
           + `<div class="m text-xs"><span data-leg>${tl('Orange line: temperature (°{t}) · blue bars and % : chance of precipitation · small number under it: expected rain ({r}) · grey line and numbers (every 3 h): wind ({w}, own scale) · dashed: gusts · tap or hover an hour for all values', { t:U.t, r:rainU(), w:U.w })}</span><span data-rd class="text-sm" style="color:var(--fg)" hidden></span></div>`;
    }
    hp.hidden = false;
    hp.innerHTML = `<div class="sheet${aShown !== aSel ? ' sheet-in' : ''} h-full rounded-2xl border border-white/10 p-3 flex flex-col gap-2 min-w-0"><div class="flex justify-between items-center gap-2"><span class="text-sm font-semibold">${tl('{d} · hourly', { d:title })}</span><span class="flex items-center gap-2"><span class="m text-xs">${hourly && hourly.src !== 'unavailable' ? hourly.src : ''}</span><button type="button" class="btn !px-2" data-close aria-label="${tl('Close hourly forecast')}">✕</button></span></div>${body}</div>`;
    aShown = aSel;
  }
  lucide.createIcons();
}
/* Tap (or click) an hour to read all its values on the legend line; tap it again to go back to the legend. Updates the DOM in place so the sideways scroll position is kept. */
$('aerish').addEventListener('click', e => {
  const hr = e.target.closest('[data-hr]');
  if (hr) {
    const i = hr.dataset.hr, sh = $('aerish'), rd = sh.querySelector('[data-rd]'), lg = sh.querySelector('[data-leg]'), was = rd.dataset.i === i && !rd.hidden;
    sh.querySelectorAll('[data-hc]').forEach(x => x.setAttribute('opacity', !was && x.dataset.hc === i ? '.12' : '0'));
    rd.dataset.i = was ? '' : i; rd.hidden = was; lg.hidden = !was; if (!was) rd.textContent = hr.dataset.line;
    return;
  } if (e.target.closest('[data-close]')) { aSel = -1; renderAeris(); } });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && aSel >= 0) { aSel = -1; renderAeris(); } });
$('aeris').addEventListener('click', e => { const b = e.target.closest('[data-i]'); if (!b) return; const i = +b.dataset.i; aSel = aSel === i ? -1 : i; renderAeris(); });

