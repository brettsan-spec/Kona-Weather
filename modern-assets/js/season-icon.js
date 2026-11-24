/* =============================================================================
   modern-assets/js/season-icon.js
   LOAD ORDER: in <head>, right after the <link id="favicon">. Independent of the dashboard scripts.
   PURPOSE: Picks the seasonal browser-tab icon from today's month at the place shown:
            northern hemisphere spring Mar-May, summer Jun-Aug, autumn Sep-Nov, winter Dec-Feb; southern hemisphere the opposite
            ->  modern-assets/icons/favicon-<season>.svg. Runs at once for the station (Fujisato, JST); app.js showPlace() calls
            setSeasonIcon again for a visitor place. Preview any season by adding ?season=winter (or spring / summer / autumn).
   DECLARES (1): setSeasonIcon
   ============================================================================= */
function setSeasonIcon(lat = 40.30, tz = 'Asia/Tokyo') {
  const pick = new URLSearchParams(location.search).get('season');
  let month = new Date(Date.now() + 9 * 36e5).getUTCMonth();   // 0 = January; JST unless the place's own zone works below
  try { month = +new Intl.DateTimeFormat('en-US', { timeZone:tz, month:'numeric' }).format(new Date()) - 1; } catch (e) {}
  if (lat < 0) month = (month + 6) % 12;                       // southern hemisphere: seasons are six months apart
  const season = ['spring', 'summer', 'autumn', 'winter'].includes(pick) ? pick
    : ['winter', 'winter', 'spring', 'spring', 'spring', 'summer', 'summer', 'summer', 'autumn', 'autumn', 'autumn', 'winter'][month];
  const link = document.getElementById('favicon');
  if (link) link.href = `modern-assets/icons/favicon-${season}.svg`;
}
setSeasonIcon();
