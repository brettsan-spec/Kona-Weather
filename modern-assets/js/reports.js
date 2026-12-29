/* =============================================================================
   modern-assets/js/reports.js — only for reports.php (climate reports, 2026-12-29). In <head>, before anything is drawn. Declares nothing.
   1. Opened without units or language in the address (the link in the History card): opens the same report with the ones this visitor uses on the
      weather page (localStorage ut, uw, lang, written by app.js). Only known values are passed on.
   2. Shows the Print button, which needs JavaScript. The page itself works without this file.
   ============================================================================= */
(() => {
  const q = new URLSearchParams(location.search), get = k => { try { return localStorage.getItem(k); } catch (e) { return null; } }; let n = 0;
  for (const [p, k, ok] of [['t', 'ut', /^[CF]$/], ['w', 'uw', /^(km\/h|mph|m\/s)$/], ['lang', 'lang', /^[a-z]{2}$/]]) { const v = get(k); if (!q.has(p) && v && ok.test(v)) { q.set(p, v); n++; } }
  if (n) { location.replace('reports.php?' + q); return; }
  document.addEventListener('DOMContentLoaded', () => { const b = document.getElementById('rpprint'); if (b) { b.hidden = false; b.onclick = () => window.print(); } });
})();
