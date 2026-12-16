/* =============================================================================
   modern-assets/js/widgets/place-picker.js
   LOAD ORDER: 20b of 21   (after widgets/hero-warnings.js, before app.js)
   PURPOSE: "See your local weather": header button + popup to pick the place the page shows (search by name, "Use my
            location", "Back to Fujisato", copy a share link). Sets LOC (config.js), remembers it on the visitor's device
            (localStorage 'loc') and in the address (?lat=..&lon=.., shareable). Names, time zones and search come from place.php.
            Switched off unless CFG.places is true or the address has ?places=1 (preview while the weather cards still only
            show the station; go-global plan steps 4-5 make them follow the place).
   DECLARES (16): PL, plKm, plValid, plClean, setPlace, plUrl, plLabel, initPlace, plWelcome, plGet, plResolve, plSearch, plMsg, plOpen, plClose, placePlpop
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
      config.js: CFG
      site-early.js (in <head>): cardOn
      widgets/quake-chip.js: hasPopover
   USES AT RUN TIME (from other files):
      config.js: CFG, LOC, LOC_HOME
      core.js: $, esc, store, placePop, tl, isHome
      site-early.js: siteHit
      app.js: showPlace, tickClock, reloadForPlace
      widgets/astronomy.js: drawAstro
      widgets/forecast.js: aKey
      vendor/lucide.min.js: lucide
   CALLED FROM: app.js (initPlace, at start-up before the first render)
   DOM IDs TOUCHED: plbtn, plname, pltxt, plwelcome, plwtxt, plwgeo, plwfind, plwx, plpop, plq, plres, plmsg, plgeo, plhome, plcopy, plnote, plnotetxt
   ============================================================================= */
const PL = { on:(!!CFG.places && cardOn('places')) || new URLSearchParams(location.search).get('places') === '1', open:false, t:0, seq:0, res:[], from:null,   // from = the button that opened the popup
  // Place names come back in the visitor's browser language when place.php knows it (until the page itself is translated, step 7)
  lang:['en', 'ja', 'es', 'fr', 'de', 'zh', 'ko', 'el', 'it', 'pt', 'nl', 'ru'].includes(LANG) ? LANG : 'en' };   // place names in the page language

const plKm = (a, b) => { const r = Math.PI / 180, x = Math.sin((b.lat - a.lat) * r / 2) ** 2 + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.sin((b.lon - a.lon) * r / 2) ** 2; return 12742 * Math.asin(Math.sqrt(x)); };
// A place is only used if every part is sensible (the stored copy or a link could be old or edited by hand)
const plValid = p => !!p && typeof p === 'object' && isFinite(p.lat) && isFinite(p.lon) && Math.abs(p.lat) <= 90 && Math.abs(p.lon) <= 180
  && typeof p.name === 'string' && p.name !== '' && typeof p.tz === 'string' && (() => { try { new Intl.DateTimeFormat('en', { timeZone:p.tz }); return true; } catch (e) { return false; } })();
const plClean = p => ({ mode:'place', lat:+(+p.lat).toFixed(4), lon:+(+p.lon).toFixed(4), tz:p.tz, name:String(p.name).slice(0, 80),
  region:String(p.region || '').slice(0, 80), country:String(p.country || '').slice(0, 80), cc:String(p.cc || '').slice(0, 2).toUpperCase() });

/* Show a place (null = the station). Anything within 8 km of the station counts as the station, so its real data is used. */
function setPlace(p) {
  const home = !plValid(p) || plKm(p, LOC_HOME) < 8;
  LOC = home ? LOC_HOME : plClean(p);
  store.set('loc', home ? '' : JSON.stringify(LOC));
  if (!home) siteHit('p');                                // site-early.js: anonymous "place looked at" for the admin's Visitors page
  plWelcome(false);                                       // a place has been chosen: the welcome bar has done its job
  plUrl();
  showPlace(); tickClock(); drawAstro(); plLabel();
  aKey = '';
  reloadForPlace();                                       // app.js: blank the cards and load the new place's weather
}
function plUrl() {                                       // shareable address; other parameters (e.g. ?places=1) are kept
  const u = new URL(location.href);
  if (isHome()) { u.searchParams.delete('lat'); u.searchParams.delete('lon'); }
  else { u.searchParams.set('lat', LOC.lat.toFixed(2)); u.searchParams.set('lon', LOC.lon.toFixed(2)); }
  history.replaceState(null, '', u);
}
function plLabel() {
  const home = isHome();
  $('pltxt').textContent = tl(home ? 'See your local weather' : 'Change place');
  $('plname').title = tl('Choose another place');
  $('plnote').hidden = home;
  $('plnotetxt').innerHTML = tl('Weather for {p} is estimated from computer weather models (Open-Meteo) for the surrounding area, not measured by a weather station.', { p:`<b>${esc(LOC.name)}</b>` });
}

/* Start-up: a shared link (?lat=&lon=) wins, then the visitor's last choice, else the station. Runs before the first render. */
function initPlace() {
  if (!PL.on) return;
  $('plbtn').hidden = false;
  const nm = $('plname'); nm.classList.add('on'); nm.tabIndex = 0;   // the place name becomes a button as well
  const q = new URLSearchParams(location.search), la = parseFloat(q.get('lat')), lo = parseFloat(q.get('lon'));
  let saved = null; try { saved = JSON.parse(store.get('loc') || 'null'); } catch (e) {}
  if (!plValid(saved)) saved = null;
  if (isFinite(la) && isFinite(lo)) {
    if (saved && Math.abs(saved.lat - la) < .01 && Math.abs(saved.lon - lo) < .01) LOC = plClean(saved);
    else plResolve(la, lo);                               // someone else's link: look the place up (the page starts on the station meanwhile)
  } else if (saved) { LOC = plClean(saved); plUrl(); }    // show the remembered place's share link in the address bar too
  plLabel();
  // Welcome bar: only for someone who has never chosen a place, opened a shared link, or closed the bar
  if (isHome() && !saved && !(isFinite(la) && isFinite(lo)) && store.get('plwelcome') !== 'done') plWelcome(true);
}
/* First-visit welcome bar (#plwelcome). on=false hides it for good (remembered as localStorage plwelcome=done). */
function plWelcome(on) {
  const w = $('plwelcome'); if (!w) return;
  if (!on) { if (!w.hidden || store.get('plwelcome') !== 'done') store.set('plwelcome', 'done'); w.hidden = true; return; }
  $('plwtxt').textContent = tl(CFG.noStation ? "You're viewing the weather in {p}." : "You're viewing live weather from a weather station in {p}.", { p:tl(LOC_HOME.name) });
  w.hidden = false;
}

const plGet = async qs => { const r = await fetch('place.php?' + qs); const j = await r.json(); if (!j.ok) throw 0; return j.r || []; };
// Name + time zone for a point. keep = a search result whose own name should be kept (it only lacked the time zone).
async function plResolve(lat, lon, keep) {
  try {
    const [p] = await plGet(`lat=${(+lat).toFixed(4)}&lon=${(+lon).toFixed(4)}&lang=${PL.lang}`);
    if (!p) throw 0;
    setPlace(keep ? { ...keep, tz:p.tz } : p); plClose(); return true;
  } catch (e) { plMsg(tl('That place could not be looked up right now. Please try again in a minute.')); return false; }
}

/* ---- Popup (#plpop, a .qpop panel in <body>, same top-layer approach as the earthquake list) ---- */
function plMsg(t) { const m = $('plmsg'); m.textContent = t || ''; m.hidden = !t; placePlpop(); }
async function plSearch() {
  const v = $('plq').value.trim(), seq = ++PL.seq;
  if (v.length < 2) { PL.res = []; $('plres').innerHTML = ''; plMsg(''); return; }
  plMsg(tl('Searching…'));
  let r; try { r = await plGet('q=' + encodeURIComponent(v) + '&lang=' + PL.lang); } catch (e) { r = null; }
  if (seq !== PL.seq) return;                             // a newer search has started; drop this answer
  PL.res = r || [];
  $('plres').innerHTML = PL.res.map((x, i) => `<li><button type="button" data-i="${i}"><b>${esc(x.name)}</b><span class="m">${esc([x.region, x.country].filter(Boolean).join(', '))}</span></button></li>`).join('');
  plMsg(!r ? tl('Search is unavailable right now. Please try again in a minute.') : r.length ? '' : tl('No places found. Try the town name in another spelling, or a bigger town nearby.'));
}
function plOpen(from) {
  if (PL.open) return; PL.open = true; PL.from = from || $('plbtn');
  const p = $('plpop'), home = isHome();
  $('plhome').hidden = home; $('plcopy').hidden = home; $('plcopy').textContent = tl('Copy link to this place');
  p.hidden = false; if (hasPopover) try { p.showPopover(); } catch (e) {}
  PL.from.setAttribute('aria-expanded', 'true'); placePlpop(); $('plq').focus();
}
function plClose(refocus) {
  if (!PL.open) return; PL.open = false;
  const p = $('plpop'); if (hasPopover) try { p.hidePopover(); } catch (e) {} p.hidden = true;
  const f = PL.from || $('plbtn'); f.setAttribute('aria-expanded', 'false'); if (refocus && f.offsetParent !== null) f.focus();
}
function placePlpop() { if (PL.open && !placePop($('plpop'), PL.from || $('plbtn'), 360)) plClose(); }

(() => {
  const btn = $('plbtn'), pop = $('plpop');
  pop.innerHTML = `<div class="qhead"><b>${tl('Choose a place')}</b><span class="m text-xs">${tl('Search for a town or city, or use your location.')}</span></div>
    <input id="plq" class="in plin" type="search" maxlength="60" autocomplete="off" spellcheck="false" placeholder="${tl('Town or city…')}" aria-label="${tl('Search for a town or city')}">
    <ul id="plres" class="plres" aria-label="${tl('Matching places')}"></ul>
    <p id="plmsg" class="m text-xs" role="status" hidden></p>
    <div class="qfoot"><button type="button" class="btn" id="plgeo"><i data-lucide="locate-fixed" class="w-4 h-4"></i>${tl('Use my location')}</button>
      <button type="button" class="btn" id="plhome"><i data-lucide="house" class="w-4 h-4"></i>${esc(tl(CFG.noStation ? 'Back to {p}' : 'Back to {p} station', { p:tl(LOC_HOME.name) }))}</button>
      <button type="button" class="btn" id="plcopy"></button></div>
    <p class="m text-xs plfine">${tl('Your exact location is never stored: it is rounded to about 5 km before the place is looked up.')}</p>`;
  lucide.createIcons();
  btn.addEventListener('click', () => PL.open ? plClose() : plOpen(btn));
  $('plname').addEventListener('click', () => { if (!PL.on) return; PL.open ? plClose() : plOpen($('plname')); });
  // Welcome bar: "Use my location" opens the popup and starts the same location lookup; "Search" opens it on the search box
  $('plwgeo').addEventListener('click', e => { e.stopPropagation(); plWelcome(false); plOpen(btn); $('plgeo').click(); });
  $('plwfind').addEventListener('click', e => { e.stopPropagation(); plWelcome(false); plOpen(btn); });
  $('plwx').addEventListener('click', () => plWelcome(false));
  $('plq').addEventListener('input', () => { clearTimeout(PL.t); PL.t = setTimeout(plSearch, 350); });
  $('plq').addEventListener('keydown', e => { if (e.key === 'Enter') { clearTimeout(PL.t); plSearch(); } });
  $('plres').addEventListener('click', e => {
    const b = e.target.closest('button[data-i]'), x = b && PL.res[+b.dataset.i]; if (!x) return;
    if (x.tz) { setPlace(x); plClose(true); } else { plMsg(tl('Looking up the time zone…')); plResolve(x.lat, x.lon, x); }
  });
  $('plgeo').addEventListener('click', () => {
    if (!navigator.geolocation || !window.isSecureContext) { plMsg(tl('Your browser only shares your location with secure (https://) pages. Please search for your town instead.')); return; }
    plMsg(tl('Finding your location…'));
    navigator.geolocation.getCurrentPosition(async pos => {
      const la = Math.round(pos.coords.latitude * 20) / 20, lo = Math.round(pos.coords.longitude * 20) / 20;   // about 5 km, before anything is sent
      if (!(await plResolve(la, lo))) {                   // naming failed: still show the spot, with the browser's own time zone
        const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (tz) { setPlace({ lat:la, lon:lo, tz, name:tl('Your location') }); plClose(); }
      }
    }, err => plMsg(err.code === 1 ? tl('Location sharing was turned off for this page. You can allow it in the browser, or search for your town.') : tl('Your location could not be found. Please search for your town instead.')),
    { timeout:15000, maximumAge:600000, enableHighAccuracy:false });
  });
  $('plhome').addEventListener('click', () => { setPlace(null); plClose(true); });
  $('plcopy').addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(location.href); $('plcopy').textContent = tl('Link copied'); }
    catch (e) { prompt(tl('Copy this link:'), location.href); }
  });
  // Close on outside click, Esc, or when the button scrolls out of view; Tab stays inside the popup while it is open
  document.addEventListener('click', e => { if (!PL.open) return; const p = e.composedPath(); if (!p.includes(btn) && !p.includes($('plname')) && !p.includes(pop)) plClose(); });
  document.addEventListener('keydown', e => {
    if (!PL.open) return;
    if (e.key === 'Escape') { plClose(true); return; }
    if (e.key !== 'Tab') return;
    const f = [...pop.querySelectorAll('input,button')].filter(x => !x.hidden && x.offsetParent !== null), a = document.activeElement;
    if (!f.length) return;
    if (!e.shiftKey && a === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    else if (e.shiftKey && (a === f[0] || a === PL.from)) { e.preventDefault(); f[f.length - 1].focus(); }
    else if (!pop.contains(a)) { e.preventDefault(); f[0].focus(); }
  });
  addEventListener('resize', placePlpop); addEventListener('scroll', placePlpop, { passive:true, capture:true });
})();
