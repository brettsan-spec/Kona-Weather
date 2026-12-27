/* =============================================================================
   modern-assets/js/render.js
   LOAD ORDER: 9 of 21   (after widgets/uv-solar.js)
   PURPOSE: render(d): the thin orchestrator. Builds the unit helpers for one realtimegauges.txt reading, calls each widget's
            render function in a fixed order, then the other widgets' redraw functions.
   STAGE B: render() was split. Each widget block (hero, wind, pressure, rain, UV, sky) now lives in its widget file and
   is called from here; the blocks were moved verbatim. Added here: the context object c, the six calls, and "let
   cardinal" removed (it moved to wind.js with the code that uses it). icon() moved verbatim to shared/weather-icon.js.
   DECLARES (3): last, hist, render
   NEEDS AT LOAD TIME (must already be loaded):
      config.js: MOCK
   USES AT RUN TIME (from other files):
      core.js: U, num, set, str, toF, toIn, toMph
      widgets/hero-now.js: renderHero
      widgets/forecast.js: renderForecastText
      widgets/wind.js: renderWind
      widgets/barometer.js: drawPress, renderBarometer
      widgets/rain-sunshine.js: renderRainSunshine
      widgets/snow.js: renderSnow
      widgets/uv-solar.js: renderUvSolar
      widgets/hero-sky.js: renderHeroSky
      widgets/wind-rose.js: drawRose, roseToday
      widgets/forecast.js: renderAeris
      widgets/history-24h.js: drawHist
      widgets/history-period.js: drawPeriod
      widgets/tides.js: renderTides
      widgets/eclipses.js: renderEclipse
      widgets/quake-chip.js: renderQuakeChip
      widgets/airport.js: renderAirport
   DOM IDs TOUCHED: upd, ver
   ============================================================================= */
/* ================= RENDER ================= */
let last = MOCK, hist = [];
function render(d) {
  last = d;
  const tu = str(d,'tUnit') || 'F', wu = str(d,'wUnit') || 'mph', pu = str(d,'pUnit') || 'in', ru = str(d,'rUnit') || 'in';
  const t = k => { const v = num(d,k); return v == null ? null : toF(v,tu); };
  const w = k => { const v = num(d,k); return v == null ? null : toMph(v,wu); };
  const p = k => { const v = num(d,k); return v == null ? null : toIn(v,pu); };
  const r = k => { const v = num(d,k); return v == null ? null : toIn(v,ru); };
  const deg = U.t === 'C' ? '°C' : '°F';

  const c = { t, w, p, r, deg };      // helpers shared with the per-widget render functions

  renderHero(d, c);
  renderForecastText(d);
  renderOutlook(d);
  const b = renderWind(d, c);
  renderBarometer(d, c);
  renderRainSunshine(d, c);
  renderSnow(d, c);                   // snow from JMA (widgets/snow.js): Now card line, Rain card section, gauge hint, ground in the sky
  renderUvSolar(d, c);
  renderHeroSky(d, c, b);
  roseToday(d);
  renderTides();                      // Astronomy card tides (visitor places near the sea): now-dot, next turn, units
  renderEclipse();                    // Astronomy card eclipses: next-eclipse chip, the one going on (widgets/eclipses.js)
  renderQuakeChip();                  // header chip: keeps "x min ago" fresh and follows the mi / km (wind unit) switch
  renderAirport();                    // airport card: keeps report ages fresh and follows the unit switches

  // Footer / status
  set('upd', str(d,'time')); set('ver', str(d,'build') ? `${str(d,'version')} (b${str(d,'build')})` : str(d,'version'));   // e.g. 5.2.1 (b5027)
  $('ver').parentNode.hidden = !str(d,'version');   // " • CumulusMX 5.3.3": not when the station sends directly (no version in that reading)
  renderAeris(); drawHist(); drawPeriod(); drawRose(); drawPress(); lucide.createIcons();
}

