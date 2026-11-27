/** Newsletter box: native sign-up through admin-ajax (double opt-in handled by PHP). */
import { post } from '../../lib/member.js';

export default {
  mount(box, app) {
    const form = box.querySelector('.js-subscribe');
    if (!form) return;
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const msg = form.querySelector('.nl-msg');
      const btn = form.querySelector('button');
      const data = {};
      new FormData(form).forEach((v, k) => { data[k] = v; });
      btn.disabled = true;
      post(app, data).then((res) => {
        btn.disabled = false;
        const text = (res.data && res.data.message) || 'Terjadi kesalahan. Coba lagi.';
        if (msg) { msg.textContent = text; msg.classList.toggle('is-error', !res.success); }
        if (res.success) form.classList.add('is-done');
      }, () => { btn.disabled = false; if (msg) msg.textContent = 'Koneksi bermasalah. Coba lagi.'; });
    });
  },
};
