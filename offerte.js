(()=>{
"use strict";
const form=$('#quote-form'), stages=$$('.stage'), progress=$$('#progress button');
const typeIcons=['rings','work','gift','sun','tent','more'];
let sending=false;
const param=new URLSearchParams(location.hash.slice(1)), qDate=$('#q-date'), qPlace=$('#q-place'), problem=$('#problem');
let stage=0,reviewing=false;
$('.occasions').innerHTML=occasions.map((o,i)=>'<label class="occasion"><input required type="radio" name="event" value="'+o+'"><span>'+icon(typeIcons[i])+o+'</span></label>').join('');
const choices=[
 ['Houtovenpizza','9017'],['Italiaanse pizza','8838'],['Pizzahoorntjes','8750'],
 ['Pizza en pasta','9789'],['Pizza en tapas','8662'],['Vegetarische pizza','7557']
];
$('#pic-options').innerHTML=choices.map(([label,id])=>'<label class="taste"><input name="food" type="checkbox" value="'+label+'"><span><img src="assets/ft-'+id+'.webp" alt="">'+label+'</span></label>').join('');
locationPicker(qPlace,$('#q-places'));
qDate.min=today;
const val=id=>$('#'+id).value.trim();
const eventName=()=>$('[name="event"]:checked')?.value||'';
const foods=()=>$$('[name="food"]:checked').map(e=>e.value);
if(param.has('feest')&&/^[0-5]$/.test(param.get('feest')))$$('[name="event"]')[Number(param.get('feest'))].checked=true;
if(param.has('plaats'))qPlace.value=param.get('plaats').slice(0,80);
if(param.has('datum')&&param.get('datum')>=today&&/^\d{4}-\d{2}-\d{2}$/.test(param.get('datum')))qDate.value=param.get('datum');
$('#no-date').onchange=e=>{qDate.disabled=e.target.checked};
function clearError(){problem.hidden=true;$$('[aria-invalid=true]').forEach(e=>{e.removeAttribute('aria-invalid');e.removeAttribute('aria-describedby')})}
form.addEventListener('change',clearError);
form.addEventListener('input',clearError);
function error(input,message){
 input.setAttribute('aria-invalid','true');input.setAttribute('aria-describedby','problem');
 problem.hidden=false;problem.textContent=message;
 const focusable=input.tagName==='FIELDSET'?$('input',input):input;if(input.closest(".with-icon"))input.closest(".with-icon").after(problem);else input.after(problem);
 focusable.focus({preventScroll:true});input.scrollIntoView({block:'center',behavior:'instant'});return false;
}
function validate(n){
 if(n===0){
  if(!eventName())return error($('#occasion'),'Kies voor welk feest je een pizzafoodtruck zoekt.');
  if(!qDate.disabled&&(!qDate.value||qDate.value<today))return error(qDate,'Kies vandaag of een latere datum, of duid aan dat je datum nog niet vastligt.');
  if(!$('#guests').checkValidity()||!Number.isInteger(+$('#guests').value))return error($('#guests'),'Vul het verwachte aantal gasten in, vanaf 1 persoon.');
  if(!val('q-place'))return error(qPlace,'Geef de gemeente of postcode van je feest op.');
  if(val('from')&&val('to')===val('from')){$('#timing').open=true;return error($('#to'),'Kies een ander einduur dan het startuur.')}
 }
 if(n===2){
  if(!val('name'))return error($('#name'),'Vul je naam in.');
  if(!$('#email').checkValidity()||!/^.+@.+\..+$/.test(val('email')))return error($('#email'),'Vul een geldig e-mailadres in.');
  if(!/^\+?[\d() ./-]+$/.test(val('phone'))||!/^\d{8,15}$/.test(val('phone').replace(/\D/g,'')))return error($('#phone'),'Vul een geldig telefoonnummer in met 8 tot 15 cijfers.');
 }
 return true;
}
function enquiry(){
 const place=val('q-place'), postcode=place.match(/^\d{4}\b/)?.[0]||'';
 const preferences=foods();
 if(val('budget'))preferences.push(val('budget')+' per persoon');
 return {
  type:'general', event:eventName(), date:qDate.disabled?'':qDate.value,
  start:val('from'), end:val('to'), guests:val('guests'),
  street:val('street'), number:val('number'), postcode, city:place.slice(postcode.length).trim(),
  preferences:preferences.join(', '), message:val('notes'),
  name:val('name'), email:val('email'), phone:val('phone')
 };
}
function summary(){
 const time=[val('from')?'Vanaf '+val('from'):'',val('to')?'tot '+val('to')+(val('from')&&val('to')<val('from')?' (volgende dag)':''):''].filter(Boolean).join(' ');
 const groups=[
  ['Je feest',[eventName()+' voor '+val('guests')+(+val('guests')===1?' gast':' gasten'),qDate.disabled?'Datum nog te bepalen':niceDate(qDate.value),time,[[val('street'),val('number')].filter(Boolean).join(' '),val('q-place')].filter(Boolean).join(', ')]],
  ['Je wensen',[foods().join(', ')||'Geen voorkeur',val('budget')?val('budget')+' per persoon':'',val('notes')]],
  ['Contact',[val('name'),val('email'),val('phone')]]
 ];
 $('#summary').innerHTML=groups.map(([title,lines],i)=>'<section><div><h3>'+title+'</h3>'+lines.filter(Boolean).map(s=>'<p>'+escapeHTML(s)+'</p>').join('')+'</div><button type="button" class="text-btn" data-edit="'+i+'" aria-label="'+title+' wijzigen">Wijzigen</button></section>').join('');
}
function show(n,scroll=true){
 stage=n;clearError();
 stages.forEach((s,i)=>s.hidden=i!==n);
 progress.forEach((b,i)=>{
  b.disabled=i>=n;
  if(i===n)b.setAttribute('aria-current','step');else b.removeAttribute('aria-current');
  b.classList.toggle('finished',i<n);
 });
 if(n===3){reviewing=false;summary()}
 $('#progress').hidden=n===4;
 $('.q-actions').hidden=n===4;
 $('#back').hidden=n===0&&!reviewing;
 $('#back').textContent=reviewing?'Annuleer wijziging':'Vorige stap';
 $('#forward').textContent=reviewing?'Wijziging opslaan':['Verder naar je wensen','Verder naar contact','Bekijk je aanvraag','Offerte aanvragen'][n]||'';
 if(scroll){
  const pos=$('.quote-pane').getBoundingClientRect().top+window.scrollY;
  window.scrollTo({top:innerWidth<=820?Math.max(0,pos-14):0,behavior:'instant'});
  $('h2',stages[n]).focus({preventScroll:true});
 }
}
let saved=[];
function edit(n){
 saved=$$('input,textarea,select',form).map(el=>[el,el.value,el.checked,el.disabled]);reviewing=true;show(n);
}
$('#back').onclick=()=>{
 if(!reviewing)return show(stage-1);
 saved.forEach(([el,value,checked,disabled])=>{el.value=value;el.checked=checked;el.disabled=disabled});show(3);
};
form.addEventListener('click',e=>{
 const editBtn=e.target.closest('[data-edit]'),jump=e.target.closest('[data-go]');
 if(editBtn)edit(+editBtn.dataset.edit);
 if(jump&&!jump.disabled){if(stage===3||reviewing)editFromReview(+jump.dataset.go);else show(+jump.dataset.go)}
});
function editFromReview(n){
 if(reviewing&&!validate(stage))return;
 edit(n);
}
form.addEventListener('submit',async e=>{
 e.preventDefault();
 if(sending||stage===4||!validate(stage))return;
 if(stage!==3)return show(reviewing?3:stage+1);
 for(let n=0;n<3;n++)if(!validate(n)){show(n);validate(n);return}
 clearError();
 sending=true;
 form.setAttribute('aria-busy','true');
 const buttons=$$('button:not(:disabled)',form);
 buttons.forEach(b=>b.disabled=true);
 $('#forward').textContent='Bezig met versturen…';
 try{
  const result=await sendEnquiry(enquiry());
  if(!result?.ok)throw new Error('Je aanvraag kon niet worden verstuurd. Probeer het opnieuw.');
  $('#reference').textContent=result.reference?'Je referentie is '+result.reference+'.':'';
  form.reset();
  saved=[];
  $('#summary').replaceChildren();
  show(4);
 }catch(err){
  $('.q-actions').before(problem);
  problem.textContent=err.message||'Je aanvraag kon niet worden verstuurd. Probeer het opnieuw.';
  problem.hidden=false;
  problem.focus();
 }finally{
  sending=false;
  form.removeAttribute('aria-busy');
  buttons.forEach(b=>b.disabled=false);
  $('#forward').textContent='Offerte aanvragen';
 }
});
$('#again').onclick=()=>{
 form.reset();qDate.disabled=false;$('#timing').open=false;
 $('#reference').textContent='';
 if(location.hash)history.replaceState(null,'',location.href.split('#')[0]);show(0);
};
$('#support').onclick=()=>openDialog('<div class="modal-pad"><h2 id="modal-title">Hulp bij je aanvraag</h2><p>Weet je het exacte aantal gasten nog niet? Een schatting volstaat. Je kan ook aangeven dat de datum nog niet vastligt.</p><p>Ons team bekijkt je aanvraag en contacteert de pizzafoodtrucks die bij je wensen passen. Je kan je gegevens nakijken voor je de aanvraag verstuurt.</p><div class="modal-actions"><button class="btn primary" data-close>Verder invullen</button></div></div>');
show(0,false);
})();
