/* =============================================================================
   modern-assets/js/core.js
   LOAD ORDER: 2 of 21   (after config.js)
   PURPOSE: Shared helpers used by every widget: DOM shortcut $, set() with change-flash, unit conversion (U,T,W,P,R,f),
            localStorage wrapper, value tweening, plus shared date / chart / fetch helpers.
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (71): placeNm, $, FLASH, FL, FLASH_BOX, flash, set, num, str, store, unitsFor, U0, U, OPTS, toF, toMph, toIn, T, W, P, R, f, D, distU, cbFt, cbU, cbV, cbDew, placePop, ago, TW, reduced, tweenMs, tween, esc, val, rainU, UREG, tl, tlc, lc, applyI18n, TZC, tzOff, wall, TZ_ABBR, tzAb, locHM, mkTabs, CW, CH, CL, CR, CT, CB, yAxis, JC, fetchJ, isHome, atHome, xwOn, placeKey, statsUrl, posQs, placeQs, locToday, UTCd, addD, addY, monthsBack, span
   NEEDS AT LOAD TIME (must already be loaded): i18n-early.js: LANG (first-visit units)
   USES AT RUN TIME (from other files):
      config.js: CFG, K, LOC, LOC_HOME (K also at load time: the pressTL / pressTH fix below the station block)
      site-settings.php: SITE.station (at load time: puts the admin Station page's values over CFG / LOC_HOME), SITE.noxw
      i18n-early.js: I18N, LANG, LANGS
   ============================================================================= */
/* ================= STATION FROM THE ADMIN AREA ================= */
/* The admin Station page's values (SITE.station, from site-settings.php) win over the ones in config.js. Done here and not in config.js,
   because an update keeps a config.js its owner has edited, and that older copy wouldn't know about this (2026-12-16). Runs before anything reads them. */
(() => {
  const s = typeof SITE === 'object' && SITE && SITE.station; if (!s || !isFinite(s.lat) || !isFinite(s.lon) || !s.name) return;
  Object.assign(CFG, { lat:s.lat, lon:s.lon, warnJma:s.warnJma || '', warnArea:s.warnArea || '', snowJma:!!s.snow, stationModel:s.model || '' });
  if (s.airport) CFG.airport = s.airport;
  if (CFG.radar) CFG.radar = CFG.radar.replace(/([?&]lat=)[^&]*/, '$1' + s.lat.toFixed(2)).replace(/([?&]lon=)[^&]*/, '$1' + s.lon.toFixed(2));
  Object.assign(LOC_HOME, { lat:s.lat, lon:s.lon, tz:s.tz, tzAbbr:'', name:s.name, region:s.region, country:s.country, cc:s.cc, horizon:s.horizon });   // tzAbbr: TZ_ABBR below knows JST and KST
  CFG.noStation = !!s.none;   // no weather station (2026-12-16): see atHome below
  CFG.viaLink = !!s.link; if (s.link) CFG.dataUrl = 'live.php';   // the station sends straight to this site (admin Station link, 2026-12-27): live.php serves that reading (CumulusMX's file when the link is quiet)
  if (s.file) CFG.dataUrl = 'live.php';                       // CumulusMX's file is elsewhere on this server (Station page, 2027-01-01): the browser can't fetch it, live.php reads it
})();
/* Today's pressure low / high are pressTL / pressTH in realtimegauges.txt. pressL / pressH are NOT today's: CumulusMX writes the station's
   all-time record low / high there (the gauges' scale; Fujisato 2026-12-25: pressH 30.56 inHg = 1034.9 hPa = the 2025-12-23 record, while
   today's high was 30.26 and the 12-month high 30.54), which made the Barometer card's
   12-month bar show a false "New high today". config.js mapped them wrongly from the start; a downloaded copy keeps its own config.js
   through updates (REL_KEEP), so the old mapping is corrected here. */
if (K.pressHi === 'pressH') K.pressHi = 'pressTH'; if (K.pressLo === 'pressL') K.pressLo = 'pressTL';

/* ================= HELPERS ================= */
const $ = id => document.getElementById(id);
/* set() also flashes a value when it changes (only the ids listed, and only for live updates, not unit/theme switches) */
const FLASH = new Set(['summary','temp','feels','dew','hum','cbase','hi','lo','ttrend','press','ptxt','p3h','pl','ph','pylo','pyhi','pyrst','pyrnv','rtoday','r7t','rrate','wpk','wrun','rpeak','rmonth','ryear','sunh','sundiff','rcm','rcy','rca','rcwet','rcp','scm','scy','sca','scp','rch','rcc','rcg','rcw','rcph','rcpl','rcat','rcwy','rclr','rcly','scda','scsd','scly','uv','uvlbl','uvmax','solar','solmax','solcur','wchill','ltn5','lthr','frac','frpc','ltday','rclt','snowd','sndep','sndch','snn24','snmax','snnorm','snpct','jpr','gaugetxt','rcsnw','rcsnd','tdnow','eclsub']);
const FL = { on:false, quiet:0, hold:0 }, FLASH_BOX = { temp:'tempbox' };   // temp flashes together with its °F / °C
function flash(e) { e.classList.remove('flash'); void e.offsetWidth; e.classList.add('flash'); }
const set = (id, v) => {
  const e = $(id); if (!e) return; const t = String(v), old = e.textContent; if (old === t) return; e.textContent = t;
  if (FL.on && !FL.quiet && !FL.hold && FLASH.has(id) && old !== '--' && old !== '') flash(FLASH_BOX[id] ? $(FLASH_BOX[id]) : e);
};
const num = (d, k) => { const v = parseFloat(d[K[k]]); return isNaN(v) ? null : v; };
const str = (d, k) => d[K[k]] ?? '';
const store = { get(k){ try{return localStorage.getItem(k)}catch(e){return null} }, set(k,v){ try{localStorage.setItem(k,v)}catch(e){} } };
const UREG = (String(navigator.language || '').match(/-([A-Za-z]{2})$/) || [])[1]?.toUpperCase() || '';
/* Units that go with a language (owner's rule, 2026-11-26): picking a language in the menu switches to these (app.js).
   English follows the browser's region: US °F / mph / inHg, UK °C / mph / hPa, elsewhere °C / km/h / hPa.
   Japanese, Chinese, Korean: °C / m/s / hPa (m/s is how JMA, Taiwan's CWA and KMA give wind). Other languages: °C / km/h / hPa. */
const unitsFor = lang => lang === 'en' ? (UREG === 'US' ? { t:'F', w:'mph', p:'inHg' } : UREG === 'GB' ? { t:'C', w:'mph', p:'hPa' } : { t:'C', w:'km/h', p:'hPa' })
  : { t:'C', w:['ja', 'zh', 'ko'].includes(lang) ? 'm/s' : 'km/h', p:'hPa' };
// First-time visitors: a US or UK browser gets its country's units whatever the language; anyone else gets their language's units. A saved choice always wins.
const U0 = UREG === 'US' || UREG === 'GB' ? unitsFor('en') : unitsFor(LANG);
const U = { t: store.get('ut') || U0.t, w: store.get('uw') || U0.w, p: store.get('up') || U0.p };
const OPTS = { t:['F','C'], w:['mph','km/h','m/s'], p:['inHg','hPa'] };

/* Normalise anything the file reports into F / mph / inHg / in, then convert for display */
const toF = (v,u) => u === 'C' ? v*9/5+32 : v;
const toMph = (v,u) => ({ 'km/h':v/1.609344, 'm/s':v/0.44704, 'kts':v*1.15078 }[u] ?? v);
const toIn = (v,u) => ({ hPa:v/33.8639, mb:v/33.8639, kPa:v/3.38639, mm:v/25.4 }[u] ?? v);
/* No reading (null) stays null = "--" in every unit; °C used to turn it into -17.8 while a place was loading (2026-12-16) */
const T = f => f == null ? null : U.t === 'C' ? (f-32)*5/9 : f;
const W = m => m == null ? null : U.w === 'km/h' ? m*1.609344 : U.w === 'm/s' ? m*0.44704 : m;
const P = i => i == null ? null : U.p === 'hPa' ? i*33.8639 : i;
const R = i => i == null ? null : U.t === 'C' ? i*25.4 : i;                 // rain follows the temperature toggle (mm / in)
const f = (v, n=0) => v == null ? '--' : v.toFixed(n);
const D = km => U.w === 'mph' ? km/1.609344 : km;
/* Cloud base estimate (owner's request 2026-12-08), the same rule CumulusMX uses: about 400 ft higher for every 1 °C between the air
   temperature and the dew point (1000 ft per 4.5 °F), i.e. where rising air cools to its dew point. Most reliable for fair-weather cumulus;
   not a measurement. Feet with mph, metres otherwise (like D/distU). cbDew = dew point (°F) from °F and humidity (Magnus), for log rows
   that hold only temperature and humidity. */
const cbFt = (tF, dF) => tF == null || dF == null || !isFinite(tF) || !isFinite(dF) ? null : Math.max(0, tF - dF) * 1000 / 4.5;
const cbU = () => U.w === 'mph' ? 'ft' : 'm', cbV = ft => U.w === 'mph' ? ft : ft * .3048;
const cbDew = (tF, rh) => { if (!isFinite(tF) || !(rh > 0)) return null; const c = (tF - 32) * 5 / 9, g = Math.log(Math.min(100, rh) / 100) + 17.62 * c / (243.12 + c); return 243.12 * g / (17.62 - g) * 9 / 5 + 32; };        // distance follows the wind unit (mph → miles; km/h or m/s → km)
const distU = () => U.w === 'mph' ? 'mi' : 'km';
/* Position a popup (shown with the Popover API, or position:fixed) next to the element that opened it: below it, or above when
   there is more room there; never wider than the screen and never past either edge (content scrolls inside instead).
   Returns false when the opener has scrolled out of view, so the caller can close the popup. Used by the quake chip and the TAF popup. */
function placePop(p, a, maxW) {
  const r = a.getBoundingClientRect(), vw = document.documentElement.clientWidth, vh = document.documentElement.clientHeight, gap = 8, edge = 8;   // client sizes leave out scrollbars
  if (r.bottom < 0 || r.top > vh) return false;
  // measuring with max-height 'none' resets the popup's own scroll position, and scrolling inside a popup fires the page's scroll
  // listeners that call this: keep it, or a long popup jumps back to the top while being scrolled (found 2026-12-03, strike map)
  const st = p.scrollTop, w = Math.min(maxW, vw - 2 * edge); p.style.width = w + 'px'; p.style.maxHeight = 'none';
  const h = p.offsetHeight, below = vh - r.bottom - gap - edge, above = r.top - gap - edge, down = h <= below || below >= above;
  const room = Math.max(120, down ? below : above), hh = Math.min(h, room);
  p.style.maxHeight = room + 'px';
  p.style.left = Math.max(edge, Math.min(r.left, vw - w - edge)) + 'px';
  p.style.top = Math.max(edge, down ? r.bottom + gap : r.top - gap - hh) + 'px';
  p.scrollTop = st; return true;
}
/* "just now" / "12 min ago" / "3 h ago" / "2 d ago" for a past time in ms */
// A place's name as shown: "Near Séné" when the point itself has no town (on the water; place.php "near"). Only for names standing alone;
// sentences such as "Air quality around {p}" keep LOC.name.
const placeNm = p => p.near ? tl('Near {p}', { p:p.name }) : tl(p.name);
const ago = ms => { const m = Math.max(0, Math.round((Date.now() - ms) / 60000)); return m < 1 ? tl('just now') : m < 60 ? tl('{n} min ago', { n:m }) : m < 2880 ? tl('{n} h ago', { n:Math.round(m/60) }) : tl('{n} d ago', { n:Math.round(m/1440) }); };

/* ================= SMOOTH VALUE ANIMATION =================
   Numbers (and the compass needle) glide to new values. Duration grows with the size of the change
   (about 80 ms per mph, 10 ms per degree) and is capped at 2 seconds. */
const TW = {}, reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const tweenMs = (diff, perUnit) => Math.min(2000, 250 + Math.abs(diff) * perUnit);
function tween(id, to, fmt, perUnit, k = 1) {
  const el = $(id); if (!el) return;
  if (to == null || !isFinite(to)) { el.textContent = '--'; delete TW[id]; return; }
  const st = TW[id] || (TW[id] = { v:null, unit:U.w, raf:0 });
  const jump = st.v == null || st.unit !== U.w || reduced(); st.unit = U.w;
  cancelAnimationFrame(st.raf);
  if (jump) { st.v = to; el.textContent = fmt(to); return; }
  if (Math.abs(to - st.v) < 1e-6) { el.textContent = fmt(to); return; }
  const from = st.v, t0 = performance.now(), dur = tweenMs((to - from) / k, perUnit);
  const step = now => {
    const p = Math.min(1, (now - t0) / dur);
    st.v = p < 1 ? from + (to - from) * (1 - Math.pow(1 - p, 3)) : to;
    el.textContent = fmt(st.v);
    if (p < 1) st.raf = requestAnimationFrame(step);
  };
  st.raf = requestAnimationFrame(step);
}

/* ================= TRANSLATION =================
   i18n-early.js loads the chosen language's pack into I18N. The English text is the key; anything untranslated stays English.
   tl('Peaks in {n} days', {n:3}) fills {name} slots (named tl, not t: several cards use a local t for temperature). tlc('uv', 'Low') looks up 'uv|Low' first, for words whose translation
   depends on where they appear. lc('en-GB') = the locale for dates/numbers: English keeps each call's own choice, other
   languages use their own (ja-JP …). applyI18n() translates the page's fixed text once at start-up. */
const tl = (s, v) => { let r = I18N[s] ?? s; if (v) r = r.replace(/\{(\w+)\}/g, (m, k) => v[k] ?? m); return r; };
const tlc = (ctx, s, v) => I18N[ctx + '|' + s] != null ? tl(ctx + '|' + s, v) : tl(s, v);
const lc = en => LANG === 'en' ? en : LANGS[LANG].tag;
function applyI18n(root = document.body) {
  if (LANG === 'en' && !Object.keys(I18N).length) return;   // English with the owner's own wording (admin area, lang-custom.php) still runs
  const key = s => s.replace(/\s+/g, ' ').trim(), w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT); let n;
  while ((n = w.nextNode())) { const k = key(n.nodeValue); if (k && I18N[k] != null) n.nodeValue = n.nodeValue.replace(/\S[\s\S]*\S|\S/, I18N[k]); }
  root.querySelectorAll('[aria-label],[title],[placeholder],[data-tip]').forEach(el => ['aria-label', 'title', 'placeholder', 'data-tip'].forEach(a => {
    const v = el.getAttribute(a); if (v && I18N[key(v)] != null) el.setAttribute(a, I18N[key(v)]); }));
}
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;' }[c]));
const val = x => typeof x === 'function' ? x() : x;
const rainU = () => U.t === 'C' ? 'mm' : 'in';
/* Time at the place being shown (LOC.tz, see config.js), daylight saving included; never a fixed "+9 h".
   tzOff(ms): how far the place's clock is ahead of UTC at that moment, in ms (worked out with Intl, remembered per 15 min, since
   zones only change offset on quarter hours). wall(ms): a Date whose UTC fields read the place's wall clock, for date/hour maths.
   tzAb(): short zone label for text ("JST" from LOC.tzAbbr, else the browser's, e.g. "EST", "GMT+1"). locHM(ms): "14:05" there. */
const TZC = { tz:'', f:null, m:new Map() };
function tzOff(ms = Date.now()) {
  if (TZC.tz !== LOC.tz) { TZC.tz = LOC.tz; TZC.m.clear(); TZC.f = new Intl.DateTimeFormat('en-US', { timeZone:LOC.tz, hourCycle:'h23', year:'numeric', month:'numeric', day:'numeric', hour:'numeric', minute:'numeric', second:'numeric' }); }
  const k = Math.floor(ms / 9e5); let o = TZC.m.get(k);
  if (o === undefined) {
    const p = {}; TZC.f.formatToParts(k * 9e5).forEach(x => p[x.type] = x.value);
    o = Date.UTC(+p.year, p.month - 1, +p.day, +p.hour % 24, +p.minute, +p.second) - k * 9e5;
    if (TZC.m.size > 5000) TZC.m.clear();
    TZC.m.set(k, o);
  }
  return o;
}
const wall = ms => new Date(ms + tzOff(ms));
// Browsers name more zones when told the country ("en-AU" gives AEDT, "en-FR" CET, "en-IN" IST); Japan and Korea still come out
// as "GMT+9", hence the small table. Anything unknown stays "GMT+n".
const TZ_ABBR = { 'Asia/Tokyo':'JST', 'Asia/Seoul':'KST' };
const tzAb = () => {
  if (LOC.tzAbbr || TZ_ABBR[LOC.tz]) return LOC.tzAbbr || TZ_ABBR[LOC.tz];
  let s = ''; try { s = (new Intl.DateTimeFormat(/^[A-Z]{2}$/.test(LOC.cc || '') ? 'en-' + LOC.cc : 'en-US', { timeZone:LOC.tz, timeZoneName:'short' }).formatToParts(new Date()).find(x => x.type === 'timeZoneName') || {}).value || ''; } catch (e) {}
  return s.replace(/^GMT\+0$/, 'GMT');
};
const locHM = ms => new Date(ms).toLocaleTimeString(lc('en-GB'), { timeZone:LOC.tz, hour:'2-digit', minute:'2-digit' });
function mkTabs(id, defs, cur, cb) {
  $(id).innerHTML = Object.entries(defs).map(([k,d]) => `<button type="button" class="btn ${k===cur?'!bg-sky-500/30':''}" data-k="${k}" aria-pressed="${k===cur}">${tl(d.n)}</button>`).join('');
  $(id).querySelectorAll('button').forEach(b => b.onclick = () => cb(b.dataset.k));
}
const CW = 640, CH = 200, CL = 42, CR = 8, CT = 10, CB = 22;
function yAxis(lo, hi, dp, Y) {
  let s = '';
  for (let i = 0; i <= 3; i++) { const v = lo + (hi-lo)*i/3, y = Y(v);
    s += `<line x1="${CL}" x2="${CW-CR}" y1="${y}" y2="${y}" stroke="currentColor" stroke-opacity=".1"/><text x="${CL-5}" y="${y+4}" text-anchor="end" font-size="10" fill="currentColor" opacity=".5">${v.toFixed(dp)}</text>`; }
  return s;
}
const JC = new Map(); setInterval(() => JC.clear(), 600000);
const fetchJ = u => { if (!JC.has(u)) JC.set(u, fetch(u).then(r => { if (!r.ok) throw 0; return r.json(); }).catch(e => { JC.delete(u); throw e; })); return JC.get(u); };
// Station or visitor place: the station's own files (realtimegauges.txt, stats.php MySQL) at home, Open-Meteo model data (wx.php)
// elsewhere, in the same shapes. placeKey() tells late answers for a previous place apart, so they can be dropped.
/* Two questions (2026-12-16). isHome(): is the owner's own place shown? Its fixed requests (forecast, alerts, earthquakes, airport, JMA) need no position.
   atHome(): is that place's own weather station shown? False for a visitor's place AND for a site without a station (CFG.noStation), whose home
   cards are then filled like a visitor's place: wx.php (Open-Meteo) + pws.php (nearby station), .homeonly parts hidden. */
const isHome = () => LOC.mode === 'home';
const atHome = () => isHome() && !CFG.noStation;
const xwOn = () => !(typeof SITE === 'object' && SITE && SITE.noxw);   // false = no Xweather key on the server: don't ask, use Open-Meteo
const placeKey = () => isHome() ? 'home' : LOC.lat + ',' + LOC.lon;
const statsUrl = qs => atHome() ? `${CFG.stats}?${qs}` : `${CFG.wx}?lat=${LOC.lat.toFixed(2)}&lon=${LOC.lon.toFixed(2)}&${qs}`;
const posQs = () => `&lat=${LOC.lat.toFixed(2)}&lon=${LOC.lon.toFixed(2)}`;        // wx.php and tide.php always need the position
const placeQs = () => isHome() ? '' : posQs();   // added to proxy URLs for a visitor place
const locToday = () => wall(Date.now()).toISOString().slice(0, 10);   // today's date at the place, 'YYYY-MM-DD'
const UTCd = s => new Date(s + 'T00:00:00Z');
const addD = (s, n) => { const d = UTCd(s); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };
const addY = (s, n) => { const d = UTCd(s); d.setUTCFullYear(d.getUTCFullYear() + n); return d.toISOString().slice(0, 10); };
const monthsBack = (s, n) => { const d = UTCd(s); d.setUTCDate(1); d.setUTCMonth(d.getUTCMonth() - n); return d.toISOString().slice(0, 10); };
const span = (a, b) => Math.round((UTCd(b) - UTCd(a)) / 864e5) + 1;
