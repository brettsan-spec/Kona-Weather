/* =============================================================================
   modern-assets/js/widgets/pws.js
   LOAD ORDER: 20c of 21   (after widgets/place-picker.js, before app.js)
   PURPOSE: Nearby personal weather station for a visitor's place (Windy "Open" stations via pws.php, owner's request 2026-12-02, Windy's
            permission 2026-12-02). The Now card first shows the model estimate; when a station within 5 km / 150 m height with a
            reading from the last 30 minutes is found, its temperature, feels like, dew point, humidity, high/low and last-hour trend
            replace the estimate and a credit line names the station (link to its Windy page, operator, "Add your own station").
            Only the Now card uses it; every other card stays on model data. A home station never uses it; the home page of a site without a
            station does (2026-12-16), where pws.php may also answer with a station from Xweather (src 'xw').
   DECLARES (6): PWS, pwsOld, pwsLoad, pwsApply, pwsShow, pwsReset
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $, D, distU, esc, set, tl, atHome, placeKey
      config.js: K, LOC
      app.js: poll (poll.model = the last model reading, re-rendered with the station's values when they arrive), liveState (Live chip outline)
      render.js: render
   DOM IDs TOUCHED: pwsnote, live, plnotetxt
   ============================================================================= */
const PWS = { key:'', data:null, at:0, busy:false };
const pwsOld = p => Date.now() - p.at > (p.src === 'xw' ? 54e5 : 24e5);   // too old to show: 40 min, or 90 min for a station from Xweather (airports report once an hour)
function pwsReset() { Object.assign(PWS, { key:'', data:null, at:0, busy:false }); pwsShow(); }
// Ask pws.php at most every 5 minutes per place (it keeps a 10-minute shared copy); redraw the Now card when an answer arrives
async function pwsLoad() {
  if (atHome() || !LOC.tz) return;
  const key = placeKey();
  if (PWS.busy || (PWS.key === key && Date.now() - PWS.at < 3e5)) return;
  PWS.busy = true;
  try {
    const j = await (await fetch(`pws.php?lat=${LOC.lat.toFixed(2)}&lon=${LOC.lon.toFixed(2)}&tz=${encodeURIComponent(LOC.tz)}`)).json();
    if (key !== placeKey()) return;                                   // the place changed meanwhile
    PWS.key = key; PWS.at = Date.now(); PWS.data = j && j.ok ? j : null;
    if (poll.model) render(pwsApply(poll.model));
  } catch (e) { if (key === placeKey()) { PWS.key = key; PWS.at = Date.now(); PWS.data = null; } }
  finally { PWS.busy = false; pwsShow(); }
}
// A copy of the model reading with the station's values in it (station units, °F). Feels like keeps the model's wind/sun effect on top of the
// station's temperature. High/low only when the station's readings start near midnight (pws.php "hilo"). Readings older than 40 min are ignored.
function pwsApply(d) {
  const p = PWS.data;
  if (!p || atHome() || PWS.key !== placeKey() || pwsOld(p) || p.tempF == null) return d;
  const o = Object.assign({}, d), mt = parseFloat(d[K.temp]), mf = parseFloat(d[K.feels]);
  o[K.temp] = p.tempF;
  if (isFinite(mt) && isFinite(mf)) o[K.feels] = Math.round((p.tempF + (mf - mt)) * 10) / 10;
  if (p.dewF != null) o[K.dew] = p.dewF;
  if (p.hum != null) o[K.hum] = p.hum;
  if (p.hilo) { o[K.tempHi] = Math.max(p.hiF, p.tempF); o[K.tempLo] = Math.min(p.loF, p.tempF); }
  if (p.trend != null) o.pwsTrend = p.trend;                          // hero-now.js prefers this over the model's hourly rows
  o.pws = true;
  return o;
}
// Credit line under the Now numbers, the Live/Estimated chip and the amber place note
function pwsShow() {
  const el = $('pwsnote'), p = !atHome() && PWS.key === placeKey() && PWS.data && !pwsOld(PWS.data) ? PWS.data : null;
  el.hidden = !p;
  if (p) {
    const s = p.station, a = (u, t) => `<a href="${esc(u)}" target="_blank" rel="noopener">${t}</a>`, km = D(s.km);
    const xw = p.src === 'xw', name = xw ? esc(s.name) : a(s.url, esc(s.name)), op = s.op ? (s.opUrl ? a(s.opUrl, esc(s.op)) : esc(s.op)) : '';
    el.innerHTML = `<i data-lucide="radio-tower" class="w-3.5 h-3.5 inline-block align-middle"></i> ` + tl('Measured by {s}, {d} away', { s:name, d:`${km < 10 ? km.toFixed(1) : Math.round(km)} ${distU()}` })
      + (op ? ' · ' + tl('operated by {o}', { o:op }) : '') + ' · ' + (xw ? a('https://www.xweather.com/', 'Xweather') : a('https://www.windy.com/', 'Windy.com') + ' · ' + a('https://stations.windy.com/', esc(tl('Add your own station'))));
    if (window.lucide) lucide.createIcons();
  }
  if (atHome()) return;
  const ok = $('live').firstElementChild.classList.contains('livepulse'), gone = !p && PWS.key === placeKey() && !!PWS.data;   // gone: the station found for this place has sent nothing for 40 min
  if (ok) set('livetxt', tl(p ? 'Live' : 'Estimated'));
  $('live').title = tl(p && p.src === 'xw' ? 'Temperature and humidity are measured by a nearby weather station (Xweather); the other cards are estimated from computer weather models.' : p ? 'Temperature and humidity are measured by a nearby personal weather station (Windy.com); the other cards are estimated from computer weather models.'
    : gone ? 'The nearby weather station has stopped reporting, so these values are estimated from computer weather models (Open-Meteo).' : 'Estimated from computer weather models (Open-Meteo) for this area, not measured by a weather station.');
  if (ok) liveState(p ? 'on' : gone ? 'off' : '');   // green / red / plain outline (app.js)
  $('plnotetxt').innerHTML = tl(p ? 'Temperature, humidity and today’s high and low for {p} come from a nearby personal weather station; the other values are estimated from computer weather models (Open-Meteo).'
    : 'Weather for {p} is estimated from computer weather models (Open-Meteo) for the surrounding area, not measured by a weather station.', { p:`<b>${esc(LOC.name)}</b>` });
}
