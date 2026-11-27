/**
 * Pop-up Masuk / Daftar / Lupa sandi (components/auth/modal.php, printed for guests).
 * Desktop only: on phones the Masuk / Daftar links open their pages.
 */
import { post, setAuthOpener, passwordToggles } from '../../lib/member.js';

const TITLES = { login: 'Masuk', register: 'Buat akun gratis', lost: 'Lupa kata sandi', otp: 'Verifikasi dua langkah' };
const isMobile = () => (document.documentElement.clientWidth || window.innerWidth) < 768;
let m = null;
let lastFocus = null;
let afterLogin = '';

const usable = () => (m && m.isConnected && (!m.hidden || !isMobile()) ? m : null);

function showMsg(text, ok) {
  const el = m.querySelector('.auth-modal-msg');
  el.textContent = text;
  el.hidden = !text;
  el.classList.toggle('is-ok', !!ok);
}

function setPane(pane) {
  if (!m.querySelector(`[data-auth-pane="${pane}"]`)) pane = 'login';
  m.querySelectorAll('[data-auth-pane]').forEach((p) => {
    const on = p.dataset.authPane === pane;
    p.hidden = !on;
    p.classList.toggle('is-active', on);
  });
  m.querySelectorAll('.auth-tab').forEach((t) => {
    const on = t.dataset.authTab === pane;
    t.classList.toggle('is-active', on);
    t.setAttribute('aria-selected', on ? 'true' : 'false');
  });
  m.querySelector('.auth-tabs').hidden = pane === 'lost' || pane === 'otp';
  m.querySelector('.js-auth-title').textContent = TITLES[pane];
  showMsg('');
  const first = m.querySelector(`[data-auth-pane="${pane}"] input:not([type=hidden]):not([tabindex="-1"])`);
  if (first) setTimeout(() => first.focus(), 60);
}

function open(pane = 'login', redirect = '') {
  if (!usable()) return false;
  afterLogin = redirect;
  lastFocus = document.activeElement;
  m.hidden = false;
  m.setAttribute('aria-hidden', 'false');
  document.body.classList.add('no-scroll');
  requestAnimationFrame(() => m.classList.add('is-open'));
  setPane(pane);
  return true;
}

function close() {
  if (!m || m.hidden) return;
  m.classList.remove('is-open');
  m.setAttribute('aria-hidden', 'true');
  document.body.classList.remove('no-scroll');
  setTimeout(() => { m.hidden = true; }, 180);
  if (lastFocus && lastFocus.focus) lastFocus.focus();
}

/** Account links that should open the pop-up instead of the page: ['login'|'register', redirect] or null. */
function linkTarget(a) {
  if (!a || a.closest('#auth-modal') || a.target === '_blank') return null;
  if (/\/akun\/(masuk|daftar|lupa-sandi)\/?$/.test(location.pathname)) return null; // already on the full page
  let url;
  try { url = new URL(a.href, location.href); } catch (e) { return null; }
  if (url.origin !== location.origin) return null;
  const match = url.pathname.match(/\/akun\/(masuk|daftar)\/?$/);
  if (!match) return null;
  const to = url.searchParams.get('redirect_to');
  return [match[1] === 'daftar' ? 'register' : 'login', to ? decodeURIComponent(to) : ''];
}

function submit(form, app) {
  const btn = form.querySelector('[type=submit]');
  if (!form.reportValidity()) return;
  const data = { action: 'sm_auth', mode: form.dataset.mode };
  new FormData(form).forEach((v, k) => { data[k] = v; });
  const label = btn.textContent;
  btn.disabled = true;
  btn.textContent = 'Memproses…';
  post(app, data).then((res) => {
    const msg = (res.data && res.data.message) || (res.success ? '' : 'Terjadi kesalahan. Coba lagi.');
    if (res.success && res.data && res.data.twofa) {
      // password accepted: ask for the authenticator code
      btn.disabled = false;
      btn.textContent = label;
      setPane('otp');
      m.querySelector('[data-auth-pane="otp"] [name=token]').value = res.data.token;
      showMsg(msg, true);
      return;
    }
    if (!res.success && res.data && res.data.restart) { btn.disabled = false; btn.textContent = label; setPane('login'); showMsg(msg); return; }
    if (!res.success) { showMsg(msg); btn.disabled = false; btn.textContent = label; return; }
    showMsg(msg, true);
    if (res.data && res.data.reload) {
      // A fresh page load picks up the logged-in header and new security tokens.
      setTimeout(() => { if (afterLogin) location.href = afterLogin; else location.reload(); }, 500);
    } else {
      btn.disabled = false;
      btn.textContent = label;
      form.reset();
    }
  }, () => { showMsg('Koneksi bermasalah. Coba lagi.'); btn.disabled = false; btn.textContent = label; });
}

export default {
  setup(app) {
    setAuthOpener(open);
    // Masuk / Daftar links anywhere on the page (runs before the router, which then skips the click)
    document.addEventListener('click', (e) => {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const target = linkTarget(e.target.closest('a[href]'));
      if (target && usable()) { e.preventDefault(); open(target[0], target[1]); }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') close();
      // keep keyboard focus inside the open pop-up
      if (e.key === 'Tab' && m && !m.hidden) {
        const items = Array.from(m.querySelectorAll('button, input, a[href], select, textarea'))
          .filter((el) => !el.disabled && el.offsetParent !== null && el.tabIndex !== -1);
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
    app.on('navigate:start', close);
  },
  mount(el, app) {
    m = el;
    el.addEventListener('click', (e) => {
      if (e.target.closest('.js-auth-close')) { close(); return; }
      const tab = e.target.closest('[data-auth-tab]');
      if (tab) setPane(tab.dataset.authTab);
    });
    el.addEventListener('submit', (e) => {
      const form = e.target.closest('.auth-pane');
      if (!form) return;
      e.preventDefault();
      submit(form, app);
    });
    passwordToggles(el);
  },
};
