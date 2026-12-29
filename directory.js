'use strict';
(() => {
  const key = 'pizzafoodtrucks-favorieten';
  const byID = new Map(trucks.map(t => [t.id,t]));
  for (const t of trucks) if (t.previousId) byID.set(t.previousId,t);
  const list = $('#truck-list'), found = $('#found'), more = $('#see-all');
  const title = $('#trucks-title');
  const esc = escapeHTML;
  const local = path => '/'+esc(String(path).replace(/^\/+/,''));
  const catalogue = document.body.classList.contains('catalogue');
  const province = document.body.dataset.region || '';
  let all = catalogue || location.hash === '#trucks';
  let saved = new Set();
  try {
    const ids = JSON.parse(localStorage.getItem(key) || '[]');
    if (Array.isArray(ids)) saved = new Set(ids.filter(id => byID.has(id)).map(id=>byID.get(id).id));
  } catch {}
  const eventNames = {'Communie':'Communie of lentefeest','Privé Feest':'Privéfeest','Publiek feest':'Festival of publiek feest'};
  const favLabel = t => saved.has(t.id) ? 'Verwijder '+t.shortName+' uit favorieten' : 'Bewaar '+t.shortName+' als favoriet';
  const favorite = t => '<button class="round fav" aria-label="'+esc(favLabel(t))+'" aria-pressed="'+saved.has(t.id)+'" data-fav="'+t.id+'">'+icon('heart')+'</button>';
  function card(t) {
    return '<article class="truck"><a class="truck-body" href="'+local(t.url)+'" data-truck="'+t.id+'"><div class="truck-img">'+
     '<img loading="lazy" decoding="async" src="'+local(t.image)+'" alt="'+esc(t.alt)+'">'+
     '</div><div class="truck-title"><h3>'+esc(t.shortName)+'</h3></div><p class="meta">'+esc(t.concept)+'</p></a>'+favorite(t)+'</article>';
  }
  function updateFavs() {
    $('#favorite-count').textContent = saved.size;
    $('#favorite-count').hidden = !saved.size;
    $$('[data-fav]').forEach(button => {
      const t = byID.get(button.dataset.fav);
      button.setAttribute('aria-pressed',String(saved.has(t.id)));
      button.setAttribute('aria-label',favLabel(t));
    });
  }
  function displaySaved() {
    const entries = trucks.filter(t=>saved.has(t.id));
    const content = entries.length ? '<div class="truck-list">'+entries.map(card).join('')+'</div>' :
      '<p>Klik op het hartje bij een foodtruck om hem hier te bewaren. Je favorieten blijven in deze browser staan.</p><button class="btn primary" data-all-trucks>Bekijk pizzafoodtrucks</button>';
    openDialog('<div class="modal-pad"><h2 id="modal-title">Mijn favorieten</h2>'+content+'</div>','saved-modal');
  }
  function profile(t) {
    const events = t.events.map(v=>esc(eventNames[v]||v)).join(', ');
    const regions = t.regions.map(esc).join(', ');
    openDialog('<div class="modal-image"><img src="'+local(t.image)+'" alt="'+esc(t.alt)+'">'+favorite(t)+'</div><div class="modal-pad">'+
      '<div class="truck-title"><h2 id="modal-title">'+esc(t.shortName)+'</h2></div><p>'+esc(t.about)+'</p>'+
      '<h3>Voor welke feesten?</h3><p class="meta">'+events+'</p><h3>Werkgebied</h3><p class="meta">'+regions+'</p>'+
      '<div class="modal-actions"><a class="btn primary" data-direct href="'+local(t.quoteUrl)+'">Vraag offerte aan</a>'+
      '<a class="text-btn" href="'+local(t.url)+'">Bekijk volledig profiel</a></div>'+
      '<p class="note">We bezorgen je aanvraag aan '+esc(t.shortName)+'.</p></div>','truck-profile');
  }
  function displayLinkedProfile() {
    const id = /^#foodtruck-(\d+)$/.exec(location.hash)?.[1];
    if (byID.has(id)) profile(byID.get(id));
    else if (modal.open && modal.classList.contains('truck-profile')) modal.close();
  }
  function goToResults() {
    if (modal.open) modal.close();
    if (!title) {location.href='/pizzafoodtrucks/';return}
    title.focus({preventScroll:true});
    $('#trucks').scrollIntoView({block:'start'});
  }
  window.updateDirectory = (results,active) => {
    const expanded = active || all;
    if (!list) return;
    title.textContent = active ? (results.length===1 ? '1 pizzafoodtruck gevonden' : results.length+' pizzafoodtrucks gevonden') :
      (all ? results.length+(results.length===1?' pizzafoodtruck':' pizzafoodtrucks') : 'Pizzafoodtrucks in de kijker');
    if (province) title.textContent += ' in '+province;
    found.hidden = !expanded;
    $('#result-info').textContent = active ? 'De uitbater bevestigt of je datum nog vrij is.' : '';
    $('#result-info').hidden = !active;
    list.innerHTML = (expanded ? results : results.slice(0,4)).map(card).join('');
    more.hidden = true;
    more.textContent = all ? 'Terug naar de selectie' : 'Bekijk alle '+trucks.length+' foodtrucks';
    $('#empty').hidden = results.length !== 0;
    updateFavs();
  };
  if (more) more.onclick = () => {
    all = !all;
    window.pizzaFilters.apply();
    goToResults();
  };
  document.addEventListener('click',e => {
    const control = e.target.closest('button,a');
    if (!control || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const d = control.dataset;
    if ('fav' in d) {
      if (saved.has(d.fav)) saved.delete(d.fav); else saved.add(d.fav);
      try {localStorage.setItem(key,JSON.stringify([...saved]))} catch {}
      updateFavs();
      if (modal.open && modal.classList.contains('saved-modal')) displaySaved();
    } else if ('favorites' in d) displaySaved();
    else if ('truck' in d && byID.has(d.truck)) {
      e.preventDefault();
      history.pushState({profile:d.truck},'',location.pathname+location.search+'#foodtruck-'+d.truck);
      if (byID.has(d.truck)) profile(byID.get(d.truck));
    } else if ('allTrucks' in d || 'reset' in d) {
      e.preventDefault();
      all = true;
      if (!window.pizzaFilters) { location.href='/pizzafoodtrucks/'; return; }
      window.pizzaFilters.reset();
      goToResults();
    }
  });
  modal.addEventListener('close', () => {
    if (/^#foodtruck-\d+$/.test(location.hash)) history.replaceState(null,'',location.pathname+location.search);
  });
  window.addEventListener('hashchange',displayLinkedProfile);
  displayLinkedProfile();
  updateFavs();
})();

