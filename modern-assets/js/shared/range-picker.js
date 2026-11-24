/* =============================================================================
   modern-assets/js/shared/range-picker.js
   LOAD ORDER: 3 of 21   (after core.js)
   PURPOSE: Airline-style date range picker component, used by the wind rose ("Selected period") and the History "Custom range".
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (3): p2, fmtD, rangePicker
   NEEDS AT LOAD TIME (must already be loaded): none
   USES AT RUN TIME (from other files):
      core.js: $, UTCd, addD, monthsBack, span, locToday, tl, lc
   ============================================================================= */
/* ---- Airline-style date range picker (shared by the wind rose and History "Custom range") ----
   Click a start date, then an end date; hovering previews the range. rangePicker(hostId, { get, apply, keep }):
   get() returns [from, to]; apply(from, to) is called on Apply; keep = ids whose clicks must not close the calendar. */
const p2 = n => String(n).padStart(2, '0');
const fmtD = s => UTCd(s).toLocaleDateString(lc('en-US'), { month:'short', day:'numeric', year:'numeric', timeZone:'UTC' });
function rangePicker(host, o) {
  const el = $(host), sec = el.closest('section'), P = { a:null, b:null, hv:null, vy:0, vm:0, n:2, open:false };
  const q = s => el.querySelector(s);
  const maxIdx = () => { const n = UTCd(locToday()); return n.getUTCFullYear() * 12 + n.getUTCMonth() - (P.n - 1); };
  const view = t => { const d = UTCd(t); let m = d.getUTCMonth() - (P.n - 1), y = d.getUTCFullYear(); while (m < 0) { m += 12; y--; } P.vy = y; P.vm = m; };
  function month(y, m) {
    const lead = new Date(Date.UTC(y, m, 1)).getUTCDay(), dim = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(), mx = locToday();
    const title = new Date(Date.UTC(y, m, 1)).toLocaleDateString(lc('en-US'), { month:'long', year:'numeric', timeZone:'UTC' });
    let c = ''; for (let i = 0; i < lead; i++) c += '<span></span>';
    for (let d = 1; d <= dim; d++) { const iso = `${y}-${p2(m + 1)}-${p2(d)}`; c += `<button type="button" class="cd" data-d="${iso}"${iso > mx || iso < '2000-01-01' ? ' disabled' : ''}>${d}</button>`; }
    return `<div class="min-w-0"><div class="text-center text-sm font-semibold mb-2">${title}</div><div class="cal">${[0, 1, 2, 3, 4, 5, 6].map(i => `<span class="cw">${new Date(Date.UTC(2023, 0, 1 + i)).toLocaleDateString(lc('en-US'), { weekday:'narrow', timeZone:'UTC' })}</span>`).join('')}${c}</div></div>`;
  }
  function draw() {
    const box = q('[data-pop]'); if (!box) return;
    const base = P.vy * 12 + P.vm; let months = '';
    for (let k = 0; k < P.n; k++) { const ix = base + k; months += month(Math.floor(ix / 12), ix % 12); }
    const pre = [['7d', 'Last 7 days'], ['30d', 'Last 30 days'], ['90d', 'Last 90 days'], ['ytd', 'Year to date'], ['12m', 'Last 12 months']].map(([k, l]) => `<button type="button" class="btn" data-pre="${k}">${tl(l)}</button>`).join('');
    box.innerHTML = `<div class="pop" role="dialog" aria-label="${tl('Choose a start and end date')}">
      <div class="flex items-center justify-between gap-2 mb-3"><button type="button" class="btn" data-nav="-1" aria-label="${tl('Earlier months')}"${base <= 2000 * 12 ? ' disabled' : ''}>‹</button><div data-sum class="text-xs text-center"></div><button type="button" class="btn" data-nav="1" aria-label="${tl('Later months')}"${base >= maxIdx() ? ' disabled' : ''}>›</button></div>
      <div class="grid gap-6" style="grid-template-columns:repeat(${P.n},minmax(0,1fr))">${months}</div>
      <div class="flex flex-wrap items-center justify-between gap-3 mt-3 pt-3 border-t border-white/10"><div class="flex flex-wrap gap-1.5">${pre}</div><div class="flex gap-2"><button type="button" class="btn" data-pk="cancel">${tl('Cancel')}</button><button type="button" class="btn !bg-sky-500/40" data-apply data-pk="apply">${tl('Apply')}</button></div></div></div>`;
    paint();
  }
  function paint() {
    const box = q('[data-pop]'), sum = q('[data-sum]'); if (!box || !sum) return;
    const a = P.a, b = P.b, e = b || (a && P.hv && P.hv >= a ? P.hv : null), td = locToday();
    box.querySelectorAll('.cd').forEach(x => {
      const d = x.dataset.d, sel = d === a || d === b;
      x.classList.toggle('sel', sel); x.classList.toggle('in', !!(a && e && !sel && d > a && d <= e)); x.classList.toggle('tdy', d === td);
    });
    sum.innerHTML = `${tl('Start')} <b>${a ? fmtD(a) : '—'}</b> → ${tl('End')} <b>${b ? fmtD(b) : tl('pick an end date')}</b>`;
    q('[data-apply]').disabled = !(a && b);
  }
  function open() {
    const [f, t] = o.get(); P.a = f; P.b = t; P.hv = null; P.open = true; P.n = innerWidth >= 700 ? 2 : 1; view(t);
    if (sec) sec.classList.add('rzo'); const bt = q('[data-bar]'); if (bt) bt.setAttribute('aria-expanded', 'true'); draw();
  }
  function close() {
    P.open = false; if (sec) sec.classList.remove('rzo');
    const p = q('[data-pop]'); if (p) p.innerHTML = ''; const bt = q('[data-bar]'); if (bt) bt.setAttribute('aria-expanded', 'false');
  }
  function bar(openIt) {
    el.hidden = false; const [f, t] = o.get(), n = span(f, t);
    el.innerHTML = `<button type="button" class="btn" data-bar aria-haspopup="dialog" aria-expanded="false"><i data-lucide="calendar-range" class="w-3.5 h-3.5"></i>${fmtD(f)} → ${fmtD(t)}<span class="m">· ${tl(n > 1 ? '{n} days' : '{n} day', { n })}</span><i data-lucide="chevron-down" class="w-3.5 h-3.5"></i></button><div data-pop></div>`;
    lucide.createIcons(); if (openIt || P.open) open();
  }
  function hide() { close(); el.hidden = true; el.innerHTML = ''; }
  el.addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) return;
    if (b.hasAttribute('data-bar')) { if (P.open) close(); else open(); return; }
    if (b.dataset.d) { const d = b.dataset.d; if (!P.a || P.b || d < P.a) { P.a = d; P.b = null; } else P.b = d; P.hv = null; paint(); return; }
    if (b.dataset.nav) { const ix = Math.max(2000 * 12, Math.min(maxIdx(), P.vy * 12 + P.vm + (+b.dataset.nav) * P.n)); P.vy = Math.floor(ix / 12); P.vm = ix % 12; draw(); return; }
    if (b.dataset.pre) {
      const t = locToday();
      P.a = { '7d':addD(t, -6), '30d':addD(t, -29), '90d':addD(t, -89), ytd:t.slice(0, 4) + '-01-01', '12m':monthsBack(t, 11) }[b.dataset.pre]; P.b = t; P.hv = null; view(t); draw(); return;
    }
    if (b.dataset.pk === 'cancel') { close(); return; }
    if (b.dataset.pk === 'apply' && P.a && P.b) { const a = P.a, z = P.b; close(); o.apply(a, z); bar(); }
  });
  el.addEventListener('mouseover', e => { const x = e.target.closest && e.target.closest('.cd'); if (!x || x.disabled || !P.a || P.b || P.hv === x.dataset.d) return; P.hv = x.dataset.d; paint(); });
  el.addEventListener('mouseleave', () => { if (P.open && P.hv) { P.hv = null; paint(); } });
  document.addEventListener('click', e => { if (!P.open) return; const p = e.composedPath(); if (!p.includes(el) && !(o.keep || []).some(id => p.includes($(id)))) close(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && P.open) close(); });
  return { bar, hide, close };
}
