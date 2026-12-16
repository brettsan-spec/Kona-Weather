/* =============================================================================
   modern-assets/js/widgets/tides.js
   LOAD ORDER: 10b of 21   (after widgets/astronomy.js)
   PURPOSE: Tides section of the Astronomy & space card (owner's request 2026-12-07): visitor places within about 25 km of the sea
            only (never the home station), switchable in the admin area (extra 'tides'). Data from tide.php: JMA tide tables (Japan),
            NOAA predictions (USA) or the Open-Meteo ocean model (elsewhere), as a list of high and low tides.
            Drawn at the box's real pixel width, 136 px high, redrawn on resize.
            Shows: "Rising, high tide at 14:32 (1.2 m)", today's curve (midnight to midnight, the same time axis as the sky chart
            above it) with each high and low marked by time and height, the now-dot, and the source + spring/neap tide note.
            The curve between two turns is the usual half-cosine (how tides rise and fall), so all three sources draw alike.
   DECLARES (6): TD, tideH, tideAt, tideSpring, loadTides, renderTides
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      widgets/history-24h.js: fit24
      site-early.js: cardOn
      config.js: CFG, LOC
      core.js: $, set, esc, tl, lc, U, D, distU, tzOff, locToday, UTCd, atHome, placeKey, posQs
   CALLED FROM: render.js (renderTides: every reading and on unit / language switches; draws only when something changed),
                app.js (loadTides: start-up, every hour, reloadForPlace)
   DOM IDs TOUCHED: tidebox, tdnow, tdtip, tdsvg, tdsrc
   ============================================================================= */
const TD = { j:null, key:'', rt:0 };
// Height in the visitor's units: feet with °F (like rain in inches), else metres; small ranges get one more decimal
const tideH = (m, rng) => U.t === 'F' ? tl('{v} ft', { v:(m * 3.28084).toFixed(1) }) : tl('{v} m', { v:m.toFixed(rng < 1 ? 2 : 1) });
function tideAt(hl, t) {   // height at time t: half-cosine between the turns either side
  for (let i = 1; i < hl.length; i++) if (t <= hl[i][0]) { const [a, ha] = hl[i - 1], [b, hb] = hl[i]; if (t < a) return null; return (ha + hb) / 2 + (ha - hb) / 2 * Math.cos(Math.PI * (t - a) / (b - a)); }
  return null;
}
// Spring tides (bigger range) come about 1–2 days after a new or full moon, neap tides (smaller) after the half moons
function tideSpring() {
  const SYN = 29.530588853, Hf = SYN / 2, age = ((((Date.now() / 864e5 + 2440587.5 - 2451550.1) / SYN) % 1 + 1) % 1) * SYN;   // same moon age as drawAstro
  const x = ((age - 1.5) % Hf + Hf) % Hf;   // days since the last new or full moon, less the 1.5-day lag
  return x <= 2 || x >= Hf - 2 ? 1 : Math.abs(x - Hf / 2) <= 2 ? -1 : 0;
}

async function loadTides() {
  if (atHome() || !cardOn('tides') || !cardOn('astro')) { TD.j = null; TD.key = ''; renderTides(); return; }   // visitors' places, and the home of a site without a station
  const key = placeKey(); let j = null;
  try { j = await (await fetch(`${CFG.tides}?${posQs().slice(1)}&tz=${encodeURIComponent(LOC.tz)}`)).json(); } catch (e) {}
  if (key !== placeKey()) return;                                   // the place changed meanwhile
  TD.j = j && j.ok && !j.none && Array.isArray(j.hl) && j.hl.length > 3 ? j : null; TD.key = ''; renderTides();
}

function renderTides() {
  const box = $('tidebox'); if (!box) return;
  const j = atHome() ? null : TD.j;
  if (!j) { if (!box.hidden) { box.hidden = true; TD.key = ''; if (typeof fit24 === 'function') fit24(); } return; }   // the 24 h card beside may shrink back
  box.hidden = false;   // shown first: a hidden box has no width to measure
  // Drawn at its real pixel width with a fixed height (like the History chart), so the text stays its normal size on wide screens
  const W = Math.max(240, Math.round($('tdtip').clientWidth)), now = Date.now(), key = [placeKey(), Math.floor(now / 6e4), U.t, LANG, W, j.hl.length, j.hl[0][0]].join('|');
  if (key === TD.key) return; TD.key = key;
  const hl = j.hl, day = locToday(), utc0 = UTCd(day).getTime(), d0 = utc0 - tzOff(utc0 - tzOff(now)), u1 = UTCd(day).getTime() + 864e5, d1 = u1 - tzOff(u1 - tzOff(now + 864e5));   // the place's midnights (23 / 25-hour days included)
  const fmt = t => new Date(t).toLocaleTimeString(lc('en-GB'), { timeZone:LOC.tz, hour:'2-digit', minute:'2-digit' });
  // Curve: every 10 minutes from midnight to midnight
  const P = []; for (let t = d0; t <= d1 + 1; t += 6e5) { const h = tideAt(hl, Math.min(t, d1)); if (h != null) P.push([t, h]); }
  if (P.length < 10) { box.hidden = true; TD.key = ''; return; }
  const ev = hl.filter(e => e[0] >= d0 && e[0] <= d1), hs = P.map(p => p[1]).concat(ev.map(e => e[1]));
  const lo = Math.min(...hs), hi = Math.max(...hs), rng = Math.max(.01, hi - lo);
  const X = t => 12 + (t - d0) / (d1 - d0) * (W - 24), Y = h => 38 + (hi - h) / rng * 60, f = n => n.toFixed(1);   // curve between y 38 and 98: labels fit above and below
  const line = P.map((p, i) => (i ? 'L' : 'M') + f(X(p[0])) + ' ' + f(Y(p[1]))).join('');
  let svg = [6, 12, 18].map(h => { const x = f(X(d0 + h * 36e5)); return `<line x1="${x}" x2="${x}" y1="30" y2="104" class="tdg"/>`; }).join('');
  svg += `<path d="${line}L${f(X(P[P.length - 1][0]))} 106L${f(X(P[0][0]))} 106Z" class="tdar"/><path d="${line}" class="tdln"/>`;
  const hn = tideAt(hl, now), nowOn = hn != null && now >= d0 && now <= d1;
  if (nowOn) svg += `<line x1="${f(X(now))}" x2="${f(X(now))}" y1="30" y2="104" class="tdnl"/>`;   // behind the labels
  ev.forEach(([t, h, up]) => {
    const x = Math.min(W - 30, Math.max(30, X(t))), y = Y(h);
    svg += `<circle cx="${f(X(t))}" cy="${f(y)}" r="3" class="tddot"/>`
      + `<text x="${f(x)}" y="${f(up ? y - 19 : y + 18)}" text-anchor="middle" font-size="13" font-weight="700" fill="currentColor">${esc(fmt(t))}</text>`
      + `<text x="${f(x)}" y="${f(up ? y - 6 : y + 31)}" text-anchor="middle" font-size="12" fill="currentColor">${esc(tideH(h, rng))}</text>`;
  });
  if (nowOn) svg += `<circle cx="${f(X(now))}" cy="${f(Y(hn))}" r="4.5" class="tdnd"/>`;
  $('tdsvg').setAttribute('viewBox', `0 0 ${W} 136`); $('tdsvg').innerHTML = svg;
  if (typeof fit24 === 'function') requestAnimationFrame(fit24);   // the 24 h card beside it grows to the same height (history-24h.js)
  // Status: rising or falling, and the next turn (may be tomorrow)
  const nx = hl.find(e => e[0] > now);
  set('tdnow', nx ? tl(nx[2] ? 'Rising, high tide at {t} ({h})' : 'Falling, low tide at {t} ({h})', { t:fmt(nx[0]), h:tideH(nx[1], rng) }) : '');
  // Source, distance, spring / neap
  const st = j.st, nm = st ? (LANG === 'ja' && st.ja ? st.ja : st.en || st.ja) : '', dist = st ? (D(st.km) < 1 ? `< 1 ${distU()}` : `${Math.round(D(st.km))} ${distU()}`) : '';
  const src = j.src === 'jma' ? tl('{n} tide station, {d} away · JMA tide tables', { n:nm, d:dist }) : j.src === 'noaa' ? tl('{n} tide station, {d} away · NOAA predictions', { n:nm, d:dist })
    : tl('Estimated from an ocean model (Open-Meteo), not for navigation');
  const sp = tideSpring();
  $('tdsrc').innerHTML = esc(src) + (sp ? ` · <span class="tdsp">${esc(tl(sp > 0 ? 'Spring tides: a bigger range than usual (new or full moon)' : 'Neap tides: a smaller range than usual (half moon)'))}</span>` : '');
  $('tdtip').dataset.tip = tl("Today's tide, midnight to midnight: the line shows the water rising and falling, the dot is now, and each high and low tide is marked with its time and height.")
    + '\n' + tl(j.ref === 'msl' ? 'Heights are measured from mean sea level, so low tides can be below zero.' : 'Heights are measured from the usual low-water level.');
}
addEventListener('resize', () => { clearTimeout(TD.rt); TD.rt = setTimeout(renderTides, 150); });   // new width: redrawn (the key includes it)
