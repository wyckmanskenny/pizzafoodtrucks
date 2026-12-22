"use strict";
const $ = (s,p=document) => p.querySelector(s);
const $$ = (s,p=document) => [...p.querySelectorAll(s)];
const escapeHTML = value => String(value).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const glyphs = {
 pin:'<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.8"/>',
 calendar:'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7.5 3v4m9-4v4M3 10h18m-13 4h.3m3.7 0h.3m3.7 0h.3M8 17.5h.3m3.7 0h.3"/>',
 fork:'<path d="M3 3v5a3.5 3.5 0 0 0 7 0V3M6.5 3v18M20 21V3c-3 0-5.5 4-5.5 9v1H20"/>',
 search:'<circle cx="10.6" cy="10.6" r="7.6"/><path d="m16.1 16.1 5 5"/>',
 heart:'<path d="M20.8 5.3a5.6 5.6 0 0 0-7.9 0l-.9.9-.9-.9A5.6 5.6 0 0 0 3.2 13.2L12 21.3l8.8-8.1a5.6 5.6 0 0 0 0-7.9Z"/>',
 down:'<path d="m6 9 6 6 6-6"/>',left:'<path d="m14.5 6-6 6 6 6"/>',right:'<path d="m9.5 6 6 6-6 6"/>',
 check:'<path d="m4 12 5 5L20 6"/>',menu:'<path d="M3 6h18M3 12h18M3 18h18"/>',
 plus:'<path d="M4 12h16M12 4v16"/>', close:'<path d="M6 6l12 12M6 18 18 6"/>',
 star:'<path fill="currentColor" d="m12 2 3.1 6.4 7 1-5.1 5 1.2 7L12 18l-6.2 3.4 1.2-7-5.1-5 7-1Z"/>',
 people:'<circle cx="9" cy="7" r="3.5"/><path d="M2 20v-1a7 6 0 0 1 14 0v1M16 4a3.5 3.5 0 0 1 0 7m2 3c3 .8 4 3 4 6"/>',
 clock:'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 rings:'<circle cx="8.5" cy="14" r="6"/><circle cx="15.5" cy="14" r="6"/><path d="m8.5 8-3-3L7 3h3l1.5 2Z"/>',
 gift:'<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8c0-6-6-7-6-3 0 3 5 3 6 3Zm0 0c0-6 6-7 6-3 0 3-5 3-6 3Z"/>',
 work:'<rect x="2" y="6" width="20" height="15" rx="2.5"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M2 11q10 4 20 0M12 12v3"/>',
 tent:'<path d="M12 8V2l6 2-6 2M2 14l10-6 10 6q-3 4-5 0-2 4-5 0-3 4-5 0-3 4-5 0M4 16v5h16v-5M10 16l-2 5m6-5 2 5"/>',
 sun:'<circle cx="12" cy="12" r="5"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>',
 more:'<g fill="currentColor"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></g>',
 help:'<circle cx="12" cy="12" r="9.5"/><path d="M9 9a3 3 0 1 1 5 2.2c-1.3.9-2 1.3-2 2.5M12 17h.1"/>'
};
function icon(id){return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+glyphs[id]+'</svg>'}
$$('[data-icon]').forEach(x=>x.outerHTML=icon(x.dataset.icon));
const occasions = ['Trouwfeest','Bedrijfsfeest','Privéfeest','Communie of lentefeest','Festival of event','Ander feest'];
function dateString(date){
 return [date.getFullYear(),String(date.getMonth()+1).padStart(2,'0'),String(date.getDate()).padStart(2,'0')].join('-');
}
const today=dateString(new Date());
function niceDate(s){return new Date(s+'T12:00:00').toLocaleDateString('nl-BE',{day:'numeric',month:'short',year:'numeric'})}
const clean=v=>v.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
const directory=(typeof towns==="undefined"?[]:towns).map(([code,city,region,country])=>({code,city,region,country,key:clean(city),label:code+' '+city+(country==='NL'?' (NL)':'')}));
function matches(value){
 const key=clean(value), post=key.match(/^([0-9]{1,4})/);
 const suggestions=key?directory.filter(x=>post?(x.code.startsWith(post[1])&&(key.length<=4||clean(x.label).startsWith(key)||key.match(/^\d{4}\s?[a-z]{2}$/)&&x.country==='NL')):x.key.startsWith(key)):
   ['Antwerpen','Brussel','Gent','Brugge','Leuven','Hasselt'].map(v=>directory.find(t=>t.city===v)).filter(Boolean);
 const unique = new Set();
 return suggestions.sort((a,b)=>Number(b.key===key)-Number(a.key===key)||a.key.length-b.key.length).filter(x=>{
  const id=x.key+x.country+x.region;
  if (unique.has(id))return false;
  unique.add(id);return true;
 }).slice(0,7);
}
const townIndex=new Map();
for(const x of directory)for(const k of [clean(x.label),x.key,x.code])if(!townIndex.has(k))townIndex.set(k,x);
function getTown(s){
 const key=clean(s);
 return key ? townIndex.get(key) : null;
}
function locationPicker(field,box){
 field.setAttribute('role','combobox');field.setAttribute('aria-autocomplete','list');field.setAttribute('aria-controls',box.id);field.setAttribute('aria-expanded','false');
 box.setAttribute('role','listbox');
 let index=-1,items=[];
 function close(){box.hidden=true;field.setAttribute('aria-expanded','false');field.removeAttribute('aria-activedescendant')}
 function select(n){field.value=items[n].label;close();field.dispatchEvent(new Event('change',{bubbles:true}))}
 function show(){
  hideDropdowns();items=matches(field.value);index=-1;field.removeAttribute('aria-activedescendant');
  box.innerHTML=items.map((it,n)=>'<button role="option" aria-selected="false" tabindex="-1" type="button" id="'+box.id+n+'" data-place="'+n+'">'+icon('pin')+'<span>'+escapeHTML(it.label)+'<small>'+escapeHTML(it.region)+'</small></span></button>').join('');
  box.hidden=!items.length;field.setAttribute('aria-expanded',String(!box.hidden));
 }
 field.addEventListener('focus',show);field.addEventListener('input',show);field.addEventListener('click',show);
 field.addEventListener('blur',()=>setTimeout(close,160));
 box.addEventListener('mousedown',e=>e.preventDefault());
 box.addEventListener('click',e=>{const btn=e.target.closest('[data-place]');if(btn)select(+btn.dataset.place)});
 field.addEventListener('keydown',e=>{
  if(e.key==='Escape'){close();return}
  if(box.hidden)return;
  if(e.key==='ArrowDown'||e.key==='ArrowUp'){
   e.preventDefault();index=(index+(e.key==='ArrowDown'?1:-1)+items.length)%items.length;
   [...box.children].forEach((el,n)=>el.setAttribute('aria-selected',String(index===n)));
   field.setAttribute('aria-activedescendant',box.children[index].id);box.children[index].scrollIntoView({block:'nearest'});
  } else if(e.key==='Enter'&&index>=0){e.preventDefault();select(index)}
  else if(e.key==='Enter')close();
 });
}
function hideDropdowns(){
 $$('[data-dropdown]').forEach(b=>{b.setAttribute('aria-expanded','false');document.getElementById(b.dataset.dropdown).hidden=true});
}
document.addEventListener('click',e=>{
 const trigger=e.target.closest('[data-dropdown]');
 if(trigger){
  const box=document.getElementById(trigger.dataset.dropdown),open=box.hidden;
  hideDropdowns();box.hidden=!open;trigger.setAttribute('aria-expanded',String(open));
 }else if(!e.target.closest('.filter-panel'))hideDropdowns();
});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){
 const t=$('[data-dropdown][aria-expanded="true"]');if(t){hideDropdowns();t.focus()}
}});
const modal=$('#modal');
function openDialog(html,cls=''){
 modal.className=cls;modal.innerHTML='<button data-close class="round close" aria-label="Sluiten">'+icon('close')+'</button>'+html;
 if(!modal.open)modal.showModal();
 modal.scrollTop=0;$('.close',modal).focus({preventScroll:true});
}
modal.addEventListener('click',e=>{
 const r=modal.getBoundingClientRect();
 if(e.target.closest('[data-close]')||e.target===modal&&(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom))modal.close();
});
