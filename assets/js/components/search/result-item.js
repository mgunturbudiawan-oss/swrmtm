/** Search result: "Salin kutipan" copies a ready-made citation. */
export default {
  mount(item, app) {
    const btn = item.querySelector('.js-cite');
    if (!btn) return;
    btn.addEventListener('click', () => {
      const label = btn.querySelector('.sr-cite-label');
      const text = btn.getAttribute('data-cite');
      app.utils.copyText(text).then(() => {
        btn.classList.add('is-done');
        if (label) label.textContent = 'Kutipan tersalin';
        setTimeout(() => {
          btn.classList.remove('is-done');
          if (label) label.textContent = 'Salin kutipan';
        }, 2000);
      }, () => window.prompt('Salin kutipan ini:', text));
    });
  },
};
