python3 -c "
import sys;sys.path.insert(0,'.')
from sheets import *
open('all.html','w').write(doc(list(SH)))"; node pdf.js; python3 -c "
from PIL import Image
i=Image.open('/tmp/s.png');n=i.height//1056
for part in range(3):
    o=Image.new('RGB',(5*500,2*646),'grey')
    for k in range(9 if part<2 else 8):
        j=part*9+k
        o.paste(i.crop((0,j*1056,816,j*1056+1056)).convert('RGB').resize((495,640)),((k%5)*500,(k//5)*646))
    o.save('/tmp/s%d.png'%part)"
