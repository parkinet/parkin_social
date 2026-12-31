"""Zerlegt den freigegebenen Entwurf B (Home.html) in Teile für das Modul parkin-social-porch.php.
Aufruf: python3 werkzeug/porch-teile.py <Ordner mit Home.html>
Zahlen, Listen und Links werden zu Platzhaltern {{…}}, die PHP mit Live-Daten füllt."""
import re, sys, pathlib
src = pathlib.Path(sys.argv[1]) / 'Home.html'
ziel = pathlib.Path(__file__).resolve().parent.parent / 'plugin/module/porch'
s = src.read_text()
sek = {m.group(1): m.group(0) for m in re.finditer(r'<section class="sec (\S+)">.*?</section>', s, re.S)}

def ers(t, alt, neu, n=1):
    assert t.count(alt) >= 1, alt[:80]
    if n: assert t.count(alt) == n, (t.count(alt), alt[:80])
    return t.replace(alt, neu)
def rx(t, muster, neu, n=1):
    t, k = re.subn(muster, lambda m: neu, t, flags=re.S)
    assert k == n, (k, muster)
    return t
def suche(t, i):
    t = ers(t, 'action="#"', 'action="{{url_suche}}" method="get"')
    return ers(t, '<input id="%s"' % i, '<input id="%s" name="q"' % i)

h = suche(sek['hero'], 'q1'); h = ers(h, '<a href="#">How we work</a>', '<a href="{{url_arbeit}}">How we work</a>')
m = rx(sek['mind'], r'<ul class="g">.*?</ul>', '{{themen}}'); m = rx(m, r'<p class="sample">.*?</p>', '{{hinweis}}')
c = rx(sek['care'], r'<p class="sample">.*?</p>', '{{hinweis}}'); c = ers(c, 'href="#"', 'href="{{url_calmpark}}"'); c = ers(c, 'A guided breathing break. Three minutes, at your own pace.', 'Five short breathing exercises, one to four minutes each.')
v = rx(sek['vid'], r'<ul>.*?</ul>', '{{videos}}'); v = ers(v, 'href="Videos.html"', 'href="{{url_videos}}"')
v = ers(v, 'Of the 132 videos on this site, 99 are labeled Expert opinion and 12 are labeled Published studies.', 'Of the {{n_videos}} videos on this site, {{n_experten}} are labeled Expert opinion and {{n_studien}} are labeled Published studies.')
g = ers(sek['story'], 'href="Story.html"', 'href="{{url_story}}"'); g = ers(g, 'December 16, 2026. Research', '{{datum_story}}. Research')
p = rx(sek['stairs'], r'<svg class="art d".*?</svg>', '{{pfeiler_gross}}'); p = rx(p, r'<svg class="art m piers-m".*?</svg>', '{{pfeiler_klein}}'); p = ers(p, 'We sorted 172 publications', 'We sorted {{n_paper}} publications')
d = ers(sek['defs'], 'href="Research.html"', 'href="{{url_paper}}"'); d = ers(d, 'See all 172 publications', 'See all {{n_paper}} publications')
t = rx(sek['trials'], r'<ul>.*?</ul>', '{{studien}}'); t = ers(t, 'href="Research.html"', 'href="{{url_us}}"')
t = ers(t, '32 trials with a US site are recruiting', '{{n_us}} trials with a US site are recruiting'); t = ers(t, 'December 28, 2026', '{{datum_abgleich}}'); t = ers(t, '>32</text>', '>{{n_us}}</text>', 2)
e = suche(sek['end'], 'q2')
for name, html in dict(hero=h, topics=m, care=c, videos=v, story=g, evidence=p + d, trials=t, milestones=sek['miles'], end=e).items():
    html = html.replace(' id="q1"', ' id="psp-q1"').replace('for="q1"', 'for="psp-q1"').replace(' id="q2"', ' id="psp-q2"').replace('for="q2"', 'for="psp-q2"')
    assert not re.search(r'\b(132|172)\b', re.sub(r'<[^>]+>', '', html)) and 'href="#"' not in html, name
    (ziel / 'teile' / (name + '.html')).write_text(html.strip() + '\n')

# ---- Unterseiten: Research, Videos, Story (liefert Kopf und Schluss für alle übrigen Seiten)
def sektionen(datei):
    x = (src.parent / src.name).with_name(datei + '.html').read_text()
    return x, {k: v for k, v in re.findall(r'(?=<section class="sec ([^"]+)">)(<section.*?</section>)', x, re.S)}
_, R = sektionen('Research'); vs, V = sektionen('Videos'); _, S = sektionen('Story')
who = '<a href="#">How we work</a>'
rk = ers(R['ph rs'], '172 publications', '{{n_paper}} publications'); rk = ers(rk, 'December 28, 2026', '{{datum_abgleich}}'); rk = ers(rk, who, who.replace('#', '{{url_arbeit}}'))
rt = ers(R['tl2'], '<p class="n">59</p>', '<p class="n">{{n_us_alle}}</p>'); rt = ers(rt, '<p class="n">32</p>', '<p class="n">{{n_us}}</p>')
rt = rx(rt, r'<ul class="two">.*?</ul>', '{{studien}}'); rt = ers(rt, 'These six are recruiting now.', 'These trials are recruiting now.')
rt = ers(rt, 'href="#">See all 59 trials', 'href="{{url_us_alle}}">See all {{n_us_alle}} trials')
rf = rx(R['fields'], r'<ul>.*</ul>', '{{felder}}'); rf = ers(rf, 'We follow 194 in all.', 'We follow {{n_gesamt}} in all.')
rf = ers(rf, 'A trial can be in more than one field.</p>', 'A trial can be in more than one field.</p>{{demnaechst}}')
rp = rx(R['stairs'], r'<svg class="art d".*?</svg>', '{{pfeiler_gross}}'); rp = rx(rp, r'<svg class="art m piers-m".*?</svg>', '{{pfeiler_klein}}'); rp = ers(rp, 'We sorted 172 publications', 'We sorted {{n_paper}} publications')
rd = ers(R['defs'], '</ul></div></section>', '</ul><a class="lk" href="{{url_paper}}">See all {{n_paper}} publications</a></div></section>')
rm = ers(R['miles last'], '</ol></div></section>', '</ol><p class="alle"><a class="lk" href="{{url_meilensteine}}">See all milestones</a></p></div></section>')
vb = ers(V['bars'], '132 videos, four kinds of source', '{{n_videos}} videos, {{n_arten}} kinds of source'); vb = rx(vb, r'<ul style="margin-top:22px">.*?</ul>', '{{balken}}')
vl = rx(V['vlist'], r'<h2 class="h2">.*(?=</div></section>)', '<h2 class="h2">{{titel}}</h2><p>{{zeile}}</p>{{liste}}')
ve = suche(V['means endl'], 'q3'); ve = ers(ve, 'Heard something in a video?', '{{frage}}'); ve = ers(ve, 'Look up what the research says', '{{etikett}}')
ve = ve.replace('id="q3"', 'id="psp-q3"').replace('for="q3"', 'for="psp-q3"')
sk = rx(S['ph'], r'<h1 class="h1">.*(?=</div></section>)', '<h1 class="h1">{{titel}}</h1>{{zusatz}}')
bild = re.search(r'<div class="fig">.*?</div></div>', S['art-b'], re.S).group(0)
for name, html in {'research': rk + rt + rf + rp + rd + rm, 'videos-kopf': V['ph seat'], 'videos-balken': vb, 'videos-liste': vl, 'seite-ende': ve, 'seite-kopf': sk, 'story-bild': bild}.items():
    assert not re.search(r'\b(132|172|194|59|32)\b', re.sub(r'<[^>]+>', ' ', html)) and 'href="#"' not in html and '.html"' not in html, name
    (ziel / 'teile' / (name + '.html')).write_text(html.strip() + '\n')

# ---- CSS: jede Regel auf .psp begrenzen, Kopf und Fuß gehören Blocksy
css = re.search(r'<style>(.*?)</style>', vs, re.S).group(1)  # Videos.html enthält auch die Regeln der Unterseiten
def teile(x):
    out, tief, cur = [], 0, ''
    for ch in x:
        tief += ch == '('; tief -= ch == ')'
        if ch == ',' and not tief: out.append(cur); cur = ''
        else: cur += ch
    return out + [cur]
def sel(x):
    x = x.strip()
    if x == 'body' or re.match(r'(\.page )?\.(hd|nav|menu|ft|logo)\b', x): return None
    if x.startswith(':where(.page) '): return '.psp ' + x[14:]
    if re.match(r'\.page\b', x): return x.replace('.page', '.psp', 1) if x == '.page' else x.replace('.page', '.psp.psp', 1)
    return '.psp ' + x
def regeln(x):
    out, i = '', 0
    while i < len(x):
        j = x.find('{', i)
        if j < 0: break
        kopf = re.sub(r'/\*.*?\*/', '', x[i:j]).strip(); k, tief = j + 1, 1
        while tief: tief += x[k] == '{'; tief -= x[k] == '}'; k += 1
        inhalt = x[j + 1:k - 1]
        if kopf.startswith('@media'): out += kopf + '{\n' + regeln(inhalt) + '}\n'
        else:
            liste = [y for y in map(sel, teile(kopf)) if y]
            if liste: out += ','.join(liste) + '{' + inhalt + '}\n'
        i = k
    return out
kopf = """/* Erzeugt von werkzeug/porch-teile.py. Nicht von Hand ändern. Schriften: Aleo, Atkinson Hyperlegible Next (SIL OFL), lokal. */
@font-face{font-family:Aleo;font-weight:700 800;font-display:swap;src:url(../fonts/aleo-latin.woff2) format("woff2")}
@font-face{font-family:"Atkinson Hyperlegible Next";font-weight:400 700;font-display:swap;src:url(../fonts/atkinson-next-latin.woff2) format("woff2")}
body:has(.psp){overflow-x:clip}
.psp.psp.psp{width:100vw;max-width:none;margin:0 calc(50% - 50vw)}
.psp .leer{display:block;background:#DDECF2}
"""
(ziel / 'css/porch.css').write_text(kopf + regeln(css))
