/* =============================================================================
   modern-assets/js/widgets/fire-chip.js
   LOAD ORDER: 11e (after widgets/chip-maps.js; added 2026-12-18)
   PURPOSE: Wildfire chip in the Now card's Outlook strip (owner's request 2026-12-18) for places in the USA and its territories: the nearest
            reported wildfire (100 acres or more within 50 km, 10 acres or more, or too new to have a size, within 15 km; rules in lib/fires.php).
            A click opens the list in #chippop. A normal chip on purpose: distance alone can't say who is in danger, so the red banner stays for
            official warnings and evacuation orders. Data: fires.php (one request for the whole country every 15 min).
            Preview: ?firedemo=1 (made-up fires, marked as a preview; nothing is fetched).
   DECLARES (8): FIRE, FIRE_DEMO, fireOn, loadFires, fireChip, fireDist, fireSize, fireHtml
   NEEDS AT LOAD TIME: nothing
   USES AT RUN TIME: core.js (D, distU, ago, esc, tl, lc, U, isHome, placeKey, placeQs), outlook.js (ltSlots, renderOutlook), render.js (last), wind-rose.js (DIRN),
                     hero-warnings.js (nwsHere), site-early.js (cardOn), config.js (CFG, LOC)
   CALLED FROM: outlook.js (fireChip), chip-maps.js (fireHtml), app.js (loadFires: start-up, every 10 min, a new place)
   DOM IDs TOUCHED: frchip, frac, frpc (made by fireChip, filled by renderOutlook with set())
   ============================================================================= */
const FIRE = { d:null, k:'' };                                // last answer and the place it is for
const FIRE_DEMO = new URLSearchParams(location.search).has('firedemo') ? (s => ({ ok:true, at:s - 240, fires:[
  { n:'Example Ridge', km:18.3, b:312, ac:2400, pc:35, t:s - 3 * 86400, rep:s - 5 * 3600 }, { n:'Sample Creek', km:11.2, b:88, ac:null, pc:null, t:s - 2 * 3600, rep:0 }] }))(Math.floor(Date.now() / 1000)) : null;
const fireOn = () => cardOn('fires') && (!!FIRE_DEMO || nwsHere());
async function loadFires() {
  const key = placeKey(); if (FIRE.k !== key) { FIRE.d = null; FIRE.k = key; }        // a new place: never show the old one's fires
  if (!fireOn()) return; if (FIRE_DEMO) { FIRE.d = FIRE_DEMO; renderOutlook(last); return; }
  let j = null; try { const r = await fetch((CFG.fires || 'fires.php') + (isHome() ? '' : '?' + placeQs().slice(1)), { cache:'no-store', signal:AbortSignal.timeout ? AbortSignal.timeout(15000) : undefined }); j = await r.json(); } catch (e) { /* keep the last list: its own time is shown */ }
  if (key !== placeKey()) return; if (j) FIRE.d = j.ok ? j : null;
  renderOutlook(last);
}
/* The chip: the nearest fire with a known size (else the nearest), and how many more there are. null = no chip.
   A list older than 6 h is dropped: an old "no fires" shows nothing anyway, and an old fire would mislead. */
function fireChip() {
  const L = fireOn() && FIRE.k === placeKey() && FIRE.d && Date.now() / 1000 - FIRE.d.at < 6 * 3600 ? FIRE.d.fires : []; if (!L.length) return null;
  const x = L.find(q => q.ac != null) || L[0], d = fireDist(x.km), vals = {};
  let h = esc(tl(x.ac == null ? 'New wildfire {d} away · size not known yet' : 'Wildfire {d} away', { d }));
  if (x.ac != null) { h += ' · ' + ltSlots('{n} acres', { n:'frac' }); vals.frac = x.ac.toLocaleString(lc('en-GB')); if (x.pc != null) { h += ' · ' + ltSlots('{p}% contained', { p:'frpc' }); vals.frpc = x.pc; } }
  if (L.length > 1) h += ` · +${L.length - 1}`;   // a plain number: "1 more" needs other word endings in half the languages
  return { html:h, vals };
}
const fireDist = km => D(km) < 1 ? tl('under {d}', { d:'1 ' + distU() }) : Math.round(D(km)) + ' ' + distU();
function fireSize(x) {
  if (x.ac == null) return tl('Size not known yet');
  const n = x.ac.toLocaleString(lc('en-GB')); return U.w === 'mph' ? tl('{n} acres', { n }) : tl('{n} acres ({h} ha)', { n, h:Math.round(x.ac * .404686).toLocaleString(lc('en-GB')) });   // hectares beside the official figure for metric readers
}
function fireHtml() {
  const d = FIRE.d, L = d ? d.fires : [];
  return `<div class="aphd tphd"><b id="cph">${esc(tl('Wildfires near {p}', { p:tl(LOC.name) }))}</b><button type="button" class="btn !py-0.5" data-cpclose aria-label="${esc(tl('Close the wildfire list'))}">✕</button></div>`
    + (FIRE_DEMO ? `<p><b>${esc(tl('Preview, not real fires'))}</b></p>` : '')
    + `<ul class="frl">${L.map(x => `<li><i data-lucide="flame" class="fric" aria-hidden="true"></i><span><b>${esc(x.n || tl('Wildfire'))}</b> · ${esc(fireDist(x.km))} ${DIRN[Math.round(x.b / 22.5) % 16]}<br>${esc(fireSize(x))} · ${esc(x.pc != null ? tl('{p}% contained', { p:x.pc }) : tl('Containment not reported'))}`
      + `<span class="m qsub">${esc(tl('Found {t}', { t:ago(x.t * 1000) }))}${x.rep ? ' · ' + esc(tl('Last official report {t}', { t:ago(x.rep * 1000) })) : ''}</span></span></li>`).join('')}</ul>`
    + `<p><b>${esc(tl('If officials tell you to leave, go at once.'))}</b> ${esc(tl('This list can be hours behind, and distances are to where each fire started: its edge can be closer.'))}</p>`
    + `<p class="m">${esc(tl('“Contained” is the share of the fire’s edge that crews have closed off. Small fires, planned burns and fully contained fires are not listed.'))}</p>`
    + `<p><a href="https://fire.airnow.gov/#9/${LOC.lat.toFixed(2)}/${LOC.lon.toFixed(2)}" target="_blank" rel="noopener" class="cplink">${esc(tl('Fire and smoke map (AirNow)'))}<i data-lucide="external-link" class="w-3 h-3"></i></a></p>`
    + (d ? `<p class="lmcredit m">${esc(tl('Source: US National Interagency Fire Center. Checked {t}.', { t:ago(d.at * 1000) }).replace(/\.\.$/, '.'))}</p>` : '');
}
