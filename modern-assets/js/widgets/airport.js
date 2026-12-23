/* =============================================================================
   modern-assets/js/widgets/airport.js
   LOAD ORDER: 19 of 21   (after widgets/quake-chip.js)
   PURPOSE: "Local Airport Information" card: current METAR and TAF (raw + plain language, with their age) for the home airport
            (CFG.airport, RJSR) or any airport a visitor looks up by ICAO / IATA code or name, plus a "Weather may cause delays"
            outlook worked out from the weather only (never actual flight status). All data comes from airport.php, which caches
            aviationweather.gov and picks the nearest reporting airport when one sends no METAR / TAF (labelled here).
            Airports that stop reporting at night (RJSR: 19:00-08:00 JST) show "closed overnight" instead of switching airports.
            Also an estimated runway direction from the wind (apRunway; no feed says which runway is really in use), and the
            plain-language TAF in a popup (#tafpop, top layer) so the card never grows.
   DECLARES (39): AP, apCbRow, apCap, apKm, apKt, apFt, apT, apVis, AP_CAT, AP_CLOUD, apCloud, apClouds, AP_WXD, apWx, apWxAll, apState,
                  apCheck, apPeriod, apRunway, apOutlook, apSrc, apMetarHtml, apTafHtml, apTafPopHtml, TP, tpOpen, tpClose, tpPlace, apHtml,
                  renderAirport, loadAirport, apNearest, apGo, apNorm, apLoadList, apSearch, apShowHits, apPick, apForPlace
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $, store
      config.js: CFG
   USES AT RUN TIME (from other files):
      site-early.js: cardOn
      config.js: LOC, CFG
      widgets/hero-now.js: CBNOW (cloud base estimate row)
      core.js: $, D, distU, ago, esc, placePop, set, store, U, T, W, P, toF, toMph, toIn, f, tzAb, isHome, placeKey, placeQs, tl, tlc
      widgets/quake-chip.js: hasPopover
      widgets/wind-rose.js: DIRN
      vendor/lucide.min.js: lucide
   CALLED FROM: render.js (renderAirport, every reading and on unit switches), app.js (loadAirport, start-up + every 5 min)
   DOM IDs TOUCHED: apsub, apq, aplist, aphome, apbody, aptafbtn, tafpop, tafpoph
   ============================================================================= */
/* ================= LOCAL AIRPORT INFORMATION ================= */
const AP = { home: CFG.airport, id: store.get('apt') || CFG.airport, data: null, err: '', busy: true, first: true, html: '',
             list: null, listErr: '', listP: null, hits: [], sel: -1 };

/* ---- Plain-language pieces. Aviation units stay primary (knots, feet), with the page's own units alongside. ---- */
const apCap = s => s ? s[0].toUpperCase() + s.slice(1) : s;
const apKm = km => `${Math.round(D(km))} ${distU()}`;
const apKt = k => `${k} kt (${Math.round(W(toMph(k, 'kts')))} ${U.w})`;
const apFt = ft => `${ft.toLocaleString(lc('en-US'))} ft` + (distU() === 'km' ? ` (${Math.round(ft * 0.3048 / 10) * 10} m)` : '');
const apT = s => new Date(s * 1000).toLocaleString(lc('en-GB'), { timeZone:LOC.tz, weekday:'short', hour:'2-digit', minute:'2-digit' }) + ' ' + tzAb();
/* Visibility arrives in statute miles ("6+" / "10+" = that much or more; 9999 m reports become "6+") */
function apVis(v) {
  if (v == null || v === '') return '';
  const sm = parseFloat(v), plus = /\+/.test(String(v)); if (!isFinite(sm)) return String(v);
  if (plus) return tl('{v} or more', { v:distU() === 'km' ? '10 km' : `${sm} mi` });
  const m = sm * 1609.34;
  return distU() === 'km' ? (m < 5000 ? `${Math.round(m / 100) * 100} m` : `${Math.round(m / 1000)} km`) : `${sm < 3 ? sm.toFixed(1) : Math.round(sm)} mi`;
}
const AP_CAT = { VFR:['#22c55e','Good flying weather'], MVFR:['#3b82f6','Marginal: lowish cloud or reduced visibility'], IFR:['#ef4444','Instrument conditions: low cloud or poor visibility'], LIFR:['#d946ef','Very low cloud or very poor visibility'] };
const AP_CLOUD = { FEW:'Few clouds', SCT:'Scattered clouds', BKN:'Broken clouds', OVC:'Overcast', OVX:'Sky obscured', CLR:'No cloud detected', SKC:'Clear sky', NCD:'No cloud detected', NSC:'No significant cloud', CAVOK:'Clear, visibility 10 km or more (CAVOK)' };
const apCloud = c => (AP_CLOUD[c.cover] ? tl(AP_CLOUD[c.cover]) : c.cover) + (c.base != null ? tl(' at {h}', { h:apFt(c.base) }) : '') + (c.type === 'CB' ? tl(' (thunderclouds)') : c.type === 'TCU' ? tl(' (towering cumulus)') : '');
const apClouds = x => [...(x.clouds || []).map(apCloud), ...(x.vertVis != null ? [tl('Sky hidden, vertical visibility {h}', { h:apFt(x.vertVis) })] : [])].join(tl(', '));
/* Weather codes such as -SHSN, +TSRA, VCFG, FZDZ → "light snow showers", "heavy thunderstorm with rain", "fog nearby" … */
const AP_WXD = { MI:'shallow', BC:'patches of', PR:'partial', DR:'low drifting', BL:'blowing', SH:'showers', TS:'thunderstorm', FZ:'freezing',
  DZ:'drizzle', RA:'rain', SN:'snow', SG:'snow grains', IC:'ice crystals', PL:'ice pellets', GR:'hail', GS:'small hail', UP:'unknown precipitation',
  BR:'mist', FG:'fog', FU:'smoke', VA:'volcanic ash', DU:'dust', SA:'sand', HZ:'haze', PY:'spray', PO:'dust whirls', SQ:'squalls', FC:'funnel cloud', SS:'sandstorm', DS:'duststorm' };
// Built from sentence patterns ('{t} showers', 'light {t}' …) so a language pack can change the word order (弱いにわか雪)
function apWx(tok) {
  let s = tok, lvl = '', vc = false;
  if (s === 'NSW') return tl('no significant weather');
  if (s[0] === '-') { lvl = 'light {t}'; s = s.slice(1); } else if (s[0] === '+') { lvl = 'heavy {t}'; s = s.slice(1); }
  if (s.startsWith('VC')) { vc = true; s = s.slice(2); }
  const parts = s.match(/.{2}/g) || [], desc = parts.filter(p => 'MI BC PR DR BL SH TS FZ'.includes(p)), ph = parts.filter(p => !desc.includes(p)).map(p => AP_WXD[p] ? tl(AP_WXD[p]) : p).join(tl(' and '));
  let t = ph;
  for (const d of desc) t = d === 'SH' ? (t ? tl('{t} showers', { t }) : tl('showers')) : d === 'TS' ? (t ? tl('thunderstorm with {t}', { t }) : tl('thunderstorm')) : tl('{d} {t}', { d:tl(AP_WXD[d]), t }).trim();
  if (lvl) t = tl(lvl, { t });
  return vc ? tl('{t} nearby', { t }) : t;
}
const apWxAll = s => (s || '').split(/\s+/).filter(Boolean).map(apWx).join(tl(', '));

/* ---- Report status: fresh, overdue, or the airport's usual overnight quiet (worked out by airport.php from the last 72 h) ---- */
function apState(m) {
  const age = Date.now() / 1000 - m.data.obsTime;
  if (age <= 90 * 60) return { k:'ok' };
  const q = m.quiet;
  if (q) {
    const now = Math.floor(Date.now() / 60000) % 1440, end = (q.resume + 60) % 1440;        // an hour's grace for a late first report
    const inQ = q.last < end ? now > q.last && now < end : now > q.last || now < end;
    if (inQ) { let nx = Math.floor(Date.now() / 864e5) * 864e5 + q.resume * 60000; if (nx < Date.now() - 36e5) nx += 864e5; return { k:'closed', next: nx / 1000 }; }
  }
  return { k:'overdue' };
}

/* ---- "Weather may cause delays": rules agreed for this site. Returns [[level, reason], …], level 1 = Possible, 2 = Likely ---- */
function apCheck(x, rw) {
  const r = [];
  const sm = parseFloat(x.visib);
  if (isFinite(sm) && !/\+/.test(String(x.visib))) { const m = sm * 1609.34; if (m < 1600) r.push([m < 800 ? 2 : 1, tl('Visibility {v}', { v:apVis(x.visib) })]); }
  const ceil = Math.min(...(x.clouds || []).filter(c => /BKN|OVC|OVX/.test(c.cover) && c.base != null).map(c => c.base), x.vertVis ?? Infinity);
  if (ceil < 500) r.push([ceil < 200 ? 2 : 1, tl('Cloud base {v}', { v:apFt(ceil) })]);
  const sp = Math.max(x.wspd || 0, x.wgst || 0);
  if (x.wgst >= 35) r.push([1, tl('Gusts {v}', { v:apKt(x.wgst) })]);
  if (rw && rw.length && sp >= 20) {      // the tower uses the runway with the least crosswind; VRB (variable) counts as fully across
    let best = null;
    for (const [id, h] of rw) { const xw = typeof x.wdir === 'number' ? Math.abs(sp * Math.sin((x.wdir - h) * Math.PI / 180)) : sp; if (!best || xw < best[0]) best = [xw, id]; }
    if (best[0] >= 20) r.push([best[0] >= 30 ? 2 : 1, tl('Crosswind {v} on runway {r}', { v:apKt(Math.round(best[0])), r:best[1] })]);
  }
  for (const tok of (x.wxString || '').split(/\s+/).filter(Boolean)) {
    const heavy = tok[0] === '+', light = tok[0] === '-', s = tok.replace(/^[-+]/, ''), vc = s.startsWith('VC'), w = apCap(apWx(tok));
    if (/TS/.test(s)) { r.push([heavy ? 2 : 1, w]); continue; }       // thunderstorm at or near the airport
    if (vc) continue;                                                // other weather "nearby" doesn't count
    if (/FZRA/.test(s)) r.push([2, w]);
    else if (/FZDZ/.test(s)) r.push([light ? 1 : 2, w]);
    else if (/SN/.test(s) && !/DRSN/.test(s)) { if (heavy) r.push([2, w]); else if (/BL|SH/.test(s) || !light) r.push([1, w]); }   // light snow alone: no
    else if (/GR|GS/.test(s)) r.push([1, w]);
  }
  return r;
}
const apPeriod = fc => {
  const p = fc.probability ? tl('{n}% chance ', { n:fc.probability }) : '', t = `${apT(fc.timeFrom)} – ${apT(fc.timeTo)}`;
  return fc.fcstChange === 'TEMPO' ? tl('{p}at times, {t}', { p, t }) : fc.fcstChange === 'BECMG' ? tl('{p}becoming, {t}', { p, t }) : fc.fcstChange === 'PROB' ? `${p}${t}` : tl('{p}from {t}', { p, t:apT(fc.timeFrom) });
};
/* Likely runway direction, ESTIMATED from the METAR wind (no feed says which runway the tower is using). Aircraft take off and
   land into the wind, so the runway end with the most headwind wins; parallel runways (34L / 34R) are listed together.
   Light (≤ 5 kt) or variable wind, or wind almost straight across, could go either way, so it says so instead of guessing.
   Uses the steady wind like the tower does; gusts are shown as the extra crosswind they bring. Headings and METAR wind are both true. */
function apRunway(x, rw) {
  if (!rw || !rw.length || x.wspd == null) return '';
  const dirs = [...new Set(rw.map(r => r[0]))].join(' / ');
  if (x.wspd <= 5 || typeof x.wdir !== 'number') return tl('Light or variable wind: either direction can be used ({d}); the tower chooses', { d:dirs });
  const ends = rw.map(([id, h]) => { const a = (x.wdir - h) * Math.PI / 180; return { id, h, head: x.wspd * Math.cos(a), cross: Math.abs(x.wspd * Math.sin(a)), gx: Math.abs((x.wgst || 0) * Math.sin(a)) }; })
    .sort((a, b) => b.head - a.head);
  const b = ends[0];
  if (b.head < 3) return tl('Wind almost straight across: either direction can be used ({d}); crosswind {c}', { d:dirs, c:apKt(Math.round(b.cross)) });
  const par = ends.filter(e => Math.abs(((e.h - b.h) % 360 + 540) % 360 - 180) <= 15).map(e => e.id);
  return tl('Runway {r} likely · headwind {h}, crosswind {c}', { r:par.join(' / '), h:apKt(Math.round(b.head)), c:apKt(Math.round(b.cross)) }) + (b.gx > b.cross + 2 ? tl(' (up to {n} kt in gusts)', { n:Math.round(b.gx) }) : '');
}
function apOutlook(d, st) {
  const rw = d.runways || [], now = Date.now() / 1000, taf = d.taf ? d.taf.data.fcsts : [];
  const overlap = (a, b) => taf.filter(fc => fc.timeFrom < b && fc.timeTo > a);
  if (st.k === 'closed') {
    const morning = overlap(st.next, st.next + 2 * 3600).flatMap(fc => apCheck(fc, rw).map(x => x[1]));
    return { l:-1, title:tl('No flights overnight'), why: morning.length ? [tl('Forecast for first flights: {w}', { w:[...new Set(morning.map(w => w.toLowerCase()))].join(tl(', ')) })] : [] };
  }
  const why = d.metar ? apCheck(d.metar.data, rw) : [];
  for (const fc of overlap(now, now + 6 * 3600)) {                  // a forecast can only raise the outlook to Possible
    const bad = apCheck(fc, rw).filter(x => x[0] === 2);
    if (bad.length) why.push([1, tl('Forecast {p}: {w}', { p:apPeriod(fc), w:bad.map(x => x[1].toLowerCase()).join(tl(', ')) })]);
  }
  const l = Math.max(0, ...why.map(x => x[0]));
  return { l, title: tlc('delay', ['Unlikely', 'Possible', 'Likely'][l]), why: why.map(x => x[1]), old: st.k === 'overdue' };
}

/* ---- HTML ---- */
const apSrc = (s, what) => s.own ? '' : `<div class="apsrc">${tl("{w} from {a}, {d} away (this airport doesn't send one)", { w:what, a:`${esc(s.icao)} ${esc(s.name)}`, d:apKm(s.km) })}</div>`;
/* The station's own cloud base estimate beside the airport's measured clouds (owner's request 2026-12-08): only when the report gives a
   cloud height and the airport is within 50 km of the place shown (further away the two skies are not comparable). CBNOW from hero-now.js. */
function apCbRow(x, a) {
  const km = a && a.fromStation, has = (x.clouds || []).some(c => c.base != null) || x.vertVis != null;
  if (CBNOW == null || !has || (km != null && km > 50)) return ['', ''];
  const ft = Math.round(CBNOW / (CBNOW < 1000 ? 10 : 100)) * (CBNOW < 1000 ? 10 : 100), p = tl(LOC.name);
  return ['Cloud base estimate', km != null && km >= 1 ? tl('~{h} at {p}, {d} away', { h:apFt(ft), p, d:apKm(km) }) : tl('~{h} at {p}', { h:apFt(ft), p }),
    tl('Worked out from the temperature and dew point at {p}, not measured. The Clouds line above is measured at the airport.', { p })];
}
function apMetarHtml(d, st) {
  const m = d.metar;
  if (!m) return `<div class="apsec"><div class="aphd"><b>METAR</b><span class="m">${tl('current conditions')}</span></div><p class="m">${tl('No METAR available for this airport or any airport nearby.')}</p></div>`;
  const x = m.data, cat = AP_CAT[x.fltCat], deg = U.t === 'C' ? '°C' : '°F';
  const age = st.k === 'closed' ? `<div class="apnote">${tl('Airport closed overnight. Last report {a}, next expected about {b}.', { a:apT(x.obsTime), b:apT(st.next) })}</div>`
    : `<span class="${st.k === 'overdue' ? 'apold' : 'm'}">${tl('Observed {t}', { t:apT(x.obsTime) })} · ${st.k === 'overdue' ? tl('report overdue, last one {a}', { a:ago(x.obsTime * 1000) }) : ago(x.obsTime * 1000)}</span>`;
  const wind = x.wspd === 0 ? tl('Calm') : x.wspd == null ? '' : `${x.wdir === 'VRB' ? tl('Variable') : tl('From {d}° ({c})', { d:x.wdir, c:DIRN[Math.round(x.wdir / 22.5) % 16] })}, ${apKt(x.wspd)}${x.wgst ? tl(', gusts {v}', { v:apKt(x.wgst) }) : ''}`;
  const rows = [['Wind', wind], ['Runway (estimate)', st.k === 'closed' ? '' : apRunway(x, d.runways), 'Worked out from the wind (aircraft take off and land into it). The tower decides the actual runway.'], ['Visibility', apVis(x.visib)], ['Weather', apCap(apWxAll(x.wxString))], ['Clouds', apClouds(x)], apCbRow(x, d.airport),
    ['Temp / dew point', x.temp != null ? `${f(T(toF(x.temp, 'C')))}${deg} / ${x.dewp != null ? f(T(toF(x.dewp, 'C'))) + deg : '--'}` : ''],
    ['Pressure', x.altim != null ? `${f(P(toIn(x.altim, 'hPa')), U.p === 'hPa' ? 0 : 2)} ${U.p}` : '']].filter(r => r[1]);
  const near = st.k === 'overdue' && m.src.own && d.near ? `<button type="button" class="btn !py-0.5 self-start" data-apgo="${esc(d.near.icao)}">${tl('See nearest reporting airport ({a}, {d})', { a:esc(d.near.icao), d:apKm(d.near.km) })}</button>` : '';
  return `<div class="apsec${st.k === 'closed' ? ' apdim' : ''}"><div class="aphd"><b>METAR</b><span class="m">${tl('current conditions')}</span>`
    + (cat ? `<span class="apcat ac${esc(x.fltCat)}" title="${esc(tl(cat[1]))}">${esc(x.fltCat)}</span>` : '') + (st.k === 'closed' ? '' : age) + `</div>`
    + (st.k === 'closed' ? age : '') + apSrc(m.src, 'METAR') + near
    + `<code class="apraw">${esc(x.rawOb)}</code><dl class="apdec">${rows.map(r => `<dt${r[2] ? ` title="${esc(tl(r[2]))}"` : ""}>${tl(r[0])}</dt><dd>${esc(r[1])}</dd>`).join('')}</dl></div>`;
}
function apTafHtml(d) {
  const t = d.taf;
  if (!t) return `<div class="apsec"><div class="aphd"><b>TAF</b><span class="m">${tl('forecast')}</span></div><p class="m">${tl('No TAF available for this airport or any airport nearby.')}</p></div>`;
  const x = t.data, old = x.issueTime && Date.now() / 1000 - x.issueTime > 7 * 3600, n = (x.fcsts || []).length;
  const raw = (x.rawTAF || '').replace(/(?<!PROB\d\d)\s+(?=(TEMPO|BECMG|FM\d{6}|PROB\d\d)\b)/g, '\n  ');
  return `<div class="apsec"><div class="aphd"><b>TAF</b><span class="m">${tl('forecast')}</span><span class="${old ? 'apold' : 'm'}">${x.issueTime ? `${tl('Issued {t}', { t:apT(x.issueTime) })} · ${ago(x.issueTime * 1000)}` : ''}${x.validTimeTo ? tl(' · valid until {t}', { t:apT(x.validTimeTo) }) : ''}</span></div>`
    + apSrc(t.src, 'TAF') + `<code class="apraw">${esc(raw)}</code>`
    + (n ? `<button type="button" class="btn !py-0.5 self-start" id="aptafbtn" aria-haspopup="dialog" aria-controls="tafpop" aria-expanded="${TP.open}">${tl(n > 1 ? 'Forecast in plain language ({n} periods)' : 'Forecast in plain language ({n} period)', { n })}</button>` : '') + `</div>`;
}
/* Contents of the plain-language forecast popup (#tafpop): one entry per TAF period, times in the local time of the place shown */
function apTafPopHtml() {
  const t = AP.data && AP.data.taf; if (!t) return '';
  const x = t.data, per = (x.fcsts || []).map(fc => {
    const bits = [fc.wspd != null ? (fc.wspd === 0 ? tl('Calm') : tl('Wind {d} {v}', { d:fc.wdir === 'VRB' ? tl('variable') : fc.wdir + '°', v:apKt(fc.wspd) }) + (fc.wgst ? tl(', gusts {v}', { v:apKt(fc.wgst) }) : '')) : '',
      apVis(fc.visib) ? tl('Visibility {v}', { v:apVis(fc.visib) }) : '', apCap(apWxAll(fc.wxString)), apClouds(fc)].filter(Boolean);
    return `<li class="apfc"><b>${esc(apCap(apPeriod(fc)))}</b><br>${esc(bits.join(' · ') || tl('No change'))}</li>`;
  }).join('');
  return `<div class="aphd tphd"><b id="tafpoph">${tl('Forecast in plain language')}</b><button type="button" class="btn !py-0.5" data-tpclose aria-label="${tl('Close the forecast')}">✕</button></div>`
    + `<p class="m apfine">${tl('TAF for {a}', { a:`${esc(t.src.icao)} ${esc(t.src.name)}` })}${t.src.own ? '' : tl(', {d} away', { d:apKm(t.src.km) })}${x.issueTime ? tl(' · issued {t}', { t:apT(x.issueTime) }) : ''}${tl('. "At times" = on and off within that window.')}</p>`
    + `<ul class="apfcs">${per}</ul>`;
}

/* ---- Plain-language forecast popup. Same approach as the quake popup: #tafpop is a child of <body> shown with the Popover API
   (the browser's top layer, so no card can cover or clip it), or a fixed layer at z-index 60 without the API; placePop keeps it
   on screen. Opens on click / tap / Enter (not hover: it is long), closes with ✕, Esc, a click outside, or tabbing out. ---- */
const TP = { open:false, html:'' };
function tpOpen(kbd) {
  if (TP.open) return; TP.open = true;
  const p = $('tafpop'); TP.html = apTafPopHtml(); p.innerHTML = TP.html; p.hidden = false; p.scrollTop = 0;
  if (hasPopover) try { p.showPopover(); } catch (e) {}
  const b = $('aptafbtn'); if (b) b.setAttribute('aria-expanded', 'true');
  tpPlace(); if (kbd) p.querySelector('[data-tpclose]').focus();
}
function tpClose(refocus) {
  if (!TP.open) return; TP.open = false;
  const p = $('tafpop'); if (hasPopover) try { p.hidePopover(); } catch (e) {} p.hidden = true;
  const b = $('aptafbtn'); if (b) { b.setAttribute('aria-expanded', 'false'); if (refocus) b.focus(); }
}
function tpPlace() { if (!TP.open) return; const b = $('aptafbtn'); if (!b || !placePop($('tafpop'), b, 480)) tpClose(); }
function apHtml() {
  if (AP.busy && !AP.data) return `<p class="m text-sm">${tl('Loading airport weather…')}</p>`;
  if (!AP.data) return `<p class="m text-sm">${esc(AP.err || tl('Airport data unavailable right now.'))}</p>`;
  const d = AP.data, st = d.metar ? apState(d.metar) : { k:'ok' }, o = apOutlook(d, st);
  const why = o.why.length ? `<ul class="apwhy">${o.why.map(w => `<li>${esc(w)}</li>`).join('')}</ul>` : '';
  return `<div class="apdelay" data-l="${o.l}"><div class="aphd"><i data-lucide="plane" class="w-4 h-4"></i><b>${tl('Weather may cause delays')}</b><span class="aplvl">${o.title}</span></div>${why}`
    + `<p class="m apfine">${o.old ? tl('The latest report is old, so this may be out of date.') + ' ' : ''}${tl('Worked out from the weather reports only, not from actual flight status.')}</p></div>`
    + (AP.err ? `<p class="apold text-xs">${esc(AP.err)}</p>` : '') + apMetarHtml(d, st) + apTafHtml(d);
}

/* Called from render() on every reading (keeps ages fresh) and on unit switches. Only touches the DOM when something changed,
   so text selected inside the card, or the open forecast popup's scroll position, is not disturbed. */
function renderAirport() {
  const d = AP.data, a = d && d.airport;
  const sub = a ? `${a.name} (${[a.icao, a.iata].filter(Boolean).join(' / ')})${a.city ? ` · ${a.city}, ${a.country}` : ''}${a.icao !== AP.home && a.fromStation != null ? tl(' · {d} from {p}', { d:apKm(a.fromStation), p:tl(LOC.name) }) : ''}` : '';
  set('apsub', sub);
  $('aphome').hidden = AP.id === AP.home; $('aphome').querySelector('span').textContent = tl('Back to {a}', { a:AP.home });
  const h = apHtml();
  if (h !== AP.html) { AP.html = h; $('apbody').innerHTML = h; lucide.createIcons(); }
  if (TP.open) {                                                     // keep the open popup in step (new TAF, unit switch), or close it if the TAF is gone
    if (!$('aptafbtn')) tpClose();
    else { const t = apTafPopHtml(); if (t !== TP.html) { TP.html = t; $('tafpop').innerHTML = t; } tpPlace(); }
  }
}

/* Visitor place: the nearest airport that sends weather reports becomes "home" (airport.php?a=near) and is shown, unless
   (start-up) the visitor's remembered airport is already something other than the station's own. Station: back to CFG.airport. */
async function apForPlace(startup) {
  if (!cardOn('airport')) return;   // card hidden in the admin area: fetch nothing
  if (isHome()) { if (!startup && (AP.home !== CFG.airport || AP.id !== CFG.airport)) { AP.home = CFG.airport; apGo(CFG.airport); } return; }
  const key = placeKey();
  try {
    const j = await (await fetch(`${CFG.airportUrl}?a=near${placeQs()}`)).json();
    if (key !== placeKey() || !j.ok) return;
    AP.home = j.icao;
    if (!startup || AP.id === CFG.airport) apGo(j.icao); else renderAirport();
  } catch (e) { /* keep the current airport */ }
}
async function loadAirport() {
  if (!cardOn('airport')) return;
  const id = AP.id; AP.busy = true;
  try {
    const j = await (await fetch(`${CFG.airportUrl}?a=wx&id=${encodeURIComponent(id)}${placeQs()}`)).json();   // distance is from the place shown
    if (id !== AP.id) return;                                         // the visitor picked another airport meanwhile
    if (j.ok) { AP.data = j; AP.err = j.stale ? tl('Could not refresh just now; showing the last saved reports.') : ''; }
    else if (j.reason === 'unknown airport' && id !== AP.home && AP.first) { AP.first = false; apGo(AP.home); return; }   // a code remembered from an earlier visit that no longer exists
    else { AP.err = j.reason === 'unknown airport' ? tl('No airport found with the code {c}.', { c:id }) : tl(j.reason === 'bad code' ? 'Codes are 3 or 4 letters / digits.' : 'Airport data unavailable right now.'); if (j.reason === 'unknown airport') AP.data = null; }
    // For the "See nearest reporting airport" button: only needed while this airport's METAR is overdue (cheap: same proxy, cached)
    if (AP.data && AP.data.metar && AP.data.metar.src.own && apState(AP.data.metar).k === 'overdue') AP.data.near = await apNearest();
  } catch (e) { if (id === AP.id) AP.err = tl(AP.data ? 'Could not refresh just now; showing the last saved reports.' : 'Airport data unavailable right now.'); }
  AP.busy = false; AP.first = false; renderAirport();
}
/* Nearest other airport that sends METARs, from the search list (loaded on demand) */
async function apNearest() {
  await apLoadList(); const me = AP.list && AP.list.find(r => r[0] === AP.id); if (!me) return null;
  let best = null;
  for (const r of AP.list) {
    if (!(r[7] & 1) || r[0] === me[0] || !r[0] || Math.abs(r[5] - me[5]) > 5) continue;
    const k = 111.2 * Math.hypot(r[5] - me[5], (r[6] - me[6]) * Math.cos(me[5] * Math.PI / 180));
    if (!best || k < best.km) best = { icao: r[0], km: k };
  }
  return best;
}
function apGo(code) {
  AP.id = code.toUpperCase(); store.set('apt', AP.id); AP.data = null; AP.err = ''; tpClose();
  $('apq').value = ''; apShowHits([]); renderAirport(); loadAirport();
}

/* ---- Search: ICAO, IATA or name, with suggestions. The list (~430 KB, gzipped) is only downloaded when the box is first used. ---- */
const apNorm = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
function apLoadList() {
  if (!AP.listP) AP.listP = fetch(`${CFG.airportUrl}?a=list`).then(r => r.ok ? r.json() : Promise.reject())
    .then(j => { AP.list = j.a.map(r => [...r, apNorm(`${r[2]} ${r[3]}`)]); })
    .catch(() => { AP.listErr = tl("Search by name isn't available right now. Type a 3- or 4-letter code and press Enter."); });
  return AP.listP;
}
function apSearch(q) {
  q = q.trim(); if (!q) return apShowHits([]);
  if (!AP.list) {                                                    // first use: fetch the list, then search again with what's typed then
    if (!AP.listErr) apLoadList().then(() => { const v = $('apq').value.trim(); if (v) apSearch(v); });
    return apShowHits(AP.listErr ? [{ msg: AP.listErr }] : [{ msg:tl('Loading airports…') }]);
  }
  const Q = q.toUpperCase(), n = apNorm(q), hits = [];
  for (const r of AP.list) {
    let s = r[0] === Q || r[1] === Q ? 0 : (r[0].startsWith(Q) || r[1].startsWith(Q)) ? 1 : -1;
    if (s < 0 && n.length >= 2) { const i = r[8].indexOf(n); s = i === 0 || (i > 0 && r[8][i - 1] === ' ') ? 2 : i > 0 ? 3 : -1; }
    if (s >= 0) hits.push([s, r]);
  }
  hits.sort((a, b) => a[0] - b[0] || b[1][7] - a[1][7] || a[1][2].localeCompare(b[1][2]));   // ties: METAR + TAF airports (usually the bigger ones) first
  apShowHits(hits.length ? hits.slice(0, 8).map(h => h[1]) : [{ msg: tl('No airport matches "{q}".', { q }) }]);
}
function apShowHits(h) {
  AP.hits = h.filter(x => Array.isArray(x)); AP.sel = AP.hits.length ? 0 : -1;
  const ul = $('aplist'), q = $('apq');
  ul.innerHTML = h.map((r, i) => Array.isArray(r)
    ? `<li role="option" id="apo${i}" class="apopt${i === AP.sel ? ' on' : ''}" data-i="${i}" aria-selected="${i === AP.sel}"><b>${esc(r[0] || r[1])}</b>${r[0] && r[1] ? `<span class="m">${esc(r[1])}</span>` : ''}<span class="min-w-0 flex-1 truncate">${esc(r[2])}</span><span class="m shrink-0">${esc(r[4])}</span></li>`
    : `<li class="m apmsg">${esc(r.msg)}</li>`).join('');
  ul.hidden = !h.length; q.setAttribute('aria-expanded', String(!!h.length));
  if (AP.sel >= 0) q.setAttribute('aria-activedescendant', 'apo' + AP.sel); else q.removeAttribute('aria-activedescendant');
}
function apPick(i) { const r = AP.hits[i]; if (r) apGo(r[0] || r[1]); }

(() => {
  const q = $('apq'), ul = $('aplist');
  q.addEventListener('focus', () => apLoadList().then(() => { if (document.activeElement === q && q.value.trim()) apSearch(q.value); }));
  q.addEventListener('input', () => apSearch(q.value));
  q.addEventListener('keydown', e => {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      if (!AP.hits.length) return; e.preventDefault();
      AP.sel = (AP.sel + (e.key === 'ArrowDown' ? 1 : -1) + AP.hits.length) % AP.hits.length;
      ul.querySelectorAll('.apopt').forEach((li, i) => { li.classList.toggle('on', i === AP.sel); li.setAttribute('aria-selected', String(i === AP.sel)); if (i === AP.sel) li.scrollIntoView({ block:'nearest' }); });
      q.setAttribute('aria-activedescendant', 'apo' + AP.sel);
    } else if (e.key === 'Enter') {
      e.preventDefault(); const v = q.value.trim();
      if (!ul.hidden && AP.sel >= 0) apPick(AP.sel); else if (/^[A-Za-z0-9]{3,4}$/.test(v)) apGo(v);
    } else if (e.key === 'Escape') { if (!ul.hidden) { e.stopPropagation(); apShowHits([]); } else q.blur(); }
  });
  ul.addEventListener('pointerdown', e => e.preventDefault());       // keep focus in the box while choosing
  ul.addEventListener('click', e => { const li = e.target.closest('[data-i]'); if (li) apPick(+li.dataset.i); });
  document.addEventListener('click', e => { if (!ul.hidden && !e.composedPath().includes($('apsearch'))) apShowHits([]); });
  $('aphome').addEventListener('click', () => apGo(AP.home));
  $('apbody').addEventListener('click', e => { const b = e.target.closest('[data-apgo]'); if (b) apGo(b.dataset.apgo); });
  // Forecast popup: the button is re-created when the card redraws, so listen on the card instead of the button itself.
  // e.detail === 0 means the "click" came from the keyboard (Enter / Space): then focus moves into the popup.
  $('apbody').addEventListener('click', e => { if (e.target.closest('#aptafbtn')) TP.open ? tpClose() : tpOpen(e.detail === 0); });
  const tp = $('tafpop');
  tp.addEventListener('click', e => { if (e.target.closest('[data-tpclose]')) tpClose(true); });
  tp.addEventListener('keydown', e => { if (e.key === 'Tab') { e.preventDefault(); tpClose(true); } });   // the popup has one control: Tab leaves it, back to its button
  document.addEventListener('click', e => { if (!TP.open) return; const p = e.composedPath(); if (!p.includes(tp) && !p.includes($('aptafbtn'))) tpClose(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && TP.open) { const a = document.activeElement; tpClose(a === $('aptafbtn') || tp.contains(a)); } });
  addEventListener('resize', tpPlace); addEventListener('scroll', tpPlace, { passive:true, capture:true });
})();
