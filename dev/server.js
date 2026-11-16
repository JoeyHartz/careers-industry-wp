const http=require('http'),fs=require('fs'),path=require('path');
const T=path.resolve(__dirname,'../careers-industry'), P=path.join(__dirname,'pages');
const slug={'internship-credit':'credit','guest-speakers':'speakers','portfolio-reviews':'reviews','illinois-design-expo':'expo'};
const types={'.woff2':'font/woff2','.css':'text/css','.js':'application/javascript','.ttf':'font/ttf','.html':'text/html','.json':'application/json','.svg':'image/svg+xml'};
let fail = process.env.FAILJOBS === '1';
http.createServer((q,r)=>{
  const u=new URL(q.url,'http://x'); let p=u.pathname;
  const send=(code,body,t)=>{r.writeHead(code,{'Content-Type':t||'application/json'});r.end(body);};
  if(p.startsWith('/wp-json/ci/v1/')){
    const ep=p.slice(15);
    if(ep==='jobs') return fail?send(502,'{}'):send(200,fs.readFileSync(path.join(__dirname,'postings.json')));
    if(ep==='advising'){ if(process.env.HANG) return; return send(200,fs.readFileSync(path.join(__dirname,'advising.json'))); }
    let body='';q.on('data',c=>body+=c);q.on('end',()=>{const d=JSON.parse(body||'{}');
      if(ep==='inquiry'){ if(!d.name) return send(400,JSON.stringify({message:'Check the highlighted fields.',data:{fields:{name:'Add your name so we know who to reply to.'}}})); return send(201,JSON.stringify({ok:true,first:d.name.split(' ')[0],interest:d.interest,email:d.email})); }
      if(ep==='advising/request'){ return send(201,JSON.stringify({ok:true,when:'Wednesday, November 11, 9 am–9:30 am (Central)',first:(d.name||'').split(' ')[0]})); }
      send(404,'{}');});
    return;
  }
  if(p.startsWith('/feed/')) return fail?send(502,'{}'):send(200,fs.readFileSync(path.join(__dirname,'postings.json')));
  if(p.startsWith('/theme/')){ const f=path.join(T,p.slice(7)); if(fs.existsSync(f)) return send(200,fs.readFileSync(f),types[path.extname(f)]); return send(404,'nf','text/plain'); }
  if(p.startsWith('/p/')){ let v=path.basename(p,'.html'); v=slug[v]||v; const f=path.join(P,v+'.html'); if(fs.existsSync(f)) return send(200,fs.readFileSync(f),'text/html'); }
  if(p==='/') return send(200,fs.readFileSync(path.join(P,'home.html')),'text/html');
  send(404,'nf','text/plain');
}).listen(8099,()=>console.log('up'));
