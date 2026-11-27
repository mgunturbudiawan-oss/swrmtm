/** Smart sticky sidebar: sticks under the header, or by its bottom edge when taller than the screen. */
const GAP = 16;

export function stickySidebar(el) {
  if (!el || document.body.classList.contains('no-sticky-sidebar')) return undefined;
  const header = document.querySelector('.site-header');
  let ticking = false;
  const update = () => {
    ticking = false;
    if (!window.matchMedia('(min-width: 768px)').matches) { el.style.top = ''; return; }
    const top = (header ? header.getBoundingClientRect().bottom : 0) + GAP;
    const fit = window.innerHeight - el.offsetHeight - GAP;
    el.style.top = `${Math.min(top, fit)}px`;
  };
  const request = () => {
    if (!ticking) { ticking = true; requestAnimationFrame(update); }
  };
  window.addEventListener('resize', request);
  window.addEventListener('scroll', request, { passive: true });
  window.addEventListener('load', request);
  const ro = 'ResizeObserver' in window ? new ResizeObserver(request) : null;
  if (ro) ro.observe(el);
  update();
  return () => {
    window.removeEventListener('resize', request);
    window.removeEventListener('scroll', request);
    window.removeEventListener('load', request);
    if (ro) ro.disconnect();
  };
}
