// Prüft Fenster und Seite von CalmPark ohne WordPress. node tests/calmpark-fenster.mjs [Ordner für Aufnahmen]
import http from 'node:http'; import fs from 'node:fs'; import path from 'node:path'; import { createRequire } from 'node:module';
const { chromium } = createRequire(import.meta.url)('playwright');
const M = path.resolve(import.meta.dirname, '../plugin/module'), out = process.argv[2];
const T = { '.html': 'text/html', '.css': 'text/css', '.js': 'text/javascript', '.woff2': 'font/woff2' };
let kaputt = false;
const page = b => '<!DOCTYPE html><html lang="en-US"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>t</title><body style="margin:0">' + b + '</body></html>';
const srv = http.createServer((q, r) => {
  const p = new URL(q.url, 'http://x').pathname;
  const h = b => { r.setHeader('content-type', 'text/html; charset=utf-8'); r.end(b); };
  if (p === '/') return h(page('<h1>Artikel</h1>' + '<p style="height:300px">Text</p>'.repeat(6) + '<a id="auf" href="/breathing-exercises/">Take a break</a> <a id="an" href="/breathing-exercises/#research">r</a>' + '<p style="height:300px">Text</p>'.repeat(6) + '<script>window.CalmParkFenster={pfad:"/breathing-exercises/",inhalt:"/calmpark/fenster.html",css:"/calmpark/calmpark.css",js:"/calmpark/calmpark.js"}</script><script src="/calmpark/oeffnen.js"></script>'));
  if (p === '/breathing-exercises/') return h(page('<link rel="stylesheet" href="/calmpark/calmpark.css"><header><a href="/">Kopf</a></header>' + fs.readFileSync(M + '/calmpark/seite.html', 'utf8') + '<script src="/calmpark/calmpark.js"></script>'));
  const f = path.join(M, p);
  if ((kaputt && p.endsWith('fenster.html')) || !f.startsWith(M) || !fs.existsSync(f)) { r.statusCode = 404; return r.end(); }
  r.setHeader('content-type', T[path.extname(f)] || 'application/octet-stream'); r.end(fs.readFileSync(f));
}).listen(0);
const U = 'http://localhost:' + srv.address().port, b = await chromium.launch();
let fehler = 0; const ok = (n, v, x = '') => { if (!v) fehler++; console.log((v ? 'ok     ' : 'FEHLER ') + n, x); };
const neu = async o => { const c = await b.newContext(o), p = await c.newPage(); p.on('pageerror', e => ok('Skriptfehler', false, e.message)); return p; };
const zustand = p => p.evaluate(() => ({ offen: !!document.querySelector('.cpk-d[open]'), fokus: document.activeElement.id || document.activeElement.textContent, y: scrollY, laeuft: !!document.querySelector('.stage.run') }));

await Promise.all([[1280, 800], [1024, 700], [768, 1024], [390, 844], [320, 640], [844, 390]].map(async ([w, h]) => {
  const p = await neu({ viewport: { width: w, height: h } }), n = w + 'x' + h + ' ';
  await p.goto(U); await p.locator('#auf').scrollIntoViewIfNeeded(); const y = await p.evaluate(() => scrollY);
  await p.click('#auf'); await p.waitForSelector('.cpk-d[open]'); await p.waitForTimeout(250);
  const m = await p.evaluate(() => { const d = document.querySelector('.cpk-d').getBoundingClientRect(), r = document.querySelector('.cpk-roll'); return { voll: d.width === innerWidth && d.height === innerHeight, quer: r.scrollWidth - r.clientWidth, klein: Math.min(...[...document.querySelectorAll('.cpk-d button')].filter(x => x.offsetParent).map(x => x.getBoundingClientRect().height)) }; });
  ok(n + 'geöffnet, Start hat Fokus', (await zustand(p)).fokus === 'cp-start'); ok(n + 'nichts ragt quer hinaus', m.quer <= 0, m.quer); ok(n + 'Knöpfe ab 48 px', m.klein >= 48, m.klein); ok(n + (w <= 1000 ? 'ganzer Bildschirm' : 'Fenster'), m.voll === (w <= 1000));
  if (out) await p.screenshot({ path: `${out}/fenster-${w}.png` });
  await p.click('#cp-start'); await p.waitForTimeout(6800);
  const s = await p.evaluate(() => { const g = document.querySelector('.stage.run'), a = [...g.querySelectorAll('#cp-pause,#cp-end')].concat(document.querySelector('.cpk-top button')).map(x => x.getBoundingClientRect()); return { roll: g.scrollHeight - g.clientHeight, quer: g.scrollWidth - g.clientWidth, sicht: a.every(r => r.top >= 0 && r.bottom <= innerHeight && r.right <= innerWidth), zu: !document.querySelector('.cpk-top button').inert }; });
  ok(n + 'Übung: Pause, Ende und Schließen im Bild', s.sicht && s.quer <= 0 && s.zu, JSON.stringify(s));
  if (out) await p.screenshot({ path: `${out}/laeuft-${w}.png` });
  ok(n + 'Übung: Wort im Bild', await p.evaluate(() => { const r = document.querySelector('#cp-word').getBoundingClientRect(); return r.top >= document.querySelector('.cpk-top').getBoundingClientRect().bottom && r.bottom < innerHeight; }));
  await p.click('.cpk-top button'); await p.waitForTimeout(100);
  const z = await zustand(p); ok(n + 'geschlossen: Übung beendet, Fokus und Stelle wie vorher', !z.offen && !z.laeuft && z.fokus === 'auf' && Math.abs(z.y - y) < 2, JSON.stringify(z));
}).concat([
  (async () => { // Tastatur und Ton
    const p = await neu({ viewport: { width: 1280, height: 800 } });
    await p.addInitScript(() => { window.toene = 0; const o = OscillatorNode.prototype.start, s = OscillatorNode.prototype.stop; OscillatorNode.prototype.start = function (...a) { window.toene++; return o.apply(this, a); }; OscillatorNode.prototype.stop = function (t) { window.stopp = t; window.uhr = this.context.currentTime; return s.call(this, t); }; });
    await p.goto(U); const geladen = await p.evaluate(() => performance.getEntriesByType('resource').map(x => x.name).filter(x => /fenster|calmpark\.(js|css)/.test(x)).length); ok('vor dem Öffnen nichts nachgeladen', geladen === 0, geladen);
    await p.focus('#auf'); await p.keyboard.press('Enter'); await p.waitForSelector('.cpk-d[open]'); await p.waitForTimeout(200);
    let drin = true; for (let i = 0; i < 16; i++) { await p.keyboard.press('Tab'); drin = drin && await p.evaluate(() => document.activeElement === document.body || !!document.activeElement.closest('.cpk-d')); } ok('Tab bleibt im Fenster', drin);
    await p.click('#cp-sound'); await p.waitForTimeout(600); await p.click('#cp-start'); await p.waitForTimeout(5200); const t = await p.evaluate(() => window.toene); ok('Ton läuft nach dem Einschalten', t >= 2, t);
    await p.keyboard.press('Escape'); await p.waitForTimeout(200); const z = await zustand(p), a = await p.evaluate(() => [window.stopp - window.uhr, window.toene]); ok('Escape schließt, Fokus zurück', !z.offen && z.fokus === 'auf' && !z.laeuft); ok('Ton endet beim Schließen', a[0] <= 0.6, a[0]);
    await p.waitForTimeout(4500); ok('danach kein neuer Ton', (await p.evaluate(() => window.toene)) === a[1]);
    await p.click('#auf'); await p.waitForTimeout(300); ok('lässt sich wieder öffnen', (await zustand(p)).offen);
  })(),
  (async () => { const p = await neu({ viewport: { width: 1280, height: 800 } }); await p.goto(U); await p.click('#an'); await p.waitForURL('**/breathing-exercises/**'); ok('Link mit Sprungziel führt zur Seite', true); await p.click('#cp-start'); await p.waitForTimeout(300); ok('Seite: Kopf gesperrt', await p.evaluate(() => document.querySelector('header').inert)); await p.keyboard.press('Escape'); ok('Seite: Escape beendet', await p.evaluate(() => !document.querySelector('header').inert && !document.querySelector('.stage.run'))); })(),
  (async () => { const p = await neu({ javaScriptEnabled: false }); await p.goto(U); await p.click('#auf'); await p.waitForURL('**/breathing-exercises/'); ok('ohne JavaScript führt der Link zur Seite', true); })(),
]));
{ kaputt = true; const p = await neu({}); await p.goto(U); await p.click('#auf'); await p.waitForURL('**/breathing-exercises/'); ok('Nachladen scheitert: Link führt zur Seite', true); }
await b.close(); srv.close(); console.log(fehler ? fehler + ' Fehler' : 'Alles in Ordnung'); process.exit(fehler ? 1 : 0);
