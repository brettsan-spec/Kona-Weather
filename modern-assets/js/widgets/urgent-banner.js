/* =============================================================================
   modern-assets/js/widgets/urgent-banner.js
   LOAD ORDER: 20a of 21   (after widgets/hero-warnings.js, before widgets/place-picker.js)
   PURPOSE: The red "take action now" banner above the cards (owner's choice 2026-12-18, mockup approved): only while a life-threatening
            warning is in force at the place shown. Which ones: lib/xwreduce.php warn_urgent() (US: tornado, extreme wind, tsunami, hurricane,
            storm surge, evacuation orders, and flash floods / thunderstorms with the NWS's own damage tag; elsewhere "Extreme" or emergency alerts; MeteoAlarm: red warnings) and, for a
            station in Japan, JMA levels 4 and 5 (JMA_URG). It can be folded to one line but never closed; a new or stronger warning
            unfolds it. When the source stops answering it turns brown and says so instead of disappearing.
            Preview: ?warn=tornado | emergency | flood | hurricane | evacuation | jma4 | jma5 | stale (marked "Preview, not a real warning").
   DECLARES (9): UB_DO, UB, UB_DEMO, ubList, ubKey, ubTime, ubLeft, ubRender, ubFold
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
   USES AT RUN TIME (from other files):
      config.js: LOC; LANG (i18n-early.js)
      core.js: $, esc, tl, tlc, lc, ago, placeKey, locToday
      hero-warnings.js: WARN, wLive, wOld, wNow, wName, wPage, nwsItem, wInfo, JMA_URG, N_* notes
   DOM IDs TOUCHED: urgent, ubsay, ubfold, ubmore, ubleft, ubchk
   ============================================================================= */
// Advice per danger: [what to do now, a little more]. Our own short wording, in every language pack; the agency's own text is added in English.
const UB_DO = {
  evac: ['Leave now if your street is in the evacuation area.', 'The order may cover only part of the area: the official text says which. Take people, pets and medicines with you, use the official routes, and do not go back until the authorities allow it.'],   // sent for a whole county, often meant for some streets only
  tornado: ['Take shelter now.', 'Go to an interior room on the lowest floor of a sturdy building, away from windows. If you are outdoors, in a vehicle or in a mobile home, go to the nearest solid building.'],
  wind: ['Take shelter now, away from windows.', 'Stay inside a sturdy building until the wind drops. Keep away from trees, power lines and anything that could blow loose.'],
  tsunami: ['Move to high ground or inland now.', 'Leave the coast and river mouths at once, on foot if you can. More waves can follow for hours: stay away until the authorities say it is safe.'],
  cyclone: ['Follow evacuation orders and be ready to shelter.', 'Finish your preparations before the wind rises. If you are told to leave, leave. Otherwise stay in a sturdy building, away from windows.'],
  surge: ['Leave low-lying coastal areas now.', 'The sea can flood land quickly and cut off roads. Follow evacuation orders and stay well away from the shore.'],
  coast: ['Stay away from the shore.', 'Waves can sweep over beaches, breakwaters and coastal roads. Do not go to watch the sea, and leave low-lying places if you are told to.'],   // MeteoAlarm's "coastal event": mostly high waves
  flood: ['Move to higher ground now.', 'Keep away from rivers, underpasses and basements. Never walk or drive through flood water. If leaving is dangerous, go to an upper floor.'],
  slide: ['Move away from steep slopes now.', 'Leave the foot of slopes and valley streams. If leaving is dangerous, go to an upper floor, on the side away from the slope.'],
  storm: ['Go indoors now, away from windows.', 'Destructive wind and large hail are possible. Stay inside a sturdy building until the storm has passed.'],
  snow: ['Stay indoors. Do not travel.', 'Snow and wind can leave you stranded within minutes. If you are caught in a vehicle, stay with it and keep the exhaust pipe clear of snow.'],
  heat: ['Stay cool and drink water.', 'Avoid being outside in the hottest hours. Never leave anyone in a parked car, and check on older people and neighbours.'],
  cold: ['Stay indoors and keep warm.', 'Bare skin can freeze within minutes. If you must go out, cover up fully and tell someone where you are going.'],
  fire: ['Be ready to leave at once.', 'Follow evacuation orders straight away. Do not use anything that could start a fire.'],
  other: ['Follow the official instructions now.', 'Check the official page and local media for what to do.'] };
const UB = { k:'', fold:{}, said:new Set(), open:false };   // k = what is drawn; fold = warnings folded by the visitor {place|id: level}; said = already read out; open = "What to do"
const UB_DEMO = (() => {
  const q = new URLSearchParams(location.search).get('warn'); if (!q) return null;
  const at = Date.now(), n = (name, urg, lv, min) => nwsItem({ id:'demo', name, lv, kind:'W', begins:new Date(at - 3e5).toISOString(), ends:min ? new Date(at + min * 6e4).toISOString() : null, urg, body:'', todo:'' });
  const j = c => Object.assign(wInfo(c), { id:c, urg:JMA_URG[c], top:wInfo(c).lv === 5 });
  const m = { tornado:() => [n('Tornado Warning', 'tornado', 4, 18)], emergency:() => [n('Tornado Emergency', 'tornado', 5, 25)], flood:() => [n('Flash Flood Warning', 'flood', 4, 170)], hurricane:() => [n('Hurricane Warning', 'cyclone', 4, 0), n('Storm Surge Warning', 'surge', 4, 0)],
    evacuation:() => [n('Evacuation Immediate', 'evac', 4, 0)],
    jma4:() => [j('49')], jma5:() => [j('33'), j('49')], stale:() => [n('Tornado Warning', 'tornado', 4, 18)] }[q];
  return m ? { make:m, at, jma:q.startsWith('jma'), stale:q === 'stale' } : null;
})();
// The urgent warnings in force, the one to act on first at the front
function ubList() {
  const L = UB_DEMO ? (UB_DEMO.list = UB_DEMO.list || UB_DEMO.make()) : WARN.status === 'ok' ? wLive().filter(w => w.urg) : [];
  const now = UB_DEMO ? Date.now() : wNow(), r = ['tornado', 'tsunami', 'evac', 'wind', 'slide', 'flood', 'surge', 'coast', 'storm'], rk = w => (r.indexOf(w.urg) + 1) || 9;
  return [...L].sort((a, b) => b.lv - a.lv || (a.from > now) - (b.from > now) || rk(a) - rk(b));
}
const ubKey = w => placeKey() + '|' + w.id;
const ubTime = ms => new Date(ms).toLocaleString(lc('en-GB'), { timeZone:LOC.tz, hour:'2-digit', minute:'2-digit', ...(new Date(ms).toLocaleDateString('en-CA', { timeZone:LOC.tz }) !== locToday() ? { weekday:'short' } : {}) });
// "Fujisato · until 17:45 (18 min left)"; w.part = the part of a split Japanese city the warning is for
function ubLeft(w, old) {
  const p = w.part || tl(LOC.name), now = UB_DEMO ? Date.now() : wNow(), m = Math.ceil((w.till - now) / 6e4);
  if (w.from > now) return w.till ? tl('{p} · from {a} until {b}', { p, a:ubTime(w.from), b:ubTime(w.till) }) : tl('{p} · from {a}', { p, a:ubTime(w.from) });
  if (!w.till) return tl('{p} · until further notice', { p });
  return m <= 90 && !old ? tl('{p} · until {t} ({n} min left)', { p, t:ubTime(w.till), n:m }) : tl('{p} · until {t}', { p, t:ubTime(w.till) });
}
// Called by renderWarn() (a new answer, every 20 s, a new place). Rebuilt only when the content changes, so focus and "What to do" stay put.
function ubRender() {
  const box = $('urgent'); if (!box) return; const L = ubList(), w = L[0];
  if (WARN.status === 'ok' && !UB_DEMO) { const on = new Set(L.map(ubKey)), me = placeKey() + '|'; for (const k in UB.fold) if (k.startsWith(me) && !on.has(k)) delete UB.fold[k]; }   // over: the next one opens again
  if (!w) { if (UB.k) { box.hidden = true; box.textContent = ''; $('ubsay').textContent = ''; UB.k = ''; UB.open = false; } return; }
  const at = UB_DEMO ? Date.now() - (UB_DEMO.stale ? 4e5 : 0) : WARN.at, old = UB_DEMO ? UB_DEMO.stale : wOld(), src = UB_DEMO ? (UB_DEMO.jma ? 'jma' : 'nws') : WARN.src;
  const fold = L.every(x => UB.fold[ubKey(x)] >= x.lv), name = wName(w), left = ubLeft(w, old), mins = Math.round((Date.now() - at) / 6e4);
  const soon = src === 'ma' && w.from > wNow();   // European red warnings often come a day ahead: "move to higher ground now" would be wrong until they start
  const lv5 = src === 'jma' && w.top && ['flood', 'slide', 'surge'].includes(w.urg), doit = old ? 'Treat it as still in force. Check local media.' : lv5 ? 'Your life is in danger. Protect yourself now.' : src === 'jma' && w.lv === 4 ? 'Everyone in dangerous places: evacuate now.' : soon ? 'Prepare now, before it starts.' : UB_DO[w.urg][0];
  const tags = [UB_DEMO && tl('Preview, not a real warning'), old && `<span id="ubold"></span>`, w.top && !old && (src === 'jma' ? tl('Highest level') : tlc('sev', 'Emergency'))].filter(Boolean);
  const off = w.todo ? (w.tx && (LANG === w.tx || w.tx !== 'en') ? `<p class="ubh">${esc(tl('Official text'))}</p>` : LANG === 'en' ? '' : `<p class="ubh">${esc(tl('Official text, in English'))}</p>`) + `<p lang="${esc(w.tx || 'en')}"${w.tx ? ' class="wsofc"' : ''}>${esc(w.todo)}</p>` : '';
  const page = UB_DEMO ? '' : wPage(), by = src === 'jma' ? tl('Issued by the Japan Meteorological Agency') : src === 'nws' ? tl('Issued by the US National Weather Service') : src === 'ma' ? tl('Issued by {s} (via MeteoAlarm)', { s:w.by || 'EUMETNET' }) + (w.sent ? tl(' · issued {t}', { t:ubTime(w.sent) }) : '') : tl('Issued by the national weather service (via Xweather)');
  const key = [placeKey(), fold, old, L.map(x => x.id + x.lv + x.till + x.en).join(), w.todo, src, soon].join('|');
  if (key !== UB.k) {
    const had = box.contains(document.activeElement) ? document.activeElement.id : '';
    box.className = 'ub' + (old ? ' ubst' : '') + (fold ? ' ubslim' : ''); box.hidden = false;
    const ic = `<i data-lucide="${old ? 'triangle-alert' : w.ic}" class="ubic" aria-hidden="true"></i>`;
    box.innerHTML = fold
      ? `<button type="button" class="ubline" id="ubfold" aria-expanded="false">${ic}<span><b>${esc(name)}</b> <span id="ubleft"></span></span><i data-lucide="chevron-down" class="ubchev" aria-hidden="true"></i></button>`
      : `${ic}<div class="ubin"><div class="ubtop"><div>${tags.length ? `<div class="ubtags">${tags.map(t => `<span class="ubtag">${t}</span>`).join('')}</div>` : ''}<h2 class="ubt">${esc(old ? tl('{w} (last known)', { w:name }) : name)}</h2></div>`
        + `<button type="button" class="ubfold" id="ubfold" aria-expanded="true" aria-label="${esc(tl('Fold the warning to one line'))}"><i data-lucide="chevron-up" class="ubchev" aria-hidden="true"></i></button></div>`
        + `<p class="ubw" id="ubleft"></p><p class="uba">${esc(tl(doit))}</p>`
        + (L.length > 1 ? `<p class="ubw">${esc(tl('Also in force: {list}', { list:L.slice(1, 5).map(wName).join(', ') }))}</p>` : '')
        + `<details class="ubd" id="ubmore"${UB.open ? ' open' : ''}><summary>${esc(tl('What to do'))}</summary>${LANG === 'en' && w.todo && src === 'nws' && w.urg !== 'evac' ? '' : `<p>${esc((soon || doit === UB_DO[w.urg][0] ? '' : tl(UB_DO[w.urg][0]) + ' ') + tl(UB_DO[w.urg][1]))}</p>`}${off}</details>`
        + `<p class="ubf"><span>${esc(by)}</span><span id="ubchk"></span>${page ? `<a href="${page}" target="_blank" rel="noopener">${esc(tl('Official page'))}</a>` : ''}</p></div>`;
    UB.k = key; lucide.createIcons(); if (had && $(had)) $(had).focus();
    const d = $('ubmore'); if (d) d.addEventListener('toggle', () => { UB.open = d.open; });
  }
  const put = (id, t) => { const e = $(id); if (e && e.textContent !== t) e.textContent = t; };   // a countdown, not a reading: no flash
  put('ubleft', left); put('ubold', tl('Not confirmed for {n} min', { n:mins })); put('ubchk', tl('Checked {t}', { t:ago(at) }));
  const fresh = L.filter(x => !UB.said.has(ubKey(x) + x.lv)); fresh.forEach(x => UB.said.add(ubKey(x) + x.lv));   // read out once per warning
  if (fresh.length) $('ubsay').textContent = [UB_DEMO ? tl('Preview, not a real warning') + '.' : '', wName(fresh[0]) + '.', ubLeft(fresh[0], old) + '.', tl(fresh[0] === w ? doit : UB_DO[fresh[0].urg][0])].filter(Boolean).join(' ');
}
function ubFold(on) {
  ubList().forEach(w => { if (on) UB.fold[ubKey(w)] = w.lv; else delete UB.fold[ubKey(w)]; });
  ubRender(); $('ubfold').focus({ preventScroll:true });
}
$('urgent').addEventListener('click', e => { const b = e.target.closest('#ubfold'); if (b) ubFold(b.getAttribute('aria-expanded') === 'true'); });
