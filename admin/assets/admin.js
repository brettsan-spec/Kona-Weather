/* admin/assets/admin.js — admin area (step 1, 2026-12-04). Loaded in <head> so the saved theme is applied before the page is drawn
   (no inline scripts: the admin pages' Content-Security-Policy forbids them). Light theme by default (owner's choice 2026-12-04);
   the choice is saved as localStorage "admintheme", separate from the public site's "theme". Also: "Copy" buttons (data-copy="id"),
   buttons that ask first (data-confirm="question"), and the Layout page (step 2): moving cards with ↑/↓ or by dragging the handle,
   and a live preview of the grid on wide screens / tablets, placed like the real page (CSS grid "dense": a small card later in the
   list fills a gap), with any remaining gap drawn dashed and explained. Languages page (step 3): boxes changed since the page loaded are
   marked, "Use the original" puts the built-in wording back in its box, and leaving with unsaved changes asks first. Look page (step 4):
   picking your own accent colour shows at once how it will look and whether it passes the contrast checks (the server works out
   the shades: ?p=look&derive=, the same maths as saving). */
(() => {
  const root = document.documentElement, get = () => { try { return localStorage.getItem('admintheme') === 'dark' ? 'dark' : 'light'; } catch (e) { return 'light'; } };
  const apply = t => { root.classList.toggle('dark', t === 'dark'); root.classList.toggle('light', t !== 'dark'); const b = document.getElementById('themebtn'); if (b) { b.textContent = t === 'dark' ? 'Light theme' : 'Dark theme'; b.setAttribute('aria-pressed', String(t === 'dark')); } };
  apply(get());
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
    layout(); langs(); look();
  });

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
