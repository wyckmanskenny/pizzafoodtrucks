'use strict';
// Het formulier toont pas een bevestiging na acceptatie door de server.
async function sendEnquiry(fields) {
  const fallback = 'Versturen lukt momenteel niet. Je gegevens staan nog in het formulier. Probeer het over enkele minuten opnieuw.';
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), 25000);
  let result, status;
  try {
    const response = await fetch('aanvraag.php', {
      method: 'POST', credentials: 'same-origin', mode: 'same-origin', cache: 'no-store', redirect:'error',
      signal: controller.signal,
      headers: {'Content-Type':'application/json','X-Pizza-Form':'1','Accept':'application/json'},
      body: JSON.stringify({...fields, website:document.querySelector('input[name="website"]')?.value || ''})
    });
    status = response.status;
    result = await response.json();
  } catch {
    throw new Error(fallback);
  } finally {clearTimeout(timer)}
  if (status !== 200 || result?.ok !== true || !result.reference) {
    throw new Error(result?.error || fallback);
  }
  window.dataLayer = window.dataLayer || [];
  if (Array.isArray(window.dataLayer)) window.dataLayer.push({
    event:'generate_lead',form_type:fields.type,truck_id:fields.truckId||'',event_id:result.reference
  });
  return result;
}
