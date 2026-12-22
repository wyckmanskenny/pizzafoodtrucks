'use strict';
(() => {
  const page = document.querySelector('[data-profile-id]');
  if (!page) return;

  // De sluitingsdagen komen uit dezelfde serverweergave als het leesbare overzicht.
  const input = document.getElementById('party-date');
  const message = document.getElementById('date-message');
  const ctas = Array.from(document.querySelectorAll('[data-quote]'));
  const direct = ctas[0].getAttribute('href');
  const action = page.querySelector('.check-date [data-quote]');
  const days = new Set(Array.from(page.querySelectorAll('.closed-week [data-day]'), el => Number(el.dataset.day)));
  const dates = new Set(Array.from(page.querySelectorAll('.closed-dates time'), el => el.dateTime));
  function checkDate() {
    const value = input.value;
    const day = input.valueAsDate;
    let error = '';
    if (input.validity.badInput) error = 'Vul de volledige datum in.';
    else if (value && (!day || !input.validity.valid || value < input.min)) error = 'Kies vandaag of een latere datum.';
    else if (value && (dates.has(value) || days.has(day.getUTCDay() || 7))) {
      error = 'Op deze dag is de foodtruck niet beschikbaar. Kies een andere datum.';
    }
    const selected = value && !error;
    if (error) input.setAttribute('aria-invalid','true');
    else input.removeAttribute('aria-invalid');
    message.textContent = error || (selected ? 'Deze datum staat niet bij de sluitingsdagen. Vraag de uitbater of er nog plaats is.' : '');
    action.textContent = selected ? 'Vraag offerte aan voor deze datum' : 'Vraag offerte aan';
    action.hidden = !!error;
    for (const link of ctas) link.href = direct + (selected ? '&datum=' + encodeURIComponent(value) : '');
  }
  input.addEventListener('change',checkDate);
  input.addEventListener('input',checkDate);
  document.getElementById('date-picker').hidden = false;
  checkDate();

  // Toon alleen alternatieven die naar minstens één van dezelfde regio’s rijden.
  if (typeof trucks === 'undefined' || !Array.isArray(trucks)) return;
  const current = trucks.find(t => t.id === page.dataset.profileId);
  if (!current) return;
  const matches = trucks.filter(t => t.id !== current.id && t.regions.some(r => current.regions.includes(r)));
  const score = t => Number(t.concept === current.concept)*3 + t.events.filter(v => current.events.includes(v)).length;
  matches.sort((a,b) => score(b)-score(a));
  const section = page.querySelector('.related');
  const list = section.querySelector('.truck-list');
  function add(tag, css, parent, text) {
    const el = document.createElement(tag);
    if (css) el.className = css;
    if (text) el.textContent = text;
    parent.append(el);
    return el;
  }
  for (const truck of matches.slice(0,3)) {
    const article = add('article','truck',list);
    const link = add('a','truck-body',article);
    link.href = '/' + truck.url.replace(/^[/\\]+/,'');
    link.dataset.truck = truck.id;
    const img = add('img','',add('div','truck-img',link));
    img.loading = 'lazy';
    img.decoding = 'async';
    img.alt = truck.alt || truck.shortName;
    img.src = '/' + truck.image.replace(/^[/\\]+/,'');
    add('h3','',add('div','truck-title',link),truck.shortName);
    add('p','meta',link,truck.concept);
  }
  section.hidden = !matches.length;
})();
