/* CalmPark: Treppe und Handlauf zeigen einen Atemzug. Eine Stufe ist eine Sekunde.
   Speichert nichts, sendet nichts. Rhythmen und Dauer wie im Plugin calmpark-breathing 1.1.0. */
(function () {
  /* fenster: das scrollende Element im Fenster, sonst leer (eigene Seite). Rückgabe: { stop } */
  function mount(root, fenster) {
  if (!root || root.dataset.bereit) return null;
  root.dataset.bereit = '1';
  const EX = [
    { id: 'anti_tremor', name: 'Steady Breath', when: 'For moments when you feel shaky or restless', p: [4, 2, 6], total: 120 },
    { id: 'off_stabilizer', name: 'Calm in OFF Times', when: 'While you wait for an OFF time to pass', p: [3, 0, 3], total: 90 },
    { id: 'rigor_relax', name: 'Loosen Up', when: 'For moments when your body feels stiff', p: [4, 0, 6], total: 180 },
    { id: 'stress_stop', name: 'Stress Reset', when: 'A short break when a lot is going on', p: [2, 2, 2], total: 60 },
    { id: 'sleep_starter', name: 'Wind Down for Sleep', when: 'In bed or in your chair before you sleep', p: [4, 0, 8], total: 240 }
  ];
  const WORD = ['Breathe in', 'Hold', 'Breathe out'];
  const $ = s => root.querySelector(s);
  const stage = $('.stage'), svg = $('.scene'), title = $('#cp-title'), word = $('#cp-word'), sub = $('#cp-sub'), info = $('#cp-info'), name = $('#cp-name');
  const bStart = $('#cp-start'), bPause = $('#cp-pause'), bEnd = $('#cp-end'), bBack = $('#cp-back'), sSound = $('#cp-sound'), sDim = $('#cp-dim'), list = $('.ex');
  const calm = matchMedia('(prefers-reduced-motion: reduce)');
  const INTRO = title.textContent, LEAD = sub.textContent, READY = 4;
  const gesperrt = [];
  let ex = EX[0], mode = 'idle', t0 = 0, base = 0, raf = 0, last = {}, geo, lock = null, audio = null, tone = null;

  const len = e => e.p[0] + e.p[1] + e.p[2];
  const mmss = s => Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');
  const mins = s => s === 90 ? '90 seconds' : s / 60 + (s === 60 ? ' minute' : ' minutes');
  const rhythm = e => 'In ' + e.p[0] + (e.p[1] ? ', hold ' + e.p[1] : '') + ', out ' + e.p[2];

  /* Höhe des Handlaufs (0 bis 1) zur Sekunde s, an den Ecken weich gerundet */
  function line(e, s) {
    const a = e.p[0], b = a + e.p[1], c = b + e.p[2];
    return s <= 0 || s >= c ? 0 : s < a ? s / a : s <= b ? 1 : (c - s) / e.p[2];
  }
  function level(e, s) {
    let v = 0;
    for (let i = -6; i <= 6; i++) v += line(e, s + i * 0.05);
    return v / 13;
  }
  function stepHeight(e, i) {
    const a = e.p[0], b = a + e.p[1];
    return i < a ? (i + 0.5) / a : i < b ? 1 : (b + e.p[2] - i - 0.5) / e.p[2]; // Mitte der Sekunde, wie der Handlauf
  }
  const el = (tag, at, txt) => '<' + tag + Object.keys(at).map(k => ' ' + k + '="' + at[k] + '"').join('') + '>' + (txt === undefined ? '' : txt) + '</' + tag + '>';

  function railPath(e, X, Y) {
    let d = '';
    for (let s = -0.4; s <= len(e) + 0.401; s += 0.1) d += (d ? 'L' : 'M') + X(s).toFixed(1) + ' ' + Y(level(e, s)).toFixed(1);
    return d;
  }

  function draw() {
    const W = svg.clientWidth, H = svg.clientHeight, run = mode !== 'idle', wide = W > 1000, rand = wide && !run && !fenster;
    if (!W || !H) return;
    const n = len(ex), inn = wide ? Math.min(1152, W - 128) : W - 40, L = (W - inn) / 2, C = L + inn;
    const m = wide ? 34 : 22, x0 = L + m, x1 = C - (rand ? 130 : m), u = (x1 - x0) / n;
    const rw = wide ? 22 : 15, R = wide ? 84 : H < 220 ? 40 : 62, G = H - 6, b0 = wide ? 34 : 30, top = (wide ? 44 : 32) + (run ? 0 : wide ? 26 : 16);
    const rise = Math.max(40, G - b0 - R - top), X = s => x0 + s * u, Yr = v => G - b0 - R - v * rise, ball = wide ? 25 : 19;
    geo = { X, Yr, n };
    svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
    let o = '';
    // Hecke und Lavendel im Hintergrund
    let hedge = 'M-20 ' + G;
    for (let x = -20; x < W + 90; x += 90) hedge += ' q45 ' + (-70 - 26 * Math.abs(Math.sin(x))) .toFixed(0) + ' 90 0';
    o += el('path', { d: hedge + ' V' + G + ' H-20 Z', style: 'fill:var(--hedge)' });
    // Stufen: eine je Sekunde
    for (let i = 0; i < n; i++) {
      const h = b0 + stepHeight(ex, i) * rise, a = ex.p[0], b = a + ex.p[1], k = i < a ? i + 1 : i < b ? i - a + 1 : i - b + 1;
      const x = X(i).toFixed(1), w = (u + 0.6).toFixed(1), y = G - h;
      o += el('rect', { class: 'st', x, y: y.toFixed(1), width: w, height: h.toFixed(1), style: 'fill:var(--stone)' });
      o += el('rect', { x: (X(i) - (i < a ? 5 : 0)).toFixed(1), y: y.toFixed(1), width: (u + (i < b && i >= a ? 0.6 : 5)).toFixed(1), height: 9, style: 'fill:var(--tread)' });
      const bx = X(i + 0.5);
      o += el('line', { x1: bx, x2: bx, y1: y, y2: Yr(level(ex, i + 0.5)), 'stroke-width': wide ? 6 : 4, style: 'stroke:var(--bal)' });
      o += el('text', { class: 'nr', x: bx, y: G - 11, 'text-anchor': 'middle', 'font-size': wide ? 22 : 17, 'font-weight': 700, style: 'fill:var(--ink)' }, k);
    }
    // Pfosten an den Enden und oben
    const pw = wide ? 30 : 18, posts = [[-0.0, 0], [n, 0]];
    const pt = posts.map(p => { const x = X(p[0]) + (p[0] ? pw / 2 : -pw / 2), y = Yr(0) - rw / 2 - 16; return { x, y }; });
    pt.forEach(p => {
      o += el('rect', { x: p.x - pw / 2, y: p.y, width: pw, height: G - p.y, style: 'fill:var(--post)' }) + el('rect', { x: p.x - pw / 2, y: p.y, width: pw * 0.26, height: G - p.y, style: 'fill:var(--postl)' });
      o += el('rect', { x: p.x - pw / 2 - 5, y: p.y - 9, width: pw + 10, height: 10, style: 'fill:var(--post)' }) + el('rect', { x: p.x - pw / 2 - 5, y: G - 13, width: pw + 10, height: 13, style: 'fill:var(--iron)' });
    });
    // Handlauf
    let d = 'M-30 ' + Yr(0) + 'L' + railPath(ex, X, Yr).slice(1);
    d += rand ? ' H' + (C - 46) + ' q46 0 46 46 V' + (H + 5) : ' H' + (W + 30);
    pt.forEach(p => { o += el('rect', { x: p.x - pw / 2 - 5, y: Yr(0) - rw / 2 - 6, width: pw + 10, height: rw + 12, rx: 4, style: 'fill:var(--iron)' }); });
    o += el('path', { d, fill: 'none', 'stroke-width': rw, 'stroke-linejoin': 'round', style: 'stroke:var(--rail)' });
    // Boden
    o += el('rect', { x: 0, y: G, width: W, height: 6, style: 'fill:var(--iron)' });
    if (rand) o += el('rect', { x: C - 11, y: G - 1, width: 22, height: 8, style: 'fill:var(--rail)' });
    // Wörter an der Treppe, nur in Ruhe
    if (!run) {
      const f = wide ? 24 : 18, a = ex.p[0], b = a + ex.p[1];
      const lab = (s, v, t, an, dx) => el('text', { x: X(s) + dx, y: Yr(v) - rw - (wide ? 14 : 8), 'text-anchor': an, 'font-size': f, 'font-weight': 700, style: 'fill:var(--head)' }, t);
      o += lab(a * 0.42, 0.42, 'In', 'end', wide ? -18 : -8) + lab(b + ex.p[2] * 0.56, 0.44, 'Out', 'start', wide ? 18 : 8);
      if (ex.p[1]) o += lab((a + b) / 2, 1, 'Hold', 'middle', 0);
    }
    o += el('circle', { class: 'ball', cx: X(0), cy: Yr(0), r: ball, 'stroke-width': wide ? 7 : 5, style: 'fill:#FFD375;stroke:var(--iron)' });
    svg.innerHTML = o;
    last.step = null;
    paint(mode === 'run' && wait() <= 0 ? now() : -1);
  }

  /* base: Sekunde, ab der es (weiter)geht. t0: Zeitpunkt dafür, liegt beim Start kurz in der Zukunft. */
  const wait = () => (t0 - performance.now()) / 1000;
  const now = () => base + Math.max(0, -wait());

  function paint(t) {
    const c = svg.querySelector('.ball');
    if (!c) return;
    const n = geo.n, s = ((t % n) + n) % n, on = mode === 'run' || mode === 'pause';
    if (on && calm.matches) c.style.display = 'none';
    else {
      const v = on && t >= 0 ? s : 0;
      c.style.display = '';
      c.setAttribute('cx', geo.X(v).toFixed(1));
      c.setAttribute('cy', geo.Yr(level(ex, v)).toFixed(1));
      c.style.opacity = on && t > 0 ? Math.min(1, s / 0.3 + (t < n ? 1 : 0), (n - s) / 0.3) : 1;
    }
    const step = on && t >= 0 ? Math.floor(s) : -1;
    if (step !== last.step) {
      last.step = step;
      svg.querySelectorAll('.st').forEach((r, i) => { r.style.fill = i <= step ? 'var(--lit)' : 'var(--stone)'; });
      svg.querySelectorAll('.nr').forEach((r, i) => { r.style.fill = i <= step ? '#20242A' : 'var(--ink)'; });
    }
  }
  const put = (node, txt) => { if (node.textContent !== txt) node.textContent = txt; };

  function tick() {
    if (mode !== 'run') return;
    const w = wait(), t = w > 0 ? -1 : now(), n = len(ex);
    if (t >= ex.total) return finish();
    if (w > 0) {
      put(word, base ? 'Get ready' : 'Get comfortable');
      put(info, (base ? 'Going on in ' : 'Starting in ') + Math.ceil(w));
    } else {
      const s = t % n, a = ex.p[0], b = a + ex.p[1], ph = s < a ? 0 : s < b ? 1 : 2, key = Math.floor(t / n) + ':' + ph;
      put(word, WORD[ph]);
      put(info, 'Breath ' + (Math.floor(t / n) + 1) + ' of ' + ex.total / n + ', ' + mmss(Math.ceil(ex.total - t)) + ' left');
      if (key !== last.phase) { last.phase = key; hum(ph, ex.p[ph] - (s - (ph === 0 ? 0 : ph === 1 ? a : b))); }
    }
    paint(t);
    raf = requestAnimationFrame(tick);
  }

  /* Ton: steigt beim Einatmen, fällt beim Ausatmen, still beim Halten. Ab Werk aus. */
  function hush() {
    if (!tone) return;
    const t = audio.currentTime;
    tone.g.gain.cancelScheduledValues(t);
    tone.g.gain.setTargetAtTime(0, t, 0.08);
    tone.o.stop(t + 0.5);
    tone = null;
  }
  function hum(ph, sec) {
    hush();
    if (!audio || sSound.getAttribute('aria-checked') !== 'true' || ph === 1 || mode !== 'run' || sec < 0.5) return;
    const t = audio.currentTime, o = audio.createOscillator(), g = audio.createGain();
    o.frequency.setValueAtTime(ph ? 294 : 196, t);
    o.frequency.linearRampToValueAtTime(ph ? 196 : 294, t + sec);
    g.gain.setValueAtTime(0, t);
    g.gain.linearRampToValueAtTime(0.12, t + Math.min(0.6, sec / 3));
    g.gain.setValueAtTime(0.12, t + sec * 0.7);
    g.gain.linearRampToValueAtTime(0, t + sec);
    o.connect(g).connect(audio.destination);
    o.start(t);
    o.stop(t + sec + 0.1);
    tone = { o, g };
  }

  async function awake(on) {
    try {
      if (on && navigator.wakeLock && !lock) lock = await navigator.wakeLock.request('screen');
      else if (!on && lock) { const l = lock; lock = null; await l.release(); }
      if (lock && mode !== 'run') { const l = lock; lock = null; await l.release(); }
    } catch (e) { lock = null; }
  }

  /* Zustand: idle, run, pause, done */
  function show(m) {
    const was = mode;
    mode = m;
    cancelAnimationFrame(raf);
    const over = m !== 'idle';
    stage.classList.toggle('run', over);
    // Alles neben der Bühne ist während der Übung nicht erreichbar. Im Fenster bleibt der Schließen-Knopf frei.
    if (!over) gesperrt.splice(0).forEach(c => { c.inert = false; });
    else if (!gesperrt.length) for (let e = stage; e !== document.body && e !== fenster; e = e.parentElement) [...e.parentElement.children].forEach(c => { if (c !== e && !c.inert) { c.inert = true; gesperrt.push(c); } });
    title.hidden = over;
    word.hidden = !over;
    name.hidden = over;
    sDim.hidden = m === 'done';
    sSound.hidden = m === 'done';
    bStart.hidden = m === 'run' || m === 'pause';
    bStart.textContent = m === 'done' ? 'Once more' : 'Start';
    bPause.hidden = !(m === 'run' || m === 'pause');
    bPause.textContent = m === 'pause' ? 'Go on' : 'Pause';
    bEnd.hidden = bPause.hidden;
    bBack.hidden = m !== 'done';
    if (m !== 'run') hush();
    awake(m === 'run');
    if (m === 'idle') {
      put(sub, LEAD);
      put(info, rhythm(ex) + '. ' + ex.total / len(ex) + ' breaths, ' + mins(ex.total) + '.');
    } else put(sub, ex.name);
    if ((was === 'idle') !== (m === 'idle')) draw();
    if (m === 'run') tick();
  }
  function start() {
    base = 0; t0 = performance.now() + READY * 1000; last = {};
    if (fenster) fenster.scrollTop = 0; // die Bühne liegt oben im scrollenden Bereich
    show('run');
    stage.scrollTop = 0;
    bPause.focus({ preventScroll: true });
  }
  function pause() {
    if (mode === 'run') {
      const t = now(), n = len(ex);
      base = Math.floor(t / n) * n; // weiter geht es am Anfang dieses Atemzugs
      show('pause');
      put(word, 'Paused');
      put(info, 'Take the time you need.');
    } else {
      t0 = performance.now() + 3000; last = {};
      show('run');
    }
  }
  function finish() {
    show('done');
    put(word, 'Well done');
    put(sub, 'You took ' + ex.total / len(ex) + ' slow breaths.');
    put(info, ex.name + ', ' + mins(ex.total));
    paint(-1);
    bBack.focus({ preventScroll: true });
  }
  function nachOben(weich) {
    const behavior = weich && !calm.matches ? 'smooth' : 'auto';
    if (fenster) fenster.scrollTo({ top: 0, behavior });
    else stage.scrollIntoView({ block: 'start', behavior });
  }
  function end() {
    show('idle');
    nachOben(false);
    bStart.focus({ preventScroll: true });
  }

  /* Ein zweites, ungewolltes Antippen innerhalb einer halben Sekunde zählt nicht (Tremor). */
  let tapped = -1000;
  const tap = (b, f) => b.addEventListener('click', () => { const t = performance.now(); if (t - tapped < 500) return; tapped = t; f(); });
  tap(bStart, start); tap(bPause, pause); tap(bEnd, end); tap(bBack, end);
  const flip = b => { const v = b.getAttribute('aria-checked') !== 'true'; b.setAttribute('aria-checked', v); b.querySelector('b span').textContent = v ? 'on' : 'off'; return v; };
  tap(sSound, () => {
    if (flip(sSound)) {
      try { audio = audio || new (window.AudioContext || window.webkitAudioContext)(); audio.resume(); } catch (e) { audio = null; }
      last.phase = null;
      if (mode === 'idle' && audio) { mode = 'run'; hum(0, 1.2); mode = 'idle'; } // kurze Hörprobe
    } else hush();
  });
  tap(sDim, () => { stage.classList.toggle('dim', flip(sDim)); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !fenster && mode !== 'idle') end(); });
  document.addEventListener('visibilitychange', () => { if (document.hidden && mode === 'run') pause(); });

  /* Auswahl: alle fünf auf derselben Zeitskala */
  function mini(e) {
    const u = 26, h = 78, G = 108, n = len(e), X = s => 8 + s * u, Y = v => G - 40 - v * (h - 26);
    let o = '';
    for (let i = 0; i < n; i++) { const k = 10 + stepHeight(e, i) * (h - 26); o += el('rect', { x: X(i), y: G - k, width: u - 2, height: k, fill: '#B3C8CF' }); }
    o += el('path', { d: railPath(e, X, Y), fill: 'none', stroke: '#006878', 'stroke-width': 9, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' });
    return '<svg viewBox="0 0 328 110" width="100%" style="max-width:328px" aria-hidden="true">' + o + '</svg>';
  }
  list.innerHTML = EX.map(e => '<li><button type="button" data-id="' + e.id + '">' + mini(e) + '<span><span class="nm">' + e.name + '</span><span class="x">' + e.when + '</span><span class="r">' + rhythm(e) + '</span></span><span class="d">' + mins(e.total) + '<small>' + e.total / len(e) + ' breaths</small></span></button></li>').join('');
  function choose(id) {
    ex = EX.find(e => e.id === id) || EX[0];
    list.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', b.dataset.id === ex.id));
    put(name, ex.name);
    show('idle');
    draw();
  }
  list.querySelectorAll('button').forEach(b => tap(b, () => {
    choose(b.dataset.id);
    nachOben(true);
    bStart.focus({ preventScroll: true });
  }));

  const ro = new ResizeObserver(draw);
  ro.observe(svg);
  choose(EX[0].id);
  return { stop() { hush(); if (mode !== 'idle') show('idle'); }, start: bStart };
  }
  window.CalmPark = { mount };
  document.querySelectorAll('.cpk:not(.cpk-f)').forEach(r => mount(r));
})();
