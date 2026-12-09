(()=>{"use strict";
const b=document.querySelector("#navMenu"),n=document.querySelector("#navLinksWrap");
if(b&&n)b.addEventListener("click",()=>{b.setAttribute("aria-expanded",String(n.classList.toggle("active")));});
const toc=document.querySelector(".ald-legal-toc"), sections=[...document.querySelectorAll(".ald-legal-section")];
if(!toc||!sections.length)return;
const links=[...toc.querySelectorAll("a")], header=document.querySelector("#navbarTop"), details=toc.querySelector("details");
const mobile=matchMedia("(max-width: 767px)");
function offset(){const h=Math.ceil(header?.getBoundingClientRect().height||82)+24;document.documentElement.style.setProperty("--ald-legal-offset",h+"px");return h;}
function syncDetails(){details.open=!mobile.matches;}
syncDetails(); if(mobile.addEventListener)mobile.addEventListener("change",syncDetails);
let active=-1,scheduled=false;
function update(){scheduled=false;const line=offset()+20;let current=0;for(let i=0;i<sections.length;i++){if(sections[i].getBoundingClientRect().top<=line)current=i;else break;}if(window.innerHeight+window.scrollY>=document.documentElement.scrollHeight-4)current=sections.length-1;if(current===active)return;active=current;links.forEach((a,i)=>{a.classList.toggle("active",i===current);if(i===current)a.setAttribute("aria-current","location");else a.removeAttribute("aria-current");});if(!mobile.matches){const a=links[current];const r=a.getBoundingClientRect(),t=toc.getBoundingClientRect();if(r.bottom>t.bottom)toc.scrollTop+=r.bottom-t.bottom+8;else if(r.top<t.top)toc.scrollTop-=t.top-r.top+8;}}
function schedule(){if(!scheduled){scheduled=true;requestAnimationFrame(update);}}
window.addEventListener("scroll",schedule,{passive:true});window.addEventListener("resize",schedule);window.addEventListener("load",schedule);
links.forEach((a,i)=>a.addEventListener("click",e=>{e.preventDefault();if(mobile.matches)details.open=false;history.pushState(null,"",a.hash);const target=sections[i];const y=target.getBoundingClientRect().top+scrollY-offset();window.scrollTo({top:y,behavior:matchMedia("(prefers-reduced-motion: reduce)").matches?"instant":"smooth"});schedule();}));
offset();update();
})();