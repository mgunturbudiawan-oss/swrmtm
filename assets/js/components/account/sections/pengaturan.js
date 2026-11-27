/** "Pengaturan": the WebP conversion runs in batches — keep going until every photo is done. */
export default {
  mount(el) {
    const scope = el.parentElement || el;
    const form = scope.querySelector('.js-webp-form.is-running');
    const btn = form && form.querySelector('.js-webp-go');
    if (btn && !btn.disabled) setTimeout(() => (form.requestSubmit ? form.requestSubmit(btn) : form.submit()), 400);
  },
};
