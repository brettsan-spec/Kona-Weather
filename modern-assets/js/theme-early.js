/* =============================================================================
   modern-assets/js/theme-early.js
   LOAD ORDER: in <head>, before the stylesheets. Independent of the 20 dashboard scripts (uses no globals, declares none).
   PURPOSE: Applies the saved light theme before the page is first drawn, so light-mode visitors never see a flash of the
            dark page. Reads the same localStorage key ('theme') that the theme chip in app.js saves.
            core.js's store helper is not loaded yet here, so localStorage is read directly (wrapped in try, because some
            private-browsing modes block it; the page then simply stays dark).
   Auto (2026-12-08): theme 'auto' = light between the switch moments app.js saved in 'themesun' ([[lightFrom, darkFrom] ms]…, yesterday
            to +3 days for the place shown); when they don't cover now (first visit with Auto, a week away) the device's light/dark setting
            decides until app.js works the times out a moment later. site-early.js undoes it when the admin has switched Auto off.
   ============================================================================= */
try {
  const t = localStorage.getItem('theme'); let l = t === 'light';
  if (t === 'auto') { const s = JSON.parse(localStorage.getItem('themesun') || '[]'), n = Date.now();
    l = Array.isArray(s) && s.length && n >= s[0][0] - 864e5 && n < s[s.length - 1][1] + 864e5 ? s.some(p => n >= p[0] && n < p[1]) : !!(window.matchMedia && matchMedia('(prefers-color-scheme: light)').matches); }
  if (l) document.documentElement.classList.add('light');
} catch (e) {}
