# Weather Dashboard: User Manual

**English** · [日本語](user-manual.ja.md) · [Español](user-manual.es.md) · [Français](user-manual.fr.md) · [Deutsch](user-manual.de.md) · [Italiano](user-manual.it.md) · [Nederlands](user-manual.nl.md) · [繁體中文](user-manual.zh.md) · [한국어](user-manual.ko.md) · [Ελληνικά](user-manual.el.md)

This manual explains every feature of the weather dashboard and how to use it.

The dashboard shows live weather from a home weather station in Fujisato, Akita, Japan. It can also show estimated weather for any other place in the world. Everything is on one page, divided into cards.

> **Draft.** This manual describes the site as of December 2026. The pictures were taken from the Fujisato station's own page in December 2026; another station's page may use other cards, colours or languages. To install the dashboard on your own server, see the [Installation Guide](installation-guide.md).

<img src="images/overview.webp" alt="The whole dashboard on a wide screen: header, Now card, forecast and radar, then the wind, barometer, rain and UV cards" width="880">

*The dashboard on a computer screen (dark theme, evening in Fujisato).*

---

## Contents

1. [Getting around](#1-getting-around)
2. [The header: settings and status](#2-the-header-settings-and-status)
3. [Seeing the weather for another place](#3-seeing-the-weather-for-another-place)
4. [Now: current conditions](#4-now-current-conditions)
5. [Forecast and radar](#5-forecast-and-radar)
6. [Wind](#6-wind)
7. [Barometer](#7-barometer)
8. [Rain and snow](#8-rain-and-snow)
9. [Sun and UV](#9-sun-and-uv)
10. [Astronomy and space](#10-astronomy-and-space)
11. [Last 24 hours](#11-last-24-hours)
12. [Wind rose](#12-wind-rose)
13. [Local airport information](#13-local-airport-information)
14. [History and comparison](#14-history-and-comparison)
15. [Totals, records and average year](#15-totals-records-and-average-year)
16. [Footer: updates, credits and privacy](#16-footer-updates-credits-and-privacy)
17. [Station data and estimated data](#17-station-data-and-estimated-data)
18. [Questions and troubleshooting](#18-questions-and-troubleshooting)

---

## 1. Getting around

- **The page updates itself.** You never need to refresh it. New readings arrive every few seconds, and other information (forecasts, warnings, earthquakes, airport reports) refreshes on its own schedule.
- **Changed values flash.** When a reading changes, it briefly lights up and fades, so you can see what just changed.
- **Hover or tap for more.** Many numbers, labels and icons show an explanation when you point at them with the mouse, or tap them on a phone or tablet.
- **Keyboard friendly.** You can reach every control with the Tab key and open it with Enter. Esc closes any open popup.
- **Phones and tablets.** On small screens the cards stack in one column. On wider screens they sit side by side.
- **On your home screen.** You can put the page on your phone's home screen, or install it on a computer, and open it like an app: see [Adding the page to your home screen](#add-to-home-screen) below.

<img src="images/phone-light.webp" alt="The dashboard on a phone in the light theme: header chips above the Now card" width="300">

*On a phone (light theme): the header chips wrap onto several lines and the cards stack.*

<a id="add-to-home-screen"></a>

### Adding the page to your home screen

The page can sit on your home screen (or in your computer's list of apps) like an app. It opens in its own window without the address bar and always shows the latest data; nothing is kept for use offline. Your browser does the adding, so the steps depend on the device. The names of the buttons can differ slightly between versions.

**iPhone and iPad (Safari)**

1. Open the weather page in Safari.
2. Tap the **Share** button: a square with an arrow pointing up. On iOS and iPadOS 26 it is no longer shown on its own: first tap **⋯** (three dots) beside the address, then **Share**. On older versions it is in the bar at the bottom (iPhone) or at the top right (iPad).
3. A list opens. Scroll **down**, past the row of apps and the first actions, to **Add to Home Screen**. It is often near the bottom. If the list is short, open the rest of it with the down arrow. If it isn't there at all, tap **Edit Actions** at the very bottom and add it.
4. Leave **Open as Web App** switched on (iOS and iPadOS 26), check the name, and tap **Add** at the top right.

The icon appears on the last page of your home screen. Chrome, Edge and Firefox on an iPhone or iPad have the same **Add to Home Screen** in their own share menu.

The app on an iPhone or iPad keeps its own settings, separate from Safari's, so you may need to choose your language, units, theme and saved places again there.

**The page shows you how on an iPhone or iPad.** A bar under the header, **Open this page like an app**, has a **Show me how** button with these steps. Close it with **✕** and it doesn't come back; the same help stays in the footer under **Add to Home Screen**. On your very first visit the welcome bar comes first, and this one appears on a later visit. Inside the app itself neither is shown.

**Android phones and tablets**

1. Open the weather page in Chrome.
2. Tap **⋮** (three dots) at the top right.
3. Tap **Add to home screen** (some versions say **Install app**), then **Install**.

Samsung Internet: tap **≡** at the bottom right, then **Add page to**, then **Home screen**. Firefox: **⋮**, then **Add to Home screen**.

**Computers**

- **Chrome:** click the install button (a screen with a small arrow) at the right end of the address bar, or **⋮** → **Cast, save and share** → **Install page as app**.
- **Edge:** click the install button in the address bar, or **⋯** → **Apps** → **Install this site as an app**.
- **Safari on a Mac** (macOS Sonoma or newer): **File** → **Add to Dock**.
- Firefox on a computer can't install pages; use a bookmark instead.

To remove it, delete it like any other app (on a phone: press and hold the icon).

<a id="alerts"></a>

### Alerts on your phone, tablet or computer

The page can send a notification to your phone, tablet or computer when something happens in the weather **at the home station**, even when the page is closed. The site owner decides whether to offer this; if there is no **Alerts** button (a bell) in the header, it is switched off.

Press **Alerts**, choose what you want, press **Switch on** and allow notifications when your browser asks. **Send a test** shows what an alert looks like.

<img src="images/alerts.webp" alt="The Alerts window with its choices: official warnings, advisories, lightning, frost and quiet hours" width="480">

*The choices behind the Alerts button.*

- **Official warnings:** when a new weather warning is issued for the station. **Advisories too** adds the less serious ones, which come more often. If something is already in force when you switch this on, you get one alert about it within a minute or so, beginning with "Already in force", even during the quiet hours.
- **Lightning nearby:** lightning within 25 km (16 mi) of the station, once for each storm.
- **Frost tonight:** at 18:00 when the night is forecast to fall to 2 °C (36 °F) or lower. In midwinter, when most nights are that cold, it stays silent.
- **Quiet at night:** off to start with, so alerts come day and night. Tick it, and an official warning issued between the two times you set (22:00 to 07:00 to start with, in the station's time zone) reaches you when they end, if it is still in force; lightning alerts are left out. Warnings of danger to life always come at once. Do Not Disturb on your device can silence any alert, but it usually waits in your list of notifications. If you use both, let the quiet hours end last.

A choice you don't see isn't available for this station. To change something, press **Alerts** again: changes are saved at once. **Switch off** removes your device from the site.

**What alerts need:** the page opened at its `https://` address, a current browser, and your permission for notifications. Which choices you see depends on the site: lightning needs an Xweather key from the site owner, and official warnings need a weather service that covers the station.

**iPhone and iPad:** Apple allows alerts only when the page is on your Home Screen (iOS 16.4 or newer). [Add it](#add-to-home-screen), open it from there and press **Alerts**.

**Don't rely on it alone.** An alert can be late or fail to arrive: your device may be offline or saving power, or this site may be down. For your safety, always follow the official services too.

## 2. The header: settings and status

The top of the page shows the place name and a row of small buttons, called "chips".

<img src="images/header.webp" alt="The header: place name, See your local weather button, status chips and settings chips" width="880">

*The header: place name and place button (top left), status chips under them, settings chips on the right.*

### Status chips

| Chip | What it shows |
|---|---|
| **Davis / CumulusMX** | The weather station and software that supply the readings. Shown only for the home station. When the station sends its readings straight to the site, only the station is named. |
| **Live** | Whether the data is up to date. The green dot **pulses** only while live readings are arriving from this site's own weather station. It **stands still** for other places and when the data can't be reached. **Live** means fresh station readings. **Estimated** means model data for another place. **Demo data** means no live data could be reached and sample values are shown. **Offline** means the station's data can be read but hasn't changed for over 10 minutes (point at the chip to see when the last reading came). The chip's outline shows the station: **green** while a real station is reporting (the home station, or a nearby station for another place), **red** when that station is offline, and plain grey when there is no station (model estimates). The dot matches: red (and still) when the station is offline, grey when another place's data can't be reached (**Unavailable**). |
| **Clock** | The current time at the place shown, with its time zone. Hover over or focus the clock to switch between 12-hour and 24-hour time. |
| **Earthquakes** | The latest earthquake nearby (magnitude 2.5 or larger, within 500 km, in the last 14 days): its strength, distance and how long ago. Hover over it, tap it or press Enter to see the list of recent quakes. The chip only appears while the latest quake is less than 7 days old; when nothing has happened for a week it stays out of the way. |

### Settings chips

Hover over a chip (or tap it, or Tab to it) to show its choices, then pick one. Only one chip's choices are shown at a time; picking a choice, tapping elsewhere or pressing Esc closes them. Your choices are remembered in your browser for your next visit.

<img src="images/header-theme-menu.webp" alt="The Theme chip open, showing Dark, Light and Auto" width="880">

*The Theme chip with its choices open.*

| Chip | Choices |
|---|---|
| **Temperature** | °F or °C. Rain follows this setting: °F shows inches, °C shows millimetres. |
| **Wind** | mph, km/h or m/s. Distances follow this setting: mph shows miles, the others show kilometres. |
| **Pressure** | inHg or hPa. |
| **Theme** | Dark, Light or **Auto**. Auto is light by day and dark at night: it turns light at sunrise and dark at sunset at the place being shown, in the same moment as the Now card changes between its day and night sky (point at Auto to see this explained). If you are using the page at that moment, both wait until you have stopped for a little while (at most 10 minutes), then fade gently together from one theme to the other over about 3 seconds instead of jumping. The site owner can switch Auto off, and can also make Auto what you get on your first visit (until you pick Light or Dark). Dark or light colours: In the light theme the Now card shows a daytime sky that follows the weather (blue when clear, grey-blue when overcast, slate in rain); at night it turns into a dark night sky in both themes, with white text, stars, the moon (showing tonight's real phase, as in the Astronomy card, upside down south of the equator) and shooting stars, while its chips and the other cards stay light. Changed values glow briefly in blue. Both themes meet the WCAG AA contrast guideline for text, so everything stays readable. |
| **Language** | English, 日本語, Español, Français, Deutsch, Italiano, Nederlands, 繁體中文, 한국어, Ελληνικά. |

**Languages and units.** Choosing a language also switches to the units normally used where that language is spoken:

| Language | Temperature | Wind | Pressure |
|---|---|---|---|
| English, on a US browser | °F | mph | inHg |
| English, on a UK browser | °C | mph | hPa |
| English, any other browser | °C | km/h | hPa |
| Japanese, Chinese, Korean | °C | m/s | hPa |
| Spanish, French, German, Italian, Dutch, Greek | °C | km/h | hPa |

You can still change any unit afterwards. On your first visit, the page picks a language and units from your browser settings.

**Translations.** Text that hasn't been translated yet stays in English. The Japanese text is being checked by a native speaker. The other translations are drafts awaiting review. Chinese is written in Traditional characters (Taiwan usage).

### Notices from the station owner

Sometimes a short note appears under the header, for example "Site maintenance on Sunday from 10:00 to 12:00". A blue (accent colour) note is information, an amber note with a warning sign is a warning. Press **✕** to close it; your browser remembers that, and only a new or changed notice shows again. Notices with an end time disappear by themselves. They are written by the owner and are not translated.

## 3. Seeing the weather for another place

You can show the dashboard for anywhere in the world.

1. Open the place chooser in any of these ways:
   - click the blue **See your local weather** button at the top of the page (it says **Change place** while another place is shown);
   - click the **place name** itself (the large heading with the ▾ arrow);
   - on a first visit, use the blue **welcome bar** under the header: **Use my location** or **Search for your town**. Close it with ✕ and it won't appear again; it also disappears for good once you've chosen a place.
2. Choose how to find the place:
   - **Search:** type a town or city name, in any language, and pick it from the list.
   - **Use my location:** your browser asks for permission, then the page uses your position. Your exact position is never sent: it is rounded first (see [section 16](#16-footer-updates-credits-and-privacy)).
   - **Back to Fujisato station:** return to the home station.
   - **Copy link:** copy a web address that opens the dashboard for this place. Share it or bookmark it.

<img src="images/place-picker.webp" alt="The place chooser open with search results for &quot;Lond&quot;: London in England, Canada and the USA, and other towns" width="880">

*Searching for a place: type part of the name and pick it from the list.*

### Saving your favorite places

- **Save:** while another place is shown, press the **star** ☆ beside its name. The star fills in, and the place joins your list. You can save up to **8 places**.
- **Open:** press the place name (or **Change place**) and pick one from **Saved places**. The home station is always first in the list, and a tick marks the place you are looking at.
- **Change the order:** drag a place up or down by the **grip** (six dots) on its left, with the mouse or a finger. Or press the grip once: two arrow buttons appear in that row to move it one step at a time; press the grip again when you are done. With the keyboard, use ↑ and ↓ on the grip. The home station stays first. The grips appear once you have saved two or more places.
- **Remove:** press the filled star ★, beside the name or in the list. After removing one in the list you can press **Undo**.
- **The home station is always on the list:** while the station is shown its star is filled in. It can't be removed; pressing it only says so.
- **Choose the place the page opens with:** press the **pin** beside a place in **Saved places** (the station too). From then on the page opens with that place, whichever place you looked at last; the line under the list names it. Press the pin again to take it away. Without a pin, the page opens with the last place you looked at. A shared link still opens its own place.
- **If the list is full,** the page asks you to remove a place first. Nothing is removed by itself.
- **Saved only in this browser:** no account is needed, and the list never goes to the server. It therefore doesn't appear on your other devices, and it is lost if you clear the browser's data or use a private window. Safari may also delete it if you use Safari for about 7 days without opening this site.

<img src="images/saved-places.webp" alt="The place chooser with three saved places under the home station; a filled star beside the name London; London is pinned, so the page opens with it" width="880">

*Saved places: the station first, then your own list. The star beside the name saves or removes the place shown. The pin chooses the place the page opens with.*

**What changes for another place:**

- The page remembers the place and opens there on your next visit.
- **A soft change:** the heading says "Loading …" for a moment, then the whole page fades from the old place to the new one, including a change between a day and a night sky (and between light and dark, if your theme is Auto). Cards that need longer show only their title and fade in when their data arrives. If your device is set to reduce motion, the page changes without the fade.
- The status chip in the header says **Estimated** (or **Live** when a nearby weather station supplies the temperature) and carries an amber **ⓘ**. Point at the chip, tap it or Tab to it to read where the numbers come from. The ⓘ pulses a few times when a place opens, then stays still.
- **No town at that exact spot?** Your position is rounded to about 5 km, so on the coast it can land on the water. The page then shows the nearest town, for example "Near Séné, Brittany, France".
- **Nearby weather station:** if someone runs a public weather station (shared openly on Windy.com) within 5 km of the place, at a similar height (no more than 150 m higher or lower), with a reading from the last 30 minutes, the Now card uses its **real measurements** for temperature, feels like, dew point, humidity, today's high and low (when the station has reported since midnight) and the last-hour change. The status chip then says **Live**, and a line under the numbers names the station (linked to its page on Windy.com), its operator, and how far away it is, with a link to add your own station. The other cards stay on model estimates. Where there is no such station, everything stays estimated: this is a bonus, not something the page relies on. On a site without its own weather station, the home place works the same way.
- A few station-only items disappear: the Davis chip, the 2-second wind reading, the station's own forecast sentence, the sunshine figure and the software version.

Choosing any point within about 8 km of the station counts as the station itself. For how estimates differ from station readings, see [section 17](#17-station-data-and-estimated-data).

<img src="images/place-london.webp" alt="The dashboard showing London: the status chip in the header says Estimated, with an amber information sign" width="880">

*Another place (central London): **Estimated** in the header; the amber ⓘ explains what that means.*

## 4. Now: current conditions

The large card at the top left shows the weather right now.

<img src="images/now-card.webp" alt="The Now card at night: a large temperature, warning and outlook chips, conditions and High / Low chips over a starry sky and dark fir trees" width="440"> <img src="images/now-card-light.webp" alt="The Now card by day in the light theme: a sunny sky with the sun and a daytime crescent moon, firs and bare trees along the bottom" width="440">

*The Now card on a clear winter evening (dark theme, left) and on a sunny day (light theme, right).*

- **Temperature:** large in the middle.
- **Weather animation:** the card's background shows the current sky, such as sun, cloud, rain, snow, fog, haze, wind or a thunderstorm. It follows the real conditions and the time of day. Each condition has its own colour, so you can tell them apart at a glance: gold sun on blue for sunny (in the dark theme a bright white-gold sun in a blue daytime sky that is lightest near the horizon, a little brighter still on wider screens), grey for overcast, steel blue for rain, violet for a thunderstorm, teal for hail, lavender for snow, indigo for sleet, cyan for freezing rain, milky grey for fog (the fog also drifts in front of the trees and lies thickest along the ground, so the trees fade into it), sand for haze, ochre for dust, orange for heat and indigo for clear nights. A soft shade behind the text side keeps the numbers readable whatever the sky is doing. Clouds, fog, wind streaks, slanting rain and blowing petals or leaves move the way the wind is blowing. Rain and snow follow the measured wind, gusts included: snow floats down in calm air, drifts in a breeze and flies almost sideways in strong gusts. When the wind swings round, they slow down, stop and drift back the other way over about half a minute, rather than flipping at once. A wind wavering around due north or south doesn't swap them back and forth.
  - **Sun and moon:** both follow their real paths across the right-hand part of the card: they rise on the left at the real sunrise or moonrise, climb to the top of the open sky at their highest point of the day (in winter that comes sooner after sunrise, because the real winter sun stays low), and set on the right, sinking below the far ground line and behind the trees, so nothing of them shows once they have set (the other way round south of the equator, as the sky looks there). The sun is dimmer and more orange near the horizon. The moon shows tonight's real phase, and a thin crescent shines bright white at night; when it is up in the daytime only its lit part shows, as in the real sky (in the light theme the lit part is bright white and the rest of the moon shows as a faint grey circle, so the phase is easy to see on the pale sky; it passes behind clouds, like the sun). They pass behind the chips in the Now card, as behind a cloud, but never stand behind a line of text: when a low sun or moon would be hidden by one, it moves a little further along its path, or just above the text, so it stays visible and the text stays readable. The sun also keeps clear of the moon.
  - **Sunrise and sunset:** from about an hour before sunset the horizon behind the trees warms to gold, turns orange-rose as the sun touches it, then violet in the twilight while the stars come out one by one; sunrise is the same in reverse. Clouds, fog and storms hide the colours, as they would in real life.
  - **The landscape along the bottom:** a winter-forest scene, shown all year under the High / Low chips: a misty fir forest in the distance, rolling ground, and at the lower right a group of tall firs with three small broadleaf trees at their feet (a cherry, a Japanese maple and a ginkgo), sized in proportion to the firs and kept under the High / Low chips so they never compete with the weather. On wide screens the tall firs rise into the empty right side of the card; they always stay clear of the card's text, in any language or text size (on phones they are small). The ground follows the weather: a soft shine when it's raining, a silver edge in frost.
  - **The seasons:** the same scene changes with the season at the place shown (reversed south of the equator; within the tropics it always looks like summer):
    - **Spring:** fresh green ground with grass, the cherry in pale sakura blossom with its dark branches showing through, the maple and ginkgo in fresh green, and petals drifting across the card on dry, breezy days.
    - **Summer:** deep green ground with grass, the small trees in full green leaf, a blue-green haze over the distant forest, and on warm, humid, calm nights a few fireflies blinking over the ground at night.
    - **Autumn:** golden-brown ground, the maple deep red, the ginkgo gold and the cherry orange-brown, some distant trees turning amber and red, and leaves blowing across on dry, windy days.
    - **Winter:** bare grey-brown ground and the small trees bare, with frost and snow when they happen.
    To see any season at any time, add `?season=spring` (or `summer`, `autumn`, `winter`) to the page address; the browser-tab icon follows the same setting. With "reduce motion" turned on, there are no petals, leaves or fireflies. The High / Low chips have a solid background so the trees behind them never make their text hard to read.
  - **Snow on the ground**: the ground turns into white drifts that are deeper the more snow is lying, and clumps of snow sit on the firs and along the bare branches of the small trees. The exact depth is in the "Snow on the ground" line. The chips in the Now card also get a solid background then, so the scene behind never makes their text hard to read. Falling snow is denser than rain.
  - **Frost:** when it's at or below freezing (frost, snow, freezing rain, or a temperature of 0 °C / 32 °F or lower), fine ice crystals grow in from the edges of the card, like frost on a window: in uneven patches, thickest in the corners, a little different each time you open the page, and never over the card's text.
  - **Preview the animations:** click the small **preview** button next to the title and pick a look, such as *Heavy rain* or *Blizzard*. The line under the temperature says "(preview)" while one is playing. Choose **Live conditions** to return to the real weather.
- **Conditions now:** a short description of what is happening right now, worked out from the readings, such as "Partly sunny · Windy" or "Light rain · 0.05 in/h". It describes the present, not the forecast; the station's forecast sentence is in **Forecast and radar**. Snow can block the station's rain gauge, so rain or snow also counts when the minute-by-minute forecast (the "Snowing now" chip) or, in Japan, the nearby JMA rain and snow gauges show it falling; the amount per hour is then left out, because only the station's own gauge gives it. On a cold day, for up to a few seconds after the page opens, it shows "—" and an overcast sky while those sources are checked, so it never shows sunshine first and then switches to snow.
- **Feels like:** how warm or cold it feels. It uses wind chill when it is cold and windy, and the heat index when it is hot and humid.
- **Dew point and humidity.**
- **Cloud base:** an estimate of how high the bottom of the clouds is, worked out from the temperature and the dew point (about 400 ft, or 120 m, higher for every 1 °C between them), the same rule the station's CumulusMX software uses. It is most reliable for the puffy fair-weather clouds of a sunny day and is not a measurement; point at it for this explanation. It is shown in feet when wind is in mph, otherwise in metres.
- **Snow on the ground** (only while there is snow): a small line with a snowflake, for example "Snow on the ground 42 cm" (inches with °F). It comes from the nearest Japan Meteorological Agency (JMA) station that measures snow depth; point at it or tap it to see which station, how far away, the new snow in the last 24 hours and the normal depth for today. While snow is lying, the landscape along the bottom of the card turns white, with deeper drifts the more snow is lying (see the weather animation above). Outside Japan the depth comes from other sources: see [Rain and snow](#8-rain-and-snow).
- **High, Low and trend:** today's highest and lowest temperature, and how much the temperature changed **in the last hour** (for example −3.0°/h after a sudden drop). Hover over or tap the trend for this explanation. For a moment after the page opens, before the history has loaded, it shows the station's average change per hour over the last 3 hours instead; the tooltip then says so.

<img src="images/now-card-snow.webp" alt="The Now card with snow on the ground: white drifts, snow on the fir trees and a line saying Snow on the ground 42 cm" width="440">

*With snow lying (here the `?snowdemo=1` preview): the "Snow on the ground" line and a white landscape.*

### Warnings

Official weather warnings and advisories appear as a strip under the temperature:
- **Home station:** warnings come from the Japan Meteorological Agency (JMA). (A station installed outside Japan uses Xweather instead.)
- **Another place:** warnings come from Xweather, for countries it covers. Where no feed exists, the strip says "No warning feed for this country".
- **A place in Japan:** warnings come straight from JMA too, with their official names (for example "Heavy Snow Warning"), and Xweather is the backup. JMA splits some large cities, such as Nagano, into parts; a warning for one part says "only for …".
- **USA:** for a station or a place in the USA or its territories, warnings come straight from the US National Weather Service and are checked every minute. Xweather is the backup.
- **Europe:** where the site has no Xweather key, or Xweather does not answer, warnings come from MeteoAlarm, the shared service of 39 European weather services, and are checked every few minutes. Yellow, orange and red are its three levels. The official text is shown unchanged, in your language when the service provides it, otherwise in English or the country's own language.

Hover over the strip for a quick summary. Click the button on it for the full details. Click outside or press Esc to close them.

If the warning service stops answering, the strip says since when the warnings are not confirmed. It never shows an old "No active warnings" as if it were current.

#### Urgent warnings

When a life-threatening warning is in force at the place shown, a red banner appears above the cards. It says what the danger is, how long it lasts and what to do now. **What to do** opens more advice; **Official page** opens the agency's own page. The arrow in the corner folds the banner to one line, but it can't be closed while the warning is in force. It opens again for a new or stronger warning.

<img src="images/urgent-banner.webp" alt="The red urgent banner for a tornado warning, with the time left and the advice Take shelter now" width="600">

*The urgent banner (a preview, not a real warning).*

- **Japan:** level 4 and 5 warnings.
- **USA:** tornado, extreme wind, tsunami, hurricane (typhoon) and storm surge warnings, and evacuation orders; flash floods and severe thunderstorms only when the National Weather Service marks them as especially dangerous.
- **Elsewhere:** warnings marked "Extreme" or as an emergency. In Europe these are the red warnings. They often come a day ahead: until the warning starts, the banner tells you to prepare.

If the banner turns brown, the warning could not be confirmed for some minutes: treat it as still in force and check local media. **This page only helps while it is open and can't wake you up, so don't rely on it alone:** keep your phone's emergency alerts switched on.

### Outlook chips

A row of chips gives short-term outlooks. They only appear when there is something to show.

| Chip | What it shows |
|---|---|
| **Wildfire** (USA only) | The nearest reported wildfire when one is near the place shown, for example "Wildfire 18 km away · 2,400 acres · 35% contained". It counts fires of 100 acres or more within 50 km, and fires of 10 acres or more, or too new to have a size, within 15 km. Click or tap it for the list, with each fire's direction and last official report, and a link to the official fire and smoke map. Small fires, planned burns, fully contained fires and fires with no official report in the last 7 days are left out. Distances are to where a fire started, so its edge can be closer. The list can be hours behind: always follow your local officials. |
| **Rain** | Whether it is raining now, and whether rain or snow is expected in the next hour or the next few hours. A minute-by-minute forecast is used when rain is near. |
| **Air quality** | The current air quality index and its category. Click or tap it for a map of the area around the place shown (about 240 km across), which fits on the screen without scrolling (on wide screens the key sits beside the map; on phones the key is shorter, and only your current category shows its advice): the colours are the modelled US Air Quality Index, and a key underneath explains each colour in words (Good, Moderate … Hazardous), with its number range and what it means for being outside. Your category is highlighted, a dot marks the place, and a scale bar shows 50 km (or 30 miles). The map is a model estimate refreshed every few hours; each colour is an average over a wide area, so the air right next to a busy road or a fire can be worse than shown. For a place other than the home station, the number on the chip comes from Open-Meteo and the map from Xweather, and the popup says so because the two can differ a little. |
| **Lightning** | The closest lightning strike within 50 km (about 30 miles) in the last 5 minutes. A strike's distance is shown in whole miles or kilometres with its direction, for example "Lightning 13 mi NE"; closer than 1 mile (or 1 km) it says "Lightning under 1 mi" (or "under 1 km"). When there is none, the chip says "No lightning within 50 km", or "within about 30 mi" with miles selected. With a strike it also says how many there were in those 5 minutes, for example "Lightning 13 mi NE · 23 in 5 min" (the tooltip adds how many were cloud-to-ground). It is only checked when thunder is possible. |
| **Lightning totals** (home station only) | From the first strike of the day until midnight: "Lightning: 140 in the last hour · 312 today", or "Lightning today: 312 · last at 15:42" once the last hour was quiet. Strikes within 50 km are counted from checks every 4–5 minutes while thunder is possible (by the page, and by a task on the server while nobody has the page open). Lightning outside those times isn't counted, so the real number can be higher; the tooltip says when counting started. Every strike is also kept for later analysis. **Click or tap this chip (▾) for the strike map:** today's strikes around the station, with the station in the middle, rings at 10, 25 and 50 km (5, 15 and 30 mi with miles), and N, E, S, W. Each dot is one strike at its real distance and direction. Big dots with a ring are from the last 15 minutes, medium dots from the last hour, small grey dots from earlier today, so you can watch a storm move. Solid dots hit the ground; hollow rings stayed in the cloud. Hover over or tap a dot (or use ← → on the map) to see its time, distance and direction. Below the map: strikes per hour, a key, and a summary (total, closest strike, busiest hour). Close it with ✕, Esc or a click outside. **Past lightning:** the buttons at the top switch between **Today**, **Yesterday**, **7 days**, **30 days** and a **Calendar**. The calendar shows one month (‹ › for other months); days with lightning are shaded orange (darker = more) and show their number of strikes. Tap a day to see its map (‹ › then step to the day before or after), or **Show the whole month on the map**. On past periods the dots are coloured by time, from blue-violet (earliest) through cyan and green to yellow (latest), so you can see which way a storm went. With more than 1,500 strikes the map switches to a **density** view: 2.5 km (1.5 mi) squares, darker or brighter the more strikes fell there (the key gives the numbers); **Dots \| Density** switches back when possible. Hover over or tap a square for its count. **▶ Replay** plays the period in about 20 seconds: each strike appears large and then shrinks, so you watch the storm move; drag the slider to jump to any time. The summary adds a small direction chart (where most strikes were), how many fell within each ring, and on a single day which way the storm moved. A note says how complete the log is: before the every-minute task was set up, strikes were only counted while someone had the page open, and the note also says if the task wasn't running for part of the period. The map's background shows the coastline (blue), prefecture or state borders (dashed) and towns, in your language where OpenStreetMap has the name ("Map data © OpenStreetMap contributors"). |
| **Roads** | A road-surface forecast (dry, wet, snow, ice and so on). Home station only, and only on cold or wintry days: at 6 °C (43 °F) or colder, with snow, sleet or freezing rain in the next 12 hours, a JMA winter advisory, or after the last forecast showed slippery roads or a road surface of 3 °C or colder. On mild days the chip is not shown (and no road forecast is requested, which saves Xweather allowance). Click or tap the chip for the next 24 hours: a coloured strip of the road surface hour by hour, the surface temperature line with the freezing point marked, and a key; point at the strip (or tap it, or use the arrow keys) to read any hour. At a station in Japan it also links to JMA's snow depth and snowfall map. There is no road-conditions map: no service offers one for Japan. |
| **Meteor shower** | At night, while a meteor shower is active at the place shown and can be seen from that hemisphere, for example "Geminids meteor shower tonight · ~9/h" or "… peaks tonight". The number is a rough count per hour from a dark place, lower away from the peak night. Point at it for the moon's brightness, whether clouds are in the way and the shower's own tips. On clear nights, a shooting star now and then crosses the card's sky as well. |

<img src="images/air-quality-map.webp" alt="The air quality popup: a map around the station coloured by air quality, with a key from Good to Hazardous" width="600">

*The air quality map, opened from the Air quality chip.*

<img src="images/road-popup.webp" alt="The road popup: a strip coloured by the road surface for the next 24 hours and a line for the road surface temperature" width="360"> <img src="images/lightning-map.webp" alt="The strike map for one day: dots around the station by distance and direction, strikes per hour, and a summary" width="360">

*Left: the road forecast for the next 24 hours, from the Roads chip. Right: the strike map for a past day, opened from the calendar.*

## 5. Forecast and radar

- **Station forecast:** a sentence from the weather station's own forecast. Home station only.
- **Hourly / 5 days / 2 weeks:** the switch at the top right (beside the station's forecast sentence, or on the title line for another place) chooses the view. The page always opens on **5 days**.
- **Hourly:** the rest of today and the next two whole days as one chart (so there are always three day buttons, even just after midnight), a day at a time on a computer (about 8 hours at a time on a phone). The radar is hidden in this view and the chart uses its space.
  - **Top:** the temperature line. **Middle:** bars for the chance of rain or snow, only when there is a chance. The bar's **height** is the chance; its **pattern** shows the type (rain plain blue, drizzle dotted, snow white with small snowflakes down its middle (with a grey outline in the light theme), sleet or wintry mix striped, freezing rain icy with an outline, thunderstorm with a small lightning flash, hail with pellets); its **shade** shows how much (paler = light, darker = heavy). The key lists only the types in view. **Bottom:** wind (solid) and gusts (dashed), with the wind speed and its unit (for example "10 mph") and a small arrow every 3 hours pointing the way the wind blows.
  - Night is shaded, and sunrise and sunset are marked with their times. The first hour is labelled **Now**.
  - **Moving around:** **Today / Tomorrow / …** jump to a day, and the day you are looking at stays highlighted. You can also swipe or scroll sideways.
  - **Reading an hour:** hover over it (or tap it on a phone) and its weather, temperature, chance of rain, amount and wind appear at the top right. Tap again to let go. With the keyboard: click the chart, then use ← → (Home / End for the first and last hour, Esc to clear).
- **5-day forecast:** one tile per day, showing an icon, the high and low, and the chance of rain or snow.
- **2-week forecast:** 14 tiles in two rows of seven, one week per row, with the day and date, icon, high and low, the weather in words, the chance of rain or snow, and the expected amount. The radar is hidden in this view (it shows what is happening now, not in two weeks; switch back to **5 days** to see it), and the tiles use its space, so the card keeps the same size. When you open a day's hours here, week 2 folds away until you close them. On a phone it becomes a list, one line per day, with a coloured bar from the day's low to its high, so you can compare days at a glance. The second week is shown slightly faded under "Week 2 · less certain": forecasts that far ahead often change.
  - Hover over a tile for details: the weather in words, chance of precipitation, amounts and snowfall.
  - **Click a day to see its hours** (the first three days, marked with a small arrow). An hour-by-hour chart of that day opens over the radar, in the same style as the **Hourly** view: temperature, chance of rain or snow, wind with direction arrows, night shading and sunrise/sunset. Hover over (or tap) an hour to read its values above the chart. Close it with ✕, by clicking the day again, or with Esc.
- **Radar:** where it is raining or snowing now, with the place shown marked on the map. Rain is green (yellow and red when heavy), snow is blue and a mix of both is pink. A new picture comes every 10 minutes. Press ▶ to play the last 2 hours, or move the time bar to look at one moment; **+** and **−** change the size of the area. Town names are in the language you chose. The map can't be dragged: if you try, a link to the same area on Windy.com appears. If a moving map from Windy.com is shown instead, the site has no Xweather key or has used up its radar pictures for the day.

<img src="images/forecast-5days.webp" alt="The Forecast card in the 5 days view: five day tiles above the radar map" width="440"> <img src="images/forecast-hourly.webp" alt="The Forecast card in the Hourly view: temperature line, rain or snow chance bars and wind along the bottom" width="440">

*Left: **5 days** with the radar. Right: **Hourly**.*

<img src="images/forecast-2weeks.webp" alt="The Forecast card in the 2 weeks view: two rows of seven day tiles, the second row under Week 2 less certain" width="440">

***2 weeks**: the second week has dashed outlines because it is less certain.*

## 6. Wind

The wind card has two compass styles. Use the **Modern** / **Simple** switch at the top right of the card to choose one; the chosen style is highlighted. Your choice is remembered.

<img src="images/wind-modern.webp" alt="The Wind card in the Modern style: speed in the middle of the dial, a triangle on the ring, Gust and Average below" width="300"> <img src="images/wind-simple.webp" alt="The Wind card in the Simple style: a needle on the dial, Now, Average and Gust below" width="300">

*Left: Modern style. Right: Simple style.*

Both share the same dial: a ring of tick marks (every 5°, longer every 30°, longest at the four main points), with N (in red), E, S and W and the smaller NE, SE, SW and NW inside the ring. At the home station a soft band on the ring shows how far the wind direction has swung in the last 10 minutes: narrow when the wind is steady, wide when it keeps shifting (point at it for the exact range). It is brightest where the wind mostly came from in those 10 minutes and fades towards both ends, and it takes the same colour as the wind speed: blue for light wind, then green, yellow, orange and red as it gets stronger. It is hidden when the air is calm, and for other places, which have no such reading.

### Modern style

- **Centre of the compass:** the current wind speed in large figures, coloured by strength, with the unit and the wind direction underneath, as a compass point and in degrees (e.g. "NW 309°").
- **Triangle on the ring:** points the way the wind is blowing, from the edge towards the centre. It moves smoothly when the direction changes, and leaves a short fading trail.
- **Under the compass:** **Gust**, **Average** and **Wind chill**.
  - Wind chill shows how cold the air feels in the wind.
  - It only appears when the air is 10 °C (50 °F) or colder and there is some wind (about 5 km/h / 3 mph or more), because that is the only time it means anything. Otherwise the box is hidden.

### Simple style

- A needle points to where the wind is coming from, with a dot on the ring.
- Under the compass: **Now** (updated every 2 seconds at the home station), **Average** and **Gust**, plus the current wind direction as a compass point and in degrees (e.g. "NW • 315°"), next to the Beaufort force. Both styles keep the card the same height, so switching between them doesn't move the page.

### In both styles

- **Colours:** wind speeds are coloured by strength: blue (light), green, yellow, orange, red (gale or stronger).
- **Peak gust today:** the strongest gust since midnight and the time it happened.
- **Wind run today:** how far the wind has "travelled" today (average speed × time).
- **Beaufort:** the Beaufort force number and its name, such as "4 · Moderate breeze", based on the average wind.

## 7. Barometer

<img src="images/barometer.webp" alt="The Barometer card: 995.6 hPa with a yellow Falling badge (−6.4 in 3 h), a graph of the last 12 hours, the 12 h low and high, and the Past 12 months bar from 989.5 (2 May) to 1034.2 (2 Dec) with today's range in blue and a line labelled Now 995.6" width="300">

*The barometer with its 12-hour graph and the past-12-months bar, on a day of quickly falling pressure.*

- **Air pressure:** the current pressure. Beside it a trend word (*Rising*, *Steady* or *Falling*) with an arrow, and under them how much the pressure changed over the last 3 hours, for example "+0.04 in 3 h" (forecasters use this 3-hour change). Steady means less than about 0.5 hPa (0.015 inHg) in 3 hours. The trend is shown as a badge: tinted in the accent colour while rising, and yellow when the pressure is falling quickly (3.6 hPa, about 0.11 inHg, or more in 3 hours), which often comes before stormy weather.
- **Graph of the last 12 hours:** it fills the card. A dotted line marks 3 hours ago, where the change above is measured from.
- **12 h low and 12 h high** under the graph.
- **Past 12 months** (home station only): a bar from the lowest to the highest pressure of the past 12 months, with *Low* and *High*, the value and the date under its ends. The grey bar is the 12-month range; the thin blue strip inside it is today's range and the upright line labelled *Now* (with its reading) is the pressure now, so you can see at a glance whether today's pressure is unusually high or low. Near either end the strip says *Near the high* or *Near the low*; when today goes past the 12-month high or low it says *New high today* or *New low today* in a badge, and that end's date becomes "Today". Point at or tap the bar for an explanation. It isn't shown for other places, because the weather model has no pressure history.
- **What it means:** falling pressure often means unsettled weather is coming, and rising pressure often means it is clearing.

## 8. Rain and snow

<img src="images/rain.webp" alt="The Rain card on an ordinary day: today's rain, rate, month and year totals and a bar for each of the last 7 days" width="300"> <img src="images/rain-snow.webp" alt="The same card in winter, with the Rain | Snow switch on Snow: a Gauge may be blocked by snow note, the snow depth, new snow and a bar for each hour" width="300">

*Left: an ordinary day, when the card is simply called "Rain". Right: in winter with snow lying (the `?snowdemo=1` preview).*

- **Today:** the rain since midnight.
- **Rate:** how hard it is raining now, per hour.
- **Peak rate today:** the heaviest rate today, and when.
- **This month and this year:** rain totals.
- **Last 7 days:** one bar for each of the last seven days (today on the right, in bold), so you can see at a glance whether it has been a wet or dry week, with the week's total above. A dry day shows a faint line. Point at a bar for its date and amount. On a narrow screen with large text the day names shorten to one letter.
- **Rain | Snow:** while there is snow, the card is called "Rain & snow" and has this switch at the top right, like Modern | Simple on the wind card. It opens on Snow while snow is lying on the ground, otherwise on Rain. Your own choice is remembered in this browser. The card keeps the same height on both sides.
- **Gauge may be blocked by snow** (home station in Japan): a station rain gauge clogs with snow and then reads too little. The nearby JMA rain gauge is heated, so it melts the snow and keeps counting. When it measured clearly more than ours today (at least 1 mm, and ours under half of it) while it is snowy or near freezing, an amber note says so and gives JMA's figure. Point at it or tap it for both numbers. It never claims for certain that the gauge is blocked: a local shower can also cause a difference.
- **Snow** (in Japan, only in winter while there is snow): from JMA's nearest snow-measuring station. For another place in Japan it is the JMA snow gauge that fits best: within 25 km and at most 300 m higher or lower. When the gauge is 50 m or more higher or lower than the place, the small line says so, because snow depth changes quickly with height. Where no gauge is near enough, nothing is shown. The gauge warning, "JMA gauge today" and the winter totals are only for the home station.
  - **On the ground:** the snow depth now, and how much it changed over 24 hours (▲ deeper, ▼ less).
  - **New snow, last 24 h** and **Deepest today.**
  - **Normal for today:** the long-term average depth for this date, and today's depth as a percentage of it.
  - **JMA gauge today:** today's rain and melted snow at the heated JMA rain gauge. The line is left out while the amber note above already gives the same figure.
  - **New snow per hour:** one bar for each of the last 24 hours. When no new snow fell, the bars show the snow depth instead.
  - The small line underneath names the stations, their distance and when JMA last updated, and the station's deepest snow on record (up to last winter).
- **Snow in other countries:** the same card and the same "Snow on the ground" line, with the rows that the source offers.
  - **USA:** the nearest suitable station of the weather service, the mountain snow network or a volunteer observer. Most of them measure once a day, in the morning, so the line underneath gives the day of the reading.
  - **Canada:** the nearest suitable automatic station of Environment and Climate Change Canada, updated every hour.
  - **Switzerland:** SLF, the Swiss snow and avalanche institute: observers in and above the villages (once a day, about 7 am) and automatic stations in the mountains (every hour).
  - **Sweden:** SMHI, the Swedish weather service, once a day in the morning.
  - **Finland:** the Finnish Meteorological Institute, every hour.
  - In all five countries, a station counts when it is within 25 km and at most 300 m higher or lower. Snow depth can differ a lot within one town, so treat it as a guide.
  - **Everywhere else**, and where no station is near enough: an **estimate** from weather models, marked with **~** (for example "~38 cm"). In hilly country, or when the models disagree, no figure is shown, because a wrong one would be worse than none.
  - The Snow tab in Last 24 hours appears where there are hourly figures: in Japan, in Finland, at the automatic Swiss stations and for estimates.

## 9. Sun and UV

<img src="images/sun-uv.webp" alt="The Sun and UV card: UV index with its coloured bar, today's sunlight curve and today's sunshine" width="300">

*UV index, today's sunlight curve, solar radiation and today's sunshine.*

- **UV index:** with a bar coloured by level (Low green, Moderate yellow, High orange, Very high red, Extreme purple) and the level's name, plus today's peak. The level's name sits in a badge of the same colour.
- **Sunlight today:** a gold curve of today's solar radiation from midnight to midnight, with a dot at the moment now. A smooth hill means a clear day, a jagged or low one a cloudy day. Point at it or tap it for this explanation.
- **Solar radiation:** in W/m², with today's peak and the **theoretical maximum**. That is the most sunshine possible at this moment on a perfectly clear day. Comparing the two shows how much cloud is blocking the sun.
- **Sunshine today:** in hours and minutes (home station only). Beside it, whether there has been more (▲) or less (▼) sunshine than **yesterday at the same time of day**, so a morning is never compared with yesterday's whole day; within 5 minutes it says "About the same". Hover over it or tap it to see yesterday's total by this time and for the whole day.

## 10. Astronomy and space

<img src="images/astronomy.webp" alt="The Astronomy card: the sky chart with the sun and moon curves, sunrise, sunset and day length, the moon picture and chips" width="600">

*The sky chart (sun in yellow, moon in white) and the moon.*

- **Sky chart:** shows how high the sun and moon are in the sky across today, from midnight (left) to midnight (right).
  - **Colours:** the **yellow** line is the sun and the **white** line is the moon.
  - **Horizon:** the solid grey line across the middle is the horizon. Above it the sun or moon is up. Below it (dashed, on the darker band) it has set.
  - **Now:** the dots show where each one is right now. A dot below the horizon is faded. While the sun is up, its dot gently pulses, like the Live dot; it stops after sunset. The moon's dot never pulses.
  - **Seasons:** the sun's curve is low in winter and high in summer.
  - **Help:** hover over or tap the chart for a reminder of what it shows.
  - Sunrise and sunset times sit underneath, at either end. Hover over them for explanations.
  - Day length is shown in the middle, with how it changed since yesterday. Hover over it for the time of solar noon.
  - Close to the poles, where the sun can stay up or down all day, the card says **Midnight sun** or **Polar night** instead, with the date of the next sunset or sunrise.
- **Moon:**
  - **Picture:** the current phase, with its name and the percentage lit. A thin crescent is drawn bright white with a crisp edge, as it shines in the real night sky (in the light theme the moon has a thin grey outline, so the bright crescent and the full moon stand out on the white card). For places in the southern hemisphere the picture is turned the way it looks there.
  - **Times:** moonrise and moonset.
  - **More:** hover over the moon for its age and what the phase means.
- **Tides** (only for a place you picked that lies within about 25 km of the sea; never for the home station):
  - **Headline:** whether the water is rising or falling, and the time and height of the next high or low tide, for example "Rising, high tide at 14:32 (1.2 m)". Heights are in feet when the temperature is in °F.
  - **Chart:** today's tide from midnight to midnight (the same times as the sky chart above it). Each high and low tide is marked with its time and height; the dot is now. Point at the chart or tap it for a short explanation.
  - **Where it comes from**, written under the chart: in Japan the nearest JMA tide station (tide tables), in the USA the nearest NOAA tide station (official predictions), and anywhere else an estimate from Open-Meteo's ocean model, which is fine for planning a walk on the beach but **not for navigation**. Official stations are used when one is within 25 km; the model only reaches places within roughly 10 to 25 km of the coast, so further inland the section stays hidden.
  - **Heights:** from a station they are measured from the usual low-water level; from the model they are measured from mean sea level, so low tides show below zero.
  - **Spring and neap tides:** about 1 to 2 days after a new or full moon the note "Spring tides" means a bigger difference between high and low than usual; after a half moon, "Neap tides" means a smaller one.
  - Places where the tide hardly rises or falls (less than about 10 cm, as in the Baltic Sea) show no tides. The site owner can switch tides off in the admin area.
- **Aurora chip:** the chance of seeing the northern or southern lights from the place shown, based on NOAA's space-weather activity (the Kp index, checked every 15 minutes). Hover over it for advice.
- **Meteors chip:** which meteor showers are active or coming soon, and when they peak. Hover over it for details. The dates are approximate.
- **Eclipses** (for the home station and any place you picked):
  - **Eclipse chip:** when an eclipse of the moon or the sun can be seen from the place shown within the next 12 months, a chip names it, for example "Next eclipse: Total lunar eclipse, Mon, 1 Jan 2029" or "Next eclipse: Partial solar eclipse, Sun, 2 Sep 2035 (88%)" (the share of the sun covered there). Point at it for the timetable in local time (start, partial phase, totality, greatest eclipse, end), how high the moon or sun will be, whether it rises or sets during the eclipse, and what to expect. In the last two days before the eclipse it also says what the forecast expects for clouds that day.
  - Only eclipses you can actually see from that place are listed: the moon or sun must be above the horizon at the time. Very faint penumbral lunar eclipses (when the moon only brushes the edge of Earth's outer shadow) are left out because they can't be noticed.
  - **Preview:** press the chip to watch the coming eclipse replayed in about 10 seconds in the moon picture, with the time running underneath. Press it again, the Stop button or Esc to stop.
  - **During an eclipse** (while the moon or sun is above the horizon): a box above the moon picture names it ("Total lunar eclipse") with a line that updates as it goes, for example "Totality until 02:27: the moon glows copper red" or "84% of the sun covered · greatest at 10:09". The picture shows what is happening: Earth's shadow moving across the moon, which turns **copper red** during totality (a "blood moon"; the real shade changes from one eclipse to the next and can't be predicted), or the sun with the moon in front of it, a "ring of fire" for an annular eclipse, or the corona during totality. The sky chart marks the eclipse's time on the moon or sun line. **Replay** shows the whole eclipse again in 10 seconds.
  - **The Now card's sky joins in:** the moon turns red there too, and during a solar eclipse the sun has the same bite taken out of it; near totality the sky darkens and stars come out.
  - **Safety:** during a solar eclipse the box always says never to look at the sun without proper eclipse glasses. A lunar eclipse is safe to watch with the naked eye.
  - With "reduce motion" switched on in your device, replays move in a few still steps instead of smoothly.
  - Times are worked out on the page from NASA's eclipse predictions (Fred Espenak, NASA's GSFC): lunar eclipse times to the minute, solar eclipse times for the exact place to within about a minute. No outside service is asked.
  - **To see what it looks like at any time**, add `?eclipse=lunar` or `?eclipse=solar` to the page address (or `?eclipse=2035-09-02` for a particular eclipse's date): the next eclipse of that kind that can be seen from the place shown plays as if it were happening now, 60 times faster, in the card and in the Now card's sky. Remove it from the address to go back to normal.

## 11. Last 24 hours

<img src="images/last-24-hours.webp" alt="The Last 24 hours card: tabs, a temperature graph and the zoom buttons and strip under it" width="600">

*The Last 24 hours card with its tabs, quick-zoom buttons and zoom strip.*

Line graphs of the last 24 hours. Use the tabs to switch between **Temp**, **Pressure**, **Wind**, **Rain**, **Snow** (only while there is snow), **Solar / UV**, **Humidity** and **Cloud base** (the estimated cloud base, worked out from each logged temperature and humidity, as in the Now card). Move the mouse (or your finger) along a graph to read the value at any time. Graphs with more than one line have a small key above them.

- **Wind:** the gust (yellow) and average (blue) speeds. The small white arrows along the top show the main wind direction for each part of the graph, pointing the way the wind is blowing (an arrow pointing down-right means a north-west wind). There are never more than 12, however far you zoom in; calm spells get no arrow. The station records one direction, so the arrows apply to both lines. The readout also names the direction, for example "From NW".
- **Rain:** the line is the rain so far today (it starts again at midnight); the shaded area is the **rain rate**, how hard it was raining, in mm/h or in/h, read on the scale on the right.
- **Snow:** the shaded area is the snow depth at the JMA station (left scale); the blue line is the new snow per hour (right scale). JMA reports snow once an hour, so this graph has one point per hour.
- **Solar / UV:** the shaded area is the sunshine strength (W/m², left scale); the purple line is the **UV index** (right scale, whole numbers).

**Zooming in for more detail.** The big graph can show just part of the day, and its scale adjusts so small changes become visible. When zoomed in to 6 hours or less, each logged reading is marked with a dot.

- **Quick zoom:** tap **24 h**, **12 h**, **6 h**, **3 h** or **1 h** under the graph to see the latest hours. For another place, whose readings are hourly, the shortest is 6 h.
- **Zoom strip:** the thin strip under the graph shows the whole day in miniature, with the part being shown highlighted in blue.
  - Drag the blue window to move along the day.
  - Drag its left or right edge to show more or less time.
  - Tap anywhere on the strip to jump there.
- **Keyboard:** click the strip, or Tab to it, then:
  - ← and → move the window
  - ↑ zooms in, ↓ zooms out
  - Home goes to the start of the day, End to the latest reading
- **Time label:** the label next to the buttons shows the times being displayed, or "Whole day".
- **Live updates:** while the window includes the latest reading, it moves along as new readings arrive. If you have moved back in time, it stays where you put it.

## 12. Wind rose

<img src="images/wind-rose.webp" alt="The Wind rose card: spokes coloured by speed band around a calm share in the centre, with tabs and a legend" width="600">

*The wind rose: longer spokes mean the wind came from there more often.*

A wind rose shows **where the wind has blown from**, and how strongly.

- **How to read it:** each spoke points to a direction. The longer the spoke, the more often the wind came from there. The colours show speed bands; see the legend underneath.
- **Tabs:** **Today**, **7 days**, **30 days**, **60 days**, **90 days**, **12 months** and **Selected period**. Selected period lets you choose your own dates from a calendar.
- **Calm:** the number in the centre is the share of the time there was no wind at all.
- **Today:** like the other tabs, Today shows the speed colours and the calm share. At the station it counts every reading since midnight. For another place it counts the weather model's hours so far today. If those readings can't be fetched, Today shows the station's own simple rose instead, without speeds.

## 13. Local airport information

<img src="images/airport.webp" alt="The Local airport information card: METAR and TAF reports in code and in plain words, the delay outlook and the runway estimate" width="600">

*The airport card with the current report (METAR) and forecast (TAF).*

This card shows aviation weather reports for an airport, explained in plain language. The home airport is **Odate–Noshiro (RJSR)**.

- **METAR (current report) and TAF (forecast):**
  - Both are shown as the original coded text and decoded into everyday words, with how old each report is.
  - **Cloud base estimate:** when the airport reports how high its clouds are, a line under them shows the cloud base estimated at the station (or the place you are looking at) from its temperature and dew point, with the distance to the airport, so you can compare the two. It is left out when the airport is more than 50 km away, where the skies aren't comparable. The airport's cloud heights are measured; the estimate is not.
  - **Forecast in plain language** opens an easy-to-read version of the TAF.
  - An airport that issues no TAF of its own uses one from the nearest airport that does.
- **"Weather may cause delays":**
  - An outlook of *Unlikely*, *Possible* or *Likely*, based only on the weather (fog, low cloud, strong crosswind, snow, ice, thunderstorms).
  - It is not a report of actual flight delays.
- **Estimated runway direction:** which way planes are probably landing and taking off, based on the wind. It is only an estimate; no public feed gives the runway in use.
- **Other airports:**
  - Type an ICAO code (e.g. *RJTT*), an IATA code (e.g. *HND*) or a name in the search box.
  - The page remembers your choice. **Back to RJSR** returns to the home airport.
  - When you view another place, the card opens on the nearest reporting airport.
- **Night-time:**
  - Small airports stop reporting overnight. The card then says the airport is closed overnight and when the next report is expected.
  - If a report is overdue during normal hours, the card says so and offers the nearest airport that is still reporting.

## 14. History and comparison

Charts of the station's past weather.

<img src="images/history.webp" alt="The History and comparison card: a bar for each day's temperature range with last year's as outlined bars behind, and the summary under it" width="880">

*Last 30 days compared with the same days last year: the solid bars are this year, the outlined bars last year.*

1. **Choose a period:** last 30 days, last 60 days, last 90 days, year to date, last 12 months, last 5 years, all time, or **Custom range…** with a calendar.
2. **Choose a comparison:** none, the **same period last year**, or the **previous N days** (the same number of days just before the period: with "Last 30 days" from 4 Nov to 3 Dec, that is 5 Oct to 3 Nov). Each day is paired with its own comparison day: 12 Nov with 12 Nov last year, or with 13 Oct for the previous 30 days. Note that comparing with the days just before is affected by the season (November is naturally colder than October); "same period last year" compares like with like. Today is left out until its daily summary is saved at midnight.
3. **Choose what to show with the tabs:**
   - **Temp range:** each day's (or month's) low to high as a bar. The comparison is the hollow outlined bar behind it, so you can see at a glance whether this period ran warmer or colder.
   - **Rain:** each day's (or month's) rain as a bar, with the comparison's same day as the outlined bar behind it. Point at a day to read it; the reading also gives the running total so far in both periods.
   - **Peak gust:** each day's strongest gust, the same way.
   - **Sunshine** (home station only) and **Wind run:** the same way as rain: bars, with the running totals in the reading.
   - **Pressure** (home station only): each day's (or month's) lowest to highest pressure as a bar, with the comparison as the outlined bar behind it, like Temp range.
4. **Read any day:** point at the chart, tap it, or click it and use the arrow keys (Home and End jump to the ends, Esc clears). The line above the chart shows that day's values and the comparison day's, named by its own date, for example "Thu 12 Nov · 32.1–50.5 °F · 12 Nov 2025: 36.7–54.0 °F" or "… · 13 Oct: 48.7–80.0 °F". For long periods each bar is a month.

5. **Open a day hour by hour:** in the daily views (last 30, 60 or 90 days, or a custom range up to about 200 days), click or tap a day's bar (or press Enter on the picked day). The chart changes to that day from midnight to midnight, compared with the comparison day (for example the same date last year):
   - **Temp range:** the temperature through the day; the solid line is the chosen day and the dashed grey line the comparison day, with both days' highs and lows marked (filled dots for the chosen day, hollow dots for the comparison day; on phones only the chosen day's numbers are written on the chart, and the comparison day's are in the summary below).
   - **Rain, Sunshine, Wind run:** how the total built up through the day, so you can see when it rained or the sun shone.
   - **Peak gust:** the gusts through the day.
   - **Pressure:** the pressure through the day.
   The **‹ ›** buttons either side of the date step to the day before or after (the comparison day moves along too, and a reading you have picked stays at the same time of day); Page Up and Page Down do the same from the keyboard. They stay within the chosen period, and the arrow is greyed out at its first or last day. **Back** then returns to the period with the day you ended on marked.
   Point at it or use the arrow keys to read both days at any time of day. You can switch tabs and stay on the same day. The summary below shows that day against the comparison day. To go back, click or tap the chart again, press **Back to …** or press Esc. With a mouse or keyboard the day you looked at stays marked; on a touch screen nothing stays selected, so you can scroll on straight away. At the home station the day has a reading every 5 or 10 minutes; for other places the model gives one an hour.

<img src="images/history-day.webp" alt="One day opened hour by hour: the chosen day as a solid line and the same date last year as a dashed line, with highs and lows marked" width="880">

*One day opened hour by hour, compared with the same date last year.*

The key under the chart says which dates each colour or line covers. The scale shows round numbers with the unit at the top.

**Summary:** a list under the chart gives the period's average temperature, highest, lowest, rain total, sunshine and peak gust, each with a plain comparison such as "1.9° warmer", "27% drier" or "About the same" (orange = warmer, blue = colder or wetter, amber = drier). At the home station the list also gives the **average pressure** (the middle of each day's high and low), for example "2.7 hPa higher"; higher pressure on average usually means more settled weather.

### Climate reports

<img src="images/climate-reports.webp" alt="A climate report: November 2026 day by day, with the month’s average, extremes, rain, sunshine and strongest gust at the top" width="880">

*A climate report: November 2026 day by day, with the month’s average, extremes, rain, sunshine and strongest gust at the top.*

The **Climate reports** button at the top of this card (home station only) opens a page with the station's record as tables:

- **Month** shows every day: average, highest and lowest temperature with the times, rain, sunshine, wind and the strongest gust. **Year** shows every month the same way; click a month to open it. The best values of the period are marked.
- Choose with the list and **Show**, or step with **‹ ›**. °C/°F and the wind unit follow the weather page and can be changed here too.
- **Degree days** show how much heating or cooling the weather called for: each day adds the degrees its average was below (heating) or above (cooling) 18.3 °C (65 °F).
- **Print** puts a month or a year on one A4 sheet. **Download as text** saves the classic plain-text climate summary (always in English), the layout many weather programs use.
- Today is added after midnight.

## 15. Totals, records and average year

<img src="images/records.webp" alt="The Totals and records card: Rain, Sunshine and Records panels side by side" width="880">

*The three panels: Rain, Sunshine and Records.*

Three panels summarising the long-term record. The title says "Totals & records" until an average year exists, then "Totals, records & average year".

- **Rain:** rain this month and this year; **wet days this year** (days with at least 0.01 in / 0.3 mm); **last rain** ("Today", "Yesterday" or "12 days ago", with that day's amount); and **by this date last year**, the rain on the same days of last year's month (for example 1–3 Dec last year when it is 3 Dec), so you can compare this month so far. Point at or tap that label to see which days are compared; it is left out when last year has no complete record for those days. In winter (home station in Japan) two more rows appear: **Snowfall this winter**, the new snow added up hour by hour since the winter began (JMA counts a winter from 1 August), and **Deepest this winter** with its date. Point at or tap "Snowfall this winter" to see the station and the day counting started; the site only counts from the day it started keeping the snow log. Once an average year exists, a blue bar shows this year's rain so far as a share of an average year's (for example "80% of an average year's rain"). The small white mark on the bar shows how much of the year has passed: a bar reaching past the mark means wetter than usual so far, a bar short of it drier. Point at or tap the bar for this explanation. Below it: the average year's rain and its number of wet days.
- **Sunshine:** this month and this year, the **daily average this month** (completed days only, so this morning doesn't drag it down), the **sunniest day** on record with its date, and **by this date last year**, plus a yellow bar like the rain one once an average year exists (home station only). Sunshine is shown in hours and minutes ("61 h 12 min"); yearly totals in whole hours.
- **Records:** hottest day, coldest day, highest gust and wettest day, each with its date (the year is added when it isn't this year), plus the average temperature of an average year. At the home station there is also **Most lightning**: the day with the most lightning strikes in the log and how many. Click or tap its name (⚡, underlined) to open the strike map on that day. The line at the bottom says when the records start ("Records since …") and which years the averages cover. At the home station it also lists the **highest and lowest pressure** on record, with their dates.
- **Average year:** the averages come from every complete calendar year on record. Until there is one, the panel says "Averages appear after the first full calendar year of records." With only one or two complete years, an "average" would really be just one year, so the card compares with the newest complete year by name instead ("Total in 2026", "85% of 2026's rain", title "Totals, records & 2026") and says "Averages start once 3 full years are recorded." From three complete years on it shows the real average year.
- On a phone the three panels sit one under the other. For another place (no sunshine data), the Rain and Records panels share the width.
- **For another place,** the records come from a historical weather model. The card says how far back they go ("records since …"). More past years are added over time.

## 16. Footer: updates, credits and privacy

- **About this station:** one line saying what the page shows and where the station is (at the home station only).
- **Updated:** when the latest reading arrived, and the version of the station software.
- **Send feedback:** opens a small form to tell the site owner about something that doesn't look right, an idea, or a translation that could be better. Choose what it is about, write your message (up to 1,000 characters) and, only if you would like a reply, your email address, then press **Send**. The message goes only to the site owner, who reads it in the site's admin area; it is not sent to any other company. With it go the page's language, the place shown and your browser's name, nothing else. You can send a few messages a day. Close the form with ✕, Esc or a click outside it: what you typed stays until it has been sent. (The owner can switch the form off; the link is then gone.)
- **Add to Home Screen** (iPhone and iPad only): the steps for [putting the page on your home screen](#add-to-home-screen).
- **Alerts** (when the site owner offers them): the same window as the **Alerts** button in the header; see [Alerts on your phone, tablet or computer](#alerts).
- **Data credits:** links to every data source used by the page:
  - the Davis station and CumulusMX
  - Xweather and Open-Meteo (when the site owner has chosen one weather model for the home forecast, such as JMA or ECMWF, the footer names it)
  - JMA (warnings and AMeDAS snow depth in Japan, and the heated rain gauge at the home station, processed by this site) and USGS
  - EUMETNET – MeteoAlarm: warnings in Europe
  - US National Interagency Fire Center: wildfires in the USA
  - ACIS (NOAA Regional Climate Centers): snow depth in the USA, and Environment and Climate Change Canada: snow depth in Canada (each named only while its figure is shown)
  - WSL Institute for Snow and Avalanche Research SLF (Switzerland), SMHI (Sweden) and the Finnish Meteorological Institute: snow depth, processed by this site (each named only while its figure is shown)
  - aviationweather.gov and OurAirports
  - NOAA SWPC, Windy.com and OpenStreetMap
- **Privacy:**
  - **Full details:** **Privacy and your data** at the bottom of the page says who runs the site, what is stored, why and for how long, and what rights you have.
  - **No tracking:** the site sets no cookies and does no tracking.
  - **Your settings stay in your browser:** your units, language, theme, compass style, chosen and saved places and chosen airport are stored only in your own browser, never on the server.
  - **Locations are rounded:** any location is rounded (to about 1–10 km) before a weather service is asked, so your exact position is never sent or stored.
  - **Abuse protection:** to prevent abuse, a scrambled form of your internet address is kept for one day.
  - **Anonymous page counts:** the site owner sees how many times the page was viewed each day, and daily totals of a few choices (language, units, theme, phone or computer, the place looked at, the country and the site that linked here). Nothing that identifies you is kept, and nothing at all is counted if your browser asks not to be tracked (Do Not Track or Global Privacy Control). If part of the page fails in your browser, the error message and the browser's name are sent so it can be fixed.
  - **Feedback:** if you send feedback, your message (and your email address, if you give one) is kept for at most 12 months.
  - **Alerts:** only if you switch them on, this site keeps the address your browser gives it for notifications, two keys that encrypt them, your choices, and which alerts were sent and arrived. No name, email address or position. The messages travel through the push service of your browser's maker (Apple, Google, Mozilla or Microsoft), which can't read them. Switching alerts off deletes all of it, and so does a year without opening the page.
  - **Windy:** if the radar map comes from Windy.com, a separate service, it loads only after you press **Show the map**. Windy then sees your internet address and may store data in your browser.

## 17. Station data and estimated data

| | Home station (Fujisato) | Any other place |
|---|---|---|
| Current readings | Measured by a real weather station, every few seconds | Estimated by a weather model (Open-Meteo), updated about every 10 minutes |
| 2-second "Now" wind | Yes (Simple compass) | No |
| History and records | Station's own records | Historical model data (ERA5), smoother than real measurements |
| Sunshine hours | Yes | Not shown (models overestimate it) |
| Warnings | Japan Meteorological Agency | Xweather, where available; JMA in Japan; US National Weather Service in the USA; MeteoAlarm in Europe as the backup |
| Now card temperature and humidity | Measured by the station | From a nearby public weather station when one is close enough (section 3), otherwise estimated |
| Status chip | **Live** | **Live** with a nearby station, otherwise **Estimated** |

Model estimates describe an area of a few kilometres, not one exact spot. Hills, coasts and towns can make real conditions differ.

## 18. Questions and troubleshooting

**The page says "Demo data".**

The live station data couldn't be reached, so sample values are shown. The page keeps trying and switches back to live data on its own.

**A card shows "--".**

That value isn't available right now. For example, a sensor isn't reporting, or an outside service didn't answer. The page tries again automatically.

**The page looks out of date or oddly laid out after an update to the site.**

Normally your browser picks up a new version by itself on your next visit. If something still looks wrong, do a full refresh: **Ctrl+F5** on Windows, **Cmd+Shift+R** on a Mac. On a phone, close the tab and open the page again.

**How can I see what the snow displays look like when there's no snow?**

Add `?snowdemo=1` to the end of the page address (for example `…/pws/?snowdemo=1`) and open it. The page then shows made-up snow: the snow line and snowy ground in the Now card, the Snow section in Rain & snow, the Snow tab in Last 24 hours, and the winter rows in the records card. It works only for the home station in Japan. It changes nothing for anyone else, and opening the page without `?snowdemo=1` brings back the real data.

**"Use my location" doesn't work.**

Check that your browser has permission to share your location with the site. You can always search for the place by name instead.

**How do I reset all my settings?**

Clear this site's stored data in your browser settings. The page then starts again as on a first visit.

**Some text is still in English.**

That text hasn't been translated yet. Translations are being added and checked over time.

**Is there an admin page?**

Yes, but only for the station's owner, and only from the owner's home network: from anywhere else `/admin/` just says "Not available here". It shows whether the station, databases and scheduled tasks are working (with a log of problems and when they were fixed, the console's battery and reception, and whether CumulusMX has an update), and lets the owner post a short notice, choose which cards appear and in what order, which languages are offered, the accent colour, the font and whether the page starts dark or light, and reword any text, so another station's page may look a little different (or offer fewer languages) than the one described here. Setting it up is described in the installation guide.
