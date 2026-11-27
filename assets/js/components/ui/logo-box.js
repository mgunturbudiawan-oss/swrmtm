/**
 * Logos: crop the transparent margin around the artwork so the visible logo is exactly
 * `data-h` px tall and lines up with the page edge. The measurement is cached per image.
 */
function apply(box, img, H, t) {
  const fullH = H / Math.max(0.2, 1 - t.top - t.bottom);
  const fullW = fullH * img.naturalWidth / img.naturalHeight;
  Object.assign(img.style, {
    height: `${fullH}px`,
    width: `${fullW}px`,
    marginTop: `${-t.top * fullH}px`,
    marginLeft: `${-t.left * fullW}px`,
  });
  box.style.height = `${H}px`;
  box.style.width = `${fullW * (1 - t.left - t.right)}px`;
  box.classList.add('is-trimmed');
}

function measure(box, img, H) {
  if (!img.naturalWidth) return;
  const key = `sm_trim_${img.currentSrc || img.src}`;
  try {
    const cached = JSON.parse(localStorage.getItem(key));
    if (cached) { apply(box, img, H, cached); return; }
  } catch (e) { /* ignore */ }
  try {
    const w = 400;
    const h = Math.max(1, Math.round(w * img.naturalHeight / img.naturalWidth));
    const c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    const ctx = c.getContext('2d');
    ctx.drawImage(img, 0, 0, w, h);
    const px = ctx.getImageData(0, 0, w, h).data;
    let minX = w; let minY = h; let maxX = -1; let maxY = -1;
    for (let y = 0; y < h; y++) {
      for (let x = 0; x < w; x++) {
        if (px[(y * w + x) * 4 + 3] > 24) {
          if (x < minX) minX = x;
          if (x > maxX) maxX = x;
          if (y < minY) minY = y;
          if (y > maxY) maxY = y;
        }
      }
    }
    if (maxX < 0) return;
    const t = { top: minY / h, bottom: (h - 1 - maxY) / h, left: minX / w, right: (w - 1 - maxX) / w };
    try { localStorage.setItem(key, JSON.stringify(t)); } catch (e) { /* ignore */ }
    apply(box, img, H, t);
  } catch (e) { /* cross-origin image: keep it untrimmed */ }
}

export default {
  mount(box) {
    const img = box.querySelector('img');
    const H = parseFloat(box.getAttribute('data-h')) || 32;
    if (!img) return;
    if (img.complete) measure(box, img, H);
    else img.addEventListener('load', () => measure(box, img, H), { once: true });
  },
};
