/* admin/assets/admin.js — admin area (step 1, 2026-12-04). Loaded in <head> so the saved theme is applied before the page is drawn
   (no inline scripts: the admin pages' Content-Security-Policy forbids them). Light theme by default (owner's choice 2026-12-04);
   the choice is saved as localStorage "admintheme", separate from the public site's "theme". Also: "Copy" buttons (data-copy="id"),
   buttons that ask first (data-confirm="question"), and the Layout page (step 2): moving cards with ↑/↓ or by dragging the handle,
   and a live preview of the grid on wide screens / tablets, placed like the real page (CSS grid "dense": a small card later in the
   list fills a gap), with any remaining gap drawn dashed and explained. Languages page (step 3): boxes changed since the page loaded are
   marked, "Use the original" puts the built-in wording back in its box, and leaving with unsaved changes asks first. Look page (step 4):
   picking your own accent colour shows at once how it will look and whether it passes the contrast checks (the server works out
   the shades: ?p=look&derive=, the same maths as saving). Status page (2026-12-05): the console chip's details open on hover too.
   Notice page (2026-12-05): B / I / U buttons wrap the selected words in **, * or __ and the preview shows the result.
   Visitors page (2026-12-05): country codes in the lists (data-cc) get their English names; weeks / months in the numbers table open to their days;
   lists longer than 10 open in their card (vlists, 2027-01-01), with a Find box above 25 rows.
   Station page (2026-12-16): place search, "Use my location", and suggestions for the airport and (Japan) JMA stations.
   Setup guide (2026-12-16): its waiting lines (data-wait) ask the server again every 5 s, and a hidden warning (data-probe) shows when a
   file that .htaccess must block can be opened.
   Sidebar (2026-12-14): under 1024 px the page list folds behind the "Menu" button (html.js: without script the list just shows). */
(() => {
  const root = document.documentElement, get = () => { try { return localStorage.getItem('admintheme') === 'dark' ? 'dark' : 'light'; } catch (e) { return 'light'; } };
  const apply = t => { root.classList.toggle('dark', t === 'dark'); root.classList.toggle('light', t !== 'dark'); const b = document.getElementById('themebtn'); if (b) { b.textContent = t === 'dark' ? 'Light theme' : 'Dark theme'; b.setAttribute('aria-pressed', String(t === 'dark')); } };
  apply(get()); root.classList.add('js');
  document.addEventListener('DOMContentLoaded', () => {
    apply(get());
    const b = document.getElementById('themebtn');
    if (b) b.addEventListener('click', () => { const t = get() === 'dark' ? 'light' : 'dark'; try { localStorage.setItem('admintheme', t); } catch (e) {} apply(t); });
    document.querySelectorAll('[data-copy]').forEach(btn => btn.addEventListener('click', async () => {
      const el = document.getElementById(btn.dataset.copy); if (!el) return;
      const txt = el.classList.contains('akey') ? el.textContent.replace(/\s+/g, '') : el.textContent.trim();   // only the authenticator key is shown in groups; a command or a folder needs its spaces (2026-12-17: the copied cron command had lost them)
      try { await navigator.clipboard.writeText(txt); btn.textContent = 'Copied'; } catch (e) { const r = document.createRange(); r.selectNodeContents(el); const s = getSelection(); s.removeAllRanges(); s.addRange(r); btn.textContent = 'Selected: press Ctrl+C'; }
      setTimeout(() => { btn.textContent = 'Copy'; }, 2500);
    }));
    otp();
    document.querySelectorAll('[data-confirm]').forEach(b => b.addEventListener('click', e => { if (!confirm(b.dataset.confirm)) e.preventDefault(); }));
    layout(); langs(); look(); conChip(); notice(); station(); setup(); menu(); move(); vlists();
    // Discord page: the Custom boxes show only while Custom is chosen (without script they are always shown, and only used with Custom)
    document.querySelectorAll('.dcform').forEach(f => { const c = f.querySelector('.dccustom'); if (!c) return;
      const up = () => { c.hidden = !f.querySelector('[name=preset][value=custom]').checked; };
      f.querySelectorAll('[name=preset]').forEach(r => r.addEventListener('change', up)); up(); });
    // Visitors page: country codes → names, when the server has no PHP intl (the browser knows every country's name)
    document.querySelectorAll('.vexp').forEach(b => b.addEventListener('click', () => {   // Visitors table: a week / month opens to its days
      const open = b.getAttribute('aria-expanded') !== 'true'; b.setAttribute('aria-expanded', String(open));
      b.getAttribute('aria-controls').split(' ').forEach(id => { const r = document.getElementById(id); if (r) r.hidden = !open; });
    }));
    document.querySelectorAll('.vscroll').forEach(el => { el.scrollLeft = el.scrollWidth; });   // phones: charts open on the newest days
    try { const dn = new Intl.DisplayNames(['en'], { type:'region' }); document.querySelectorAll('[data-cc]').forEach(td => { const n = dn.of(td.dataset.cc); if (n && n !== td.dataset.cc) td.textContent = n; }); } catch (e) {}
  });

  // ---------------- Visitors page: "Show all" under a list opens the rows after the 10th; Find narrows them (accents don't matter, so
  // "sao" finds São Paulo). Closing empties the box and goes back to the top 10. ----------------
  function vlists() {
    const plain = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    document.querySelectorAll('.vall').forEach(b => {
      const card = b.closest('.vlist'), box = card.querySelector('.vbox'), q = card.querySelector('.vfind input'), say = card.querySelector('.vfind [role=status]');
      const find = () => {
        const w = plain(q.value); let n = 0;
        box.querySelectorAll('tr').forEach(r => { const hit = !w || plain(r.cells[0].textContent).includes(w); r.classList.toggle('vno', !hit); if (hit) n++; });
        say.textContent = !w ? '' : n ? n + ' of ' + b.dataset.n : 'Nothing found'; box.scrollTop = 0;
      };
      if (q) { q.addEventListener('input', find); q.addEventListener('keydown', e => { if (e.key === 'Escape' && q.value) { e.preventDefault(); q.value = ''; find(); } }); }
      b.addEventListener('click', () => {
        const open = card.classList.toggle('vopen'); b.setAttribute('aria-expanded', String(open));
        b.firstElementChild.textContent = open ? 'Show top 10 only' : 'Show all ' + b.dataset.n;
        if (!open) { if (q) { q.value = ''; find(); } box.scrollTop = 0; b.scrollIntoView({ block:'nearest' }); }
        if (open && box.scrollHeight > box.clientHeight + 1) box.tabIndex = 0; else box.removeAttribute('tabindex');   // a scrolling list can be reached with Tab and moved with the arrow keys
      });
    });
  }

  // ---------------- Status page: console chip (a <details>; works without script). Adds: opens while the mouse is over it,
  // a click pins it open, Esc or a click elsewhere closes it (focus back on the chip) ----------------
  // A refused authenticator code (2026-12-24, owner's report: on a long page the message at the top went unseen). Every form with a code box
  // notes, when sent, which form it was and what was typed in it (never passwords, secrets or the code). When the server answers
  // html[data-otpbad] (admin.php otp_bad), the message moves from the top to just above that form's code box, closed <details> around it
  // open, the other entries are put back, and the code box gets focus and a red edge. Secret boxes stay empty: the message says so.
  function otp() {
    const K = 'otpform', boxes = () => [...document.querySelectorAll('input[name=otp]')];
    const sig = f => (f.getAttribute('action') || '') + '|' + [...f.querySelectorAll('input[type=hidden]')].filter(i => i.name !== 'csrf').map(i => i.name + '=' + i.value).join('&');
    const fields = f => [...f.elements].filter(el => el.name && el.name !== 'otp' && !['hidden', 'password', 'submit', 'button', 'file', 'reset'].includes(el.type));
    document.addEventListener('submit', e => {
      const f = e.target; if (!(f instanceof HTMLFormElement) || !f.querySelector('input[name=otp]')) return;
      const v = fields(f).map(el => el.type === 'checkbox' || el.type === 'radio' ? el.checked : el.value);
      const pw = [...f.querySelectorAll('input[type=password]')].some(i => i.value !== '');
      try { sessionStorage.setItem(K, JSON.stringify({ s: sig(f), v, pw })); } catch (x) {}
    }, true);
    let st = null; try { st = JSON.parse(sessionStorage.getItem(K) || 'null'); sessionStorage.removeItem(K); } catch (x) {}
    const msg = root.dataset.otpbad; if (!msg) return;
    const forms = boxes().map(b => b.form).filter(Boolean); if (!forms.length) return;
    let f = st && forms.find(x => sig(x) === st.s);
    if (!f) { const h = location.hash.length > 1 && document.getElementById(decodeURIComponent(location.hash.slice(1))); f = (h && forms.find(x => h.contains(x))) || (forms.length === 1 ? forms[0] : null); }
    if (!f) return;                                                    // can't tell which form: the message stays at the top
    if (st && sig(f) === st.s) { const fl = fields(f); if (fl.length === st.v.length) fl.forEach((el, i) => { if (el.type === 'checkbox' || el.type === 'radio') el.checked = !!st.v[i]; else el.value = st.v[i]; el.dispatchEvent(new Event('change', { bubbles: true })); }); }
    document.querySelectorAll('.amsg').forEach(m => { if (m.textContent.trim() === msg) m.remove(); });
    const box = f.querySelector('input[name=otp]'), lab = box.closest('label') || box, at = lab.closest('.akfoot') || lab;
    const d = document.createElement('div'); d.className = 'aotperr'; d.id = 'otperr'; d.setAttribute('role', 'alert');
    const i = msg.indexOf('. '), b = document.createElement('b'); b.textContent = i > 0 ? msg.slice(0, i + 1) : msg; d.append(b, i > 0 ? ' ' + msg.slice(i + 2) : '');
    if (st && st.pw) d.append(' For safety, the boxes for keys, links and passwords were emptied: type them again too.');
    at.parentNode.insertBefore(d, at);
    for (let p = f.parentElement; p; p = p.parentElement) if (p.tagName === 'DETAILS') p.open = true;
    box.setAttribute('aria-invalid', 'true'); box.setAttribute('aria-describedby', 'otperr'); box.value = '';
    box.addEventListener('input', () => { if (/^\d{6}$/.test(box.value.replace(/\s/g, ''))) box.removeAttribute('aria-invalid'); });
    requestAnimationFrame(() => { d.scrollIntoView({ block: 'center' }); box.focus({ preventScroll: true }); });
  }
  function conChip() {
    const d = document.getElementById('acon'); if (!d) return; const s = d.querySelector('summary'); let hov = false;
    const fine = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (fine) {
      d.addEventListener('mouseenter', () => { if (!d.open) { hov = true; d.open = true; } });
      d.addEventListener('mouseleave', () => { if (hov) { hov = false; d.open = false; } });
      s.addEventListener('click', e => { if (hov) { e.preventDefault(); hov = false; } });   // already open from hovering: keep it open
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && d.open) { d.open = false; hov = false; s.focus(); } });
    document.addEventListener('click', e => { if (d.open && !d.contains(e.target)) { d.open = false; hov = false; } });
  }

  // ---------------- Setup guide: waiting lines and the .htaccess check ----------------
  function setup() {
    document.querySelectorAll('[data-probe]').forEach(el => fetch(el.dataset.probe, { method:'HEAD', cache:'no-store', credentials:'omit' }).then(r => { if (r.ok) el.hidden = false; }).catch(() => {}));
    document.querySelectorAll('[data-wait]').forEach(el => {
      const t = el.querySelector('[role=status]');
      const ask = async () => {
        if (!document.hidden) try { const j = await (await fetch('./?p=setup&wait=' + el.dataset.wait, { credentials:'same-origin' })).json();
          const was = el.dataset.state; el.dataset.state = j.state;
          if (j.state !== was || j.state !== 'ok') { if (t.textContent !== j.text) t.textContent = j.text; } } catch (e) {}   // once it works the line stays put (no announcement every 5 s)
        setTimeout(ask, 5000);
      };
      setTimeout(ask, 5000);
    });
  }

  // ---------------- Station page (2026-12-16): find a place (town, coordinates, map link or the browser's own position), then fill the form's boxes.
  // Names and time zones come from the site's place.php; airports and JMA stations from ?p=station&at=. Nothing is saved until "Save station". ----------------
  function station() {
    const F = document.getElementById('stform'); if (!F || !document.getElementById('stq')) return;   // (the guide's Weather step has the form without the place)
    const $ = id => document.getElementById(id), v = k => $('st-' + k), q = $('stq'), list = $('stres'), msg = $('stmsg'); let run = 0;
    const say = (t, bad) => { msg.textContent = t; msg.classList.toggle('stbad', !!bad); };
    const json = u => fetch(u, { credentials:'same-origin' }).then(r => r.json());
    const r2 = n => Math.round(n * 100) / 100, okPt = (a, b) => isFinite(a) && isFinite(b) && Math.abs(a) <= 90 && Math.abs(b) <= 180;
    // "40.71, -74.01", or the position inside a Google Maps / OpenStreetMap / Apple Maps link
    const point = s => {
      let d = s; try { d = decodeURIComponent(s); } catch (e) {}
      const N = '(-?\\d{1,3}(?:\\.\\d+)?)', at = re => d.match(new RegExp(re));
      const m = at('^\\s*' + N + '\\s*[,; ]\\s*' + N + '\\s*$') || (/^https?:/i.test(d) && (at('!3d' + N + '!4d' + N) || at('mlat=' + N + '&mlon=' + N)
        || at('[?&](?:q|ll|query|center)=(?:loc:)?' + N + ',\\s*' + N) || at('@' + N + ',' + N) || at('#map=[\\d.]+/' + N + '/' + N)));
      return m && okPt(+m[1], +m[2]) ? [+m[1], +m[2]] : null;
    };
    const sum = () => {
      $('stsum').hidden = !v('name').value.trim() && !v('lat').value.trim();
      $('stfull').textContent = [v('name'), v('region'), v('country')].map(e => e.value.trim()).filter(Boolean).join(', ') || 'No name yet';
      const a = parseFloat(v('lat').value), b = parseFloat(v('lon').value), ok = okPt(a, b);
      $('stpos').textContent = ok ? a.toFixed(2) + ', ' + b.toFixed(2) : 'not set'; $('stmap').hidden = !ok;
      if (ok) $('stmap').href = `https://www.openstreetmap.org/?mlat=${a}&mlon=${b}#map=12/${a}/${b}`;
      $('sttz').textContent = v('tz').value;
      try { $('stnow').textContent = new Intl.DateTimeFormat('en-GB', { timeZone:v('tz').value, hour:'2-digit', minute:'2-digit' }).format(new Date()); } catch (e) { $('stnow').textContent = ''; }
      const c = v('airport').value.toUpperCase(), s = [...document.querySelectorAll('[data-for="st-airport"] button')].find(x => x.dataset.v === c);
      $('stap').textContent = s ? s.textContent : c || 'not set';
      $('stjma').hidden = v('cc').value.toUpperCase() !== 'JP';
      document.querySelectorAll('.stsug').forEach(g => { const t = $(g.dataset.for).value.toUpperCase(); g.querySelectorAll('button').forEach(x => x.setAttribute('aria-pressed', String(x.dataset.v.toUpperCase() === t))); });
    };
    // Suggestion buttons under a box; pick = also put the nearest one in the box (a new place was chosen)
    const offer = (k, items, pick) => {
      const g = document.querySelector(`[data-for="st-${k}"]`); g.textContent = '';
      items.forEach(([val, txt, feed]) => { const b = document.createElement('button'); b.type = 'button'; b.className = 'abtn'; b.dataset.v = val; if (feed) b.dataset.feed = feed; b.textContent = txt; g.append(b); });
      if (pick) { v(k).value = items.length ? items[0][0] : ''; if (k === 'jma_area') v('jma_feed').value = items.length ? items[0][2] : ''; }
    };
    document.querySelectorAll('.stsug').forEach(g => g.addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; $(g.dataset.for).value = b.dataset.v; if (b.dataset.feed) v('jma_feed').value = b.dataset.feed; sum(); }));
    const km = n => Math.round(n) + ' km';
    // What belongs to the position: airports, and in Japan JMA's town and stations
    const around = async (pick, my) => {
      const a = parseFloat(v('lat').value), b = parseFloat(v('lon').value); if (!okPt(a, b)) return true;
      const j = await json(`./?p=station&at=${a},${b}&cc=${encodeURIComponent(v('cc').value.toUpperCase())}`); if (my !== run) return false;
      if (!j.ok) throw 0;
      $('stapno').hidden = j.airports !== null;
      offer('airport', (j.airports || []).map(x => [x.icao, `${x.icao} · ${x.name} · ${km(x.km)}`]), pick);
      const J = j.jma || { area:[], snow:[], precip:[] };
      offer('jma_area', J.area.map(x => [x.code, x.name, x.feed]), pick);
      ['snow', 'precip'].forEach(k => offer('jma_' + k, J[k].map(x => [x.code, `${x.name} · ${km(x.km)}`]), pick));
      sum(); return true;
    };
    const choose = async (p, exact) => {
      const my = ++run; list.hidden = true; say('Looking up the details…'); F.setAttribute('aria-busy', 'true');
      try {
        if (!p.tz || !p.name) {                                      // a bare point, or an OpenStreetMap result without a time zone
          const j = await json(`../place.php?lat=${p.lat}&lon=${p.lon}&lang=en`); if (my !== run) return; if (!j.ok) throw 0;
          p = p.name ? Object.assign({}, p, { tz:j.r[0].tz, cc:p.cc || j.r[0].cc }) : Object.assign({}, j.r[0]);
        }
        const at = exact || [p.lat, p.lon];
        v('lat').value = r2(at[0]).toFixed(2); v('lon').value = r2(at[1]).toFixed(2); v('tz').value = p.tz || ''; v('cc').value = p.cc || '';
        v('name').value = p.name || ''; v('region').value = p.region || ''; v('country').value = p.country || ''; v('horizon').value = '';   // the skyline text belonged to the old place
        F.querySelectorAll('[aria-invalid]').forEach(e => e.removeAttribute('aria-invalid'));
        sum(); if (!await around(true, my)) return;
        say(`${$('stfull').textContent} is filled in below. Check it, then press ${F.dataset.next || 'Save station'}.`);
      } catch (e) { if (my === run) say('The place lookup is not answering right now. Try again in a minute, or set the position by hand.', true); }
      finally { if (my === run) F.removeAttribute('aria-busy'); }
    };
    const search = async () => {
      const s = q.value.trim(); if (!s) { q.focus(); return; }
      const pt = point(s); if (pt) { choose({ lat:pt[0], lon:pt[1] }, pt); return; }
      if (/^https?:/i.test(s)) { say('No position found in that link. Short share links hide it: open the link, then copy the long address from the browser, or type the coordinates.', true); return; }
      const my = ++run; list.hidden = true; say('Searching…');
      try {
        const j = await json('../place.php?lang=en&q=' + encodeURIComponent(s)); if (my !== run) return;
        if (!j.ok && j.reason === 'bad request') { say('Please type a place name of at least two letters.', true); return; }
        if (!j.ok) throw 0;
        if (!j.r.length) { say('No place found. Check the spelling, try a bigger town nearby, or type coordinates.', true); return; }
        list.textContent = '';
        j.r.forEach(p => {
          const li = document.createElement('li'), b = document.createElement('button'), t = document.createElement('b'), w = document.createElement('span');
          b.type = 'button'; t.textContent = p.name; w.textContent = [p.region, p.country].filter(Boolean).join(', ') + ` · ${p.lat.toFixed(2)}, ${p.lon.toFixed(2)}`;
          b.append(t, w); b.addEventListener('click', () => { choose(p); q.focus(); }); li.append(b); list.append(li);
        });
        list.hidden = false; list.scrollTop = 0; say(j.r.length === 1 ? '1 place found. Pick it if it is right.' : `${j.r.length} places found. Pick yours.`);
      } catch (e) { if (my === run) say('The place search is not answering right now. Try again in a minute, or type coordinates.', true); }
    };
    $('stgo').addEventListener('click', search);
    q.addEventListener('keydown', e => {
      if (e.key === 'Enter') { e.preventDefault(); search(); }       // not the form's Save
      else if (e.key === 'ArrowDown' && !list.hidden) { e.preventDefault(); list.querySelector('button').focus(); }
      else if (e.key === 'Escape' && !list.hidden) { e.preventDefault(); list.hidden = true; say(''); }
    });
    list.addEventListener('keydown', e => {
      const b = [...list.querySelectorAll('button')], i = b.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); b[Math.min(i + 1, b.length - 1)].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); (i > 0 ? b[i - 1] : q).focus(); }
      else if (e.key === 'Escape') { list.hidden = true; say(''); q.focus(); }
    });
    if (!window.isSecureContext || !navigator.geolocation) { $('stgeo').hidden = true; $('stgeoh').hidden = false; }
    $('stgeo').addEventListener('click', () => {
      say('Asking your browser for your position…');
      navigator.geolocation.getCurrentPosition(g => choose({ lat:r2(g.coords.latitude), lon:r2(g.coords.longitude) }, [g.coords.latitude, g.coords.longitude]),
        e => say(e.code === 1 ? 'Your browser did not allow it. Search for your town instead.' : 'Your position could not be found. Search for your town instead.', true), { timeout:10000, maximumAge:600000 });
    });
    F.addEventListener('input', e => { if (e.target.name) sum(); if (e.target.name === 'jma_area') v('jma_feed').value = ([...document.querySelectorAll('[data-for="st-jma_area"] button')].find(b => b.dataset.v === e.target.value) || { dataset:{} }).dataset.feed || ''; });
    // a closed "by hand" section would hide the browser's "fill in this field" message
    F.addEventListener('invalid', e => { if ($('stfine').contains(e.target)) $('stfine').open = true; }, true);
    ['lat', 'lon', 'cc'].forEach(k => v(k).addEventListener('change', () => around(false, ++run).catch(() => {})));   // typed by hand: new suggestions, the boxes stay
    sum(); if (v('cc').value.toUpperCase() === 'JP') around(false, ++run).catch(() => {});
  }

  // ---------------- Sidebar on phones / tablets: "Menu" opens the grouped page list under it; Esc or a click outside closes it ----------------
  // Move from CumulusMX (2026-12-27): while the history copy runs, the open page copies too (a part every call, ~4 s) and fills the
  // two progress bars; the every-minute task carries on when the page is closed (a lock keeps them apart). Finished or failed → the page
  // is loaded again, so the step shows its result card. A failed call (expired form, server busy) waits 20 s and tries again.
  function move() {
    // a button pressed once is greyed out (after the form has taken its name/value: disabling first would drop it), so a double press sends one form
    document.querySelectorAll('.mvacts').forEach(f => f.addEventListener('submit', () => setTimeout(() => f.querySelectorAll('button').forEach(b => { b.disabled = true; }), 0)));
    const box = document.querySelector('[data-mvcopy]'); if (!box) return;
    const nf = new Intl.NumberFormat('en-GB'), $ = id => document.getElementById(id), t0 = Date.now(); let n0 = null;
    const show = (bar, txt, n, t) => { if (t) $(bar).max = t; $(bar).value = Math.min(n, t || n); $(txt).textContent = nf.format(n) + ' of ' + (t ? nf.format(t) : '?'); };
    const step = async () => {
      let j = null;
      try { const f = new FormData(); f.append('csrf', box.dataset.csrf); f.append('do', 'step');
        const r = await fetch('./?p=move', { method: 'POST', body: f, credentials: 'same-origin', headers: { Accept: 'application/json' } }); j = r.ok ? await r.json() : null; } catch (e) { j = null; }
      if (!j) { $('mveta').textContent = 'The server didn\'t answer just now. Trying again in 20 seconds (the every-minute task keeps copying meanwhile).'; return setTimeout(step, 20000); }
      show('mvpm', 'mvpmt', j.nm, j.tm); show('mvpd', 'mvpdt', j.nd, j.td);
      if ($('mvs3')) $('mvs3').textContent = 'Copying now: ' + nf.format(j.nm) + ' of ' + (j.tm ? nf.format(j.tm) : '?') + ' readings so far.';
      if (j.done || !j.on) {                                             // finished (or stopped elsewhere): no "Stop copying" any more, say so, then show the result card
        const msg = j.done ? 'Finished. Showing the result…' : 'The copy has stopped.'; $('mvstop')?.remove(); $('mveta').textContent = msg; $('mvsay').textContent = msg;
        if ($('mvs3')) $('mvs3').textContent = msg;
        // a real reload: location.replace() to the same address with only a different #part (the Copy button already lands on #mv3) just jumps, it doesn't load (owner's report 2026-12-27)
        return setTimeout(() => { history.replaceState(null, '', './?p=move#mv3'); location.reload(); }, 1200);
      }
      if (j.err) { $('mveta').textContent = j.err + ' Trying again in 20 seconds.'; return setTimeout(step, 20000); }
      if (n0 === null) n0 = j.nm;
      const rate = (j.nm - n0) / ((Date.now() - t0) / 1000), left = j.tm - j.nm;
      $('mveta').textContent = rate > 0 && left > 0 ? 'About ' + (left / rate < 90 ? Math.max(5, Math.round(left / rate / 5) * 5) + ' seconds' : Math.round(left / rate / 60) + ' minutes') + ' left.' : 'Working out how long it will take…';
      setTimeout(step, j.n ? 300 : 3000);   // nothing copied = the every-minute task holds the lock just now: ask less often
    };
    step();
  }
  function menu() {
    const nav = document.getElementById('aside'), b = document.getElementById('amtog'); if (!nav || !b) return;
    const set = o => { nav.classList.toggle('open', o); b.setAttribute('aria-expanded', String(o)); };
    b.addEventListener('click', () => set(!nav.classList.contains('open')));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && nav.classList.contains('open')) { set(false); b.focus(); } });
    document.addEventListener('click', e => { if (nav.classList.contains('open') && !nav.contains(e.target)) set(false); });
  }

  // ---------------- Notice page: B / I / U wrap the selection in marks; live preview with the same rules as the server
  // (site.php notice_html: escape first, then **b**, __u__, *i*), built from text nodes, never from typed HTML ----------------
  function notice() {
    const ta = document.getElementById('nttext'), pv = document.getElementById('ntprevtxt'), box = document.getElementById('ntprev'), cnt = document.getElementById('ntcount'), live = document.getElementById('ntlive'); if (!ta || !pv) return;
    const max = +ta.getAttribute('maxlength') || 200;
    const esc = t => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    const html = t => esc(t).replace(/\*\*(?=\S)(.+?)(?<=\S)\*\*/gs, '<b>$1</b>').replace(/__(?=\S)(.+?)(?<=\S)__/gs, '<u>$1</u>').replace(/(?<![*\w])\*(?=[^\s*])(.+?)(?<=[^\s*])\*(?![*\w])/gs, '<i>$1</i>');
    const upd = () => {
      const t = ta.value.replace(/[\r\n\t]+/g, ' ');
      if (t !== ta.value) { const p = ta.selectionStart; ta.value = t; ta.selectionStart = ta.selectionEnd = p; }   // one line: Enter / pasted line breaks become spaces
      if (t.trim()) pv.innerHTML = html(t.trim()); else { pv.textContent = ''; const s = document.createElement('span'); s.className = 'amuted'; s.textContent = 'Your notice appears here.'; pv.appendChild(s); }
      // Characters left, top right of the box (owner's request 2026-12-05): normal colour, amber from 20 % left, red from 10 left;
      // screen readers hear it only when it changes band (every keystroke would be noisy), and the box describes the number
      const left = Math.max(0, max - [...t].length), lv = left <= 10 ? 2 : left <= max * .2 ? 1 : 0;
      cnt.textContent = left === 0 ? 'No characters left' : left + (left === 1 ? ' character left' : ' characters left');
      cnt.className = 'ntcount' + (lv ? ' ntc' + lv : '');
      if (lv !== band) { if (band !== null) live.textContent = cnt.textContent; band = lv; }
    };
    let band = null;
    ta.addEventListener('input', upd); ta.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
    document.querySelectorAll('[data-mark]').forEach(b => b.addEventListener('click', () => {
      const m = b.dataset.mark, a = ta.selectionStart, z = ta.selectionEnd, v = ta.value;
      let s = v.slice(a, z); const lead = s.match(/^\s*/)[0], trail = s.match(/\s*$/)[0]; s = s.trim();   // marks hug the words, not the spaces around them
      if (!s) { ta.setRangeText(m + m, a, z, 'end'); ta.selectionStart = ta.selectionEnd = a + m.length; }
      else { ta.setRangeText(lead + m + s + m + trail, a, z, 'select'); ta.selectionStart = a + lead.length + m.length; ta.selectionEnd = ta.selectionStart + s.length; }
      ta.focus(); upd();
    }));
    document.querySelectorAll('input[name=kind]').forEach(r => r.addEventListener('change', () => {
      box.className = 'ntprev ntprev-' + r.value; box.querySelector('.ntic').textContent = r.value === 'warn' ? '!' : 'i';
    }));
    upd();
  }

  // ---------------- Look page: your own accent colour ----------------
  function look() {
    const inp = document.getElementById('acccolor'), pv = document.getElementById('accpv'); if (!inp || !pv) return;
    const radio = document.getElementById('acccustom'), hex = document.getElementById('acchex'), list = document.getElementById('accchk'); let tm = 0, n = 0;
    const fill = (sel, attr, v) => pv.querySelectorAll(sel).forEach(e => e.setAttribute(attr, v));   // attributes, not styles: allowed by the page's security policy
    const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;' }[c]));
    const upd = () => { const my = ++n; fetch('./?p=look&derive=' + encodeURIComponent(inp.value), { credentials:'same-origin' }).then(r => r.json()).then(j => {
      if (my !== n || !j.ok) return; const a = j.shades;
      fill('.pv-t', 'fill', a.t); fill('.pv-d', 'fill', a.d); fill('.pv-l', 'fill', a.l); fill('.pv-b', 'fill', a.l); fill('.pv-ds', 'stroke', a.d); fill('.pv-ls', 'stroke', a.l);
      list.innerHTML = j.checks.map(c => `<li class="${c.ok ? 'aok' : 'abad'}"><b>${c.ok ? '✓' : '✗'}</b> ${esc(c.what)}: ${c.ratio.toFixed(1)}:1 <span class="amuted">(needs ${c.need}:1)</span></li>`).join('');
    }).catch(() => {}); };
    inp.addEventListener('input', () => { radio.checked = true; hex.textContent = inp.value; clearTimeout(tm); tm = setTimeout(upd, 120); });
  }

  // ---------------- Languages page: the translation boxes ----------------
  function langs() {
    const form = document.getElementById('trform'); if (!form) return;
    let saving = false;
    const mark = ta => ta.closest('.atrow').classList.toggle('achg', ta.value !== ta.defaultValue);
    form.addEventListener('input', e => { if (e.target.tagName === 'TEXTAREA') mark(e.target); });
    form.addEventListener('click', e => {
      const b = e.target.closest('[data-useorig]'); if (!b) return;
      const ta = document.getElementById(b.dataset.useorig); ta.value = ta.dataset.orig; mark(ta); ta.focus();
    });
    form.addEventListener('submit', () => { saving = true; });
    // leaving the page (another page of the list, a search, another language) with unsaved boxes: the browser asks first
    addEventListener('beforeunload', e => { if (!saving && form.querySelector('.achg')) { e.preventDefault(); e.returnValue = ''; } });
  }

  // ---------------- Layout page ----------------
  function layout() {
    const list = document.getElementById('cardlist'), prev = document.getElementById('aprev'); if (!list || !prev) return;
    const gapEl = document.getElementById('agap'), live = document.getElementById('alive');
    const rows = () => [...list.querySelectorAll('li.acrow')], nameOf = li => li.querySelector('.acname').textContent;
    const say = t => { live.textContent = ''; setTimeout(() => { live.textContent = t; }, 30); };
    // where each shown card lands: same rules as the browser's grid (row by row, each card in the first free place that fits)
    const place = cols => {
      const grid = [], out = [], free = (r, c, w) => { for (let i = 0; i < w; i++) if ((grid[r] || [])[c + i]) return false; return true; };
      rows().filter(li => li.querySelector('input[type=checkbox]').checked).forEach(li => {
        const w = Math.min(+li.dataset.wide, cols);
        for (let r = 0; ; r++) { let done = false;
          for (let c = 0; c + w <= cols; c++) if (free(r, c, w)) { grid[r] = grid[r] || []; for (let i = 0; i < w; i++) grid[r][c + i] = 1; out.push({ li, r, c, w }); done = true; break; }
          if (done) break; }
      });
      const gaps = []; grid.forEach((row, r) => { for (let c = 0; c < cols; c++) if (!row[c]) gaps.push({ r, c }); });
      return { out, gaps };
    };
    const draw = () => {
      const cols = +prev.dataset.cols, { out, gaps } = place(cols); prev.textContent = '';
      out.forEach(({ li, r, c, w }) => { const d = document.createElement('div'); d.className = 'apbox' + (li.dataset.id === 'now' ? ' apnow' : ''); d.textContent = nameOf(li);
        d.style.gridRow = String(r + 1); d.style.gridColumn = (c + 1) + ' / span ' + w; prev.appendChild(d); });
      gaps.forEach(({ r, c }) => { const d = document.createElement('div'); d.className = 'apgap'; d.style.gridRow = String(r + 1); d.style.gridColumn = String(c + 1); prev.appendChild(d); });
      const where = [4, 2].filter(n => place(n).gaps.length).map(n => n === 4 ? 'wide screens' : 'tablets');
      gapEl.hidden = !where.length;
      if (where.length) gapEl.textContent = 'This leaves an empty space on ' + where.join(' and ') + ' (dashed in the preview). Showing, hiding or moving one of the small cards (Wind, Barometer, Rain & snow, Sun & UV) fills it.';
    };
    const refresh = () => { const r = rows(); r.forEach((li, i) => { const [up, dn] = li.querySelectorAll('[data-mv]'); up.disabled = i === 0; dn.disabled = i === r.length - 1; }); draw(); };
    const moved = li => { const r = rows(); say(nameOf(li) + ' moved to place ' + (r.indexOf(li) + 1) + ' of ' + r.length + '.'); refresh(); };
    list.addEventListener('click', e => {
      const b = e.target.closest('[data-mv]'); if (!b) return; const li = b.closest('li'), up = b.dataset.mv === '-1';
      const sib = up ? li.previousElementSibling : li.nextElementSibling; if (!sib) return;
      list.insertBefore(li, up ? sib : sib.nextElementSibling); moved(li);
      (b.disabled ? li.querySelector('[data-mv="' + (up ? 1 : -1) + '"]') : b).focus();   // keep the keyboard where it was
    });
    list.addEventListener('change', draw);
    // drag by the handle (mouse, pen or finger)
    list.addEventListener('pointerdown', e => {
      const g = e.target.closest('.agrip'); if (!g) return; e.preventDefault();
      // listen on the whole page, not with pointer capture: moving the row in the page drops a capture, and the drag would stop
      const li = g.closest('li'), pid = e.pointerId, from = rows().indexOf(li); li.classList.add('adrag');
      const move = ev => { if (ev.pointerId !== pid) return; ev.preventDefault();
        const after = rows().filter(x => x !== li).find(x => { const b = x.getBoundingClientRect(); return ev.clientY < b.top + b.height / 2; });
        if (after !== li.nextElementSibling) { list.insertBefore(li, after || null); refresh(); } };
      const end = ev => { if (ev.pointerId !== pid) return; li.classList.remove('adrag');
        document.removeEventListener('pointermove', move); document.removeEventListener('pointerup', end); document.removeEventListener('pointercancel', end);
        if (rows().indexOf(li) !== from) moved(li); };
      document.addEventListener('pointermove', move, { passive: false }); document.addEventListener('pointerup', end); document.addEventListener('pointercancel', end);
    });
    document.querySelectorAll('.aseg [data-cols]').forEach(b => b.addEventListener('click', () => {
      prev.dataset.cols = b.dataset.cols; document.querySelectorAll('.aseg [data-cols]').forEach(x => x.setAttribute('aria-pressed', String(x === b))); draw(); }));
    refresh();
  }
})();
