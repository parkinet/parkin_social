/* Öffnet CalmPark als Fenster über der aktuellen Seite. Greift bei jedem normalen Link auf die CalmPark-Seite.
   Lädt Gestaltung, Inhalt und Skript erst beim Öffnen. Klappt etwas nicht, führt der Link wie gewohnt zur Seite. */
(function () {
  const C = window.CalmParkFenster;
  if (!C || !window.HTMLDialogElement || document.querySelector('.cpk')) return;
  let laden = null, offen = false;

  const passt = a => a && a.origin === location.origin && a.pathname === C.pfad && !a.hash && !a.closest('.cpk-d');
  const datei = (tag, at) => new Promise((ja, nein) => {
    const e = Object.assign(document.createElement(tag), at);
    e.onload = ja;
    e.onerror = nein;
    document.head.append(e);
  });

  async function bauen() {
    const [r] = await Promise.all([fetch(C.inhalt), datei('link', { rel: 'stylesheet', href: C.css }), datei('script', { src: C.js })]);
    if (!r.ok) throw new Error(r.status);
    const d = document.createElement('dialog');
    d.className = 'cpk-d';
    d.setAttribute('aria-label', 'CalmPark breathing exercises');
    d.innerHTML = '<div class="cpk-top"><p>CalmPark</p><button type="button">Close</button></div><div class="cpk-mitte"><div class="cpk-roll" tabindex="-1">' + (await r.text()) + '</div></div>';
    document.body.append(d);
    const roll = d.querySelector('.cpk-roll');
    const app = window.CalmPark.mount(d.querySelector('.cpk'), roll);
    d.querySelector('.cpk-top button').addEventListener('click', () => d.close());
    d.addEventListener('close', () => { offen = false; app.stop(); });
    return { d, roll, app };
  }

  async function oeffnen(a) {
    if (offen) return;
    offen = true;
    a.setAttribute('aria-busy', 'true');
    try {
      laden = laden || bauen();
      const zeit = new Promise((_, nein) => setTimeout(nein, 8000, new Error('Zeit')));
      const f = await Promise.race([laden, zeit]);
      f.d.showModal(); // hält den Fokus im Fenster und gibt ihn beim Schließen zurück
      f.roll.scrollTop = 0;
      f.app.start.focus({ preventScroll: true });
    } catch (e) {
      location.href = a.href;
    } finally {
      a.removeAttribute('aria-busy');
    }
  }

  document.addEventListener('click', e => {
    const a = e.target.closest && e.target.closest('a[href]');
    if (!passt(a) || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (a.target && a.target !== '_self')) return;
    e.preventDefault();
    oeffnen(a);
  });
  document.querySelectorAll('a[href]').forEach(a => { if (passt(a)) a.setAttribute('aria-haspopup', 'dialog'); });
})();
