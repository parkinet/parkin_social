"""People, props and rooms in the 'front porch' style. Everything is drawn in code, no text inside pictures."""
import math
from porch_art import *
WHITE='#FFFFFF'; NIGHT='#26364A'; NIGHT2='#31475F'
LOOKS={ # skin, hair, top, legs, shoe
 'a':('#E9BE9C','#D9DDE1',PET,NAVY,CEDD), 'b':('#8D5A3B','#C9CDD2',CEDL,'#3F4B60','#20242A'),
 'c':('#C98F66','#4A3A33',VIO,NAVY,CEDD), 'd':('#F0CBAE','#EDEFF1','#C75B39',"#3F4B60",'#20242A'),
 'e':('#6F452E','#2B2422','#E0A93B',NAVY,CEDD), 'f':('#EBC3A2','#8A5A36',LEAFD,'#4A4F5A','#20242A')}
HAIR={'a':'short','b':'short','c':'bun','d':'bob','e':'short','f':'bob'}
def ik(a,b,l1,l2,s):
    dx,dy=b[0]-a[0],b[1]-a[1]; d=math.hypot(dx,dy) or .01
    m=l1+l2-.05
    if d>m: b=(a[0]+dx*m/d,a[1]+dy*m/d); dx,dy=b[0]-a[0],b[1]-a[1]; d=m
    k=(l1*l1-l2*l2+d*d)/(2*d); h=math.sqrt(max(0,l1*l1-k*k))
    return (a[0]+dx*k/d-s*h*dy/d, a[1]+dy*k/d+s*h*dx/d), b
def P(x,y,s=4,look='a',flip=False,hip=(0,50),lean=0,nod=0,ff=(3,0),nf=(-2,0),fh=None,nh=None,fhb=1,nhb=1,fk=1,nk=1,ft=0,nt=0,view='s',cap=None,shade=1):
    """hip, feet and hands in body units (height 100, ground 0, facing right). lean/nod in degrees forward."""
    sk,hr,top,leg,shoe=LOOKS[look]
    q=-1 if flip else 1
    X=lambda p:(x+q*p[0]*s,y-p[1]*s)
    def ln(ps,w,c): return '<polyline points="%s" fill="none" stroke="%s" stroke-width="%s" stroke-linecap="round" stroke-linejoin="round"></polyline>'%(' '.join('%.1f,%.1f'%X(p) for p in ps),c,f(w*s))
    a=math.radians(lean); up=lambda l,o=0:(hip[0]+math.sin(a)*l+math.cos(a)*o,hip[1]+math.cos(a)*l-math.sin(a)*o)
    front=view in('f','b'); so,ho=(8.2,4.4) if front else (0,0)
    sh=up(29); 
    b=math.radians(lean*.6+nod); nk0=up(33); hd=(nk0[0]+math.sin(b)*10,nk0[1]+math.cos(b)*10)
    fs,ns=(up(28,so),up(28,-so)); fhp,nhp=(up(0,ho),up(0,-ho))
    fh=fh or (fs[0]+(3 if front else 3),fs[1]-31); nh=nh or (ns[0]-(3 if front else -1),ns[1]-31)
    dark={'top':_mix(top),'leg':_mix(leg),'sk':_mix(sk,.88)}
    def legd(h,ft_,kb,tilt,c,sc):
        an=(ft_[0],ft_[1]+4.5); k,an=ik(h,an,23.5,23,(kb if not front or h[0]>hip[0] else -kb))
        t=math.radians(tilt); 
        if front: toe=(an[0]+ (1.2 if h[0]>hip[0] else -1.2),an[1]-2.6); o=ln([(an[0],an[1]-1.6),toe],6.4,sc)
        else: o=ln([(an[0]-1,an[1]-2.3),(an[0]-1+math.cos(t)*8,an[1]-2.3+math.sin(t)*8)],4.4,sc)
        return o+ln([h,k,(an[0],an[1]+.5)],8.2 if not front else 7.8,c)
    def armd(sj,h,bd,c,skc):
        e,h=ik(sj,h,16,15,-bd); w=(e[0]+(h[0]-e[0])*.78,e[1]+(h[1]-e[1])*.78)
        return ln([w,h],4.6,skc)+circ(*X(h),2.9*s,skc)+ln([sj,e,w],6.2,c)
    o=''
    fb=(-fhb if front else fhb); 
    if not front: o+=armd(fs,fh,fhb,dark['top'],dark['sk'])
    o+=legd(fhp,ff,fk,ft,dark['leg'] if not front else leg,shoe)+legd(nhp,nf,nk,nt,leg,shoe)
    o+=ln([up(30),hd],5.6,dark['sk'])
    if front: 
        o+='<polygon points="%s" fill="%s" stroke="%s" stroke-width="%s" stroke-linejoin="round"></polygon>'%(' '.join('%.1f,%.1f'%X(p) for p in [up(27.5,-7.4),up(27.5,7.4),up(-1,5),up(-1,-5)]),top,top,f(6*s))
    else:
        o+='<polygon points="%s" fill="%s" stroke="%s" stroke-width="%s" stroke-linejoin="round"></polygon>'%(' '.join('%.1f,%.1f'%X(p) for p in [up(27,-3),up(27,3.4),up(-1,3.4),up(-1,-3.4)]),top,top,f(7*s))
    # head
    hx,hy=X(hd); r=6.9*s; st=HAIR[look]; rot=q*(lean*.6+nod)
    g='<g transform="translate(%s %s) rotate(%s) scale(%s 1)">'%(f(hx),f(hy),f(rot),q)
    if view=='b':
        g+=circ(0,0,r,hr)
    elif view=='f':
        if st=='bob': g+=rect(-r*1.12,-r*.9,r*2.24,r*1.95,hr,r*.8)
        g+=circ(0,r*.08,r*.96,sk)+fill('M%s %s A%s %s 0 0 1 %s %s Q0 %s %s %s Z'%(f(-r*1.03),f(r*.02),f(r*1.03),f(r*1.03),f(r*1.03),f(r*.02),f(-r*1.0),f(-r*1.03),f(r*.02)),hr)
        if st=='bun': g+=circ(0,-r*1.15,r*.42,hr)
        g+=circ(-r*.34,r*.12,r*.085,INK)+circ(r*.34,r*.12,r*.085,INK)+path('M%s %s Q0 %s %s %s'%(f(-r*.26),f(r*.5),f(r*.66),f(r*.26),f(r*.5)),INK,s*.5,x='stroke-linecap="round"')
    else:
        if st=='bun': g+=circ(-r*1.02,-r*.25,r*.42,hr)
        g+=circ(0,0,r,sk)+fill('M%s %s l%s %s l%s %s Z'%(f(r*.9),f(-r*.12),f(r*.32),f(r*.36),f(-r*.3),f(r*.1)),sk)
        if st=='bob': g+=fill('M%s %s A%s %s 0 1 0 %s %s L%s %s Q%s %s %s %s Z'%(f(r*.62),f(-r*.85),f(r*1.07),f(r*1.07),f(-r*.95),f(r*.95),f(-r*.1),f(r*.98),f(-r*.1),f(-r*.3),f(r*.62),f(-r*.85)),hr)
        else: g+=fill('M%s %s A%s %s 0 1 0 %s %s Q%s %s %s %s Q%s %s %s %s Z'%(f(r*.72),f(-r*.74),f(r*1.04),f(r*1.04),f(-r*.72),f(r*.75),f(-r*.35),f(r*.3),f(-r*.22),f(-r*.12),f(-r*.1),f(-r*.55),f(r*.72),f(-r*.74)),hr)
        g+=circ(r*.52,-r*.02,r*.085,INK)+path('M%s %s q%s %s %s %s'%(f(r*.5),f(r*.5),f(r*.18),f(r*.1),f(r*.32),f(-r*.04)),INK,s*.5,x='stroke-linecap="round"')
        if st!='bob': g+=circ(-r*.12,r*.1,r*.17,dark['sk'])
    o+=g+'</g>'
    if front: o+=armd(fs,fh,-fhb,dark['top'],sk)
    o+=armd(ns,nh,nhb,dark['top'] if front else _mix(top,.9),sk)
    return o
def _mix(c,k=.8):
    v=[int(c[i:i+2],16) for i in(1,3,5)]; return '#%02X%02X%02X'%tuple(int(a*k) for a in v)
SIT=dict(hip=(0,27),ff=(23,0),nf=(20,0),fh=(20,31),nh=(17,30))
# ---------- props
def chair(x,y,s=4,flip=False,arms=True,c=CED):
    q=-1 if flip else 1; R=lambda a,b,w,h,cc,r=0: rect(x+(a*s if q>0 else -(a+w)*s),y-(b+h)*s,w*s,h*s,cc,r)
    o=R(-12,0,3.4,50,_mix(c))+R(13,0,3.4,20,_mix(c))+R(-12,19,29,3.6,CEDL,3)+R(-12.6,44,4.6,8,CEDL,3)
    return o
def armr(x,y,s=4,flip=False):
    q=-1 if flip else 1; R=lambda a,b,w,h,cc,r=0: rect(x+(a*s if q>0 else -(a+w)*s),y-(b+h)*s,w*s,h*s,cc,r)
    return R(12.5,20,3,16,CED)+R(-11,35,28,3.2,CEDL,4)
def table(x,y,w,h=150): return rect(x+24,y-h,14,h,CEDD)+rect(x+w-38,y-h,14,h,CEDD)+rect(x,y-h-14,w,16,CEDL,3)+rect(x,y-h,w,7,CED)
def rail(x0,x1,y,base,n=3,w=20):
    o=''
    for i in range(n):
        px=x0+(x1-x0)*(i+.5)/n; o+=rect(px-7,y,14,base-y,CED)+rect(px-7,y,4,base-y,CEDL)+rect(px-14,y-6,28,w+10,NAVY,4)
    return o+rect(x0,y,x1-x0,w,PET,w/2)
def siding(W,H,c=WALL,l=WL,step=46): return rect(0,0,W,H,c)+''.join(rect(0,i,W,3,l) for i in range(step,H,step))
def floor(W,H,y,c='#D9B48C',l='#C49A70'): return rect(0,y,W,H-y,c)+''.join(rect(0,y+k,W,3,l) for k in range(26,H-y,34))+rect(0,y,W,8,CEDD)
def window(x,y,w,h,sky=SUN,night=False):
    o=rect(x-14,y-14,w+28,h+28,WHITE,3)+rect(x,y,w,h,NIGHT if night else sky)
    if night: o+=circ(x+w*.68,y+h*.3,min(w,h)*.14,SUN)+circ(x+w*.68+min(w,h)*.06,y+h*.27,min(w,h)*.125,NIGHT)+circ(x+w*.2,y+h*.25,3,WHITE)+circ(x+w*.35,y+h*.6,2.5,WHITE)+circ(x+w*.86,y+h*.68,2.5,WHITE)
    return o+rect(x+w/2-5,y,10,h,WHITE)+rect(x,y+h/2-5,w,10,WHITE)+rect(x-22,y+h+14,w+44,14,STL)
def doorway(x,y,w,h,inside=SUN):  # y = floor
    return rect(x-20,y-h-20,w+40,h+20,WHITE)+rect(x,y-h,w,h,inside)
def lamp(x,y,h=130,on=True): 
    o=''
    if on: o+='<circle cx="%s" cy="%s" r="150" fill="%s" opacity=".35"></circle>'%(f(x),f(y-h+20),SUN)
    return o+rect(x-4,y-h+30,8,h-30,CEDD)+rect(x-30,y-8,60,8,CEDD,4)+poly([(x-28,y-h),(x+28,y-h),(x+46,y-h+54),(x-46,y-h+54)],SUN if on else STL)
def bed(x,y,w,s=1,quilt=PET,q2='#0A7F90'):
    return rect(x-14,y-190*s,18,190*s,CED,4)+rect(x+w-6,y-110*s,18,110*s,CED,4)+rect(x,y-60*s,w,26*s,CEDD)+rect(x+4,y-104*s,w-8,48*s,WHITE,14)
def quilt(x,y,w,s=1,c=PET,c2='#1B8291'):
    o='<path d="M%s %s Q%s %s %s %s H%s V%s H%s Z" fill="%s"></path>'%(f(x),f(y-104*s),f(x+w*.15),f(y-146*s),f(x+w*.45),f(y-142*s),f(x+w),f(y-54*s),f(x),c)
    return o+''.join(rect(x+w*k,y-(120)*s,10,66*s,c2) for k in(.25,.5,.75))
def glass(x,y,h=80,w=46,c='#9CCFDA'): return poly([(x-w/2,y-h),(x+w/2,y-h),(x+w/2-5,y),(x-w/2+5,y)],WHITE)+poly([(x-w/2+3,y-h*.72),(x+w/2-3,y-h*.72),(x+w/2-7,y-4),(x-w/2+7,y-4)],c)
def bowl(x,y,w,c=NAVY): return fill('M%s %s h%s q%s %s %s %s h%s q%s %s %s %s Z'%(f(x-w/2),f(y-w*.36),f(w),f(-w*.04),f(w*.34),f(-w*.3),f(w*.36),f(-w*.4),f(-w*.26),f(-w*.02),f(-w*.3),f(-w*.36)),c)
def cup(x,y,s=2.4,c=WHITE,flip=False): return '<g transform="translate(%s %s) scale(%s)">%s</g>'%(f(x),f(y),s,mug(0,0,c,flip))
def clock(x,y,r,hh=9,mm=0,c=WHITE):
    a=math.radians(hh*30+mm/2-90); b=math.radians(mm*6-90)
    return circ(x,y,r+9,NAVY)+circ(x,y,r,c)+''.join(circ(x+math.cos(math.radians(k*30))*r*.82,y+math.sin(math.radians(k*30))*r*.82,r*.045,NAVY) for k in range(12))+path('M%s %s L%s %s'%(f(x),f(y),f(x+math.cos(a)*r*.48),f(y+math.sin(a)*r*.48)),NAVY,r*.1,x='stroke-linecap="round"')+path('M%s %s L%s %s'%(f(x),f(y),f(x+math.cos(b)*r*.7),f(y+math.sin(b)*r*.7)),PET,r*.07,x='stroke-linecap="round"')
def shoe(x,y,s=1,c=CEDL,flip=False):
    return '<g transform="translate(%s %s) scale(%s %s)">%s</g>'%(f(x),f(y),f(-s if flip else s),f(s),fill('M0 0 V-46 Q18 -40 38 -46 Q60 -26 96 -22 Q112 -18 112 0 Z',c)+rect(-2,-6,116,12,WHITE,5)+path('M42 -36 l16 -8 M54 -29 l16 -8 M67 -23 l14 -8',WHITE,4,x='stroke-linecap="round"'))
def pillbox(x,y,n=4,w=52,c=PET): return ''.join(rect(x+i*(w+4),y-44,w,44,c if i%2==0 else '#1B8291',6)+rect(x+i*(w+4)+6,y-38,w-12,20,SKY,4) for i in range(n))
def arc_sound(x,y,n,r0,dr,c=PET,w=9): return ''.join(path('M%s %s A%s %s 0 0 1 %s %s'%(f(x+math.cos(.7)*(r0+i*dr)),f(y-math.sin(.7)*(r0+i*dr)),f(r0+i*dr),f(r0+i*dr),f(x+math.cos(.7)*(r0+i*dr)),f(y+math.sin(.7)*(r0+i*dr))),c,w,x='stroke-linecap="round"') for i in range(n))
def paper(x,y,w,h,lines=5,rot=0,c=WHITE):
    return '<g transform="rotate(%s %s %s)">%s</g>'%(rot,f(x+w/2),f(y+h/2),rect(x,y,w,h,c,4)+''.join(rect(x+w*.12,y+h*(.2+.72*i/max(1,lines)),w*(.76 if i%3!=2 else .5),5,STONE,2) for i in range(lines)))
def tree(x,y,h,c=LEAF): return rect(x-9,y-h*.5,18,h*.5,CEDD)+circ(x,y-h*.68,h*.3,c)+circ(x-h*.2,y-h*.54,h*.2,LEAFD)+circ(x+h*.2,y-h*.54,h*.21,c)
def path_bg(W,H,g):  # outdoors
    return rect(0,0,W,H,SKY)+circ(W*.84,H*.2,H*.09,SUN)+'<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s"></ellipse>'%(f(W*.25),f(g+20),f(W*.5),f(H*.2),LEAFL)+'<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s"></ellipse>'%(f(W*.85),f(g+20),f(W*.45),f(H*.15),'#8FBDB6')+rect(0,g,W,H-g,LEAF)+rect(0,g+10,W,(H-g)*.55,STONE)+rect(0,g+10,W,6,STL)
def svg(W,H,body): return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d">%s</svg>'%(W,H,W,H,body)
