/** "Kelola Berita": ask before moving a story to the trash or deleting it permanently. */
export default {
  mount(el) {
    const scope = el.parentElement || el; // the section is a fragment: its container is the scope
    const onSubmit = (e) => {
      const form = e.target.closest('form.js-confirm');
      if (form && !window.confirm(form.dataset.confirm || 'Lanjutkan?')) e.preventDefault();
    };
    scope.addEventListener('submit', onSubmit);
    return () => scope.removeEventListener('submit', onSubmit);
  },
};
