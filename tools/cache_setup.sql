-- One-time setup for the shared data cache.
-- Run in phpMyAdmin while logged in as the MariaDB admin (root): open the "SQL" tab, paste PART 1 only, press "Go". The website makes
-- the tables (part 2) by itself. Paste part 2 too only if the admin Status page says it could not.
-- On rented web space: skip part 1 (the control panel makes the database and the user); see the installation guide, step 5.
-- BEFORE pressing Go, replace CHANGE-ME below with a new strong password IN THE PHPMYADMIN BOX ONLY (never save it in this
-- file; it goes only in the gitignored cache_config.php). Safe to run twice: everything uses IF NOT EXISTS.
-- Kept separate from CumulusMX's `cumuluspws` database so the website can never change the weather history.

-- ---- PART 1: the database and the website's account -------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS pws_cache CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Website account: pws_cache only, no rights on cumuluspws. CREATE lets the website make its own tables (also ones a later version adds).
CREATE USER IF NOT EXISTS 'pws_cache_rw'@'localhost' IDENTIFIED BY 'CHANGE-ME';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE ON pws_cache.* TO 'pws_cache_rw'@'localhost';
FLUSH PRIVILEGES;

-- ---- PART 2: the tables. Made by the website itself: lib/cache.php cache_tables() reads them from here, so keep each statement as
-- "CREATE TABLE IF NOT EXISTS name (" ... ") ENGINE=...;" with both ends at the start of a line. ----------------------------------
USE pws_cache;

-- Saved copies of outside data. k = which request + rounded place + language, e.g. "xw:forecast:day:40.3,140.3".
-- Times are Unix seconds (no time-zone confusion). Rows past expires_at are still served when the outside service is down.
CREATE TABLE IF NOT EXISTS api_cache (
  k          VARCHAR(190)  NOT NULL PRIMARY KEY,
  src        VARCHAR(20)   NOT NULL,              -- xweather, openmeteo, usgs, jma, noaa, avwx ...
  body       MEDIUMTEXT    NOT NULL,              -- the JSON exactly as the proxy returns it
  fetched_at INT UNSIGNED  NOT NULL,
  expires_at INT UNSIGNED  NOT NULL,
  KEY by_expiry (expires_at)                      -- fast clean-up of old rows
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Request counters per outside service, so we stay inside Xweather's 5,000/day and 100/min.
-- period = 'd20261124' (one row per day) or 'm202611241530' (one row per minute).
CREATE TABLE IF NOT EXISTS api_budget (
  src    VARCHAR(20)  NOT NULL,
  period VARCHAR(14)  NOT NULL,
  calls  INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (src, period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Per-visitor limit so one visitor (or a robot) can't use up the daily allowance. Stores a scrambled (hashed) form of
-- the internet address, never the address itself; rows older than a day are deleted automatically.
CREATE TABLE IF NOT EXISTS rate_ip (
  ip_hash CHAR(40)          NOT NULL,
  minute  INT UNSIGNED      NOT NULL,             -- Unix time / 60
  calls   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (ip_hash, minute),
  KEY by_minute (minute)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------------------------------------------------
-- Lightning log for the home station (added 2026-12-03; lib/lightning.php, tools/every_minute.php). Already set up the
-- tables above? Then paste only from here down. Kept for good (never cleaned up automatically): about 40 bytes a strike,
-- so even a stormy year is only a few MB. Handy later for analysis: storm days per month, where storms come from, how close.
CREATE TABLE IF NOT EXISTS lightning_strike (
  id      VARCHAR(40)        NOT NULL PRIMARY KEY,  -- Xweather's own id for the strike (so a strike is never counted twice)
  ts      INT UNSIGNED       NOT NULL,              -- when it happened (Unix seconds, UTC)
  lat     DECIMAL(8,5)       NULL,
  lon     DECIMAL(8,5)       NULL,
  km      DECIMAL(5,1)       NULL,                  -- distance from the station
  bearing SMALLINT UNSIGNED  NULL,                  -- direction from the station, degrees (0 = north)
  type    CHAR(2)            NULL,                  -- 'cg' cloud-to-ground, 'ic' in-cloud
  peak_a  INT                NULL,                  -- peak current in amps (sign = polarity)
  sensors TINYINT UNSIGNED   NULL,                  -- how many network sensors detected it
  KEY by_time (ts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per lightning check (also when nothing was found): shows which minutes were watched, so totals and later
-- analysis know when strikes could have been missed. src = 'web' (the page) or 'nas' (the Task Scheduler job).
CREATE TABLE IF NOT EXISTS lightning_check (
  ts    INT UNSIGNED      NOT NULL PRIMARY KEY,
  found SMALLINT UNSIGNED NOT NULL,
  src   VARCHAR(4)        NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Snow log (2026-12-05, lib/jmasnow.php): one row per JMA AMeDAS station per hour, written by snow.php and the every-minute task
-- (INSERT IGNORE). JMA keeps only recent days online, so this is what "Snowfall this winter" / "Deepest this winter" are worked
-- out from. st = station number (station_config jma_snow / jma_precip), ts = end of the hour (Unix seconds); depth and new snow in
-- cm (snow station), prec1h in mm (rain gauge). Never cleaned (small: about 17,500 rows a year for both stations).
CREATE TABLE IF NOT EXISTS snow_hour (
  st     INT UNSIGNED      NOT NULL,
  ts     INT UNSIGNED      NOT NULL,
  depth  SMALLINT          NULL,
  snow1h SMALLINT          NULL,
  prec1h DECIMAL(5,1)      NULL,
  PRIMARY KEY (st, ts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The station's own history when it sends its readings straight to this site (Station link, 2026-12-27; lib/histlog.php). Same table
-- and column names as CumulusMX's MySQL tables (only the columns this site reads or can work out), so stats.php and the other history
-- readers run the same queries on either database. ALWAYS in station units °F, mph, inHg, in, miles (rows copied from a CumulusMX
-- database in other units are converted). Times are the station's local time, like CumulusMX's. Never cleaned (about 105,000 rows a
-- year in Monthly).
-- Monthly: one row every 5 minutes (LogDateTime = the end of the 5 minutes). Windspeed = 10-minute average, Windgust = 10-minute highest,
-- Windbearing = 10-minute average direction, CurrWindBearing = the latest; RainSinceMidnight = TodayRainSoFar = rain since midnight.
CREATE TABLE IF NOT EXISTS Monthly (
  LogDateTime       DATETIME     NOT NULL PRIMARY KEY,
  Temp              DECIMAL(5,1) NULL,
  Humidity          DECIMAL(4,0) NULL,
  Dewpoint          DECIMAL(5,1) NULL,
  Windspeed         DECIMAL(5,1) NULL,
  Windgust          DECIMAL(5,1) NULL,
  Windbearing       VARCHAR(3)   NULL,
  RainRate          DECIMAL(5,2) NULL,
  TodayRainSoFar    DECIMAL(5,2) NULL,
  Pressure          DECIMAL(6,3) NULL,
  LatestWindGust    DECIMAL(5,1) NULL,
  WindChill         DECIMAL(5,1) NULL,
  UVindex           DECIMAL(4,1) NULL,
  SolarRad          DECIMAL(5,1) NULL,
  MaxSolarRad       DECIMAL(5,1) NULL,
  HrsSunShine       DECIMAL(4,2) NULL,
  CurrWindBearing   VARCHAR(3)   NULL,
  RainSinceMidnight DECIMAL(5,2) NULL,
  FeelsLike         DECIMAL(5,1) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Dayfile: one row a day, written at the first reading after midnight (the T… columns are the times, "HH:MM").
CREATE TABLE IF NOT EXISTS Dayfile (
  LogDate       DATE         NOT NULL PRIMARY KEY,
  HighWindGust  DECIMAL(5,1) NULL,
  HWindGBear    VARCHAR(3)   NULL,
  THWindG       VARCHAR(5)   NULL,
  MinTemp       DECIMAL(5,1) NULL,
  TMinTemp      VARCHAR(5)   NULL,
  MaxTemp       DECIMAL(5,1) NULL,
  TMaxTemp      VARCHAR(5)   NULL,
  MinPress      DECIMAL(6,3) NULL,
  TMinPress     VARCHAR(5)   NULL,
  MaxPress      DECIMAL(6,3) NULL,
  TMaxPress     VARCHAR(5)   NULL,
  MaxRainRate   DECIMAL(5,2) NULL,
  TMaxRR        VARCHAR(5)   NULL,
  TotRainFall   DECIMAL(6,2) NULL,
  AvgTemp       DECIMAL(5,1) NULL,
  TotWindRun    DECIMAL(6,1) NULL,
  HighAvgWSpeed DECIMAL(5,1) NULL,
  LowHum        DECIMAL(4,0) NULL,
  TLowHum       VARCHAR(5)   NULL,
  HighHum       DECIMAL(4,0) NULL,
  THighHum      VARCHAR(5)   NULL,
  HoursSun      DECIMAL(4,2) NULL,
  HighDewPoint  DECIMAL(5,1) NULL,
  THighDewPoint VARCHAR(5)   NULL,
  LowDewPoint   DECIMAL(5,1) NULL,
  TLowDewPoint  VARCHAR(5)   NULL,
  DomWindDir    VARCHAR(3)   NULL,
  HighSolarRad  DECIMAL(5,1) NULL,
  HighUV        DECIMAL(4,1) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
