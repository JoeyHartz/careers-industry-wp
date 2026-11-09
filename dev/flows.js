const {chromium}=require('playwright');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1280,height:900}});const errs=[];
p.on('pageerror',e=>errs.push(e.message));await p.route('**/fonts.googleapis.com/**',r=>r.abort());
const log=(...a)=>console.log(...a);
// Advising flow
await p.goto('http://localhost:8099/p/advising.html');await p.waitForTimeout(800);
await p.click('.slot:not([disabled])');
await p.fill('#bk-name','Ada Student');await p.fill('#bk-email','ada@gmail.com');
await p.click('[data-action=bk-topic]');
await p.click('#confirm');await p.waitForTimeout(300);
log('advising non-illinois error:',await p.textContent('#bf-email .err'));
await p.fill('#bk-email','ada@illinois.edu');await p.click('#confirm');await p.waitForTimeout(900);
log('advising done:',(await p.textContent('#view .done h2')).trim());
await p.screenshot({path:'shots/advising-done.png'});
// Contact flow with interest param
await p.goto('http://localhost:8099/p/contact.html?interest=Career%20fair');await p.waitForTimeout(600);
log('interest preselected:',await p.getAttribute('[data-action=interest][aria-pressed=true]','data-v'));
await p.click('#inq [type=submit]');await p.waitForTimeout(300);log('contact empty err:',await p.textContent('#f-name .err'));
await p.fill('#in-name','Pat Partner');await p.fill('#in-email','pat@company.com');await p.click('#inq [type=submit]');await p.waitForTimeout(900);
log('contact done:',(await p.textContent('#view .done h2')).trim());
// Jobs: list + drawer + link rewriting
await p.goto('http://localhost:8099/p/jobs.html');await p.waitForTimeout(1500);
log('jobs status:',(await p.textContent('#feed-status')).trim().slice(0,80));
log('job rows:',await p.$$eval('.job',x=>x.length));
await p.click('.job [data-action=job]');await p.waitForTimeout(300);log('drawer open:',!(await p.$eval('#drawer',d=>d.hidden)));
await p.keyboard.press('Escape');
// home: links rewritten, inquire buttons go to contact with interest
await p.goto('http://localhost:8099/p/home.html');await p.waitForTimeout(1200);
log('home hrefs to #:',await p.$$eval('#view a[href^="#"]',a=>a.map(x=>x.getAttribute('href')).slice(0,5)));
log('home tile jobs count:',(await p.textContent('#hj-n')).trim());
await p.click('[data-action=inquire] >> nth=0');await p.waitForTimeout(800);log('after inquire url:',p.url());
// palette
await p.goto('http://localhost:8099/p/pathways.html');await p.waitForTimeout(800);
await p.keyboard.press('Control+k');await p.fill('#pal-q','credit');await p.waitForTimeout(200);
log('palette items:',await p.$$eval('#pal-list [data-pi]',x=>x.map(y=>y.textContent).slice(0,3)));
await p.keyboard.press('Enter');await p.waitForTimeout(800);log('palette went to:',p.url());
// pathways search
await p.goto('http://localhost:8099/p/pathways.html');await p.waitForTimeout(600);await p.fill('#pw-q','packaging');await p.waitForTimeout(200);log('pw count:',await p.textContent('#pw-count'));
// partners anchor from expo page "#partners/levels"
await p.goto('http://localhost:8099/p/expo.html');await p.waitForTimeout(600);
log('expo levels href:',await p.getAttribute('a.btn[href*="partners"]','href'));
// dark mode
await p.click('#theme-btn');await p.waitForTimeout(800);log('theme:',await p.evaluate(()=>document.documentElement.getAttribute('data-theme')));
await p.screenshot({path:'shots/expo-dark.png'});
log('errors:',JSON.stringify(errs));await b.close();})();
