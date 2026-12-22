'use strict';
(() => {
 const form=document.querySelector('#enquiry'), result=document.querySelector('#form-response'), btn=form.querySelector('button');
 if(form.dataset.type==='contact' && new URLSearchParams(location.search).get('onderwerp')==='profiel') form.elements.subject.value='Mijn profiel aanpassen';
 form.onsubmit=async e=>{
  e.preventDefault();
  if(btn.disabled)return;
  const data=Object.fromEntries(new FormData(form));
  data.type=form.dataset.type;
  data.message=data.subject.trim()+'\n\n'+data.message.trim();
  if(!data.subject.trim()||!form.elements.message.value.trim()||!data.name.trim()){
   result.textContent='Vul alle verplichte velden in.';result.hidden=false;return;
  }
  btn.disabled=true;
  const caption=btn.textContent;
  btn.textContent='Bezig met versturen…';
  result.hidden=true;
  try {
   const sent=await sendEnquiry(data);
   form.reset();form.hidden=true;
   result.textContent='Bedankt, we hebben je '+(data.type==='owner'?'aanmelding':'bericht')+' ontvangen. Je referentie is '+sent.reference+'.';
  }catch(error){result.textContent=error.message}
  finally{btn.disabled=false;btn.textContent=caption;result.hidden=false;result.focus()}
 };
})();
