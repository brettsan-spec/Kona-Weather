# Weather Dashboard: Installation Guide

This guide explains how to install the weather dashboard on your own web server and connect it to your own weather station. For how to use the finished page, see the [User Manual](user-manual.md).

> The dashboard was built for one station in Fujisato, Japan, and works for any CumulusMX station. To make it yours, you pick your place on the admin area's Station page; see [Step 9](#step-9-make-it-your-own-station). See also the [README](../README.md) and the [licence](../LICENSE) (MIT).


> **No weather station?** The site also runs without one. It then shows the weather for your place from outside weather services. You can skip Step 3 (live data), Step 4 (history database) and, if you like, Steps 5 and 6. See [Running without a weather station](#running-without-a-weather-station).

---

## Contents

1. [What you need](#what-you-need)
2. [How the pieces fit together](#how-the-pieces-fit-together)
3. [Choosing where it runs](#choosing-where-it-runs)
4. [Step 1: Download the files](#step-1-download-the-files)
5. [Step 2: Copy the files to your web server](#step-2-copy-the-files-to-your-web-server)
6. [Step 3: Send live data from CumulusMX](#step-3-send-live-data-from-cumulusmx)
7. [Step 4: Connect the weather history (MySQL)](#step-4-connect-the-weather-history-mysql)
8. [Step 5: Create the cache database](#step-5-create-the-cache-database)
9. [Step 6: Add your Xweather key](#step-6-add-your-xweather-key)
10. [Step 7: Set up the scheduled task](#step-7-set-up-the-scheduled-task)
11. [Step 8: Check that it works](#step-8-check-that-it-works)
12. [Step 9: Make it your own station](#step-9-make-it-your-own-station)
    - [Running without a weather station](#running-without-a-weather-station)
13. [The admin area](#the-admin-area)
14. [Optional extras](#optional-extras)
15. [Updating](#updating)
16. [Keeping it running](#keeping-it-running)
17. [Security checklist](#security-checklist)
18. [Troubleshooting](#troubleshooting)
19. [Trying it on your own computer](#trying-it-on-your-own-computer)

---

## What you need

| Item | Details |
|---|---|
| **A weather station with CumulusMX** (optional) | CumulusMX (version 4 or 5) is free software that reads your station and writes the live data files and the history database. The dashboard was built with a Davis Vantage Pro2 and CumulusMX 5.2. |
| **A web server with PHP** | Apache with PHP 8.0 or newer. A Synology NAS with Web Station works well. PHP needs these features switched on: **PDO MySQL**, **OpenSSL** (for HTTPS calls), **mbstring**, **zlib** and `allow_url_fopen`. Most PHP installations have them by default. |
| **MySQL or MariaDB** (needed with a station) | One database holds CumulusMX's weather history, and a second, small database is a cache. MariaDB on a Synology NAS is fine. |
| **An Xweather account** (recommended with a station, optional without) | Xweather supplies the forecasts, air quality (and its map), lightning, rain-next-hour and alerts. Weather-station owners who share their data with Xweather can get a free "PWS contributor" plan (5,000 requests a day). |
| **HTTPS (recommended)** | Browsers only allow "Use my location" on secure (https://) sites. |

**Free services with no key needed:** Open-Meteo (weather for other places and history), JMA (Japanese warnings), USGS (earthquakes), aviationweather.gov (airport reports), OurAirports (airport list), NOAA SWPC (aurora), NOAA CO-OPS and JMA tide tables plus Open-Meteo Marine (tides for visitor places near the sea, through `tide.php`, which needs no setup), Windy (radar map) and OpenStreetMap (place names). Eclipses need no service at all: NASA's predictions for 2026–2045 are built into `modern-assets/js/eclipse-data.js` (see "Extending the eclipse table" below).

There is **no build step**. There is nothing to compile and no package manager: you copy the files, fill in a few settings and it runs.

## How the pieces fit together

```
Weather station ──► CumulusMX ──┬──► data/realtimegauges.txt   (live readings, every few seconds)
                                └──► MySQL "cumuluspws"         (daily and 10-minute history)

Visitor's browser ──► index.html + JavaScript ──► small PHP files on your server ──► outside services
                                                  (they hold your keys, check input,     (Xweather, Open-Meteo,
                                                   and keep saved copies in MySQL         JMA, USGS, ...)
                                                   "pws_cache")
```

The browser never talks to an outside weather service directly. Every outside request goes through a PHP file on your server. That file keeps your keys secret, only asks fixed, safe questions, and saves the answer for a while, so many visitors share one request.

## Choosing where it runs

The site needs four things wherever it runs: a web server with PHP that reads `.htaccess` files (Apache or LiteSpeed), CumulusMX delivering the live file, a MySQL/MariaDB database, and one scheduled task. There are two usual set-ups.

### At home (local install)

Everything runs on one machine at home: a **Synology NAS** with Web Station (how this project is run), a **Raspberry Pi** with CumulusMX, Apache, PHP and MariaDB, or a **Windows PC** with a ready-made package such as XAMPP. CumulusMX copies the live file straight into the site's `data/` folder and writes the history into the local database.

To let people on the internet see it, either forward a port on your router to the server, or (easier and safer) use a **Cloudflare Tunnel**: free, no open ports on your router, and HTTPS included. The admin area works as it is, because you are on the home network.

### On rented web space (hosted install)

The site's files live at a hosting company; the station and CumulusMX stay at home.
- **Live data:** in CumulusMX's Internet settings, let it **upload** `realtimegauges.txt` by FTP/SFTP into the site's `data/` folder. Every 10 to 30 seconds is plenty; every few seconds is heavy for FTP.
- **History:** let CumulusMX write to the host's MySQL database. The host must allow database connections **from outside** (often called "Remote MySQL" in cPanel, where you add your home's address); not every host does.
- **Scheduled task:** there is one, set up in the host's control panel (usually "Cron jobs"); see [Step 7](#step-7-set-up-the-scheduled-task).
- **Check the server type first:** the host must use **Apache or LiteSpeed**. Hosts that use only Nginx ignore `.htaccess`, and then your settings files with keys could be read by anyone (see the [Security checklist](#security-checklist)).
- **The admin area** only opens from the server's own network by default, and on rented space you are never on it. Make these two changes **before you upload the files** (or edit the two files on the host afterwards, e.g. in cPanel's File Manager):
  1. In `station_config.php`, change the line `'admin_from' => 'home',` to

     ```php
     'admin_from' => 'anywhere',
     ```

     or, if your home's internet address never changes, to that address only, e.g. `'admin_from' => ['203.0.113.7'],` (a range such as `'203.0.113.0/24'` works too). The password, the authenticator code and the lockout still apply, and from outside the admin area only opens over **https://**.
  2. In `admin/.htaccess`, replace the line that starts with `Require ip` with

     ```apache
     Require all granted
     ```

     (or add your own address to the end of the `Require ip` line). This file is a second lock that only allows home-network addresses; PHP can't change it for you.

  Keep a note of both changes: when you copy a newer version of the files over by hand, put them back (the admin area's Updates page keeps them for you). The Status page's **Admin area opens from** row shows the setting in use. Then follow [First-time setup](#the-admin-area) using your public `https://` address.

### Which web address: a folder, a subdomain or the whole domain

All addresses inside the site are relative, so it works in any of these without changing a file:

| Where | Example | Good to know |
|---|---|---|
| **A folder** | `https://example.com/pws/` | Easy to add beside an existing website. Browsers keep the visitor's settings (theme, language, place) per domain, so another app on the same domain using the same names could mix with them (unlikely). |
| **A subdomain** (recommended) | `https://weather.example.com/` | The site gets a space of its own and a short address. Needs a DNS record for the subdomain and a "virtual host" pointing at the folder (Synology: Web Station → Web Portal; at a host: "Subdomains"). |
| **The whole domain** | `https://example.com/` | Fine when the domain is only for the weather. Not if another site already lives there: the site's `.htaccess` rules and its folder names (`admin/`, `data/`, `tools/`, …) would then apply to the whole domain. |

**Search engines:** `robots.txt` is only read at the root of an address. With a subdomain or the whole domain the site's own one works (`robots.php`, answered for `/robots.txt` by `.htaccess`); in a folder the admin Search page shows the lines to add to the domain's own robots.txt, if you manage it. The sitemap (`sitemap.xml`) works in all three.

What changes with the address is outside the site: the folder path in the scheduled task (e.g. `/volume1/web/pws/tools/…` or `/volume1/web/weather/tools/…`), where CumulusMX copies or uploads the live file, and the DNS/HTTPS set-up for a subdomain. The home-network address the admin area suggests adjusts itself.

## Step 1: Download the files

Download the newest release from the project's **Releases** page on GitHub: the file called `pws-weather-<version>.zip` (for example `pws-weather-1.0.0.zip`). Unzip it.

**Use that release zip, not "Code → Download ZIP" or `git clone`:** only the release zip contains `release.json`, the file that lets the admin area update the site for you later ([Updating](#updating)). A copy from Git works the same, but you then update it by hand.

You don't need these files on the server:
- the `documentation/` folder
- any `*.original` files
- `CLAUDE.md`, if present: developer notes, not part of the site

## Step 2: Copy the files to your web server

1. Copy everything else into a folder on your web server. The page works at the top level or in a sub-folder (e.g. `https://example.com/pws/`). The rules in `.htaccess` work either way.
2. Make sure these folders exist and that the web server can **write** to them:

   | Folder | What it's for |
   |---|---|
   | `xw_cache/` | Backup cache when the database can't be reached |
   | `airport_cache/` | Saved airport reports |
   | `stats_cache/` | Saved history answers (created automatically if possible) |
   | `airport_data/` | The newest airport list (renewed by the scheduled task, Step 7; created automatically. Until then the site uses the copy it came with, in `lib/airports/`) |
   | `data/` | Where CumulusMX puts the live data files (Step 3) |
   | `admin_data/` | The admin area's account, settings, change log and problem log ([The admin area](#the-admin-area)) |
   | `lightning_data/` | The strike map's background (coast, borders, towns), made by the scheduled task ([Optional extras](#optional-extras), Lightning log step 7; created automatically) |
   | `windy_data/` | The list of nearby Windy stations, if you add a Windy key (made by the scheduled task; created automatically) |

   On a Synology NAS: right-click each folder in File Station → **Properties** → **Permission**, and give the `http` user **Read & Write**.

   **For updates from the admin area**, the web server must be allowed to change the site's own files too: give the `http` user **Read & Write** on the **whole site folder**, with "Apply to this folder, sub-folders and files" ticked. Without it, the site still works, but the Updates page says it can't update and you copy updates by hand.
3. **Apache must read `.htaccess` files**, which on a Synology Web Station happens automatically. These rules block anyone from opening your settings files and cache files in a browser. If your server ignores `.htaccess`, your passwords could be exposed: see the [Security checklist](#security-checklist).

## Step 3: Send live data from CumulusMX

*No weather station? Skip this step and Step 4.*

The page reads `data/realtimegauges.txt`. This is the standard live-data file that CumulusMX makes for its "gauges" pages.

1. In CumulusMX's settings, find the section for real-time and interval files (it is under the Internet settings; the exact menu names depend on your CumulusMX version).
2. Make sure `realtimegauges.txt` is generated and either:
   - **copied locally** into the website's `data/` folder (when CumulusMX runs on the same machine or NAS), or
   - **uploaded** by FTP/SFTP into the website's `data/` folder.
3. Set the real-time interval to a few seconds (e.g. 3–10 s).
4. Open `https://your-site/data/realtimegauges.txt` in a browser. You should see a block of text starting with `{"temp":...`.

Until this file can be reached, the page shows sample values and says **Demo data**.

**Month and year rain, and sunshine hours,** come from the history database (Step 4), not from this file. Without the database they show `--`.

## Step 4: Connect the weather history (MySQL)

The history charts, records, wind rose and "average year" read CumulusMX's own MySQL tables (`Dayfile` and `Monthly`).

1. In CumulusMX, set the **logging interval** to **5 minutes** (recommended: the "Last 24 hours" zoom then shows every 5-minute reading; 10 or 15 minutes also work, with less detail).
2. In CumulusMX's **MySQL settings**, enter your database details and turn on the **Dayfile** and **Monthly** tables (the default table names are fine), into a database such as `cumuluspws`.
3. For an existing station, use CumulusMX's option to upload the existing log files, so earlier years appear. See the CumulusMX documentation for your version.
4. In phpMyAdmin (or any MySQL tool), create a **read-only** user for the website. Replace `CHOOSE-A-PASSWORD` with your own password, typed only here:

   ```sql
   CREATE USER 'pws_read'@'localhost' IDENTIFIED BY 'CHOOSE-A-PASSWORD';
   GRANT SELECT ON cumuluspws.* TO 'pws_read'@'localhost';
   ```

5. Copy `stats_config.example.php` to **`stats_config.php`** and fill in the database name, user and password.

   **On rented web space (cPanel or similar):** you usually can't run `CREATE USER` in phpMyAdmin. Instead, in the control panel's **MySQL Databases** page: create the database, create a user, and under **Add user to database** give that user the **SELECT** right on it. The host puts your account name in front of both names (e.g. `abcd1234_cumuluspws` and `abcd1234_pws_read`); copy the **full** names into `stats_config.php`. The host is almost always `localhost`. CumulusMX at home writes into this same database from outside, so also add your home's internet address under **Remote MySQL**, and give CumulusMX its own user with full rights on the database (it creates the tables). Until CumulusMX has created the `Monthly` table, the admin Status page shows the history database as "cannot connect".
6. **Time zone:** the history is read in your station's time zone, which the Station page sets when you pick your place; see [Step 9](#step-9-make-it-your-own-station).

The website can only read this database, never change it.

## Step 5: Create the cache database

*Optional without a weather station: the site then keeps its saved copies, and counts its requests, in small files in `xw_cache/`. Only the lightning and snow logs and the day-by-day request counts on the Visitors page need this database.*

A small second database keeps saved copies of outside data and counts requests, so your Xweather allowance is never exceeded.

1. Open phpMyAdmin as the administrator (root) and go to the **SQL** tab.
2. Paste **part 1** of `tools/cache_setup.sql` (from the top down to the line that says PART 2).
3. **In the phpMyAdmin box only,** replace `CHANGE-ME` with a new strong password. Don't save it in the file.
4. Press **Go**. This creates the database `pws_cache` and a user `pws_cache_rw` that can only use that database. It is safe to run twice.
5. Copy `cache_config.example.php` to **`cache_config.php`** and fill in **the password** you just chose.

**The website makes its tables by itself** the first time it connects, and adds any that a later version needs. The admin Status page shows "Cache database: connected", or names the tables it could not make. (That happens when the database user has no CREATE right, for example on a site set up before December 2026. Nothing is wrong as long as all tables are there; if one is missing, paste part 2 of `tools/cache_setup.sql`.)

**On rented web space (cPanel or similar):** you don't need phpMyAdmin or the SQL file. Use the control panel instead:

1. In the control panel's **MySQL Databases** page, create a database (e.g. `pws_cache`; it becomes something like `abcd1234_pws_cache`) and a user with a strong password (e.g. `abcd1234_pws_cache_rw`).
2. Under **Add user to database**, tick **All privileges** for that user on the new database (at least SELECT, INSERT, UPDATE, DELETE and CREATE).
3. In `cache_config.php`, use the **full** names: `dbname=abcd1234_pws_cache` in the `dsn` line, and `abcd1234_pws_cache_rw` as the user. Keep `host=localhost`.

If this database can't be reached, the site keeps working using files in `xw_cache/`. The daily request limits still apply; they are then counted in a file there.

## Step 6: Add your Xweather key

*Optional. Without a key the forecast and air quality come from Open-Meteo, and these parts are left out: rain in the next hour, lightning, official warnings (outside Japan) and the air-quality map.*

1. Sign in to your Xweather account and create an application. You get a **client ID** and a **client secret**.
2. Copy `xweather_config.example.php` to **`xweather_config.php`** and fill in:
   - **`client_id`** and **`client_secret`**;
   - Xweather is asked about the station's position from `station_config.php` (Step 9). Only add a `place` line (`'latitude,longitude'`) if you want it to use a different point nearby; once you have saved the Station page, a line more than 25 km away is ignored.

   **Or, once the admin area is set up:** paste the two values on its **Keys** page instead (see "The admin area" below). A key saved there wins over the file.

**How many requests does it use?** Every answer is saved and shared between visitors. The home page uses a few hundred requests a day. The air-quality map (opened from the Now card's air quality chip, through `aqmap.php`, which needs no setup) costs 4 requests per picture; the colours are saved for 3 hours and the background map for 30 days, so it adds at most about 30 a day, and only when someone opens it. Visitor places may use up to 3,500 a day before the page switches them to free Open-Meteo forecasts. The limits are in `lib/cache.php` (`CACHE_LIMITS`). If your plan has a different allowance, change them there.

## Step 7: Set up the scheduled task

One small program does everything that has to happen while nobody has the page open. Let your server run it **every minute**:

| What it does | How often |
|---|---|
| Renews the **airport list** (the site comes with one, so the airport card works from the start) | once a month |
| Renews the list of **nearby Windy stations**, if you add a Windy key | once a day |
| Keeps the **lightning log** and, in Japan, the **snow log** (both need the cache database, Step 5) | while there is thunder about / every hour |
| Draws the **coast and towns** for the strike map | once, and again if you move |
| Looks for **problems** (no live data, a service not answering) for the admin area | every minute |
| Saves the forecasts for the admin area's **Forecast check** (with a station) | once a day |

**The site works without it.** You then miss the parts in this table, and the airport list stays as old as your download.

**On a Synology NAS:**

1. **Control Panel → Task Scheduler → Create → Scheduled Task → User-defined script**, user `root`.
2. **Schedule:** daily, **repeating every minute** (every 5 minutes also works), with **Last run time 23:59**. DSM may fill in an earlier time, such as 00:59, and then stops for the rest of the day.
3. **Command**, with your own folder:

   ```
   /usr/local/bin/php82 /volume1/web/<folder>/tools/every_minute.php
   ```

   Use Web Station's PHP by its full path as shown: the plain `php` on a NAS usually can't reach the database. `ls /usr/local/bin/ | grep php` lists the ones you have.

**On rented web space (cPanel or similar):** open **Cron Jobs**, choose **Once per minute** (or the shortest time your host allows; every 5 minutes is fine, every 15 loses some lightning), and enter the command with your own account name and folder:

```
php /home/you/public_html/tools/every_minute.php >/dev/null 2>&1
```

The end part (`>/dev/null 2>&1`) stops the host from sending you an e-mail every time. If nothing happens, your host may need PHP's full path, often `/usr/local/bin/php`.

**Check it:** after a minute or two, the admin Status page ([The admin area](#the-admin-area)) shows "Troubleshooting checks … last run just now" under **Scheduled tasks**. To see what it does, run the same command by hand with ` -v` at the end.

**Set up before December 2026?**
- The separate monthly task (`tools/build_airports.php`) and daily task (`tools/build_windy.php`) are no longer needed: once this one runs, you can delete them. Leaving them does no harm.
- A command that still says `tools/lightning_watch.php` works too, but the Status page asks you to change it to `tools/every_minute.php`.

### Extending the eclipse table (only every 10 years or so)

The eclipses in the Astronomy card come from a table of NASA's predictions that ships with the site, `modern-assets/js/eclipse-data.js`, covering **2026 to 2045**. Nothing needs to be set up or scheduled. Some time before 2045, make a new table from a computer that has PHP (with HTTPS support) and internet access:

```
php tools/build_eclipses.php 2026 2065
```

The two numbers are the first and last year (2001–2100). The tool downloads NASA's eclipse catalogues and each solar eclipse's Besselian elements from eclipse.gsfc.nasa.gov (about 40 pages per 20 years, slowly, to be kind to NASA's server) and only replaces the file when everything was read. Then upload the new `eclipse-data.js` and change the `?v=` tags in `index.html`. The footer credit "Eclipse predictions by Fred Espenak, NASA's GSFC" must stay.

## Step 8: Check that it works

1. Open the site in a browser. Within a few seconds the **Live** chip should turn green and show live readings.
2. Check each card:
   - **forecast tiles and radar** appear;
   - **history** draws (not "demo");
   - the **airport card** loads;
   - the **earthquake chip** shows a quake from the last 7 days (it stays hidden when there has been none, so a missing chip is normal).
3. Try the place picker: search for another city, then **Back to** your station.
4. **Security check:** open `https://your-site/stats_config.php` and `https://your-site/xweather_config.php`. Both must give an error ("Forbidden") or a blank page, never your settings.

## Step 9: Make it your own station

Set your station's place and name in the admin area. There are no files to edit.

1. Open the admin area and create your account ([First-time setup](#the-admin-area)). The first time, it takes you straight to the **Station** page; later you find it in the menu under **Site**.
2. Under **Where does the weather come from?**, choose **My own weather station** or **No station** ([what that means](#running-without-a-weather-station)).
3. Under **Find your place**, type your town and press **Search**, then pick it from the list. You can also type coordinates (`40.71, -74.01`), paste a link copied from Google Maps or OpenStreetMap, or press **Use my location** (this button only appears when the page is open over https://).
4. The page fills in the position, time zone, country, nearest airport and radar position. In Japan it also suggests your town for JMA warnings and the nearest snow and rain stations. **Check on a map** shows the point, so you can see that it is right.
5. Change the **name** if you like, add your station's make and model, and press **Save station**. The weather page uses it the next time it loads.

<img src="images/admin-station.webp" alt="The admin Station page: the choice between your own station and no station, a search box for your town, a summary with the position, time and airport, and boxes for the name" width="720">

*The Station page after picking a town.*

Positions are rounded to two decimals (about 1 km), because visitors can see them. The values are kept in `admin_data/station.json`, which updates never touch. They win over the two settings files below; **Use the files instead** at the bottom of the page goes back to those.

### Running without a weather station

Choose **No station** at the top of the Station page, pick your place and press **Save station**. That is all: there is nothing to connect, and no key or database is required.

| | Without any key | With a key (add it on the **Keys** page) |
|---|---|---|
| **Current weather** | Estimated by computer weather models (Open-Meteo). The header says **Estimated**. | **Windy** (free) or **Xweather**: temperature, humidity and dew point measured by a nearby station. The header then says **Live**, and a line under the numbers names the station. |
| **Forecast** | Open-Meteo | Xweather, with Open-Meteo as the fallback |
| **History, records, wind rose** | Open-Meteo's model history. It fills in a few years at a time over the first page views, back to 2001. | The same |
| **Warnings** | In Japan: JMA. Elsewhere the page says that it doesn't show warnings. | Xweather: official warnings in the countries it covers |
| **Rain in the next hour, lightning, air-quality map** | Left out | Xweather |

- **Which nearby station is used:** first a personal station on Windy within 5 km, with a reading from the last 30 minutes. If there is none, the nearest station Xweather knows within 15 km, with a reading from the last hour. Either must be at most 150 m higher or lower than your place. Windy also needs its station list (see [Optional extras](#optional-extras)).
- **Left out without a station:** the sunshine counter, the two-second wind reading, the CumulusMX forecast sentence and the admin area's Forecast check.
- **The Status page** no longer looks for CumulusMX or the history database.
- **Getting a station later?** Do Steps 3 and 4, then choose **My own weather station** on the Station page.

### Setting it in the files instead

You only need this if you don't want to use the admin area. Once something is saved on the Station page, these station values in the files are no longer used (`admin_pw_min` and `admin_from` still are).

| File | What to change |
|---|---|
| `station_config.php` | Settings for the server side, all in one file: `lat` and `lon` (your position: north and east positive, south and west negative), `timezone` (e.g. `'Europe/Paris'`), `user_agent` (a short name for your site that outside services see, e.g. `'smithville-weather'`), `name` (your station's short name, shown in the admin area and your authenticator app, e.g. `'Smithville'`), `admin_pw_min` (shortest admin password, 8 or more) and, in Japan only, `jma_feed` and `jma_area` (see Warnings below) and `jma_snow` / `jma_precip` (see Snow from JMA below; `''` elsewhere). |
| `modern-assets/js/config.js` | Settings for the page:<br>• `CFG.lat`, `CFG.lon`: your position, the same as in `station_config.php`.<br>• `LOC_HOME`: your time zone (`tz`, e.g. `'Europe/Paris'`), optional short name (`tzAbbr`), town (`name`), region, country and two-letter country code (`cc`). The page title, heading, "Now in …", "Back to … station" and the warning messages are built from these.<br>• `LOC_HOME.horizon` (optional): what hides the real sunrise at your station, e.g. `'The hills to the east'`. Leave it out and the sunrise tip says "Hills or buildings".<br>• `CFG.stationModel`: your station's make and model, e.g. `'Ecowitt WS90'`. It is shown in the header chip and the footer.<br>• `CFG.airport`: your nearest airport's 4-letter ICAO code.<br>• `CFG.radar`: change `lat=` and `lon=` in the address to your position.<br>• `CFG.snowJma`: `true` shows snow from JMA (Japan only, see Snow from JMA below); `false` elsewhere. |

### Warnings

Which source the home station's warnings come from depends on your station's country. The Station page sets this for you; the file settings named here are only for setting it by hand:
- **Outside Japan:** warnings come from Xweather automatically, for your station's position (`lat` and `lon` in `station_config.php`). Nothing else to set up.
  - Xweather carries official alerts for the US, Canada, Mexico, Brazil, most of Europe (including the UK), South Africa, India, South Korea, Japan and Australia.
  - In other countries the warning strip says "No warning feed for this country".
- **In Japan (`cc: 'JP'`):** warnings come straight from the Japan Meteorological Agency, which is more detailed.
  - In `config.js`, set `CFG.warnJma` to your prefecture's feed and `CFG.warnArea` to your municipality's JMA code.
  - Put the same feed address in `station_config.php` (`jma_feed`) and the same municipality code (`jma_area`; the lightning task uses it to see a thunderstorm advisory).

### Snow from JMA (Japan only)

In snowy places a rain gauge clogs with snow and reads nothing. In Japan the page can show the snow on the ground and the precipitation measured by a nearby **heated** JMA rain gauge (Now card, Rain & sunshine card, a Snow tab in Last 24 hours, and "Snowfall / Deepest this winter" in the records card). Everything appears only while there is snow.
- The Station page suggests the nearest stations and fills them in. By hand, set two JMA AMeDAS station numbers (5 digits) in `station_config.php`:
  - `jma_snow`: the nearest station that **measures snow depth** (not every station does). Fujisato uses `'32126'` (Takanosu, 12 km).
  - `jma_precip`: the nearest **rain gauge** (in snowy regions JMA's gauges are heated). Fujisato uses `'32071'` (Fujisato, 3 km).
  - To find numbers: open JMA's AMeDAS map (https://www.jma.go.jp/bosai/amedas/), click a station near you and choose *Snow depth* (積雪深) to see if it measures snow; the number is in the page address (`amdno=32126`). Or search `https://www.jma.go.jp/bosai/amedas/const/amedastable.json` for your town's name.
- `CFG.snowJma` in `config.js` switches it on the page (`true`).
- **Outside Japan:** set both to `''` and `CFG.snowJma` to `false`.
- **Snow log (for the winter totals):** the cache database table `snow_hour` (Step 5) keeps one row per hour, because JMA only keeps the last few days online. The every-minute task (Optional extras, lightning log) writes it, also when nobody has the page open. Without the table or the task everything else still works; only "Snowfall this winter" and "Deepest this winter" are missing.
- **Testing it (any time of year):** add `?snowdemo=1` to the page address, for example `https://example.com/pws/?snowdemo=1`. The page then shows made-up winter snow, so you can see everything without waiting for real snow:
  - the "Snow on the ground" line and the snowy ground in the Now card;
  - the Snow section and the "Gauge may be blocked by snow" note in Rain & sunshine;
  - the Snow tab in Last 24 hours;
  - "Snowfall this winter" and "Deepest this winter" in the records card.

  Nothing is fetched from JMA in this mode and nothing is written to the snow log; only your own browser sees it, and only while the address has `?snowdemo=1`. Open the page without it to go back to the real data. The demo is shown only at your home station, and only when `CFG.snowJma` is `true`. The gauge note appears only when your own gauge shows less than half of the demo's 12.5 mm today, so on a rainy day it may not show.
- **Checking the real data:** open `snow.php` in a browser (see Troubleshooting, "No snow shown in winter").

### Language files

Nothing to change: all messages use your town's name from `LOC_HOME`. **Optional:** to show the name in another language (for example your town in Japanese script on the Japanese page), use **Add a text that is not in the list** on the admin Languages page, or add a line such as `'Smithville': 'スミスビル',` to that language's file in `modern-assets/js/lang/`. Do the same for your region, country and `horizon` text if you like. The existing `Fujisato`, `Akita` and `The mountains around Fujisato` lines are for the original station; they do no harm and can stay.

### Nice to have

- **Aurora advice:** automatic. A station in Japan (`cc: 'JP'`) gets Japan-specific wording; anywhere else, the advice is worked out from your latitude, as it is for visitor places.
- **Favicon:** the browser-tab icons in `modern-assets/icons/` show a sun and cloud over mountains, one for each season. The Now card's landscape changes with the same seasons; add `?season=spring` (or `summer`, `autumn`, `winter`) to the address to check how both look. Replace them with your own if you like. The admin area uses copies of the same four with a wrench badge (`admin/assets/favicon-<season>.svg`); if you replace the site's icons, copy them there too and keep the badge part at the end of each file.
- **Road conditions chip:** set an optional `roadPlace` in `xweather_config.php` (a point on a road you care about) or leave it out.
- **Place picker:** to show only your own station, set `CFG.places` in `config.js` to `false`.
- **Strike map background:** nothing to do. The every-minute task makes a new map of your coast and towns by itself after you change your station's place (Optional extras, Lightning log step 7).

## The admin area

The site has a private admin area at `/admin/` (for example `http://192.168.1.20/pws/admin/`). Its pages are listed in a menu on the left, in three groups: **Monitor** (Status, Visitors, Feedback, Forecast check), **Site** (Station, Layout, Look, Notice, Languages, Search) and **System** (Keys, Updates). On a phone or tablet the list is folded behind the **Menu** button at the top. A number beside **Feedback** counts new messages; a red dot beside **Updates** means a newer version is out. The pages:

<img src="images/admin-status.webp" alt="The admin Status page on a new install: the page menu on the left, 7 problems and 3 to check, with rows for the live file, history database and Xweather key" width="720">

*The Status page on a new install that is not set up yet: each row says what is missing and what to do. Once everything is set up it says "Everything is working".*

- **Status:** whether CumulusMX is sending data, whether the databases connect, how many outside requests were used today, when the scheduled tasks last ran, and the server's settings. Green **OK**, amber **Check** and red **Problem** badges, each with a hint on what to do.
  - **CumulusMX version:** compared with the newest release on GitHub (asked at most every 12 hours). When a newer one exists the row turns red with an **Update** badge and links to the release notes and the download. Read the notes before updating.
  - **Console chip** (beside "Everything is working"): the console's battery and reception, for example "Console: OK · 4.7 V · reception 98 %". Click, tap or point at it for the details (transmitter battery, packets, CRC errors, firmware, CumulusMX's latest message). It turns amber or red when the battery is low or reception is poor. It needs the small extra file described in [Console details for the admin area](#console-details-for-the-admin-area); until then it says "Console: no details yet".
  - **Recent activity:** the 5 newest entries of two logs: admin changes and sign-ins, and **problems** the every-minute task noticed (live data stopped, no new history rows, an outside service not answering, the console losing contact or a low battery), each with a second "Fixed" line when it is over and how long it lasted. The filters show older entries: **Today / 7 days / 30 days / All**, **From / To** dates, **Show** (everything, admin changes, problems) and a **Search** box. The problem checks need the every-minute task in [Optional extras](#optional-extras) (Lightning log); without it only admin changes are listed. Both logs keep their own size down: at about 1 MB (admin) or 0.5 MB (problems) the file moves to one older copy (`log.old.jsonl`, `health.old.jsonl`), so they never grow past about 2 MB together. Only changes are logged, so years fit easily.
- **Visitors:** how the site is doing, for the last 7 days, 30 days, 90 days or year: page views and visitors in a chart (per day up to 30 days, per week for 90 days and a year), with **Show the numbers** for a short table by week (or by month for a year, by day for 7 days), newest first; open a week or month to see its days, and **Views a day** compares a partial week or month fairly with full ones, whether people look at your station or other places, which places, countries, languages, phones or computers, browsers, units, theme, and which sites linked to yours. Counted anonymously: only daily totals are kept, never addresses, and nothing at all from browsers that ask not to be tracked, from robots, or from your own home network (shown apart as **your own visits**). "Visitors" are added up day by day, so someone who came on 3 days counts 3 times. Countries appear when the site is behind Cloudflare (directly or through a Cloudflare Tunnel), which tells the server each visitor's country; in Cloudflare's dashboard, **Network → IP Geolocation** must be on (it usually is). If the list stays empty, open **Last messages received**: each message says the country Cloudflare sent, or "via Cloudflare, no country sent" when that setting is off. Also on this page:
  - **Script errors in visitors' browsers:** when part of the page fails in someone's browser, the browser reports the error message, file and line, with its name (e.g. "Chrome · Android") and the site version. The same error is one row with a count. **Clear the list** after a fix, so only new reports show.
  - **Requests to outside services:** requests per day to Xweather, Open-Meteo and the others over the last 30 days, with the daily limit drawn in when a day comes near it (needs the cache database).

  The counts are kept in `admin_data/visits/` (one small file a day, kept 400 days); the page sends them to `hit.php`. Nothing needs setting up.
- **Forecast check:** which forecast comes closest at your station. Every morning at 6:00 the every-minute task saves what Xweather (as the forecast tiles show it, and the same Xweather forecast counted midnight to midnight), the JMA models, ECMWF and GFS forecast for the next 7 days; after each day it compares them with your station's real high, low and rain (in Japan, rain from JMA's heated gauge nearby when it has the whole day, because snow plugs a station's gauge). Pick **How far ahead** (the same day, tomorrow, 2, 3 or 5 days), the **Period** and the **Units** (°C, mm or °F, in) in the three labelled rows of buttons. **How the check works** and **How these scores work** open short explanations; the best value in each column of the score table is marked with ✓. It shows the closest source in words, each source's typical miss and whether it runs too warm or too cold, how often it got "rain or not" right, highs and lows as lines, and every day in numbers. Needs the every-minute task; the first comparison appears the day after it first runs, and a fair verdict after about a week. Cost: no extra Xweather requests on most days (it uses the page's saved forecasts) and one Open-Meteo request a day. Files: `admin_data/fclog/` (kept 14 months).
  - **Why Xweather's tile low can look wrong:** Xweather's forecast days run from 7 am to 7 am, so the low on a tile is usually the *next* morning's, while your station's daily low is midnight to midnight. The page measures that separately ("Xweather, midnight to midnight").
- **Station:** whether the weather comes from your own station or from outside services, where home is and what it is called ([Step 9](#step-9-make-it-your-own-station)). Change it here if you move or want another name; saved answers for the old place are thrown away.
- **Notice:** a short note for every visitor under the page header, for example "Site maintenance on Sunday from 10:00 to 12:00". Switch it on or off, choose **Information** (your accent colour) or **Warning** (amber), and optionally a start and end time in station time: with an end time it hides itself, also on pages already open. **B**, **I** and **U** wrap the selected words in `**bold**`, `*italic*` or `__underline__`; the site turns those marks into formatting and never accepts HTML. Up to 200 characters, one line, not translated; the count of characters left, top right of the box, turns amber with 40 left and red with 10 left. Visitors can close it; a changed notice shows again.

  <img src="images/admin-notice.webp" alt="The admin Notice page: a text box with B, I and U buttons, the characters left, and a preview of the notice" width="720">
- **Feedback:** messages visitors sent with the **Send feedback** link at the bottom of the weather page (a bug, an idea, a translation, or something else), newest first, with the time, the language, the place they were looking at, their browser and the page version. A number beside **Feedback** in the menu shows how many are new; messages from your own home network are marked. **Reply to …** opens your email program when the visitor left an address. **Delete** removes one message, **Delete all messages** the lot. Messages stay until you delete them (the newest 500 are kept) in `admin_data/feedback.json`, blocked from the web; nothing is e-mailed or sent to another service. Against floods, one visitor can send 5 messages a day and everyone together 100; robots and other sites are ignored. Switch the form off under **Layout** (Extras: Feedback form). At the bottom, **A problem with the software itself?** links to the project's GitHub page to report a bug (your version and PHP version are filled in) or suggest an idea or better translation.
- **Layout:** which cards your visitors see and in what order (tick boxes, ↑/↓ buttons or drag), with a preview for wide screens and tablets that warns when a hidden card leaves an empty space. Also the extras: the earthquake chip, whether visitors may look at other places, tides for visitor places near the sea (Astronomy card), and the feedback form. A hidden card also stops fetching its data (for example no airport reports while the airport card is hidden). Press **Save layout**; visitors get it on their next page load. **Back to the original layout** undoes everything.

  <img src="images/admin-layout.webp" alt="The admin Layout page: a list of cards with tick boxes and up and down buttons, and a preview" width="720">
- **Languages:** which languages visitors can pick (tick boxes) and the **default** language, shown to visitors whose browser asks for a language you haven't switched on. With only one language on, the language button in the header is hidden. Once you have saved this list, a language added by a later version (Italian and Dutch arrived in December 2026) starts switched off: tick it here to offer it. Below that, a **translation editor**: pick a language, find a text (search, or show "Changed by you" / "Not translated yet"), type your own wording in its box and press **Save this page**. You can reword the English too. Leave a box empty, or press **Use the original**, to go back. **Add a text that is not in the list** is for text the built-in translations don't have, such as your town's name in another language (type the English exactly as the page shows it). The editor refuses wording the page couldn't use safely: the characters `< > & "` where the English has none, and `{…}` slots the English doesn't have (a slot such as `{p}` is filled in by the page; leaving one out is allowed but that value then never shows). Texts that start or end with a space show it as ␣: keep it. **Download my changes** saves them as a file, for example to send better wording to the project so everyone gets it.

  <img src="images/admin-languages.webp" alt="The admin Languages page: tick boxes for the languages, the default language, and the translation editor" width="720">
- **Look:** the theme new visitors see first (dark, light, **Auto** by sunrise and sunset at the station (or at the place their browser last showed), or following their device's setting; visitors can still switch, and their choice is remembered), whether the Theme button offers **Auto** (light at sunrise, dark at sunset, together with the Now card's day and night sky; on by default; switched off, the button is hidden and visitors who had picked it get the theme for new visitors), the **accent colour** (Sky blue, Teal, Indigo, Violet, Slate grey, Fuchsia, or your own colour) and the **font** (Manrope, Atkinson Hyperlegible Next, Inter, Nunito, Roboto Slab, or the visitor's own font). The accent is used only for buttons, selected choices, links and the keyboard-focus outline; weather colours never change. Every preset passes WCAG AA contrast in both themes. For your own colour the page works out a lighter shade for the dark theme and a darker one for the light theme where needed, and shows each check live. All fonts are stored on your site (`modern-assets/fonts/`, licences in the `OFL-*.txt` and `LICENSE-RobotoSlab.txt` files there); Japanese, Chinese and Korean text uses the visitor's own font.

  <img src="images/admin-look.webp" alt="The admin Look page: theme for new visitors, the Offer Auto tick box, and accent colour cards with previews" width="720">
- **Search:** how the site appears in search engines and in link previews (chat apps, social media). The page's front door `index.php` writes the station's name, a one-line description, the address of every language version and a share picture into the page before it is sent, in each visitor's language, so search engines see "Fujisato Weather" (your town) rather than "Weather". Here you can switch listing off (every page then says "noindex"), set the **public address** when the server can't see it itself (some proxies change it; leave it empty otherwise), see the address visitors from the internet actually use (noted from their visits in `admin_data/seo-seen.json`, counted once an hour; the previews use it, because the admin area itself is opened by the home address), preview the search result in every language, and see the lines for robots.txt. Pages for a visitor's chosen place and preview links are never listed. The place names come from `config.js` (Step 9) and their translations from the language files; the description can be reworded on the Languages page (search for "Live weather from"). The tips at the bottom explain Google Search Console and Bing Webmaster Tools.
- **Keys:** the Xweather and Windy keys. Type a new key and your authenticator code, then **Save new key**; the page tests it at once with one real request and says whether the service accepted it. A saved key is **never shown again**, only its last 4 characters, so you can tell which one is in use. It is kept in `admin_data/keys.json` (blocked from the web, readable only by the server) and wins over the one in `xweather_config.php` / `windy_config.php`; **Remove the key saved here** goes back to the file's. **Test the key in use** checks the current key (Xweather counts each test as one access). No key yet? Each service has links to its sign-up and key pages. The database logins stay in `stats_config.php` and `cache_config.php` on purpose: a typo there would cut the site off from its own database.

  <img src="images/admin-keys.webp" alt="The admin Keys page: Xweather client ID and secret marked Not set, with boxes for new values and the authenticator code" width="720">
- **Updates:** the version installed, the newest release with its notes, and the steps to install it or roll back (see [Updating](#updating)). The Status page's "Website version" row shows a red **Update** badge when a newer release exists.

The admin area's settings are saved as data in `admin_data/site.json` (layout, languages and look) and `admin_data/lang-xx.json` (your own wording for language xx; the built-in translations in `modern-assets/js/lang/` are never changed), with the last 20 versions of each in `admin_data/backups/`. They reach the page through `site-settings.php` and `lang-custom.php`. `admin_data/` is not part of the download, so updates never overwrite your choices. Without the admin area the page simply uses the original layout, look and every language.

**How it is protected:**

- **Home network only.** It answers only to devices on your own network (addresses such as 192.168.x.x, 10.x.x.x, and Tailscale's 100.64–127.x.x). From the internet, and through Cloudflare or any other proxy, it says "Not available here" (with a button back to the weather page). This holds even if your site is public. On rented web space you can allow your own address or any address instead: `admin_from` in `station_config.php`, see [On rented web space](#on-rented-web-space-hosted-install); from outside, the admin area then only opens over https://.
- **Password and authenticator code.** Every login needs your password **and** a 6-digit code from an authenticator app on your phone.
- **Wrong tries are slowed down.** After 5 wrong logins from one device it waits 15 minutes, and after 20 in an hour from anywhere it waits too.
- It logs you out after 30 minutes without use (12 hours at most), and keeps a list of logins and changes.

**Logging in:** every visit asks for your password and the 6-digit code from your authenticator app.

<img src="images/admin-login.webp" alt="The admin login page with a password box and an authenticator code box" width="600">

**First-time setup:**

1. Make sure the folder `admin_data/` exists and the web server can write to it (Step 2). It holds the account, so it is blocked from the web and kept out of Git.
2. On a computer or phone **at home**, open the admin area by the server's **home-network address**, e.g. `http://192.168.1.20/pws/admin/`, not your public web address. (The public address goes out to the internet and back, so the site can't tell you're at home.) **On rented web space**, first make the two changes in [On rented web space](#on-rented-web-space-hosted-install), then open `https://your-site/admin/`; do the setup soon after uploading.
3. The page asks for a **setup code**. The site has just saved it in `admin_data/setup-code.txt`; open that file in File Station (or over SSH) and copy the code. If you copied the file somewhere else to open it, delete that copy after setup. This proves you can reach the server's files, so a stranger on your network can't claim the admin area first.
4. Choose a password of at least 8 characters (a few words in a row work well). Following the NIST guideline (SP 800-63B), there are no "must contain a symbol" rules, but the site refuses passwords that attackers try first: the ~2,000 most common ones (also with numbers added, like `sunshine2026!`), repeated or in-a-row characters (`aaaaaaaa`, `abcdefgh`), and passwords made only from your station's name or words like "weather" and "admin". To require longer passwords, raise `admin_pw_min` in `station_config.php`; it can't go below 8.
5. In an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password, Authy…), add an account and **scan the QR code** the page shows (or open "Can't scan it?" and type the key), then type the 6-digit code it gives you. Keep the key in a password manager too. The QR code is made on your own server, so the key is never sent anywhere.

Setup is then done and the code file deletes itself.

**Check it is really closed to the outside** (home installs; skip this on rented web space, where you opened it on purpose): on your phone, switch Wi-Fi off and open `https://your-site/admin/` over mobile data. You should see "Not available here". If you see the login page instead, your server isn't reading `admin/.htaccess` or sits behind a proxy that hides visitors' addresses: don't use the admin area until that is fixed.

**Lost your phone or password?** Delete `admin_data/account.json` in File Station (or the host's File Manager) and set up again from step 2 (a new setup code is made).

**Away from home?** Use a VPN into your home network (Synology VPN Server, or Tailscale) and then the home-network address. When the site runs at home, keep `admin_from` at `'home'`: there is no need to open the admin area to the internet.

## Optional extras

- **Web cam:** a web cam card is built in but switched off. To use it:
  1. Set `CFG.webcam` in `config.js` to your camera image's address, e.g. `'webcam.jpg'`.
  2. Remove the comment markers around the "WEB CAM" sections in `index.html` (they are labelled).
- **Real flight delays:** prepared but not built. It would need a paid FlightAware AeroAPI key in `airport_config.php`.
- **What the every-minute task does (`tools/every_minute.php`, [Step 7](#step-7-set-up-the-scheduled-task)).** One scheduled task does several jobs; the lightning part is described first. **Lightning log (complete lightning counts):** at your station the Now card counts lightning strikes within 50 km ("Lightning: 140 in the last hour · 312 today") and keeps every strike in the cache database (tables `lightning_strike` and `lightning_check`) for later analysis. Xweather only shows the last 5 minutes, so strikes are only counted while something checks. The page checks while thunder is possible, but only while someone has it open. To count while nobody is looking:
  1. Set up the task as described in [Step 7](#step-7-set-up-the-scheduled-task). The lightning and snow logs also need the cache database (Step 5) and a PHP with the MySQL driver.
  2. Most minutes it does nothing. It only checks while thunder is possible: thunder in the Xweather hourly forecast for the next 3 hours, a JMA thunderstorm advisory (Japan), or strikes in the last 30 minutes.
  3. **Cost:** about 130–150 Xweather requests an hour while thunder is possible, plus at most 24 a day to keep the forecast fresh. The page and the task share one saved answer, so they never pay twice.
  4. **The same task also keeps the snow log** (Japan only, Step 9 "Snow from JMA"): every minute it asks for the saved JMA answer (JMA itself at most every 5 minutes; free, no key) and writes each new hour to the `snow_hour` table. The admin Status page shows "Snow log (JMA, hourly)" with the newest hour logged.
  5. **The same task also runs the admin area's problem checks** every minute (also without an Xweather key): is CumulusMX's live file still arriving, does the history database get new rows, do the outside services answer (judged from the site's own requests, so no extra cost), and the console details. It writes only when something changes, to `admin_data/health.jsonl`, shown under **Recent activity** on the admin Status page. Run as `root`, it keeps those files readable for the web server.
  5b. **The same task also keeps the forecast check** for the admin area's Forecast check page: once a day after 6:00 it saves the forecasts, and after each day your station's real values (it reads the Dayfile with the `stats_config.php` login). Nothing to set up.
  6. To test by hand: `php /path/to/your/site/tools/every_minute.php -v` says whether it checked and why. If it says the database isn't reachable, it also prints the reason: for example "pdo_mysql driver: MISSING" means the command-line `php` is a different PHP from your website's, so use that one's full path in the command instead.
  7. **Map background for the strike map (automatic):** the strike map popup (today, past days, calendar, replay) draws the coastline, state or prefecture borders and towns around your station. **This task makes that map by itself** the first time it runs: it asks OpenStreetMap's free Overpass service once and writes `lightning_data/map.json` (about 10 KB). If the service is busy it tries again a day later, and it makes a new map by itself if you move the station (`lat`/`lon` in `station_config.php`). The admin Status page shows "Strike map background: built …" or why not. To build it straight away, or without the every-minute task, run `php /path/to/your/site/tools/build_lightning_map.php` once (any PHP works, no database needed). Without the map the strike map shows only the distance rings. The page credits "Map data © OpenStreetMap contributors" under the map.
  8. **How complete the history is:** the strike map says when a past period may be missing strikes. Days before the every-minute task first ran were only counted while someone had the page open; after that the task notes every 5 minutes that it ran, so a day it was off is flagged too.
- <a id="console-details-for-the-admin-area"></a>**Console details for the admin area:** the admin Status page's console chip (battery, reception) and the low-battery / lost-contact checks read a small file CumulusMX makes from its web tags. Set it up once in CumulusMX:
  1. **Copy the template to the computer that runs CumulusMX** (often a Raspberry Pi): `tools/cumulusmx/console.txt` from the download goes into the `web` folder inside the CumulusMX folder, for example `/opt/CumulusMX/web/console.txt` (the usual place on a Pi) or `/home/pi/CumulusMX/web/console.txt`. CumulusMX reads it from there; it is not enough to have it on the web server. On a Pi the name is case-sensitive: `console.txt`, all lower case.
  2. In CumulusMX's dashboard (version 5): **Settings → Extra Web Files**. In an empty row:
     - **Enabled:** ticked
     - **Local Filename:** `web/console.txt` (relative to the CumulusMX folder)
     - **Destination Filename:** the folder your realtime files go to (**Internet Settings → Remote FTP Directory**), plus `console.txt`. For example, if that is `/web/pws/data/`, type `/web/pws/data/console.txt`.
     - Tick **Process** (fills in the values) and **Upload**. Tick **UTF8**. Leave **Binary** and **Incremental** empty.
     - **Type:** **Real-time** (sent with the realtime files) or **Interval** (with the normal web update) both work.
     - Save.
  3. Within a minute or so (Real-time), the file appears on the server next to `realtimegauges.txt`. Reload the admin Status page: the chip shows the battery and reception. Lines for things your station type doesn't have are skipped. The file is blocked from the web (`.htaccess`), so opening it in a browser gives "Forbidden"; check for it in File Station instead. Only the admin area reads it.
  4. **No file arriving?** Look in CumulusMX's newest log in its `MXdiags` folder for lines that mention `console.txt`. "not found" means step 1: the template isn't at the Local Filename. An upload error means the Destination folder is wrong.
  5. To see what your CumulusMX version offers, CumulusMX's dashboard has a list of all web tags (the battery, `Davis…` reception and `LatestError` tags are used).
- **Nearby personal weather stations (Windy):** for visitors' places, the Now card can use real readings from a nearby Windy "Open" station instead of model estimates (within 5 km, at most 150 m height difference, reading no older than 30 minutes). Without this setup the page simply keeps the estimates. To switch it on:
  1. Get a Windy Stations API key at stations.windy.com, copy `windy_config.example.php` to `windy_config.php` and paste the key (or paste it on the admin area's **Keys** page). It is blocked from the web and not part of the download, like the other settings files. Keep `windy_config.php` for the `'exclude'` list even if the key is on the Keys page.
  2. That's all, if the [scheduled task](#step-7-set-up-the-scheduled-task) is set up: within a few minutes it downloads Windy's station list (`windy_data/stations.json`) and then renews it once a day. Windy asks sites to keep this list and reuse it rather than download it all the time. Without the task, build it by hand: `php /path/to/your/site/tools/build_windy.php` (1–2 minutes).

  **Windy's conditions** (from their permission email, 2026-12-02): show the readings only on your own site; the page credits each station (its name linked to its Windy page, the operator, and an "Add your own station" link), so leave that line in place. **If a station operator asks to be removed:** add the station's id (the part after `pws-` in its Windy address) to `'exclude'` in `windy_config.php`, then run `php /path/to/your/site/tools/windy_purge.php <id>` to delete everything the site has saved from it.

## Updating

Updates are published as **signed releases** on the project's GitHub Releases page. The admin area checks for a new one twice a day: the Status page then shows a red **Update** badge on "Website version".

**With the Updates page (recommended):** open the admin area → **Updates**.

<img src="images/admin-updates.webp" alt="The admin Updates page: this site's version 1.0.0, the newest version 1.0.1 with an Update badge and its notes, and the start of the Ready to update list" width="720">

*The Updates page when a new version is out (example with test versions 1.0.0 and 1.0.1).*

1. **Ready to update?** lists what the server needs: PHP's `zip` and `sodium` extensions (Synology: Web Station → Script Language Settings → your PHP profile → Extensions) and permission to change the site's files (Step 2).
2. **Download and check** fetches the new version and checks its **signature**: every release is signed by the project with a private key, and the site only accepts files signed with it. A damaged or altered download, an old release passed off as a new one, or a file outside the site is refused, and nothing changes. It then lists exactly what would change.
3. **Install** asks for your authenticator code again. Every file it changes is first copied to `admin_data/backups/update-<old version>-<time>/`. If anything goes wrong half-way (or the server restarts), every file is put back automatically.
4. **Roll back** (same page) puts the previous version back exactly, if the new one gives you trouble.

<img src="images/admin-update-plan.webp" alt="The list of what an update changes: new files, updated files, files you changed, settings files to compare, files no longer needed, then the authenticator code box and Install button" width="600">

*After **Download and check**: what the update would change (open **Show the files** for the names), then the code box and **Install**.*

What an update never touches: your settings files with keys and passwords (`*_config.php`), `admin_data/` (account, layout, languages, look, saved keys), `data/`, the cache folders and the lists the scheduled task builds.

**Files you changed yourself** are recognised (each release lists the exact contents of every file):
- A file you changed that the update doesn't change stays as you left it.
- Your **station settings** (`station_config.php`, `modern-assets/js/config.js`, `.htaccess`, `admin/.htaccess`) are **always kept**. When the update brings a new version of one of them, that copy is saved in `admin_data/update-new/` (blocked from the web): open both in File Station and copy any new lines into yours, then press "I have compared them" on the Updates page.
- Any other file you changed that the update replaces gets the new version; your copy stays in the backup folder.

New tables in the cache database are made by the site itself. Should a release need another change to it, the Updates page shows the SQL to run once in phpMyAdmin (as root).

**By hand** (a copy from Git, or a server that can't update itself): download the new release zip and copy its files over the old ones, without your settings files (below). Copying `release.json` as well lets the Updates page take over from then on.

## Keeping it running

- **Updating by hand:** copy new versions of the files over the old ones. Never overwrite your four settings files:
  - `xweather_config.php`
  - `stats_config.php`
  - `cache_config.php`
  - `airport_config.php`
  - `windy_config.php` (if you use nearby stations)

  They are not part of the download, so a normal update leaves them alone. The same goes for the folder `admin_data/` (your admin account, your station's place and name, the layout, languages and look you chose, your own wording, and any keys saved on the Keys page).

  **If you set your station in the files instead of on the Station page:** two files hold your station's details but *are* part of the download: `station_config.php` and `modern-assets/js/config.js` (and `index.html`, if you changed its title). Keep a copy of them before updating, and put your values back afterwards, or skip those files when you copy the update over.

  If you change a CSS or JavaScript file yourself, also change the `?v=…` tag at the end of every CSS/JS address in `index.html` (for example to today's date), so browsers fetch the new copy straight away.
- **Checking your Xweather use:** in phpMyAdmin, open `pws_cache` → `api_budget`. Rows starting with `d` are daily counts and rows starting with `l` show what Xweather says is left. Or run:

  ```sql
  SELECT src, period, calls FROM api_budget WHERE period LIKE 'd%' OR period LIKE 'l%' ORDER BY period DESC, src;
  ```

- **Cleaning up:** old cache rows delete themselves; nothing needs doing.
- **Airport list** (monthly) and **Windy station list** (daily, if you use nearby stations): renewed by the scheduled task (Step 7).

## Security checklist

- [ ] **Settings files are blocked:** `xweather_config.php`, `stats_config.php` and `cache_config.php` give "Forbidden" when opened in a browser (Step 8).
- [ ] **Keys and passwords stay in the settings files:** never put them in any other file, including the `.example.php` templates, JavaScript, HTML or anything you share.
- [ ] **Separate database accounts:** the history account can only **read** `cumuluspws`, and the cache account can only use `pws_cache`.
- [ ] **No settings files in Git:** if you keep your copy in Git, the included `.gitignore` already keeps the settings files out. Check before every upload anyway.
- [ ] **`.htaccess` is read:** if your server ignores `.htaccess` (some Nginx setups, or Apache with `AllowOverride None`), copy its rules into the server's own configuration.
- [ ] **HTTPS is on.**
- [ ] **On rented web space:** the host runs Apache or LiteSpeed (not only Nginx), and if `admin_from` allows outside addresses, the admin area opens only over https:// ([Choosing where it runs](#choosing-where-it-runs)).
- [ ] **The admin area is closed from outside:** over mobile data, `/admin/` says "Not available here", and `/admin_data/account.json` gives "Forbidden" ([The admin area](#the-admin-area)).

## Troubleshooting

| What you see | Likely cause and fix |
|---|---|
| **"Demo data" all the time** | `data/realtimegauges.txt` can't be reached. Open it in a browser (Step 3) and check CumulusMX's file copy or upload settings. |
| **History shows demo values** | `stats.php` can't reach MySQL. Check `stats_config.php`. Temporarily set `'debug' => true` there to see the error, then set it back to `false`. |
| **The forecast comes from Open-Meteo although you have an Xweather key** | Check the Xweather keys (admin area: **Keys → Test the key in use**, or `xweather_config.php`). Open `aeris.php` in a browser: `"success":true` means it works. |
| **Outside data never loads; every proxy answers `{"ok":false}`** | PHP can't make HTTPS calls. Turn on the **OpenSSL** extension and `allow_url_fopen` in your PHP settings. |
| **Airport search finds nothing** | The list that came with the site is missing: copy the folder `lib/airports/` from the download again. |
| **Errors about writing files** | One of the folders in Step 2 isn't writable by the web server. |
| **"Use my location" does nothing** | The site isn't on https://, or the visitor refused permission. |
| **Admin area says "Not available here" at home** | You opened it by the public address. Use the server's home-network address (e.g. `http://192.168.1.20/…/admin/`). If it still says so, open `admin_data/denied.log` in File Station: each refused visit lists the addresses the site saw. Any address that isn't a home-network one (192.168.x.x, 10.x.x.x, 172.16–31.x.x) is the reason, e.g. a reverse proxy or VPN on the way. |
| **Admin Status page: "History database" or "Cache database" says "cannot connect"** | Check the names in `stats_config.php` / `cache_config.php`. On rented web space the host adds your account name in front of database and user names (`abcd1234_pws_cache`): use the full names, keep `host=localhost`, and check the user was added to the database (cPanel **MySQL Databases** → Add user to database). The history database also shows this until CumulusMX has created its `Monthly` table. To see the real error, set `'debug' => true` for a moment: for the history database, `stats.php?a=live` then shows it in the browser; for the cache database it goes to the host's PHP error log (cPanel **Errors** or `error_log` in the site folder). Set it back to `false` afterwards. |
| **Admin area says "Use a secure address"** | `admin_from` lets you in from outside, but the address starts with http://. Use https://. Behind a proxy that hides HTTPS from the server, it must send `X-Forwarded-Proto: https` (Cloudflare does this itself). |
| **Hosted site: the admin area gives a plain "Forbidden"** | `admin/.htaccess` still only allows home-network addresses. See [On rented web space](#on-rented-web-space-hosted-install). |
| **Visitors page stays empty** | Open **Last messages received** on the Visitors page: it lists the last 30 messages from browsers and what happened to each (counted, from your home network, robot, refused…). Nothing listed at all: the browser may ask sites not to track it (Do Not Track / Global Privacy Control), so it sends nothing on purpose; the message also goes only a few seconds after the page opens. Your own visits from home count only as "your own visits". `admin_data/` must be writable. |
| **Admin area says "That form had expired"** | You waited too long or logged in in another tab. Reload the page and try again. |
| **No snow shown in winter** (Japan) | It only appears while JMA reports snow at your `jma_snow` station. Open `snow.php` in a browser: `"ok":true` with a `depth` means it works; `"off":true` means no snow or rain station is set (admin Station page); `"ok":false` means JMA couldn't be reached (check OpenSSL, above). A station that doesn't measure snow gives no `snow` part: pick another number. |
| **"Snowfall this winter" is missing** | The `snow_hour` table is missing and the site could not make it (admin Status page, "Cache database"; paste part 2 of `tools/cache_setup.sql` in phpMyAdmin as root), or nothing has been logged yet this winter. |
| **Wrong times on the page** | The station's time zone is wrong: check it on the admin Station page, under "Set the position by hand". |

## Trying it on your own computer

You can preview the page without a server:

1. Install PHP.
2. Open a command prompt in the project folder and run:

   ```
   php -S localhost:8000
   ```

3. Open `http://localhost:8000` in your browser.

Without your station's data file and database, the page shows sample values ("Demo data"). Services that need HTTPS only work if PHP's OpenSSL extension is on. To switch it on for one run, add `-d extension=openssl`.
