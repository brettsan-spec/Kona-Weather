# Weather Dashboard: Installation Guide

This guide explains how to put the weather dashboard on your own web space or home server. You upload the files, open the site, and a **setup guide** asks a few questions: your town, whether you have a weather station, and which extras you want. There are no files to edit. For how to use the finished page, see the [User Manual](user-manual.md).

> **You don't need a weather station.** Without one, the site shows the weather for your place from outside weather services. See [Running without a weather station](#running-without-a-weather-station).

See also the [README](../README.md) and the [licence](../LICENSE) (MIT).

---

## Contents

**Installing**

1. [What you need](#what-you-need)
2. [Step 1: Upload the files](#step-1-upload-the-files)
3. [Step 2: Follow the setup guide](#step-2-follow-the-setup-guide)
4. [Step 3: Check that it works](#step-3-check-that-it-works)

**Details, when you need them**

5. [Connect your station](#connect-your-station)
6. [Running without a weather station](#running-without-a-weather-station)
7. [The scheduled task](#the-scheduled-task)
8. [Where to run it](#where-to-run-it)
9. [Your station's settings](#your-stations-settings)
10. [The admin area](#the-admin-area)
11. [Optional extras](#optional-extras)
12. [Updating](#updating)
13. [Keeping it running](#keeping-it-running)
14. [Saving and restoring your weather history](#saving-and-restoring-your-weather-history)
15. [Restoring your settings](#restoring-your-settings)
16. [Security checklist](#security-checklist)
17. [Troubleshooting](#troubleshooting)
18. [Trying it on your own computer](#trying-it-on-your-own-computer)

---

## What you need

| Item | Details |
|---|---|
| **Web space or a home server with PHP** | PHP 8.0 or newer, on **Apache or LiteSpeed** (most rented web space with cPanel, or a Synology NAS with Web Station). Servers that only use Nginx ignore the site's protection rules, so your keys could be read by anyone; the setup guide warns you about this. |
| **An authenticator app** | It makes the 6-digit codes for logging in to your admin area. On a phone: Google Authenticator ([iPhone](https://apps.apple.com/app/google-authenticator/id388497605), [Android](https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2)) or Microsoft Authenticator ([iPhone](https://apps.apple.com/app/microsoft-authenticator/id983156458), [Android](https://play.google.com/store/apps/details?id=com.azure.authenticator)), both free. Use these links: a search in the app store also finds lookalikes with ads or costly subscriptions. Without a phone: a password manager on your computer that makes such codes, for example [KeePassXC](https://keepassxc.org/download/) (free). |
| **https://** (recommended) | Rented web space usually includes it, and the admin area needs it there. Browsers also only allow "Use my location" on https:// sites. |

**Only with your own weather station:**

| Item | Details |
|---|---|
| **CumulusMX** | Free software (version 4 or 5) that reads your station. It sends the live readings to the site. |
| **A MySQL or MariaDB database** | CumulusMX writes your history into it. Rented web space usually includes databases. |

**Optional:** an Xweather key and a free Windy key. The setup guide says what each one adds.

## Step 1: Upload the files

1. On the project's **Releases** page on GitHub, download the newest `pws-weather-<version>.zip`.

   Use this file, not "Code → Download ZIP": only the release zip lets the admin area [update the site](#updating) for you later.
2. Upload its contents to your server:
   - **Rented web space:** open the control panel's **File Manager**, go to the folder for your site (often `public_html`), upload the zip and choose **Extract**.
   - **With an FTP program such as FileZilla:** unzip the file on your own computer first, then upload everything that is inside the unzipped folder to your site's folder. This works just as well and only takes longer, because there are many small files. Include the files whose names start with a dot, such as `.htaccess`: they protect your settings. If you don't see them, switch on hidden files (FileZilla: **Server → Force showing hidden files**; Mac Finder: **Cmd + Shift + .**).
   - **Synology NAS:** unzip it into a folder under `web` in File Station. Right-click that folder → **Properties** → **Permission**, and give the `http` user **Read & Write**, with "Apply to this folder, sub-folders and files" ticked.

The site works in a folder (`https://example.com/weather/`), on a subdomain or as the whole domain. See [Where to run it](#where-to-run-it) if you haven't chosen yet.

## Step 2: Follow the setup guide

Open your site in a browser and press **Set up this page**. Do this soon after uploading.

- **On rented web space**, start the address with **https://**.
- **On a server at home**, use its home-network address, for example `http://192.168.1.20/weather/`.

**1. Account.** The site saves a one-time **setup code** in a file on your server, to check that you are the owner. Open the folder `admin_data` in the File Manager (Synology: File Station), open the file whose name starts with `setup-code`, and copy the code. Choose a password, then scan the QR code inside your authenticator app (not with the phone's camera), or open **No phone? Use your computer** and follow the steps there. Nothing is saved until you have typed the first 6-digit code, so you can stop before that and start again later with the same setup code. If you are not on the server's own network, it also asks where the admin area may be opened from; **Anywhere** is right for most people.

<img src="images/admin-setup-account.webp" alt="The first page of the setup guide: six steps at the top, where to find the setup code, and boxes for the code and a new password" width="640">

**2. Home.** Type your town and press **Search**, or press **Use my location**. The site fills in the time zone, the nearest airport and, in Japan, the official weather stations. Check the result, change the name if you like, and continue.

<img src="images/admin-setup-home.webp" alt="The Home step: a search box for your town, and a summary with the position, local time and nearest airport" width="640">

**3. Weather.** Choose **My own weather station** or **No station**. You can change this later.

**4. Connect** (only with a station). The page waits for your station's first reading and turns green when it arrives. Below that, type the login of your history database and press **Test and save**. [Connect your station](#connect-your-station) explains what to set in CumulusMX. Not ready yet? Press **Continue** and come back later.

<img src="images/admin-setup-connect.webp" alt="The Connect step: a green line saying that the station is connected, the folder CumulusMX should send to, and the boxes for the history database" width="640">

**5. Extras.** Add an Xweather or Windy key, or skip them.

**6. Finish.** The page shows one ready-made command for your server's scheduled tasks. Copy it, follow the steps beside it, and the line turns green after its first run. Then press **Finish and open my weather page**.

<img src="images/admin-setup-finish.webp" alt="The Finish step: a ready-made command with a Copy button, and a list of what is set up" width="640">

**Stopped half-way?** Every step saves on its own. Open the admin area (`/admin/` after your site's address) and choose **Continue the setup guide**. Later, you can go through it again from the admin **Station** page.

## Step 3: Check that it works

1. Open the weather page. With a station, the **Live** chip has a green outline and the numbers are yours. Without one, the chip says **Estimated**, or **Live** when a nearby station is used.
2. Check that the forecast, radar and airport cards fill in. The earthquake chip only appears when there was a quake nearby in the last 7 days.
3. Open the admin area: its **Status** page lists everything that still needs attention, with a hint on what to do.
4. **Security check:** open `/station_config.php` after your site's address. It must say "Forbidden".

---

## Connect your station

CumulusMX sends two things: the live readings, and your history.

```
Weather station ──► CumulusMX ──┬──► data/realtimegauges.txt   (live readings, every few seconds)
                                └──► MySQL database             (daily and 5-minute history)
```

### Live readings

1. In CumulusMX's Internet settings, find the part about real-time files (the exact names depend on your version) and switch on `realtimegauges.txt`.
2. Let CumulusMX put it in the `data` folder inside your site's folder:
   - **CumulusMX on the same machine or network:** copy it there. The setup guide shows the folder's full path. Every 3 to 10 seconds works well.
   - **Rented web space:** upload it by FTP or SFTP. Every 10 to 30 seconds is plenty.
   - **Using CumulusMX's "PHP upload" instead?** Its `upload.php` on your web space must be the one from CumulusMX **5.3.3** (build 5034) or newer. The older script has a security hole that could let strangers put files on your site. Replace the file and type your secret into it again.
3. The **Connect** step turns green when the file arrives. Until then, the weather page shows sample values and says **Demo data**.

<a id="same-server"></a>**Is the file already on this server?** Perhaps CumulusMX already sends `realtimegauges.txt` to its own web pages on the same server, for example in `public_html/default`. Then you don't have to send it twice: tell this site where the file is.

1. Open **The file is already on this server** in the setup guide's **Connect** step. (Later, it is on the admin **Station** page under **CumulusMX's live file is already on this server**.)
2. The site looks in the folders next to it and lists the files it finds. Press yours, and the line above turns green. On the Station page, press **Save station** as well.
3. Not in the list? Type where it is, starting from this site's folder. `..` means "one folder up", for example `../default/realtimegauges.txt`. The full path on the server works too, for example `/home/you/public_html/default/realtimegauges.txt`.

Only a file with the name `realtimegauges.txt` can be chosen. Some hosts don't let a site read outside its own folder; the page then says so, and you send a second copy instead (below). To go back to the site's own `data` folder, empty the box and save.

<a id="second-copy"></a>**Does CumulusMX send its file to a website on another server?** Leave that as it is and let CumulusMX send a second copy to this site. In CumulusMX, open the **Extra Web Files** settings and add a line (the names can differ a little between versions):

| Setting | What to enter |
|---|---|
| **Local filename** | `web/realtimegaugesT.txt` (on Windows `web\realtimegaugesT.txt`). Note the **T**: this is the template that comes with CumulusMX, not the finished file. |
| **Destination filename** | The full path of this site's `data` folder, ending in `realtimegauges.txt`. By FTP, for example, `/public_html/weather/data/realtimegauges.txt`; on the same machine, `/var/www/html/weather/data/realtimegauges.txt`. **With PHP upload** the path is different: see below. |
| **Process** | Ticked |
| **Realtime** | Ticked |
| **FTP** | Ticked if the web server is another machine that CumulusMX uploads to (also with PHP upload). Not ticked if CumulusMX can write to the folder itself. |
| **Enable** | Ticked, if your version has it |

**Using CumulusMX's PHP upload?** Two things are different, because its `upload.php` starts from the folder it is in and normally may not write outside that folder:

1. **Destination filename:** give the way from the folder with `upload.php` to this site. `..` means "one folder up". For example, with `upload.php` in `public_html/default` and this site in `public_html/weather`, enter `../weather/data/realtimegauges.txt`. A path that starts with `/public_html` doesn't work here.
2. **Allow the other folder:** in `upload.php`, change `$limitPath = true;` to `$limitPath = false;`. The script can then write to other folders too, so use the version from CumulusMX **5.3.3** or newer, keep a long secret in it, and leave `$blockScripts` on `true`.

| Error in CumulusMX's log | What it usually means |
|---|---|
| **422 UnprocessableEntity** | `$limitPath` is still `true` (step 2) |
| **500 InternalServerError** | The path is wrong, often because it starts with `/public_html` (step 1), or the folder can't be written to |

**Good to know:**

- The real-time interval must be switched on in CumulusMX's Internet settings, and real-time FTP too if you upload by FTP.
- The page needs `realtimegauges.txt`, not `realtime.txt`.
- The `data` folder must exist. The setup guide's **Connect** step makes it, or you can make it yourself.
- **To check:** open `/data/realtimegauges.txt` after your site's address (or `/live.php`, if you told the site to read the file from another folder). You should see your own readings.

### Which databases do you need?

| | With a CumulusMX station | Without a station |
|---|---|---|
| **History database** | **Needed** for your own history charts and records. CumulusMX fills it; the site only reads it. | **Not needed.** The history comes from Open-Meteo. |
| **Cache database** | Optional. Keeps the lightning and snow logs and the daily request counts. | Optional, for the same logs and counts. |

The admin **Database** page lists both and shows whether each one is connected, optional or not needed.

### History database

*Only with a CumulusMX station.* The history charts, records, wind rose, monthly rain and sunshine hours come from this database.

1. Make a database and a user for CumulusMX:
   - **Rented web space:** in the control panel's **MySQL Databases** page, create a database and a user, and give that user **All privileges** on it. CumulusMX connects from your home, so also add your home's internet address under **Remote MySQL**. Not every host allows this.
   - **At home:** use phpMyAdmin or your database's own tool.
2. In CumulusMX's **MySQL settings**, enter that login and switch on the **Dayfile** and **Monthly** tables. Set the logging interval to **5 minutes**.
3. For a station that has been running for a while, use CumulusMX's option to upload the existing log files, so earlier years appear.
4. In the setup guide's **Connect** step (or on the admin **Database** page), type the login and press **Test and save**. A wrong login is never saved: the page says which box to check.

On rented web space the host puts your account name in front of both names, for example `abcd1234_weather`. Type the full names. The server is almost always `localhost`.

**Safer:** give the site its own user that can only **read** this database (the SELECT right), instead of CumulusMX's user. The site never writes to it.

### Cache database

*Optional.* A second, empty database for the site itself. It keeps the **lightning log**, the **snow log** (Japan) and the daily request counts. Without it the site uses small files, and those logs are left out.

1. Create a database and a user in the same way, with **All privileges** for that user on the new database.
2. Type the login in the **Connect** step (only with a station) or on the admin **Database** page, and press **Test and save**. The site makes its own tables, also when a later version needs new ones.

With phpMyAdmin as the administrator, you can instead paste part 1 of `tools/cache_setup.sql`, which creates the database `pws_cache` and its user. Change the password in the phpMyAdmin box first, not in the file.

If the admin Status page names tables the site could not make, its user has no CREATE right: give it that right, or paste part 2 of `tools/cache_setup.sql`.

### Stations that send their readings

Many stations (Ecowitt, Ambient, Froggit and others) can't write files like CumulusMX, but they can **send** their readings to a web address. The admin area's **Station link** page makes such an address for your site: a secret link like `https://your-site/station-in.php?k=…`. The site then works out the rest itself (highs and lows, average wind, gusts, wind run, pressure trend, rain for the month and year, feels-like and so on).

At first it is a **test**: what arrives is only compared with CumulusMX's own figures on the same page, and the weather page keeps using CumulusMX.

**Moving away from CumulusMX.** The admin page **Move from CumulusMX** (Site group) takes you through it in five steps, each marked Done, To do, Waiting or Not needed from what the site really sees:

1. **Your station sends to this site:** readings arrive at the Station link address (the step says how often).
2. **Live readings match CumulusMX:** how many of the site's own figures are close to CumulusMX's at this moment (done from 85 %). Single-moment readings (wind now, the 10-minute gust, the direction now, the 10-minute direction range and solar now) are not counted: CumulusMX reads the console every few seconds and your station sends every half minute or so, so they catch different gusts and clouds. Nor is wind chill while the average wind is near the speed where wind chill starts (5.4 km/h, 3.4 mph). The side-by-side table marks them **Expected** when they differ.
3. **Bring your history across:** press **Copy my history**. A progress bar shows the readings and days copied while the page is open; if you close it, the every-minute task carries on. When it is finished, the step shows how many readings and days each database holds, so you can see nothing is missing. A second copy is offered (**Copy what is missing**) only when CumulusMX has readings or days the site lacks, for example after CumulusMX filled a gap (press **Count again** to check); it fills only those. The site refuses a second copy if CumulusMX's units have changed since the first one, and never starts one while a copy is running.
4. **Compare whole days:** each finished day next to CumulusMX's; three close days are a good sign (or press **These look right to me**).
5. **Make the site the main feed:** one button. Afterwards the step lists what is left: stop CumulusMX and, for a WiFiLogger, set its interval to 5 seconds. **Go back to CumulusMX** undoes it. When CumulusMX is off and the readings arrive quickly, this step says nothing is left to do and the page says **All done**.

Choosing **My own weather station, sending directly** on the **Station** page does the same as step 5. (The site only accepts it once readings have arrived in the last 10 minutes.) From then on:

- The weather page shows the readings your station sends, and the header and footer no longer name CumulusMX.
- History (graphs, records, totals) comes from the site's own history (below) instead of CumulusMX's database.
- If nothing arrives for 5 minutes while CumulusMX still uploads its live file, the page uses that file by itself until your station sends again.
- While CumulusMX still uploads, the Forecast card keeps the console's forecast sentence from it. A Davis console only sends a rule number, and the table that turns it into words belongs to CumulusMX.
- The battery check on the Status page (console and transmitter) reads the WiFiLogger's messages instead of CumulusMX's file. A low battery is logged and, if you switched **Site problems** on, sent to Discord. "Fine again" follows after an hour without a low reading, because a weak battery comes and goes with the cold. Other senders' batteries aren't read yet.
- <a id="reception-check"></a>**Reception check** (WiFiLogger only): the logger's messages don't say how well the console hears the outdoor sensors, so the site can ask the console itself. On the **Station link** page, under **Reception check**, the logger's home-network address is usually filled in already: press **Switch on and ask now**. From then on the scheduled task asks every 15 minutes (it connects to the logger's TCP port 22222 for a moment, and only reads), and the Status page's console chip shows packets received and missed, CRC errors and re-synchronisations since midnight. The web server must be on the same home network as the logger.
- **Don't run CumulusMX at the same time.** Only one program at a time can use the logger. If CumulusMX starts sending its file again while the site reads the station directly, the Status page shows **CumulusMX is running too**, the problem goes into Recent activity (and to Discord with **Site problems** on), and the reception check waits until CumulusMX has stopped. Otherwise the Status page doesn't mention CumulusMX any more. If the console doesn't answer three times in a row, that is reported too: another program may be connected to the logger, or its address changed.
- The day the site's own history began has an average temperature of only part of the day. Once that day is over and the older history is copied, the every-minute task takes that one figure from CumulusMX's database.

To go back, choose **My own weather station** (CumulusMX) on the Station page.

**The site's own history.** While readings arrive, the site also writes its own history into the cache database: a row every 5 minutes and a summary of each day, in tables called `Monthly` and `Dayfile` shaped like CumulusMX's (always in °F, mph, inHg and inches; the page converts them). It does this from the start, even while CumulusMX is still the source, so the **History** section of the Station link page can show each finished day next to CumulusMX's.

- **The tables:** the site makes them itself when its database account may create tables. If the History section says they aren't there, it shows one line to paste in phpMyAdmin as the database administrator (`GRANT CREATE ON pws_cache.* TO 'pws_cache_rw'@'localhost';`). Pasting the `Monthly` and `Dayfile` parts of `tools/cache_setup.sql` works too.
- **Your older history:** step 3 of **Move from CumulusMX** copies everything CumulusMX recorded before the site's own first row, and converts CumulusMX's units. CumulusMX's database isn't changed. Copy while CumulusMX still uploads its live file: the copy reads CumulusMX's units from it.
- If the cache database can't be reached for a while, the rows wait (up to about two days) and are written when it is back.

<a id="uploads"></a>**Sending your readings on to weather sites.** CumulusMX could upload to sites such as PWSweather. Once your station sends directly to this site, the admin page **Uploads** (Site group) does that, whatever make your station is. From most to least widely used (our estimate):

| Site | What you type | How often | Sun / UV |
|---|---|---|---|
| Weather Underground | station ID, station key | Rapid Fire, 1–30 minutes | both |
| Windy | station ID, station password | 5–30 minutes | both |
| PWSweather | station ID, password or API key | 5–30 minutes | both |
| Weathercloud | Weathercloud ID, key | 10–30 minutes | both |
| CWOP / APRS | station ID (passcode only for licensed radio amateurs) | 5–30 minutes | sun |
| AWEKAS | user name, password | 1–30 minutes | both |
| OpenWeatherMap | API key (the station ID is looked up) | 5–30 minutes | neither |
| Windguru | station UID, upload password | 1–30 minutes | neither |
| WOW-BE (Belgium) | site ID, authentication key | 5–30 minutes | sun |
| Neverin (Croatia) | station key | 5–30 minutes | both |

The British Met Office's WOW closed in 2026, so it isn't on the list.

- **Connect:** open **Connect …** under the site's name, type the station ID and the password or key, add your authenticator code and press **Check and connect**. The login is checked with that site first and isn't saved when it is refused. The page says where to find each value. CumulusMX's `Cumulus.ini` holds the station IDs, but its passwords are scrambled.
- **Windy** needs the **station password** shown with your station under My Stations. The older kind of upload (an API key and a station number, used by some loggers) stops at the end of 2026.
- **PWSweather** matters if you use the free Xweather "PWS contributor" plan: that plan is for stations that share their readings.
- **How often:** choose it under each site. Readings go out as they arrive from your station, so this doesn't depend on the scheduled task. Sun and UV go along by themselves when your station has them and the site takes them.
- **Rapid Fire** (Weather Underground): choose it under **How often**. Every reading then goes out as it arrives, so it is as fast as your station sends to this site.
- **Missed readings** (Weather Underground, PWSweather, OpenWeatherMap): after a break, for example no internet, the readings in the site's own history are sent afterwards with their own times. To fill an earlier gap, up to 7 days back, use **Missed readings** under the site's name. This needs the site's database, and the weather site decides whether it shows them. Times when this server or your station was off can't be filled.
- **CWOP / APRS** never confirms a reading; the page links to where you can see what arrived. The station's position is part of each reading, rounded to about 1 km. The connection uses port 14580, which some rented web space blocks.
- **OpenWeatherMap** has no page to add a station. If your account has none, tick **Make the station** and the site adds it with your station's name, rounded position and height. A new API key can take up to two hours to work.
- **Only one sender for each site:** switch the same upload off in your logger, console or CumulusMX when you connect it here.
- **Pause**, **Resume**, **Send now** and **Disconnect** (forgets the password) are beside each site. A site that keeps refusing or not answering is shown on the Status page and in Recent activity and, with **Site problems** on, in Discord.
- The web server must be able to open `https` addresses (PHP's `openssl`). While CumulusMX is the source, the page sends nothing: use CumulusMX's own uploads.

**Setting up the sender:**

- **CumulusMX:** the page shows a ready-made line. In CumulusMX open **Settings → Third Party Uploads → Custom HTTP**, then:
  1. Open **Custom HTTP call - Seconds Interval** and tick **Enabled**.
  2. Under **HTTP URLs**, paste the line into the **URL** box.
  3. Leave **Use POST rather than GET** unticked (the site accepts both, GET is simpler).
  4. Set **Interval (seconds)** to **30** and press **Save** at the bottom of the page.
- **Ecowitt and similar:** in the WS View Plus or Ecowitt app choose **Customized**, protocol **Ecowitt**, your site's name as the server, the path shown on the page, port 80. These consoles send plain `http` only.
- **Weather Underground style** (Ambient's custom server, WeeWX, Meteobridge): send to the address; the code may also go in the password field.
- **WiFiLogger / WiFiLogger2** (in a Davis console): on the logger's own page open **Setup → Custom Export Setup**. Under **HTTP -> PHP -> MySQL export settings** set **Mode** to **WFLEXP JSON**, paste the address the Station link page shows for the WiFiLogger (the one ending in `station-in.php/<code>`) into **Your Server**, set **Interval** to **60** seconds and press **Save**. The logger sends only to the normal web port, so an address with a `:port` in it doesn't work. The logger also sends the console's own highs and lows for the day, and the site uses those.
  - **If CumulusMX reads the same logger:** with the logger's **TCP Port** setting on **Pause** (its System page), a connected CumulusMX stops all of the logger's own work, so it sends nothing and its own pages show frozen readings and an old time. In CumulusMX set **Settings → Station settings → Davis VP/VP2/Vue → TCP/IP settings → Disconnect period** to **10**. Once a minute CumulusMX then lets go for 10 seconds and the logger takes its turn.
  - Use one sender at a time: switch CumulusMX's Custom HTTP test off while the logger sends.

A message with a wrong or missing code is refused, and the page says so. If a station's format isn't recognised, open **The last messages exactly as they came** under "Readings received": it shows what arrived, with the code, passwords and the device's own addresses blanked. **Make a new address** stops the old one at once; **Switch off** also deletes the received readings (the weather page then uses CumulusMX's file while it still uploads one).

## Running without a weather station

Choose **No station** in the setup guide or on the Station page. There is nothing to connect, and no key or database is required.

| | Without any key | With a key |
|---|---|---|
| **Current weather** | Estimated by computer weather models (Open-Meteo). The header says **Estimated**. | **Windy** (free) or **Xweather**: temperature, humidity and dew point measured by a nearby station. The header then says **Live**, and a line under the numbers names the station. |
| **Forecast** | Open-Meteo | Xweather, with Open-Meteo as the fallback |
| **History, records, wind rose** | Open-Meteo's model history. It fills in a few years at a time over the first page views, back to 2001. | The same |
| **Warnings** | In Japan: JMA. In the USA: the National Weather Service. In Europe: MeteoAlarm. Elsewhere the page says that it doesn't show warnings. | Xweather: official warnings in the countries it covers |
| **Rain in the next hour, lightning, air-quality map** | Left out | Xweather |

- **Which nearby station is used:** first a personal station on Windy within 5 km, with a reading from the last 30 minutes. If there is none, the nearest station Xweather knows within 15 km, with a reading from the last hour. Either must be at most 150 m higher or lower than your place. Windy also needs the [scheduled task](#the-scheduled-task), which fetches its station list.
- **Left out without a station:** the sunshine counter, the two-second wind reading, the CumulusMX forecast sentence and the admin area's Forecast check.
- **Getting a station later?** Choose **My own weather station** on the Station page, then follow [Connect your station](#connect-your-station).

## The scheduled task

One small program does everything that has to happen while nobody has the page open. Your server runs it **every minute**, or as often as your host allows. The last step of the setup guide shows the command for your server; copy it from there.

| What it does | How often |
|---|---|
| Renews the **airport list** (the site comes with one, so the airport card works from the start) | once a month |
| Renews the list of **nearby Windy stations**, if you add a Windy key | once a day |
| Keeps the **lightning log** and, in Japan, the **snow log** (both need the [cache database](#cache-database)) | while there is thunder about / every hour |
| Draws the **coast and towns** for the strike map | once, and again if you move |
| Looks for **problems** (no live data, a service not answering) for the admin area | every minute |
| Saves the forecasts for the admin area's **Forecast check** (with a station) | once a day |
| Sends the weather cards, weekly summary, warnings and lightning messages to your **Discord** channels, if you add any; registers the **/weather** command with Discord again when it changes | cards at their times; warnings and lightning every minute |
| Sends the **phone alerts**, if you switched them on | every minute |

**The site works without it.** You then miss the parts in this table, and the airport list stays as old as your download.

**On rented web space:** open **Cron Jobs** in the control panel and choose **Once per minute**, or the shortest time your host allows (see [below](#if-your-host-runs-it-less-often)). The command looks like this:

```
/usr/local/bin/php /home/you/public_html/tools/every_minute.php >/dev/null 2>&1
```

The end part stops the host from sending you an e-mail every time. Keep the space between `/dev/null` and `2>&1`: without it the task never runs.

**On a Synology NAS:** **Control Panel → Task Scheduler → Create → Scheduled Task → User-defined script**, user `root`, daily, repeating **every minute**, with **Last run time 23:59** (DSM may fill in an earlier time and then stops for the rest of the day). The command looks like this:

```
/usr/local/bin/php82 /volume1/web/weather/tools/every_minute.php
```

Use Web Station's PHP by its full path: the plain `php` on a NAS usually can't reach the database. `ls /usr/local/bin/ | grep php` lists the ones you have.

**Does it run?** The setup guide's last step, the admin Status page ("Scheduled task") and the admin **Scheduled task** page show when it last ran and how often it really runs; the Scheduled task page also shows the command again. To see what it does, run the command by hand with ` -v` at the end.

### If your host runs it less often

Most shared hosts limit how often a task may run. 15 minutes is common (for example Bluehost, HostGator and A2 Hosting), others allow 5 or 10. Some accept "once per minute" and then run it every 15 minutes without telling you. The site measures the real interval by itself, so there is nothing to set: after three runs the Status page shows, for example, "runs about every 15 minutes".

| | What changes when it runs every 15 minutes |
|---|---|
| **The weather page** | Nothing: readings, forecasts and warnings load when someone opens it |
| **Lightning log** | Up to two thirds of the strikes are missed while nobody has the page open, because each run only sees the last 5 minutes. The strike map says how complete its log is |
| **Discord** | Cards, warnings and lightning messages come up to 15 minutes later. "Lightning has passed" waits for 45 minutes without a strike instead of 30 |
| **Discord warnings from MeteoAlarm** (Europe without an Xweather key) | Not sent when the task runs less than about every 7 minutes: MeteoAlarm's rules allow at most 10 minutes' delay |
| **Phone alerts** | Come up to 15 minutes later (visitors are told so); no MeteoAlarm warnings, as with Discord |
| **Problem checks** | Problems are noticed up to 15 minutes later |
| **Snow log, forecast check, airport and station lists** | Nothing |

### An outside timer instead

A free timer service on the internet can run the task every minute instead. In the admin area, open **Scheduled task** (System group) and press **Make a timer address**. You get a secret address like `https://your-site/tick.php?k=…`, with a **Copy** button. Then:

1. Make a free account at [cron-job.org](https://cron-job.org) and confirm your e-mail.
2. Press **Create cronjob**, paste the address as the URL, choose **Every 1 minute** and press **Create**.
3. Within a few minutes, the Scheduled task page shows a run "By the outside timer", and the Status page says it runs every minute.

Leave your host's own task as it is: the two never run at the same time, and the site runs it at most once in 45 seconds however often the address is opened. Any other service that opens a web address once a minute works too. The timer service only gets "OK" back.

Keep the address private: anyone who has it can make your site run its checks (nothing more, at most once a minute). **Make a new address** replaces it (the old one stops working at once, so give the timer service the new one), and **Switch off** stops it. The address needs your site's public `https://` address, which the page takes from the **Search** page. Other ways to get every minute: a virtual server (VPS), or a computer at home such as a NAS or Raspberry Pi.

**Set up before December 2026?** The separate tasks for `tools/build_airports.php` and `tools/build_windy.php` are no longer needed; you can delete them. A command that still says `tools/lightning_watch.php` works, but the Status page asks you to change it to `tools/every_minute.php`.

## Where to run it

### At home

Everything runs on one machine: a **Synology NAS** with Web Station (how this project is run), a **Raspberry Pi** with Apache, PHP and MariaDB, or a **Windows PC** with a ready-made package such as XAMPP.

To let people on the internet see it, either forward a port on your router to the server, or (easier and safer) use a **Cloudflare Tunnel**: free, no open ports on your router, and HTTPS included. The admin area stays closed to the internet: it only opens from your home network.

**Optional extra lock:** in `admin/.htaccess`, remove the `#` in front of the line that starts with `# Require ip`. The web server itself then also refuses every address outside your home network. Don't do this on rented web space: it would lock you out.

### On rented web space

The site's files live at a hosting company; the station and CumulusMX stay at home. You are never on the server's own network there, so the setup guide asks where the admin area may be opened from:

- **Anywhere** (right for most people): with your password, the code from your phone, and only over https://.
- **Only this internet address:** safer, but many home addresses change now and then, and you would then be locked out.

The answer is kept in `admin_data/access.json`. To change it, delete that file in the File Manager and set `admin_from` in `station_config.php`, which explains the choices.

### Which web address: a folder, a subdomain or the whole domain

| Where | Example | Good to know |
|---|---|---|
| **A folder** | `https://example.com/weather/` | Easy to add beside an existing website. |
| **A subdomain** (recommended) | `https://weather.example.com/` | The site gets a space of its own and a short address. Needs a DNS record and a "virtual host" pointing at the folder (Synology: Web Station → Web Portal; at a host: "Subdomains"). |
| **The whole domain** | `https://example.com/` | Fine when the domain is only for the weather. Not if another site already lives there: this site's rules and folder names (`admin/`, `data/`, `tools/`, …) would then apply to the whole domain. |

**Moved the site to another folder?** Change the path in the scheduled task, and where CumulusMX sends its file.

**Search engines:** `robots.txt` is only read at the root of an address. In a folder, the admin Search page shows the lines to add to the domain's own robots.txt, if you manage it.

## Your station's settings

Your place, name and where the weather comes from are on the admin **Station** page. Change them there whenever you like.

<img src="images/admin-station.webp" alt="The admin Station page: the choice between your own station and no station, a search box for your town, a summary with the position, time and airport, and boxes for the name" width="720">

- **Find your place:** type a town, coordinates (`40.71, -74.01`) or paste a link copied from Google Maps or OpenStreetMap. **Check on a map** shows the point.
- Positions are rounded to two decimals (about 1 km), because visitors can see them.
- **CumulusMX's live file is already on this server:** where the site reads the live readings, if not in its own `data` folder. See [Is the file already on this server?](#same-server)
- The values are kept in `admin_data/station.json`, which updates never touch. They win over the settings files below; **Use the files instead** at the bottom of the page goes back to those.

### Setting it in the files instead

You only need this if you don't want to use the admin area. Once something is saved on the Station page, these station values in the files are no longer used (`admin_pw_min` and `admin_from` still are).

| File | What to change |
|---|---|
| `station_config.php` | Settings for the server side, all in one file: `lat` and `lon` (your position: north and east positive, south and west negative), `timezone` (e.g. `'Europe/Paris'`), `user_agent` (a short name for your site that outside services see, e.g. `'smithville-weather'`), `name` (your station's short name, shown in the admin area and your authenticator app, e.g. `'Smithville'`), `admin_pw_min` (shortest admin password, 8 or more) and, in Japan only, `jma_feed` and `jma_area` (see Warnings below) and `jma_snow` / `jma_precip` (see Snow from JMA below; `''` elsewhere). |
| `modern-assets/js/config.js` | Settings for the page:<br>• `CFG.lat`, `CFG.lon`: your position, the same as in `station_config.php`.<br>• `LOC_HOME`: your time zone (`tz`, e.g. `'Europe/Paris'`), optional short name (`tzAbbr`), town (`name`), region, country and two-letter country code (`cc`). The page title, heading, "Now in …", "Back to … station" and the warning messages are built from these.<br>• `LOC_HOME.horizon` (optional): what hides the real sunrise at your station, e.g. `'The hills to the east'`. Leave it out and the sunrise tip says "Hills or buildings".<br>• `CFG.stationModel`: your station's make and model, e.g. `'Ecowitt WS90'`. It is shown in the header chip and the footer.<br>• `CFG.airport`: your nearest airport's 4-letter ICAO code.<br>• `CFG.radar`: change `lat=` and `lon=` in the address to your position.<br>• `CFG.snowJma`: `true` shows snow from JMA (Japan only, see Snow from JMA below); `false` elsewhere. |

### Warnings

Which source the home station's warnings come from depends on your station's country. The Station page sets this for you; the file settings named here are only for setting it by hand:
- **In the USA and its territories (`cc`: `US`, `PR`, `GU`, `VI`, `AS` or `MP`):** warnings come straight from the US National Weather Service, for your station's position, checked every minute. Free, no key, nothing to set up; with an Xweather key, Xweather is the backup.
- **In Europe:** with an Xweather key, warnings come from Xweather (they usually arrive sooner there), and MeteoAlarm is the backup. Without a key they come from MeteoAlarm, the shared service of 39 European weather services. Free, no key, nothing to set up.
  - To know which warning area a place is in, the [scheduled task](#the-scheduled-task) makes a small map of Europe's warning areas by itself: it downloads MeteoAlarm's list (about 31 MB) once, looks for a newer one every 30 days, and keeps about 2 MB in `meteoalarm_data/`. The admin area's **Status** page shows it. It is only made when your station is in Europe or visitors can choose other places.
  - Until that map exists, warnings for some countries show as "Warnings unavailable", never as "No active warnings".
  - MeteoAlarm's terms ask for the weather service's name, the time of issue, a link to meteoalarm.org and its sentence about time delays. The page shows all of them by itself: please don't remove them.
- **In other countries outside Japan:** warnings come from Xweather automatically, for your station's position (`lat` and `lon` in `station_config.php`). Nothing else to set up.
  - Xweather carries official alerts for the US, Canada, Mexico, Brazil, most of Europe (including the UK), South Africa, India, South Korea, Japan and Australia.
  - In other countries the warning strip says "No warning feed for this country".
- **The wildfire chip** (stations and visitors' places in the USA) needs no setup or key. To see what it looks like, add `?firedemo=1` to the page's address: the fires are made up and marked as a preview.
- **The red banner for life-threatening warnings** needs no setup. To see what it looks like, add `?warn=tornado` to the page's address (or `emergency`, `flood`, `hurricane`, `evacuation`, `jma4`, `jma5`, `stale`): it is marked "Preview, not a real warning", and only you see it.
- **In Japan (`cc: 'JP'`):** warnings come straight from the Japan Meteorological Agency, which is more detailed.
  - In `config.js`, set `CFG.warnJma` to your prefecture's feed and `CFG.warnArea` to your municipality's JMA code.
  - Put the same feed address in `station_config.php` (`jma_feed`) and the same municipality code (`jma_area`; the lightning task uses it to see a thunderstorm advisory).

### What phone alerts need

Phone alerts are off until you switch them on (admin area → **Phone alerts**). That page checks the points below for your server.

**For any alert:**

| Needed | Why, and what to do |
|---|---|
| **An https:// address** | Browsers allow notifications only on secure pages. Opened by a plain `http://` address, for example by the server's name at home, the page shows no **Alerts** button. Enter your https address on the admin **Search** page. |
| **The scheduled task** | It checks the weather and sends the alerts ([how to set it up](#the-scheduled-task)). Every minute is best: if your host runs it every 15 minutes, alerts can come that much later. |
| **PHP's `openssl`** | It encrypts the alerts. Most servers have it on. |
| **Your contact on the privacy page** (recommended) | Privacy rules expect visitors to see who runs the site. Enter it on the admin **Privacy** page. |

**For each kind of alert:**

| Alert | Also needs |
|---|---|
| **Official warnings and advisories** | Japan, the USA and its territories: nothing more. The 39 countries of MeteoAlarm in Europe: nothing more if the scheduled task runs at least every 7 minutes, otherwise an Xweather key. Elsewhere: an Xweather key, and a country whose warnings Xweather carries ([Warnings](#warnings)). |
| **Lightning nearby** | A weather station, an Xweather key and the [cache database](#cache-database). |
| **Frost tonight** | Nothing more: the forecast comes from Open-Meteo, free and without a key. |

**On the visitor's device:**
- **Android phones and tablets, and computers:** a current browser such as Chrome, Edge, Firefox or Safari, with notifications allowed for your page.
- **iPhone and iPad:** iOS or iPadOS 16.4 or newer, and the page [added to the Home Screen](user-manual.md#add-to-home-screen) and opened from there.

Visitors don't see a choice that your site can't offer.

### Snow from JMA (Japan only)

In snowy places a rain gauge clogs with snow and reads nothing. In Japan the page can show the snow on the ground and the precipitation measured by a nearby **heated** JMA rain gauge (Now card, Rain & snow card, a Snow tab in Last 24 hours, and "Snowfall / Deepest this winter" in the records card). Everything appears only while there is snow.
- The Station page suggests the nearest stations and fills them in. By hand, set two JMA AMeDAS station numbers (5 digits) in `station_config.php`:
  - `jma_snow`: the nearest station that **measures snow depth** (not every station does). Fujisato uses `'32126'` (Takanosu, 12 km).
  - `jma_precip`: the nearest **rain gauge** (in snowy regions JMA's gauges are heated). Fujisato uses `'32071'` (Fujisato, 3 km).
  - To find numbers: open JMA's AMeDAS map (https://www.jma.go.jp/bosai/amedas/), click a station near you and choose *Snow depth* (積雪深) to see if it measures snow; the number is in the page address (`amdno=32126`). Or search `https://www.jma.go.jp/bosai/amedas/const/amedastable.json` for your town's name.
- `CFG.snowJma` in `config.js` switches it on the page (`true`).
- **Outside Japan:** set both to `''` and `CFG.snowJma` to `false` (the Station page does it for you). Snow depth then works by itself, for your own station and for places visitors choose, with no key and nothing to set up: in the **USA** from the nearest suitable station (ACIS, one reading a day), in **Canada** from Environment and Climate Change Canada (hourly), in **Switzerland** from SLF, in **Sweden** from SMHI (daily), in **Finland** from the Finnish Meteorological Institute (hourly), and everywhere else as an estimate from Open-Meteo, marked with **~**. Mountain areas without a station nearby show no figure, because the estimate is too often wrong there. There is no "gauge may be blocked" note and no winter total outside Japan.
- **Places visitors choose in Japan** need no setup, wherever your own station is: the page finds JMA's best snow gauge near the place and the warnings of its town by itself (no key, no scheduled task). Their hours are not logged, so places have no winter totals.
- **Snow log (for the winter totals):** the cache database table `snow_hour` ([Cache database](#cache-database)) keeps one row per hour, because JMA only keeps the last few days online. The every-minute task (Optional extras, lightning log) writes it, also when nobody has the page open. Without the table or the task everything else still works; only "Snowfall this winter" and "Deepest this winter" are missing.
- **Testing it (any time of year):** add `?snowdemo=1` to the page address, for example `https://example.com/pws/?snowdemo=1`. The page then shows made-up winter snow, so you can see everything without waiting for real snow:
  - the "Snow on the ground" line and the snowy ground in the Now card;
  - the Rain | Snow switch, its Snow side and the "Gauge may be blocked by snow" note in the Rain & snow card;
  - the Snow tab in Last 24 hours;
  - "Snowfall this winter" and "Deepest this winter" in the records card.

  Nothing is fetched from JMA in this mode and nothing is written to the snow log; only your own browser sees it, and only while the address has `?snowdemo=1`. Open the page without it to go back to the real data. The demo is shown only at your home station, and only when `CFG.snowJma` is `true`. The gauge note appears only when your own gauge shows less than half of the demo's 12.5 mm today, so on a rainy day it may not show.
- **Checking the real data:** open `snow.php` in a browser (see Troubleshooting, "No snow shown in winter").

### Language files

Nothing to change: all messages use your town's name from `LOC_HOME`. **Optional:** to show the name in another language (for example your town in Japanese script on the Japanese page), use **Add a text that is not in the list** on the admin Languages page, or add a line such as `'Smithville': 'スミスビル',` to that language's file in `modern-assets/js/lang/`. Do the same for your region, country and `horizon` text if you like. The existing `Fujisato`, `Akita` and `The mountains around Fujisato` lines are for the original station; they do no harm and can stay.

### Nice to have

- **Aurora advice:** automatic. A station in Japan (`cc: 'JP'`) gets Japan-specific wording; anywhere else, the advice is worked out from your latitude, as it is for visitor places.
- **Favicon:** the browser-tab icons in `modern-assets/icons/` show a sun and cloud over mountains, one for each season. The Now card's landscape changes with the same seasons; add `?season=spring` (or `summer`, `autumn`, `winter`) to the address to check how both look. Replace them with your own if you like. The admin area uses copies of the same four with a wrench badge (`admin/assets/favicon-<season>.svg`); if you replace the site's icons, copy them there too and keep the badge part at the end of each file.
- **Home screen icon:** visitors can add the page to a phone's home screen or install it on a computer (`manifest.php` gives the name, colours and icons; no offline storage). The icons are PNG pictures of the same four seasonal designs: `modern-assets/icons/app-<season>-192.png` and `-512.png` (rounded), `-mask-512.png` (square, Android cuts its own shape) and `-180.png` (iPhone and iPad). The name is the page title ("Fujisato Weather"), with the place under the icon when it is 12 letters or fewer, else "Weather". If you replace the favicons, make these pictures from them too, at the same sizes.
- **Road conditions chip:** set an optional `roadPlace` in `xweather_config.php` (a point on a road you care about) or leave it out.
- **Place picker:** to show only your own station, set `CFG.places` in `config.js` to `false`.
- **Strike map background:** nothing to do. The every-minute task makes a new map of your coast and towns by itself after you change your station's place (Optional extras, Lightning log step 7).

## The admin area

The site has a private admin area at `/admin/` (for example `http://192.168.1.20/pws/admin/`). Its pages are listed in a menu on the left, in three groups: **Monitor** (Status, Visitors, Feedback, Forecast check), **Site** (Station, Layout, Look, Notice, Languages, Search, Discord, Phone alerts, Privacy) and **System** (Scheduled task, Database, Keys, Backup, Updates). On a phone or tablet the list is folded behind the **Menu** button at the top. A number beside **Feedback** counts new messages; a red dot beside **Updates** means a newer version is out. The pages:

<img src="images/admin-status.webp" alt="The admin Status page on a new install: the page menu on the left, 3 problems and 3 to check, with rows for the live file, history database and Xweather key" width="720">

*The Status page on a new install that is not set up yet: each row says what is missing and what to do. Once everything is set up it says "Everything is working".*

- **Status:** whether CumulusMX is sending data, whether the databases connect, how many outside requests were used today, when the scheduled tasks last ran, and the server's settings. Green **OK**, amber **Check** and red **Problem** badges, each with a hint on what to do.
  - **CumulusMX version:** compared with the newest release on GitHub (asked at most every 12 hours). When a newer one exists the row turns red with an **Update** badge (press it for the release notes) and links to the release notes and the download. Read the notes before updating.
  - **Console chip** (beside "Everything is working"): the console's battery and reception, for example "Console: OK · 4.7 V · reception 98 %". Click, tap or point at it for the details (transmitter battery, packets, CRC errors, firmware, CumulusMX's latest message). It turns amber or red when the battery is low or reception is poor. When your station sends directly through a WiFiLogger (Station link), the console's and transmitter's battery come from the logger by itself, and reception from the [reception check](#reception-check) once you switch it on; the details also show the logger's Wi-Fi signal and how long it has been running (a short time means it restarted). With CumulusMX it needs the small extra file described in [Console details for the admin area](#console-details-for-the-admin-area); until then it says "Console: no details yet".
  - **Recent activity:** the 5 newest entries of two logs: admin changes and sign-ins, and **problems** the every-minute task noticed (live data stopped, no new history rows, an outside service not answering, the console losing contact or a low battery), each with a second "Fixed" line when it is over and how long it lasted. The filters show older entries: **Today / 7 days / 30 days / All**, **From / To** dates, **Show** (everything, admin changes, problems) and a **Search** box. The problem checks need the every-minute task in [Optional extras](#optional-extras) (Lightning log); without it only admin changes are listed. Both logs keep their own size down: at about 1 MB (admin) or 0.5 MB (problems) the file moves to one older copy (`log.old.jsonl`, `health.old.jsonl`), so they never grow past about 2 MB together. Only changes are logged, so years fit easily.
- **Visitors:** how the site is doing, for the last 7 days, 30 days, 90 days or year: page views and visitors in a chart (per day up to 30 days, per week for 90 days and a year), with **Show the numbers** for a short table by week (or by month for a year, by day for 7 days), newest first; open a week or month to see its days, and **Views a day** compares a partial week or month fairly with full ones, whether people look at your station or other places, which places, countries, languages, phones or computers, browsers, units, theme, and which sites linked to yours. Each list shows its top 10; **Show all** under a longer list opens the rest in the same card, with a **Find** box when there are more than 25. (On one day the first 200 different places are kept by name; any more are counted together as "Others".) Counted anonymously: only daily totals are kept, never addresses, and nothing at all from browsers that ask not to be tracked, from robots, or from your own home network (shown apart as **your own visits**). "Visitors" are added up day by day, so someone who came on 3 days counts 3 times. Countries appear when the site is behind Cloudflare (directly or through a Cloudflare Tunnel), which tells the server each visitor's country; in Cloudflare's dashboard, **Network → IP Geolocation** must be on (it usually is). If the list stays empty, open **Last messages received**: each message says the country Cloudflare sent, or "via Cloudflare, no country sent" when that setting is off. Also on this page:
  - **Script errors in visitors' browsers:** when part of the page fails in someone's browser, the browser reports the error message, file and line, with its name (e.g. "Chrome · Android") and the site version. The same error is one row with a count. **Clear the list** after a fix, so only new reports show.
  - **Requests to outside services:** requests per day to Xweather, Open-Meteo and the others over the last 30 days, with the daily limit drawn in when a day comes near it (needs the cache database).

  The counts are kept in `admin_data/visits/` (one small file a day, kept 400 days); the page sends them to `hit.php`. Nothing needs setting up.
- **Forecast check:** which forecast comes closest at your station. Every morning at 6:00 the every-minute task saves what Xweather (as the forecast tiles show it, and the same Xweather forecast counted midnight to midnight), the JMA models, ECMWF and GFS forecast for the next 7 days; after each day it compares them with your station's real high, low and rain (in Japan, rain from JMA's heated gauge nearby when it has the whole day, because snow plugs a station's gauge). Pick **How far ahead** (the same day, tomorrow, 2, 3 or 5 days), the **Period** and the **Units** (°C, mm or °F, in) in the three labelled rows of buttons. **How the check works** and **How these scores work** open short explanations; the best value in each column of the score table is marked with ✓. It shows the closest source in words, each source's typical miss and whether it runs too warm or too cold, how often it got "rain or not" right, highs and lows as lines, and every day in numbers. Needs the every-minute task; the first comparison appears the day after it first runs, and a fair verdict after about a week. Cost: no extra Xweather requests on most days (it uses the page's saved forecasts) and one Open-Meteo request a day. Files: `admin_data/fclog/` (kept 14 months).
  - **Forecast on your page:** choose which forecast your own page shows: **Xweather** (the usual source; Open-Meteo's best match on a site without an Xweather key), **JMA**, **ECMWF** or **GFS**, then press **Save source**. It changes the 5-day, 2-week and hourly forecasts together, for your own place only. JMA, ECMWF and GFS come through Open-Meteo, free and without a key. What a model doesn't give (JMA has no chance of rain and covers only about 10 days) is filled in from Open-Meteo's best match, and if your choice can't be reached the page shows the usual source. The page's footer names the model. This also works without a station.
  - **Recommendation:** the site compares the sources every day and tells you when another one is clearly closer than the one on your page: a notice on the **Status** and **Forecast check** pages and a dot beside **Forecast check** in the menu, with **Switch to …** and **Not now**. It needs 30 days that both sources have, forecasts made 1 to 3 days ahead, highs and lows at least 0.5 °C and 15 % closer, "rain or no rain" no worse, and all of that for 7 days in a row, so the first one can come about 5 weeks after the every-minute task started. Until then the page shows how many days are compared and who is ahead. Nothing changes until you press **Switch**; after a change or **Not now** it stays quiet for 30 days.
  - **Why Xweather's tile low can look wrong:** Xweather's forecast days run from 7 am to 7 am, so the low on a tile is usually the *next* morning's, while your station's daily low is midnight to midnight. The page measures that separately ("Xweather, midnight to midnight").
- **Station:** whether the weather comes from your own station or from outside services, where home is and what it is called ([Your station's settings](#your-stations-settings)). Change it here if you move or want another name; saved answers for the old place are thrown away.
- **Notice:** a short note for every visitor under the page header, for example "Site maintenance on Sunday from 10:00 to 12:00". Switch it on or off, choose **Information** (your accent colour) or **Warning** (amber), and optionally a start and end time in station time: with an end time it hides itself, also on pages already open. **B**, **I** and **U** wrap the selected words in `**bold**`, `*italic*` or `__underline__`; the site turns those marks into formatting and never accepts HTML. Up to 200 characters, one line, not translated; the count of characters left, top right of the box, turns amber with 40 left and red with 10 left. Visitors can close it; a changed notice shows again.

  <img src="images/admin-notice.webp" alt="The admin Notice page: a text box with B, I and U buttons, the characters left, and a preview of the notice" width="720">
- **Feedback:** messages visitors sent with the **Send feedback** link at the bottom of the weather page (a bug, an idea, a translation, or something else), newest first, with the time, the language, the place they were looking at, their browser and the page version. A number beside **Feedback** in the menu shows how many are new; messages from your own home network are marked. **Reply to …** opens your email program when the visitor left an address. **Delete** removes one message, **Delete all messages** the lot. Messages stay until you delete them, at most 12 months (the newest 500 are kept) in `admin_data/feedback.json`, blocked from the web; nothing is e-mailed or sent to another service. Against floods, one visitor can send 5 messages a day and everyone together 100; robots and other sites are ignored. Switch the form off under **Layout** (Extras: Feedback form). At the bottom, **A problem with the software itself?** links to the project's GitHub page to report a bug (your version and PHP version are filled in) or suggest an idea or better translation.
- **Station link**: a secret address a station can send its readings to, with a comparison against CumulusMX. Choose it as the source on the Station page. See [Stations that send their readings](#stations-that-send-their-readings).
- **Uploads** (only with a station): sends your readings on to ten weather sites such as Weather Underground, Windy and PWSweather. See [Sending your readings on](#uploads).
- **Move from CumulusMX** (only with a station): five guided steps from CumulusMX to the station sending directly, with the history copy and its progress. Same section.
- **Layout:** which cards your visitors see and in what order (tick boxes, ↑/↓ buttons or drag), with a preview for wide screens and tablets that warns when a hidden card leaves an empty space. Also the extras: the earthquake chip, the wildfire chip (USA), whether visitors may look at other places, tides for visitor places near the sea (Astronomy card), the climate reports (a table of any month or year from your own history, linked from the History card; they replace CumulusMX's NOAA reports and need no setup), and the feedback form. A hidden card also stops fetching its data (for example no airport reports while the airport card is hidden). Press **Save layout**; visitors get it on their next page load. **Back to the original layout** undoes everything.

  <img src="images/admin-layout.webp" alt="The admin Layout page: a list of cards with tick boxes and up and down buttons, and a preview" width="720">

  **Name on the radar map**, further down the same page, decides whether a place's name stands beside its dot. The map prints the names of bigger cities itself, so there the name would appear twice; a small town it doesn't name would be only a dot. There is one tick box for your own station (on at first; switch it off if the map already prints your town's name) and one for the places visitors pick (off at first). The pictures show both choices for London and for a small town. **Back to the original layout** leaves these two boxes as they are. Doubled names only happen on the English page: in other languages the page writes the town names itself, and never one twice.

  <img src="images/admin-radar-name.webp" alt="The Name on the radar map section: two tick boxes, and pictures of London and Fujisato with the name on and off. With the name on, London appears twice" width="720">
- **Languages:** which languages visitors can pick (tick boxes) and the **default** language, shown to visitors whose browser asks for a language you haven't switched on. With only one language on, the language button in the header is hidden. Once you have saved this list, a language added by a later version (Italian and Dutch arrived in December 2026) starts switched off: tick it here to offer it. Below that, a **translation editor**: pick a language, find a text (search, or show "Changed by you" / "Not translated yet"), type your own wording in its box and press **Save this page**. You can reword the English too. Leave a box empty, or press **Use the original**, to go back. **Add a text that is not in the list** is for text the built-in translations don't have, such as your town's name in another language (type the English exactly as the page shows it). The editor refuses wording the page couldn't use safely: the characters `< > & "` where the English has none, and `{…}` slots the English doesn't have (a slot such as `{p}` is filled in by the page; leaving one out is allowed but that value then never shows). Texts that start or end with a space show it as ␣: keep it. **Download my changes** saves them as a file, for example to send better wording to the project so everyone gets it.

  <img src="images/admin-languages.webp" alt="The admin Languages page: tick boxes for the languages, the default language, and the translation editor" width="720">
- **Look:** the theme new visitors see first (dark, light, **Auto** by sunrise and sunset at the station (or at the place their browser last showed), or following their device's setting; visitors can still switch, and their choice is remembered), whether the Theme button offers **Auto** (light at sunrise, dark at sunset, together with the Now card's day and night sky; on by default; switched off, the button is hidden and visitors who had picked it get the theme for new visitors), the **accent colour** (Sky blue, Teal, Indigo, Violet, Slate grey, Fuchsia, or your own colour) and the **font** (Manrope, Atkinson Hyperlegible Next, Inter, Nunito, Roboto Slab, or the visitor's own font). The accent is used only for buttons, selected choices, links and the keyboard-focus outline; weather colours never change. Every preset passes WCAG AA contrast in both themes. For your own colour the page works out a lighter shade for the dark theme and a darker one for the light theme where needed, and shows each check live. All fonts are stored on your site (`modern-assets/fonts/`, licences in the `OFL-*.txt` and `LICENSE-RobotoSlab.txt` files there); Japanese, Chinese and Korean text uses the visitor's own font.

  <img src="images/admin-look.webp" alt="The admin Look page: theme for new visitors, the Offer Auto tick box, and accent colour cards with previews" width="720">
- **Search:** how the site appears in search engines and in link previews (chat apps, social media). The page's front door `index.php` writes the station's name, a one-line description, the address of every language version and a share picture into the page before it is sent, in each visitor's language, so search engines see "Fujisato Weather" (your town) rather than "Weather". Here you can switch listing off (every page then says "noindex"), set the **public address** when the server can't see it itself (some proxies change it; leave it empty otherwise), see the address visitors from the internet actually use (noted from their visits in `admin_data/seo-seen.json`, counted once an hour; the previews use it, because the admin area itself is opened by the home address), preview the search result in every language, and see the lines for robots.txt. Pages for a visitor's chosen place and preview links are never listed. The place names come from the Station page and their translations from the language files; the description can be reworded on the Languages page (search for "Live weather from"). The tips at the bottom explain Google Search Console and Bing Webmaster Tools.
- **Discord:** weather in Discord channels: in your own server, and in friends' servers that give you a link. Each channel chooses what it gets:
  - **Light:** the weather card every morning.
  - **Standard** (the start for a new channel): the morning card, official warnings and lightning nearby.
  - **Weather fan:** Standard, plus an evening card that looks at tomorrow and a weekly summary.
  - **Custom:** tick each part yourself (morning card, evening card, warnings, lightning, weekly summary).

  The parts:
  - **The weather card** is a picture (the place, the temperature now with today's high, low and wind, the last 24 hours as a line, and the next five days) with a short message that says the main facts in words, the station's own forecast sentence and yesterday's high, low, rain and sunshine. The evening card shows tomorrow first and today's high, low and rain.
  - **The weekly summary** (once a week, Mondays at 08:00 to start with) is a picture of the last 7 finished days: the warmest and coldest day, the rain total and on how many days, the sunshine (or, without a sunshine sensor, the strongest gust), and a chart with each day's low to high, the 0° line and each day's rain. The message adds how the week compared with the one before (warmer or colder on average, wetter or drier, sunnier or not). It needs your own station and its history database, and at least 4 of the 7 days in it; otherwise nothing is sent that week and the page says why.
  - **Warnings:** in Japan from the Japan Meteorological Agency for your station's town, in the USA from the National Weather Service (no key), in Europe without an Xweather key from MeteoAlarm (only when the [scheduled task](#if-your-host-runs-it-less-often) runs at least about every 7 minutes), elsewhere Xweather's official alerts (about 50 countries; needs an Xweather key and costs one access every 10 minutes while a channel wants warnings). A new message comes when a warning is issued or gets stronger; when one ends, the same message is changed, and it says **All clear** when none is left (changes notify nobody). When a newer warnings message is posted, the older one says it was replaced. Advisories (the lighter alerts; in Japan 注意報) are left out unless you tick **Advisories too**: in winter there are many.
  - **Lightning nearby:** one message when strikes come within 25 km (16 mi) of the station, showing the closest strike and the counts. It changes itself every couple of minutes while the storm lasts and ends with **Lightning has passed** after 30 minutes without a strike (longer when your host runs the scheduled task rarely). It needs your own station, an Xweather key and the [cache database](#cache-database) with its lightning tables (the lightning log).
  - **What this site can send** on the page says which parts work on your site and, if not, what they need.

  **Your channels** (at the top of the page) lists every channel, one row each:
  - its name (the one you typed: Discord tells a site the channel's number, not its name) and its state: **Active**, **Paused** or **Link no longer works**;
  - what it gets, when it last got a message, and **Open in Discord** (opens that channel in Discord; for channels added before 17 December 2026 it appears after **Check all links**);
  - **Pause** / **Resume**: one click, the settings are kept; **Remove**: asks first, then the site stops posting there and forgets the link (also delete the webhook in Discord to be safe);
  - **Settings**: folds out under the row (one channel at a time), with everything below.

  **Check all links** (under the list) asks Discord whether each link still works, without posting anything, and marks the ones that don't. The message after any button is shown in the row or section where you pressed it.

  Settings per channel:
  - **Times, units and language:** the morning card's time (in your station's time zone, 07:00 to start with), the evening card's time (19:00), the weekly summary's day and time, units (°C with km/h and mm, °F with mph and inches, or °C with mph and mm), and the language of the cards, messages and alerts (any of the site's ten languages, whether or not they are switched on for the page; a new channel starts in the page's default language). Dates and numbers follow the language (for example 5,6° in German or Greek). Warning names are translated too; a Japanese channel gets the Japan Meteorological Agency's own Japanese names. Times in the messages use Discord's own time tags, so everyone sees their own clock, and "3 minutes ago" stays right.
  - **Quiet hours** (22:00 to 07:00 to start with): a warning issued then is posted when they end, if it is still in force; an emergency warning is posted at once, and so is a US warning that means "act now", such as a tornado warning. No lightning message is started then. The cards still go out at their own times. Each channel gets at most 4 new alert messages an hour.
  - **Ping a role for warnings** (optional): members with that role get a notification for warnings (not advisories, cards or lightning). In Discord: User Settings → Advanced → **Developer Mode** on, then Server Settings → Roles → right-click the role → **Copy Role ID**, and paste the number. Nothing else ever pings anyone, and @everyone is never used.
  - **Site problems** (for you; off to start with): tick **Tell me about problems with the site** and the channel gets a short message whenever the every-minute troubleshooting checks find something wrong (🔴), and again when it is fixed (🟢): live data from CumulusMX stopping, the history database not answering or getting no new rows, an outside service (Xweather, Open-Meteo, …) not answering, CumulusMX losing contact with the console, a low battery. These are the same lines as **Recent activity** on the Status page, in English, and nothing older than the moment you tick the box is sent. Use a channel only you (and whoever looks after the site) can see; for a channel with nothing else, choose **Custom** and untick the rest. In the quiet hours they arrive without a notification sound. At most 6 an hour; more wait and come together. **Send a sample problem report** shows what one looks like. Two things can't be reported this way: the every-minute task itself not running (check the Status page now and then), and the server losing its internet connection.
  - Saving changes sends nothing by itself: the cards go out at their times, warnings and lightning when they happen. **Send a test card** posts the card at once (**Send test cards**: also the evening card and the weekly summary, when the channel gets them); **Send sample alerts** posts an example warning and an example lightning message, both marked as tests.
  - **Replace the link** (at the end of the settings): a new webhook link for the same channel entry, with your authenticator code, when the old webhook was deleted or reset in Discord, or to send everything to another channel. All the other settings stay. Warnings still in force are then posted afresh in the new place.

  More:
  - **Adding a channel:** in Discord, **Server Settings → Integrations → Webhooks → New Webhook**, choose the channel, **Copy Webhook URL**. Paste it on the page with a name only you see and your authenticator code. The page checks the link with Discord first (nothing is posted). For a friend's server, they make the webhook and send you the link privately: anyone with the link can post in that channel. The link is kept in `admin_data/keys.json` and never shown again, like the keys.
  - **What it looks like** (folded; press **Show the card and its message**) shows the card and message as they would go out now, in each kind of units and any language, and the weekly summary of the last 7 days when your history database has them.
  - It needs the [scheduled task](#the-scheduled-task). If the server was off at a card's time, the card still goes out within 2 hours; a failed try is repeated every 10 minutes. When Discord says a link no longer works (the webhook was deleted), the channel is marked **Link no longer works** and nothing more is tried until you replace the link.
  - **Drawing the picture needs PHP's GD extension.** Without it the cards go out as text only, and the page says so. Synology: Web Station → Script Language Settings → your PHP profile → Edit → Extensions: tick **gd**. Rented web space (cPanel): **Select PHP Version → Extensions**: tick **gd**.
  - **Pictures in Japanese, Korean or Chinese need extra fonts** (about 14 MB, so they don't come with the download). Press **Install the fonts** in the **Fonts for Japanese, Korean and Chinese** section: the site downloads them once from this project's page on GitHub, checks them and keeps them in `admin_data/discord-fonts/`; updates leave them alone. Until then the messages are in the chosen language and the picture is in English, and a place whose name is written in those letters comes without a picture. The other seven languages need nothing extra. By hand: copy the six `noto-….ttf` files from the project's *Fonts for Discord pictures* release on GitHub into that folder.
  - Every forecast in Discord comes from **Open-Meteo** (free, no key; the message names it as its terms ask), so cards can go to other people's servers. The website's own forecast tiles still use Xweather when you have a key. The last 24 hours, yesterday and the weekly summary come from the history database. Warnings outside Japan, the USA and Europe (Xweather's official alerts) and lightning (the site's Xweather lightning log) still need Xweather.
  - The translations are machine drafts, like the page's own (see **Languages**); your own wording on the **Languages** page is used too, for the words the card shares with the page.
  The **/weather command** (below your channels): anyone in a server where your Discord app is added can type `/weather` and get the card at once.
  - The answer is in each person's own Discord language (one of the site's ten, else English) and units (US English °F, UK English °C with mph, others °C with km/h), unless they choose units in the command or you choose one language for everyone. After 18:00 it looks at tomorrow, like the evening card. The command can also show the last 7 days (with your own station and its history database), and "only you see the answer" keeps it out of the channel.
  - **Other places** (the **Allow other places** tick box, on to start with): `/weather` gets a **place** box. While someone types, Discord suggests matching towns and cities (from Open-Meteo's place search); when nothing matches (some Japanese names, such as 東京), the list offers "Search for …", and that text is searched once more with OpenStreetMap when the command is sent. The card for another place is estimated from weather models (Open-Meteo) and says **Estimated** instead of **Live**: the temperature now, today's high and low so far, the last 24 hours and the forecast, all in that place's own time. Empty box, or a place within 8 km of your station, = your station's own card. The last 7 days are only for your station. Nothing is kept about who asked for which place.
  - At most 3 answers a minute per person and 30 a minute in all; more get a short "too many requests" note that only that person sees.
  - **Setting it up** once (the page lists the same steps): in the [Discord Developer Portal](https://discord.com/developers/applications) press **New Application** (its name is what people see). Copy the **Application ID** and **Public Key** (General Information) and the **Client Secret** (OAuth2 → Reset Secret) into the page, with your authenticator code: the page registers `/weather` with Discord. Then paste the address the page shows (your site's address + `discord-command.php`) into **Interactions Endpoint URL** on General Information and save; Discord checks it at once, and the page then says "Discord checked it". On **Installation**, tick **Guild Install** (and **User Install** to let people add it to their own account), choose the **Discord Provided Link**, and the scope **applications.commands** (no bot is needed). Then use **Add to a server** on the page, or send that link to a friend (adding it needs the Manage Server permission there).
  - **What it needs:** your site reachable from the internet over **https://** (Discord calls it; a home network behind Cloudflare or a router port is fine) and PHP's **sodium** extension (to check that a call really comes from Discord; tick it like **gd**). If the page doesn't know your public address yet, type it on the **Search** page. With PHP-FPM (a Synology NAS, most rented web space) the picture is attached to the answer like the cards; without it the answer links to the picture on your site instead.
  - **Register again** sends the command to Discord once more (it happens by itself when the station's name or the available views change); **Remove** takes it out of Discord and deletes the app's details from the site. The Client Secret is kept in `admin_data/keys.json` and never shown again; the Public Key isn't secret.

  - Files: `admin_data/discord.json` (the channels' settings) and `admin_data/discord-state.json` (what was sent, and which warnings and lightning message are open), `admin_data/discord-app.json` (the /weather command: when Discord checked the address, how often it was used), and `discord-command.php` (the address Discord calls). The fonts and icons for the picture are in `lib/discord/` (Manrope, and Inter for Greek, SIL Open Font License; Lucide icons, ISC); the optional Noto Sans JP / TC / KR fonts (only the common characters, SIL Open Font License) are in `admin_data/discord-fonts/`, or in `lib/discord/` in a copy taken with Git. The card's own sentences in each language are in `lib/discord/lang.php`.
- **Phone alerts:** visitors can get a notification on their phone, tablet or computer about the weather at your station, even when the page is closed: official warnings, advisories, lightning within 25 km and frost tonight, with quiet hours if they want them. **Off until you switch it on**; then an **Alerts** button (a bell) appears in the page's header and footer. In the page's numbers, "sent" means the browser maker's push service accepted the alert; **Confirmed by the device** means it was handed to the device's notifications (Do Not Disturb can still keep it quiet). A warning or frost alert that isn't confirmed is sent again after 10 and 40 minutes, but not in the quiet hours and not once the warning has ended. A device starts to confirm once the weather page has been opened on it after updating and it has received one alert or test. Each device gets only what its owner ticked (advisories are a separate choice).
  - **What it needs:** an **https://** address, the [scheduled task](#the-scheduled-task) and PHP's `openssl`; lightning alerts also need an Xweather key. The full list is under [What phone alerts need](#what-phone-alerts-need). No account, key or outside company: messages go straight from your server to the push services of the browser makers (Apple, Google, Mozilla, Microsoft), encrypted so that they can't read them. The page lists each point as **OK**, **Check** or **Problem**, and what your station can offer. Visitors don't see a choice that isn't available.
  - **Quiet hours** are each visitor's own choice on their device and off to start with, so alerts come day and night; you can't set them for others (the quiet hours on the Discord page are only for Discord). Do Not Disturb on a phone can silence alerts as well, though they usually wait in its list of notifications; a web page can neither see nor override it. The Alerts window tells visitors so.
  - **iPhones and iPads** get alerts only after the visitor has put the page on the Home Screen; the button explains it.
  - **What you see:** how many devices are signed up and how many alerts were sent, nothing about the visitors.
  - **Data about visitors.** For each device the site keeps the address its browser gives for notifications, two keys, the choices made (with language and units), when it signed up and last opened the page, which alerts were sent and whether they arrived, until the visitor switches alerts off, the address no longer works, or the page hasn't been opened for a year. **Delete all devices** removes them at once. Privacy rules such as Europe's GDPR can apply to this: check what they ask of you before you switch it on. The weather page explains to visitors what is kept, and nobody is signed up without asking for it.
  - **Files:** `admin_data/alerts-keys.json` (your site's own signing key, made when you switch alerts on; without it all devices have to sign up again) and `admin_data/alerts-subs.json` (the devices). They are never in the settings backup or a cloud copy.
- **Scheduled task:** how the [scheduled task](#the-scheduled-task) runs: when it last ran, how often, and whether your server's own task or the [outside timer](#an-outside-timer-instead) started it; the outside timer's secret address (**Make a timer address**, **Make a new address**, **Switch off**); and the command for your host's Cron Jobs page, with a **Copy** button.
- **Database:** the two databases the site can use, each with its state: **Connected**, **Check**, **Problem**, **Not set up**, **Not used** (the optional one) or **Not needed** (the history database of a site without a station). The page really connects each time you open it. To add or change a login, open **Add the login** or **Change the login**, and type it with your authenticator code. It is only saved when it works, and a saved password is never shown.

  <img src="images/admin-database.webp" alt="The admin Database page: the history database is connected, with its name, user and server; the optional cache database is not used" width="720">

  *The Database page of a site with a station.*
- **Keys:** the Xweather and Windy keys. Type the new values and your authenticator code; the page tests them at once. A saved key is **never shown again**: you see its last 4 characters, so you can tell which one is in use. Everything is kept in `admin_data/keys.json` (blocked from the web, readable only by the server) and wins over the settings files (`xweather_config.php`, `windy_config.php`), which you no longer need; database logins typed on the Database page win over `stats_config.php` and `cache_config.php` in the same way; **Remove** goes back to the file's value. **Test the key in use** checks the current key (Xweather counts each test as one access). No key yet? Each service has links to its sign-up and key pages.
  - **Xweather plan and limits** (under the Xweather key): Xweather sends its limits with every answer, so the site reads your plan by itself and shows it here and on the Status page, for example "5,000 a day, 100 a minute; starts again at 09:00" or "15,000 a month; starts again on 2 Jan". A **daily** plan (the free PWSweather contributor plan) can be used in full every day. A **monthly** plan (Xweather's free developer key, or a paid subscription) is spread over the days until it starts again: each day may use what was left that morning divided by the days left, so it never runs out early. Visitors' places may use 70 % of the day; the rest is kept for your own page. **Never go past my plan** is ticked to start with: some paid plans carry on past their limit and Xweather bills what goes past it, so untick it only if you want that. **Most a day** (optional) sets your own ceiling: while the box is ticked it can only lower the day's share; unticked, it becomes the day's amount, also past the plan. Press **Save the limits** (no authenticator code needed; the change log records it). Until the site's first Xweather request it assumes 5,000 a day.

  <img src="images/admin-keys.webp" alt="The admin Keys page: Xweather client ID and secret marked Not set, with boxes for new values and the authenticator code" width="720">
- **Privacy:** the weather page has a privacy page (`privacy.php`, linked at the bottom of the page and in the Alerts and feedback windows). It says what is stored about visitors, why, how long and what rights they have, in all ten languages, and only describes what is switched on. Enter **your name** and an **email address** here: privacy rules expect both, and everyone can see them, so use a separate address for the site and send it a test message first. They are not in a settings backup. The page describes this software, not things you add yourself (a visitor counter, advertising), and it is not legal advice.
- **Backup:** **Download the settings file** saves the admin area's settings in one file: layout, look, languages and your own wording, the notice, the search settings, the forecast source, the Xweather limits (Keys page), the station (when it was set on the Station page) and each Discord channel's settings. It never holds anything secret: no password, authenticator key, API keys, database logins, Discord links or timer address; logs, visitor counts, feedback, the devices signed up for phone alerts, the contact on the privacy page and the forecast check aren't in it either. To restore, choose the file under **Restore the settings** (it puts back settings only; the weather history isn't touched) and press **Show what is in it**: the page lists each part as **Will change**, **Same as now** or **Not in the file**, with what would change. Untick what should stay as it is, type your authenticator code and press **Restore**. Everything is checked as if typed by hand, and the settings before are copied to `admin_data/backups/` first. On a new server, Discord channels come back with their settings but say **Link no longer works**: open their **Settings** and use **Replace the link**. The /weather settings come back only when the same Discord app is set up there first. Changes made in the admin area also keep the 20 newest earlier copies of each settings file in `admin_data/backups/`, on the server itself. Step by step, also for a new server: [Restoring your settings](#restoring-your-settings). The other half of the page, **Weather history**, saves the databases as files, every week too: [Saving and restoring your weather history](#saving-and-restoring-your-weather-history). **Cloud copies**, at the end of the page, sends both to your Dropbox or Google Drive if you connect it: [Sending copies to Dropbox or Google Drive](#sending-copies-to-dropbox-or-google-drive).
- **Updates:** the version installed, the newest release with its notes, and the steps to install it or roll back (see [Updating](#updating)). The Status page's "Website version" row shows a red **Update** badge when a newer release exists; press it to come to this page.

The admin area's settings are saved as data in `admin_data/site.json` (layout, languages, look and the radar map's name) and `admin_data/lang-xx.json` (your own wording for language xx; the built-in translations in `modern-assets/js/lang/` are never changed), with the last 20 versions of each in `admin_data/backups/`. They reach the page through `site-settings.php` and `lang-custom.php`. `admin_data/` is not part of the download, so updates never overwrite your choices. Without the admin area the page simply uses the original layout, look and every language.

**How it is protected:**

- **Home network only**, when the site runs at home. It answers only to devices on your own network (addresses such as 192.168.x.x, 10.x.x.x, and Tailscale's 100.64–127.x.x). From the internet, and through Cloudflare or any other proxy, it says "Not available here" (with a button back to the weather page). This holds even if your site is public. On rented web space you choose during setup where it may be opened from ([On rented web space](#on-rented-web-space)); from outside it only opens over https://.
- **The only exception:** until an admin account exists, the account page also answers from outside, because on rented web space the owner is always outside. Creating the account needs the setup code from a file on the server, so nobody else can do it.
- **Password and authenticator code.** Every login needs your password **and** a 6-digit code from an authenticator app on your phone or computer. Tick **Remember this browser for 30 days** on your own device, and that browser needs only the password until then. Saving keys and installing updates still ask for a code. The **Keys** page lists the remembered browsers and can forget them all.
  - **Asked for the code again anyway?** The site remembers a browser with a cookie. If your browser deletes cookies when it closes, or you use a private window, it is forgotten when you close it. Blocking trackers or third-party cookies makes no difference. With **all** cookies blocked you can't log in at all: allow them for your own site's address. Each browser and each address of your site (for example the one at home and the public one) is remembered separately.
- **Wrong tries are slowed down.** After 5 wrong logins from one device it waits 15 minutes, and after 20 in an hour from anywhere it waits too.
- It logs you out after 30 minutes without use (12 hours at most), and keeps a list of logins and changes.

**Logging in:** type your password and the 6-digit code from your authenticator app (on a remembered browser, only the password).

<img src="images/admin-login.webp" alt="The admin login page with a password box and an authenticator code box" width="600">

**First-time setup** is part of the [setup guide](#step-2-follow-the-setup-guide). Good to know:

- **Passwords** need at least 8 characters (a few words in a row work well). Following the NIST guideline (SP 800-63B), there are no "must contain a symbol" rules, but the site refuses passwords that attackers try first: the ~2,000 most common ones (also with numbers added, like `sunshine2026!`), repeated or in-a-row characters (`aaaaaaaa`, `abcdefgh`), and passwords made only from your station's name or words like "weather" and "admin". To require longer passwords, raise `admin_pw_min` in `station_config.php`.
- **The QR code** is made on your own server, so the key in it is never sent anywhere. Keep the key in a password manager too (open "Can't scan it?").
- **The setup code** file deletes itself when the account is ready. If you copied it somewhere else, delete that copy.

**Check it is really closed to the outside** (sites at home only): on your phone, switch Wi-Fi off and open `https://your-site/admin/` over mobile data. You should see "Not available here". If you see the login page instead, your server sits behind a proxy that hides visitors' addresses: don't use the admin area until that is fixed. (Do this check after making your account; before that, the account page answers from anywhere.)

**Lost your phone or password?** Delete `admin_data/account.json` in File Station (or the host's File Manager) and open the admin area again: a new setup code is made, and every open login ends. Your settings stay.

**Away from home?** Use a VPN into your home network (Synology VPN Server, or Tailscale) and then the home-network address. When the site runs at home, there is no need to open the admin area to the internet.

## Optional extras

- **Web cam:** a web cam card is built in but switched off. To use it:
  1. Set `CFG.webcam` in `config.js` to your camera image's address, e.g. `'webcam.jpg'`.
  2. Remove the comment markers around the "WEB CAM" sections in `index.html` (they are labelled).
- **Extending the eclipse table (only every 10 years or so):** The eclipses in the Astronomy card come from a table of NASA's predictions that ships with the site, `modern-assets/js/eclipse-data.js`, covering **2026 to 2045**. Nothing needs to be set up or scheduled. Some time before 2045, make a new table from a computer that has PHP (with HTTPS support) and internet access:

  ```
  php tools/build_eclipses.php 2026 2065
  ```

  The two numbers are the first and last year (2001–2100). The tool downloads NASA's eclipse catalogues and each solar eclipse's Besselian elements from eclipse.gsfc.nasa.gov (about 40 pages per 20 years, slowly, to be kind to NASA's server) and only replaces the file when everything was read. Then upload the new `eclipse-data.js` and change the `?v=` tags in `index.html`. The footer credit "Eclipse predictions by Fred Espenak, NASA's GSFC" must stay.
- **How many Xweather requests does it use?** Every answer is saved and shared between visitors. The home page uses a few hundred requests a day. The radar map costs 3 requests for a new picture every 10 minutes, only while someone has it on the screen: at most about 430 a day for your own place (more when people also use the other two zoom levels), and 3 for each visitor's place, or about 40 when they play the last 2 hours. When the day's requests run low, the page shows Windy's free radar map instead, so forecasts and warnings keep working. The air-quality map costs 4 requests per picture and adds at most about 30 a day, only when someone opens it. Visitor places may use up to 70 % of the day's allowance (3,500 of a 5,000-a-day plan) before the page switches them to free Open-Meteo forecasts. The allowance comes from your Xweather plan itself (daily, or a monthly one spread over the days left): see **Xweather plan and limits** on the Keys page. The radar's limits are shares of the same allowance.
- **Real flight delays:** prepared but not built. It would need a paid FlightAware AeroAPI key in `airport_config.php`.
- **What the every-minute task does (`tools/every_minute.php`, [The scheduled task](#the-scheduled-task)).** One scheduled task does several jobs; the lightning part is described first. **Lightning log (complete lightning counts):** at your station the Now card counts lightning strikes within 50 km ("Lightning: 140 in the last hour · 312 today") and keeps every strike in the cache database (tables `lightning_strike` and `lightning_check`) for later analysis. Xweather only shows the last 5 minutes, so strikes are only counted while something checks. The page checks while thunder is possible, but only while someone has it open. To count while nobody is looking:
  1. Set up [the scheduled task](#the-scheduled-task). The lightning and snow logs also need the [cache database](#cache-database) and a PHP with the MySQL driver.
  2. Most minutes it does nothing. It only checks while thunder is possible: thunder in the Xweather hourly forecast for the next 3 hours, or strikes in the last 30 minutes. **In Japan** JMA's own lightning detection (free, a new file every 5 minutes) decides instead: Xweather is only asked while JMA sees a strike within 75 km, or strikes were counted in the last 30 minutes. A thunderstorm advisory alone costs nothing, but the first few minutes of a storm that starts right over the station can be missed. If JMA's data can't be read, the forecast and a JMA thunderstorm advisory decide.
  3. **Cost:** about 130–150 Xweather requests an hour while it checks, plus (outside Japan) at most 24 a day to keep the forecast fresh. The page and the task share one saved answer, so they never pay twice.
  4. **The same task also keeps the snow log** (Japan only, see [Snow from JMA](#snow-from-jma-japan-only)): every minute it asks for the saved JMA answer (JMA itself at most every 5 minutes; free, no key) and writes each new hour to the `snow_hour` table. The admin Status page shows "Snow log (JMA, hourly)" with the newest hour logged.
  5. **The same task also runs the admin area's problem checks** every minute (also without an Xweather key): is CumulusMX's live file still arriving, does the history database get new rows, do the outside services answer (judged from the site's own requests, so no extra cost), and the console details. It writes only when something changes, to `admin_data/health.jsonl`, shown under **Recent activity** on the admin Status page. Run as `root`, it keeps those files readable for the web server.
  5b. **The same task also keeps the forecast check** for the admin area's Forecast check page: once a day after 6:00 it saves the forecasts, and after each day your station's real values (it reads the Dayfile with the history database's login). Nothing to set up.
  6. To test by hand: `php /path/to/your/site/tools/every_minute.php -v` says whether it checked and why. If it says the database isn't reachable, it also prints the reason: for example "pdo_mysql driver: MISSING" means the command-line `php` is a different PHP from your website's, so use that one's full path in the command instead.
  7. **Map background for the strike map (automatic):** the strike map popup (today, past days, calendar, replay) draws the coastline, state or prefecture borders and towns around your station. **This task makes that map by itself** the first time it runs: it asks OpenStreetMap's free Overpass service once and writes `lightning_data/map.json` (about 10 KB). If the service is busy it tries again by itself after 10 minutes, then 1 hour, 3 hours and once a day, and it makes a new map by itself if you move the station . The admin Status page shows "Strike map background: built …" or why not. To build it straight away, or without the every-minute task, run `php /path/to/your/site/tools/build_lightning_map.php` once (any PHP works, no database needed). Without the map the strike map shows only the distance rings. The page credits "Map data © OpenStreetMap contributors" under the map.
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
  1. Get a free Windy Stations API key at stations.windy.com and paste it in the setup guide or on the admin **Keys** page.
  2. That's all, if the [scheduled task](#the-scheduled-task) is set up: within a few minutes it downloads Windy's station list (`windy_data/stations.json`) and then renews it once a day. Windy asks sites to keep this list and reuse it rather than download it all the time. Without the task, build it by hand: `php /path/to/your/site/tools/build_windy.php` (1–2 minutes).

  **Windy's conditions** (from their permission email, 2026-12-02): show the readings only on your own site; the page credits each station (its name linked to its Windy page, the operator, and an "Add your own station" link), so leave that line in place. **If a station operator asks to be removed:** add the station's id (the part after `pws-` in its Windy address) to `'exclude'` in `windy_config.php` (copy `windy_config.example.php` to that name if you don't have it), then run `php /path/to/your/site/tools/windy_purge.php <id>` to delete everything the site has saved from it.

## Updating

Updates are published as **signed releases** on the project's GitHub Releases page. The admin area checks for a new one twice a day: the Status page then shows a red **Update** badge on "Website version".

**With the Updates page (recommended):** open the admin area → **Updates**.

<img src="images/admin-updates.webp" alt="The admin Updates page: this site's version 1.0.0, the newest version 1.0.1 with an Update badge and its notes, and the start of the Ready to update list" width="720">

*The Updates page when a new version is out (example with test versions 1.0.0 and 1.0.1).*

1. **Ready to update?** lists what the server needs: PHP's `zip` and `sodium` extensions (Synology: Web Station → Script Language Settings → your PHP profile → Extensions; rented web space: the PHP settings in your host's control panel) and permission to change the site's files ([Step 1](#step-1-upload-the-files)).
2. **Download and check** fetches the new version and checks its **signature**: every release is signed by the project with a private key, and the site only accepts files signed with it. A damaged or altered download, an old release passed off as a new one, or a file outside the site is refused, and nothing changes. It then lists exactly what would change.
3. **Install** asks for your authenticator code again. Every file it changes is first copied to `admin_data/backups/update-<old version>-<time>/`. If anything goes wrong half-way (or the server restarts), every file is put back automatically.
4. **Roll back** (same page) puts the previous version back exactly, if the new one gives you trouble.

<img src="images/admin-update-plan.webp" alt="The list of what an update changes: new files, updated files, files you changed, settings files to compare, files no longer needed, then the authenticator code box and Install button" width="600">

*After **Download and check**: what the update would change (open **Show the files** for the names), then the code box and **Install**.*

What an update never touches: your settings files with keys and passwords (`*_config.php`), `admin_data/` (account, layout, languages, look, saved keys), `data/`, the cache folders and the lists the scheduled task builds. (An update may add a small `.htaccess` file to a cache folder when it has none: it stops the folder being opened from the web, and touches nothing else there.)

**Files you changed yourself** are recognised (each release lists the exact contents of every file):
- A file you changed that the update doesn't change stays as you left it.
- Your **station settings** (`station_config.php`, `modern-assets/js/config.js`, `.htaccess`, `admin/.htaccess`) are **always kept**. When the update brings a new version of one of them, that copy is saved in `admin_data/update-new/` (blocked from the web): open both in File Station and copy any new lines into yours, then press "I have compared them" on the Updates page.
- Any other file you changed that the update replaces gets the new version; your copy stays in the backup folder.

New tables in the cache database are made by the site itself. Should a release need another change to it, the Updates page shows the SQL to run once in phpMyAdmin (as root).

**On a Windows server with version 1.5.1 or older**, the update stops with "The update stopped part-way (replace admin/index.php)" and puts every file back: Windows doesn't let a page be replaced while it is running. Help it once: download the new release zip from the releases page, copy only its `lib/release.php` over yours, then press **Install** again. From 1.6.0 on this isn't needed. Linux servers (Synology, Raspberry Pi, rented web space) are not affected.

**If the Updates page itself gives a 500 error with version 1.5.1 or older**, look in your server's error log (cPanel: **Errors**; or a file called `error_log` in the `admin` folder). Two causes are known, both on rented web space:

- **Undefined constant "SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES"**: PHP's **sodium** extension is switched off. The site needs it to check that an update is genuine. Switch it on in your host's control panel (look for the PHP settings, then PHP extensions; cPanel: **Select PHP Version → Extensions**), then open **Updates** again. No file needs copying.
- **Call to undefined function disk_free_space()**: your web space has switched off a PHP function that page used. Download the zip of version 1.6.0 or newer from the releases page, copy only its `lib/release.php` over yours, and open **Updates** again.

From 1.6.0 on the page opens in both cases. It still needs sodium for the update itself, and says so under **Ready to update?**.

**By hand** (a copy from Git, or a server that can't update itself): download the new release zip and copy its files over the old ones, except the settings files named above if you have changed them. Copying `release.json` as well lets the Updates page take over from then on.

## Keeping it running

- **Updating by hand:** copy the new version's files over the old ones. Your account, place, layout, keys and logins are in `admin_data/`, which is not part of the download, so a normal update leaves them alone. The same goes for settings files you made yourself (`*_config.php`, except `station_config.php`).

  **If you set your station in the files instead of on the Station page:** `station_config.php` and `modern-assets/js/config.js` *are* part of the download. Keep a copy of them before updating, and put your values back afterwards.

  If you change a CSS or JavaScript file yourself, also change the `?v=…` tag at the end of every CSS/JS address in `index.html` (for example to today's date), so browsers fetch the new copy straight away.
- **Checking your Xweather use:** in phpMyAdmin, open `pws_cache` → `api_budget`. Rows starting with `d` are daily counts and rows starting with `l` show what Xweather says is left. Or run:

  ```sql
  SELECT src, period, calls FROM api_budget WHERE period LIKE 'd%' OR period LIKE 'l%' ORDER BY period DESC, src;
  ```

- **A copy of your settings:** now and then, and before big changes, press **Download the settings file** on the admin **Backup** page and keep the file somewhere safe (it holds no passwords or keys). The page says whether anything has changed since the last copy. With Dropbox or Google Drive connected, changed settings are sent there by themselves. How to use it: [Restoring your settings](#restoring-your-settings).
- **A copy of your weather history:** on the same page, press **Download the weather history** now and then and keep the file on another computer (the page reminds you after 30 days, or the number you choose): [Saving and restoring your weather history](#saving-and-restoring-your-weather-history).
- **Cleaning up:** old cache rows delete themselves; nothing needs doing.

## Saving and restoring your weather history

The admin **Backup** page has two halves that never touch each other: **Weather history** (the database, this section) and **Settings** (one small file, [Restoring your settings](#restoring-your-settings)). The weather history can't be got back from anywhere else, so keep a copy outside the server.

**Download the weather history** saves the site's own database: the 5-minute readings and daily summaries (when your station sends directly to the site), the lightning log and the snow log. Saved copies of forecasts, request counters and visitor limits are left out, because the site makes them again. CumulusMX's database can be downloaded there too while a history database is set up on the **Database** page. If you moved away from CumulusMX, one copy of it is enough: it doesn't change any more.

Each file ends in `.sql.gz` and is small (a year and a half of readings is about 1 to 2 MB). It holds no passwords.

**Weekly copy and reminder** (both on to start with):

- **Make a copy of the weather history every week:** the scheduled task saves it between 3 and 5 in the morning in `admin_data/db-backups/` on the server, and keeps the newest 4. The first one is made at the task's next run. The copies can be downloaded from the page. On their own they help after a mistake or a database fault, but not when the server itself is lost.
- **Remind me when no copy has left this server:** when the newest copy you downloaded, or that reached your cloud, is older than the number of days you choose (1 to 365, 30 to start with), **Backup has not been done** appears on the Status page and a dot beside **Backup** in the menu. It also goes to Discord channels that get **Site problems**.

A download counts once the server has sent the whole file. Whether your browser really saved it can't be seen from the server, so look in your downloads folder.

### Sending copies to Dropbox or Google Drive

Under **Cloud copies** (the last part of the Backup page) the site sends two files to your own account by itself:

- **The weather history:** each weekly copy.
- **The settings file:** the same file as **Download the settings file**, so without passwords, keys or Discord links. It goes at the same time as the weekly copy, but only when a setting has changed since the last one sent. A site without a database sends just this file.

You make a free "app" of your own there once; the page shows the steps. It works on a site that is only reachable at home too. The buttons at Dropbox and Google may be named a little differently.

**Dropbox:**

1. At <https://www.dropbox.com/developers/apps> press **Create app**, choose **Scoped access**, then **App folder**, and type a name.
2. On the **Permissions** tab tick `files.metadata.read` and `files.content.write` and press **Submit**. Do this before connecting: a connection made earlier doesn't get the new rights.
3. On the **Settings** tab copy the **App key**. On the Backup page open **Connect Dropbox**, paste it, type your authenticator code and press **Next**.
4. Open the Dropbox link shown, press **Allow**, copy the code and paste it on the Backup page. The first copy is sent at once.

**Google Drive:**

1. Open Google's [quick setup for personal use](https://console.cloud.google.com/auth/overview/personal) with the account whose Drive you want to use, and let it make a new project. In this **Personal** mode only you can use the app, so nothing has to be published or checked by Google.
2. Choose the application type **Desktop app**, type any name, tick the terms and press **Continue**. In the window that opens press **Download JSON** (Google offers it only once).
3. Open the [Google Drive API](https://console.cloud.google.com/apis/library/drive.googleapis.com), check that the new project is chosen at the top (`personal-mode-app` unless you changed the name) and press **Enable**.
4. On the Backup page open **Connect Google Drive**, choose the JSON file (or type the client ID and client secret), type your authenticator code and press **Next**.
5. Press **Open Google**, choose the same account and allow access. Your browser then says that a page can't be reached: that is meant to happen. Copy the whole address of that page (it starts with `http://127.0.0.1`), paste it on the Backup page and press **Connect**. The first copy is sent at once. Then delete the JSON file from your computer: it holds a secret.

A project you set up earlier as **External** can't be changed to Personal; make a new one. An External project works only after **Publish app** on Google's Audience page, which asks for a home page and a privacy policy first. While it says "Testing", Google answers "Access blocked", or ends the connection after 7 days. A client of the type **TVs and Limited Input devices** works too; the Backup page then shows a short code to type at Google.

Good to know: the site can only see files it put there itself. The newest 12 copies of each file stay, older ones go to the service's bin. **Send a copy now** sends both files as they are at that moment. To restore, download the file you want from Dropbox or Google Drive, then follow **Restoring the weather history** below or [Restoring your settings](#restoring-your-settings). If you switch the weekly copy off, nothing is sent by itself. A failed upload is tried again after 6 hours; if nothing gets through for 9 days, or the connection was ended, the Status page says so. **Disconnect** stops it and leaves the copies where they are. The connection is saved in `admin_data/keys.json`, and is not in the settings file.

**Restoring the weather history:** this is done in phpMyAdmin, not on the Backup page.

1. Open **phpMyAdmin** and log in as the database administrator. On a new server, first make the database ([Connect your station](#connect-your-station)).
2. Click the database on the left: usually `pws_cache` for the weather history, or CumulusMX's own database for its file.
3. Open **Import**, choose the file as it is (no need to unpack it) and press **Go**.

Rows that are already there are kept and only missing ones are added, so importing twice does no harm. If phpMyAdmin says the file is too large, raise its upload limit (`upload_max_filesize` and `post_max_size` in PHP), or import it on the command line: `gunzip -c weather-history-….sql.gz | mysql -u root -p pws_cache`.

## Restoring your settings

The settings file from the admin **Backup** page puts back what you set in the admin area. It holds no passwords, keys or logins, so on a new server those are typed again (step 2 below).

**What it brings back:** the layout, the look, the languages and your own wording, the notice, the search settings, the forecast source, the Xweather limits (Keys page), the station (when it was set on the Station page) and each Discord channel's settings. **What it doesn't:** the admin account, database logins, Xweather and Windy keys, Discord links, the /weather command's secret, the outside timer's address, the contact on the privacy page (enter it again under **Privacy**), and the logs, visitor counts, feedback and forecast check.

### On the same server

For example after a change you want to undo, or after reinstalling the files.

1. Open the admin area and go to **Backup** (System group).
2. Under **Settings**, **Restore the settings**, press **Choose file**, pick your settings file and press **Show what is in it**. Nothing changes yet.
3. The page lists each part: **Will change** (with what would change), **Same as now** or **Not in the file**. Only the parts that would change are ticked. Untick any you want to keep as they are now.
4. Type the code from your authenticator app and press **Restore**.
5. Open the weather page (or reload it): the changes show at once.

The settings you had before are copied to `admin_data/backups/` first, so a restore can itself be undone with an older settings file. **Cancel** drops the file without changing anything.

### On a new server

For example when moving to another host, or after the old one was lost.

1. **Install the site** on the new server and run the setup guide up to making the **admin account** ([Step 1](#step-1-upload-the-files) and [Step 2](#step-2-follow-the-setup-guide)). Your old password and authenticator code don't carry over: the new account has its own. You can leave the setup guide after the account and finish it later.
2. **Restore the file** on the new admin area's **Backup** page, as above. The station, layout, look, languages and the rest come back.
3. **Type again what the file doesn't hold:**
   - **Database** page: the logins for the history and cache databases (and set up the databases themselves first if they are new, see [Connect your station](#connect-your-station)).
   - **Keys** page: the Xweather and Windy keys.
   - **Discord** page: your channels are back with their settings but say **Link no longer works**. Open each one's **Settings** and use **Replace the link** with its webhook link (copy it again in Discord, or make a new webhook there). The **/weather** command has to be set up again with the app's details; its other settings come back after that only with a second restore. Japanese, Korean and Chinese pictures need **Install the fonts** again.
   - **Scheduled task** page: set up the server's task again (the page shows the command), and, if you used one, make a new **outside timer** address and paste it into the timer service in place of the old one.
4. **Put your weather history back** if you saved it: [Saving and restoring your weather history](#saving-and-restoring-your-weather-history).
5. **Point your station at the new server:** in CumulusMX, change where the live file is sent ([Live readings](#live-readings)). A station that sends directly needs the new server's receiving address (**Station link** page).
6. **Check:** the admin **Status** page shows what is still missing; when everything is set it says "Everything is working".

## Security checklist

- [ ] **Settings files are blocked:** `/station_config.php` and `/admin_data/keys.json` give "Forbidden" when opened in a browser.
- [ ] **Keys and passwords are typed only in the setup guide or on the Database and Keys pages** (or in your own `*_config.php` files): never put them in any other file, including the `.example.php` templates, JavaScript, HTML or anything you share.
- [ ] **Separate database accounts:** the site's history account can only **read** that database, and the cache account can only use its own.
- [ ] **No settings files in Git:** if you keep your copy in Git, the included `.gitignore` already keeps the settings files out. Check before every upload anyway.
- [ ] **`.htaccess` is read:** if your server ignores `.htaccess` (some Nginx setups, or Apache with `AllowOverride None`), copy its rules into the server's own configuration.
- [ ] **HTTPS is on.**
- [ ] **On rented web space:** the host runs Apache or LiteSpeed (not only Nginx), and the admin area opens only over https:// ([On rented web space](#on-rented-web-space)).
- [ ] **At home, the admin area is closed from outside:** over mobile data, `/admin/` says "Not available here", and `/admin_data/account.json` gives "Forbidden" ([The admin area](#the-admin-area)).

## Troubleshooting

| What you see | Likely cause and fix |
|---|---|
| **"Demo data" all the time** | `data/realtimegauges.txt` can't be reached. The setup guide's **Connect** step (Station page → **Go through the setup guide again**) says whether it arrives. Check CumulusMX's file copy or upload settings. If the file is already in another folder on the same server, [tell the site where it is](#same-server). If it goes to a website on another server, see [the second copy](#second-copy). |
| **CumulusMX logs "HTTP Error uploading to …" with code 422 or 500** | With PHP upload, the path must start from the folder `upload.php` is in, and `$limitPath` must allow it: see [the second copy](#second-copy). If CumulusMX's own pages are on the same server, you may not need this upload at all: see [Is the file already on this server?](#same-server) |
| **The admin area's Updates page gives a 500 error** | Version 1.5.1 or older on web space that has switched off a PHP function: see the end of [Updating](#updating) |
| **You closed the setup before saving a code, or can't log in to the admin area** | **No account yet:** the setup code is in the file in `admin_data` whose name starts with `setup-code`; you can open it as often as you like. **Account already made**, but the password or the authenticator entry is lost: delete `admin_data/account.json` in the File Manager or by FTP and open the admin area again. You make a new account with a new code. Your settings stay, and you don't need to install the site again. |
| **The Discord card arrives as text only** | PHP's GD extension is off. Tick **gd** in your PHP settings (see **Discord** in [The admin area](#the-admin-area)). On a NAS, the every-minute task's PHP needs it too: run the task's command by hand with ` -v` and see what it says after `discord:`. |
| **Discord says "The specified interactions endpoint URL could not be verified"**, or `/weather` says "The application did not respond" | The address must start with https:// and be reachable from the internet; the admin Discord page shows the one to paste. PHP's **sodium** extension must be on (the page says so when it isn't). Behind Cloudflare, make sure no Cloudflare rule (such as a bot challenge) blocks `discord-command.php`. |
| **"That code didn't work, so nothing was changed"** beside an authenticator code box | Each code works only once and changes every 30 seconds, so a code you just used to log in, or one that ran out while you were typing, is refused. Wait for the next code in the app and type it. Your other entries in that form are kept, except boxes for keys, links and passwords, which are emptied for safety. If every code is refused, check that the phone's clock sets itself automatically. After 5 wrong codes the admin area waits 15 minutes. |
| **History shows demo values** | The history database isn't connected. The admin **Database** page shows what is wrong. Type the login there and press **Test and save**. |
| **The forecast comes from Open-Meteo although you have an Xweather key** | Check the Xweather keys (admin area: **Keys → Test the key in use**). Open `aeris.php` in a browser: `"success":true` means it works. |
| **Outside data never loads; every proxy answers `{"ok":false}`** | PHP can't make HTTPS calls. Turn on the **OpenSSL** extension and `allow_url_fopen` in your PHP settings. |
| **US or European warnings always say "Warnings unavailable"**, or the admin Updates or Discord page stops with an error | PHP's **mbstring** extension may be off (most web space has it on). The admin Status page shows it under the server's details. Tick **mbstring** where you find the other PHP extensions. |
| **Airport search finds nothing** | The list that came with the site is missing: copy the folder `lib/airports/` from the download again. |
| **Errors about writing files** | A folder isn't writable by the web server. The admin Status page names it. On a Synology NAS, see [Step 1](#step-1-upload-the-files). |
| **"Use my location" does nothing** | The site isn't on https://, or the visitor refused permission. |
| **Admin area says "Not available here" at home** | You opened it by the public address. Use the server's home-network address (e.g. `http://192.168.1.20/…/admin/`). If it still says so, open `admin_data/denied.log` in File Station: each refused visit lists the addresses the site saw. Any address that isn't a home-network one (192.168.x.x, 10.x.x.x, 172.16–31.x.x) is the reason, e.g. a reverse proxy or VPN on the way. |
| **Admin Status page: "History database" or "Cache database" says "cannot connect"** | Type the login again on the **Database** page and press **Test and save**: it names the box to check. On rented web space, use the full names with your account name in front (`abcd1234_weather`), keep `localhost`, and check that the user was added to the database (cPanel **MySQL Databases** → Add user to database). The history database also needs CumulusMX's `Monthly` table, which appears after its first log entry. |
| **Admin area says "Use a secure address"** | You are outside the server's own network, and the address starts with http://. Use https://. Behind a proxy that hides HTTPS from the server, it must send `X-Forwarded-Proto: https` (Cloudflare does this itself). |
| **The admin area gives a plain "Forbidden"** | `admin/.htaccess` only allows home-network addresses. Put a `#` in front of the line that starts with `Require ip`. (Downloads before December 2026 had this lock switched on.) |
| **The setup guide says "This server does not protect your settings files"** | The server ignores `.htaccess` files (some Nginx servers, or Apache with `AllowOverride None`). Choose a host with Apache or LiteSpeed, or copy the rules into the server's own configuration. Don't type keys or passwords before that is fixed. |
| **The setup code file isn't there** | Reload the admin page once: it makes a new one. Look in `admin_data` inside the site's own folder, and switch on "show hidden files" if your File Manager has that. |
| **The scheduled task stays at "Waiting for its first run"** | Wait two minutes. Then run the command by hand, or look at the host's cron e-mails: "not found" means PHP has another path there. Ask your host for "the path to PHP for cron jobs". |
| **"Only this internet address" locked you out** | Your home address changed. Delete `admin_data/access.json` in the File Manager and set `'admin_from' => 'anywhere'` in `station_config.php`. |
| **Visitors page stays empty** | Open **Last messages received** on the Visitors page: it lists the last 30 messages from browsers and what happened to each (counted, from your home network, robot, refused…). Nothing listed at all: the browser may ask sites not to track it (Do Not Track / Global Privacy Control), so it sends nothing on purpose; the message also goes only a few seconds after the page opens. Your own visits from home count only as "your own visits". `admin_data/` must be writable. |
| **Admin area says "That form had expired"** | You waited too long or logged in in another tab. Reload the page and try again. |
| **No snow shown in winter** (outside Japan) | Open `snow.php` in a browser. `"unsure":true` means there is probably snow, but the weather models disagree or the area is hilly, so no figure is shown on purpose. `"snow":null` without it means no snow was found. `"ok":false` means the service couldn't be reached (check OpenSSL, above). |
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
