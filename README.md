# Weather Station Dashboard

A web dashboard for a personal weather station. The station can send its readings straight to the site, or through [CumulusMX](https://github.com/cumulusmx/CumulusMX). It shows your station's live readings, history and records, together with forecasts, warnings, radar, astronomy, earthquakes and airport weather. Visitors can also look up the weather for their own town, anywhere in the world.

It was built for a Davis Vantage Pro2 in Fujisato, Akita, Japan, and works for any station that CumulusMX supports, or that can send its readings to a web address of your own. It also runs **without a weather station**: it then shows the weather for your place from free weather services.

## Features

- **Now:** temperature, feels like, dew point, humidity, high/low, the last-hour change, a live description of conditions, and a background that animates the real sky (rain, snow, fog, wind, thunder and more). Chips for rain in the next hour, air quality (with a map of the area and a colour key), lightning (with a strike map and history), meteor showers at night, and on cold days the road surface for the next 24 hours.
- **Forecast:** 5 days or 2 weeks, with an hour-by-hour view, plus a radar map that shows rain, snow and a mix in their own colours and plays the last 2 hours.
- **Station cards:** wind (two compass styles), barometer, rain and snow, sun and UV.
- **Astronomy:** sunrise and sunset, a sun-and-moon sky chart, moon phase, aurora outlook and meteor showers.
- **History:** a zoomable last-24-hours chart, a barometer bar for the past 12 months, history and comparison charts (click a day to see it hour by hour next to the same day last year), a wind rose, records and the "average year", and climate reports for any month or year (print or save as text).
- **Snow depth in other countries:** measured in the USA and Sweden (daily), Canada and Finland (hourly) and Switzerland, estimated from weather models elsewhere and marked as an estimate.
- **Snow (stations in Japan):** in winter, snow on the ground and new snow from the nearest JMA station, its heated rain gauge's total (and a hint when snow seems to block your own gauge), a Snow tab in the 24-hour chart, this winter's snowfall and deepest snow, and snowy ground in the sky animation. Places visitors choose in Japan show the snow depth at the best JMA gauge nearby.
- **Warnings and alerts:** from the Japan Meteorological Agency (stations in Japan), the US National Weather Service (USA), MeteoAlarm (Europe) or Xweather (elsewhere, and first choice in Europe with a key), with a red banner for life-threatening ones.
- **Extras:** an earthquake chip, a wildfire chip (places in the USA) and a local airport card, with METAR and TAF reports, a delay outlook and a runway estimate.
- **Other places:** visitors can pick any town. The page then uses free model data, plus real readings from a nearby public weather station (Windy Open data) when there is one.
- **Discord:** weather cards every morning (and evening), a weekly summary, official warnings and lightning messages in your Discord channels, in ten languages, and a `/weather` command for any town or city. Optional, set up in the admin area.
- **Phone alerts:** visitors can get a notification on their phone, tablet or computer for official warnings, lightning nearby or frost tonight at the station, even with the page closed. Encrypted, no account, off until the site owner switches it on.
- **Privacy:** no cookies, no advertising, no tracking; the visitor's browser contacts no outside service by itself, and a privacy page in ten languages says what is stored and for how long.
- **Admin area:** reachable only from your home network (or, on rented web space, from addresses you allow, over HTTPS), with a password plus an authenticator-app code. A status page (is CumulusMX sending, do the databases connect, requests used today, scheduled tasks, CumulusMX update check against GitHub, console battery and reception, and a searchable log of admin changes and of problems such as missed uploads or services not answering, noticed by an every-minute task) a forecast check page (which forecast, Xweather or the JMA, ECMWF and GFS models, comes closest at your station) a feedback page (messages visitors send with the page's "Send feedback" form, kept on your own server, with a link to report software problems on GitHub) a visitors page (anonymous daily page views and visitors, places, countries, languages and devices, script errors from visitors' browsers, and outside-service use per day; no cookies, nothing that identifies anyone) a notice page (a short note for visitors under the header, with bold/italic/underline, on/off and optional start and end times) a layout page (show, hide and reorder the cards, with a live preview) a languages page (which languages are offered, the default, and a translation editor whose changes survive updates) a look page (default theme, accent colour and font, every choice checked for WCAG AA contrast) a search page (how the site shows in search engines and link previews, in every language: listing on/off, public address, robots.txt and sitemap) a scheduled-task page (how often the every-minute task really runs, and a secret address a free outside timer such as cron-job.org can call every minute, for hosts that run cron only every 15 minutes) a keys page (API keys that are never shown again once saved, with a test button) and a backup page (all settings in one file, without any secrets, restored part by part). More settings pages are planned.
- **Uploads:** a station that sends directly to the site can have its readings passed on to Weather Underground (Rapid Fire too), Windy, PWSweather, Weathercloud, CWOP/APRS, AWEKAS, OpenWeatherMap, Windguru, WOW-BE and Neverin.
- **Backups:** the weather history and your settings as files to download, a weekly copy on the server, a reminder when no copy has left it, and copies to your own Dropbox or Google Drive.
- **Languages and units:** 10 languages (English, Japanese, Spanish, French, German, Italian, Dutch, Traditional Chinese, Korean and Greek); °C/°F, km/h, m/s or mph, and hPa or inHg; light and dark themes; works on phones.

## What you need

- A web server with **PHP 8**. A Synology NAS with Web Station works well.
- For your own station's readings: **MySQL or MariaDB**, and one of these two:
  - **CumulusMX** (version 4 or 5), or
  - a station or logger that sends its readings to a web address: the "customized" upload in Ecowitt or Weather Underground format that many consoles have, or a WiFiLogger2 in a Davis console. The site then keeps its own history. So far this is tried with a Davis station and WiFiLogger2; reports from other brands are welcome.
- Without a station you need neither.
- Recommended: an **Xweather** account. It is free ("PWS contributor" plan) when you share your station's data with Xweather. Without a key the forecast comes from Open-Meteo, the radar map is Windy's, and lightning, next-hour rain and warnings outside Japan, the USA and Europe are left out.
- Optional: a **Windy Stations** API key, for readings from nearby stations.

There is no build step: the dashboard is plain HTML, JavaScript and PHP files.

## Getting started

1. Download the newest release zip (`pws-weather-<version>.zip`) from the Releases page and upload its contents to your web server.
2. Open the site. A **setup guide** asks for your town, whether you have a weather station, and which extras you want. There are no files to edit. The **[Installation Guide](documentation/installation-guide.md)** shows each step, and how to connect your station.
3. The **[User Manual](documentation/user-manual.md)** explains every part of the page. Machine translations: [日本語](documentation/user-manual.ja.md) · [Español](documentation/user-manual.es.md) · [Français](documentation/user-manual.fr.md) · [Deutsch](documentation/user-manual.de.md) · [Italiano](documentation/user-manual.it.md) · [Nederlands](documentation/user-manual.nl.md) · [繁體中文](documentation/user-manual.zh.md) · [한국어](documentation/user-manual.ko.md) · [Ελληνικά](documentation/user-manual.el.md) (the English one is the reference).
4. **Updates:** the admin area's Updates page installs new releases for you. Each release is signed and checked before anything changes, your settings are kept, and the last update can be rolled back (installation guide, "Updating").

Keys and passwords are typed in the setup guide or the admin area and kept in `admin_data/keys.json`, which is blocked from the web and kept out of Git by the included `.htaccess` and `.gitignore`. (Settings files made from the `*.example.php` templates still work.)

## Data sources and their terms

The code is under the MIT licence, but the data is not: each service has its own terms. Keep the credits in the page footer.

| Service | Used for | Terms |
|---|---|---|
| [Xweather](https://www.xweather.com/) | Forecasts, the radar map, air quality and its map, lightning, rain next hour, road surface, alerts | Needs your own account and key |
| [Open-Meteo](https://open-meteo.com/) | Weather for other places, history, fallback forecasts, tides away from official stations (Marine API) | Free for non-commercial use, [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/): the credit must stay visible |
| [OpenStreetMap](https://www.openstreetmap.org/copyright) (Nominatim) | Place search and names | "© OpenStreetMap contributors" credit required; at most 1 request per second |
| [OpenStreetMap](https://www.openstreetmap.org/copyright) (Overpass API) | Strike map background (coast, borders, towns), fetched once by `tools/build_lightning_map.php` | ODbL; "Map data © OpenStreetMap contributors" shown under the map |
| [Windy](https://www.windy.com/) | Radar map; nearby-station readings (optional) | Station readings need your own key. Show them only on your own site, with a credit and an "Add your own station" link, and remove a station's data if its operator asks. The [Installation Guide](documentation/installation-guide.md) explains how. |
| [US National Weather Service](https://www.weather.gov/documentation/services-web-api) | Warnings for stations and places in the USA and its territories | Free for any use, no key; asks for an identifying User-Agent |
| [ACIS, NOAA Regional Climate Centers](https://www.rcc-acis.org/) | Snow depth for stations and places in the USA (one reading a day) | Free, no key; preliminary data, use at your own risk. Credited in the footer while shown |
| [SLF](https://www.slf.ch/en/services-and-products/slf-data-service/) | Snow depth in Switzerland | [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/), no key: name "WSL Institute for Snow and Avalanche Research SLF" with a link to www.slf.ch (in the footer while used); no heavy use |
| [SMHI](https://www.smhi.se/data/om-smhis-data/villkor-for-anvandning) | Snow depth in Sweden (daily) | CC BY 4.0, no key: name SMHI and say that the data was processed (in the footer while used) |
| [Finnish Meteorological Institute](https://en.ilmatieteenlaitos.fi/open-data-licence) | Snow depth in Finland (hourly) | CC BY 4.0, no key: credited in the footer while used |
| [Environment and Climate Change Canada](https://eccc-msc.github.io/open-data/licence/readme_en/) | Snow depth for stations and places in Canada (hourly) | Free, also commercially; the credit "Data Source: Environment and Climate Change Canada" must be shown (it is in the footer while used); asks for an identifying User-Agent |
| [Japan Meteorological Agency](https://www.jma.go.jp/) | Warnings for stations and places in Japan; snow depth and a heated rain gauge (AMeDAS) for winter; tide tables for visitor places in Japan | Public data under JMA's terms: credit the source and say the data is processed ("processed by this site" in the footer) |
| [GSI Japan](https://maps.gsi.go.jp/) | Which municipality a position in Japan belongs to (for JMA's warnings), rounded to 0.01° | Geospatial Information Authority of Japan; free, credit the source |
| [GSI Japan](https://maps.gsi.go.jp/) (reverse geocoder) | Finds the municipality of a station in Japan, only while its owner picks a place on the admin Station page | Free, no key |
| [USGS](https://earthquake.usgs.gov/) | Earthquakes | Public domain |
| [EUMETNET – MeteoAlarm](https://www.meteoalarm.org/) | Warnings for stations and places in Europe, without an Xweather key or when Xweather doesn't answer | CC BY 4.0 with extra terms: name the national weather service, show the time of issue, link to meteoalarm.org, show their sentence about time delays, stay under 10 minutes behind. The page does all of this |
| [US National Interagency Fire Center](https://data-nifc.opendata.arcgis.com/) | Wildfires near stations and places in the USA | Open data, no key |
| [aviationweather.gov](https://aviationweather.gov/) and [OurAirports](https://ourairports.com/) | Airport reports and the airport list | Public data; aviationweather.gov asks for a custom User-Agent |
| [NOAA SWPC](https://www.swpc.noaa.gov/) | Aurora (Kp index) | Public domain |
| [NOAA CO-OPS](https://tidesandcurrents.noaa.gov/) | Tide predictions for visitor places in the USA | Public domain |
| [Natural Earth](https://www.naturalearthdata.com/) | Town names in ten languages on the radar and air-quality maps (built into `lib/cities.json` by `tools/build_cities.php`) | Public domain |
| [NASA eclipse predictions](https://eclipse.gsfc.nasa.gov/) | Lunar and solar eclipses 2026–2045 (contact times and Besselian elements, built into `modern-assets/js/eclipse-data.js` by `tools/build_eclipses.php`; the local-circumstance maths is this project's own) | Free to use with the credit "Eclipse predictions by Fred Espenak, NASA's GSFC" (in the footer) |

## Licence

[MIT](LICENSE). You are free to use, change and share this dashboard; please keep the copyright notice. The included Lucide icons (ISC), the Tailwind CSS build (MIT), the Manrope, Atkinson Hyperlegible Next, Inter, Nunito and Noto Sans JP / TC / KR fonts (SIL Open Font License 1.1) and the Roboto Slab font (Apache License 2.0) (licence texts in `modern-assets/fonts/` and `lib/discord/`) and the common-password list from SecLists (MIT) keep their own licences.

The download zip on each GitHub Release leaves out files only used for development (listed in `.gitattributes`).

## Reporting problems and ideas

Use the project's GitHub **Issues** page: there are short forms for a problem, an idea, and better wording or translations. Please never paste passwords, API keys or your server's address there. The admin area's Feedback page links to the problem form with your website and PHP versions filled in.
