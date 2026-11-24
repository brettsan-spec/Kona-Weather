/* =============================================================================
   modern-assets/js/app.js
   LOAD ORDER: 21 of 21   (after widgets/place-picker.js)
   PURPOSE: Start-up and glue, loaded last: realtime poll loop, unit/theme/clock toggles, radar embed, first render and all
            timers.
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (7): poll, labels, fitTip, clock12, clockF, tickClock, showPlace
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $, store
      config.js: CFG, MOCK
      render.js: render
      widgets/astronomy.js: drawAstro, loadAurora
      widgets/quake-chip.js: loadQuakes
      widgets/airport.js: loadAirport
      widgets/forecast.js: loadAeris
      widgets/history-24h.js: loadStats
      widgets/history-period.js: initHist
      widgets/hero-warnings.js: loadWarn, renderWarn
      widgets/hero-sky.js: loadAQ
      widgets/wind.js: pollWindNow
      widgets/wind-rose.js: ROSE_REFRESH
      widgets/place-picker.js: initPlace
   USES AT RUN TIME (from other files):
      core.js: $, FL, OPTS, U, set, store, str, toMph, tzAb
      config.js: CFG, K, MOCK, LOC
      widgets/wind-rose.js: ROSE, loadRose
      widgets/wind.js: WN
      render.js: last, render
   DOM IDs TOUCHED: c12, c24, cambox, camclose, camdlg, camopen, clock, clockap, clockchip, clocktz, live, nowplace, station, livetxt, radar, up, ut, uw
   ============================================================================= */
/* ================= DATA LOOP ================= */
async function poll() {
  const dot = $('live').firstElementChild;
  try {
    const tPoll = Date.now(), r = await fetch(CFG.dataUrl + '?_=' + tPoll, { cache:'no-store' });
    if (!r.ok) throw 0;
    const live = await r.json(); if (!poll.live) { poll.live = true; ROSE.todayAt = 0; }   // first real reading replaces the demo rose
    const lw = parseFloat(live[K.wlatest]); if (isFinite(lw) && tPoll >= WN.t) { WN.t = tPoll; WN.mph = toMph(lw, str(live, 'wUnit') || 'mph'); }
    render(live); FL.on = true;
    dot.className = 'w-2 h-2 rounded-full bg-emerald-400'; set('livetxt', 'Live');
  } catch (e) {
    if (last === MOCK && !poll.rendered) render(MOCK);
    dot.className = 'w-2 h-2 rounded-full bg-amber-400'; set('livetxt', 'Demo data');
  }
  poll.rendered = true;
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
function markTheme() { const l = document.documentElement.classList.contains('light'); document.querySelectorAll('[data-th]').forEach(b => { const on = (b.dataset.th === 'light') === l; b.classList.toggle('bg-sky-500/40', on); b.setAttribute('aria-pressed', on); }); }
document.querySelectorAll('[data-th]').forEach(b => b.addEventListener('click', () => {
  document.documentElement.classList.toggle('light', b.dataset.th === 'light'); store.set('theme', b.dataset.th); markTheme(); FL.quiet = 1; render(last); FL.quiet = 0;
}));
markTheme();

/* Wind compass style: Modern (default) or Simple; chosen from the chip in the Wind widget's corner */
function applyCompass(m) {
  document.documentElement.dataset.compass = m; const s = $('wsvg');
  if (m === 'simple') { s.setAttribute('viewBox', '0 0 200 200'); s.style.cssText = ''; }
  else { s.setAttribute('viewBox', '-16 -16 232 232'); s.style.cssText = 'width:12.76rem;height:12.76rem;margin:-.88rem 0'; }   // wider view for the outside letters; same circle size as Simple
  set('cmode', m === 'simple' ? 'Simple' : 'Modern');
  document.querySelectorAll('[data-cp]').forEach(b => { const on = b.dataset.cp === m; b.classList.toggle('bg-sky-500/40', on); b.setAttribute('aria-pressed', on); });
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
document.querySelectorAll('.group[tabindex]').forEach(c => {
  c.addEventListener('mouseleave', () => c.classList.remove('shut'));
  c.addEventListener('pointerdown', e => { if (!e.target.closest('button')) c.classList.remove('shut'); });
});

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

/* Place name in the title, header, clock and "Now in …" (from LOC in config.js). The HTML already holds the station's text for
   the first paint; this rewrites it whenever the place changes (go-global plan, step 3). */
function showPlace() {
  document.title = `${LOC.name} Weather`;
  $('station').textContent = [LOC.name, LOC.region, LOC.country].filter(Boolean).join(', ');
  $('nowplace').textContent = LOC.name;
  $('clocktz').textContent = tzAb();
  $('clockchip').setAttribute('aria-label', `Current time in ${LOC.name}. Hover or focus to switch between 12 and 24 hour display.`);
  clockF = null;   // the clock formatter is tied to the old time zone
}
/* Clock: fixed-width digits so the zone label never shifts; hover (or focus) the clock to pick 12 h / 24 h */
let clock12 = store.get('clock12') === '1', clockF = null;
function tickClock() {
  if (!clockF || clockF.h12 !== clock12) clockF = { h12:clock12, f:new Intl.DateTimeFormat('en-US', { timeZone:LOC.tz, hourCycle:clock12 ? 'h12' : 'h23', hour:'2-digit', minute:'2-digit', second:'2-digit' }) };
  const p = Object.fromEntries(clockF.f.formatToParts(new Date()).map(x => [x.type, x.value]));
  set('clock', `${p.hour}:${p.minute}:${p.second}`); set('clockap', clock12 ? p.dayPeriod : '');
  $('clockap').style.display = clock12 ? '' : 'none';
  $('c12').classList.toggle('bg-sky-500/40', clock12); $('c24').classList.toggle('bg-sky-500/40', !clock12);
}
$('c12').addEventListener('click', () => { clock12 = true; store.set('clock12', '1'); tickClock(); });
$('c24').addEventListener('click', () => { clock12 = false; store.set('clock12', '0'); tickClock(); });
initPlace(); showPlace(); tickClock(); setInterval(tickClock, 1000);   // initPlace (place-picker.js) may switch LOC to the visitor's place first

$('radar').innerHTML = CFG.radar ? `<iframe src="${CFG.radar}" class="w-full h-full border-0" loading="lazy" title="Radar"></iframe>` : 'Radar placeholder: set CFG.radar to your METAR / radar embed URL.';
/* WEB CAM (disabled for now): remove these comment marks together with the HTML ones to enable.
$('camopen').addEventListener('click', () => {
  if (CFG.webcam) $('cambox').innerHTML = `<img src="${CFG.webcam}?_=${Date.now()}" alt="Live web cam" class="w-full h-full object-cover">`;
  $('camdlg').showModal();
});
$('camclose').addEventListener('click', () => $('camdlg').close());
*/

labels(); render(MOCK); drawAstro(); loadAurora(); loadQuakes(); loadAirport(); loadAeris(); loadStats(); initHist(); renderWarn(); loadWarn(); loadAQ(); poll();
setInterval(poll, CFG.interval); setInterval(pollWindNow, CFG.windInterval); setInterval(drawAstro, 60000); setInterval(loadQuakes, 600000); setInterval(loadAirport, 300000); setInterval(loadAurora, 900000); setInterval(loadAeris, 3600000); setInterval(loadWarn, 300000); setInterval(loadAQ, 1800000); setInterval(loadStats, 300000); setInterval(() => { if (ROSE.mode !== 'today') loadRose(); }, ROSE_REFRESH);

