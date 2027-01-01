/* =============================================================================
   modern-assets/js/widgets/radar.js
   LOAD ORDER: 11f (after widgets/fire-chip.js; added 2026-12-19)
   PURPOSE: The radar map in the Forecast card (owner's request 2026-12-19): Xweather radar pictures (rain, snow and mixed in their own colours)
            over a plain map, a pin on the place, three zoom levels, and a time bar with the last 2 hours. Pictures: radar.php.
            The page asks for the newest picture only while the map is on screen (3 accesses, shared by everybody for 10 minutes); the other 12
            only when a visitor presses Play or moves the time bar. The map can't be dragged: someone who tries gets a link to the same area in
            Windy (owner's idea); a keyboard reaches that link with Tab.
            No Xweather key, or the day's share used up: setRadar() (app.js) shows the embedded Windy map as before.
   DECLARES (21): RM, RM_STEP, RM_BACK, RM_PLAY, RM_STOP, rmOn, rmNamed, rmStart, rmEnd, rmGet, rmQ, rmNames, rmBack, rmNew, rmAll, rmDraw, rmPin, rmGo, rmStop, rmPlay, rmHint
   NEEDS AT LOAD TIME: nothing
   USES AT RUN TIME: chip-maps.js (mapOwn, mapTowns, mapFit), core.js ($, esc, tl, lc, xwOn, isHome, placeQs), site-early.js (SITE), app.js (clock12), config.js (LOC, CFG)
   CALLED FROM: app.js (setRadar: start-up and a new place; setThemeNow and the clock chip: rmDraw)
   DOM IDs TOUCHED: radar, ftradar; makes rmmap, rmbase, rmrad, rmlab, rmtown, rmpin, rmin, rmout, rmplay, rmbar, rmtime, rmhint, rmwindy
   ============================================================================= */
/* n = which map (late answers for an old place are dropped), z = zoom, at = newest step, sel = step shown, c = centre of the pictures, im = pictures
   by address, want = playing or about to, tm = its timer, asked = when the newest was last asked for, bt = failed backgrounds, fall = show Windy instead */
const RM = { on:0, n:0, z:7, at:null, sel:null, c:null, im:{}, vis:false, want:0, tm:0, hid:0, asked:0, all:null, bt:{}, msg:'', fall:null, io:null, ro:null, k:null };
const RM_STEP = 600, RM_BACK = 12;
const RM_PLAY = '<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M4 2.2v11.6L13.5 8z"/></svg>';
const RM_STOP = '<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M3.5 2.5h3v11h-3zM9.5 2.5h3v11h-3z"/></svg>';
const rmOn = () => xwOn() && (!CFG.radar || /^https:\/\/embed\.windy\.com\//.test(CFG.radar));   // an owner's own radar embed in config.js stays
/* The name beside the dot is the admin's choice (Layout page, SITE.radar): on for the station, off for visitors' places unless switched on,
   because the map prints the names of bigger cities itself and London then stood there twice, the first one half under the dot */
const rmNamed = () => { const r = SITE.radar || {}; return isHome() ? r.home !== false : r.places === true; };
function rmStart(fall) {
  rmEnd(); RM.on = 1; RM.fall = fall; const n = RM.n;
  $('radar').className = 'rmbox';
  $('radar').innerHTML = `<div id="rmmap" class="rmmap" role="group" aria-label="${esc(tl('Radar map'))}"><img id="rmbase" class="rmi rmb" alt="" hidden><img id="rmrad" class="rmi" alt="" hidden><img id="rmlab" class="rmi" alt="" hidden><div id="rmtown" class="rmtown" aria-hidden="true"></div>
    <div id="rmpin" class="rmpin"><i></i>${rmNamed() ? `<b>${esc(LOC.name ? placeNm(LOC) : '')}</b>` : ''}</div>
    <div class="rmkey"><span><i class="rmr"></i>${esc(tl('Rain'))}</span><span><i class="rms"></i>${esc(tl('Snow'))}</span><span><i class="rmm"></i>${esc(tl('Mixed'))}</span></div>
    <div class="rmzm"><button type="button" id="rmin" aria-label="${esc(tl('Zoom in'))}">+</button><button type="button" id="rmout" aria-label="${esc(tl('Zoom out'))}">−</button></div>
    <div id="rmhint" class="rmhint"><span>${esc(tl('This map stays in place.'))}</span> <a id="rmwindy" target="_blank" rel="noopener">${esc(tl('Explore it in Windy'))} ↗</a></div></div>
    <div class="rmctl"><button type="button" id="rmplay"></button><input type="range" id="rmbar" min="${-RM_BACK}" max="0" step="1" value="0" aria-label="${esc(tl('Time'))}"><div id="rmtime" class="rmtime"></div></div>`;
  $('ftradar').textContent = 'Xweather'; $('ftradar').href = 'https://www.xweather.com/';
  $('rmin').addEventListener('click', () => rmGo(1)); $('rmout').addEventListener('click', () => rmGo(-1));
  $('rmplay').addEventListener('click', () => RM.want ? rmStop() : rmPlay());
  $('rmbar').addEventListener('input', () => { const v = +$('rmbar').value; if (!RM.at) return; RM.sel = RM.at + v * RM_STEP; rmStop(); rmAll(); });
  rmHint();
  RM.io = new IntersectionObserver(e => { RM.vis = e[e.length - 1].isIntersecting; if (RM.vis && n === RM.n) { rmDraw(); rmNew(); } }, { rootMargin:'200px' }); RM.io.observe($('radar'));
  RM.ro = new ResizeObserver(rmPin); RM.ro.observe($('rmmap'));
  rmDraw();
}
function rmEnd() {                                            // also before the Windy map or another place: nothing of the old map stays
  RM.on = 0; rmStop(); RM.n++; clearTimeout(RM.hid); RM.io?.disconnect(); RM.ro?.disconnect();
  for (const k in RM.im) if (RM.im[k].u) URL.revokeObjectURL(RM.im[k].u);
  Object.assign(RM, { z:7, at:null, sel:null, c:null, im:{}, vis:false, asked:0, all:null, bt:{}, k:null, towns:undefined });
}
/* One picture, kept for this map under its address: {u: address for <img>, v: time it shows, s: its step, c: centre}; null = not available */
function rmGet(q) {
  const im = RM.im, n = RM.n; if (im[q]) return im[q].p || Promise.resolve(im[q]);
  const p = (async () => {
    try {
      const r = await fetch('radar.php?' + q + placeQs(), { signal:AbortSignal.timeout ? AbortSignal.timeout(25000) : undefined }); if (!r.ok) throw 0;
      const o = { u:URL.createObjectURL(await r.blob()), v:+r.headers.get('X-Map-Valid'), s:+r.headers.get('X-Map-Slot'), c:(r.headers.get('X-Map-Center') || '').split(',').map(Number) };
      await new Promise(f => { const i = new Image(); i.onload = i.onerror = f; i.src = o.u; });   // loaded before it is shown: no flicker while playing
      if (n !== RM.n) { URL.revokeObjectURL(o.u); return null; }
      return im[q] = o;
    } catch (e) { delete im[q]; return null; }
  })();
  im[q] = { p }; return p;
}
const rmQ = a => `a=${a}&z=${RM.z}&t=${document.documentElement.classList.contains('light') ? 'l' : 'd'}`;   // a background's address
const rmNames = () => RM.towns ? `a=lin&z=${RM.z}` : rmQ('lab');   // borders only + our own names (towns, in the page's language), or Xweather's picture with its English ones
function rmBack() {                                           // land and sea, names: whatever this zoom and theme still need (a failed one again after 2 min)
  const n = RM.n;
  if (mapOwn() && RM.towns === undefined) { RM.towns = 0; mapTowns().then(a => { if (n !== RM.n) return; RM.towns = a; rmDraw(); }); }   // 0 = asked, null = none
  for (const q of RM.towns === 0 ? [rmQ('base')] : [rmQ('base'), rmNames()]) {
    if (RM.im[q] || Date.now() - (RM.bt[q] || 0) < 12e4) continue;
    rmGet(q).then(o => { if (n !== RM.n) return; if (o) RM.c = o.c; else RM.bt[q] = Date.now(); rmDraw(); });
  }
}
/* The newest picture: when the map comes into view, then every 10 minutes while it is. If there has never been one: the Windy map. */
async function rmNew() {
  if (!RM.on || !RM.vis || document.hidden) return; const n = RM.n, z = RM.z, now = Date.now(), have = RM.at && RM.im[`r${z}:${RM.at}`];
  if (now - RM.asked < (have ? 12e4 : 2e4) || (have && now / 1000 < RM.at + RM_STEP + 200)) return;
  RM.asked = now; const q = `a=r&z=${z}`, o = await rmGet(q); if (n !== RM.n) return; delete RM.im[q];   // "the newest" is filed under its step, not under this address
  if (!o) { if (!RM.at) RM.fall(); return; }
  const live = !RM.sel || RM.sel === RM.at, k = `r${z}:${o.s}`;   // someone looking at an earlier picture keeps it
  if (RM.im[k]?.u) URL.revokeObjectURL(RM.im[k].u); RM.im[k] = o; RM.c = o.c;
  RM.at = Math.max(o.s, RM.at || 0); const first = RM.at - RM_BACK * RM_STEP; RM.sel = live ? RM.at : Math.max(RM.sel, first);
  for (const i in RM.im) { const m = /^r\d:(\d+)$/.exec(i); if (m && +m[1] < first) { URL.revokeObjectURL(RM.im[i].u); delete RM.im[i]; } }
  rmDraw();
}
/* The 2 hours before it (Play, the time bar): three at a time, a missing one is skipped. Resolves with how many there are. */
function rmAll() {
  const n = RM.n, z = RM.z, at = RM.at, id = `${n}:${z}:${at}`; if (!at) return Promise.resolve(0); if (RM.all?.id === id) return RM.all.p;
  const todo = []; for (let i = 1; i <= RM_BACK; i++) if (!RM.im[`r${z}:${at - i * RM_STEP}`]) todo.push(at - i * RM_STEP);
  const one = async () => { for (let s; n === RM.n && z === RM.z && (s = todo.shift());) { const q = `a=r&z=${z}&s=${s}`, o = await rmGet(q); if (n !== RM.n) return; delete RM.im[q]; if (o) { RM.im[`r${z}:${s}`] = { ...o, s }; if (RM.sel === s) rmDraw(); } } };
  const p = Promise.all([one(), one(), one()]).then(() => {
    let c = 0; for (let i = 1; i <= RM_BACK; i++) if (RM.im[`r${z}:${at - i * RM_STEP}`]) c++;
    if (RM.all?.id === id) { if (c < RM_BACK) RM.all = null; else RM.all.done = 1; } if (n === RM.n) rmDraw(); return c;
  });
  RM.all = { id, p }; return p;
}
function rmDraw() {
  if (!RM.on || !$('rmmap')) return; if (RM.vis) rmBack();
  const show = (id, o) => { if (!o?.u) return false; const e = $(id); if (e.src !== o.u) e.src = o.u; e.hidden = false; return true; };
  show('rmbase', RM.im[rmQ('base')]); if (RM.towns !== 0 && show('rmlab', RM.im[rmNames()])) $('rmlab').classList.toggle('mapbd', !!RM.towns);
  const o = RM.sel ? RM.im[`r${RM.z}:${RM.sel}`] : null, has = show('rmrad', o); if (!has) $('rmrad').hidden = true;
  const back = RM.sel ? Math.round((RM.at - RM.sel) / 60) : 0, v = has ? o.v : RM.sel, old = !back && v ? Math.round((Date.now() / 1000 - v) / 60) : 0, run = !!RM.want, busy = !v || (run && !RM.tm) || (!has && (!back || RM.all));
  const tm = v ? new Date(v * 1000).toLocaleTimeString(lc('en-GB'), { timeZone:LOC.tz, hour:clock12 ? 'numeric' : '2-digit', minute:'2-digit', hour12:clock12 }) : '--';
  const sub = RM.msg || (busy ? tl('Loading…') : !has ? tl('Not available') : back ? tl('{n} min earlier', { n:back }) : old > 30 ? tl('{n} min ago', { n:old }) : tl('Latest'));
  $('rmtime').innerHTML = `<b>${esc(tm)}</b><span>${esc(sub)}</span>`;
  const bar = $('rmbar'); bar.value = -back / 10; bar.disabled = !RM.at; bar.setAttribute('aria-valuetext', `${tm}, ${sub}`);
  $('rmrad').alt = tl('Rain and snow radar around {p}, {t}', { p:tl(LOC.name || ''), t:tm });
  $('rmin').disabled = RM.z >= 8; $('rmout').disabled = RM.z <= 6;
  const pb = $('rmplay'); pb.disabled = !RM.at; pb.setAttribute('aria-label', tl(run ? 'Pause' : 'Play the last 2 hours')); if (pb.dataset.r !== String(run)) { pb.dataset.r = run; pb.innerHTML = run ? RM_STOP : RM_PLAY; }
  $('rmwindy').href = `https://www.windy.com/-Weather-radar-radar?radar,${LOC.lat.toFixed(2)},${LOC.lon.toFixed(2)},${RM.z}`;
  rmPin();
}
/* The pin: the pictures' centre is snapped to 0.25° for a place, so the place itself is a little beside it */
function rmPin() {
  const m = $('rmmap'); if (!m || !RM.c || !m.clientWidth) return; const n = 256 * 2 ** RM.z, x = l => ((l - RM.c[1] + 540) % 360 - 180) / 360 * n, y = a => { const s = Math.sin(a * Math.PI / 180); return (.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI)) * n; };
  const k = Math.max(m.clientWidth / 640, m.clientHeight / 256), W = m.clientWidth, H = m.clientHeight, xy = (a, b) => [W / 2 + x(b) * k, H / 2 + (y(a) - y(RM.c[0])) * k], [px, py] = xy(LOC.lat, LOC.lon), p = $('rmpin');   // the picture fills the box (object-fit: cover)
  p.style.left = px + 'px'; p.style.top = py + 'px'; p.style.visibility = 'visible';
  const g = $('rmtown'), id = RM.towns ? `${RM.z}|${W}|${H}|${RM.c}` : ''; if (g.dataset.k === id) return; g.dataset.k = id;
  const o = m.getBoundingClientRect(), taken = [...m.querySelectorAll('.rmkey,.rmzm')].map(e => { const r = e.getBoundingClientRect(); return [r.x - o.x, r.y - o.y, r.right - o.x, r.bottom - o.y]; });
  // the city shown itself: beside the dot (under it a short name such as 東京 can't be read), and left out when the pin has its own name label, so never twice
  const lab = p.querySelector('b'), at = t => { const [a, b] = xy(t[0], t[1]); return Math.hypot(a - px, b - py) < 14; }, rows = RM.towns || [], own = rows.find(t => t[2] <= RM.z && at(t));
  g.innerHTML = own && !lab ? `<span class="rmown" style="left:${(px + 12).toFixed(1)}px;top:${py.toFixed(1)}px">${esc(own[3])}</span>` : '';
  const w = lab ? lab.offsetWidth + 16 : g.firstChild ? g.firstChild.offsetWidth + 14 : 9; taken.push([px - 9, py - 11, px + w, py + 11]);
  g.insertAdjacentHTML('beforeend', mapFit(rows.filter(t => !at(t)), RM.z, xy, W, H, 12, taken).map(([s, t, v]) => `<span style="left:${s.toFixed(1)}px;top:${t.toFixed(1)}px">${esc(v)}</span>`).join(''));
}
function rmGo(d) {
  const z = Math.min(8, Math.max(6, RM.z + d)); if (z === RM.z) return; RM.z = z; RM.sel = RM.at; RM.asked = 0;
  for (const i of ['rmbase', 'rmlab', 'rmrad']) $(i).hidden = true;   // pictures of two zoom levels never over each other
  rmStop(); if (document.activeElement === document.body || document.activeElement?.disabled) $(d > 0 ? 'rmout' : 'rmin').focus({ preventScroll:true });   // at the last level the pressed button goes off: the keyboard keeps its place
  if (!RM.im[`r${z}:${RM.at}`]) rmNew();
}
function rmStop() { clearTimeout(RM.tm); RM.tm = 0; RM.want = 0; RM.msg = ''; rmDraw(); }
async function rmPlay() {
  const n = RM.n, w = RM.want = Date.now(); RM.msg = ''; rmDraw();
  const c = await rmAll(); if (n !== RM.n || RM.want !== w) return;   // stopped, zoomed or another place meanwhile
  if (c < 2) { rmStop(); RM.msg = tl('Not available'); rmDraw(); return; }
  const step = () => {
    if (!RM.vis || document.hidden) { RM.tm = setTimeout(step, 1000); return; }                     // off screen: wait there
    let s = RM.sel >= RM.at ? RM.at - RM_BACK * RM_STEP : RM.sel + RM_STEP; while (s < RM.at && !RM.im[`r${RM.z}:${s}`]?.u) s += RM_STEP;
    RM.sel = s; RM.tm = setTimeout(step, s >= RM.at ? 1800 : 400); rmDraw();
  }; step();
}
/* Trying to drag the map (a mouse in any direction, a finger only sideways: up and down scrolls the page) brings up the link to Windy */
function rmHint() {
  const m = $('rmmap'), h = $('rmhint'); let s = null;
  const off = () => { clearTimeout(RM.hid); h.classList.remove('on'); }, wait = () => { clearTimeout(RM.hid); RM.hid = setTimeout(() => h.matches(':hover,:focus-within') ? wait() : off(), 9000); };
  const on = () => { h.classList.add('on'); wait(); };
  m.addEventListener('pointerdown', e => { s = e.target.closest('button,a') || e.button ? null : [e.clientX, e.clientY]; });
  m.addEventListener('pointermove', e => { if (!s) return; const x = Math.abs(e.clientX - s[0]), y = Math.abs(e.clientY - s[1]); if (e.pointerType === 'mouse' ? Math.hypot(x, y) > 10 : x > 14 && x > y) { s = null; on(); } });
  for (const t of ['pointerup', 'pointercancel', 'pointerleave']) m.addEventListener(t, () => { s = null; });
  m.addEventListener('dblclick', e => { if (!e.target.closest('button,a')) on(); });
  $('rmwindy').addEventListener('focus', on);
  m.addEventListener('keydown', e => { if (e.key === 'Escape') off(); });
}
setInterval(rmNew, 30000); document.addEventListener('visibilitychange', rmNew);
