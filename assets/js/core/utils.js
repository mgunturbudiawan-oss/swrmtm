/** Shared helpers for the SuaraMaritim JS app. */

let cachedConfig = null;

/** Runtime config printed by PHP in <script id="sm-config" type="application/json">. */
export function config() {
  if (cachedConfig) return cachedConfig;
  try {
    cachedConfig = JSON.parse(document.getElementById('sm-config').textContent);
  } catch (e) {
    cachedConfig = {};
  }
  return cachedConfig;
}

/** Copy text to the clipboard (with a fallback for http:// and older browsers). */
export function copyText(text) {
  if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
  return new Promise((resolve, reject) => {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'absolute';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy') ? resolve() : reject(new Error('copy failed'));
    } catch (e) {
      reject(e);
    }
    ta.remove();
  });
}

/** addEventListener that returns its own remover — handy for component cleanups. */
export function on(target, type, handler, options) {
  target.addEventListener(type, handler, options);
  return () => target.removeEventListener(type, handler, options);
}

/** Run several cleanup functions as one. */
export function cleanupAll(list) {
  return () => list.forEach((fn) => { try { fn && fn(); } catch (e) { console.error(e); } });
}

/** Safe sessionStorage access (private mode, blocked storage). */
export const session = {
  get(key) { try { return sessionStorage.getItem(key); } catch (e) { return null; } },
  set(key, value) { try { sessionStorage.setItem(key, value); } catch (e) { /* ignore */ } },
};

/** Fade images in once loaded and stop the skeleton shimmer on their box. */
const SKELETON_BOX = '.thumb, .card-media, .hero-featured, .post-thumbnail, .author-card-photo, .author-hero-photo, .account-avatar';
export function revealImages(root = document) {
  const html = document.documentElement;
  if (html.classList.contains('skeleton-preview')) return; // full-page skeleton still showing
  root.querySelectorAll('.thumb img, .card-media img, .hero-featured img, .post-thumbnail img, .author-card-photo img, .author-hero-photo img, .account-avatar img').forEach((img) => {
    if (img.dataset.skeleton) return;
    img.dataset.skeleton = '1';
    const done = () => {
      img.classList.add('is-loaded');
      const box = img.closest(SKELETON_BOX);
      if (box) box.classList.add('is-ready');
    };
    if (img.complete && img.naturalWidth !== 0) done();
    else {
      img.addEventListener('load', done, { once: true });
      img.addEventListener('error', done, { once: true });
    }
  });
}
