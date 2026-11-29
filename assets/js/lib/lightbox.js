/**
 * Zoom lightbox shared by the Infografis carousel and photo stories.
 *
 *   const lb = createLightbox({ getItems: () => [{ src, title, href, hrefLabel }], label: 'Infografis' });
 *   lb.open(2);  lb.destroy();
 *
 * Click the image to toggle actual size (scrolls); Esc / x / click outside closes; arrow keys, buttons or a
 * swipe move between items. CSS: .ig-lightbox (assets/css/main.css). The DOM is built on first open.
 */
export function createLightbox({ getItems, label = 'Galeri' }) {
  let box = null, items = [], index = 0, lastFocus = null;

  const $ = (sel) => box.querySelector(sel);

  const build = () => {
    box = document.createElement('div');
    box.className = 'ig-lightbox';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.setAttribute('aria-label', label);
    box.hidden = true;
    box.innerHTML =
      '<button type="button" class="ig-lb-close" aria-label="Tutup">&times;</button>'
      + '<button type="button" class="ig-lb-nav ig-lb-prev" aria-label="Sebelumnya">&#8249;</button>'
      + '<div class="ig-lb-stage"><img class="ig-lb-img" alt="" draggable="false"></div>'
      + '<button type="button" class="ig-lb-nav ig-lb-next" aria-label="Berikutnya">&#8250;</button>'
      + '<div class="ig-lb-bar"><span class="ig-lb-count"></span><span class="ig-lb-title"></span>'
      + '<a class="ig-lb-read" href="#" hidden></a></div>';
    document.body.appendChild(box);

    box.addEventListener('click', (e) => {
      const t = e.target;
      if (t.closest('.ig-lb-close') || t === box || t.classList.contains('ig-lb-stage')) close();
      else if (t.closest('.ig-lb-prev')) show(index - 1);
      else if (t.closest('.ig-lb-next')) show(index + 1);
      else if (t.classList.contains('ig-lb-img')) box.classList.toggle('is-zoomed');
    });

    let sx = 0, sy = 0;
    box.addEventListener('touchstart', (e) => { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
    box.addEventListener('touchend', (e) => {
      if (box.classList.contains('is-zoomed')) return;
      const dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
      if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) show(index + (dx < 0 ? 1 : -1));
    }, { passive: true });
  };

  const show = (i) => {
    index = (i + items.length) % items.length;
    const it = items[index];
    const img = $('.ig-lb-img');
    box.classList.remove('is-zoomed');
    $('.ig-lb-stage').scrollTop = 0;
    img.src = it.src;
    img.alt = it.title || '';
    $('.ig-lb-title').textContent = it.title || '';
    $('.ig-lb-count').textContent = (index + 1) + ' / ' + items.length;
    const read = $('.ig-lb-read');
    read.hidden = !it.href;
    if (it.href) { read.href = it.href; read.innerHTML = (it.hrefLabel || 'Baca artikel') + ' &rarr;'; }
    const single = items.length < 2;
    $('.ig-lb-prev').hidden = single;
    $('.ig-lb-next').hidden = single;
  };

  const onKey = (e) => {
    if (!box || box.hidden) return;
    if (e.key === 'Escape') close();
    else if (e.key === 'ArrowLeft') show(index - 1);
    else if (e.key === 'ArrowRight') show(index + 1);
  };

  const open = (i = 0) => {
    items = getItems();
    if (!items.length) return;
    if (!box) build();
    lastFocus = document.activeElement;
    show(i);
    box.hidden = false;
    document.documentElement.classList.add('ig-lb-open');
    $('.ig-lb-close').focus({ preventScroll: true });
    document.addEventListener('keydown', onKey);
  };

  function close() {
    if (!box || box.hidden) return;
    box.hidden = true;
    document.documentElement.classList.remove('ig-lb-open');
    document.removeEventListener('keydown', onKey);
    if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
  }

  const destroy = () => {
    document.removeEventListener('keydown', onKey);
    document.documentElement.classList.remove('ig-lb-open');
    if (box) { box.remove(); box = null; }
  };

  return { open, close, destroy };
}
