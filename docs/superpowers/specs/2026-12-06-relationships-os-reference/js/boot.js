/* ---------- boot ---------- */
let rT=0;function scheduleRender(){if(rT)return;rT=setTimeout(()=>{rT=0;if(S.importing&&S.view==='partners')return;render()},S.importing?600:30)}
const UNSUB={};
function onData(col){if(col==='templates'||col==='taskTemplates')migrateSteps();if(col==='settings')applySettings();
  if(!document.activeElement||!document.activeElement.closest('#view .killrow,#view .useform'))scheduleRender();
  if(S.open&&!pendingSave&&!document.activeElement?.closest('#drawer input,#drawer textarea,#drawer select'))drawRender()}
function listen(col,q,opts={}){const key=opts.key||col;if(UNSUB[key])return;
  UNSUB[key]=q.onSnapshot(snap=>{applySnap(col,snap,opts);if(!snap.metadata.fromCache){S.loaded[col]=1;if(opts.onReady)opts.onReady()}
    if(Object.values(S.loaded).every(Boolean))clearTimeout(bootTimer);onData(col)},
    err=>{delete UNSUB[key];$('#view').insertAdjacentHTML('afterbegin',`<p class="warn">${err?.code==='revoked'?'This page lost access to its data.':'Live updates stopped. Reload the page.'}</p>`)})}
/* partners: start with the active ones and any linked to open tasks; load all on demand */
function ensurePartners(){if(S.partnersAll||!db)return;S.partnersAll=true;
  listen('partners',db.collection('partners'),{key:'partners:all',onReady:()=>{S.partnersReady=true;if(UNSUB['partners:active']){UNSUB['partners:active']();delete UNSUB['partners:active']}dlSig='';scheduleRender()}})}
async function fetchLinkedPartners(){const need=[...new Set(S.tasks.filter(t=>t.partnerId&&t.status!=='done').map(t=>t.partnerId))].filter(id=>!partner(id));
  for(const id of need.slice(0,60)){try{const d=await db.collection('partners').doc(id).get();if(d.exists&&!partner(id)){seed('partners',id,d.data());scheduleRender()}}catch(_){}}}
let bootTimer=0;
route();
(async()=>{
  const c=window.claude;
  if(!c||typeof c.use!=='function'){$('#view').innerHTML='<p class="status">Open this page on claude.ai to load your tracker.</p>';return}
  c.use('sample').then(s=>{sample=s;$('#sortBtn').hidden=!s;if(!s)$('#capNote').textContent='';render()}).catch(()=>{});
  c.use('dictation').then(d=>{dict=d;if(!d)return;$('#micBtn').hidden=false;
    d.onFinal(({text})=>{const ta=$('#cap');ta.value=(ta.value?ta.value.replace(/\s*$/,' '):'')+text});
    d.onState(({state})=>{listening=state==='listening';$('#micBtn').textContent=listening?'Stop':'Dictate';$('#micBtn').setAttribute('aria-pressed',listening)})}).catch(()=>{});
  c.use('desktop').then(async dk=>{try{if(dk&&dk.install&&await dk.install.state()==='available'){const b=$('#instBtn');b.hidden=false;b.onclick=()=>dk.install.request().catch(()=>{})}}catch(e){}}).catch(()=>{});
  db=await c.use('db');
  if(!db){$('#view').innerHTML='<p class="status">Sign in to claude.ai to load your tracker.</p>';return}
  syncUI();
  bootTimer=setTimeout(()=>{if(Object.values(S.loaded).some(v=>!v))$('#view').insertAdjacentHTML('afterbegin','<p class="warn">Still loading. Your data may be out of date until the connection returns.</p>')},10000);
  for(const col of ['settings','tasks','projects','ideas','templates','taskTemplates','contacts','touches','wins','advising','kudos','dayNotes'])listen(col,db.collection(col),col==='tasks'?{onReady:()=>{if(!S.partnersAll)fetchLinkedPartners()}}:{});
  listen('trash',db.collection('trash'),{onReady:()=>{if(!S.swept){S.swept=true;sweepTrash()}}});
  if(['partners','alumni','insights'].includes(S.view))ensurePartners();
  else listen('partners',db.collection('partners').where('stage','in',['Partner','Engaged']),{key:'partners:active',noRemove:true});
  render();
})();
