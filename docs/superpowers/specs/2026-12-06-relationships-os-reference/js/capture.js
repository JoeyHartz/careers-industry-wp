/* ---------- capture ---------- */
function rawSplit(){const v=$('#cap').value.trim();if(!v)return null;const lines=v.split('\n');const title=lines[0].slice(0,140);return {title,rest:(lines[0].length>140?lines[0].slice(140)+'\n':'')+lines.slice(1).join('\n').trim()}}
$('#asTask').onclick=()=>{const r=rawSplit();if(!r||!db)return;const t={id:newId('tasks'),title:r.title,area:'',projectId:null,due:null,status:'todo',waitingOn:'',notes:r.rest,createdAt:nowStamp(),source:'capture'};S.tasks.push(t);saveItem('tasks',t);$('#cap').value='';render();toast('Task saved. Open it to add an area or date.')};
$('#asIdea').onclick=()=>{const r=rawSplit();if(!r||!db)return;const i={id:newId('ideas'),title:r.title,summary:r.rest,area:'',stage:'parked',chatUrl:'',notes:'',log:[],createdAt:nowStamp(),stageAt:nowStamp()};S.ideas.push(i);saveItem('ideas',i);$('#cap').value='';render();toast('Idea parked.')};

async function sortCapture(){
  const v=$('#cap').value.trim();if(!v||!sample)return;
  $('#capNote').textContent='Sorting…';$('#sortBtn').disabled=true;
  const ctx={today:today(),areas:AREAS.filter(a=>!a.archived).map(a=>({id:a.id,name:a.name})),projects:S.projects.filter(p=>p.status!=='done'&&p.status!=='dropped').map(p=>({id:p.id,title:p.title,area:p.area}))};
  const prompt=`Sort Joey's raw note into tracker items. Joey is Industry Relations Coordinator at the University of Illinois School of Art & Design. Return ONLY JSON: {"items":[{"kind":"task"|"idea"|"log","title":string,"area":areaId|"","projectId":projectId|null,"due":"YYYY-MM-DD"|null,"status":"todo"|"waiting","waitingOn":string,"summary":string,"why":string}],"removedStudentNames":boolean}
Rules:
- A task is something Joey must do. An idea is something he might do someday or wants to think about. "log" is a note or update that belongs on an existing project (needs projectId); put the note text in summary.
- Split a messy note into several items when it holds several.
- Resolve relative dates ("Friday", "next week") against today. Leave due null when none is given.
- If he is waiting for someone else, status "waiting" and name who in waitingOn.
- Pick the closest project from the list when one clearly fits.
- NEVER include a student's name or identifying details. Replace with "a student" and set removedStudentNames true. Employer and partner contact names are fine.
- why: under 12 words on how you sorted it.
CONTEXT: ${JSON.stringify(ctx)}
NOTE:
${v}`;
  try{
    const r=await sample(prompt,{modelTier:'quick'});const res=JSON.parse((r.text.match(/\{[\s\S]*\}/)||['{}'])[0]);
    S.preview=(res?.items||[]).map(x=>({inc:true,kind:['task','idea','log'].includes(x.kind)?x.kind:'task',title:String(x.title||'').slice(0,200),area:area(x.area)?x.area:'',projectId:proj(x.projectId)?x.projectId:null,due:/^\d{4}-\d\d-\d\d$/.test(x.due||'')?x.due:'',status:x.status==='waiting'?'waiting':'todo',waitingOn:String(x.waitingOn||''),summary:String(x.summary||''),why:String(x.why||'')}));
    $('#capNote').textContent=res?.removedStudentNames?'Student names were removed.':'';
    if(!S.preview.length)$('#capNote').textContent='Nothing to sort. Save it directly instead.';
    drawPreview();
  }catch(e){$('#capNote').textContent=e?.code==='rate_limited'?'Claude is busy. Try again in a minute.':e?.code==='not_granted'?'Claude is not available here. Use the save buttons.':'Could not sort that. Use the save buttons.';if(e?.code==='not_granted')$('#sortBtn').hidden=true}
  $('#sortBtn').disabled=false;
}
function drawPreview(){
  const p=$('#preview');if(!S.preview.length){p.innerHTML='';return}
  p.innerHTML=S.preview.map((x,i)=>`<div class="pv"><input type="checkbox" data-pi="${i}" data-k="inc" ${x.inc?'checked':''} aria-label="Include" style="width:22px;height:22px">
   <select data-pi="${i}" data-k="kind" aria-label="Kind"><option value="task"${x.kind==='task'?' selected':''}>Task</option><option value="idea"${x.kind==='idea'?' selected':''}>Idea</option><option value="log"${x.kind==='log'?' selected':''}>Log note</option></select>
   <input type="text" data-pi="${i}" data-k="title" value="${esc(x.title)}" aria-label="Title">
   <select data-pi="${i}" data-k="area" aria-label="Area">${areaOpts(x.area)}</select>
   <select data-pi="${i}" data-k="projectId" aria-label="Project">${projOpts(x.projectId)}</select>
   <input type="date" data-pi="${i}" data-k="due" value="${esc(x.due)}" aria-label="Due"${x.kind==='task'?'':' disabled'}>
   <div class="why">${x.status==='waiting'?`Waiting on ${esc(x.waitingOn||'someone')}. `:''}${esc(x.summary)}${x.why?` <em>(${esc(x.why)})</em>`:''}</div></div>`).join('')+
   `<div class="row"><button class="btn pri" id="pvSave">Save ${S.preview.filter(x=>x.inc).length}</button><button class="btn" id="pvCancel">Discard</button></div>`;
  p.querySelectorAll('[data-pi]').forEach(el=>el.onchange=()=>{const x=S.preview[+el.dataset.pi];x[el.dataset.k]=el.type==='checkbox'?el.checked:el.value;if(el.dataset.k==='projectId'&&el.value&&!x.area)x.area=proj(el.value)?.area||'';drawPreview()});
  $('#pvCancel').onclick=()=>{S.preview=[];drawPreview();maybeCollapse()};
  $('#pvSave').onclick=()=>{let n=0;
    for(const x of S.preview.filter(y=>y.inc)){
      if(x.kind==='task'){const t={id:newId('tasks'),title:x.title,area:x.area,projectId:x.projectId||null,due:x.due||null,status:x.status,waitingOn:x.waitingOn,waitingSince:x.status==='waiting'?today():null,notes:x.summary,createdAt:nowStamp(),source:'capture'};S.tasks.push(t);saveItem('tasks',t)}
      else if(x.kind==='idea'){const i={id:newId('ideas'),title:x.title,summary:x.summary,area:x.area,stage:'parked',chatUrl:'',notes:'',log:[],createdAt:nowStamp(),stageAt:nowStamp()};S.ideas.push(i);saveItem('ideas',i)}
      else{const p=proj(x.projectId);if(!p)continue;const y={...p,log:[...(p.log||[]),{d:today(),t:x.summary||x.title}]};S.projects[S.projects.findIndex(z=>z.id===p.id)]=y;saveItem('projects',y)}
      n++}
    S.preview=[];$('#cap').value='';drawPreview();render();maybeCollapse();toast(`Saved ${n} item${n===1?'':'s'}.`)};
}
$('#sortBtn').onclick=sortCapture;
const capEl=$('.cap');
$('#cap').addEventListener('focus',()=>capEl.classList.remove('collapsed'));
const maybeCollapse=()=>{if(!$('#cap').value.trim()&&!S.preview.length&&!listening)capEl.classList.add('collapsed')};
document.addEventListener('click',e=>{if(!capEl.contains(e.target)&&document.activeElement!==$('#cap'))maybeCollapse()});
['#asTask','#asIdea'].forEach(q=>$(q).addEventListener('click',()=>setTimeout(maybeCollapse,0)));
$('#cap').addEventListener('keydown',e=>{if(e.key==='Enter'&&(e.metaKey||e.ctrlKey)){e.preventDefault();sample?sortCapture():$('#asTask').click()}});

let listening=false;
$('#micBtn').onclick=()=>{if(!dict)return;if(listening){dict.stop().catch(()=>{});return}
  dict.start().catch(e=>{if(e?.code==='not_granted')$('#micBtn').hidden=true})};

