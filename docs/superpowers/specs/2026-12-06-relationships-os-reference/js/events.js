/* ---------- events ---------- */
$('#view').addEventListener('click',e=>{
  const b=e.target.closest('button');if(!b)return;const d=b.dataset;
  if(d.pick){S.sel.has(d.pick)?S.sel.delete(d.pick):S.sel.add(d.pick);render();return}
  if(d.pickall){const td=today();open().filter(inWf).filter(t=>t.due&&t.due<td).forEach(t=>S.sel.add(t.id));S.allOver=true;render();return}
  if(d.wf){S.wf=d.wf;render();return}
  if(d.qe){quickEdit(b);return}
  if(S.view==='prefs'&&settingsAct(b))return;
  if(d.witems){wset(v=>{v.items=d.witems;v.group=d.witems==='projects'?(P_GROUPS[v.group]?v.group:'status'):(T_GROUPS[v.group]?v.group:'area');v.sort=d.witems==='projects'?'target':'due';v.dir=1});return}
  if(d.wlayout){wset(v=>{v.layout=d.wlayout;if(d.wlayout==='board'&&(v.group==='none'||v.group==='donemonth'))v.group='status'});return}
  if(d.wsort){const k=d.wsort;wset(v=>{if(v.sort===k)v.dir=-v.dir;else{v.sort=k;v.dir=1}});return}
  if(d.wclr){wset(v=>{const k=d.wclr;const b0=normCfg({});if(k==='__all'){v.f=b0.f;v.showDone=false;v.doneRange='all'}else if(k==='showDone'){v.showDone=false}else v.f[k]=b0.f[k]});return}
  if(d.wadd){const i=d.wadd.indexOf('|');const field=d.wadd.slice(0,i),val=d.wadd.slice(i+1);const data={};if(field==='ap'){const [a,p]=val.split('~');data.area=a;data.projectId=p||''}else if(field==='dueb'){data.due=val==='none'?'':val==='week'?today():val==='two'?addDays(today(),7):addDays(today(),14)}else if(field==='projectId'){data.projectId=val;data.area=proj(val)?.area||''}else data[field]=val;const nid=newId('tasks');S.presetFor={id:nid,data};openDrawer('task',nid);return}
  if(d.wv){const k=d.wv;
    if(k==='save'){const vs=clone(views());const i=vs.findIndex(x=>x.id===S.viewId);if(i<0)return;vs[i].cfg=clone(S.wv);saveViews(vs);toast(`Saved ${vs[i].name}`);return}
    if(k==='discard'){setView(S.viewId);render();return}
    if(k==='saveas'){S.naming=true;render();setTimeout(()=>$('#wvName')?.focus(),30);return}
    if(k==='namecancel'){S.naming=false;render();return}
    if(k==='nameok'){const nm=($('#wvName')?.value||'').trim();if(!nm){$('#wvName')?.focus();return}const vs=clone(views());const nv={id:'v-'+newKey(),name:nm,cfg:clone(S.wv)};vs.push(nv);S.naming=false;S.viewId=nv.id;saveViews(vs);saveLast();toast(`Saved view ${nm}`);return}
    if(k==='dir'){wset(v=>{v.dir=-(v.dir||1)});return}
    if(k==='filters'){S.fOpen=!S.fOpen;render();return}
    if(k==='cols'){openCols(b);return}
    if(k==='areas'){openChecks(b,[...AREAS.filter(a=>!a.archived).map(a=>[a.id,a.name]),['','No area']],S.wv.f.areas,sel=>wset(v=>{v.f.areas=sel}));return}
    if(k==='statuses'){openChecks(b,Object.entries(TS),S.wv.f.statuses,sel=>wset(v=>{v.f.statuses=sel}));return}
    if(k==='pstatuses'){openChecks(b,Object.entries(PS),S.wv.f.pstatuses,sel=>wset(v=>{v.f.pstatuses=sel}));return}
    return}
  if(d.pst){S.pf.stage=d.pst;S.pf.n=100;if(S.pf.q){S.pf.q=''}render();return}
  if(d.ast!==undefined&&'ast' in d){S.af.st=d.ast;S.af.n=100;render();return}
  if(d.aprog!==undefined&&'aprog' in d){S.af.prog=d.aprog;S.af.n=100;render();return}
  if(d.amore){S.af.n+=100;render();return}
  if(d.newp){S.newAud=S.pf.aud||'industry';newItem('partner');return}
  if(d.newalum){S.newAud='alumni';newItem('partner');return}
  if(d.paud!==undefined&&b.classList.contains('fchip')&&'paud' in d){S.pf.aud=d.paud;S.pf.n=100;render();return}
  if(d.pmore){S.pf.n+=100;render();return}
  if(d.quietall){S.pf={...S.pf,stage:'quiet',aud:'',n:50};location.hash='partners';return}
  if(b.id==='impGo'){runImport();return}
  if(d.cardsent){const t=S.tasks.find(x=>x.id===d.cardsent);if(!t)return;const prev=t.cardSentAt||null;const x={...t,cardSentAt:today()};S.tasks[S.tasks.indexOf(t)]=x;saveItem('tasks',x);render();toast('Card marked sent',()=>{const c=S.tasks.find(y=>y.id===x.id);if(!c)return;const z={...c,cardSentAt:prev};S.tasks[S.tasks.indexOf(c)]=z;saveItem('tasks',z);render()});return}
  if(d.allover){S.allOver=!S.allOver;render();return}
  if(d.goover){const h=$('#ovl');if(h){h.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'start'});h.focus({preventScroll:true})}return}
  if(d.snz){S.snz=S.snz===d.snz?null:d.snz;render();return}
  if(d.snzset){const [id,v]=d.snzset.split('|');setDue(id,v||null);return}
  if(d.open){const [k,i]=d.open.split(':');openDrawer(k,i)}
  else if(d.done){const t=S.tasks.find(x=>x.id===d.done);setStatus(t,t.status==='done'?'todo':'done')}
  else if(d.newtpl){const tp={id:newId('templates'),title:'New event template',area:'',summary:'',items:[],createdAt:nowStamp()};restoreDoc('templates',tp);openDrawer('template',tp.id);setTimeout(()=>$('#fTitle')?.select(),60)}
  else if(d.newtt){openDrawer('ttemplate',newId('taskTemplates'))}
  else if(d.ttuse){const tt=S.taskTemplates.find(y=>y.id===d.ttuse);if(!tt)return;const x=taskFromTT(tt);render();openDrawer('task',x.id);toast('Task created from '+x.title)}
  else if(d.usetpl){S.using=S.using===d.usetpl?null:d.usetpl;render();$('#tplDate')?.focus()}
  else if(d.tplgo){const tp=S.templates.find(x=>x.id===d.tplgo);const dt=$('#tplDate').value;if(!dt){toast('Pick the event date first.');return}const p=useTemplate(tp,$('#tplTitle').value.trim(),dt);S.using=null;render();openDrawer('project',p.id);toast(`Created ${p.title} with ${(tp.items||[]).length+1} tasks.`)}
  else if(d.newproj){S.newArea=d.newproj;openDrawer('project',newId('projects'))}
  else if(b.id==='tKilled'){S.showKilled=!S.showKilled;render()}
  else if(d.imode){S.ideaMode=d.imode;try{localStorage.setItem('trk.ideaMode',d.imode)}catch(_){}render()}
  else if(d.ifix){fixIdeaOrder()}
  else if(d.rk){const k=d.rk.lastIndexOf(':');moveIdea(d.rk.slice(0,k),d.rk.slice(k+1))}
  else if(d.kill){S.killing=S.killing===d.kill?null:d.kill;render()}
  else if(d.killok){const i=S.ideas.find(x=>x.id===d.killok);const before={...i};i.stage='killed';i.killReason=($('#killWhy')?.value||'').trim();i.stageAt=nowStamp();S.killing=null;saveItem('ideas',i);render();toast('Idea killed.',()=>{Object.assign(i,before);saveItem('ideas',i);render()})}
  else if(d.stage){const [id,st]=d.stage.split(':');const i=S.ideas.find(x=>x.id===id);i.stage=st;i.stageAt=nowStamp();saveItem('ideas',i);render()}
  else if(d.explore){const i=S.ideas.find(x=>x.id===d.explore);i.stage='exploring';i.stageAt=nowStamp();saveItem('ideas',i);render();
    const txt=`/mattpocock-skills:grill-me\n\nIdea from my tracker: ${i.title}\n${i.summary||''}\n\nWhen we're done, write a short summary of what we settled, what's still open and a link to this chat into this idea's log in my tracker (idea id ${i.id}).`;
    navigator.clipboard?.writeText(txt).then(()=>toast('Moved to Exploring. A grill-me prompt is copied: paste it into a new chat.')).catch(()=>toast('Moved to Exploring. Start a grill-me chat about it.'))}
  else if(d.commit){commitIdea(S.ideas.find(x=>x.id===d.commit))}
});
function setDue(id,v){const t=S.tasks.find(x=>x.id===id);if(!t)return;const before={...t};t.due=v;S.snz=null;saveItem('tasks',t);render();toast(v?`Moved to ${fmt(v)}`:'Date cleared',()=>saveItem('tasks',before))}
$('#view').addEventListener('change',e=>{
  if(e.target.id==='impFile'){readImport(e.target.files[0]);return}
  if(e.target.id==='pStage'){S.pf.stage=e.target.value;S.pf.n=50;render();return}
  if(e.target.id==='pLoc'){S.pf.loc=e.target.value;S.pf.n=50;render();return}
  if(e.target.id==='aDec'){S.af.dec=e.target.value;S.af.n=100;render();return}
  if(e.target.id==='aLoc'){S.af.loc=e.target.value;S.af.n=100;render();return}
  if(e.target.id==='aSort'){S.af.sort=e.target.value;render();return}
  if(e.target.id==='iArea'){S.ideaArea=e.target.value;render();return}
  if(e.target.id==='pProg'){S.pf.prog=e.target.value;S.pf.n=50;render();return}
  if(e.target.dataset.snzpick){setDue(e.target.dataset.snzpick,e.target.value||null);return}
  const el=e.target,dd=el.dataset;
  if(S.view==='prefs'&&settingsChange(el))return;
  if(dd.cell){const [f,id]=dd.cell.split('|');setField(id,f,el.value);return}
  if(dd.pcell){const [f,id]=dd.pcell.split('|');setPField(id,f,el.value);return}
  if(el.id==='wView'){if(el.value)setView(el.value);render();return}
  if(el.id==='wGroup'){wset(v=>{v.group=el.value});return}
  if(el.id==='wSort'){wset(v=>{v.sort=el.value;v.dir=['done','updated','created'].includes(el.value)?-1:1});return}
  if(el.id==='wGrp'){wset(v=>{v.f.grp=el.value});return}
  if(el.id==='wProj'){wset(v=>{v.f.project=el.value});return}
  if(el.id==='wDue'){wset(v=>{v.f.due=el.value});return}
  if(el.id==='wOwner'){wset(v=>{v.f.owner=el.value});return}
  if(el.id==='wRec'){wset(v=>{v.f.rec=el.value});return}
  if(el.id==='wShowDone'){wset(v=>{v.showDone=el.checked});return}
  if(el.id==='wDoneR'){wset(v=>{v.doneRange=el.value});return}
  if(el.id==='wPartner'){const pm=resolvePartner(el.value);if(el.value.trim()&&!pm){toast('No partner with that name.');return}wset(v=>{v.f.partner=pm?pm.id:''});return}
  else if(e.target.dataset.st){const t=S.tasks.find(x=>x.id===e.target.dataset.st);setStatus(t,e.target.value)}
});
$('#view').addEventListener('keydown',e=>{if(e.target.id==='killWhy'&&e.key==='Enter'){document.querySelector('[data-killok]')?.click()}});
function newItem(k){if(!db)return;if(k==='project')S.newArea='';openDrawer(k,newId(COL[k]))}
function closeMenu(){const m=$('#menu');m.classList.remove('open');m.innerHTML=''}
function openMenu(anchor,items){const m=$('#menu');
  m.innerHTML=items.map((it,i)=>it==='-'?'<hr>':`<button role="menuitem" data-mi="${i}">${esc(it.l)}${it.k?`<kbd>${esc(it.k)}</kbd>`:''}</button>`).join('');
  m.classList.add('open');const r=anchor.getBoundingClientRect();const mh=m.offsetHeight,mw=m.offsetWidth;
  let top=r.bottom+4;if(top+mh>innerHeight-8)top=Math.max(8,r.top-mh-4);let left=Math.min(r.left,innerWidth-mw-8);
  m.style.top=top+'px';m.style.left=Math.max(8,left)+'px';
  m.querySelectorAll('[data-mi]').forEach(b=>b.onclick=()=>{const it=items[+b.dataset.mi];closeMenu();it.f()});
  m.querySelector('button')?.focus()}
const NEWS=[{l:'Task',k:'N',f:()=>newItem('task')},{l:'Project',k:'P',f:()=>newItem('project')},{l:'Idea',k:'I',f:()=>newItem('idea')},{l:'Task template',f:()=>newItem('ttemplate')},{l:'Partner',k:'O',f:()=>{S.newAud=S.view==='alumni'?'alumni':S.pf.aud||'industry';newItem('partner')}},'-',{l:'Quick add with Claude',k:'C',f:()=>{$('#cap').focus()}},{l:'Keyboard shortcuts',k:'?',f:()=>openDrawer('keys','x')}];
$('#newBtn').onclick=e=>{e.stopPropagation();$('#menu').classList.contains('open')?closeMenu():openMenu($('#newBtn'),NEWS)};
$('#fab').onclick=e=>{e.stopPropagation();$('#menu').classList.contains('open')?closeMenu():openMenu($('#fab'),NEWS.filter(x=>x==='-'||x.l!=='Keyboard shortcuts').map(x=>x==='-'?x:{...x,k:''}))};
$('#moreBtn').onclick=e=>{e.stopPropagation();openMenu($('#moreBtn'),[{l:'Alumni',f:()=>{location.hash='alumni'}},{l:'Templates',f:()=>{location.hash='templates'}},{l:'Settings',f:()=>{location.hash='prefs'}},{l:'Insights',f:()=>{location.hash='insights'}},{l:'Impact',f:()=>{location.hash='impact'}},{l:'Select tasks',f:()=>toggleSel()}])};
document.addEventListener('pointerdown',e=>{if(!e.target.closest('#menu,#newBtn,#fab,#moreBtn'))closeMenu()});
function exitSel(){S.selMode=false;S.sel.clear();render()}
function toggleSel(){if(S.selMode){exitSel();return}S.selMode=true;S.snz=null;if(!['week','work'].includes(S.view)&&!S.q)location.hash='week';render();toast('Tap tasks to select them.')}
$('#selBtn').onclick=toggleSel;
function bulkApply(fn,msg){const ts=[...S.sel].map(id=>S.tasks.find(t=>t.id===id)).filter(Boolean);if(!ts.length)return;const befores=ts.map(t=>({...t}));ts.forEach(fn);ts.forEach(t=>saveItem('tasks',t));const n=ts.length;exitSel();toast(msg(n),()=>{befores.forEach(b=>{const i=S.tasks.findIndex(t=>t.id===b.id);if(i<0)S.tasks.push(b);else S.tasks[i]=b;saveItem('tasks',b)});render()})}
$('#bulk').addEventListener('click',e=>{const b=e.target.closest('[data-bulk]');if(!b)return;const k=b.dataset.bulk;
  if(k==='cancel')exitSel();
  else if(k==='done'){const ts=[...S.sel].map(id=>S.tasks.find(t=>t.id===id)).filter(Boolean);if(!ts.length)return;const bs=ts.map(t=>({...t}));const sp=ts.map(markDone).filter(Boolean);const n=ts.length;exitSel();
    toast(`Marked ${n} done${sp.length?`. ${sp.length} recurring set for next time`:''}`,()=>{sp.forEach(x=>dropTask(x.id));bs.forEach(restoreTask);render()})}
  else if(k==='del'){const ts=[...S.sel].map(id=>S.tasks.find(t=>t.id===id)).filter(Boolean);if(!ts.length)return;const n=ts.length;const tid=trashItems(n===1?ts[0].title:`${n} tasks`,ts.map(t=>({col:'tasks',id:t.id})));exitSel();trashToast(n===1?ts[0].title:`${n} tasks`,tid)}});
$('#bulkArea').addEventListener('change',e=>{const v=e.target.value;if(!v)return;bulkApply(t=>{t.area=v},n=>`Moved ${n} to ${aShort(v)}`)});
$('#bulkProj').addEventListener('change',e=>{const v=e.target.value;if(!v)return;bulkApply(t=>{t.projectId=v==='__none'?null:v;const p=proj(v);if(p&&!t.area)t.area=p.area||''},n=>v==='__none'?`Removed ${n} from their projects`:`Moved ${n} to ${proj(v)?.title}`)});
$('#bulkOwner').addEventListener('change',e=>{const v=e.target.value;if(!v)return;bulkApply(t=>{t.owner=v==='__me'?'':v},n=>`Assigned ${n} to ${v==='__me'?'you':v}`)});
$('#bulkDate').addEventListener('change',e=>{const v=e.target.value;if(!v)return;bulkApply(t=>{t.due=v},n=>`Moved ${n} to ${fmt(v)}`);e.target.value=''});
$('#bulkSt').addEventListener('change',e=>{const v=e.target.value;if(!v)return;bulkApply(t=>{t.status=v;t.doneAt=null;t.waitingSince=v==='waiting'?(t.waitingSince||today()):null},n=>`Set ${n} to ${TS[v]}`);e.target.value=''});
document.addEventListener('keydown',e=>{
  if((e.metaKey||e.ctrlKey)&&!e.altKey&&e.key.toLowerCase()==='k'){e.preventDefault();openFinder();return}
  if((e.metaKey||e.ctrlKey)&&!e.altKey&&!e.shiftKey&&e.key.toLowerCase()==='z'){const tg=e.target;if(!/^(INPUT|TEXTAREA)$/.test(tg.tagName||'')&&!tg.isContentEditable&&!FINDER.open){e.preventDefault();flushSave();undoLast()}return}
  if(FINDER.open)return;
  if(e.key==='Escape'){if($('#menu').classList.contains('open')){closeMenu();return}if(S.open){closeDrawer();return}if(S.snz){S.snz=null;render();return}if(S.selMode){exitSel();return}if(document.activeElement===$('#q')&&$('#q').value){$('#q').value='';S.q='';render();return}if(document.activeElement===$('#cap')){$('#cap').blur();maybeCollapse()}return}
  const tg=e.target;if(e.metaKey||e.ctrlKey||e.altKey||/^(INPUT|TEXTAREA|SELECT)$/.test(tg.tagName||'')||tg.isContentEditable)return;
  if(S.open||$('#menu').classList.contains('open'))return;
  const k=e.key;
  const map={n:'task',p:'project',i:'idea',o:'partner'};
  if(map[k.toLowerCase()]){e.preventDefault();newItem(map[k.toLowerCase()])}
  else if(k==='/'){e.preventDefault();openFinder()}
  else if(k.toLowerCase()==='c'){e.preventDefault();$('#cap').focus()}
  else if(k.toLowerCase()==='s'){e.preventDefault();toggleSel()}
  else if(k>='1'&&k<='6'){location.hash=VIEWS[+k-1]}
  else if(k==='?'){e.preventDefault();openDrawer('keys','x')}
});
$('#view').addEventListener('toggle',e=>{const dt=e.target;if(!dt.dataset||!dt.dataset.ck)return;dt.open?S.collapsed.delete(dt.dataset.ck):S.collapsed.add(dt.dataset.ck);try{localStorage.setItem('trk.collapsed',JSON.stringify([...S.collapsed]))}catch(_){}},true);
let dragKey=null;
const V=$('#view');
V.addEventListener('dragstart',e=>{const el=e.target.closest('[data-drag]');if(!el)return;dragKey=el.dataset.drag;el.classList.add('dragging');try{e.dataTransfer.setData('text/plain',dragKey);e.dataTransfer.effectAllowed='move'}catch(_){}});
V.addEventListener('dragend',e=>{e.target.closest?.('[data-drag]')?.classList.remove('dragging');V.querySelectorAll('.dropok').forEach(x=>x.classList.remove('dropok'));dragKey=null});
const fits=(k,t)=>{if(!k||!t)return false;const [kind]=k.split(':'),[tk]=t.split(':');return (kind==='task'&&(tk==='due'||tk==='status'||tk==='set'))||(kind==='project'&&tk==='pset')||(kind==='idea'&&(tk==='stage'||tk==='rank'||tk==='rankend'))};
V.addEventListener('dragover',e=>{const z=e.target.closest('[data-drop]');if(!z||!fits(dragKey,z.dataset.drop))return;e.preventDefault();V.querySelectorAll('.dropok').forEach(x=>x!==z&&x.classList.remove('dropok'));z.classList.add('dropok')});
V.addEventListener('dragleave',e=>{const z=e.target.closest('[data-drop]');if(z&&!z.contains(e.relatedTarget))z.classList.remove('dropok')});
V.addEventListener('drop',e=>{const z=e.target.closest('[data-drop]');if(!z||!fits(dragKey,z.dataset.drop))return;e.preventDefault();
  const [kind,id]=dragKey.split(':');const i=z.dataset.drop.indexOf(':');const tk=z.dataset.drop.slice(0,i),val=z.dataset.drop.slice(i+1);dragKey=null;
  if(tk==='set'){const j=val.indexOf('|');setField(id,val.slice(0,j),val.slice(j+1));return}
  if(tk==='pset'){const j=val.indexOf('|');setPField(id,val.slice(0,j),val.slice(j+1));return}
  if(kind==='task'){const t=S.tasks.find(x=>x.id===id);if(!t)return;if(tk==='status'){if(t.status!==val)setStatus(t,val)}else if(t.due!==val){const before={...t};t.due=val;saveItem('tasks',t);render();toast(`Moved to ${fmt(val)}`,()=>saveItem('tasks',before))}}

  else if(kind==='idea'&&tk==='rank'){if(val&&val!==id)moveIdea(id,'before',val)}
  else if(kind==='idea'&&tk==='rankend'){moveIdea(id,'end')}
  else if(kind==='idea'){const it=S.ideas.find(x=>x.id===id);if(!it||it.stage===val)return;if(val==='committed'){commitIdea(it);return}const before={...it};it.stage=val;it.stageAt=nowStamp();saveItem('ideas',it);render();toast(`Moved to ${IS[val]}`,()=>saveItem('ideas',before))}});
let wqT=0;$('#view').addEventListener('input',e=>{if(e.target.id==='wq'){clearTimeout(wqT);const val=e.target.value;wqT=setTimeout(()=>wset(v=>{v.f.q=val}),200)}});
$('#view').addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.id==='wvName'){e.preventDefault();document.querySelector('[data-wv="nameok"]')?.click()}if(e.key==='Enter'&&e.target.id==='oNew')document.querySelector('[data-soadd]')?.click();if(e.key==='Enter'&&e.target.id&&e.target.id.startsWith('kNew-'))document.querySelector(`[data-skadd="${e.target.id.slice(5)}"]`)?.click();if(e.key==='Enter'&&e.target.closest&&e.target.closest('.srow')&&e.target.tagName==='INPUT')e.target.blur()});
document.addEventListener('focusin',e=>{if(e.target.tagName==='SELECT')e.target.dataset.prev=e.target.value},true);
['input','change'].forEach(ev=>document.addEventListener(ev,e=>{const el=e.target;if(el.tagName==='SELECT'&&(el.value||'').startsWith('__manage:')){e.stopImmediatePropagation();if(ev==='input')return;const sec=el.value.slice(9);el.value=el.dataset.prev||'';goSet(sec)}},true));
let pqT=0;$('#view').addEventListener('input',e=>{if(e.target.id==='pq'){clearTimeout(pqT);pqT=setTimeout(()=>{S.pf.q=e.target.value;S.pf.n=100;render()},200)}if(e.target.id==='aq'){clearTimeout(pqT);pqT=setTimeout(()=>{S.af.q=e.target.value;S.af.n=100;render()},200)}});
$('#q').addEventListener('focus',e=>{e.target.blur();openFinder(e.target.value,true)});$('#q').addEventListener('pointerdown',e=>{e.preventDefault();openFinder('',true)});$('#q').readOnly=true;
function route(){let h=location.hash.slice(1);if(h==='routines'){h='templates';history.replaceState(null,'','#templates')}if(h==='settings'){h='prefs';history.replaceState(null,'','#prefs')}if(FINDER.open)closeFinder();
  const OLD={board:'v-board',areas:'v-area',done:'v-done'};if(OLD[h]){setView(OLD[h]);h='work';history.replaceState(null,'','#work')}S.view=VIEWS.includes(h)?h:'week';S.q='';S.lastHtml=null;if(['partners','alumni','insights'].includes(S.view)&&db)ensurePartners();S.snz=null;$('#q').value='';closeMenu();render()}
window.addEventListener('hashchange',route);

