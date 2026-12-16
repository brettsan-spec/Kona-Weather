/* =============================================================================
   modern-assets/js/widgets/hero-warnings.js
   LOAD ORDER: 20 of 21   (after widgets/airport.js)
   PURPOSE: Weather warnings strip, tooltip and overlay in the "Now in …" card. Station: Japan Meteorological Agency feed (warnings.php).
            Station outside Japan, or a visitor place: official alerts via Xweather (xweather.php?a=alerts; NWS, Environment Canada, MeteoAlarm, UK Met Office,
            JMA, BoM, …) for the countries in XW_ALERT_CC; elsewhere "No warning feed for this country".
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (29): jmaHere, WARN, XW_ALERT_CC, XW_SEV, XW_IC, xwItem, wLook, wName, N_RAIN, N_FLOOD, N_WIND, N_SNOW, N_BLIZ, N_WAVE, N_SURGE, N_SLIDE, WT, WLV, wInfo, parseWarn, loadWarn, WO, renderWarn, drawWsheet, wTipHtml, wTip, wOpen, wClose
   NEEDS AT LOAD TIME (must already be loaded):
      config.js: LOC_HOME
      core.js: $, isHome
   USES AT RUN TIME (from other files):
      config.js: CFG, LOC, LOC_HOME, LANG (i18n-early.js)
      core.js: $, esc, tzAb, isHome, xwOn, placeKey, placeQs, tl, tlc, lc
   DOM IDs TOUCHED: pvsheet, wbtn, wsheet, wstrip, wtip
   ============================================================================= */
/* ================= WEATHER WARNINGS (Japan Meteorological Agency) =================
   Feed: https://www.jma.go.jp/bosai/warning/data/r8/050000.json (Akita), the format JMA introduced on 28 May 2026.
   Each report holds warning.class20Items[]; the entry whose areaCode is CFG.warnArea (Fujisato) lists the codes in force.
   Tried via your own warnings.php first (no browser cross-site issues, cached), then directly from JMA. */
/* JMA (Japan Meteorological Agency) is used only for the home station when it is in Japan (CFG.warnArea is a JMA town code);
   a station elsewhere, and every visitor place, uses official alerts via Xweather. */
const jmaHere = () => isHome() && LOC_HOME.cc === 'JP';
const WARN = { items:[], codes:new Set(), status:'loading', at:0, rep:'', src:jmaHere() ? 'jma' : 'xw' };   // status: loading | ok | error | nofeed | nokey (no Xweather key on the server)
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
           status:until, look:{ n:a.emergency ? 'Emergency' : sevN, c, fg:lum > .6 ? '#1f2937' : '#ffffff', ring:a.emergency ? '#f0abfc' : '' } };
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
  '20':[2,'cloud-fog','Dense Fog Advisory','濃霧注意報','Visibility may fall to about 100 m (Akita criterion). Drive slowly with fog lights on and keep your distance.'],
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
async function loadWarn() {
  const key = placeKey();
  if (!jmaHere()) {
    if (!xwOn()) { Object.assign(WARN, { items:[], codes:new Set(), status:'nokey', src:'xw', at:Date.now(), rep:'' }); renderWarn(); return; }
    if (LOC.cc && !XW_ALERT_CC.has(LOC.cc)) { Object.assign(WARN, { items:[], codes:new Set(), status:'nofeed', src:'xw', at:Date.now(), rep:'' }); renderWarn(); return; }
    try {
      const j = await (await fetch(`${CFG.xw}?a=alerts${placeQs()}`, { cache:'no-store' })).json();
      if (key !== placeKey()) return;                                 // the place changed meanwhile
      if (!j.ok) throw 0;
      const items = (j.items || []).map(xwItem);
      Object.assign(WARN, { items, rep:'', status:'ok', src:'xw', at:Date.now(), codes:new Set(items.map(i => i.code)) });
    } catch (e) { if (key !== placeKey()) return; if (!WARN.at || WARN.src !== 'xw') Object.assign(WARN, { status:'error', src:'xw' }); }
    renderWarn(); return;
  }
  for (const u of [CFG.warn, CFG.warnJma].filter(Boolean)) {
    try {
      const r = await fetch(u, { cache:'no-store' }); if (!r.ok) throw 0;
      const { items, rep } = parseWarn(await r.json());
      if (key !== placeKey()) return;
      Object.assign(WARN, { items, rep, status:'ok', src:'jma', at:Date.now(), codes:new Set(items.map(i => i.code)) });
      renderWarn(); return;
    } catch (e) { /* try the next source */ }
  }
  if (key !== placeKey()) return;
  if (!WARN.at) WARN.status = 'error';
  renderWarn();
}
const WO = { open:false, pinned:false, t:0, shown:false, tip:false, th:0 };
function renderWarn() {
  const st = $('wstrip'); if (!st) return;
  const n = WARN.items.length, chip = (ic, col, txt) => `<span class="chip"><i data-lucide="${ic}" class="w-3.5 h-3.5 ${col}"></i>${txt}</span>`;
  let inner;
  if (WARN.status === 'loading') inner = chip('loader', 'm', tl('Checking warnings…'));
  else if (WARN.status === 'error') inner = chip('circle-help', 'text-amber-400', tl('Warnings unavailable'));
  else if (WARN.status === 'nofeed') inner = chip('shield-question', 'm', tl('No warning feed for this country'));
  else if (WARN.status === 'nokey') inner = chip('shield-question', 'm', tl('Warnings not shown here'));
  else if (!n) inner = chip('shield-check', 'text-emerald-400', tl('No active warnings'));
  else inner = WARN.items.slice(0, 6).map(w => { const L = wLook(w); return `<span class="wb ${w.lv >= 3 ? 'p' : ''}" style="background:${L.c};color:${L.fg};--wc:${L.c};${L.ring ? `box-shadow:0 0 0 2px ${L.ring}` : ''}"><i data-lucide="${w.ic}" class="w-4 h-4"></i></span>`; }).join('')
    + (n > 6 ? `<span class="chip">+${n - 6}</span>` : '') + `<span class="text-xs m">${tlc('warn', '{n} active', { n })}</span>`;
  st.innerHTML = `<button type="button" class="wbtn" id="wbtn" aria-haspopup="dialog" aria-expanded="${WO.open}" aria-label="${esc(tl('Weather warnings for {p}', { p:tl(LOC.name) }))}">${inner}</button>${wTipHtml()}`;
  lucide.createIcons(); if (WO.open) drawWsheet();
}
function drawWsheet() {
  const s = $('wsheet'); if (!s) return; s.hidden = false;
  const fmt = iso => new Date(iso).toLocaleString(lc('en-GB'), { timeZone:LOC.tz, month:'short', day:'numeric', hour:'2-digit', minute:'2-digit' }) + ' ' + tzAb();
  const stx = { '発表':'Newly issued', '継続':'Continuing' };
  let body;
  const jma = WARN.src === 'jma', place = esc(tl(LOC.name));
  if (WARN.status === 'loading') body = `<div class="m text-sm flex-1 flex items-center justify-center">${tl(jma ? 'Checking the Japan Meteorological Agency…' : 'Checking official alerts…')}</div>`;
  else if (WARN.status === 'nofeed') body = `<div class="m text-sm flex-1 flex items-center justify-center text-center px-4">${tl("Official weather warnings for this country are not available from this site's data provider. Please check your national weather service.")}</div>`;
  else if (WARN.status === 'nokey') body = `<div class="m text-sm flex-1 flex items-center justify-center text-center px-4">${tl("This site doesn't show official weather warnings. Please check your national weather service.")}</div>`;
  else if (WARN.status === 'error') body = `<div class="m text-sm flex-1 flex items-center justify-center text-center px-4">${tl('The warning feed could not be loaded. It will retry every 5 minutes.')}${jma ? ' ' + tl('You can also check JMA directly using the link below.') : ''}</div>`;
  else if (!WARN.items.length) body = `<div class="flex-1 flex flex-col items-center justify-center gap-2 text-center"><span class="wb big" style="background:#10b981;color:#fff"><i data-lucide="shield-check" class="w-5 h-5"></i></span><div class="font-semibold">${tl('No warnings or advisories in effect')}</div><div class="m text-sm">${jma ? tl('JMA has nothing issued for {p} right now.', { p:place }) : tl('No official alerts are in force for {p} right now.', { p:place })}</div></div>`;
  else body = `<div class="flex flex-col gap-2 overflow-y-auto min-h-0">` + WARN.items.map(w => {
    const L = wLook(w);
    return `<div class="flex gap-3 rounded-2xl border border-white/10 bg-white/5 p-3"><span class="wb big ${w.lv >= 3 ? 'p' : ''}" style="background:${L.c};color:${L.fg};--wc:${L.c};${L.ring ? `box-shadow:0 0 0 2px ${L.ring}` : ''}"><i data-lucide="${w.ic}" class="w-5 h-5"></i></span><div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><b class="text-sm">${esc(wName(w))}</b><span class="chip !py-0${w.look ? '' : w.lv === 2 ? ' wl2' : w.lv === 3 ? ' wl3' : ' wl4'}"${w.look ? ` style="color:${L.c}"` : ''}>${w.look ? esc(tlc('sev', L.n)) : esc(tl('Level {n} · {name}', { n:w.lv, name:tl(L.n) }))}</span></div><div class="m text-xs">${w.jp && wName(w) !== w.jp ? esc(w.jp) + ' · ' : ''}${esc(LANG === 'ja' && stx[w.status] ? w.status : tl(stx[w.status] || w.status || ''))}</div><p class="text-xs mt-1">${esc(tl(w.note))}</p></div></div>`;
  }).join('') + '</div>';
  const chk = WARN.at ? tl(' · checked {t}', { t:new Date(WARN.at).toLocaleTimeString(lc('en-GB'), { timeZone:LOC.tz, hour:'2-digit', minute:'2-digit' }) }) : '';
  const foot = WARN.status === 'nokey' ? '' : !jma ? `<div class="m text-xs">${tl('Source: national weather services via Xweather')}${chk}</div>`
    : `<div class="m text-xs flex flex-wrap justify-between gap-x-4 gap-y-1"><span>${tl('Source: Japan Meteorological Agency')}${WARN.rep ? tl(' · issued {t}', { t:fmt(WARN.rep) }) : ''}${chk}</span><a class="underline" href="https://www.jma.go.jp/bosai/warning/#area_type=class20s&area_code=${esc(CFG.warnArea)}&lang=${LANG === 'ja' ? 'ja' : 'en'}" target="_blank" rel="noopener">${tl('Open JMA page')}</a></div>`;
  s.innerHTML = `<div class="sheet${WO.shown ? '' : ' sheet-in'} h-full p-4 flex flex-col gap-3 min-w-0 border border-white/10"><div class="flex justify-between items-center gap-2"><span class="text-sm font-semibold flex items-center gap-2"><i data-lucide="siren" class="w-4 h-4"></i>${tl('Weather warnings · {p}', { p:place })}</span><button type="button" class="btn !px-2" data-wclose aria-label="${tl('Close warnings')}">✕</button></div>${body}${foot}</div>`;
  WO.shown = true; lucide.createIcons();
}
/* Hovering the badges only shows a small tooltip (after a short pause); the full overlay opens on click / tap / Enter. */
function wTipHtml() {
  let b;
  if (WARN.status === 'loading') b = tl(WARN.src === 'jma' ? 'Checking the Japan Meteorological Agency…' : 'Checking official alerts…');
  else if (WARN.status === 'nofeed') b = tl('Official warnings for this country are not available here. Please check your national weather service.');
  else if (WARN.status === 'nokey') b = tl("This site doesn't show official weather warnings. Please check your national weather service.");
  else if (WARN.status === 'error') b = tl('Warnings could not be loaded.');
  else if (!WARN.items.length) b = tl('No warnings or advisories in effect for {p}.', { p:esc(tl(LOC.name)) });
  else b = WARN.items.slice(0, 5).map(w => `<div class="flex items-center gap-2"><i class="inline-block w-2.5 h-2.5 rounded-full shrink-0" style="background:${wLook(w).c};${w.lv === 5 ? 'box-shadow:0 0 0 1.5px #f0abfc' : ''}"></i>${esc(wName(w))}</div>`).join('') + (WARN.items.length > 5 ? `<div class="opacity-70">${tl('+{n} more', { n:WARN.items.length - 5 })}</div>` : '');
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

