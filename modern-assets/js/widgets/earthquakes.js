/* =============================================================================
   modern-assets/js/widgets/earthquakes.js
   NOT LOADED: replaced by widgets/quake-chip.js + quakes.php (header chip). Kept in the repo for reference only.
   LOAD ORDER (when it was loaded): 18 of 20   (after widgets/history-period.js)
   PURPOSE: Recent earthquakes within 500 km (USGS).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (1): loadQuakes
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $
      config.js: CFG
   DOM IDs TOUCHED: quakes
   ============================================================================= */
/* ================= EARTHQUAKES (USGS, CORS-enabled) ================= */
async function loadQuakes() {
  const ul = $('quakes');
  try {
    const since = new Date(Date.now() - 14*864e5).toISOString().slice(0,10);
    const u = `https://earthquake.usgs.gov/fdsnws/event/1/query?format=geojson&latitude=${CFG.lat}&longitude=${CFG.lon}&maxradiuskm=500&minmagnitude=2.5&orderby=time&limit=5&starttime=${since}`;
    const j = await (await fetch(u)).json();
    if (!j.features.length) { ul.innerHTML = '<li class="m">No M2.5+ events in the last 14 days.</li>'; return; }
    ul.innerHTML = j.features.map(q => {
      const m = q.properties.mag, c = m>=5?'#ef4444':m>=4?'#fb923c':'#facc15';
      const t = new Date(q.properties.time).toLocaleString('en-GB',{timeZone:'Asia/Tokyo',month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'});
      return `<li class="flex items-center gap-3"><span class="font-bold w-12 text-center rounded-lg py-0.5" style="background:${c}33;color:${c}">M${m.toFixed(1)}</span><span class="flex-1 truncate">${q.properties.place}</span><span class="m text-xs shrink-0">${t} JST</span></li>`;
    }).join('');
  } catch(e) { ul.innerHTML = '<li class="m">Earthquake feed unavailable. Check JMA directly.</li>'; }
}

