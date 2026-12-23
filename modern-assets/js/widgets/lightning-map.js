/* =============================================================================
   modern-assets/js/widgets/lightning-map.js
   LOAD ORDER: 11c (after widgets/outlook.js; added 3 Dec 2026)
   PURPOSE: Strike map popup (owner's request 2026-12-03), opened from the station's lightning totals chip in the Now card
            ("Lightning: 44 in the last hour · 44 today ▾", built by outlook.js as button #ltchip) or, on any day, from the Records
            panel's "Most lightning" row (#ltrec, history-24h.js recs(); 2026-12-05). Radar-style: station in the centre, rings at
            10/25/50 km or 5/15/30 mi, N/E/S/W, each strike a dot placed by its distance and direction.
            Today: age by SIZE and colour together (last 15 min large with a ring, last hour medium, earlier small; never faded),
            cloud-to-ground solid, in-cloud hollow. Hover / tap a dot (or ←/→/Home/End on the focused map) for "15:42 · 6 km SE · …".
            HISTORY (owner's request 2026-12-05): period buttons Today · Yesterday · 7 days · 30 days · Calendar. The calendar shades
            each day by its strike count; a day opens that day (‹ › step through days), "Show the whole month" maps the month. Past
            periods colour the dots by time (earlier → later, 4 steps); above LM_DOTS strikes the map switches to a density grid
            (2.5 km squares, 5 shades; "Dots | Density" to switch back while the strikes are sent one by one, up to 20,000).
            Replay: ▶ runs through the period in ~20 s (new strikes flash large, then shrink), the slider scrubs. Summary: total and
            cloud-to-ground share, closest strike, busiest hour, where the strikes were (8-way rose), distance bands, the storm's
            movement on a single day, and how complete the log is (days before the every-minute watch existed, or when it wasn't
            running, may be missing strikes). Background: coastline, state/prefecture lines and towns (lightning_data/map.json,
            tools/build_lightning_map.php, OpenStreetMap; credited under the map), drawn under the strikes; rings only without it.
            Data: xweather.php?a=ltday (today, refreshed every 5 min while open), ?a=ltrange&from&to (past periods), ?a=ltbest
            (the Records row), ?a=ltmap: all our own database / files, no Xweather cost. Home station only (only it has a log).
   DECLARES: LM, LM8, LM_C, LM_R, LM_DOTS, LMB, lmDist, lmF, lmN, lmXY, lmRange, lmStats, lmMapSvg, lmBarsSvg, lmRoseSvg, lmCalHtml, lmHtml, lmRender,
             lmSel, lmLoad, lmOpen, lmClose, lmPlace, lmGo, lmPlay, lmBest, lmAge, lmDir, lmDate, lmDayOf, lmRings, lmKey, lmCur, lmMove, lmBg, lmGcls, lmGrid, lmNote, lmStop
   NEEDS AT LOAD TIME: core.js ($), config.js (CFG)
   USES AT RUN TIME: core.js (D, distU, esc, tl, tlc, locHM, wall, placePop, U, lc, UTCd, addD, locToday, isHome, xwOn, set, LANG),
                     quake-chip.js (hasPopover), outlook.js (hl), wind-rose.js (DIRN), history-24h.js (recs, S), site-early.js (cardOn)
   DOM IDs TOUCHED: ltpop, ltchip, ltrec, lmsvg, lmsel, lmread, lmdots, lmplay, lmslider, lmcal
   ============================================================================= */
const LM = { open:false, data:null, at:0, busy:false, sel:null, pin:false, u:'', from:'ltchip',
             per:'today', day:null, cm:null, view:'', H:{}, map:null, mapTry:0, play:null };   // sel = the picked strike [ts, km, bearing, cg] or grid cell
let LMB = null;                                                                        // ?a=ltbest: {n, best:{d, n}, from}
const LM8 = ['north', 'northeast', 'east', 'southeast', 'south', 'southwest', 'west', 'northwest'];   // words for the summary sentences (tlc('dir8', …))
const LM_C = 150, LM_R = 124, LM_DOTS = 1500;                                          // centre and 50 km radius in the 300 × 300 map; dots up to 1,500 strikes
const lmDist = km => { const v = D(km); return v < 1 ? tl('under {d}', { d:'1 ' + distU() }) : Math.round(v) + ' ' + distU(); };
const lmXY = s => { const r = Math.min(s[1], 50) / 50 * LM_R, b = s[2] * Math.PI / 180; return [LM_C + r * Math.sin(b), LM_C - r * Math.cos(b)]; };
const lmAge = (s, now) => now - s[0] < 900 ? 'ltq' : now - s[0] < 3600 ? 'lth' : 'ltd';
const lmF = n => Number(n).toLocaleString(lc('en-GB'));   // 16,667 / 16.667 / 16 667 by language
const lmN = n => n === 1 ? tl('1 strike') : tl('{n} strikes', { n:lmF(n) });   // "1 strike", "12 strikes"
const lmDir = b => DIRN[Math.round(b / 22.5) % 16];
const lmDate = (d, yr) => UTCd(d).toLocaleDateString(lc('en-GB'), Object.assign({ day:'numeric', month:'short', timeZone:'UTC' }, yr || d.slice(0, 4) !== locToday().slice(0, 4) ? { year:'numeric' } : {}));
const lmDayOf = ts => wall(ts * 1000).toISOString().slice(0, 10);
const lmRings = () => U.w === 'mph' ? [5, 15, 30].map(m => [m * 1.609344, m + ' mi']) : [[10, '10 km'], [25, '25 km'], [50, '50 km']];

// The period shown → its first and last day (station dates) and a label
function lmRange() {
  const td = locToday(), p = LM.per;
  if (p === 'today') return { from:td, to:td };
  if (p === 'yday') { const d = addD(td, -1); return { from:d, to:d }; }
  if (p === 'd7') return { from:addD(td, -6), to:td };
  if (p === 'd30') return { from:addD(td, -29), to:td };
  if (p === 'day') return { from:LM.day, to:LM.day };
  const m = LM.cm || td.slice(0, 7), last = addD(addD(m + '-01', 31).slice(0, 7) + '-01', -1);   // 'cal' and 'month': the calendar's month
  return { from:m + '-01', to:last < td ? last : td };
}
const lmKey = () => { const r = lmRange(); return r.from + ':' + r.to; };
const lmCur = () => LM.per === 'today' ? LM.data : (LM.H[lmKey()] || null);

// Totals worked out on the page when the strikes came one by one (today, and every period up to 20,000); else the server's own
function lmStats(d) {
  const S = d.s;
  if (!S) return { n:d.n, cg:d.cg, days:d.days, hours:d.hours, dirs:d.dirs, near:d.near, busy:d.busy, bands:null };
  const o = { n:S.length, cg:0, days:{}, hours:Array(24).fill(0), dirs:Array(8).fill(0), near:null, busy:null, bands:[0, 0, 0] }, hk = {}, R = lmRings().map(r => r[0]);
  for (const s of S) {
    const w = wall(s[0] * 1000), dd = w.toISOString().slice(0, 10), h = w.getUTCHours(), k = dd + ' ' + h;
    o.cg += s[3]; o.days[dd] = (o.days[dd] || 0) + 1; o.hours[h]++; o.dirs[Math.floor(((s[2] + 22) % 360) / 45)]++;
    o.bands[s[1] < R[0] ? 0 : s[1] < R[1] ? 1 : 2]++; if (!o.near || s[1] < o.near[1]) o.near = s;
    hk[k] = (hk[k] || 0) + 1; if (!o.busy || hk[k] > o.busy[2]) o.busy = [dd, h, hk[k]];
  }
  return o;
}
// How the storm moved on one day: centre of each hour with 5+ strikes, first vs last; null when it hardly moved (< 10 km) or too few hours
function lmMove(S) {
  const H = {}; for (const s of S) { const h = Math.floor(s[0] / 3600), b = s[2] * Math.PI / 180, e = H[h] || (H[h] = [0, 0, 0]); e[0] += s[1] * Math.sin(b); e[1] += s[1] * Math.cos(b); e[2]++; }
  const hs = Object.keys(H).filter(h => H[h][2] >= 5).sort((a, b) => a - b); if (hs.length < 2) return null;
  const c = h => [H[h][0] / H[h][2], H[h][1] / H[h][2]], a = c(hs[0]), z = c(hs[hs.length - 1]), dx = z[0] - a[0], dy = z[1] - a[1];
  if (Math.hypot(dx, dy) < 10) return null;
  const to = (Math.atan2(dx, dy) * 180 / Math.PI + 360) % 360, n8 = LM8, i = Math.round(to / 45) % 8;
  return { from:n8[(i + 4) % 8], to:n8[i] };
}

/* ---- Map ---- */
function lmBg() {   // coastline, borders and towns (lightning_data/map.json), clipped to the 50 km circle; towns label in the page language
  const M = LM.map; if (!M) return '';
  const k = LM_R / 50, P = a => { let s = ''; for (let i = 0; i < a.length; i += 2) s += (i ? 'L' : 'M') + (LM_C + a[i] * k).toFixed(1) + ' ' + (LM_C - a[i + 1] * k).toFixed(1); return s; };
  let g = `<g clip-path="url(#lmclip)"><path d="${M.c.map(P).join('')}" class="lmcoast"/><path d="${M.b.map(P).join('')}" class="lmbnd"/></g>`, boxes = [];
  for (const p of M.p) {
    const x = LM_C + p.x * k, y = LM_C - p.y * k; if (Math.hypot(x - LM_C, y - LM_C) > LM_R - 4) continue;
    const n = p.n[LANG] || p.n.en || p.n[''], w = [...n].reduce((a, ch) => a + (ch.charCodeAt(0) > 0x2e80 ? 8.5 : 5), 0), bx = [x + 3, y - 8, x + 3 + w, y + 2];
    const hit = boxes.some(b => !(bx[2] < b[0] || bx[0] > b[2] || bx[3] < b[1] || bx[1] > b[3])) || Math.hypot(x - LM_C, y - LM_C) < 14;   // not over another name or the station
    g += `<circle cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="${p.k === 'city' ? 1.8 : 1.3}" class="lmtown"/>`;
    if (!hit && bx[2] < 300) { boxes.push(bx); g += `<text x="${(x + 3).toFixed(1)}" y="${(y + 1).toFixed(1)}" class="lmtname lmhalo2">${esc(n)}</text>`; }
  }
  return g;
}
// Density classes: 5 steps on a log scale up to the busiest square
const lmGcls = (n, mx) => 'lmg' + Math.min(5, 1 + Math.floor(Math.log(n) / Math.log(Math.max(2, mx) + .001) * 5));
function lmGrid(d) {
  if (d.grid) return { cell:d.cell || 2.5, cells:d.grid };
  const cell = 2.5, m = {}; for (const s of d.s) { const b = s[2] * Math.PI / 180, k = Math.floor(s[1] * Math.sin(b) / cell) + ',' + Math.floor(s[1] * Math.cos(b) / cell); m[k] = (m[k] || 0) + 1; }
  return { cell, cells:Object.entries(m).map(([k, n]) => { const [x, y] = k.split(','); return [+x, +y, n]; }) };
}
function lmMapSvg(d, now) {
  const rings = lmRings(), S = d.s, hist = LM.per !== 'today';
  let g = `<defs><clipPath id="lmclip"><circle cx="${LM_C}" cy="${LM_C}" r="${LM_R + 3}"/></clipPath></defs>` + lmBg()
    + `<path d="M${LM_C} ${LM_C - LM_R}V${LM_C + LM_R}M${LM_C - LM_R} ${LM_C}H${LM_C + LM_R}" class="lmring"/>`, labs = '';
  // ring labels go on top of the dots (a storm used to hide them), outlined in the popup's background colour so they stay readable
  rings.forEach(([km, lab]) => { const r = km / 50 * LM_R, dd = r * .7071;
    g += `<circle cx="${LM_C}" cy="${LM_C}" r="${r.toFixed(1)}" class="lmring"/>`; labs += `<text x="${(LM_C + dd + 2).toFixed(1)}" y="${(LM_C + dd + 10).toFixed(1)}" class="lmlab lmhalo2">${lab}</text>`; });
  g += `<text x="${LM_C}" y="${LM_C - LM_R - 7}" class="lmcmp">N</text><text x="${LM_C + LM_R + 10}" y="${LM_C + 4}" class="lmcmp">E</text>`
     + `<text x="${LM_C}" y="${LM_C + LM_R + 16}" class="lmcmp">S</text><text x="${LM_C - LM_R - 10}" y="${LM_C + 4}" class="lmcmp">W</text>`;
  if (LM.view === 'grid') {
    const G = lmGrid(d), px = G.cell / 50 * LM_R, mx = Math.max(...G.cells.map(c => c[2]));
    g += `<g clip-path="url(#lmclip)">` + G.cells.map(c => `<rect x="${(LM_C + c[0] * px).toFixed(1)}" y="${(LM_C - (c[1] + 1) * px).toFixed(1)}" width="${px.toFixed(2)}" height="${px.toFixed(2)}" class="${lmGcls(c[2], mx)}"/>`).join('') + `</g>`;
  } else {
    // oldest first, so the newest strikes are drawn on top; dots shrink a little on busy periods so the storm's shape stays readable
    const k = S.length > 1500 ? .7 : S.length > 400 ? .85 : 1, R = { ltq:4.2, lth:3, ltd:2 }, t0 = S.length ? S[0][0] : 0, span = S.length ? Math.max(1, S[S.length - 1][0] - t0) : 1;
    g += '<g id="lmdots">';
    for (const s of S) {
      const [x, y] = lmXY(s), xy = `cx="${x.toFixed(1)}" cy="${y.toFixed(1)}"`;
      if (hist) { g += `<circle ${xy} r="${(2.6 * k).toFixed(1)}" class="lmdot lmt${Math.min(3, Math.floor((s[0] - t0) / span * 4))}${s[3] ? '' : ' lmic'}"/>`; continue; }
      const a = lmAge(s, now), r = R[a] * k;
      if (a === 'ltq') g += `<circle ${xy} r="${(r + 3).toFixed(1)}" class="lmhalo"/>`;
      g += `<circle ${xy} r="${r.toFixed(1)}" class="lmdot ${a}${s[3] ? '' : ' lmic'}"/>`;
    }
    g += '</g>';
  }
  g += labs + `<path d="M${LM_C} ${LM_C - 8}l8 7v8h-16v-8z" class="lmst"/><circle id="lmsel" r="9" class="lmsel" style="display:none"/>`
     + `<rect id="lmselg" class="lmsel" style="display:none"/>`;
  const lab = LM.per === 'today' ? 'Map of lightning strikes around the station today. Use the arrow keys to step through them.' : 'Map of lightning strikes around the station in this period. Use the arrow keys to step through them.';
  return `<svg viewBox="0 0 300 300" class="lmsvg" id="lmsvg" tabindex="0" role="img" aria-label="${esc(tl(lab))}">${g}</svg>`;
}

/* ---- Bars: strikes per hour (one day) or per day (longer periods) ---- */
function lmBarsSvg(st, r) {
  const one = r.from === r.to, days = []; if (!one) for (let d = r.from; d <= r.to; d = addD(d, 1)) days.push(d);
  const cnt = one ? st.hours : days.map(d => st.days[d] || 0), n = cnt.length, mx = Math.max(1, ...cnt), bw = 300 / n, base = 50; let g = '';
  cnt.forEach((c, i) => { if (!c) return; const hh = Math.max(2, c / mx * 42), t = one ? `${hl(i)}–${hl((i + 1) % 24)}: ${lmF(c)}` : `${lmDate(days[i])}: ${lmF(c)}`;
    g += `<rect x="${(i * bw + (bw > 4 ? 1 : .2)).toFixed(1)}" y="${(base - hh).toFixed(1)}" width="${(bw - (bw > 4 ? 2 : .4)).toFixed(1)}" height="${hh.toFixed(1)}" class="lmbar"><title>${esc(t)}</title></rect>`; });
  g += `<path d="M0 ${base}H300" class="lmring"/>`;
  if (one) g += [0, 6, 12, 18].map(h => `<text x="${(h * bw + 1).toFixed(1)}" y="${base + 13}" class="lmlab">${hl(h)}</text>`).join('');
  else { const step = Math.ceil(n / 5); for (let i = 0; i < n; i += step) g += `<text x="${(i * bw + 1).toFixed(1)}" y="${base + 13}" class="lmlab">${esc(lmDate(days[i]))}</text>`; }
  return `<p class="m text-xs lmcap">${esc(tl(one ? 'Strikes per hour' : 'Strikes per day'))}</p><svg viewBox="0 0 300 66" class="lmhrs" role="img" aria-label="${esc(tl(one ? 'Strikes per hour' : 'Strikes per day'))}">${g}</svg>`;
}
// Where the strikes were: 8 wedges, length = share of the busiest direction
function lmRoseSvg(dirs) {
  const mx = Math.max(1, ...dirs), c = 44, R = 34; let g = `<circle cx="${c}" cy="${c}" r="${R}" class="lmring"/><circle cx="${c}" cy="${c}" r="${R / 2}" class="lmring"/>`;
  dirs.forEach((n, i) => { if (!n) return; const r = 4 + n / mx * (R - 4), a1 = (i * 45 - 18) * Math.PI / 180, a2 = (i * 45 + 18) * Math.PI / 180;
    g += `<path d="M${c} ${c}L${(c + r * Math.sin(a1)).toFixed(1)} ${(c - r * Math.cos(a1)).toFixed(1)}A${r.toFixed(1)} ${r.toFixed(1)} 0 0 1 ${(c + r * Math.sin(a2)).toFixed(1)} ${(c - r * Math.cos(a2)).toFixed(1)}Z" class="lmwedge"><title>${['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'][i]}: ${n}</title></path>`; });
  g += `<text x="${c}" y="8" class="lmlab" text-anchor="middle">N</text>`;
  return `<svg viewBox="0 0 88 88" class="lmrose" role="img" aria-label="${esc(tl('Where the strikes were, by direction'))}">${g}</svg>`;
}

/* ---- Calendar: one month, each day shaded by its strike count (5 tints; the number stays in the text colour) ---- */
function lmCalHtml(d) {
  const m = LM.cm, td = locToday(), first = UTCd(m + '-01'), dim = new Date(Date.UTC(+m.slice(0, 4), +m.slice(5, 7), 0)).getUTCDate(), lead = (first.getUTCDay() + 6) % 7;
  const logFrom = d && d.logFrom ? lmDayOf(d.logFrom) : null, days = d ? d.days : {}, mx = Math.max(1, ...Object.values(days || {}));
  const wd = [...Array(7)].map((_, i) => new Date(Date.UTC(2024, 0, 1 + i)).toLocaleDateString(lc('en-GB'), { weekday:'narrow', timeZone:'UTC' }));
  const prevOk = !logFrom || m > logFrom.slice(0, 7), nextOk = m < td.slice(0, 7);
  let h = `<div class="lmcalhd"><button type="button" class="btn !py-0.5" data-lmcm="-1" ${prevOk ? '' : 'disabled'} aria-label="${esc(tl('Previous month'))}">‹</button>`
    + `<b>${esc(first.toLocaleDateString(lc('en-GB'), { month:'long', year:'numeric', timeZone:'UTC' }))}</b>`
    + `<button type="button" class="btn !py-0.5" data-lmcm="1" ${nextOk ? '' : 'disabled'} aria-label="${esc(tl('Next month'))}">›</button></div>`
    + `<div class="lmcal" id="lmcal" role="grid" aria-label="${esc(tl('Strikes per day'))}">` + wd.map(w => `<span class="lmwd m" aria-hidden="true">${esc(w)}</span>`).join('') + '<span></span>'.repeat(lead);
  let focus = null;
  for (let i = 1; i <= dim; i++) {
    const ds = m + '-' + String(i).padStart(2, '0'), n = days[ds] || 0, off = ds > td || (logFrom && ds < logFrom);
    const cls = n ? ' lmc' + Math.min(5, 1 + Math.floor(Math.log(n) / Math.log(mx + .001) * 5)) : '';
    if (!off && !focus && (n || ds === td)) focus = ds;
    h += `<button type="button" class="lmday${cls}${ds === td ? ' lmtd' : ''}" data-lmday="${ds}" ${off ? 'disabled' : ''} tabindex="-1" aria-label="${esc(lmDate(ds, 1) + ': ' + (off ? tl('not logged') : lmN(n)))}"><span>${i}</span>${n ? `<small>${lmF(n)}</small>` : ''}</button>`;
  }
  h += '</div>';
  const tot = Object.values(days || {}).reduce((a, b) => a + b, 0);
  h += `<div class="lmcalft"><span>${esc(d ? tl('{n} strikes this month', { n:lmF(tot) }) : tl('Loading…'))}</span>${tot ? `<button type="button" class="btn !py-0.5" data-lmmonth>${esc(tl('Show the whole month on the map'))}</button>` : ''}</div>`;
  LM.calFocus = focus || (dim && m + '-01');
  return h;
}

/* ---- The whole popup ---- */
function lmHtml() {
  const rTxt = U.w === 'mph' ? tl('about {d}', { d:'30 mi' }) : '50 km', r = lmRange(), d = lmCur(), P = LM.per;
  const title = P === 'today' ? tl('Lightning today within {r}', { r:rTxt }) : tl('Lightning within {r}', { r:rTxt });
  const tab = (k, n) => `<button type="button" class="btn !py-0.5" data-lmper="${k}" aria-pressed="${P === k || (k === 'cal' && (P === 'day' || P === 'month'))}">${esc(tl(n))}</button>`;
  let h = `<div class="aphd tphd"><b id="lmh">${esc(title)}</b><button type="button" class="btn !py-0.5" data-lmclose aria-label="${esc(tl('Close the strike map'))}">✕</button></div>`
    + `<div class="lmtabs" role="group" aria-label="${esc(tl('Period'))}">${tab('today', 'Today')}${tab('yday', 'Yesterday')}${tab('d7', '7 days')}${tab('d30', '30 days')}${tab('cal', 'Calendar')}</div>`;
  if (P === 'cal') return h + lmCalHtml(d);
  // the period in words (and ‹ › for single days picked from the calendar)
  const span = r.from === r.to ? lmDate(r.from, 1) : P === 'month' ? UTCd(r.from).toLocaleDateString(lc('en-GB'), { month:'long', year:'numeric', timeZone:'UTC' })
    : tl('{a} to {b}', { a:lmDate(r.from), b:lmDate(r.to, 1) });
  if (P !== 'today') h += `<div class="lmper">${P === 'day' ? `<button type="button" class="btn !py-0.5" data-lmstep="-1" aria-label="${esc(tl('Previous day'))}">‹</button>` : ''}<span>${esc(span)}</span>`
    + (P === 'day' ? `<button type="button" class="btn !py-0.5" data-lmstep="1" ${r.from >= locToday() ? 'disabled' : ''} aria-label="${esc(tl('Next day'))}">›</button>` : '')
    + (P === 'day' || P === 'month' ? `<button type="button" class="btn !py-0.5" data-lmper="cal">${esc(tl('Back to the calendar'))}</button>` : '') + `</div>`;
  if (!d) return h + `<p class="m">${esc(LM.busy ? tl('Loading…') : tl('Strike map unavailable right now.'))}</p>`;
  const st = lmStats(d), now = Date.now() / 1000;
  if (!st.n) return h + `<p class="m">${esc(tl(P === 'today' ? 'No strikes logged today yet.' : 'No strikes logged in this period.'))}</p>` + lmNote(d, r);
  if (!d.s) LM.view = 'grid'; else if (!LM.view) LM.view = st.n > LM_DOTS ? 'grid' : 'dots';
  const dot = (c, ic) => `<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true">${c === 'ltq' ? '<circle cx="8" cy="8" r="7" class="lmhalo"/>' : ''}<circle cx="8" cy="8" r="${c === 'ltq' ? 4.2 : c === 'lth' ? 3 : 2.6}" class="lmdot ${c}${ic ? ' lmic' : ''}"/></svg>`;
  const sw = c => `<svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><rect x="1" y="1" width="12" height="12" class="${c}"/></svg>`;
  h += (d.s && st.n > LM_DOTS ? `<div class="lmtabs lmview" role="group" aria-label="${esc(tl('Show as'))}"><button type="button" class="btn !py-0.5" data-lmview="dots" aria-pressed="${LM.view === 'dots'}">${esc(tl('Dots'))}</button><button type="button" class="btn !py-0.5" data-lmview="grid" aria-pressed="${LM.view === 'grid'}">${esc(tl('Density'))}</button></div>` : '')
    + lmMapSvg(Object.assign({}, d, { s:d.s || [] }), now)
    + (LM.map ? `<p class="m lmcredit">${esc(tl('Map data © OpenStreetMap contributors'))}</p>` : '')
    + (d.s && d.s.length > 1 ? `<div class="lmplay"><button type="button" class="btn !py-0.5" id="lmplay" aria-pressed="false">${esc(tl('▶ Replay'))}</button><input type="range" id="lmslider" min="0" max="1000" value="1000" aria-label="${esc(tl('Time'))}"></div>` : '')
    + `<p id="lmread" class="lmread" aria-live="polite"></p>` + lmBarsSvg(st, r);
  // key
  h += '<div class="lmleg">';
  if (LM.view === 'grid') { const G = lmGrid(d), mx = Math.max(...G.cells.map(c => c[2])); h += `<span>${esc(tl('Strikes per {d} square:', { d:U.w === 'mph' ? '1.5 mi' : '2.5 km' }))}</span>` + [1, 2, 3, 4, 5].map(i => `<span>${sw('lmg' + i)}${i === 1 ? '1' : Math.ceil(Math.exp(Math.log(mx + .001) * (i - 1) / 5))}${i === 5 ? '–' + lmF(mx) : '+'}</span>`).join(''); }
  else if (P === 'today') h += `<span>${dot('ltq')}${esc(tl('Last 15 min'))}</span><span>${dot('lth')}${esc(tl('Last hour'))}</span><span>${dot('ltd')}${esc(tl('Earlier today'))}</span>`;
  else h += `<span>${esc(tl('Earlier'))}</span>${[0, 1, 2, 3].map(i => dot('lmt' + i)).join('')}<span>${esc(tl('Later'))}</span>`;
  if (LM.view !== 'grid') h += `<span>${dot(P === 'today' ? 'lth' : 'lmt2')}${esc(tl('Solid = cloud-to-ground'))}</span><span>${dot(P === 'today' ? 'lth' : 'lmt2', 1)}${esc(tl('Ring = in-cloud'))}</span>`;
  h += '</div>';
  // summary in words
  const many = r.from !== r.to, when = ts => (many ? lmDate(lmDayOf(ts)) + ' ' : '') + locHM(ts * 1000);   // "4 Dec 16:11" (the sentence already has "at")
  const big = st.dirs.indexOf(Math.max(...st.dirs)), n8 = LM8, mv = !many && d.s ? lmMove(d.s) : null, R = lmRings();
  h += `<div class="lmsumw">${lmRoseSvg(st.dirs)}<ul class="lmsum"><li><b>${esc(tl(P === 'today' ? '{n} strikes today · {c} cloud-to-ground' : '{n} strikes · {c} cloud-to-ground', { n:lmF(st.n), c:lmF(st.cg) }))}</b></li>`
    + `<li>${esc(tl('Closest: {d} {dir} at {t}', { d:lmDist(st.near[1]), dir:lmDir(st.near[2]), t:when(st.near[0]) }))}</li>`
    + (st.busy ? `<li>${esc(many ? tl('Busiest hour: {a}–{b} on {d} ({n})', { a:hl(st.busy[1]), b:hl((st.busy[1] + 1) % 24), d:lmDate(st.busy[0]), n:lmF(st.busy[2]) }) : tl('Busiest hour: {a}–{b} ({n})', { a:hl(st.busy[1]), b:hl((st.busy[1] + 1) % 24), n:lmF(st.busy[2]) }))}</li>` : '')
    + `<li>${esc(tl('Most strikes to the {dir}', { dir:tlc('dir8', n8[big]) }))}</li>`
    + (st.bands ? `<li>${esc(tl('Within {a}: {x} · {a}–{b}: {y} · {b}–{c}: {z}', { a:R[0][1], b:R[1][1], c:R[2][1], x:lmF(st.bands[0]), y:lmF(st.bands[1]), z:lmF(st.bands[2]) }))}</li>` : '')
    + (mv ? `<li>${esc(tl('The storm moved from the {a} towards the {b}', { a:tlc('dir8', mv.from), b:tlc('dir8', mv.to) }))}</li>` : '') + `</ul></div>` + lmNote(d, r);
  return h;
}
// How complete the log is for the period (honest totals): today the first check; past periods the every-minute watch's coverage
function lmNote(d, r) {
  if (LM.per === 'today') return `<p class="m lmnote">${esc(tl('Counting started at {t}. Strikes are only counted while thunder is possible, so the real total may be higher.', { t:d.from ? locHM(d.from * 1000) : '?' }))}</p>`;
  const W = d.watch || {}, wf = d.watchFrom; let early = false, sum = 0, n = 0;
  for (let x = r.from; x <= r.to; x = addD(x, 1)) { if (!wf || x < wf) early = true; else { sum += W[x] || 0; n++; } }
  const out = [];
  if (early) out.push(tl('Before {d} the log may be incomplete: strikes were only counted while someone had the page open.', { d:wf ? lmDate(wf, 1) : lmDate(locToday(), 1) }));
  else if (n && sum / n < .95) out.push(tl('The every-minute watch ran for {p}% of this period; strikes at other times are missing.', { p:Math.round(sum / n * 100) }));
  out.push(tl('Strikes are logged while thunder is expected or seen, so a storm nobody expected may be missed.'));
  return `<p class="m lmnote">${esc(out.join(' '))}</p>`;
}

// Rebuild the popup (data, minute tick, unit switch); keeps the picked strike and focus
function lmRender() {
  if (!LM.open) return;
  const p = $('ltpop'), a = document.activeElement, fid = a && p.contains(a) ? (a.id || a.dataset.lmper && 'per:' + a.dataset.lmper || a.dataset.lmday && 'day:' + a.dataset.lmday || a.dataset.lmstep && 'step:' + a.dataset.lmstep || a.dataset.lmcm && 'cm:' + a.dataset.lmcm || a.dataset.lmview && 'view:' + a.dataset.lmview) : null, st = p.scrollTop;
  lmStop(); LM.u = U.w; p.innerHTML = lmHtml();
  const d = lmCur(); if (LM.sel && !(d && d.s && d.s.includes(LM.sel))) LM.sel = null;
  if (LM.per === 'cal') { const b = p.querySelector(`[data-lmday="${LM.calFocus}"]`) || p.querySelector('.lmday:not([disabled])'); if (b) b.tabIndex = 0; }
  lmSel(); lmPlace(); p.scrollTop = st;
  if (fid) { const [k, v] = fid.includes(':') ? fid.split(/:(.*)/) : [null, fid]; const t = k ? p.querySelector(`[data-lm${k === 'per' ? 'per' : k === 'day' ? 'day' : k === 'step' ? 'step' : k === 'cm' ? 'cm' : 'view'}="${v}"]`) : $(v); if (t && !t.disabled) t.focus({ preventScroll:true }); }
}
function lmSel() {
  const ring = $('lmsel'), sq = $('lmselg'), rd = $('lmread'); if (!ring || !rd) return; const s = LM.sel;
  ring.style.display = 'none'; sq.style.display = 'none';
  if (!s) { rd.textContent = LM.play ? '' : tl(LM.view === 'grid' ? 'Hover or tap a square for details' : 'Hover or tap a strike for details'); return; }
  if (s.cell) {   // a density square: its count, and where it is
    const px = s.cell / 50 * LM_R; Object.entries({ x:LM_C + s.ix * px, y:LM_C - (s.iy + 1) * px, width:px, height:px }).forEach(([k, v]) => sq.setAttribute(k, v.toFixed(2))); sq.style.display = '';
    const cx = (s.ix + .5) * s.cell, cy = (s.iy + .5) * s.cell; rd.textContent = tl('{n} strikes · {d} {dir}', { n:lmF(s.n), d:lmDist(Math.hypot(cx, cy)), dir:lmDir((Math.atan2(cx, cy) * 180 / Math.PI + 360) % 360) }); return;
  }
  const [x, y] = lmXY(s); ring.setAttribute('cx', x.toFixed(1)); ring.setAttribute('cy', y.toFixed(1)); ring.style.display = '';
  const t = LM.per === 'today' || lmRange().from === lmRange().to ? locHM(s[0] * 1000) : tl('{d} at {t}', { d:lmDate(lmDayOf(s[0])), t:locHM(s[0] * 1000) });
  rd.textContent = `${t} · ${lmDist(s[1])} ${lmDir(s[2])} · ${tl(s[3] ? 'cloud-to-ground' : 'in-cloud')}`;
}
async function lmLoad() {
  const key = LM.per === 'today' ? 'today' : lmKey(); if (LM.busy === key) return; LM.busy = key; lmRender();
  if (!LM.map && Date.now() - LM.mapTry > 600e3) { LM.mapTry = Date.now(); fetch(CFG.xw + '?a=ltmap').then(r => r.json()).then(j => { if (j && j.ok) { LM.map = j.map; lmRender(); } }).catch(() => {}); }
  try {
    if (key === 'today') { const j = await (await fetch(CFG.xw + '?a=ltday', { cache:'no-store' })).json(); if (j && j.ok) { LM.data = j; LM.at = Date.now(); } }
    else { const [f, t] = key.split(':'), j = await (await fetch(`${CFG.xw}?a=ltrange&from=${f}&to=${t}`)).json(); if (j && j.ok) LM.H[key] = Object.assign(j, { at:Date.now() }); }
  } catch (e) {}
  LM.busy = false; lmRender();
}
// Switch period / day / month / view (buttons in the popup and the Records row)
function lmGo(o) {
  lmStop(); Object.assign(LM, o); LM.sel = null; LM.pin = false; if (!('view' in o)) LM.view = '';
  if (LM.per === 'cal' || LM.per === 'month') LM.cm = LM.cm || locToday().slice(0, 7);
  const d = lmCur(), today = LM.per === 'today';
  if (!d || (today ? Date.now() - LM.at > 60e3 : lmRange().to >= locToday() && Date.now() - d.at > 60e3)) lmLoad(); else lmRender();
}

/* ---- Replay: strikes appear in time order over ~20 s (large for a moment, then small); the slider scrubs ---- */
function lmStop() { if (LM.play) { cancelAnimationFrame(LM.play.raf); LM.play = null; } }
function lmPlay(at) {   // at: 0..1 to jump there (paused), undefined = play / pause
  const d = lmCur(), S = d && d.s, g = $('lmdots'), btn = $('lmplay'), sl = $('lmslider'); if (!S || !S.length || !btn) return;
  if (LM.view === 'grid') { LM.view = 'dots'; lmRender(); return lmPlay(at); }   // replay draws dots
  const t0 = S[0][0], t1 = S[S.length - 1][0], span = Math.max(60, t1 - t0), win = Math.max(600, span / 30), dur = 20000;
  let P = LM.play;
  if (!P) { P = LM.play = { u:0, i:0, j:0, els:[], on:false, raf:0, last:0 }; g.innerHTML = ''; LM.sel = null; lmSel(); }
  const draw = u => {
    const t = t0 + u * span;
    if (u < P.u) { g.innerHTML = ''; P.i = P.j = 0; P.els = []; }   // back in time: start again
    const ns = 'http://www.w3.org/2000/svg';
    while (P.i < S.length && S[P.i][0] <= t) { const s = S[P.i], [x, y] = lmXY(s), c = document.createElementNS(ns, 'circle'); c.setAttribute('cx', x.toFixed(1)); c.setAttribute('cy', y.toFixed(1)); c.setAttribute('r', '4.2'); c.setAttribute('class', 'lmdot ltq' + (s[3] ? '' : ' lmic')); g.appendChild(c); P.els.push(c); P.i++; }
    while (P.j < P.i && S[P.j][0] < t - win) { const c = P.els[P.j]; c.setAttribute('r', '1.8'); c.setAttribute('class', 'lmdot ltd' + (S[P.j][3] ? '' : ' lmic')); P.j++; }
    P.u = u; sl.value = Math.round(u * 1000);
    $('lmread').textContent = (lmRange().from === lmRange().to ? locHM(t * 1000) : tl('{d} at {t}', { d:lmDate(lmDayOf(t)), t:locHM(t * 1000) })) + ' · ' + lmN(P.i);
  };
  const setBtn = on => { P.on = on; btn.textContent = tl(on ? '❚❚ Pause' : '▶ Replay'); btn.setAttribute('aria-pressed', String(on)); };
  if (at != null) { setBtn(false); cancelAnimationFrame(P.raf); draw(at); return; }
  if (P.on) { setBtn(false); cancelAnimationFrame(P.raf); return; }
  if (P.u >= 1) draw(0);
  setBtn(true); P.last = performance.now();
  const step = now => { if (!P.on) return; const u = Math.min(1, P.u + (now - P.last) / dur); P.last = now; draw(u); if (u >= 1) { setBtn(false); return; } P.raf = requestAnimationFrame(step); };
  P.raf = requestAnimationFrame(step);
}

/* ---- Popup: same approach as the plain-language forecast (#tafpop): #ltpop is a child of <body> shown with the Popover API (top
   layer, no card can cover or clip it), placed by placePop next to its opener (the Now card's chip or the Records row). Click / tap /
   Enter opens it (not hover: it is big); ✕, Esc, a click outside or tabbing out closes it. Openers are looked up by id each time
   (outlook.js and recs() rebuild them). ---- */
function lmOpen(kbd, from, o) {
  if (LM.open) { if (o) lmGo(o); return; }
  LM.open = true; LM.sel = null; LM.pin = false; LM.from = from || 'ltchip';
  const p = $('ltpop'); p.hidden = false; p.scrollTop = 0; if (hasPopover) try { p.showPopover(); } catch (e) {}
  const c = $(LM.from); if (c) c.setAttribute('aria-expanded', 'true');
  lmGo(o || { per:'today' });
  if (kbd) { const f = $('lmsvg') || p.querySelector('[data-lmclose]'); if (f) f.focus(); }
}
function lmClose(refocus) {
  if (!LM.open) return; LM.open = false; lmStop();
  const p = $('ltpop'); if (hasPopover) try { p.hidePopover(); } catch (e) {} p.hidden = true;
  const c = $(LM.from); if (c) { c.setAttribute('aria-expanded', 'false'); if (refocus) c.focus(); }
}
/* placePop puts it under (or over) the opener, but the popup is taller than the room there, so its key and summary were cut off at the
   bottom; scrolling the page to make room felt jumpy (owner, 2026-12-03). So when it would run off the screen it moves up instead,
   over whatever is above it (as far as the top edge); only a screen shorter than the popup still scrolls inside it. */
function lmPlace() {
  if (!LM.open) return; const c = $(LM.from), p = $('ltpop'); if (!c || !placePop(p, c, 400)) { lmClose(); return; }
  const vh = document.documentElement.clientHeight, edge = 8, st = p.scrollTop, h = Math.min(p.scrollHeight + 2, vh - 2 * edge);
  if (p.getBoundingClientRect().top + h > vh - edge || p.clientHeight < p.scrollHeight) {
    p.style.maxHeight = h + 'px'; p.style.top = Math.max(edge, Math.min(parseFloat(p.style.top), vh - edge - h)) + 'px'; p.scrollTop = st;
  }
  p.style.overflowY = p.scrollHeight > p.clientHeight + 1 ? '' : 'hidden';   // no empty scroll bar when everything fits
}

// The Records panel's "Most lightning" row (history-24h.js recs()): the busiest day ever, from our own log; every 30 min
async function lmBest() {
  if (!isHome() || !xwOn() || !CFG.xw || !cardOn('records')) return;
  try { const j = await (await fetch(CFG.xw + '?a=ltbest')).json(); LMB = j && j.ok && j.best ? j : null; } catch (e) { return; }
  if (typeof S !== 'undefined' && S && isHome()) recs();
}

(() => {
  const pop = $('ltpop'); if (!pop) return;
  $('outlook').addEventListener('click', e => { if (e.target.closest('#ltchip')) LM.open && LM.from === 'ltchip' ? lmClose() : (LM.open && lmClose(), lmOpen(e.detail === 0, 'ltchip')); });
  document.addEventListener('click', e => { const b = e.target.closest('#ltrec'); if (!b || !LMB) return; if (LM.open && LM.from === 'ltrec') lmClose(); else { if (LM.open) lmClose(); lmOpen(e.detail === 0, 'ltrec', { per:'day', day:LMB.best.d, cm:LMB.best.d.slice(0, 7) }); } });
  pop.addEventListener('click', e => {
    const t = e.target.closest('button'); if (!t) return;
    if (t.matches('[data-lmclose]')) return lmClose(true);
    if (t.dataset.lmper) return lmGo({ per:t.dataset.lmper });
    if (t.dataset.lmday) return lmGo({ per:'day', day:t.dataset.lmday });
    if (t.dataset.lmstep) { const d = addD(LM.day, +t.dataset.lmstep); return lmGo({ per:'day', day:d, cm:d.slice(0, 7) }); }
    if (t.dataset.lmcm) { const m = addD(LM.cm + '-15', 30 * +t.dataset.lmcm).slice(0, 7); return lmGo({ per:'cal', cm:m }); }
    if ('lmmonth' in t.dataset) return lmGo({ per:'month' });
    if (t.dataset.lmview) return lmGo({ view:t.dataset.lmview });
    if (t.id === 'lmplay') lmPlay();
  });
  pop.addEventListener('input', e => { if (e.target.id === 'lmslider') lmPlay(e.target.value / 1000); });
  // Strike (or density square) under the pointer (within ~16 screen pixels); mouse hover shows it, a click or tap pins it
  const pick = e => {
    const sv = $('lmsvg'), d = lmCur(); if (!sv || !d) return null; const r = sv.getBoundingClientRect(), k = 300 / r.width;
    const x = (e.clientX - r.left) * k, y = (e.clientY - r.top) * k;
    if (LM.view === 'grid' && !LM.play) {
      const G = lmGrid(d), px = G.cell / 50 * LM_R, ix = Math.floor((x - LM_C) / px), iy = Math.floor((LM_C - y) / px), c = G.cells.find(c => c[0] === ix && c[1] === iy);
      return c ? { cell:G.cell, ix, iy, n:c[2] } : null;
    }
    let best = null, bd = (16 * k) ** 2;
    for (const s of (LM.play ? d.s.slice(0, LM.play.i) : d.s || [])) { const [sx, sy] = lmXY(s), dd = (sx - x) ** 2 + (sy - y) ** 2; if (dd <= bd) { bd = dd; best = s; } }
    return best;
  };
  pop.addEventListener('pointerdown', e => { if (e.target.closest('#lmsvg')) e.preventDefault(); });   // no focus (black box, page scroll) on click / tap; Tab still focuses the map
  pop.addEventListener('pointermove', e => { if (e.pointerType !== 'mouse' || LM.pin || !e.target.closest('#lmsvg')) return; LM.sel = pick(e); lmSel(); });
  pop.addEventListener('pointerleave', e => { if (e.pointerType === 'mouse' && !LM.pin && LM.sel) { LM.sel = null; lmSel(); } });
  pop.addEventListener('click', e => { if (!e.target.closest('#lmsvg')) return; const s = pick(e); LM.sel = s; LM.pin = !!s; lmSel(); });
  pop.addEventListener('keydown', e => {
    const d = lmCur(), S = d && d.s || [];
    if (e.target.id === 'lmsvg' && S.length && LM.view !== 'grid' && ['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) {
      e.preventDefault(); let i = LM.sel && !LM.sel.cell ? S.indexOf(LM.sel) : -1;
      i = e.key === 'Home' ? 0 : e.key === 'End' ? S.length - 1 : i < 0 ? (e.key === 'ArrowLeft' ? S.length - 1 : 0) : Math.max(0, Math.min(S.length - 1, i + (e.key === 'ArrowLeft' ? -1 : 1)));
      LM.sel = S[i]; LM.pin = true; lmSel(); return;
    }
    const day = e.target.closest('.lmday');   // calendar: arrows move by a day / a week (one day is in the Tab order at a time)
    if (day && ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(e.key)) {
      e.preventDefault(); const all = [...pop.querySelectorAll('.lmday')], i = all.indexOf(day);
      const j = e.key === 'Home' ? 0 : e.key === 'End' ? all.length - 1 : i + { ArrowLeft:-1, ArrowRight:1, ArrowUp:-7, ArrowDown:7 }[e.key];
      const t = all[Math.max(0, Math.min(all.length - 1, j))]; if (t && !t.disabled) { day.tabIndex = -1; t.tabIndex = 0; t.focus(); } return;
    }
    if (e.key !== 'Tab') return;                       // Tab walks through the popup; past either end it leaves it, back to the opener
    const f = [...pop.querySelectorAll('button:not([disabled]), input, [tabindex="0"]')].filter(x => x.tabIndex >= 0 && x.offsetParent !== null);
    const i = f.indexOf(document.activeElement), j = i + (e.shiftKey ? -1 : 1);
    if (i >= 0 && j >= 0 && j < f.length) { e.preventDefault(); f[j].focus(); } else { e.preventDefault(); lmClose(true); }
  });
  document.addEventListener('click', e => { if (!LM.open) return; const p = e.composedPath(); if (!p.includes(pop) && !p.includes($(LM.from))) lmClose(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && LM.open) { const a = document.activeElement; lmClose(a === $(LM.from) || pop.contains(a)); } });
  addEventListener('resize', lmPlace); addEventListener('scroll', lmPlace, { passive:true, capture:true });
  setInterval(() => { if (!LM.open || LM.play || LM.per !== 'today') return; if (Date.now() - LM.at > 300e3) lmLoad(); else lmRender(); }, 60000);   // today: new strikes every 5 min, ages every minute
  setTimeout(lmBest, 4000); setInterval(lmBest, 1800e3);
})();
