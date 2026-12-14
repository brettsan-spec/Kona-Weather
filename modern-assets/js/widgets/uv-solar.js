/* =============================================================================
   modern-assets/js/widgets/uv-solar.js
   LOAD ORDER: 8 of 21   (after widgets/rain-sunshine.js)
   PURPOSE: "UV & solar" card: renderUvSolar() paints it from one reading.
   STAGE B (new file): body of renderUvSolar() is the "// UV & solar" block of the old render(), verbatim. Added: the
   function header.
   DECLARES (4): UVL, renderUvSolar, SDK, drawSolDay
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $, f, locHM, num, set, tl, tlc, tzOff; widgets/history-24h.js: S; LANG (i18n-early.js)
   DOM IDs TOUCHED: solar, solbar, solcur, solday, soldaybox, solmax, uv, uvbar, uvlbl, uvmax
   ============================================================================= */
// "UV & solar" card. Called by render(). Uses only the reading d.
const UVL = [[3,'Low','#34d399','#047857'],[6,'Moderate','#facc15','#a16207'],[8,'High','#fb923c','#c2410c'],[11,'Very high','#ef4444','#dc2626'],[99,'Extreme','#c026d3','#a21caf']];   // [below, category, dark colour, light colour]
function renderUvSolar(d, c) {
  // UV & solar
  const uv = num(d,'uv') ?? 0;
  set('uv', uv.toFixed(1)); set('uvmax', f(num(d,'uvMax'),1));
  // Colour per UV category; index 3 = the light theme's deeper shade (≥ 3:1 on its light track, WCAG graphics)
  const lv = UVL.find(x => uv < x[0]);
  set('uvlbl', tlc('uv', lv[1]));   // UV category ('uv|Low' in a language pack: not the hero's "Low")
  $('uvlbl').dataset.lv = UVL.indexOf(lv);   // badge colour per category, 0 Low … 4 Extreme (overlays.css .uvbadge, 2026-12-14 redesign)
  // The bar (2026-12-12: this line had been swallowed by the comment above since 2026-11-24, so the bar never filled)
  $('uvbar').style.cssText = `width:${Math.max(2,Math.min(100,uv/12*100))}%;background:${lv[document.documentElement.classList.contains('light') ? 3 : 2]}`;
  const sr = num(d,'solar') ?? 0, sm = num(d,'solarMax') ?? 0;
  set('solar', Math.round(sr)); set('solmax', Math.round(sm)); set('solcur', Math.round(num(d,'solarTheory') ?? 0));
  $('solbar').style.width = Math.max(1,Math.min(100, sr/Math.max(sm,1000)*100))+'%';
  drawSolDay(sr);
}
/* Today's sunlight, midnight to midnight (owner's choice 2026-12-12, fills the card's spare height): the 24-hour history's SolarRad
   (S.day24: 5-minute rows at home, hourly for places) since the place's midnight plus the live reading, as a gold area at the box's real pixel
   width × 52 px; ticks + labels at 06/12/18, a dot at now. Scale = today's highest reading (at least 200 W/m²) + 10 %. Hidden without history. */
let SDK = '';
function drawSolDay(now) {
  const box = $('soldaybox'), el = $('solday'), n = Date.now(), off = tzOff(n), m0 = Math.floor((n + off) / 864e5) * 864e5 - off;
  const rows = S && S.day24 ? S.day24.filter(r => r.t >= m0 && r.SolarRad != null).map(r => [r.t, +r.SolarRad]) : [];
  if (rows.length < 2) { box.hidden = true; SDK = ''; return; }
  if (Number.isFinite(now)) rows.push([n, now]);
  const W = Math.round(el.clientWidth) || 240, k = rows.length + ',' + rows[rows.length - 1].join(',') + ',' + W + ',' + LANG; box.hidden = false;
  if (k === SDK) return; SDK = k;
  const H = 52, gb = 36, top = Math.max(200, ...rows.map(r => r[1])) * 1.1, X = t => 1 + (t - m0) / 864e5 * (W - 2), Y = v => gb - v / top * (gb - 3);
  const p = rows.map((r, i) => (i ? 'L' : 'M') + X(r[0]).toFixed(1) + ' ' + Y(r[1]).toFixed(1)).join(''), z = rows[rows.length - 1];
  let s = `<defs><linearGradient id="sdg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fbbf24" stop-opacity=".35"/><stop offset="1" stop-color="#fbbf24" stop-opacity="0"/></linearGradient></defs>`;
  s += `<line x1="0" x2="${W}" y1="${gb}" y2="${gb}" stroke="currentColor" stroke-opacity=".15"/>`;
  for (const hh of [6, 12, 18]) { const x = X(m0 + hh * 36e5).toFixed(1); s += `<line x1="${x}" x2="${x}" y1="${gb - 4}" y2="${gb}" stroke="currentColor" stroke-opacity=".3"/><text x="${x}" y="${H - 3}" text-anchor="middle" font-size="10" fill="currentColor" opacity=".4">${locHM(m0 + hh * 36e5)}</text>`; }
  s += `<path d="${p}L${X(z[0]).toFixed(1)} ${gb}L${X(rows[0][0]).toFixed(1)} ${gb}Z" fill="url(#sdg)"/><path d="${p}" fill="none" stroke="#fbbf24" stroke-width="1.6" stroke-linejoin="round"/><circle cx="${X(z[0]).toFixed(1)}" cy="${Y(z[1]).toFixed(1)}" r="2.5" fill="#fbbf24"/>`;
  el.innerHTML = `<svg viewBox="0 0 ${W} ${H}" width="100%" height="${H}" style="display:block" role="img" aria-label="${tl('Sunlight today, from midnight to midnight. A smooth hill means a clear day, a jagged or low one a cloudy day.')}">${s}</svg>`;
}
addEventListener('resize', () => { clearTimeout(drawSolDay.t); drawSolDay.t = setTimeout(() => drawSolDay(), 150); });
