/** Full-screen menu (hamburger). Closes on Escape, on link click and when the router navigates. */
export default {
  mount(mega, app) {
    const open = () => {
      mega.classList.add('open');
      mega.setAttribute('aria-hidden', 'false');
      document.body.classList.add('no-scroll');
      const input = mega.querySelector('input[type=search]');
      if (input) setTimeout(() => input.focus(), 150);
    };
    const close = () => {
      mega.classList.remove('open');
      mega.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('no-scroll');
    };
    // Delegated, because parts of the header are re-rendered by the router.
    document.addEventListener('click', (e) => {
      if (e.target.closest('.js-mega-open')) open();
      else if (e.target.closest('.js-mega-close') || (e.target.closest('a') && mega.contains(e.target))) close();
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    app.on('navigate:start', close);
  },
};
