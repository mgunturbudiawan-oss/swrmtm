/**
 * "Tulis Berita": title length counter, featured-image preview, confirmation before
 * unpublishing, and a warning when leaving the page with unsaved changes.
 */
export default {
  mount(el) {
    const scope = el.parentElement || el;
    const form = scope.querySelector('.js-nr-form');
    if (!form) return undefined;

    const title = form.querySelector('.nr-title');
    const count = form.querySelector('.js-title-count');
    const updateCount = () => {
      if (!title || !count) return;
      count.textContent = title.value.length;
      count.parentElement.classList.toggle('is-over', title.value.length > 100);
    };
    if (title) title.addEventListener('input', updateCount);
    updateCount();

    const file = form.querySelector('.js-thumb-input');
    const preview = form.querySelector('.js-thumb-preview');
    if (file && preview) {
      file.addEventListener('change', () => {
        if (!file.files || !file.files[0]) return;
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file.files[0]);
        img.alt = '';
        preview.replaceChildren(img);
        const label = file.parentElement.querySelector('span');
        if (label) label.textContent = file.files[0].name;
      });
    }

    let dirty = false;
    let submitting = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('change', () => { dirty = true; });
    // TinyMCE lives in an iframe: listen to its own change events
    const watchEditor = () => {
      const ed = window.tinymce && window.tinymce.get('sm_content');
      if (ed) ed.on('change input undo redo', () => { dirty = true; });
      return !!ed;
    };
    if (!watchEditor()) setTimeout(watchEditor, 1500);

    form.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-confirm-btn');
      if (btn && !window.confirm(btn.dataset.confirm || 'Lanjutkan?')) e.preventDefault();
    });
    form.addEventListener('submit', () => {
      submitting = true;
      if (window.tinymce) window.tinymce.triggerSave();
    });
    const onLeave = (e) => {
      if (!dirty || submitting) return;
      e.preventDefault();
      e.returnValue = '';
    };
    window.addEventListener('beforeunload', onLeave);
    return () => window.removeEventListener('beforeunload', onLeave);
  },
};
