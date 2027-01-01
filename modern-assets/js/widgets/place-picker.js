/* =============================================================================
   modern-assets/js/widgets/place-picker.js
   LOAD ORDER: 20b of 21   (after widgets/hero-warnings.js, before app.js)
   PURPOSE: "See your local weather": header button + popup to pick the place the page shows (search by name, "Use my
            location", "Back to Fujisato", copy a share link). Sets LOC (config.js), remembers it on the visitor's device
            (localStorage 'loc') and in the address (?lat=..&lon=.., shareable). Names, time zones and search come from place.php.
            Saved places (owner's request 2026-12-16): the star beside the place name (#plstar) keeps up to PL_MAX places in
            localStorage 'places' (this browser only, nothing is sent to the server); listed in the popup with the station on top.
            At the station the star stays, filled and locked (it is always on the list). Start place (owner's request 2026-12-25, after a
            visitor saved his home town, looked at Fujisato and found the page opening there next time): the pin in each list row
            (.plsp) makes that place the one the page opens with (localStorage 'plstart' = 'home' or the place); no pin = the last place looked at.
            Order (owner's request 2026-12-31): with two or more saved places each has a grip (.plgr): drag it (mouse, pen, finger), or press it for
            up / down buttons in the row (PL.mv = that row), or use the arrow keys on it. The station stays first.
            Switched off unless CFG.places is true or the address has ?places=1 (preview while the weather cards still only
            show the station; go-global plan steps 4-5 make them follow the place).
   DECLARES (35): plRename, favMove, favDrag, startRead, startSet, plEarlyOff, plSwN, plNap, plSwap, PL, PL_MAX, plSame, favRead, favSave, favAt, favToggle, favRemove, favDraw, favView, plKm, plValid, plClean, setPlace, plUrl, plLabel, initPlace, plWelcome, plGet, plResolve, plSearch, plMsg, plOpen, plClose, placePlpop, plCommit
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
      config.js: CFG
      site-early.js (in <head>): cardOn
      widgets/quake-chip.js: hasPopover
   USES AT RUN TIME (from other files):
      config.js: CFG, LOC, LOC_HOME
      core.js: $, esc, store, placePop, tl, isHome
      site-early.js: siteHit
      app.js: showPlace, tickClock, reloadForPlace (returns the loaders, so plSwap knows when each card is ready)
      core.js: FL.hold (no value flashes during a switch); hero-sky.js: SKY.snap; history-24h.js: S
      widgets/astronomy.js: drawAstro
      widgets/forecast.js: aKey
      vendor/lucide.min.js: lucide
   CALLED FROM: app.js (initPlace, at start-up before the first render)
   DOM IDs TOUCHED: plsay, sitecss (drops the early #plbtn / #plstar rule), station, plstar, plfav, plfavn, plfavl, plpinh, plund, plhint, plbtn, plname, pltxt, plwelcome, plwtxt, plwgeo, plwfind, plwx, plpop, plq, plres, plmsg, plgeo, plhome, plcopy
   ============================================================================= */
const PL = { on:(!!CFG.places && cardOn('places')) || new URLSearchParams(location.search).get('places') === '1', open:false, t:0, seq:0, res:[], from:null,   // from = the button that opened the popup
  // Place names come back in the visitor's browser language when place.php knows it (until the page itself is translated, step 7)
  lang:['en', 'ja', 'es', 'fr', 'de', 'zh', 'ko', 'el', 'it', 'pt', 'nl', 'ru'].includes(LANG) ? LANG : 'en' };   // place names in the page language

const plKm = (a, b) => { const r = Math.PI / 180, x = Math.sin((b.lat - a.lat) * r / 2) ** 2 + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.sin((b.lon - a.lon) * r / 2) ** 2; return 12742 * Math.asin(Math.sqrt(x)); };
// A place is only used if every part is sensible (the stored copy or a link could be old or edited by hand)
const plValid = p => !!p && typeof p === 'object' && isFinite(p.lat) && isFinite(p.lon) && Math.abs(p.lat) <= 90 && Math.abs(p.lon) <= 180
  && typeof p.name === 'string' && p.name !== '' && typeof p.tz === 'string' && (() => { try { new Intl.DateTimeFormat('en', { timeZone:p.tz }); return true; } catch (e) { return false; } })();
const plClean = p => ({ mode:'place', lat:+(+p.lat).toFixed(4), lon:+(+p.lon).toFixed(4), tz:p.tz, name:String(p.name).slice(0, 80),
  region:String(p.region || '').slice(0, 80), country:String(p.country || '').slice(0, 80), cc:String(p.cc || '').slice(0, 2).toUpperCase(), ...(p.near === true ? { near:true } : {}) });   // near: the point has no town of its own, name = the nearest one

/* ---- Saved places: PL.fav [{lat, lon, tz, name…}] in the visitor's own order (new ones last), kept in localStorage 'places' ----
   PL.fav is the working copy, so the star still works for this visit when the browser blocks storage. PL.gone = the place removed last
   and its position, for Undo (a place starred again straight away also goes back to where it was). */
const PL_MAX = 8;   // fits a phone's popup with little scrolling; a saved place costs nothing until it is opened
const plSame = (a, b) => plKm(a, b) < 1.5;   // the same town from a search, a link (2 decimals) or the saved list
function favRead() { let a = null; try { a = JSON.parse(store.get('places') || '[]'); } catch (e) {} return (Array.isArray(a) ? a : []).filter(plValid).map(plClean).slice(0, PL_MAX); }
PL.fav = favRead(); PL.gone = null; PL.mv = -1; PL.drag = false;
const favAt = p => PL.fav.findIndex(x => plSame(x, p));
/* Start place: 'home' (the station) or one of the saved places; only counts while that place is still on the list (an empty list = no pin) */
function startRead() {
  if (!PL.fav.length) return null;
  const v = store.get('plstart'); if (v === 'home') return 'home';
  let p = null; try { p = JSON.parse(v || 'null'); } catch (e) {}
  return plValid(p) && favAt(p) >= 0 ? PL.fav[favAt(p)] : null;
}
function startSet(v) { store.set('plstart', !v ? '' : v === 'home' ? 'home' : JSON.stringify(plClean(v))); favDraw(); }
function favSave() { store.set('places', JSON.stringify(PL.fav)); favDraw(); }
// The star in the header: save the place shown, or take it out again. A full list opens the popup with the reason; nothing is dropped silently.
function favToggle() {
  if (isHome()) { if (!PL.open) plOpen($('plstar')); plMsg(tl("{p} is always first in your saved places and can't be removed.", { p:tl(LOC_HOME.name) })); return; }   // the locked star explains itself (touch screens show no title)
  const i = favAt(LOC); if (i >= 0) { favRemove(i); return; }
  if (PL.fav.length >= PL_MAX) { if (!PL.open) plOpen($('plstar')); plMsg(tl('You can save up to {n} places. Remove one to make room for {p}.', { n:PL_MAX, p:LOC.name })); return; }
  const g = PL.gone; PL.fav.splice(g && plSame(g.p, LOC) ? g.i : PL.fav.length, 0, plClean(LOC)); PL.gone = null; favSave();
}
function favRemove(i) { const st = startRead(); PL.gone = { p:PL.fav[i], i, st:st !== 'home' && st === PL.fav[i] }; if (PL.gone.st) store.set('plstart', ''); PL.fav.splice(i, 1); favSave(); }
// Put saved place i at position j. focus = what gets the keyboard focus after the redraw ('grip', or the pressed up / down button -1 / 1)
function favMove(i, j, focus) {
  if (j < 0 || j >= PL.fav.length || i === j) return;
  const p = PL.fav.splice(i, 1)[0]; PL.fav.splice(j, 0, p); if (PL.mv === i) PL.mv = j; favSave();
  const b = $('plfavl').querySelector(`[data-mv="${focus}"]:not(:disabled)`) || $('plfavl').querySelector(focus === 'grip' ? `[data-gr="${j}"]` : '[data-mv]:not(:disabled)'); if (b) b.focus();
  $('plsay').textContent = tl('{p} is now number {n} of {m} in your saved places.', { p:p.name, n:j + 1, m:PL.fav.length });
}
/* Dragging a row by its grip. Listens on the whole page, not with pointer capture: moving the row in the page would drop a capture.
   Near the popup's top or bottom edge the popup scrolls along (8 places don't fit a small phone). A press without movement is left to 'click'. */
function favDrag(e) {
  const g = e.target.closest('[data-gr]'); if (!g || PL.drag || e.button > 0) return;
  const li = g.closest('li'), list = $('plfavl'), pop = $('plpop'), pid = e.pointerId, from = +g.dataset.gr, y0 = e.clientY; let y = y0, on = false, raf = 0;
  const rows = () => [...list.children].slice(1);         // without the station
  const step = () => {
    const b = pop.getBoundingClientRect(), v = y < b.top + 36 ? -6 : y > b.bottom - 36 ? 6 : 0; if (v) pop.scrollTop += v;
    const next = rows().filter(x => x !== li).find(x => { const r = x.getBoundingClientRect(); return y < r.top + r.height / 2; }) || null;
    if (next !== li.nextElementSibling) list.insertBefore(li, next);
    raf = requestAnimationFrame(step);
  };
  const move = ev => { if (ev.pointerId !== pid) return; y = ev.clientY; if (!on && Math.abs(y - y0) > 5) { on = PL.drag = true; PL.mv = -1; li.classList.add('pldrag'); step(); } if (on) ev.preventDefault(); };
  const end = ev => {
    if (ev.type === 'keydown' ? ev.key !== 'Escape' : ev.pointerId !== pid) return;
    ['pointermove', 'pointerup', 'pointercancel'].forEach(t => document.removeEventListener(t, t === 'pointermove' ? move : end)); document.removeEventListener('keydown', end, true);
    if (!on) return; cancelAnimationFrame(raf); PL.drag = false;
    const eat = c => { c.stopPropagation(); c.preventDefault(); }; document.addEventListener('click', eat, { capture:true, once:true }); setTimeout(() => document.removeEventListener('click', eat, true), 60);   // the click that ends a drag must not close the popup or open a place
    const to = rows().indexOf(li);
    if (ev.type === 'pointerup' && to !== from) favMove(from, to, 'grip'); else { ev.preventDefault(); ev.stopPropagation(); favDraw(); }   // Esc or an interrupted touch: back to the old order
  };
  document.addEventListener('pointermove', move, { passive:false }); document.addEventListener('pointerup', end); document.addEventListener('pointercancel', end); document.addEventListener('keydown', end, true);
}
// Header star + the popup's list (the place shown has a tick; the station is always first and can't be removed)
function favDraw() {
  if (PL.drag) return;                                    // a row is being dragged: drawn again when it is dropped
  const s = $('plstar'), home = isHome(), on = home || favAt(LOC) >= 0, st = startRead();
  // At the station the star is shown filled and locked: the station is always first in the list and can't be removed
  s.hidden = !PL.on; s.setAttribute('aria-pressed', on); s.toggleAttribute('aria-disabled', home); s.classList.toggle('pllock', home);
  s.title = home ? tl('{p} is always in your saved places', { p:tl(LOC_HOME.name) }) : on ? tl('Remove {p} from saved places', { p:LOC.name }) : tl('Save this place');
  s.setAttribute('aria-label', home ? s.title : tl('Save this place'));
  const nm = (p, i) => i < 0 ? tl(p.name) : placeNm(p), pin = (p, i) => { const pd = i < 0 ? st === 'home' : st === p, t = tl('Open the page with {p}', { p:nm(p, i) });
    return `<button type="button" class="plsp" data-pin="${i}" aria-pressed="${pd}" aria-label="${esc(t)}" title="${esc(pd ? tl('The page opens with {p}.', { p:nm(p, i) }) : t)}"><i data-lucide="pin"></i></button>`; };
  const many = PL.fav.length > 1; if (!many || PL.mv >= PL.fav.length) PL.mv = -1;
  const grip = (p, i) => i < 0 || !many ? '' : `<button type="button" class="plgr" data-gr="${i}" aria-pressed="${PL.mv === i}" aria-label="${esc(tl('Move {p} in the list', { p:p.name }))}" title="${esc(tl('Drag to change the order, or press for arrow buttons'))}"><i data-lucide="grip-vertical"></i></button>`;
  const arrows = (p, i) => [[-1, 'chevron-up', 'Move {p} up', i === 0], [1, 'chevron-down', 'Move {p} down', i === PL.fav.length - 1]].map(([d, ic, t, off]) => `<button type="button" class="plsp plmv" data-mv="${d}"${off ? ' disabled' : ''} aria-label="${esc(tl(t, { p:p.name }))}" title="${esc(tl(t, { p:p.name }))}"><i data-lucide="${ic}"></i></button>`).join('');
  const row = (p, i, cur) => `<li${i < 0 || !many ? '' : ' class="plhasgr"'}>${grip(p, i)}<button type="button" class="plgo" data-f="${i}"${cur ? ' aria-current="true"' : ''}>${i < 0 ? '<i data-lucide="house" class="plh"></i>' : ''}<span><b>${esc(nm(p, i))}</b><span class="m">${esc([p.region, p.country].filter(Boolean).map(x => i < 0 ? tl(x) : x).join(', '))}</span></span>${cur ? '<i data-lucide="check" class="plck"></i>' : ''}</button>${PL.mv === i && i >= 0 ? arrows(p, i) : pin(p, i)}${
    i < 0 || PL.mv === i ? '' : `<button type="button" class="plst" data-fx="${i}" aria-label="${esc(tl('Remove {p} from saved places', { p:p.name }))}" title="${esc(tl('Remove {p} from saved places', { p:p.name }))}"><i data-lucide="star"></i></button>`}</li>`;
  $('plfavl').innerHTML = PL.fav.length ? row(LOC_HOME, -1, home) + PL.fav.map((p, i) => row(p, i, !home && plSame(p, LOC))).join('') : '';
  $('plfavn').textContent = tl('{n} of {m}', { n:PL.fav.length, m:PL_MAX });
  $('plpinh').textContent = st ? tl('The page opens with {p}.', { p:st === 'home' ? tl(LOC_HOME.name) : st.name }) : tl('Pin a place to open the page with it. Without a pin, the page opens with the last place you looked at.');
  $('plund').innerHTML = PL.gone ? `<span>${esc(tl('{p} removed.', { p:PL.gone.p.name }))}</span> <button type="button" id="plundo">${tl('Undo')}</button>` : '';
  lucide.createIcons(); favView();
}
// While a search is typed its results take the saved list's place, so the popup stays short on phones
function favView() {
  const q = $('plq').value.trim().length >= 2, any = PL.fav.length > 0;
  $('plfav').hidden = q || !any; $('plund').hidden = q || !PL.gone; $('plhint').hidden = q || any || !!PL.gone || isHome();
  $('plhome').hidden = isHome() || (any && !q);           // the list's first row does the same
  placePlpop();
}

/* Show a place (null = the station). Anything within 8 km of the station counts as the station, so its real data is used. */
function setPlace(p) {
  const home = !plValid(p) || plKm(p, LOC_HOME) < 8, to = home ? LOC_HOME : plClean(p);
  plSwap(to, () => plCommit(to, home));
}
// Everything that makes the page show the place; runs while plSwap holds a picture of the old page. Returns the loaders (reloadForPlace).
function plCommit(to, home) {
  LOC = to;
  store.set('loc', home ? '' : JSON.stringify(LOC));
  if (!home) siteHit('p');                                // site-early.js: anonymous "place looked at" for the admin's Visitors page
  plWelcome(false);                                       // a place has been chosen: the welcome bar has done its job
  plUrl();
  showPlace(); tickClock(); drawAstro(); plLabel();
  aKey = '';
  return reloadForPlace();                                // app.js: blank the cards and load the new place's weather
}
/* ---- Changing place as one soft fade (owner's request 2026-12-16; it used to blank every card at once and fill them one by one) ----
   1. At once: the heading says "Loading …" and the old cards dim.  2. View Transition: the browser keeps a still picture of the old page
   while commit() runs and the new place loads behind it, so old numbers can never stand under the new name; it waits for the Now readings
   and the forecast (+ up to .25 s for the rest), 1.5 s at most (browsers give up at 4 s).  3. One cross-fade of .6 s, or 1.2 s when Auto
   turns the whole page light <-> dark (the sky, theme, name and numbers are already the new ones; SKY.snap puts clouds, stars, rain and wind
   straight into the new weather).  4. Cards still loading show their title only (.plwait) and fade in when ready, keeping their old
   height meanwhile so nothing below jumps. Reduced motion: the same swap without the fades. No View Transitions: steps 1 and 4 only.
   plSwN = number of the latest switch: an older one that is still waiting gives way. */
let plSwN = 0;
const plNap = ms => new Promise(r => setTimeout(r, ms));
async function plSwap(to, commit) {
  const my = ++plSwN, root = document.documentElement, cards = [...document.querySelectorAll('main>section[data-card]')], nm = tl(to.name);
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches, vt = !!document.startViewTransition && !document.hidden;
  root.classList.add('plgoing'); $('station').textContent = $('plsay').textContent = tl('Loading {d}…', { d:placeNm(to) }); $('plstar').disabled = true;
  await plNap(still ? 30 : 180); if (my !== plSwN) return;
  const was = root.classList.contains('light'), hs = cards.map(c => c.offsetHeight);
  const settle = () => { if (my !== plSwN) return; FL.hold = 0; cards.forEach(c => { c.style.minHeight = ''; }); };
  const run = async () => {
    if (my !== plSwN) return;
    FL.hold = 1; SKY.snap = true; root.classList.remove('plshow');
    const L = commit();
    root.classList.remove('plgoing'); $('plstar').disabled = false;
    if (root.classList.contains('light') !== was) root.classList.add('plfade2');
    const of = c => Promise.race([Promise.resolve(L[c.dataset.card]).catch(() => {}), plNap(8000)]);
    const all = Promise.all(cards.map((c, i) => {
      if (hs[i]) c.style.minHeight = hs[i] + 'px';
      if (!L[c.dataset.card]) return null;
      c.classList.add('plwait');
      // no history for this place: the 24 h graph and records would still hold the old place's, so they stay hidden until loadStats succeeds
      return of(c).then(() => { if (my === plSwN && !(/^(day24|records)$/.test(c.dataset.card) && !S)) c.classList.remove('plwait'); });
    }));
    all.then(() => { settle(); if (my === plSwN) { $('plsay').textContent = tl(to.near ? 'Now near {p}' : 'Now in {p}', { p:nm }); setTimeout(() => { if (my === plSwN) root.classList.remove('plshow'); }, 700); } });
    if (vt) await Promise.race([Promise.all([L.now, L.forecast]).then(() => Promise.race([all, plNap(250)])), plNap(1500)]);
  };
  if (!vt) { await run(); if (!still) root.classList.add('plshow'); return; }
  root.classList.remove('plfade2'); root.classList.add('plfade');
  const t = document.startViewTransition(run), go = () => { if (my === plSwN && !still) root.classList.add('plshow'); };
  t.ready.then(go, go); t.updateCallbackDone.catch(() => {});
  const end = () => { if (my === plSwN) root.classList.remove('plfade', 'plfade2'); }; t.finished.then(end, end);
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
  PL.gone = null; favDraw();
}

/* Start-up: a shared link (?lat=&lon=) wins, then the pinned start place, then the visitor's last choice, else the station. Runs before the first render. */
// site-early.js draws the button and the welcome bar before the scripts run (they are `defer`); from here on their `hidden` decides
function plEarlyOff() { const st = $('sitecss'); if (st) st.textContent = st.textContent.replace('#plbtn[hidden],#plstar[hidden]{display:inline-flex}', '').replace('#plwelcome[hidden]{display:flex}', ''); }
function initPlace() {
  plEarlyOff();
  if (!PL.on) return;
  $('plbtn').hidden = false;
  const nm = $('plname'); nm.classList.add('on'); nm.tabIndex = 0;   // the place name becomes a button as well
  const q = new URLSearchParams(location.search), la = parseFloat(q.get('lat')), lo = parseFloat(q.get('lon'));
  let saved = null; try { saved = JSON.parse(store.get('loc') || 'null'); } catch (e) {}
  if (!plValid(saved)) saved = null;
  const st = startRead();
  if (st && !(isFinite(la) && isFinite(lo))) saved = st === 'home' ? null : st;   // a pinned start place beats the last place looked at
  if (st === 'home' && !(isFinite(la) && isFinite(lo))) { LOC = LOC_HOME; store.set('loc', ''); plUrl(); }
  if (isFinite(la) && isFinite(lo)) {
    const near = [saved, ...PL.fav].find(p => p && Math.abs(p.lat - la) < .01 && Math.abs(p.lon - lo) < .01);   // last choice or a saved place: no lookup needed
    if (near) LOC = plClean(near);
    else plResolve(la, lo);                               // someone else's link: look the place up (the page starts on the station meanwhile)
  } else if (saved) { LOC = plClean(saved); plUrl(); }    // show the remembered place's share link in the address bar too
  plLabel(); plRename();
  // Welcome bar: only for someone who has never chosen a place, opened a shared link, or closed the bar
  if (isHome() && !saved && !st && !(isFinite(la) && isFinite(lo)) && store.get('plwelcome') !== 'done') plWelcome(true);
}
/* Places kept in this browser under a bare position ("47.60, -2.70", before 2027-01-01) get their name, now that place.php finds the nearest town */
async function plRename() {
  const bare = p => /^-?\d+\.\d\d, -?\d+\.\d\d$/.test(p.name), at = LOC, todo = [...new Set([isHome() ? null : LOC, ...PL.fav])].filter(p => p && bare(p));
  for (const p of todo) try {
    const [q] = await plGet(`lat=${p.lat}&lon=${p.lon}&lang=${PL.lang}`); if (!q || bare(q)) continue;
    const st = startRead() === p; Object.assign(p, { name:q.name, region:q.region, near:q.near === true });
    if (p === at && LOC === at) { store.set('loc', JSON.stringify(LOC)); showPlace(); }
    if (PL.fav.includes(p)) { if (st) store.set('plstart', JSON.stringify(plClean(p))); favSave(); }
  } catch (e) {}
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
  favView();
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
  favDraw(); $('plcopy').hidden = home; $('plcopy').textContent = tl('Copy link to this place');
  p.hidden = false; if (hasPopover) try { p.showPopover(); } catch (e) {}
  PL.from.setAttribute('aria-expanded', 'true'); placePlpop();
  // With saved places a touch screen starts on the list: the search box would bring up the keyboard over it
  (PL.fav.length && matchMedia('(pointer:coarse)').matches ? $('plfavl').querySelector('[aria-current]') || $('plfavl').querySelector('button') : $('plq')).focus();
}
function plClose(refocus) {
  if (!PL.open) return; PL.open = false;
  const p = $('plpop'); if (hasPopover) try { p.hidePopover(); } catch (e) {} p.hidden = true;
  clearTimeout(PL.t); PL.seq++; PL.res = []; PL.gone = null; PL.mv = -1; $('plq').value = ''; $('plres').innerHTML = ''; $('plmsg').hidden = true;   // next time it opens on the saved list, not an old search
  const f = PL.from || $('plbtn'); f.setAttribute('aria-expanded', 'false'); if (refocus && f.offsetParent !== null) f.focus();
}
function placePlpop() { if (PL.open && !placePop($('plpop'), PL.from || $('plbtn'), 360)) plClose(); }

(() => {
  const btn = $('plbtn'), pop = $('plpop');
  pop.innerHTML = `<div class="qhead"><b>${tl('Choose a place')}</b><span class="m text-xs">${tl('Search for a town or city, or use your location.')}</span></div>
    <input id="plq" class="in plin" type="search" maxlength="60" autocomplete="off" spellcheck="false" placeholder="${tl('Town or city…')}" aria-label="${tl('Search for a town or city')}">
    <ul id="plres" class="plres" aria-label="${tl('Matching places')}"></ul>
    <p id="plmsg" class="m text-xs" role="status" hidden></p>
    <section id="plfav" aria-labelledby="plfavt" hidden><div class="plfh"><b id="plfavt">${tl('Saved places')}</b><span class="m text-xs" id="plfavn"></span></div>
      <ul id="plfavl" class="plres"></ul><p class="m text-xs" id="plpinh"></p><p class="m text-xs">${tl('Saved only in this browser.')}</p></section>
    <p id="plund" class="plund" role="status" hidden></p>
    <p id="plhint" class="m text-xs plhint" hidden>${tl('To save this place, press the star beside its name.')}</p>
    <div class="qfoot"><button type="button" class="btn" id="plgeo"><i data-lucide="locate-fixed" class="w-4 h-4"></i>${tl('Use my location')}</button>
      <button type="button" class="btn" id="plhome"><i data-lucide="house" class="w-4 h-4"></i>${esc(tl(CFG.noStation ? 'Back to {p}' : 'Back to {p} station', { p:tl(LOC_HOME.name) }))}</button>
      <button type="button" class="btn" id="plcopy"></button></div>
    <p class="m text-xs plfine">${tl('Your exact location is never stored: it is rounded to about 5 km before the place is looked up.')}</p>`;
  lucide.createIcons();
  btn.addEventListener('click', () => PL.open ? plClose() : plOpen(btn));
  $('plname').addEventListener('click', () => { if (!PL.on) return; PL.open ? plClose() : plOpen($('plname')); });
  $('plstar').addEventListener('click', favToggle);
  $('plfavl').addEventListener('pointerdown', favDrag);
  $('plfavl').addEventListener('keydown', e => {
    const g = e.target.closest('[data-gr]'), d = e.key === 'ArrowUp' ? -1 : e.key === 'ArrowDown' ? 1 : 0; if (!g || !d) return;
    e.preventDefault(); favMove(+g.dataset.gr, +g.dataset.gr + d, 'grip');
  });
  $('plfav').addEventListener('click', e => {
    const gr = e.target.closest('[data-gr]'), mv = e.target.closest('[data-mv]');
    if (gr) { const i = +gr.dataset.gr; PL.mv = PL.mv === i ? -1 : i; favDraw(); $('plfavl').querySelector(`[data-gr="${i}"]`)?.focus(); return; }
    if (mv) { favMove(PL.mv, PL.mv + +mv.dataset.mv, mv.dataset.mv); return; }
    const x = e.target.closest('[data-fx]'), g = e.target.closest('[data-f]'), pn = e.target.closest('[data-pin]');
    if (pn) { const i = +pn.dataset.pin, on = pn.getAttribute('aria-pressed') === 'true'; startSet(on ? null : i < 0 ? 'home' : PL.fav[i]); plMsg(''); $('plfavl').querySelector(`[data-pin="${i}"]`)?.focus(); }
    else if (x) { PL.mv = -1; favRemove(+x.dataset.fx); plMsg(''); $('plundo').focus(); }
    else if (g) { const p = PL.fav[+g.dataset.f] || null; if (!g.hasAttribute('aria-current')) setPlace(p); plClose(true); }
  });
  $('plund').addEventListener('click', e => {
    if (!PL.gone || !e.target.closest('button')) return;
    const { p, i, st } = PL.gone; PL.gone = null; PL.fav.splice(i, 0, p); if (st) store.set('plstart', JSON.stringify(p)); favSave(); $('plfavl').querySelector(`[data-fx="${i}"]`)?.focus();
  });
  addEventListener('storage', e => { if (e.key === 'places' || e.key === 'plstart') { PL.fav = favRead(); PL.gone = null; favDraw(); } });   // changed in another tab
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
  document.addEventListener('click', e => { if (!PL.open) return; const p = e.composedPath(); if (!p.includes(btn) && !p.includes($('plname')) && !p.includes($('plstar')) && !p.includes(pop)) plClose(); });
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
