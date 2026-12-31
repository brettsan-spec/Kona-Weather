/* =============================================================================
   modern-assets/js/privacy.js — only for privacy.php (2026-12-31). In <head>, before anything is drawn. Declares nothing.
   Opened without a language in the address: opens the page in the language this visitor chose on the weather page (localStorage lang).
   ============================================================================= */
(() => {
  const q = new URLSearchParams(location.search); let v = null; try { v = localStorage.getItem('lang'); } catch (e) {}
  if (!q.has('lang') && v && /^[a-z]{2}$/.test(v)) { q.set('lang', v); location.replace('privacy.php?' + q); }
})();
