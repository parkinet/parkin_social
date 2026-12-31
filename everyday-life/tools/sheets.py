import html
from scenes import S
from draw import *
DAYS=['Mon','Tue','Wed','Thu','Fri','Sat','Sun']
def pic(k,w='100%'): return '<div class="pic" style="width:%s">%s</div>'%(w,S[k].replace('width="600" height="450"','width="100%"'))
def T(cols,rows,h=30,first=None,rh=None):
    o='<table><thead><tr>'+''.join('<th%s>%s</th>'%(' style="width:%s"'%first if first and i==0 else '',c) for i,c in enumerate(cols))+'</tr></thead><tbody>'
    rows=rows if isinstance(rows,list) else ['']*rows
    for r in rows: o+='<tr style="height:%dpx"><td class="rh">%s</td>%s</tr>'%(h,r,'<td></td>'*(len(cols)-1))
    return o+'</tbody></table>'
def C(t,items,cols=1): return '<h2>%s</h2><ul class="chk c%d">%s</ul>'%(t,cols,''.join('<li>%s</li>'%i for i in items))
def X(cards,n=3): return '<div class="cards n%d">%s</div>'%(n,''.join('<div class="card">%s<p><b>%s</b>%s</p></div>'%(pic(k),t,' '+x if x else '') for k,t,x in cards))
def L(t,n=2,h=30): return '<div class="lines"><b>%s</b>%s</div>'%(t,''.join('<i style="height:%dpx"></i>'%h for _ in range(n)))
def F(*fs): return '<div class="fields">%s</div>'%''.join('<span style="flex:%s">%s<i></i></span>'%(w,t) for t,w in fs)
def Pp(t): return '<p>%s</p>'%t
def H(t): return '<h2>%s</h2>'%t
def W(t): return '<p class="warn">%s</p>'%t
def two(a,b): return '<div class="two"><div>%s</div><div>%s</div></div>'%(a,b)
def body(back=False):
    from draw import P
    return '<svg viewBox="0 0 260 440" width="100%%">%s</svg>'%('<g fill="#F1F5F7" stroke="#2B3240" stroke-width="3" stroke-linejoin="round"><path d="M130 20 a28 30 0 0 1 28 30 q0 20 -14 28 v14 q0 6 8 8 q34 6 40 24 q8 30 14 100 q2 16 -8 18 q-8 0 -10 -14 l-14 -76 q-4 50 2 90 q6 90 0 170 q0 12 -14 12 h-12 q-8 0 -8 -10 q2 -90 -12 -168 q-14 78 -12 168 q0 10 -8 10 h-12 q-14 0 -14 -12 q-6 -80 0 -170 q6 -40 2 -90 l-14 76 q-2 14 -10 14 q-10 -2 -8 -18 q6 -70 14 -100 q6 -18 40 -24 q8 -2 8 -8 v-14 q-14 -8 -14 -28 a28 30 0 0 1 28 -30 Z"/></g>'+('<path d="M130 112 V250" stroke="#94AFB8" stroke-width="3" stroke-dasharray="6 6"/>' if back else '<circle cx="120" cy="48" r="3" fill="#2B3240"/><circle cx="140" cy="48" r="3" fill="#2B3240"/><path d="M121 62 q9 7 18 0" fill="none" stroke="#2B3240" stroke-width="3"/>'))
SH={}
SH['move-every-day']=('My movement week','Check off what you do. Ten minutes count.',
 X([('walk','Heart.','3 days, 30 min or more'),('sit3','Strength.','2 to 3 days, not back to back'),('taichi','Balance.','2 to 3 days, better daily'),('stretch','Stretching.','2 to 3 days, better daily')],4)+
 T(['']+DAYS,['Heart (minutes)','Strength','Balance','Stretching','How did it feel?<br><small>1 hard, 5 good</small>'],46,'150px')+
 F(('My goal this week',2),('My partner',1))+L('What helped me get going?',2)+
 W('<b>Safety:</b> Move when your medicine is working. Hold on to something stable for balance work. Stop for chest pain, dizziness, or sharp pain. Ask your doctor or physical therapist before you start something new.')+
 '<p class="src">Goals: Parkinson\'s Foundation Exercise Recommendations, 2026.</p>')
SH['strong-legs-at-home']=('Four strength exercises','Two or three days a week, with a rest day in between.',
 X([('sit1','1. Chair rise: sit.','Front of the chair, feet flat.'),('sit2','Lean.','Weight on the front of your feet.'),('sit3','Stand.','Slowly up, slowly down.')],3)+
 X([('heelraise','2. Heel raises.','Both hands on the counter. Up on your toes, hold, lower.'),('wallpush','3. Wall push-up.','Bend your elbows, push back. Body straight.'),('twist','4. Seated twist.','Sit tall. Turn slowly to each side.')],3)+
 Pp('Start with as many repeats as you can do well. Build up slowly to 10. Rest a minute, then do a second round.')+
 T(['Repeats']+['Day 1','Day 2','Day 3','Day 4','Day 5','Day 6'],['Chair rise','Heel raises','Wall push-up','Seated twist'],30,'130px')+
 W('<b>Safety:</b> Put the chair against a wall. Keep a hand near something stable. Stop for chest pain, dizziness, or sharp pain. If you have fallen lately, ask a physical therapist first.')+'<p class="src">Chair rise adapted from CDC STEADI.</p>')
SH['better-balance-fewer-falls']=('Home safety walk-through','Take this page from room to room. Check what is done. Circle what is next.',
 two(C('Everywhere',['Throw rugs are gone','Cords and clutter are out of the way','Paths are wide enough for a walker','Lights are bright, switches easy to reach','Chairs are firm, with armrests, and do not roll'])+C('Stairs',['Handrails on both sides','Every step is lit and in good repair','Nothing is stored on the steps']),
 C('Bathroom',['Grab bars at the toilet and shower','Mat that does not slip, inside and outside','Shower chair and handheld showerhead','Raised toilet seat if standing up is hard','Nightlight'])+C('Bedroom',['Feet touch the floor when I sit on the bed','Lamp and phone within reach','Clear, lit path to the bathroom']))+
 C('Kitchen and me',['Things I use daily are between hip and shoulder height','I open the oven and fridge from the side','I wear shoes that stay on my feet','I have a way to call for help if I fall','My doctor knows about my falls','My eyes were checked in the last year'],2)+
 T(['My falls and near falls: date','Where','What was I doing?','Time since last medicine'],3,30)+
 '<p class="src">Based on home safety advice from the Parkinson\'s Foundation and the CDC.</p>')
SH['freezing-getting-unstuck']=('Stop, sigh, shift, step','Cut out the cards. One for the wallet, one for the wall.',
 X([('fstop','1. Stop.','Stand tall. Do not push on.'),('fbreathe','2. Sigh.','One deep breath out.'),('fshift','3. Shift.','Weight left, weight right.'),('fstep','4. Step.','One big step.')],2)+
 '<div class="cut two"><div><h2>I have Parkinson\'s</h2><p>My feet freeze sometimes. Please wait. <b>Do not pull or push me.</b> It passes in a few seconds.</p></div><div><h2>If you are with me</h2><p>Stay calm. Wait. Count slowly: one, two, three. Or put your foot sideways in front of mine, so I can step over it.</p></div></div>'+
 T(['Where I freeze','Time','Time since last medicine','What helped'],4,30)+'<p class="src">Based on advice from the Parkinson\'s Foundation.</p>')
SH['getting-up-bed-chair-car']=('Getting up, step by step','Put each strip where you need it: chair, bed, car.',
 H('Chair')+X([('sit1','1. Scoot','to the edge. Feet flat.'),('sit2','2. Lean','nose over toes, and push.'),('sit3','3. Stand','tall. Wait. Then walk.')],3)+
 H('Bed')+X([('bedroll','1. Roll','to one side, knees bent.'),('bedsit','2. Sit','on the edge. Wait a minute.'),('standpause','3. Stand','and hold on. Wait again.')],3)+
 H('Car')+'<div class="cards n3"><div class="card">%s</div><div class="wide"><p><b>In:</b> Back up to the seat. Sit first. Then bring in your legs, one after the other.</p><p><b>Out:</b> Turn both legs out. Scoot, lean, push. Hold the frame, not the moving door.</p></div></div>'%pic('carsit')+
 W('<b>Dizzy?</b> Sit back down. Tell your doctor if it happens often. Ask a physical therapist to practice these moves with you.'))
def ruled(t,h=70): return '<div class="rule" style="height:%dpx"><span>%s</span></div>'%(h,t)
SH['hands-and-handwriting']=('Big letters practice sheet','Touch the top line with every tall letter. Stop and rest after each line.',
 Pp('<b>Warm up:</b> Spread your fingers wide, then make a loose fist. Five times with each hand. Then draw big loops on the first line.')+
 '<svg class="loop" viewBox="0 0 700 70"><path d="M10 60 C40 0 70 0 55 45 C45 80 25 55 60 50 C95 0 125 0 110 45 C100 80 80 55 115 50 C150 0 180 0 165 45 C155 80 135 55 170 50" fill="none" stroke="#A3BFC9" stroke-width="4"/><path d="M190 64 H700 M10 6 H700" stroke="#A3BFC9" stroke-width="1.5"/></svg>'+
 ruled('Hello')+ruled('BIG and bold')+ruled('Today is')+ruled('Milk, eggs, bread')+ruled('My name is')+ruled('My signature:')+ruled('')+
 T(['Date','Time since medicine','Easy, okay, or hard?'],3,28))
SH['keep-things-moving']=('Two-week bowel diary','Bring this page to your next appointment.',
 T(['Day','Bowel movement? (time)','Hard, soft, or loose','Strain? yes/no','Drinks (cups)','Fiber foods','Laxative or other help'],[str(i) for i in range(1,15)],33,'44px')+
 two(C('Try first',['Drink through the day','Add fiber slowly','Move every day','Sit after breakfast, feet on a stool']),'<h2>See a doctor right away for</h2><p>blood in your stool, constant belly pain, no gas passing, vomiting, fever, or weight loss without trying.</p>'+L('My question',1))+
 '<p class="src">Warning signs: National Institute of Diabetes and Digestive and Kidney Diseases.</p>')
SH['protein-and-levodopa']=('Meal and medicine log','Fill it in for a week. Do not change your medicine times while you do it.',
 T(['Time','Medicine','Food and drink','Protein: a little, some, a lot','How I moved: good, okay, stiff'],['']*13,38,'60px')+
 Pp('<b>Foods with a lot of protein:</b> meat, fish, eggs, cheese, milk, yogurt, beans, nuts, protein shakes.')+
 two(C('Ask at my visit',['With food or on an empty stomach?','How far apart from meals?','How much protein do I need?','Has my vitamin B6 been checked?']),L('What I noticed',3)))
SH['eating-well-with-parkinsons']=('Weekly meal planner','Plan easy meals for hard days. Cook double on good days.',
 T(['','Breakfast','Lunch','Dinner','Snack'],DAYS,52,'56px')+
 '<h2>Grocery list</h2><div class="cards n4">'+''.join('<div class="card"><b>%s</b><ul class="chk">%s</ul></div>'%(t,''.join('<li>%s</li>'%i for i in it+['','']))for t,it in[('Vegetables and fruit',['Leafy greens','Berries','Prunes']),('Grains and beans',['Oats','Whole grain bread','Beans']),('Protein',['Fish','Eggs','Yogurt']),('Oils and extras',['Olive oil','Nuts','Herbs, lemon'])])+'</div>'+
 F(('My weight today',1),('My weight last month',1))+'<p>Losing weight without trying? Call your doctor.</p>')
SH['swallowing-safely']=('Mealtime checklist','Keep it near the table.',
 X([('upright','Sit upright.','Close to the table.'),('sip','Small bites, small sips.','Swallow before the next one.'),('quiet','One thing at a time.','TV off.')],3)+
 two(C('Before and after the meal',['My medicine is working','I am awake and calm','Drink within reach','I stay upright after eating','My mouth is empty and clean']),C('Signs I have noticed',['Coughing or throat clearing at meals','Wet or gurgly voice','Food sticks or stays in my cheeks','Pills are hard to swallow','Meals take much longer','Losing weight','Fever or chest infections']))+
 Pp('<b>One or more signs?</b> Ask your doctor for a speech-language pathologist and a swallowing test.')+
 T(['Date','What did I eat or drink?','What happened?'],4,30)+
 W('<b>Call 911</b> if someone cannot breathe, speak, or cough. Do not thicken drinks or crush pills before you have asked.'))
SH['drooling-what-helps']=('Drooling day log','Find your hard hours. Then talk about them.',
 T(['Time of day','None, a little, a lot','What was I doing?','Time since medicine','What helped?'],['Waking up','Morning','Lunch','Afternoon','Dinner','Evening','Night'],44,'100px')+
 C('Things to try this week',['Swallow before I speak','Swallow before I stand up','Raise my screen or book','Sip water often','Quiet reminder on my phone','Sweatband on my wrist','Towel over my pillow','Sugar-free gum, if I swallow safely'],2)+
 C('Ask my doctor',['Can I see a speech-language pathologist?','Does my medicine play a role?','Which treatments could fit me, and what are the side effects?'])+L('My notes',2))
SH['sleep-better']=('Two-week sleep diary','Fill it in each morning. Guessing is fine.',
 T(['Day','To bed','Up at','Times awake','Why? (stiff, bathroom, dream, worry)','Naps','Night: 1 bad, 5 good'],[str(i) for i in range(1,15)],33,'44px')+
 two(C('Partner has noticed',['Loud snoring','Stops breathing','Shouts, kicks, or hits','Restless legs']),C('Good habits this week',['Same time to bed and up','Daylight in the morning','Exercise','Less caffeine and alcohol'])))
SH['acting-out-your-dreams']=('Safe bedroom checklist','Go through it tonight. It takes ten minutes.',
 X([('clearstand','Clear the nightstand.',''),('mat','Soft mat by the bed.',''),('pillowwall','Pillow wall, or separate beds.','')],3)+
 C('Done',['Weapons are out of the bedroom and locked up','No glass, lamps, or sharp things within reach','Nightstand and furniture moved away or padded','Headboard padded','Bed is low, but I can still get up safely','Window next to the bed is protected','Mat has a flat edge, or is put away in the morning','Path to the bathroom is clear and lit'],2)+
 T(['Date','What happened? (talked, kicked, fell)','Anyone hurt?','What was the dream about?'],6,34)+
 Pp('<b>For partners:</b> Do not grab the dreamer. Say their name from a distance. Make a short video if they agree to it. It helps the doctor.')+'<p class="src">Based on the American Academy of Sleep Medicine guideline, 2023.</p>')
SH['tired-all-day']=('Energy planner','Mark your energy for three days. Then plan around it.',
 T(['Time','Day 1: energy 1 to 5','Sleepy or drained?','Day 2: energy 1 to 5','Sleepy or drained?','Day 3: energy 1 to 5','Sleepy or drained?'],['7 a.m.','9 a.m.','11 a.m.','1 p.m.','3 p.m.','5 p.m.','7 p.m.','9 p.m.'],34,'70px')+
 two(L('My best hours are',1)+L('I save them for',2),L('One task I will drop or hand over',1)+L('My rest times',2))+
 C('Ask my doctor about',['Blood count and thyroid','Vitamin levels','Blood pressure','Sleep apnea','Depression','My medicines'],2)+
 W('<b>Fallen asleep without warning?</b> Do not drive. Call your doctor.'))
SH['dizzy-when-you-stand']=('Blood pressure log','Lying down first, then standing. Have someone with you.',
 '<ol><li>Lie down for about five minutes. Measure.</li><li>Stand up and hold on to something. Measure after one minute.</li><li>Measure again after three minutes. Feel faint? Sit down and stop.</li></ol>'+
 T(['Date and time','Lying down','Standing, 1 min','Standing, 3 min','Dizzy? yes/no','Before or after medicine, meal'],12,36,'110px')+
 Pp('<b>What to look for:</b> a drop of 20 or more in the top number, or 10 or more in the bottom number. Show this page to your doctor.')+
 C('My habits',['I sit on the edge of the bed first','I pump my feet before I stand','I drink enough','I sit down to shower','Smaller meals','My medicines have been checked'],2))
SH['bladder-day-and-night']=('Three-day bladder diary','Pick three normal days. Copy the page if you need more room.',
 T(['Time','Drink (what, how much)','Bathroom (yes, or amount)','Urge: 0 none, 3 strong','Leak? yes/no','Asleep before? yes/no'],['']*17,32,'64px')+
 two(H('When the urge comes')+Pp('Stop. Squeeze your pelvic floor. Breathe. Wait until it fades. Then walk.'),H('Call the same day for')+Pp('burning, fever, blood in the urine, or sudden confusion. Cannot go at all? Emergency room.'))+L('My questions',1))
SH['living-with-pain']=('Pain map and diary','Color in the spots. Use words such as dull, sharp, burning, cramp.',
 '<div class="cards n3"><div class="card c">%s<b>Front</b></div><div class="card c">%s<b>Back</b></div><div class="card"><h2>My pain</h2>%s</div></div>'%(body(),body(True),L('Feels like',1)+L('Worst at',1)+L('Better with',2)+L('Keeps me from',2))+
 T(['Date and time','Where','0 none, 10 worst','Time since last medicine','What helped?'],7,32,'110px')+
 Pp('<b>Look for a pattern:</b> Does the pain come before a dose and fade after it? Tell your doctor.'))
SH['worry-and-low-mood']=('Two-week mood check','One line a day. Then show it to someone you trust.',
 T(['Day','Mood: 1 low, 5 good','Worry: 1 none, 5 strong','When was it worst?','Time since medicine','One good thing'],[str(i) for i in range(1,15)],31,'44px')+
 two(C('This has lasted two weeks or more',['Sad or empty most of the day','No joy in things I like','Constant worry or panic','Bad sleep or appetite','Pulling away from people']),'<h2>What I want to say</h2><p>"I have not felt like myself for</p>'+L('',1)+'<p>I would like help with</p>'+L('',1))+
 W('<b>In a crisis:</b> Call or text <b>988</b>, any hour, free and confidential. In danger right now: 911.'))
SH['when-nothing-feels-worth-it']=('One small thing','Tiny steps. Done is good enough.',
 X([('shoesdoor','Make it tiny.','Shoes on. That counts.'),('plan','Fix the time.','After coffee. After lunch.'),('friends','Do it together.','A date is harder to skip.')],3)+
 T(['Day','One small thing','When, and after what?','With whom?','Done'],DAYS,46,'56px')+
 C('Ideas',['Walk to the mailbox','Play one song and move','Water the plants','Call one person','Sit on the porch','Chop one vegetable','Look at old photos','Feed the birds'],2)+L('My reward this week',1))
SH['seeing-things']=('What did you see?','Notes for the doctor. No detail is too small.',
 T(['Date and time','What did you see, hear, or feel?','Light: dark, dim, bright','Were you scared?','Did you know it was not real?'],7,52,'100px')+
 two(C('What is new?',['New medicine or dose','Fever or infection','Too little to drink','Bad sleep','New glasses, or poor sight']),C('At home',['Lights on before dark','Coats and piles moved','Mirrors covered if they confuse','Curtains closed in the evening','Eyes checked']))+
 Pp('<b>Words that help:</b> "I do not see it, but I see that it scares you. You are safe."')+
 W('<b>Same day:</b> Call the doctor for sudden confusion, fever, or fear. <b>911</b> if someone could get hurt. Never stop Parkinson\'s medicine suddenly.'))
SH['keep-your-voice-strong']=('Ten-minute voice practice','Think loud. Strong, not strained.',
 X([('aah','1. Say "ah."','Good breath, strong and steady.'),('readaloud','2. Read aloud.','To someone across the room.'),('talk','3. Use it.','In one real talk today.')],3)+
 H('My ten everyday sentences')+'<ol class="sent"><li>Good morning. How did you sleep?</li><li>I would like a coffee, please.</li><li>Could you say that again?</li>'+'<li></li>'*7+'</ol>'+
 T(['']+DAYS,['"Ah"','Read aloud','Sentences','Used it with'],32,'110px')+
 W('Stop if your throat hurts. Hoarse for more than three weeks? See a doctor. Ask for a speech-language pathologist who knows Parkinson\'s.'))
SH['talking-about-changes']=('My appointment page','Hand this over at the start of the visit.',
 F(('Name',2),('Date',1))+H('My top three')+T(['','What has changed?','Since when?','How does it affect my day?'],['1','2','3'],58,'30px')+
 C('Also happening (check all that fit)',['Falls or near falls','Freezing','Sleep problems','Acting out dreams','Constipation','Bladder','Drooling','Swallowing','Dizziness','Pain','Low mood or worry','No drive','Seeing things','Sudden sleepiness','Strong urges to gamble, shop, or eat','Sex','Memory','Handwriting'],3)+
 L('My questions',3)+L('What we decided, in my own words',3)+F(('Next visit',1),('Who to call with questions',2)))
SH['dressing-and-bathing']=('Morning routine planner','Put the steps in your order. Rest in between.',
 T(['Step','When? (after medicine)','Alone or with help?','What would make it easier?'],['Get up','Bathroom','Shower','Dress top','Dress bottom','Shoes and socks','Teeth, hair, shave'],40,'130px')+
 two(C('Small helpers for dressing',['Long shoehorn','Sock aid','Button hook','Elastic laces','Velcro or magnet closures','Pants with elastic waist','Firm chair with arms']),C('Small helpers for the bath',['Grab bars, installed well','Shower chair','Handheld showerhead','Mat that does not slip','Pump soap','Electric toothbrush','Phone or alert button']))+
 Pp('<b>Remember:</b> Stiffer side in first, out last. Sit down. No rush.')+L('Ask the occupational therapist',2))
SH['still-safe-to-drive']=('Honest driver check','Fill it in twice: once by you, once by someone who rides with you.',
 '<table><thead><tr><th>In the last three months</th><th style="width:90px">Me</th><th style="width:90px">Rider</th></tr></thead><tbody>'+''.join('<tr style="height:31px"><td class="rh" style="font-weight:400">%s</td><td></td><td></td></tr>'%i for i in['New dents or scrapes','Got lost on a road I know','Mixed up the pedals, or braked late','Drifted out of the lane','Trouble turning my head to look back','Trouble with night, rain, or glare','Other drivers honked','Passenger was nervous','Felt sleepy, or nodded off','Drove while my medicine had worn off'])+'</tbody></table>'+
 Pp('<b>Any yes?</b> Ask your doctor for a driving test. <b>Nodded off, or several yes?</b> Do not drive until you have been tested.')+
 H('My plan B')+T(['Where I need to go','How I can get there without driving','Phone'],['Doctor','Groceries','Friends',''],36,'150px')+
 Pp('<b>Driver rehabilitation specialists:</b> aded.net, 866-672-9466. <b>Rides near you:</b> Eldercare Locator, 1-800-677-1116.')+F(('Date',1),('Next check in six months',1)))
SH['going-to-the-hospital']=('Hospital page','Fill it in today. One copy in the bag, one in your wallet, one with your care partner.',
 W('<b>I have Parkinson\'s disease.</b> I need my medicine at the exact times below. Late or missed doses can make me unable to move, swallow, or speak. Never stop my medicine suddenly.')+
 F(('Name',2),('Date of birth',1))+F(('Care partner and phone',1),('Neurologist and phone',1))+F(('Allergies',1),('Brain stimulator or pump: type',1))+
 T(['Clock time','Medicine and form (tablet, ER, patch)','Dose','Notes'],['']*8,30,'90px')+
 two('<h2>Avoid (dopamine blockers)</h2><p><b>Agitation:</b> haloperidol, olanzapine, risperidone, aripiprazole<br><b>Nausea:</b> metoclopramide, prochlorperazine, promethazine, droperidol</p>','<h2>Please</h2><ul class="chk"><li>Write clock times in my chart</li><li>Check my swallowing before I eat</li><li>Help me get up and move</li><li>Check pain medicine if I take an MAO-B inhibitor</li></ul>')+
 '<div class="cut"><h2>Wallet card</h2><p><b>I have Parkinson\'s.</b> I may be slow, stiff, or hard to understand. I am not drunk. My medicine is due at:</p>'+F(('Times',2),('Call',1))+'</div>'+
 '<p class="src">Drug list: Parkinson\'s Foundation, Safe and Contraindicated Medications. Not complete. Ask for the current version: 1-800-473-4636.</p>')
SH['care-partners-pull-up-a-seat']=('My support week','Your time off goes in first.',
 T(['','My hour off','Who covers?','One task I hand over','To whom?'],DAYS,38,'56px')+
 two(H('People who said "let me know"')+T(['Name','Phone','Could do'],4,28),C('Small jobs to hand out',['Pick up medicine','Mow the lawn','Cook on Tuesday','Sit together for two hours','Drive to therapy','Sort the mail','Call on Sundays']))+
 C('How am I?',['I sleep badly','I snap at people','I feel alone','I have aches or headaches','I skip my own checkups','I drink or take more than I should'],2)+
 Pp('Two or more checks? Change one thing this week, and tell your own doctor: "I am a caregiver."')+
 Pp('<b>Free numbers:</b> Parkinson\'s Foundation 1-800-473-4636. Eldercare Locator 1-800-677-1116. Crisis line: call or text 988.'))
CSS='''@font-face{font-family:Aleo;src:url(aleo.woff2);font-weight:100 900}@font-face{font-family:Atk;src:url(atkinson.woff2);font-weight:200 800}
@page{size:8.5in 11in;margin:0}*{box-sizing:border-box;-webkit-print-color-adjust:exact}body{margin:0;font:16px/1.36 Atk,sans-serif;color:#20242A}
.page{width:8.5in;height:11in;padding:.42in .55in .62in;position:relative;overflow:hidden;page-break-after:always}
.top{border-bottom:9px solid #006878;border-radius:0 0 5px 5px;padding-bottom:9px;margin-bottom:12px;display:flex;justify-content:space-between;align-items:flex-end;gap:20px}
h1{font:750 30px/1.1 Aleo,serif;margin:0;color:#2B3240}.top p{margin:4px 0 0;font-size:15.5px}.brand{font:700 15px Aleo;color:#006878;white-space:nowrap}
h2{font:700 17.5px/1.2 Aleo,serif;color:#2B3240;margin:12px 0 5px}p{margin:7px 0}
table{width:100%;border-collapse:collapse;margin:10px 0}th{background:#DDECF2;font-weight:650;text-align:left;font-size:14px;line-height:1.2;padding:6px 7px;border:1.4px solid #7F9FAA}td{border:1.4px solid #94AFB8;padding:3px 7px;font-size:14.5px;line-height:1.2}.rh{font-weight:600}
.cards{display:grid;gap:12px;margin:10px 0}.n2{grid-template-columns:1fr 1fr;width:76%;margin:10px auto}.n3{grid-template-columns:repeat(3,1fr)}.n4{grid-template-columns:repeat(4,1fr)}.card p{margin:5px 0 0;font-size:15px;line-height:1.3}.pic svg{display:block;border-radius:6px;height:auto}.wide{grid-column:span 2;align-self:center;font-size:15px}.c{text-align:center}
.chk{list-style:none;margin:4px 0;padding:0}.chk li{padding:3px 0 3px 25px;position:relative;break-inside:avoid;min-height:25px}.chk li:before{content:"";position:absolute;left:0;top:4px;width:15px;height:15px;border:1.8px solid #006878;border-radius:3px}.c2{columns:2;column-gap:26px}.c3{columns:3;column-gap:20px}
.card .chk li{border-bottom:1px solid #CADDE3;font-size:13.5px}
.lines{margin:8px 0}.lines i{display:block;border-bottom:1.4px solid #94AFB8}.fields{display:flex;gap:20px;margin:14px 0}.fields span{display:flex;gap:8px;align-items:flex-end;white-space:nowrap}.fields i{flex:1;border-bottom:1.4px solid #94AFB8}
.two{display:grid;grid-template-columns:1fr 1fr;gap:26px}.warn{background:#FFF1CC;border-left:7px solid #C9825E;padding:8px 12px;margin:11px 0}.nb{white-space:nowrap}.src{font-size:13px;color:#475468;margin:5px 0}
.cut{border:2px dashed #7F9FAA;border-radius:6px;padding:4px 14px;margin:12px 0}.cut h2{margin-top:7px}ol{margin:6px 0;padding-left:22px}.sent{columns:2;column-gap:30px}.sent li{height:29px;border-bottom:1.4px solid #94AFB8;break-inside:avoid;padding-top:5px}
.rule{border-top:1.6px solid #A3BFC9;border-bottom:1.6px solid #2B3240;margin:15px 0;position:relative;display:flex;align-items:flex-end}.rule:before{content:"";position:absolute;left:0;right:0;top:50%;border-top:1.4px dashed #A3BFC9}.rule span{font:500 50px/1 Atk;color:#94AFB8;position:relative;padding-left:6px}.loop{width:100%}
.foot{position:absolute;left:.55in;right:.55in;bottom:.28in;border-top:1.4px solid #94AFB8;padding-top:5px;font-size:13px;color:#475468;display:flex;justify-content:space-between}'''
def page(slug):
    t,s,b=SH[slug]
    import re;b=re.sub(r'(?<![\d-])((?:1-)?\d{3}-\d{3}-\d{4})',r'<span class="nb">\1</span>',b)
    return '<section class="page" data-s="%s"><div class="top"><div><h1>%s</h1><p>%s</p></div><div class="brand">parkin.social</div></div><div class="b">%s</div><div class="foot"><span>Information, not advice. Not yet medically reviewed.</span><span>parkin.social/%s · December 2026</span></div></section>'%(slug,t,s,b,slug)
def doc(slugs): return '<!doctype html><html lang="en-US"><meta charset="utf-8"><title>%s</title><style>%s</style>%s</html>'%(html.escape(SH[slugs[0]][0])+' | parkin.social',CSS,''.join(page(x) for x in slugs))
