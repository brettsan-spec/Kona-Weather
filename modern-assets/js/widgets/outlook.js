/* =============================================================================
   modern-assets/js/widgets/outlook.js
   LOAD ORDER: 11b (after widgets/forecast.js; added 23 Nov 2026, after the original 20 files)
   PURPOSE: "Outlook" strip in the Now widget: a rain line (station rain sensor + the hourly forecast), air quality and, only
            while thunder is plausible, lightning, and on cold or wintry days the road surface forecast for the user's road. Air quality, lightning and roads
            come from xweather.php (see that file for costs).
   DECLARES: XW, XW_AQ, hl, thunderGate, ncGate, roadGate, roadChip, rainLine, renderOutlook, outlookReset, xwLoad, xwTick
   NEEDS AT LOAD TIME: core.js ($), config.js (CFG)
   USES AT RUN TIME: core.js (num, str, toF, T, U, esc, wall, atHome, placeKey, placeQs, tl, tlc), i18n-early.js (LANG), config.js (CFG), forecast.js (hourly), hero-warnings.js (WARN), app.js (clock12), render.js (last)
   DOM IDs TOUCHED: outlook
   ============================================================================= */
const XW = { rd:null, rdAt:0, rdTry:0, nc:null, ncAt:0, ncTry:0, aq:null, aqAt:0, aqTry:0, lt:null, ltAt:0, ltTry:0, ltSeen:0, ltOff:false, html:'' };
const XW_AQ = { good:'Good', moderate:'Moderate', usg:'Unhealthy for sensitive groups', unhealthy:'Unhealthy', 'very unhealthy':'Very unhealthy', hazardous:'Hazardous' };
const hl = h => clock12 ? `${h % 12 || 12} ${h < 12 ? 'AM' : 'PM'}` : String(h).padStart(2, '0') + ':00';

/* Lightning is only polled while thunder is plausible (every call costs 10 accesses): thunder in the next 3 hourly periods,
   a JMA thunderstorm advisory (code 14), or strikes seen in the last 30 minutes. */
function thunderGate() {
  const rows = hourly && hourly.rows ? hourly.rows.slice(0, 3) : [];
  if (rows.some(r => /thunder|storm/i.test(r.txt || ''))) return true;
  if (typeof WARN !== 'undefined' && WARN.src === 'jma' && (WARN.codes.has('14') || WARN.codes.has(14))) return true;   // JMA warnings are Fujisato's
  return Date.now() - XW.ltSeen < 30 * 60e3;
}

/* The minute-by-minute nowcast (1 access per call) is only requested when rain is near: the station is wet, or the next two hourly
   periods show a 40% chance or more, or the last nowcast showed rain. It is then refreshed every 10 minutes. */
function ncGate() {
  const rate = typeof last !== 'undefined' && last ? num(last, 'rate') : null, rows = hourly && hourly.rows ? hourly.rows.slice(0, 2) : [];
  if (rate != null && rate > 0) return true;
  if (rows.some(r => r.pop != null && r.pop >= 40)) return true;
  return !!(XW.nc && XW.nc.ok && XW.nc.start && Date.now() / 1000 < (XW.nc.end || XW.nc.horizon || 0) + 900);
}

/* Road forecast (Xweather roadweather/conditions via xweather.php?a=roads, cost x5, server cache 30 min) is only requested on cold or wintry days,
   at most once an hour: air temperature at or below 6 C, snow/sleet in the next 12 hourly periods, a JMA winter advisory (heavy snow, wind and snow,
   low temperature, frost, snow accretion, blizzard), or the last answer showed slippery roads or a surface temperature of 3 C or lower. */
function roadGate() {
  if (!atHome()) return false;                                        // the road forecast is a station-only test
  const t = typeof last !== 'undefined' && last ? num(last, 'temp') : null, tF = t == null ? null : toF(t, str(last, 'tUnit') || 'F');
  if (tF != null && tF <= 42.8) return true;
  if (hourly && hourly.rows && hourly.rows.slice(0, 12).some(r => /snow|sleet|flurr|wintry|freezing|ice/i.test(r.txt || '') || r.snowIN > 0.04)) return true;
  if (typeof WARN !== 'undefined' && WARN.src === 'jma' && ['02', '06', '12', '13', '23', '24', '26', '36'].some(c => WARN.codes.has(c))) return true;
  return !!(XW.rd && XW.rd.ok && (XW.rd.slippery || (XW.rd.minTempC != null && XW.rd.minTempC <= 3)));
}

/* Road chip: "Icy roads from 22:00" when the model expects slush, snow or ice, otherwise the current surface state and the coming low. */
function roadChip() {
  const d = XW.rd; if (!d || !d.ok || Date.now() - XW.rdAt > 3 * 3600e3) return null;
  const nowS = Date.now() / 1000, rows = (d.periods || []).filter(p => p[0] >= nowS - 1800), jh = ts => hl(wall(ts * 1000).getUTCHours());
  if (!rows.length) return null;
  const bad = rows.find(p => p[1] === 'SLUSH' || p[1] === 'SNOW' || p[1] === 'ICE'), disp = c => Math.round(T(c * 9 / 5 + 32));
  const lo = rows.reduce((m, p) => p[2] != null && (m == null || p[2] < m[2]) ? p : m, null);
  const tip = tl('Road surface forecast for your chosen road, next 24 h (Xweather).') + ' ' + (lo ? tl('Lowest surface temperature {v} around {h}.', { v:`${disp(lo[2])}°${U.t}`, h:jh(lo[0]) }) + ' ' : '') + tl('Dry, moist, wet, slush, snow or ice are modelled states, not observations.');
  if (bad) {
    const word = tl({ ICE:'Icy roads', SNOW:'Snow on roads', SLUSH:'Slush on roads' }[bad[1]]), ic = bad[1] === 'ICE' ? 'thermometer-snowflake' : bad[1] === 'SNOW' ? 'snowflake' : 'cloud-snow';
    return { icon:ic, warn:true, title:tip, text:bad[0] <= nowS + 1800 ? tl('{w} now', { w:word }) : tl('{w} from {h}', { w:word, h:jh(bad[0]) }) };
  }
  const cond = (rows[0][1] || '').toLowerCase();
  return { icon:'car', warn:false, title:tip, text:tl('Roads {c}', { c:tlc('road', cond) }) + (lo ? tl(' · low {v}', { v:`${disp(lo[2])}°${U.t}` }) : '') };
}

/* Rain line. "Now" comes from the station's rain sensor, "in the next hour" from the Xweather minute-by-minute nowcast when we have a
   fresh one, and "later" from the hourly forecast (pop >= 50%). */
function rainLine(d) {
  const rows = hourly && hourly.src !== 'unavailable' && hourly.rows ? hourly.rows.slice(0, 12) : [], wet = r => r.pop != null && r.pop >= 50;
  const i0 = rows.findIndex(wet), rate = num(d, 'rate'), stationWet = rate != null && rate > 0;
  const nc = XW.nc && XW.nc.ok && Date.now() - XW.ncAt < 15 * 60e3 ? XW.nc : null, t = Date.now() / 1000, mins = ts => Math.max(1, Math.round((ts - t) / 60));
  const ncWet = !!(nc && nc.start != null && nc.start <= t + 30 && (nc.end == null || nc.end > t));
  const snow = (nc && nc.snow) || (i0 >= 0 && /snow|flurr|sleet|wintry/i.test(rows[i0].txt || '')), word = snow ? 'Snow' : (nc && nc.peakMmh < 0.5 && nc.start != null ? 'Drizzle' : 'Rain'), icon = snow ? 'snowflake' : 'cloud-rain';
  const amt = nc && nc.totalMm >= 0.3 ? ' ' + tl('Expected in the next hour: {a}, peak {b}/h.', { a:`${f(R(nc.totalMm / 25.4), U.t === 'C' ? 1 : 2)} ${rainU()}`, b:`${f(R(nc.peakMmh / 25.4), U.t === 'C' ? 1 : 2)} ${rainU()}` }) : '';
  const title = tl(atHome() ? 'Station rain sensor for "now"' : 'Model estimate for "now"') + tl('; Xweather minute-by-minute nowcast for the next hour') + (nc ? '' : tl(' (not requested while no rain is near)')) + tl('; the hourly forecast (chance of precipitation 50% or more) for later.') + amt;
  const W1 = tl(word), wl = LANG === 'en' ? word.toLowerCase() : W1;   // the word on its own / inside a sentence
  if (stationWet || ncWet) {
    const i1 = i0 === 0 && !nc ? rows.findIndex((r, i) => i > 0 && !wet(r)) : -1;
    const tail = ncWet ? (nc.end ? tl(' · eases in ~{n} min', { n:mins(nc.end) }) : tl(' · lasting past the hour')) : (i1 > 0 ? tl(' · easing about {h}', { h:hl(rows[i1].h) }) : '');
    return { icon, text:tl(snow ? 'Snowing now' : word === 'Drizzle' ? 'Drizzling now' : 'Raining now') + tail, title };
  }
  if (nc && nc.start != null && nc.start > t) {
    const m = mins(nc.start), len = nc.end ? mins(nc.end) - m : 0;
    return { icon, text:tl('{w} in ~{n} min', { w:W1, n:m }) + (nc.end ? (len > 0 ? tl(' · about {n} min', { n:len }) : '') : tl(' · lasting past the hour')), title };
  }
  const iL = nc ? rows.findIndex((r, i) => i > 0 && wet(r)) : i0;       // with a nowcast the current hour is already covered, so look further ahead
  const later = iL > 0 ? tl(' · {w} likely from {h} ({p}%)', { w:wl, h:hl(rows[iL].h), p:rows[iL].pop }) : '';
  if (nc) return { icon:iL > 0 ? icon : 'umbrella', text:tl('No rain in the next hour') + later, title };       // the nowcast overrules an hourly "likely this hour"
  if (i0 === 0) return { icon, text:tl('{w} likely this hour ({p}%)', { w:W1, p:rows[0].pop }), title };
  if (i0 > 0) return { icon, text:tl('{w} likely from {h} ({p}%)', { w:W1, h:hl(rows[i0].h), p:rows[i0].pop }), title };
  if (rows.length >= 6) return { icon:'umbrella', text:tl('No rain expected for {n} h', { n:rows.length }), title };
  return null;
}

function renderOutlook(d) {
  const el = $('outlook'); if (!el) return;
  const chips = [], r = rainLine(d || last);
  if (r) chips.push(`<span class="chip" title="${esc(r.title)}"><i data-lucide="${r.icon}" class="w-3.5 h-3.5"></i>${esc(r.text)}</span>`);
  const rc = roadChip();
  if (rc) chips.push(`<span class="chip"${rc.warn ? ' style="color:#facc15"' : ''} title="${esc(rc.title)}"><i data-lucide="${rc.icon}" class="w-3.5 h-3.5"></i>${esc(rc.text)}</span>`);
  const a = XW.aq;
  if (a && a.aqi != null && Date.now() - XW.aqAt < 4 * 3600e3) {
    const cat = tlc('aq', XW_AQ[String(a.category).toLowerCase()] || a.category);
    const tip = tl('Air quality (modelled, {s}): AQI {n}', { s:a.src || 'Xweather', n:a.aqi }) + (a.pm25 != null ? `, PM2.5 ${Math.round(a.pm25)} µg/m³` : '') + (a.pm10 != null ? `, PM10 ${Math.round(a.pm10)} µg/m³` : '') + (a.o3 != null ? tl(', ozone {n} ppb', { n:Math.round(a.o3) }) : '');
    chips.push(`<span class="chip" title="${esc(tip)}"><span class="w-2 h-2 rounded-full" style="background:#${esc(a.color || '9ca3af')}"></span>${esc(tl('Air quality {n} · {c}', { n:a.aqi, c:cat }))}</span>`);
  }
  const L = XW.lt;
  if (!XW.ltOff && L && L.ok && Date.now() - XW.ltAt < 15 * 60e3) {
    const km = U.w === 'mph' ? 'mi' : 'km';
    if (L.count > 0 && L.nearest) {
      const dist = U.w === 'mph' ? L.nearest.mi : L.nearest.km;   // Xweather's own miles / km, rounded to whole units (strikes are located to a few hundred metres); under 1 reads "under 1 mi" / "under 1 km", not "0 mi" (owner, 2026-12-03)
      chips.push(`<span class="chip" style="color:#facc15" title="${esc(tl('Closest lightning strike in the last 5 minutes within 50 km (Xweather)'))}"><i data-lucide="zap" class="w-3.5 h-3.5"></i>${esc(tl('Lightning {d} {dir}', { d:dist == null ? '' : dist < 1 ? tl('under {d}', { d:'1 ' + km }) : Math.round(dist) + ' ' + km, dir:L.nearest.dir || '' }))}</span>`);
    // The search is 50 km (xweather.php); in miles that is 31.07, shown as "about 30 mi" because "31 mi" read as an odd choice (owner, 2026-12-03)
    } else if (thunderGate()) chips.push(`<span class="chip" title="${esc(tl('Thunder is possible, so lightning is being watched (checked every 5 minutes)'))}"><i data-lucide="zap" class="w-3.5 h-3.5"></i>${esc(U.w === 'mph' ? tl('No lightning within about {d}', { d:'30 mi' }) : tl('No lightning within {d}', { d:'50 km' }))}</span>`);
  }
  const html = chips.join('');
  if (html === XW.html) return;
  XW.html = html; el.innerHTML = html; el.style.display = html ? '' : 'none'; lucide.createIcons();
}

// After a place switch: forget the old place's chips so they are fetched again for the new one
function outlookReset() { Object.assign(XW, { rd:null, rdAt:0, rdTry:0, nc:null, ncAt:0, ncTry:0, aq:null, aqAt:0, aqTry:0, lt:null, ltAt:0, ltTry:0, ltSeen:0, html:'' }); }
async function xwLoad(a) {
  try {
    // Visitor place: air quality from Open-Meteo (wx.php, free), nowcast and lightning from Xweather for the place
    const key = placeKey(), u = a === 'aq' && !atHome() ? `${CFG.wx}?a=aq${placeQs()}` : CFG.xw + '?a=' + a + placeQs();
    const r = await fetch(u, { cache:'no-store', signal:AbortSignal.timeout ? AbortSignal.timeout(10000) : undefined });
    if (!r.ok) throw 0;
    const j = await r.json();
    if (key !== placeKey()) return;
    if (a === 'aq') { if (j.ok) { XW.aq = j; XW.aqAt = Date.now(); } }
    else if (a === 'nowcast') { if (j.ok) { XW.nc = j; XW.ncAt = Date.now(); } }
    else if (a === 'roads') { if (j.ok) { XW.rd = j; XW.rdAt = Date.now(); } }
    else { XW.lt = j; if (j.ok) { XW.ltAt = Date.now(); if (j.count > 0) XW.ltSeen = Date.now(); } else if (j.reason === 'denied') XW.ltOff = true; }   // plan has no lightning: stop asking
  } catch (e) { /* proxy missing or unreachable: the strip simply omits this chip */ }
  renderOutlook(last);
}
function xwTick() {
  if (!CFG.xw || document.hidden) return;
  const now = Date.now();
  if (now - XW.aqAt > 3600e3 && now - XW.aqTry > 600e3) { XW.aqTry = now; xwLoad('aq'); }
  if (ncGate() && now - XW.ncTry > 600e3) { XW.ncTry = now; xwLoad('nowcast'); }
  if (roadGate() && now - XW.rdTry > 3600e3) { XW.rdTry = now; xwLoad('roads'); }
  if (!XW.ltOff && thunderGate() && now - XW.ltTry > 300e3) { XW.ltTry = now; xwLoad('lightning'); }
}
setTimeout(xwTick, 3000); setInterval(xwTick, 60000);
