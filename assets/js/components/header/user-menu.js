/** Header user menu (logged in): opens on click, closes on outside click, Escape or navigation. */
export default {
  mount(menu, app) {
    const btn = menu.querySelector('.js-user-menu');
    if (!btn) return undefined;
    const set = (open) => {
      menu.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    const onBtn = () => set(!menu.classList.contains('is-open'));
    const onDoc = (e) => { if (!menu.contains(e.target)) set(false); };
    const onKey = (e) => { if (e.key === 'Escape') set(false); };
    btn.addEventListener('click', onBtn);
    document.addEventListener('click', onDoc);
    document.addEventListener('keydown', onKey);
    const off = app.on('navigate:start', () => set(false));
    return () => {
      document.removeEventListener('click', onDoc);
      document.removeEventListener('keydown', onKey);
      off();
    };
  },
};
