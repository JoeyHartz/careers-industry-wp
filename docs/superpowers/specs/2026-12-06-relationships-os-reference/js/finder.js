/* finder.js: ⌘K / Ctrl+K quick finder. Finds anything, jumps to tabs and views, creates items, marks tasks done, logs touchpoints. */
const RECENT_KEY='trk.recent';
function addRecent(kind,id){try{const r=JSON.parse(localStorage.getItem(RECENT_KEY)||'[]').filter(x=>!(x.k===kind&&x.i===id));r.unshift({k:kind,i:id});localStorage.setItem(RECENT_KEY,JSON.stringify(r.slice(0,8)))}catch(_){}}
function recentItems(){try{return JSON.parse(localStorage.getItem(RECENT_KEY)||'[]')}catch(_){return[]}}
const FK={task:'Task',project:'Project',idea:'Idea',partner:'Partner',contact:'Contact',template:'Event template',ttemplate:'Task template',go:'Go to',view:'Saved view',new:'Create'};
const FINDER={open:false,sel:0,items:[]};
function score(text,q){text=(text||'').toLowerCase();if(!q)return 1;const i=text.indexOf(q);if(i<0){const words=q.split(/\s+/).filter(Boolean);return words.length>1&&words.every(w=>text.includes(w))?20:0}return i===0?100:/\W/.test(text[i-1]||' ')?70:40}
function finderItems(q){q=(q||'').trim().toLowerCase();const out=[];
  const add=(kind,id,label,meta,s,extra={})=>{if(s>0)out.push({kind,id,label,meta,s,...extra})};
  const tabs=[['week','This week'],['work','Work'],['partners','Partners'],['ideas','Ideas'],['templates','Templates'],['insights','Insights'],['impact','Impact'],['prefs','Settings'],['prefs#trash','Recently deleted']];
  if(!q){
    for(const r of recentItems()){const o=r.k==='task'?S.tasks.find(x=>x.id===r.i):r.k==='project'?proj(r.i):r.k==='idea'?S.ideas.find(x=>x.id===r.i):r.k==='partner'?partner(r.i):r.k==='template'?S.templates.find(x=>x.id===r.i):r.k==='ttemplate'?S.taskTemplates.find(x=>x.id===r.i):null;
      if(o)out.push({kind:r.k,id:r.i,label:o.title||o.name,meta:'Recent',s:1,task:r.k==='task'?o:null})}
    tabs.slice(0,7).forEach(([h,l])=>out.push({kind:'go',id:h,label:l,meta:'Go to',s:1}));
    [['task','New task'],['project','New project'],['idea','New idea'],['partner','New partner']].forEach(([k,l])=>out.push({kind:'new',id:k,label:l,meta:'Create',s:1}));
    return out}
  for(const t of S.tasks)add('task',t.id,t.title,[t.status==='done'?'Done':t.due?fmt(t.due):'',proj(t.projectId)?.title||aShort(t.area)].filter(Boolean).join(' · '),score(t.title,q)+(t.status==='done'?-30:10)*(score(t.title,q)>0),{task:t});
  for(const p of S.projects)add('project',p.id,p.title,PS[p.status]||'',score(p.title,q)+5*(p.status==='active'));
  for(const i of S.ideas)add('idea',i.id,i.title,IS[i.stage]||'',score(i.title,q)-(i.stage==='killed'?30:0));
  for(const p of S.partners)add('partner',p.id,p.name,[PAUD[audOf(p)]?.one,p.city].filter(Boolean).join(' · '),score(p.name,q)-(p.imported?10:0),{partner:p});
  for(const c of S.contacts)add('contact',c.partnerId,c.name,[c.title,partner(c.partnerId)?.name].filter(Boolean).join(' · '),score(c.name,q)-5);
  for(const t of S.templates)add('template',t.id,t.title,`${(t.items||[]).length} steps`,score(t.title,q));
  for(const t of S.taskTemplates)add('ttemplate',t.id,t.title,'Task template',score(t.title,q));
  for(const [h,l] of tabs)add('go',h,l,'Go to',score(l,q)>=70?score(l,q)+20:0);
  for(const v of views())add('view',v.id,v.name,'Saved view',score(v.name,q)>=40?score(v.name,q):0);
  out.sort((a,b)=>b.s-a.s||a.label.localeCompare(b.label));
  const top=out.slice(0,24);
  const title=(q.length>0?$('#fq').value.trim():'');
  if(title)[['task','New task'],['project','New project'],['idea','New idea'],['partner','New partner']].forEach(([k,l])=>top.push({kind:'new',id:k,label:`${l}: “${title}”`,meta:'Create',s:0,title}));
  return top}
function finderHTML(){const it=FINDER.items;if(!it.length)return '<p class="empty" style="padding:12px 16px">Nothing matches. Try fewer words.</p>';
  let last='';return it.map((x,i)=>{const grp=x.meta==='Recent'?'Recent':x.kind==='go'?'Go to':x.kind==='new'?'Create':FK[x.kind]+'s';const h=grp!==last?`<div class="fgrp">${esc(grp)}</div>`:'';last=grp;
    const acts=x.kind==='task'&&x.task&&x.task.status!=='done'?`<button class="btn sm" data-fact="done" data-fi="${i}">Mark done</button>`:x.kind==='partner'?`<button class="btn sm" data-fact="touch" data-fi="${i}">Log touchpoint</button>`:'';
    return `${h}<div class="frow${i===FINDER.sel?' on':''}" data-fi="${i}" role="option" aria-selected="${i===FINDER.sel}"><div><div class="fl">${esc(x.label)}</div>${x.meta&&x.meta!=='Recent'&&x.kind!=='go'&&x.kind!=='new'?`<div class="note">${esc(x.meta)}</div>`:''}</div>${acts}</div>`}).join('')}
function drawFinder(){const r=$('#fres');if(!r)return;r.innerHTML=finderHTML();r.querySelector('.frow.on')?.scrollIntoView({block:'nearest'})}
function openFinder(seed,tap){if(FINDER.open){$('#fq').focus();return}closeMenu();if(S.open)closeDrawer();FINDER.open=true;FINDER.t0=tap?Date.now():0;ensurePartners();
  const el=document.createElement('div');el.id='finder';el.innerHTML=`<div class="fbox" role="dialog" aria-label="Find anything"><input id="fq" type="search" placeholder="Find a task, project, partner… or type to create" autocomplete="off" aria-label="Find"><div id="fres" role="listbox"></div><p class="note fhint">↑↓ to move · Enter to open · Esc to close</p></div>`;
  document.body.appendChild(el);document.body.classList.add('finding');const q=$('#fq');q.value=seed||'';FINDER.sel=0;FINDER.items=finderItems(q.value);drawFinder();setTimeout(()=>q.focus(),10);
  let t=0;q.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(()=>{FINDER.sel=0;FINDER.items=finderItems(q.value);drawFinder()},60)});
  q.addEventListener('keydown',e=>{const n=FINDER.items.length;if(e.key==='ArrowDown'){e.preventDefault();FINDER.sel=Math.min(n-1,FINDER.sel+1);drawFinder()}else if(e.key==='ArrowUp'){e.preventDefault();FINDER.sel=Math.max(0,FINDER.sel-1);drawFinder()}else if(e.key==='Enter'){e.preventDefault();pickFinder(FINDER.sel)}else if(e.key==='Escape'){e.preventDefault();e.stopPropagation();closeFinder()}});
  el.addEventListener('pointerdown',e=>{if(e.target===el&&Date.now()-FINDER.t0>350)closeFinder()});
  $('#fres').addEventListener('click',e=>{if(Date.now()-FINDER.t0<350)return;const a=e.target.closest('[data-fact]');if(a){e.stopPropagation();finderAct(+a.dataset.fi,a.dataset.fact);return}const r=e.target.closest('.frow');if(r)pickFinder(+r.dataset.fi)})}
function closeFinder(){FINDER.open=false;$('#finder')?.remove();document.body.classList.remove('finding')}
function pickFinder(i){const x=FINDER.items[i];if(!x)return;closeFinder();
  if(x.kind==='go'){const [h,sec]=x.id.split('#');if(sec){goSet(sec)}else location.hash=h;return}
  if(x.kind==='view'){setView(x.id);location.hash='work';render();return}
  if(x.kind==='new'){if(x.id==='partner')S.newAud=S.pf.aud||'industry';const nid=newId(COL[x.id]);if(x.title){if(x.id==='task')S.presetFor={id:nid,data:{title:x.title}};else S.presetTitle={id:nid,title:x.title}}if(x.id==='project')S.newArea='';openDrawer(x.id,nid);if(x.title){setTimeout(()=>{const f=$('#fTitle');if(f){if(!f.value)f.value=x.title;f.dispatchEvent(new Event('input',{bubbles:true}))}},30)}return}
  openDrawer(x.kind==='contact'?'partner':x.kind,x.id)}
function finderAct(i,act){const x=FINDER.items[i];if(!x)return;
  if(act==='done'){const t=S.tasks.find(y=>y.id===x.id);if(t&&t.status!=='done'){setStatus(t,'done');FINDER.items=finderItems($('#fq').value);drawFinder();$('#fq').focus()}return}
  if(act==='touch'){closeFinder();S.foldsClosed.delete('partner:log');S.folds.add('partner:log');openDrawer('partner',x.id);setTimeout(()=>{const el=$('#tSum');if(el){el.scrollIntoView({block:'center'});el.focus()}},80)}}
