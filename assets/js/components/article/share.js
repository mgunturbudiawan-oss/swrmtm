/** Share bar: "Salin link" button. */
export default {
  mount(share, app) {
    const btn = share.querySelector('.js-copy-link');
    if (!btn) return;
    btn.addEventListener('click', () => {
      const url = btn.getAttribute('data-url') || location.href;
      app.utils.copyText(url).then(() => {
        btn.classList.add('is-copied');
        setTimeout(() => btn.classList.remove('is-copied'), 1600);
      }, () => window.prompt('Salin link ini:', url));
    });
  },
};
