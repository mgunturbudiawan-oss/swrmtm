/**
 * Two-factor box (/akun/keamanan/): draws the QR code for the authenticator app (vendor
 * qrcode-generator, MIT, loaded only when needed) and copies the backup codes.
 */
let qrLib = null;
function loadQr() {
  if (window.qrcode) return Promise.resolve(window.qrcode);
  if (!qrLib) {
    qrLib = new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = new URL('../../vendor/qrcode.min.js', import.meta.url).href;
      s.onload = () => resolve(window.qrcode);
      s.onerror = reject;
      document.head.appendChild(s);
    });
  }
  return qrLib;
}

export default {
  mount(box, app) {
    const holder = box.querySelector('.js-tfa-qr');
    if (holder && holder.dataset.uri) {
      loadQr().then((qrcode) => {
        const qr = qrcode(0, 'M');
        qr.addData(holder.dataset.uri);
        qr.make();
        holder.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true });
      }).catch(() => { holder.textContent = 'Kode QR gagal dimuat. Gunakan kunci manual di samping.'; });
    }
    const copy = box.querySelector('.js-tfa-copy');
    const list = box.querySelector('.js-tfa-codes');
    if (copy && list) {
      copy.addEventListener('click', () => {
        const text = Array.from(list.querySelectorAll('code')).map((c) => c.textContent).join('\n');
        app.utils.copyText(text).then(() => { copy.lastChild.textContent = 'Tersalin'; }, () => window.prompt('Salin kode cadangan:', text));
      });
    }
  },
};
