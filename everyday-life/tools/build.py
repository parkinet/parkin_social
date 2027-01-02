import re,html,json,sys,os
sys.path.insert(0,'.')
from src import SRC
from scenes import S
from heroes import Hs
from sheets import SH
from alts import ALT
e=lambda t:html.escape(t,quote=False).replace("'","’")
def quotes(t): return re.sub(r'"([^"]*)"',r'“\1”',t)
arts=[];cur=None
for f in('a1','a2','a3'):
    for l in open('../articles/%s.txt'%f):
        l=l.rstrip()
        if l.startswith('@@'): cur={'slug':l[2:],'S':'','K':[],'b':[]};arts.append(cur)
        elif not l: pass
        elif re.match(r'(title|teaser|alt|sheet): ',l) and not cur['b']: k,v=l.split(': ',1);cur[k]=v
        elif l.startswith('S: '): cur['S']=l[3:]
        elif l.startswith('K: '): cur['K'].append(l[3:])
        else: cur['b'].append(l)
slugs=[a['slug'] for a in arts];HK=dict(zip(slugs,'move strength balance freezing getup hands bowel protein eating swallow drool sleep dreams energy dizzy bladder pain mood apathy halluc voice talking dressing driving hospital carepartner'.split()))
used=set();warn=[]
def inl(t,refs):
    t=quotes(e(t));t=re.sub(r'\*\*(.+?)\*\*',r'<strong>\1</strong>',t)
    def ln(m):
        x,u=m[1],m[2]
        if u[0]=='@':
            k=u[1:]
            if k not in SRC: warn.append(k);return x
            if k not in refs: refs.append(k)
            return '<a href="%s">%s</a>'%(html.escape(SRC[k][1]),x)
        if u[0]=='/':
            s=u.strip('/')
            if s not in slugs: warn.append(u)
            return '<a href="{{url:%s}}">%s</a>'%(s,x)
        return '<a href="%s">%s</a>'%(u,x)
    t=re.sub(r'\[([^\]]+)\]\(([^)]+)\)',ln,t)
    return re.sub(r'(?<![\d-])((?:1-)\d{3}-\d{3}-\d{4})',lambda m:'<a href="tel:+%s">%s</a>'%(m[1].replace('-',''),m[1]),t)
P=lambda t,c='':'<!-- wp:paragraph%s -->\n<p%s>%s</p>\n<!-- /wp:paragraph -->'%(' {"className":"%s"}'%c if c else '',' class="%s"'%c if c else '',t)
H=lambda t,n=2:'<!-- wp:heading%s -->\n<h%d class="wp-block-heading">%s</h%d>\n<!-- /wp:heading -->'%('' if n==2 else ' {"level":%d}'%n,n,t,n)
UL=lambda L:'<!-- wp:list -->\n<ul class="wp-block-list">%s</ul>\n<!-- /wp:list -->'%'\n'.join('<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->'%x for x in L)
def box(inner,bg,cls,bd=None):
    st={"color":{"background":bg},"spacing":{"padding":{"top":"20px","right":"24px","bottom":"20px","left":"24px"},"margin":{"top":"28px","bottom":"28px"}}}
    css='background-color:%s;margin-top:28px;margin-bottom:28px;padding-top:20px;padding-right:24px;padding-bottom:20px;padding-left:24px'%bg
    if bd:
        st["border"]={"left":{"color":bd,"width":"6px"}};css='border-left-color:%s;border-left-width:6px;'%bd+css
    return '<!-- wp:group %s -->\n<div class="wp-block-group %s has-background" style="%s">%s</div>\n<!-- /wp:group -->'%(json.dumps({"className":cls,"style":st},separators=(',',':')),cls,css,inner)
def img(k,alt): return '<!-- wp:image {"id":{{id:%s}},"sizeSlug":"full","linkDestination":"none"} -->\n<figure class="wp-block-image size-full"><img src="{{src:%s}}" alt="%s" class="wp-image-{{id:%s}}"/></figure>\n<!-- /wp:image -->'%(k,k,html.escape(alt),k)
def cols(row,n):
    c=''.join('<!-- wp:column -->\n<div class="wp-block-column">%s\n%s</div>\n<!-- /wp:column -->'%(img('step-'+k,ALT[k]),P(t)) for k,t in row)
    c+=''.join('<!-- wp:column -->\n<div class="wp-block-column"></div>\n<!-- /wp:column -->' for _ in range(n-len(row)))
    return '<!-- wp:columns {"className":"ps-steps"} -->\n<div class="wp-block-columns ps-steps">%s</div>\n<!-- /wp:columns -->'%c
def media(k,alt,inner,w,cls): return '<!-- wp:media-text {"mediaId":{{id:%s}},"mediaType":"image","mediaWidth":%d,"className":"%s","style":{"spacing":{"margin":{"top":"24px","bottom":"32px"}}}} -->\n<div class="wp-block-media-text is-stacked-on-mobile %s" style="margin-top:24px;margin-bottom:32px;grid-template-columns:%d%% auto"><figure class="wp-block-media-text__media"><img src="{{src:%s}}" alt="%s" class="wp-image-{{id:%s}} size-full"/></figure><div class="wp-block-media-text__content">%s</div></div>\n<!-- /wp:media-text -->'%(k,w,cls,cls,w,k,html.escape(alt),k,inner)
out=[]
for a in arts:
    refs=[];o=[P('<strong>%s</strong>'%inl(a['S'],refs),'ps-lead')]
    o.append(box(H('The most important points')+UL([inl(k,refs) for k in a['K']]),'#DDECF2','ps-key'))
    ul=[]
    def fl():
        global ul
        if ul:o.append(UL(ul));ul=[]
    for l in a['b']:
        if l.startswith('- '): ul.append(inl(l[2:],refs));continue
        fl()
        if l.startswith('## '):o.append(H(inl(l[3:],refs)))
        elif l.startswith('[[pics:'):
            it=[tuple(y.strip() for y in x.split('|',1)) for x in l[7:-2].split(';;')]
            it=[(k,inl(t,refs)) for k,t in it];used.update(k for k,_ in it)
            if len(it)==1:o.append(media('step-'+it[0][0],ALT[it[0][0]],P(it[0][1]),50,'ps-step'))
            else:
                n=3 if len(it)%3==0 else 2
                for i in range(0,len(it),n):o.append(cols(it[i:i+n],n))
        elif l.startswith('[[call|'):
            _,t,x=l[2:-2].split('|',2);o.append(box(H(inl(t,refs))+P(inl(x,refs)),'#FFF1CC','ps-call','#7A4A2E'))
        else:o.append(P(inl(l,refs)))
    fl()
    nm,ds=[x.strip() for x in a['sheet'].split('|')]
    btn='<!-- wp:buttons -->\n<div class="wp-block-buttons"><!-- wp:button {"style":{"color":{"background":"#00596A","text":"#ffffff"},"border":{"radius":"10px"}}} -->\n<div class="wp-block-button"><a class="wp-block-button__link has-text-color has-background wp-element-button" href="{{src:pdf-%s}}" style="border-radius:10px;color:#ffffff;background-color:#00596A">Download the sheet (PDF, 1 page)</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->'%a['slug']
    real=SH[a['slug']][0]
    o.append(H('Print it: '+inl(real,refs)))
    o.append(media('sheet-'+a['slug'],'Preview of the printable sheet "%s".'%real,P(inl(ds[0].upper()+ds[1:]+'. It fits on one US Letter page. Print as many copies as you need.',refs))+btn,34,'ps-sheet'))
    rl=re.sub(r'\s+',' ','')
    o.append(H('Sources'));o.append(UL(['%s <a href="%s">%s</a>'%(e(SRC[k][0]).rstrip(),html.escape(SRC[k][1]),re.sub(r'^https?://(www\.)?','',SRC[k][1]).split('?')[0] if 'doi.org' in SRC[k][1] else re.sub(r'^https?://(www\.)?([^/]+).*',r'\2',SRC[k][1])) for k in refs]))
    o.append(box(P('<strong>Not yet medically reviewed.</strong> We wrote this article from the sources above. A medical professional has not checked it yet. Last updated: December 31, 2026. Illustrations: parkin.social.')+P('Information, not advice. Please talk with your doctor before you change medicine, food, or exercise.'),'#EEF5F7','ps-note'))
    c='\n\n'.join(o)
    LK={"elements":{"link":{"color":{"text":"#00596A"}}}}
    def lp(m):
        if '<a ' not in m[0]:return m[0]
        k=m[2] or '';at=json.dumps(({"className":k} if k else {})|{"style":LK},separators=(',',':'))
        return '<!-- wp:paragraph %s -->\n<p class="%s">%s</p>\n<!-- /wp:paragraph -->'%(at,(k+' has-link-color').strip(),m[3])
    c=re.sub(r'<!-- wp:paragraph( \{"className":"([^"]*)"\})? -->\n<p[^>]*>(.*?)</p>\n<!-- /wp:paragraph -->',lp,c,flags=re.S)
    def ll(m):return m[0] if '<a ' not in m[0] else m[0].replace('<!-- wp:list -->\n<ul class="wp-block-list">','<!-- wp:list %s -->\n<ul class="wp-block-list has-link-color">'%json.dumps({"style":LK},separators=(',',':')))
    c=re.sub(r'<!-- wp:list -->.*?<!-- /wp:list -->',ll,c,flags=re.S)
    out.append(dict(slug=a['slug'],title=e(a['title']),excerpt=e(a['teaser']),alt=a['alt'],content=c,words=len(re.sub('<[^>]+>',' ',c).split()),refs=len(refs)))
    w=len(a['teaser'].split())
    if w>14:warn.append((a['slug'],'teaser',w))
    if '—' in c or '–' in c or re.search(r'!(?!--)',re.sub(r'<!--.*?-->|SPEAK OUT!','',c,flags=re.S)):warn.append((a['slug'],'dash/!',re.findall(r'.{20}[—–!].{10}',re.sub(r'<!--.*?-->','',c,flags=re.S))[:3]))
json.dump(dict(articles=out,step_alt={k:ALT[k] for k in sorted(used)}),open('../import.json','w'),ensure_ascii=False,indent=1)
print(len(out),'used pics',len(used),'unused',sorted(set(S)-used));print(warn);print([(x['slug'],x['words'],x['refs']) for x in out])
if len(sys.argv)>1:
    os.makedirs('r',exist_ok=True)
    json.dump([['step-'+k,S[k],900,675] for k in sorted(used)]+[['hero-'+s,Hs[HK[s]],1216,832] for s in slugs],open('r/r.json','w'))
