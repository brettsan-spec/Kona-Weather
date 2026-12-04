/* admin/assets/admin.js — admin area (step 1, 2026-12-04). Loaded in <head> so the saved theme is applied before the page is drawn
   (no inline scripts: the admin pages' Content-Security-Policy forbids them). Light theme by default (owner's choice 2026-12-04);
   the choice is saved as localStorage "admintheme", separate from the public site's "theme". Also: "Copy" buttons (data-copy="id"). */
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
  });
})();
