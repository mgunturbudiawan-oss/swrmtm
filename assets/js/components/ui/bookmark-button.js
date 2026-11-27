/** "Simpan" button: saves the story to the member's list. */
import { toggle } from '../../lib/member.js';

const KIND = { action: 'sm_bookmark', selector: '.js-bookmark', label: (on) => (on ? 'Tersimpan' : 'Simpan') };

export default {
  mount(btn, app) {
    btn.addEventListener('click', (e) => { e.preventDefault(); toggle(btn, app, KIND); });
  },
};
