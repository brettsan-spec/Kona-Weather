/* =============================================================================
   modern-assets/js/widgets/uv-solar.js
   LOAD ORDER: 8 of 21   (after widgets/rain-sunshine.js)
   PURPOSE: "UV & solar" card: renderUvSolar() paints it from one reading.
   STAGE B (new file): body of renderUvSolar() is the "// UV & solar" block of the old render(), verbatim. Added: the
   function header.
   DECLARES (1): renderUvSolar
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $, f, num, set, tlc
   DOM IDs TOUCHED: solar, solbar, solcur, solmax, uv, uvbar, uvlbl, uvmax
   ============================================================================= */
// "UV & solar" card. Called by render(). Uses only the reading d.
function renderUvSolar(d, c) {
  // UV & solar
  const uv = num(d,'uv') ?? 0;
  set('uv', uv.toFixed(1)); set('uvmax', f(num(d,'uvMax'),1));
  const lv = [[3,'Low','#34d399'],[6,'Moderate','#facc15'],[8,'High','#fb923c'],[11,'Very high','#ef4444'],[99,'Extreme','#c026d3']].find(x => uv < x[0]);
  set('uvlbl', tlc('uv', lv[1]));   // UV category ('uv|Low' in a language pack: not the hero's "Low") $('uvbar').style.cssText = `width:${Math.max(2,Math.min(100,uv/12*100))}%;background:${lv[2]}`;
  const sr = num(d,'solar') ?? 0, sm = num(d,'solarMax') ?? 0;
  set('solar', Math.round(sr)); set('solmax', Math.round(sm)); set('solcur', Math.round(num(d,'solarTheory') ?? 0));
  $('solbar').style.width = Math.max(1,Math.min(100, sr/Math.max(sm,1000)*100))+'%';
}
