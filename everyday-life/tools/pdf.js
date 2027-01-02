const {chromium}=require('playwright'),fs=require('fs');(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:816,height:1056}});
await p.goto('file://'+process.cwd()+'/all.html');await p.evaluate(()=>document.fonts.ready);await p.evaluate(eval(fs.readFileSync('fill.js','utf8')));
console.log(JSON.stringify(await p.evaluate(()=>[...document.querySelectorAll('.page')].map(e=>{const f=e.querySelector('.foot').getBoundingClientRect().top,q=e.querySelector('.b').getBoundingClientRect().bottom;return [e.dataset.s,Math.round(f-q)]}))));
if(process.argv[2]){for(const s of fs.readdirSync('html')){await p.goto('file://'+process.cwd()+'/html/'+s);await p.evaluate(()=>document.fonts.ready);await p.evaluate(eval(fs.readFileSync('fill.js','utf8')));await p.pdf({path:'../sheets/'+s.replace('.html','.pdf'),preferCSSPageSize:true,printBackground:true,tagged:true})}}
else await p.screenshot({path:'/tmp/s.png',fullPage:true});await b.close()})()
