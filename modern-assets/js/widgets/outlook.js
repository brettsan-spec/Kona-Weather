/* =============================================================================
   modern-assets/js/widgets/outlook.js
   LOAD ORDER: 11b (after widgets/forecast.js; added 23 Nov 2026, after the original 20 files)
   PURPOSE: "Outlook" strip in the Now widget: a rain line (station rain sensor + the hourly forecast), air quality and, only
            while thunder is plausible, lightning, and on cold or wintry days the road surface forecast for the user's road. Air quality, lightning and roads
            come from xweather.php (see that file for costs).
   DECLARES: XW, LT_IDS, XW_AQ, hl, ltSlots, ltText, thunderGate, ncGate, roadGate, roadChip, meteorChip, rainLine, renderOutlook, outlookReset, xwLoad, xwTick
   NEEDS AT LOAD TIME: core.js ($), config.js (CFG)
   USES AT RUN TIME: core.js (num, str, toF, T, U, esc, set, locHM, wall, atHome, isHome, xwOn, placeKey, placeQs, posQs, tl, tlc), i18n-early.js (LANG), config.js (CFG, LOC), astronomy.js (astro, meteorInfo), hero-sky.js (precipElse, precipKind, condHint, SKY, SKYW: the Now card waiting for the nowcast), forecast.js (hourly), hero-warnings.js (WARN), app.js (clock12), render.js (last, render), lightning-map.js (LM, lmPlace, lmRender), chip-maps.js (cpSync), fire-chip.js (fireChip)
   DOM IDs TOUCHED: outlook, ltn5, lthr, ltday, ltchip, aqchip, rdchip, frchip, frac, frpc
   ============================================================================= */
const XW = { rd:null, rdAt:0, rdTry:0, nc:null, ncAt:0, ncTry:0, ncDone:false, aq:null, aqAt:0, aqTry:0, lt:null, ltAt:0, ltTry:0, ltSeen:0, ltOff:false, ty:null, tyAt:0, tyTry:0, html:'' };
const LT_IDS = ['ltn5', 'lthr', 'ltday', 'frac', 'frpc'];   // lightning counts and a wildfire's size / containment inside the chips: written with set() so they flash (kept across chip rebuilds)
const XW_AQ = { good:'Good', moderate:'Moderate', usg:'Unhealthy for sensitive groups', unhealthy:'Unhealthy', 'very unhealthy':'Very unhealthy', hazardous:'Hazardous' };
const hl = h => clock12 ? `${h % 12 || 12} ${h < 12 ? 'AM' : 'PM'}` : String(h).padStart(2, '0') + ':00';

/* A translated sentence with live numbers in it: each {slot} named in ids becomes an empty <span id> that set() fills afterwards,
   so the numbers flash when they change and word order can still differ per language. */
function ltSlots(s, ids) {
  const vars = {}; Object.keys(ids).forEach((k, i) => { vars[k] = '\u0001' + i + '\u0002'; });
  return esc(tl(s, vars)).replace(/\u0001(\d+)\u0002/g, (m, i) => `<span id="${Object.values(ids)[i]}"></span>`);
}
// .chip is a flex box with a gap, so loose text and number spans became separate items with wide gaps around the numbers (owner's
// screenshot 2026-12-03): the chip's whole text goes in one span
function ltText(html) { return `<span>${html}</span>`; }

/* Lightning is only polled while thunder is plausible (every call costs 10 accesses): thunder in the next 3 hourly periods,
   a JMA thunderstorm advisory (code 14), or strikes seen in the last 30 minutes. */
function thunderGate() {
  const rows = hourly && hourly.rows ? hourly.rows.slice(0, 3) : [];
  if (rows.some(r => /thunder|storm/i.test(r.txt || ''))) return true;
  if (isHome() && typeof WARN !== 'undefined' && WARN.src === 'jma' && (WARN.codes.has('14') || WARN.codes.has(14))) return true;   // home only: an advisory often lasts all day, and each look at a visitor's place costs 10 accesses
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
  // Falling now, and what: the same evidence and the same rule as the headline (hero-sky.js precipElse, precipKind), so the two never disagree (2027-01-01)
  const ex = precipElse(), temp = num(d, 'temp'), tF = temp == null ? 50 : toF(temp, str(d, 'tUnit') || 'F'), hint = condHint(str(d, 'forecast'));
  const PW = { snow:['Snow', 'snowflake', 'Snowing now'], sleet:['Sleet', 'cloud-snow', 'Sleet'], frz:['Freezing rain', 'cloud-hail', 'Freezing rain'], hail:['Hail', 'cloud-hail', 'Hail'] };
  if (stationWet || ex) {
    const k = precipKind(tF, hint, stationWet ? toIn(rate, str(d, 'rUnit') || 'in') : ex.mmh / 25.4, stationWet, !!(ex && ex.snow)), pw = PW[k.type];
    const i1 = i0 === 0 && !nc ? rows.findIndex((r, i) => i > 0 && !wet(r)) : -1;
    const tail = ncWet ? (nc.end ? tl(' · eases in ~{n} min', { n:mins(nc.end) }) : tl(' · lasting past the hour')) : (i1 > 0 ? tl(' · easing about {h}', { h:hl(rows[i1].h) }) : '');
    return { icon:pw ? pw[1] : 'cloud-rain', text:tl(pw ? pw[2] : k.fine ? 'Drizzling now' : 'Raining now') + tail, title };
  }
  if (nc && nc.start != null && nc.start > t) {
    const m = mins(nc.start), len = nc.end ? mins(nc.end) - m : 0;
    const pw = PW[precipKind(tF, hint, (nc.peakMmh || 0) / 25.4, false, !!nc.snow).type];   // the word it will have when it starts
    return { icon:pw ? pw[1] : 'cloud-rain', text:tl('{w} in ~{n} min', { w:pw ? tl(pw[0]) : tl(snow ? 'Rain' : word), n:m }) + (nc.end ? (len > 0 ? tl(' · about {n} min', { n:len }) : '') : tl(' · lasting past the hour')), title };
  }
  const iL = nc ? rows.findIndex((r, i) => i > 0 && wet(r)) : i0;       // with a nowcast the current hour is already covered, so look further ahead
  const later = iL > 0 ? tl(' · {w} likely from {h} ({p}%)', { w:wl, h:hl(rows[iL].h), p:rows[iL].pop }) : '';
  if (nc) return { icon:iL > 0 ? icon : 'umbrella', text:tl('No rain in the next hour') + later, title };       // the nowcast overrules an hourly "likely this hour"
  if (i0 === 0) return { icon, text:tl('{w} likely this hour ({p}%)', { w:W1, p:rows[0].pop }), title };
  if (i0 > 0) return { icon, text:tl('{w} likely from {h} ({p}%)', { w:W1, h:hl(rows[i0].h), p:rows[i0].pop }), title };
  if (rows.length >= 6) return { icon:'umbrella', text:tl('No rain expected for {n} h', { n:rows.length }), title };
  return null;
}

/* Meteor shower chip (owner's request 2026-12-06): at night at the place shown (LOC), while a shower is active and this hemisphere can see it
   (meteorInfo() in astronomy.js: rough rate from a dark place today = ZHR × hemisphere share × distance from the peak). The tooltip adds the
   moon's glare, the clouds and the shower's own advice. The sky animation also draws a few shooting stars then (hero-sky-canvas.js). */
function meteorChip() {
  if (typeof meteorInfo !== 'function' || !astro().night) return null;
  const M = meteorInfo(); if (!M.act || M.rate < 3) return null;
  const name = tl(M.act[0]), peak = Math.abs(M.dpk) <= 1;
  const cloudy = SKY.kind === 'overcast' || SKY.level > 0 || SKY.fog > 0;
  const tip = [tl('From a dark place, up to about {n} meteors an hour tonight; fewer near town lights.', { n:M.rate }),
    tl(LOC.lat < 0 && M.act[7] ? M.act[7] : M.act[6]),
    tl(M.ill > .6 ? 'The moon is {n}% lit tonight, so its glare will hide the fainter meteors.' : 'The moon is only {n}% lit tonight, which is good for spotting fainter meteors.', { n:Math.round(M.ill * 100) }),
    ...(cloudy ? [tl('Clouds will probably hide them right now.')] : [])].join('\n');
  return { tip, text:tl(peak ? '{n} meteor shower peaks tonight' : '{n} meteor shower tonight', { n:name }) + ' · ' + tl('~{n}/h', { n:M.rate }) };
}

function renderOutlook(d) {
  const el = $('outlook'); if (!el) return;
  const chips = [], vals = {}, r = rainLine(d || last), fr = fireChip();
  // first in the strip: a wildfire nearby (USA only, fire-chip.js); the list opens in the chip popup
  if (fr) { chips.push(`<button type="button" class="chip" id="frchip" aria-haspopup="dialog" aria-controls="chippop" title="${esc(tl('Reported wildfires near here. Click or tap for the list.'))}"><i data-lucide="flame" class="w-3.5 h-3.5"></i>${ltText(fr.html)}<i data-lucide="chevron-down" class="w-3 h-3"></i></button>`); Object.assign(vals, fr.vals); }
  if (r) chips.push(`<span class="chip" title="${esc(r.title)}"><i data-lucide="${r.icon}" class="w-3.5 h-3.5"></i>${esc(r.text)}</span>`);
  const mc = meteorChip();
  if (mc) chips.push(`<span class="chip" title="${esc(mc.tip)}"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i>${esc(mc.text)}</span>`);
  const rc = roadChip();
  // road and air-quality chips are buttons: they open the road timeline / air-quality map popup (chip-maps.js, 2026-12-06)
  if (rc) chips.push(`<button type="button" class="chip${rc.warn ? ' chipw' : ''}" id="rdchip" aria-haspopup="dialog" aria-controls="chippop" title="${esc(rc.title + ' ' + tl('Click or tap for the next 24 hours.'))}"><i data-lucide="${rc.icon}" class="w-3.5 h-3.5"></i><span>${esc(rc.text)}</span><i data-lucide="chevron-down" class="w-3 h-3"></i></button>`);
  const a = XW.aq;
  if (a && a.aqi != null && Date.now() - XW.aqAt < 4 * 3600e3) {
    const cat = tlc('aq', XW_AQ[String(a.category).toLowerCase()] || a.category);
    const tip = tl('Air quality (modelled, {s}): AQI {n}', { s:a.src || 'Xweather', n:a.aqi }) + (a.pm25 != null ? `, PM2.5 ${Math.round(a.pm25)} µg/m³` : '') + (a.pm10 != null ? `, PM10 ${Math.round(a.pm10)} µg/m³` : '') + (a.o3 != null ? tl(', ozone {n} ppb', { n:Math.round(a.o3) }) : '');
    chips.push(`<button type="button" class="chip" id="aqchip" aria-haspopup="dialog" aria-controls="chippop" title="${esc(tip + (xwOn() ? ' ' + tl('Click or tap for a map.') : ''))}"><span class="w-2 h-2 rounded-full" style="background:#${esc(a.color || '9ca3af')}"></span><span>${esc(tl('Air quality {n} · {c}', { n:a.aqi, c:cat }))}</span><i data-lucide="chevron-down" class="w-3 h-3"></i></button>`);
  }
  const L = XW.lt, rTxt = U.w === 'mph' ? tl('about {d}', { d:'30 mi' }) : '50 km';
  if (!XW.ltOff && L && L.ok && Date.now() - XW.ltAt < 15 * 60e3) {
    const km = U.w === 'mph' ? 'mi' : 'km';
    if (L.count > 0 && L.nearest) {
      const dist = U.w === 'mph' ? L.nearest.mi : L.nearest.km;   // Xweather's own miles / km, rounded to whole units (strikes are located to a few hundred metres); under 1 reads "under 1 mi" / "under 1 km", not "0 mi" (owner, 2026-12-03)
      // + how many in those 5 minutes (owner's request 2026-12-03; one answer holds at most 1000, shown "1000+")
      const tip = tl('Closest lightning strike in the last 5 minutes within 50 km (Xweather)') + '. ' + tl('{n} strikes in the last 5 minutes, {c} of them cloud-to-ground.', { n:L.more ? '1000+' : L.count, c:L.cg ?? '?' });
      chips.push(`<span class="chip chipw" title="${esc(tip)}"><i data-lucide="zap" class="w-3.5 h-3.5"></i>${ltText(esc(tl('Lightning {d} {dir}', { d:dist == null ? '' : dist < 1 ? tl('under {d}', { d:'1 ' + km }) : Math.round(dist) + ' ' + km, dir:L.nearest.dir || '' })) + ' · ' + ltSlots('{n} in 5 min', { n:'ltn5' }))}</span>`);
      vals.ltn5 = L.more ? '1000+' : String(L.count);
    // The search is 50 km (xweather.php); in miles that is 31.07, shown as "about 30 mi" because "31 mi" read as an odd choice (owner, 2026-12-03)
    } else if (thunderGate()) chips.push(`<span class="chip" title="${esc(tl('Thunder is possible, so lightning is being watched (checked every 5 minutes)'))}"><i data-lucide="zap" class="w-3.5 h-3.5"></i>${esc(U.w === 'mph' ? tl('No lightning within about {d}', { d:'30 mi' }) : tl('No lightning within {d}', { d:'50 km' }))}</span>`);
  }
  // Station only: running totals from the lightning log (xweather.php tally / lttally, lib/lightning.php), shown from the first strike
  // of the day until midnight. Counted only while someone checked (the page or the NAS task), which the tooltip says plainly.
  const Y = XW.ty;
  if (isHome() && !XW.ltOff && Y && Y.ok && Y.today > 0 && Date.now() - XW.tyAt < 15 * 60e3) {
    const tip = tl('Lightning within {r} counted from Xweather checks every 4–5 minutes while thunder is possible (first check today at {t}). Strikes at other times are not counted, so the real total may be higher.', { r:rTxt, t:Y.from ? locHM(Y.from * 1000) : '?' })
      + ' ' + tl('Cloud-to-ground today: {c}.', { c:Y.cg }) + ' ' + tl('Click or tap for a map of the strikes.');
    const txt = Y.hour > 0 ? ltSlots('Lightning: {h} in the last hour · {d} today', { h:'lthr', d:'ltday' })
      : ltSlots('Lightning today: {d} · last at {t}', { d:'ltday' }).replace('{t}', esc(Y.last ? locHM(Y.last * 1000) : '?'));
    // a button: it opens the strike map popup (lightning-map.js); aria-expanded is set after the build so opening never rebuilds (and unfocuses) it
    chips.push(`<button type="button" class="chip" id="ltchip" aria-haspopup="dialog" aria-controls="ltpop" title="${esc(tip)}"><i data-lucide="zap" class="w-3.5 h-3.5"></i>${ltText(txt)}<i data-lucide="chevron-down" class="w-3 h-3"></i></button>`);
    vals.ltday = String(Y.today); if (Y.hour > 0) vals.lthr = String(Y.hour);
  }
  const html = chips.join('');
  if (html !== XW.html) {
    const keep = {}; LT_IDS.forEach(id => { const e = $(id); if (e) keep[id] = e.textContent; });   // so a rebuilt chip still flashes a changed count
    XW.html = html; el.innerHTML = html; el.style.display = html ? '' : 'none';
    for (const id in keep) { const e = $(id); if (e) e.textContent = keep[id]; }
    lucide.createIcons();
    if ($('ltchip')) $('ltchip').setAttribute('aria-expanded', String(LM.open));
    if (LM.open) lmPlace();                                                  // follows the rebuilt chip, or closes when it is gone (midnight)
  }
  cpSync();                                                                  // air-quality map / road popup: follow the chip, redraw on theme, units or new data
  for (const id in vals) set(id, vals[id]);
  if (LM.open && LM.u !== U.w) lmRender();                                   // units switched: rings and distances in mi / km
}

// After a place switch: forget the old place's chips so they are fetched again for the new one
function outlookReset() { Object.assign(XW, { rd:null, rdAt:0, rdTry:0, nc:null, ncAt:0, ncTry:0, ncDone:false, aq:null, aqAt:0, aqTry:0, lt:null, ltAt:0, ltTry:0, ltSeen:0, ty:null, tyAt:0, tyTry:0, html:'' }); }
async function xwLoad(a) {
  try {
    // Visitor place: air quality from Open-Meteo (wx.php, free), nowcast and lightning from Xweather for the place
    const key = placeKey(), u = a === 'aq' && (!isHome() || !xwOn()) ? `${CFG.wx}?a=aq${posQs()}` : CFG.xw + '?a=' + a + placeQs();
    const r = await fetch(u, { cache:'no-store', signal:AbortSignal.timeout ? AbortSignal.timeout(10000) : undefined });
    if (!r.ok) throw 0;
    const j = await r.json();
    if (key !== placeKey()) return;
    if (a === 'aq') { if (j.ok) { XW.aq = j; XW.aqAt = Date.now(); } }
    else if (a === 'nowcast') { if (j.ok) { XW.nc = j; XW.ncAt = Date.now(); } XW.ncDone = true; if (typeof SKYW !== 'undefined' && SKYW.until && last) render(last); }   // the Now card's sky may be waiting for it (hero-sky.js skyWaiting): draw at once
    else if (a === 'roads') { if (j.ok) { XW.rd = j; XW.rdAt = Date.now(); } }
    else if (a === 'lttally') { if (j.ok) { XW.ty = j; XW.tyAt = Date.now(); } }
    else { XW.lt = j; if (j.ok) { XW.ltAt = Date.now(); if (j.count > 0) XW.ltSeen = Date.now(); if (j.tally) { XW.ty = Object.assign({ ok:true }, j.tally); XW.tyAt = Date.now(); } } else if (j.reason === 'denied') XW.ltOff = true; }   // plan has no lightning: stop asking
  } catch (e) { if (a === 'nowcast') XW.ncDone = true; /* proxy missing or unreachable: the strip simply omits this chip */ }
  renderOutlook(last);
}
function xwTick() {
  if (!CFG.xw || document.hidden) return;
  const now = Date.now();
  if (now - XW.aqAt > 3600e3 && now - XW.aqTry > 600e3) { XW.aqTry = now; xwLoad('aq'); }
  if (!xwOn()) return;                                                 // no Xweather key: only the air quality (Open-Meteo) is available
  if (ncGate() && now - XW.ncTry > 600e3) { XW.ncTry = now; xwLoad('nowcast'); }
  else if (!XW.ncTry && !hourly && typeof SKYW !== 'undefined' && SKYW.until > now) setTimeout(xwTick, 1500);   // the hourly forecast (ncGate's input) hasn't come yet: ask again soon, not in a minute, while the Now card's sky waits
  if (roadGate() && now - XW.rdTry > 3600e3) { XW.rdTry = now; xwLoad('roads'); }
  if (!XW.ltOff && thunderGate() && now - XW.ltTry > 300e3) { XW.ltTry = now; xwLoad('lightning'); }
  // Station: today's lightning totals straight from our own log (no Xweather cost), every 5 min unless a lightning answer just brought them
  if (isHome() && !XW.ltOff && now - XW.tyTry > 300e3 && now - XW.ltAt > 300e3) { XW.tyTry = now; xwLoad('lttally'); }
}
setTimeout(xwTick, 3000); setInterval(xwTick, 60000);
