# Illustrations for direction B. All geometry in px units, rail centre lines on the page grid.
PET='#006878';NAVY='#2B3240';INK='#20242A';CED='#7A4A2E';CEDL='#96603D';CEDD='#5C3520';VIO='#6A33B0'
SKY='#DDECF2';WALL='#CADDE3';WL='#B4CCD4';SH='#A3BFC9';SUN='#FFE8AE';STONE='#B3C8CF';STL='#94AFB8';TOP='#FFF8E6';RIS='#FFE2A0';LEAF='#5E9A94';LEAFD='#3B7C7A';LEAFL='#A5CBC5'
def f(v): return ('%.1f'%v).rstrip('0').rstrip('.')
def poly(p,fill,x=''): return '<polygon points="%s" fill="%s"%s></polygon>'%(' '.join(f(a)+','+f(b) for a,b in p),fill,(' '+x if x else ''))
def rect(x,y,w,h,fill,r=0,x2=''): return '<rect x="%s" y="%s" width="%s" height="%s" fill="%s"%s%s></rect>'%(f(x),f(y),f(w),f(h),fill,' rx="%s"'%f(r) if r else '',' '+x2 if x2 else '')
def path(d,stroke,w,fill='none',x=''): return '<path d="%s" fill="%s" stroke="%s" stroke-width="%s" %s></path>'%(d,fill,stroke,f(w),x or 'stroke-linecap="butt"')
def fill(d,c,x=''): return '<path d="%s" fill="%s" %s></path>'%(d,c,x)
def circ(x,y,r,c): return '<circle cx="%s" cy="%s" r="%s" fill="%s"></circle>'%(f(x),f(y),f(r),c)
def txt(x,y,s,t,c,w=800,a='start',fam="Aleo, Georgia, serif"): return '<text x="%s" y="%s" font-size="%s" font-weight="%s" fill="%s" text-anchor="%s" font-family="%s">%s</text>'%(f(x),f(y),f(s),w,c,a,fam,t)

def post(x,top,base,w,cap=True):
    o=rect(x-w/2,top,w,base-top,CED)+rect(x-w/2,top,w*.26,base-top,CEDL)
    o+=path('M%s %s V%s M%s %s V%s'%(f(x+w*.12),f(top+34),f(base-46),f(x+w*.3),f(top+62),f(base-22)),CEDD,1.6)
    if cap:
        o+=rect(x-w/2-6,top-12,w+12,12,CEDD)+poly([(x-w/2-1,top-12),(x-w/2+7,top-21),(x+w/2-7,top-21),(x+w/2+1,top-12)],CEDL)
    o+=rect(x-w/2-6,base-14,w+12,14,NAVY)
    return o
def saddle(x,y,rw,w):  # steel saddle that holds the rail to a post, two bolts
    return rect(x-w/2,y-rw/2-6,w,rw+12,NAVY,4)
def bolts(x,y,w): return circ(x-w/2+6,y,2.6,'#DDECF2')+circ(x+w/2-6,y,2.6,'#DDECF2')

def salvia(x,base,h,lean=0,c=VIO):
    o=path('M%s %s Q%s %s %s %s'%(f(x),f(base),f(x+lean*.2),f(base-h*.5),f(x+lean),f(base-h)),LEAFD,3)
    n=7
    for i in range(n):
        t=.5+.5*i/(n-1); px=x+lean*t*t; py=base-h*t; r=6.2-3.6*i/(n-1)
        o+=circ(px-r*.6,py,r*.8,c)+circ(px+r*.6,py+2,r*.8,c)
    return o
def grass(x,base,h,n,spread,c):
    o=''
    for i in range(n):
        k=(i/(n-1)-.5)*2; hx=x+k*spread; hh=h*(1-.35*k*k)
        o+=fill('M%s %s Q%s %s %s %s Q%s %s %s %s Z'%(f(x+k*spread*.35-3),f(base),f(x+k*spread*.4),f(base-hh*.7),f(hx),f(base-hh),f(x+k*spread*.5+4),f(base-hh*.6),f(x+k*spread*.35+4),f(base)),c)
    return o
def planter(x,y,w,h):
    o=grass(x+w*.5,y+4,96,11,w*.62,LEAF)+grass(x+w*.5,y+4,62,8,w*.5,LEAFD)
    for dx,hh,l in [(.2,92,-14),(.36,112,-6),(.52,124,4),(.68,104,12),(.84,84,20)]: o+=salvia(x+w*dx,y+4,hh,l)
    o+=poly([(x,y),(x+w,y),(x+w-10,y+h),(x+10,y+h)],NAVY)+poly([(x,y),(x+w*.24,y),(x+w*.24+4,y+h),(x+10,y+h)],'#475468')
    o+=rect(x-6,y-6,w+12,14,'#1D2330')+rect(x-6,y-6,w*.27,14,'#5B6A80')
    return o
def mug(x,y,c='#FFFFFF',flip=False):
    s=-1 if flip else 1
    return path('M%s %s q%s 0 %s 9 q0 9 %s 9'%(f(x+s*11),f(y-19),f(s*9),f(s*9),f(-s*9)),c,4)+fill('M%s %s h22 v18 q0 5 -5 5 h-12 q-5 0 -5 -5 Z'%(f(x-11),f(y-23)),c)
def bench(x,base,w,h,seat,rail=True):
    """porch bench in elevation; h: height of top rail over floor"""
    o='';lw=22
    for px in (x+34,x+w-34-lw*.7): o+=rect(px,base-seat,lw*.7,seat-8,CEDD)
    n=int((w-2*lw)/40); gap=(w-2*lw)/n
    for i in range(n): o+=rect(x+lw+gap*i+gap*.5-9,base-h+4,18,h-seat,CEDL if i%4==1 else CED)
    o+=rect(x,base-h,lw,h,CED)+rect(x,base-h,7,h,CEDL)+rect(x+w-lw,base-h,lw,h,CED)+rect(x+w-lw,base-h,7,h,CEDL)
    o+=rect(x+lw,base-seat-34,w-2*lw,14,CED)
    o+=rect(x-8,base-seat-8,w+16,12,CEDL)+rect(x-8,base-seat+4,w+16,15,CEDD)
    if rail: o+=rect(x-6,base-h-10,w+12,16,CED)+rect(x-6,base-h-10,w+12,5,CEDL)
    # arms
    ay=base-seat-52
    o+=rect(x-8,ay,40,13,CEDL,4)+rect(x+w-32,ay,40,13,CEDL,4)
    return o

