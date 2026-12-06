/* ---------- drawer ---------- */
function openDrawer(kind,id){flushSave();if(!S.open||S.open.id!==id){S.editC=null;S.addC=null}closeMenu();if(S.selMode)exitSel();let sk=kind,sid=id;if(kind==='step'){sk='template';sid=id.split('|')[0]}const arr=S[COL[sk]];const cur=arr&&arr.find(x=>x.id===sid);S.snap=kind==='keys'?null:{kind:sk,id:sid,data:cur?JSON.parse(JSON.stringify(cur)):null};S.open={kind,id};S.remoteNote=null;if(kind==='task'||kind==='partner')ensurePartners();if(kind!=='keys'&&kind!=='step')addRecent(kind,id);drawRender();document.body.classList.add('dopen');setTimeout(()=>$('#drawer [data-first]')?.focus(),50)}
function closeDrawer(){flushSave();undoForPanel();S.formBase=null;S.persistFn=null;S.remoteNote=null;if(document.activeElement&&document.activeElement.closest&&document.activeElement.closest('#drawer'))document.activeElement.blur();document.body.classList.remove('dopen');S.open=null;S.tplDraft=null;S.logEdit=null;S.grpEdit=null;S.grpDel=null;render()}
$('#scrim').onclick=closeDrawer;
let saveT=0,pendingSave=null;
function schedule(fn){if(pendingSave&&pendingSave!==fn){const f=pendingSave;pendingSave=null;f()}pendingSave=fn;clearTimeout(saveT);const st=$('#saveSt');if(st)st.textContent='Saving…';saveT=setTimeout(flushSave,600)}
function flushSave(){clearTimeout(saveT);const f=pendingSave;pendingSave=null;if(!f)return;f();const st=$('#saveSt');if(st)st.textContent='All changes saved';const rv=$('#dRevert');if(rv)rv.hidden=false}
function undoForPanel(){const sn=S.snap;if(!sn||!sn.data)return;const col=COL[sn.kind];const cur=S[col]&&S[col].find(y=>y.id===sn.id);if(!cur||!Object.keys(diffFields(nullsOut(strip(sn.data)),nullsOut(strip(cur)))).length)return;
  const before=clone(sn.data),label=`Edited ${cur.title||cur.name||'item'}`;UNDO.push({msg:label,fn:()=>{restoreDoc(col,before)}});if(UNDO.length>30)UNDO.shift();S.snap=null}
function fold(key,title,sum,body,has){const k=S.open.kind+':'+key;const open=S.foldsClosed.has(k)?false:(S.folds.has(k)||!!has);return `<details class="fold" data-fold="${k}"${open?' open':''}><summary><span class="ft">${esc(title)}</span><span class="fsum">${esc(sum||'')}</span></summary><div class="fb">${body}</div></details>`}
$('#drawer').addEventListener('toggle',e=>{const dt=e.target;if(!dt.dataset||!dt.dataset.fold)return;const k=dt.dataset.fold;if(dt.open){S.folds.add(k);S.foldsClosed.delete(k)}else{S.foldsClosed.add(k);S.folds.delete(k)}},true);
function wireAuto(d,fn,sels){S.persistFn=fn;sels.forEach(q=>{const el=d.querySelector(q);if(!el)return;el.addEventListener('input',()=>schedule(fn));el.addEventListener('change',()=>schedule(fn))})}
function revert(){pendingSave=null;clearTimeout(saveT);const sn=S.snap;if(!sn)return;const col=COL[sn.kind];
  if(sn.data){const x=JSON.parse(JSON.stringify(sn.data));const i=S[col].findIndex(y=>y.id===sn.id);if(i<0)S[col].push(x);else S[col][i]=x;saveItem(col,x)}
  else{del(col,sn.id);S[col]=S[col].filter(y=>y.id!==sn.id)}
  S.tplDraft=null;drawRender();render();toast('Changes reverted')}
const logHtml=l=>(l&&l.length)?`<ul class="log">${l.map((e,i)=>({e,i})).reverse().map(({e,i})=>S.logEdit===i?`<li><div><time>${esc(fmt(e.d))}</time><textarea id="logEditTxt">${esc(e.t)}</textarea></div><div class="lb"><button data-logsave="${i}">Save</button><button data-logcancel="1">Cancel</button></div></li>`:`<li><div><time>${esc(fmt(e.d))}</time>${esc(e.t)}</div><div class="lb"><button data-logedit="${i}" aria-label="Edit entry">Edit</button><button data-logdel="${i}" aria-label="Delete entry">Delete</button></div></li>`).join('')}</ul>`:'<p class="empty">No entries yet.</p>';
function wireLog(d,getLog,saveLog){d.querySelectorAll('[data-logedit]').forEach(b=>b.onclick=()=>{S.logEdit=+b.dataset.logedit;drawRender();$('#logEditTxt')?.focus()});d.querySelectorAll('[data-logcancel]').forEach(b=>b.onclick=()=>{S.logEdit=null;drawRender()});d.querySelectorAll('[data-logsave]').forEach(b=>b.onclick=()=>{const l=[...getLog()];const i=+b.dataset.logsave;l[i]={...l[i],t:$('#logEditTxt').value.trim()};S.logEdit=null;saveLog(l)});d.querySelectorAll('[data-logdel]').forEach(b=>b.onclick=()=>{const l=[...getLog()];const i=+b.dataset.logdel;const old=l[i];l.splice(i,1);S.logEdit=null;saveLog(l);toast('Deleted entry',()=>{const r=[...getLog()];r.splice(i,0,old);saveLog(r)})})}
function drawRender(){S.inDrawer=true;try{drawRender0()}finally{S.inDrawer=false}}
function drawRender0(){
  const d=$('#drawer');if(!S.open)return;const {kind,id}=S.open;
  {const fc=kind==='step'?'templates':COL[kind],fid=kind==='step'?id.split('|')[0]:id;const cur=fc&&S[fc]&&S[fc].find(x=>x.id===fid);S.formBase=cur?{col:fc,id:fid,data:nullsOut(strip(cur))}:null;S.persistFn=null}
  const exists=kind==='step'||(kind!=='keys'&&S[COL[kind]]?.some(x=>x.id===id));
  const head=t=>`<div class="dhead"><span class="note">${t}</span><span class="note" id="saveSt">${kind==='keys'?'':exists?'Changes save automatically':'Start typing to create it'}</span><button class="btn sm" id="dRevert" hidden>Revert</button><button class="btn" id="dClose" aria-label="Close"><span class="ms" aria-hidden="true">close</span><span class="noicon" aria-hidden="true">✕</span></button></div>`;
  if(kind==='task'){
    const t=S.tasks.find(x=>x.id===id)||{id,title:'',area:S.newTaskPartner?AREA_OF[audOf(partner(S.newTaskPartner)||{})]:'',projectId:'',due:'',status:'todo',waitingOn:'',notes:'',partnerId:S.newTaskPartner||null};S.newTaskPartner=null;if(S.presetFor&&S.presetFor.id===id&&!S.tasks.some(x=>x.id===id))Object.assign(t,S.presetFor.data);
    const etp=t.eventTemplateId&&S.templates.find(x=>x.id===t.eventTemplateId);
    d.innerHTML=head('Task')+`${!exists&&S.taskTemplates.length?`<div class="f"><label for="fTT">Start from a task template</label><select id="fTT"><option value="">Blank task</option>${ttOpts('')}</select></div>`:''}<div class="f"><label for="fTitle">Task</label><input id="fTitle" data-first value="${esc(t.title)}"></div>
    <div class="two"><div class="f"><label for="fStatus">Status</label><select id="fStatus">${optsOf(TS,t.status)}</select></div><div class="f"><label for="fDue">Due</label><input id="fDue" type="date" value="${esc(t.due||'')}"></div></div>
    ${etp&&exists&&t.status!=='done'?`<div class="evbox"><p><b>Plan ${esc(etp.title)}.</b> Confirm the event date and the project is built from the template, with every step dated.</p><div class="useform" style="margin:0"><input id="evTitle" value="${esc(etp.title+' '+(t.eventDate||'').slice(0,4))}" aria-label="Project name"><input id="evConfirm" type="date" value="${esc(t.eventDate||'')}" aria-label="Event date"><button class="btn pri sm" id="evGo">Create the project</button></div><p class="note">${t.repeat&&t.repeat.unit?'This task is then marked done and the next reminder is set.':'This task is then marked done.'}</p></div>`:''}
    <div class="two" id="wWrap"${t.status==='waiting'?'':' hidden'}><div class="f"><label for="fWait">Waiting on (who)</label><input id="fWait" value="${esc(t.waitingOn||'')}" placeholder="e.g. Philips recruiter"></div><div class="f"><label for="fFollow">Follow up on</label><input id="fFollow" type="date" value="${esc(t.followUp||'')}"></div></div>
    <div class="two"><div class="f"><label for="fArea">Area</label><select id="fArea">${areaOpts(t.area)}</select></div><div class="f"><label for="fProj">Project</label><select id="fProj">${projOpts(t.projectId)}</select></div></div>
    ${fold('people','People',[partner(t.partnerId)?'Partner: '+partner(t.partnerId).name:'',t.owner?'Owner: '+t.owner:''].filter(Boolean).join(' · ')||'No partner or owner',`<div class="two"><div class="f"><label for="fPartner">Partner</label><input id="fPartner" list="partnerNames" value="${esc(partner(t.partnerId)?.name||'')}" placeholder="Type a partner's name" autocomplete="off"><span class="phint" id="pHint"></span>${partner(t.partnerId)?`<button class="btn sm" data-open="partner:${esc(t.partnerId)}" style="justify-self:start">Open ${esc(partner(t.partnerId).name)}</button>`:''}</div><div class="f"><label for="fOwner">Owner</label><input id="fOwner" list="ownerNames" value="${esc(t.owner||'')}" placeholder="You" autocomplete="off"></div></div>`,t.partnerId||t.owner)}
    ${isThankTask(t)?`<div class="checks cardrow" id="cardRow"><label><input type="checkbox" id="fCard"${t.card?' checked':''}>Send a handwritten card too</label>${t.card?`<label><input type="checkbox" id="fCardSent"${t.cardSentAt?' checked':''}>Card sent${t.cardSentAt?' '+esc(fmt(t.cardSentAt)):''}</label>`:''}</div>`:''}
    ${fold('notes','Notes',(t.notes||'').split('\n')[0].slice(0,70)||'No notes',`<div class="f"><label for="fNotes" class="sr">Notes</label><textarea id="fNotes">${esc(t.notes||'')}</textarea></div>`,t.notes)}
    ${fold('repeat','Repeat',repLbl(t.repeat)||'Does not repeat',`${repHtml(t.repeat,'r')}${exists&&t.repeat&&t.repeat.unit&&t.status!=='done'?'<button class="btn sm" id="dSkip">Skip this time</button>':''}`,t.repeat&&t.repeat.unit)}
    ${fold('event','Event reminder',etp?`${etp.title}${t.eventDate?', '+fmt(t.eventDate):''}`:'None',`
     <div class="two"><div class="f"><label for="fEvTpl">Reminder to plan an event</label><select id="fEvTpl"><option value="">No event</option>${tplOpts(t.eventTemplateId)}</select></div><div class="f" id="evWrap"${t.eventTemplateId?'':' hidden'}><label for="fEvDate">Event date</label><input id="fEvDate" type="date" value="${esc(t.eventDate||'')}"></div></div>
     <p class="note" style="margin-top:-6px">The due date is set from the event date, as early as the template's first step.</p>`,t.eventTemplateId)}
    ${fold('checklist','Checklist',(t.checklist||[]).length?`${t.checklist.filter(c=>c.done).length} of ${t.checklist.length} done`:'Empty',`<div id="clList">${(t.checklist||[]).map((c,i)=>`<div class="cl${c.done?' done':''}"><input type="checkbox" data-cli="${i}"${c.done?' checked':''} aria-label="Done"><input type="text" data-clt="${i}" value="${esc(c.t)}" aria-label="Checklist item"><button class="btn sm" data-clx="${i}" aria-label="Remove item">✕</button></div>`).join('')}</div><div class="addrow"><input id="clNew" placeholder="Add an item and press Enter" aria-label="New checklist item"></div>`,(t.checklist||[]).length)}
    ${fold('links','Links',(t.links||[]).length?`${t.links.length} link${t.links.length===1?'':'s'}`:'None',`${(t.links||[]).map((l,i)=>`<div class="lk">${/^https?:\/\//i.test(l.url||'')?`<a href="${esc(l.url)}">${esc(l.label||l.url)}</a>`:`<span>${esc(l.label||l.url)}</span>`}<button class="btn sm" data-lkx="${i}" aria-label="Remove link">✕</button></div>`).join('')}<div class="addrow"><input id="lkUrl" type="url" placeholder="Paste a link (Drive, OneDrive, website)" aria-label="Link"><input id="lkLabel" placeholder="Label (optional)" aria-label="Link label"><button class="btn sm" id="lkAdd">Add link</button></div>`,(t.links||[]).length)}
    <div class="row" style="margin-top:16px"><button class="btn dan" id="dDel"${exists?'':' hidden'}>Delete</button></div>${t.source&&t.source.startsWith('https://')?`<p class="note">Moved from <a href="${esc(t.source)}">Notion</a></p>`:''}`;
    $('#fStatus').addEventListener('change',e=>{$('#wWrap').hidden=e.target.value!=='waiting'});
    $('#fProj').onchange=e=>{const p=proj(e.target.value);if(p&&!$('#fArea').value)$('#fArea').value=p.area||''};
    const persist=()=>{const title=$('#fTitle').value.trim();const cur=S.tasks.find(y=>y.id===id);if(!cur&&!title)return;const base=cur||t;
      const pv=$('#fPartner').value.trim(),pm=resolvePartner(pv);$('#pHint').textContent=pv&&!pm?'No partner with that name yet.':'';
      const x={...base,title:title||'Untitled task',due:$('#fDue').value||null,area:$('#fArea').value,projectId:$('#fProj').value||null,waitingOn:$('#fWait').value.trim(),followUp:$('#fFollow').value||null,partnerId:pm?pm.id:(pv?base.partnerId||null:null),owner:$('#fOwner').value.trim(),notes:$('#fNotes').value};
      if(pm&&!x.area)x.area=AREA_OF[audOf(pm)];if(pm&&x.status==='waiting'&&!x.waitingOn)x.waitingOn=pm.name;
      x.repeat=readRep('r');x.eventTemplateId=$('#fEvTpl').value||null;x.eventDate=x.eventTemplateId?($('#fEvDate').value||null):null;
      const st=$('#fStatus').value;if(!x.createdAt)x.createdAt=nowStamp();if(!x.status)x.status='todo';let nx=null;
      if(st!==base.status){if(st==='done'){x.status='done';x.doneAt=today();x.waitingSince=null;if(x.repeat&&!x.nextId){x.seriesId=x.seriesId||x.id;nx=spawnNext(x);if(nx)x.nextId=nx.id}}
        else{if(base.status==='done'&&x.nextId){dropTask(x.nextId);x.nextId=null}x.status=st;x.doneAt=null;x.waitingSince=st==='waiting'?(base.waitingSince||today()):null}}
      const i=S.tasks.findIndex(y=>y.id===id);if(i<0)S.tasks.push(x);else S.tasks[i]=x;saveItem('tasks',x);$('#dDel').hidden=false;if(x.owner&&!OWNERS.some(o=>o.name===x.owner)&&document.activeElement?.id!=='fOwner')ensureOwner(x.owner);render();
      if(nx)toast(`Done. Next: ${fmt(nx.due)}`);if(st!==base.status)setTimeout(()=>{if(!pendingSave&&S.open&&S.open.id===id)drawRender()},50)};
    const setCard=patch=>{flushSave();let cur=S.tasks.find(y=>y.id===id);if(!cur){persist();cur=S.tasks.find(y=>y.id===id)}if(!cur){toast('Give the task a title first.');return}const x={...cur,...patch};S.tasks[S.tasks.findIndex(y=>y.id===id)]=x;saveItem('tasks',x);render();drawRender()};
    $('#fCard')&&($('#fCard').onchange=e=>setCard(e.target.checked?{card:true}:{card:false,cardSentAt:null}));
    $('#fCardSent')&&($('#fCardSent').onchange=e=>setCard({cardSentAt:e.target.checked?today():null}));
    wireRep('r');
    const evSync=()=>{const tp=S.templates.find(x=>x.id===$('#fEvTpl').value);$('#evWrap').hidden=!tp;const ed=$('#fEvDate').value;if(tp&&ed){const cur=S.tasks.find(y=>y.id===id)||t;const lead=cur.eventTemplateId===tp.id&&cur.eventDate&&cur.due?daysBetween(cur.eventDate,cur.due):tplLead(tp);$('#fDue').value=addDays(ed,lead)}};
    $('#fEvTpl').addEventListener('change',evSync);$('#fEvDate').addEventListener('change',evSync);
    wireAuto(d,persist,['#fTitle','#fStatus','#fDue','#fWait','#fFollow','#fPartner','#fOwner','#fArea','#fProj','#fNotes','#rRep','#rEvery','#rMonths','#rFrom','#rUntil','#fEvTpl','#fEvDate']);
    $('#fTT')&&($('#fTT').onchange=e=>{const tt=S.taskTemplates.find(x=>x.id===e.target.value);if(!tt)return;pendingSave=null;clearTimeout(saveT);taskFromTT(tt,{id,title:$('#fTitle').value.trim(),projectId:$('#fProj').value||null,area:$('#fArea').value,partnerId:t.partnerId||null,due:$('#fDue').value||null});drawRender();render();toast('Filled in from '+tt.title)});
    $('#dSkip')&&($('#dSkip').onclick=()=>{flushSave();const cur=S.tasks.find(y=>y.id===id);if(cur){skipOcc(cur);drawRender()}});
    $('#evGo')&&($('#evGo').onclick=()=>{flushSave();const cur=S.tasks.find(y=>y.id===id);const tp=cur&&S.templates.find(x=>x.id===cur.eventTemplateId);if(!tp){toast('That event template no longer exists.');return}
      const dt=$('#evConfirm').value;if(!dt){$('#evConfirm').focus();toast('Pick the event date first.');return}
      const lead=leadOf(cur);cur.eventDate=dt;cur.due=addDays(dt,lead);
      const p=useTemplate(tp,$('#evTitle').value.trim()||tp.title+' '+dt.slice(0,4),dt);const nx=markDone(cur);render();openDrawer('project',p.id);
      toast(`Created ${p.title} with ${(tp.items||[]).length+1} tasks.${nx?` Next reminder: ${fmt(nx.due)}.`:''}`)});
    const setList=(k,fn,redraw)=>{flushSave();const cur=S.tasks.find(y=>y.id===id);if(!cur){persist();}const c2=S.tasks.find(y=>y.id===id);if(!c2){toast('Give the task a title first.');return}const x={...c2,[k]:fn([...(c2[k]||[])])};S.tasks[S.tasks.findIndex(y=>y.id===id)]=x;saveItem('tasks',x);render();if(redraw)drawRender()};
    $('#clNew').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();const v=e.target.value.trim();if(!v)return;setList('checklist',l=>[...l,{t:v,done:false}],true);setTimeout(()=>$('#clNew')?.focus(),20)}});
    d.querySelectorAll('[data-cli]').forEach(el=>el.addEventListener('change',()=>{const i=+el.dataset.cli;setList('checklist',l=>{l[i]={...l[i],done:el.checked};return l},true)}));
    d.querySelectorAll('[data-clt]').forEach(el=>el.addEventListener('input',()=>{const i=+el.dataset.clt;schedule(()=>setList('checklist',l=>{l[i]={...l[i],t:el.value};return l},false))}));
    d.querySelectorAll('[data-clx]').forEach(b=>b.onclick=()=>{const i=+b.dataset.clx;setList('checklist',l=>{l.splice(i,1);return l},true)});
    $('#lkAdd').onclick=()=>{const u=$('#lkUrl').value.trim();if(!u){$('#lkUrl').focus();return}const url=/^[a-z]+:\/\//i.test(u)?u:'https://'+u;setList('links',l=>[...l,{url,label:$('#lkLabel').value.trim()}],true)};
    d.querySelectorAll('[data-lkx]').forEach(b=>b.onclick=()=>{const i=+b.dataset.lkx;setList('links',l=>{l.splice(i,1);return l},true)});
    $('#dDel').onclick=()=>{pendingSave=null;const cur=S.tasks.find(y=>y.id===id);const tid=trashItems(cur?.title,[{col:'tasks',id}]);S.snap=null;closeDrawer();render();trashToast(cur?.title,tid)};
  }
  if(kind==='project'){
    const p=S.projects.find(x=>x.id===id)||{id,title:'',area:S.newArea||'',status:'active',targetDate:'',summary:'',log:[]};
    const ts=S.tasks.filter(t=>t.projectId===id).sort((a,b)=>(a.status==='done')-(b.status==='done')||byDue(a,b));
    d.innerHTML=head('Project')+`<div class="f"><label for="fTitle">Project</label><input id="fTitle" data-first value="${esc(p.title)}"></div>
    <div class="two"><div class="f"><label for="fStatus">Status</label><select id="fStatus">${optsOf(PS,p.status)}</select></div><div class="f"><label for="fDue">Target date</label><input id="fDue" type="date" value="${esc(p.targetDate||'')}"></div></div>
    <div class="f"><label for="fArea">Area</label><select id="fArea">${areaOpts(p.area)}</select></div>
    ${!S.projects.some(x=>x.id===id)&&S.templates.length?`<div class="f"><label for="fTpl">Start from an event template</label><select id="fTpl"><option value="">Blank project</option>${S.templates.map(t=>`<option value="${esc(t.id)}">${esc(t.title)} (${(t.items||[]).length} steps)</option>`).join('')}</select><span class="note" id="tplHint">Set the target date to the event date and every step gets a due date.</span></div>`:''}
    ${fold('summary','Summary',(p.summary||'').slice(0,70)||'No summary',`<div class="f"><textarea id="fNotes" aria-label="Summary" style="min-height:64px">${esc(p.summary||'')}</textarea></div>`,p.summary||!S.projects.some(x=>x.id===id))}
    <div class="row" style="margin-bottom:20px"><button class="btn pri" id="dCreate" hidden>Create from template</button>${sample&&S.projects.some(x=>x.id===id)?'<button class="btn" id="dSum">Where are we?</button>':''}${S.projects.some(x=>x.id===id)&&p.targetDate&&ts.length?`<button class="btn" id="dTpl">${p.templateId&&S.templates.some(x=>x.id===p.templateId)?'Update template':'Save as template'}</button>`:''}<button class="btn dan" id="dDel"${exists?'':' hidden'}>Delete</button></div>
    <div id="sumOut"></div>
    ${fold('tasks','Tasks',`${ts.filter(t=>t.status!=='done').length} open of ${ts.length}`,`<div class="row" style="margin-bottom:8px"><input id="nt" type="text" placeholder="Add a task" aria-label="New task" style="flex:1;min-height:44px;border:1px solid var(--line);border-radius:8px;padding:0 10px;background:var(--bg)"><button class="btn sm" id="ntAdd">Add</button></div>
    ${listOf(ts,'No tasks yet.')}`,!S.foldsClosed.has('project:tasks'))}
    ${fold('log','Log',(p.log||[]).length?`${p.log.length} entr${p.log.length===1?'y':'ies'}, latest ${fmt(p.log[p.log.length-1].d)}`:'Empty',`<div class="f"><textarea id="logIn" placeholder="Dump anything: meeting scraps, decisions, who said what."></textarea></div><button class="btn sm" id="logAdd" style="margin-bottom:12px">Add to log</button>${logHtml(p.log)}`,(p.log||[]).length)}
    ${p.source&&p.source.startsWith('https://')?`<p class="note">Moved from <a href="${esc(p.source)}">Notion</a></p>`:''}`;
    const collect=()=>({...(S.projects.find(y=>y.id===id)||p),title:$('#fTitle').value.trim()||'Untitled project',status:$('#fStatus').value,targetDate:$('#fDue').value||null,area:$('#fArea').value,summary:$('#fNotes').value,createdAt:p.createdAt||nowStamp()});
    const commit=x=>{const i=S.projects.findIndex(y=>y.id===id);if(i<0)S.projects.push(x);else S.projects[i]=x;saveItem('projects',x)};
    $('#fTpl')&&($('#fTpl').onchange=e=>{const tp=S.templates.find(t=>t.id===e.target.value);if(!tp)return;if(!$('#fTitle').value.trim()||$('#fTitle').dataset.auto){const y=$('#fDue').value?$('#fDue').value.slice(0,4):String(new Date().getFullYear()+1);$('#fTitle').value=tp.title+' '+y;$('#fTitle').dataset.auto='1'};$('#fDue').oninput=()=>{if($('#fTitle').dataset.auto&&$('#fDue').value)$('#fTitle').value=tp.title+' '+$('#fDue').value.slice(0,4)};$('#fTitle').oninput=()=>{delete $('#fTitle').dataset.auto};if(!$('#fArea').value)$('#fArea').value=tp.area||'';if(!$('#fNotes').value.trim())$('#fNotes').value=tp.summary||'';$('#dCreate').hidden=false;$('#saveSt').textContent='Pick the event date, then create'});
    $('#dCreate').onclick=()=>{const tp=$('#fTpl')&&S.templates.find(t=>t.id===$('#fTpl').value);
      if(tp){const dt=$('#fDue').value;if(!dt){$('#tplHint').className='warn';$('#tplHint').textContent='Pick the event date in Target date first.';$('#fDue').focus();return}
        const np=useTemplate({...tp,area:$('#fArea').value||tp.area,summary:$('#fNotes').value||tp.summary},$('#fTitle').value.trim()||tp.title,dt);np.status=$('#fStatus').value;saveItem('projects',np);render();openDrawer('project',np.id);toast(`Created ${np.title} with ${(tp.items||[]).length+1} tasks.`);return}
};
    const persistP=()=>{if($('#fTpl')&&$('#fTpl').value)return;const cur=S.projects.find(y=>y.id===id);if(!cur&&!$('#fTitle').value.trim())return;commit(collect());$('#dDel').hidden=false;render()};
    wireAuto(d,persistP,['#fTitle','#fStatus','#fDue','#fArea','#fNotes']);
    if(ts.length)$('#dDel').textContent=`Delete project and its ${ts.length} task${ts.length===1?'':'s'}`;
    $('#dDel').onclick=()=>{pendingSave=null;const cur=S.projects.find(y=>y.id===id)||p;const tids=S.tasks.filter(t=>t.projectId===id).map(t=>({col:'tasks',id:t.id}));
      const tid=trashItems(cur.title,[{col:'projects',id},...tids]);S.snap=null;closeDrawer();render();trashToast(cur.title,tid,tids.length?` with its ${tids.length} task${tids.length===1?'':'s'}`:'')};
    $('#ntAdd').onclick=()=>{const v=$('#nt').value.trim();if(!v)return;const x=collect();commit(x);const t={id:newId('tasks'),title:v,area:x.area,projectId:id,due:null,status:'todo',waitingOn:'',notes:'',createdAt:nowStamp()};S.tasks.push(t);saveItem('tasks',t);drawRender();render()};
    $('#logAdd').onclick=()=>{const v=$('#logIn').value.trim();if(!v)return;const x=collect();x.log=[...(p.log||[]),{d:today(),t:v}];commit(x);drawRender();render()};
    wireLog(d,()=>S.projects.find(y=>y.id===id)?.log||[],l=>{const x={...(S.projects.find(y=>y.id===id)||p),log:l};commit(x);drawRender();render()});
    $('#dSum')&&($('#dSum').onclick=()=>summarize(p,ts));
    $('#dTpl')&&($('#dTpl').onclick=()=>{const x=collect();commit(x);projToTemplate(S.projects.find(y=>y.id===id));drawRender()});
  }
  if(kind==='idea'){
    const isNew=!S.ideas.some(x=>x.id===id);const i=S.ideas.find(x=>x.id===id)||{id,title:'',summary:'',area:'',stage:'parked',chatUrl:'',notes:'',killReason:'',log:[],projectId:null,createdAt:nowStamp(),stageAt:nowStamp()};
    d.innerHTML=head('Idea')+`<div class="f"><label for="fTitle">Idea</label><input id="fTitle" data-first value="${esc(i.title)}"></div>
    <div class="two"><div class="f"><label for="fStatus">Stage</label><select id="fStatus">${optsOf(IS,i.stage)}</select></div><div class="f"><label for="fArea">Area</label><select id="fArea">${areaOpts(i.area)}</select></div></div>
    <div class="f"><label for="fSum">Summary</label><textarea id="fSum" style="min-height:64px">${esc(i.summary||'')}</textarea></div>
    ${isNew?'':ideaPrioHtml(i)}
    ${fold('notes','Notes, open questions, next step',(i.notes||'').split('\n')[0].slice(0,70)||'None yet',`<div class="f"><textarea id="fNotes" aria-label="Notes">${esc(i.notes||'')}</textarea></div>`,i.notes)}
    ${isNew?'':ideaDepsHtml(i)}
    <div class="f"><label for="fChat">Chat it came from</label><input id="fChat" type="url" value="${esc(i.chatUrl||'')}" placeholder="https://claude.ai/chat/…"></div>
    ${i.stage==='killed'?`<div class="f"><label for="fWhy">Why it was killed</label><input id="fWhy" value="${esc(i.killReason||'')}"></div>`:''}
    <div class="row" style="margin-bottom:16px">${i.chatUrl&&i.chatUrl.startsWith('https://')?`<a class="btn" style="display:inline-flex;align-items:center;text-decoration:none" href="${esc(i.chatUrl)}">Open chat</a>`:''}<button class="btn dan" id="dDel"${isNew?' hidden':''}>Delete</button></div>
    ${isNew?'':fold('log','Grill notes and log',(i.log||[]).length?`${i.log.length} entr${i.log.length===1?'y':'ies'}`:'Empty',`<div class="f"><textarea id="logIn" placeholder="Add a note: what you settled, what's open."></textarea></div><button class="btn sm" id="logAdd" style="margin-bottom:12px">Add to log</button>${logHtml(i.log)}`,(i.log||[]).length)}`;
    if(!isNew){const saveL=l=>{const x={...S.ideas.find(y=>y.id===id),log:l};S.ideas[S.ideas.findIndex(y=>y.id===id)]=x;saveItem('ideas',x);drawRender();render()};
      $('#logAdd').onclick=()=>{const v=$('#logIn').value.trim();if(!v)return;saveL([...(S.ideas.find(y=>y.id===id).log||[]),{d:today(),t:v}])};
      wireLog(d,()=>S.ideas.find(y=>y.id===id)?.log||[],saveL)}
    const persistI=()=>{const title=$('#fTitle').value.trim();const cur=S.ideas.find(y=>y.id===id);if(!cur&&!title)return;const base=cur||i;
      const x={...base,title:title||'Untitled idea',area:$('#fArea').value,summary:$('#fSum').value,notes:$('#fNotes').value,chatUrl:$('#fChat').value.trim()};
      const st=$('#fStatus').value;if(st!==base.stage){x.stage=st;x.stageAt=nowStamp()}if($('#fWhy'))x.killReason=$('#fWhy').value.trim();
      const k=S.ideas.findIndex(y=>y.id===id);if(k<0)S.ideas.push(x);else S.ideas[k]=x;saveItem('ideas',x);$('#dDel').hidden=false;render();if(!cur||st!==base.stage)setTimeout(()=>{if(!pendingSave&&!document.activeElement?.closest('#drawer input,#drawer textarea'))drawRender()},50)};
    wireAuto(d,persistI,['#fTitle','#fStatus','#fArea','#fSum','#fNotes','#fChat','#fWhy']);
    if(!isNew)wireIdeaPrio(d,id);
    $('#dDel').onclick=()=>{pendingSave=null;const cur=S.ideas.find(y=>y.id===id)||i;const tid=trashItems(cur.title,[{col:'ideas',id}]);S.snap=null;closeDrawer();render();trashToast(cur.title,tid,'. Killing an idea keeps it on the board instead.')};
  }
  if(kind==='template'){
    const tp=S.templates.find(x=>x.id===id);if(!tp)return closeDrawer();
    const items=tp.items||[];const gs={};items.forEach(it=>{const g=it.group||'';(gs[g]=gs[g]||[]).push(it)});
    const mo=g=>Math.min(...gs[g].map(i=>i.offset==null||i.offset===''?9999:+i.offset));
    const GO=(tp.groupOrder||[]).filter(Boolean);GO.forEach(g=>{if(!gs[g])gs[g]=[]});
    const gOrder=[...GO.filter(g=>gs[g]),...Object.keys(gs).filter(g=>g&&!GO.includes(g)).sort((a,b)=>mo(a)-mo(b)||a.localeCompare(b)),...(gs['']?['']:[])];
    const named=gOrder.filter(Boolean);
    const sortI=(a,b)=>(a.offset==null||a.offset===''?9999:+a.offset)-(b.offset==null||b.offset===''?9999:+b.offset);
    const trig=S.tasks.filter(t=>t.eventTemplateId===id&&t.status!=='done').sort(byDue);
    d.innerHTML=head('Event template')+`<div class="f"><label for="fTitle">Template</label><input id="fTitle" data-first value="${esc(tp.title)}"></div>
    <div class="f"><label for="fArea">Area</label><select id="fArea">${areaOpts(tp.area)}</select></div>
    <div class="f"><label for="fNotes">Summary</label><textarea id="fNotes" style="min-height:64px">${esc(tp.summary||'')}</textarea></div>
    <p class="note">${trig.length?`Planning reminder: ${trig.map(t=>`<button class="lnk" data-open="task:${esc(t.id)}">${esc(t.title)}</button> (${esc(fmt(t.due))})`).join(', ')}.`:'No recurring task reminds you to plan this yet. Set one in any task\'s Repeat section.'} Planning starts ${esc(tplLead(tp)?offTxt(tplLead(tp)).replace('days before','days before the event'):'on the event day')}.</p>
    <h2 style="font-size:20px;margin-top:20px">Steps <span class="ct">${items.length}</span></h2><p class="note">Each step becomes a task in the project, dated from the event. Click a step to edit it.</p>
    ${gOrder.map(g=>{const gi=named.indexOf(g);const hd=!g?'<div class="ghead"><h3 class="grp">No group</h3></div>':S.grpEdit===g?`<div class="srow" style="margin-top:12px"><input id="grpName" class="grow" value="${esc(g)}" aria-label="Group name"><button class="btn pri sm" data-gsave="${esc(g)}">Rename</button><button class="btn sm" data-gcancel="1">Cancel</button></div>`:`<div class="ghead"><h3 class="grp">${esc(g)}</h3><span class="gact"><button class="btn" data-grn="${esc(g)}">Rename</button><button class="btn" data-gmv="${esc(g)}|-1" aria-label="Move group up"${gi===0?' disabled':''}>↑</button><button class="btn" data-gmv="${esc(g)}|1" aria-label="Move group down"${gi===named.length-1?' disabled':''}>↓</button><button class="btn dan" data-gdel="${esc(g)}">Delete</button></span></div>`;
      const dl=S.grpDel===g&&g?`<div class="srow inl"><span>Move its ${gs[g].length} step${gs[g].length===1?'':'s'} to</span><select id="grpTo"><option value="">No group</option>${named.filter(x=>x!==g).map(x=>`<option>${esc(x)}</option>`).join('')}</select><button class="btn pri sm" data-gdelok="${esc(g)}">Delete group</button><button class="btn sm" data-gcancel="1">Cancel</button></div>`:'';
      return `${hd}${dl}<div class="list gdrop" data-gdrop="${esc(g)}">${gs[g].length?'':'<p class="empty">Drag steps here.</p>'}${gs[g].sort(sortI).map(it=>{const tt=it.fromTT&&S.taskTemplates.find(x=>x.id===it.fromTT);const stale=tt&&(tt.updatedAt||'')>(it.fromTTAt||'');
      return `<div class="it" draggable="true" data-sdrag="${esc(it.key)}"><span></span><div><button class="t" data-open="step:${esc(id)}|${esc(it.key)}">${esc(it.title)}</button><div class="meta">${(it.checklist||[]).length?`<span class="chip">${it.checklist.length} checklist item${it.checklist.length===1?'':'s'}</span>`:''}${(it.links||[]).length?`<span class="chip">${it.links.length} link${it.links.length===1?'':'s'}</span>`:''}${it.owner?`<span class="chip o">Owner: ${esc(it.owner)}</span>`:''}${tt?`<span class="chip p">${esc(tt.title)}</span>`:''}${stale?'<span class="chip w">Template changed</span>':''}</div></div><span class="due">${esc(offTxt(it.offset))}</span></div>`}).join('')}</div>`}).join('')||'<p class="empty">No steps yet.</p>'}
    <div class="row" style="margin:12px 0 16px"><button class="btn sm" id="tAdd">Add step</button><button class="btn sm" id="tAddG">Add group</button></div>
    <div class="row"><button class="btn" id="tUse">Use for a new event</button><button class="btn dan" id="dDel">Delete template</button></div>`;
    const persistT=()=>{const cur=S.templates.find(y=>y.id===id)||tp;const x={...cur,title:$('#fTitle').value.trim()||'Untitled template',area:$('#fArea').value,summary:$('#fNotes').value};S.templates[S.templates.findIndex(y=>y.id===id)]=x;saveItem('templates',x);render()};
    wireAuto(d,persistT,['#fTitle','#fArea','#fNotes']);
    const saveTpl=(fn,msg)=>{flushSave();const cur=S.templates.find(y=>y.id===id);const b=clone(cur);const y=fn(clone(cur));restoreDoc('templates',y);S.grpEdit=null;S.grpDel=null;drawRender();render();if(msg)toast(msg,()=>{restoreDoc('templates',b);drawRender();render()})};
    const curOrder=()=>named.slice();
    $('#tAddG').onclick=()=>{let n='New group',k=2;while(named.includes(n))n='New group '+(k++);saveTpl(y=>({...y,groupOrder:[...curOrder(),n]}));S.grpEdit=n;drawRender();setTimeout(()=>{const i=$('#grpName');i&&(i.focus(),i.select())},40)};
    d.querySelectorAll('[data-grn]').forEach(b=>b.onclick=()=>{S.grpEdit=b.dataset.grn;S.grpDel=null;drawRender();setTimeout(()=>{const i=$('#grpName');i&&(i.focus(),i.select())},40)});
    d.querySelectorAll('[data-gcancel]').forEach(b=>b.onclick=()=>{S.grpEdit=null;S.grpDel=null;drawRender()});
    const doRename=old=>{const v=($('#grpName')?.value||'').trim();if(!v||v===old){S.grpEdit=null;drawRender();return}const merge=named.includes(v);saveTpl(y=>({...y,items:(y.items||[]).map(it=>it.group===old?{...it,group:v}:it),groupOrder:[...new Set(curOrder().map(g=>g===old?v:g))]}),merge?`Merged ${old} into ${v}`:`Renamed ${old} to ${v}`)};
    d.querySelectorAll('[data-gsave]').forEach(b=>b.onclick=()=>doRename(b.dataset.gsave));
    $('#grpName')&&$('#grpName').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();doRename(S.grpEdit)}if(e.key==='Escape'){e.stopPropagation();S.grpEdit=null;drawRender()}});
    d.querySelectorAll('[data-gmv]').forEach(b=>b.onclick=()=>{const [g,dd]=b.dataset.gmv.split('|');const o=curOrder();const i=o.indexOf(g),j=i+(+dd);if(i<0||j<0||j>=o.length)return;[o[i],o[j]]=[o[j],o[i]];saveTpl(y=>({...y,groupOrder:o}))});
    d.querySelectorAll('[data-gdel]').forEach(b=>b.onclick=()=>{const g=b.dataset.gdel;if(!(gs[g]||[]).length){saveTpl(y=>({...y,groupOrder:curOrder().filter(x=>x!==g)}),`Deleted group ${g}`);return}S.grpDel=g;S.grpEdit=null;drawRender()});
    d.querySelectorAll('[data-gdelok]').forEach(b=>b.onclick=()=>{const g=b.dataset.gdelok,to=$('#grpTo').value;saveTpl(y=>({...y,items:(y.items||[]).map(it=>it.group===g?{...it,group:to}:it),groupOrder:curOrder().filter(x=>x!==g)}),`Deleted group ${g}; steps moved to ${to||'No group'}`)});
    let sk=null;d.querySelectorAll('[data-sdrag]').forEach(el=>{el.addEventListener('dragstart',e=>{sk=el.dataset.sdrag;el.classList.add('dragging');try{e.dataTransfer.setData('text/plain',sk);e.dataTransfer.effectAllowed='move'}catch(_){}});el.addEventListener('dragend',()=>{el.classList.remove('dragging');d.querySelectorAll('.dropok').forEach(x=>x.classList.remove('dropok'));sk=null})});
    d.querySelectorAll('[data-gdrop]').forEach(z=>{z.addEventListener('dragover',e=>{if(!sk)return;e.preventDefault();z.classList.add('dropok')});z.addEventListener('dragleave',e=>{if(!z.contains(e.relatedTarget))z.classList.remove('dropok')});z.addEventListener('drop',e=>{if(!sk)return;e.preventDefault();const k=sk,g=z.dataset.gdrop;sk=null;const it=(S.templates.find(y=>y.id===id).items||[]).find(x=>x.key===k);if(!it||(it.group||'')===g){drawRender();return}saveTpl(y=>({...y,items:(y.items||[]).map(x=>x.key===k?{...x,group:g}:x)}),`Moved ${it.title} to ${g||'No group'}`)})});
    $('#tAdd').onclick=()=>{flushSave();const k=newKey();const cur=S.templates.find(y=>y.id===id);const y={...cur,items:[...(cur.items||[]),{key:k,title:'New step',offset:null,group:'',notes:'',owner:'',area:'',checklist:[],links:[]}]};restoreDoc('templates',y);render();openDrawer('step',id+'|'+k);setTimeout(()=>$('#fTitle')?.select(),60)};
    $('#tUse').onclick=()=>{flushSave();S.using=id;closeDrawer();if(S.view!=='templates')location.hash='templates';else render();setTimeout(()=>$('#tplDate')?.focus(),60)};
    $('#dDel').onclick=()=>{pendingSave=null;const tid=trashItems(tp.title,[{col:'templates',id}]);S.snap=null;closeDrawer();render();trashToast(tp.title,tid)};
  }
  if(kind==='step'){
    const [tid,key]=id.split('|');const tp=S.templates.find(x=>x.id===tid);const it=tp&&(tp.items||[]).find(x=>x.key===key);if(!it)return closeDrawer();
    const tt=it.fromTT&&S.taskTemplates.find(x=>x.id===it.fromTT);const stale=tt&&(tt.updatedAt||'')>(it.fromTTAt||'');
    const groups=[...new Set([...(tp.groupOrder||[]),...(tp.items||[]).map(x=>x.group)].filter(Boolean))];
    d.innerHTML=head('Step in '+esc(tp.title))+`${stale?`<div class="warn" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:14px"><span>The ${esc(tt.title)} task template changed.</span><button class="btn sm" id="stUpd">Update this step</button></div>`:''}
    <div class="f"><label for="fTitle">Step (becomes a task)</label><input id="fTitle" data-first value="${esc(it.title)}"></div>
    <div class="two"><div class="f"><label for="fOff">Due, days from the event</label><input id="fOff" type="number" value="${it.offset==null?'':esc(it.offset)}" placeholder="No date"><span class="note" id="offHint">${esc(offTxt(it.offset))}</span></div><div class="f"><label for="fGroup">Group</label><input id="fGroup" list="grpNames" value="${esc(it.group||'')}" placeholder="e.g. Logistics" autocomplete="off"></div></div><datalist id="grpNames">${groups.map(g=>`<option value="${esc(g)}"></option>`).join('')}</datalist>
    <div class="two"><div class="f"><label for="fArea">Area</label><select id="fArea"><option value="">Same as the template</option>${areaOpts(it.area||'',false)}</select></div><div class="f"><label for="fOwner">Owner</label><input id="fOwner" list="ownerNames" value="${esc(it.owner||'')}" placeholder="You" autocomplete="off"></div></div>
    <div class="f"><label for="fTT">Based on a task template</label><select id="fTT"><option value="">None</option>${ttOpts(it.fromTT)}</select></div>
    <div class="f"><label for="fNotes">Notes</label><textarea id="fNotes">${esc(it.notes||'')}</textarea></div>
    ${clEdit(it.checklist)}${lkEdit(it.links)}
    <div class="row" style="margin-top:16px"><button class="btn" data-open="template:${esc(tid)}">Back to ${esc(tp.title)}</button><button class="btn dan" id="dDel">Delete step</button></div>`;
    const saveStep=fn=>{const cur=S.templates.find(x=>x.id===tid);if(!cur)return;const y={...cur,items:(cur.items||[]).map(x=>x.key===key?fn({...x}):x)};restoreDoc('templates',y);render()};
    const persistS=()=>saveStep(x=>{const v=$('#fOff').value;Object.assign(x,{title:$('#fTitle').value.trim()||'Untitled step',offset:v===''?null:parseInt(v),group:$('#fGroup').value.trim(),area:$('#fArea').value,owner:$('#fOwner').value.trim(),notes:$('#fNotes').value});const h=$('#offHint');if(h)h.textContent=offTxt(x.offset);return x});
    wireAuto(d,persistS,['#fTitle','#fOff','#fGroup','#fArea','#fOwner','#fNotes']);
    wireLists(d,(k,fn,redraw)=>{flushSave();saveStep(x=>({...x,[k]:fn([...(x[k]||[])])}));if(redraw)drawRender()});
    const copyTT=(x,tt)=>({...x,title:!x.title||x.title==='New step'?tt.title:x.title,notes:tt.notes||'',owner:tt.owner||'',area:tt.area&&tt.area!==tp.area?tt.area:(x.area||''),checklist:(tt.checklist||[]).map(c=>({t:c.t})),links:(tt.links||[]).map(l=>({url:l.url,label:l.label||''})),fromTT:tt.id,fromTTAt:tt.updatedAt||nowStamp()});
    $('#fTT').onchange=e=>{flushSave();const nt=S.taskTemplates.find(x=>x.id===e.target.value);if(!nt){saveStep(x=>{delete x.fromTT;delete x.fromTTAt;return x});drawRender();return}saveStep(x=>copyTT(x,nt));drawRender();toast('Filled in from '+nt.title)};
    $('#stUpd')&&($('#stUpd').onclick=()=>{flushSave();saveStep(x=>copyTT(x,tt));drawRender();toast('Step updated from '+tt.title)});
    $('#dDel').onclick=()=>{flushSave();const cur=S.templates.find(x=>x.id===tid);const b=JSON.parse(JSON.stringify(cur));restoreDoc('templates',{...cur,items:(cur.items||[]).filter(x=>x.key!==key)});render();openDrawer('template',tid);toast('Step deleted',()=>{restoreDoc('templates',b);render();if(S.open)drawRender()})};
  }
  if(kind==='ttemplate'){
    const isNew=!S.taskTemplates.some(x=>x.id===id);const tt=S.taskTemplates.find(x=>x.id===id)||{id,title:'',area:'',owner:'',dueIn:null,notes:'',checklist:[],links:[],repeat:null};
    const uses=S.templates.reduce((n,tp)=>n+(tp.items||[]).filter(i=>i.fromTT===id).length,0);
    d.innerHTML=head('Task template')+`<div class="f"><label for="fTitle">Task template (also the task's title)</label><input id="fTitle" data-first value="${esc(tt.title)}"></div>
    <div class="two"><div class="f"><label for="fArea">Area</label><select id="fArea">${areaOpts(tt.area)}</select></div><div class="f"><label for="fDueIn">Due, days after you start it</label><input id="fDueIn" type="number" min="0" value="${tt.dueIn==null?'':esc(tt.dueIn)}" placeholder="No date"></div></div>
    <div class="f"><label for="fOwner">Owner</label><input id="fOwner" list="ownerNames" value="${esc(tt.owner||'')}" placeholder="You" autocomplete="off"></div>
    <div class="f"><label for="fNotes">Notes</label><textarea id="fNotes">${esc(tt.notes||'')}</textarea></div>
    ${clEdit(tt.checklist)}${lkEdit(tt.links)}
    <div class="sec"><h2>Repeat</h2>${repHtml(tt.repeat,'r')}</div>
    <div class="row" style="margin-top:16px"><button class="btn pri" id="ttUse"${isNew?' hidden':''}>New task from this</button><button class="btn dan" id="dDel"${isNew?' hidden':''}>Delete template</button></div>
    ${uses?`<p class="note">${uses} event template step${uses===1?' is':'s are'} based on this. When you change it, they offer to update.</p>`:''}`;
    const collectTT=()=>{const cur=S.taskTemplates.find(y=>y.id===id)||tt;const v=$('#fDueIn').value;return {...cur,title:$('#fTitle').value.trim()||'Untitled template',area:$('#fArea').value,dueIn:v===''?null:parseInt(v),owner:$('#fOwner').value.trim(),notes:$('#fNotes').value,repeat:readRep('r'),createdAt:cur.createdAt||nowStamp()}};
    const commitTT=x=>{restoreDoc('taskTemplates',x);$('#dDel').hidden=false;$('#ttUse').hidden=false;render()};
    const persistTT=()=>{if(!S.taskTemplates.some(y=>y.id===id)&&!$('#fTitle').value.trim())return;commitTT(collectTT())};
    wireRep('r');wireAuto(d,persistTT,['#fTitle','#fArea','#fDueIn','#fOwner','#fNotes','#rRep','#rEvery','#rMonths','#rFrom','#rUntil']);
    wireLists(d,(k,fn,redraw)=>{flushSave();let cur=S.taskTemplates.find(y=>y.id===id);if(!cur){if(!$('#fTitle').value.trim()){toast('Name the template first.');$('#fTitle').focus();return}commitTT(collectTT());cur=S.taskTemplates.find(y=>y.id===id)}commitTT({...cur,[k]:fn([...(cur[k]||[])])});if(redraw)drawRender()});
    $('#ttUse').onclick=()=>{flushSave();const x=taskFromTT(S.taskTemplates.find(y=>y.id===id));render();openDrawer('task',x.id);toast('Task created from '+x.title)};
    $('#dDel').onclick=()=>{pendingSave=null;const cur=S.taskTemplates.find(y=>y.id===id)||tt;const tid=trashItems(cur.title,[{col:'taskTemplates',id}]);S.snap=null;closeDrawer();render();trashToast(cur.title,tid)};
  }
  if(kind==='partner'){
    const isNewP=!S.partners.some(x=>x.id===id);
    const p=partner(id)||{id,audience:S.newAud||'industry',name:'',kind:'',stage:'Prospect',disciplines:[],city:'',website:'',careersUrl:'',notes:'',created:nowStamp()};
    const a=audOf(p),A=PAUD[a],al=a==='alumni';
    const tsk=S.tasks.filter(t=>t.partnerId===id).sort((x,y)=>(x.status==='done')-(y.status==='done')||byDue(x,y));
    const openT=tsk.filter(t=>t.status!=='done');
    const ppl=S.contacts.filter(c=>c.partnerId===id).sort((x,y)=>(x.name||'').localeCompare(y.name||''));
    const hist=S.touches.filter(t=>t.partnerId===id).sort((x,y)=>(y.date||'').localeCompare(x.date||''));
    const cn=Object.fromEntries(ppl.map(c=>[c.id,c.name]));
    const emp=al&&p.worksAtId?partner(p.worksAtId):null;
    const alums=!al?S.partners.filter(x=>x.worksAtId===id&&isAlum(x)):[];
    const stSel=al?`<select id="fAst" aria-label="Status">${Object.entries(ASTAGES).map(([k,l])=>`<option value="${k}"${k===alumStatus(p)?' selected':''}>${esc(l)}</option>`).join('')}</select>`
      :`<select id="fStage" aria-label="Stage">${PSTAGES.map(x=>`<option value="${x}"${x===(p.stage||'Prospect')?' selected':''}>${esc(PSL[x])}</option>`).join('')}</select>`;
    const links=`${/^https:\/\//.test(p.website||'')?`<a class="btn" href="${esc(p.website)}" target="_blank" rel="noopener">${al?'Portfolio':'Website'}</a>`:''}${!al&&p.careersUrl&&/^https:\/\//.test(p.careersUrl)?`<a class="btn" href="${esc(p.careersUrl)}" target="_blank" rel="noopener">Careers page</a>`:''}`;
    const inp=(id,label,val,extra='')=>`<div class="f"><label for="${id}">${label}</label><input id="${id}" value="${esc(val||'')}"${extra}></div>`;
    const DEGREES=['BFA','MFA','MDes','BA','BS','MA','Other'];
    const addr=`<h3 class="fgh">Mailing address</h3>${inp('fStreet','Street',p.street,' autocomplete="street-address"')}
    <div class="two">${inp('fCity','City and state',p.city,' placeholder="Chicago, IL"')}${inp('fZip','ZIP',p.zip,' inputmode="numeric" autocomplete="postal-code"')}</div>`;
    const typeKind=`<div class="two"><div class="f"><label for="fAud">Type</label><select id="fAud">${Object.entries(PAUD).map(([k,v])=>`<option value="${k}"${k===a?' selected':''}>${esc(v.one)}</option>`).join('')}</select></div><div class="f"><label for="fKind">${al?'Right now':'Kind'}</label><select id="fKind"><option value="">Not set</option>${[...A.kinds,...(p.kind&&!A.kinds.includes(p.kind)?[p.kind]:[])].map(k=>`<option${k===p.kind?' selected':''}>${esc(k)}</option>`).join('')}<option value="__manage:kinds">Manage kinds…</option></select></div></div>`;
    const prog=`<div class="f"><span class="lbl">Program</span><div class="checks" style="margin:4px 0 0"><label><input type="checkbox" id="fID"${(p.disciplines||[]).includes('ID')?' checked':''}>Industrial Design</label><label><input type="checkbox" id="fGD"${(p.disciplines||[]).includes('GD')?' checked':''}>Graphic Design</label></div></div>`;
    const stNew=isNewP?`<div class="two"><div class="f"><label for="${al?'fAst':'fStage'}">${al?'Status':'Stage'}</label>${stSel}</div><div></div></div>`:'';
    const fields=al?`${inp('fTitle','Name',p.name,' data-first autocomplete="off"')}
    ${stNew}${prog}
    <div class="two"><div class="f"><label for="fDegree">Degree</label><select id="fDegree"><option value="">Not set</option>${[...DEGREES,...(p.degree&&!DEGREES.includes(p.degree)?[p.degree]:[])].map(x=>`<option${x===p.degree?' selected':''}>${esc(x)}</option>`).join('')}</select></div>${inp('fYear','Class of',p.classYear,' inputmode="numeric"')}</div>
    ${typeKind}
    <h3 class="fgh">Work</h3>
    <div class="two">${inp('fJob','Job title',p.title)}<div class="f"><label for="fWorks">Works at</label><input id="fWorks" list="orgNames" value="${esc(p.worksAt||'')}" autocomplete="off"></div></div>
    <h3 class="fgh">Contact</h3>
    <div class="two">${inp('fEmail','Email',p.email,' type="email" autocomplete="off"')}${inp('fPhone','Phone',p.phone,' type="tel" autocomplete="off"')}</div>
    <div class="two">${inp('fLinked','LinkedIn',p.linkedinUrl,' type="url" placeholder="linkedin.com/in/…"')}${inp('fWeb','Portfolio or website',p.website,' type="url"')}</div>
    ${addr}
    <div class="f"><label for="fNotes">Notes</label><textarea id="fNotes">${esc(p.notes||'')}</textarea></div>
    <div class="row"><button class="btn dan" id="dDel"${isNewP?' hidden':''}>Delete alum</button></div>`
    :`${inp('fTitle','Organization',p.name,' data-first autocomplete="off"')}
    ${typeKind}${stNew}${prog}
    <h3 class="fgh">Contact</h3>
    <div class="two">${inp('fEmail','Main email',p.email,' type="email" autocomplete="off"')}${inp('fPhone','Main phone',p.phone,' type="tel" autocomplete="off"')}</div>
    <div class="two">${inp('fWeb','Website',p.website,' type="url"')}${inp('fCareers','Careers page',p.careersUrl,' type="url"')}</div>
    ${addr}
    <div class="f"><label for="fNotes">Notes</label><textarea id="fNotes">${esc(p.notes||'')}</textarea></div>
    <div class="row"><button class="btn dan" id="dDel"${isNewP?' hidden':''}>Delete partner</button></div>`;
    const href=u=>{u=(u||'').trim();if(!u)return'';if(!/^https?:\/\//i.test(u))u='https://'+u;return /^https:\/\/[^\s"'<>]+$/i.test(u)?u:''};
    const addrLine=[p.street,[p.city,p.zip].filter(Boolean).join(' ')].filter(Boolean).join(', ');
    const reach=[p.email?`<a href="mailto:${esc(p.email)}">${esc(p.email)}</a>`:'',p.phone?`<span>${esc(p.phone)}</span>`:'',al&&href(p.linkedinUrl)?`<a href="${esc(href(p.linkedinUrl))}" target="_blank" rel="noopener">LinkedIn</a>`:''].filter(Boolean);
    const last=hist[0];
    const logF=`<div class="tl3"><div class="f"><label for="tDate">Date</label><input id="tDate" type="date" value="${today()}"></div><div class="f"><label for="tKind">Type</label><select id="tKind">${TOUCHK.map(k=>`<option>${esc(k)}</option>`).join('')}<option value="__manage:touch">Manage types…</option></select></div><div class="f"${ppl.length&&!al?'':' hidden'}><label for="tWho">With</label><select id="tWho"><option value="">Anyone</option>${ppl.map(c=>`<option value="${esc(c.id)}">${esc(c.name)}</option>`).join('')}</select></div></div>
     <div id="tGift" class="giftf"${TOUCHK[0]===GIFTK?'':' hidden'}><div class="two"><div class="f"><label for="tGItem">Gift</label><input id="tGItem" placeholder="Student-designed print"></div><div class="f"><label for="tGCost">Cost ($)</label><input id="tGCost" type="number" min="0" step="0.01" inputmode="decimal"></div></div><div class="two"><div class="f"><label for="tGFund">Paid from</label><input id="tGFund" placeholder="Unit funds"></div><div class="f"><label for="tGOk">Approved by</label><input id="tGOk" placeholder="Business Services, Dec 4"></div></div></div>
     <div class="f"><label for="tSum">What happened</label><textarea id="tSum" rows="2" placeholder="${al?'Agreed to do a portfolio review in March.':'Talked through spring internship needs; they want 2 ID juniors.'}"></textarea></div>
     <div id="tFu" class="fu" hidden><div class="two"><div class="f"><label for="tNext">Follow-up task</label><input id="tNext" placeholder="Send the portfolio book"></div><div class="f"><label for="tDue">Due</label><input id="tDue" type="date"></div></div></div>
     <div class="row"><button class="btn pri" id="tLog">Log touchpoint</button><button class="btn" id="tFuAdd" type="button" aria-expanded="false">Add a follow-up task</button></div>`;
    const cForm=(c,pre)=>`<div class="cform"><div class="two"><div class="f"><label for="${pre}Name">Name</label><input id="${pre}Name" value="${esc(c.name||'')}"></div><div class="f"><label for="${pre}Title">Title</label><input id="${pre}Title" value="${esc(c.title||'')}"></div></div><div class="two"><div class="f"><label for="${pre}Email">Email</label><input id="${pre}Email" type="email" value="${esc(c.email||'')}"></div><div class="f"><label for="${pre}Phone">Phone</label><input id="${pre}Phone" value="${esc(c.phone||'')}"></div></div><div class="f"><label for="${pre}Notes">Notes</label><input id="${pre}Notes" value="${esc(c.notes||'')}" placeholder="Illinois alum, prefers email"></div>
      <div class="row">${pre==='c'?'<button class="btn pri sm" id="cAdd">Add contact</button><button class="btn sm" id="cCancel">Cancel</button>':`<button class="btn pri sm" id="eSave">Save contact</button><button class="btn sm" id="eCancel">Cancel</button>`}</div></div>`;
    const contactsB=`${ppl.map(c=>S.editC===c.id?cForm(c,'e'):`<div class="person"><div><div class="pn">${esc(c.name)}${c.title?` <span class="m">${esc(c.title)}</span>`:''}</div><div class="m">${[c.email?`<a href="mailto:${esc(c.email)}">${esc(c.email)}</a>`:'',esc(c.phone||''),esc(c.notes||'')].filter(Boolean).join(' · ')}</div></div><div class="row" style="gap:4px"><button class="btn sm" data-editc="${esc(c.id)}">Edit</button><button class="btn sm dan" data-delc="${esc(c.id)}">Remove</button></div></div>`).join('')||(S.addC===id?'':'<p class="empty">No contacts yet.</p>')}
     ${S.addC===id?cForm({},'c'):'<button class="btn sm" id="cNew" style="margin-top:8px">Add a contact</button>'}`;
    const histB=hist.map(t=>`<div class="hist"><span class="note">${esc(fmt(t.date))}</span><div><div class="k">${esc(t.kind||'')}${t.contactId&&cn[t.contactId]?' with '+esc(cn[t.contactId]):''}</div>${esc(t.summary||'')}${t.gift?`<div class="note">${esc(giftTxt(t.gift))}</div>`:''}</div><button class="btn sm" data-delt="${esc(t.id)}">Delete</button></div>`).join('')||'<p class="empty">Nothing logged yet.</p>';
    const tags=[al?'':`<span class="chip">${esc(A.one)}</span>`,...(p.disciplines||[]).map(x=>`<span class="chip">${x}</span>`),p.imported?'<span class="chip w">Imported, unverified</span>':''].filter(Boolean).join('');
    d.innerHTML=head(isNewP?(al?'New alum':'New partner'):A.one)+(isNewP?fields:`
    <div class="phead"><h2 class="pname">${esc(p.name||'Unnamed')}</h2>${psub(p)?`<p class="psub">${esc(psub(p))}</p>`:''}${emp?`<button class="lnk" data-open="partner:${esc(emp.id)}">Open ${esc(emp.name)}</button>`:''}
     <div class="pstat-row"><label class="pst"><span class="sr">${al?'Status':'Stage'}</span>${stSel}</label>${tags?`<div class="meta">${tags}</div>`:''}</div>
     ${reach.length?`<div class="preach">${reach.join('')}</div>`:''}${p.street?`<p class="paddr">${esc(addrLine)}</p>`:''}
     <p class="note plast">${esc(relLast(last&&last.date))}${openT.length?`, ${openT.length} open task${openT.length===1?'':'s'}`:''}</p>
     <div class="row pacts"><button class="btn tonal" id="pLogGo">Log touchpoint</button><button class="btn" id="pTask">Add task</button>${links}</div></div>
    ${p.imported?`<p class="warn">Imported in bulk${p.linkedin?' (partly from LinkedIn)':''} and not verified yet. Check the details before relying on them.</p>`:''}
    ${fold('log','Log a touchpoint','Date, type, what happened',logF,!hist.length)}
    ${fold('tasks','Tasks',openT.length?`${openT.length} open`:'None open',listOf(tsk,'No tasks yet.'),openT.length)}
    ${fold('history','Touchpoints',hist.length?`${hist.length}, latest ${fmt(hist[0].date)}`:'None yet',histB,hist.length)}
    ${al?'':fold('contacts','Contacts',ppl.length?ppl.slice(0,3).map(c=>c.name).join(', ')+(ppl.length>3?` +${ppl.length-3}`:''):'None',contactsB,ppl.length||S.addC===id||!!S.editC)}
    ${alums.length?fold('alumni','Illinois alumni here',`${alums.length}`,`${alums.sort((x,y)=>(y.classYear||'').localeCompare(x.classYear||'')).map(x=>`<div class="person"><div><button class="t lnkt" data-open="partner:${esc(x.id)}">${esc(x.name)}</button><div class="m">${esc([x.classYear?'Class of '+x.classYear:'',x.title].filter(Boolean).join(', '))}</div></div>${aChip(x)}</div>`).join('')}`,false):''}
    ${fold('details','Details',al?'Profile, work, contact and address':'Type, contact and address',fields,false)}`);
    const persistPa=()=>{const name=$('#fTitle').value.trim();const cur=partner(id);if(!cur&&!name)return;const b0=cur||p;const na=$('#fAud').value;
      const x={...b0,name:name||'Unnamed',audience:na,kind:$('#fKind').value,disciplines:[$('#fID').checked&&'ID',$('#fGD').checked&&'GD'].filter(Boolean),city:$('#fCity').value.trim(),website:$('#fWeb').value.trim(),notes:$('#fNotes').value};
      if($('#fStage'))x.stage=$('#fStage').value;
      if($('#fAst'))x.alumStatus=$('#fAst').value;
      if(na==='alumni'&&!x.alumStatus)x.alumStatus=alumStatus(x);
      x.email=$('#fEmail').value.trim();x.phone=$('#fPhone').value.trim();x.street=$('#fStreet').value.trim();x.zip=$('#fZip').value.trim();
      if($('#fLinked'))x.linkedinUrl=$('#fLinked').value.trim();if($('#fDegree'))x.degree=$('#fDegree').value;
      if($('#fYear')){x.classYear=$('#fYear').value.trim();x.title=$('#fJob').value.trim();x.worksAt=$('#fWorks').value.trim();const org=S.partners.find(q=>!isAlum(q)&&(q.name||'').toLowerCase()===x.worksAt.toLowerCase());x.worksAtId=org?org.id:''}
      if($('#fCareers'))x.careersUrl=$('#fCareers').value.trim();
      const i=S.partners.findIndex(q=>q.id===id);if(i<0)S.partners.push(x);else S.partners[i]=x;saveItem('partners',x);$('#dDel').hidden=false;render();
      if(!cur||na!==audOf(b0))setTimeout(()=>{if(!pendingSave&&!document.activeElement?.closest('#drawer input,#drawer textarea'))drawRender()},50)};
    wireAuto(d,persistPa,['#fTitle','#fAud','#fStage','#fAst','#fKind','#fID','#fGD','#fDegree','#fYear','#fJob','#fWorks','#fEmail','#fPhone','#fLinked','#fStreet','#fCity','#fZip','#fWeb','#fCareers','#fNotes'].filter(x=>d.querySelector(x)));
    $('#dDel').onclick=()=>{pendingSave=null;const cur=partner(id)||p;const bk=tsk.map(t=>({...t}));
      const tid=trashItems(cur.name,[{col:'partners',id},...ppl.map(c=>({col:'contacts',id:c.id})),...hist.map(t=>({col:'touches',id:t.id}))]);
      tsk.forEach(t=>{t.partnerId=null;saveItem('tasks',t)});S.snap=null;closeDrawer();render();
      toast(`Moved “${cur.name}” to Recently deleted`,()=>{restoreTrash(tid);bk.forEach(b=>restoreTask(b));render()})};
    if(!isNewP){
      const fuBtn=$('#tFuAdd'),fu=$('#tFu');
      fuBtn.onclick=()=>{const on=fu.hidden;fu.hidden=!on;fuBtn.textContent=on?'No follow-up':'Add a follow-up task';fuBtn.setAttribute('aria-expanded',String(on));if(on)$('#tNext').focus();else{$('#tNext').value='';$('#tDue').value=''}};
      const logFold=d.querySelector('[data-fold="partner:log"]');const syncGo=()=>{$('#pLogGo').hidden=!!(logFold&&logFold.open)};syncGo();logFold&&logFold.addEventListener('toggle',syncGo);
      $('#pLogGo').onclick=()=>{const f=d.querySelector('[data-fold="partner:log"]');if(f&&!f.open)f.open=true;const el=$('#tSum');el.scrollIntoView({block:'center',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});el.focus({preventScroll:true})};
      $('#tLog').onclick=()=>{const sum=$('#tSum').value.trim();if(!sum){$('#tSum').focus();$('#tSum').setAttribute('aria-invalid','true');toast('Add a line about what happened, then log it.');return}const cur=partner(id)||p;
        const t={id:newId('touches'),partnerId:id,date:$('#tDate').value||today(),kind:$('#tKind').value,contactId:$('#tWho').value,summary:sum,created:nowStamp()};if(t.kind===GIFTK){const c=parseFloat($('#tGCost').value);const g={item:$('#tGItem').value.trim(),cost:isNaN(c)?null:Math.round(c*100)/100,fund:$('#tGFund').value.trim(),approvedBy:$('#tGOk').value.trim()};if(g.item||g.cost!=null||g.fund||g.approvedBy)t.gift=g}S.touches.push(t);saveItem('touches',t);
        const useFu=!fu.hidden;const nx=useFu?$('#tNext').value.trim():'',du=useFu?$('#tDue').value:'';
        if(nx||du){const tk={id:newId('tasks'),title:nx||('Follow up with '+cur.name),area:AREA_OF[audOf(cur)],projectId:null,due:du||null,status:'todo',waitingOn:'',notes:'From touchpoint: '+sum.slice(0,200),partnerId:id,createdAt:nowStamp(),source:'touchpoint'};S.tasks.push(tk);saveItem('tasks',tk)}
        if(isAlum(cur)){if(alumStatus(cur)==='new'||alumStatus(cur)==='lost'){const x={...cur,alumStatus:'touch'};S.partners[S.partners.findIndex(q=>q.id===id)]=x;saveItem('partners',x)}}
        else if(cur.stage==='Prospect'){const x={...cur,stage:'Engaged'};S.partners[S.partners.findIndex(q=>q.id===id)]=x;saveItem('partners',x)}
        S.folds.add('partner:history');S.foldsClosed.delete('partner:history');
        drawRender();render();toast(nx||du?'Touchpoint logged, with a follow-up task':'Touchpoint logged')};
      $('#tKind').addEventListener('change',e=>{const g=$('#tGift');if(g)g.hidden=e.target.value!==GIFTK});
      $('#pTask').onclick=()=>{S.newTaskPartner=id;openDrawer('task',newId('tasks'))};
      const cVal=pre=>({name:$('#'+pre+'Name').value.trim(),title:$('#'+pre+'Title').value.trim(),email:$('#'+pre+'Email').value.trim(),phone:$('#'+pre+'Phone').value.trim(),notes:$('#'+pre+'Notes').value.trim()});
      $('#cNew')&&($('#cNew').onclick=()=>{S.addC=id;S.editC=null;drawRender();$('#cName')?.focus()});
      $('#cCancel')&&($('#cCancel').onclick=()=>{S.addC=null;drawRender()});
      $('#cAdd')&&($('#cAdd').onclick=()=>{const v=cVal('c');if(!v.name){$('#cName').focus();return}const c={id:newId('contacts'),partnerId:id,...v};S.contacts.push(c);saveItem('contacts',c);S.addC=null;drawRender();toast('Contact added')});
      d.querySelectorAll('[data-editc]').forEach(b=>b.onclick=()=>{S.editC=b.dataset.editc;S.addC=null;drawRender();$('#eName')?.focus()});
      $('#eCancel')&&($('#eCancel').onclick=()=>{S.editC=null;drawRender()});
      $('#eSave')&&($('#eSave').onclick=()=>{const c=S.contacts.find(x=>x.id===S.editC);if(!c)return;const v=cVal('e');if(!v.name){$('#eName').focus();return}const before={...c};Object.assign(c,v);saveItem('contacts',c);S.editC=null;drawRender();toast('Contact saved',()=>{Object.assign(c,before);saveItem('contacts',c);drawRender()})});
      d.querySelectorAll('[data-delc]').forEach(b=>b.onclick=()=>{const c=S.contacts.find(x=>x.id===b.dataset.delc);if(!c)return;del('contacts',c.id);S.contacts=S.contacts.filter(x=>x.id!==c.id);drawRender();toast('Contact removed',()=>{S.contacts.push(c);saveItem('contacts',c);drawRender()})});
      d.querySelectorAll('[data-delt]').forEach(b=>b.onclick=()=>{const t=S.touches.find(x=>x.id===b.dataset.delt);if(!t)return;del('touches',t.id);S.touches=S.touches.filter(x=>x.id!==t.id);drawRender();render();toast('Touchpoint deleted',()=>{S.touches.push(t);saveItem('touches',t);drawRender()})});
    }
  }
  if(kind==='keys'){
    d.innerHTML=head('Keyboard shortcuts')+`<div class="keys">${[['⌘K / Ctrl+K','Find anything'],['⌘Z / Ctrl+Z','Undo'],['N','New task'],['P','New project'],['I','New idea'],['O','New partner'],['C','Quick add'],['/','Find anything'],['S','Select tasks'],['1–6','Switch tabs'],['Esc','Close or cancel'],['?','This list']].map(([k,l])=>`<kbd>${k}</kbd><span>${l}</span>`).join('')}</div>`;
  }
  {const fc=kind==='step'?'templates':COL[kind],fid=kind==='step'?id.split('|')[0]:id;const cur=fc&&S[fc]&&S[fc].find(x=>x.id===fid);
   if(cur&&cur.updatedAt){const w=whoChanged(cur);d.insertAdjacentHTML('beforeend',`<p class="note lastch">Last changed${w?' by '+esc(w):''} ${esc(ago(cur.updatedAt))}</p>`)}}
  if(S.remoteNote)showRemoteNote();
  $('#dClose').onclick=closeDrawer;
  $('#dRevert')&&($('#dRevert').onclick=revert);
  d.querySelectorAll('[data-open]').forEach(b=>b.onclick=()=>{const [k,i]=b.dataset.open.split(':');openDrawer(k,i)});
  d.querySelectorAll('[data-done]').forEach(b=>b.onclick=()=>{const t=S.tasks.find(x=>x.id===b.dataset.done);setStatus(t,t.status==='done'?'todo':'done');drawRender()});
}

async function summarize(p,ts){
  const out=$('#sumOut');out.innerHTML='<div class="sumbox">Thinking…</div>';
  const td=today();
  const payload={today:td,project:{title:p.title,summary:p.summary,targetDate:p.targetDate,log:p.log||[]},tasks:ts.map(t=>({title:t.title,status:t.status,due:t.due,waitingOn:t.waitingOn,waitingSince:t.waitingSince,notes:t.notes}))};
  try{const r=await sample(`You are summarizing one project from Joey's work tracker. In plain prose, 4 to 7 short sentences, say: where it stands, what is overdue (relative to today), who he is waiting on, and the single next thing to do. Flag tasks that look already done but are still open. No headings, no bullet points.\n\nDATA:\n${JSON.stringify(payload)}`,{modelTier:'quick',onText:({text})=>{out.firstChild&&(out.firstChild.textContent=text)}});
    out.innerHTML='';const b=document.createElement('div');b.className='sumbox';b.textContent=r.text;out.appendChild(b);
    const keep=document.createElement('button');keep.className='btn sm';keep.textContent='Save to log';keep.style.marginBottom='16px';keep.onclick=()=>{const x={...p,log:[...(p.log||[]),{d:today(),t:'Status summary: '+r.text}]};S.projects[S.projects.findIndex(y=>y.id===p.id)]=x;saveItem('projects',x);drawRender()};out.appendChild(keep);
  }catch(e){out.innerHTML=`<p class="warn">${e?.code==='not_granted'?'Claude is not available on this page.':'Could not summarize right now.'}</p>`}
}


/* ---------- idea priority and dependencies in the panel ---------- */
function ideaPrioHtml(i){
  if(i.stage==='killed')return'';
  if(i.stage==='committed')return `<p class="note" style="margin:-4px 0 12px">Committed ideas leave the priority list; their project carries on from here.</p>`;
  const L=rankedList(S.ideas);const k=L.findIndex(x=>x.id===i.id);
  return `<div class="f"><span class="lbl" id="prioL">Priority</span><div class="row" role="group" aria-labelledby="prioL" style="gap:6px;align-items:center">${k>=0?`<span class="chip b">#${k+1} of ${L.length}</span><button class="btn sm" id="iUp" aria-label="Move up"${k===0?' disabled':''}>↑</button><button class="btn sm" id="iDown" aria-label="Move down"${k===L.length-1?' disabled':''}>↓</button><button class="btn sm" id="iUnrank">Remove from ranking</button>`:`<span class="note">Not ranked</span><button class="btn sm" id="iRank">Rank last</button><button class="btn sm" id="iTop">Rank first</button>`}</div></div>`}
function ideaDepsHtml(i){
  const pos=ideaPos();const probs=orderProblems(S.ideas).filter(p=>p.id===i.id).map(p=>p.dep);const m=new Map(S.ideas.map(x=>[x.id,x]));
  const deps=depIds(i,S.ideas).map(d=>m.get(d));const nb=neededBy(S.ideas,i.id);
  const lbl=x=>`${esc(x.title)}${pos.get(x.id)?` <span class="note">#${pos.get(x.id)}</span>`:x.stage!=='parked'?` <span class="note">${IS[x.stage]}</span>`:''}`;
  const cands=S.ideas.filter(x=>openIdea(x)&&x.id!==i.id&&!(i.dependsOn||[]).includes(x.id)&&!makesCycle(S.ideas,i.id,x.id)).sort(byTitle);
  const body=`${deps.length?`<div class="deps">${deps.map(x=>`<div class="person"><div><button class="t" style="background:none;border:0;padding:0;cursor:pointer;text-align:left;color:var(--ink)" data-open="idea:${esc(x.id)}">${lbl(x)}</button>${probs.includes(x.id)?'<div class="m warn">Ranked below this idea. Use Fix order on the Ideas tab, or move it up.</div>':depMet(x,S.projects)?'<div class="m">Done</div>':''}</div><button class="btn sm" data-depx="${esc(x.id)}" aria-label="Remove ${esc(x.title)}">Remove</button></div>`).join('')}</div>`:'<p class="note">Nothing yet. Add an idea that has to happen before this one.</p>'}
    <div class="two" style="align-items:end"><div class="f" style="margin:0"><label for="depAdd">Add an idea this depends on</label><select id="depAdd"><option value="">Choose an idea…</option>${cands.map(x=>`<option value="${esc(x.id)}">${esc(x.title)}</option>`).join('')}</select></div></div>
    ${nb.length?`<p class="note" style="margin-top:12px">Needed by: ${nb.map(x=>`<button class="lnk" data-open="idea:${esc(x.id)}">${esc(x.title)}</button>`).join(', ')}</p>`:''}`;
  const sum=[deps.length?`Needs ${deps.length}`:'',nb.length?`needed by ${nb.length}`:''].filter(Boolean).join(', ')||'None';
  return fold('deps','Depends on',sum.charAt(0).toUpperCase()+sum.slice(1),body,deps.length||nb.length)}
function wireIdeaPrio(d,id){
  const cur=()=>S.ideas.find(y=>y.id===id);
  const mv=how=>{flushSave();moveIdea(id,how);drawRender()};
  $('#iUp')&&($('#iUp').onclick=()=>mv('up'));$('#iDown')&&($('#iDown').onclick=()=>mv('down'));
  $('#iRank')&&($('#iRank').onclick=()=>mv('end'));$('#iTop')&&($('#iTop').onclick=()=>mv('top'));$('#iUnrank')&&($('#iUnrank').onclick=()=>mv('unrank'));
  const setDeps=(l,msg)=>{flushSave();const i=cur();if(!i)return;const before=[...(i.dependsOn||[])];const x={...i,dependsOn:l};S.ideas[S.ideas.findIndex(y=>y.id===id)]=x;saveItem('ideas',x);drawRender();render();
    if(msg)toast(msg,()=>{const y={...cur(),dependsOn:before};S.ideas[S.ideas.findIndex(z=>z.id===id)]=y;saveItem('ideas',y);if(S.open&&S.open.id===id)drawRender();render()})};
  const sel=$('#depAdd');if(sel)sel.onchange=()=>{const v=sel.value;if(!v)return;if(makesCycle(S.ideas,id,v)){toast('That would make a loop: it already depends on this idea.');sel.value='';return}
    const dep=S.ideas.find(y=>y.id===v);setDeps([...new Set([...(cur().dependsOn||[]),v])],`Now depends on ${dep?.title||'that idea'}`)};
  d.querySelectorAll('[data-depx]').forEach(b=>b.onclick=()=>{const v=b.dataset.depx;setDeps((cur().dependsOn||[]).filter(x=>x!==v),'Dependency removed')})}
