/* Links openen het originele bestand ook als de browser geen dialoog ondersteunt. */
(() => {
  const links = Array.from(document.querySelectorAll('.photos a'));
  const viewer = document.getElementById('photo-viewer');
  if (!links.length || !viewer || typeof viewer.showModal !== 'function') return;
  const image = viewer.querySelector('img');
  const status = viewer.querySelector('[role=status]');
  let current = 0;
  let opener;
  let start;

  function show(index) {
    current = (index + links.length) % links.length;
    const link = links[current];
    image.alt = link.querySelector('img').alt;
    image.src = link.href;
    status.textContent = 'Foto ' + (current + 1) + ' van ' + links.length + '. ' + image.alt;
  }

  links.forEach((link, index) => {
    link.setAttribute('aria-haspopup', 'dialog');
    link.addEventListener('click', event => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
      event.preventDefault();
      opener = link;
      show(index);
      viewer.showModal();
    });
  });
  viewer.querySelector('.photo-prev').addEventListener('click', () => show(current - 1));
  viewer.querySelector('.photo-next').addEventListener('click', () => show(current + 1));
  viewer.querySelector('.photo-close').addEventListener('click', () => viewer.close());
  viewer.addEventListener('click', event => {
    if (event.target === viewer) viewer.close();
  });
  viewer.addEventListener('close', () => {
    start = null;
    opener?.focus({preventScroll:true});
  });
  viewer.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      event.preventDefault();
      show(current + (event.key === 'ArrowLeft' ? -1 : 1));
    }
  });
  image.addEventListener('touchstart', event => {
    start = event.touches.length === 1 ? event.touches[0] : null;
  }, {passive:true});
  image.addEventListener('touchcancel', () => { start = null; });
  image.addEventListener('touchend', event => {
    if (!start) return;
    const end = event.changedTouches[0];
    const dx = end.clientX - start.clientX;
    const dy = end.clientY - start.clientY;
    start = null;
    if (Math.abs(dx) >= 48 && Math.abs(dx) > Math.abs(dy) * 1.5) show(current + (dx > 0 ? -1 : 1));
  }, {passive:true});
})();
