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
      widgets/hero-sky.js: SKY (SKY.snowcm = snow on the ground in cm, set by widgets/snow.js)
   DOM IDs TOUCHED: pcv
   ============================================================================= */
(function () {
  const cv = $('pcv'), cx = cv.getContext('2d'), box = cv.parentElement, rm = matchMedia('(prefers-reduced-motion: reduce)');
  let w = 0, h = 0, ps = [], clouds = [], winds = [], prev = performance.now(), glow = 0, moon = 0, starA = 0, lastDir = 1, fogA = 0, frzA = 0, banks = [], glints = [], stormA = 0, hazeA = 0, hotA = 0, coldA = 0, bolt = null, flashT = -1e9, nextFlash = 0;
  const rnd = (a, b) => a + Math.random() * (b - a), TAU = Math.PI * 2;
  /* Snow on the ground (2026-12-05, JMA depth via widgets/snow.js): soft drifts along the bottom of the card. Height grows with the
     depth but slowly (square root) and never passes 10 % of the card, so the High / Low chips stay readable. Dark theme: a faint pale
     band (low opacity, so light text over it keeps its contrast); light theme: white snow with a slate edge. Drawn also with reduced
     motion (it doesn't move). gA eases it in and out. */
  let gA = 0;
  const ground = (light, a) => {
    if (a < .01) return;
    const dep = SKY.snowcm || 0, gh = Math.min(h * .1, 5 + Math.sqrt(Math.max(dep, 1)) * 3.5) * a, top = x => h - gh * (.78 + .14 * Math.sin(x / w * TAU * 1.3 + .7) + .08 * Math.sin(x / w * TAU * 3.1 + 2.1));
    cx.beginPath(); cx.moveTo(0, h); for (let x = 0; x <= w + 8; x += 8) cx.lineTo(x, top(x)); cx.lineTo(w, h); cx.closePath();
    const g = cx.createLinearGradient(0, h - gh, 0, h);
    if (light) { g.addColorStop(0, `rgba(255,255,255,${.95 * a})`); g.addColorStop(1, `rgba(241,245,249,${.95 * a})`); } else { g.addColorStop(0, `rgba(226,236,248,${.16 * a})`); g.addColorStop(1, `rgba(226,236,248,${.07 * a})`); }
    cx.fillStyle = g; cx.fill();
    cx.beginPath(); for (let x = 0; x <= w + 8; x += 8) x ? cx.lineTo(x, top(x)) : cx.moveTo(x, top(x));
    cx.strokeStyle = light ? `rgba(100,116,139,${.55 * a})` : `rgba(241,245,249,${.3 * a})`; cx.lineWidth = 1.2; cx.stroke();
  };
  const stars = Array.from({ length: 36 }, () => ({ x:Math.random(), y:Math.random() * .6, r:.5 + Math.random(), ph:Math.random() * TAU }));
  const PUFFS = [[-60, 8, 34], [-25, -10, 44], [15, -14, 50], [55, 0, 40], [85, 10, 28]];
  function size() { const b = box.getBoundingClientRect(), dpr = Math.min(devicePixelRatio || 1, 2); w = b.width; h = b.height; cv.width = w * dpr; cv.height = h * dpr; cx.setTransform(dpr, 0, 0, dpr, 0, 0); }
  new ResizeObserver(size).observe(box); size();
  const spawnDrop = init => {
    const t = SKY.type, sn = t === 'snow', z = t === 'frz', sl = t === 'sleet', hl = t === 'hail', fine = SKY.fine, flake = sn || (sl && Math.random() < .45), blow = sn ? 1 + SKY.wind * .8 : 1;
    return { s:flake, z, h:hl, x:rnd(-60, w + 60), y:init ? rnd(0, h) : -20,
      l:flake ? 0 : hl ? rnd(3, 7) : z ? rnd(7, 17) : fine ? rnd(4, 9) : sl ? rnd(7, 14) : rnd(9, 24),
      v:flake ? (sn ? rnd(22, 50) * blow : rnd(110, 190)) : hl ? rnd(650, 950) : z ? rnd(480, 780) : fine ? rnd(220, 330) : sl ? rnd(300, 480) : rnd(380, 680),
      r:hl ? rnd(1.6, 3.2) : rnd(.8, 2.6), o:(flake ? .4 : z ? .3 : fine ? .1 : hl ? .6 : .14) + Math.random() * .3, ph:rnd(0, TAU) };
  };
  const spawnCloud = mode => ({ x:mode === 'edge' ? (SKY.dir > 0 ? -rnd(120, 220) : w + rnd(120, 220)) : rnd(-.1 * w, 1.1 * w), y:rnd(.02 * h, .55 * h), s:rnd(.8, 1.6) * Math.max(.8, w / 560), v:rnd(5, 14) * (1 + SKY.wind * 1.6), a:mode === 'edge' ? 1 : 0, o:rnd(.55, 1), dying:false });
  const spawnWind = init => ({ x:init ? rnd(0, w) : (SKY.dir > 0 ? -rnd(0, 120) : w + rnd(0, 120)), y:rnd(.08 * h, .92 * h), len:rnd(60, 160) * (SKY.wind === 2 ? 1.4 : 1), v:SKY.wind === 2 ? rnd(420, 720) : rnd(180, 320), amp:rnd(4, 12), ph:rnd(0, TAU), o:rnd(.3, .6) });   // stronger streaks so windy is recognisable (2026-12-03)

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
    cx.clearRect(0, 0, w, h);
    gA += ((SKY.snowcm > 0 ? 1 : 0) - gA) * Math.min(1, dt * 1.5);
    if (rm.matches || !w) { if (w) ground(document.documentElement.classList.contains('light'), SKY.snowcm > 0 ? 1 : 0); requestAnimationFrame(frame); return; }
    if (SKY.reset) { ps = []; SKY.reset = false; }
    if (lastDir !== SKY.dir) { winds = []; lastDir = SKY.dir; }
    const light = document.documentElement.classList.contains('light'), sc = Math.max(.6, w / 560), k = Math.min(1, dt * 1.5), clear = SKY.kind !== 'overcast';

    // Sun / moon / stars ease in and out as conditions change
    glow += (((!SKY.night && SKY.kind === 'sunny' ? 1 : !SKY.night && SKY.kind === 'partly' ? .65 : 0) * (1 - .35 * Math.min(1, hazeA) + .3 * hotA)) - glow) * k;
    moon += ((SKY.night && clear ? (SKY.kind === 'sunny' ? 1 : .6) : 0) - moon) * k;
    starA += ((SKY.night && clear ? (SKY.kind === 'sunny' ? 1 : .5) : 0) - starA) * k;
    fogA += ((SKY.fog || SKY.blz) - fogA) * k; frzA += ((SKY.type === 'frz' ? 1 : 0) - frzA) * k;
    stormA += (SKY.storm - stormA) * k; hazeA += (SKY.haze - hazeA) * k; hotA += (SKY.hot - hotA) * k; coldA += (SKY.cold - coldA) * k;
    const sx = w * .8, sy = h * .2, R0 = Math.min(w, h) * .75;
    if (glow > .01) {
      const g = cx.createRadialGradient(sx, sy, 0, sx, sy, R0 * (1 + .04 * Math.sin(now / 2500)));
      g.addColorStop(0, `rgba(255,214,102,${.5 * glow})`); g.addColorStop(.3, `rgba(255,190,80,${.2 * glow})`); g.addColorStop(1, 'rgba(255,170,60,0)');
      cx.fillStyle = g; cx.fillRect(0, 0, w, h);
      cx.strokeStyle = light ? `rgba(234,179,8,${.22 * glow})` : `rgba(255,225,150,${.07 * glow})`; cx.lineWidth = 2;
      const rot = now / 70000 * TAU;
      for (let i = 0; i < 12; i++) { const a = rot + i * Math.PI / 6; cx.beginPath(); cx.moveTo(sx + Math.cos(a) * 26, sy + Math.sin(a) * 26); cx.lineTo(sx + Math.cos(a) * R0 * .6, sy + Math.sin(a) * R0 * .6); cx.stroke(); }
      cx.fillStyle = light ? `rgba(250,204,21,${.9 * glow})` : `rgba(255,238,175,${.55 * glow})`; cx.beginPath(); cx.arc(sx, sy, light ? 17 : 15, 0, TAU); cx.fill();   // light theme: a golden sun, not a pale disc
    }
    if (moon > .01) {
      const g = cx.createRadialGradient(sx, sy, 0, sx, sy, R0 * .5);
      g.addColorStop(0, `rgba(190,205,255,${.3 * moon})`); g.addColorStop(1, 'rgba(190,205,255,0)');
      cx.fillStyle = g; cx.fillRect(0, 0, w, h);
      cx.fillStyle = `rgba(236,241,255,${.75 * moon})`; cx.beginPath(); cx.arc(sx, sy, 13, 0, TAU); cx.fill();
    }
    if (starA > .01) stars.forEach(st => { cx.fillStyle = `rgba(255,255,255,${starA * (.3 + .5 * (.5 + .5 * Math.sin(now / 900 + st.ph))) * (light ? .3 : 1)})`; cx.beginPath(); cx.arc(st.x * w, st.y * h, st.r, 0, TAU); cx.fill(); });

    // Drifting clouds (partly = a few, overcast = a blanket)
    const ct = Math.round({ sunny:0, partly:3, overcast:6 }[SKY.kind] * Math.max(.7, sc) * (1 + .5 * stormA));
    let alive = clouds.filter(c => !c.dying).length;
    while (alive < ct) { clouds.push(spawnCloud('rand')); alive++; }
    for (const c of clouds) if (!c.dying && alive > ct) { c.dying = true; alive--; }
    clouds = clouds.filter(c => !(c.dying && c.a <= 0));
    const ccol = stormA > .3 ? (light ? '50,60,80' : '100,112,140') : light ? '90,105,130' : SKY.night ? '150,165,200' : '225,232,245';
    for (const c of clouds) {
      c.a = Math.max(0, Math.min(1, c.a + (c.dying ? -1 : 1) * dt * .4)); c.x += c.v * dt * SKY.dir;
      if ((SKY.dir > 0 && c.x > w + 260) || (SKY.dir < 0 && c.x < -260)) Object.assign(c, spawnCloud('edge'), { dying:c.dying, a:c.dying ? c.a : 1 });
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
        b.x += b.v * dt * SKY.dir * (1 + SKY.wind);
        if (SKY.dir > 0 && b.x - b.rx > w) b.x = -b.rx; else if (SKY.dir < 0 && b.x + b.rx < 0) b.x = w + b.rx;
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
      q.x += SKY.dir * q.v * dt;
      const hx = q.x, tx = hx - SKY.dir * q.len, wob = Math.sin(now / 700 + q.ph) * q.amp, g = cx.createLinearGradient(tx, 0, hx, 0);
      g.addColorStop(0, `rgba(${wc},0)`); g.addColorStop(1, `rgba(${wc},${q.o})`);
      cx.strokeStyle = g; cx.lineWidth = light ? 1.6 : 1.5; cx.beginPath(); cx.moveTo(tx, q.y + wob); cx.quadraticCurveTo((tx + hx) / 2, q.y - wob * 1.3, hx, q.y); cx.stroke();
      if ((SKY.dir > 0 && tx > w + 20) || (SKY.dir < 0 && tx < -20)) winds[i] = spawnWind(false);
    });

    // Rain / snow (light theme: deeper colours and a third stronger, to show on the light sky gradient)
    const target = SKY.level ? Math.round([0, 40, 100, 210][SKY.level] * Math.max(.5, w * h / 150000) * (SKY.type === 'snow' ? .6 * (1 + SKY.wind * .45) : SKY.type === 'frz' ? .8 : SKY.type === 'hail' ? .7 : SKY.fine ? 1.5 : 1)) : 0;
    while (ps.length < Math.min(target, ps.length + 2)) ps.push(spawnDrop(ps.length < 5));
    if (ps.length > target) ps.splice(0, Math.min(3, ps.length - target));
    const sl = SKY.slant;
    ps.forEach((p, i) => {
      if (p.s) { p.y += p.v * dt; p.x += Math.sin(now / 1000 * 1.2 + p.ph) * 14 * dt + sl * 40 * (1 + SKY.wind * 2.5) * dt; cx.fillStyle = `rgba(255,255,255,${light ? Math.min(1, p.o * 1.6) : p.o})`; cx.beginPath(); cx.arc(p.x, p.y, p.r * (light ? 1.15 : 1), 0, TAU); cx.fill(); if (light) { cx.strokeStyle = `rgba(71,85,105,${Math.min(.7, p.o * .9)})`; cx.lineWidth = .8; cx.stroke(); } }
      else { p.x += sl * p.v * dt; p.y += p.v * dt; cx.strokeStyle = `rgba(${(p.z || p.h) ? (light ? '60,140,205' : '215,242,255') : (light ? '30,75,145' : '190,218,255')},${light ? Math.min(1, p.o * 1.35) : p.o})`; cx.lineWidth = (p.z || p.h) ? 1.5 : 1.1; cx.beginPath(); cx.moveTo(p.x, p.y); cx.lineTo(p.x - sl * p.l, p.y - p.l); cx.stroke(); if (p.z || p.h) { cx.fillStyle = `rgba(${light ? '60,140,205' : '255,255,255'},${Math.min(1, p.o + .25)})`; cx.beginPath(); cx.arc(p.x, p.y, p.h ? p.r : 1.5, 0, TAU); cx.fill(); } }
      if (p.y > h + 20 || p.x > w + 80 || p.x < -80) ps[i] = spawnDrop(false);
    });
    ground(light, gA);   // in front of the falling snow, which lands on it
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

