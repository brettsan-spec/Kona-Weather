/* =============================================================================
   modern-assets/js/shared/weather-icon.js
   LOAD ORDER: 4 of 21   (after shared/range-picker.js)
   PURPOSE: icon(): maps forecast / condition text to a lucide icon name (day/night aware). Shared by the hero card and the
            forecast widget.
   STAGE B (new file): icon() moved verbatim out of render.js.
   DECLARES (1): icon
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      widgets/astronomy.js: astro
   ============================================================================= */
// icon(forecastText, nightOverride): maps weather text to a lucide icon name. Shared by the hero card and the forecast widget.
// Uses astro() from widgets/astronomy.js (at run time) to decide day or night.
function icon(t, nightOv) {
  t = t.toLowerCase(); const night = nightOv != null ? nightOv : astro().night;
  if (/snow|sleet|wintry|mix/.test(t)) return 'cloud-snow';   // Xweather's "Wintry Mix" used to fall through to the sun (2026-12-02)
  if (/freezing|ice/.test(t)) return 'cloud-hail';
  if (/thunder|storm/.test(t)) return 'cloud-lightning';
  if (/hail/.test(t)) return 'cloud-hail';
  if (/drizzle/.test(t)) return 'cloud-drizzle';
  if (/rain|shower|precip/.test(t)) return 'cloud-rain';
  if (/fog|mist/.test(t)) return 'cloud-fog';
  if (/mostly cloudy|overcast|cloudy/.test(t)) return 'cloud';
  if (/partly|fair|fine/.test(t)) return night ? 'cloud-moon' : 'cloud-sun';
  return night ? 'moon' : 'sun';
}


