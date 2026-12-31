/* =============================================================================
   modern-assets/js/widgets/hero-warnings.js
   LOAD ORDER: 20 of 21   (after widgets/airport.js)
   PURPOSE: Weather warnings strip, tooltip and overlay in the "Now in …" card. Station: Japan Meteorological Agency feed (warnings.php).
            A visitor's place in Japan: JMA too (warnings.php?lat&lon, its town picked out on the server, lib/jmatown.php, 2026-12-20), Xweather as the backup.
            USA and its territories (station or place): the National Weather Service itself (nws.php), Xweather as the backup.
            Anywhere else outside Japan: official alerts via Xweather (xweather.php?a=alerts; NWS, Environment Canada, MeteoAlarm, UK Met Office,
            BoM, …) for the countries in XW_ALERT_CC; elsewhere "No warning feed for this country".
            Europe without an Xweather key, or when Xweather doesn't answer: MeteoAlarm (meteoalarm.php, 2026-12-18; lib/meteoalarm.php lists its terms).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (47): jmaHere, jmaPlace, jmaItems, NWS_CC, nwsHere, WARN, WARN_OLD, wNow, wOld, wLive, warnReset, warnTick, XW_ALERT_CC, NWS_SEV, nwsItem, MA_CC, MA_LV, maItem, MA_DELAY, XW_SEV, XW_IC, xwItem, wLook, wName, N_RAIN, N_FLOOD, N_WIND, N_SNOW, N_BLIZ, N_WAVE, N_SURGE, N_SLIDE, WT, WLV, wInfo, JMA_URG, parseWarn, loadWarn, WO, renderWarn, wChk, drawWsheet, wPage, wTipHtml, wTip, wOpen, wClose
   NEEDS AT LOAD TIME (must already be loaded):
      config.js: LOC_HOME
      core.js: $, isHome
   USES AT RUN TIME (from other files):
      config.js: CFG, LOC, LOC_HOME, LANG (i18n-early.js)
      core.js: $, esc, tzAb, isHome, xwOn, placeKey, placeQs, posQs, tl, tlc, lc
      urgent-banner.js: ubRender (the urgent banner, from renderWarn and warnTick)
   DOM IDs TOUCHED: pvsheet, wbtn, wbdesc, wsheet, wstrip, wtip
   ============================================================================= */
/* ================= WEATHER WARNINGS (Japan Meteorological Agency) =================
   Feed: https://www.jma.go.jp/bosai/warning/data/r8/050000.json (Akita), the format JMA introduced on 28 May 2026.
   Each report holds warning.class20Items[]; the entry whose areaCode is CFG.warnArea (Fujisato) lists the codes in force.
   Tried via your own warnings.php first (no browser cross-site issues, cached), then directly from JMA. */
/* JMA (Japan Meteorological Agency) is used only for the home station when it is in Japan (CFG.warnArea is a JMA town code);
   a visitor's place in Japan asks warnings.php with its position (jmaPlace); anywhere else uses another service (loadWarn).
   WARN.area = the JMA town code of the place shown, for the link to JMA's page. */
const jmaHere = () => isHome() && LOC_HOME.cc === 'JP', jmaPlace = () => !isHome() && LOC.cc === 'JP';
// The USA and its territories: the National Weather Service directly (2026-12-18), asked once a minute while the page is in view.
const NWS_CC = new Set(['US', 'PR', 'GU', 'VI', 'AS', 'MP']), nwsHere = () => NWS_CC.has(LOC.cc);
/* status: loading | ok | error | nofeed | nokey (no Xweather key on the server). at = when the AGENCY's data was last really read (ms, this
   computer's clock), not when we last asked: until 2026-12-18 an old "No active warnings" stayed on screen while the feed was failing.
   skew = this computer's clock minus the server's; tried = the last attempt. */
const WARN = {}, warnReset = () => Object.assign(WARN, { items:[], codes:new Set(), status:'loading', at:0, rep:'', skew:0, tried:0, area:'', src:jmaHere() || jmaPlace() ? 'jma' : nwsHere() ? 'nws' : 'xw' }); warnReset();
const WARN_OLD = { nws:5, jma:15, xw:25, ma:10 };   // minutes without a fresh answer before "not confirmed" (a bit over what is normal: NWS 1 + 1, JMA 5 + 2, Xweather 5 + 10; MeteoAlarm 2 + 3, and its terms allow 10 at most)
const wNow = () => Date.now() - WARN.skew, wOld = () => WARN.status === 'ok' && Date.now() - WARN.at > WARN_OLD[WARN.src] * 6e4;
const wLive = () => WARN.items.filter(w => !w.end || w.end > wNow());   // a warning past its own end is dropped at once, also without a new answer
/* Visitor places: countries whose official alerts Xweather carries (its alerts page: US, Canada, Europe via MeteoAlarm + UK Met Office,
   Japan, South Korea, Australia, India, Brazil, Mexico, South Africa). Xweather answers "no alerts" the same way for countries it
   doesn't cover, so other countries are not asked at all (saves accesses) and say plainly that there is no feed. */
const XW_ALERT_CC = new Set(('US CA MX BR ZA IN KR JP AU GB IE FR DE NL BE LU AT CH IT ES PT DK NO SE FI IS EE LV LT PL CZ SK HU SI HR BA RS ME MK AL '
  + 'GR BG RO MD UA CY MT IL').split(' '));
// Severity from the alert type's suffix (global: EX/SV/MD/MN; US/Canada: W warning, A watch, Y advisory, S statement) → [level, label]
const XW_SEV = { EX:[4, 'Extreme'], SV:[3, 'Severe'], W:[3, 'Warning'], MD:[2, 'Moderate'], A:[2, 'Watch'], Y:[2, 'Advisory'], MN:[2, 'Minor'], S:[2, 'Statement'] };
const XW_IC = [[/thunder|lightning/, 'cloud-lightning'], [/tornado|hurricane|typhoon|cyclone|tropical/, 'tornado'], [/avalanche/, 'mountain-snow'],
  [/snow|blizzard|winter|ice|freez/, 'snowflake'], [/frost|cold|low.?temp|chill/, 'thermometer-snowflake'], [/heat|high.?temp/, 'thermometer-sun'],
  [/fire|smoke/, 'flame'], [/fog/, 'cloud-fog'], [/dust|sand|haze|air/, 'haze'], [/flood|surge|coast|tsunami|wave|marine|tide/, 'waves'],
  [/rain|shower/, 'cloud-rain'], [/wind|gale/, 'wind']];
// One Xweather alert (xweather.php reduced shape) → the same item shape the JMA codes use, plus its own colour (look)
function xwItem(a) {
  const [lv0, sevN] = XW_SEV[a.sev] || [2, 'Alert'], lv = a.emergency ? 5 : lv0, txt = (a.cat + ' ' + a.name).toLowerCase();
  const c = a.color ? '#' + a.color : '#facc15', n = parseInt(c.slice(1), 16), lum = ((n >> 16) * .299 + (n >> 8 & 255) * .587 + (n & 255) * .114) / 255;
  const name = a.name === a.name.toUpperCase() ? a.name.charAt(0) + a.name.slice(1).toLowerCase() : a.name;   // "MODERATE WIND" → "Moderate wind"
  const until = a.expires ? tl('Until {t}', { t:new Date(a.expires).toLocaleString(lc('en-GB'), { timeZone:LOC.tz, weekday:'short', hour:'2-digit', minute:'2-digit' }) + ' ' + tzAb() }) : '';
  return { code:a.type, lv, ic:(XW_IC.find(([re]) => re.test(txt)) || [0, 'triangle-alert'])[1], en:name, jp:a.local ? a.local.name : '', note:a.body || '', jpLang:a.local ? a.local.lang : '',
           status:until, id:a.type, end:Date.parse(a.expires) || 0, till:Date.parse(a.expires) || 0, from:Date.parse(a.begins) || 0, urg:a.urg || '', todo:a.urg === 'evac' ? a.body || '' : '', top:!!a.emergency, look:{ n:a.emergency ? 'Emergency' : sevN, c, fg:lum > .6 ? '#1f2937' : '#ffffff', ring:a.emergency ? '#f0abfc' : '' } };
}
// One NWS warning (lib/nws.php) → the same item shape. Level tags use the per-theme classes .wl2–.wl4 (cls).
const NWS_SEV = { W:['Warning', '#ef4444', '#ffffff'], A:['Watch', '#fb923c', '#1f2937'], Y:['Advisory', '#facc15', '#422006'], S:['Statement', '#facc15', '#422006'] };
function nwsItem(a) {
  const [n, c, fg] = NWS_SEV[a.kind] || NWS_SEV.S, end = Date.parse(a.ends) || 0, f = ms => new Date(ms).toLocaleString(lc('en-GB'), { timeZone:LOC.tz, weekday:'short', hour:'2-digit', minute:'2-digit' }) + ' ' + tzAb();
  return { code:a.id, id:a.id, lv:a.lv, ic:(XW_IC.find(([re]) => re.test(a.name.toLowerCase())) || [0, 'triangle-alert'])[1], en:a.name, jp:'', note:[a.body, a.todo].filter(Boolean).join(' '), status:end ? tl('Until {t}', { t:f(end) }) : '',
    end:end || Date.parse(a.exp) || 0, till:end, from:Date.parse(a.begins) || 0, urg:a.urg || '', todo:a.todo || '', top:a.lv === 5, cls:a.lv >= 3 ? 'wl3' : 'wl2', look:{ n:a.lv === 5 ? 'Emergency' : n, c, fg, ring:a.lv === 5 ? '#f0abfc' : '' } };
}
// MeteoAlarm's 39 countries (the same list as lib/meteoalarm.php). One warning → the same item shape. Its name is ours (level + type, in every pack);
// the service's own title stays as the second line and its text is shown unchanged (w.tx = the text's language), as MeteoAlarm's terms ask.
const MA_CC = new Set('AD AT BE BA BG HR CY CZ DK EE FI FR DE GR HU IS IE IL IT LV LT LU MT MD ME NL NO PL PT MK RO RS SK SI ES SE CH UA GB'.split(' '));
const MA_LV = { 2:['Yellow warning: {t}', 'Moderate', '#facc15', '#422006'], 3:['Orange warning: {t}', 'Severe', '#fb923c', '#1f2937'], 4:['Red warning: {t}', 'Extreme', '#ef4444', '#ffffff'] };
const MA_DELAY = 'Time delays between this website and the www.meteoalarm.org website are possible. For the most up-to-date awareness information as published by the participating National Meteorological and Hydrological Services, please refer to www.meteoalarm.org.';
function maItem(a) {
  const [nm, sev, c, fg] = MA_LV[a.lv] || MA_LV[2], ms = s => (s || 0) * 1000, f = s => new Date(ms(s)).toLocaleString(lc('en-GB'), { timeZone:LOC.tz, weekday:'short', hour:'2-digit', minute:'2-digit' });
  const when = !a.ends ? '' : ms(a.begins) > wNow() ? tl('From {a} until {b}', { a:f(a.begins), b:f(a.ends) + ' ' + tzAb() }) : tl('Until {t}', { t:f(a.ends) + ' ' + tzAb() });
  const own = a.own || a.title, txt = [a.body, a.todo].filter(Boolean).join('\n');
  return { code:a.id, id:a.id, lv:a.lv, ic:(XW_IC.find(([re]) => re.test(a.t)) || [0, 'triangle-alert'])[1], en:tl(nm, { t:tlc('wt', a.t) }), jp:'', own, ol:a.ol, note:txt, tx:a.l, by:a.by, sent:ms(a.sent), status:when + (a.sent ? tl(' · issued {t}', { t:f(a.sent) }) : ''),
    end:ms(a.ends), till:ms(a.ends), from:ms(a.begins), urg:a.urg || '', todo:a.urg ? [a.title, txt].filter(Boolean).join('\n') : '', top:false, cls:a.lv >= 4 ? 'wl3' : a.lv === 3 ? 'wlo' : 'wl2', look:{ n:sev, c, fg, ring:'' } };
}
const wLook = w => w.look || WLV[w.lv];
// Shown name: the alert's own-language title when that IS the page language (JMA's Japanese names on a Japanese page), else the
// English name translated by the pack. The other-language title is shown as a second line only when it differs from the page language.
const wName = w => w.jp && (w.jpLang || 'ja') === LANG ? w.jp : tl(w.en);
const N_RAIN = 'Heavy rain can flood low-lying ground and trigger landslides. Check the hazard map and be ready to move to higher ground.';
const N_FLOOD = 'Rivers may rise and overflow. Stay away from rivers, canals and underpasses.';
const N_WIND = 'Strong winds may damage buildings and bring down trees and power lines. Secure loose objects and take care outdoors.';
const N_SNOW = 'Heavy snowfall can disrupt roads and rail, and pile up on roofs. Allow extra travel time and clear roofs safely.';
const N_BLIZ = 'Snow and strong wind together cut visibility sharply and cause drifting. Avoid travel if you can.';
const N_WAVE = 'High waves along the coast. Keep away from the shoreline, harbours and breakwaters.';
const N_SURGE = 'The sea may rise above normal levels and flood low coastal areas.';
const N_SLIDE = 'Soil is saturated and slopes may fail. Stay away from steep slopes and valleys, and follow local evacuation advice.';
const WT = {   // code: [level, icon, English, Japanese, what it means]
  '02':[3,'cloud-snow','Blizzard Warning','暴風雪警報',N_BLIZ], '03':[3,'cloud-rain','Heavy Rain Warning','大雨警報',N_RAIN], '04':[3,'waves','Flood Warning','洪水警報',N_FLOOD],
  '05':[3,'wind','Storm Warning','暴風警報',N_WIND], '06':[3,'snowflake','Heavy Snow Warning','大雪警報',N_SNOW], '07':[3,'waves','High Wave Warning','波浪警報',N_WAVE],
  '08':[3,'waves','Storm Surge Warning','高潮警報',N_SURGE], '09':[3,'mountain','Landslide Warning','土砂災害警報',N_SLIDE],
  '10':[2,'cloud-rain','Heavy Rain Advisory','大雨注意報','Heavy rain is possible. Watch for flooding of low ground and loosened slopes.'],
  '12':[2,'snowflake','Heavy Snow Advisory','大雪注意報','Significant snowfall is expected. Expect slippery roads and travel delays.'],
  '13':[2,'cloud-snow','Wind & Snow Advisory','風雪注意報','Snow blown by strong wind can reduce visibility and cause drifting.'],
  '14':[2,'zap','Thunderstorm Advisory','雷注意報','Lightning, sudden downpours and gusts are possible. Move indoors if you hear thunder.'],
  '15':[2,'wind','Strong Wind Advisory','強風注意報','Strong winds are expected. Secure outdoor items and take care when driving high-sided vehicles.'],
  '16':[2,'waves','High Wave Advisory','波浪注意報','Rough seas along the coast. Take care near the shore.'],
  '17':[2,'droplets','Snow Melting Advisory','融雪注意報','Rapid melting may cause local flooding or slides of wet snow.'],
  '18':[2,'waves','Flood Advisory','洪水注意報','River levels may rise. Avoid riverbanks.'],
  '19':[2,'waves','Storm Surge Advisory','高潮注意報','Sea level may rise above normal along the coast.'],
  '20':[2,'cloud-fog','Dense Fog Advisory','濃霧注意報','Visibility may fall to about 100 m. Drive slowly with fog lights on and keep your distance.'],
  '21':[2,'flame','Dry Air Advisory','乾燥注意報','Very low humidity. Fires spread easily, so take care with open flames.'],
  '22':[2,'mountain-snow','Avalanche Advisory','なだれ注意報','Snow on slopes may slide. Stay away from steep, snow-covered slopes.'],
  '23':[2,'thermometer-snowflake','Low Temperature Advisory','低温注意報','Unusually cold. Protect pipes, crops and vulnerable people.'],
  '24':[2,'snowflake','Frost Advisory','霜注意報','Frost may damage crops and make surfaces slippery.'],
  '25':[2,'snowflake','Icing Advisory','着氷注意報','Ice may build up on ships, wires and structures.'],
  '26':[2,'cloud-snow','Snow Accretion Advisory','着雪注意報','Wet snow may stick to power lines and trees and bring them down.'],
  '29':[2,'mountain','Landslide Advisory','土砂災害注意報','Slopes may weaken after rain. Stay alert near steep ground.'],
  '32':[5,'cloud-snow','Blizzard Emergency Warning','暴風雪特別警報',N_BLIZ], '33':[5,'cloud-rain','Heavy Rain Emergency Warning','大雨特別警報',N_RAIN],
  '35':[5,'wind','Storm Emergency Warning','暴風特別警報',N_WIND], '36':[5,'snowflake','Heavy Snow Emergency Warning','大雪特別警報',N_SNOW],
  '37':[5,'waves','High Wave Emergency Warning','波浪特別警報',N_WAVE], '38':[5,'waves','Storm Surge Emergency Warning','高潮特別警報',N_SURGE], '39':[5,'mountain','Landslide Emergency Warning','土砂災害特別警報',N_SLIDE],
  '43':[4,'cloud-rain','Heavy Rain Dangerous Warning','大雨危険警報',N_RAIN], '48':[4,'waves','Storm Surge Dangerous Warning','高潮危険警報',N_SURGE], '49':[4,'mountain','Landslide Dangerous Warning','土砂災害危険警報',N_SLIDE]
};
// Level 4 and 5 warnings → the advice of the urgent banner (UB_DO in urgent-banner.js)
const JMA_URG = { 32:'snow', 33:'flood', 35:'wind', 36:'snow', 37:'surge', 38:'surge', 39:'slide', 43:'flood', 48:'surge', 49:'slide' };
const WLV = { 2:{ n:'Advisory', c:'#facc15', fg:'#422006' }, 3:{ n:'Warning', c:'#ef4444', fg:'#ffffff' }, 4:{ n:'Dangerous warning', c:'#a855f7', fg:'#ffffff' }, 5:{ n:'Emergency warning', c:'#111827', fg:'#ffffff', ring:'#f0abfc' } };
const wInfo = code => {
  if (WT[code]) { const [lv, ic, en, jp, note] = WT[code]; return { code, lv, ic, en, jp, note }; }
  const n = +code; return { code, lv:n >= 30 && n < 40 ? 5 : n >= 40 && n < 50 ? 4 : n < 10 ? 3 : 2, ic:'triangle-alert', en:`Weather alert (JMA code ${code})`, jp:'', note:'See the JMA page for details of this alert.' };
};
function parseWarn(j) {
  const arr = Array.isArray(j) ? j : [j], found = new Map(), skip = s => !s || /解除|発表警報・注意報はなし/.test(s);
  let rep = '';
  arr.forEach(el => {
    if (!el) return; if (el.reportDatetime && el.reportDatetime > rep) rep = el.reportDatetime;
    const add = k => { if (k && k.code != null && !skip(k.status)) found.set(String(k.code).padStart(2, '0'), k.status || ''); };
    ((el.warning && el.warning.class20Items) || []).forEach(it => { if (it.areaCode === CFG.warnArea) (it.kinds || []).forEach(add); });   // format since May 2026
    ((el.areaTypes && el.areaTypes[1] && el.areaTypes[1].areas) || []).forEach(a => { if (a.code === CFG.warnArea) (a.warnings || []).forEach(add); });   // older format
  });
  const items = [...found].map(([code, status]) => Object.assign(wInfo(code), { status })).sort((a, b) => b.lv - a.lv || a.code.localeCompare(b.code));
  return { items, rep };
}
// JMA's level 4 and 5 warnings also go to the urgent banner. part = a split city's part the warning is limited to (places only)
const jmaItems = L => L.map(w => Object.assign(w, { id:w.code, urg:w.lv >= 4 ? JMA_URG[w.code] || 'other' : '', top:w.lv === 5 }));
async function loadWarn() {
  const key = placeKey(); WARN.tried = Date.now();
  // → [answer, time (this computer's clock) the agency's data was read, clock difference]; 'at' / X-Checked-At come from the server
  const get = async u => {
    const r = await fetch(u, { cache:'no-store' }); if (!r.ok) throw 0; const j = await r.json(); if (key !== placeKey()) return null;
    const sv = Date.parse(r.headers.get('date')), skew = sv && Math.abs(Date.now() - sv) > 5000 ? Date.now() - sv : 0, at = +(r.headers.get('X-Checked-At') || j.at || 0);
    return [j, at ? Math.min(Date.now(), at * 1000 + skew) : Date.now(), skew];
  };
  const put = (src, items, at, skew, rep = '') => { Object.assign(WARN, { items, rep, status:'ok', src, at, skew, codes:new Set(items.map(i => i.code)) }); renderWarn(); };
  const fail = () => { if (key !== placeKey()) return; if (!WARN.at) WARN.status = 'error'; renderWarn(); };   // an earlier answer stays, marked "not confirmed" once it is old (wOld)
  if (jmaHere()) {
    let best = null;
    for (const u of [CFG.warn].filter(Boolean)) {   // never JMA itself: the visitor's browser contacts no outside service (privacy.php says so, 2026-12-31)
      try {
        const g = await get(u); if (!g) return; const p = parseWarn(g[0]);
        if (!best || g[1] > best[1]) best = [p, g[1], g[2]];
        if (Date.now() - best[1] < WARN_OLD.jma * 6e4) break;        // else our server only had an old copy: ask JMA itself
      } catch (e) { /* try the next source */ }
    }
    if (key !== placeKey()) return;
    if (best && best[1] >= WARN.at) { WARN.area = CFG.warnArea; put('jma', jmaItems(best[0].items), best[1], best[2], best[0].rep); } else fail();
    return;
  }
  if (jmaPlace()) {
    try {
      const g = await get('warnings.php?' + placeQs().slice(1)); if (!g) return; if (!g[0].ok) throw 0;
      if (WARN.src === 'jma' && g[1] < WARN.at) return fail();
      if (Date.now() - g[1] < WARN_OLD.jma * 6e4 || !xwOn()) {
        WARN.area = g[0].town || '';
        return put('jma', jmaItems(g[0].items.map(i => Object.assign(wInfo(i.code), { status:i.status, part:i.part ? i.part[LANG === 'ja' ? 'ja' : 'en'] : '' })).sort((a, b) => b.lv - a.lv || a.code.localeCompare(b.code))), g[1], g[2], g[0].rep);
      }
    } catch (e) { /* below */ }
    if (key !== placeKey()) return;
    if (WARN.src === 'jma' && WARN.at && !wOld()) return fail();      // a short gap
    if (!xwOn()) return fail();
  } else if (nwsHere()) {
    try { const g = await get('nws.php?' + placeQs().slice(1)); if (!g) return; if (!g[0].ok) throw 0; if (WARN.src === 'nws' && g[1] < WARN.at) return fail(); if (Date.now() - g[1] < WARN_OLD.nws * 6e4 || !xwOn()) return put('nws', (g[0].items || []).map(nwsItem), g[1], g[2]); }
    catch (e) { /* below */ }
    if (key !== placeKey()) return;
    if (WARN.src === 'nws' && WARN.at && (!wOld() || wLive().some(w => w.urg))) return fail();   // a short gap, or an urgent warning still running: keep it (Xweather doesn't carry the NWS's damage tags)
    if (!xwOn()) return fail();
  } else {
    // Europe: Xweather first when there is a key (its alerts come sooner), MeteoAlarm without one or when Xweather has nothing fresh
    const ma = MA_CC.has(LOC.cc), xw = xwOn() && (!LOC.cc || XW_ALERT_CC.has(LOC.cc));
    if (ma) {
      if (xw) {
        try { const g = await get(`${CFG.xw}?a=alerts${placeQs()}`); if (!g) return; if (g[0].ok && Date.now() - g[1] < WARN_OLD.xw * 6e4) return put('xw', (g[0].items || []).map(xwItem), g[1], g[2]); } catch (e) { /* below */ }
        if (key !== placeKey()) return;
        if (WARN.src === 'xw' && WARN.at && !wOld()) return fail();   // a short gap
      }
      try { const g = await get(`meteoalarm.php?l=${LANG}${placeQs()}${isHome() ? '' : '&cc=' + LOC.cc}`); if (!g) return; if (!g[0].ok || (WARN.src === 'ma' && g[1] < WARN.at)) throw 0; WARN.skew = g[2]; put('ma', (g[0].items || []).map(maItem), g[1], g[2]); } catch (e) { fail(); }
      return;
    }
    if (!xwOn()) { Object.assign(WARN, { items:[], codes:new Set(), status:'nokey', src:'xw', at:Date.now(), rep:'' }); renderWarn(); return; }
    if (LOC.cc && !XW_ALERT_CC.has(LOC.cc)) { Object.assign(WARN, { items:[], codes:new Set(), status:'nofeed', src:'xw', at:Date.now(), rep:'' }); renderWarn(); return; }
  }
  try { const g = await get(`${CFG.xw}?a=alerts${placeQs()}`); if (!g) return; if (!g[0].ok) throw 0; put('xw', (g[0].items || []).map(xwItem), g[1], g[2]); } catch (e) { fail(); }
}
// Every 20 s (app.js): ask again when due (while the page is in view: US places every minute, MeteoAlarm every 2; else every 5), and let old or ended warnings show as such
function warnTick() {
  if (Date.now() - WARN.tried > (document.hidden ? 298e3 : nwsHere() ? 58e3 : WARN.src === 'ma' ? 118e3 : 298e3)) loadWarn(); else if (WARN.status === 'ok') renderWarn();
}
document.addEventListener('visibilitychange', () => { if (!document.hidden) warnTick(); });   // back from another tab or from sleep
const WO = { open:false, pinned:false, t:0, shown:false, tip:false, th:0 };
function renderWarn() {
  const st = $('wstrip'); if (!st) return;
  const list = wLive(), old = wOld(), n = list.length, chip = (ic, col, txt) => `<span class="chip"><i data-lucide="${ic}" class="w-3.5 h-3.5 ${col}"></i>${txt}</span>`;
  let inner;
  if (WARN.status === 'loading') inner = chip('loader', 'm', tl('Checking warnings…'));
  else if (WARN.status === 'error') inner = chip('circle-help', 'text-amber-400', tl('Warnings unavailable'));
  else if (WARN.status === 'nofeed') inner = chip('shield-question', 'm', tl('No warning feed for this country'));
  else if (WARN.status === 'nokey') inner = chip('shield-question', 'm', tl('Warnings not shown here'));
  else if (!n && old) inner = chip('circle-help', 'text-amber-400', tl('Warnings not confirmed since {t}', { t:wChk() }));
  else if (!n) inner = chip('shield-check', 'text-emerald-400', tl('No active warnings'));
  else inner = list.slice(0, 6).map(w => { const L = wLook(w); return `<span class="wb ${w.lv >= 3 ? 'p' : ''}" style="background:${L.c};color:${L.fg};--wc:${L.c};${L.ring ? `box-shadow:0 0 0 2px ${L.ring}` : ''}"><i data-lucide="${w.ic}" class="w-4 h-4"></i></span>`; }).join('')
    + (n > 6 ? `<span class="chip">+${n - 6}</span>` : '') + `<span class="text-xs m">${tlc('warn', '{n} active', { n })}</span>` + (old ? chip('circle-help', 'text-amber-400', tl('Not confirmed since {t}', { t:wChk() })) : '');
  // Rebuilt only when something changed (it is asked every minute for US places): keeps the keyboard focus and an open tooltip
  const sig = [placeKey(), WO.open, inner, wTipHtml()].join('|');
  if (sig !== renderWarn.k || !$('wbtn')) {
    const foc = document.activeElement === $('wbtn');
    st.innerHTML = `<button type="button" class="wbtn" id="wbtn" aria-haspopup="dialog" aria-expanded="${WO.open}" aria-describedby="wbdesc">${inner}</button><span id="wbdesc" class="srt">${esc(tl('Weather warnings for {p}', { p:tl(LOC.name) }))}</span>${wTipHtml()}`;   // visible text = the name (voice control), the place as its description
    renderWarn.k = sig; if (foc) $('wbtn').focus();
    lucide.createIcons();
  }
  if (WO.open) drawWsheet();
  ubRender();
}
const wChk = () => new Date(WARN.at).toLocaleTimeString(lc('en-GB'), { timeZone:LOC.tz, hour:'2-digit', minute:'2-digit' });
function drawWsheet() {
  const s = $('wsheet'); if (!s) return; s.hidden = false; const was = s.querySelector('.wslist'), top = was ? was.scrollTop : 0, foc = s.contains(document.activeElement), items = wLive(), old = wOld();
  const fmt = iso => new Date(iso).toLocaleString(lc('en-GB'), { timeZone:LOC.tz, month:'short', day:'numeric', hour:'2-digit', minute:'2-digit' }) + ' ' + tzAb();
  const stx = { '発表':'Newly issued', '継続':'Continuing' };
  let body;
  const jma = WARN.src === 'jma', nws = WARN.src === 'nws', ma = WARN.src === 'ma', delay = ma ? `<p class="m text-xs">${tl(MA_DELAY)}</p>` : '', place = esc(tl(LOC.name));
  if (WARN.status === 'loading') body = `<div class="m text-sm flex-1 flex items-center justify-center">${tl(jma ? 'Checking the Japan Meteorological Agency…' : 'Checking official alerts…')}</div>`;
  else if (WARN.status === 'nofeed') body = `<div class="m text-sm flex-1 flex items-center justify-center text-center px-4">${tl("Official weather warnings for this country are not available from this site's data provider. Please check your national weather service.")}</div>`;
  else if (WARN.status === 'nokey') body = `<div class="m text-sm flex-1 flex items-center justify-center text-center px-4">${tl("This site doesn't show official weather warnings. Please check your national weather service.")}</div>`;
  else if (WARN.status === 'error') body = `<div class="m text-sm flex-1 flex items-center justify-center text-center px-4">${tl('The warning feed could not be loaded. It will retry every 5 minutes.')}${jma ? ' ' + tl('You can also check JMA directly using the link below.') : ''}</div>`;
  else if (!items.length && old) body = '';
  else if (!items.length) body = `<div class="flex-1 flex flex-col items-center justify-center gap-2 text-center"><span class="wb big" style="background:#10b981;color:#fff"><i data-lucide="shield-check" class="w-5 h-5"></i></span><div class="font-semibold">${tl('No warnings or advisories in effect')}</div><div class="m text-sm">${jma ? tl('JMA has nothing issued for {p} right now.', { p:place }) : tl('No official alerts are in force for {p} right now.', { p:place })}</div>${delay}</div>`;
  else body = `<div class="wslist flex flex-col gap-2 overflow-y-auto min-h-0">` + items.map(w => {
    const L = wLook(w);
    return `<div class="flex gap-3 rounded-2xl border border-white/10 bg-white/5 p-3"><span class="wb big ${w.lv >= 3 ? 'p' : ''}" style="background:${L.c};color:${L.fg};--wc:${L.c};${L.ring ? `box-shadow:0 0 0 2px ${L.ring}` : ''}"><i data-lucide="${w.ic}" class="w-5 h-5"></i></span><div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><b class="text-sm">${esc(wName(w))}</b><span class="chip !py-0${w.cls ? ' ' + w.cls : w.look ? '' : w.lv === 2 ? ' wl2' : w.lv === 3 ? ' wl3' : ' wl4'}"${w.look && !w.cls ? ` style="color:${L.c}"` : ''}>${w.look ? esc(tlc('sev', L.n)) : esc(tl('Level {n} · {name}', { n:w.lv, name:tl(L.n) }))}</span></div><div class="m text-xs">${w.own ? `<span lang="${esc(w.ol)}">${esc(w.own)}</span> · ` : w.jp && wName(w) !== w.jp ? esc(w.jp) + ' · ' : ''}${esc(LANG === 'ja' && stx[w.status] ? w.status : tl(stx[w.status] || w.status || ''))}${w.part ? ' · ' + esc(tl('only for {p}', { p:w.part })) : ''}</div><p class="text-xs mt-1${w.tx ? ' wsofc' : ''}"${w.tx ? ` lang="${esc(w.tx)}"` : ''}>${esc(w.tx ? w.note : tl(w.note))}</p></div></div>`;
  }).join('') + delay + '</div>';
  if (old) body = `<div class="chip chipw wsold">${tl(items.length ? 'These warnings could not be confirmed since {t}. They may have changed or ended.' : 'No answer from the warning service since {t}. New warnings may be missing here: please check the official page or local media.', { t:wChk() })}</div>` + body;
  const chk = WARN.at ? tl(' · checked {t}', { t:new Date(WARN.at).toLocaleTimeString(lc('en-GB'), { timeZone:LOC.tz, hour:'2-digit', minute:'2-digit' }) }) : '';
  const foot = WARN.status === 'nokey' ? '' : nws ? `<div class="m text-xs flex flex-wrap justify-between gap-x-4 gap-y-1"><span>${tl('Source: US National Weather Service')}${chk}</span><a class="underline" href="${wPage()}" target="_blank" rel="noopener">${tl('Open NWS page')}</a></div>` : ma ? `<div class="m text-xs flex flex-wrap justify-between gap-x-4 gap-y-1"><span>${tl('Source: {s} via MeteoAlarm', { s:esc([...new Set(items.map(w => w.by).filter(Boolean))].join(', ') || 'EUMETNET') })}${chk}</span><a class="underline" href="${wPage()}" target="_blank" rel="noopener">www.meteoalarm.org</a></div>` : !jma ? `<div class="m text-xs">${tl('Source: national weather services via Xweather')}${chk}</div>`
    : `<div class="m text-xs flex flex-wrap justify-between gap-x-4 gap-y-1"><span>${tl('Source: Japan Meteorological Agency')}${WARN.rep ? tl(' · issued {t}', { t:fmt(WARN.rep) }) : ''}${chk}</span><a class="underline" href="${wPage()}" target="_blank" rel="noopener">${tl('Open JMA page')}</a></div>`;
  s.innerHTML = `<div class="sheet${WO.shown ? '' : ' sheet-in'} h-full p-4 flex flex-col gap-3 min-w-0 border border-white/10"><div class="flex justify-between items-center gap-2"><span class="text-sm font-semibold flex items-center gap-2"><i data-lucide="siren" class="w-4 h-4"></i>${tl('Weather warnings · {p}', { p:place })}</span><button type="button" class="btn !px-2" data-wclose aria-label="${tl('Close warnings')}">✕</button></div>${body}${foot}</div>`;
  WO.shown = true; lucide.createIcons();
  const now = s.querySelector('.wslist'); if (now) now.scrollTop = top; if (foc) s.querySelector('[data-wclose]').focus();   // a refresh while reading keeps the place
}
const wPage = () => WARN.src === 'jma' ? `https://www.jma.go.jp/bosai/warning/#${WARN.area || isHome() ? `area_type=class20s&amp;area_code=${esc(WARN.area || CFG.warnArea)}&amp;` : ''}lang=${LANG === 'ja' ? 'ja' : 'en'}`
  : WARN.src === 'nws' ? `https://forecast.weather.gov/MapClick.php?lat=${LOC.lat.toFixed(2)}&amp;lon=${LOC.lon.toFixed(2)}` : WARN.src === 'ma' ? 'https://www.meteoalarm.org/' : '';   // the agency's own page (attribute-ready)
/* Hovering the badges only shows a small tooltip (after a short pause); the full overlay opens on click / tap / Enter. */
function wTipHtml() {
  let b; const items = wLive();
  if (WARN.status === 'loading') b = tl(WARN.src === 'jma' ? 'Checking the Japan Meteorological Agency…' : 'Checking official alerts…');
  else if (WARN.status === 'nofeed') b = tl('Official warnings for this country are not available here. Please check your national weather service.');
  else if (WARN.status === 'nokey') b = tl("This site doesn't show official weather warnings. Please check your national weather service.");
  else if (WARN.status === 'error') b = tl('Warnings could not be loaded.');
  else if (!items.length && wOld()) b = tl('Warnings not confirmed since {t}', { t:wChk() });
  else if (!items.length) b = tl('No warnings or advisories in effect for {p}.', { p:esc(tl(LOC.name)) });
  else b = items.slice(0, 5).map(w => `<div class="flex items-center gap-2"><i class="inline-block w-2.5 h-2.5 rounded-full shrink-0" style="background:${wLook(w).c};${w.lv === 5 ? 'box-shadow:0 0 0 1.5px #f0abfc' : ''}"></i>${esc(wName(w))}</div>`).join('') + (items.length > 5 ? `<div class="opacity-70">${tl('+{n} more', { n:items.length - 5 })}</div>` : '');
  return `<div id="wtip" class="wtip" role="tooltip"${WO.tip ? '' : ' hidden'}>${b}<div class="opacity-60 mt-1.5">${tl('Click for details')}</div></div>`;
}
function wTip(on, now) {
  clearTimeout(WO.th);
  const show = () => { if (WO.open) return; WO.tip = true; const t = $('wtip'); if (t) t.hidden = false; };
  if (!on) { WO.tip = false; const t = $('wtip'); if (t) t.hidden = true; } else if (now) show(); else WO.th = setTimeout(show, 350);
}
function wOpen(pin) { clearTimeout(WO.t); wTip(false); if (!$('pvsheet').hidden) return; if (pin) WO.pinned = true; if (!WO.open) { WO.open = true; const b = $('wbtn'); if (b) b.setAttribute('aria-expanded', 'true'); drawWsheet(); } }
function wClose(force) {
  clearTimeout(WO.t); if (WO.pinned && !force) return;
  WO.pinned = false; WO.open = false; WO.shown = false; const s = $('wsheet'); s.hidden = true; s.innerHTML = ''; const b = $('wbtn'); if (b) b.setAttribute('aria-expanded', 'false');
}
$('wstrip').addEventListener('mouseenter', () => wTip(true, false));
$('wstrip').addEventListener('mouseleave', () => wTip(false));
$('wstrip').addEventListener('focusin', () => wTip(true, true));
$('wstrip').addEventListener('focusout', () => wTip(false));
$('wstrip').addEventListener('click', e => { if (!e.target.closest('#wbtn')) return; if (WO.open) wClose(true); else wOpen(true); });
document.addEventListener('click', e => { if (!WO.open) return; const p = e.composedPath(); if (!p.includes($('wsheet')) && !p.includes($('wstrip'))) wClose(true); });
$('wsheet').addEventListener('click', e => { if (e.target.closest('[data-wclose]')) wClose(true); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && WO.open) wClose(true); });

