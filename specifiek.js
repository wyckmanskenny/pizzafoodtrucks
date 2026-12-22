"use strict";
(() => {
  const request = new URLSearchParams(location.search);
  const id = request.getAll('id').length === 1 ? request.get('id') : null;
  const truck = id && /^\d+$/.test(id) ? trucks.find(item => String(item.id) === id || item.previousId === id) : null;
  const form = $('#quote-form');
  const help = $('#support');

  if (!truck) {
    document.title = 'Foodtruck niet gevonden | Pizzafoodtrucks.be';
    $('#profile').textContent = 'Terug naar home';
    $('#profile').href = './';
    help.hidden = true;
    $('main').className = 'unavailable';
    $('main').innerHTML = '<h1>Foodtruck niet gevonden</h1><p>Kies een foodtruck uit het overzicht om een offerte aan te vragen.</p><a class="btn primary" href="./#trucks">Bekijk foodtrucks</a>';
    $('.skip').hidden = true;
    return;
  }

  const shortName = truck.shortName || truck.name;
  const truckImage = truck.image || 'assets/ft-' + id + '.webp';
  document.title = 'Offerte aanvragen bij ' + truck.name + ' | Pizzafoodtrucks.be';
  $('#profile').href = truck.url;
  $$('.recipient').forEach(el => {el.textContent = shortName});
  $$('.full-name').forEach(el => {el.textContent = truck.name});
  $('#mobile-image').srcset = truckImage;
  $('#truck-image').src = truckImage;
  $('#truck-image').alt = truck.alt || shortName;
  const hero = $('#truck-name');
  const swash = '<svg viewBox="0 0 360 22" preserveAspectRatio="none" aria-hidden="true"><path d="M1 17C86 2 249-6 347 8Q356 9 358 14C330 11 316 10 298 11L328 15C197 8 95 13 7 22Q1 21 1 17Z"/></svg>';
  const last = shortName.split(' ');
  const ending = last.splice(-1)[0];
  const underline = '<span class="swash">' + escapeHTML(ending) + swash + '</span>';
  hero.innerHTML = '<span class="request-line">Ontvang een offerte bij</span> ' + (last.length ? escapeHTML(last.join(' ')) + ' ' : '') + underline;
  hero.classList.toggle('long', shortName.length > 16);

  const stages = $$('.stage', form), progress = $$('#progress button');
  const problem = $('#problem'), summary = $('#summary');
  const back = $('#back'), next = $('#forward');
  const val = key => $('#' + key).value.trim();
  const date = $('#q-date');
  let stage = 0, snapshot = null, sending = false;
  const sendError = $('#send-error');
  date.min = today;
  if (/^\d{4}-\d{2}-\d{2}$/.test(request.get('datum')||'') && request.get('datum')>=today) date.value=request.get('datum');
  const available = () => !(truck.closedDates||[]).includes(date.value) && !(truck.closedDays||[]).includes(String(new Date(date.value+'T12:00:00Z').getUTCDay()||7));
  const sizeOK = () => (!truck.minGuests || +val('guests')>=+truck.minGuests) && (!truck.maxGuests || +val('guests')<=+truck.maxGuests);
  const groupRange=[truck.minGuests?'minstens '+truck.minGuests:'',truck.maxGuests?'maximaal '+truck.maxGuests:''].filter(Boolean).join(' en ');
  const crossesMidnight = () => val('from') && val('to') && val('from') > val('to');

  function updateTime() {
    const day = date.value.split('-').reverse();
    $('#overnight').hidden = !crossesMidnight();
    $$('.picker input').forEach(field => {
      const hint = field.nextElementSibling;
      hint.classList.toggle('filled', !!field.value);
      hint.textContent = field.value ? (field === date ? day.join('-') : field.value) : hint.dataset.empty;
    });
  }

  // De suggesties blijven optioneel. Handmatig ingevulde adressen blijven mogelijk.
  const townBox = $('#town-list'), postal = $('#postal'), city = $('#city');
  let typing = null, options = [], highlighted = -1;
  function closePlaces() {
    townBox.hidden = true;
    if (typing) {
      typing.setAttribute('aria-expanded', 'false');
      typing.removeAttribute('aria-activedescendant');
    }
    typing = null;
    highlighted = -1;
  }
  function showPlaces(input) {
    closePlaces();
    if (!input.value.trim()) return;
    const isPost = input === postal;
    const term = isPost ? input.value.replace(/\s/g, '') : clean(input.value);
    const existing = val('postal').replace(/\s/g, '');
    const number = existing.slice(0, 4);
    if (term.length < 2 || (isPost && !/^\d{2,4}[a-zA-Z]{0,2}$/.test(term))) return;
    options = directory.filter(item => {
      if (isPost) return term.length > 4 ? item.code === number && item.country === 'NL' : item.code.startsWith(term);
      return item.key.startsWith(term);
    }).sort((a,b) => {
      const rank = item => (item.code === number ? 4 : 0) + (item.key === term ? 2 : 0) + (item.country === 'BE' ? 1 : 0);
      return rank(b) - rank(a) || a.key.length - b.key.length;
    }).slice(0, 6);
    if (!options.length) return;
    typing = input;
    townBox.innerHTML = options.map((item,k) =>
      '<button id="town-' + k + '" type="button" tabindex="-1" role="option" aria-selected="false" data-option="' + k + '">' +
      icon('pin') + '<span>' + escapeHTML(item.label) + '<small>' + escapeHTML(item.region) + '</small></span></button>').join('');
    townBox.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    const rect = input.getBoundingClientRect();
    const needed = Math.min(215, townBox.scrollHeight) + 10;
    townBox.classList.toggle('above', innerHeight - rect.bottom < needed && rect.top > needed + 95);
  }
  function choosePlace(k) {
    const item = options[k];
    if (!item) return;
    const prev = val('postal').replace(/\s/g,'').toUpperCase();
    postal.value = item.country === 'NL' && prev.startsWith(item.code) && /^[0-9]{4}[A-Z]{2}$/.test(prev) ?
      item.code + ' ' + prev.slice(4) : item.code;
    city.value = item.city;
    closePlaces();
    clearProblem();
    city.focus({preventScroll:true});
  }
  [postal,city].forEach(field => {
    field.setAttribute('role','combobox');
    field.setAttribute('aria-autocomplete','list');
    field.setAttribute('aria-controls',townBox.id);
    field.setAttribute('aria-expanded','false');
    field.addEventListener('input', () => showPlaces(field));
    field.addEventListener('click', () => showPlaces(field));
    field.addEventListener('blur', () => {
      if (field === typing) closePlaces();
    });
    field.addEventListener('keydown', e => {
      if (e.key === 'Escape') { closePlaces(); return }
      if (['ArrowDown', 'ArrowUp'].includes(e.key)) {
        if (townBox.hidden) showPlaces(field);
        if (townBox.hidden) return;
        e.preventDefault();
        highlighted = e.key === 'ArrowDown' ? (highlighted + 1) % options.length :
          (highlighted <= 0 ? options.length - 1 : highlighted - 1);
        [...townBox.children].forEach((el,k) => el.setAttribute('aria-selected', String(k === highlighted)));
        const active = townBox.children[highlighted];
        field.setAttribute('aria-activedescendant', active.id);
        active.scrollIntoView({block:'nearest'});
      }
      if (e.key === 'Enter' && !townBox.hidden) {
        e.preventDefault();
        if (highlighted !== -1) choosePlace(highlighted);
        else if (options.length === 1) choosePlace(0);
        else closePlaces();
      }
    });
  });
  townBox.addEventListener('mousedown', e => e.preventDefault());
  townBox.addEventListener('click', e => {
    const opt = e.target.closest('[data-option]');
    if (opt) choosePlace(Number(opt.dataset.option));
  });

  function clearProblem() {
    problem.hidden = true;
    $$('[aria-invalid]',form).forEach(el => {
      el.removeAttribute('aria-invalid');
      el.removeAttribute('aria-describedby');
    });
  }
  function showProblem(input, message) {
    closePlaces();
    clearProblem();
    input.setAttribute('aria-invalid','true');
    input.setAttribute('aria-describedby','problem');
    input.closest('.control').append(problem);
    problem.hidden = false;
    problem.textContent = message;
    input.focus({preventScroll:true});
    input.closest('.control').scrollIntoView({block:'center',behavior:'instant'});
    return false;
  }
  const tests = [
    [
      ['q-date', () => /^\d{4}-\d{2}-\d{2}$/.test(date.value) && date.value >= dateString(new Date()), 'Kies vandaag of een latere datum.'],
      ['q-date', available, 'Deze foodtruck is dan niet beschikbaar. Kies een andere datum.'],
      ['guests', () => /^\d+$/.test(val('guests')) && Number.isSafeInteger(+val('guests')) && +val('guests') > 0, 'Vul een aantal van minstens één gast in.'],
      ['guests', sizeOK, 'Deze foodtruck voorziet '+groupRange+' gasten.'],
      ['from', () => /^\d{2}:\d{2}$/.test(val('from')), 'Vul het startuur in.'],
      ['to', () => /^\d{2}:\d{2}$/.test(val('to')), 'Vul het einduur in.'],
      ['to', () => val('to') !== val('from'), 'Kies een ander einduur dan het startuur.'],
      ['street', () => val('street'), 'Vul de straat van je feestlocatie in.'],
      ['number', () => val('number'), 'Vul het huisnummer in.'],
      ['postal', () => /^\d{4}(?:\s?[a-zA-Z]{2})?$/.test(val('postal')), 'Vul een postcode in, bv. 2340 of 1012 AB.'],
      ['city', () => val('city'), 'Vul de gemeente van je feestlocatie in.'],
      ['notes', () => val('notes'), 'Schrijf een kort bericht voor ' + shortName + '.']
    ],
    [
      ['name', () => val('name'), 'Vul je naam in.'],
      ['email', () => $('#email').validity.valid && /^.+@.+\..+$/.test(val('email')), 'Vul een geldig e-mailadres in.'],
      ['phone', () => /^\+?[\d() ./-]+$/.test(val('phone')) && /^\d{8,15}$/.test(val('phone').replace(/\D/g,'')), 'Vul een geldig telefoonnummer in met 8 tot 15 cijfers.']
    ]
  ];
  function check(n) {
    const issue = tests[n].find(([,valid]) => !valid());
    if (!issue) return true;
    if (stage !== n) show(n);
    return showProblem($('#' + issue[0]), issue[2]);
  }
  function review() {
    updateTime();
    const list = [
      ['Je feest', 0, [
        niceDate(date.value) + ' van ' + val('from') + ' tot ' + val('to') + (crossesMidnight() ? ' (volgende dag)' : ''),
        val('guests') + (+val('guests') === 1 ? ' gast' : ' gasten'),
        val('street') + ' ' + val('number') + ', ' + val('postal') + ' ' + val('city')
      ]],
      ['Je bericht', 0, [val('notes')]],
      ['Contact', 1, [val('name'),val('email'),val('phone')]]
    ];
    summary.innerHTML = list.map(([title,n,lines],index) =>
      '<section><div><h3>' + title + '</h3>' + lines.map(line => '<p>' + escapeHTML(line) + '</p>').join('') +
      '</div><button type="button" class="text-btn" data-edit="' + n + '" data-focus="' +
      ['q-date','notes','name'][index] + '" aria-label="' + title + ' wijzigen">Wijzigen</button></section>').join('');
  }
  function show(n, scroll = true) {
    closePlaces();
    clearProblem();
    stage = n;
    if (n >= 2) snapshot = null;
    stages.forEach((s,i) => {s.hidden = i !== n});
    progress.forEach((b,i) => {
      b.disabled = i >= n || !!snapshot;
      if (i === n) b.setAttribute('aria-current','step');
      else b.removeAttribute('aria-current');
      b.classList.toggle('finished', i < n);
    });
    if (n === 2) review();
    $('#progress').hidden = n === 3;
    sendError.hidden = true;
    $('.q-actions').hidden = n === 3;
    back.hidden = n === 0 && !snapshot;
    back.textContent = snapshot ? 'Annuleren' : 'Vorige stap';
    next.textContent = snapshot ? 'Wijzigingen opslaan' :
      ['Verder naar contact','Bekijk je aanvraag','Vraag offerte aan',''][n];
    if (scroll) {
      const pane = $('.quote-pane').getBoundingClientRect().top + scrollY;
      window.scrollTo({top:innerWidth <= 820 ? Math.max(0, pane - 10) : 0,behavior:'instant'});
      $('h2', stages[n]).focus({preventScroll:true});
    }
  }
  function edit(n, focus) {
    snapshot = $$('input, textarea',form).map(field => [field,field.value]);
    show(n);
    if (focus === 'notes') {
      $('#notes').focus({preventScroll:true});
      $('#notes').scrollIntoView({block:'center',behavior:'instant'});
    }
  }
  back.addEventListener('click', () => {
    if (sending) return;
    if (!snapshot) return show(stage - 1);
    snapshot.forEach(([field,value]) => {field.value = value});
    updateTime();
    show(2);
  });
  form.addEventListener('click',e => {
    if (sending) return;
    const editButton = e.target.closest('[data-edit]');
    const step = e.target.closest('[data-go]');
    if (editButton) edit(Number(editButton.dataset.edit), editButton.dataset.focus);
    if (step && !step.disabled) stage === 2 ? edit(Number(step.dataset.go)) : show(Number(step.dataset.go));
  });
  for (const name of ['input','change']) {
    form.addEventListener(name, e => {
      if (e.target.hasAttribute('aria-invalid')) clearProblem();
      if (e.target.closest('.picker')) updateTime();
    });
  }
  form.addEventListener('submit',async e => {
    e.preventDefault();
    if (stage === 3 || sending) return;
    updateTime();
    if (stage < 2) {
      if (check(stage)) show(snapshot ? 2 : stage + 1);
      return;
    }
    if (!check(0) || !check(1)) return;
    const lock = [next,back,...progress,...$$('[data-edit]',form)].filter(button => !button.disabled);
    sending = true;
    lock.forEach(button => {button.disabled = true});
    form.setAttribute('aria-busy','true');
    sendError.hidden = true;
    next.textContent = 'Bezig met versturen…';
    try {
      if (typeof sendEnquiry !== 'function') throw new Error('Versturen lukt momenteel niet. Probeer het later opnieuw.');
      const result = await sendEnquiry({
        type: 'specific', truckId: String(truck.id), date: date.value, start: val('from'), end: val('to'),
        guests: val('guests'), street: val('street'), number: val('number'),
        postcode: val('postal'), city: val('city'), message: val('notes'),
        name: val('name'), email: val('email'), phone: val('phone')
      });
      if (result?.ok !== true || !result.reference) throw new Error('We konden je aanvraag niet bevestigen. Probeer het opnieuw.');
      $('#reference').textContent = String(result.reference);
      show(3);
      form.reset();
      updateTime();
      summary.replaceChildren();
      townBox.replaceChildren();
    } catch (error) {
      sendError.textContent = error?.message || 'Je aanvraag kon niet verstuurd worden. Probeer het opnieuw.';
      sendError.hidden = false;
      sendError.focus({preventScroll:true});
      sendError.scrollIntoView({block:'center',behavior:'instant'});
      next.textContent = 'Opnieuw versturen';
    } finally {
      sending = false;
      form.removeAttribute('aria-busy');
      if (stage !== 3) lock.forEach(button => {button.disabled = false});
    }
  });
  help.onclick = () => openDialog('<div class="modal-pad"><h2 id="modal-title">Hulp bij je aanvraag</h2>' +
    '<p>Je vraagt een offerte aan bij ' + escapeHTML(shortName) + '. Vul het adres van je feest in en geef aan van hoe laat tot hoe laat je de foodtruck nodig hebt.</p>' +
    '<p>Vul alle velden in. Weet je nog niet precies hoeveel gasten er komen? Een schatting volstaat. In het overzicht kan je alles nog aanpassen.</p>' +
    '<div class="modal-actions"><button class="btn primary" data-close>Verder invullen</button></div></div>');
  form.hidden = false;
  updateTime();
  window.addEventListener('pageshow',updateTime);
  show(0,false);
})();
