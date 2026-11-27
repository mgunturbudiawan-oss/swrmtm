/** Ad slot. The phone sticky ad gets a close button, remembered for the browser session. */
export default {
  mount(ad, app) {
    if (!ad.classList.contains('ad-mobile-sticky')) return;
    if (app.utils.session.get('sm_ad_closed')) {
      ad.remove();
      return;
    }
    document.body.classList.add('has-sticky-ad');
    const btn = ad.querySelector('.js-ad-close');
    if (btn) {
      btn.addEventListener('click', () => {
        ad.remove();
        document.body.classList.remove('has-sticky-ad');
        app.utils.session.set('sm_ad_closed', '1');
      });
    }
  },
};
