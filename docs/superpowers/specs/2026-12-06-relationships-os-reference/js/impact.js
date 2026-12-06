/* impact.js: the Impact tab. Wins, advising counts (never names), kudos and a daily log
   derived from what got finished. Rules live in meta/guide (collections wins, advising, kudos, dayNotes; settings/advising). */
const IM_DEF={topics:[{id:'resume',name:'Resume'},{id:'portfolio',name:'Portfolio'},{id:'job-search',name:'Job search'},{id:'internship',name:'Internship'},{id:'offer',name:'Offer / negotiation'},{id:'grad-school',name:'Grad school'},{id:'other',name:'Other'}],who:['student','alum'],disciplines:['ID','GD','other'],modes:['in person','virtual','email']};
const imSet=()=>{const s=setg('advising')||{};const l=(k)=>Array.isArray(s[k])&&s[k].length?s[k]:IM_DEF[k];return {topics:l('topics'),who:l('who'),disciplines:l('disciplines'),modes:l('modes')}};
const imTopic=id=>imSet().topics.find(t=>t.id===id)?.name||id;
const IM=S.im={topics:[],n:1,who:'student',disc:'',mode:'in person',win:{title:'',impact:'',area:''},kudo:{text:'',from:'',context:'',area:''},days:14,winFor:null,notes:{}};
try{const p=JSON.parse(localStorage.getItem('trk.im')||'{}');['who','disc','mode'].forEach(k=>{if(p[k])IM[k]=p[k]})}catch(_){}
const imKeep=()=>{try{localStorage.setItem('trk.im',JSON.stringify({who:IM.who,disc:IM.disc,mode:IM.mode}))}catch(_){}};
/* semesters: spring Jan-May, summer Jun-Jul, fall Aug-Dec */
function semOf(d){const y=+d.slice(0,4),m=+d.slice(5,7);return m<=5?{k:y+'-1',l:'Spring '+y,start:y+'-01-01'}:m<=7?{k:y+'-2',l:'Summer '+y,start:y+'-06-01'}:{k:y+'-3',l:'Fall '+y,start:y+'-08-01'}}
const advN=a=>Math.max(1,+a.count||1);
const sumN=arr=>arr.reduce((s,a)=>s+advN(a),0);
const doneOn=d=>S.tasks.filter(t=>t.status==='done'&&t.doneAt&&iso(new Date(t.doneAt))===d);
const imChip=(attr,val,on,label)=>`<button class="fchip${on?' on':''}" data-${attr}="${esc(val)}" aria-pressed="${on}">${esc(label)}</button>`;

function impactView(){
  const td=today(),st=imSet(),sem=semOf(td);
  const adv=S.advising,advT=adv.filter(a=>a.date===td),advS=adv.filter(a=>(a.date||'')>=sem.start&&semOf(a.date).k===sem.k);
  const wk0=addDays(td,-((new Date(td+'T12:00:00').getDay()+6)%7));
  const winsS=S.wins.filter(w=>(w.date||'')>=sem.start);
  /* tally */
  const can=IM.topics.length&&IM.disc;
  const tally=`<section class="imtally"><h2>Log advising <span class="ct">${sumN(advT)} today</span></h2>
   <p class="note">Counts only. Never a name. Any 1:1 career help over about 5 minutes; ARTD448 coursework doesn't count.</p>
   <div class="imrow"><span class="iml">Who</span>${st.who.map(w=>imChip('imwho',w,IM.who===w,w==='alum'?'Alum':w==='student'?'Student':w)).join('')}</div>
   <div class="imrow"><span class="iml">Topic <span class="note">1–2</span></span>${st.topics.map(t=>imChip('imtop',t.id,IM.topics.includes(t.id),t.name)).join('')}</div>
   <div class="imrow"><span class="iml">Discipline</span>${st.disciplines.map(x=>imChip('imdisc',x,IM.disc===x,x)).join('')}</div>
   <div class="imrow"><span class="iml">Mode</span>${st.modes.map(x=>imChip('immode',x,IM.mode===x,x[0].toUpperCase()+x.slice(1))).join('')}</div>
   <div class="imrow"><span class="iml">How many</span><button class="btn sm" data-imn="-1" aria-label="Fewer"${IM.n<=1?' disabled':''}>−</button><b class="imn">${IM.n}</b><button class="btn sm" data-imn="1" aria-label="More">+</button>
    <button class="btn pri" data-imlog="1"${can?'':' disabled'}>Log ${IM.n===1?'it':IM.n}</button>${can?'':'<span class="note">Pick a topic and a discipline.</span>'}</div></section>`;
  /* semester summary */
  const byTop=st.topics.map(t=>({t,n:sumN(advS.filter(a=>(a.topics||[]).includes(t.id)))})).filter(x=>x.n);
  const extra=[...new Set(advS.flatMap(a=>a.topics||[]))].filter(id=>!st.topics.some(t=>t.id===id)).map(id=>({t:{id,name:id},n:sumN(advS.filter(a=>(a.topics||[]).includes(id)))}));
  const tops=[...byTop,...extra],tmax=Math.max(1,...tops.map(x=>x.n));
  const bar=(l,n,mx,c)=>`<div class="hb"><span>${esc(l)}</span><span class="tr"><i class="${c||''}" style="width:${Math.round(n/mx*100)}%"></i></span><span class="v">${n}</span></div>`;
  const cut=(k,vals)=>vals.map(v=>[v,sumN(advS.filter(a=>a[k]===v))]).filter(x=>x[1]).map(([v,n])=>`${esc(v)} ${n}`).join(', ');
  const summary=`<section><h2>${esc(sem.l)} advising</h2>${tops.length?tops.map(x=>bar(x.t.name,x.n,tmax)).join(''):'<p class="empty">Nothing logged this semester yet.</p>'}
   ${advS.length?`<p class="note">${sumN(advS)} contacts · ${cut('who',st.who)} · ${cut('discipline',st.disciplines)} · ${cut('mode',st.modes)}. A contact with two topics counts under both.</p>`:''}
   ${advT.length?`<p class="note">Today: ${advT.map(a=>`${(a.topics||[]).map(imTopic).join(' + ')}, ${esc(a.discipline||'')}${advN(a)>1?' ×'+advN(a):''} <button class="btn sm dan" data-imadvdel="${esc(a.id)}" aria-label="Remove">×</button>`).join(' · ')}</p>`:''}</section>`;
  /* stats */
  const stats=`<div class="istats"><div class="istat"><b>${sumN(adv.filter(a=>a.date>=wk0))}</b><span>Advising contacts this week</span></div><div class="istat"><b>${sumN(advS)}</b><span>Advising contacts, ${esc(sem.l)}</span></div><div class="istat"><b>${winsS.length}</b><span>Wins, ${esc(sem.l)}</span></div><div class="istat"><b>${S.kudos.length}</b><span>Kudos saved</span></div></div>`;
  /* wins */
  const W=IM.win;
  const wins=[...S.wins].sort((a,b)=>(b.date||'').localeCompare(a.date||'')||(b.createdAt||'').localeCompare(a.createdAt||''));
  const winsH=`<section><h2>Wins <span class="ct">${wins.length}</span></h2>
   <div class="imform"><input id="imWinT" type="text" placeholder="What happened" value="${esc(W.title)}" aria-label="Win"><input id="imWinI" type="text" placeholder="Impact, with a number if there is one (e.g. 42 students attended)" value="${esc(W.impact)}" aria-label="Impact"><div class="row"><select id="imWinA" aria-label="Area">${areaOpts(W.area,true,false)}</select><button class="btn pri sm" data-imwin="1">Save win</button></div></div>
   ${wins.length?`<div class="list">${wins.slice(0,40).map(w=>`<div class="it imit"><div><b>${esc(w.title)}</b>${w.impact?`<div class="note">${esc(w.impact)}</div>`:''}<div class="meta"><span class="chip">${esc(fmt(w.date))}</span>${w.area?`<span class="chip">${esc(aShort(w.area))}</span>`:''}${w.taskId?`<button class="chip lz" data-open="task:${esc(w.taskId)}">From a task</button>`:''}${w.link&&w.link.url?`<a class="chip" href="${esc(w.link.url)}" target="_blank" rel="noopener">${esc(w.link.label||'Link')}</a>`:''}${w.updatedBy==='chat'?'<span class="chip">Added by Claude</span>':''}</div></div><button class="btn sm dan" data-imdel="wins|${esc(w.id)}">Delete</button></div>`).join('')}</div>`:'<p class="empty">No wins yet. Save one here, promote a finished task from the daily log, or tell Claude “log a win: …”.</p>'}</section>`;
  /* kudos */
  const K=IM.kudo;const kud=[...S.kudos].sort((a,b)=>(b.date||'').localeCompare(a.date||''));
  const kudH=`<section><h2>Kudos <span class="ct">${kud.length}</span></h2>
   <div class="imform"><textarea id="imKT" rows="3" placeholder="Paste the praise" aria-label="Kudos text">${esc(K.text)}</textarea><input id="imKF" type="text" placeholder="From: name, title, organization. For a current student: a student (GD, senior)" value="${esc(K.from)}" aria-label="From"><input id="imKC" type="text" placeholder="Context, e.g. after the fall portfolio review" value="${esc(K.context)}" aria-label="Context"><div class="row"><select id="imKA" aria-label="Area">${areaOpts(K.area,true,false)}</select><button class="btn pri sm" data-imkudo="1">Save kudos</button></div></div>
   ${kud.length?`<div class="list">${kud.slice(0,40).map(k=>`<div class="it imit"><div><blockquote class="imq">${esc(k.text)}</blockquote><div class="note">${esc(k.from||'')}${k.context?' · '+esc(k.context):''}</div><div class="meta"><span class="chip">${esc(fmt(k.date))}</span>${k.area?`<span class="chip">${esc(aShort(k.area))}</span>`:''}</div></div><button class="btn sm dan" data-imdel="kudos|${esc(k.id)}">Delete</button></div>`).join('')}</div>`:'<p class="empty">No kudos yet. Paste one here or send it to Claude with “kudos: …”.</p>'}</section>`;
  /* daily log */
  const days=[...Array(IM.days)].map((_,i)=>addDays(td,-i));
  const dlog=`<section class="imlog"><h2>Daily log</h2><p class="note">Built from what you finished. Add a line for anything that didn't show up as a task. Mark a finished task as a win in one click. Days with nothing logged are hidden.</p>
   ${days.map(d=>{const ts=doneOn(d),ws=S.wins.filter(w=>w.date===d),as=S.advising.filter(a=>a.date===d),nt=S.dayNotes.find(x=>x.id===d);
     const empty=!ts.length&&!ws.length&&!as.length&&!(nt&&nt.text);const dd=new Date(d+'T12:00:00');if(empty&&d!==td)return'';
     return `<div class="imday"><h3>${d===td?'Today':esc(dd.toLocaleDateString('en-US',{weekday:'short',month:'short',day:'numeric'}))}${as.length?` <span class="chip">${sumN(as)} advising</span>`:''}${ws.length?` <span class="chip c-green">${ws.length} win${ws.length===1?'':'s'}</span>`:''}</h3>
      ${ts.map(t=>{const w=S.wins.find(x=>x.taskId===t.id);return `<div class="imdone"><button class="t" data-open="task:${esc(t.id)}">${esc(t.title)}</button><span class="note">${esc(aShort(t.area))}</span>${w?'<span class="chip c-green">Win</span>':IM.winFor===t.id?`<span class="row"><input id="imWF" type="text" placeholder="Impact (optional)" aria-label="Impact"><button class="btn pri sm" data-imwinok="${esc(t.id)}">Save win</button><button class="btn sm" data-imwinno="1">Cancel</button></span>`:`<button class="btn sm" data-imwinfrom="${esc(t.id)}">It's a win</button>`}</div>`}).join('')}
      ${ws.filter(w=>!w.taskId||!ts.some(t=>t.id===w.taskId)).map(w=>`<div class="imdone"><span>${esc(w.title)}</span><span class="chip c-green">Win</span></div>`).join('')}
      <input class="imnote" id="imNote-${d}" type="text" value="${esc(IM.notes[d]??nt?.text??'')}" placeholder="${d===td?'Note for today (optional)':'Note (optional)'}" aria-label="Note for ${esc(d)}" data-imnote="${d}"></div>`}).join('')}
   <button class="btn sm" data-immore="1">Show 14 more days</button></section>`;
  return stats+`<div class="igrid imgrid">${tally}${summary}</div>`+dlog+`<div class="igrid imgrid">${winsH}${kudH}</div>`}

function imSave(col,o){o.updatedAt=nowStamp();restoreDoc(col,o);render();return o}
function imAddWin(data){const id=newId('wins');const w={id,date:today(),title:'',area:'',impact:'',link:null,taskId:null,projectId:null,createdAt:nowStamp(),source:'page',...data};imSave('wins',w);
  toast(`Saved win${w.impact?'':'. Add a number to the impact later if there is one'}`,()=>{imDrop('wins',id);render()});return w}
function imDrop(col,id){del(col,id);S[col]=S[col].filter(x=>x.id!==id);delete BASE[col+'/'+id]}
const fromStudent=s=>/\bstudent\b/i.test(s||'');
$('#view').addEventListener('click',e=>{if(S.view!=='impact')return;const b=e.target.closest('button');if(!b)return;const d=b.dataset;
  if(d.imwho){IM.who=d.imwho;imKeep();render();return}
  if(d.imdisc){IM.disc=IM.disc===d.imdisc?'':d.imdisc;imKeep();render();return}
  if(d.immode){IM.mode=d.immode;imKeep();render();return}
  if(d.imtop){const t=d.imtop;const i=IM.topics.indexOf(t);if(i>=0)IM.topics.splice(i,1);else{IM.topics.push(t);if(IM.topics.length>2)IM.topics.shift()}render();return}
  if(d.imn){IM.n=Math.max(1,Math.min(50,IM.n+ +d.imn));render();return}
  if(d.imlog){if(!IM.topics.length||!IM.disc)return;const id=newId('advising');const a={id,date:today(),who:IM.who,topics:[...IM.topics],discipline:IM.disc,mode:IM.mode,count:IM.n,createdAt:nowStamp(),source:'page'};const n=IM.n;IM.topics=[];IM.n=1;imSave('advising',a);
    toast(`Logged ${n} advising contact${n===1?'':'s'}`,()=>{imDrop('advising',id);render()});return}
  if(d.imadvdel){const id=d.imadvdel;const a=S.advising.find(x=>x.id===id);if(!a)return;const tid=trashItems('Advising: '+(a.topics||[]).map(imTopic).join(' + '),[{col:'advising',id}]);render();trashToast('the advising entry',tid);return}
  if(d.imwin){const W=IM.win;W.title=$('#imWinT').value.trim();W.impact=$('#imWinI').value.trim();W.area=$('#imWinA').value;if(!W.title){$('#imWinT').focus();toast('Say what happened first.');return}
    imAddWin({title:W.title,impact:W.impact,area:W.area});IM.win={title:'',impact:'',area:''};render();return}
  if(d.imkudo){const K=IM.kudo;K.text=$('#imKT').value.trim();K.from=$('#imKF').value.trim();K.context=$('#imKC').value.trim();K.area=$('#imKA').value;if(!K.text){$('#imKT').focus();toast('Paste the praise first.');return}
    const id=newId('kudos');const k={id,date:today(),text:K.text,from:K.from,context:K.context,area:K.area,createdAt:nowStamp(),source:'page'};IM.kudo={text:'',from:'',context:'',area:''};imSave('kudos',k);
    toast(fromStudent(k.from)?'Saved kudos. Check that no student is named in the text.':'Saved kudos',()=>{imDrop('kudos',id);render()});return}
  if(d.imdel){const [col,id]=d.imdel.split('|');const o=S[col].find(x=>x.id===id);if(!o)return;const tid=trashItems(col==='wins'?o.title:'Kudos'+(o.from?' from '+o.from:''),[{col,id}]);render();trashToast(col==='wins'?o.title:'the kudos',tid);return}
  if(d.imwinfrom){IM.winFor=d.imwinfrom;render();setTimeout(()=>$('#imWF')?.focus(),30);return}
  if(d.imwinno){IM.winFor=null;render();return}
  if(d.imwinok){const t=S.tasks.find(x=>x.id===d.imwinok);if(!t)return;const imp=($('#imWF')?.value||'').trim();IM.winFor=null;
    imAddWin({title:t.title,impact:imp,area:t.area||proj(t.projectId)?.area||'',date:t.doneAt?iso(new Date(t.doneAt)):today(),taskId:t.id,projectId:t.projectId||null});return}
  if(d.immore){IM.days+=14;render();return}});
$('#view').addEventListener('input',e=>{if(S.view!=='impact')return;const id=e.target.id;
  if(id==='imWinT')IM.win.title=e.target.value;else if(id==='imWinI')IM.win.impact=e.target.value;else if(id==='imKT')IM.kudo.text=e.target.value;else if(id==='imKF')IM.kudo.from=e.target.value;else if(id==='imKC')IM.kudo.context=e.target.value;else if(e.target.dataset.imnote)IM.notes[e.target.dataset.imnote]=e.target.value});
$('#view').addEventListener('change',e=>{if(S.view!=='impact')return;const el=e.target;
  if(el.id==='imWinA')IM.win.area=el.value;else if(el.id==='imKA')IM.kudo.area=el.value;
  else if(el.dataset.imnote){const d=el.dataset.imnote,v=el.value.trim();delete IM.notes[d];const o=S.dayNotes.find(x=>x.id===d);if(!o&&!v)return;if(o&&(o.text||'')===v)return;imSave('dayNotes',{...(o||{}),id:d,date:d,text:v});toast('Saved note')}});
$('#view').addEventListener('keydown',e=>{if(S.view!=='impact'||e.key!=='Enter')return;const el=e.target;
  if(el.dataset&&el.dataset.imnote){el.blur();return}
  if(el.id==='imWF'){document.querySelector('[data-imwinok]')?.click();return}
  if(el.id==='imWinT'||el.id==='imWinI'){document.querySelector('[data-imwin]')?.click()}});

/* Settings: advising topics */
function imSettingsHtml(){const st=imSet();return `<section class="set" id="set-advising"><h2>Advising topics</h2><p class="note">The topics on the Impact tab's advising tally. Renaming keeps past counts; deleting a topic keeps its past counts under the old id.</p>
  ${st.topics.map((t,i)=>{const n=sumN(S.advising.filter(a=>(a.topics||[]).includes(t.id)));return `<div class="srow"><input class="grow" value="${esc(t.name)}" data-imst="${i}" aria-label="Topic name"><span class="note">${n} logged</span><button class="btn sm" data-imstmv="${i}|-1" aria-label="Move up"${i===0?' disabled':''}>↑</button><button class="btn sm" data-imstmv="${i}|1" aria-label="Move down"${i===st.topics.length-1?' disabled':''}>↓</button><button class="btn sm dan" data-imstdel="${i}">Delete</button></div>`}).join('')}
  <div class="srow"><input class="grow" id="imStNew" placeholder="New topic" aria-label="New topic"><button class="btn sm" data-imstadd="1">Add</button></div></section>`}
function imSaveSet(topics){const cur=setg('advising');const before=cur?clone(cur):null;const st=imSet();saveSet('advising',{...st,topics});return before}
$('#view').addEventListener('click',e=>{if(S.view!=='prefs')return;const b=e.target.closest('button');if(!b)return;const d=b.dataset;const t=clone(imSet().topics);
  if(d.imstadd){const v=$('#imStNew').value.trim();if(!v)return;if(t.some(x=>x.name.toLowerCase()===v.toLowerCase())){toast('Already in the list.');return}let id=v.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')||'t-'+newKey();if(t.some(x=>x.id===id))id+='-'+newKey().slice(0,3);t.push({id,name:v});imSaveSet(t);return}
  if(d.imstmv){const [i,dd]=d.imstmv.split('|').map(Number);const j=i+dd;if(j<0||j>=t.length)return;[t[i],t[j]]=[t[j],t[i]];imSaveSet(t);return}
  if(d.imstdel){const i=+d.imstdel;const x=t[i];t.splice(i,1);const bf=imSaveSet(t);toast(`Deleted topic ${x.name}`,()=>{if(bf)restoreDoc('settings',bf);else imSaveSet(clone(IM_DEF.topics));applySettings();render()});return}});
$('#view').addEventListener('change',e=>{if(S.view!=='prefs')return;const el=e.target;if(el.dataset.imst===undefined)return;const t=clone(imSet().topics);const i=+el.dataset.imst;const v=el.value.trim();if(!v||!t[i]||t[i].name===v)return;t[i].name=v;imSaveSet(t)});
$('#view').addEventListener('keydown',e=>{if(S.view==='prefs'&&e.key==='Enter'&&e.target.id==='imStNew')document.querySelector('[data-imstadd]')?.click()});
