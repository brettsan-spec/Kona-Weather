/* =============================================================================
   modern-assets/js/i18n-early.js
   LOAD ORDER: in <head>, right after theme-early.js, before any dashboard script.
   PURPOSE: Chooses the page language and loads ONLY that language's pack (modern-assets/js/lang/<code>.js), synchronously,
            so every later script can translate with t() (core.js) from the first render.
            Choice: ?lang=xx in the address (this visit only) → the visitor's saved choice (localStorage 'lang', set by the
            language chip in app.js) → the browser's languages → English. Only languages listed in LANG_READY are used.
            A pack is a plain object of  'English text': 'translation'  pairs added to I18N; anything missing stays English.
   DECLARES (4): LANGS, LANG_READY, LANG, I18N
   ============================================================================= */
const LANGS = { en:{ n:'English', tag:'en' }, ja:{ n:'日本語', tag:'ja-JP' }, es:{ n:'Español', tag:'es-ES' }, fr:{ n:'Français', tag:'fr-FR' },
                de:{ n:'Deutsch', tag:'de-DE' }, zh:{ n:'中文', tag:'zh-CN' }, ko:{ n:'한국어', tag:'ko-KR' }, el:{ n:'Ελληνικά', tag:'el-GR' } };
const LANG_READY = ['en', 'ja', 'es', 'fr', 'de', 'zh', 'ko', 'el'];   // languages with a pack in modern-assets/js/lang/ (English needs none)
const I18N = {};
let LANG = 'en';
(() => {
  let saved = null; try { saved = localStorage.getItem('lang'); } catch (e) {}
  const nav = (navigator.languages || [navigator.language || 'en']).map(x => String(x).slice(0, 2).toLowerCase());
  LANG = [new URLSearchParams(location.search).get('lang'), saved, ...nav].find(x => x && LANG_READY.includes(x)) || 'en';
  document.documentElement.lang = LANG;
  // document.write while the <head> is still being read: the pack is loaded and run before the rest of the page's scripts
  // The pack gets the same ?v=… tag as this file's own address in index.html, so a new version is fetched at once after an update
  const v = ((document.currentScript && document.currentScript.src) || '').split('?')[1] || '';
  if (LANG !== 'en') document.write(`<script src="modern-assets/js/lang/${LANG}.js${v ? '?' + v : ''}"><\/script>`);
})();
