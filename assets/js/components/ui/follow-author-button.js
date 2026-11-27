/** "Ikuti" an author: updates every follow button and follower counter of that author on the page. */
import { toggle } from '../../lib/member.js';

const KIND = {
  action: 'sm_follow_author',
  selector: '.js-follow-author',
  icon: true,
  label: (on) => (on ? 'Mengikuti' : 'Ikuti'),
  after(data, btn) {
    if (!data.count_label) return;
    document.querySelectorAll(`.js-follow-count[data-author="${btn.dataset.id}"]`).forEach((el) => { el.textContent = data.count_label; });
  },
};

export default {
  mount(btn, app) {
    btn.addEventListener('click', (e) => { e.preventDefault(); toggle(btn, app, KIND); });
  },
};
