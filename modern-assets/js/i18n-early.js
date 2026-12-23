/* =============================================================================
   modern-assets/js/i18n-early.js
   LOAD ORDER: in <head>, after theme-early.js, site-settings.php and site-early.js (SITE), before any dashboard script.
   PURPOSE: Chooses the page language and loads ONLY that language's pack (modern-assets/js/lang/<code>.js), synchronously,
            so every later script can translate with t() (core.js) from the first render.
            Choice: ?lang=xx in the address (this visit only) → the visitor's saved choice (localStorage 'lang', set by the
            language chip in app.js) → the browser's languages → the site's default language. Only languages in LANG_READY are used.
            A pack is a plain object of  'English text': 'translation'  pairs added to I18N; anything missing stays English.
            Admin area (step 3, 2026-12-04): SITE.lang.on = the languages the owner switched on (LANG_READY = those, in LANG_ALL
            order), SITE.lang.def = the default; SITE.lang.custom = languages with the owner's own wording, loaded from
            lang-custom.php?l=xx right after the pack (so it wins). English can have own wording too (no pack, only that file).
   DECLARES (6): LANGS, LANG_ALL, SLANG (SITE.lang or {}), LANG_READY, LANG, I18N
   ============================================================================= */
const LANGS = { en:{ n:'English', tag:'en' }, ja:{ n:'日本語', tag:'ja-JP' }, es:{ n:'Español', tag:'es-ES' }, fr:{ n:'Français', tag:'fr-FR' },
                de:{ n:'Deutsch', tag:'de-DE' }, it:{ n:'Italiano', tag:'it-IT' }, nl:{ n:'Nederlands', tag:'nl-NL' },
                zh:{ n:'繁體中文', tag:'zh-TW' }, ko:{ n:'한국어', tag:'ko-KR' }, el:{ n:'Ελληνικά', tag:'el-GR' } };   // zh = Traditional Chinese (Taiwan wording) since 2026-12-13
const LANG_ALL = ['en', 'ja', 'es', 'fr', 'de', 'it', 'nl', 'zh', 'ko', 'el'];   // languages with a pack in modern-assets/js/lang/ (English needs none); = admin/lib/lang.php LANG_ALL
const SLANG = (typeof SITE === 'object' && SITE && SITE.lang) || {};
const LANG_READY = (() => { const on = Array.isArray(SLANG.on) ? LANG_ALL.filter(l => SLANG.on.includes(l)) : []; return on.length ? on : LANG_ALL; })();
const I18N = {};
let LANG = 'en';
(() => {
  let saved = null; try { saved = localStorage.getItem('lang'); } catch (e) {}
  const nav = (navigator.languages || [navigator.language || 'en']).map(x => String(x).slice(0, 2).toLowerCase());
  const def = LANG_READY.includes(SLANG.def) ? SLANG.def : LANG_READY.includes('en') ? 'en' : LANG_READY[0];
  LANG = [new URLSearchParams(location.search).get('lang'), saved, ...nav].find(x => x && LANG_READY.includes(x)) || def;
  document.documentElement.lang = LANG;
  // The dashboard scripts are `defer` (audit 2026-12-23), so the page is drawn before applyI18n() runs: keep it hidden until then when
  // anything gets translated (app.js removes the class; base.css shows the page after 4 s anyway, so a failed script never leaves it blank)
  if (LANG !== 'en' || (SLANG.custom || []).includes(LANG)) document.documentElement.classList.add('i18nwait');
  // document.write while the <head> is still being read: the pack is loaded and run before the rest of the page's scripts
  // The pack gets the same ?v=… tag as this file's own address in index.html, so a new version is fetched at once after an update
  const v = ((document.currentScript && document.currentScript.src) || '').split('?')[1] || '';
  if (LANG !== 'en') document.write(`<script src="modern-assets/js/lang/${LANG}.js${v ? '?' + v : ''}"><\/script>`);
  if ((SLANG.custom || []).includes(LANG)) document.write(`<script src="lang-custom.php?l=${LANG}"><\/script>`);   // the owner's own wording (no-cache + ETag)
})();
