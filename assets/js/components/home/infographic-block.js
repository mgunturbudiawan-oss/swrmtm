/**
 * Infografis carousel: arrow buttons (desktop; touch devices just swipe the native scroll-snap track),
 * mouse drag, and a zoom lightbox (assets/js/lib/lightbox.js).
 */
import { createLightbox } from '../../lib/lightbox.js';

export default {
  mount(root) {
    const track = root.querySelector('.ig-track');
    const prev = root.querySelector('.ig-prev');
    const next = root.querySelector('.ig-next');
    const cards = Array.from(root.querySelectorAll('.ig-card'));
    if (!track || !cards.length) return;

    /* ---- carousel arrows ---- */
    const step = () => Math.max(160, Math.round(track.clientWidth * 0.8));
    const sync = () => {
      const max = track.scrollWidth - track.clientWidth - 2;
      const scrollable = max > 0;
      prev.hidden = !scrollable || track.scrollLeft <= 2;
      next.hidden = !scrollable || track.scrollLeft >= max;
    };
    prev.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));
    next.addEventListener('click', () => track.scrollBy({ left: step(), behavior: 'smooth' }));
    track.addEventListener('scroll', sync, { passive: true });
    const ro = 'ResizeObserver' in window ? new ResizeObserver(sync) : null;
    if (ro) ro.observe(track);
    sync();

    /* ---- drag with mouse (touch already scrolls natively) ---- */
    let down = false, startX = 0, startLeft = 0, moved = false;
    track.addEventListener('pointerdown', (e) => {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      down = true; moved = false; startX = e.clientX; startLeft = track.scrollLeft;
    });
    const onMove = (e) => {
      if (!down) return;
      const dx = e.clientX - startX;
      if (Math.abs(dx) > 5) { moved = true; track.classList.add('is-dragging'); }
      if (moved) track.scrollLeft = startLeft - dx;
    };
    const onUp = () => { down = false; track.classList.remove('is-dragging'); };
    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);

    /* ---- zoom lightbox ---- */
    const lb = createLightbox({
      label: 'Infografis',
      getItems: () => cards.map((c) => ({ src: c.dataset.full || c.querySelector('img').src, title: c.dataset.title || '', href: c.href, hrefLabel: 'Baca artikel' })),
    });
    cards.forEach((card, i) => {
      card.addEventListener('click', (e) => {
        if (moved) { e.preventDefault(); moved = false; return; } // end of a mouse drag, not a click
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return; // let "open in new tab" work
        e.preventDefault();
        e.stopPropagation(); // keep the SPA router from navigating to the article
        lb.open(i);
      });
    });

    return () => {
      window.removeEventListener('pointermove', onMove);
      window.removeEventListener('pointerup', onUp);
      if (ro) ro.disconnect();
      lb.destroy();
    };
  },
};
