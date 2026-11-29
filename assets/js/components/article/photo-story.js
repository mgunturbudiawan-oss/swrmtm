/**
 * Photo story (Berita Foto) article.
 *  - With 2+ photos the figures in the text become one slider: swipe / arrows / keyboard, a caption that follows
 *    the slide and a thumbnail strip. Without JS the photos simply stay stacked in the text.
 *  - Clicking a photo opens the zoom lightbox (assets/js/lib/lightbox.js) with its caption.
 */
import { createLightbox } from '../../lib/lightbox.js';

const clean = (s) => (s || '').replace(/\s+/g, ' ').trim();
// alt text that is only a file name is not a caption
const looksLikeFile = (s) => /\.(webp|jpe?g|png|gif)$/i.test(s) || /^[\w-]+-\d+$/.test(s);
const ARROW_L = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m15 5-7 7 7 7"/></svg>';
const ARROW_R = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7"/></svg>';
const EXPAND = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>';

/** Smallest srcset candidate that is still at least `min` px wide (thumbnails must not download full photos). */
function smallSrc(img, min = 160) {
  const set = (img.getAttribute('srcset') || '').split(',').map((s) => s.trim().split(/\s+/)).filter((a) => a[0] && /w$/.test(a[1] || ''));
  const ok = set.map(([u, w]) => ({ u, w: parseInt(w, 10) })).filter((c) => c.w >= min).sort((a, b) => a.w - b.w);
  return ok.length ? ok[0].u : img.currentSrc || img.src;
}

export default {
  mount(root) {
    const imgs = Array.from(root.querySelectorAll('img')).filter((img) => !img.closest('.baca-juga, .ad-slot, .ad'));
    if (!imgs.length) return;

    // Read everything (full-size URL, caption) before the DOM is rearranged.
    const entries = imgs.map((img) => {
      const fig = img.closest('figure');
      const capEl = fig && fig.querySelector('figcaption');
      const cap = clean(capEl ? capEl.textContent : '');
      const alt = clean(img.alt);
      const link = img.closest('a');
      const full = link && /\.(webp|jpe?g|png|gif)(\?|$)/i.test(link.href) ? link.href : img.currentSrc || img.src;
      return { img, fig, src: full, title: cap || (looksLikeFile(alt) ? '' : alt), thumb: smallSrc(img) };
    });
    const lb = createLightbox({ getItems: () => entries.map(({ src, title }) => ({ src, title })), label: 'Galeri foto' });
    const cleanups = [];

    /* ---------------- slider ---------------- */
    if (entries.length >= 2) {
      const slider = document.createElement('div');
      slider.className = 'ps-slider';
      slider.tabIndex = 0;
      slider.setAttribute('role', 'region');
      slider.setAttribute('aria-roledescription', 'carousel');
      slider.setAttribute('aria-label', 'Galeri foto');
      slider.innerHTML =
        '<div class="ps-stage"><div class="ps-track"></div>'
        + '<button type="button" class="ps-arrow ps-prev" aria-label="Foto sebelumnya">' + ARROW_L + '</button>'
        + '<button type="button" class="ps-arrow ps-next" aria-label="Foto berikutnya">' + ARROW_R + '</button>'
        + '<span class="ps-counter" aria-hidden="true"></span>'
        + '<button type="button" class="ps-expand" aria-label="Perbesar foto">' + EXPAND + '</button></div>'
        + '<p class="ps-caption" aria-live="polite"></p>'
        + '<div class="ps-thumbs"></div>';
      const track = slider.querySelector('.ps-track');
      const thumbs = slider.querySelector('.ps-thumbs');
      const caption = slider.querySelector('.ps-caption');
      const counter = slider.querySelector('.ps-counter');

      entries.forEach((e, i) => {
        const slide = document.createElement('div');
        slide.className = 'ps-slide';
        slide.setAttribute('role', 'group');
        slide.setAttribute('aria-roledescription', 'slide');
        slide.setAttribute('aria-label', (i + 1) + ' dari ' + entries.length);
        slide.style.setProperty('--bg', 'url("' + e.thumb.replace(/"/g, '%22') + '")');
        e.img.loading = i < 2 ? 'eager' : 'lazy';
        slide.appendChild(e.img); // move the photo itself: it is downloaded once
        track.appendChild(slide);

        const t = document.createElement('button');
        t.type = 'button';
        t.className = 'ps-thumb';
        t.setAttribute('aria-label', 'Foto ' + (i + 1));
        const ti = document.createElement('img');
        ti.src = e.thumb; ti.alt = ''; ti.loading = 'lazy'; ti.decoding = 'async';
        t.appendChild(ti);
        thumbs.appendChild(t);
      });

      // the original figures are now empty shells: put the slider where the first one was
      const first = entries[0].fig || entries[0].img;
      first.parentNode.insertBefore(slider, first);
      entries.forEach((e) => { if (e.fig && e.fig.parentNode) e.fig.remove(); });
      root.classList.add('has-slider');

      let index = 0;
      const width = () => track.clientWidth || 1;
      const set = (i, smooth = true) => {
        const n = (i + entries.length) % entries.length;
        track.scrollTo({ left: n * width(), behavior: smooth ? 'smooth' : 'auto' });
        update(n);
      };
      const update = (n) => {
        index = n;
        counter.textContent = (n + 1) + ' / ' + entries.length;
        caption.innerHTML = '<span class="ps-capno">Foto ' + (n + 1) + '</span>';
        if (entries[n].title) caption.appendChild(document.createTextNode(' ' + entries[n].title));
        caption.hidden = false;
        Array.from(thumbs.children).forEach((b, k) => {
          const on = k === n;
          b.classList.toggle('is-active', on);
          if (on) { b.setAttribute('aria-current', 'true'); thumbs.scrollTo({ left: b.offsetLeft - (thumbs.clientWidth - b.offsetWidth) / 2, behavior: 'smooth' }); } else b.removeAttribute('aria-current');
        });
      };

      let raf = 0;
      const onScroll = () => {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(() => { const n = Math.round(track.scrollLeft / width()); if (n !== index) update(Math.max(0, Math.min(entries.length - 1, n))); });
      };
      track.addEventListener('scroll', onScroll, { passive: true });
      slider.querySelector('.ps-prev').addEventListener('click', () => set(index - 1));
      slider.querySelector('.ps-next').addEventListener('click', () => set(index + 1));
      slider.querySelector('.ps-expand').addEventListener('click', () => lb.open(index));
      Array.from(thumbs.children).forEach((b, k) => b.addEventListener('click', () => set(k)));
      const onKey = (e) => {
        if (e.key === 'ArrowLeft') { e.preventDefault(); set(index - 1); }
        else if (e.key === 'ArrowRight') { e.preventDefault(); set(index + 1); }
      };
      slider.addEventListener('keydown', onKey);
      const onResize = () => set(index, false);
      window.addEventListener('resize', onResize);
      update(0);
      cleanups.push(() => { window.removeEventListener('resize', onResize); cancelAnimationFrame(raf); });
    }

    /* ---------------- click a photo -> zoom ---------------- */
    entries.forEach((e, i) => {
      const go = (ev) => { ev.preventDefault(); lb.open(i); };
      const key = (ev) => { if (ev.key === 'Enter' || ev.key === ' ') go(ev); };
      e.img.classList.add('ps-photo');
      e.img.setAttribute('role', 'button');
      e.img.setAttribute('tabindex', '0');
      e.img.setAttribute('aria-label', 'Perbesar foto ' + (i + 1));
      const a = e.img.closest('a');
      (a || e.img).addEventListener('click', go);
      e.img.addEventListener('keydown', key);
      cleanups.push(() => { (a || e.img).removeEventListener('click', go); e.img.removeEventListener('keydown', key); });
    });

    return () => { cleanups.forEach((fn) => fn()); lb.destroy(); };
  },
};
