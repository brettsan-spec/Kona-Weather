/* =============================================================================
   modern-assets/js/season-icon.js
   LOAD ORDER: in <head>, right after the <link id="favicon">. Independent of the 20 dashboard scripts (uses no globals, declares none).
   PURPOSE: Picks the seasonal browser-tab icon from today's month in Japan time:
            spring Mar-May, summer Jun-Aug, autumn Sep-Nov, winter Dec-Feb  ->  modern-assets/icons/favicon-<season>.svg
            Preview any season by adding ?season=winter (or spring / summer / autumn) to the page address.
   ============================================================================= */
(() => {
  const pick = new URLSearchParams(location.search).get('season');
  const month = new Date(Date.now() + 9 * 36e5).getUTCMonth();   // 0 = January, in JST (UTC+9, no daylight saving)
  const season = ['spring', 'summer', 'autumn', 'winter'].includes(pick) ? pick
    : ['winter', 'winter', 'spring', 'spring', 'spring', 'summer', 'summer', 'summer', 'autumn', 'autumn', 'autumn', 'winter'][month];
  const link = document.getElementById('favicon');
  if (link) link.href = `modern-assets/icons/favicon-${season}.svg`;
})();
