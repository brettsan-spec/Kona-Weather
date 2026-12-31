/* =============================================================================
   modern-assets/js/widgets/astronomy.js
   LOAD ORDER: 10 of 21   (after render.js)
   PURPOSE: Astronomy & space card: sunrise/sunset arc, moon phase, moonrise/moonset, meteor showers, aurora (NOAA Kp).
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (20): METEORS, meteorInfo, minSec, astro, POLN, polNext, SKYC, skyX, skyY, sunAltAt, drawSky, hm, drawAstro, moonEq, moonAlt, MT, moonTimes, moonGlowB, moonSVG, loadAurora
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      site-early.js: cardOn
      config.js: CFG, LOC
      core.js: $, set, tzOff, wall, tzAb, locToday, isHome, tl, lc
      widgets/eclipses.js: eclPic (draws an eclipse in place of the moon picture)
   DOM IDs TOUCHED: aurora, daylen, dlchg, meteor, moon, moondot, moonill, moonname, moontip, mpol, mrise, mset, rise, set, skycurves, skyticks, sundot, sunpulse, sunrow, tipmpol, tipmrise, tipmset, tiprise, tipset
   ============================================================================= */
/* ================= ASTRONOMY (computed locally, no API) ================= */
// Minutes as minutes and seconds (owner's request 2026-12-05: no decimal times): 1.6 -> "1 min 36 s", 0.4 -> "24 s"
function minSec(m) { const s = Math.round(m * 60); return s < 60 ? tl('{s} s', { s }) : tl('{m} min {s} s', { m:Math.floor(s / 60), s:s % 60 }); }
/* The sun at the place shown, for today + off days. Declination and equation of time from the Astronomical Almanac's low-precision formula
   (2026-12-31; the simple cosine formula before it was up to 4 min out at 40° N and over an hour near the poles; now within 0.1 min
   at 40° N and about 4 min in the Arctic, checked against PHP's date_sun_info for all of 2027).
   pol: 1 = the sun doesn't set that day (midnight sun), -1 = it doesn't rise (polar night), 0 = an ordinary day. With pol != 0 rise and set
   are NaN: use pol / len / night, never compare or print rise and set without checking (owner's report 2026-12-31: "NaN:NaN" in the far north).
   len = minutes of daylight (1440 / 0 when pol != 0). */
function astro(off = 0) {
  const now = new Date(Date.now() + off * 864e5), j = wall(now.getTime());          // the place's wall clock in UTC fields
  const rad = Math.PI/180, n = Date.UTC(j.getUTCFullYear(), j.getUTCMonth(), j.getUTCDate(), 12) / 864e5 - LOC.lon / 360 - 10957.5;   // days since J2000 at that day's noon
  const L = 280.46 + .9856474 * n, g = (357.528 + .9856003 * n) * rad, l = (L + 1.915 * Math.sin(g) + .02 * Math.sin(2 * g)) * rad, ob = 23.439 * rad;
  const eot = 4 * ((((L - Math.atan2(Math.cos(ob) * Math.sin(l), Math.cos(l)) / rad + 180) % 360) + 360) % 360 - 180);   // minutes
  const dec = Math.asin(Math.sin(ob) * Math.sin(l)), la = LOC.lat*rad;
  const q = (Math.sin(-0.833*rad) - Math.sin(la)*Math.sin(dec)) / (Math.cos(la)*Math.cos(dec)), pol = q < -1 ? 1 : q > 1 ? -1 : 0, H = Math.acos(q)/rad;
  const noon = 720 - 4*LOC.lon - eot + tzOff(now.getTime()) / 6e4;          // minutes after local midnight
  const rise = noon - 4*H, set_ = noon + 4*H, cur = j.getUTCHours()*60 + j.getUTCMinutes() + j.getUTCSeconds()/60;
  const a = { rise, set: set_, cur, noon, dec, pol, len: pol ? (pol > 0 ? 1440 : 0) : set_ - rise };   // noon (minutes after local midnight) and dec feed the sky chart
  a.night = sunAltAt(cur, a) < -.833;                                       // by height, so it also holds when the sun never rises or sets, or sets after midnight
  return a;
}
/* During midnight sun / polar night: the first coming day that is different ("Next sunset" / "Next sunrise"), worked out once per day and place. */
const POLN = { key:'', d:null };
function polNext(pol) {
  const key = `${locToday()}|${LOC.lat}|${LOC.lon}`;
  if (POLN.key !== key) { POLN.key = key; POLN.d = null; for (let o = 1; o < 200; o++) if (astro(o).pol !== pol) { POLN.d = Date.now() + o * 864e5; break; } }
  return POLN.d;
}
/* Sky chart (owner's request 2026-11-30): today from local midnight to midnight, x = time, y = height in the sky. The horizon is the
   middle line (y 70); y = 70 - 58·sin(altitude), so the top and bottom halves each hold 0-90° and low objects still get room.
   Curves are worked out once per day and place (145 points each, every 10 min); the dots move every minute. */
const SKYC = { key:'', sun:null, moon:null };
const skyX = min => 12 + min / 1440 * 276, skyY = alt => 70 - 58 * Math.sin(Math.max(-90, Math.min(90, alt)) * Math.PI / 180);
function sunAltAt(min, a) {   // sun's altitude (degrees) at a given minute of today, from astro()'s solar noon and declination
  const rad = Math.PI / 180, la = LOC.lat * rad, H = (min - a.noon) / 4 * rad;
  return Math.asin(Math.sin(la) * Math.sin(a.dec) + Math.cos(la) * Math.cos(a.dec) * Math.cos(H)) / rad;
}
function drawSky(a) {
  const jn = wall(Date.now()), day0 = Date.UTC(jn.getUTCFullYear(), jn.getUTCMonth(), jn.getUTCDate()) - tzOff(), key = `${day0}|${LOC.lat}|${LOC.lon}`;
  if (SKYC.key !== key) {
    const path = f => { let d = ''; for (let m = 0; m <= 1440; m += 10) d += (m ? 'L' : 'M') + skyX(m).toFixed(1) + ' ' + skyY(f(m)).toFixed(1); return d; };
    const sun = path(m => sunAltAt(m, a)), moon = path(m => moonAlt(day0 + m * 6e4));
    const both = (d, c, w) => `<path d="${d}" clip-path="url(#skyup)" fill="none" stroke="${c}" stroke-width="${w}" stroke-linejoin="round" stroke-linecap="round" class="skyup"/>`
      + `<path d="${d}" clip-path="url(#skydn)" fill="none" stroke="${c}" stroke-width="${w * .7}" stroke-dasharray="3 4" class="skydn"/>`;
    $('skycurves').innerHTML = both(moon, 'var(--skymoon)', 2) + both(sun, '#fbbf24', 2.5);   // sun drawn last so it sits on top
    $('skyticks').innerHTML = [6, 12, 18].map(h => `<line x1="${skyX(h * 60)}" x2="${skyX(h * 60)}" y1="6" y2="130" stroke="currentColor" stroke-opacity=".08"/>`
      + `<text x="${skyX(h * 60)}" y="139" text-anchor="middle" font-size="8" fill="currentColor" opacity=".45">${hm(h * 60)}</text>`).join('');
    SKYC.key = key;
  }
  const ms = moonAlt(Date.now()), ss = sunAltAt(a.cur, a), x = skyX(a.cur);
  const dot = (id, alt) => { const e = $(id); e.setAttribute('cx', x.toFixed(1)); e.setAttribute('cy', skyY(alt).toFixed(1)); e.setAttribute('opacity', alt > -.833 ? 1 : .4); };
  dot('moondot', ms); dot('sundot', ss); dot('sunpulse', ss);   // below the horizon the dots fade
  $('sunpulse').classList.toggle('on', ss > -.833);   // the sun pulses while it is up, like the Live dot (owner's choice 2026-11-30); the moon never does
}
const hm = m => { const t = ((Math.round(m) % 1440) + 1440) % 1440; return `${String(Math.floor(t/60)).padStart(2,'0')}:${String(t % 60).padStart(2,'0')}`; };

/* Meteor showers: [name, start, peak, end, parent body, ZHR, note, southern-hemisphere note (when different), [north, south] visibility
   (share of the ZHR a watcher in that hemisphere can expect: the radiant's height; 2026-12-06 for the Now card's meteor chip / shooting stars)],
   dates as [month, day]. meteorInfo() = the shower active today at the place shown (LOC), or the next one. */
const METEORS = [
  ['Quadrantids',[12,28],[1,3],[1,12],'asteroid 2003 EH1',80,'A short, sharp peak lasting only a few hours. Best before dawn.', 'Hardly visible from the southern hemisphere: the radiant stays at or below the horizon.', [1, 0], .5],
  ['Lyrids',[4,16],[4,22],[4,25],'comet Thatcher (C/1861 G1)',18,'Occasional bright fireballs. Best after midnight.', 'The radiant stays low from the southern hemisphere, so expect fewer meteors. Best before dawn.', [1, .5], 1.5],
  ['Eta Aquariids',[4,19],[5,6],[5,28],'comet 1P/Halley',50,'Stronger in the southern hemisphere. In the northern hemisphere, watch just before dawn.', 'One of the best showers from the southern hemisphere. Watch in the hours before dawn.', [.5, 1], 5],
  ['Perseids',[7,17],[8,12],[8,24],'comet 109P/Swift-Tuttle',100,'Many bright meteors on warm summer nights. Best after midnight.', 'Low from the southern hemisphere, so far fewer meteors. Look low in the north before dawn.', [1, .3], 3],
  ['Orionids',[10,2],[10,21],[11,7],'comet 1P/Halley',20,'Fast meteors. Best after midnight, once Orion is high.', null, [1, 1], 4],
  ['Leonids',[11,6],[11,17],[11,30],'comet 55P/Tempel-Tuttle',15,'Very fast meteors, best after midnight when Leo is high. Rare storms about every 33 years.', null, [1, .8], 2],
  ['Geminids',[12,4],[12,14],[12,20],'asteroid 3200 Phaethon',150,"Often the year's best shower. Active all night, best near 2 AM.", 'Fewer meteors from the southern hemisphere, where the radiant stays lower. Best around 2 AM.', [1, .6], 2]];
/* index 9 = how many days either side of the peak the rate stays near half (rate ≈ ZHR × 2^(−|days from peak| / that)). */
function meteorInfo() {
  const jn = wall(Date.now()), doy = (m, d) => Math.round((Date.UTC(2001, m-1, d) - Date.UTC(2001, 0, 1)) / 864e5), today = doy(jn.getUTCMonth()+1, jn.getUTCDate());
  const inWin = x => { const s0 = doy(...x[1]), e0 = doy(...x[3]); return s0 <= e0 ? today >= s0 && today <= e0 : today >= s0 || today <= e0; };
  const act = METEORS.find(inWin) || null, nxt = act ? null : METEORS.map(x => [x, (doy(...x[2]) - today + 365) % 365]).sort((p, q) => p[1] - q[1])[0];
  let dpk = null, rate = 0;
  if (act) { dpk = doy(...act[2]) - today; if (dpk < -182) dpk += 365; if (dpk > 182) dpk -= 365;
    rate = Math.round(act[5] * act[8][LOC.lat < 0 ? 1 : 0] * 2 ** (-Math.abs(dpk) / act[9])); }   // a rough "per hour from a dark place" at this place, today
  const jd = Date.now() / 864e5 + 2440587.5, ph = (((jd - 2451550.1) / 29.530588853) % 1 + 1) % 1, ill = (1 - Math.cos(2 * Math.PI * ph)) / 2;   // moon lit share (as the card's moon)
  return { act, nxt, dpk, rate, ill, today, doy };
}
function drawAstro() {
  if (!cardOn('astro')) return;   // card hidden in the admin area
  const a = astro();
  drawSky(a);
  // Near the poles the sun can stay up or down all day: name that and say when it ends, instead of times that don't exist
  $('tiprise').style.display = $('tipset').style.display = a.pol ? 'none' : ''; $('sunrow').style.justifyContent = a.pol ? 'center' : '';
  if (a.pol) {
    const up = a.pol > 0, d = polNext(a.pol), c = $('dlchg');
    set('daylen', tl(up ? 'Midnight sun: up all day' : 'Polar night: no sunrise today'));
    c.textContent = d ? tl(up ? 'Next sunset: {d}' : 'Next sunrise: {d}', { d:new Date(d).toLocaleDateString(lc('en-US'), { timeZone:LOC.tz, month:'short', day:'numeric' }) }) : '';
    c.className = 'text-xs ' + (up ? 'text-amber-400' : 'm');
    const rad = Math.PI / 180, la = LOC.lat * rad, q = (Math.sin(-6 * rad) - Math.sin(la) * Math.sin(a.dec)) / (Math.cos(la) * Math.cos(a.dec));   // civil twilight around noon
    $('daylen').dataset.tip = tl(up ? 'So close to the pole, the sun stays above the horizon all day and night in summer.' : 'So close to the pole, the sun stays below the horizon all day in winter.')
      + '\n' + (!up && Math.abs(q) < 1 ? tl('There is still some twilight, from about {a} to {b}.', { a:hm(a.noon - 4 * Math.acos(q) / rad), b:hm(a.noon + 4 * Math.acos(q) / rad) }) + '\n' : '')
      + tl('Solar noon, when the sun is highest, is at {t}.', { t:`${hm(a.noon)} ${tzAb()}` });
  } else {
  set('rise', hm(a.rise)); set('set', hm(a.set));
  const dl = a.len; set('daylen', tl('{h}h {m}m of daylight', { h:Math.floor(dl/60), m:Math.round(dl%60) }));
  const tm = astro(1), trend = tm.len - dl, yd = astro(-1), chg = dl - yd.len;
  { const c = $('dlchg');
    c.textContent = Math.round(Math.abs(chg) * 60) < 1 ? tl('Same as yesterday') : tl(chg > 0 ? '▲ {d} longer than yesterday' : '▼ {d} shorter than yesterday', { d:minSec(Math.abs(chg)) });
    c.className = 'text-xs ' + (Math.round(Math.abs(chg) * 60) < 1 ? 'm' : chg > 0 ? 'text-emerald-400' : 'text-amber-400'); }
  $('tiprise').dataset.tip = tl('Sunrise, {t}', { t:`${hm(a.rise)} ${tzAb()}` }) + '\n' + tl("The moment the sun's upper edge appears on a flat horizon. {x} can delay when you actually see it.", { x:tl(isHome() && LOC_HOME.horizon || 'Hills or buildings') });   // LOC_HOME.horizon (config.js) names the station's own skyline
  $('tipset').dataset.tip = tl('Sunset, {t}', { t:`${hm(a.set)} ${tzAb()}` }) + '\n' + tl("The moment the sun's upper edge disappears below a flat horizon. Afterglow and twilight last roughly another 30 minutes.");
  $('daylen').dataset.tip = tl('Daylight: {h} h {m} min between sunrise and sunset.', { h:Math.floor(dl/60), m:Math.round(dl%60) }) + '\n' + tl('Solar noon, when the sun is highest, is at {t}.', { t:`${hm((a.rise + a.set) / 2)} ${tzAb()}` }) + '\n' + tl(trend < 0 ? 'Days are getting shorter by about {d} per day.' : 'Days are getting longer by about {d} per day.', { d:minSec(Math.abs(trend)) });
  }

  // Moon
  const jd = Date.now()/864e5 + 2440587.5, ph = (((jd - 2451550.1)/29.530588853) % 1 + 1) % 1, SYN = 29.530588853;
  const ill = (1 - Math.cos(2*Math.PI*ph))/2, wax = ph < .5, pi = Math.round(ph*8) % 8;
  const names = ['New moon','Waxing crescent','First quarter','Waxing gibbous','Full moon','Waning gibbous','Last quarter','Waning crescent'];
  const about = ['The moon sits between Earth and the sun, so its lit side faces away from us. The darkest, best nights for stargazing.',
    'A thin sliver low in the western sky after sunset, growing a little each night.', 'Half lit. Sets around midnight. Craters show up best along the shadow line.',
    'More than half lit and still growing. High in the evening, sets after midnight.', 'Fully lit. Rises at sunset and sets at sunrise. Bright enough to wash out faint stars and meteors.',
    'Past full and shrinking. Rises after sunset and stays up into the morning.', 'Half lit again. Rises around midnight and is up in the morning sky.', 'A thin crescent in the eastern sky before sunrise.'];
  const dFmt = days => new Date(Date.now() + days*864e5).toLocaleDateString(lc('en-US'), { timeZone:LOC.tz, weekday:'short', month:'short', day:'numeric' });
  const toFull = ((.5 - ph + 1) % 1) * SYN, toNew = ((1 - ph) % 1) * SYN;
  set('moonname', tl(names[pi])); set('moonill', Math.round(ill*100));
  $('moontip').dataset.tip = [tl('{name}, {n}% lit', { name:tl(names[pi]), n:Math.round(ill*100) }), tl(about[pi]), tl('Age: {n} days since new moon.', { n:(ph*SYN).toFixed(1) }),
    tl('Next full moon: {d} (in {n} d)', { d:dFmt(toFull), n:Math.round(toFull) }), tl('Next new moon: {d} (in {n} d)', { d:dFmt(toNew), n:Math.round(toNew) }), tl('Dates are approximate (about ±1 day).')].join('\n');
  if (!(typeof eclPic === 'function' && eclPic())) {   // during an eclipse (eclipses.js) the picture shows it instead
    $('moon').innerHTML = moonSVG(ph, ill, wax, moonGlowB(ill), document.documentElement.classList.contains('light'));   // light card: an outline, so the bright crescent shows on white
    $('moon').style.transform = LOC.lat < 0 ? 'rotate(180deg)' : '';   // seen from the southern hemisphere the moon is upside down (waxing = lit on the left)
  }
  moonTimes();

  const fd = x => new Date(Date.UTC(2001, x[0]-1, x[1])).toLocaleDateString(lc('en-US'), { month:'short', day:'numeric', timeZone:'UTC' });   // "Jan 3" / 1月3日
  const MI = meteorInfo(), today = MI.today, doy = MI.doy, act = MI.act, nxt = MI.nxt;
  const sh = act || nxt[0], moonPct = Math.round(ill*100);
  const moonNote = tl(ill > .6 ? 'The moon is {n}% lit tonight, so its glare will hide the fainter meteors.' : 'The moon is only {n}% lit tonight, which is good for spotting fainter meteors.', { n:moonPct });
  let when = '';
  if (act) { let d = doy(...act[2]) - today; if (d < -182) d += 365; if (d > 182) d -= 365; when = d === 0 ? tl('Peaks today') : d > 0 ? tl(d > 1 ? 'Peaks in {n} days' : 'Peaks in {n} day', { n:d }) : tl(d < -1 ? 'Peaked {n} days ago' : 'Peaked {n} day ago', { n:-d }); }
  else when = tl('Peaks in {n} days', { n:nxt[1] });
  const tip = [tl(act ? '{n} (active now)' : '{n} (next shower)', { n:tl(sh[0]) }), tl('{w} ({d}). Active {a} to {b}.', { w:when, d:fd(sh[2]), a:fd(sh[1]), b:fd(sh[3]) }), tl('Parent: {p}.', { p:sh[4] }),
    tl('Up to about {n} meteors per hour under perfect dark skies; expect fewer in practice.', { n:sh[5] }), tl(LOC.lat < 0 && sh[7] ? sh[7] : sh[6]), moonNote].join('\n');
  $('meteor').lastChild.textContent = act ? tl('{n} active', { n:tl(act[0]) }) : tl('Next: {n} in {d} d', { n:tl(nxt[0][0]), d:nxt[1] });
  $('meteor').dataset.tip = tip;
}

/* ================= MOONRISE / MOONSET (computed locally, no API) =================
   Low-precision lunar position (Schlyter's method, about 0.3 degree) turned into rise and set times for
   the place being shown (LOC) by scanning its local day in 5-minute steps. Expect results within a few minutes. */
function moonEq(jd) {
  const d = jd - 2451543.5, rad = Math.PI / 180, sn = x => Math.sin(x * rad), cs = x => Math.cos(x * rad), rev = x => ((x % 360) + 360) % 360;
  const N = rev(125.1228 - .0529538083 * d), i = 5.1454, w = rev(318.0634 + .1643573223 * d), a = 60.2666, e = .0549, M = rev(115.3654 + 13.0649929509 * d);
  const Ms = rev(356.047 + .9856002585 * d), ws = 282.9404 + 4.70935e-5 * d, Ls = ws + Ms, Lm = N + w + M, D = Lm - Ls, F = Lm - N;
  let E = M + e / rad * sn(M) * (1 + e * cs(M));
  E = E - (E - e / rad * sn(E) - M) / (1 - e * cs(E));
  const xv = a * (cs(E) - e), yv = a * Math.sqrt(1 - e * e) * sn(E), v = Math.atan2(yv, xv) / rad, r0 = Math.hypot(xv, yv);
  const xh = r0 * (cs(N) * cs(v + w) - sn(N) * sn(v + w) * cs(i)), yh = r0 * (sn(N) * cs(v + w) + cs(N) * sn(v + w) * cs(i)), zh = r0 * sn(v + w) * sn(i);
  let lon = Math.atan2(yh, xh) / rad, lat = Math.atan2(zh, Math.hypot(xh, yh)) / rad, r = Math.hypot(xh, yh, zh);
  lon += -1.274 * sn(M - 2 * D) + .658 * sn(2 * D) - .186 * sn(Ms) - .059 * sn(2 * M - 2 * D) - .057 * sn(M - 2 * D + Ms) + .053 * sn(M + 2 * D) + .046 * sn(2 * D - Ms) + .041 * sn(M - Ms) - .035 * sn(D) - .031 * sn(M + Ms) - .015 * sn(2 * F - 2 * D) + .011 * sn(M - 4 * D);
  lat += -.173 * sn(F - 2 * D) - .055 * sn(M - F - 2 * D) - .046 * sn(M + F - 2 * D) + .033 * sn(F + 2 * D) + .017 * sn(2 * M + F);
  r += -.58 * cs(M - 2 * D) - .46 * cs(2 * D);
  const xe = r * cs(lon) * cs(lat), ye = r * sn(lon) * cs(lat), ze = r * sn(lat), ecl = 23.4393 - 3.563e-7 * d;
  const xq = xe, yq = ye * cs(ecl) - ze * sn(ecl), zq = ye * sn(ecl) + ze * cs(ecl);
  return { ra:Math.atan2(yq, xq), dec:Math.atan2(zq, Math.hypot(xq, yq)), r };
}
function moonAlt(ms) {                                   // topocentric altitude of the moon's centre, degrees
  const jd = ms / 864e5 + 2440587.5, m = moonEq(jd), rad = Math.PI / 180, la = LOC.lat * rad;
  const H = (280.46061837 + 360.98564736629 * (jd - 2451545) + LOC.lon) * rad - m.ra;
  const alt = Math.asin(Math.sin(la) * Math.sin(m.dec) + Math.cos(la) * Math.cos(m.dec) * Math.cos(H));
  return (alt - Math.asin(1 / m.r) * Math.cos(alt)) / rad;
}
const MT = { key:'', v:null };
function moonTimes() {
  const jn = wall(Date.now()), day0 = Date.UTC(jn.getUTCFullYear(), jn.getUTCMonth(), jn.getUTCDate()) - tzOff(), key = `${day0}|${LOC.lat}|${LOC.lon}`;   // local midnight; redone for a new day or place
  if (MT.key !== key) {
    const H0 = -.833, step = 5 * 6e4; let rise = null, down = null, prev = moonAlt(day0) - H0;
    for (let t = day0 + step; t <= day0 + 864e5; t += step) {
      const cur = moonAlt(t) - H0;
      if (rise == null && prev < 0 && cur >= 0) rise = (t - step + step * (-prev) / (cur - prev) - day0) / 6e4;
      if (down == null && prev >= 0 && cur < 0) down = (t - step + step * prev / (prev - cur) - day0) / 6e4;
      prev = cur;
    }
    MT.key = key; MT.v = { rise, down };
  }
  const { rise, down } = MT.v, up = moonAlt(Date.now()) > -.833;
  set('mrise', rise == null ? '—' : hm(rise)); set('mset', down == null ? '—' : hm(down));
  const pol = rise == null && down == null, mp = $('tipmpol'); $('tipmrise').style.display = $('tipmset').style.display = pol ? 'none' : ''; mp.style.display = pol ? '' : 'none';
  if (pol) { set('mpol', tl(up ? 'Up all day' : 'Below the horizon all day')); mp.dataset.tip = tl('Close to the poles the moon can stay up, or out of sight, for days at a time.'); return; }
  const note = tl('Calculated locally for {p}, accurate to a few minutes. The moon rises about 50 minutes later each day. Hills can delay when you actually see it.', { p:tl(LOC.name) }) + '\n' + tl(up ? 'Right now the moon is above the horizon.' : 'Right now the moon is below the horizon.');
  $('tipmrise').dataset.tip = (rise == null ? tl('No moonrise today ({z}).', { z:tzAb() }) + '\n' + tl('This happens about once a month, when the moon rises just after midnight.') : tl('Moonrise, {t}', { t:`${hm(rise)} ${tzAb()}` }) + '\n' + tl("When the moon's upper edge first appears above a flat horizon.")) + '\n' + note;
  $('tipmset').dataset.tip = (down == null ? tl('No moonset today ({z}).', { z:tzAb() }) + '\n' + tl('This happens about once a month, when the moon sets just after midnight.') : tl('Moonset, {t}', { t:`${hm(down)} ${tzAb()}` }) + '\n' + tl("When the moon's upper edge disappears below a flat horizon.")) + '\n' + note;
}

/* Realistic moon: shaded sphere, maria (dark plains), bright craters with rays, soft terminator and faint earthshine.
   Drawn as seen from the northern hemisphere (a waxing moon lit on the right); drawAstro turns it upside down for southern places. */
// b (0–1, owner's request 2026-12-11): how much to brighten a thin crescent. The picture is shaded like a ball (bright middle, darker
// edge + rim), so a crescent, which is only the edge, came out grey: the opposite of the real sky, where it shines. moonGlowB() gives b.
const moonGlowB = (ill, k = 1) => k * Math.min(1, Math.max(0, (.4 - ill) / .3));   // full effect below 10 % lit, none from 40 %
// ring (light theme's Astronomy card, owner's report 2026-12-11): a thin slate outline round the disc, so a bright crescent (or a full moon)
// doesn't melt into the white card; slate-500 #64748b = 4.8:1 against white (graphics need 3:1).
function moonSVG(ph, ill, wax, b = 0, ring = false) {
  const mix = (a, z) => '#' + [0, 2, 4].map(i => Math.round(parseInt(a.substr(1 + i, 2), 16) * (1 - b) + parseInt(z.substr(1 + i, 2), 16) * b).toString(16).padStart(2, '0')).join('');
  const c = 50, r = 44, rx = (r * Math.abs(Math.cos(2 * Math.PI * ph))).toFixed(2);
  const shadow = `M${c} ${c - r}A${r} ${r} 0 0 0 ${c} ${c + r}A${rx} ${r} 0 0 ${ill < .5 ? 0 : 1} ${c} ${c - r}Z`;
  const mare = [[40,33,12,9.5,-15],[56,33,7.5,7,0],[64,46,9.5,7,25],[80,37,4.8,4,0],[73,59,5.5,8,25],[62,57,3.3,3.3,0],[23,50,9,17,0],[46,17,14,2.4,-5],[39,66,8,5.5,0],[27,66,4.5,4.5,0],[50,42,4,3.5,0]]
    .map(([x, y, a, b, t]) => `<ellipse cx="${x}" cy="${y}" rx="${a}" ry="${b}" transform="rotate(${t} ${x} ${y})"/>`).join('');
  const rays = [0, 40, 75, 110, 150, 190, 230, 270, 310, 345].map((t, i) => { const L = 9 + (i * 7) % 14, q = t * Math.PI / 180; return `<line x1="46" y1="83" x2="${(46 + Math.cos(q) * L).toFixed(1)}" y2="${(83 + Math.sin(q) * L).toFixed(1)}"/>`; }).join('');
  const bright = [[46,83,2.4],[36,43,2.2],[29,41.5,1.3],[24,37,1.7],[68,43,1],[84,56,1.6],[58,70,1.2],[33,57,1]].map(([x, y, q]) => `<circle cx="${x}" cy="${y}" r="${q}"/>`).join('');
  const rims = [[47,52,3.4],[42,22,3],[14,52,2.4],[55,62,2.2],[70,68,2],[34,30,1.8],[60,26,1.6]].map(([x, y, q]) => `<circle cx="${x}" cy="${y}" r="${q}"/>`).join('');
  return `<defs>
    <radialGradient id="mg" cx="42%" cy="40%" r="68%"><stop offset="0" stop-color="#f7f4ea"/><stop offset=".65" stop-color="${mix('#d9d4c7', '#fbf9f2')}"/><stop offset="1" stop-color="${mix('#aaa498', '#f6f3ea')}"/></radialGradient>
    <radialGradient id="mlimb" cx="50%" cy="50%" r="50%"><stop offset=".7" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity="${(.45 * (1 - b)).toFixed(2)}"/></radialGradient>
    <radialGradient id="mglow" cx="50%" cy="50%" r="50%"><stop offset=".8" stop-color="#cfd8ff" stop-opacity=".55"/><stop offset="1" stop-color="#cfd8ff" stop-opacity="0"/></radialGradient>
    <filter id="mb" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="1.5"/></filter>
    <filter id="mt" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="${(1.4 - 1 * b).toFixed(2)}"/></filter>
    <clipPath id="mc"><circle cx="50" cy="50" r="44"/></clipPath>
    ${b ? `<mask id="mlit"><rect width="100" height="100" fill="#fff"/><g${wax ? '' : ' transform="translate(100 0) scale(-1 1)"'}><path d="${shadow}" fill="#000" stroke="#000" stroke-width="2"/></g></mask>` : ''}
  </defs>
  <circle cx="50" cy="50" r="49.5" fill="url(#mglow)" opacity="${(.1 + .5 * ill).toFixed(2)}"/>
  <g clip-path="url(#mc)">
    <circle cx="50" cy="50" r="44" fill="url(#mg)"/>
    <g filter="url(#mb)" fill="#6a6964" opacity="${(.62 * (1 - .35 * b)).toFixed(2)}">${mare}</g>
    <g stroke="#ffffff" stroke-opacity=".2" stroke-width=".6">${rays}</g>
    <g fill="#fffdf4" opacity=".92">${bright}</g>
    <g fill="none" stroke="#7a766d" stroke-opacity=".4" stroke-width=".6">${rims}</g>
    <circle cx="50" cy="50" r="44" fill="url(#mlimb)"/>${b ? `<circle cx="50" cy="50" r="43.3" fill="none" stroke="#fffdf6" stroke-width="1.4" stroke-opacity="${(.85 * b).toFixed(2)}" mask="url(#mlit)"/>` : ''}
    <g${wax ? '' : ' transform="translate(100 0) scale(-1 1)"'}><path d="${shadow}" fill="#070b16" fill-opacity=".9" filter="url(#mt)"/></g>
  </g>${ring ? '<circle cx="50" cy="50" r="44.4" fill="none" stroke="#64748b" stroke-width="1.6"/>' : ''}`;
}

async function loadAurora() {
  if (!cardOn('astro')) return;   // card hidden: no Kp request
  const el = $('aurora'), say = (t, tip) => { el.lastChild.textContent = t; el.dataset.tip = tip; };
  try {
    const j = await (await fetch(CFG.ext + '?a=kp')).json();
    let kp = NaN;   // NOAA has served this as rows ([time, Kp, ...]) and as objects ({Kp: ...}); take the newest usable value
    for (let i = j.length - 1; i >= 0 && !isFinite(kp); i--) { const r = j[i]; kp = parseFloat(Array.isArray(r) ? r[1] : (r.Kp ?? r.kp_index ?? r.kp)); }
    if (!isFinite(kp)) throw 0;
    const LV = [
      [9, 'Extreme storm', 'Very rare (for example May 2024). Red aurora can show across much of Japan. Look north from a dark site on a clear night.'],
      [8, 'Severe storm', 'Rare. Red aurora has been photographed from Hokkaido and northern Honshu in storms like this. Look north on a clear, dark night.'],
      [7, 'Strong storm', 'Intense storm. Aurora reaches mid latitudes, but from Japan it is still unlikely to be visible.'],
      [6, 'Moderate storm', 'Aurora spreads well beyond the polar regions, but is not expected to be visible from Japan.'],
      [5, 'Minor storm', 'Aurora reaches northern Europe and Canada. Not visible from Japan.'],
      [4, 'Active', 'Elevated activity. Aurora is mostly confined to polar regions.'],
      [3, 'Unsettled', 'A minor disturbance. Aurora stays near the poles.'],
      [0, 'Quiet', 'Calm geomagnetic conditions. No aurora expected.']];
    const lv = LV.find(x => kp >= x[0]);
    if (!isHome() || LOC_HOME.cc !== 'JP') {   // the fixed texts below are written for a station in Japan; anywhere else uses the latitude rule
      // Visitor place (or a station outside Japan): how far from the poles aurora reaches depends on GEOMAGNETIC latitude (dipole pole ~80.8°N 72.7°W, IGRF 2025).
      // Rough rule: the visible edge sits near 66° − 2.5 × Kp. Beyond it the glow can still show low on the horizon (mostly in photos):
      // about 4° normally, widening in extreme storms (Kp 9 ≈ 11.5°: May 2024's red aurora was photographed from Akita, ~32° magnetic).
      const r = Math.PI / 180, g = Math.abs(Math.asin(Math.sin(LOC.lat * r) * Math.sin(80.8 * r) + Math.cos(LOC.lat * r) * Math.cos(80.8 * r) * Math.cos((LOC.lon + 72.7) * r)) / r);
      const edge = 66 - 2.5 * kp, low = edge - 4 - Math.max(0, kp - 6) * 2.5, s = LOC.lat < 0, nm = LOC.name, lit = astro().pol > 0;   // lit = midnight sun: the sky never gets dark enough
      const adv = lit ? tl('The midnight sun keeps the sky too bright to see aurora at this time of year.') : tl(g >= edge ? (s ? 'Aurora may be visible from {p} on a clear, dark night. Look south.' : 'Aurora may be visible from {p} on a clear, dark night. Look north.')
        : g >= low ? (s ? 'Aurora may show low on the southern horizon from {p}, often only in photos. Find a dark site away from lights.' : 'Aurora may show low on the northern horizon from {p}, often only in photos. Find a dark site away from lights.')
        : 'Aurora is not expected to be visible from {p} at this level.', { p:nm });
      say(tl('Aurora: {l} · Kp {k}', { l:tl(lv[1]), k:+kp.toFixed(1) }) + (g >= low && !lit ? tl(s ? ' · look south' : ' · look north') : ''),
        [tl('Geomagnetic activity: {l} (Kp {k} of 9)', { l:tl(lv[1]), k:+kp.toFixed(1) }), adv, tl("Kp is NOAA's planetary index of how disturbed Earth's magnetic field is: the higher it is, the farther from the poles aurora reaches. This is a rough guide for {p}'s magnetic latitude ({n}°).", { p:nm, n:Math.round(g) }), tl('Checked every 15 min.')].join('\n'));
      return;
    }
    say(tl('Aurora: {l} · Kp {k}', { l:tl(lv[1]), k:+kp.toFixed(1) }) + (kp >= 8 ? tl(' · look north') : ''),
      [tl('Geomagnetic activity: {l} (Kp {k} of 9)', { l:tl(lv[1]), k:+kp.toFixed(1) }), tl(lv[2]), tl("Kp is NOAA's planetary index of how disturbed Earth's magnetic field is. Aurora is only seen this far south during severe storms, and low on the northern horizon."), tl('Checked every 15 min.')].join('\n'));
  } catch (e) { say(tl('Aurora: data unavailable'), tl('NOAA space-weather data could not be loaded right now. It will retry in 15 minutes.')); }
}

