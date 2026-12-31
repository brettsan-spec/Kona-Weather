<?php
/* =============================================================================
   admin/lib/stationform.php — the boxes of the station form, in parts, for the Station page and the setup guide (split out of
   admin/index.php 2026-12-16). Web-blocked by admin/lib/.htaccess. admin.js station() works on the same ids in both places.
     station_parts($cur, $bad, $wiz)  → ['source', 'location', 'name', 'more', 'airport', 'jma' => HTML without the card around it, 'fld' => one box]
       $cur = the values to show (STATION_FIELDS), $bad = [field => what is wrong], $wiz = shown in the setup guide
     station_save($new, $was)         writes admin_data/station.json (with a backup and a log line) → error text or ''
   ============================================================================= */
require_once dirname(__DIR__, 2) . '/lib/home.php';
require_once dirname(__DIR__, 2) . '/lib/secrets.php';
require_once dirname(__DIR__, 2) . '/lib/livefile.php';
require_once __DIR__ . '/site.php';

function station_parts(array $cur, array $bad = [], bool $wiz = false): array {
  $cur += array_fill_keys(STATION_FIELDS, '');
  $ap = is_numeric($cur['lat']) && is_numeric($cur['lon']) ? home_airports((float)$cur['lat'], (float)$cur['lon']) : [];
  $full = implode(', ', array_filter([$cur['name'], $cur['region'], $cur['country']], fn($x) => $x !== ''));
  // one labelled box with its hint and, after a refused save, the reason
  $fld = function (string $k, string $label, string $hint = '', string $attr = '') use ($cur, $bad) {
    $e = $bad[$k] ?? '';
    return '<div class="stf"><label for="st-' . $k . '">' . $label . '</label><input id="st-' . $k . '" name="' . $k . '" value="' . h($cur[$k]) . '" autocomplete="off"' . ($attr ? ' ' . $attr : '')
      . ($hint || $e ? ' aria-describedby="sth-' . $k . '"' : '') . ($e ? ' aria-invalid="true"' : '') . '>'
      . ($hint || $e ? '<p class="ahint" id="sth-' . $k . '">' . ($e ? '<span class="aterr">' . h($e) . '</span> ' : '') . $hint . '</p>' : '') . '</div>';
  };
  // suggestions: buttons that fill the box above them (admin.js redraws them after another place is picked)
  $sug = function (string $k, array $items) use ($cur) {
    $o = ''; foreach ($items as [$v, $t]) $o .= '<button type="button" class="abtn" data-v="' . h($v) . '" aria-pressed="' . ($cur[$k] === $v ? 'true' : 'false') . '">' . h($t) . '</button>';
    return '<div class="stsug jsonly" data-for="st-' . $k . '" role="group" aria-label="Suggestions">' . $o . '</div>';
  };
  $tzs = ''; foreach (timezone_identifiers_list() as $z) $tzs .= '<option value="' . h($z) . '">';
  $osm = fn($a, $b) => 'https://www.openstreetmap.org/?mlat=' . rawurlencode((string)$a) . '&mlon=' . rawurlencode((string)$b) . '#map=12/' . rawurlencode((string)$a) . '/' . rawurlencode((string)$b);
  $now = ''; try { $now = (new DateTime('now', new DateTimeZone((string)$cur['tz'])))->format('H:i'); } catch (Throwable $e) {}
  $apn = ''; foreach ((array)$ap as $a) if ($a['icao'] === $cur['airport']) $apn = $a['name'] . ' · ' . round($a['km']) . ' km';
  $pos = isset($bad['lat']) || isset($bad['lon']) || isset($bad['tz']) || isset($bad['cc']);
  // where the home page's weather comes from (2026-12-16): a CumulusMX station, or outside services only; the keys that make the second better
  $wf = dirname(__DIR__, 2) . '/windy_config.php'; defined('WINDY_API') || define('WINDY_API', 1);
  $wk = (string)(secrets_apply('windy', is_file($wf) ? (array)(require $wf) : [])['api_key'] ?? ''); $wset = $wk !== '' && strpos($wk, 'PASTE') === false;
  $wst = fn(bool $on) => '<span class="ast ast-' . ($on ? 'ok">Set' : 'info">Not set') . '</span>';
  // 'link' (2026-12-27): the station sends straight to this site (Station link page). Not offered in the setup guide: it needs that page first
  $opts = ['cumulus' => ['My own weather station', 'CumulusMX reads the station and sends its readings to this site.']]
    + ($wiz ? [] : ['link' => ['My own weather station, sending directly', 'The station (or its Wi-Fi logger) sends its readings straight to this site\'s own address. Set up on the Station link page.']])
    + ['none' => ['No station', 'The site shows the weather for your place from free weather services. Nothing to install.']];
  $srcs = ''; foreach ($opts as $k => [$t, $d])
    $srcs .= '<label class="aopt"><input type="radio" name="source" value="' . $k . '" required' . ($cur['source'] === $k ? ' checked' : '') . '><span><b>' . $t . '</b><span class="ahint">' . $d . '</span></span></label>';
  $lf = dirname(__DIR__, 2) . '/admin_data/push-live.json'; clearstatcache(); $lm = is_file($lf) ? (int)filemtime($lf) : 0;
  $lnow = !is_file(dirname(__DIR__, 2) . '/admin_data/push.json') ? 'The Station link has no receiving address yet.'
    : ($lm > time() - 600 ? 'Readings are arriving: the last one came ' . max(0, intdiv(time() - $lm, 60)) . ' min ago.' : ($lm ? 'Nothing has arrived for ' . intdiv(time() - $lm, 60) . ' min.' : 'Nothing has arrived yet.'));
  $P = ['fld' => $fld];
  $P['source'] = ''
    . '<div class="aopts stsrc" role="radiogroup" aria-label="Where does the weather come from?"' . (isset($bad['source']) ? ' aria-describedby="sth-source"' : '') . '>' . $srcs . '</div>'
    . (isset($bad['source']) ? '<p class="ahint" id="sth-source"><span class="aterr">' . h($bad['source']) . '</span></p>' : '')
    . ($wiz ? '' : '<div class="stlink"><p class="ahint">' . h($lnow) . ' <a href="./?p=link">Open the Station link page</a>. History (the graphs, records and totals) still comes from CumulusMX\'s database while it runs. If nothing arrives for 5 minutes, the page uses CumulusMX\'s live file again by itself.</p></div>')
    . '<div class="stcum"><p class="ahint">CumulusMX must send its live file and history to this site: ' . ($wiz ? 'the next step shows how, and whether they arrive.' : 'the <a href="./?p=setup&amp;s=connect">setup guide</a> shows how, and whether they arrive.') . '</p>'
      // the file is already here for other pages (2027-01-01): in the setup guide this is in the Connect step
      . ($wiz ? '' : '<details class="adet amethod"' . ($cur['live'] !== '' || isset($bad['live']) ? ' open' : '') . '><summary>CumulusMX\'s live file is already on this server</summary>'
        . '<p>If CumulusMX already sends <code>realtimegauges.txt</code> to other pages on this server, this site can read that file, so you don\'t have to send it twice.</p>'
        . $fld('live', 'Where the file is', 'From this site\'s folder (<code>' . h(str_replace('\\', '/', dirname(__DIR__, 2))) . '</code>), for example <code>../default/realtimegauges.txt</code>, or the full path on the server. Empty: the site\'s own <code>data</code> folder.', 'maxlength="300" spellcheck="false" autocapitalize="off"')
        . (($lfs = live_find()) ? '<p class="ahint">Found on this server:</p>' . $sug('live', array_map(fn($x) => [$x['path'], $x['path'] . ' · updated ' . ago_txt($x['at'])], $lfs)) : '') . '</details>') . '</div>'
    . '<div class="stnone"><p>This works at once, without any key: current weather, forecast and history are estimates from computer models (Open-Meteo), and the page says "Estimated". Two optional keys add more:</p>'
    . '<ul class="stkeys"><li>' . $wst($wset) . ' <span><b>Windy</b> (free): temperature and humidity measured by a personal weather station near you, when there is one within 5 km.</span></li>'
    . '<li>' . $wst(secrets_xw_set()) . ' <span><b>Xweather</b>: its own forecast, rain in the next hour, lightning, official warnings outside Japan, the USA and Europe, and the air-quality map.</span></li></ul>'
    . ($wiz ? '<p>You can add them in a later step.</p>' : '<p><a href="./?p=keys">Add keys on the Keys page</a>. Save this page first.</p>')
    . '<p class="ahint">Left out without a station: the sunshine counter, the wind reading every two seconds and the forecast check.</p></div>';
  $P['location'] = ''
    . ''
    . '<div class="stfind jsonly"><div class="stf"><label for="stq">Find your place</label><input id="stq" type="search" maxlength="600" autocomplete="off" placeholder="Town, coordinates or a map link" aria-describedby="stqh"></div>'
    . '<button type="button" class="abtn aprimary" id="stgo">Search</button><button type="button" class="abtn" id="stgeo">Use my location</button></div>'
    . '<p class="ahint jsonly" id="stqh">For example <b>Smithville</b>, <b>40.71, -74.01</b> or a link copied from Google Maps or OpenStreetMap.<span id="stgeoh" hidden> The "Use my location" button only appears when this page is open over https.</span></p>'
    . '<p id="stmsg" class="stmsg" role="status"></p><ul id="stres" class="stres" aria-label="Places found" hidden></ul>'
    . '<div class="stsum"' . ($wiz && $full === '' ? ' hidden' : '') . ' id="stsum"><svg class="stpin" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.5s7-6.4 7-11.7a7 7 0 1 0-14 0c0 5.3 7 11.7 7 11.7Z"/><circle cx="12" cy="9.8" r="2.6"/></svg><div><b id="stfull">' . h($full !== '' ? $full : 'No place yet') . '</b>'
    . '<dl><div><dt>Position</dt><dd><span id="stpos">' . h(is_numeric($cur['lat']) && is_numeric($cur['lon']) ? sprintf('%.2f, %.2f', (float)$cur['lat'], (float)$cur['lon']) : 'not set') . '</span> <a id="stmap" href="' . h($osm($cur['lat'], $cur['lon'])) . '" target="_blank" rel="noopener noreferrer">Check on a map<span class="asr"> (opens in a new tab)</span> ↗</a></dd></div>'
    . '<div><dt>Time there</dt><dd><span id="stnow">' . h($now) . '</span> <span class="amuted" id="sttz">' . h($cur['tz']) . '</span></dd></div>'
    . '<div><dt>Airport</dt><dd id="stap">' . h($cur['airport'] . ($apn !== '' ? ' · ' . $apn : '')) . '</dd></div></dl></div></div>'
    . '<p class="ahint">Positions are rounded to two decimals (about 1 km), because visitors can see them.</p>'
    . '<details class="adet amethod"' . ($pos ? ' open' : '') . ' id="stfine"><summary>Set the position by hand</summary><div class="stgrid">'
    . $fld('lat', 'Latitude', 'North is positive, south negative.', 'required') . $fld('lon', 'Longitude', 'East is positive, west negative.', 'required')
    . $fld('tz', 'Time zone', 'Type a city to find it, e.g. Europe/London.', 'list="sttzs" required') . $fld('cc', 'Country code', 'Two letters. It decides where weather warnings come from.', 'maxlength="2" required')
    . '</div><datalist id="sttzs">' . $tzs . '</datalist></details>';
  $name = $fld('name', 'Name', 'Your town, or any name you like.', 'maxlength="60" required');
  $more = $fld('region', 'State or region', '', 'maxlength="60"') . $fld('country', 'Country', '', 'maxlength="60"');
  $model = $fld('model', 'Station make and model (optional)', 'Shown in the page header and footer.', 'maxlength="60" placeholder="Davis Vantage Pro2"');
  $hor = $fld('horizon', 'What hides your sunrise? (optional)', 'For the sunrise tip, e.g. "The hills to the east". Empty: "Hills or buildings".', 'maxlength="80"');
  $P['name'] = '<p class="amuted">Shown at the top of the weather page, in the browser tab and in search results.</p><div class="stgrid">' . $name . ($wiz ? '' : $more . '<div class="stcum">' . $model . '</div>' . $hor) . '</div>';
  $P['more'] = '<div class="stgrid">' . $more . $hor . '</div>'; $P['model'] = $model;
  $P['airport'] = ''
    . '<p class="amuted">The Local airport information card starts with this airport.</p>'
    . $fld('airport', 'Airport code', 'The four-letter (ICAO) code. Nearest airports with weather reports:', 'maxlength="4" required class="stshort"')
    . $sug('airport', array_map(fn($a) => [$a['icao'], $a['icao'] . ' · ' . $a['name'] . ' · ' . round($a['km']) . ' km'], (array)$ap)) . '<p class="ahint" id="stapno"' . ($ap === null ? '' : ' hidden') . '>No suggestions: the airport list is missing (see the Status page).</p>';
  $P['jma'] = ''
    . '<p class="amuted">In Japan, warnings and snow depth come straight from the Japan Meteorological Agency (JMA). Picking a place above fills these in.</p><input type="hidden" id="st-jma_feed" name="jma_feed" value="' . h($cur['jma_feed']) . '"><div class="stgrid">'
    . '<div>' . $fld('jma_area', 'Town code for warnings', 'Seven digits. Pick your town:', 'inputmode="numeric" maxlength="7" class="stshort"') . $sug('jma_area', []) . '</div>'
    . '<div>' . $fld('jma_snow', 'Snow depth station', 'Five digits. Empty: no snow depth.', 'inputmode="numeric" maxlength="5" class="stshort"') . $sug('jma_snow', []) . '</div>'
    . '<div>' . $fld('jma_precip', 'Rain gauge', 'Five digits. A heated gauge, so it also measures in snow.', 'inputmode="numeric" maxlength="5" class="stshort"') . $sug('jma_precip', []) . '</div></div>';
  return $P;
}

// What changed, in words, for the log; [] = nothing
function station_changes(array $new, array $was): array {
  $what = [];
  if ($new['source'] !== $was['source']) $what[] = 'weather from: ' . ($new['source'] === 'none' ? 'outside services (no station)' : ($new['source'] === 'link' ? 'the station sending directly (Station link)' : 'a CumulusMX station'));
  foreach (['name' => 'name', 'region' => 'region', 'country' => 'country', 'cc' => 'country code', 'lat' => 'latitude', 'lon' => 'longitude', 'tz' => 'time zone', 'model' => 'station model', 'horizon' => 'skyline text', 'airport' => 'airport',
            'jma_area' => 'JMA town', 'jma_feed' => 'JMA feed', 'jma_snow' => 'JMA snow station', 'jma_precip' => 'JMA rain gauge', 'live' => 'live file'] as $k => $l)
    if ((string)$new[$k] !== (string)($k === 'lat' || $k === 'lon' ? round((float)$was[$k], 2) : $was[$k])) $what[] = $l . ': ' . ($new[$k] === '' ? ($k === 'live' ? 'data/realtimegauges.txt' : 'none') : $new[$k]);
  return $what;
}
function station_save(array $new, array $was): string {
  $what = station_changes($new, $was); site_backup('station');
  if (!ad_write('station.json', ['v' => 1] + $new)) return 'Could not save: is admin_data/ writable?';
  home_drop_caches();                                                      // earthquakes, warnings, snow and history of the old place
  admin_log('Station: ' . ($what ? implode('; ', $what) : 'saved here instead of in the settings files')); return '';
}
