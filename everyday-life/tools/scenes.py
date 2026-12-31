from draw import *
W,H=1216,832; w,h=600,450
def room(W,H,g,win=None,night=False,c=None):
    o=siding(W,g,*( (NIGHT2,'#2B3F55') if night else (WALL,WL))) + floor(W,H,g,*(('#7D6A5E','#6C5A50') if night else ('#D9B48C','#C49A70')))
    if win: o+=window(*win,night=night)
    return o
def lying(x,y,s,look,on_side=False):  # head left, on back
    sk,hr,top,leg,sh=LOOKS[look]; r=6.9*s
    return circ(x,y,r,sk)+fill('M%s %s A%s %s 0 0 1 %s %s Z'%(f(x+r*.2),f(y-r*1.02),f(r*1.04),f(r*1.04),f(x-r*.1),f(y+r*1.03)),hr) if False else circ(x-2,y,r*1.04,hr)+circ(x+r*.22,y-r*.02,r*.9,sk)+path('M%s %s q%s %s %s 0'%(f(x+r*.2),f(y-r*.35),f(r*.16),f(r*.14),f(r*.3)),INK,s*.5)+path('M%s %s v%s'%(f(x+r*.85),f(y-r*.2),f(r*.4)),INK,s*.45)
def plate(x,y,r): return '<g transform="translate(%s %s)">%s</g>'%(f(x),f(y),circ(0,0,r,WHITE)+circ(0,0,r*.8,'#F1F5F7')+fill('M0 0 L0 %s A%s %s 0 0 1 0 %s Z'%(f(-r*.72),f(r*.72),f(r*.72),f(r*.72)),LEAF)+fill('M0 0 L%s 0 A%s %s 0 0 1 0 %s Z'%(f(-r*.72),f(r*.72),f(r*.72),f(-r*.72)),'#E0A93B')+fill('M0 0 L0 %s A%s %s 0 0 1 %s 0 Z'%(f(r*.72),f(r*.72),f(r*.72),f(-r*.72)),'#C9825E')+circ(r*.3,-r*.3,r*.12,LEAFD)+circ(r*.45,r*.05,r*.13,'#C75B39')+circ(r*.22,r*.35,r*.11,LEAFL))
def spoon(x,y,L,fat=False,rot=0,fork=False):
    b=rect(-5,0,10,L,STL,5)+('<ellipse cx="0" cy="-14" rx="17" ry="26" fill="%s"></ellipse>'%STL if not fork else ''.join(rect(-15+k*10,-40,5,34,STL,2) for k in range(4))+rect(-15,-10,35,14,STL,6))
    if fat: b+=rect(-17,L*.42,34,L*.58,PET,14)
    return '<g transform="translate(%s %s) rotate(%s)">%s</g>'%(f(x),f(y),rot,b)
def clip(x,y,ww,hh,rows=5,checks=True,rot=0):
    o=rect(x,y,ww,hh,CED,8)+rect(x+12,y+22,ww-24,hh-34,WHITE)+rect(x+ww*.32,y-8,ww*.36,26,NAVY,5)
    for i in range(rows):
        yy=y+44+i*(hh-70)/rows
        if checks: o+=rect(x+26,yy,16,16,SKY if i>1 else PET,3)
        o+=rect(x+(54 if checks else 28),yy+5,ww-(96 if i%2 else 82),6,STONE,3)
    return '<g transform="rotate(%s %s %s)">%s</g>'%(rot,f(x+ww/2),f(y+hh/2),o)
def car(x,y,s=1,c=PET,door=False):
    o=fill('M0 -60 Q6 -108 60 -112 L120 -176 Q128 -186 144 -186 H288 Q304 -186 314 -174 L362 -114 Q430 -108 436 -66 V-38 H0 Z',c)+poly([(140,-116),(180,-168),(214,-168),(214,-116)],SKY)+poly([(228,-116),(228,-168),(290,-168),(332,-116)],SKY)
    o+=rect(0,-52,436,14,_mix(c))+circ(96,-34,38,INK)+circ(96,-34,17,STL)+circ(340,-34,38,INK)+circ(340,-34,17,STL)+rect(420,-88,16,16,SUN,4)+rect(244,-104,28,7,SKY,3)
    return '<g transform="translate(%s %s) scale(%s)">%s</g>'%(f(x),f(y),s,o)
from draw import _mix
def toilet(x,y,s=1): return '<g transform="translate(%s %s) scale(%s)">%s</g>'%(f(x),f(y),s,rect(-70,-190,46,100,WHITE,6)+rect(-74,-200,54,14,STL,4)+rect(-36,-108,118,18,STL,8)+fill('M-34 -90 H76 Q74 -40 40 -30 L46 0 H-20 L-16 -36 Q-34 -50 -34 -90 Z',WHITE))
def feet(x,y,rot=0,s=1,c=NAVY): return '<g transform="translate(%s %s) rotate(%s) scale(%s)">%s</g>'%(f(x),f(y),rot,s,''.join('<ellipse cx="%d" cy="0" rx="13" ry="25" fill="%s"></ellipse>'%(k,c) for k in(-19,19)))
def hand(x,y,s=1,c='#E9BE9C',open_=True,flip=False):
    q=-1 if flip else 1; o=rect(-26,-8,52,86,c,18)+rect(-24,60,48,70,PET,6)
    an=(-24,-8,8,24) if open_ else (-7,-2,3,8)
    for k,(a,L) in enumerate(zip(an,(66,80,76,58))): o+='<g transform="translate(%d 6) rotate(%d)"><rect x="-8" y="-%d" width="16" height="%d" rx="8" fill="%s"></rect></g>'%(-19+k*12.5,a,L,L+8,c)
    o+='<g transform="translate(-20 44) rotate(%d)"><rect x="-8.5" y="-62" width="17" height="66" rx="8.5" fill="%s"></rect></g>'%(-58 if open_ else -25,c)
    return '<g transform="translate(%s %s) scale(%s %s)">%s</g>'%(f(x),f(y),f(q*s),s,o)
def drops(x,y,n=3): return ''.join(fill('M%s %s q18 26 0 40 q-18 -14 0 -40 Z'%(f(x+i*44),f(y)),'#5AA9BD') for i in range(n))
def leafbowl(x,y,ww): return circ(x-ww*.2,y-ww*.38,ww*.15,LEAF)+circ(x+ww*.02,y-ww*.44,ww*.17,LEAFD)+circ(x+ww*.24,y-ww*.38,ww*.13,'#C75B39')+circ(x-ww*.34,y-ww*.36,ww*.1,'#E0A93B')+bowl(x,y,ww)
def hook_coat(x,y,s=1,c=NAVY,hat=True): return '<g transform="translate(%s %s) scale(%s)">%s</g>'%(f(x),f(y),s,(fill('M-52 -26 H52 Q44 -40 34 -42 Q32 -78 0 -78 Q-32 -78 -34 -42 Q-44 -40 -52 -26 Z',_mix(c,.75)) if hat else '')+fill('M-20 -6 Q0 -20 20 -6 L66 22 L86 190 L56 196 L52 250 H-52 L-56 196 L-86 190 L-66 22 Z',c)+path('M0 -4 V250',_mix(c,.7),5))
def basket(x,y): return rect(x-60,y-60,120,60,CEDL,8)+''.join(rect(x-60,y-60+k,120,4,CED) for k in(16,34))
def phone(x,y,s=1,c=NAVY): return '<g transform="translate(%s %s) scale(%s)">%s</g>'%(f(x),f(y),s,rect(-34,-64,68,128,c,12)+rect(-27,-50,54,96,SKY,4)+circ(0,54,5,SKY))
def bus(x,y,s=1): return '<g transform="translate(%s %s) scale(%s)">%s</g>'%(f(x),f(y),s,rect(0,-190,430,160,'#E0A93B',18)+''.join(rect(24+k*76,-166,62,58,SKY,6) for k in range(4))+rect(334,-166,70,126,SKY,6)+rect(0,-76,330,12,'#B98420')+circ(90,-28,34,INK)+circ(90,-28,14,STL)+circ(320,-28,34,INK)+circ(320,-28,14,STL))
def bag(x,y,s=1): return '<g transform="translate(%s %s) scale(%s)">%s</g>'%(f(x),f(y),s,path('M-50 -130 Q-50 -190 0 -190 Q50 -190 50 -130',NAVY,14)+rect(-120,-134,240,134,PET,16)+rect(-120,-96,240,12,'#1B8291')+rect(-34,-76,68,46,WHITE,5)+rect(-22,-62,44,5,STONE)+rect(-22,-50,30,5,STONE))
def bottle(x,y,s=1): return '<g transform="translate(%s %s) scale(%s)">%s</g>'%(f(x),f(y),s,rect(-24,-86,48,86,'#D98A2B',7)+rect(-28,-104,56,22,WHITE,5)+rect(-24,-62,48,36,WHITE)+rect(-16,-54,32,5,STONE)+rect(-16,-43,22,5,STONE))
def cuff(x,y,s=1): return '<g transform="translate(%s %s) scale(%s)">%s</g>'%(f(x),f(y),s,path('M70 -50 Q130 -90 150 -40',NAVY,8)+rect(-70,-96,150,96,WHITE,12)+rect(-54,-82,92,52,SKY,5)+circ(60,-56,11,PET)+rect(-46,-72,44,10,NAVY,3)+rect(-46,-52,32,10,NAVY,3)+rect(140,-62,96,62,NAVY,16))
S={}
def st(fn): S[fn.__name__]=svg(w,h,fn()); return fn
G=360
R=lambda win=None,n=False:room(w,h,G,win,n)
@st
def walk(): return path_bg(w,h,340)+P(230,400,3,'d',hip=(0,49),lean=4,ff=(15,1),nf=(-15,3),nt=-28,ft=14,fh=(-13,58),nh=(15,60))+P(400,400,3.15,'b',hip=(0,49),lean=4,ff=(-15,3),nf=(15,1),ft=-28,nt=14,fh=(15,60),nh=(-13,57))
@st
def taichi(): return path_bg(w,h,340)+tree(90,345,190)+P(330,405,3.4,'c',view='f',hip=(-2,44),ff=(17,0),nf=(-17,0),fh=(28,62),nh=(-24,74))
@st
def stretch(): return R((60,60,110,120))+chair(300,420,3.3)+P(300,420,3.3,'a',**{**SIT,'fh':(19,91),'nh':(16,93),'nod':-10})
@st
def twist(): return R((430,60,110,120))+chair(300,420,3.3)+P(300,420,3.3,'f',**{**SIT,'fh':(-12,46),'nh':(-13,52),'nod':-4,'lean':-3})
@st
def sit1(): return R((60,60,110,120))+chair(300,420,3.3)+P(306,420,3.3,'e',**{**SIT,'ff':(19,0),'nf':(16,0)})+armr(300,420,3.3)
@st
def sit2(): return R((60,60,110,120))+chair(290,420,3.3)+P(308,420,3.3,'e',hip=(0,28),lean=38,ff=(13,0),nf=(10,0),fh=(12,37),nh=(9,37))+armr(290,420,3.3)
@st
def sit3(): return R((60,60,110,120))+chair(260,420,3.3)+armr(260,420,3.3)+P(320,420,3.3,'e',ff=(4,0),nf=(-1,0))
@st
def wallpush(): return R((60,70,110,120))+rect(480,0,120,h,STL)+rect(480,0,8,h,'#7F9FAA')+P(330,420,3.35,'c',hip=(5,49),lean=14,ff=(-4,0),nf=(-9,0),fh=(43,79),nh=(43,75),fhb=1)
@st
def heelraise(): return R((60,60,110,120))+rect(420,238,180,182,WHITE)+rect(404,224,196,18,CEDL)+P(330,408,3.35,'d',ff=(3,0),nf=(-1,0),ft=-32,nt=-32,fh=(22,55),nh=(21,56))
@st
def shift(): return R()+rect(0,236,600,18,CEDL)+rect(0,254,600,150,WHITE)+P(300,430,3.4,'a',view='b',hip=(6,48),ff=(12,0),nf=(-15,2),fh=(34,59),nh=(-23,59))+path('M240 50 H360 M264 30 L240 50 L264 70 M336 30 L360 50 L336 70',PET,10,x='stroke-linecap="round" stroke-linejoin="round"')
@st
def sidestep(): return R()+rect(0,236,600,18,CEDL)+rect(0,254,600,150,WHITE)+P(290,430,3.4,'f',view='b',hip=(0,48),ff=(19,0),nf=(-10,0),fh=(29,59),nh=(-29,59))+path('M250 50 H350 M326 30 L350 50 L326 70',PET,10,x='stroke-linecap="round" stroke-linejoin="round"')
@st
def arcfeet(): return rect(0,0,w,h,'#D9B48C')+''.join(rect(0,k,w,3,'#C49A70') for k in range(40,450,44))+''.join(feet(300+170*math.cos(math.radians(a)),385-250*math.sin(math.radians(a)),90-a-90+0,1.05) for a in(170,130,90,50,10))+path('M130 420 Q130 60 300 60',PET,0)
@st
def fstop(): return R()+doorway(420,G,120,270)+P(250,420,3.4,'b',ff=(4,0),nf=(0,0))
@st
def fbreathe(): return R()+doorway(420,G,120,270)+P(250,420,3.4,'b',ff=(4,0),nf=(0,0),nh=(8,68),nod=-6)+arc_sound(290,110,2,24,18,'#5AA9BD',7)
@st
def fshift(): return R()+doorway(420,G,120,270)+P(250,420,3.4,'b',view='f',hip=(5,48),ff=(9,0),nf=(-11,1))+path('M190 60 H310 M210 42 L190 60 L210 78 M290 42 L310 60 L290 78',PET,9,x='stroke-linecap="round" stroke-linejoin="round"')
@st
def fstep(): return R()+doorway(420,G,120,270)+rect(300,412,16,30,VIO)+P(270,420,3.4,'b',hip=(0,48),ff=(20,7),nf=(-7,0),ft=20,fh=(-10,56),nh=(12,58))
@st
def bedroll():
    return R(None)+bed(60,420,480)+P(170,316,3.0,'a',hip=(0,0)) if False else R((400,50,110,110))+bed(60,430,480)+lying(130,316,4,'a')+quilt(160,430,376)+path('M250 180 Q320 130 390 180 M366 168 L390 180 L394 152',PET,10,x='stroke-linecap="round" stroke-linejoin="round"')
@st
def bedsit(): return R((60,60,110,110))+rect(150,300,330,60,WHITE,12)+rect(150,322,330,52,PET)+rect(140,374,350,20,CEDD)+rect(150,394,16,30,CED)+rect(464,394,16,30,CED)+P(330,426,3.25,'a',hip=(0,42),ff=(17,0),nf=(12,0),fh=(-6,42),nh=(-9,42),lean=6)
@st
def carsit(): return path_bg(w,h,340)+'<g transform="translate(20 420) scale(1.28)">%s</g>'%(fill('M0 -60 Q6 -108 60 -112 L120 -186 H300 V-38 H0 Z',PET)+poly([(140,-120),(182,-172),(284,-172),(284,-40),(140,-40)],'#24333F')+rect(150,-66,80,22,CEDL,8)+rect(146,-128,22,70,CEDL,8)+circ(70,-34,36,INK)+circ(70,-34,16,STL))+P(262,426,2.75,'f',hip=(0,35),ff=(23,2),nf=(20,1),fh=(24,50),nh=(6,34),lean=-2)
@st
def bigwrite(): return rect(0,0,w,h,CEDL)+''.join(rect(0,k,w,4,CED) for k in range(60,450,90))+'<g transform="rotate(-4 300 225)">%s</g>'%(rect(90,40,420,370,WHITE,6)+''.join(rect(110,120+k*90,380,4,'#9CCFDA') for k in range(4))+path('M130 210 C150 110 190 110 180 180 C172 230 150 210 170 190 C200 160 220 110 240 130 C260 150 226 232 252 210 C280 180 290 110 312 130 C330 150 296 232 326 210 C350 180 360 110 384 130 C400 150 368 232 400 208',NAVY,9,x='stroke-linecap="round"'))+'<g transform="translate(410 215) rotate(38)">%s</g>'%(rect(-15,-6,30,150,VIO,13)+poly([(-10,0),(10,0),(0,-26)],SUN)+rect(-18,40,36,56,NAVY,16))
@st
def handopen(): return rect(0,0,w,h,SKY)+hand(190,250,1.55)+hand(420,250,1.55,open_=False)
@st
def pegs(): return rect(0,0,w,h,WALL)+rect(0,330,w,120,CEDL)+rect(90,120,420,8,NAVY)+''.join(rect(130+k*90,100,20,64,CED if k%2 else PET,5) for k in range(4))+hand(470,290,1.2,'#8D5A3B',False)+rect(90,120,10,220,NAVY)+circ(180,300,34,'#E0A93B')+circ(250,306,28,VIO)
@st
def water(): return room(w,h,320)+rect(0,320,w,130,CEDL)+rect(0,320,w,10,CED)+glass(200,400,150,92)+glass(330,400,150,92)+cup(450,398,4,PET)
@st
def fiber(): return room(w,h,300)+rect(0,300,w,150,CEDL)+rect(0,300,w,10,CED)+leafbowl(210,410,250)+bowl(450,410,150,PET)+''.join('<ellipse cx="%d" cy="%d" rx="20" ry="14" fill="#4B2E4F"></ellipse>'%(408+k*28,352-(k%2)*12) for k in range(4))
@st
def stool(): return R((420,60,110,120))+rect(150,414,1,1,CED)+toilet(200,424,1.05)+rect(272,384,96,14,CEDL,4)+rect(282,398,12,26,CED)+rect(346,398,12,26,CED)+P(205,424,3.2,'d',hip=(0,34),lean=20,ff=(29,12),nf=(26,12),fh=(26,42),nh=(23,41))
@st
def traffic(): return rect(0,0,w,h,'#F3D9C4')+rect(280,0,70,150,'#C9825E')+rect(280,300,70,150,'#C9825E')+''.join(circ(x,y,24,'#E0A93B') for x,y in[(90,110),(60,210),(130,180),(190,130),(110,290),(200,250),(240,190),(170,340),(60,350)])+''.join(rect(x-26,y-13,52,26,PET,13) for x,y in[(210,310),(315,225),(130,60)])+''.join(circ(x,y,24,'#E0A93B') for x,y in[(420,190),(480,260)])+rect(500,130,52,26,PET,13)
@st
def log(): return rect(0,0,w,h,WALL)+rect(0,330,w,120,CEDL)+clip(170,40,240,340,6)+pillbox(430,400,2)+'<g transform="translate(110 400) rotate(-20)">%s</g>'%rect(-6,-160,14,160,VIO,6)
@st
def talk(): return R((245,50,110,110))+chair(130,420,3.2)+P(130,420,3.2,'d',**{**SIT,'nh':(22,50)})+chair(470,420,3.2,True)+P(470,420,3.2,'e',True,**{**SIT,'nh':(20,40),'fh':(22,42)})
@st
def platepic(): return rect(0,0,w,h,CEDL)+''.join(rect(0,k,w,4,CED) for k in range(60,450,90))+plate(300,225,160)+spoon(90,150,210,rot=0,fork=True)+spoon(510,150,210)
@st
def adaptive(): return rect(0,0,w,h,CEDL)+rect(110,60,330,330,'#1B8291',24)+plate(275,225,135)+path('M150 285 A138 138 0 0 0 400 285',NAVY,16)+spoon(510,130,250,True)
@st
def upright(): return R((60,50,110,110))+table(300,420,240,150)+plate(0,0,1)+chair(220,420,3.3)+P(220,420,3.3,'a',**{**SIT,'fh':(24,49),'nh':(22,49)})+rect(330,250,90,8,WHITE,4)+glass(470,256,62,38)
@st
def sip(): return R((60,50,110,110))+table(300,420,240,150)+chair(220,420,3.3)+P(220,420,3.3,'d',**{**SIT,'nh':(15,68),'fh':(24,49),'nod':8})+glass(284,196,44,30)+rect(360,250,90,8,WHITE,4)
@st
def quiet(): return R()+rect(70,70,170,110,NAVY,8)+rect(80,80,150,90,'#475468',4)+table(330,420,230,150)+rect(390,250,100,8,WHITE,4)+chair(250,420,3.3)+P(250,420,3.3,'c',**{**SIT,'fh':(24,48),'nh':(25,50),'nod':6})
@st
def wrist(): return rect(0,0,w,h,SKY)+rect(256,190,88,130,'#C98F66',20)+hand(300,190,1.7,'#C98F66',False)+rect(243,268,114,64,WHITE,12)+rect(243,290,114,10,VIO)+rect(243,308,114,6,PET)
@st
def morning(): return path_bg(w,h,340)+circ(150,130,58,'#F4CB72')+P(340,405,3.3,'f',hip=(0,49),lean=3,ff=(14,1),nf=(-14,3),nt=-26,ft=12,fh=(-12,58),nh=(14,60))
@st
def darkbed(): return R((400,46,120,120),True)+bed(50,430,490)+lying(124,316,4,'c')+quilt(156,430,380)
@st
def diary(): return room(w,h,300)+rect(0,300,w,150,CEDL)+paper(140,80,150,300,8)+paper(292,80,150,300,8)+rect(288,76,8,308,PET)+'<g transform="translate(480 390) rotate(30)">%s</g>'%rect(-7,-190,15,190,VIO,7)
@st
def mat(): return R((420,46,110,110),True)+bed(40,410,330)+lying(108,298,3.7,'b')+quilt(136,410,230)+rect(386,398,200,26,VIO,10)+rect(386,398,200,9,'#8A5BC7',5)
@st
def clearstand(): return R((420,46,110,110),True)+rect(180,240,170,180,CED,4)+rect(170,228,190,16,CEDL,3)+rect(196,262,138,60,CEDL,3)+circ(265,292,7,SUN)+rect(196,336,138,66,CEDL,3)+rect(214,214,100,14,WHITE,6)+path('M430 380 Q520 380 520 290 M496 316 L520 290 L544 316',SUN,9,x='stroke-linecap="round" stroke-linejoin="round"')+rect(400,366,60,54,STL,6)
@st
def pillowwall(): return R(None,True)+bed(30,430,540)+lying(150,316,3.8,'b')+rect(270,236,66,90,WHITE,20)+rect(276,250,5,60,STONE)+lying(400,316,3.8,'f')+quilt(90,455,470)
@st
def naps(): return R()+clock(130,130,64,1,0)+chair(330,420,3.5)+P(330,420,3.5,'b',**{**SIT,'lean':-8,'nod':14,'ff':(30,0),'nf':(27,0)})+armr(330,420,3.5)+rect(290,300,130,60,VIO,18)
@st
def plan(): return room(w,h,h)+rect(90,60,420,320,WHITE,8)+rect(90,60,420,56,PET,8)+''.join(rect(112+(k%5)*78,140+(k//5)*78,64,62,SUN if k in(1,6,8,12) else SKY,6) for k in range(15))+path('M196 170 l12 14 l24 -28',PET,8,x='stroke-linecap="round" stroke-linejoin="round"')
@st
def standpause(): return R((60,60,110,110))+rect(70,330,230,60,WHITE,12)+rect(70,350,230,40,PET)+rect(60,390,250,20,CEDD)+P(340,426,3.3,'c',ff=(4,0),nf=(-1,0),nh=(17,62))+rect(396,214,18,212,CED)+rect(386,204,38,14,PET,6)+clock(500,110,48,7,30)
@st
def cuffpic(): return room(w,h,300)+rect(0,300,w,150,CEDL)+rect(0,300,w,10,CED)+cuff(210,390,1.6)
@st
def nightpath(): return R(None,True)+doorway(400,G,120,280,'#FFF3D2')+toilet(460,G,.7)+poly([(400,G),(520,G),(560,450),(180,450)],'#E8CF96')+''.join(circ(x,y,9,SUN) for x,y in[(160,330),(250,330),(340,330)])+P(200,425,3.1,'a',hip=(0,49),ff=(8,0),nf=(-7,1))
@st
def clockwc(): return room(w,h,G)+clock(170,170,92,10,0)+toilet(400,420,1.25)
@st
def bodymap(): return rect(0,0,w,h,SKY)+P(300,432,4,'f',view='f',ff=(7,0),nf=(-7,0))+''.join('<circle cx="%d" cy="%d" r="26" fill="#C75B39" opacity=".55"></circle><circle cx="%d" cy="%d" r="10" fill="#C75B39"></circle>'%(x,y,x,y) for x,y in[(262,134),(326,340),(300,212)])
@st
def pool(): return rect(0,0,w,h,SKY)+window(400,40,120,110)+P(280,440,3.4,'d',view='f',fh=(32,62),nh=(-32,62))+'<rect x="0" y="250" width="600" height="200" fill="#5AA9BD" opacity=".78"></rect>'+path('M0 250 q25 -16 50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0 t50 0',WHITE,7)
@st
def phonecall(): return R((60,60,110,110))+chair(300,420,3.4)+P(300,420,3.4,'d',**{**SIT,'nh':(9,72)})+rect(328,160,14,34,NAVY,5)+armr(300,420,3.4)+arc_sound(360,170,3,16,20,PET,7)
@st
def shoesdoor(): return R()+doorway(330,G,170,300)+circ(415,170,44,'#F4CB72')+rect(330,300,170,60,LEAF)+rect(80,396,190,24,VIO,6)+shoe(96,396,.75)+shoe(180,400,.75)
@st
def friends(): return R()+bench(60,420,480,190,110)+P(190,400,3,'a',**{**SIT,'hip':(0,32),'fh':(20,40),'nh':(18,38)})+P(410,400,3,'b',True,**{**SIT,'hip':(0,32),'nh':(20,46)})
@st
def coatdark(): return R((60,50,110,110),True)+doorway(230,G,150,300,'#1D2A3A')+hook_coat(490,130,1,'#1E2B3B')
@st
def coatlight(): return R((60,50,110,110))+lamp(300,G,190)+hook_coat(490,130,1,VIO)
@st
def aah(): return R()+P(200,430,3.7,'e',nod=-4,nh=(6,58))+arc_sound(262,98,4,20,34,PET,11)
@st
def readaloud(): return R((430,50,110,110))+chair(220,420,3.5)+P(220,420,3.5,'d',**{**SIT,'fh':(20,56),'nh':(19,54)})+'<g transform="translate(296 214) rotate(-14)">%s</g>'%(rect(-4,-44,58,64,VIO,4)+rect(2,-40,48,56,WHITE,3))+armr(220,420,3.5)+arc_sound(286,140,3,24,26,PET,8)
@st
def notes3(): return rect(0,0,w,h,CEDL)+paper(170,40,260,370,3)+''.join(circ(214,128+k*92,20,PET) for k in range(3))+'<g transform="translate(480 400) rotate(24)">%s</g>'%rect(-7,-220,15,220,VIO,7)
@st
def dressarm(): return R((430,50,110,110))+chair(250,420,3.5)+P(250,420,3.5,'f',**{**SIT,'fh':(27,62),'nh':(18,58)})+armr(250,420,3.5)
@st
def shoehorn(): return R((60,50,110,110))+chair(250,420,3.5)+P(250,420,3.5,'b',**{**SIT,'lean':20,'ff':(27,3),'nf':(21,0),'nh':(24,34),'fh':(22,34)})+path('M330 300 L350 408',PET,9,x='stroke-linecap="round"')+armr(250,420,3.5)
@st
def shower(): return room(w,h,G)+rect(300,30,270,390,SKY)+''.join(rect(300,k,270,2,WHITE) for k in range(80,420,54))+''.join(rect(k,30,2,390,WHITE) for k in range(354,570,54))+rect(296,24,10,396,STL)+path('M520 200 V120 Q520 90 490 90',STL,9)+poly([(462,86),(510,86),(500,110),(472,110)],STL)+drops(456,130,2)+rect(330,210,130,14,NAVY,7)+rect(540,190,14,120,NAVY,7)+rect(390,330,110,14,WHITE,5)+rect(398,344,10,76,STL)+rect(482,344,10,76,STL)+rect(320,418,240,12,PET,5)+P(180,425,3.3,'c',ff=(4,0),nf=(0,0),nh=(22,58))
@st
def carroad(): return path_bg(w,h,330)+tree(520,335,170)+car(90,410,.95)
@st
def buspic(): return path_bg(w,h,330)+bus(130,408,.95)+P(70,420,2.7,'d',ff=(3,0),nf=(0,0))
@st
def drivetest(): return path_bg(w,h,330)+car(20,410,.8)+P(420,425,3,'e',ff=(3,0),nf=(0,0),nh=(16,58))+rect(452,230,46,60,WHITE,4)+P(530,425,3,'a',True,ff=(3,0),nf=(0,0))
@st
def bagpic(): return R((60,60,110,110))+bag(310,420,1.35)
@st
def meds(): return room(w,h,300)+rect(0,300,w,150,CEDL)+bottle(150,400,1.5)+bottle(250,400,1.5)+clip(350,130,190,270,5)
@st
def nurse(): return R((60,50,110,110),False)+rect(40,330,330,50,WHITE,12)+rect(30,376,350,16,STL)+rect(50,392,12,34,STL)+rect(350,392,12,34,STL)+rect(24,240,14,186,STL)+P(190,426,3.0,'a',hip=(0,34),ff=(40,33),nf=(36,33),lean=-14,nh=(20,48))+P(480,426,3.3,'e',True,ff=(3,0),nf=(0,0),nh=(16,56))+rect(400,212,44,58,WHITE,4)
@st
def tasks(): return R()+clip(60,60,190,280,5)+P(330,425,3.2,'a',ff=(3,0),nf=(0,0),nh=(17,60))+P(500,425,3.2,'e',True,ff=(3,0),nf=(0,0),nh=(22,60))+basket(410,254)
@st
def breathe(): return path_bg(w,h,340)+bench(110,420,380,180,104)+P(300,402,3.1,'c',view='f',hip=(0,34),ff=(6,0),nf=(-6,0),fh=(4,52),nh=(-4,56))
@st
def fishveg(): return rect(0,0,w,h,CEDL)+rect(70,110,460,230,WHITE,20)+fill('M130 230 Q240 130 370 220 L440 170 Q430 230 442 288 L370 240 Q240 330 130 230 Z','#7FA9B8')+circ(176,220,8,INK)+''.join(circ(x,y,20,c) for x,y,c in[(480,150,'#C75B39'),(500,300,LEAF),(100,150,'#E0A93B'),(120,310,LEAFD)])
