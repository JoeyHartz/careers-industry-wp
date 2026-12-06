/* ---------- work page ---------- */
const BASECFG={items:'tasks',layout:'list',group:'area',sort:'due',dir:1,showDone:false,doneRange:'all',f:{q:'',areas:[],grp:'',project:'',statuses:[],pstatuses:[],due:'',owner:'',partner:'',rec:''},cols:['title','project','area','status','due','owner'],pcols:['title','area','status','target','progress']};
function normCfg(c){const b=clone(BASECFG);c=c||{};return {...b,...c,f:{...b.f,...(c.f||{})},cols:Array.isArray(c.cols)&&c.cols.length?c.cols:b.cols,pcols:Array.isArray(c.pcols)&&c.pcols.length?c.pcols:b.pcols}}
const mkv=(id,name,o)=>({id,name,cfg:normCfg(o)});
const PRESETS=[mkv('v-area','By area',{}),mkv('v-board','Board',{layout:'board',group:'status',showDone:true,doneRange:'14'}),mkv('v-done','Done',{group:'donemonth',showDone:true,sort:'done',dir:-1,f:{statuses:['done']}}),mkv('v-deleg','Delegated',{layout:'table',group:'none',f:{owner:'__any'},cols:['title','owner','project','status','due']}),mkv('v-rec','Recurring duties',{layout:'table',group:'none',f:{rec:'repeat'},cols:['title','repeat','area','due','status']})];
const views=()=>{const v=setg('views');return v&&Array.isArray(v.views)?v.views:clone(PRESETS)};
const defView=()=>{const v=setg('views');const vs=views();return vs.find(x=>x.id===v?.defaultId)||vs[0]};
function setView(id){const v=views().find(x=>x.id===id)||defView();if(!v){S.viewId=null;S.wv=normCfg({});return}S.viewId=v.id;S.wv=normCfg(clone(v.cfg));S.naming=false;saveLast()}
function saveLast(){try{localStorage.setItem('trk.wv',JSON.stringify({id:S.viewId,cfg:S.wv}))}catch(_){}}
function initWv(){try{const l=JSON.parse(localStorage.getItem('trk.wv')||'null');if(l&&l.cfg){S.viewId=l.id;S.wv=normCfg(l.cfg);return}}catch(_){}setView(defView()?.id)}
const wvEdited=()=>{const v=views().find(x=>x.id===S.viewId);return !v||JSON.stringify(normCfg(v.cfg))!==JSON.stringify(S.wv)};
function wset(fn){fn(S.wv);saveLast();render()}
function saveViews(list,defId){saveSet('views',{views:list,defaultId:defId??(setg('views')?.defaultId||list[0]?.id||null)})}
const T_GROUPS={area:'Area',project:'Project',status:'Status',due:'Due',owner:'Owner',partner:'Partner',group:'Step group',donemonth:'Done month',none:'No grouping'};
const P_GROUPS={area:'Area',status:'Status',none:'No grouping'};
const T_SORT={due:'Due date',title:'Title',area:'Area',status:'Status',project:'Project',owner:'Owner',done:'Done date',updated:'Last updated',created:'Created'};
const P_SORT={target:'Target date',title:'Title',area:'Area',status:'Status',updated:'Last updated'};
const TCOLS={title:'Task',project:'Project',area:'Area',status:'Status',due:'Due',owner:'Owner',partner:'Partner',repeat:'Repeats',group:'Step group',done:'Done on',updated:'Updated',by:'Changed by'};
const PCOLS={title:'Project',area:'Area',status:'Status',target:'Target date',progress:'Open / total',updated:'Updated',by:'Changed by'};
const DUEF={'':'Any date',overdue:'Overdue',today:'Due today',week:'Due this week',two:'Next 2 weeks',later:'Later',nodate:'No date',dated:'Has a date'};
const RECF={'':'All tasks',repeat:'Recurring only',event:'Planning reminders only',once:'One-off only'};
const DONER={'all':'Any time','7':'Last 7 days','14':'Last 14 days','30':'Last 30 days','90':'Last 90 days','365':'Last year'};
const aIdx=id=>{const i=AREAS.findIndex(a=>a.id===area(id)?.id);return i<0?999:i};
const SO={todo:0,doing:1,waiting:2,done:3},PSO2={active:0,planning:1,someday:2,done:3,dropped:4};
const ownerOpts=sel=>`<option value="">You</option>${[...new Set([...ownerNames(),...(sel?[sel]:[])])].map(n=>`<option${n===sel?' selected':''}>${esc(n)}</option>`).join('')}`;
function dueBucket(t){const td=today();if(!t.due)return'none';if(t.due<td)return'over';if(t.due<=addDays(td,6))return'week';if(t.due<=addDays(td,13))return'two';return'later'}
function inDone(d,r){if(r==='all'||!r)return true;return (d||'')>=addDays(today(),-(+r))}
function wTasks(){const v=S.wv,f=v.f,q=(f.q||'').toLowerCase(),td=today();const wantDone=v.showDone||f.statuses.includes('done');
  return S.tasks.filter(t=>{
    if(t.status==='done'){if(!wantDone||!inDone(t.doneAt,v.doneRange))return false}
    if(f.statuses.length&&!f.statuses.includes(t.status))return false;
    const aid=area(t.area)?.id||'';
    if(f.areas.length&&!f.areas.includes(aid))return false;
    if(f.grp&&area(t.area)?.g!==f.grp)return false;
    if(f.project&&(f.project==='__none'?!!t.projectId:t.projectId!==f.project))return false;
    if(f.owner&&(f.owner==='__me'?!!t.owner:f.owner==='__any'?!t.owner:t.owner!==f.owner))return false;
    if(f.partner&&t.partnerId!==f.partner)return false;
    const rp=!!(t.repeat&&t.repeat.unit);
    if(f.rec==='repeat'&&!rp)return false;if(f.rec==='event'&&!t.eventTemplateId)return false;if(f.rec==='once'&&rp)return false;
    if(f.due){const b=dueBucket(t);if(f.due==='overdue'&&b!=='over')return false;if(f.due==='today'&&t.due!==td)return false;if(f.due==='week'&&b!=='week')return false;if(f.due==='two'&&b!=='two')return false;if(f.due==='later'&&b!=='later')return false;if(f.due==='nodate'&&t.due)return false;if(f.due==='dated'&&!t.due)return false}
    if(q&&!([t.title,t.notes,t.group,t.owner,proj(t.projectId)?.title,partner(t.partnerId)?.name].join(' ').toLowerCase().includes(q)))return false;
    return true})}
function wProjects(){const v=S.wv,f=v.f,q=(f.q||'').toLowerCase();const ps=f.pstatuses||[];
  return S.projects.filter(p=>{const closed=p.status==='done'||p.status==='dropped';
    if(closed&&!v.showDone&&!ps.includes(p.status))return false;if(ps.length&&!ps.includes(p.status))return false;
    const aid=area(p.area)?.id||'';if(f.areas.length&&!f.areas.includes(aid))return false;if(f.grp&&area(p.area)?.g!==f.grp)return false;
    if(q&&!([p.title,p.summary].join(' ').toLowerCase().includes(q)))return false;return true})}
function sortT(ts){const v=S.wv,d=v.dir||1;const C={due:byDue,title:byTitle,area:(a,b)=>aIdx(a.area)-aIdx(b.area),status:(a,b)=>SO[a.status]-SO[b.status],project:(a,b)=>(proj(a.projectId)?.title||'~').localeCompare(proj(b.projectId)?.title||'~'),owner:(a,b)=>(a.owner||'').localeCompare(b.owner||''),done:(a,b)=>(a.doneAt||'').localeCompare(b.doneAt||''),updated:(a,b)=>(a.updatedAt||'').localeCompare(b.updatedAt||''),created:(a,b)=>(a.createdAt||'').localeCompare(b.createdAt||'')};const c=C[v.sort]||byDue;return [...ts].sort((a,b)=>c(a,b)*d||byTitle(a,b))}
function sortP(ps){const v=S.wv,d=v.dir||1;const C={target:(a,b)=>(a.targetDate||'9999').localeCompare(b.targetDate||'9999'),title:byTitle,area:(a,b)=>aIdx(a.area)-aIdx(b.area),status:(a,b)=>(PSO2[a.status]??9)-(PSO2[b.status]??9),updated:(a,b)=>(a.updatedAt||'').localeCompare(b.updatedAt||''),progress:(a,b)=>pOpen(a)-pOpen(b)};const c=C[v.sort]||C.title;return [...ps].sort((a,b)=>c(a,b)*d||byTitle(a,b))}
const pOpen=p=>S.tasks.filter(t=>t.projectId===p.id&&t.status!=='done').length;
function areaList(){const f=S.wv.f;return AREAS.filter(a=>(!a.archived||S.tasks.some(t=>t.area===a.id&&t.status!=='done'))&&(!f.areas.length||f.areas.includes(a.id))&&(!f.grp||a.g===f.grp))}
function tGroups(ts,key,board){const v=S.wv;
  if(key==='none')return [{k:'all',label:'All tasks',items:ts}];
  if(key==='status'){let st=['todo','doing','waiting'];if(v.showDone||v.f.statuses.includes('done'))st.push('done');if(v.f.statuses.length)st=st.filter(x=>v.f.statuses.includes(x));return st.map(x=>({k:x,label:TS[x],chip:stChip('task',x),items:ts.filter(t=>t.status===x),drop:'status|'+x}))}
  if(key==='area'){const g=areaList().map(a=>({k:a.id,label:a.name+(a.archived?' (archived)':''),items:ts.filter(t=>area(t.area)?.id===a.id),drop:'area|'+a.id,area:a}));if(!v.f.areas.length||v.f.areas.includes(''))g.push({k:'',label:'No area',items:ts.filter(t=>!area(t.area)),drop:'area|'});return g}
  if(key==='project'){const ids=new Set(ts.map(t=>t.projectId).filter(Boolean));const ps=S.projects.filter(p=>ids.has(p.id)||(board&&p.status!=='done'&&p.status!=='dropped'&&(!v.f.areas.length||v.f.areas.includes(area(p.area)?.id||''))&&(!v.f.project||v.f.project===p.id))).sort(byTitle);return [...ps.map(p=>({k:p.id,label:p.title,items:ts.filter(t=>t.projectId===p.id),drop:'projectId|'+p.id,proj:p})),{k:'__none',label:'No project',items:ts.filter(t=>!proj(t.projectId)),drop:'projectId|'}]}
  if(key==='due')return [['over','Overdue'],['week','This week'],['two','Next 2 weeks'],['later','Later'],['none','No date']].map(([k,l])=>({k,label:l,items:ts.filter(t=>dueBucket(t)===k),drop:k==='over'?null:'dueb|'+k}));
  if(key==='owner'){const ns=[...new Set([...OWNERS.map(o=>o.name),...ts.map(t=>t.owner).filter(Boolean)])];return [{k:'',label:'You',items:ts.filter(t=>!t.owner),drop:'owner|'},...ns.map(n=>({k:n,label:n,items:ts.filter(t=>t.owner===n),drop:'owner|'+n}))]}
  if(key==='partner'){const ids=[...new Set(ts.map(t=>t.partnerId).filter(id=>partner(id)))];return [...ids.map(id=>({k:id,label:partner(id).name,items:ts.filter(t=>t.partnerId===id),drop:'partnerId|'+id})).sort((a,b)=>a.label.localeCompare(b.label)),{k:'__none',label:'No partner',items:ts.filter(t=>!partner(t.partnerId)),drop:'partnerId|'}]}
  if(key==='group'){const gs=[...new Set(ts.map(t=>t.group).filter(Boolean))].sort();return [...gs.map(g=>({k:g,label:g,items:ts.filter(t=>t.group===g),drop:'group|'+g})),{k:'',label:'No step group',items:ts.filter(t=>!t.group),drop:'group|'}]}
  if(key==='donemonth'){const ms=[...new Set(ts.filter(t=>t.status==='done').map(t=>(t.doneAt||'Undated').slice(0,7)))].sort().reverse();const op=ts.filter(t=>t.status!=='done');return [...(op.length?[{k:'open',label:'Not done yet',items:op}]:[]),...ms.map(m=>({k:m,label:m==='Undated'?'Undated':new Date(m+'-15T12:00:00').toLocaleDateString('en-US',{month:'long',year:'numeric'}),items:ts.filter(t=>t.status==='done'&&(t.doneAt||'Undated').slice(0,7)===m)}))]}
  return [{k:'all',label:'All tasks',items:ts}]}
function pGroups(ps,key){if(key==='status')return Object.keys(PS).filter(k=>S.wv.showDone||!['done','dropped'].includes(k)||S.wv.f.pstatuses.includes(k)).filter(k=>!S.wv.f.pstatuses.length||S.wv.f.pstatuses.includes(k)).map(k=>({k,label:PS[k],chip:stChip('project',k),items:ps.filter(p=>p.status===k),drop:'status|'+k}));
  if(key==='area')return [...areaList().map(a=>({k:a.id,label:a.name,items:ps.filter(p=>area(p.area)?.id===a.id),drop:'area|'+a.id,area:a})),{k:'',label:'No area',items:ps.filter(p=>!area(p.area)),drop:'area|'}];
  return [{k:'all',label:'All projects',items:ps}]}
const filtersOn=()=>{const v=S.wv,f=v.f;const P=v.items==='projects';const c=[];
  if(f.q)c.push(['q',`“${f.q}”`]);if(f.areas.length)c.push(['areas','Area: '+f.areas.map(a=>a?aShort(a):'No area').join(', ')]);if(f.grp)c.push(['grp','Group: '+(GROUPS.find(g=>g.id===f.grp)?.name||f.grp)]);
  if(P){if(f.pstatuses.length)c.push(['pstatuses','Status: '+f.pstatuses.map(k=>PS[k]).join(', ')])}
  else{if(f.statuses.length)c.push(['statuses','Status: '+f.statuses.map(k=>TS[k]).join(', ')]);if(f.project)c.push(['project','Project: '+(f.project==='__none'?'None':proj(f.project)?.title||'?')]);if(f.due)c.push(['due',DUEF[f.due]]);if(f.owner)c.push(['owner','Owner: '+(f.owner==='__me'?'You':f.owner==='__any'?'Anyone but you':f.owner)]);if(f.partner)c.push(['partner','Partner: '+(partner(f.partner)?.name||'?')]);if(f.rec)c.push(['rec',RECF[f.rec]])}
  if(v.showDone)c.push(['showDone',P?'Showing done and dropped':'Showing done'+(v.doneRange!=='all'?` (${DONER[v.doneRange].toLowerCase()})`:'')]);return c};
function wHeaderBtns(g,P){if(P)return '';const b=[];if(g.drop&&g.drop!=='status|done'&&!g.drop.startsWith('dueb|over'))b.push(`<button class="btn sm" data-wadd="${esc(g.drop)}">+ Task</button>`);if(g.area)b.push(`<button class="btn sm" data-newproj="${esc(g.area.id)}">+ Project</button>`);return b.join('')}
function projHead(p,a){const ts=S.tasks.filter(t=>t.projectId===p.id);const dn=ts.filter(t=>t.status==='done').length;const pct=ts.length?Math.round(dn/ts.length*100):0;
  return `<div class="sh"><button class="t" data-open="project:${esc(p.id)}">${esc(p.title)}</button>${stChip('project',p.status)}${p.targetDate?`<span class="chip">${esc(fmt(p.targetDate))}</span>`:''}<span class="gb"><span class="note">${ts.length-dn} open of ${ts.length}</span><span class="bar"><i style="width:${pct}%"></i></span><button class="btn sm" data-wadd="ap|${esc((a||p.area||'')+'~'+p.id)}">+ Task</button></span></div>`}
function wList(ts,P){const v=S.wv;const op=k=>S.collapsed.has('w:'+v.group+':'+k)?'':' open';
  if(P){const gs=pGroups(sortP(ts),v.group);return gs.filter(g=>g.items.length||g.area||v.group==='status').map(g=>`<details class="wsec"${op(g.k)} data-ck="w:${esc(v.group)}:${esc(g.k)}"><summary>${g.chip||esc(g.label)} <span class="ct">${g.items.length}</span><span class="gb">${g.area?`<button class="btn sm" data-newproj="${esc(g.area.id)}">+ Project</button>`:''}</span></summary><div class="list"${g.drop?` data-drop="pset:${esc(g.drop)}"`:''}>${g.items.map(p=>`<div class="it" draggable="true" data-drag="project:${esc(p.id)}"><span></span><div><button class="t" data-open="project:${esc(p.id)}">${esc(p.title)}</button><div class="meta">${stChip('project',p.status)}<span class="chip"${aSw(p.area)}>${esc(aShort(p.area))}</span>${p.targetDate?`<span class="chip">${esc(fmt(p.targetDate))}</span>`:''}</div></div><span class="due">${pOpen(p)} open</span></div>`).join('')||'<p class="empty">None</p>'}</div></details>`).join('')||'<p class="empty">No projects match.</p>'}
  const filt=(v.f.q||v.f.statuses.length||v.f.due||v.f.owner||v.f.partner||v.f.rec||v.f.project);
  const gs=tGroups(sortT(ts),v.group,false);
  const out=gs.filter(g=>g.items.length||(g.area&&!filt)).map(g=>{let body;
    if(v.group==='area'){const aid=g.k;const pids=[...new Set(g.items.map(t=>t.projectId).filter(id=>proj(id)))];if(!filt)S.projects.filter(p=>area(p.area)?.id===aid&&p.status!=='done'&&p.status!=='dropped').forEach(p=>{if(!pids.includes(p.id))pids.push(p.id)});
      const ps=pids.map(proj).sort((a,b)=>(PSO2[a.status]??9)-(PSO2[b.status]??9)||byTitle(a,b));const loose=g.items.filter(t=>!proj(t.projectId));
      body=ps.map(p=>`<div class="wsub">${projHead(p,aid)}<div class="list" data-drop="set:ap|${esc(aid+'~'+p.id)}">${g.items.filter(t=>t.projectId===p.id).map(taskRow).join('')}</div></div>`).join('')+(loose.length?`<div class="wsub"><div class="sh"><span class="note">No project</span></div><div class="list" data-drop="set:ap|${esc(aid+'~')}">${loose.map(taskRow).join('')}</div></div>`:!ps.length?`<div class="list" data-drop="set:ap|${esc(aid+'~')}"><p class="empty">No tasks in this area.</p></div>`:'')}
    else if(v.group==='project'&&g.proj){body=`<div class="wsub">${projHead(g.proj)}<div class="list" data-drop="set:${esc(g.drop)}">${g.items.map(taskRow).join('')}</div></div>`}
    else body=`<div class="list"${g.drop?` data-drop="set:${esc(g.drop)}"`:''}>${g.items.map(taskRow).join('')||'<p class="empty">Nothing here.</p>'}</div>`;
    return `<details class="wsec"${op(g.k)} data-ck="w:${esc(v.group)}:${esc(g.k)}"><summary${g.area?aSw(g.area.id):''}>${g.chip||esc(g.label)} <span class="ct">${g.items.length}</span><span class="gb">${wHeaderBtns(g,P)}</span></summary>${body}</details>`}).join('');
  return out||'<p class="empty">No tasks match these filters.</p>'}
function wBoard(ts,P){const v=S.wv;const key=P?(v.group==='none'?'status':v.group):(v.group==='none'?'status':v.group);
  const gs=P?pGroups(sortP(ts),key):tGroups(sortT(ts),key,true);
  const card=t=>{const pk=S.selMode&&S.sel.has(t.id);return `<div class="card${pk?' picked':''}" draggable="true" data-drag="task:${esc(t.id)}"><button class="t" ${S.selMode?`data-pick="${esc(t.id)}" aria-pressed="${pk}"`:`data-open="task:${esc(t.id)}"`}>${esc(t.title)}</button><div class="meta" style="margin-top:6px">${key==='status'?(S.selMode?'':`<button class="chip lz c-${LCOL.task[t.status]||'neutral'} po" data-qe="status:${esc(t.id)}">Move ▸</button>`):S.selMode?stChip('task',t.status):stChip('task',t.status,` data-qe="status:${esc(t.id)}" title="Change status"`)}${key!=='project'&&proj(t.projectId)?(S.selMode?`<span class="chip b">${esc(proj(t.projectId).title)}</span>`:`<button class="chip b" data-qe="projectId:${esc(t.id)}" title="Change project">${esc(proj(t.projectId).title)}</button>`):''}${key==='area'?(S.selMode?'':`<button class="chip po" data-qe="area:${esc(t.id)}">Move ▸</button>`):S.selMode?`<span class="chip"${aSw(t.area)}>${esc(aShort(t.area))}</span>`:`<button class="chip"${aSw(t.area)} data-qe="area:${esc(t.id)}" title="Change area">${esc(aShort(t.area))}</button>`}${t.due?`<span class="chip${t.due<today()&&t.status!=='done'?' r':''}">${esc(fmt(t.due))}</span>`:''}${t.repeat&&t.repeat.unit?`<span class="chip rp">${esc(repLbl(t.repeat))}</span>`:''}${t.status==='waiting'?`<span class="chip w">${esc(t.waitingOn||'someone')}</span>`:''}${t.owner&&key!=='owner'?`<span class="chip o">${esc(t.owner)}</span>`:''}</div></div>`};
  const pcard=p=>`<div class="card" draggable="true" data-drag="project:${esc(p.id)}"><button class="t" data-open="project:${esc(p.id)}">${esc(p.title)}</button><div class="meta" style="margin-top:6px">${key!=='status'?stChip('project',p.status):''}${key!=='area'?`<span class="chip"${aSw(p.area)}>${esc(aShort(p.area))}</span>`:''}${p.targetDate?`<span class="chip">${esc(fmt(p.targetDate))}</span>`:''}<span class="chip">${pOpen(p)} open</span></div></div>`;
  return `<div class="board wb" style="--n:${gs.length}">${gs.map(g=>`<div class="lane"${g.drop?` data-drop="${P?'pset':'set'}:${esc(g.drop)}"`:''}><h2>${esc(g.label)} <span class="ct">${g.items.length}</span></h2>${g.items.map(P?pcard:card).join('')||'<p class="empty">Empty</p>'}${!P&&g.drop&&g.drop!=='status|done'?`<button class="btn sm" data-wadd="${esc(g.drop)}" style="margin-top:4px">+ Task</button>`:''}</div>`).join('')}</div>`}
function wTable(ts,P){const v=S.wv;const cols=P?v.pcols:v.cols;const CM=P?PCOLS:TCOLS;const sortable=P?P_SORT:T_SORT;
  const th=c=>{const sk=c==='target'?'target':c==='done'?'done':c;const can=sortable[sk]||c==='progress';return `<th>${can?`<button data-wsort="${c}">${esc(CM[c])}${v.sort===sk?(v.dir>0?' ↑':' ↓'):''}</button>`:esc(CM[c])}</th>`};
  const td=today();
  const cellT=(t,c)=>{const id=esc(t.id);switch(c){
    case 'title':return `<td><button class="t" data-open="task:${id}">${esc(t.title)}</button></td>`;
    case 'project':return `<td><select data-cell="projectId|${id}" aria-label="Project">${projOpts(t.projectId)}</select></td>`;
    case 'area':return `<td><select data-cell="area|${id}" aria-label="Area">${areaOpts(t.area)}</select></td>`;
    case 'status':return `<td><select data-cell="status|${id}" aria-label="Status">${optsOf(TS,t.status)}</select></td>`;
    case 'due':return `<td><input type="date" data-cell="due|${id}" value="${esc(t.due||'')}" aria-label="Due"${t.due&&t.due<td&&t.status!=='done'?' style="color:var(--red)"':''}></td>`;
    case 'owner':return `<td><select data-cell="owner|${id}" aria-label="Owner">${ownerOpts(t.owner||'')}</select></td>`;
    case 'partner':return `<td>${partner(t.partnerId)?`<button class="t" data-open="partner:${esc(t.partnerId)}">${esc(partner(t.partnerId).name)}</button>`:''}</td>`;
    case 'repeat':return `<td>${esc(repLbl(t.repeat))}${t.eventTemplateId?' · event':''}</td>`;
    case 'group':return `<td>${esc(t.group||'')}</td>`;
    case 'done':return `<td>${esc(fmt(t.doneAt))}</td>`;
    case 'updated':return `<td>${esc(fmt((t.updatedAt||'').slice(0,10)))}</td>`;
    case 'by':return `<td>${esc([whoChanged(t,true),ago(t.updatedAt)].filter(Boolean).join(', '))}</td>`}return '<td></td>'};
  const cellP=(p,c)=>{const id=esc(p.id);switch(c){
    case 'title':return `<td><button class="t" data-open="project:${id}">${esc(p.title)}</button></td>`;
    case 'area':return `<td><select data-pcell="area|${id}" aria-label="Area">${areaOpts(p.area)}</select></td>`;
    case 'status':return `<td><select data-pcell="status|${id}" aria-label="Status">${optsOf(PS,p.status)}</select></td>`;
    case 'target':return `<td><input type="date" data-pcell="targetDate|${id}" value="${esc(p.targetDate||'')}" aria-label="Target date"></td>`;
    case 'progress':{const n=S.tasks.filter(t=>t.projectId===p.id).length;return `<td>${pOpen(p)} / ${n}</td>`}
    case 'updated':return `<td>${esc(fmt((p.updatedAt||'').slice(0,10)))}</td>`;
    case 'by':return `<td>${esc([whoChanged(p,true),ago(p.updatedAt)].filter(Boolean).join(', '))}</td>`}return '<td></td>'};
  const rows=P?sortP(ts).map(p=>`<tr>${cols.map(c=>cellP(p,c)).join('')}</tr>`):sortT(ts).map(t=>{const pk=S.selMode&&S.sel.has(t.id);return `<tr class="${pk?'picked':''}"><td style="width:36px">${S.selMode?`<button class="ck pick${pk?' on':''}" data-pick="${esc(t.id)}" aria-label="Select" aria-pressed="${pk}"><span></span></button>`:`<button class="ck${t.status==='done'?' on':''}" data-done="${esc(t.id)}" aria-label="Mark done"><span></span></button>`}</td>${cols.map(c=>cellT(t,c)).join('')}</tr>`});
  return rows.length?`<div class="tblwrap"><table class="wt"><thead><tr>${P?'':'<th></th>'}${cols.map(th).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table></div>`:`<p class="empty">No ${P?'projects':'tasks'} match these filters.</p>`}
function workView(){if(!S.wv)initWv();const v=S.wv,f=v.f,P=v.items==='projects';
  const L=v.layout==='table'&&innerWidth<700?'list':v.layout;const ed=wvEdited();const vs=views();const chips=filtersOn();
  const G=P?P_GROUPS:T_GROUPS;if(!G[v.group])v.group=P?'status':'area';const SRT=P?P_SORT:T_SORT;if(!SRT[v.sort]&&v.sort!=='progress')v.sort=P?'target':'due';
  const nf=chips.length;
  const bar=`<div class="wbar${S.fOpen?' open':''}"><div class="row">
   <select id="wView" aria-label="Saved view">${vs.map(x=>`<option value="${esc(x.id)}"${x.id===S.viewId?' selected':''}>${esc(x.name)}</option>`).join('')}${vs.some(x=>x.id===S.viewId)?'':'<option value="" selected>Unsaved view</option>'}</select>
   ${ed?`<span class="chip lz c-amber">Edited</span>${vs.some(x=>x.id===S.viewId)?'<button class="btn sm" data-wv="save">Save</button>':''}<button class="btn sm" data-wv="discard">Discard</button>`:''}
   ${S.naming?`<input id="wvName" type="text" placeholder="Name this view" aria-label="View name"><button class="btn pri sm" data-wv="nameok">Save view</button><button class="btn sm" data-wv="namecancel">Cancel</button>`:'<button class="btn sm wopt" data-wv="saveas">Save as new view</button>'}
   <span class="seg wopt" role="group" aria-label="Items">${[['tasks','Tasks'],['projects','Projects']].map(([k,l])=>`<button data-witems="${k}" class="${v.items===k?'on':''}" aria-pressed="${v.items===k}">${l}</button>`).join('')}</span>
   <span class="seg wopt" role="group" aria-label="Layout">${[['list','List'],['board','Board'],['table','Table']].map(([k,l])=>`<button data-wlayout="${k}" class="${v.layout===k?'on':''}" aria-pressed="${v.layout===k}">${l}</button>`).join('')}</span>
   ${L!=='table'?`<label class="l wopt">${L==='board'?'Columns':'Group by'} <select id="wGroup">${Object.entries(G).filter(([k])=>!(L==='board'&&(k==='none'||k==='donemonth'))).map(([k,l])=>`<option value="${k}"${v.group===k?' selected':''}>${l}</option>`).join('')}</select></label>`:''}
   <label class="l wopt">Sort <select id="wSort">${Object.entries(SRT).map(([k,l])=>`<option value="${k}"${v.sort===k?' selected':''}>${l}</option>`).join('')}</select></label><button class="btn sm wopt" data-wv="dir" aria-label="Reverse sort" title="Reverse sort">${v.dir>0?'↑':'↓'}</button>
   ${L==='table'?'<button class="btn sm wopt" data-wv="cols">Columns</button>':''}
   <button class="btn sm wfbtn${S.fOpen?' on':''}" data-wv="filters" aria-expanded="${!!S.fOpen}"><span class="phone-only">${S.fOpen?'Done':'Options'}</span><span class="desk-only">${S.fOpen?'Fewer filters':'More filters'}</span>${nf&&!S.fOpen?`, ${nf} on`:''}</button></div>
  <div class="wfil${S.fOpen?' open':''}">
   <input id="wq" type="search" placeholder="Search ${P?'projects':'tasks'}" value="${esc(f.q)}" aria-label="Search">
   <button class="btn sm${f.areas.length?' on':''}" data-wv="areas">Area${f.areas.length?` (${f.areas.length})`:''}</button>
   <select class="wmore" id="wGrp" aria-label="Area group"><option value="">All groups</option>${GROUPS.map(g=>`<option value="${esc(g.id)}"${f.grp===g.id?' selected':''}>${esc(g.name)}</option>`).join('')}</select>
   <button class="btn sm${(P?f.pstatuses:f.statuses).length?' on':''}" data-wv="${P?'pstatuses':'statuses'}">Status${(P?f.pstatuses:f.statuses).length?` (${(P?f.pstatuses:f.statuses).length})`:''}</button>
   ${P?'':`<select class="wmore" id="wProj" aria-label="Project"><option value="">Any project</option><option value="__none"${f.project==='__none'?' selected':''}>No project</option>${[...S.projects].sort(byTitle).map(p=>`<option value="${esc(p.id)}"${f.project===p.id?' selected':''}>${esc(p.title)}</option>`).join('')}</select>
   <select id="wDue" aria-label="Due">${optsOf(DUEF,f.due)}</select>
   <select class="wmore" id="wOwner" aria-label="Owner"><option value="">Any owner</option><option value="__me"${f.owner==='__me'?' selected':''}>You</option><option value="__any"${f.owner==='__any'?' selected':''}>Anyone but you</option>${ownerNames().map(n=>`<option${f.owner===n?' selected':''}>${esc(n)}</option>`).join('')}</select>
   <input class="wmore" id="wPartner" list="partnerNames" placeholder="Partner" value="${esc(partner(f.partner)?.name||'')}" aria-label="Partner" autocomplete="off" style="width:150px">
   <select class="wmore" id="wRec" aria-label="Recurring">${optsOf(RECF,f.rec)}</select>`}
   <label class="l"><input type="checkbox" id="wShowDone"${v.showDone?' checked':''}> Show ${P?'done and dropped':'done'}</label>${v.showDone&&!P?`<select id="wDoneR" aria-label="Done within">${optsOf(DONER,v.doneRange)}</select>`:''}
  </div>
  ${chips.length?`<div class="achips">${chips.map(([k,l])=>`<span class="chip c-blue">${esc(l)}<button data-wclr="${k}" aria-label="Remove filter">✕</button></span>`).join('')}<button class="btn sm" data-wclr="__all">Clear all</button></div>`:''}</div>`;
  const items=P?wProjects():wTasks();
  return bar+(v.layout==='table'&&L==='list'?'<p class="note" style="margin:0 0 8px">Table shows as a list on a phone. Turn the phone sideways or use a computer for the table.</p>':'')+(L==='board'?wBoard(items,P):L==='table'?wTable(items,P):wList(items,P))}
function openPanel(anchor,html,wire){const m=$('#menu');m.innerHTML=`<div class="pnl">${html}</div>`;m.classList.add('open');wire&&wire(m);const r=anchor.getBoundingClientRect();const mh=m.offsetHeight,mw=m.offsetWidth;let top=r.bottom+4;if(top+mh>innerHeight-8)top=Math.max(8,r.top-mh-4);m.style.top=top+'px';m.style.left=Math.max(8,Math.min(r.left,innerWidth-mw-8))+'px'}
function openChecks(anchor,opts,sel,onChange){openPanel(anchor,opts.map(([k,l])=>`<label><input type="checkbox" value="${esc(k)}"${sel.includes(k)?' checked':''}>${esc(l)}</label>`).join('')+'<button class="btn sm" data-pclr="1" style="width:auto;padding:0 8px">Clear</button>',m=>{m.querySelectorAll('input').forEach(i=>i.onchange=()=>onChange([...m.querySelectorAll('input:checked')].map(x=>x.value)));m.querySelector('[data-pclr]').onclick=()=>{m.querySelectorAll('input').forEach(i=>i.checked=false);onChange([])}})}
function openCols(anchor){const P=S.wv.items==='projects';const CM=P?PCOLS:TCOLS;const key=P?'pcols':'cols';
  const draw=m=>{const cur=S.wv[key];const order=[...cur,...Object.keys(CM).filter(k=>!cur.includes(k))];
    m.querySelector('.pnl').innerHTML=order.map(k=>`<div class="colrow"><label><input type="checkbox" data-col="${k}"${cur.includes(k)?' checked':''}${k==='title'?' disabled':''}>${esc(CM[k])}</label><button data-colmv="${k}|-1" aria-label="Move up"${cur.includes(k)?'':' disabled'}>↑</button><button data-colmv="${k}|1" aria-label="Move down"${cur.includes(k)?'':' disabled'}>↓</button></div>`).join('');
    m.querySelectorAll('[data-col]').forEach(i=>i.onchange=()=>{wset(v=>{v[key]=i.checked?[...v[key],i.dataset.col]:v[key].filter(x=>x!==i.dataset.col)});draw(m)});
    m.querySelectorAll('[data-colmv]').forEach(b=>b.onclick=e=>{e.stopPropagation();const [k,d]=b.dataset.colmv.split('|');wset(v=>{const a=v[key];const i=a.indexOf(k),j=i+(+d);if(i<0||j<0||j>=a.length)return;[a[i],a[j]]=[a[j],a[i]]});draw(m)})};
  openPanel(anchor,'',draw)}
function setField(id,field,val){const t=S.tasks.find(x=>x.id===id);if(!t)return;
  if(field==='status'){if(t.status!==val)setStatus(t,val);return}
  const before={...t};
  if(field==='ap'){const [a,p]=val.split('~');t.area=a;t.projectId=p||null}
  else if(field==='dueb'){const td=today();t.due=val==='none'?null:val==='week'?td:val==='two'?addDays(td,7):addDays(td,14)}
  else if(field==='projectId'){t.projectId=val||null;const p=proj(val);if(p&&!t.area)t.area=p.area||''}
  else if(field==='due')t.due=val||null;
  else if(field==='partnerId')t.partnerId=val||null;
  else t[field]=val;
  if(field==='owner'&&val)ensureOwner(val);
  if(JSON.stringify(before)===JSON.stringify(t))return;
  saveItem('tasks',t);render();toast(`Updated: ${t.title}`,()=>{restoreTask(before);render()})}
function setPField(id,field,val){const p=S.projects.find(x=>x.id===id);if(!p||p[field]===val)return;const before={...p};p[field]=field==='targetDate'?(val||null):val;saveItem('projects',p);render();toast(`Updated: ${p.title}`,()=>{restoreDoc('projects',before);render()})}
function quickEdit(b){const [field,id]=b.dataset.qe.split(':');const t=S.tasks.find(x=>x.id===id);if(!t)return;let items;
  if(field==='status')items=Object.keys(TS).map(k=>({l:(t.status===k?'✓ ':'')+TS[k],f:()=>setStatus(t,k)}));
  else if(field==='area')items=[...AREAS.filter(a=>!a.archived).map(a=>({l:(area(t.area)?.id===a.id?'✓ ':'')+a.name,f:()=>setField(id,'area',a.id)})),{l:'No area',f:()=>setField(id,'area','')},'-',{l:'Manage areas…',f:()=>goSet('areas')}];
  else if(field==='projectId')items=[...S.projects.filter(p=>p.status!=='done'&&p.status!=='dropped').sort(byTitle).map(p=>({l:(t.projectId===p.id?'✓ ':'')+p.title,f:()=>setField(id,'projectId',p.id)})),{l:'No project',f:()=>setField(id,'projectId','')}];
  else if(field==='owner')items=[{l:'You',f:()=>setField(id,'owner','')},...ownerNames().map(n=>({l:(t.owner===n?'✓ ':'')+n,f:()=>setField(id,'owner',n)})),'-',{l:'Manage owners…',f:()=>goSet('owners')}];
  if(items)openMenu(b,items)}
function goSet(sec){if(S.open)closeDrawer();S.setSec=sec;if(S.view!=='prefs')location.hash='prefs';else render();setTimeout(()=>document.getElementById('set-'+sec)?.scrollIntoView({block:'start'}),80)}

