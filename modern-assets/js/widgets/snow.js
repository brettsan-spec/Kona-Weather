/* =============================================================================
   modern-assets/js/widgets/snow.js
   LOAD ORDER: 7b of 21   (after widgets/rain-sunshine.js)
   PURPOSE: snow from JMA's AMeDAS stations for the home station (owner's request 2026-12-05: the Davis rain gauge plugs with snow, so
            it reads nothing while it snows). snow.php (lib/jmasnow.php) answers the snow on the ground at the nearest snow-measuring
            station, new snow, today's normal, the nearby HEATED rain gauge's total, the last 24 hours and this winter's log.
            A visitor's place in Japan (2026-12-20): the same from the best JMA snow gauge near it (snow.php?lat&lon), without the rain gauge
            and the winter totals (only the station's hours are logged).
            At home only when CFG.snowJma is on; everywhere only while there is snow (nothing changes in summer):
              Now card    "Snow on the ground 42 cm" under the Feels like line (#snowp)
              Rain card   the Snow side (#snowsec) of the Rain | Snow switch (rainView, 2026-12-20: the section under the rain made the whole row of
                          cards ~200 px taller on a PC) and a "gauge may be blocked" chip (#gaugehint, on both sides)
              sky         SKY.snowcm = depth, for the snow-covered ground in hero-sky-canvas.js
              24 h chart  the Snow tab (history-24h.js D24.snow reads SNOW.h)
              records     "Snowfall this winter" / "Deepest this winter" (history-24h.js recs() reads SNOW.season)
            Outside Japan (2026-12-31, lib/snowworld.php): the USA, Sweden (one reading a day), Canada, Finland and Switzerland from stations near the place or the
            home station, everywhere else an ESTIMATE from weather models: shown as "~10 cm" with a line saying so, no figure at all in
            hilly country. Rows without a value (deepest today, normal) are hidden. SNOW.src = undefined (JMA) | acis | eccc | slf | smhi | fmi | om.
            ?snowdemo=1 in the address shows made-up snow (to see the look in summer; nothing is fetched).
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $, D, distU, R, U, f, set, tl, lc, atHome, isHome, placeKey, placeQs, cbU, locHM, store, FL
      config.js: CFG, LOC, LOC_HOME, LANG (i18n-early.js)
      render.js: last, render
      widgets/hero-sky.js: SKY
   DECLARES (15): SNOW, SNOWT, SNSRC, snowOn, snowHere, snowJma, snowDay, snowU, snowV, loadSnow, renderSnow, snowBars, SNBK, rainView, snowDemo
   DOM IDs TOUCHED: ftsnow, hero (class snowy: solid chips), snowp, snowd, snowline, snowsec, sndep, sndch, snn24, snmax, snnorm, snpct, sn24, sn24b, sn24t, sn24x, rhead, rtitle, rainsw, rainpane, jpr, jprlbl, jprrow, jprtip, snowsrc, gaugehint, gaugechip, gaugetxt
   ============================================================================= */
let SNOW = null, SNOWT = 0;   // snow.php's answer: depths in cm, precipitation in mm, times in ms; SNOWT = when loadSnow last finished (0 = not yet; hero-sky.js skyWaiting)
// Is there anything to show? (snow lying, snow in the last day, or snow logged this week)
const snowOn = () => !!(SNOW && SNOW.ok && SNOW.snow && (SNOW.snow.depth > 0 || SNOW.snow.n24 > 0 || (SNOW.season && SNOW.season.week > 0)));
// Snow in cm, or inches with the °F setting (rain follows the temperature switch the same way)
const snowU = () => U.t === 'F' ? 'in' : 'cm';
const snowV = cm => cm == null || !isFinite(cm) ? '--' : U.t === 'F' ? (cm / 2.54).toFixed(cm / 2.54 < 10 ? 1 : 0) : String(Math.round(cm));

const snowJma = () => isHome() ? CFG.snowJma : LOC.cc === 'JP';                         // JMA's hourly gauges
const snowHere = () => snowJma() || (isHome() ? LOC_HOME.cc : LOC.cc) !== 'JP';         // anything to ask? (a station in Japan without JMA gauges: no)
const snowDay = s => new Date(s + 'T12:00:00Z').toLocaleDateString(lc('en-GB'), { day:'numeric', month:'short', timeZone:'UTC' });
// Sources outside Japan: short name for the card, link and name for the credit, 1 = CC BY: say that it was processed
const SNSRC = { acis:['ACIS (NOAA)', 'https://www.rcc-acis.org/', 'ACIS, NOAA Regional Climate Centers'],
  eccc:['Environment Canada', 'https://eccc-msc.github.io/open-data/licence/readme_en/', 'Data Source: Environment and Climate Change Canada'],
  slf:['SLF', 'https://www.slf.ch/', 'WSL Institute for Snow and Avalanche Research SLF', 1], smhi:['SMHI', 'https://www.smhi.se/', 'SMHI', 1], fmi:['FMI', 'https://en.ilmatieteenlaitos.fi/open-data', 'Finnish Meteorological Institute', 1] };
async function loadSnow() {
  if (!snowHere()) { SNOW = null; SNOWT = Date.now(); return; }
  if (isHome() && /[?&]snowdemo=1/.test(location.search)) { SNOW = snowDemo(); SNOWT = Date.now(); render(last); return; }
  const key = placeKey();
  try {
    const j = await (await fetch('snow.php' + (isHome() ? '' : placeQs().replace('&', '?') + '&cc=' + (LOC.cc || '')), { cache:'no-store' })).json();
    if (key !== placeKey()) return;
    SNOW = j && j.ok ? j : null;
  } catch (e) { if (key === placeKey()) SNOW = null; }
  if (key === placeKey()) SNOWT = Date.now();
  render(last);   // redraws the cards (values that changed flash), the 24 h tabs and the records card
}
function snowDemo() {   // ?snowdemo=1: a snowy day, so the look can be checked any time of year
  const n = Date.now() - Date.now() % 36e5, h = [];
  for (let i = 24; i >= 0; i--) { const dep = Math.round(30 + 12 * (1 - i / 24) + 2 * Math.sin(i)); h.push([n - i * 36e5, dep, i % 5 ? Math.max(0, Math.round(1 + Math.sin(i / 2) * 2)) : 0]); }
  return { ok:true, demo:true, at:n, h,
    snow:{ st:{ en:'Takanosu', ja:'鷹巣', km:11.9 }, depth:42, depth24:30, n1:1, n6:6, n12:9, n24:14, max:43, normal:21, pct:200, rec:{ v:160, d:'2026-01-31', since:1979 }, at:n },
    prec:{ st:{ en:'Fujisato', ja:'藤里', km:3 }, today:12.5, h1:1, h24:16, at:n },
    season:{ total:86, week:31, from:'2026-12-01', max:43, maxd:'2026-12-05' } };
}

// Called by render() after the Rain card. c = render's unit helpers (c.r = inches, c.t = °F).
function renderSnow(d, c) {
  const hide = id => { const e = $(id); if (e) e.hidden = true; };
  const has = !!(SNOW && SNOW.ok), sn = has ? SNOW.snow : null, pr = has ? SNOW.prec : null;
  if (typeof SKY !== 'undefined') SKY.snowcm = sn && sn.depth > 0 ? sn.depth : 0;
  $('hero').classList.toggle('snowy', !!(sn && sn.depth > 0));   // solid chips with snow caps (overlays.css), to match the snowy scene
  const stN = s => s ? (LANG === 'ja' && s.ja ? s.ja : s.en) : '', dist = s => s ? `${D(s.km) < 1 ? '< 1' : Math.round(D(s.km))} ${distU()}` : '';
  const su = snowU(), rd = U.t === 'C' ? 1 : 2;
  // A visitor's place: say when the gauge is clearly higher or lower (from 50 m), because snow depth changes quickly with height
  const dz = sn && sn.st && Math.abs(sn.st.dz || 0) >= 50 ? tl(sn.st.dz > 0 ? '{v} higher than here' : '{v} lower than here', { v:cbU() === 'ft' ? `${Math.round(Math.abs(sn.st.dz) / .3048 / 50) * 50} ft` : `${Math.round(Math.abs(sn.st.dz) / 10) * 10} m` }) : '';
  const est = has && !!SNOW.est, src = has ? SNOW.src : '', sv = v => (est && v > 0 ? '~' : '') + snowV(v);
  const cr = SNSRC[src]; $('ftsnow').innerHTML = cr ? ` · <a href="${cr[1]}" target="_blank" rel="noopener">${cr[2]}</a>${cr[3] ? ' ' + tl('(snow depth, processed by this site)') : ''}` : '';   // credits, only while used
  // ---- Now card: "Snow on the ground 42 cm" (only while snow is lying)
  if (sn && sn.depth > 0) {
    $('snowp').hidden = false; set('snowd', `${sv(sn.depth)} ${su}`);
    $('snowline').dataset.tip = (est ? tl('Estimated from weather models (Open-Meteo). The real depth can be quite different.') : sn.day ? tl('Measured at {st}, {d} from here, on {t}.', { st:stN(sn.st), d:dist(sn.st), t:snowDay(sn.day) }).replace('..', '.')
      : tl(src ? 'Measured at {st}, {d} from here.' : 'Measured by JMA at {st}, {d} from here.', { st:stN(sn.st), d:dist(sn.st) })) + (dz ? '\n' + tl('The gauge is {h}.', { h:dz }) : '')
      + (sn.n24 != null ? '\n' + tl('New snow in the last 24 h: {v}', { v:`${sv(sn.n24)} ${su}` }) : '')
      + (sn.normal != null ? '\n' + tl('Normal for today: {v}', { v:`${snowV(sn.normal)} ${su}` }) : '');
  } else hide('snowp');
  // ---- Rain card: the Snow section (winter only)
  if (snowOn()) {
    $('snowsec').hidden = false;
    set('sndep', sv(sn.depth));
    const ch = sn.depth != null && sn.depth24 != null ? sn.depth - sn.depth24 : null;
    set('sndch', ch == null ? '' : ch === 0 ? tl('same as 24 h ago') : tl(ch > 0 ? '▲ {v} over 24 h' : '▼ {v} over 24 h', { v:`${sv(Math.abs(ch))} ${su}` }));
    set('snn24', sv(sn.n24)); set('snmax', snowV(sn.max));
    [['snn24', sn.n24], ['snmax', sn.max], ['snnorm', sn.normal]].forEach(([id, v]) => { const c = $(id).parentNode; c.hidden = c.previousElementSibling.hidden = !!src && v == null; });   // outside Japan: only the rows with a figure
    set('snnorm', sn.normal == null ? '--' : snowV(sn.normal)); set('snpct', sn.pct != null && sn.normal > 0 ? `(${Math.round(sn.pct)}%)` : '');
    document.querySelectorAll('.snunit').forEach(e => e.textContent = su);
    $('jprrow').hidden = $('jprlbl').hidden = !pr;
    if (pr) { set('jpr', f(R(pr.today == null ? null : pr.today / 25.4), rd)); $('jprtip').dataset.tip = !atHome() ? tl('Measured by JMA at {st}, {d} from here.', { st:stN(pr.st), d:dist(pr.st) }) : tl('JMA’s heated rain gauge at {st} ({d} away) melts snow, so it keeps counting when snow blocks ours.', { st:stN(pr.st), d:dist(pr.st) }); }
    const at = () => new Date(sn.at).toLocaleTimeString(lc('en-GB'), { hour:'2-digit', minute:'2-digit', timeZone:LOC.tz });
    $('snowsrc').textContent = est ? tl('Estimated from weather models (Open-Meteo). The real depth can be quite different.')
      : src ? tl('{s}: snow at {a} ({d}), {t}', { s:SNSRC[src][0], a:stN(sn.st), d:dist(sn.st) + (dz ? ', ' + dz : ''), t:sn.day ? snowDay(sn.day) : at() })
      : tl('JMA AMeDAS: snow at {a} ({d}), updated {t}', { a:stN(sn.st), d:dist(sn.st) + (dz ? ', ' + dz : ''), t:at() })
      + (sn.rec && sn.rec.v != null ? ' · ' + tl('record {v} ({y})', { v:`${snowV(sn.rec.v)} ${su}`, y:sn.rec.d.slice(0, 4) }) : '');
    snowBars();
  } else hide('snowsec');
  rainView();
  // ---- "The gauge may be blocked": JMA's heated gauge measured clearly more than ours today, while it's snowy or near freezing.
  //      At least 1 mm at JMA, ours under half of it and at least 1 mm short. Never claims it IS blocked (it may just be a local shower).
  const ours = c && c.r ? c.r('rain') : null, tF = c && c.t ? c.t('temp') : null, jm = pr && pr.today != null ? pr.today : null;
  const cold = (sn && (sn.depth > 0 || sn.n24 > 0)) || (tF != null && tF <= 35.6);
  if (atHome() && has && jm != null && ours != null && jm >= 1 && ours * 25.4 < jm / 2 && jm - ours * 25.4 >= 1 && cold) {
    $('jprrow').hidden = $('jprlbl').hidden = true;   // the note already shows JMA's figure: not twice, and the card stays lower
    $('gaugehint').hidden = false; set('gaugetxt', tl('JMA {v}', { v:`${f(R(jm / 25.4), rd)} ${U.t === 'C' ? 'mm' : 'in'}` }));
    $('gaugechip').dataset.tip = tl('Our rain gauge may be blocked by snow: JMA’s heated gauge at {st} ({d} away) measured {v} today, ours {o}.',
      { st:stN(pr.st), d:dist(pr.st), v:`${f(R(jm / 25.4), rd)} ${U.t === 'C' ? 'mm' : 'in'}`, o:`${f(R(ours), rd)} ${U.t === 'C' ? 'mm' : 'in'}` });
  } else hide('gaugehint');
}
/* One bar per hour for the last 24 hours (SNOW.h): new snow, or, when none fell, how deep it lay. Same bars as "Last 7 days" (.r7b), time labels
   under every 6th hour. Rebuilt only when the data, units or language change. */
let SNBK = '';
function snowBars() {
  const h = (SNOW.h || []).slice(-24), box = $('sn24'); if (h.length < 2) { box.hidden = true; SNBK = ''; return; }
  const fell = h.some(r => r[2] > 0), v = r => (fell ? r[2] : r[1]) || 0, k = JSON.stringify(h) + U.t + LANG + LOC.tz; box.hidden = false;
  if (k === SNBK) return; SNBK = k;
  const mx = Math.max(1, ...h.map(v)), lab = r => `${locHM(r[0])}: ${snowV(v(r))} ${snowU()}`, n = tl(fell ? 'New snow per hour' : 'On the ground');
  $('sn24t').textContent = n;
  $('sn24b').innerHTML = h.map(r => `<div title="${lab(r)}" style="--v:${(v(r) / mx).toFixed(3)}"><i${v(r) ? '' : ' class="z"'}></i></div>`).join('');
  $('sn24b').setAttribute('aria-label', n + ': ' + h.map(lab).join(', '));
  $('sn24x').innerHTML = [0, 1, 2, 3].map(i => h[i * 6]).filter(Boolean).map(r => `<span>${locHM(r[0])}</span>`).join('');
}
/* Rain | Snow (owner's choice 2026-12-20): the switch and "Rain & snow" only while there is snow to show. Opens on Snow while snow is lying, else on
   Rain; a pick is remembered (localStorage 'rainview'). The other side keeps its room (visibility), so nothing jumps. */
function rainView() {
  const on = snowOn(), s = store.get('rainview'), v = !on ? 'rain' : s === 'rain' || s === 'snow' ? s : SNOW.snow.depth > 0 ? 'snow' : 'rain';
  $('rainsw').hidden = !on; $('rhead').classList.toggle('rsone', !on); $('rtitle').textContent = tl(on ? 'Rain & snow' : 'Rain');
  $('rainpane').classList.toggle('rsoff', v !== 'rain'); $('snowsec').classList.toggle('rsoff', v !== 'snow');
  document.querySelectorAll('[data-rs]').forEach(b => b.setAttribute('aria-pressed', b.dataset.rs === v));
}
document.querySelectorAll('[data-rs]').forEach(b => b.addEventListener('click', () => { store.set('rainview', b.dataset.rs); rainView(); }));
