/**
 * "Kelola Iklan": instant preview of a chosen banner image, shaped exactly like the slot
 * (the server crops the image to the same size on save).
 */
export default {
  mount(el) {
    const scope = el.parentElement || el;
    const urls = [];
    scope.querySelectorAll('.js-ad-banner').forEach((box) => {
      const preview = box.querySelector('.js-ad-preview');
      const file = box.querySelector('.js-ad-file');
      const size = box.querySelector('.js-ad-size');
      if (!preview) return;

      const applySize = () => {
        if (!size) return;
        const opt = size.options[size.selectedIndex];
        const w = +opt.dataset.w;
        const h = +opt.dataset.h;
        preview.style.aspectRatio = `${w} / ${h}`;
        preview.style.maxWidth = `${w}px`;
        const label = preview.querySelector('.js-ad-size-label');
        if (label) label.textContent = `${w} × ${h} px`;
      };
      if (size) size.addEventListener('change', applySize);

      if (file) {
        file.addEventListener('change', () => {
          const f = file.files && file.files[0];
          if (!f) return;
          const url = URL.createObjectURL(f);
          urls.push(url);
          const img = document.createElement('img');
          img.src = url;
          img.alt = '';
          preview.replaceChildren(img);
          preview.classList.add('is-new');
          const label = file.parentElement.querySelector('span');
          if (label) label.textContent = f.name;
        });
      }
    });
    return () => urls.forEach((u) => URL.revokeObjectURL(u));
  },
};
