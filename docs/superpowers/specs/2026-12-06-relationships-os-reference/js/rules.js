const byTitle=(a,b)=>(a.title||'').localeCompare(b.title||'');
const newKey=()=>Math.random().toString(36).slice(2,10);
function repLbl(r){if(!r||!r.unit)return'';if(r.unit==='semester')return'Each semester';const n=Math.max(1,+r.every||1);return n===1?{day:'Daily',week:'Weekly',month:'Monthly',year:'Yearly'}[r.unit]:`Every ${n} ${r.unit}s`}
function setYM(x,y,m){const day=x.getDate();x.setDate(1);x.setFullYear(y);x.setMonth(m);x.setDate(Math.min(day,new Date(x.getFullYear(),x.getMonth()+1,0).getDate()))}
function stepRep(d,r){const x=new Date(d+'T12:00:00');const n=Math.max(1,+r.every||1);
  if(r.unit==='day')x.setDate(x.getDate()+n);
  else if(r.unit==='week')x.setDate(x.getDate()+7*n);
  else if(r.unit==='month'){const t=x.getMonth()+n;setYM(x,x.getFullYear()+Math.floor(t/12),t%12)}
  else if(r.unit==='year')setYM(x,x.getFullYear()+n,x.getMonth());
  else if(r.unit==='semester'){const ms=(r.months&&r.months.length?r.months:[1,8]).map(Number).filter(m=>m>=1&&m<=12).sort((a,b)=>a-b);const nm=ms.find(m=>m>x.getMonth()+1);if(nm)setYM(x,x.getFullYear(),nm-1);else setYM(x,x.getFullYear()+1,(ms[0]||1)-1)}
  else x.setDate(x.getDate()+7);
  return iso(x)}
const tplLead=tp=>{const o=(tp?.items||[]).map(i=>i.offset).filter(v=>v!=null&&v!=='').map(Number);return o.length?Math.min(0,...o):0};
const leadOf=t=>t.eventDate&&t.due?daysBetween(t.eventDate,t.due):tplLead(S.templates.find(x=>x.id===t.eventTemplateId));
function nextOcc(t,fromDone){const r=t.repeat;if(!r||!r.unit)return null;const td=today();let due,ev=null,k=0;
  if(t.eventTemplateId&&t.eventDate){const lead=leadOf(t);ev=t.eventDate;do{ev=stepRep(ev,r);k++}while(addDays(ev,lead)<=td&&k<500);due=addDays(ev,lead)}
  else{due=fromDone?td:(t.due||td);do{due=stepRep(due,r);k++}while(due<=td&&k<500)}
  if(r.until&&due>r.until)return null;return {due,eventDate:ev}}
function restoreDoc(col,b){const i=S[col].findIndex(x=>x.id===b.id);if(i<0)S[col].push(b);else S[col][i]=b;saveItem(col,b)}
const restoreTask=b=>restoreDoc('tasks',b);
function spawnNext(t){const n=nextOcc(t,t.repeat.from==='done');if(!n)return null;
  const c={...strip(t),id:newId('tasks'),status:'todo',doneAt:null,waitingSince:null,followUp:null,due:n.due,checklist:(t.checklist||[]).map(x=>({t:x.t,done:false})),seriesId:t.seriesId||t.id,createdAt:nowStamp(),source:'repeat'};
  delete c.nextId;delete c.updatedAt;if(n.eventDate)c.eventDate=n.eventDate;S.tasks.push(c);saveItem('tasks',c);return c}
function markDone(t){t.status='done';t.doneAt=today();t.waitingSince=null;let nx=null;
  if(t.repeat&&t.repeat.unit&&!t.nextId){t.seriesId=t.seriesId||t.id;nx=spawnNext(t);if(nx)t.nextId=nx.id}
  saveItem('tasks',t);return nx}
function dropTask(id){const n=id&&S.tasks.find(x=>x.id===id);if(!n||n.status==='done')return;del('tasks',id);S.tasks=S.tasks.filter(x=>x.id!==id)}
function setStatus(t,st){
  const before={...t};let nx=null;
  if(st==='done')nx=markDone(t);
  else{if(t.status==='done'&&t.nextId){dropTask(t.nextId);t.nextId=null}
    t.status=st;t.doneAt=null;
    if(st==='waiting'&&!t.waitingSince)t.waitingSince=today();
    if(st!=='waiting')t.waitingSince=null;
    saveItem('tasks',t)}
  if(st==='done')toast(nx?`Done. Next: ${fmt(nx.due)}`:'Done: '+t.title,()=>{if(nx)dropTask(nx.id);restoreTask(before);render()});
  render();
}
function skipOcc(t){const n=nextOcc(t,false);if(!n){toast('No repeats left after this one. Mark it done, or change when it stops.');return}
  const before={...t};t.due=n.due;if(n.eventDate)t.eventDate=n.eventDate;t.checklist=(t.checklist||[]).map(x=>({t:x.t,done:false}));saveItem('tasks',t);render();
  toast(`Skipped. Next: ${fmt(t.due)}`,()=>{restoreTask(before);render();if(S.open)drawRender()})}
const RXTT=[['tt-thank',/\bthank/i],['tt-touch',/log touchpoint/i],['tt-absence',/excused-absence/i],['tt-release',/release forms/i],['tt-room',/reserve rooms?\b/i],['tt-promote',/\bpromote\b/i],['tt-survey',/survey/i],['tt-recap',/recap|notes for next/i]];
const migSeen=new Set();
function migrateSteps(){if(!db||!S.loaded.templates||!S.loaded.taskTemplates)return;
  for(const tp of S.templates){if(migSeen.has(tp.id))continue;migSeen.add(tp.id);const its=tp.items||[];if(!its.some(i=>!i.key))continue;
    const items=its.map(it=>{if(it.key)return it;const old=it.group==null;const n={key:newKey(),title:it.title||'',offset:it.offset??null,group:old?(it.notes||''):it.group,notes:old?'':(it.notes||''),owner:it.owner||'',area:it.area||'',checklist:it.checklist||[],links:it.links||[]};
      const m=RXTT.find(([,rx])=>rx.test(n.title));const tt=m&&S.taskTemplates.find(x=>x.id===m[0]);
      if(tt){n.fromTT=tt.id;n.fromTTAt=tt.updatedAt||'';if(!n.notes)n.notes=tt.notes||'';if(!n.checklist.length)n.checklist=(tt.checklist||[]).map(c=>({t:c.t}))}return n});
    restoreDoc('templates',{...tp,items})}}
function taskFromTT(tt,o={}){const x={id:o.id||newId('tasks'),title:o.title||tt.title,area:o.area||tt.area||'',projectId:o.projectId||null,partnerId:o.partnerId||null,due:tt.dueIn!=null&&tt.dueIn!==''?addDays(today(),+tt.dueIn):(o.due||null),status:'todo',waitingOn:'',notes:tt.notes||'',owner:tt.owner||'',checklist:(tt.checklist||[]).map(c=>({t:c.t,done:false})),links:(tt.links||[]).map(l=>({url:l.url,label:l.label||''})),repeat:tt.repeat?JSON.parse(JSON.stringify(tt.repeat)):null,taskTemplateId:tt.id,createdAt:nowStamp(),source:'task-template'};
  restoreTask(x);return x}
const tplOpts=sel=>[...S.templates].sort(byTitle).map(t=>`<option value="${esc(t.id)}"${t.id===sel?' selected':''}>${esc(t.title)}</option>`).join('');
const ttOpts=sel=>[...S.taskTemplates].sort(byTitle).map(t=>`<option value="${esc(t.id)}"${t.id===sel?' selected':''}>${esc(t.title)}</option>`).join('');
function repHtml(r,p){r=r||{};const u=r.unit||'';
  return `<div class="two"><div class="f"><label for="${p}Rep">Repeats</label><select id="${p}Rep">${optsOf(RU,u)}</select></div><div class="f" id="${p}EvW"${u&&u!=='semester'?'':' hidden'}><label for="${p}Every">Every</label><input id="${p}Every" type="number" min="1" value="${esc(r.every||1)}"></div><div class="f" id="${p}MoW"${u==='semester'?'':' hidden'}><label for="${p}Months">In these months (numbers)</label><input id="${p}Months" value="${esc((r.months||[1,8]).join(', '))}" placeholder="1, 8, 5"></div></div>
  <div class="two" id="${p}More"${u?'':' hidden'}><div class="f"><label for="${p}From">Next date counts from</label><select id="${p}From">${optsOf({due:'The due date',done:'The day I finish it'},r.from||'due')}</select></div><div class="f"><label for="${p}Until">Stop after (optional)</label><input id="${p}Until" type="date" value="${esc(r.until||'')}"></div></div>`}
function wireRep(p){const el=$('#'+p+'Rep');if(!el)return;el.addEventListener('change',()=>{const u=el.value;$('#'+p+'EvW').hidden=!u||u==='semester';$('#'+p+'MoW').hidden=u!=='semester';$('#'+p+'More').hidden=!u})}
function readRep(p){const u=$('#'+p+'Rep')?.value;if(!u)return null;const r={unit:u,every:Math.max(1,parseInt($('#'+p+'Every').value)||1),from:$('#'+p+'From').value==='done'?'done':'due',until:$('#'+p+'Until').value||null};
  if(u==='semester'){const ms=$('#'+p+'Months').value.split(/[^0-9]+/).map(Number).filter(m=>m>=1&&m<=12);r.months=ms.length?[...new Set(ms)].sort((a,b)=>a-b):[1,8]}return r}
function clEdit(cl){return `<div class="sec" style="margin-top:4px"><h2>Checklist</h2><div>${(cl||[]).map((c,i)=>`<div class="cl"><span aria-hidden="true">•</span><input type="text" data-clt="${i}" value="${esc(c.t)}" aria-label="Checklist item"><button class="btn sm" data-clx="${i}" aria-label="Remove item">✕</button></div>`).join('')}</div><div class="addrow"><input id="clNew" placeholder="Add an item and press Enter" aria-label="New checklist item"></div></div>`}
function lkEdit(ls){return `<div class="sec"><h2>Links</h2>${(ls||[]).map((l,i)=>`<div class="lk">${/^https?:\/\//i.test(l.url||'')?`<a href="${esc(l.url)}">${esc(l.label||l.url)}</a>`:`<span>${esc(l.label||l.url)}</span>`}<button class="btn sm" data-lkx="${i}" aria-label="Remove link">✕</button></div>`).join('')}<div class="addrow"><input id="lkUrl" type="url" placeholder="Paste a link (Drive, OneDrive, website)" aria-label="Link"><input id="lkLabel" placeholder="Label (optional)" aria-label="Link label"><button class="btn sm" id="lkAdd">Add link</button></div></div>`}
function wireLists(d,setList){
  $('#clNew').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();const v=e.target.value.trim();if(!v)return;setList('checklist',l=>[...l,{t:v}],true);setTimeout(()=>$('#clNew')?.focus(),20)}});
  d.querySelectorAll('[data-clt]').forEach(el=>el.addEventListener('input',()=>{const i=+el.dataset.clt;schedule(()=>setList('checklist',l=>{l[i]={...l[i],t:el.value};return l},false))}));
  d.querySelectorAll('[data-clx]').forEach(b=>b.onclick=()=>{const i=+b.dataset.clx;setList('checklist',l=>{l.splice(i,1);return l},true)});
  $('#lkAdd').onclick=()=>{const u=$('#lkUrl').value.trim();if(!u){$('#lkUrl').focus();return}const url=/^[a-z]+:\/\//i.test(u)?u:'https://'+u;setList('links',l=>[...l,{url,label:$('#lkLabel').value.trim()}],true)};
  d.querySelectorAll('[data-lkx]').forEach(b=>b.onclick=()=>{const i=+b.dataset.lkx;setList('links',l=>{l.splice(i,1);return l},true)})}
function useTemplate(tp,title,date){
  const pid=newId('projects');const p={id:pid,title:title||tp.title,area:tp.area||'',status:'active',targetDate:date,summary:tp.summary||'',log:[{d:today(),t:'Created from the '+tp.title+' template.'}],templateId:tp.id,createdAt:nowStamp()};
  S.projects.push(p);saveItem('projects',p);
  for(const it of tp.items||[]){const t={id:newId('tasks'),title:it.title,area:it.area||tp.area||'',projectId:pid,due:it.offset==null||it.offset===''?null:addDays(date,+it.offset),status:'todo',waitingOn:'',notes:it.notes||'',owner:it.owner||'',group:it.group||'',checklist:(it.checklist||[]).map(c=>({t:c.t,done:false})),links:(it.links||[]).map(l=>({url:l.url,label:l.label||''})),createdAt:nowStamp(),source:'template'};S.tasks.push(t);saveItem('tasks',t)}
  const rv={id:newId('tasks'),title:`Review the ${tp.title} template: what should change next time?`,area:tp.area||'',projectId:pid,due:addDays(date,7),status:'todo',waitingOn:'',notes:'Edit this project\'s tasks to match what really happened, then open the project and choose Update template.',templateId:tp.id,createdAt:nowStamp(),source:'template'};S.tasks.push(rv);saveItem('tasks',rv);
  return p}
function projToTemplate(p){const ts=S.tasks.filter(t=>t.projectId===p.id&&!t.templateId);
  const tid=p.templateId&&S.templates.some(x=>x.id===p.templateId)?p.templateId:newId('templates');
  const old=S.templates.find(x=>x.id===tid);
  const tp={id:tid,title:old?.title||p.title.replace(/\s*\b(19|20)\d\d\b\s*/g,' ').trim(),area:p.area||'',summary:p.summary||'',items:ts.map(t=>{const o=(old?.items||[]).find(x=>x.title===t.title);const it={key:o?.key||newKey(),title:t.title,offset:t.due&&p.targetDate?daysBetween(p.targetDate,t.due):null,group:t.group||'',notes:t.notes||'',owner:t.owner||'',area:t.area&&t.area!==p.area?t.area:'',checklist:(t.checklist||[]).map(c=>({t:c.t})),links:(t.links||[]).map(l=>({url:l.url,label:l.label||''}))};if(o?.fromTT){it.fromTT=o.fromTT;it.fromTTAt=o.fromTTAt||''}return it}).sort((a,b)=>(a.offset??9999)-(b.offset??9999)),sourceProjectId:p.id,groupOrder:old?.groupOrder||[],createdAt:old?.createdAt||nowStamp()};
  const i=S.templates.findIndex(x=>x.id===tid);if(i<0)S.templates.push(tp);else S.templates[i]=tp;saveItem('templates',tp);
  if(p.templateId!==tid){p.templateId=tid;saveItem('projects',p)}
  toast(`${old?'Updated':'Saved'} template: ${tp.items.length} steps.`)}
const offTxt=o=>o==null||o===''?'No date':o===0?'Event day':o<0?`${-o} days before`:`${o} days after`;

/* ---------- partners: model ---------- */
const PAUD={
 industry:{label:'Industry',one:'Industry partner',kinds:['Employer','Design studio / agency','Manufacturer','Professional organization','Other']},
 community:{label:'Community',one:'Community partner',kinds:['Nonprofit','Community organization','Local government','School / K–12','Other']},
 alumni:{label:'Alumni',one:'Alum',kinds:['Working in industry','Freelance / independent','Graduate study','Other']},
 collab:{label:'Collaborators',one:'Collaborator',kinds:['Campus unit','Faculty / researcher','Artist / freelancer','Other institution','Other']}};
const PSTAGES=['Partner','Engaged','Prospect','Dormant'];
const PSO={Partner:0,Engaged:1,Prospect:2,Dormant:3};
let TOUCHK=['Email','Call','Meeting','Studio visit','Campus visit','Portfolio review','Career fair','Guest critique','Guest lecture','Mentoring','Sponsored project','Community project','Event','Gift / donation','Thank-you','Thank-you gift','Other'];
const GIFTK='Thank-you gift',THANKK='Thank-you';
/* thank-yous: tasks with card:true and no cardSentAt are the handwritten-card queue, oldest first */
const cardKey=t=>t.doneAt||t.due||(t.createdAt||'').slice(0,10)||'9999';
const giftTxt=g=>['Gift: '+(g.item||'unnamed'),g.cost!=null?'$'+Number(g.cost).toFixed(2):'',g.fund?'from '+g.fund:'',g.approvedBy?'approved by '+g.approvedBy:''].filter(Boolean).join(' · ');
const cardQueue=()=>S.tasks.filter(t=>t.card&&!t.cardSentAt).sort((a,b)=>cardKey(a).localeCompare(cardKey(b))||byTitle(a,b));
const isThankTask=t=>!!(t&&(t.card||/\bthank/i.test(t.title||'')));
const AREA_OF={industry:'industry',community:'industry',alumni:'alumni',collab:'admin'};
const audOf=o=>PAUD[o.audience]?o.audience:o.kind==='Nonprofit'?'community':o.kind==='Alumni'?'alumni':'industry';
const partner=id=>id?S.partners.find(p=>p.id===id):null;
const LOCS=['Chicago area','Champaign-Urbana area','Elsewhere in Illinois','Midwest','Elsewhere in US','International','Location not set'];
const CU_AREA=/champaign|urbana|savoy|mahomet|rantoul|tolono|st\.? joseph|sidney|fisher|homer|philo|thomasboro|ogden|monticello|paxton/i;
const DOWNSTATE=/peoria|moline|sterling|bloomington|normal|springfield|caseyville|anna,|rockford|decatur|danville|carbondale/i;
const MIDWEST=new Set(['WI','MI','IN','OH','MN','IA','MO','KS','NE','ND','SD']);
const INTL=/germany|france|\buk\b|united kingdom|sweden|denmark|italy|netherlands|austria|belgium|canada|quebec|ontario|china|japan|switzerland|spain|^global/i;
const MW_NAMES=/wisconsin|michigan|indiana|ohio|minnesota|iowa|missouri|kansas|nebraska|dakota/i;
function regionOf(o){const c=(o.city||'').trim();if(!c)return'Location not set';if(/chicago/i.test(c))return'Chicago area';
  const m=c.match(/,\s*([A-Z]{2})\b/);if(m&&m[1]!=='UK'){const st=m[1];if(st==='IL')return CU_AREA.test(c)?'Champaign-Urbana area':DOWNSTATE.test(c)?'Elsewhere in Illinois':'Chicago area';return MIDWEST.has(st)?'Midwest':'Elsewhere in US'}
  if(INTL.test(c))return'International';if(/illinois/i.test(c))return'Elsewhere in Illinois';if(MW_NAMES.test(c))return'Midwest';return'Elsewhere in US'}
function lastTouchMap(){const m={};for(const t of S.touches)if(t.partnerId&&(!m[t.partnerId]||t.date>m[t.partnerId]))m[t.partnerId]=t.date;return m}
/* alumni have their own status; records without alumStatus map from the org stage they were imported with */
const ASTAGES={new:'Not contacted',touch:'In touch',helps:'Helps out',lost:'Lost touch'};
const ASO={helps:0,touch:1,new:2,lost:3};
const ACOL={new:'neutral',touch:'green',helps:'blue',lost:'neutral'};
const alumStatus=p=>ASTAGES[p.alumStatus]?p.alumStatus:({Partner:'helps',Engaged:'touch',Dormant:'lost'}[p.stage]||'new');
const isAlum=p=>audOf(p)==='alumni';
const isActiveP=p=>isAlum(p)?['helps','touch'].includes(alumStatus(p)):(p.stage==='Partner'||p.stage==='Engaged');
const isQuiet=(p,lt)=>isActiveP(p)&&(!lt[p.id]||daysBetween(lt[p.id],today())>=90);
const aChip=p=>{const k=alumStatus(p);return `<span class="chip lz c-${ACOL[k]}">${ASTAGES[k]}</span>`};
const decOf=y=>{const n=parseInt(y,10);if(!n)return'';return n<1990?'earlier':String(Math.floor(n/10)*10)+'s'};
function psub(p){if(audOf(p)==='alumni'){const job=[p.title,p.worksAt].filter(Boolean).join(' at ');return [p.classYear?'Class of '+p.classYear:'',job||p.kind,p.city].filter(Boolean).join(' · ')}return [p.kind,p.city].filter(Boolean).join(' · ')}
function relLast(d){if(!d)return'No contact logged';const n=daysBetween(d,today());if(n<=0)return'Last contact today';if(n<60)return`Last contact ${n} days ago`;if(n<730)return`Last contact ${Math.round(n/30.4)} months ago`;return`Last contact ${Math.round(n/365)} years ago`}
function resolvePartner(name){name=(name||'').trim().toLowerCase();if(!name)return null;const ms=S.partners.filter(p=>(p.name||'').toLowerCase()===name);return ms.find(p=>audOf(p)!=='alumni')||ms[0]||null}
let dlSig='';
function refreshLists(){const sig=S.partners.length+':'+S.tasks.length+':'+OWNERS.map(o=>o.name).join('|');if(sig===dlSig)return;dlSig=sig;
  const names=[...new Set(S.partners.map(p=>p.name).filter(Boolean))].sort((a,b)=>a.localeCompare(b));
  $('#partnerNames').innerHTML=names.map(n=>`<option value="${esc(n)}"></option>`).join('');
  $('#orgNames').innerHTML=[...new Set(S.partners.filter(p=>audOf(p)!=='alumni').map(p=>p.name))].sort().map(n=>`<option value="${esc(n)}"></option>`).join('');
  $('#ownerNames').innerHTML=ownerNames().map(n=>`<option value="${esc(n)}"></option>`).join('')}

/* ---------- idea priority and dependencies (meta/guide: ideas.rank, ideas.dependsOn) ---------- */
const RANK_STEP=10;
const hasRank=i=>!!i&&typeof i.rank==='number'&&isFinite(i.rank);
const openIdea=i=>!!i&&i.stage!=='killed';
function ideaCmp(a,b){const x=hasRank(a),y=hasRank(b);if(x&&y)return (a.rank-b.rank)||(a.createdAt||'').localeCompare(b.createdAt||'');if(x)return -1;if(y)return 1;return (b.createdAt||'').localeCompare(a.createdAt||'')}
function rankBetween(lo,hi){if(lo==null&&hi==null)return RANK_STEP;if(lo==null)return hi-RANK_STEP;if(hi==null)return lo+RANK_STEP;return (lo+hi)/2}
function rankedList(ideas){return ideas.filter(i=>openIdea(i)&&i.stage!=='committed'&&hasRank(i)).sort(ideaCmp)}
function depIds(i,ideas){if(!i)return[];const ids=new Set(ideas.map(x=>x.id));return [...new Set(i.dependsOn||[])].filter(d=>d!==i.id&&ids.has(d))}
function makesCycle(ideas,id,dep){if(id===dep)return true;const m=new Map(ideas.map(x=>[x.id,x]));const seen=new Set();const st=[dep];
  while(st.length){const c=st.pop();if(c===id)return true;if(seen.has(c))continue;seen.add(c);for(const d of (m.get(c)?.dependsOn||[]))st.push(d)}return false}
const neededBy=(ideas,id)=>ideas.filter(x=>x.id!==id&&openIdea(x)&&(x.dependsOn||[]).includes(id));
// a dependency is met once its idea is committed and that project is done
function depMet(dep,projects){if(!dep||dep.stage==='killed')return true;if(dep.stage!=='committed')return false;const p=dep.projectId&&projects.find(x=>x.id===dep.projectId);return !p||p.status==='done'}
// ranked ideas sitting above an open idea they depend on (or depending on one that isn't ranked)
function orderProblems(ideas){const L=rankedList(ideas);const pos=new Map(L.map((x,k)=>[x.id,k]));const m=new Map(ideas.map(x=>[x.id,x]));const out=[];
  for(const x of L){const k=pos.get(x.id);for(const d of depIds(x,ideas)){const dd=m.get(d);if(!openIdea(dd)||dd.stage==='committed')continue;const kd=pos.get(d);if(kd==null||kd>k)out.push({id:x.id,dep:d})}}return out}
// moves dependencies up, one at a time, until each idea sits below everything it needs; returns [{id,rank}]
function fixOrder(ideas){const xs=ideas.map(x=>({...x}));const m=new Map(xs.map(x=>[x.id,x]));const moved=new Map();
  for(let n=0;n<xs.length*xs.length+10;n++){const pr=orderProblems(xs);if(!pr.length)break;
    const L=rankedList(xs);const pos=new Map(L.map((x,k)=>[x.id,k]));pr.sort((a,b)=>pos.get(a.id)-pos.get(b.id));
    const {id,dep}=pr[0];const k=pos.get(id);const d=m.get(dep);d.rank=rankBetween(k>0?L[k-1].rank:null,m.get(id).rank);moved.set(dep,d.rank)}
  return [...moved].map(([id,rank])=>({id,rank}))}
