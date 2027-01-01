/* =============================================================================
   modern-assets/js/app.js
   LOAD ORDER: 21 of 21   (after widgets/pws.js)
   PURPOSE: Start-up and glue, loaded last: realtime poll loop, unit/theme/clock toggles, radar embed, first render and all
            timers.
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (32): fitMenu, poll, liveState, liveTip, reloadForPlace, RM_WBOX, setRadar, labels, fitTip, TT, ttBox, ttHide, ttPlace, ttShow, ttFind, clock12, clockF, tickClock, showPlace, thAuto, sunTimes, sunLight, setThemeNow,
             themeTick, markTheme, thBusy, markUnits, thAct, thWait, applyCompass, HCH, hcOnly
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $, store
      config.js: CFG, MOCK
      render.js: render
      widgets/astronomy.js: drawAstro, loadAurora
      widgets/tides.js: loadTides
      widgets/quake-chip.js: loadQuakes
      widgets/airport.js: loadAirport
      widgets/forecast.js: loadAeris
      widgets/history-24h.js: loadStats
      widgets/history-period.js: initHist
      widgets/hero-warnings.js: loadWarn, renderWarn, warnReset, warnTick
      widgets/hero-sky.js: loadAQ
      widgets/wind.js: pollWindNow, wgridFit (same wind card height in both compass styles)
      widgets/wind-rose.js: ROSE_REFRESH
      widgets/place-picker.js: initPlace
      season-icon.js: setSeasonIcon
      i18n-early.js: LANG, LANGS, LANG_READY
   USES AT RUN TIME (from other files):
      site-early.js: cardOn, siteOrder, siteNotice, siteHit
      widgets/pws.js: pwsApply, pwsLoad, pwsReset, pwsShow
      core.js: $, FL, OPTS, U, set, store, unitsFor, str, toMph, tzAb, tl, lc, applyI18n, isHome, atHome, placeKey, statsUrl, esc
      config.js: CFG, K, MOCK, LOC
      widgets/wind-rose.js: ROSE, loadRose
      widgets/wind.js: WN
      widgets/history-24h.js: S, loadStats
      widgets/history-period.js: loadHist
      widgets/barometer.js: pbuf
      widgets/forecast.js: aerisData, hourly, loadAeris
      widgets/outlook.js: outlookReset, xwTick
      widgets/hero-warnings.js: WARN, jmaHere
      widgets/hero-sky.js: AQ, loadAQ, skyWaitStart
      widgets/snow.js: SNOW, SNOWT (reset for a new place)
      widgets/quake-chip.js: QK, loadQuakes
      widgets/fire-chip.js: loadFires
      widgets/airport.js: apForPlace, AP
      widgets/astronomy.js: loadAurora
      render.js: last, render
   DOM IDs TOUCHED: livei, livesay, langchip, langtxt, langopts, nowtitle, c12, c24, cambox, camclose, camdlg, camopen, clock, clockap, clockchip, clocktz, ftabout, live, nowplace, station, livetxt, radar, up, ut, uw; makes rmshow
   ============================================================================= */
/* ================= DATA LOOP ================= */
// Station: CumulusMX's realtimegauges.txt every CFG.interval. Visitor place: wx.php?a=now (model data that changes every
// 15 minutes and is saved for 10 on the server), so at most once a minute, or at once after a place switch (force).
async function poll(force) {
  const dot = $('live').firstElementChild, home = atHome(), key = placeKey();
  if (!home && !force && poll.key === key && Date.now() - poll.at < 60000) return;
  poll.key = key; poll.at = Date.now();
  try {
    const tPoll = Date.now(), r = await fetch(home ? CFG.dataUrl + '?_=' + tPoll : statsUrl('a=now'), { cache:'no-store' });
    if (!r.ok) throw 0;
    const live = await r.json();
    if (key !== placeKey()) return;                                   // the place changed while this was loading
    if (!home && !live.date) throw 0;
    if (!poll.live) { poll.live = true; ROSE.today = null; ROSE.todayAt = 0; }   // first real reading replaces the demo rose
    const lw = parseFloat(live[K.wlatest]); if (home && isFinite(lw) && tPoll >= WN.t) { WN.t = tPoll; WN.mph = toMph(lw, str(live, 'wUnit') || 'mph'); }
    poll.model = home ? null : live;                                  // a place: keep the model reading so pws.js can redraw it with station values
    const shown = home ? live : pwsApply(live);                       // nearby personal weather station (pws.js) for the Now card, when one is known
    render(shown); FL.on = true;
    // Station data older than 10 minutes (CumulusMX timeUTC "y,m,d,H,M,S", month from 1) = the station has stopped sending: "Offline"
    const tu = home ? String(live.timeUTC || '').split(',').map(Number) : [], age = tu.length === 6 && tu.every(isFinite) ? (Date.now() - Date.UTC(tu[0], tu[1] - 1, tu[2], tu[3], tu[4], tu[5])) / 6e4 : 0, stale = age > 10;
    dot.className = 'w-2 h-2 rounded-full bg-emerald-400' + (home && !stale ? ' livepulse' : ''); $('live').dataset.ok = '1'; set('livetxt', tl(stale ? 'Offline' : home || shown.pws ? 'Live' : 'Estimated'));   // the dot pulses only for fresh CumulusMX readings (owner 2026-12-17: beside a place's pulsing amber (i) it was too much); data-ok = this place's data arrived (pws.js)
    if (home) { liveTip(stale ? tl('No new reading from the station: the last one came {t}.', { t:ago(Date.now() - age * 6e4) }) : ''); liveState(stale ? 'off' : 'on'); }
    if (!home) { if ($('live').dataset.st === 'na') pwsShow(); pwsLoad(); }   // data back after a break: the grey dot goes at once (pwsLoad may wait up to 5 min)
  } catch (e) {
    if (key !== placeKey()) return;
    if (home && last === MOCK && !poll.rendered) render(MOCK);
    dot.className = 'w-2 h-2 rounded-full bg-emerald-400'; delete $('live').dataset.ok; set('livetxt', tl(home ? 'Demo data' : 'Unavailable'));   // offline: same green, but still (owner's choice 2026-11-27)
    liveState(home ? 'off' : 'na');   // the station can't be read: red outline + dot; a place whose model data can't be reached: grey dot, plain outline
  }
  poll.rendered = true;
}
/* Live chip outline (owner's request 2026-12-11): green (the Live dot's colour) while a real station is reporting (the home station,
   or a nearby Windy station for a place), red when that station is offline (home: file unreadable or older than 10 min; place: the
   Windy station known for it stopped reporting, pws.js), plain when there is no station (model estimates). The dot matches (owner 2026-12-11):
   red with a red outline, grey ('na') when a place's data can't be reached, else the green Live dot. */
/* The chip's explanation (2026-12-16: a title before, which phones and keyboards never showed, so an amber note above the cards repeated it and
   pushed the page down for every place but the station). A .tip that also opens by tap (focus); Esc or a tap elsewhere closes it. */
function liveTip(t) {
  const e = $('live'); if ((e.dataset.tip || '') === t) return;
  $('livesay').textContent = t; e.classList.toggle('tip', !!t);
  if (t) { e.dataset.tip = t; e.tabIndex = 0; } else { delete e.dataset.tip; e.removeAttribute('tabindex'); }
}
$('live').addEventListener('click', () => {});   // iPhones only treat an element with a click handler as tappable
document.addEventListener('pointerdown', e => { if (document.activeElement === $('live') && !$('live').contains(e.target)) $('live').blur(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && document.activeElement === $('live')) $('live').blur(); });
function liveState(s) { const e = $('live'); if (s) e.dataset.st = s; else delete e.dataset.st; }
/* Called by place-picker.js after LOC changes: blank the cards (so the old place's numbers never show under the new name),
   forget the old place's history, and load the new place's data. */
// Returns, per card (data-card), a promise that settles when its data for the new place is in (place-picker.js plSwap)
function reloadForPlace() {
  S = null; SNOW = null; SNOWT = 0; skyWaitStart(); pbuf = []; ROSE.today = null; ROSE.todayAt = 0; WN.mph = null; poll.model = null; pwsReset();
  FL.quiet = 1; render({}); FL.quiet = 0;
  const now = poll(true), st = loadStats(), hist = loadHist(), rose = ROSE.mode !== 'today' ? loadRose() : now;
  // Forecast, outlook chips, air quality, quakes, airport and radar for the new place (each drops answers for an old place)
  aerisData = null; hourly = null; $('aeris').textContent = ''; outlookReset(); AQ.pm = AQ.dust = null; QK = null;
  const fc = loadAeris(), ap = apForPlace().then(async () => { for (let i = 0; cardOn('airport') && AP.busy && i < 80; i++) await new Promise(r => setTimeout(r, 100)); });   // the chosen airport's reports load in a second step
  loadAQ(); loadQuakes(); loadFires(); setRadar(); loadAurora(); loadSnow(); loadTides();   // loadTides: tides for a place near the sea (tides.js); aurora advice depends on the place's latitude; loadSnow: JMA snow, the station or a place in Japan
  setTimeout(xwTick, 3000);
  warnReset(); renderWarn(); loadWarn();   // warnings for the new place   // outlook chips for the new place, like at start-up (the hourly forecast is there by then for the rain/thunder checks)
  return { now, wind:now, pressure:now, rain:now, uv:now, forecast:fc, day24:st, records:st, history:hist, rose, airport:ap };
}

/* ================= UI ================= */
function labels() { set('ut','°'+U.t); set('uw',U.w); set('up',U.p); }
/* Unit selectors work like the clock chip: hover (or focus) the chip, then pick an option. The chosen one is highlighted. */
function markUnits() { document.querySelectorAll('[data-u]').forEach(b => { const on = U[b.dataset.u] === b.dataset.v; b.classList.toggle('bg-sky-500/40', on); b.setAttribute('aria-pressed', on); }); }
document.querySelectorAll('[data-u]').forEach(b => b.addEventListener('click', () => {
  const k = b.dataset.u; U[k] = b.dataset.v; store.set('u'+k, U[k]); labels(); markUnits(); FL.quiet = 1; render(last); FL.quiet = 0;
}));
markUnits();
/* The saved theme is applied earlier, in <head>, by theme-early.js (so the page never flashes dark first). */
/* Theme selector: same hover/focus chip as the units; the current theme is highlighted */
/* Auto theme (owner's request 2026-12-08): light from sunrise to sunset at the place shown (was ±15 min until 2026-12-10; LOC, astronomy.js
   astro()), dark otherwise; saved as theme = 'auto'. The switch moments for yesterday..+3 days are kept in localStorage 'themesun'
   ([[lightFrom, darkFrom] ms]…) so theme-early.js can pick the right theme before the first paint. Someone watching at that moment:
   the switch waits while they are using the page (pointer/keys in the last 20 s, a popup or menu open, typing), at most 10 minutes,
   then the whole page cross-fades over 3 s (View Transitions; instant with reduced motion or in browsers without it). The admin
   can switch the option off (SITE.look.noauto): the button is hidden and a saved 'auto' counts as no choice (site-early.js). */
const thAuto = () => { const t = store.get('theme'), L = SITE.look || {}; return t === 'auto' ? !L.noauto : !t && L.mode === 'sun'; };   // also a visitor who never chose, when the admin's theme for new visitors is Auto (2026-12-09)
function sunTimes() {
  if (typeof astro !== 'function') return null; const out = [], rad = Math.PI / 180;
  for (let o = -1; o <= 3; o++) {
    const a = astro(o), mid = Date.now() + o * 864e5 - a.cur * 6e4;   // that day's local midnight
    if (isFinite(a.rise) && isFinite(a.set)) out.push([Math.round(mid + a.rise * 6e4), Math.round(mid + a.set * 6e4)]);   // exactly at sunrise / sunset, the moments the Now card turns to its day / night sky (owner 2026-12-10: 15 min apart looked odd)
    else if (90 - Math.abs(LOC.lat - a.dec / rad) > 0) out.push([Math.round(mid), Math.round(mid + 864e5)]);   // midnight sun: light all day (polar night: no entry = dark)
  }
  store.set('themesun', JSON.stringify(out)); return out;
}
const sunLight = () => { const s = sunTimes(), n = Date.now(); return s ? s.some(([a, b]) => n >= a && n < b) : document.documentElement.classList.contains('light'); };
function setThemeNow(l) { document.documentElement.classList.toggle('light', l); markTheme(); FL.quiet = 1; render(last); FL.quiet = 0; rmDraw(); }
let thAct = 0, thWait = 0;
['pointerdown', 'pointermove', 'keydown', 'wheel', 'touchstart'].forEach(ev => addEventListener(ev, () => { thAct = Date.now(); }, { passive:true, capture:true }));
const thBusy = () => { if (Date.now() - thAct < 2e4) return true; const a = document.activeElement;
  if (a && (a.matches('input, textarea, select') || a.closest('.group[tabindex]'))) return true;
  try { if (document.querySelector(':popover-open')) return true; } catch (e) {} return false; };
function themeTick(now) {
  if (!thAuto()) { thWait = 0; return; }
  const want = sunLight(); if (want === document.documentElement.classList.contains('light')) { thWait = 0; return; }
  if (now) { thWait = 0; document.documentElement.classList.toggle('light', want); markTheme(); return; }   // start-up / new place (showPlace): the cards are drawn next anyway
  if (document.hidden) { thWait = 0; setThemeNow(want); return; }          // tab not visible: nobody sees it change
  if (!thWait) thWait = Date.now();
  if (thBusy() && Date.now() - thWait < 6e5) return;                      // someone is using the page: try again in 30 s (at most 10 min)
  thWait = 0;
  if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) { document.documentElement.classList.add('thfade'); document.startViewTransition(() => setThemeNow(want)).finished.finally(() => document.documentElement.classList.remove('thfade')); }
  else setThemeNow(want);
}
/* Theme selector: same hover/focus chip as the units; the current choice is highlighted (Auto when it is on, else light / dark) */
function markTheme() { const l = document.documentElement.classList.contains('light'), au = thAuto(); document.querySelectorAll('[data-th]').forEach(b => { const on = b.dataset.th === 'auto' ? au : !au && (b.dataset.th === 'light') === l; b.classList.toggle('bg-sky-500/40', on); b.setAttribute('aria-pressed', on); }); }
if ((SITE.look || {}).noauto) $('thauto').remove();
document.querySelectorAll('[data-th]').forEach(b => b.addEventListener('click', () => {
  store.set('theme', b.dataset.th); setThemeNow(b.dataset.th === 'auto' ? sunLight() : b.dataset.th === 'light');
}));
markTheme(); setInterval(() => themeTick(), 3e4);   // the first check is in showPlace (LOC is known there)
/* Language chip: lists the languages that have a pack (i18n-early.js LANG_READY). Choosing one saves it and reloads the page,
   so every text (fixed and built by the widgets) is drawn in the new language. A ?lang= in the address is dropped.
   Only the languages switched on in the admin area are listed; with just one there is nothing to choose, so the chip is hidden. */
if (LANG_READY.length < 2) $('langchip').style.display = 'none';
$('langtxt').textContent = LANGS[LANG].n;
{ const n = LANG_READY.length, ph = matchMedia('(max-width:480px)').matches;   // menu columns: balanced rows (overlays.css); phones at most 3 (10 names don't fit in 4)
  $('langopts').style.setProperty('--lc', ph ? (n <= 3 ? n : n % 3 === 1 ? 2 : 3) : n <= 4 ? n : Math.min(4, Math.ceil(n / 2))); }
$('langopts').innerHTML = LANG_READY.map(l => `<button type="button" data-lang="${l}" class="px-3 py-1 rounded-full whitespace-nowrap${l === LANG ? ' bg-sky-500/40' : ''}" lang="${l}">${LANGS[l].n}</button>`).join('');
$('langopts').addEventListener('click', e => {
  const b = e.target.closest('[data-lang]'); if (!b || b.dataset.lang === LANG) return;
  store.set('lang', b.dataset.lang);
  { const nu = unitsFor(b.dataset.lang); for (const k in nu) store.set('u' + k, nu[k]); }   // a new language also brings its country's units (still changeable afterwards)
  const u = new URL(location.href); u.searchParams.delete('lang'); location.replace(u);
});

/* Wind compass style: Modern (default) or Simple; chosen with the two-button switch in the Wind card's corner (#compasschip; a hover menu until 2026-12-14) */
function applyCompass(m) {
  document.documentElement.dataset.compass = m; if (typeof wgridFit === 'function') wgridFit();   // both styles share one dial since 2026-12-11 (letters inside the ring), so the view no longer changes
  set('cmode', tl(m === 'simple' ? 'Simple' : 'Modern'));
  document.querySelectorAll('[data-cp]').forEach(b => b.setAttribute('aria-pressed', b.dataset.cp === m));   // look from aria-pressed (overlays.css .wseg; the old bg-sky-500/40 tint is !important and would hide the solid accent)
}
document.querySelectorAll('[data-cp]').forEach(b => b.addEventListener('click', () => { store.set('compass', b.dataset.cp); applyCompass(b.dataset.cp); }));
applyCompass(store.get('compass') === 'simple' ? 'simple' : 'modern');

/* Hover chips (clock, units, theme, compass): choosing an option closes the menu at once.
   The chip gets class "shut" (hides the menu even while the pointer or focus is still on it). It is lifted when the mouse
   leaves, or when the chip is pressed again (touch screens have no "leave"), so the menu can be opened again. */
document.addEventListener('click', e => {
  const b = e.target.closest('.group[tabindex] button'); if (!b) return;
  b.closest('.group[tabindex]').classList.add('shut'); b.blur();
});
/* Only one menu at a time (owner's report 2026-12-08: a clicked/tapped chip kept its menu open through focus while the next chip's menu
   opened on hover, so two menus lay over each other, on computers, iPad and phones). Using a chip (pointer enters, pressed, or focus
   arrives) shuts every other chip and takes focus out of it; a shut chip opens again as soon as it is used itself. Esc closes the
   menu and leaves focus on the chip; a press anywhere else closes any menu held open by focus (touch screens have no "leave"). */
/* Keep an open menu on the screen (owner's report 2026-12-31: on a phone the language chip wraps to the left edge, its menu opened leftwards
   and half the languages, English among them, were out of reach). Measured each time a menu opens, because the chips wrap differently per
   phone, language and text size: starts at the chip's left edge (language: ends at its right edge when that fits) and is moved
   just enough. The language list also drops a column while the names don't fit side by side (large text). */
function fitMenu(c) {
  const m = c.querySelector(':scope > span.absolute'), o = c.id === 'langchip' ? $('langopts') : null, s = m && m.style; if (!m) return;
  s.setProperty('display', 'block', 'important'); s.left = '0'; s.right = 'auto';   // shown while measuring, also when "shut"
  if (o) { let n = +(o.dataset.lc = o.dataset.lc || o.style.getPropertyValue('--lc')); o.style.setProperty('--lc', n); while (n > 1 && o.scrollWidth > o.clientWidth + 1) o.style.setProperty('--lc', --n); }
  const vw = document.documentElement.clientWidth, cr = c.getBoundingClientRect(), w = m.getBoundingClientRect().width;
  const x = o && cr.right - w >= 8 ? cr.right - w : Math.max(8, Math.min(cr.left, vw - 8 - w));
  s.left = Math.round(x - cr.left - c.clientLeft) + 'px'; s.removeProperty('display');
}
const HCH = [...document.querySelectorAll('.group[tabindex]')];
const hcOnly = c => HCH.forEach(o => { if (o === c) return; o.classList.add('shut'); if (o.contains(document.activeElement)) document.activeElement.blur(); });
HCH.forEach(c => {
  c.addEventListener('mouseleave', () => c.classList.remove('shut'));
  c.addEventListener('pointerenter', () => { c.classList.remove('shut'); hcOnly(c); fitMenu(c); });
  c.addEventListener('pointerdown', e => { if (!e.target.closest('button')) c.classList.remove('shut'); hcOnly(c); });
  c.addEventListener('focusin', e => { if (!c.contains(e.relatedTarget)) c.classList.remove('shut'); hcOnly(c); fitMenu(c); });
  c.addEventListener('keydown', e => { if (e.key === 'Escape' && !c.classList.contains('shut')) { c.classList.add('shut'); c.focus(); } else if ((e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') && e.target === c) { e.preventDefault(); c.classList.remove('shut'); } });
});
document.addEventListener('pointerdown', e => { if (e.target.closest('.group[tabindex]')) return; const a = document.activeElement; if (a && a.closest && a.closest('.group[tabindex]')) a.blur(); HCH.forEach(o => o.classList.add('shut')); });

/* Hover tooltips (.tip, text drawn by CSS ::after in base.css): when one starts to show, nudge it sideways (--tipx) just enough
   to keep it fully on screen, so it never pokes past the edge of a phone. pointerover also fires for a tap; focusin for the keyboard. */
function fitTip(e) {
  const t = e.target.closest && e.target.closest('.tip[data-tip]'); if (!t) return;
  t.style.setProperty('--tipx', '0px');
  const vw = document.documentElement.clientWidth, edge = 8, r = t.getBoundingClientRect();
  const w = parseFloat(getComputedStyle(t, '::after').width) || Math.min(272, vw * .85);   // the tooltip's real width once shown
  const left = t.classList.contains('tip-r') ? r.right - w : r.left;                       // .tip-r tooltips grow leftwards
  t.style.setProperty('--tipx', Math.round(Math.max(edge, Math.min(left, vw - edge - w)) - left) + 'px');
}
document.addEventListener('pointerover', fitTip); document.addEventListener('focusin', fitTip);

/* One tooltip look for the whole page (owner's report 2026-12-26: the road chip showed the browser's own black box while the trend chip showed
   the site's rounded tooltip). Every element with a title="" (chips, forecast tiles, bars, buttons… about 20 places, also titles set later)
   gets the same dark rounded box as .tip (base.css). While it shows, the title moves to data-ttl so the browser's own box can't appear
   too, and the box is the element's aria-describedby (screen readers keep the text). It is a manual popover, so it is drawn in the browser's top
   layer, above cards and open popups. Mouse/pen hover after 150 ms, or keyboard focus; touch never had title tooltips. Esc, a press, a scroll
   or the element leaving the page hides it. Never set a title through this box: just set the element's title as before. */
const TT = { el:null, at:null, tm:0, mo:null };
function ttBox() {
  if (TT.el) return TT.el;
  const b = TT.el = document.createElement('div'); b.id = 'ttip'; b.className = 'ttip'; b.setAttribute('role', 'tooltip');
  if (b.showPopover) b.popover = 'manual';
  document.body.appendChild(b); return b;
}
function ttHide() {
  clearTimeout(TT.tm); const a = TT.at; if (!a) return; TT.at = null; if (TT.mo) TT.mo.disconnect();
  if (a.dataset.ttl != null && !a.hasAttribute('title')) a.setAttribute('title', a.dataset.ttl);
  delete a.dataset.ttl;
  const d = (a.getAttribute('aria-describedby') || '').split(' ').filter(x => x && x !== 'ttip').join(' ');
  if (d) a.setAttribute('aria-describedby', d); else a.removeAttribute('aria-describedby');
  const b = TT.el; b.classList.remove('on'); try { b.hidePopover && b.hidePopover(); } catch (e) {}
}
function ttPlace() {
  const a = TT.at, b = TT.el; if (!a || !b) return;
  const r = a.getBoundingClientRect(), vw = document.documentElement.clientWidth, vh = innerHeight, w = b.offsetWidth, h = b.offsetHeight, edge = 8;
  let top = r.top - h - 8; if (top < edge) top = Math.min(r.bottom + 8, vh - h - edge);   // above like .tip, below when there is no room
  b.style.left = Math.round(Math.max(edge, Math.min(r.left, vw - edge - w))) + 'px'; b.style.top = Math.round(Math.max(edge, top)) + 'px';
}
function ttShow(a) {
  if (TT.at === a) return; ttHide();
  const txt = a.getAttribute('title'); if (!txt || !txt.trim()) return;
  const b = ttBox(); TT.at = a; a.dataset.ttl = txt; a.removeAttribute('title');
  a.setAttribute('aria-describedby', ((a.getAttribute('aria-describedby') || '') + ' ttip').trim());
  b.textContent = txt;
  try { b.showPopover && b.showPopover(); } catch (e) {}
  ttPlace(); b.classList.add('on');
  // Code that rewrites the title while the box shows (live values) updates the box instead of bringing the browser's own one back
  TT.mo = TT.mo || new MutationObserver(() => { const x = TT.at; if (!x) return; if (!x.isConnected) { ttHide(); return; }
    const t = x.getAttribute('title'); if (t != null) { x.dataset.ttl = t; x.removeAttribute('title'); if (t.trim()) { TT.el.textContent = t; ttPlace(); } else ttHide(); } });
  TT.mo.observe(a, { attributes:true, attributeFilter:['title'] }); TT.mo.observe(document.body, { childList:true, subtree:true });
}
const ttFind = n => n && n.closest ? n.closest('[title]:not(svg title, iframe, html, head, link, style)') : null;
document.addEventListener('pointerover', e => {
  if (e.pointerType === 'touch') return;
  const a = ttFind(e.target);
  if (!a) { if (TT.at && !TT.at.contains(e.target)) ttHide(); clearTimeout(TT.tm); return; }
  if (a === TT.at) return;
  clearTimeout(TT.tm); if (TT.at) ttHide(); TT.tm = setTimeout(() => { if (a.isConnected && a.matches(':hover')) ttShow(a); }, 150);
});
document.addEventListener('pointerout', e => { const a = TT.at; if (a && !(e.relatedTarget && a.contains(e.relatedTarget)) && document.activeElement !== a) ttHide(); });
document.addEventListener('focusin', e => { const a = ttFind(e.target); if (a && a === e.target && a.matches(':focus-visible')) ttShow(a); });
document.addEventListener('focusout', e => { if (TT.at && e.target === TT.at) ttHide(); });
document.addEventListener('pointerdown', ttHide, true);
document.addEventListener('keydown', e => { if (e.key === 'Escape') ttHide(); });
addEventListener('scroll', ttHide, { passive:true, capture:true }); addEventListener('resize', ttHide);

/* Place name in the title, header, clock and "Now in …" (from LOC in config.js). The HTML already holds the station's text for
   the first paint; this rewrites it whenever the place changes (go-global plan, step 3). */
function showPlace() {
  const nm = tl(LOC.name);                                  // the station's names are translated; visitor places come named in the page language
  document.title = tl('{p} Weather', { p:nm });
  const full = [placeNm(LOC), ...[LOC.region, LOC.country].filter(Boolean).map(x => tl(x))].join(tl(', '));
  $('station').textContent = full;
  if (isHome()) $('ftabout').textContent = tl(CFG.noStation ? 'Weather for {p}: temperature, wind, rain, forecast, radar, warnings, history and records.'
    : 'Live weather from a personal weather station in {p}: temperature, wind, rain, forecast, radar, warnings, history and records.', { p:full });   // = index.php's meta description (lib/seo.php SEO_DESC / SEO_DESC_NS); .hereonly
  $('nowtitle').textContent = tl(LOC.near ? 'Now near {p}' : 'Now in {p}', { p:nm });
  if (CFG.stationModel) { $('stmodel').textContent = CFG.viaLink ? CFG.stationModel : `${CFG.stationModel} • CumulusMX`; $('ftmodel').textContent = tl(CFG.viaLink ? '{m} station ·' : '{m} station (CumulusMX) ·', { m:CFG.stationModel }) + ' '; }   // config.js, not written into the page; no CumulusMX when the station sends directly (CFG.viaLink)
  $('clocktz').textContent = tzAb();
  $('clockchip').setAttribute('aria-label', tl('Current time in {p}. Hover or focus to switch between 12 and 24 hour display.', { p:nm }));
  clockF = null;   // the clock formatter is tied to the old time zone
  // Station-only parts (Davis chip, 2-second wind, CumulusMX forecast sentence, sunshine, version) hide for visitor places (.homeonly)
  document.documentElement.classList.toggle('placemode', !atHome()); document.documentElement.classList.toggle('awaymode', !isHome());   // awaymode: a visitor's place (hides .hereonly)
  if (typeof setSeasonIcon === 'function') setSeasonIcon(LOC.lat, LOC.tz);   // season-icon.js: the place's season (southern places reversed)
  liveTip(atHome() ? '' : tl('Estimated from computer weather models (Open-Meteo) for this area, not measured by a weather station.'));
  { const i = $('livei'); i.hidden = atHome(); i.classList.remove('lipulse'); void i.offsetWidth; i.classList.add('lipulse'); }   // amber (i): pulses again for each place opened
  if (!atHome()) { liveState(''); $('live').firstElementChild.classList.remove('livepulse'); set('livetxt', tl('Estimated')); }   // a new place starts plain; pws.js turns it green when a nearby station is found
  $('ftjma').hidden = !CFG.snowJma;                         // credit for JMA's gauges only where they are used
  themeTick(true);   // Auto theme: the new place's own sunrise / sunset
}
/* Clock: fixed-width digits so the zone label never shifts; hover (or focus) the clock to pick 12 h / 24 h */
let clock12 = store.get('clock12') === '1', clockF = null;
function tickClock() {
  if (!clockF || clockF.h12 !== clock12) clockF = { h12:clock12, f:new Intl.DateTimeFormat(lc('en-US'), { timeZone:LOC.tz, hourCycle:clock12 ? 'h12' : 'h23', hour:'2-digit', minute:'2-digit', second:'2-digit' }) };
  const p = Object.fromEntries(clockF.f.formatToParts(new Date()).map(x => [x.type, x.value]));
  set('clock', `${p.hour}:${p.minute}:${p.second}`); set('clockap', clock12 ? p.dayPeriod : '');
  $('clockap').style.display = clock12 ? '' : 'none';
  $('c12').classList.toggle('bg-sky-500/40', clock12); $('c24').classList.toggle('bg-sky-500/40', !clock12);
}
$('c12').addEventListener('click', () => { clock12 = true; store.set('clock12', '1'); tickClock(); rmDraw(); });
$('c24').addEventListener('click', () => { clock12 = false; store.set('clock12', '0'); tickClock(); rmDraw(); });
siteOrder();   // site-early.js: put the cards in the admin area's order in the page itself (Tab order), before the radar iframe exists
applyI18n(); for (const a of document.querySelectorAll('.pvlink')) a.href = 'privacy.php?lang=' + LANG; siteNotice(); initPlace(); showPlace(); document.documentElement.classList.remove('i18nwait'); tickClock(); setInterval(tickClock, 1000);   // initPlace (place-picker.js) may switch LOC to the visitor's place first

const RM_WBOX = $('radar').className;   // the box's look for the Windy map (index.html)
/* Radar: our own map from Xweather pictures (widgets/radar.js, 2026-12-19). Without an Xweather key, or when its first picture can't be had
   (setRadar(true)): the Windy embed from CFG.radar, centred on the place shown (its lat= / lon= parameters swapped). Rebuilt only when that changes. */
function setRadar(windy) {
  if (!cardOn('forecast')) return;   // Forecast & radar card hidden in the admin area: don't load the Windy map
  if (!windy && rmOn()) { setRadar.u = null; const k = placeKey(); if (RM.on && RM.k === k) return; rmStart(() => setRadar(true)); RM.k = k; return; }
  if (RM.on) rmEnd(); $('radar').className = RM_WBOX; $('ftradar').textContent = 'Windy.com'; $('ftradar').href = 'https://www.windy.com/';
  if (!CFG.radar) { $('radar').textContent = 'Radar placeholder: set CFG.radar to your METAR / radar embed URL.'; return; }
  let u = isHome() ? CFG.radar : CFG.radar.replace(/([?&]lat=)[^&]*/, '$1' + LOC.lat.toFixed(2)).replace(/([?&]lon=)[^&]*/, '$1' + LOC.lon.toFixed(2));
  if (/^https:\/\/embed\.windy\.com\//.test(u)) u = u.replace(/([?&]marker=)true/, '$1');   // no Windy marker: its value label ("0 dBZ") doesn't fit our short map and looked like a fault (owner's choice 2026-12-19); done here so a config.js kept by an update gets it too
  if (setRadar.u === u) return; setRadar.u = u;
  /* Another company's page: only after the visitor asks for it (2026-12-31, Europe's privacy rules), remembered for this browser tab */
  const ok = () => { try { return sessionStorage.getItem('radarok') === '1'; } catch (e) { return setRadar.ok; } };
  if (new URL(u, location.href).origin !== location.origin && !ok()) {
    const h = new URL(u, location.href).hostname, s = /(^|\.)windy\.com$/.test(h) ? 'Windy.com' : h;
    $('radar').innerHTML = `<div class="rmask"><p>${esc(tl('This map comes from {s}, a separate service. If you show it, {s} sees your internet address and may store data in your browser.', { s }))}</p><button type="button" class="plact" id="rmshow">${esc(tl('Show the map'))}</button></div>`;
    $('rmshow').addEventListener('click', () => { setRadar.ok = true; try { sessionStorage.setItem('radarok', '1'); } catch (e) {} setRadar.u = null; setRadar(true); const f = $('radar').querySelector('iframe'); if (f) f.focus(); }); return;
  }
  $('radar').innerHTML = `<iframe src="${esc(u)}" class="w-full h-full border-0" loading="lazy" title="Radar"></iframe>`;
  if (poll.rendered) { const f = $('radar').firstElementChild; f.classList.add('rdwait'); f.addEventListener('load', () => f.classList.remove('rdwait')); }   // a new place: Windy's map fades in when it has loaded
}
setRadar();
/* WEB CAM (disabled for now): remove these comment marks together with the HTML ones to enable.
$('camopen').addEventListener('click', () => {
  if (CFG.webcam) $('cambox').innerHTML = `<img src="${CFG.webcam}?_=${Date.now()}" alt="Live web cam" class="w-full h-full object-cover">`;
  $('camdlg').showModal();
});
$('camclose').addEventListener('click', () => $('camdlg').close());
*/

if (!isHome()) apForPlace(true);   // a remembered visitor place: its nearest airport is "home" for the airport card
labels(); render(atHome() ? MOCK : {}); drawAstro(); loadAurora(); loadQuakes(); loadFires(); loadAirport(); loadAeris(); loadStats(); initHist(); renderWarn(); loadWarn(); loadAQ(); loadSnow(); loadTides(); poll();
setTimeout(siteHit, 3000);   // site-early.js: one anonymous "page viewed" for the admin's Visitors page (after a shared link's place has had time to load)
setInterval(poll, CFG.interval); setInterval(pollWindNow, CFG.windInterval); setInterval(drawAstro, 60000); setInterval(loadQuakes, 600000); setInterval(loadFires, 600000); setInterval(loadAirport, 300000); setInterval(loadAurora, 900000); setInterval(loadAeris, 3600000); setInterval(warnTick, 20000); setInterval(loadAQ, 1800000); setInterval(loadStats, 300000); setInterval(loadSnow, 600000); setInterval(loadTides, 3600000); setInterval(() => { if (ROSE.mode !== 'today') loadRose(); }, ROSE_REFRESH);

