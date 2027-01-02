from scenes import *
Hs={}
def he(fn): Hs[fn.__name__[2:]]=svg(W,H,fn()); return fn
F=650
def porch(rx0=None,rx1=None,win=None,night=False,ry=430):
    o=room(W,H,F,win,night)
    if rx0 is not None: o+=rail(rx0,rx1,ry,F,max(2,int((rx1-rx0)/200)),24)
    return o
def posts(*xs): return ''.join(post(x,0,F+20,54,False) for x in xs)
@he
def h_move(): return path_bg(W,H,640)+tree(1090,650,330)+tree(120,650,260)+P(330,730,5.6,'d',hip=(0,49),lean=4,ff=(15,1),nf=(-15,3),nt=-28,ft=14,fh=(-13,58),nh=(15,60))+P(610,740,5.9,'b',hip=(0,49),lean=4,ff=(-15,3),nf=(15,1),ft=-28,nt=14,fh=(15,60),nh=(-13,57))+P(880,730,5.5,'c',hip=(0,49),lean=4,ff=(15,1),nf=(-15,3),nt=-28,ft=14,fh=(-13,58),nh=(15,60))
@he
def h_strength(): return porch(None,None,(510,110,200,220))+rail(0,1216,470,F,5,24)+chair(260,770,6)+P(290,770,6,'e',hip=(0,29),lean=36,ff=(13,0),nf=(10,0),fh=(13,37),nh=(10,37))+armr(260,770,6)+chair(990,770,6,True)+P(960,770,6,'d',True,hip=(0,40),lean=22,ff=(8,0),nf=(4,0),fh=(24,62),nh=(22,60))+armr(990,770,6,True)
@he
def h_balance(): return porch(520,1216,(130,120,220,240),ry=400)+P(470,770,6,'a',view='f',hip=(-2,48),ff=(14,14),nf=(-4,0),fh=(20,62),nh=(-30,78))+planter(930,690,200,80)
@he
def h_freezing(): return porch()+doorway(760,F,260,560)+tree(900,F,300,LEAFL)+rect(760,F-70,260,70,LEAF)+''.join(rect(470+k*130,728,26,70,VIO,3) for k in range(3))+P(420,770,6,'b',hip=(0,48),ff=(19,8),nf=(-7,0),ft=20,fh=(-11,56),nh=(12,58))
@he
def h_getup(): return porch(None,None,(860,110,220,240))+rect(190,540,620,110,WHITE,20)+rect(190,580,620,100,PET)+rect(170,680,660,36,CEDD)+rect(190,716,28,54,CED)+rect(780,716,28,54,CED)+rect(166,360,28,356,CED,6)+P(560,775,6,'a',hip=(0,40),ff=(17,0),nf=(12,0),fh=(-6,42),nh=(-9,42),lean=8)+lamp(1010,650,180)
@he
def h_hands(): return rect(0,0,W,H,CEDL)+''.join(rect(0,k,W,5,CED) for k in range(90,832,150))+'<g transform="rotate(-4 560 420)">%s</g>'%(rect(160,70,780,690,WHITE,8)+''.join(rect(200,230+k*150,700,6,'#9CCFDA') for k in range(4))+''.join(rect(180,120+k*110,18,18,STONE,9) for k in range(6)))+'<g transform="translate(110 40) rotate(-4 450 380) scale(1.75)">%s</g>'%path('M110 205 C130 105 170 105 160 175 C152 225 130 205 150 185 C180 155 200 105 220 125 C240 145 206 227 232 205 C260 175 270 105 292 125 C310 145 276 227 306 205 C330 175 340 105 364 125 C380 145 348 227 380 203',NAVY,9,x='stroke-linecap="round"')+'<g transform="translate(820 385) rotate(40) scale(1.9)">%s</g>'%(rect(-15,-6,30,190,VIO,13)+poly([(-10,0),(10,0),(0,-26)],SUN)+rect(-18,40,36,56,NAVY,16))+cup(1080,190,6,PET)
@he
def h_bowel(): return room(W,H,520,(120,90,220,250))+rect(0,520,W,312,CEDL)+rect(0,520,W,18,CED)+leafbowl(430,730,440)+glass(780,730,240,140)+bowl(1010,730,240,PET)+''.join('<ellipse cx="%d" cy="%d" rx="32" ry="22" fill="#4B2E4F"></ellipse>'%(930+k*42,636-(k%2)*20) for k in range(5))
@he
def h_protein(): return rect(0,0,W,H,CEDL)+''.join(rect(0,k,W,5,CED) for k in range(90,832,150))+plate(500,430,290)+spoon(130,300,360,fork=True)+clock(970,230,130,8,0)+pillbox(820,640,4,76)+rect(840,690,70,32,PET,16)
@he
def h_eating(): return room(W,H,520,(500,80,220,230))+chair(170,790,5.6)+P(170,790,5.6,'f',**{**SIT,'fh':(27,46),'nh':(24,49)})+chair(1046,790,5.6,True)+P(1046,790,5.6,'b',True,**{**SIT,'fh':(27,46),'nh':(24,49)})+table(290,790,640,200)+leafbowl(610,576,280)+glass(420,576,90,54)+glass(800,576,90,54)+rect(330,566,70,10,WHITE,5)+rect(840,566,70,10,WHITE,5)
@he
def h_swallow(): return room(W,H,F,(820,110,220,240))+chair(400,775,6)+P(400,775,6,'d',**{**SIT,'nh':(15,66),'fh':(26,49),'nod':8})+glass(500,382,66,44)+table(530,775,480,240)+rect(640,512,150,12,WHITE,6)+bowl(715,512,110,PET)+glass(900,520,100,60)
@he
def h_drool(): return porch(0,1216,None,ry=330)+bench(300,770,640,330,200)+P(520,740,5.6,'b',**{**SIT,'hip':(0,34),'nh':(14,64),'fh':(20,40)})+rect(590,352,40,46,WHITE,8)+cup(810,560,3,WHITE)
@he
def h_sleep(): return room(W,H,F,(830,90,230,260),True)+bed(110,770,900,1.75)+lying(270,578,6.6,'c')+quilt(330,770,680,1.7)+rect(1050,600,130,180,CED,4)+lamp(1115,600,150,False)
@he
def h_dreams(): return room(W,H,F,(880,90,220,250),True)+bed(80,740,660,1.5)+lying(210,576,5.8,'b')+quilt(270,740,470,1.5)+rect(790,712,380,54,VIO,20)+rect(790,712,380,18,'#8A5BC7',9)
@he
def h_energy(): return porch(620,1216,None,ry=420)+circ(200,190,70,'#F4CB72')+''.join(circ(x,y,9,'#F4CB72') for x,y in[(330,120),(450,86),(580,74),(710,86),(830,120)])+circ(960,190,50,'#E8A96A')+chair(430,775,6.2)+P(430,775,6.2,'b',**{**SIT,'lean':-8,'nod':4,'ff':(31,0),'nf':(28,0)})+armr(430,775,6.2)+table(610,775,150,170)+cup(690,590,3,WHITE)
@he
def h_dizzy(): return porch(690,1216,(120,110,210,230),ry=402)+chair(420,775,6)+armr(420,775,6)+P(560,775,6,'c',ff=(4,0),nf=(-1,0),nh=(33,57),fh=(6,48))+rect(0,0,0,0,WALL)+table(940,775,220,170)+cuff(970,590,.7)
@he
def h_bladder(): return room(W,H,F,(110,110,210,230),True)+doorway(790,F,250,560,'#FFF3D2')+toilet(920,F,1.5)+poly([(790,F),(1040,F),(1120,832),(300,832)],'#E8CF96')+''.join(circ(x,590,16,SUN) for x in(400,540,680))+P(430,785,5.8,'d',hip=(0,49),ff=(9,0),nf=(-8,1))
@he
def h_pain(): return porch(0,420,None)+rail(800,1216,430,F,2,24)+P(600,785,7,'f',view='f',ff=(7,0),nf=(-7,0),nh=(-6,82),nhb=1)+''.join('<circle cx="%d" cy="%d" r="46" fill="#C75B39" opacity=".5"></circle><circle cx="%d" cy="%d" r="18" fill="#C75B39"></circle>'%(x,y,x,y) for x,y in[(548,250),(644,620),(604,425)])
@he
def h_mood(): return porch(0,1216,None,ry=330)+circ(1010,150,70,SUN)+bench(230,770,760,330,200)+P(450,740,5.4,'e',**{**SIT,'hip':(0,34),'lean':12,'nod':10,'fh':(22,38),'nh':(19,36)})+P(780,740,5.4,'d',True,**{**SIT,'hip':(0,34),'nh':(24,44)})
@he
def h_apathy(): return porch()+doorway(650,F,320,560)+rect(650,F-110,320,110,LEAF)+circ(810,260,80,'#F4CB72')+tree(720,F-20,220)+rect(150,742,380,34,VIO,8)+shoe(180,742,1.5)+shoe(340,748,1.5)+hook_coat(420,250,1.1,CEDL)
@he
def h_halluc(): return room(W,H,F,(110,100,210,230),True)+hook_coat(870,230,1.55,'#141F2C')+lamp(560,F+60,280)+rect(840,190,60,14,CED)
@he
def h_voice(): return porch(640,1216,None)+P(400,785,6.6,'e',nod=-4,nh=(7,58),ff=(6,0),nf=(-3,0))+arc_sound(510,200,5,34,56,PET,17)
@he
def h_talking(): return room(W,H,F,(500,80,220,240))+chair(260,775,6)+P(260,775,6,'d',**{**SIT,'nh':(29,50),'fh':(25,46)})+chair(960,775,6,True)+P(960,775,6,'e',True,**{**SIT,'nh':(27,45),'fh':(30,50)})+table(430,775,360,230)+cup(520,530,3.2,WHITE,True)+cup(700,530,3.2,PET)
@he
def h_dressing(): return room(W,H,F,(860,110,220,240))+chair(440,775,6.2)+P(440,775,6.2,'b',**{**SIT,'lean':20,'ff':(27,3),'nf':(21,0),'nh':(24,34),'fh':(22,34)})+path('M584 562 L622 752',PET,15,x='stroke-linecap="round"')+armr(440,775,6.2)+hook_coat(170,200,1.1,VIO,False)+rect(140,180,60,12,CED)+shoe(760,775,1.2)
@he
def h_driving(): return path_bg(W,H,620)+tree(1080,640,320)+tree(90,640,240)+car(210,770,1.9)
@he
def h_hospital(): return porch(None,None,(110,110,210,230))+doorway(820,F,260,560)+rect(820,F-90,260,90,LEAF)+bag(500,775,1.9)+clip(690,560,140,200,4,rot=8)
@he
def h_carepartner(): return porch(0,1216,None,ry=330)+posts(60,1156)+bench(250,770,720,330,200)+P(480,740,5.4,'a',**{**SIT,'hip':(0,34),'nh':(22,46)})+cup(585,500,2.5,WHITE,True)+P(760,740,5.4,'c',True,**{**SIT,'hip':(0,34),'nh':(22,46)})+cup(662,500,2.5,PET) +planter(1010,700,130,70)
