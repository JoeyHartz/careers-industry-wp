const DEF_AREAS=[
 {id:'teaching',name:'Teaching',short:'Teaching',g:'work'},
 {id:'spd',name:'Student Professional Development',short:'Student dev',g:'work'},
 {id:'industry',name:'Industry Relations',short:'Industry',g:'work'},
 {id:'alumni',name:'Alumni Relations',short:'Alumni',g:'work'},
 {id:'admin',name:'Administration',short:'Admin',g:'work'},
 {id:'career',name:'Career & side projects',short:'Career',g:'career'}];
const DEF_GROUPS=[{id:'work',name:'Work',work:true},{id:'career',name:'Career',work:false}];
let AREAS=DEF_AREAS.map(x=>({...x})),GROUPS=DEF_GROUPS.map(x=>({...x})),OWNERS=[];
const PSL={Partner:'Partner',Engaged:'Engaged',Prospect:'Prospect',Dormant:'Dormant'};
const COLORS={neutral:'Gray',blue:'Blue',green:'Green',amber:'Amber',red:'Red',purple:'Purple'};
const DEF_LBL={task:{todo:['To do','neutral'],doing:['Doing','blue'],waiting:['Waiting on someone','amber'],done:['Done','green']},project:{active:['Active','blue'],planning:['Planning','neutral'],someday:['Someday','neutral'],done:['Done','green'],dropped:['Dropped','red']},idea:{parked:['Parked','neutral'],exploring:['Exploring','amber'],committed:['Committed','green'],killed:['Killed','red']},partner:{Partner:['Partner','blue'],Engaged:['Engaged','green'],Prospect:['Prospect','neutral'],Dormant:['Dormant','neutral']}};
const LCOL={task:{},project:{},idea:{},partner:{}};
const TS={todo:'To do',doing:'Doing',waiting:'Waiting on someone',done:'Done'};
const PS={active:'Active',planning:'Planning',someday:'Someday',done:'Done',dropped:'Dropped'};
const IS={parked:'Parked',exploring:'Exploring',committed:'Committed',killed:'Killed'};
const RU={'':'Does not repeat',day:'Days',week:'Weeks',month:'Months',year:'Years',semester:'Each semester'};
const S={tasks:[],projects:[],ideas:[],templates:[],taskTemplates:[],partners:[],contacts:[],touches:[],settings:[],trash:[],wins:[],advising:[],kudos:[],dayNotes:[],wv:null,folds:new Set(),foldsClosed:new Set(),partnersAll:false,viewId:null,pf:{aud:'',stage:'active',loc:'',prog:'',q:'',n:100},af:{q:'',prog:'',dec:'',loc:'',st:'',sort:'name',n:100},using:null,loaded:{tasks:0,projects:0,ideas:0,templates:0,taskTemplates:0,partners:0,contacts:0,touches:0,settings:0,trash:0,wins:0,advising:0,kudos:0,dayNotes:0},view:'week',q:'',bArea:'all',showKilled:false,killing:null,open:null,preview:[],wf:'all',allOver:false,snz:null,selMode:false,sel:new Set(),collapsed:new Set()};
try{JSON.parse(localStorage.getItem('trk.collapsed')||'[]').forEach(x=>S.collapsed.add(x))}catch(e){}
try{S.ideaMode=localStorage.getItem('trk.ideaMode')||'board'}catch(e){S.ideaMode='board'}
const COL={trash:'trash',task:'tasks',project:'projects',idea:'ideas',template:'templates',ttemplate:'taskTemplates',step:'templates',partner:'partners'};
const VIEWS=['week','work','partners','alumni','ideas','templates','insights','impact','prefs'];
let db=null,sample=null,dict=null,undoFn=null,toastT=0;
const $=s=>document.querySelector(s);
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const pad=n=>String(n).padStart(2,'0');
const iso=d=>d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate());
const today=()=>iso(new Date());
const addDays=(s,n)=>{const d=new Date(s+'T12:00:00');d.setDate(d.getDate()+n);return iso(d)};
const fmt=s=>{if(!s)return'';const d=new Date(s+'T12:00:00');return d.toLocaleDateString('en-US',{month:'short',day:'numeric'})};
const daysBetween=(a,b)=>Math.round((new Date(b+'T12:00:00')-new Date(a+'T12:00:00'))/864e5);
const area=id=>AREAS.find(a=>a.id===(id==='side'?'career':id));
const aShort=id=>area(id)?.short||'No area';
const aSw=id=>{const i=AREAS.findIndex(a=>a.id===(id==='side'?'career':id));return i<0?'':` data-sw="${i%8}"`};
const proj=id=>S.projects.find(p=>p.id===id);
const nowStamp=()=>new Date().toISOString();
const areaOpts=(sel,blank=true,manage=true)=>(blank?'<option value="">No area</option>':'')+AREAS.filter(a=>!a.archived||a.id===sel).map(a=>`<option value="${a.id}"${a.id===sel?' selected':''}>${esc(a.name)}${a.archived?' (archived)':''}</option>`).join('')+(manage?'<option value="__manage:areas">Manage areas…</option>':'');
const isWorkA=a=>!!(a&&GROUPS.find(g=>g.id===a.g)?.work);
const LBLMAP=()=>({task:TS,project:PS,idea:IS,partner:PSL});
const stChip=(kind,key,attrs='')=>`<${attrs?'button':'span'} class="chip lz c-${LCOL[kind][key]||'neutral'}"${attrs}>${esc(LBLMAP()[kind][key]||key)}</${attrs?'button':'span'}>`;
const setg=id=>S.settings.find(x=>x.id===id);
const DEF_KINDS={};
function applySettings(){
  const a=setg('areas');
  AREAS=a&&Array.isArray(a.areas)&&a.areas.length?a.areas.map(x=>({id:x.id,name:x.name||x.id,short:x.short||x.name||x.id,g:x.group||'',archived:!!x.archived})):DEF_AREAS.map(x=>({...x}));
  GROUPS=a&&Array.isArray(a.groups)&&a.groups.length?a.groups.map(g=>({id:g.id,name:g.name||g.id,work:!!g.work})):DEF_GROUPS.map(x=>({...x}));
  const lb=setg('labels')||{};const M=LBLMAP();
  for(const k in DEF_LBL)for(const key in DEF_LBL[k]){const o=lb[k]&&lb[k][key];M[k][key]=(o&&o.label)||DEF_LBL[k][key][0];LCOL[k][key]=(o&&o.color)||DEF_LBL[k][key][1]}
  if(!DEF_KINDS.touch){DEF_KINDS.touch=[...TOUCHK];for(const k in PAUD)DEF_KINDS[k]=[...PAUD[k].kinds]}
  const kd=setg('kinds')||{};for(const k in PAUD)PAUD[k].kinds=Array.isArray(kd.partner?.[k])?kd.partner[k]:[...DEF_KINDS[k]];TOUCHK=Array.isArray(kd.touch)?kd.touch:[...DEF_KINDS.touch];
  OWNERS=Array.isArray(setg('owners')?.owners)?setg('owners').owners:[];
  dlSig=''}
function saveSet(id,data){const x={...data,id};restoreDoc('settings',x);applySettings();render();return x}
const clone=o=>JSON.parse(JSON.stringify(o));
const areasDoc=()=>({areas:AREAS.map(a=>({id:a.id,name:a.name,short:a.short,group:a.g,archived:!!a.archived})),groups:GROUPS.map(g=>({...g}))});
function ensureOwner(name){name=(name||'').trim();if(!name||OWNERS.some(o=>o.name===name))return;saveSet('owners',{owners:[...OWNERS,{name,note:''}]})}
const ownerNames=()=>[...new Set([...OWNERS.map(o=>o.name),...S.tasks.map(t=>t.owner).filter(Boolean)])];
const projOpts=sel=>'<option value="">No project</option>'+S.projects.filter(p=>p.status!=='done'&&p.status!=='dropped'||p.id===sel).sort((a,b)=>(a.title||'').localeCompare(b.title||'')).map(p=>`<option value="${esc(p.id)}"${p.id===sel?' selected':''}>${esc(p.title)}</option>`).join('');
const optsOf=(o,sel)=>Object.entries(o).map(([k,v])=>`<option value="${k}"${k===sel?' selected':''}>${esc(v)}</option>`).join('');

