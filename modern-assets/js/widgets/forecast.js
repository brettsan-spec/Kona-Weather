/* =============================================================================
   modern-assets/js/widgets/forecast.js
   LOAD ORDER: 11 of 21   (after widgets/astronomy.js)
   PURPOSE: Forecast & radar card: Aeris forecast cards (5 days or 2 weeks, switch #fcsw) and the hourly overlay (Aeris, with Open-Meteo fallback).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (21): aerisData, hourly, aSel, aShown, aKey, aStamp, hStamp, AH, FCLEN, HV, loadAeris, wmo, loadHourly, aClosedH, renderForecastText, wxShow, renderAeris, fc14, hrBody, fcHourly, hrTap
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
   USES AT RUN TIME (from other files):
      core.js: $, R, T, U, UTCd, W, esc, f, rainU, locToday, atHome, placeKey, placeQs, tl, lc, I18N, LANG, mkTabs, store
      config.js: CFG
      app.js: clock12
      shared/weather-icon.js: icon
      widgets/astronomy.js: astro
      widgets/wind-rose.js: DIRN (direction names in the Hourly view readout)
   DOM IDs TOUCHED: aeris, aerish, fchead, fcrow, fcsw, forecast, radarwrap
   ============================================================================= */
/* ================= AERISWEATHER 5-DAY FORECAST + HOURLY BREAKDOWN =================
   The first three day cards (today and the next two days) are buttons: click one to open its hours, click again to close.
   Hourly data is requested from your aeris.php proxy with ?filter=1hr&limit=96. If the proxy ignores those parameters
   (it returns daily periods again), the page falls back to Open-Meteo's free hourly forecast. */
let aerisData = null, hourly = null, aSel = -1, aShown = -1, aKey = '', aStamp = 0, hStamp = 0;
const AH = 3;
/* Forecast view (owner's requests 2026-12-02): 'hr' = hourly (next 48 h), 'd5' = the 5 tiles, 'd14' = 2 weeks (aeris.php / wx.php?a=daily send
   14 days for the same single request). The page always opens on 5 days and the choice is NOT remembered (owner's choice). */
let FCLEN = 'd5';
store.set('fclen', '');   // forget the choice older versions saved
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
        rows = ps.map(p => ({ ts:Date.parse(p.dateTimeISO), date:p.dateTimeISO.slice(0, 10), h:+p.dateTimeISO.slice(11, 13), tF:p.tempF, pop:p.pop, txt:p.weatherPrimary || '', code:p.weatherPrimaryCoded || '', mph:p.windSpeedMPH, gust:p.windGustMPH, dir:p.windDirDEG ?? null, rainIn:p.precipIN, snowIN:p.snowIN }));
        src = 'Xweather';
      }
    } catch (e) { /* fall through to Open-Meteo */ }
  }
  if (!rows) {
    try {
      const u = atHome() ? CFG.ext + '?a=hourly' : `${CFG.wx}?a=hourly${placeQs()}`;   // Open-Meteo (extdata.php for the station, wx.php for a place)
      const oj = await (await fetch(u)).json(), h = oj.hourly, oOff = (oj.utc_offset_seconds || 0) * 1000;   // its times are local wall clock without a zone
      rows = h.time.map((t, i) => ({ ts:Date.parse(t + ':00Z') - oOff, date:t.slice(0, 10), h:+t.slice(11, 13), tF:h.temperature_2m[i], pop:h.precipitation_probability ? h.precipitation_probability[i] : null, txt:wmo(h.weather_code[i]), mph:h.wind_speed_10m[i], gust:h.wind_gusts_10m ? h.wind_gusts_10m[i] : null, dir:h.wind_direction_10m ? h.wind_direction_10m[i] : null, rainIn:h.precipitation[i] }));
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
  const key = [U.t, U.w, aStamp, hStamp, aSel, clock12, FCLEN, atHome()].join('|');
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
    if (hp.parentNode !== wrap) { wrap.appendChild(hp); ['top', 'left', 'right', 'bottom'].forEach(k => hp.style[k] = ''); }
    if (aSel < 0) wrap.style.height = '';   // aClosedH is measured at the end, once the icons have their size
    else if (aClosedH) wrap.style.height = `calc(16rem + ${Math.max(0, aClosedH - ael.offsetHeight)}px)`;
  }
  if (aSel < 0 || !aerisData[aSel]) { hp.hidden = true; hp.innerHTML = ''; aShown = -1; }
  else {
    const p = aerisData[aSel], date = p.dateTimeISO.slice(0, 10), rows = hourly ? hourly.rows.filter(r => r.date === date) : [];
    const title = UTCd(date).toLocaleDateString(lc('en-US'), { weekday:'long', month:'short', day:'numeric', timeZone:'UTC' });
    let body = hrBody(rows, 86, false);
    hp.hidden = false;
    hp.innerHTML = `<div class="sheet${aShown !== aSel ? ' sheet-in' : ''} h-full rounded-2xl border border-white/10 p-3 flex flex-col gap-2 min-w-0"><div class="flex justify-between items-center gap-2"><span class="text-sm font-semibold">${tl('{d} · hourly', { d:title })}</span><span class="flex items-center gap-2"><span class="m text-xs">${hourly && hourly.src !== 'unavailable' ? hourly.src : ''}</span><button type="button" class="btn !px-2" data-close aria-label="${tl('Close hourly forecast')}">✕</button></span></div>${body}</div>`;
    aShown = aSel;
    if (long) {   // wide screens: under the compact week-1 row; phones: over the week-2 rows of the list (never shorter than 15 rem)
      const sb = sec.getBoundingClientRect(), g = sec.querySelector('.fc14g'), lb = sec.querySelector('.fc14l .fcwk'), pad = 20;
      const top = g && g.offsetParent ? g.getBoundingClientRect().bottom - sb.top + 10 : Math.max(0, Math.min(lb ? lb.getBoundingClientRect().top - sb.top : 0, sb.height - pad - 240));
      Object.assign(hp.style, { top:top + 'px', left:pad + 'px', right:pad + 'px', bottom:pad + 'px' });
    }
  }
  lucide.createIcons();
  if (!noRadar && aSel < 0 && aerisData.length) aClosedH = ael.offsetHeight;   // 5-day tiles, closed, icons drawn: the 2-week view and the open sheet size themselves from this
}
addEventListener('resize', () => { if ((aSel >= 0 && FCLEN === 'd14') || FCLEN === 'hr') { aKey = ''; renderAeris(); } });   // keep the sheet over week 2 / the hourly chart's size when the layout changes   // keep the sheet over week 2 when the layout changes
/* Hourly chart (temperature line, chance-of-rain bars, wind and gusts, tap an hour for its values), shared by the day sheet (one day, 86 px)
   and the Hourly view (next 48 hours, taller, day names and midnight lines; owner's request 2026-12-02). H = chart height in px. */
function hrBody(rows, H, days) {
  const AS = {}, night = r => { const a = AS[r.date] || (AS[r.date] = astro(Math.round((UTCd(r.date) - UTCd(locToday())) / 864e5))), mid = (r.h + .5) * 60; return mid < a.rise || mid > a.set; };
  const wd = U.w === 'm/s' ? 1 : 0, rd = U.t === 'C' ? 1 : 2, k = H / 86;   // k stretches every height of the 86 px design
  const lab = h => clock12 ? tl(h < 12 ? '{h} AM' : '{h} PM', { h:h % 12 || 12 }) : String(h).padStart(2, '0') + ':00';
  const COL = 58, n = rows.length, vs = rows.map(r => T(r.tF)), lo = Math.min(...vs), hi = Math.max(...vs), sp = (hi - lo) || 1;
  const cx = i => (i + .5) * COL, cy = v => 14 + (1 - (v - lo) / sp) * 20 * k;
  const ws = rows.map(r => r.mph == null ? null : W(r.mph)), gs = rows.map(r => r.gust == null ? null : W(r.gust));
  const wmax = Math.max(1e-9, ...ws.filter(v => v != null), ...gs.filter(v => v != null)), wy = v => 60 * k + (1 - v / wmax) * 13 * k;   // wind band: one shared scale for wind and gust, 0 at the bottom, strongest gust at the top
  const path = (a, close) => { let d = '', pen = false; a.forEach((v, i) => { if (v == null) { pen = false; return; } d += (pen ? 'L' : 'M') + cx(i).toFixed(1) + ' ' + wy(v).toFixed(1); pen = true; }); return d; };
  const snowV = r => U.t === 'C' ? (r.snowIN * 2.54).toFixed(1) + ' cm' : r.snowIN.toFixed(1) + ' in';
  const lineFor = r => `${lab(r.h)} · ${wxShow(r.txt, r.code)} · ${Math.round(T(r.tF))}°${U.t} · ${r.pop == null ? '--' : r.pop + '%'}` + (r.rainIn > 0 ? ` · ${f(R(r.rainIn), rd)} ${rainU()}` : '') + (r.snowIN > 0.04 ? tl(' · snow {v}', { v:snowV(r) }) : '') + (r.mph == null ? '' : tl(' · wind {v}', { v:`${f(W(r.mph), wd)} ${U.w}` })) + (r.gust == null ? '' : tl(', gust {v}', { v:f(W(r.gust), wd) }));
  const tipFor = r => esc(`${lab(r.h)} · ${wxShow(r.txt, r.code)}\n` + tl('Temperature: {v}', { v:`${Math.round(T(r.tF))}°${U.t}` }) + '\n' + tl('Chance of precipitation: {v}', { v:r.pop == null ? '--' : r.pop + '%' }) + (r.rainIn > 0 ? '\n' + tl('Precipitation: {v}', { v:`${f(R(r.rainIn), rd)} ${rainU()}` }) : '') + (r.snowIN > 0.04 ? '\n' + tl('Snowfall: {v}', { v:snowV(r) }) : '') + (r.mph == null ? '' : '\n' + tl('Wind: {v}', { v:`${f(W(r.mph), wd)} ${U.w}` })) + (r.gust == null ? '' : tl(', gust {v}', { v:f(W(r.gust), wd) })));
  let body;
  if (!n) body = `<div class="m text-sm flex-1 flex items-center justify-center text-center">${tl(!hourly ? 'Loading hourly forecast…' : hourly.src === 'unavailable' ? 'Hourly forecast unavailable right now.' : '' + (days ? 'No hourly forecast available.' : 'No hourly data left for this day.'))}</div>`;
  else {
    const bars = rows.map((r, i) => r.pop ? `<rect x="${(cx(i) - 9).toFixed(1)}" y="${(56 * k - r.pop / 100 * 18 * k).toFixed(1)}" width="18" height="${(r.pop / 100 * 18 * k).toFixed(1)}" rx="3" fill="#38bdf8" opacity=".4"/>` : '').join('');
    const line = `<path d="M${rows.map((r, i) => cx(i).toFixed(1) + ' ' + cy(vs[i]).toFixed(1)).join('L')}" fill="none" stroke="#fb923c" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>`;
    const dots = rows.map((r, i) => `<circle cx="${cx(i).toFixed(1)}" cy="${cy(vs[i]).toFixed(1)}" r="3" fill="#fb923c"/><text x="${cx(i).toFixed(1)}" y="${(cy(vs[i]) - 7).toFixed(1)}" text-anchor="middle" font-size="10" font-weight="700" fill="currentColor">${Math.round(vs[i])}°</text>`).join('');
    const gd = path(gs), wd2 = path(ws);                      // gust: faint dashed line above the grey wind line; a gap in the data breaks the line
    const wline = (gd ? `<path d="${gd}" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="3 3" opacity=".6" stroke-linecap="round"/>` : '') + (wd2 ? `<path d="${wd2}" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>` : '')
      + ws.map((v, i) => v == null ? '' : `<circle cx="${cx(i).toFixed(1)}" cy="${wy(v).toFixed(1)}" r="2" fill="#94a3b8"/>` + (rows[i].h % 3 === 0 ? `<text x="${cx(i).toFixed(1)}" y="${(wy(v) + 11).toFixed(1)}" text-anchor="middle" font-size="9" fill="currentColor" opacity=".8">${f(v, wd)}</text>` : '')).join('');
    const hover = rows.map((r, i) => `<rect data-hr="${i}" data-line="${esc(lineFor(r))}" x="${i * COL}" y="0" width="${COL}" height="${H}" fill="transparent"><title>${tipFor(r)}</title></rect>`).join('');
    const sel = rows.map((r, i) => `<rect data-hc="${i}" x="${i * COL + 2}" y="0" width="${COL - 4}" height="${H}" rx="6" fill="currentColor" opacity="0"/>`).join('');
    const dayLab = (r, i) => !days ? '' : `<div class="m text-xs font-semibold" style="height:1rem">${i === 0 || r.h === 0 ? UTCd(r.date).toLocaleDateString(lc('en-GB'), { weekday:'short', day:'numeric', timeZone:'UTC' }) : ''}</div>`;   // multi-day view: the day's name over its first hour
    const head = rows.map((r, i) => `<div style="width:${COL}px" class="text-center cursor-pointer${days && r.h === 0 && i ? ' hrday' : ''}" data-hr="${i}" data-line="${esc(lineFor(r))}" title="${tipFor(r)}">${dayLab(r, i)}<div class="m text-xs">${lab(r.h)}</div><i data-lucide="${icon(r.txt, night(r))}" class="w-5 h-5 mx-auto mt-1"></i></div>`).join('');
    const mids = days ? rows.map((r, i) => r.h === 0 && i ? `<line x1="${i * COL}" x2="${i * COL}" y1="0" y2="${H}" stroke="currentColor" stroke-opacity=".18" stroke-dasharray="2 3"/>` : '').join('') : '';   // midnight lines
    const foot = rows.map(r => `<div style="width:${COL}px" class="text-center cursor-pointer" data-hr="${rows.indexOf(r)}" data-line="${esc(lineFor(r))}" title="${tipFor(r)}"><div class="text-xs text-sky-400">${r.pop == null ? '–' : r.pop + '%'}</div>${r.rainIn >= 0.004 && !(r.snowIN > 0.04) ? `<div class="text-xs text-sky-400">${f(R(r.rainIn), rd)}</div>` : ''}</div>`).join('');
    body = `<div class="overflow-x-auto min-w-0" style="scrollbar-width:thin"><div style="width:${n * COL}px"><div class="flex">${head}</div><svg width="${n * COL}" height="${H}" viewBox="0 0 ${n * COL} ${H}" role="img" aria-label="${tl('Hourly temperature, chance of precipitation and wind')}">${mids}${sel}${bars}${line}${dots}${wline}${hover}</svg><div class="flex">${foot}</div></div></div>`
         + `<div class="m text-xs"><span data-leg>${tl('Orange line: temperature (°{t}) · blue bars and % : chance of precipitation · small number under it: expected rain ({r}) · grey line and numbers (every 3 h): wind ({w}, own scale) · dashed: gusts · tap or hover an hour for all values', { t:U.t, r:rainU(), w:U.w })}</span><span data-rd class="text-sm" style="color:var(--fg)" hidden></span></div>`;
  }
  return body;
}
/* Hourly view (owner's requests 2026-12-02, redesigned the same day after a UI/UX review): the next 48 hours in the radar's space.
   A: the columns fit the screen (24 hours on a computer, 8 on a phone), with ‹ › and Today / Tomorrow / … buttons to jump; the day button
      of the hours in view stays highlighted, so the day is always shown. B: temperature gets the top half (line + soft area), the chance of
      rain or snow a middle band (only where it is above 0), wind and gusts the bottom band with direction arrows every 3 h (pointing where
      the wind blows, like the Last 24 hours chart). C: the short colour key and the crosshair + readout in the header, as in Last 24 hours;
      ←/→/Home/End/Esc on the keyboard. D: "Now" on the first hour, no 0 % labels, the source as the title. E: night is shaded and sunrise /
      sunset are marked at their exact times. Drawn in two passes: the empty panel first, so the chart can be sized to the space it gets. */
const HV = { sel:-1, sx:0, pin:false };
function fcHourly(el) {
  const now = Date.now(), rows = hourly ? hourly.rows.filter(r => r.ts + 36e5 > now).slice(0, 48) : [];
  el.className = 'text-sm fchr';
  const box = c => `<div class="hvp rounded-2xl border border-white/10 bg-white/5 p-3 flex flex-col gap-2 min-w-0 h-full">${c}</div>`;
  if (!rows.length) { el.innerHTML = box(`<div class="m text-sm flex-1 flex items-center justify-center text-center py-8">${tl(!hourly ? 'Loading hourly forecast…' : hourly.src === 'unavailable' ? 'Hourly forecast unavailable right now.' : 'No hourly forecast available.')}</div>`); return; }
  const old = el.querySelector('.hvscroll'); if (old) HV.sx = old.scrollLeft;
  const n = rows.length, days = [...new Set(rows.map(r => r.date))], today = UTCd(locToday());
  const dn = d => { const k = Math.round((UTCd(d) - today) / 864e5); return k === 0 ? tl('Today') : k === 1 ? tl('Tomorrow') : UTCd(d).toLocaleDateString(lc('en-GB'), { weekday:'short', day:'numeric', timeZone:'UTC' }); };
  const lab = h => clock12 ? tl(h < 12 ? '{h} AM' : '{h} PM', { h:h % 12 || 12 }) : String(h).padStart(2, '0') + ':00';
  const arrow = 'M0 -6L4 -1H1.3V6H-1.3V-1H-4Z';   // same arrow as the Last 24 hours wind chart
  const key = `<div class="lg24 hvkey"><span><i style="background:#fb923c"></i>${tl('Temperature')}</span><span><i class="a" style="background:#38bdf8"></i>${tl('Chance of rain or snow')}</span>`
    + `<span><i style="background:#94a3b8"></i>${tl('Wind')}</span><span><i class="dash"></i>${tl('Gusts')}</span>`
    + `<span class="lgopt"><svg viewBox="-6 -6 12 12" width="11" height="11" aria-hidden="true"><path d="${arrow}" class="w24dir"/></svg>${tl('Wind direction (points where it blows)')}</span><span class="lgopt"><i class="a" style="background:rgba(100,116,139,.45)"></i>${tl('Night')}</span></div>`;
  const head = `<div class="flex flex-wrap items-center justify-between gap-2"><div class="flex flex-wrap items-center gap-1.5"><button type="button" class="btn !px-2" data-hv="-1" aria-label="${esc(tl('Earlier hours'))}">‹</button>`
    + days.map(d => `<button type="button" class="btn" data-hd="${d}">${esc(dn(d))}</button>`).join('') + `<button type="button" class="btn !px-2" data-hv="1" aria-label="${esc(tl('Later hours'))}">›</button></div>`
    + `<span class="hvread m text-xs" aria-live="polite">${esc(hourly.src)}</span></div>`;
  const sec = el.closest('section'); sec.classList.add('fc2w'); $('radarwrap').hidden = true; el.style.setProperty('--fch', ((aClosedH || 136) + 12 + 256) + 'px');   // the card's size must be set BEFORE measuring (renderAeris sets it again afterwards)
  el.innerHTML = box(head + key + `<div class="hvscroll" tabindex="0" role="group" aria-label="${esc(tl('Hourly forecast for the next 48 hours. Use the arrow keys to read each hour.'))}"></div>`);
  const sc = el.querySelector('.hvscroll'), wide = innerWidth >= 640, vis = wide ? 24 : 8;
  const COL = Math.max(24, sc.clientWidth / vis), WD = n * COL, H = Math.max(150, wide ? sc.clientHeight - 52 : 170);
  const X = ms => (ms - rows[0].ts) / 36e5 * COL, cx = i => (i + .5) * COL;   // a row's time is the start of its hour; its value is drawn mid-column
  const tTop = 30, tBot = H * .56, pTop = H * .6, pBot = H * .76, wTop = H * .8, wBot = H - 6;
  const vs = rows.map(r => T(r.tF)), lo = Math.min(...vs), hi = Math.max(...vs), sp = (hi - lo) || 1, ty = v => tTop + 8 + (1 - (v - lo) / sp) * (tBot - tTop - 8);
  const ws = rows.map(r => r.mph == null ? null : W(r.mph)), gs = rows.map(r => r.gust == null ? null : W(r.gust));
  const wmax = Math.max(1e-9, ...ws.filter(v => v != null), ...gs.filter(v => v != null)), wy = v => wTop + (1 - v / wmax) * (wBot - wTop - 10);
  const step = COL >= 44 ? 1 : COL >= 30 ? 2 : 3, wd = U.w === 'm/s' ? 1 : 0, rd = U.t === 'C' ? 1 : 2;   // label every hour, 2nd or 3rd hour as the columns narrow
  // E: night shading and sunrise / sunset markers, from the same sun maths as the Astronomy card
  let night = '', sun = '';
  const dayMs = d => +UTCd(d) - tzOff(+UTCd(d)), ext = [...new Set([addD(days[0], -1), ...days, addD(days[days.length - 1], 1)])];
  const sunOf = d => { const a = astro(Math.round((UTCd(d) - today) / 864e5)); return [dayMs(d) + a.rise * 6e4, dayMs(d) + a.set * 6e4]; };
  ext.forEach((d, i) => { if (i === ext.length - 1) return; const [, set] = sunOf(d), [rise] = sunOf(ext[i + 1]); const x1 = Math.max(0, X(set)), x2 = Math.min(WD, X(rise));
    if (x2 > x1) night += `<rect x="${x1.toFixed(1)}" y="0" width="${(x2 - x1).toFixed(1)}" height="${H}" class="hvnight"/>`; });
  days.forEach(d => sunOf(d).forEach((ms, j) => { const x = X(ms); if (x < 4 || x > WD - 4) return;
    sun += `<g transform="translate(${x.toFixed(1)} 11)" class="hvsun"><path d="M-6 2H6M-4 2A4 4 0 0 1 4 2"/><path d="${j ? 'M0 -7V-3M-2 -5L0 -3L2 -5' : 'M0 -3V-7M-2 -5L0 -7L2 -5'}"/></g>`
      + `<text x="${(x + 9).toFixed(1)}" y="14" font-size="9" fill="currentColor" opacity=".7">${locHM(ms)}</text>`; }));
  // B: temperature line + soft area, labels every hour (or every 2nd when narrow) and always on the highest and lowest
  const iHi = vs.indexOf(hi), iLo = vs.indexOf(lo);
  const line = vs.map((v, i) => (i ? 'L' : 'M') + cx(i).toFixed(1) + ' ' + ty(v).toFixed(1)).join('');
  let svg = night + `<path d="${line}L${cx(n - 1).toFixed(1)} ${tBot.toFixed(1)}L${cx(0).toFixed(1)} ${tBot.toFixed(1)}Z" class="hvarea"/><path d="${line}" fill="none" stroke="#fb923c" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>`
    + vs.map((v, i) => `<circle cx="${cx(i).toFixed(1)}" cy="${ty(v).toFixed(1)}" r="2.5" fill="#fb923c"/>` + (i % step === 0 || i === iHi || i === iLo ? `<text x="${cx(i).toFixed(1)}" y="${(ty(v) - 7).toFixed(1)}" text-anchor="middle" font-size="10" font-weight="700" fill="currentColor">${Math.round(v)}°</text>` : '')).join('');
  // B/D: chance of rain or snow, only where it is above 0 (snow in lilac)
  const bw = Math.min(18, COL * .55);
  svg += rows.map((r, i) => !r.pop ? '' : `<rect x="${(cx(i) - bw / 2).toFixed(1)}" y="${(pBot - r.pop / 100 * (pBot - pTop)).toFixed(1)}" width="${bw.toFixed(1)}" height="${(r.pop / 100 * (pBot - pTop)).toFixed(1)}" rx="3" fill="${r.snowIN > 0.04 ? '#a5b4fc' : '#38bdf8'}" opacity=".55"/>`
    + (i % step === 0 || r.pop >= 50 ? `<text x="${cx(i).toFixed(1)}" y="${(pBot - r.pop / 100 * (pBot - pTop) - 3).toFixed(1)}" text-anchor="middle" font-size="9" fill="#38bdf8">${r.pop}%</text>` : '')).join('');
  svg += `<line x1="0" x2="${WD}" y1="${pBot.toFixed(1)}" y2="${pBot.toFixed(1)}" stroke="currentColor" stroke-opacity=".1"/>`;
  // B: wind and gusts, with direction arrows and speeds every 3 hours
  const path = a => { let d = '', pen = false; a.forEach((v, i) => { if (v == null) { pen = false; return; } d += (pen ? 'L' : 'M') + cx(i).toFixed(1) + ' ' + wy(v).toFixed(1); pen = true; }); return d; };
  const gd = path(gs), wl = path(ws);
  if (gd) svg += `<path d="${gd}" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="3 3" opacity=".6"/>`;
  if (wl) svg += `<path d="${wl}" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linejoin="round"/>`;
  svg += rows.map((r, i) => { const v = ws[i]; if (v == null || r.h % 3) return '';
    return (r.dir == null ? `<circle cx="${cx(i).toFixed(1)}" cy="${wy(v).toFixed(1)}" r="2" fill="#94a3b8"/>` : `<path d="${arrow}" transform="translate(${cx(i).toFixed(1)} ${(wy(v) - 9).toFixed(1)}) rotate(${((r.dir + 180) % 360).toFixed(0)})" class="w24dir"/>`)
      + `<text x="${cx(i).toFixed(1)}" y="${(wy(v) + 11).toFixed(1)}" text-anchor="middle" font-size="9" fill="currentColor" opacity=".8">${f(v, wd)}</text>`; }).join('');
  // midnight lines, crosshair and the hit areas
  svg += rows.map((r, i) => r.h === 0 && i ? `<line x1="${(i * COL).toFixed(1)}" x2="${(i * COL).toFixed(1)}" y1="0" y2="${H}" stroke="currentColor" stroke-opacity=".22" stroke-dasharray="2 3"/>` : '').join('');
  svg += sun;   // sunrise / sunset marks on top
  svg += `<rect class="hvsel" y="0" width="${COL.toFixed(1)}" height="${H}" rx="6" style="display:none"/>`;
  const cols = rows.map((r, i) => { const nt = (() => { const [rise, set] = sunOf(r.date), mid = r.ts + 18e5; return mid < rise || mid > set; })();
    return `<div class="hvcol${i === 0 ? ' hvnow' : ''}" style="width:${COL.toFixed(2)}px"><div class="m text-xs">${i === 0 ? tl('Now') : i % step === 0 ? lab(r.h) : '&nbsp;'}</div><i data-lucide="${icon(r.txt, nt)}" class="w-5 h-5 mx-auto mt-1"></i></div>`; }).join('');
  sc.innerHTML = `<div style="width:${WD.toFixed(1)}px"><div class="flex">${cols}</div><svg width="${WD.toFixed(1)}" height="${H.toFixed(0)}" viewBox="0 0 ${WD.toFixed(1)} ${H.toFixed(0)}" role="img" aria-label="${esc(tl('Hourly temperature, chance of precipitation and wind'))}">${svg}</svg></div>`;
  // C: crosshair + readout in the header (hover with a mouse, tap on a touch screen, arrow keys)
  const rdEl = el.querySelector('.hvread'), selR = sc.querySelector('.hvsel'), dirN = d => d == null ? '' : ` (${DIRN[Math.round(d / 22.5) % 16]})`;
  const read = r => `${dn(r.date)} ${lab(r.h)} · ${wxShow(r.txt, r.code)} · ${Math.round(T(r.tF))}°${U.t} · ${r.pop == null ? '--' : r.pop + '%'}` + (r.snowIN > 0.04 ? tl(' · snow {v}', { v:U.t === 'C' ? (r.snowIN * 2.54).toFixed(1) + ' cm' : r.snowIN.toFixed(1) + ' in' }) : r.rainIn > 0 ? ` · ${f(R(r.rainIn), rd)} ${rainU()}` : '')
    + (r.mph == null ? '' : tl(' · wind {v}', { v:`${f(W(r.mph), wd)} ${U.w}` }) + dirN(r.dir)) + (r.gust == null ? '' : tl(', gust {v}', { v:f(W(r.gust), wd) }));
  const show = i => { HV.sel = i;
    if (i < 0) { selR.style.display = 'none'; rdEl.textContent = hourly.src; rdEl.classList.remove('hot'); return; }
    selR.setAttribute('x', (i * COL).toFixed(1)); selR.style.display = ''; rdEl.textContent = read(rows[i]); rdEl.classList.add('hot'); };
  const at = e => Math.max(0, Math.min(n - 1, Math.floor((e.clientX - sc.firstChild.getBoundingClientRect().left) / COL)));
  sc.onpointermove = e => { if (e.pointerType === 'mouse' && !HV.pin) show(at(e)); };
  sc.onpointerleave = e => { if (e.pointerType === 'mouse' && !HV.pin) show(-1); };
  sc.onclick = e => { const i = at(e); HV.pin = !(HV.pin && HV.sel === i); show(HV.pin ? i : -1); };   // tap / click pins an hour; again to let go
  sc.onkeydown = e => { const k = e.key; let i = HV.sel < 0 ? -1 : HV.sel;
    if (k === 'ArrowRight') i = Math.min(n - 1, i + 1); else if (k === 'ArrowLeft') i = Math.max(0, i - 1); else if (k === 'Home') i = 0; else if (k === 'End') i = n - 1; else if (k === 'Escape') i = -1; else return;
    e.preventDefault(); HV.pin = i >= 0; show(i); if (i >= 0) { const x = i * COL; if (x < sc.scrollLeft || x + COL > sc.scrollLeft + sc.clientWidth) sc.scrollTo({ left:x - sc.clientWidth / 2, behavior:'smooth' }); } };
  // A: ‹ › move a screenful; the day buttons jump to that day; the day of the hours in view stays highlighted
  const mark = () => { HV.sx = sc.scrollLeft; const d = rows[Math.min(n - 1, Math.floor((sc.scrollLeft + COL * .5) / COL))].date;
    el.querySelectorAll('[data-hd]').forEach(b => { const on = b.dataset.hd === d; b.classList.toggle('!bg-sky-500/30', on); b.setAttribute('aria-pressed', on); }); };
  sc.onscroll = mark;
  el.querySelectorAll('[data-hv]').forEach(b => b.onclick = () => sc.scrollBy({ left:+b.dataset.hv * COL * (vis - 2), behavior:'smooth' }));
  el.querySelectorAll('[data-hd]').forEach(b => b.onclick = () => { const i = rows.findIndex(r => r.date === b.dataset.hd); sc.scrollTo({ left:i <= 0 ? 0 : i * COL, behavior:'smooth' }); });
  sc.scrollLeft = HV.sx; mark(); if (HV.sel >= 0 && HV.sel < n && HV.pin) show(HV.sel); else HV.sel = -1;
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
/* Tap (or click) an hour to read all its values on the legend line; tap it again to go back to the legend. Updates the DOM in place so the sideways scroll position is kept. */
function hrTap(e, sh) {   // tap (or click) an hour: its values replace the legend line; tap again for the legend
  const hr = e.target.closest('[data-hr]'); if (!hr) return false;
  { const i = hr.dataset.hr, rd = sh.querySelector('[data-rd]'), lg = sh.querySelector('[data-leg]'), was = rd.dataset.i === i && !rd.hidden;
    sh.querySelectorAll('[data-hc]').forEach(x => x.setAttribute('opacity', !was && x.dataset.hc === i ? '.12' : '0'));
    rd.dataset.i = was ? '' : i; rd.hidden = was; lg.hidden = !was; if (!was) rd.textContent = hr.dataset.line;
    return true; } }
$('aerish').addEventListener('click', e => { if (hrTap(e, $('aerish'))) return; if (e.target.closest('[data-close]')) { aSel = -1; renderAeris(); } });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && aSel >= 0) { aSel = -1; renderAeris(); } });
$('aeris').addEventListener('click', e => { if (hrTap(e, $('aeris'))) return; const b = e.target.closest('[data-i]'); if (!b) return; const i = +b.dataset.i; aSel = aSel === i ? -1 : i; renderAeris(); });

