/* store.js: the only code that writes to the database.
   - saves send only the fields that changed (a chat's edit to other fields survives)
   - one write at a time per document, retried until it lands; status shown in the header
   - remote edits to the record open in the panel raise a "Keep yours / Use theirs" note
   - one undo list for every change; deletes go to Recently deleted for 30 days */
const SID=Math.random().toString(36).slice(2,10);
const BASE={};                 // 'col/id' -> body last seen from the server
const QUEUE={};                // 'col/id' -> [ops]
const STAMP=['updatedAt','updatedBy','editSid'];
const SAVE={waiting:0,offline:false,error:null};
const UNDO=[];
const strip=o=>{const c={...o};delete c.id;return c};
function eq(a,b){if(a===b)return true;if(a==null||b==null)return a==null&&b==null;if(typeof a!=='object'||typeof b!=='object')return false;
  if(Array.isArray(a)!==Array.isArray(b))return false;if(Array.isArray(a)){if(a.length!==b.length)return false;for(let i=0;i<a.length;i++)if(!eq(a[i],b[i]))return false;return true}
  const ka=Object.keys(a).filter(k=>a[k]!==undefined),kb=Object.keys(b).filter(k=>b[k]!==undefined);if(ka.length!==kb.length)return false;for(const k of ka)if(!eq(a[k],b[k]))return false;return true}
/* fields of `next` that differ from `prev`; a field missing from next counts as cleared (null) */
function diffFields(prev,next){const d={};prev=prev||{};for(const k of new Set([...Object.keys(prev),...Object.keys(next)])){if(k==='id'||STAMP.includes(k))continue;const nv=next[k]===undefined?null:next[k];const pv=prev[k]===undefined?null:prev[k];if(!eq(nv,pv))d[k]=nv}return d}
const isObj=v=>v&&typeof v==='object'&&!Array.isArray(v);
function dropsKeys(o,n){if(!isObj(o)||!isObj(n))return false;for(const k in o){if(!(k in n))return true;if(dropsKeys(o[k],n[k]))return true}return false}
const nullsOut=o=>{const c={};for(const k in o)if(o[k]!==undefined)c[k]=o[k];return c};

/* who last changed a record, for "Last changed by …" */
function whoChanged(o,short){if(!o||!o.updatedBy)return short?'':null;if(o.updatedBy==='chat')return 'Claude';if(o.editSid===SID)return short?'You':'you';return short?'You':'you, on another device'}
function ago(ts){if(!ts)return'';const s=(Date.now()-new Date(ts).getTime())/1000;if(isNaN(s))return'';if(s<60)return'just now';if(s<3600)return`${Math.round(s/60)} min ago`;if(s<86400)return`${Math.round(s/3600)} h ago`;const d=Math.round(s/86400);return d<30?`${d} day${d===1?'':'s'} ago`:fmt(ts.slice(0,10))}

/* ---------- writing ---------- */
function saveItem(col,obj,opt={}){
  if(!db)return Promise.resolve();
  const k=col+'/'+obj.id;const body=nullsOut(strip(obj));
  const fb=S.formBase&&S.formBase.col===col&&S.formBase.id===obj.id?S.formBase.data:null;
  const since=opt.since||fb;const base=BASE[k];
  let op;
  if(!base&&!since){op={kind:'set',data:body}}
  else{
    const d=diffFields(since||base,body);
    if(base&&since)for(const f of Object.keys(d)){if(eq(d[f],base[f]===undefined?null:base[f]))delete d[f]}   // already the server's value
    const force=S.forceFields||[];for(const f of force)d[f]=body[f]===undefined?null:body[f];
    if(base&&since){const conf=Object.keys(d).filter(f=>!force.includes(f)&&!eq(base[f]===undefined?null:base[f],since[f]===undefined?null:since[f]));
      if(conf.length){conf.forEach(f=>delete d[f]);noteConflict(col,obj.id,conf,base)}}
    if(!Object.keys(d).length){if(fb)S.formBase.data=clone(body);return Promise.resolve()}
    /* the database merges nested objects on update, so a change that removes a key inside one is sent as a full write built on the server's copy */
    const drops=base&&Object.keys(d).some(f=>dropsKeys(base[f],d[f]));
    op=!base?{kind:'set',data:body}:drops?{kind:'set',data:nullsOut({...clone(base),...d})}:{kind:'update',data:d}}
  const st={updatedAt:nowStamp(),updatedBy:'page',editSid:SID};Object.assign(op.data,st);Object.assign(obj,st);
  if(fb){S.formBase.data=clone(nullsOut(strip(obj)));const lc=document.querySelector('#drawer .lastch');const txt='Last changed by you just now';if(lc)lc.textContent=txt;else $('#drawer')?.insertAdjacentHTML('beforeend',`<p class="note lastch">${txt}</p>`)}
  return enqueue(col,obj.id,op,obj.title||obj.name||'')}
function del(col,id){return enqueue(col,id,{kind:'delete'},'')}
function newId(col){return db.collection(col).doc().id}
function enqueue(col,id,op,title){const k=col+'/'+id;const q=QUEUE[k]||(QUEUE[k]=[]);op.col=col;op.id=id;op.title=title;
  const last=q[q.length-1];
  if(last&&!last.started&&last.kind!=='delete'&&op.kind!=='delete'){if(op.kind==='set'&&last.kind==='update')Object.assign(last,{kind:'set',data:op.data});else Object.assign(last.data,op.data);return last.promise}
  op.promise=new Promise(r=>op.resolve=r);q.push(op);SAVE.waiting++;syncUI();if(q.length===1)pump(k);return op.promise}
async function pump(k){const q=QUEUE[k];let tries=0;
  while(q&&q.length){const op=q[0];op.started=true;
    try{await exec(op);q.shift();SAVE.waiting--;tries=0;if(SAVE.offline&&!anyFailing())SAVE.offline=false;op.resolve(true);syncUI()}
    catch(e){const code=e&&e.code;
      if(['invalid_argument','quota_exceeded','revoked','not_granted','capability_disabled','capability_removed','transform_error'].includes(code)){
        q.shift();SAVE.waiting--;SAVE.error={title:op.title,code};op.resolve(false);syncUI();
        toast(code==='quota_exceeded'?'The tracker is full. Empty Recently deleted or remove old items.':`Couldn't save${op.title?` “${op.title}”`:''}.`)}
      else{SAVE.offline=true;op.failing=true;syncUI();tries++;await new Promise(r=>RETRY.push(r)&&setTimeout(r,Math.min(30000,1000*2**Math.min(tries,5))));op.failing=false;op.started=false}}}
  delete QUEUE[k]}
const RETRY=[];
const anyFailing=()=>Object.values(QUEUE).some(q=>q[0]&&q[0].failing);
async function exec(op){const ref=db.collection(op.col).doc(op.id);
  if(op.kind==='delete')return ref.delete();
  if(op.kind==='set')return ref.set(op.data);
  try{return await ref.update(op.data)}catch(e){if(e&&e.code==='invalid_argument'){const o=S[op.col]&&S[op.col].find(x=>x.id===op.id);if(o)return ref.set(nullsOut(strip(o)))}throw e}}
window.addEventListener('online',()=>{RETRY.splice(0).forEach(r=>r())});
window.addEventListener('beforeunload',e=>{if(SAVE.waiting>0){e.preventDefault();e.returnValue=''}});
function syncUI(){const el=document.getElementById('sync');if(!el)return;let t,c='';
  if(SAVE.error&&SAVE.waiting===0){t=`Couldn't save${SAVE.error.title?` “${SAVE.error.title}”`:''}`;c='err'}
  else if(SAVE.offline&&SAVE.waiting>0){t=`Offline: ${SAVE.waiting} change${SAVE.waiting===1?'':'s'} waiting`;c='off'}
  else if(SAVE.waiting>0)t='Saving…';else t=db?'Saved':'';
  el.textContent=t;el.className='sync '+c;el.title=c==='off'?'Changes are kept and will save when the connection is back.':''}
document.addEventListener('click',e=>{if(e.target&&e.target.id==='sync'&&SAVE.error){SAVE.error=null;syncUI()}});

/* ---------- reading ---------- */
function applySnap(col,snap,opts={}){
  const arr=S[col];const idx=new Map(arr.map((x,i)=>[x.id,i]));let touched=false;
  for(const c of snap.docChanges()){const id=c.doc.id,k=col+'/'+id;
    if(c.type==='removed'){if(opts.noRemove)continue;delete BASE[k];const i=S[col].findIndex(x=>x.id===id);if(i>=0){S[col].splice(i,1);touched=true}continue}
    const data=c.doc.data();if(!data)continue;const prev=BASE[k];const body=clone(data);BASE[k]=body;
    if(prev&&data.editSid!==SID&&!c.doc.metadata.hasPendingWrites){const f=Object.keys(diffFields(prev,body));if(f.length)remoteChanged(col,id,f,body)}
    const o={...clone(data),id};const i=S[col].findIndex(x=>x.id===id);if(i<0)S[col].push(o);else S[col][i]=o;touched=true}
  return touched}
function seed(col,id,data){const k=col+'/'+id;BASE[k]=clone(data);const o={...clone(data),id};const i=S[col].findIndex(x=>x.id===id);if(i<0)S[col].push(o);else S[col][i]=o}

/* ---------- edits from elsewhere ---------- */
const FIELDN={title:'title',name:'name',due:'due date',status:'status',area:'area',projectId:'project',owner:'owner',notes:'notes',checklist:'checklist',links:'links',repeat:'repeat',partnerId:'partner',waitingOn:'waiting on',followUp:'follow-up date',targetDate:'target date',summary:'summary',log:'log',items:'steps',stage:'stage',kind:'kind',eventDate:'event date',group:'group'};
const openDocKey=()=>{if(!S.open)return null;if(S.open.kind==='step')return 'templates/'+S.open.id.split('|')[0];const c=COL[S.open.kind];return c?c+'/'+S.open.id:null};
function remoteChanged(col,id,fields,body){if(openDocKey()!==col+'/'+id)return;
  const busy=pendingSave||document.activeElement?.closest?.('#drawer input,#drawer textarea,#drawer select');
  if(!busy){S.remoteNote=null;return}            // the panel redraws with the new values
  S.remoteNote={col,id,fields,by:whoChanged(body)||'Someone else'};showRemoteNote()}
function noteConflict(col,id,fields,base){if(openDocKey()!==col+'/'+id)return;S.remoteNote={col,id,fields,by:whoChanged(base)||'Someone else'};showRemoteNote()}
function showRemoteNote(){const n=S.remoteNote;const d=$('#drawer');if(!n||!d)return;let el=$('#remoteNote');
  if(!el){el=document.createElement('div');el.id='remoteNote';el.className='warn rnote';const h=d.querySelector('.dhead');h?h.after(el):d.prepend(el)}
  const names=[...new Set(n.fields.map(f=>FIELDN[f]||f))];
  el.innerHTML=`<span>${esc(n.by==='Claude'?'Claude':n.by[0].toUpperCase()+n.by.slice(1))} changed the ${esc(names.slice(0,3).join(', '))}${names.length>3?' and more':''} while you were editing.</span><span class="row"><button class="btn sm" id="rnKeep">Keep yours</button><button class="btn sm" id="rnTheirs">Use theirs</button></span>`;
  $('#rnTheirs').onclick=()=>{pendingSave=null;clearTimeout(saveT);S.remoteNote=null;el.remove();drawRender();toast('Showing the newer version')};
  $('#rnKeep').onclick=()=>{const f=n.fields;S.remoteNote=null;el.remove();S.forceFields=f;try{if(S.persistFn)S.persistFn()}finally{S.forceFields=null}toast('Kept your version')}}

/* ---------- toast + undo list ---------- */
function toast(msg,undo){$('#toastMsg').textContent=msg;undoFn=undo||null;if(undo){UNDO.push({msg,fn:undo});if(UNDO.length>30)UNDO.shift()}
  $('#toastUndo').style.display=undo?'':'none';$('#toast').style.display='flex';clearTimeout(toastT);toastT=setTimeout(()=>{$('#toast').style.display='none';undoFn=null},6000)}
function runUndo(fn){const i=UNDO.findIndex(u=>u.fn===fn);if(i>=0)UNDO.splice(i,1);fn()}
$('#toastUndo').onclick=()=>{if(undoFn)runUndo(undoFn);$('#toast').style.display='none';undoFn=null};
function undoLast(){const u=UNDO.pop();if(!u){toast('Nothing to undo.');return}u.fn();render();if(S.open)drawRender();$('#toastMsg').textContent='Undone: '+u.msg;$('#toastUndo').style.display='none';$('#toast').style.display='flex';undoFn=null;clearTimeout(toastT);toastT=setTimeout(()=>{$('#toast').style.display='none'},4000)}

/* ---------- Recently deleted ---------- */
const TRASH_DAYS=30;
function trashItems(title,refs){if(!db)return null;
  const items=refs.map(({col,id})=>{const o=S[col]&&S[col].find(x=>x.id===id);return o?{col,id,data:nullsOut(strip(o))}:null}).filter(Boolean);if(!items.length)return null;
  const tid=newId('trash');const doc={id:tid,title:String(title||'Untitled').slice(0,200),kind:items[0].col,count:items.length,deletedAt:nowStamp(),deletedBy:'page',items};
  S.trash.push(doc);saveItem('trash',doc);
  for(const r of items){del(r.col,r.id);S[r.col]=S[r.col].filter(x=>x.id!==r.id);delete BASE[r.col+'/'+r.id]}
  return tid}
function restoreTrash(tid){const t=S.trash.find(x=>x.id===tid);if(!t)return false;
  for(const r of t.items||[]){if(!S[r.col])continue;const o={...clone(r.data),id:r.id};const i=S[r.col].findIndex(x=>x.id===r.id);if(i<0)S[r.col].push(o);else S[r.col][i]=o;saveItem(r.col,o)}
  del('trash',tid);S.trash=S.trash.filter(x=>x.id!==tid);return true}
function purgeTrash(id){del('trash',id);S.trash=S.trash.filter(x=>x.id!==id)}
function trashToast(title,tid,extra){toast(`Moved ${title?`“${title}”`:'it'} to Recently deleted${extra||''}`,tid?()=>{restoreTrash(tid);render()}:null)}
function sweepTrash(){const cut=new Date(Date.now()-TRASH_DAYS*864e5).toISOString();S.trash.filter(t=>(t.deletedAt||'')<cut).forEach(t=>purgeTrash(t.id))}
