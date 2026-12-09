(() => {
"use strict";
const key="ald_privacy_v2", ttl=180*86400000;
const editorPreview=(()=>{try{return window.parent!==window&&window.parent.location.origin===location.origin&&new URLSearchParams(location.search).get("ald_editor")==="1";}catch{return false;}})();
let choice=null;
try { const c=JSON.parse(localStorage.getItem(key)); if(c && c.version===2 && typeof c.chat==="boolean" && typeof c.maps==="boolean" && Date.now()-c.time<ttl && Date.now()>=c.time) choice=c; } catch {}
if(editorPreview)choice={version:2,time:Date.now(),maps:false,chat:false};
window.ALDConsent={allowed:category=>!editorPreview&&!!choice?.[category], open:()=>{}};
function start(){
 const panel=document.createElement("section");
 panel.className="ald-consent"; panel.setAttribute("role","region"); panel.setAttribute("aria-label","Preferințe de confidențialitate");
 const cookieIcon=`<svg viewBox="0 0 24 24" width="25" height="25" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9 5 5 0 0 1-5-5 4 4 0 0 1-4-4Z"/><path d="M8 9h.01M8 16h.01M14 15h.01M5.5 12h.01M12 19h.01" stroke-width="3"/></svg>`;
 panel.innerHTML=`<header class="ald-cookie-head">${cookieIcon}<h2 id="ald-cookie-title">Preferințe cookie</h2><button class="ald-close" type="button" data-action="close" aria-label="Închide fără a accepta">×</button></header><div class="ald-cookie-body"><p>Folosim cookie-uri pentru funcționarea site-ului. Cu acordul tău, activăm harta interactivă și chatul online. Poți modifica alegerea oricând din setările cookie.</p><div data-options hidden><p>Alege serviciile pe care le permiți. Preferințele sunt păstrate timp de 180 de zile.</p>${[
 ["Strict necesare","Asigură funcționarea site-ului, securitatea și memorarea alegerii.","ald_privacy_v2: preferințe, 180 de zile. artlifeOfferService: serviciul ales, sesiunea filei.",null],
 ["Hărți interactive","Permite afișarea locației prin Google Maps.","Google Maps poate primi adresa IP și date tehnice. Duratele de stocare depind de furnizor și browser.","maps"],
 ["Chat online","Permite comunicarea prin asistentul virtual Botpress.","Botpress poate primi mesaje și date tehnice; artlife_chat_* păstrează informații de conversație în sesiune.","chat"]
 ].map(([name,desc,tech,cat])=>`<div class="ald-cookie-category"><div class="ald-cookie-row"><h3>${name}</h3>${cat?`<input class="ald-switch" type="checkbox" role="switch" data-cat="${cat}" aria-label="${name}">`:`<input class="ald-switch" type="checkbox" role="switch" checked disabled aria-label="Strict necesare, mereu active">`}</div><p>${desc}</p>${cat?"":"<small>Mereu active</small>"}<details><summary>Tehnologii și stocare</summary><p>${tech}</p></details></div>`).join("")}</div></div><div class="ald-cookie-bottom"><div class="ald-consent-actions"><button type="button" data-action="all">Acceptă toate</button><button type="button" data-action="none">Doar necesare</button><button type="button" data-action="custom">Personalizează</button><button type="button" data-action="save" hidden>Salvează setările</button></div><div class="ald-policy-links"><a href="politica-cookies.html">Politica de cookies</a><a href="politica-confidentialitate.html">Politica de confidențialitate</a><a href="termeni-si-conditii.html">Termeni și condiții</a></div></div>`;
 panel.setAttribute("aria-labelledby","ald-cookie-title");
 document.body.append(panel); panel.hidden=!!choice;
 const launch=document.createElement("button");launch.type="button";launch.className="ald-consent-launch";launch.innerHTML=cookieIcon;launch.setAttribute("aria-label","Setări cookie");launch.title="Setări cookie";launch.hidden=!panel.hidden;document.body.append(launch);
 const options=panel.querySelector("[data-options]"), save=panel.querySelector('[data-action="save"]');
 const open=()=>{panel.hidden=false;launch.hidden=true;options.hidden=false;save.hidden=false;panel.classList.add("ald-custom-open");panel.querySelector("h2").textContent="Setări de confidențialitate";panel.querySelector('[data-action="custom"]').hidden=true;for(const input of panel.querySelectorAll("[data-cat]"))input.checked=!!choice?.[input.dataset.cat];panel.querySelector('[data-action="all"]').focus();};
 window.ALDConsent.open=open;launch.addEventListener("click",open);
 document.querySelectorAll("[data-ald-settings]").forEach(b=>b.addEventListener("click",open));
 panel.addEventListener("keydown",e=>{if(e.key==="Escape"){panel.hidden=true;launch.hidden=false;launch.focus();}});
 panel.addEventListener("click",e=>{
 const action=e.target.closest("[data-action]")?.dataset.action;if(!action)return;
 if(action==="custom"){open();return;}
 if(action==="close"){panel.hidden=true;launch.hidden=false;launch.focus();return;}
 if(editorPreview){panel.hidden=true;launch.hidden=false;return;}
 const next={version:2,time:Date.now(),maps:action==="all"||(action==="save"&&panel.querySelector('[data-cat="maps"]').checked),chat:action==="all"||(action==="save"&&panel.querySelector('[data-cat="chat"]').checked)};
 try{localStorage.setItem(key,JSON.stringify(next));}catch{panel.querySelector("p").textContent="Preferințele nu au putut fi salvate. Verifică setările de stocare ale browserului; alegerea anterioară nu a fost modificată.";return;}
 if(!next.chat){try{for(const k of Object.keys(sessionStorage))if(k.startsWith("artlife_chat_"))sessionStorage.removeItem(k);for(const k of Object.keys(localStorage))if(/botpress|webchat/i.test(k))localStorage.removeItem(k);}catch{}}
 location.reload();
 });
 if(editorPreview&&new URLSearchParams(location.search).get("ald_scope")?.startsWith("consent"))open();
 document.querySelectorAll("iframe[data-ald-map]").forEach(frame=>{
 if(window.ALDConsent.allowed("maps")){frame.src=frame.dataset.aldMap;return;}
 frame.hidden=true;const placeholder=document.createElement("div");placeholder.className="ald-map-placeholder";
 placeholder.innerHTML='<span>Harta Google Maps este dezactivată conform preferințelor tale.</span><button type="button">Configurează preferințele</button>';
 frame.parentElement.insertAdjacentElement("beforebegin",placeholder);placeholder.querySelector("button").addEventListener("click",open);
 });
}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",start,{once:true});else start();
})();