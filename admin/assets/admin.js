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
   Visitors page (2026-12-05): country codes in the lists (data-cc) get their English names; weeks / months in the numbers table open to their days.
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
      const txt = el.textContent.replace(/\s+/g, '');
      try { await navigator.clipboard.writeText(txt); btn.textContent = 'Copied'; } catch (e) { const r = document.createRange(); r.selectNodeContents(el); const s = getSelection(); s.removeAllRanges(); s.addRange(r); btn.textContent = 'Selected: press Ctrl+C'; }
      setTimeout(() => { btn.textContent = 'Copy'; }, 2500);
    }));
    document.querySelectorAll('[data-confirm]').forEach(b => b.addEventListener('click', e => { if (!confirm(b.dataset.confirm)) e.preventDefault(); }));
    layout(); langs(); look(); conChip(); notice(); menu();
    // Visitors page: country codes → names, when the server has no PHP intl (the browser knows every country's name)
    document.querySelectorAll('.vexp').forEach(b => b.addEventListener('click', () => {   // Visitors table: a week / month opens to its days
      const open = b.getAttribute('aria-expanded') !== 'true'; b.setAttribute('aria-expanded', String(open));
      b.getAttribute('aria-controls').split(' ').forEach(id => { const r = document.getElementById(id); if (r) r.hidden = !open; });
    }));
    document.querySelectorAll('.vscroll').forEach(el => { el.scrollLeft = el.scrollWidth; });   // phones: charts open on the newest days
    try { const dn = new Intl.DisplayNames(['en'], { type:'region' }); document.querySelectorAll('[data-cc]').forEach(td => { const n = dn.of(td.dataset.cc); if (n && n !== td.dataset.cc) td.textContent = n; }); } catch (e) {}
  });

  // ---------------- Status page: console chip (a <details>; works without script). Adds: opens while the mouse is over it,
  // a click pins it open, Esc or a click elsewhere closes it (focus back on the chip) ----------------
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

  // ---------------- Sidebar on phones / tablets: "Menu" opens the grouped page list under it; Esc or a click outside closes it ----------------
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
      if (where.length) gapEl.textContent = 'This leaves an empty space on ' + where.join(' and ') + ' (dashed in the preview). Showing, hiding or moving one of the small cards (Wind, Barometer, Rain & sunshine, UV & solar) fills it.';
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
