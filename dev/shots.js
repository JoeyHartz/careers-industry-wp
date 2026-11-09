const {chromium}=require('playwright');
const views=process.argv.slice(2);
(async()=>{const b=await chromium.launch();const res=[];
for(const v of views){const p=await b.newPage({viewport:{width:1280,height:900}});const errs=[];
 p.on('pageerror',e=>errs.push(e.message));p.on('console',m=>{if(m.type()==='error')errs.push(m.text())});
 await p.route('**/fonts.googleapis.com/**',r=>r.abort());
 await p.goto('http://localhost:8099/p/'+v+'.html');await p.waitForTimeout(1800);
 const info=await p.evaluate(()=>({h:document.body.scrollHeight,viewLen:(document.getElementById('view')||{}).innerHTML?.length||0,h1:(document.querySelector('#view h1')||{}).textContent||''}));
 await p.screenshot({path:'shots/'+v+'.png',fullPage:false});
 res.push(v+' h='+info.h+' view='+info.viewLen+' h1="'+info.h1.slice(0,40)+'" errors='+JSON.stringify(errs.filter(e=>!/fonts|ERR_FAILED|net::/.test(e))));await p.close();}
console.log(res.join('\n'));await b.close();})();
