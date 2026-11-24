/* =============================================================================
   modern-assets/js/theme-early.js
   LOAD ORDER: in <head>, before the stylesheets. Independent of the 20 dashboard scripts (uses no globals, declares none).
   PURPOSE: Applies the saved light theme before the page is first drawn, so light-mode visitors never see a flash of the
            dark page. Reads the same localStorage key ('theme') that the theme chip in app.js saves.
            core.js's store helper is not loaded yet here, so localStorage is read directly (wrapped in try, because some
            private-browsing modes block it; the page then simply stays dark).
   ============================================================================= */
try { if (localStorage.getItem('theme') === 'light') document.documentElement.classList.add('light'); } catch (e) {}
