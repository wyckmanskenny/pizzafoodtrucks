'use strict';
(() => {
  const form = $('#searchbar');
  if (!form) return;
  const chips = $('#filter-row');
  const catalogue = form.hasAttribute('data-catalogue');
  const province = form.dataset.region || '';
  const scopedTrucks = province ? trucks.filter(t => t.regions.includes(province)) : trucks;
  const nameInput = $('#truck-name',form), sort = $('#sort-trucks');
  const formulaButtons = $$('[data-formula]');
  let formula = '';
  const unique = values => [...new Set(values)].sort((a,b) => a.localeCompare(b, 'nl'));
  const country = new Map(), places = new Map(), cityNames = new Set();
  for (const [code, city, region, iso] of towns) {
    country.set(region, iso === 'NL' ? 'Nederland' : 'België');
    if (!places.has(region)) places.set(region, []);
    const label = code + ' ' + city, townName = clean(city);
    cityNames.add(townName);
    places.get(region).push({label, townName, key:clean(label)});
  }
  const names = new Map([
    ['Communie','Communie of lentefeest'], ['Privé Feest','Privéfeest'],
    ['Publiek feest','Festival of publiek feest']
  ]);
  const title = value => names.get(value) || value;
  const tags = ['Vegetarisch','Vegan','Glutenvrij','Halal','Tapas'].filter(tag => scopedTrucks.some(t => t.tags.includes(tag)));
  const regions = province ? [province] : unique(scopedTrucks.flatMap(t => t.regions));
  const fields = {
    loc: {
      title:province || (catalogue?'Regio':'Alle regio’s'), plural:'regio’s', hint:'Provincie, gemeente of postcode',
      groups:['België','Nederland'].map(name => [name, regions.filter(v => country.get(v) === name)]),
      accepts:(t,v) => t.regions.includes(v)
    },
    food: {
      title:catalogue ? 'Voorkeuren' : 'Alle formules', plural:catalogue ? 'voorkeuren' : 'formules',
      hint:catalogue ? 'Zoek een voorkeur' : 'Zoek een formule of voorkeur',
      groups:catalogue ? [['',tags]] : [['Formules',unique(scopedTrucks.map(t => t.concept))],['Voorkeuren',tags]],
      accepts:(t,v) => t.concept === v || t.tags.includes(v)
    },
    event: {
      title:'Elk feest', plural:'gelegenheden', hint:'Zoek een gelegenheid',
      groups:[['',unique(scopedTrucks.flatMap(t => t.events).concat(catalogue ? ['Verjaardag'] : []))]],
      accepts:(t,v) => t.events.includes(v === 'Verjaardag' ? 'Privé Feest' : v)
    }
  };
  const keys = Object.keys(fields);
  const target = () => $('#trucks-title') || $('#trucks');
  function goToResults() {
    hideDropdowns();
    target().focus({preventScroll:true});
    $('#trucks').scrollIntoView({block:'start'});
  }

  function setup(key) {
    const field = fields[key], chosen = field.chosen = new Set();
    const box = $('[data-field="' + key + '"]',form), panel = $('#' + key + '-panel',box);
    const button = $('.filter-toggle',box);
    const choices = field.groups.filter(([,values]) => values.length).map(([group,values]) =>
      '<div>' + (group ? '<strong>' + escapeHTML(group) + '</strong>' : '') +
      values.map(value => '<label><input type="checkbox" name="' + key + '[]" value="' + escapeHTML(value) +
        '"><span>' + escapeHTML(title(value)) + (key === 'loc' ? '<small hidden></small>' : '') + '</span></label>').join('') +
      '</div>').join('');
    panel.innerHTML = '<input class="filter-query" type="search" autocomplete="off" placeholder="' + field.hint +
      '" aria-label="' + field.hint + '">' +
      (catalogue && key === 'loc' ? '<p class="filter-note">Je zoekt in de provincie van je feest.</p>' : '') +
      (catalogue && key === 'food' ? '<p class="filter-note">Je ziet alleen pizzabakkers die aan al je voorkeuren voldoen.</p>' : '') +
      '<div class="filter-list">' + choices +
      '<p class="muted" role="status" hidden>Geen opties gevonden</p></div>' +
      '<div class="filter-actions"><button type="button" class="text-btn" data-all>Alles kiezen</button>' +
      '<button type="button" class="text-btn" data-wipe>Wissen</button><button type="button" class="btn primary" data-done>Klaar</button></div>';
    const list = $('.filter-list',panel), query = $('.filter-query',panel), all = $('[data-all]',panel);
    const wipe = $('[data-wipe]',panel), inputs = $$('input[type=checkbox]',list);
    const visible = () => inputs.filter(input => !input.parentElement.hidden);
    field.values = new Set(inputs.map(el => el.value));
    if (catalogue && key === 'food') all.hidden = true;
    let queryChanged = false;

    function search() {
      const q = clean(query.value).replace(/\s+/g,' ');
      for (const input of inputs) {
        const row = input.parentElement;
        const matches = clean(title(input.value) + ' ' + ($('strong',row.parentElement)?.textContent || '')).includes(q);
        const place = !matches && key === 'loc' && places.get(input.value)?.find(p =>
          cityNames.has(q) ? p.townName === q : p.key.includes(q));
        row.hidden = !matches && !place;
        if (key === 'loc') {
          const hint = $('small',row);
          hint.hidden = !place;
          hint.textContent = place ? ' (' + place.label + ')' : '';
        }
      }
      $$('div',list).forEach(group => {group.hidden = !$('label:not([hidden])',group)});
      $('p',list).hidden = !!visible().length;
      all.disabled = !$('p',list).hidden;
      all.textContent = q ? 'Alle getoonde' : 'Alles kiezen';
      list.scrollTop = 0;
    }
    field.refresh = () => {
      const text = chosen.size > 1 ? chosen.size + ' ' + field.plural : chosen.size ? title([...chosen][0]) : field.title;
      $('span',button).textContent = text;
      button.title = [...chosen].map(title).join(', ') || text;
      button.classList.toggle('filled', chosen.size > 0);
      inputs.forEach(input => {input.checked = chosen.has(input.value)});
      wipe.disabled = !chosen.size;
    };
    function close() {hideDropdowns(); button.focus({preventScroll:true})}
    query.addEventListener('input',() => {queryChanged = true; search()});
    panel.addEventListener('keydown', e => {
      if (e.key !== 'Enter' || e.isComposing || e.target.tagName !== 'INPUT') return;
      e.preventDefault();
      if (e.target === query) {
        const options = visible();
        if (options.length !== 1) { options[0]?.focus(); return }
        chosen.add(options[0].value);
        apply();
      }
      close();
    });
    list.addEventListener('change',e => {
      const input = e.target;
      queryChanged = false;
      input.checked ? chosen.add(input.value) : chosen.delete(input.value);
      apply();
    });
    all.onclick = () => {visible().forEach(input => chosen.add(input.value)); apply()};
    wipe.onclick = () => {queryChanged = false; chosen.clear(); apply(); query.focus({preventScroll:true})};
    $('[data-done]',panel).onclick = () => {
      if (catalogue && queryChanged && query.value.trim() && visible().length === 1) {
        chosen.add(visible()[0].value);
        apply();
      }
      close();
    };
    box.addEventListener('focusout',e => {
      if (e.relatedTarget && !box.contains(e.relatedTarget) && !panel.hidden) hideDropdowns();
    });
    button.addEventListener('click',() => {
      query.value = '';
      queryChanged = false;
      search();
      // gedeeld.js opent en sluit de panelen en verwerkt Escape.
      requestAnimationFrame(() => {
        if (panel.hidden) return;
        if (matchMedia('(pointer:fine)').matches) query.focus({preventScroll:true});
        const overflow = panel.getBoundingClientRect().bottom + 12 - innerHeight;
        if (overflow > 0) window.scrollBy({top:Math.max(0, Math.min(overflow, button.getBoundingClientRect().top - 10))});
      });
    });
  }

  const paramKeys = {loc:'regio',food:'voorkeur',event:'feest'};
  const slug = s => clean(s).replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
  const optionSlug = v => v === 'Privé Feest' ? 'privefeest' : v === 'Publiek feest' ? 'festival' : slug(v);
  const formulaNames = formulaButtons.map(button => button.dataset.formula);
  function loadSearch() {
    const params = new URLSearchParams(location.search);
    for (const key of keys) {
      const field = fields[key];
      field.chosen.clear();
      for (const term of params.getAll(paramKeys[key])) {
        const value = [...field.values].find(v => [slug(v),optionSlug(v),slug(title(v))].includes(slug(term)));
        if (value) field.chosen.add(value);
      }
    }
    const requested = slug(params.get('formule') || '');
    formula = formulaNames.find(v => slug(v) === requested) || '';
    const tag = tags.find(v => slug(v) === requested);
    if (tag) fields.food.chosen.add(tag);
    nameInput.value = (params.get('naam') || '').slice(0,80);
    sort.value = ['az','za'].includes(params.get('sortering')) ? params.get('sortering') : '';
  }
  function saveSearch() {
    const url = new URL(location.href), params = url.searchParams;
    for (const key of keys) {
      params.delete(paramKeys[key]);
      fields[key].chosen.forEach(value => params.append(paramKeys[key],optionSlug(value)));
    }
    for (const [k,v] of [['naam',nameInput.value.trim()],['formule',slug(formula)],['sortering',sort.value]]) {
      if (v) params.set(k,v); else params.delete(k);
    }
    if (url.href !== location.href) history.replaceState(history.state,'',url);
    const skip=document.querySelector('.skip'); if(skip) skip.href=url.pathname+url.search+'#inhoud';
  }
  function chip(key,value) {
    const label = key === 'name' ? 'Naam “'+value+'”' : title(value);
    return '<button type="button" class="chip" data-remove="' + key + '" data-value="' + escapeHTML(value) +
      '" aria-label="Verwijder filter ' + escapeHTML(label) + '">' + escapeHTML(label) + icon('close') + '</button>';
  }
  // apply() herberekent de resultaten. Elke gekozen dieetvoorkeur geldt op de aanbodpagina.
  function apply() {
    const active = keys.filter(key => fields[key].chosen.size);
    const name = catalogue ? nameInput.value.trim() : '';
    const query = slug(name);
    const hasFilters = !!(active.length || formula || name);
    keys.forEach(key => fields[key].refresh());
    chips.innerHTML = (name ? chip('name',name) : '') + (formula ? chip('formula',formula) : '') +
      active.map(key => [...fields[key].chosen].map(value => chip(key,value)).join('')).join('') +
      (hasFilters ? '<button type="button" class="text-btn" data-clear-filters>Wis alle filters</button>' : '');
    const result = scopedTrucks.filter(t => (!formula || t.concept === formula) &&
      (!query || slug(t.name).includes(query) || slug(t.shortName).includes(query)) &&
      active.every(key => {
        const field = fields[key], match = value => field.accepts(t,value);
        return catalogue && key === 'food' ? [...field.chosen].every(match) : [...field.chosen].some(match);
      }));
    if (catalogue) {
      if (sort.value) result.sort((a,b) => (sort.value === 'az' ? 1 : -1) * a.shortName.localeCompare(b.shortName,'nl'));
      formulaButtons.forEach(b => b.setAttribute('aria-pressed',String(b.dataset.formula === formula)));
      saveSearch();
    }
    window.updateDirectory(result, hasFilters);
  }
  // reset() wist alle keuzes en vernieuwt de lijst zonder te scrollen.
  function reset() {
    keys.forEach(key => fields[key].chosen.clear());
    if (catalogue) {nameInput.value = ''; formula = ''; sort.value = ''}
    apply();
  }
  keys.forEach(setup);
  if (catalogue) {
    loadSearch();
    nameInput.addEventListener('input',apply);
    sort.addEventListener('change',apply);
    formulaButtons.forEach(button => button.addEventListener('click',() => {
      formula = button.dataset.formula;
      apply();
      button.scrollIntoView({block:'nearest',inline:'nearest'});
    }));
    window.addEventListener('popstate',() => {loadSearch(); apply()});
    if (formula) requestAnimationFrame(() => {
      const selected = $('[data-formula][aria-pressed="true"]');
      selected.parentElement.scrollLeft = selected.offsetLeft - 12;
    });
  }
  chips.addEventListener('click',e => {
    const button = e.target.closest('button');
    if (!button) return;
    if (button.hasAttribute('data-clear-filters')) reset();
    else if (button.dataset.remove === 'name') {nameInput.value = ''; apply()}
    else if (button.dataset.remove === 'formula') {formula = ''; apply()}
    else if (button.dataset.remove) {
      fields[button.dataset.remove].chosen.delete(button.dataset.value);
      apply();
    }
    ($('button',chips) || target()).focus({preventScroll:true});
  });
  document.addEventListener('click',e => {
    const quick = e.target.closest('[data-quick-filter][data-group]');
    if (!quick || !keys.includes(quick.dataset.group)) return;
    const field = fields[quick.dataset.group], value = quick.dataset.quickFilter;
    if (catalogue && quick.dataset.group === 'food' && formulaNames.includes(value)) {
      e.preventDefault(); formula = value; apply(); goToResults(); return;
    }
    if (!field.values.has(value)) return;
    e.preventDefault();
    field.chosen.clear();
    field.chosen.add(value);
    apply();
    goToResults();
  });
  form.addEventListener('submit',e => {
    e.preventDefault();
    if (!catalogue && !keys.some(key=>fields[key].chosen.size)) {
      location.assign('/pizzafoodtrucks/');return;
    }
    apply();goToResults();
  });
  window.pizzaFilters = {reset, apply};
  apply();
})();

