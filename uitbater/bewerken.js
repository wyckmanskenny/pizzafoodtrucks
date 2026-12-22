'use strict';
(() => {
  const form = document.getElementById('owner-profile');
  if (!form) return;
  const byId = id => document.getElementById(id);
  const fields = selector => [...form.querySelectorAll(selector)];
  let dirty = false;
  form.addEventListener('input', () => {dirty = true});
  form.addEventListener('change', () => {dirty = true});
  window.addEventListener('beforeunload', e => {
    if (!dirty) return;
    e.preventDefault();
    e.returnValue = true;
  });

  // Het voorbeeld blijft lokaal totdat de uitbater het formulier bewaart.
  for (const [source, target] of [['truck-name','preview-name'],['concept','preview-concept'],['about','preview-intro']]) {
    const input = byId(source);
    const refresh = () => {
      byId(target).textContent = input.value.trim() || (source === 'truck-name' ? 'Jouw pizzafoodtruck' : '');
    };
    input.addEventListener('input',refresh);
    refresh();
  }
  for (const area of fields('textarea[maxlength]')) {
    const counter = document.createElement('span');
    counter.className = 'counter';
    counter.id = area.name + '-count';
    area.parentElement.after(counter);
    area.setAttribute('aria-describedby',counter.id);
    const update = () => {counter.textContent = area.value.length + ' van ' + area.maxLength + ' tekens'};
    area.addEventListener('input',update);
    update();
  }

  const hero = byId('hero'), gallery = byId('gallery'), preview = byId('preview-image');
  const currentImage = preview.getAttribute('src');
  const removals = fields('[name="remove[]"]');
  const additions = byId('new-photos');
  const maxBytes = 4 * 1024 * 1024;
  const photoError = file => {
    if (!['image/jpeg','image/webp','image/png'].includes(file.type)) return 'Kies een JPG-, PNG- of WebP-bestand.';
    if (file.size > maxBytes) return 'Kies per foto een bestand van maximaal 4 MB.';
    return '';
  };
  let localHeader = '';
  function renderHeader() {
    if (localHeader) URL.revokeObjectURL(localHeader);
    const file = hero.files[0];
    const error = file ? photoError(file) : '';
    hero.setCustomValidity(error);
    localHeader = file && !error ? URL.createObjectURL(file) : '';
    const src = localHeader || currentImage;
    if (src) preview.src = src;
    else preview.removeAttribute('src');
    preview.hidden = !src;
    byId('preview-empty').hidden = !!src;
  }
  const clearButtons = fields('[data-clear-file]');
  clearButtons.forEach(button => button.addEventListener('click',() => {
    const input = byId(button.dataset.clearFile);
    input.value = '';
    input.dispatchEvent(new Event('change',{bubbles:true}));
    input.focus();
  }));
  function checkPhotos() {
    clearButtons.forEach(button => {button.hidden = !byId(button.dataset.clearFile).files.length});
    const total = removals.filter(field => !field.checked).length + gallery.files.length;
    const message = total > 6 ? 'Kies maximaal zes extra foto’s. Vink zo nodig bestaande foto’s aan om ze te verwijderen.' :
      [...gallery.files].map(photoError).find(Boolean) || '';
    gallery.setCustomValidity(message);
    const status = byId('photo-status');
    const error = hero.validity.customError ? hero.validationMessage : message;
    status.classList.toggle('error',Boolean(error));
    status.textContent = error || total + ' van 6 extra foto’s';
  }
  function renderGallery() {
    checkPhotos();
    for (const img of additions.children) URL.revokeObjectURL(img.src);
    additions.replaceChildren();
    for (const file of [...gallery.files].slice(0,6)) {
      if (photoError(file)) continue;
      const image = new Image();
      image.src = URL.createObjectURL(file);
      image.alt = file.name;
      additions.append(image);
    }
    additions.hidden = !additions.childElementCount;
  }
  hero.addEventListener('change',() => {renderHeader(); checkPhotos()});
  gallery.addEventListener('change',renderGallery);
  removals.forEach(field => field.addEventListener('change',checkPhotos));
  renderHeader();
  renderGallery();

  for (const group of fields('[data-min-one]')) {
    const first = group.querySelector('input');
    const check = () => first?.setCustomValidity(group.querySelector(':checked') ? '' : 'Kies minstens één optie.');
    group.addEventListener('change',check);
    check();
  }
  const min = byId('minGuests'), max = byId('maxGuests');
  const validateGuests = () => max.setCustomValidity(min.valueAsNumber > max.valueAsNumber ?
    'Kies een maximum dat minstens even groot is als het minimum.' : '');
  min.addEventListener('input',validateGuests);
  max.addEventListener('input',validateGuests);
  validateGuests();

  const dates = byId('closed-dates'), add = byId('add-date');
  const emptyRow = dates.lastElementChild.cloneNode(true);
  function refreshDates() {
    const seen = new Set();
    for (const row of dates.children) {
      const field = row.querySelector('input'), remove = row.querySelector('button');
      field.setCustomValidity(seen.has(field.value) ? 'Deze datum staat al in je lijst.' : '');
      if (field.value) seen.add(field.value);
      remove.hidden = !field.value && dates.children.length === 1;
      remove.setAttribute('aria-label',field.value ? 'Verwijder ' + field.value.split('-').reverse().join('-') : 'Verwijder leeg datumveld');
    }
  }
  dates.addEventListener('input',refreshDates);
  dates.addEventListener('click',e => {
    const remove = e.target.closest('[data-remove-date]');
    if (!remove) return;
    remove.parentElement.remove();
    dirty = true;
    if (!dates.children.length) dates.append(emptyRow.cloneNode(true));
    refreshDates();
    add.focus({preventScroll:true});
  });
  add.hidden = false;
  add.addEventListener('click', () => {
    const row = emptyRow.cloneNode(true);
    dates.append(row);
    refreshDates();
    row.querySelector('input').focus();
  });
  refreshDates();

  // Enter in een tekstveld mag een profiel niet publiceren of intrekken.
  form.addEventListener('keydown',e => {
    if (e.key === 'Enter' && !e.isComposing && e.target.matches('input:not([type=file])')) e.preventDefault();
  });
  form.addEventListener('submit',e => {
    const invalidPhoto = [hero,gallery].find(field => field.validity.customError);
    if (invalidPhoto) {
      e.preventDefault();
      invalidPhoto.reportValidity();
      return;
    }
    dirty = false;
  });
})();
