/** Account section "profil": profile photo preview and show / hide password. */
import { passwordToggles } from '../../../lib/member.js';

export default {
  mount(el) {
    const scope = el.parentElement || el;
    const onChange = (e) => {
      const input = e.target.closest('.js-avatar-input');
      if (!input || !input.files || !input.files[0]) return;
      const preview = scope.querySelector('.js-avatar-preview');
      if (!preview) return;
      const img = document.createElement('img');
      img.src = URL.createObjectURL(input.files[0]);
      img.alt = '';
      img.className = 'avatar';
      preview.innerHTML = '';
      preview.appendChild(img);
    };
    scope.addEventListener('change', onChange);
    const offPass = passwordToggles(scope);
    return () => { scope.removeEventListener('change', onChange); offPass(); };
  },
};
