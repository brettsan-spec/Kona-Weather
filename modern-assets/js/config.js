/* =============================================================================
   modern-assets/js/config.js
   LOAD ORDER: 1 of 21
   PURPOSE: User-editable settings (CFG), the realtimegauges.txt key map (K) and the demo data used when no live file is reachable
            (MOCK).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (5): CFG, K, MOCK, LOC_HOME, LOC
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files): none
   ============================================================================= */
/* ================= CONFIG ================= */
const CFG = {
  dataUrl: 'data/realtimegauges.txt',   // CumulusMX file, same folder as this page
  windInterval: 2000,              // ms; only the wind "Now" value polls this fast (the rest of the page uses `interval`)
  interval: 10000,                 // ms between refreshes
  lat: 40.30, lon: 140.27,         // Fujisato (edit to your exact spot; also in station_config.php for the PHP files)
  aeris: 'aeris.php',              // server-side proxy that holds your Aeris credentials
  warn: 'warnings.php',            // optional same-site proxy for the JMA warning feed (tried first; see warnings.php)
  warnJma: 'https://www.jma.go.jp/bosai/warning/data/r8/050000.json',   // JMA feed for Akita Prefecture (used if the proxy is missing)
  warnArea: '0534600',             // JMA municipality code for Fujisato
  xw: 'xweather.php',              // Xweather proxy: air quality and lightning for the Outlook strip (see xweather.php)
  stats: 'stats.php',              // read-only MySQL history proxy (see stats.php)
  wx: 'wx.php',                    // weather for visitor places: Open-Meteo model data in the same shapes as realtimegauges.txt / stats.php
  airport: 'RJSR',                 // home airport for the Local Airport Information card (Odate-Noshiro); visitors can look up others
  airportUrl: 'airport.php',       // aviationweather.gov proxy: METAR 5 min / TAF 20 min cache, nearest-airport fallback (see airport.php)
  ext: 'extdata.php',              // proxy for free outside data (Open-Meteo air quality + hourly fallback, NOAA Kp; see extdata.php)
  snowJma: true,                   // snow on the ground + JMA's heated rain gauge (widgets/snow.js, snow.php; stations in station_config.php). Japan only: false elsewhere
  places: true,                    // "See your local weather" picker (place-picker.js); false hides it again (?places=1 still previews it)
  tides: 'tide.php',               // tide times for visitor places near the sea (JMA / NOAA / Open-Meteo; see tide.php)
  fires: 'fires.php',              // wildfires near a place in the USA (NIFC, one list for the country every 15 min; see lib/fires.php)
  quakes: 'quakes.php',            // USGS earthquake proxy for the header chip (fixed search, cached 10 min; see quakes.php)
  webcam: '',                      // e.g. 'webcam.jpg'  (refreshed each time the viewer opens)
  stationModel: 'Davis Vantage Pro2',   // your weather station's make and model, shown in the header chip and the footer (with "CumulusMX")
  radar: 'https://embed.windy.com/embed2.html?lat=40.3&lon=140.3&zoom=7&level=surface&overlay=radar&menu=&message=&marker=true&type=map&location=coordinates&detail=&metricWind=default&metricTemp=default',
                                   // swap for your METAR/radar embed; leave '' for a placeholder
};

/* ===== THE PLACE BEING SHOWN =====
   LOC_HOME is the station. Every time, date and place name on the page reads LOC (never a fixed "Japan time"), so a visitor
   place can be swapped in later (go-global plan, step 3: mode 'place'). tz is an IANA time-zone name; core.js works out its
   offset, daylight saving included. tzAbbr is optional: browsers call Asia/Tokyo "GMT+9", so the station keeps "JST". */
const LOC_HOME = { mode:'home', lat:CFG.lat, lon:CFG.lon, tz:'Asia/Tokyo', tzAbbr:'JST', name:'Fujisato', region:'Akita', country:'Japan', cc:'JP',
  horizon:'The mountains around Fujisato' };   // optional: what hides the real sunrise at your station (sunrise tooltip); leave it out for "Hills or buildings"
/* The page title, the heading, "Now in …", the "Back to … station" button and the warning texts are all built from name / region /
   country above (distribution prep 2026-12-02), so a new station only edits this file and station_config.php. To show your town's
   name in another language, add a line such as  'Fujisato': '藤里町',  to that language's file in modern-assets/js/lang/. */
let LOC = LOC_HOME;

/* ===== JSON KEY MAPPING — left: name used below, right: key in realtimegauges.txt =====
   Keys marked (*) are NOT in the default file; add them to your realtimegauges.txt.jsrt
   template (e.g. <#RmonthRain>) or leave as-is to show demo values. */
const K = {
  temp:'temp', tempHi:'tempTH', tempLo:'tempTL', feels:'feelslike', dew:'dew', hum:'hum', wchill:'wchill',
  tempTrend:'temptrend', wavg:'wspeed', wgust:'wgust', wgustMax:'wgustTM', wgustMaxT:'TwgustTM', windrun:'windrun', wlatest:'wlatest', bearing:'bearing',
  avgBearing:'avgbearing', domDir:'domwinddir', bft:'Tbeaufort', brFrom:'BearingRangeFrom10', brTo:'BearingRangeTo10',
  press:'press', pressLo:'pressTL', pressHi:'pressTH', pressTrend:'presstrendval',
  rain:'rfall', rate:'rrate', rainMonth:'rmonth' /*(*)*/, rainYear:'ryear' /*(*)*/,
  ratePeak:'rrateTM', ratePeakT:'TrrateTM', lastRain:'LastRainTipISO', sunHours:'sunhours' /*(*)*/,
  uv:'UV', uvMax:'UVTH', solar:'SolarRad', solarMax:'SolarTM', solarTheory:'CurrentSolarMax',
  forecast:'forecast', rose:'WindRoseData', time:'date', version:'version', build:'build',
  tUnit:'tempunit', wUnit:'windunit', pUnit:'pressunit', rUnit:'rainunit'
};

/* Demo values (your sample file, plus fields it lacks) */
const MOCK = {"WindRoseData":[771,230,34,0,0,0,8,0,10,98,487,2732,7785,9500,6658,2161],"date":"15:48","temp":"41.4","tempTL":"41.4","tempTH":"49.1","dew":"30.9","feelslike":"35.3","wchill":"35.3","hum":"66","temptrend":"-0.7","wspeed":"10","wgust":"24","wgustTM":"31","TwgustTM":"14:22","windrun":"96.4","wlatest":"20","bearing":"304","avgbearing":"309","domwinddir":"WNW","Tbeaufort":"F4","press":"29.59","pressTL":"29.48","pressTH":"29.71","pressL":"29.22","pressH":"30.56","presstrendval":"0.00","rfall":"0.26","rrate":"0.00","rrateTM":"0.33","TrrateTM":"07:07","rmonth":"3.1","ryear":"54.5","sunhours":"3.2","LastRainTipISO":"2026-11-19 12:48","UV":"0.0","UVTH":"1.8","SolarRad":"5","SolarTM":"527","CurrentSolarMax":"10","forecast":"Mostly cloudy and cooler. Precipitation possible within 12 hours, possibly heavy at times. Windy.","version":"5.2.0","build":"5026","tempunit":"F","windunit":"mph","pressunit":"in","rainunit":"in"};

