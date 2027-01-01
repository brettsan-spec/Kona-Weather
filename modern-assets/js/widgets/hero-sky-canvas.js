/* =============================================================================
   modern-assets/js/widgets/hero-sky-canvas.js
   LOAD ORDER: 14 of 21   (after widgets/hero-sky.js)
   PURPOSE: "Now in Fujisato" background animation renderer (canvas). Reads the SKY state set by hero-sky.js.
   STAGE A: the code below was MOVED VERBATIM out of the original inline <script>. No function, variable or statement was
   edited, renamed or reordered within this file's own content. See STAGE_A_REPORT.md / STAGE_B_REPORT.md and
   RELOCATION_LEDGER.md.
   DECLARES (0): 
   NEEDS AT LOAD TIME (must already be loaded):
      core.js: $
   USES AT RUN TIME (from other files):
      season-icon.js: seasonAt (the season at LOC, for the seasonal scene); config.js: LOC; astronomy.js: meteorInfo (shooting stars during a meteor shower), moonSVG + moonGlowB (the moon picture with its real phase, thin crescents brightened), astro / moonEq / moonAlt (where the sun and moon are); eclipses.js: eclHero / eclMoonSVG / eclOff (an eclipse going on: the shadowed red moon, the bite out of the sun, darker sky; a preview's time)
      widgets/hero-sky.js: SKY (SKY.tF / SKY.hum for the fireflies; SKY.snowcm = snow on the ground in cm, set by widgets/snow.js; drawn by vista(); SKY.icy = frost on the card edges)
   DOM IDs TOUCHED: pcv (reads its card's class nite: night sky in the light theme too, drawn as the dark scene)
   ============================================================================= */
(function () {
  let cx = $('pcv').getContext('2d');   // behind() points it at its own layer for a moment
  const cv = $('pcv'), box = cv.parentElement, rm = matchMedia('(prefers-reduced-motion: reduce)');
  let w = 0, h = 0, ps = [], clouds = [], winds = [], prev = performance.now(), glow = 0, moon = 0, starA = 0, sd = 1, wM = 0, wG = 0, wC = 1, wU = 0, fogA = 0, frzA = 0, banks = [], glints = [], stormA = 0, hazeA = 0, hotA = 0, coldA = 0, icyA = 0, bolt = null, flashT = -1e9, nextFlash = 0;
  const rnd = (a, b) => a + Math.random() * (b - a), TAU = Math.PI * 2;
  /* The vista (owner's choice 2026-12-05; redrawn 2026-12-06 after the owner's winter picture, in ONE style: the earlier round-tree hills
     and the red-and-white snow pole looked out of place next to the firs): a landscape along the bottom of the Now card, all year, in the
     strip the card keeps free under the High / Low chips (#hero padding-bottom = --vista, hero.css). From back to front: a misty fir forest
     in the distance (two rows, paler and smaller far away, taller towards the right), rolling ground, a group of tall firs at the lower
     right with a broadleaf tree in front of them, then a lower rise of ground covering their feet. Generic shapes, no real skyline. It follows the weather:
       wet (rain, drizzle, sleet, freezing rain)  a soft glossy edge on the ground
       frost / cold / freezing rain               a pale silver edge
       snow lying (SKY.snowcm, JMA via widgets/snow.js)  the ground turns into white drifts whose thickness follows the depth (at most
                                                  ~70 % of the strip), and clumps of snow sit on every fir tier and along the bare tree's branches. The exact
                                                  depth is in the "Snow on the ground" line.
     Neutral colours only (never the accent), so every admin accent / theme / auto mode fits. With reduced motion it is drawn still
     (no glints). gA / wA eases snow and wet in and out. */
  let gA = 0, wA = 0, V = 40, sparks = [];
  const nz = (u, a) => .5 + .5 * (.55 * Math.sin(u * TAU * 1.1 + a) + .3 * Math.sin(u * TAU * 2.7 + a * 2.3) + .15 * Math.sin(u * TAU * 5.3 + a * .7));
  const pr = i => { const v = Math.sin(i * 12.9898 + 78.233) * 43758.5453; return v - Math.floor(v); };   // fixed pseudo-random 0..1
  // the distant forest: fixed spots from 28 % across to the right edge, far row first
  const MIST = []; for (let i = 0; i < 48; i++) MIST.push({ u:.28 + .72 * pr(i + 900), far:i % 2 === 0, k:.55 + .45 * pr(i + 1200) });
  MIST.sort((p, q) => q.far - p.far);
  let mets = [], metAt = -1e9, metRate = 0;   // shooting stars during a meteor shower
  let fogV = null, fogVk = '';   // fog veil in front of the trees (off-screen, rebuilt on resize / theme)
  let gb = 0;   // where the firs stand (raised by the snow: the trees stand on it, never buried)
  const line = (f, close) => { cx.beginPath(); if (close) cx.moveTo(0, h); for (let x = 0; x <= w + 6; x += 6) close || x ? cx.lineTo(x, f(x)) : cx.moveTo(x, f(x)); if (close) { cx.lineTo(w, h); cx.closePath(); } };
  /* Firs at the lower right (owner's mock-up 2026-12-06). On wide cards they rise into the empty right side; they never reach the card's
     own text: OBS = the text measured every 1.5 s, and a tree is made shorter until its top clears it (any language, font or text size).
     The High / Low chips may stand in front of the trees: they get a solid background while it's snowy (overlays.css #hero.snowy). */
  let VS = null, masking = false, maskCv = null, maskK = '', layCv = null;   // trees in front of the sun and moon (behind(), below)
  const FIRS = [[.75, .62], [.8, .95], [.85, .72], [.89, 1], [.935, .66]];   // [place across the card, relative height]
  let OBS = [], OBT = [], obsAt = 0, obsSig = '', HILO = 0, TBR = 0;   // HILO = bottom of the High / Low chips (the small broadleaf trees stay under it); TBR = right edge of the big temperature (skyXY)
  const obsUpdate = now => {
    if (now - obsAt < 1500) return; obsAt = now; const hb = box.getBoundingClientRect();
    // text lines by their TEXT (a Range), not the element: a <p> is as wide as the card even when its words fill half of it; chips by their own boxes
    const rel = r => [r.left - hb.left, r.right - hb.left, r.bottom - hb.top, r.top - hb.top], ok = r => r.width > 1 && r.height > 1;
    const txt = [...box.querySelectorAll('.t, p')].filter(e => e.offsetParent).flatMap(e => { const g = document.createRange(); g.selectNodeContents(e); return [...g.getClientRects()]; }).filter(ok);
    const tb = box.querySelector('#tempbox'), boxes = [...box.querySelectorAll('#tempbox, #wstrip, #outlook > *')].filter(e => e.offsetParent).map(e => e.getBoundingClientRect()).filter(ok);
    const hl = box.querySelector('#hilo'); HILO = hl && hl.offsetParent ? hl.getBoundingClientRect().bottom - hb.top : 0;
    OBS = txt.concat(boxes).map(rel);
    const tr = tb && tb.offsetParent ? tb.getBoundingClientRect() : null; TBR = tr ? tr.right - hb.left : 0;
    OBT = txt.map(rel).concat(tr ? [rel(tr)] : []);   // plain text + the big temperature (no chips): the sun and moon pass behind the solid chips, never behind plain text
    const sig = OBS.map(r => r.map(Math.round).join()).join(';'); if (sig !== obsSig) { obsSig = sig; frostCv = null; }   // text moved: regrow the frost around it
  };
  const freeTop = (x0, x1) => OBS.reduce((m, r) => r[0] < x1 && r[1] > x0 ? Math.max(m, r[2] + 6) : m, 0);
  const fit = (x, base, H, half) => { const room = base - freeTop(x - H * half, x + H * half); return H > room ? Math.max(V * .3, room) : H; };
  const lump = (x, y, rx, ry) => { cx.moveTo(x + rx, y); cx.ellipse(x, y, rx, ry, 0, 0, TAU); };
  const treeCol = (light, night) => masking ? '#000' : light ? 'rgba(63,94,88,.82)' : night ? 'rgba(6,18,20,.94)' : 'rgba(10,30,32,.9)';
  // snow clumps: a slate shadow just under them first, so they have a shape in both themes, then the white
  const clumps = (list, light, sc) => {
    cx.fillStyle = light ? `rgba(100,116,139,${.45 * sc})` : `rgba(15,23,42,${.55 * sc})`; cx.beginPath(); list.forEach(([x, y, rx, ry]) => lump(x, y + Math.max(1, ry * .35), rx, ry)); cx.fill();
    cx.fillStyle = light ? `rgba(255,255,255,${sc})` : `rgba(232,238,246,${.95 * sc})`; cx.beginPath(); list.forEach(([x, y, rx, ry]) => lump(x, y, rx, ry)); cx.fill();
  };
  function sil(x, base, H) {   // a distant fir: a narrow spire with four ragged tiers
    const W = H * .38, L = [];
    for (let k = 1; k <= 4; k++) { const y = base - H * (1 - k * .22), hw = W / 2 * k / 4; L.push([hw, y]); if (k < 4) L.push([hw * .4, y - H * .03]); }
    cx.moveTo(x, base - H); L.forEach(([d, y]) => cx.lineTo(x - d, y)); cx.lineTo(x - H * .03, base); cx.lineTo(x + H * .03, base);
    for (let i = L.length - 1; i >= 0; i--) cx.lineTo(x + L[i][0], L[i][1]); cx.closePath();
  }
  function fir(x, base, H, light, sc, night) {
    const W = H * .46, n = 5, sd = Math.round(x);
    cx.fillStyle = treeCol(light, night);
    cx.fillRect(x - H * .025, base - H * .1, H * .05, H * .1);                                  // trunk
    const tiers = [];
    cx.beginPath();
    for (let i = 0; i < n; i++) {
      const top = base - H + i * H * .17, bot = top + H * .32, hw = W / 2 * (.3 + .7 * (i + 1) / n);
      tiers.push([top, bot, hw]);
      cx.moveTo(x, top);
      cx.quadraticCurveTo(x - hw * .45, top + (bot - top) * .55, x - hw, bot);
      for (let k = 1; k <= 4; k++) cx.lineTo(x - hw + hw * k / 2, bot - (k % 2 ? H * .025 : 0));   // a ragged lower edge
      cx.quadraticCurveTo(x + hw * .45, top + (bot - top) * .55, x, top);
    }
    cx.fill();
    if (sc < .01) return;
    // snow lying along each tier: many flat, overlapping clumps that merge into a lumpy ledge, heaped in the middle and thinning to the tips
    const L = [];
    tiers.forEach(([top, bot, hw], i) => {
      const m = 5 + Math.round(hw / Math.max(2, H * .018));
      for (let j = 0; j < m; j++) {
        const s = pr(sd * 7 + i * 31 + j), s2 = pr(sd + i * 5 + j * 3), u = -.96 + 1.92 * (j + .5 * s) / m, mid = 1 - u * u;
        L.push([x + u * hw * .93, bot - H * .02 - (bot - top) * .2 * mid - H * .012 * s2, hw * (.1 + .07 * s) + .6, H * (.008 + .012 * mid + .006 * s2) + .5]);
      }
    });
    L.push([x, base - H + H * .06, H * .02 + .4, H * .009 + .4]);   // a little on the tip (a round ball read as an ornament)
    clumps(L, light, sc);
  }
  /* Frost (2026-12-06; made irregular the same day, owner: the first version looked evenly spaced): fern-like ice crystals growing in from
     the edges when it's at or below freezing. Like frost on a real window it gathers thickest in the corners and comes in uneven patches
     with bare gaps between them: each edge is walked in random steps, the chance of a patch rises towards the corners, and every crystal
     gets its own length, lean, branching, depth and strength, plus a few loose six-armed flakes. A new random pattern each page load,
     kept while the page stays open. No patch starts within 44 px of the card's text (OBS, the same measurement the firs use). Grown once per card size and
     theme into an off-screen canvas at screen resolution, then drawn with the frost strength. */
  let frostCv = null, frostLt = null;
  const frostSeed = 1 + Math.floor(Math.random() * 2147483000);
  function frostBuild(light) {
    frostLt = light;
    const dpr = Math.min(devicePixelRatio || 1, 2);
    frostCv = document.createElement('canvas'); frostCv.width = w * dpr; frostCv.height = h * dpr; const f = frostCv.getContext('2d'); f.scale(dpr, dpr);
    let seed = frostSeed; const rr = () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
    f.lineCap = 'round'; f.strokeStyle = light ? '#3d6f99' : '#fff';
    const grow = (x, y, ang, len, d, max, spread) => { if (d > max || len < 1.6) return; const bend = (rr() - .5) * .35, x2 = x + Math.cos(ang + bend) * len, y2 = y + Math.sin(ang + bend) * len;
      f.lineWidth = Math.max(.35, 1.15 - d * .22); f.beginPath(); f.moveTo(x, y); f.lineTo(x2, y2); f.stroke();
      const nb = rr() < .25 ? 1 : rr() < .8 ? 2 : 3;   // side branches: mostly a pair, sometimes one-sided or a third
      for (let k = 0; k < nb; k++) { const side = nb === 1 ? (rr() < .5 ? 1 : -1) : k % 2 ? 1 : -1;
        grow(x + (x2 - x) * (.25 + .6 * rr()), y + (y2 - y) * (.25 + .6 * rr()), ang + side * spread * (.6 + .8 * rr()), len * (.35 + .35 * rr()), d + 1, max, spread); }
      if (rr() < .85) grow(x2, y2, ang + (rr() - .5) * .7, len * (.55 + .25 * rr()), d + 1, max, spread); };
    const crystal = (x, y, a) => { f.globalAlpha = .35 + .65 * rr(); grow(x, y, a + (rr() - .5) * 1.3, 5 + rr() * rr() * 26, 0, 3 + Math.floor(rr() * 3), .45 + .6 * rr()); };
    const flake = (x, y) => { const r = 1.5 + rr() * 3.5, a0 = rr(); f.globalAlpha = .3 + .5 * rr(); f.lineWidth = .5; f.beginPath();
      for (let k = 0; k < 6; k++) { const a = a0 + k * Math.PI / 3; f.moveTo(x, y); f.lineTo(x + Math.cos(a) * r, y + Math.sin(a) * r); } f.stroke(); };
    // walk one edge: t = 0..len along it, (px, py) = the point, inward = angle into the card, ok = allowed here, cw = closeness to a corner 0..1
    const edge = (len, pt, inward, ok) => {
      for (let t = rr() * 30; t < len; t += 8 + rr() * rr() * 90) {
        const [x, y] = pt(t); if (!ok(x, y)) continue;
        const cw = Math.max(0, 1 - Math.min(t, len - t) / 90);   // 1 in a corner, 0 from 90 px in
        if (rr() > .35 + .65 * cw) continue;                      // bare stretches, fewer towards the middle of an edge
        const n = 1 + Math.floor(rr() * (1.5 + 4 * cw));        // a patch: one crystal, or a cluster in the corners
        for (let k = 0; k < n; k++) { const j = (rr() - .5) * 14; crystal(x + (inward === Math.PI / 2 || inward === -Math.PI / 2 ? j : 0), y + (inward === 0 || inward === Math.PI ? j : 0), inward); }
        if (rr() < .3) { const dIn = 6 + rr() * 26; flake(x + Math.cos(inward) * dIn + (rr() - .5) * 20, y + Math.sin(inward) * dIn + (rr() - .5) * 20); }
      } };
    const clearTL = (x, y) => !OBS.some(r => x > r[0] - 44 && x < r[1] + 44 && y > r[3] - 44 && y < r[2] + 44);   // no frost within 44 px of the card's text (any language, phone or wide)
    edge(w, t => [t, 0], Math.PI / 2, clearTL);
    edge(h, t => [w, t], Math.PI, clearTL);
    edge(w, t => [w - t, h], -Math.PI / 2, clearTL);
    edge(h, t => [0, h - t], 0, clearTL);
    f.globalAlpha = 1;
  }
  /* Seasons (owner's request 2026-12-06): the same scene all year; only colours and a few details change with the season at the place shown
     (seasonAt() in season-icon.js: month in the place's zone, reversed south of the equator; ?season=spring|summer|autumn|winter previews).
     Within 23.5° of the equator it is always summer (no autumn colours there). Snow lying always wins: white drifts, the bare winter tree, bare
     distant trees. Neutral, natural colours only (never the accent); the ground strip and the trees never sit under text (fit / OBS).
       spring  fresh green ground, the tree in pale blossom, petals drift on dry breezy days
       summer  deep green ground with grass tufts, blue-green distant haze, fireflies on warm (≥ 64 °F), humid (≥ 55 %), calm, dry nights
               (dark theme only: they don't show on the light sky)
       autumn  golden-brown ground, the tree in mixed rust / ochre / brick / olive, distant broadleaf trees turn amber/red, leaves drift on dry windy days
       winter  bare grey-brown ground, the tree bare, distant broadleaf trees bare (frost and snow as before)
     Petals, leaves and fireflies are left out with reduced motion. */
  let SEA = 'winter', seaAt = -1e9, seaK = '';
  const seaUpdate = now => { const L = typeof LOC !== 'undefined' && LOC ? LOC : { lat:40.3, tz:'Asia/Tokyo' }, k = L.lat + ',' + L.tz;
    if (now - seaAt < 60000 && k === seaK) return; seaAt = now; seaK = k;
    SEA = Math.abs(L.lat) < 23.5 && !/[?&]season=/.test(location.search) ? 'summer' : typeof seasonAt === 'function' ? seasonAt(L.lat, L.tz) : 'winter'; };
  const SEAP = {   // ground behind / in front of the firs [light, dark], distant haze rgb [light, dark], distant broadleaf crowns (rgb lists) [light, dark]
    winter:{ gb:['rgba(87,83,78,.3)', 'rgba(14,12,10,.46)'], gf:['rgba(68,64,60,.38)', 'rgba(10,8,7,.56)'], mist:['100,116,139', '148,163,184'], dec:null },
    spring:{ gb:['rgba(132,184,110,.55)', 'rgba(46,84,52,.62)'], gf:['rgba(104,160,88,.62)', 'rgba(34,66,40,.72)'], mist:['96,132,114', '150,180,162'],
             dec:[['150,192,120', '150,192,120', '226,200,210'], ['150,196,140', '150,196,140', '226,204,214']] },
    summer:{ gb:['rgba(74,138,78,.58)', 'rgba(18,58,34,.68)'], gf:['rgba(56,118,64,.66)', 'rgba(12,44,26,.76)'], mist:['70,122,122', '120,172,172'],
             dec:[['62,128,76', '82,140,90'], ['80,150,100', '96,160,112']] },
    autumn:{ gb:['rgba(196,150,82,.52)', 'rgba(80,56,24,.62)'], gf:['rgba(172,124,62,.6)', 'rgba(62,42,16,.72)'], mist:['120,108,98', '172,160,148'],
             dec:[['190,130,78', '168,98,72', '186,160,96'], ['200,140,90', '180,110,80', '196,170,110']] },
  };
  // distant broadleaf trees among the misty firs (round crowns), fixed spots, both rows
  const DEC = []; for (let i = 0; i < 14; i++) DEC.push({ u:.3 + .68 * pr(i + 2400), far:i % 2 === 0, k:.5 + .4 * pr(i + 2500), c:i });
  /* The broadleaf trees at the foot of the firs (owner's review 2026-12-06: one big tree was out of proportion and grabbed the eye; the
     background must blend in, not compete with the weather). Three small trees of different kinds, sized in proportion to the
     firs (about 40 % of the tallest; the firs were lowered so this works): they stand in the strip under the High / Low chips, never cut by them), each with its own shape and its own seasonal colours, so the season reads from the group:
       cherry  low, wide, spreading; spring = pale sakura blossom with the dark branches showing through; summer green; autumn orange-brown
       maple   rounded (Japanese maple); spring fresh green with reddish new leaves; summer green; autumn deep red
       ginkgo  upright; spring light yellow-green; summer green; autumn gold
       winter  all three bare; white along the sloping branches while snow lies
     Each is a seeded branch structure (makeTree: segs + leaf-cluster tips, in units of its height), bark strokes, then leaf clusters in
     three soft values (shadow, mid, a gentle light on the upper left) from muted palettes. */
  function makeTree(seed, o) {
    let sd = seed; const r = () => { sd = (sd * 16807) % 2147483647; return sd / 2147483647; };
    const segs = [], tips = [];
    const br = (x, y, a, len, wd, d) => {
      const x2 = x + Math.sin(a) * len, y2 = y - Math.cos(a) * len; segs.push([x, y, x2, y2, wd, d]);
      if (d >= 2) tips.push([x2, y2, r(), r()]);
      if (d >= 1 && d < 4) tips.push([(x + x2) / 2 + (r() - .5) * .04, (y + y2) / 2, r(), r()]);
      if (d >= 4) return;
      const n = d === 0 ? 3 : 2 + (r() < .4 ? 1 : 0);
      for (let k = 0; k < n; k++) br(x2, y2, a * o.lean + (k - (n - 1) / 2) * (d === 0 ? o.spread * 1.2 : o.spread) + (r() - .5) * .3, len * (o.shrink + .16 * r()), wd * .62, d + 1);
    };
    br(0, 0, 0, o.trunk, .07, 0);
    const top = Math.min(...segs.map(s => s[3])), k = .88 / -top, kx = k * o.kx;
    segs.forEach(s => { s[0] *= kx; s[1] *= k; s[2] *= kx; s[3] *= k; }); tips.forEach(t => { t[0] *= kx; t[1] *= k; });
    return { segs, tips, half:Math.max(...tips.map(t => Math.abs(t[0]))) + .12 };
  }
  // [light theme, dark theme] colour lists per season; muted on purpose
  const G_L = [[86, 128, 86], [102, 140, 94], [74, 114, 80], [116, 150, 100]], G_D = [[38, 74, 50], [48, 86, 58], [32, 64, 44], [60, 96, 66]];
  const SPECIES = [
    { kind:'cherry', u:.705, k:.52, rc:.05, t:makeTree(11, { trunk:.3, spread:.72, lean:.75, shrink:.66, kx:1.75 }),
      pal:{ spring:[[[246, 222, 230], [240, 210, 221], [250, 234, 239], [232, 192, 208]], [[212, 186, 197], [200, 172, 184], [220, 200, 208], [186, 150, 166]]],
            summer:[G_L, G_D], autumn:[[[176, 116, 76], [162, 100, 66], [188, 136, 88], [150, 108, 72]], [[146, 96, 64], [132, 84, 56], [156, 112, 74], [124, 90, 60]]] },
      dens:{ spring:.72, summer:.95, autumn:.8 } },
    { kind:'maple', u:.83, k:.47, rc:.07, t:makeTree(23, { trunk:.38, spread:.55, lean:.6, shrink:.64, kx:1.3 }),
      pal:{ spring:[[[150, 184, 112], [166, 192, 122], [160, 160, 112], [140, 172, 104]], [[96, 128, 76], [110, 136, 84], [112, 110, 74], [90, 118, 70]]],
            summer:[G_L, G_D], autumn:[[[166, 64, 52], [182, 84, 60], [148, 54, 48], [174, 100, 66]], [[136, 54, 46], [150, 70, 52], [120, 46, 40], [146, 84, 56]]] },
      dens:{ spring:.9, summer:1, autumn:.92 } },
    { kind:'ginkgo', u:.93, k:.55, rc:.065, t:makeTree(37, { trunk:.46, spread:.36, lean:.5, shrink:.68, kx:.95 }),
      pal:{ spring:[[[178, 202, 128], [190, 210, 140], [166, 192, 118], [196, 214, 150]], [[118, 138, 84], [128, 146, 92], [108, 128, 76], [134, 152, 98]]],
            summer:[[[96, 138, 90], [110, 150, 98], [84, 126, 82], [122, 158, 104]], [[44, 82, 54], [54, 92, 62], [38, 72, 48], [64, 100, 68]]],
            autumn:[[[212, 176, 78], [198, 160, 66], [222, 190, 100], [190, 152, 70]], [[172, 144, 66], [160, 132, 56], [182, 156, 82], [150, 124, 54]]] },
      dens:{ spring:.88, summer:1, autumn:.9 } },
  ];
  const mixc = (c, t, f, a) => `rgba(${c.map((v, i) => Math.round(v + (t[i] - v) * f)).join()},${a})`;
  function tree(sp, sea, x, base, S, light, sc, night) {
    const T = sp.t, dim = night ? .4 : 0, K = [0, 0, 0], Wt = [255, 255, 255];
    const bark = light ? 'rgb(98,82,72)' : night ? 'rgb(24,20,17)' : 'rgb(50,41,35)';
    const strokes = (seg, col, wf, dy) => { cx.strokeStyle = col; seg.forEach(([x1, y1, x2, y2, wd]) => { cx.lineWidth = Math.max(.6, wd * S * wf); cx.beginPath(); cx.moveTo(x + x1 * S, base + y1 * S - dy(wd)); cx.lineTo(x + x2 * S, base + y2 * S - dy(wd)); cx.stroke(); }); };
    cx.lineCap = 'round'; strokes(T.segs, bark, 1, () => 0);
    if (sea === 'winter') {
      if (sc > .01) strokes(T.segs.filter(([x1, y1, x2, y2]) => Math.abs(x2 - x1) > Math.abs(y2 - y1) * .25), light ? `rgba(255,255,255,${sc})` : `rgba(232,238,246,${.9 * sc})`, .55, wd => wd * S * .55);   // snow on the sloping branches, not the upright trunk
      return;
    }
    const pal = sp.pal[sea][light ? 0 : 1], dens = sp.dens[sea], al = light ? .95 : .9;
    const C4 = [[0, 0, 1], [-.55, .22, .72], [.55, .18, .74], [0, -.48, .7], [-.3, -.3, .5]];
    for (let pass = 0; pass < 3; pass++) T.tips.forEach(([tx, ty, ra, rb]) => {
      if (ra > dens) return;
      const c = pal[Math.floor(rb * pal.length)], rc = S * (sp.rc + sp.rc * .6 * ra), px = x + tx * S, py = base + ty * S;
      const lit = Math.max(0, Math.min(1, .55 - tx * .9 + (-ty - .55) * 1.2));
      let col, ox = 0, oy = 0, sz = 1;
      if (pass === 0) { col = mixc(c, K, (light ? .2 : .3) + dim, al); ox = rc * .2; oy = rc * .25; }
      else if (pass === 1) col = mixc(c, lit > .5 ? Wt : K, Math.abs(lit - .5) * (light ? .12 : .1) + dim, al);
      else { if (lit < .5) return; col = mixc(c, Wt, (light ? .2 : .12) * (1 - dim), al); ox = -rc * .3; oy = -rc * .34; sz = .5; }
      cx.fillStyle = col; cx.beginPath(); C4.forEach(([a, b, s]) => lump(px + a * rc + ox, py + b * rc + oy, rc * s * sz, rc * s * sz * .9)); cx.fill();
    });
    if (sp.kind === 'cherry' && sea === 'spring') strokes(T.segs.filter(s => s[5] >= 1 && s[5] <= 2), light ? 'rgba(98,82,72,.55)' : 'rgba(40,32,28,.6)', .8, () => 0);   // sakura: the dark branches show through the blossom
  }
  let drift = [], flies = [], ffA = 0;
  const DRC = { leaf:[['#a85a34', '#b8893c', '#8f3a2c', '#7f7d44'], ['#c27a48', '#c9a050', '#a8503c', '#9a9a5a']] };   // the tree's muted autumn colours
  const spawnDrift = (kind, init) => ({ kind, x:init ? rnd(0, w) : SKY.dir > 0 ? -12 : w + 12, y:rnd(.08 * h, .75 * h), vx:rnd(35, 80) * (SKY.wind === 2 ? 1.7 : 1), vy:rnd(10, 26),
    rot:rnd(0, TAU), spin:rnd(-3, 3), ph:rnd(0, TAU), c:Math.floor(rnd(0, 4)), s:rnd(.8, 1.25) });
  function seasonLife(dt, now, light) {   // drifting petals / leaves and fireflies, drawn in front of the landscape
    const snowy = (SKY.snowcm || 0) > 0, kind = snowy || SKY.level ? null : SEA === 'spring' ? 'petal' : SEA === 'autumn' ? 'leaf' : null;
    const want = kind && SKY.wind ? Math.round((SKY.wind === 2 ? 16 : 8) * Math.max(.6, w / 560)) : 0;
    if (drift.length < want && Math.random() < dt * 4) drift.push(spawnDrift(kind, !drift.length));
    drift = drift.filter(q => q.x > -30 && q.x < w + 30 && q.y < h + 20);   // those in the air fly on when the wind drops
    drift.forEach(q => {
      q.x += q.vx * sd * dt; q.y += (q.vy + Math.sin(now / 500 + q.ph) * 14) * dt; q.rot += q.spin * dt;
      cx.save(); cx.translate(q.x, q.y); cx.rotate(q.rot); cx.scale(q.s, q.s * (.45 + .55 * Math.abs(Math.sin(now / 380 + q.ph))));   // flutter: turning edge-on
      if (q.kind === 'petal') { cx.fillStyle = light ? 'rgba(212,150,174,.92)' : 'rgba(234,206,218,.85)'; cx.beginPath(); cx.ellipse(0, 0, 3.2, 2, 0, 0, TAU); cx.fill(); }
      else { cx.fillStyle = DRC.leaf[light ? 0 : 1][q.c]; cx.beginPath(); cx.moveTo(-5, 0); cx.quadraticCurveTo(0, -3.4, 5, 0); cx.quadraticCurveTo(0, 3.4, -5, 0); cx.fill();
        cx.strokeStyle = light ? 'rgba(68,40,20,.6)' : 'rgba(40,24,12,.6)'; cx.lineWidth = .7; cx.beginPath(); cx.moveTo(-6.5, 0); cx.lineTo(4, 0); cx.stroke(); }
      cx.restore();
    });
    // fireflies: a soft yellow-green glow that blinks, wandering low over the ground
    ffA += ((SEA === 'summer' && SKY.night && !light && !SKY.level && !SKY.wind && !snowy && SKY.tF >= 64 && SKY.hum >= 55 ? 1 : 0) - ffA) * Math.min(1, dt * .8);
    if (ffA < .01) { flies = []; return; }
    while (flies.length < Math.round(10 * Math.max(.6, w / 560))) flies.push({ x:rnd(.1 * w, w), y:rnd(gb - V * 1.6, h - V * .25), vx:rnd(-8, 8), vy:rnd(-5, 5), ph:rnd(0, TAU), p:rnd(1800, 3400) });
    flies.forEach(f => {
      f.vx = Math.max(-14, Math.min(14, f.vx + rnd(-20, 20) * dt)); f.vy = Math.max(-8, Math.min(8, f.vy + rnd(-14, 14) * dt));
      f.x += f.vx * dt; f.y += f.vy * dt; if (f.x < 4 || f.x > w - 4) f.vx *= -1; if (f.y < gb - V * 1.8 || f.y > h - V * .15) f.vy *= -1;
      const b = Math.pow(Math.max(0, Math.sin(now / f.p * TAU + f.ph)), 3) * ffA; if (b < .02) return;
      const g = cx.createRadialGradient(f.x, f.y, 0, f.x, f.y, 7); g.addColorStop(0, `rgba(214,255,120,${.55 * b})`); g.addColorStop(1, 'rgba(214,255,120,0)');
      cx.fillStyle = g; cx.fillRect(f.x - 7, f.y - 7, 14, 14); cx.fillStyle = `rgba(240,255,190,${.95 * b})`; cx.beginPath(); cx.arc(f.x, f.y, 1.2, 0, TAU); cx.fill();
    });
  }
  // The trees' shapes, shared by vista() and the mask below
  const mistPath = far => MIST.forEach(m => { if (m.far !== far) return; const x = m.u * w, base = gb - V * (far ? .1 : .03), H0 = V * (.5 + 1.5 * (m.u - .28) / .72) * m.k * (far ? .75 : 1) * (w >= 480 ? 1 : .7); sil(x, base, fit(x, base, H0, .19)); });
  const decPath = d => { const x = d.u * w, base = gb - V * (d.far ? .1 : .03), H = fit(x, base, V * (.45 + 1.1 * (d.u - .3) / .68) * d.k * (d.far ? .75 : 1) * (w >= 480 ? 1 : .7), .35);
    lump(x, base - H * .5, H * .3, H * .42); lump(x - H * .26, base - H * .26, H * .26, H * .28); lump(x + H * .27, base - H * .3, H * .27, H * .3); lump(x, base - H * .15, H * .4, H * .16); };
  function nearTrees({ light, night, sc, sea, big }) {
    FIRS.forEach(([u, k]) => { const x = u * w; if (x > w - 14) return; fir(x, gb + 2, fit(x, gb + 2, big * k, .25), light, sc, night); });
    const under = gb + 3 - HILO + 6;   // room between the chips and the ground (crowns may tuck 6 px behind the chips' lower edge)
    SPECIES.forEach(sp => { const x = sp.u * w; if (x > w - 6) return; const H = Math.max(V * .75, Math.min(big * sp.k, under * sp.k / .55)); tree(sp, sea, x, gb + 3, fit(x, gb + 3, H, sp.t.half), light, sc, night); });   // small broadleaf trees at the firs' feet, in proportion to them
  }
  /* Sun and moon BEHIND the trees (owner's report 2026-12-19: the rising sun seemed to stand in front of the background trees). The trees are
     painted see-through (distant ones 16-26 %), so a bright disc drawn before them shone through. behind(draw, mode) draws a body (disc, rays,
     halo, eclipse bite) on its own layer, cuts every tree's solid shape out of it (treeMask, redrawn only when the trees change) and puts the rest
     on the card. The wide soft glows are the sky's own light and are not cut. */
  function treeMask() {   // solid shapes of all trees; null until vista() has run once
    if (!VS) return null;
    const k = [cv.width, cv.height, V, gb.toFixed(1), VS.sea, VS.sc.toFixed(2), VS.big, HILO.toFixed(1), obsSig].join('|');
    if (k !== maskK) {
      maskK = k; maskCv = maskCv || document.createElement('canvas'); maskCv.width = cv.width; maskCv.height = cv.height;
      const main = cx; cx = maskCv.getContext('2d'); cx.setTransform(main.getTransform()); masking = true;
      try { cx.fillStyle = '#000'; [true, false].forEach(far => { cx.beginPath(); mistPath(far); cx.fill(); }); DEC.forEach(d => { cx.beginPath(); decPath(d); cx.fill(); }); nearTrees(VS); }
      finally { cx = main; masking = false; }
    }
    return maskCv;
  }
  function behind(draw, mode = 'source-over') {
    const M = cv.width && cv.height ? treeMask() : null; if (!M) { cx.save(); cx.globalCompositeOperation = mode; draw(); cx.restore(); return; }
    layCv = layCv || document.createElement('canvas'); if (layCv.width !== cv.width || layCv.height !== cv.height) { layCv.width = cv.width; layCv.height = cv.height; }
    const main = cx, L = layCv.getContext('2d'); L.setTransform(1, 0, 0, 1, 0, 0); L.clearRect(0, 0, layCv.width, layCv.height); L.setTransform(main.getTransform());
    L.save(); cx = L; try { if (mode === 'screen') L.globalCompositeOperation = 'screen'; draw(); } finally { cx = main; L.restore(); }
    L.save(); L.setTransform(1, 0, 0, 1, 0, 0); L.globalCompositeOperation = 'destination-out'; L.drawImage(M, 0, 0); L.restore();
    cx.save(); cx.setTransform(1, 0, 0, 1, 0, 0); cx.globalCompositeOperation = mode; cx.drawImage(layCv, 0, 0); cx.restore();
  }
  function vista(light, a, wet, fr, still) {
    const dep = SKY.snowcm || 0, night = SKY.night && !light;
    const t = dep > 0 ? Math.max(2, dep * V / Math.max(100, dep * 1.4)) * a : 0;   // snow thickness: 100 cm (or 1.4 x the depth) = the strip, so ≤ 71 %
    const sc = dep > 0 ? Math.min(1, dep / 8) * a : 0;                              // how white things are (a dusting already shows)
    gb = h - V * .3 - t * .6;
    const back = x => gb - V * .2 * nz(x / w, 1.3), front = x => h - V * .06 - (V * .14 + t * .7) * nz(x / w, 3.7) - t * .15;   // rolling drifts
    const big = w >= 480 ? Math.min(h * .45, 150) : V * 2.1;   // tallest fir (was 230 px: the small trees in front looked tiny next to it, owner 2026-12-06)
    const sea = sc > .3 ? 'winter' : SEA, P = SEAP[sea], th = light ? 0 : 1;   // snow lying: the winter look under the drifts
    // 1. the misty forest far away, taller towards the right
    [true, false].forEach(far => {
      cx.beginPath();
      mistPath(far);
      cx.fillStyle = `rgba(${P.mist[th]},${light ? (far ? .16 : .26) : night ? (far ? .08 : .13) : (far ? .11 : .18)})`; cx.fill();
      // broadleaf trees among them: bare (winter / snow) = a faint grey haze of the same mist colour, otherwise the season's crowns
      DEC.forEach(d => { if (d.far !== far) return;
        const c = P.dec ? P.dec[th][d.c % P.dec[th].length] : P.mist[th], al = (P.dec ? (light ? .5 : .32) : light ? .14 : .09) * (far ? .7 : 1) * (night ? .6 : 1);
        cx.fillStyle = `rgba(${c},${al})`; cx.beginPath(); decPath(d); cx.fill(); });
    });
    // 2. the ground behind the firs
    const snowG = (y0, y1, k) => { const g = cx.createLinearGradient(0, y0, 0, y1);
      if (light) { g.addColorStop(0, `rgba(255,255,255,${.96 * sc})`); g.addColorStop(1, `rgba(${k ? '226,232,240' : '214,224,236'},${.96 * sc})`); }
      else { g.addColorStop(0, `rgba(${k ? '226,232,240' : '203,213,225'},${(k ? .86 : .7) * sc})`); g.addColorStop(1, `rgba(148,163,184,${(k ? .8 : .62) * sc})`); }
      return g; };
    line(back, true); cx.fillStyle = P.gb[th]; cx.fill(); if (night) { cx.fillStyle = 'rgba(2,6,23,.4)'; cx.fill(); }
    if (sc > .01) { line(back, true); cx.fillStyle = snowG(gb - V * .14, h, 0); cx.fill(); }
    if (wet > .01) { line(back); cx.strokeStyle = light ? `rgba(30,64,175,${.28 * wet})` : `rgba(147,197,253,${.3 * wet})`; cx.lineWidth = 1.4; cx.stroke(); }
    if (fr > .01 && sc < .5) { line(back); cx.strokeStyle = light ? `rgba(100,116,139,${.55 * fr})` : `rgba(226,232,240,${.45 * fr})`; cx.lineWidth = 1.2; cx.stroke(); }
    // 3. the firs, then the three small broadleaf trees in front of them
    VS = { light, night, sc, sea, big }; nearTrees(VS);
    // 4. the nearer rise of ground covering the trees' feet
    line(front, true); cx.fillStyle = P.gf[th]; cx.fill(); if (night) { cx.fillStyle = 'rgba(2,6,23,.45)'; cx.fill(); }
    if (sea === 'summer' || sea === 'spring') {   // grass tufts along the nearer ground
      cx.strokeStyle = light ? (sea === 'summer' ? 'rgba(34,90,46,.5)' : 'rgba(66,126,60,.45)') : night ? 'rgba(8,30,16,.7)' : 'rgba(30,76,44,.7)'; cx.lineWidth = .9; cx.beginPath();
      for (let x = 3, i = 0; x < w; x += 3 + 5 * pr(i + 3000), i++) { if (nz(x / w, 6.1) < .55) continue; const y = front(x) + 1.5, l = (sea === 'summer' ? 3 : 2.5) + 3 * pr(i + 3100), lean = (pr(i + 3200) - .5) * 3;
        cx.moveTo(x, y); cx.lineTo(x + lean, y - l); cx.moveTo(x + 1.5, y); cx.lineTo(x + 1.5 + lean * .6 + 1.2, y - l * .7); } cx.stroke(); }
    if (sc > .01) { line(front, true); cx.fillStyle = snowG(h - V * .14 - t * .85, h, 1); cx.fill();
      line(front); cx.strokeStyle = light ? `rgba(100,116,139,${.5 * sc})` : `rgba(255,255,255,${.55 * sc})`; cx.lineWidth = 1.2; cx.stroke(); }
    if (wet > .01) { line(front); cx.strokeStyle = light ? `rgba(30,64,175,${.28 * wet})` : `rgba(147,197,253,${.3 * wet})`; cx.lineWidth = 1.4; cx.stroke(); }
    if (fr > .01 && sc < .5) { line(front); cx.strokeStyle = light ? `rgba(100,116,139,${.55 * fr})` : `rgba(226,232,240,${.45 * fr})`; cx.lineWidth = 1.2; cx.stroke(); }
    if (still || light || sc < .3) return;   // white glints on the snow, dark theme only (they don't show on light-theme snow)
    if (Math.random() < .05 && sparks.length < 6) sparks.push({ x:rnd(8, w - 24), d:rnd(2, 6), t:performance.now(), life:rnd(900, 1600) });
    const now = performance.now(); sparks = sparks.filter(q => now - q.t < q.life);
    sparks.forEach(q => { const al = Math.sin(Math.PI * (now - q.t) / q.life) * sc; cx.fillStyle = `rgba(255,255,255,${.9 * al})`; cx.beginPath(); cx.arc(q.x, front(q.x) + q.d, 1.1, 0, TAU); cx.fill(); });
  }
  const stars = Array.from({ length: 36 }, () => ({ x:Math.random(), y:Math.random() * .6, r:.5 + Math.random(), ph:Math.random() * TAU }));
  const PUFFS = [[-60, 8, 34], [-25, -10, 44], [15, -14, 50], [55, 0, 40], [85, 10, 28]];
  /* Moon phase (same maths as astronomy.js drawAstro: ph 0 = new, .5 = full) and the Astronomy card's moon picture (astronomy.js moonSVG:
     phase, seas, shaded edge) turned into an image, rebuilt only when the phase moves by 0.5 %, the size or the screen sharpness changes. */
  // eNow(): the time the sky shows: now, or during a ?eclipse= preview the eclipse's time (eclipses.js eclOff, days ahead)
  const eNow = () => Date.now() + (typeof eclOff === 'function' ? eclOff() * 864e5 : 0);
  const moonPh = () => { const ph = (((eNow() / 864e5 + 2440587.5 - 2451550.1) / 29.530588853) % 1 + 1) % 1; return { ph, ill:(1 - Math.cos(2 * Math.PI * ph)) / 2 }; };
  // A thin crescent is brightened (astronomy.js moonGlowB; owner's request 2026-12-11), in every look; the light theme's daytime moon is drawn as a
  // ghost disc with a brighter picture (dayMoon, 2026-12-14).
  // bMin (light theme by day, 2026-12-14): brighten at least this much at every phase, so a daytime gibbous / full moon is white, not grey-beige; own cache per bMin
  const MI = {};
  function moonPic(r, bMin = 0) {
    if (typeof moonSVG !== 'function') return null;
    // During a lunar eclipse: the Astronomy card's eclipse picture (Earth's shadow, copper red in totality; eclipses.js), rebuilt as the shadow moves
    const { ph, ill } = moonPh(), S = Math.round(r * 100 / 44 * Math.min(devicePixelRatio || 1, 2)), E = typeof eclHero === 'function' ? eclHero() : null, el = E && E.k === 'l';
    const b = el || typeof moonGlowB !== 'function' ? 0 : Math.max(bMin, moonGlowB(ill)), key = (el ? 'e' + E.key : Math.round(ph * 200)) + ',' + S + ',' + b.toFixed(2), m = MI[bMin] || (MI[bMin] = { img:null, key:'' });
    if (key !== m.key) {
      m.key = key; const im = new Image();
      im.onload = () => { if (m.key === key) m.img = im; };
      im.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="${S}" height="${S}">${el ? eclMoonSVG(E) : moonSVG(ph, ill, ph < .5, b).replace('fill-opacity=".9"', 'fill-opacity=".8"')}</svg>`);   // a little earthshine: the dark side is faintly visible on the night sky, not a black disc
    }
    return m.img;
  }
  /* Sun and moon along their real paths (owner's request 2026-12-07, build step 3). skyPos() works out both bodies' height (alt) and compass
     direction (az, from north) every 20 s from astronomy.js (astro(): the sun's noon and declination; moonEq/moonAlt: the moon). skyXY() puts
     a body on the card: x from its direction, facing south in the north (east on the left, so it rises left and sets right) and facing north
     in the south (east on the right), using the right part of the card only (text lives on the left); y from its height (50° and up = top
     of the arc), so it sinks behind the far ground and trees (drawn after it) at the real rise and set times. Without astronomy.js: the old
     fixed corner, night by SKY.night. */
  const POS = { k:'', sun:{ alt:30, az:180, top:50 }, moon:{ alt:-30, az:0, top:50 } };
  function altAz(dec, H) {   // radians in, degrees out (az from north, clockwise)
    const rad = Math.PI / 180, la = LOC.lat * rad, alt = Math.asin(Math.sin(la) * Math.sin(dec) + Math.cos(la) * Math.cos(dec) * Math.cos(H));
    return { alt:alt / rad, az:((Math.atan2(Math.sin(H), Math.cos(H) * Math.sin(la) - Math.tan(dec) * Math.cos(la)) / rad + 180) % 360 + 360) % 360 };
  }
  const posK = () => LOC.lat + ',' + LOC.lon + ',' + Math.floor(eNow() / 2e4);
  function skyPos() {
    POS.k = posK();
    if (typeof astro !== 'function' || typeof moonEq !== 'function') { POS.sun = { alt:SKY.night ? -20 : 30, az:180 }; POS.moon = { alt:SKY.night ? 30 : -30, az:180 }; return; }
    const ms = eNow(), a = astro((ms - Date.now()) / 864e5), rad = Math.PI / 180; POS.sun = altAz(a.dec, (a.cur - a.noon) / 4 * rad);
    const jd = ms / 864e5 + 2440587.5, m = moonEq(jd), top = d => 90 - Math.abs(LOC.lat - d / rad);   // highest point of the day's path (when it crosses the meridian)
    POS.moon = altAz(m.dec, (280.46061837 + 360.98564736629 * (jd - 2451545) + LOC.lon) * rad - m.ra); POS.moon.alt = moonAlt(ms);
    POS.sun.top = top(a.dec); POS.moon.top = top(m.dec);
  }
  const txtGap = (x, y) => OBS.reduce((d, r) => Math.min(d, Math.hypot(Math.max(r[0] - x, 0, x - r[1]), Math.max(r[3] - y, 0, y - r[2]))), 1e9);   // px from (x, y) to the nearest text box
  /* The horizon = the top edge of the far ground (vista's `back` line, gb from the last frame) at x. The ground is see-through, so the sun and
     moon are clipped to the sky above it (skyClip): they really set behind it (owner's report 2026-12-08: the setting sun showed through the
     ground under the trees). */
  const hz = x => (gb || h - V * .3) - V * .2 * nz(x / w, 1.3);
  function skyClip() { cx.beginPath(); cx.moveTo(0, -1); cx.lineTo(w, -1); for (let x = w; x > -4; x -= 4) cx.lineTo(Math.max(0, x), hz(Math.max(0, x))); cx.closePath(); cx.clip(); }
  /* Where a body stands on the card (path redone 2026-12-09, owner's report: at 10:15 in December the sun was pushed aside by the chips into the
     card's right edge, half cut off). x from its compass direction, in the right part of the card, starting right of the big temperature
     and never closer than r + 12 px to the card's edges; y from its height, scaled to TODAY's highest point (top, 15°–50°), so the noon sun or
     the moon at its highest stands at the top of the open sky every day (a Fujisato winter sun only reaches ~26° and hung at chip height all
     day); rise and set times and directions stay real, alt 0 = centre on the far ground line. No more pushing aside: the Now card's chips are
     solid (overlays.css), so the sun and moon simply pass behind them like behind a cloud. Plain text has no background, so skyVis() fades a
     body out while it passes behind a text line (phones, long languages, the first minutes after sunrise). */
  function skyXY(b, r = 20, dx = 0, dy = 0) {   // dx / dy: shift from skyClear (a text line in the way)
    const ph = w < 480, x0 = Math.min(w * .58, Math.max(w * (ph ? .5 : .44), TBR + r + 16)), x1 = w - r - 12, yT = Math.max(h * (ph ? .12 : .16), r + 12);
    const az = LOC.lat < 0 ? (b.az + 180) % 360 : b.az, u = Math.min(1, Math.max(0, (az - 45) / 270)), f = Math.max(-.4, Math.min(1, b.alt / Math.min(50, Math.max(15, b.top || 50))));
    const x = Math.min(x1, Math.max(r + 12, (LOC.lat < 0 ? x1 - u * (x1 - x0) : x0 + u * (x1 - x0)) + dx)), yH = hz(x);
    return [x, yH - (yH - yT) * Math.sign(f) * Math.pow(Math.abs(f), .7) - dy];
  }
  /* A low sun or moon moves out from behind a text line instead of vanishing (owner's report 2026-12-26: on a winter morning the just-risen sun
     stood behind "Sunny · Frost / Feels like …" and skyVis faded it to nothing; it showed for a second until obsUpdate had measured the text).
     First choice: the same height, further along its path (right, or left in the south), to the first spot at least m px clear of plain text
     and 3 radii from the other body (`avoid`: the sun keeps clear of the moon); else (phones: text lines as wide as the card) straight up until
     clear. Eased (SHIFT) so it glides there. Nothing clear = stays put and fades as before. Called once per frame per body. */
  const SHIFT = { sun:[0, 0], moon:[0, 0] };
  function skyClear(b, r, m, key, k, avoid) {
    const dir = LOC.lat < 0 ? -1 : 1, ok = p => skyVis(p[0], p[1], r, m) >= 1 && !(avoid && Math.hypot(p[0] - avoid[0], p[1] - avoid[1]) < r * 3);
    let want = [0, 0];
    if (!ok(skyXY(b, r))) {
      let hit = null;
      for (let d = 4; d <= w * .5 && !hit; d += 4) { const p = skyXY(b, r, d * dir); if (dir > 0 ? p[0] >= w - r - 12 : p[0] <= r + 12) break; if (ok(p)) hit = [d * dir, 0]; }
      for (let d = 4; d <= h * .6 && !hit; d += 4) { const p = skyXY(b, r, 0, d); if (p[1] < r + 8) break; if (ok(p)) hit = [0, d]; }
      if (hit) want = hit;
    }
    const S = SHIFT[key], e = Math.min(1, k * 3);
    for (let i = 0; i < 2; i++) { S[i] += (want[i] - S[i]) * e; if (Math.abs(S[i] - want[i]) < .5) S[i] = want[i]; }
    return skyXY(b, r, S[0], S[1]);
  }
  const skyVis = (x, y, r, m) => Math.min(1, Math.max(0, (OBT.reduce((d, q) => Math.min(d, Math.hypot(Math.max(q[0] - x, 0, x - q[1]), Math.max(q[3] - y, 0, y - q[2]))), 1e9) - r) / m));   // 0 = touching plain text, 1 = at least m px clear of it
  /* The moon's lit part as a path around (0, 0) (as moonSVG draws it: waxing lit on the right; the caller rotates it for the south): the lit
     edge's half circle, then back along the terminator (an ellipse, rx = r·|cos 2π·phase|), bulging towards the lit side before half moon. */
  function litPath(r, ph) {
    const wax = ph < .5, s = wax ? 1 : -1, rx = r * Math.abs(Math.cos(2 * Math.PI * ph)), ill = (1 - Math.cos(2 * Math.PI * ph)) / 2;
    cx.beginPath(); cx.save(); cx.scale(s, 1);
    cx.arc(0, 0, r, -Math.PI / 2, Math.PI / 2, false); cx.ellipse(0, 0, Math.max(.01, rx), r, 0, Math.PI / 2, -Math.PI / 2, ill < .5);
    cx.restore();
  }
  /* Sunrise / sunset colours: a warm glow along the horizon, strongest under the sun as it touches the horizon, from the sun at +10° (gold)
     through 0° (orange-rose) to −9° (violet, fading out); none behind cloud (overcast ×.25, partly ×.75), fog or a storm. Dark scene: added
     with 'screen' (it brightens the navy); light theme: a translucent tint. Drawn before the sun, the trees and the ground. The left text
     shade (#hero::after) sits above the canvas; AA checked with the pixel audit. */
  const DUSK = [[10, 255, 200, 110], [3, 255, 170, 90], [0, 255, 130, 90], [-3, 235, 110, 130], [-6, 170, 100, 180], [-9, 110, 90, 170]];
  function duskGlow(alt, x, light, vis = 1) {   // vis = the sun's skyVis: the dark theme's warm spot is weaker under a sun hidden behind text and when text is within 220 px of it (AA, 2026-12-09)
    let st = alt > 0 ? 1 - alt / 10 : 1 + alt / 9;
    st *= { sunny:1, partly:.75, overcast:.25 }[SKY.kind] * (1 - .7 * Math.min(1, fogA)) * (1 - stormA);
    if (!(st > .01)) return;
    let i = 0; while (i < DUSK.length - 2 && alt < DUSK[i + 1][0]) i++;
    const A = DUSK[i], B = DUSK[i + 1], q = Math.min(1, Math.max(0, (A[0] - alt) / (A[0] - B[0]))), col = [1, 2, 3].map(j => Math.round(A[j] + (B[j] - A[j]) * q)).join(',');
    const yH = h - V * .5, a0 = st * (light ? .42 : .36), a = light ? a0 : a0 * (.5 + .5 * vis) * (.45 + .55 * skyVis(x, yH, 0, 220));
    cx.save(); if (!light) cx.globalCompositeOperation = 'screen';
    let g = cx.createLinearGradient(0, yH, 0, yH - h * .45);
    g.addColorStop(0, `rgba(${col},${a * .5})`); g.addColorStop(1, `rgba(${col},0)`);
    cx.fillStyle = g; cx.fillRect(0, 0, w, yH + 2);
    cx.translate(x, yH); cx.scale(1, .5); const r = w * .7;
    g = cx.createRadialGradient(0, 0, 0, 0, 0, r);
     g.addColorStop(0, `rgba(${col},${a})`); g.addColorStop(.5, `rgba(${col},${a * .4})`); g.addColorStop(1, `rgba(${col},0)`);
    cx.fillStyle = g; cx.fillRect(-r, -r, 2 * r, r + 2);
    cx.restore();
  }
  function size() { const b = box.getBoundingClientRect(), dpr = Math.min(devicePixelRatio || 1, 2); w = b.width; h = b.height; cv.width = w * dpr; cv.height = h * dpr; cx.setTransform(dpr, 0, 0, dpr, 0, 0); V = parseFloat(getComputedStyle(box).getPropertyValue('--vista')) || 40; frostCv = null; obsAt = 0; }
  new ResizeObserver(size).observe(box); size();
  const spawnDrop = init => {
    const t = SKY.type, sn = t === 'snow', z = t === 'frz', sl = t === 'sleet', hl = t === 'hail', fine = SKY.fine, flake = sn || (sl && Math.random() < .45);
    const p = { s:flake, z, h:hl, x:rnd(-60, w + 60), y:init ? rnd(0, h) : -20,
      l:flake ? 0 : hl ? rnd(3, 7) : z ? rnd(7, 17) : fine ? rnd(4, 9) : sl ? rnd(7, 14) : rnd(9, 24),
      v:flake ? (sn ? rnd(22, 50) : rnd(110, 190)) : hl ? rnd(650, 950) : z ? rnd(480, 780) : fine ? rnd(220, 330) : sl ? rnd(300, 480) : rnd(380, 680),
      r:hl ? rnd(1.6, 3.2) : rnd(.8, 2.6), o:(flake ? .4 : z ? .3 : fine ? .1 : hl ? .6 : .14) + Math.random() * .3, ph:rnd(0, TAU), k:rnd(.75, 1.25) };
    // Driven by the wind, much of it enters from the upwind side instead of the top (else that lower corner would stay empty)
    if (!init) { const [vx, vy] = dropV(p), side = Math.abs(vx) * h; if (Math.random() * (side + vy * w) < side) { p.x = vx > 0 ? -20 : w + 20; p.y = rnd(-20, h); } else p.x = rnd(0, w); }
    return p;
  };
  /* Speed of one drop / flake in px/s [across, down] in the wind of this moment (wU mph, sd = which way; owner's request 2027-01-01). Snow is light:
     it drifts in a breeze and flies nearly level from about 20 mph. Rain leans, drizzle more, hail least. */
  const dropV = p => { const u = wU * wC; return p.s ? [sd * 5.5 * Math.pow(u, 1.25) * p.k, p.v * (1 + Math.min(u, 40) * .035)] : [sd * p.v * Math.min(1.2, u / 28) * (p.h ? .5 : SKY.fine ? 1.2 : 1), p.v]; };
  const spawnCloud = mode => ({ x:mode === 'edge' ? (SKY.dir > 0 ? -rnd(120, 220) : w + rnd(120, 220)) : rnd(-.1 * w, 1.1 * w), y:rnd(.02 * h, .55 * h), s:rnd(.8, 1.6) * Math.max(.8, w / 560), v:rnd(5, 14) * (1 + SKY.wind * 1.6), a:mode === 'edge' ? 1 : 0, o:rnd(.55, 1), dying:false });
  const spawnWind = init => ({ d:SKY.dir, x:init ? rnd(0, w) : (SKY.dir > 0 ? -rnd(0, 120) : w + rnd(0, 120)), y:rnd(.08 * h, .92 * h), len:rnd(60, 160) * (SKY.wind === 2 ? 1.4 : 1), v:SKY.wind === 2 ? rnd(420, 720) : rnd(180, 320), amp:rnd(4, 12), ph:rnd(0, TAU), o:rnd(.3, .6) });   // stronger streaks so windy is recognisable (2026-12-03)

  function makeBolt() {                                      // a jagged bolt from the top of the card with a few forks
    let x = rnd(.15 * w, .85 * w), y = 0; const pts = [[x, y]], br = [], endY = rnd(.5, .85) * h;
    while (y < endY) {
      y += rnd(14, 34); x += rnd(-22, 22); pts.push([x, y]);
      if (Math.random() < .18) { let bx = x, by = y; const seg = [[bx, by]]; const d = Math.random() < .5 ? -1 : 1; for (let i = 0; i < 4; i++) { by += rnd(10, 22); bx += rnd(8, 26) * d; seg.push([bx, by]); } br.push(seg); }
    }
    return { pts, br };
  }
  function frame(now) {
    const dt = Math.min(.05, (now - prev) / 1000); prev = now;
    const snap = SKY.snap; SKY.snap = false;   // another place (place-picker.js plSwap): start in its weather instead of easing there from the old place's
    if (snap) { sd = SKY.dir; wM = SKY.mph; wG = SKY.gust; wC = SKY.cross; gA = SKY.snowcm > 0 ? 1 : 0; ps = []; clouds = []; winds = []; bolt = null; }
    cx.clearRect(0, 0, w, h);
    const isWet = SKY.level > 0 && ['rain', 'drizzle', 'sleet', 'frz'].includes(SKY.type) ? 1 : 0, isFr = Math.max(SKY.type === 'frz' ? 1 : 0, SKY.cold ? .8 : 0);
    gA += ((SKY.snowcm > 0 ? 1 : 0) - gA) * Math.min(1, dt * 1.5); wA += (isWet - wA) * (snap ? 1 : Math.min(1, dt * 1.5));
    obsUpdate(now); seaUpdate(now);
    if (rm.matches || !w) { if (w) vista(document.documentElement.classList.contains('light') && !box.classList.contains('nite'), SKY.snowcm > 0 ? 1 : 0, isWet, isFr, true); requestAnimationFrame(frame); return; }
    if (SKY.reset) { ps = []; SKY.reset = false; }
    /* Wind turning (owner's report 2026-12-07: when the wind swung between east and west everything flipped at once): sd follows SKY.dir
       over ~30 s, so clouds, fog banks and petals slow down, stop and drift back the other way; streaks keep their own direction and fade
       out / in with sd; the wind that drives rain and snow (wU) eases too. hero-sky.js adds hysteresis so a wind near due north/south doesn't flip-flop. */
    sd += Math.max(-dt / 15, Math.min(dt / 15, SKY.dir - sd));
    { const q = Math.min(1, dt * .5); wM += (SKY.mph - wM) * q; wG += (SKY.gust - wG) * q; wC += (SKY.cross - wC) * q; }
    const gs = .5 + .5 * Math.sin(now / 1100 + 1.7 * Math.sin(now / 2900)); wU = wM + Math.max(0, wG - wM) * gs * gs;   // comes in gusts: between the average and the gust, every few seconds
    const light = document.documentElement.classList.contains('light') && !box.classList.contains('nite'), sc = Math.max(.6, w / 560), k = snap ? 1 : Math.min(1, dt * 1.5), clear = SKY.kind !== 'overcast';
    /* Solar eclipse going on here (eclipses.js eclHero: coverage obs, the moon's radius kr and offset dx/dy in sun radii, zenith up): the sun's
       glow fades with the share covered (ecf), the dark scene darkens from 75 % covered, stars show near totality (from 97 % the card also
       turns to its night look: hero-sky.js eclDark, so the light theme's dark text never sits on a darkened sky). */
    const E = typeof eclHero === 'function' ? eclHero() : null, es = E && E.k === 's' ? E : null, ecf = es ? 1 - .9 * es.obs : 1;
    if (es && !light && es.obs > .75) { cx.fillStyle = `rgba(4,8,20,${Math.min(.55, (es.obs - .75) / .25 * .55).toFixed(3)})`; cx.fillRect(0, 0, w, h); }

    // Sun / moon / stars ease in and out as conditions change
    if (POS.k !== posK()) skyPos();   // every 20 s of clock time (also right after the computer wakes up), or a new place
    const sA = POS.sun.alt, mA = POS.moon.alt, up = sA > -1.2;   // sun's centre above about −1°: still (partly) over the far ground
    glow += (((up && SKY.kind === 'sunny' ? 1 : up && SKY.kind === 'partly' ? .65 : 0) * (1 - .35 * Math.min(1, hazeA) + .3 * hotA)) - glow) * k;
    moon += ((clear && mA > -1.2 ? (SKY.kind === 'sunny' ? 1 : .6) : 0) - moon) * k;   // the moon is drawn whenever it is up in a clear or partly cloudy sky, by day too (faintly)
    starA += (Math.max(SKY.night && clear ? (SKY.kind === 'sunny' ? 1 : .5) * Math.min(1, Math.max(0, (-sA - 1) / 9)) : 0, es && clear ? .8 * Math.max(0, (es.obs - .97) / .03) : 0) - starA) * k;   // stars come out as the twilight deepens (full from −10°)
    fogA += ((SKY.fog || SKY.blz) - fogA) * k; frzA += ((SKY.type === 'frz' ? 1 : 0) - frzA) * k;
    stormA += (SKY.storm - stormA) * k; hazeA += (SKY.haze - hazeA) * k; hotA += (SKY.hot - hotA) * k; coldA += (SKY.cold - coldA) * k; icyA += ((SKY.icy || 0) - icyA) * k;
    /* Sun and moon discs the same size (owner's question 2026-12-14: in the real sky both are ~0.5° across, which is why the moon can just cover
       the sun in an eclipse; the sun was r 17–18 everywhere, the moon r 22 / 16 on phones): one radius BR from the card's size, 4.2 % of its
       shorter side, 16–22 px (r 22 on desktop/tablet cards, 16 on phones); the sun's disc, rim, ray starts and eclipse bite scale with it (ss),
       its glow and halo don't. */
    // Stars first (2026-12-14): behind the sun's glow, the moon and the clouds; a solar eclipse's moon (the hole below) hides those behind it too
    if (starA > .01) stars.forEach(st => { cx.fillStyle = `rgba(255,255,255,${starA * (.3 + .5 * (.5 + .5 * Math.sin(now / 900 + st.ph))) * (light ? .3 : 1)})`; cx.beginPath(); cx.arc(st.x * w, st.y * h, st.r, 0, TAU); cx.fill(); });
    const BR = Math.round(Math.min(22, Math.max(16, Math.min(w, h) * .042)) * 2) / 2, ss = BR / 18;
    const MP = moon > .01 ? skyClear(POS.moon, BR, 30, 'moon', k) : null, [sx, sy] = skyClear(POS.sun, BR, light ? 34 : 64, 'sun', k, MP), sv = skyVis(sx, sy, BR, light ? 34 : 64), sg = glow * sv, hiS = Math.min(1, Math.max(0, sA) / 15), lowS = 1 - Math.min(1, Math.max(0, sA) / 8), R0 = Math.min(w, h) * .75 * (.65 + .35 * hiS);   // a low sun: smaller glow, warmer colour
    duskGlow(sA, sx, light, sv);
    if (sg > .01 && !light) {
      /* Dark-theme sun (owner's request 2026-12-06: a pale beige disc in a brownish glow looked dim and muddy): drawn with 'screen' so it ADDS
         light instead of laying a translucent tint over the navy card: a wide soft gold glow, a tight bright halo, rays bright near the sun and
         fading out (one radial gradient as the stroke), a white-hot core with a warm rim. Text stays readable: the left shade (#hero::after)
         sits above the canvas. */
      const pulse = 1 + .04 * Math.sin(now / 2500), gw = sg * ecf * (.3 + .7 * hiS) * (.45 + .55 * Math.min(1, txtGap(sx, sy) / 180));   // the wide glow and halo are weaker for a low sun and near the card's text (AA audit 2026-12-07)
      cx.save(); cx.globalCompositeOperation = 'screen';
      let g = cx.createRadialGradient(sx, sy, 0, sx, sy, R0 * pulse);
      g.addColorStop(0, `rgba(255,210,120,${.42 * gw})`); g.addColorStop(.3, `rgba(255,190,100,${.18 * gw})`); g.addColorStop(1, 'rgba(255,170,80,0)');
      cx.fillStyle = g; cx.fillRect(0, 0, w, h); cx.restore();
      behind(() => { skyClip();   // halo, rays and disc only above the ground line and behind the trees (the wide glow above may light the ground, as at a real sunset)
      g = cx.createRadialGradient(sx, sy, 12, sx, sy, 75 * pulse);
      g.addColorStop(0, `rgba(255,244,210,${.75 * gw})`); g.addColorStop(.35, `rgba(255,226,150,${.3 * gw})`); g.addColorStop(1, 'rgba(255,214,120,0)');
      cx.fillStyle = g; cx.beginPath(); cx.arc(sx, sy, 75 * pulse, 0, TAU); cx.fill();
      g = cx.createRadialGradient(sx, sy, 22 * ss, sx, sy, R0 * .62);
      g.addColorStop(0, `rgba(255,236,180,${.34 * gw})`); g.addColorStop(.4, `rgba(255,226,160,${.1 * gw})`); g.addColorStop(1, 'rgba(255,220,150,0)');
      cx.strokeStyle = g; cx.lineWidth = 1.6;
      const rot = now / 70000 * TAU;
      for (let i = 0; i < 12; i++) { const a = rot + i * Math.PI / 6, L = R0 * (i % 2 ? .45 : .62); cx.beginPath(); cx.moveTo(sx + Math.cos(a) * 22 * ss, sy + Math.sin(a) * 22 * ss); cx.lineTo(sx + Math.cos(a) * L, sy + Math.sin(a) * L); cx.stroke(); }   // long and short rays
      cx.fillStyle = `rgba(255,${Math.round(214 - 70 * lowS)},${Math.round(110 - 40 * lowS)},${(.55 + .3 * lowS) * sg})`; cx.beginPath(); cx.arc(sx, sy, 18 * ss, 0, TAU); cx.fill();   // warm rim, orange near the horizon
      cx.fillStyle = `rgba(255,${Math.round(252 - 40 * lowS)},${Math.round(238 - 90 * lowS)},${.97 * sg})`; cx.beginPath(); cx.arc(sx, sy, 15 * ss, 0, TAU); cx.fill();
      }, 'screen');
    } else if (sg > .01) {
      const g = cx.createRadialGradient(sx, sy, 0, sx, sy, R0 * (1 + .04 * Math.sin(now / 2500)));
      g.addColorStop(0, `rgba(255,214,102,${.5 * sg * ecf})`); g.addColorStop(.3, `rgba(255,190,80,${.2 * sg * ecf})`); g.addColorStop(1, 'rgba(255,170,60,0)');
      cx.fillStyle = g; cx.fillRect(0, 0, w, h);
      behind(() => { skyClip();   // rays and disc only above the ground line and behind the trees
      cx.strokeStyle = `rgba(234,179,8,${.22 * sg * ecf})`; cx.lineWidth = 2;
      const rot = now / 70000 * TAU;
      for (let i = 0; i < 12; i++) { const a = rot + i * Math.PI / 6; cx.beginPath(); cx.moveTo(sx + Math.cos(a) * 26 * ss, sy + Math.sin(a) * 26 * ss); cx.lineTo(sx + Math.cos(a) * R0 * .6, sy + Math.sin(a) * R0 * .6); cx.stroke(); }
      cx.fillStyle = `rgba(${Math.round(250 - 6 * lowS)},${Math.round(204 - 70 * lowS)},${Math.round(21 + 30 * lowS)},${.9 * sg})`; cx.beginPath(); cx.arc(sx, sy, 17 * ss, 0, TAU); cx.fill();   // light theme: a golden sun, orange near the horizon
      });
    }
    if (es && sg > .01) {   // sg = the sun's glow, faded while it passes behind a text line (skyVis)
      // The moon in front of the sun: a hole cut through what is drawn so far (the card's own sky shows through), refilled with the darkening
      const R = (light ? 17 : 18) * ss, mx = sx + es.dx * R, my = sy + es.dy * R, tot = es.obs >= .999 && es.kr >= 1;
      if (tot) {   // totality: the pearly corona around the black moon
        behind(() => { const g = cx.createRadialGradient(sx, sy, R * .95, sx, sy, R * 3.4);
        g.addColorStop(0, `rgba(248,250,255,${.9 * sg})`); g.addColorStop(.22, `rgba(220,228,255,${.38 * sg})`); g.addColorStop(1, 'rgba(200,210,255,0)');
        cx.fillStyle = g; cx.beginPath(); cx.arc(sx, sy, R * 3.4, 0, TAU); cx.fill(); }, 'screen');
      }
      behind(() => { cx.fillStyle = '#000'; cx.beginPath(); cx.arc(mx, my, es.kr * R, 0, TAU); cx.fill(); }, 'destination-out');
      if (!light && es.obs > .75) behind(() => { cx.fillStyle = `rgba(4,8,20,${tot ? .9 : Math.min(.55, (es.obs - .75) / .25 * .55).toFixed(3)})`; cx.beginPath(); cx.arc(mx, my, es.kr * R, 0, TAU); cx.fill(); });
    }
    let dayMoon = null;
    if (moon > .01) {
      /* The moon with its real phase (owner's request 2026-12-07; was a plain disc r 13): the Astronomy card's own picture (moonPic), twice the
         old size (disc r 22, 16 on phones), upside down south of the equator; the glow is weaker for a thin crescent. */
      /* Step 3 (2026-12-07): it moves along its real path (skyXY) and is also drawn by day, as in the real sky: then only its lit part, pale
         (day = 1 from the sun at −2°, 0 below −8°: in between the two looks cross-fade; the dark side is gone in a bright twilight sky), no glow. */
      const mr = BR, M = moonPic(mr), { ph, ill } = moonPh(), [mx, my] = MP, day = Math.min(1, Math.max(0, (sA + 8) / 6)), mv = skyVis(mx, my, mr, 30), fade = Math.min(1, ill * 25) * mv;   // fades out within about a day of new moon, when it can't be seen
      if (day < 1) {   // the halo: pale blue, copper and fainter while Earth's umbra covers the moon (eclipses.js)
        const EL = typeof eclHero === 'function' ? eclHero() : null, red = EL && EL.k === 'l' ? EL.f : 0, hc = `${Math.round(190 + 40 * red)},${Math.round(205 - 110 * red)},${Math.round(255 - 180 * red)}`;
        const g = cx.createRadialGradient(mx, my, 0, mx, my, Math.min(w, h) * .38);
        g.addColorStop(0, `rgba(${hc},${(.1 + .22 * ill) * moon * mv * (1 - day) * (1 - .5 * red)})`); g.addColorStop(1, `rgba(${hc},0)`);
        cx.fillStyle = g; cx.fillRect(0, 0, w, h);
      }
      behind(() => { skyClip(); cx.translate(mx, my); if (LOC.lat < 0) cx.rotate(Math.PI);   // sets behind the ground line and the trees like the sun
      if (!M) { cx.globalAlpha = .75 * moon * fade; cx.fillStyle = 'rgb(236,241,255)'; cx.beginPath(); cx.arc(0, 0, mr, 0, TAU); cx.fill(); }   // until the picture has loaded
      else {
        const D = mr * 100 / 44;
        if (day < 1) { cx.globalAlpha = Math.min(1, moon * 1.1) * fade * (1 - day); cx.drawImage(M, -D / 2, -D / 2, D, D); }
        /* Light theme by day (owner's reports 2026-12-12: the plain picture at .7 looked grey, then white with a faint edge was still hard to see,
           washed out by the partly cloudy look's white puffs): the bright picture, opaque, inside a slate edge (a lit path 2 px larger filled
           first, slate-600 at .8), like the Astronomy card's outline; full strength in a partly cloudy sky too (moon eases to .6 there:
           min(1, moon / .6)). It was drawn after the clouds until 2026-12-14; now (owner's request) it passes BEHIND them like the sun. */
        /* Ghost disc (owner's choice 2026-12-14, option E of a comparison; the slate edge round the lit part alone looked like a cut-out sticker and
           hid the phase: a crescent read as a curved line, a half moon as a "D"): the WHOLE disc as a faint slate tint + 1 px outline, like the
           Astronomy card, so the phase reads at a glance; the lit part a brighter picture (moonPic bMin .55: white, not grey-beige) over a pale
           fill that casts a soft shadow (no hard border). shadowBlur is in canvas pixels, hence × dpr. */
        if (day > 0 && light) { const M2 = moonPic(mr, .55) || M, dpr = Math.min(devicePixelRatio || 1, 2); dayMoon = () => {
          cx.save(); skyClip(); cx.translate(mx, my); if (LOC.lat < 0) cx.rotate(Math.PI); cx.globalAlpha = Math.min(1, moon / .6) * fade * day;
          cx.fillStyle = 'rgba(51,65,85,.16)'; cx.beginPath(); cx.arc(0, 0, mr, 0, TAU); cx.fill();
          cx.strokeStyle = 'rgba(71,85,105,.55)'; cx.lineWidth = 1; cx.beginPath(); cx.arc(0, 0, mr - .5, 0, TAU); cx.stroke();
          cx.save(); cx.shadowColor = 'rgba(30,41,59,.55)'; cx.shadowBlur = 3 * dpr; cx.shadowOffsetY = .5 * dpr; cx.fillStyle = '#fbfaf5'; litPath(mr, ph); cx.fill(); cx.restore();
          litPath(mr, ph); cx.clip(); cx.drawImage(M2, -D / 2, -D / 2, D, D); cx.restore(); }; }
        else if (day > 0) { cx.globalAlpha = moon * fade * day * .55; litPath(mr, ph); cx.clip(); cx.drawImage(M, -D / 2, -D / 2, D, D); }
      }
      });
    }
    /* Shooting stars (owner's request 2026-12-06): while a meteor shower is active at the place shown (astronomy.js meteorInfo, checked once a
       minute), on clear nights in the dark theme: a brief white streak now and then, more often for stronger showers (every ~6–90 s; real rates
       are lower, but on a small card a real rate would hardly ever show one). Not with reduced motion (frame returns early). */
    if (now - metAt > 6e4) { metAt = now; try { const M = typeof meteorInfo === 'function' ? meteorInfo() : null; metRate = M && M.act ? M.rate : 0; } catch (e) { metRate = 0; } }
    if (!light && starA > .3 && metRate >= 3 && w) {
      if (Math.random() < dt * Math.min(1 / 6, Math.max(1 / 90, metRate / 900))) { const dir = Math.random() < .5 ? -1 : 1; mets.push({ x:rnd(.15, .95) * w, y:rnd(.03, .4) * h, vx:dir * rnd(260, 420), vy:rnd(120, 220), t:0, life:rnd(.5, .9), len:rnd(50, 110) }); }
      mets = mets.filter(m => (m.t += dt) < m.life);
      for (const m of mets) {
        const q = m.t / m.life, a = Math.sin(Math.PI * q) * starA, hx = m.x + m.vx * m.t, hy = m.y + m.vy * m.t, sp = Math.hypot(m.vx, m.vy), tx = hx - m.vx / sp * m.len, ty = hy - m.vy / sp * m.len;
        const g = cx.createLinearGradient(hx, hy, tx, ty); g.addColorStop(0, `rgba(255,255,255,${(.9 * a).toFixed(3)})`); g.addColorStop(1, 'rgba(200,220,255,0)');
        cx.strokeStyle = g; cx.lineWidth = 1.6; cx.lineCap = 'round'; cx.beginPath(); cx.moveTo(hx, hy); cx.lineTo(tx, ty); cx.stroke();
      }
    } else mets = [];

    if (dayMoon) behind(dayMoon);   // the light theme's daytime moon: behind the clouds, like the sun (owner's request 2026-12-14)

    // Drifting clouds (partly = a few, overcast = a blanket)
    const ct = Math.round({ sunny:0, partly:3, overcast:6 }[SKY.kind] * Math.max(.7, sc) * (1 + .5 * stormA));
    let alive = clouds.filter(c => !c.dying).length;
    while (alive < ct) { clouds.push(spawnCloud('rand')); alive++; if (snap) clouds[clouds.length - 1].a = 1; }
    for (const c of clouds) if (!c.dying && alive > ct) { c.dying = true; alive--; }
    clouds = clouds.filter(c => !(c.dying && c.a <= 0));
    const ccol = stormA > .3 ? (light ? '50,60,80' : '100,112,140') : light ? '90,105,130' : SKY.night ? '150,165,200' : '225,232,245';
    for (const c of clouds) {
      c.a = Math.max(0, Math.min(1, c.a + (c.dying ? -1 : 1) * dt * .4)); c.x += c.v * dt * sd;
      if (c.x > w + 260 || c.x < -260) Object.assign(c, spawnCloud('edge'), { dying:c.dying, a:c.dying ? c.a : 1 });
      const base = (SKY.kind === 'overcast' ? .17 + SKY.level * .02 : .13) * c.o * c.a * (SKY.night ? .7 : 1) * (1 + .7 * stormA);
      /* Light theme (owner's report 2026-12-03: clouds hardly visible): on the light sky gradient, clouds are WHITE puffs with a soft
         grey-blue shade underneath, like real clouds against a blue sky; storm clouds stay dark but stronger. Dark theme unchanged. */
      const lw = light && stormA <= .3;
      for (const [dx, dy, r] of PUFFS) {
        const px = c.x + dx * c.s, py = c.y + dy * c.s, rr = r * c.s;
        if (lw) {
          const sh = cx.createRadialGradient(px, py + rr * .22, 0, px, py + rr * .22, rr);
          sh.addColorStop(0, `rgba(100,116,139,${Math.min(.3, base * 1.1)})`); sh.addColorStop(1, 'rgba(100,116,139,0)'); cx.fillStyle = sh; cx.fillRect(px - rr, py - rr * .78, rr * 2, rr * 2);
        }
        const g = cx.createRadialGradient(px, py, 0, px, py, rr), col = lw ? '255,255,255' : light ? '80,92,112' : ccol, a = lw ? Math.min(.9, base * 4.6) : light ? Math.min(.26, base * 1) : base;   // light storm clouds: soft enough that the dark title text over them stays readable
        g.addColorStop(0, `rgba(${col},${a})`); g.addColorStop(1, `rgba(${col},0)`); cx.fillStyle = g; cx.fillRect(px - rr, py - rr, rr * 2, rr * 2);
      }
    }

    // Haze / dust: a warm tan veil, heavier at the horizon
    if (hazeA > .01) {
      const h1 = Math.min(1, hazeA), h2 = Math.max(0, hazeA - 1), hc = light ? '175,135,80' : '205,170,110', g = cx.createLinearGradient(0, 0, 0, h);
      g.addColorStop(0, `rgba(${hc},${.05 * h1 + .07 * h2})`); g.addColorStop(1, `rgba(${hc},${.14 * h1 + .16 * h2})`); cx.fillStyle = g; cx.fillRect(0, 0, w, h);
    }
    // Heat: warm glow from below and wavering heat-haze lines
    if (hotA > .01) {
      const g = cx.createLinearGradient(0, h, 0, h * .3); g.addColorStop(0, `rgba(255,150,60,${.16 * hotA})`); g.addColorStop(1, 'rgba(255,150,60,0)'); cx.fillStyle = g; cx.fillRect(0, 0, w, h);
      cx.lineWidth = 7;
      for (let i = 0; i < 6; i++) {
        const y0 = h * (.45 + i * .1), ph = i * 1.7; cx.strokeStyle = `rgba(255,190,110,${.07 * hotA})`; cx.beginPath();
        for (let x = 0; x <= w; x += 12) { const y = y0 + Math.sin(x / 38 + now / 600 + ph) * 3.5; if (x) cx.lineTo(x, y); else cx.moveTo(x, y); }
        cx.stroke();
      }
    }
    // Fog: a veil that pools toward the bottom plus slow drifting banks (fog = 7 banks, dense fog = 12 and a heavier veil)
    if (fogA > .01) {
      const f1 = Math.min(1, fogA), f2 = Math.max(0, fogA - 1), fc = light ? '120,132,150' : '150,162,180';
      const g = cx.createLinearGradient(0, 0, 0, h);
      g.addColorStop(0, `rgba(${fc},${.04 * f1 + .08 * f2})`); g.addColorStop(1, `rgba(${fc},${.14 * f1 + .22 * f2})`);
      cx.fillStyle = g; cx.fillRect(0, 0, w, h);
      while (banks.length < 12) banks.push({ x:rnd(-.2 * w, 1.2 * w), y:rnd(.3 * h, 1.02 * h), rx:rnd(.35, .7) * Math.max(w, 300), ry:rnd(.1, .2) * Math.max(h, 300), v:rnd(4, 12), o:rnd(.6, 1), ph:rnd(0, TAU) });
      banks.forEach((b, i) => {
        const wgt = i < 7 ? f1 : f2; if (wgt < .01) return;
        b.x += b.v * dt * sd * (1 + SKY.wind);
        if (b.x - b.rx > w) b.x = -b.rx; else if (b.x + b.rx < 0) b.x = w + b.rx;
        const a = (i < 7 ? .16 : .2) * b.o * wgt * (light ? 1 : i < 7 ? .6 : .45),   // dark theme: softer banks so the light text keeps ≥ 4.5:1 in dense fog (2026-12-03)
        yy = b.y + Math.sin(now / 4000 + b.ph) * 6;
        cx.save(); cx.translate(b.x, yy); cx.scale(1, b.ry / b.rx);
        const gg = cx.createRadialGradient(0, 0, 0, 0, 0, b.rx); gg.addColorStop(0, `rgba(${fc},${a})`); gg.addColorStop(1, `rgba(${fc},0)`);
        cx.fillStyle = gg; cx.beginPath(); cx.arc(0, 0, b.rx, 0, TAU); cx.fill(); cx.restore();
      });
    }

    // Wind streaks: curved, fading lines blowing the way the wind is going
    const wt = Math.round([0, 7, 16][SKY.wind] * sc), wc = light ? '51,65,85' : '226,236,250';   // windy streaks were hard to see (owner, 2026-12-03)
    if (winds.length < wt && Math.random() < .3) winds.push(spawnWind(winds.length < 3));
    if (winds.length > wt) winds.splice(0, 1);
    winds.forEach((q, i) => {
      q.x += q.d * q.v * dt;
      const fa = Math.max(0, sd * q.d), hx = q.x, tx = hx - q.d * q.len, wob = Math.sin(now / 700 + q.ph) * q.amp, g = cx.createLinearGradient(tx, 0, hx, 0);   // fa: fades while the wind turns
      g.addColorStop(0, `rgba(${wc},0)`); g.addColorStop(1, `rgba(${wc},${(q.o * fa).toFixed(3)})`);
      cx.strokeStyle = g; cx.lineWidth = light ? 1.6 : 1.5; cx.beginPath(); cx.moveTo(tx, q.y + wob); cx.quadraticCurveTo((tx + hx) / 2, q.y - wob * 1.3, hx, q.y); cx.stroke();
      if ((q.d > 0 && tx > w + 20) || (q.d < 0 && tx < -20) || (q.d !== SKY.dir && fa < .02)) winds[i] = spawnWind(false);
    });

    // Rain / snow (light theme: deeper colours and a third stronger, to show on the light sky gradient)
    const target = SKY.level ? Math.round([0, 40, 100, 210][SKY.level] * Math.max(.5, w * h / 150000) * (SKY.type === 'snow' ? 1 + .9 * Math.min(1, (wM + wG) / 60) : SKY.type === 'frz' ? .8 : SKY.type === 'hail' ? .7 : SKY.fine ? 1.5 : 1)) : 0;
    while (ps.length < (snap ? target : Math.min(target, ps.length + 2))) ps.push(spawnDrop(snap || ps.length < 5));   // another place: spread over the whole card at once
    if (ps.length > target) ps.splice(0, Math.min(3, ps.length - target));
    ps.forEach((p, i) => {
      const [vx, vy] = dropV(p); p.x += vx * dt; p.y += vy * dt;
      if (p.s) {
        p.x += Math.sin(now / 1000 * 1.2 + p.ph) * 14 * dt; p.y += Math.sin(now / 420 + p.ph) * Math.min(45, wU * 1.6) * dt;   // flutter; whirls in strong wind
        const L = Math.min(16, (Math.hypot(vx, vy) - 110) * .045);     // a fast flake is seen as a short streak
        if (L > 1) {
          const q = L / Math.hypot(vx, vy), line = (c, lw) => { cx.strokeStyle = c; cx.lineWidth = lw; cx.beginPath(); cx.moveTo(p.x, p.y); cx.lineTo(p.x - vx * q, p.y - vy * q); cx.stroke(); }, d = p.r * 1.7, al = p.o * (1 - .35 * L / 16);   // and, like a blurred one, fainter: the text stays readable
          cx.lineCap = 'round'; if (light) line(`rgba(71,85,105,${Math.min(.7, al * .9)})`, d + 1.4); line(`rgba(255,255,255,${light ? Math.min(1, al * 1.6) : al})`, d); cx.lineCap = 'butt';
        } else { cx.fillStyle = `rgba(255,255,255,${light ? Math.min(1, p.o * 1.6) : p.o})`; cx.beginPath(); cx.arc(p.x, p.y, p.r * (light ? 1.15 : 1), 0, TAU); cx.fill(); if (light) { cx.strokeStyle = `rgba(71,85,105,${Math.min(.7, p.o * .9)})`; cx.lineWidth = .8; cx.stroke(); } } }
      else { const sl = vx / vy; cx.strokeStyle = `rgba(${(p.z || p.h) ? (light ? '60,140,205' : '215,242,255') : (light ? '30,75,145' : '190,218,255')},${light ? Math.min(1, p.o * 1.35) : p.o})`; cx.lineWidth = (p.z || p.h) ? 1.5 : 1.1; cx.beginPath(); cx.moveTo(p.x, p.y); cx.lineTo(p.x - sl * p.l, p.y - p.l); cx.stroke(); if (p.z || p.h) { cx.fillStyle = `rgba(${light ? '60,140,205' : '255,255,255'},${Math.min(1, p.o + .25)})`; cx.beginPath(); cx.arc(p.x, p.y, p.h ? p.r : 1.5, 0, TAU); cx.fill(); } }
      if (p.y > h + 20 || p.x > w + 80 || p.x < -80) ps[i] = spawnDrop(false);
    });
    vista(light, gA, wA, Math.max(frzA, .8 * coldA), false);   // the landscape strip, in front of the falling rain and snow
    seasonLife(dt, now, light);   // petals / leaves / fireflies (not with reduced motion: the early return above skips them)
    /* Fog in front of the landscape (owner's request 2026-12-06: the trees stood crisp in front of the fog): a veil from the tops of the tallest
       firs down to the ground, heaviest at their feet, plus low wisps drifting along the ground with the first fog banks. Dense fog veils more. */
    if (fogA > .01) {
      const f1 = Math.min(1, fogA), f2 = Math.max(0, fogA - 1), fc = light ? '205,213,225' : '150,162,180', top = Math.max(gb - (w >= 480 ? Math.min(h * .45, 150) : V * 2.1) * 1.12, Math.min(gb - V * .5, freeTop(0, w)));   // starts under the lowest text (dense fog: AA)
      const va = (light ? .44 : .27) * f1 + (light ? .24 : .08) * f2;
      /* The veil's shape (alpha 0..1) is drawn once per size / theme / ground line into an off-screen canvas: vertical = clear at the fir tops,
         heaviest at their feet; horizontal = thinner on the left, where the text is (dense fog failed AA behind "Feels like…" on a 620 px card),
         full from the trees (≥ .7 w). Then drawn with globalAlpha = strength. */
      const vk = [w, h, Math.round(top), Math.round(gb), light].join();
      if (fogVk !== vk) {
        fogVk = vk; fogV = fogV || document.createElement('canvas'); fogV.width = Math.max(1, Math.round(w)); fogV.height = Math.max(1, Math.round(h));
        const vx = fogV.getContext('2d'), g = vx.createLinearGradient(0, top, 0, gb);
        g.addColorStop(0, `rgba(${fc},0)`); g.addColorStop(.15, `rgba(${fc},.35)`); g.addColorStop(.55, `rgba(${fc},.75)`); g.addColorStop(.85, `rgba(${fc},1)`); g.addColorStop(1, `rgba(${fc},1)`);
        vx.clearRect(0, 0, w, h); vx.fillStyle = g; vx.fillRect(0, top, w, gb - top); vx.fillStyle = `rgb(${fc})`; vx.fillRect(0, gb, w, h - gb);   // full down to the card's bottom edge
        const m = vx.createLinearGradient(0, 0, w, 0); m.addColorStop(0, 'rgba(0,0,0,.25)'); m.addColorStop(.42, 'rgba(0,0,0,.25)'); m.addColorStop(.7, '#000'); m.addColorStop(1, '#000');
        vx.globalCompositeOperation = 'destination-in'; vx.fillStyle = m; vx.fillRect(0, 0, w, gb); vx.globalCompositeOperation = 'source-over';
      }
      cx.globalAlpha = Math.min(1, va); cx.drawImage(fogV, 0, 0, w, h); cx.globalAlpha = 1;
      // Ground haze (owner's report 2026-12-06: the fog stopped above the ground, the bottom strip and tree bases stayed sharp): fog is thickest at
      // ground level, so an extra layer from the tree bases to the bottom edge; no text sits there, so it may be stronger than the veil
      const gh = cx.createLinearGradient(0, gb - V * .6, 0, h), ga = ((light ? .3 : .2) * f1 + (light ? .15 : .1) * f2).toFixed(3);
      gh.addColorStop(0, `rgba(${fc},0)`); gh.addColorStop(.45, `rgba(${fc},${ga})`); gh.addColorStop(1, `rgba(${fc},${Math.min(.75, ga * 1.9).toFixed(3)})`);   // thickest along the bottom edge, over the nearest ground
      cx.fillStyle = gh; cx.fillRect(0, gb - V * .6, w, h - gb + V * .6);
      for (let i = 0; i < 3 && i < banks.length; i++) {
        const b = banks[i], rx = Math.max(w * .3, 160), yy = gb - V * .25 + Math.sin(now / 5000 + b.ph) * 4;
        cx.save(); cx.translate(b.x, yy); cx.scale(1, V * .5 / rx);
        const gg = cx.createRadialGradient(0, 0, 0, 0, 0, rx); gg.addColorStop(0, `rgba(${fc},${(.22 * f1 * b.o).toFixed(3)})`); gg.addColorStop(1, `rgba(${fc},0)`);
        cx.fillStyle = gg; cx.beginPath(); cx.arc(0, 0, rx, 0, TAU); cx.fill(); cx.restore();
      }
    }
    const fz = Math.max(frzA, icyA);
    if (fz > .05) { if (!frostCv || frostLt !== light) frostBuild(light); cx.save(); cx.globalAlpha = Math.min(1, fz) * (light ? .45 : .32); cx.drawImage(frostCv, 0, 0, w, h); cx.restore(); }   // light theme: blue-grey ice lines
    // Thunderstorm: flashes of sheet lightning and, most times, a jagged bolt
    if (stormA > .5 && now > nextFlash) { flashT = now; bolt = Math.random() < .65 ? makeBolt() : null; nextFlash = now + rnd(2500, 8000); }
    const fa = now - flashT;
    if (fa < 520 && stormA > .3) {
      const pulse = q => q < 0 ? 0 : Math.max(0, 1 - q / 380), a = Math.max(pulse(fa), .7 * pulse(fa - 140)) * stormA;
      cx.fillStyle = `rgba(${light ? '255,255,255' : '255,248,225'},${(.34 * a).toFixed(3)})`; cx.fillRect(0, 0, w, h);   // sheet lightning: a warm white flash
      if (bolt) {
        /* The bolt (owner, 2026-12-03: blue looked odd): a yellow-white core with a warm amber glow in both themes; in the light theme a dark
           amber edge under the core keeps it standing out on the pale violet storm sky. Drawn twice: the edge / glow, then the core. */
        const al = Math.min(1, a * 1.4).toFixed(3), trace = pts => { cx.beginPath(); pts.forEach((q, i) => { if (i) cx.lineTo(q[0], q[1]); else cx.moveTo(q[0], q[1]); }); cx.stroke(); };
        cx.save(); cx.lineJoin = 'round'; cx.lineCap = 'round';
        cx.shadowColor = light ? 'rgba(245,158,11,.9)' : 'rgba(251,191,36,1)'; cx.shadowBlur = light ? 12 : 16;
        cx.strokeStyle = light ? `rgba(146,64,14,${al})` : `rgba(251,191,36,${(al * .9).toFixed(3)})`;
        cx.lineWidth = light ? 4.2 : 4; trace(bolt.pts); cx.lineWidth = light ? 2.6 : 2.4; bolt.br.forEach(trace);
        cx.shadowBlur = 0; cx.strokeStyle = `rgba(${light ? '254,240,138' : '255,251,235'},${al})`;
        cx.lineWidth = 1.8; trace(bolt.pts); cx.lineWidth = 1; bolt.br.forEach(trace); cx.restore();
      }
    }
    // Freezing rain: icy blue frost creeping in from the edges, and little sparkles where the glaze catches the light
    const fr = Math.max(frzA, .55 * coldA);   // cold clear weather gets a lighter version of the same frost
    if (fr > .01) {
      const r2 = Math.hypot(w, h) / 2, g = cx.createRadialGradient(w / 2, h / 2, r2 * .45, w / 2, h / 2, r2);
      g.addColorStop(0, 'rgba(170,220,255,0)'); g.addColorStop(1, `rgba(${light ? '80,150,210' : '175,225,255'},${.28 * fr})`);
      cx.fillStyle = g; cx.fillRect(0, 0, w, h);
      if (fr > .3 && Math.random() < dt * 6 && glints.length < 14) glints.push({ x:rnd(0, w), y:rnd(0, h), t:now, life:rnd(700, 1300), s:rnd(3, 7) });
    }
    glints = glints.filter(q => now - q.t < q.life);
    glints.forEach(q => {
      const a = Math.sin(Math.PI * (now - q.t) / q.life) * Math.max(.4, fr); cx.strokeStyle = `rgba(${light ? '60,130,190' : '235,248,255'},${(.9 * a).toFixed(2)})`; cx.lineWidth = 1;
      cx.beginPath(); cx.moveTo(q.x - q.s, q.y); cx.lineTo(q.x + q.s, q.y); cx.moveTo(q.x, q.y - q.s); cx.lineTo(q.x, q.y + q.s); cx.stroke();
    });
    requestAnimationFrame(frame);
  }
  requestAnimationFrame(frame);
})();

