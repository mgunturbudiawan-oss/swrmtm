/** "Ikuti <kategori>" button: the category's stories go to Feed Saya and the email digest. */
import { toggle } from '../../lib/member.js';

const KIND = {
  action: 'sm_follow',
  selector: '.js-follow',
  icon: true,
  label: (on, b) => `${on ? 'Mengikuti' : 'Ikuti'} ${b.dataset.name || ''}`.trim(),
};

export default {
  mount(btn, app) {
    btn.addEventListener('click', (e) => { e.preventDefault(); toggle(btn, app, KIND); });
  },
};
