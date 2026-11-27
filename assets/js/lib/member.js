/** Shared helpers for member components (Simpan, Ikuti, newsletter, pop-up login). */

/** Short status message at the bottom of the screen. */
export function toast(text) {
  let el = document.querySelector('.m-toast');
  if (!el) {
    el = document.createElement('div');
    el.className = 'm-toast';
    el.setAttribute('role', 'status');
    el.setAttribute('aria-live', 'polite');
    document.body.appendChild(el);
  }
  el.textContent = text;
  el.classList.add('is-visible');
  clearTimeout(el.timer);
  el.timer = setTimeout(() => el.classList.remove('is-visible'), 2600);
}

/** POST to admin-ajax with the member nonce. */
export function post(app, data) {
  const body = new FormData();
  Object.keys(data).forEach((k) => body.append(k, data[k]));
  body.append('nonce', app.config.memberNonce || '');
  return fetch(app.config.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' })
    .then((r) => r.json().catch(() => ({ success: false, data: { message: 'Terjadi kesalahan.' } })));
}

/* The login pop-up (components/auth/modal) registers its opener here; elsewhere it's a no-op. */
let opener = () => false;
export function setAuthOpener(fn) { opener = fn; }
/** Open the login pop-up; false when there is none (phones, logged-in users) — callers then navigate. */
export function openAuth(pane = 'login', redirect = '') { return opener(pane, redirect); }

const ICON_CHECK = '<svg class="ic" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>';
const ICON_PLUS = '<svg class="ic" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';

/**
 * Toggle buttons (bookmark / follow category / follow author). Every button for the same item
 * on the page is updated, guests are sent to the login pop-up (or page).
 * kind: { action, selector, label(on, btn) , icon: bool }
 */
export function toggle(btn, app, kind) {
  if (btn.classList.contains('is-busy')) return;
  btn.classList.add('is-busy');
  post(app, { action: kind.action, id: btn.dataset.id, back: location.href }).then((res) => {
    btn.classList.remove('is-busy');
    if (!res.success) {
      if (res.data && res.data.login) {
        if (!openAuth('login')) location.href = res.data.login;
        else toast('Masuk atau daftar untuk memakai fitur ini.');
        return;
      }
      toast((res.data && res.data.message) || 'Gagal. Coba lagi.');
      return;
    }
    const on = !!res.data.active;
    document.querySelectorAll(`${kind.selector}[data-id="${btn.dataset.id}"]`).forEach((b) => {
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      if (kind.icon) {
        const ic = b.querySelector('.ic');
        if (ic) ic.outerHTML = on ? ICON_CHECK : ICON_PLUS;
      }
      const label = b.querySelector('span');
      if (label) label.textContent = kind.label(on, b);
    });
    if (kind.after) kind.after(res.data, btn);
    toast(res.data.message);
  }, () => { btn.classList.remove('is-busy'); toast('Koneksi bermasalah. Coba lagi.'); });
}

/** Show / hide password buttons (.js-pass-toggle) inside root. */
export function passwordToggles(root) {
  const onClick = (e) => {
    const eye = e.target.closest('.js-pass-toggle');
    if (!eye) return;
    const input = eye.parentElement.querySelector('input');
    if (input) { input.type = input.type === 'password' ? 'text' : 'password'; eye.classList.toggle('is-on', input.type === 'text'); }
  };
  root.addEventListener('click', onClick);
  return () => root.removeEventListener('click', onClick);
}
