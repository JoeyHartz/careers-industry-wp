/* ---------- views ---------- */
function taskRow(t){
  const p=proj(t.projectId),od=t.due&&t.due<today()&&t.status!=='done';
  const w=t.status==='waiting'?daysBetween(t.waitingSince||today(),today()):0;
  const pk=S.selMode&&!S.inDrawer;const on=S.sel.has(t.id);
  const qe=!S.inDrawer&&!pk;const dg=S.view==='work'&&!S.inDrawer&&!S.q?` draggable="true" data-drag="task:${esc(t.id)}"`:'';
  return `<div class="it${pk&&on?' picked':''}"${dg}>${pk?`<button class="ck pick${on?' on':''}" data-pick="${esc(t.id)}" aria-label="Select" aria-pressed="${on}"><span></span></button>`:`<button class="ck${t.status==='done'?' on':''}" data-done="${esc(t.id)}" aria-label="Mark done"><span></span></button>`}
  <div><button class="t" ${pk?`data-pick="${esc(t.id)}"`:`data-open="task:${esc(t.id)}"`}>${esc(t.title)}</button><div class="meta">
  ${S.view==='work'&&qe?stChip('task',t.status,` data-qe="status:${esc(t.id)}" title="Change status"`):''}${p?(qe?`<button class="chip b" data-qe="projectId:${esc(t.id)}" title="Change project">${esc(p.title)}</button>`:`<span class="chip b">${esc(p.title)}</span>`):''}${partner(t.partnerId)?`<span class="chip p">${esc(partner(t.partnerId).name)}</span>`:''}${qe?`<button class="chip"${aSw(t.area)} data-qe="area:${esc(t.id)}" title="Change area">${esc(aShort(t.area))}</button>`:`<span class="chip"${aSw(t.area)}>${esc(aShort(t.area))}</span>`}${t.repeat&&t.repeat.unit?`<span class="chip rp">${esc(repLbl(t.repeat))}</span>`:''}${t.eventTemplateId?`<span class="chip b">Event ${esc(fmt(t.eventDate))}</span>`:''}${t.group?`<span class="chip">${esc(t.group)}</span>`:''}${t.owner?(qe?`<button class="chip o" data-qe="owner:${esc(t.id)}" title="Change owner">Owner: ${esc(t.owner)}</button>`:`<span class="chip o">Owner: ${esc(t.owner)}</span>`):''}
  ${(t.checklist||[]).length?`<span class="chip">${t.checklist.filter(c=>c.done).length}/${t.checklist.length} done</span>`:''}${(t.links||[]).length?`<span class="chip">${t.links.length} link${t.links.length===1?'':'s'}</span>`:''}
  ${t.status==='waiting'&&t.followUp?`<span class="chip fu${t.followUp<=today()?' r':''}">Follow up ${esc(fmt(t.followUp))}</span>`:''}
  ${t.status==='waiting'?`<span class="chip w">Waiting on ${esc(t.waitingOn||'someone')}${w?` · ${w}d`:''}</span>`:''}
  ${t.status==='doing'&&S.view!=='work'?stChip('task','doing'):''}</div></div>
  ${t.status==='done'||S.inDrawer?`<span class="due">${t.due?esc(fmt(t.due)):''}</span>`:`<button class="due${od?' r':''}${t.due?'':' none'}" data-snz="${esc(t.id)}" aria-label="Change date" title="Change date">${t.due?esc(fmt(t.due)):'Add date'}</button>`}
  ${S.snz===t.id&&!S.inDrawer?snzRow(t):''}</div>`;
}
function nextMon(){const d=new Date(today()+'T12:00:00');const k=(8-d.getDay())%7||7;d.setDate(d.getDate()+k);return iso(d)}
function snzRow(t){const td=today();const opts=[['Today',td],['Tomorrow',addDays(td,1)],['Next Monday',nextMon()],['+1 week',addDays(t.due&&t.due>td?t.due:td,7)]];
  return `<div class="snz">${opts.map(([l,v])=>`<button class="schip" data-snzset="${esc(t.id)}|${v}">${l}</button>`).join('')}<input type="date" data-snzpick="${esc(t.id)}" value="${esc(t.due||'')}" aria-label="Pick a date">${t.due?`<button class="schip" data-snzset="${esc(t.id)}|">No date</button>`:''}</div>`}
const listOf=(arr,emptyTxt)=>arr.length?`<div class="list">${arr.map(taskRow).join('')}</div>`:`<p class="empty">${esc(emptyTxt)}</p>`;
const open=()=>S.tasks.filter(t=>t.status!=='done');
const byDue=(a,b)=>(a.due||'9999').localeCompare(b.due||'9999');

const WF=()=>[['all','All'],...GROUPS.map(g=>[g.id,g.name])];
const inWf=x=>S.wf==='all'||area(x.area)?.g===S.wf;
const inWfP=p=>S.wf==='all'||!!GROUPS.find(g=>g.id===S.wf)?.work;
function cardsBox(){const q=cardQueue();if(!q.length)return'';const fri=new Date(today()+'T12:00:00').getDay()===5;
  return `<h2>Cards to write <span class="ct">${q.length}</span></h2><p class="note">${fri?'Friday: write up to 3 today.':'Write up to 3 on Friday.'} Oldest first.</p><div class="list cards">${q.slice(0,3).map(t=>`<div class="it"><span></span><div><button class="t" data-open="task:${esc(t.id)}">${esc(t.title)}</button><div class="meta">${partner(t.partnerId)?`<span class="chip p">${esc(partner(t.partnerId).name)}</span>`:''}${proj(t.projectId)?`<span class="chip b">${esc(proj(t.projectId).title)}</span>`:''}</div></div><button class="btn sm" data-cardsent="${esc(t.id)}">Card sent</button></div>`).join('')}</div>${q.length>3?`<p class="note">+${q.length-3} more after these.</p>`:''}<div style="height:20px"></div>`}
function weekView(){
  const td=today(),end=addDays(td,6),o=open().filter(inWf);
  const overdue=o.filter(t=>t.due&&t.due<td).sort(byDue);
  const days=[...Array(7)].map((_,i)=>addDays(td,i));


  const pins=(arr,d)=>{const h=arr.map(t=>`<button class="pin${S.selMode&&S.sel.has(t.id)?' picked':''}"${aSw(t.area)} draggable="true" data-drag="task:${esc(t.id)}" ${S.selMode?`data-pick="${esc(t.id)}" aria-pressed="${S.sel.has(t.id)}"`:`data-open="task:${esc(t.id)}"`}>${esc(t.title)}<small>${esc(proj(t.projectId)?.title||partner(t.partnerId)?.name||aShort(t.area))}${t.due&&t.due<td?' · '+esc(fmt(t.due)):''}${t.repeat&&t.repeat.unit?' · \u21BB':''}</small></button>`).join('');return h||'<p class="empty">Clear</p>'};
  let strip=overdue.length?`<button class="day over" data-goover="1" aria-label="${overdue.length} overdue. Go to the list"><h3><span>Overdue</span><b>${overdue.length}</b></h3><span class="note">Listed below</span></button>`:'';
  strip+=days.map((d,i)=>{const due=o.filter(t=>t.due===d||(t.status==='waiting'&&t.followUp&&t.due!==d&&(t.followUp===d||(i===0&&t.followUp<td))));const empty=!due.length;const dt=new Date(d+'T12:00:00');return `<div class="day${i===0?' today':''}${empty?' empty':''}" data-drop="due:${d}"><h3><span>${i===0?'Today':dt.toLocaleDateString('en-US',{weekday:'short'})}</span><b>${dt.getDate()}</b></h3>${empty?'':pins(due,d)}</div>`}).join('');
  const waiting=o.filter(t=>t.status==='waiting').sort((a,b)=>(a.waitingSince||'').localeCompare(b.waitingSince||''));
  const doing=o.filter(t=>t.status==='doing');
  const soonP=S.projects.filter(inWf).filter(p=>p.targetDate&&p.targetDate>=td&&p.targetDate<=addDays(td,90)&&p.status!=='done'&&p.status!=='dropped').sort((a,b)=>a.targetDate.localeCompare(b.targetDate));
  const nextUp=o.filter(t=>t.status!=='doing'&&t.due&&t.due>end&&t.due<=addDays(td,21)).sort(byDue);
  const stale=waiting.filter(t=>t.followUp?t.followUp<=td:daysBetween(t.waitingSince||td,td)>7).length;
  const deleg=o.filter(t=>t.owner).sort(byDue);
  const lt=lastTouchMap();const quiet=S.partners.filter(inWfP).filter(p=>!p.imported&&isQuiet(p,lt)).sort((a,b)=>(lt[a.id]||'').localeCompare(lt[b.id]||'')||(a.name||'').localeCompare(b.name||''));
  const ovShown=S.allOver?overdue:overdue.slice(0,5);
  return `<div class="fchips" role="group" aria-label="Filter">${WF().map(([k,l])=>`<button class="fchip${S.wf===k?' on':''}" data-wf="${esc(k)}" aria-pressed="${S.wf===k}">${l}</button>`).join('')}</div>
  <div class="strip" aria-label="Next seven days">${strip}</div>
  <div class="cols">
   <section class="wk now"><h2 id="ovl" tabindex="-1">Overdue <span class="ct">${overdue.length}</span>${S.selMode&&overdue.length?'<button class="btn sm" data-pickall="overdue" style="margin-left:auto">Select all</button>':''}</h2>${listOf(ovShown,'Nothing overdue.')}${overdue.length>5?`<button class="btn sm" data-allover="1" style="margin-top:8px">${S.allOver?'Show fewer':`Show all ${overdue.length}`}</button>`:''}
   <h2 style="margin-top:24px">Waiting on someone <span class="ct">${waiting.length}</span></h2>${stale?`<p class="warn">${stale} to follow up on now.</p>`:''}${listOf(waiting,'Not waiting on anyone.')}</section>
   <section class="wk go"><h2>Doing <span class="ct">${doing.length}</span></h2>${listOf(doing,'Nothing marked as in progress.')}
   <h2 style="margin-top:24px">Delegated <span class="ct">${deleg.length}</span></h2>${listOf(deleg,'Nothing assigned to others.')}</section>
   <section class="wk ahead">${cardsBox()}<h2>Coming up, weeks 2–3</h2>${listOf(nextUp,'Nothing dated in that window.')}
   <h2 style="margin-top:24px">Project dates, next 90 days</h2>${soonP.length?`<div class="list">${soonP.map(p=>`<div class="it"><span></span><button class="t" data-open="project:${esc(p.id)}">${esc(p.title)}</button><span class="due">${esc(fmt(p.targetDate))}</span></div>`).join('')}</div>`:'<p class="empty">No project dates set.</p>'}
   ${S.partners.length?`<h2 style="margin-top:24px">Partners gone quiet <span class="ct">${quiet.length}</span></h2>${quiet.length?`<div class="list">${quiet.slice(0,5).map(p=>`<div class="it"><span></span><div><button class="t" data-open="partner:${esc(p.id)}">${esc(p.name)}</button><div class="meta">${isAlum(p)?aChip(p):`<span class="chip">${esc(PSL[p.stage]||p.stage)}</span>`}</div></div><span class="due">${esc(relLast(lt[p.id]).replace('Last contact ',''))}</span></div>`).join('')}</div>${quiet.length>5?`<button class="btn sm" data-quietall="1" style="margin-top:8px">See all ${quiet.length}</button>`:''}`:'<p class="empty">Every active partner heard from you in the last 90 days.</p>'}`:''}</section>
  </div>`;
}

function thanksSec(){const y=today().slice(0,4);const ty=S.touches.filter(t=>(t.date||'').slice(0,4)===y&&(t.kind===THANKK||t.kind===GIFTK));if(!ty.length&&!S.tasks.some(t=>t.card))return'';
  const gifts=ty.filter(t=>t.kind===GIFTK);const total=gifts.reduce((a,t)=>a+(t.gift&&t.gift.cost?Number(t.gift.cost):0),0);const ppl=new Set(ty.map(t=>t.partnerId)).size;const cs=S.tasks.filter(t=>t.card&&(t.cardSentAt||'').slice(0,4)===y).length;
  return `<section><h2>Thank-yous in ${y}</h2><div class="kv"><span>Thank-you touchpoints</span><span class="v">${ty.length-gifts.length}</span></div><div class="kv"><span>Gifts</span><span class="v">${gifts.length}${total?' · $'+total.toFixed(2):''}</span></div><div class="kv"><span>Partners thanked</span><span class="v">${ppl}</span></div><div class="kv"><span>Handwritten cards sent</span><span class="v">${cs}</span></div><p class="note">${cardQueue().length} card${cardQueue().length===1?'':'s'} waiting to be written.</p></section>`}
function ideaPos(){const m=new Map();rankedList(S.ideas).forEach((x,k)=>m.set(x.id,k+1));return m}
function depChips(i,pos,probs){const m=new Map(S.ideas.map(x=>[x.id,x]));const bad=new Set(probs.filter(p=>p.id===i.id).map(p=>p.dep));
  return depIds(i,S.ideas).map(d=>{const x=m.get(d);if(depMet(x,S.projects))return'';return `<button class="chip${bad.has(d)?' w':''}" data-open="idea:${esc(d)}" title="${bad.has(d)?'Ranked below this idea':'Needs this first'}">Needs: ${esc(x.title)}${pos.get(d)?` (#${pos.get(d)})`:''}</button>`}).join('')}
function ideasView(){
  const mode=S.ideaMode==='rank'?'rank':'board';const pos=ideaPos();const probs=orderProblems(S.ideas);
  const killed=S.ideas.filter(i=>i.stage==='killed');
  const top=`<div class="filters"><div class="fchips" role="group" aria-label="Ideas layout" style="margin:0"><button class="fchip${mode==='board'?' on':''}" data-imode="board" aria-pressed="${mode==='board'}">Board</button><button class="fchip${mode==='rank'?' on':''}" data-imode="rank" aria-pressed="${mode==='rank'}">Priority</button></div>
   ${probs.length?`<button class="btn sm" data-ifix="1" title="Move ideas below what they depend on">Fix order (${probs.length})</button>`:''}
   <span class="note">${mode==='rank'?'Drag or use the arrows to reorder. An idea should sit below the ideas it needs.':'Parked → Exploring (grill it) → Committed (becomes a project). Killed ideas stay searchable.'}</span>
   <button class="btn sm" id="tKilled">${S.showKilled?'Hide':'Show'} killed (${killed.length})</button></div>`;
  const killedHtml=S.showKilled?`<h2 style="margin-top:24px">Killed</h2><div class="list">${killed.map(i=>`<div class="it"><span></span><div><button class="t" data-open="idea:${esc(i.id)}">${esc(i.title)}</button><div class="meta"><span class="chip">${esc(i.killReason||'No reason given')}</span></div></div><button class="btn sm" data-stage="${esc(i.id)}:parked">Revive</button></div>`).join('')||'<p class="empty">None.</p>'}</div>`:'';
  if(mode==='rank'){
    const fa=S.ideaArea||'';const inA=i=>!fa||i.area===fa;
    const L=rankedList(S.ideas).filter(inA);const un=S.ideas.filter(i=>openIdea(i)&&i.stage!=='committed'&&!hasRank(i)&&inA(i)).sort(ideaCmp);
    const row=(i,k)=>{const nb=neededBy(S.ideas,i.id).length;return `<div class="it irow" draggable="true" data-drag="idea:${esc(i.id)}" data-drop="rank:${esc(i.id)}"><span class="pos">${pos.get(i.id)}</span>
      <div><button class="t" data-open="idea:${esc(i.id)}">${esc(i.title)}</button><div class="meta"><span class="chip"${aSw(i.area)}>${esc(aShort(i.area))}</span>${i.stage!=='parked'?`<span class="chip b">${IS[i.stage]}</span>`:''}${depChips(i,pos,probs)}${nb?`<span class="chip">Unlocks ${nb}</span>`:''}</div></div>
      <div class="row" style="gap:4px;flex-wrap:nowrap"><button class="btn sm" data-rk="${esc(i.id)}:up" aria-label="Move ${esc(i.title)} up"${k===0?' disabled':''}>↑</button><button class="btn sm" data-rk="${esc(i.id)}:down" aria-label="Move ${esc(i.title)} down"${k===L.length-1?' disabled':''}>↓</button></div></div>`};
    return top+`<div class="filters"><label class="note" for="iArea">Area</label><select id="iArea"><option value="">All areas</option>${AREAS.filter(a=>!a.archived).map(a=>`<option value="${esc(a.id)}"${a.id===fa?' selected':''}>${esc(a.name)}</option>`).join('')}</select><span class="note">${L.length} ranked${un.length?`, ${un.length} not ranked`:''}</span></div>
     <div class="list prio" data-drop="rankend:">${L.map(row).join('')||'<p class="empty">Nothing ranked yet. Add ideas from the list below.</p>'}</div>
     ${un.length?`<h2 style="margin-top:24px">Not ranked <span class="ct">${un.length}</span></h2><div class="list">${un.map(i=>`<div class="it"><span></span><div><button class="t" data-open="idea:${esc(i.id)}">${esc(i.title)}</button><div class="meta"><span class="chip"${aSw(i.area)}>${esc(aShort(i.area))}</span>${depChips(i,pos,probs)}</div></div><button class="btn sm" data-rk="${esc(i.id)}:end">Rank last</button></div>`).join('')}</div>`:''}${killedHtml}`}
  const lane=st=>{const a=S.ideas.filter(i=>i.stage===st).sort(ideaCmp);
   return `<div class="lane" data-drop="stage:${st}"><h2>${IS[st]} <span class="ct">${a.length}</span></h2>${a.map(i=>ideaCard(i,pos,probs)).join('')||`<p class="empty">${st==='parked'?'Park ideas from any chat, or capture one above.':'None yet.'}</p>`}</div>`};
  return top+`<div class="board" style="grid-template-columns:repeat(3,minmax(240px,1fr))">${['parked','exploring','committed'].map(lane).join('')}</div>${killedHtml}`;
}
function setRanks(changes,msg){const before=changes.map(c=>{const i=S.ideas.find(x=>x.id===c.id);return {id:c.id,rank:hasRank(i)?i.rank:null}});
  const apply=list=>{for(const c of list){const i=S.ideas.find(x=>x.id===c.id);if(!i)continue;i.rank=c.rank;saveItem('ideas',i)}render();if(S.open&&S.open.kind==='idea')drawRender()};
  apply(changes);if(msg)toast(msg,()=>apply(before))}
function moveIdea(id,how,target){const L=rankedList(S.ideas);const i=S.ideas.find(x=>x.id===id);if(!i)return;const F=L.filter(x=>x.id!==id);
  const at=k=>setRanks([{id,rank:rankBetween(k>0?F[k-1].rank:null,k<F.length?F[k].rank:null)}],how==='up'||how==='down'?'':`Moved to #${k+1}`);
  if(how==='up'||how==='down'){const fa=S.view==='ideas'&&S.ideaMode==='rank'?S.ideaArea:'';const V=fa?L.filter(x=>x.area===fa):L;const k=V.findIndex(x=>x.id===id);const j=how==='up'?k-1:k+1;if(k<0||j<0||j>=V.length)return;
    const oi=F.findIndex(x=>x.id===V[j].id);at(how==='up'?oi:oi+1);return}
  if(how==='before'){const oi=F.findIndex(x=>x.id===target);if(oi>=0)at(oi);return}
  if(how==='end'){at(F.length);return}
  if(how==='top'){at(0);return}
  if(how==='unrank'){setRanks([{id,rank:null}],'Removed from the ranking')}}
function fixIdeaOrder(){const ch=fixOrder(S.ideas);if(!ch.length){toast('The order already respects every dependency.');return}setRanks(ch,`Moved ${ch.length} idea${ch.length===1?'':'s'} above the ideas that need ${ch.length===1?'it':'them'}`)}
function commitIdea(i){const p={id:newId('projects'),title:i.title,area:i.area,status:'planning',targetDate:null,summary:i.summary||'',log:[{d:today(),t:'Committed from idea.'}],ideaId:i.id,createdAt:nowStamp()};S.projects.push(p);saveItem('projects',p);i.stage='committed';i.projectId=p.id;i.stageAt=nowStamp();saveItem('ideas',i);render();openDrawer('project',p.id)}
function ideaCard(i,pos=ideaPos(),probs=orderProblems(S.ideas)){
  const age=i.createdAt?daysBetween(i.createdAt.slice(0,10),today()):0;
  return `<div class="card" draggable="true" data-drag="idea:${esc(i.id)}"><button class="t" data-open="idea:${esc(i.id)}">${esc(i.title)}</button>${i.summary?`<p>${esc(i.summary)}</p>`:''}
  <div class="meta" style="margin-top:6px">${pos.get(i.id)?`<span class="chip b">#${pos.get(i.id)}</span>`:''}<span class="chip"${aSw(i.area)}>${esc(aShort(i.area))}</span>${depChips(i,pos,probs)}${i.stage==='parked'&&age>30?`<span class="chip w">Parked ${age}d</span>`:''}${i.projectId&&proj(i.projectId)?`<span class="chip b">${esc(proj(i.projectId).title)}</span>`:''}</div>
  <div class="row acts">${i.stage==='parked'?`<button class="btn sm" data-explore="${esc(i.id)}">Explore</button>`:''}${i.stage!=='committed'?`<button class="btn sm" data-commit="${esc(i.id)}">Commit</button>`:''}<button class="btn sm dan" data-kill="${esc(i.id)}">Kill</button></div>
  ${S.killing===i.id?`<div class="killrow"><input id="killWhy" type="text" placeholder="One line: why not?" aria-label="Reason"><button class="btn sm dan" data-killok="${esc(i.id)}">Kill it</button></div>`:''}</div>`;
}

function importPanel(empty){
  return `<section class="imp"><h2>${empty?'Bring in your partners':'Import partners'}</h2>
  <p class="note">Choose a partner export file (.json). Records with the same id are updated, not duplicated, so importing twice is safe.</p>
  <input type="file" id="impFile" accept=".json,application/json" aria-label="Partner export file"><div id="impOut" style="margin-top:12px"></div></section>`}
function partnersView(){
  if(!S.partnersReady)return '<p class="status">Loading all partners…</p>';
  if(!S.partners.length)return importPanel(true)+(S.loaded.partners?'':'<p class="note" style="margin-top:8px">Still loading partners…</p>');
  const lt=lastTouchMap(),f=S.pf,q=f.q.trim().toLowerCase(),td=today();
  const openBy={};for(const t of S.tasks)if(t.partnerId&&t.status!=='done')(openBy[t.partnerId]=openBy[t.partnerId]||[]).push(t);
  const orgs=S.partners.filter(p=>!isAlum(p));
  const base=orgs.filter(p=>(!f.aud||audOf(p)===f.aud)&&(!f.loc||regionOf(p)===f.loc)&&(!f.prog||(p.disciplines||[]).includes(f.prog)));
  const ST=[['active','Active',p=>p.stage==='Partner'||p.stage==='Engaged'],['Prospect','Prospects',p=>(p.stage||'Prospect')==='Prospect'],['quiet','Quiet 90+ days',p=>isQuiet(p,lt)],['followups','Open tasks',p=>!!openBy[p.id]],['Dormant','Dormant',p=>p.stage==='Dormant'],['all','All',()=>true]];
  const stF=(ST.find(x=>x[0]===f.stage)||ST[0])[2];
  const hay=p=>[p.name,p.city,p.notes,p.kind,p.email,...S.contacts.filter(c=>c.partnerId===p.id).map(c=>c.name+' '+(c.title||''))].join(' ').toLowerCase();
  const rows=(q?base.filter(p=>hay(p).includes(q)):base.filter(stF)).sort((a,b)=>(PSO[a.stage]??9)-(PSO[b.stage]??9)||(a.name||'').localeCompare(b.name||''));
  const shown=rows.slice(0,f.n);const auds=Object.entries(PAUD).filter(([k])=>k!=='alumni');
  return `<div class="ptop"><div class="seg pseg${q?' muted':''}" role="group" aria-label="Status">${ST.map(([k,l,fn])=>`<button data-pst="${k}" class="${f.stage===k&&!q?'on':''}" aria-pressed="${f.stage===k&&!q}">${l} <span class="ct">${base.filter(fn).length}</span></button>`).join('')}</div>
   <button class="btn tonal" data-newp="1">New partner</button></div>
  <div class="pfil"><input id="pq" type="search" placeholder="Search every partner and contact" value="${esc(f.q)}" aria-label="Search partners">
   <div class="fchips" style="margin:0">${[['','All types'],...auds.map(([k,v])=>[k,v.label])].map(([k,l])=>`<button class="fchip${f.aud===k?' on':''}" data-paud="${k}">${esc(l)}</button>`).join('')}</div>
   <select id="pLoc" aria-label="Location"><option value="">Anywhere</option>${LOCS.map(x=>`<option${f.loc===x?' selected':''}>${x}</option>`).join('')}</select>
   <select id="pProg" aria-label="Program"><option value="">ID and GD</option><option value="ID"${f.prog==='ID'?' selected':''}>Industrial Design</option><option value="GD"${f.prog==='GD'?' selected':''}>Graphic Design</option></select></div>
  <p class="note pcount">${q?`${rows.length} match${rows.length===1?'':'es'} for “${esc(f.q.trim())}” across every status`:`${rows.length} of ${orgs.length} organizations`}</p>
  <div class="list plist">${shown.map(p=>{const a=audOf(p),ot=openBy[p.id]||[],nx=ot.filter(t=>t.due).sort(byDue)[0];
    const tags=[`<span class="chip">${esc(PAUD[a].one)}</span>`,stChip('partner',p.stage||'Prospect'),...(p.disciplines||[]).map(d=>`<span class="chip">${d}</span>`)];
    if(p.imported)tags.push('<span class="chip w">Unverified</span>');if(isQuiet(p,lt))tags.push('<span class="chip r">90+ days quiet</span>');
    return `<div class="prow${p.stage==='Dormant'?' dim':''}"><div><button class="t" data-open="partner:${esc(p.id)}">${esc(p.name)}</button>${psub(p)?`<div class="sub">${esc(psub(p))}</div>`:''}<div class="meta">${tags.join('')}</div></div>
    <div class="side">${ot.length?`<b>${ot.length} open task${ot.length===1?'':'s'}</b>`:''}${nx?`<span${nx.due<td?' class="od"':''}>Next: ${esc(fmt(nx.due))}</span>`:''}<span>${esc(relLast(lt[p.id]))}</span></div></div>`}).join('')||`<p class="empty">${q?'No partner or contact matches that search.':'No organizations with this status. Try All.'}</p>`}</div>
  ${rows.length>f.n?`<button class="btn" data-pmore="1" style="margin-top:12px">Show ${Math.min(100,rows.length-f.n)} more</button>`:''}
  <details style="margin-top:24px"><summary class="note">Import partners again</summary>${importPanel(false)}</details>`}
function alumniView(){
  if(!S.partnersReady)return '<p class="status">Loading alumni…</p>';
  const lt=lastTouchMap(),f=S.af,q=f.q.trim().toLowerCase();
  const all=S.partners.filter(isAlum);
  if(!all.length)return `<div class="ptop"><p class="empty" style="margin:0">No alumni yet. Add one, or import them from the Partners tab.</p><button class="btn tonal" data-newalum="1">New alum</button></div>`;
  const base=all.filter(p=>(!f.prog||(p.disciplines||[]).includes(f.prog))&&(!f.dec||decOf(p.classYear)===f.dec)&&(!f.loc||regionOf(p)===f.loc));
  const hay=p=>[p.name,p.title,p.worksAt,p.city,p.notes,p.classYear,p.email,p.degree].join(' ').toLowerCase();
  const stOk=p=>!f.st||alumStatus(p)===f.st;
  const rows=base.filter(stOk).filter(p=>!q||hay(p).includes(q));
  const SORTS={name:['Name',(a,b)=>(a.name||'').localeCompare(b.name||'')],newest:['Newest class',(a,b)=>(b.classYear||'').localeCompare(a.classYear||'')||(a.name||'').localeCompare(b.name||'')],oldest:['Oldest class',(a,b)=>(a.classYear||'9999').localeCompare(b.classYear||'9999')||(a.name||'').localeCompare(b.name||'')],contact:['Recent contact',(a,b)=>(lt[b.id]||'').localeCompare(lt[a.id]||'')||(a.name||'').localeCompare(b.name||'')],employer:['Employer',(a,b)=>(a.worksAt||'~').localeCompare(b.worksAt||'~')||(a.name||'').localeCompare(b.name||'')]};
  rows.sort((SORTS[f.sort]||SORTS.name)[1]);
  const decs=[...new Set(all.map(p=>decOf(p.classYear)).filter(Boolean))].sort().reverse();
  const shown=rows.slice(0,f.n);
  const yy=y=>y?`’${String(y).slice(-2)}`:'';
  return `<div class="ptop"><div class="seg" role="group" aria-label="Status"><button data-ast="" class="${!f.st?'on':''}" aria-pressed="${!f.st}">All <span class="ct">${base.length}</span></button>${Object.entries(ASTAGES).map(([k,l])=>`<button data-ast="${k}" class="${f.st===k?'on':''}" aria-pressed="${f.st===k}">${l} <span class="ct">${base.filter(p=>alumStatus(p)===k).length}</span></button>`).join('')}</div>
   <button class="btn tonal" data-newalum="1">New alum</button></div>
  <div class="pfil"><input id="aq" type="search" placeholder="Search name, job title or employer" value="${esc(f.q)}" aria-label="Search alumni">
   <div class="fchips" style="margin:0">${[['','ID and GD'],['ID','ID'],['GD','GD']].map(([k,l])=>`<button class="fchip${f.prog===k?' on':''}" data-aprog="${k}">${l}</button>`).join('')}</div>
   <select id="aDec" aria-label="Class year"><option value="">Any class year</option>${decs.map(d=>`<option value="${d}"${f.dec===d?' selected':''}>${d==='earlier'?'Before 1990':'Class of the '+d}</option>`).join('')}</select>
   <select id="aLoc" aria-label="Location"><option value="">Anywhere</option>${LOCS.map(x=>`<option${f.loc===x?' selected':''}>${x}</option>`).join('')}</select>
   <label class="l">Sort <select id="aSort">${Object.entries(SORTS).map(([k,[l]])=>`<option value="${k}"${f.sort===k?' selected':''}>${l}</option>`).join('')}</select></label></div>
  <p class="note pcount">${rows.length} of ${all.length} alumni</p>
  <div class="alist" role="list">${shown.map(p=>{const job=p.title||p.kind||'';const emp=p.worksAtId&&partner(p.worksAtId);
    return `<div class="arow${alumStatus(p)==='lost'?' dim':''}" role="listitem"><div class="an"><button class="t" data-open="partner:${esc(p.id)}">${esc(p.name)}</button><span class="ay">${esc([(p.disciplines||[]).join(' + '),p.degree,yy(p.classYear)].filter(Boolean).join(' '))}</span></div>
     <div class="aj">${esc(job)}${p.worksAt?`<span class="aw"> at ${emp?`<button class="lnk" data-open="partner:${esc(emp.id)}">${esc(p.worksAt)}</button>`:esc(p.worksAt)}</span>`:''}</div>
     <div class="ac">${esc(p.city||'')}${p.email?`<a class="am" href="mailto:${esc(p.email)}">${esc(p.email)}</a>`:''}</div>
     <div class="as">${aChip(p)}<span class="note">${esc(lt[p.id]?relLast(lt[p.id]).replace('Last contact ',''):p.imported?'Unverified':'')}</span></div></div>`}).join('')||'<p class="empty">No alumni match these filters.</p>'}</div>
  ${rows.length>f.n?`<button class="btn" data-amore="1" style="margin-top:12px">Show ${Math.min(100,rows.length-f.n)} more</button>`:''}`}
let impData=null;
async function readImport(file){const out=$('#impOut');if(!file)return;
  try{const txt=await file.text();const d=JSON.parse(txt);if(!d||!Array.isArray(d.orgs))throw new Error('format');impData=d;
    const nx=d.orgs.filter(o=>o.next||o.due).length;const al=d.orgs.filter(o=>audOf(o)==='alumni').length;
    out.innerHTML=`<p>${d.orgs.length.toLocaleString()} records (${al} alumni), ${(d.contacts||[]).length} contacts, ${(d.touches||[]).length} touchpoints. ${nx} saved next steps become tasks.</p><button class="btn pri" id="impGo">Import ${d.orgs.length.toLocaleString()} records</button>`;
  }catch(e){impData=null;out.innerHTML='<p class="warn">That file isn\'t an export from the old Partner Tracker. Use its "Export for Joey\'s Tracker" button.</p>'}}
const okId=x=>typeof x==='string'&&/^[A-Za-z0-9_\-.~:@+]{1,180}$/.test(x)&&x!=='.'&&x!=='..';
const clean=o=>JSON.parse(JSON.stringify(o));
async function runImport(){const d=impData;if(!d||!db)return;const out=$('#impOut');const jobs=[];const idMap={};
  for(const o of d.orgs){if(!o||typeof o!=='object')continue;const {id,next,due,example,...rest}=o;if(example)continue;const nid=okId(id)?id:newId('partners');idMap[id]=nid;const a=audOf(o);
    const body={...rest,audience:a,name:String(rest.name||'Unnamed').slice(0,200),stage:PSTAGES.includes(rest.stage)?rest.stage:'Prospect'};
    if(a==='alumni'&&(/alumni-|newsletter|listing|linkedin/i.test((o.source||'')+' '+(o.notes||''))))body.imported=true;
    if(/linkedin/i.test((o.source||'')+' '+(o.notes||'')))body.linkedin=true;
    jobs.push(['partners',nid,body]);
    if(next||due)jobs.push(['tasks','t-imp-'+nid.slice(0,150),{title:String(next||('Follow up with '+body.name)).slice(0,200),area:AREA_OF[a],projectId:null,due:/^\d{4}-\d\d-\d\d$/.test(due||'')?due:null,status:'todo',waitingOn:'',notes:'From the old Partner Tracker.',partnerId:nid,createdAt:nowStamp(),source:'partner-import'}])}
  for(const c of d.contacts||[]){if(!c||c.example)continue;const {id,orgId,...rest}=c;jobs.push(['contacts',okId(id)?id:newId('contacts'),{...rest,partnerId:idMap[orgId]||orgId||null}])}
  for(const t of d.touches||[]){if(!t||t.example)continue;const {id,orgId,...rest}=t;jobs.push(['touches',okId(id)?id:newId('touches'),{...rest,partnerId:idMap[orgId]||orgId||null}])}
  for(const j of jobs)if(j[0]==='partners'&&j[2].worksAtId)j[2].worksAtId=idMap[j[2].worksAtId]||j[2].worksAtId;
  let done=0,failed=0;const total=jobs.length;S.importing=true;
  out.innerHTML=`<p id="impMsg">Importing… 0 of ${total}</p><div class="bar big"><i id="impBar" style="width:0%"></i></div>`;
  const one=async j=>{for(let k=0;k<5;k++){try{await db.collection(j[0]).doc(j[1]).set(clean({...j[2],updatedAt:nowStamp()}));return true}catch(e){if(e?.code==='resource_exhausted'||e?.code==='unavailable'){await new Promise(r=>setTimeout(r,800*(k+1)));continue}if(e?.code==='quota_exceeded'){throw e}return false}}return false};
  let i=0;const worker=async()=>{while(i<jobs.length){const j=jobs[i++];const ok=await one(j);ok?done++:failed++;if((done+failed)%10===0||done+failed===total){const m=$('#impMsg'),b=$('#impBar');if(m)m.textContent=`Importing… ${done+failed} of ${total}`;if(b)b.style.width=Math.round((done+failed)/total*100)+'%'}}};
  try{await Promise.all([worker(),worker(),worker(),worker()])}catch(e){S.importing=false;out.innerHTML='<p class="warn">The tracker is full. Nothing more could be imported.</p>';return}
  S.importing=false;impData=null;out.innerHTML=`<p>Imported ${done.toLocaleString()} of ${total.toLocaleString()} items${failed?`. ${failed} failed: run the import again to retry them.`:'.'}</p>`;render();toast(`Imported ${done.toLocaleString()} items`)}
function templatesView(){
  const tps=[...S.templates].sort(byTitle),tts=[...S.taskTemplates].sort(byTitle);
  const trigOf=id=>S.tasks.filter(t=>t.eventTemplateId===id&&t.status!=='done').sort(byDue)[0];
  return `<div class="cols" style="margin-top:0">
  <section><h2>Event templates <span class="ct">${tps.length}</span></h2><p class="note">Each step is a full task dated from the event. Use one to build a project, or have a recurring task remind you when to start planning. Save any project as a template from its page.</p>
  ${tps.length?`<div class="list">${tps.map(t=>{const tr=trigOf(t.id);return `<div class="proj"><div><button class="t" data-open="template:${esc(t.id)}">${esc(t.title)}</button><div class="meta"><span class="chip">${(t.items||[]).length} steps</span><span class="chip"${aSw(t.area)}>${esc(aShort(t.area))}</span>${tr?`<span class="chip rp">Planning starts ${esc(fmt(tr.due))}</span>`:''}</div></div><div><button class="btn sm" data-usetpl="${esc(t.id)}">Use for a new event</button></div>
   ${S.using===t.id?`<div class="useform" style="grid-column:1/-1"><input id="tplTitle" type="text" value="${esc(t.title+' '+(new Date().getFullYear()+1))}" aria-label="New project name"><input id="tplDate" type="date" aria-label="Event date"><button class="btn pri sm" data-tplgo="${esc(t.id)}">Create project</button></div>`:''}</div>`}).join('')}</div>`:'<p class="empty">No event templates yet.</p>'}
  <button class="btn sm" data-newtpl="1" style="margin-top:10px">New event template</button></section>
  <section><h2>Task templates <span class="ct">${tts.length}</span></h2><p class="note">Common tasks with their checklist and links ready. Start a new task from one, or base an event step on one.</p>
  ${tts.length?`<div class="list">${tts.map(t=>`<div class="it"><span></span><div><button class="t" data-open="ttemplate:${esc(t.id)}">${esc(t.title)}</button><div class="meta"><span class="chip"${aSw(t.area)}>${esc(aShort(t.area))}</span>${(t.checklist||[]).length?`<span class="chip">${t.checklist.length} checklist item${t.checklist.length===1?'':'s'}</span>`:''}${t.repeat&&t.repeat.unit?`<span class="chip rp">${esc(repLbl(t.repeat))}</span>`:''}${t.dueIn!=null&&t.dueIn!==''?`<span class="chip">Due in ${esc(t.dueIn)} days</span>`:''}</div></div><button class="btn sm" data-ttuse="${esc(t.id)}">New task</button></div>`).join('')}</div>`:'<p class="empty">No task templates yet.</p>'}
  <button class="btn sm" data-newtt="1" style="margin-top:10px">New task template</button></section></div>`;
}
function insightsView(){
  const td=today(),D=new Date(td+'T12:00:00');const dow=(D.getDay()+6)%7;const wk0=addDays(td,-dow);
  const weeks=[...Array(12)].map((_,i)=>addDays(wk0,-7*(11-i)));
  const done=S.tasks.filter(t=>t.status==='done'&&t.doneAt);
  const perWk=weeks.map(w=>done.filter(t=>t.doneAt>=w&&t.doneAt<addDays(w,7)).length);
  const max=Math.max(1,...perWk);const last4=perWk.slice(-5,-1);const avg4=last4.reduce((a,b)=>a+b,0)/4;
  const d90=done.filter(t=>t.doneAt>=addDays(td,-90));
  const byArea=AREAS.filter(a=>!a.archived||d90.some(t=>t.area===a.id)).map(a=>({a,n:d90.filter(t=>t.area===a.id).length}));const amax=Math.max(1,...byArea.map(x=>x.n));
  const rs=S.tasks.filter(t=>t.repeat&&t.repeat.unit&&t.status!=='done');const onTrack=rs.filter(r=>!r.due||r.due>=td).length;
  const sd={};S.tasks.forEach(t=>{if(t.status==='done'&&t.doneAt>=addDays(td,-90)&&(t.repeat||t.seriesId)){const k=t.seriesId||t.id;sd[k]=(sd[k]||0)+1}});
  const rDone90=rs.map(r=>({r,n:sd[r.seriesId||r.id]||0}));
  const st=['parked','exploring','committed','killed'].map(k=>({k,n:S.ideas.filter(i=>i.stage===k).length}));const imax=Math.max(1,...st.map(x=>x.n));
  const months=[...Array(6)].map((_,i)=>{const m=new Date(D.getFullYear(),D.getMonth()-5+i,1);return iso(m).slice(0,7)});
  const tpm=months.map(m=>S.touches.filter(t=>(t.date||'').slice(0,7)===m).length);const tmax=Math.max(1,...tpm);
  const orgsI=S.partners.filter(p=>!isAlum(p)),alumI=S.partners.filter(isAlum);const stages=PSTAGES.map(x=>({x,l:PSL[x],n:orgsI.filter(p=>(p.stage||'Prospect')===x).length}));const astg=Object.entries(ASTAGES).map(([k,l])=>({k,l,n:alumI.filter(p=>alumStatus(p)===k).length}));const almax=Math.max(1,...astg.map(x=>x.n));const smax=Math.max(1,...stages.map(x=>x.n));
  const thisMonthT=tpm[5];
  const bar=(l,n,mx,c)=>`<div class="hb"><span>${esc(l)}</span><span class="tr"><i class="${c||''}" style="width:${Math.round(n/mx*100)}%"></i></span><span class="v">${n}</span></div>`;
  const workDone=byArea.filter(x=>isWorkA(x.a)).reduce((a,b)=>a+b.n,0);
  return `<div class="istats">
   <div class="istat"><b>${perWk[11]}</b><span>Tasks done this week</span></div>
   <div class="istat"><b>${avg4.toFixed(1)}</b><span>Per week, previous 4 weeks</span></div>
   <div class="istat"><b>${rs.length?Math.round(onTrack/rs.length*100)+'%':'–'}</b><span>Recurring tasks on schedule (${onTrack} of ${rs.length})</span></div>
   <div class="istat"><b>${thisMonthT}</b><span>Partner touchpoints this month</span></div></div>
  <div class="igrid">
   <section><h2>Tasks completed per week</h2><div class="weeks">${perWk.map(n=>`<div class="${n?'':'z'}" style="height:${Math.max(2,Math.round(n/max*100))}%"><span>${n||''}</span></div>`).join('')}</div><div class="wlab">${weeks.map((w,i)=>`<span>${i%2?'':esc(fmt(w))}</span>`).join('')}</div><p class="note">Weeks start Monday. Last 12 weeks.</p></section>
   <section><h2>Work done by job-description area, last 90 days</h2>${byArea.filter(x=>isWorkA(x.a)).map(x=>bar(x.a.name,x.n,amax)).join('')}${byArea.filter(x=>!isWorkA(x.a)).map(x=>bar(x.a.name,x.n,amax,'pu')).join('')}<p class="note">${workDone} work tasks completed. Ask Claude for a review report to turn this into evidence.</p></section>
   <section><h2>Recurring tasks, last 90 days</h2>${rs.length?rDone90.sort((a,b)=>b.n-a.n||byTitle(a.r,b.r)).map(({r,n})=>bar(r.title+(r.due&&r.due<td?' (overdue)':''),n,Math.max(1,...rDone90.map(x=>x.n)),r.due&&r.due<td?'r':'g')).join(''):'<p class="empty">No recurring tasks yet.</p>'}<p class="note">Times each recurring task was finished.</p></section>
   <section><h2>Ideas</h2>${st.map(x=>bar(IS[x.k],x.n,imax,x.k==='killed'?'r':x.k==='committed'?'g':x.k==='exploring'?'a':'')).join('')}<p class="note">${st[2].n+st[3].n?`${st[2].n} committed for every ${st[3].n} killed.`:'Nothing committed or killed yet.'}</p></section>
   <section><h2>Partner touchpoints per month</h2>${months.map((m,i)=>bar(new Date(m+'-15T12:00:00').toLocaleDateString('en-US',{month:'short',year:'numeric'}),tpm[i],tmax,'pu')).join('')}</section>
   ${thanksSec()}
   <section><h2>Partners by stage</h2>${stages.map(x=>bar(x.l,x.n,smax,x.x==='Partner'?'g':x.x==='Dormant'?'r':'')).join('')}<p class="note">${orgsI.filter(p=>p.imported).length} organizations are imported and unverified.</p></section>
   <section><h2>Alumni by status</h2>${astg.map(x=>bar(x.l,x.n,almax,x.k==='helps'?'g':x.k==='lost'?'r':'')).join('')}<p class="note">${alumI.filter(p=>p.imported).length} alumni are imported and unverified.</p></section>
  </div>`}
