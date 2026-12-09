
(()=>{'use strict';
const f=document.getElementById('theme-form'),frame=document.getElementById('ed-frame'),status=document.getElementById('ed-status'),read=document.getElementById('ed-read'),nav=document.getElementById('ed-nav');
const q=(type,k)=>f.querySelector('[data-'+type+'="'+k+'"]');
const solid=v=>/^#[0-9a-f]{6}$/i.test(v);
const surface=k=>['background','card','button','secondary','hover_background','switch_off','switch_on','switch_knob_off','switch_knob_on'].includes(k);
function parseGradient(v){
 const m=String(v).trim().match(/^linear-gradient\(\s*(\d{1,3})deg\s*,\s*(.*?)\s*\)$/i);
 if(!m||+m[1]>360)return null;
 const stops=m[2].split(',').map(s=>s.trim().match(/^(#[0-9a-f]{6})\s+(\d{1,3})%$/i));
 if(stops.length<2||stops.length>8||stops.some((s,i)=>!s||+s[2]>100||(i&&stops[i-1]&&+s[2]<+stops[i-1][2])))return null;
 return {angle:+m[1],stops:stops.map(s=>({color:s[1].toLowerCase(),at:+s[2]}))};
}
const valid=(v,k)=>solid(v)||(surface(k)&&!!parseGradient(v));
const firstColor=v=>(String(v).match(/#[0-9a-f]{6}/i)||['#202020'])[0];
const originalMetal='linear-gradient(112deg,#a1a1a1 0%,#e5e5e5 27%,#fafafa 43%,#b4b4b4 57%,#dedede 76%,#a8a8a8 100%)';
let dirty=false,seq=0,timer,selected=null,selectedStyle=null;
const modes={}, activeStops={};
function selectStop(k,i){
 const rows=[...q('stops',k).children];activeStops[k]=Math.max(0,Math.min(rows.length-1,i));
 rows.forEach((r,j)=>r.classList.toggle('ed-selected',j===activeStops[k]));
 const bar=q('track',k);if(bar)[...bar.children].forEach((b,j)=>b.setAttribute('aria-pressed',String(j===activeStops[k])));
}
function renderTrack(k,rebuild=false){
 const bar=q('track',k);if(!bar)return;
 const rows=[...q('stops',k).children], x=readGradient(k);
 bar.style.background='linear-gradient(90deg,'+x.stops.map(s=>s.color+' '+s.at+'%').join(',')+')';
 q('angle-range',k).value=x.angle;
 if(rebuild){
  bar.replaceChildren();
  rows.forEach((row,i)=>{
   const b=document.createElement('button');b.type='button';b.className='ed-gradient-handle';
   b.setAttribute('aria-label','Punct '+(i+1));bar.append(b);
   b.onpointerdown=e=>{e.preventDefault();e.stopPropagation();selectStop(k,i);b.focus();b.setPointerCapture(e.pointerId);};
   b.onpointermove=e=>{if(!b.hasPointerCapture(e.pointerId))return;const r=bar.getBoundingClientRect();row.children[1].value=Math.round(Math.max(0,Math.min(100,(e.clientX-r.left)/r.width*100)));updateGradient(k);};
   b.onkeydown=e=>{if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();row.children[1].value=Math.max(0,Math.min(100,+row.children[1].value+(e.key==='ArrowLeft'?-1:1)));updateGradient(k);}else if(e.key==='Enter'||e.key===' '){e.preventDefault();selectStop(k,i);row.children[0].click();}};
   b.ondblclick=e=>{e.stopPropagation();row.children[0].click();};
   b.onclick=e=>{e.stopPropagation();selectStop(k,i);};
  });
  bar.onclick=e=>{if(e.target!==bar||rows.length>=8)return;const r=bar.getBoundingClientRect(),at=Math.round(Math.max(0,Math.min(100,(e.clientX-r.left)/r.width*100)));const current=readGradient(k),stops=current.stops;let a=stops[0],b=stops[stops.length-1];for(let j=1;j<stops.length;j++){if(stops[j].at>=at){a=stops[j-1];b=stops[j];break;}}const t=Math.max(0,Math.min(1,(at-a.at)/Math.max(1,b.at-a.at)));const color='#'+[1,3,5].map(i=>Math.round(parseInt(a.color.slice(i,i+2),16)*(1-t)+parseInt(b.color.slice(i,i+2),16)*t).toString(16).padStart(2,'0')).join('');stops.push({color,at});stops.sort((a,b)=>a.at-b.at);activeStops[k]=stops.findIndex(s=>s.at===at&&s.color===color);build(k,current);updateGradient(k);};
 }
 rows.forEach((r,i)=>{const b=bar.children[i];if(b){b.style.left=r.children[1].value+'%';b.style.background=r.children[0].value;}});
 selectStop(k,activeStops[k]??0);
}
const mix=(hex,t)=>'#'+[1,3,5].map(i=>{const v=parseInt(hex.slice(i,i+2),16);return Math.round(t>=0?v+(255-v)*t:v*(1+t)).toString(16).padStart(2,'0')}).join('');
const metal=hex=>'linear-gradient(112deg,'+[[mix(hex,-.27),0],[mix(hex,.55),27],[mix(hex,.92),43],[mix(hex,-.12),57],[mix(hex,.38),76],[mix(hex,-.22),100]].map(x=>x[0]+' '+x[1]+'%').join(',')+')';
function build(k,parsed){
 const wrap=q('stops',k);if(!wrap)return;
 q('angle',k).value=parsed.angle;wrap.replaceChildren();
 parsed.stops.forEach((s,i)=>{
  const row=document.createElement('div');row.className='ed-stop';
  const col=document.createElement('input');col.type='color';col.value=s.color;col.setAttribute('aria-label','Culoare '+(i+1));
  const pos=document.createElement('input');pos.type='number';pos.min=0;pos.max=100;pos.step=1;pos.value=s.at;pos.setAttribute('aria-label','Poziție procentuală '+(i+1));
  const del=document.createElement('button');del.type='button';del.textContent='×';del.title='Elimină culoarea';del.disabled=parsed.stops.length<=2;
  col.oninput=pos.oninput=()=>updateGradient(k);
  del.onclick=()=>{row.remove();const v=readGradient(k);build(k,v);updateGradient(k);};
  row.append(col,pos,del);wrap.append(row);
 });
 renderTrack(k,true);
}
function readGradient(k){
 return {angle:Math.max(0,Math.min(360,Math.round(Number(q('angle',k).value)||0))),stops:[...q('stops',k).children].map(row=>({color:row.children[0].value,at:Math.max(0,Math.min(100,Math.round(Number(row.children[1].value)||0)))})).sort((a,b)=>a.at-b.at)};
}
function updateGradient(k){
 const x=readGradient(k);renderTrack(k);setValue(k,'linear-gradient('+x.angle+'deg,'+x.stops.map(s=>s.color+' '+s.at+'%').join(',')+')',false);
}
function showField(k,v,refresh=true){
 q('picker',k).value=firstColor(v);q('swatch',k).style.background=v;
 const parsed=parseGradient(v);const mode=q('mode',k);
 if(mode&&refresh){
  if(modes[k]!=='metal')modes[k]=parsed?'gradient':'solid';
  mode.value=modes[k];q('gradient',k).hidden=modes[k]!=='gradient';
  if(parsed&&modes[k]==='gradient')build(k,parsed);
 }
}
function setValue(k,v,refresh=true){
 if(!valid(v,k))return;
 q('hex',k).value=v;q('enable',k).checked=true;
 q('hex',k).setCustomValidity('');q('hex',k).closest('.ed-field').dataset.invalid='false';
 showField(k,v,refresh);draft();
}
const storageKey='ald_admin_palette_v109';
let library=[];
try{const x=JSON.parse(localStorage.getItem(storageKey)||'[]');if(Array.isArray(x))library=x.filter(p=>p&&typeof p.name==='string'&&typeof p.value==='string'&&valid(p.value,p.field)).slice(0,100);}catch{}
function renderLibrary(){
 f.querySelectorAll('[data-library]').forEach(el=>{
  const old=el.value;el.replaceChildren(new Option('Culori și efecte salvate',''));
  library.forEach((p,i)=>{if(valid(p.value,el.dataset.library))el.add(new Option(p.name+' — '+(solid(p.value)?p.value:'gradient'),String(i)));});
  if([...el.options].some(o=>o.value===old))el.value=old;
 });
}
function saveLibrary(){try{localStorage.setItem(storageKey,JSON.stringify(library));renderLibrary();status.textContent='Presetări salvate.';}catch{status.textContent='Colecția nu a putut fi salvată în browser.';}}
function normalizeComputed(v){
 return v.replace(/rgb\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*\)/g,(_,r,g,b)=>'#'+[r,g,b].map(n=>(+n).toString(16).padStart(2,'0')).join('')).replace(/\s+/g,' ');
}
function group(btn,open){btn.setAttribute('aria-expanded',String(open));btn.nextElementSibling.hidden=!open;}
f.querySelectorAll('.ed-group').forEach(b=>b.onclick=()=>{const open=b.getAttribute('aria-expanded')!=='true';f.querySelectorAll('.ed-group').forEach(x=>group(x,x===b&&open));});
function reveal(k){const field=f.querySelector('[data-field="'+k+'"]');if(!field)return;const box=field.parentElement;f.querySelectorAll('.ed-group').forEach(b=>group(b,b.nextElementSibling===box));q('hex',k).focus({preventScroll:true});field.scrollIntoView({block:'nearest',behavior:'smooth'});}
function draft(){recordHistory();dirty=JSON.stringify(snapshot())!==savedSnapshot;status.textContent=dirty?'Nesalvat':'Stil salvat';clearTimeout(timer);const n=++seq;timer=setTimeout(async()=>{if([...f.querySelectorAll('[data-hex]')].some(e=>q('enable',e.dataset.hex).checked&&!valid(e.value,e.dataset.hex)))return;const data=new FormData(f);data.set('action','preview');try{const r=await fetch(location.href,{method:'POST',body:data,credentials:'same-origin'});if(!r.ok)throw Error();const css=await r.text();if(n!==seq)return;const d=frame.contentDocument;if(!d||!d.head)return;let style=d.getElementById('ald-editor-draft');if(!style){style=d.createElement('style');style.id='ald-editor-draft';d.head.append(style);}style.textContent=css;d.querySelectorAll('link[href*="theme.css.php"]').forEach(l=>l.disabled=true);status.textContent=dirty?'Nesalvat':'Stil salvat';}catch(e){status.textContent='Previzualizarea nu a putut fi actualizată.';}},180);}

f.querySelectorAll('[data-hex]').forEach(e=>{
 const k=e.dataset.hex;modes[k]=parseGradient(e.value)?'gradient':'solid';showField(k,e.value);
 e.oninput=()=>{
  const ok=valid(e.value,k);e.closest('.ed-field').dataset.invalid=String(!ok);
  e.setCustomValidity(ok||!q('enable',k).checked?'':'Introdu o culoare HEX sau un gradient liniar valid.');
  if(ok){q('enable',k).checked=true;modes[k]=parseGradient(e.value)?'gradient':'solid';showField(k,e.value);}
  draft();
 };
});
f.querySelectorAll('[data-picker]').forEach(e=>e.oninput=()=>{
 const k=e.dataset.picker;
 if(modes[k]==='metal'){const base=e.value;setValue(k,metal(base),false);e.value=base;}
 else if(modes[k]==='gradient'){
  const row=q('stops',k).children[activeStops[k]??0];if(row){row.children[0].value=e.value;updateGradient(k);}
 }else setValue(k,e.value);
});
f.querySelectorAll('[data-mode]').forEach(el=>el.onchange=()=>{
 const k=el.dataset.mode;modes[k]=el.value;const v=q('hex',k).value,base=firstColor(v);
 if(el.value==='solid')setValue(k,base);
 if(el.value==='metal'){q('gradient',k).hidden=true;setValue(k,metal(base),false);q('picker',k).value=base;}
 if(el.value==='gradient'){
  const parsed=parseGradient(v)||{angle:112,stops:[{color:base,at:0},{color:mix(base,.45),at:100}]};
  build(k,parsed);q('gradient',k).hidden=false;updateGradient(k);
 }
});
f.querySelectorAll('[data-angle-range]').forEach(el=>el.oninput=()=>{q('angle',el.dataset.angleRange).value=el.value;updateGradient(el.dataset.angleRange);});
f.querySelectorAll('[data-angle]').forEach(el=>el.oninput=()=>updateGradient(el.dataset.angle));
f.querySelectorAll('[data-add-stop]').forEach(el=>el.onclick=()=>{
 const k=el.dataset.addStop,x=readGradient(k);if(x.stops.length>=8){status.textContent='Maximum 8 culori într-un gradient.';return;}
 const at=Math.round((x.stops[0].at+x.stops[x.stops.length-1].at)/2);
 x.stops.push({color:firstColor(q('hex',k).value),at});x.stops.sort((a,b)=>a.at-b.at);build(k,x);updateGradient(k);
});
f.querySelectorAll('[data-metal]').forEach(el=>el.onclick=()=>{
 const k=el.dataset.metal;modes[k]='gradient';setValue(k,originalMetal);
});
f.querySelectorAll('[data-copy-current]').forEach(el=>el.onclick=()=>{
 const k=el.dataset.copyCurrent;if(!selectedStyle||selectedStyle.field!==k){status.textContent='Selectează întâi suprafața corespunzătoare în previzualizare.';return;}
 const image=normalizeComputed(selectedStyle.image),color=normalizeComputed(selectedStyle.color);
 const v=image!=='none'&&valid(image,k)?image:image==='none'&&valid(color,k)?color:null;
 if(!v){status.textContent='Stilul selectat nu este un gradient HEX liniar compatibil. Poți alege Argint original sau crea un gradient.';return;}
 modes[k]=parseGradient(v)?'gradient':'solid';setValue(k,v);
});
f.querySelectorAll('[data-enable]').forEach(e=>e.onchange=()=>{
 const k=e.dataset.enable;const input=q('hex',k);
 if(!e.checked){input.setCustomValidity('');}else input.setCustomValidity(valid(input.value,k)?'':'Valoare invalidă.');
 draft();
});
f.querySelectorAll('[data-reset]').forEach(e=>e.onclick=()=>{
 const k=e.dataset.reset;const input=q('hex',k);q('enable',k).checked=false;
 input.value=input.dataset.inherited;input.setCustomValidity('');modes[k]=parseGradient(input.value)?'gradient':'solid';
 showField(k,input.value);draft();
});
f.querySelectorAll('[data-save-preset]').forEach(el=>el.onclick=()=>{
 const k=el.dataset.savePreset,value=q('hex',k).value;
 if(!valid(value,k)){status.textContent='Valoarea nu este validă.';return;}
 const name=prompt('Denumirea culorii sau efectului salvat:','');if(!name||!name.trim())return;
 if(library.length>=100){status.textContent='Colecția permite maximum 100 de presetări.';return;}
 library.push({name:name.trim().slice(0,60),value,field:k});saveLibrary();
});
f.querySelectorAll('[data-library]').forEach(el=>el.onchange=()=>{
 if(el.value==='')return;const p=library[+el.value],k=el.dataset.library;if(!p)return;
 modes[k]=parseGradient(p.value)?'gradient':'solid';setValue(k,p.value);
});
f.querySelectorAll('[data-delete-preset]').forEach(el=>el.onclick=()=>{
 const select=q('library',el.dataset.deletePreset);if(select.value==='')return;
 if(confirm('Ștergi presetarea din colecție?')){library.splice(+select.value,1);saveLibrary();}
});
renderLibrary();
const historyKey='ald-v112-history:'+ED_PAGE+':'+ED_SCOPE_KEY;
function snapshot(){return [...f.querySelectorAll('[data-hex]')].map(e=>[e.dataset.hex,e.value,q('enable',e.dataset.hex).checked]);}
const savedSnapshot=JSON.stringify(snapshot());
let steps=[{name:'Stil salvat',state:snapshot()}], cursor=0, restoring=false;
try{const old=JSON.parse(sessionStorage.getItem(historyKey)||'null');if(old&&old.saved===savedSnapshot&&Array.isArray(old.steps)&&old.steps.length&&old.cursor>=0&&old.cursor<old.steps.length){steps=old.steps;cursor=old.cursor;}}catch{}
const undo=document.getElementById('ed-undo'),redo=document.getElementById('ed-redo'),list=document.getElementById('ed-history-list');
function historyUI(){undo.disabled=cursor===0;redo.disabled=cursor===steps.length-1;list.replaceChildren(...steps.map((x,i)=>new Option((i+1)+'. '+x.name,String(i))));list.value=String(cursor);try{sessionStorage.setItem(historyKey,JSON.stringify({saved:savedSnapshot,steps,cursor}));}catch{}}
function recordHistory(){if(restoring)return;const state=snapshot(),prev=steps[cursor].state;if(JSON.stringify(state)===JSON.stringify(prev))return;if(state.some(([k,v,on])=>on&&!valid(v,k)))return;const changed=state.find((x,i)=>JSON.stringify(x)!==JSON.stringify(prev[i]));steps=steps.slice(0,cursor+1);steps.push({name:changed?f.querySelector('[data-field="'+changed[0]+'"] label').textContent:'Modificare',state});if(steps.length>200)steps.shift();cursor=steps.length-1;historyUI();}
function restoreStep(i){if(i<0||i>=steps.length)return;cursor=i;restoring=true;for(const [k,v,on] of steps[i].state){const e=q('hex',k);if(!e)continue;e.value=v;q('enable',k).checked=on;e.setCustomValidity('');e.closest('.ed-field').dataset.invalid='false';modes[k]=parseGradient(v)?'gradient':'solid';showField(k,v);}draft();restoring=false;historyUI();}
undo.onclick=()=>restoreStep(cursor-1);redo.onclick=()=>restoreStep(cursor+1);list.onchange=()=>restoreStep(+list.value);
document.getElementById('ed-history').onclick=()=>{const b=document.getElementById('ed-history-box');b.hidden=!b.hidden;};
document.getElementById('ed-full').onclick=()=>document.querySelector('.editor').classList.toggle('ed-full');
function shortcuts(e){if(!(e.ctrlKey||e.metaKey))return;const k=e.key.toLowerCase();if(k==='s'){e.preventDefault();f.requestSubmit(document.querySelector('[form="theme-form"]'));}else if(k==='z'||k==='y'){e.preventDefault();restoreStep(cursor+((k==='y'||e.shiftKey)?1:-1));}}
window.addEventListener('keydown',shortcuts);
historyUI();if(JSON.stringify(steps[cursor].state)!==savedSnapshot)restoreStep(cursor);
document.getElementById('ed-cancel').onclick=()=>{if(!dirty||confirm('Anulezi modificările nesalvate?')){sessionStorage.removeItem(historyKey);dirty=false;location.reload();}};
nav.querySelectorAll('select').forEach(e=>{e.dataset.original=e.value;e.onchange=()=>{if(dirty&&!confirm('Schimbi zona fără a salva modificările?')){e.value=e.dataset.original;return;}sessionStorage.removeItem(historyKey);dirty=false;if(e.name==='page')nav.elements.scope.value='page';nav.submit();};});
f.addEventListener('submit',e=>{
 if(e.submitter?.value==='save'){
  const invalid=[...f.querySelectorAll('[data-hex]')].find(el=>q('enable',el.dataset.hex).checked&&!valid(el.value,el.dataset.hex));
  if(invalid){e.preventDefault();status.textContent='Verifică valoarea din câmpul selectat.';reveal(invalid.dataset.hex);return;}
 }
 dirty=false;
});
window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
document.querySelectorAll('[data-size]').forEach(b=>b.onclick=()=>{frame.style.width=b.dataset.size;document.querySelectorAll('[data-size]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));});
document.querySelectorAll('[data-ed-nav]').forEach(a=>a.addEventListener('click',e=>{if(dirty&&!confirm('Schimbi zona fără a salva?')){e.preventDefault();return;}sessionStorage.removeItem(historyKey);dirty=false;}));
const previewToggle=document.getElementById('ed-switch-preview');
if(previewToggle)previewToggle.addEventListener('click',()=>{
 const d=frame.contentDocument;if(!d)return;
 const switches=[...d.querySelectorAll('.ald-switch:not(:disabled)')];
 const value=previewToggle.getAttribute('aria-pressed')!=='true';
 switches.forEach(s=>s.checked=value);
 previewToggle.setAttribute('aria-pressed',String(value));
 previewToggle.textContent=value?'Stare activată':'Stare dezactivată';
});
frame.addEventListener('load',()=>{const d=frame.contentDocument;if(!d||!d.body)return;const w=frame.contentWindow;d.addEventListener('keydown',shortcuts);let scope=ED_SCOPE?d.querySelector(ED_SCOPE):d.body;if(scope&&scope!==d.body)scope.scrollIntoView({block:'start'});
d.addEventListener('submit',e=>{e.preventDefault();e.stopImmediatePropagation();},true);
d.addEventListener('click',e=>{if(e.target.closest?.('[data-ed-open-gallery]'))return;e.preventDefault();e.stopImmediatePropagation();let el=e.target;if(!el.closest)return;if(!el.closest)return;
const candidates=Object.entries(ED_ZONES).map(([key,info])=>({key,info,root:el.closest(info[1])})).filter(x=>x.root);
candidates.sort((a,b)=>a.root===b.root?0:a.root.contains(b.root)?1:b.root.contains(a.root)?-1:0);
const zone=candidates[0];

let k='background',prop='backgroundColor',target=el;
const btn=el.closest('.btn-main,.nav-cta,.about-btn-primary,.work-order-primary,.gallery-order-simple,.gallery-order-btn,.portfolio-order-btn,.portfolio-action-primary,button[type=submit],.btn-ghost,.about-btn-secondary,.work-order-secondary,.filter-btn,button');
if(el.closest('.ald-switch')){target=el.closest('.ald-switch');k=target.checked?'switch_on':'switch_off';prop='backgroundColor';}
else if(el.closest('#ald-native-chat-skin,.ald-consent-launch')){target=el.closest('#ald-native-chat-skin,.ald-consent-launch');if(el.closest('svg')){k='icon';prop='color';}else{k='background';prop='backgroundColor';}}
else if(el.closest('.work-order-btn,.portfolio-action')){target=el.closest('.work-order-btn,.portfolio-action');k=target.matches('.work-order-primary,.portfolio-action-primary')?'button_text':'secondary_text';prop='color';}
else if(btn){target=btn;k=btn.matches('.btn-main,.nav-cta,.about-btn-primary,.work-order-primary,.gallery-order-simple,.gallery-order-btn,.portfolio-order-btn,.portfolio-action-primary,button[type=submit]')?'button':'secondary';}
else if(el.closest('svg,i,.bi')){k='icon';prop='color';}
else if(el.closest('h1,h2,h3,h4,h5,h6')){target=el.closest('h1,h2,h3,h4,h5,h6');k='heading';prop='color';}
else if(el.closest('.ald-legal-toc a')){target=el.closest('.ald-legal-toc a');k=target.classList.contains('active')?'toc_active_text':'toc_text';prop='color';}
else if(el.closest('a')){target=el.closest('a');k='link';prop='color';}
else if(el.closest('p,small,.section-label')){target=el.closest('p,small,.section-label');k='muted';prop='color';}
else if(el.closest('.work-card,.portfolio-card,.service-card-row,.contact-form-card,input,textarea')){target=el.closest('.work-card,.portfolio-card,.service-card-row,.contact-form-card,input,textarea');k='card';}
if(k==='background'&&zone&& !el.closest('#ald-native-chat-skin,.ald-consent-launch'))target=zone.root;
if(zone?.key==='project_cards'&&k==='card'){k='background';target=zone.root;}
if(zone?.key==='gallery_frame'&&k==='card'){k='background';target=zone.root;}
if(zone&&ED_SCOPE_KEY!==zone.key){
 if(dirty&&!confirm('Deschizi secțiunea '+zone.info[0]+' fără a salva modificările curente?'))return;
 sessionStorage.removeItem(historyKey);dirty=false;const url=new URL(location.href);url.searchParams.set('page',ED_PAGE==='global'&&ED_SCOPE_KEY==='page'?'home':ED_PAGE);url.searchParams.set('scope',zone.key);url.searchParams.set('field',k);url.searchParams.delete('saved');location.href=url.href;return;
}
if(ED_SCOPE&&!el.closest(ED_SCOPE)){read.textContent='Elementul nu aparține secțiunii selectate.';return;}
if(selected)selected.style.outline=selected.dataset.edOutline||'';selected=target;selected.dataset.edOutline=selected.style.outline;selected.style.outline='2px solid #e7d5be';const cs=w.getComputedStyle(target);
selectedStyle={field:k,image:cs.backgroundImage,color:cs.backgroundColor};
if(!q('hex',k)){read.textContent='Alege o setare din panou.';return;}
read.textContent='Element selectat: '+(f.querySelector('[data-field="'+k+'"] label').textContent)+' • '+(cs.backgroundImage!=='none'&&prop==='backgroundColor'?cs.backgroundImage:cs[prop]);reveal(k);
},true);
if(ED_SCOPE_KEY.startsWith('gallery')){
 let tries=0;
 const openProject=()=>{
  const modal=d.getElementById('galleryModal');if(!modal)return;
  const item=d.querySelector('.gallery-item:not(.gallery-virtual-item)');
  if(item){item.dataset.edOpenGallery='1';item.click();delete item.dataset.edOpenGallery;}
  if(!modal.classList.contains('active')){
   if(++tries<20){setTimeout(openProject,150);return;}
   const img=d.getElementById('galleryModalImage');if(img){img.src='images/brand_auto1.jpg';img.hidden=false;}
   const title=d.getElementById('galleryModalTitle');if(title)title.textContent='Branding auto';
   const service=d.getElementById('galleryModalService');if(service)service.textContent='Branding Auto';
   const desc=d.getElementById('galleryModalDesc');if(desc)desc.textContent='Previzualizare proiect';
   modal.classList.add('active');modal.setAttribute('aria-hidden','false');
  }
 };
 openProject();
}
if(dirty)draft();
const initialField=new URLSearchParams(location.search).get('field');
if(initialField&&q('hex',initialField))reveal(initialField);
});
})();
