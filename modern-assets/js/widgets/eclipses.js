/* =============================================================================
   modern-assets/js/widgets/eclipses.js
   LOAD ORDER: 10d of 21   (after eclipse-data.js "10c", which follows widgets/tides.js)
   PURPOSE: Lunar and solar eclipses for the place shown (owner's request 2026-12-07), worked out in the browser from NASA's predictions
            (eclipse-data.js, Fred Espenak, NASA's GSFC): no outside request.
            Lunar: NASA's contact times (greatest eclipse ± half of each phase); the shadow's place on the moon from gamma, the magnitudes
            and the penumbral duration (in Earth radii at the moon's distance; the moon moves east, so the shadow comes in on its east side);
            visible when moonAlt() says the moon is up. Solar: our own local-circumstances maths from the Besselian elements (the standard
            method in the Explanatory Supplement / Meeus, "Elements of Solar Eclipses"; NASA's own calculator is GPL, so none of its code is
            used): contacts, coverage, the moon's direction against the sun (turned so "up" is the zenith), the sun's height (from ζ).
            Shows: chip #eclchip "Next eclipse: …" (only for eclipses that can be seen here, within a year; tooltip = timetable in local time,
            height, what to expect, safety, cloud note from the forecast within 2 days; press = a 10-second preview), and during an eclipse
            (or a preview) the box #eclbox above the moon: title, live line (#eclsub, FLASH), eye-safety line for the sun, Replay button and the
            picture in #moon (moon with Earth's shadow, copper red in totality; or the sun with the moon in front). Also a highlight on the
            sky chart (#skyecl) on the day, and eclHero()/eclDark()/eclOff() for the Now card's sky (hero-sky-canvas.js, hero-sky.js).
            ?eclipse=lunar|solar|YYYY-MM-DD = preview a real eclipse at the place shown, running 60× faster (whole page: the Now card's sky
            too); "reduce motion" = the replay moves in 5 still steps.
   DECLARES (29): ECL, ECL_RM, eclT, eclWarp, eclOff, eclFmt, eclLunar, eclOverlap, eclLunarAt, eclSolarLocal, eclSolarAt, eclList, eclNext,
                  eclAt, eclHero, eclDark, eclMoonSVG, eclSunSVG, eclPic, eclName, eclDate, eclLine, eclTip, eclCloud, eclSky, renderEclipse,
                  eclPlay, eclStop, eclDemoPick
   NEEDS AT LOAD TIME (must already be loaded): eclipse-data.js (ECL_L, ECL_S)
   USES AT RUN TIME (from other files):
      widgets/astronomy.js: moonAlt, moonSVG, skyX, skyY, drawAstro
      widgets/forecast.js: aerisData
      site-early.js: cardOn
      config.js: LOC
      core.js: $, set, tl, lc, U, tzAb, tzOff, wall, placeKey
      i18n-early.js: LANG
   CALLED FROM: render.js (renderEclipse), astronomy.js drawAstro (eclPic), hero-sky.js (eclDark, eclOff), hero-sky-canvas.js (eclHero, eclOff,
                eclMoonSVG), own timer (every 15 s; every second during a preview)
   DOM IDs TOUCHED: eclbox, ecltitle, eclsub, eclsafe, eclplay, eclclock, eclchip, ecltxt, moon, skyecl
   ============================================================================= */
const ECL = { pk:'', list:null, demo:null, play:null, cur:null, key:'', hk:'', hs:null, sk:'', raf:0 };   // cur = what the card shows now
const ECL_RM = matchMedia('(prefers-reduced-motion: reduce)');
// The clock the eclipse parts use: a replay's time, else the preview's (60× faster), else the real time
function eclT() {
  if (ECL.play) return ECL.play.t;
  const d = ECL.demo; if (!d || !d.e) return Date.now();
  if (d.fix) return d.fix;                                          // a fixed moment (set from the console when checking a stage)
  const a = d.e.start - 3e5, b = d.e.end + 3e5, P = (b - a) / 60;    // from 5 minutes before to 5 minutes after, looping
  return eclWarp(d.e, a, b, ((Date.now() - d.t0) % P) / P);
}
/* q (0–1 through a replay or preview) → a time between a and b. The central phase (totality, ring of fire) gets at least a fifth of the
   time: at an even pace a 2-minute total solar eclipse would flash by in a fraction of a second. */
function eclWarp(e, a, b, q) {
  const c2 = e.k === 'l' ? e.u2 : e.c2, c3 = e.k === 'l' ? e.u3 : e.c3;
  if (!c2 || !c3 || c2 <= a || c3 >= b) return a + (b - a) * q;
  const L = b - a, fc = Math.max((c3 - c2) / L, .2), f1 = (c2 - a) / (L - (c3 - c2)) * (1 - fc);
  return q < f1 ? a + (c2 - a) * q / f1 : q < f1 + fc ? c2 + (c3 - c2) * (q - f1) / fc : c3 + (b - c3) * (q - f1 - fc) / (1 - f1 - fc);
}
const eclOff = () => ECL.demo && ECL.demo.e ? (eclT() - Date.now()) / 864e5 : 0;   // days ahead of now while previewing (the Now card's sky follows)
const eclFmt = t => new Date(t).toLocaleTimeString(lc('en-GB'), { timeZone:LOC.tz, hour:'2-digit', minute:'2-digit' });

/* ---- Lunar: one NASA row → contacts (ms, UT) and the shadow geometry ---- */
function eclLunar(r) {
  const [tm, ty, g, pm, um, dp, dpa, dt] = r, h = m => m * 3e4, s = .2725, ag = Math.abs(g);
  const rp = 2 * s * pm - s + ag, ru = 2 * s * um - s + ag;                    // shadow radii from the magnitudes (Earth radii at the moon)
  return { k:'l', ty, tm, g, pm, um, rp, ru, v:Math.sqrt(Math.max(0, (rp + s) ** 2 - g * g)) / h(dp),   // the moon's speed through the shadow
    start:tm - h(dp), end:tm + h(dp), u1:dpa ? tm - h(dpa) : null, u4:dpa ? tm + h(dpa) : null, u2:dt ? tm - h(dt) : null, u3:dt ? tm + h(dt) : null };
}
// Share of a circle (radius a) covered by another (radius b) whose centre is d away
function eclOverlap(a, b, d) {
  if (d >= a + b) return 0; if (d <= Math.abs(a - b)) return b >= a ? 1 : (b * b) / (a * a);
  const p = Math.acos((d * d + a * a - b * b) / (2 * d * a)), q = Math.acos((d * d + b * b - a * a) / (2 * d * b));
  return (a * a * p + b * b * q - .5 * Math.sqrt(Math.max(0, (-d + a + b) * (d + a - b) * (d - a + b) * (d + a + b)))) / (Math.PI * a * a);
}
// The moon's state at time t: shadow centre relative to the moon (Earth radii; x east→west = left→right as seen from the north), umbral share
function eclLunarAt(e, t) {
  const dx = e.v * (t - e.tm), d = Math.hypot(dx, e.g);
  return { dx, dy:e.g, f:e.ru > 0 ? eclOverlap(.2725, e.ru, d) : 0, pf:eclOverlap(.2725, e.rp, d) };
}

/* ---- Solar: local circumstances from the Besselian elements (lat/lon in degrees, east positive; height 0 m) ---- */
function eclSolarLocal(r, lat, lon) {
  const [date, ty, t0, dT, X, Y, Dd, L1, L2, MU, tf1, tf2] = r, rad = Math.PI / 180;
  const P = (c, t) => c.reduce((s, a, i) => s + a * t ** i, 0), dP = (c, t) => c.reduce((s, a, i) => i ? s + i * a * t ** (i - 1) : s, 0);
  const u = Math.atan(.99664719 * Math.tan(lat * rad)), rs = .99664719 * Math.sin(u), rc = Math.cos(u);
  const at = t => {
    const x = P(X, t), y = P(Y, t), d = P(Dd, t) * rad, H = (P(MU, t) + lon - .00417807 * dT) * rad, mup = dP(MU, t) * rad, dp = dP(Dd, t) * rad;
    const xi = rc * Math.sin(H), eta = rs * Math.cos(d) - rc * Math.cos(H) * Math.sin(d), zeta = rs * Math.sin(d) + rc * Math.cos(H) * Math.cos(d);
    const U = x - xi, V = y - eta, a = dP(X, t) - mup * rc * Math.cos(H), b = dP(Y, t) - (mup * xi * Math.sin(d) - zeta * dp);
    return { t, U, V, a, b, n2:a * a + b * b, l1:P(L1, t) - zeta * tf1, l2:P(L2, t) - zeta * tf2, xi, eta, zeta };
  };
  let t = 0, s; for (let i = 0; i < 8; i++) { s = at(t); const dt = -(s.U * s.a + s.V * s.b) / s.n2; t += dt; if (Math.abs(dt) < 1e-6) break; }
  s = at(t); const m = Math.hypot(s.U, s.V), mag = (s.l1 - m) / (s.l1 + s.l2);
  if (!(mag > 0)) return null;                                                  // the shadow misses this place
  const contact = (outer, sign) => {                                            // iterate from greatest eclipse; null when it doesn't happen
    let tc = t; for (let i = 0; i < 8; i++) {
      const c = at(tc), L = outer ? c.l1 : Math.abs(c.l2), n = Math.sqrt(c.n2), S = (c.a * c.V - c.U * c.b) / (n * L);
      if (Math.abs(S) > 1) return null;
      const dt = -(c.U * c.a + c.V * c.b) / c.n2 + sign * L / n * Math.sqrt(1 - S * S); tc += dt; if (Math.abs(dt) < 1e-6) break;
    }
    return tc;
  };
  const base = Date.UTC(+date.slice(0, 4), +date.slice(5, 7) - 1, +date.slice(8, 10)) + t0 * 36e5 - dT * 1e3, ms = h => Math.round(base + h * 36e5);
  const central = m < Math.abs(s.l2), c2 = central ? contact(false, -1) : null, c3 = central ? contact(false, 1) : null;
  return { k:'s', ty, lt:central ? (s.l2 < 0 ? 'T' : 'A') : 'P', mag, at,
    start:ms(contact(true, -1)), end:ms(contact(true, 1)), tm:ms(t), c2:c2 == null ? null : ms(c2), c3:c3 == null ? null : ms(c3), base };
}
// The sun with the moon in front at time t (ms): coverage of the sun's area (obs), the moon's radius (kr) and offset in sun radii, screen x right / y down,
// "up" = the zenith; the sun's height (degrees, geocentric, from ζ)
function eclSolarAt(e, t) {
  const c = e.at((t - e.base) / 36e5), m = Math.hypot(c.U, c.V), R = (c.l1 + c.l2) / 2, k = (c.l1 - c.l2) / (c.l1 + c.l2), d = m / R;
  const V = Math.atan2(c.U, c.V) - Math.atan2(c.xi, c.eta);                    // the moon's direction from the sun, measured from the zenith
  return { obs:eclOverlap(1, k, d), mag:Math.max(0, (c.l1 - m) / (c.l1 + c.l2)), kr:k, dx:-d * Math.sin(V), dy:-d * Math.cos(V), alt:Math.asin(Math.max(-1, Math.min(1, c.zeta))) * 180 / Math.PI };
}

/* ---- Every eclipse that can be seen from the place shown (worked out once per place) ---- */
function eclList() {
  const pk = placeKey() + '|' + LOC.lat + ',' + LOC.lon; if (ECL.pk === pk && ECL.list) return ECL.list;
  const out = [], up = t => moonAlt(t) > 0;
  for (const r of (typeof ECL_L !== 'undefined' ? ECL_L : [])) {
    const e = eclLunar(r); if (e.ty === 'N' && e.pm < .7) continue;            // shallow penumbral eclipses can't be noticed
    const a = e.u1 ?? e.tm - (e.end - e.tm) / 4, b = e.u4 ?? e.tm + (e.end - e.tm) / 4;   // the part worth seeing
    let vis = false; for (let t = a; t <= b; t += 3e5) if (up(t)) { vis = true; break; }
    if (vis) out.push(e);
  }
  for (const r of (typeof ECL_S !== 'undefined' ? ECL_S : [])) {
    const e = eclSolarLocal(r, LOC.lat, LOC.lon); if (!e || !isFinite(e.start) || !isFinite(e.end)) continue;
    let best = 0, bt = null; for (let t = e.start; t <= e.end; t += 6e4) { const s = eclSolarAt(e, t); if (s.alt > 0 && s.obs > best) { best = s.obs; bt = t; } }
    if (best > .01) { e.vobs = best; e.vt = bt; out.push(e); }                // vobs: the most of the sun covered while it is up here
  }
  out.sort((x, y) => x.start - y.start); ECL.pk = pk; ECL.list = out; ECL.demo && (ECL.demo.e = null, ECL.demo.pk = '');
  return out;
}
const eclNext = (t = Date.now()) => eclList().find(e => e.end > t) || null;
// What is happening at time t, if anything visible: {e, k, ...state}
function eclAt(t) {
  const e = eclList().find(x => t >= x.start && t <= x.end); if (!e) return null;
  if (e.k === 'l') { const alt = moonAlt(t); return alt > -.5 ? Object.assign({ e, k:'l', alt }, eclLunarAt(e, t)) : null; }
  const s = eclSolarAt(e, t); return s.alt > -.5 && s.obs > 0 ? Object.assign({ e, k:'s' }, s) : null;
}
// For the Now card: the state at the eclipse clock (preview included, replays not), cached for 1 s
function eclHero() {
  if (!cardOn('astro') || !LOC) return null;
  const t = ECL.demo && ECL.demo.e ? eclT() : Date.now(), k = placeKey() + '|' + Math.floor(t / (ECL.demo && ECL.demo.e ? 6e4 : 2e4)) + '|' + (ECL.demo ? 1 : 0);
  if (k !== ECL.hk) { ECL.hk = k; ECL.hs = eclAt(t); if (ECL.hs && ECL.hs.k === 'l') ECL.hs.key = Math.round(ECL.hs.dx * 400) + ',' + Math.round(ECL.hs.f * 100); }
  return ECL.hs;
}
const eclDark = () => { const s = eclHero(); return !!(s && s.k === 's' && s.obs >= .97); };   // near totality: the Now card turns to its night sky

/* ---- Pictures (100 × 100, like moonSVG) ---- */
// The full moon with Earth's shadow: the penumbra a soft dimming, the umbra a dark red-brown that turns copper red as it covers the moon
function eclMoonSVG(st) {
  const K = 44 / .2725, cx = 50 + st.dx * K, cy = 50 + st.dy * K, e = st.e, f = st.f, mix = (a, b) => a.map((v, i) => Math.round(v + (b[i] - v) * f));
  const c0 = mix([66, 30, 20], [228, 116, 64]), c1 = mix([34, 15, 10], [150, 56, 26]);   // multiplied over the moon: its seas still show through
  let s = moonSVG(.5, 1, true);
  if (f > .5) s = s.replace(/#cfd8ff/g, '#e0703a');                             // the glow turns copper too
  return s + `<defs><radialGradient id="epg" gradientUnits="userSpaceOnUse" cx="${cx.toFixed(1)}" cy="${cy.toFixed(1)}" r="${(e.rp * K).toFixed(1)}">`
    + `<stop offset="${(e.ru / e.rp).toFixed(3)}" stop-color="#000" stop-opacity=".55"/><stop offset="1" stop-color="#000" stop-opacity="0"/></radialGradient>`
    + `<radialGradient id="eug" gradientUnits="userSpaceOnUse" cx="${cx.toFixed(1)}" cy="${cy.toFixed(1)}" r="${Math.max(1, e.ru * K).toFixed(1)}">`
    + `<stop offset="0" stop-color="rgb(${c1})"/><stop offset=".8" stop-color="rgb(${c0})"/><stop offset="1" stop-color="rgb(${mix([96, 44, 28], [246, 152, 92])})"/></radialGradient>`
    + `<filter id="eub" x="-10%" y="-10%" width="120%" height="120%"><feGaussianBlur stdDeviation="1.6"/></filter></defs>`
    + `<g clip-path="url(#mc)"><circle cx="${cx.toFixed(1)}" cy="${cy.toFixed(1)}" r="${(e.rp * K).toFixed(1)}" fill="url(#epg)"/>`
    + (e.ru > 0 ? `<circle cx="${cx.toFixed(1)}" cy="${cy.toFixed(1)}" r="${(e.ru * K).toFixed(1)}" fill="url(#eug)" filter="url(#eub)" style="mix-blend-mode:multiply"/>` : '') + '</g>';
}
// The sun with the moon in front (a dark disc where it covers the sun), a corona in totality
function eclSunSVG(st) {
  const R = 30, mx = 50 + st.dx * R, my = 50 + st.dy * R, mr = st.kr * R, tot = st.obs >= .999 && st.kr >= 1;
  const rays = tot ? [0, 35, 80, 120, 165, 200, 250, 290, 330].map((a, i) => { const q = a * Math.PI / 180, L = 44 + (i * 5) % 9; return `<path d="M${(50 + Math.cos(q - .12) * 31).toFixed(1)} ${(50 + Math.sin(q - .12) * 31).toFixed(1)}L${(50 + Math.cos(q) * L).toFixed(1)} ${(50 + Math.sin(q) * L).toFixed(1)}L${(50 + Math.cos(q + .12) * 31).toFixed(1)} ${(50 + Math.sin(q + .12) * 31).toFixed(1)}Z"/>`; }).join('') : '';
  return `<defs><radialGradient id="esg" cx="45%" cy="42%" r="60%"><stop offset="0" stop-color="#fffbe6"/><stop offset=".55" stop-color="#fcd34d"/><stop offset="1" stop-color="#f59e0b"/></radialGradient>`
    + `<radialGradient id="esh" cx="50%" cy="50%" r="50%"><stop offset=".6" stop-color="#fbbf24" stop-opacity=".5"/><stop offset="1" stop-color="#fbbf24" stop-opacity="0"/></radialGradient>`
    + `<radialGradient id="esc" cx="50%" cy="50%" r="50%"><stop offset=".6" stop-color="#f8fafc" stop-opacity=".95"/><stop offset=".75" stop-color="#e0e7ff" stop-opacity=".45"/><stop offset="1" stop-color="#c7d2fe" stop-opacity="0"/></radialGradient>`
    + `<clipPath id="esk"><circle cx="50" cy="50" r="${R + .4}"/></clipPath></defs>`
    + (tot ? `<circle cx="50" cy="50" r="50" fill="#0b1020"/><circle cx="50" cy="50" r="49" fill="url(#esc)"/><g fill="#eef2ff" opacity=".45">${rays}</g>`
           : `<circle cx="50" cy="50" r="48" fill="url(#esh)" opacity="${(.25 + .75 * (1 - st.obs)).toFixed(2)}"/>`)
    + `<circle cx="50" cy="50" r="${R}" fill="url(#esg)" class="eclsun"/>`
    + `<circle cx="${mx.toFixed(1)}" cy="${my.toFixed(1)}" r="${mr.toFixed(1)}" fill="#111827" ${tot ? '' : 'clip-path="url(#esk)"'}/>`;
}
// Draws the eclipse into the Astronomy card's moon picture; false when there is none (drawAstro then draws the normal moon)
function eclPic() {
  const s = ECL.cur; if (!s) return false;
  const m = $('moon');
  if (s.k === 'l') { m.innerHTML = eclMoonSVG(s); m.style.transform = LOC.lat < 0 ? 'rotate(180deg)' : ''; m.setAttribute('aria-label', tl('The moon in Earth\'s shadow')); }
  else { m.innerHTML = eclSunSVG(s); m.style.transform = ''; m.setAttribute('aria-label', tl('{n}% of the sun covered by the moon', { n:Math.round(s.obs * 100) })); }
  return true;
}

/* ---- Words ---- */
function eclName(e) {
  return tl(e.k === 'l' ? { T:'Total lunar eclipse', P:'Partial lunar eclipse', N:'Penumbral lunar eclipse' }[e.ty] : { T:'Total solar eclipse', A:'Annular solar eclipse', P:'Partial solar eclipse' }[e.lt]);
}
function eclDate(t) {
  const y = new Date(t).toLocaleDateString('en-GB', { timeZone:LOC.tz, year:'numeric' }) !== new Date().toLocaleDateString('en-GB', { timeZone:LOC.tz, year:'numeric' });
  return new Date(t).toLocaleDateString(lc('en-GB'), Object.assign({ timeZone:LOC.tz, weekday:'short', day:'numeric', month:'short' }, y ? { year:'numeric' } : {}));
}
// The live line under the title, for state s at time t
function eclLine(s, t) {
  const e = s.e, f = x => eclFmt(x);
  if (s.k === 'l') {
    if (e.u2 && t >= e.u2 && t <= e.u3) return tl('Totality until {t}: the moon glows copper red', { t:f(e.u3) });
    if (e.u1 && t >= e.u1 && t <= e.u4) return e.u2 ? (t < e.u2 ? tl('Partial phase · totality starts at {t}', { t:f(e.u2) }) : tl('Partial phase · ends at {t}', { t:f(e.u4) }))
      : (t < e.tm ? tl('Partial phase · greatest at {t}', { t:f(e.tm) }) : tl('Partial phase · ends at {t}', { t:f(e.u4) }));
    if (e.u1 && t < e.u1) return tl('Faint shading now · partial phase starts at {t}', { t:f(e.u1) });
    if (!e.u1) return t < e.tm ? tl('Faint shading on one side · deepest at {t}', { t:f(e.tm) }) : tl('Faint shading on one side · ends at {t}', { t:f(e.end) });
    return tl('Faint shading · the eclipse ends at {t}', { t:f(e.end) });
  }
  const n = Math.round(s.obs * 100);
  if (e.c2 && t >= e.c2 && t <= e.c3) return tl(e.lt === 'T' ? 'Totality until {t}' : 'Ring of fire until {t}', { t:f(e.c3) });
  return t < e.tm ? tl('{n}% of the sun covered · greatest at {t}', { n, t:f(e.tm) }) : tl('{n}% of the sun covered · ends at {t}', { n, t:f(e.end) });
}
// The chip's tooltip: timetable, height above the horizon, what to expect, safety, clouds
function eclTip(e) {
  const f = t => `${eclFmt(t)} ${tzAb()}`, L = [tl('{n}, {d}', { n:eclName(e), d:eclDate(e.tm) })];
  if (e.k === 'l') {
    L.push(tl('Faint shading begins: {t}', { t:f(e.start) }));
    if (e.u1) L.push(tl('Partial phase: {a} to {b}', { a:f(e.u1), b:f(e.u4) }));
    if (e.u2) L.push(tl('Totality: {a} to {b}', { a:f(e.u2), b:f(e.u3) }));
    L.push(tl('Greatest eclipse: {t}', { t:f(e.tm) }), tl('Ends: {t}', { t:f(e.end) }));
    let rise = null, down = null, prev = moonAlt(e.start) > 0;
    for (let t = e.start + 3e5; t <= e.end; t += 3e5) { const up = moonAlt(t) > 0; if (up && !prev && rise == null) rise = t; if (!up && prev && down == null) down = t; prev = up; }
    if (rise) L.push(tl('The moon rises during the eclipse, at about {t}.', { t:f(rise) }));
    if (down) L.push(tl('The moon sets during the eclipse, at about {t}.', { t:f(down) }));
    const a = moonAlt(e.tm); if (a > 0) L.push(tl('At greatest eclipse the moon is {n}° above the horizon.', { n:Math.round(a) }));
    L.push(tl(e.ty === 'T' ? 'During totality the moon turns a coppery red (a "blood moon"). The exact shade differs from one eclipse to the next.'
      : e.ty === 'P' ? 'Part of the full moon turns dark, as if a bite were taken out of it.' : 'Only a faint shading on one side of the moon: easy to miss.'), tl('Safe to watch with the naked eye.'));
  } else {
    L.push(tl('Starts: {t}', { t:f(e.start) }), tl('Greatest: {t}, {n}% of the sun covered', { t:f(e.vt), n:Math.round(e.vobs * 100) }));
    if (e.c2) L.push(tl(e.lt === 'T' ? 'Totality: {a} to {b}' : 'Ring of fire: {a} to {b}', { a:f(e.c2), b:f(e.c3) }));
    L.push(tl('Ends: {t}', { t:f(e.end) }));
    const s0 = eclSolarAt(e, e.start), s1 = eclSolarAt(e, e.end);
    if (s0.alt < 0) L.push(tl('The sun rises during the eclipse.')); if (s1.alt < 0) L.push(tl('The sun sets during the eclipse.'));
    const a = eclSolarAt(e, e.vt).alt; L.push(tl('At greatest eclipse the sun is {n}° above the horizon.', { n:Math.max(0, Math.round(a)) }));
    L.push(tl('Never look at the sun without proper eclipse glasses, not even when most of it is covered.'));
  }
  const cl = eclCloud(e); if (cl) L.push(cl);
  L.push(tl('Times calculated for {p} from NASA eclipse predictions.', { p:tl(LOC.name) }));
  return L.join('\n');
}
// Within 2 days: what the forecast says about clouds that day (Xweather daily periods: sky %, or the cloud code)
function eclCloud(e) {
  if (e.start - Date.now() > 2 * 864e5 || typeof aerisData === 'undefined' || !Array.isArray(aerisData)) return '';
  const d = new Date(e.tm).toLocaleDateString('en-CA', { timeZone:LOC.tz }), p = aerisData.find(x => x && String(x.dateTimeISO || '').slice(0, 10) === d); if (!p) return '';
  const cc = String(p.weatherPrimaryCoded || '').split(':').pop(), sky = Number.isFinite(+p.sky) && p.sky !== null ? +p.sky : cc === 'OV' ? 95 : cc === 'BK' ? 75 : cc === 'SC' ? 45 : cc === 'FW' || cc === 'CL' ? 10 : null;
  return sky == null ? '' : sky >= 70 ? tl('Clouds are forecast that day, so it may be hidden.') : sky <= 30 ? tl('Mostly clear skies are forecast that day.') : tl('Some cloud is forecast that day.');
}

/* ---- Sky chart: the eclipse's time on today's sun or moon curve ---- */
function eclSky(e) {
  const g = $('skyecl'); if (!g) return;
  const jn = wall(Date.now()), day0 = Date.UTC(jn.getUTCFullYear(), jn.getUTCMonth(), jn.getUTCDate()) - tzOff(), a = Math.max(e ? e.start : 0, day0), b = Math.min(e ? e.end : 0, day0 + 864e5);
  const k = e && b > a ? `${day0}|${e.start}|${placeKey()}` : ''; if (k === ECL.sk) return; ECL.sk = k;
  if (!k) { g.innerHTML = ''; return; }
  let d = ''; for (let t = a; t <= b + 1; t += 3e5) { const tt = Math.min(t, b), alt = e.k === 'l' ? moonAlt(tt) : eclSolarAt(e, tt).alt; d += (d ? 'L' : 'M') + skyX((tt - day0) / 6e4).toFixed(1) + ' ' + skyY(alt).toFixed(1); }
  g.innerHTML = `<path d="${d}" class="${e.k === 'l' ? 'skyel' : 'skyes'}"/>`;
}

/* ---- The card: chip, title box, picture; replays ---- */
function renderEclipse(force) {
  const box = $('eclbox'), chip = $('eclchip'); if (!box || !chip) return;
  if (!cardOn('astro') || typeof ECL_L === 'undefined') { box.hidden = chip.hidden = true; return; }
  if (ECL.demo && !ECL.demo.e) eclDemoPick();
  const t = eclT(), nx = eclNext(ECL.demo && ECL.demo.e ? t : Date.now()), within = nx && nx.start - Date.now() < 365 * 864e5;
  const s = ECL.play ? ECL.play.st(t) : eclAt(t);
  const key = [placeKey(), LANG, U.t, Math.floor(t / 6e4), nx ? nx.start : 0, s ? s.e.start : 0, ECL.play ? Math.round(t / 1e4) : 0, ECL.play ? 1 : 0, ECL.demo ? 1 : 0].join('|');
  ECL.cur = s;
  if (s) eclPic();
  if (key === ECL.key && !force) return; ECL.key = key;
  // Chip: the next eclipse that can be seen here (or the one going on)
  chip.hidden = !within && !ECL.demo;
  if (nx && (within || ECL.demo)) {
    const now = nx.start <= t && t <= nx.end;
    set('ecltxt', now ? tl('{n}: now', { n:eclName(nx) }) : nx.k === 's' && nx.lt === 'P'
      ? tl('Next eclipse: {n}, {d} ({p}%)', { n:eclName(nx), d:eclDate(nx.tm), p:Math.round(nx.vobs * 100) }) : tl('Next eclipse: {n}, {d}', { n:eclName(nx), d:eclDate(nx.tm) }));
    chip.dataset.tip = eclTip(nx) + '\n' + tl('Press for a 10-second preview.');
  }
  // Box above the moon: during an eclipse or a replay
  box.hidden = !s;
  if (s) {
    set('ecltitle', (ECL.play && ECL.play.pv ? tl('Preview') + ': ' : '') + eclName(s.e));
    if (ECL.play) $('eclsub').textContent = eclLine(s, t); else set('eclsub', eclLine(s, t));   // no flash on every frame of a replay
    $('eclsafe').hidden = s.k !== 's';
    $('eclclock').textContent = ECL.play ? `${eclFmt(t)} ${tzAb()}` : '';
    const pb = $('eclplay'); pb.setAttribute('aria-pressed', ECL.play ? 'true' : 'false'); pb.lastChild.textContent = tl(ECL.play ? 'Stop' : 'Replay');
  } else if (typeof drawAstro === 'function' && $('moon').getAttribute('aria-label') !== tl('Current phase of the moon')) { $('moon').setAttribute('aria-label', tl('Current phase of the moon')); drawAstro(); }
  eclSky(s ? s.e : nx);
}
// Replays an eclipse in about 10 s (e = the one on now, or the next one as a preview); "reduce motion": 5 still steps, 2 s each
function eclPlay(e, pv) {
  eclStop(); if (!e) return;
  const st = t => e.k === 'l' ? Object.assign({ e, k:'l' }, eclLunarAt(e, t)) : Object.assign({ e, k:'s' }, eclSolarAt(e, t));
  const stops = e.k === 'l' ? (e.u1 ? [e.start, e.u1, e.u2, e.tm, e.u3, e.u4] : [e.start, e.tm, e.end]).filter(x => x) : [e.start, e.c2, e.tm, e.c3, e.end - (e.end - e.tm) / 3].filter(x => x);
  const a = e.k === 's' ? e.start : e.u1 ? e.start + (e.u1 - e.start) * .7 : e.start, b = e.k === 'l' && e.u4 ? e.u4 + (e.end - e.u4) * .3 : e.end;
  ECL.play = { e, pv, st, t:a, t0:performance.now() };
  const step = now => {
    if (!ECL.play) return; const q = (now - ECL.play.t0) / 1e4;
    if (q >= 1) { eclStop(); return; }
    ECL.play.t = ECL_RM.matches ? stops[Math.min(stops.length - 1, Math.floor(q * stops.length))] : eclWarp(e, a, b, q);
    renderEclipse(); ECL.raf = requestAnimationFrame(step);
  };
  renderEclipse(true); ECL.raf = requestAnimationFrame(step);
}
function eclStop() {
  cancelAnimationFrame(ECL.raf); if (!ECL.play) return; ECL.play = null; ECL.key = '';
  const f = $('eclbox').contains(document.activeElement); renderEclipse(true);
  if (f && $('eclbox').hidden && !$('eclchip').hidden) $('eclchip').focus();   // the Stop button went away with the box: keep the keyboard user's place
}
// ?eclipse=lunar|solar|YYYY-MM-DD: the next eclipse of that kind seen here (else the first in the table), as if it were happening now
function eclDemoPick() {
  const w = ECL.demo.w, L = eclList(), now = Date.now(), ok = e => /^\d{4}-\d\d-\d\d$/.test(w) ? new Date(e.tm).toISOString().slice(0, 10) === w || new Date(e.tm).toLocaleDateString('en-CA', { timeZone:LOC.tz }) === w : e.k === (w === 'solar' ? 's' : 'l');
  ECL.demo.e = L.find(e => ok(e) && e.end > now) || L.find(ok) || null; ECL.demo.t0 = Date.now();
}
(() => {
  const q = new URLSearchParams(location.search).get('eclipse'); if (q && /^(lunar|solar|\d{4}-\d\d-\d\d)$/.test(q)) ECL.demo = { w:q, e:null, t0:Date.now() };
  const chip = $('eclchip'), pb = $('eclplay');
  if (chip) chip.addEventListener('click', () => { const e = eclNext(eclT()); if (ECL.play) eclStop(); else if (e) eclPlay(e, !(e.start <= eclT() && eclT() <= e.end)); });
  if (pb) pb.addEventListener('click', () => { if (ECL.play) eclStop(); else if (ECL.cur) eclPlay(ECL.cur.e, false); });
  addEventListener('keydown', e => { if (e.key === 'Escape' && ECL.play) eclStop(); });
  setInterval(() => { if (!ECL.play) renderEclipse(); }, 15e3);
  setInterval(() => { if (ECL.demo && !ECL.play) renderEclipse(); }, 1e3);   // previews run 60× faster
})();
