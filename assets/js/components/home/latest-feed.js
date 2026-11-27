/** "Muat Lebih Banyak" for the homepage feed, with skeleton rows while loading. */
const SKELETON_ROW = '<span class="thumb"></span><div class="feed-body">'
  + '<span class="skeleton-line w-20"></span><span class="skeleton-line w-90"></span>'
  + '<span class="skeleton-line w-60"></span><span class="skeleton-line w-30"></span></div>';

export default {
  mount(section, app) {
    const btn = section.querySelector('.js-load-more');
    const feed = section.querySelector('#latest-feed');
    if (!btn || !feed || !app.config.ajaxUrl) return;
    btn.addEventListener('click', () => {
      if (btn.classList.contains('is-loading')) return;
      let label = btn.textContent;
      btn.classList.add('is-loading');
      btn.textContent = 'Memuat...';

      const skeletons = [1, 2, 3].map(() => {
        const row = document.createElement('div');
        row.className = 'feed-item is-skeleton';
        row.setAttribute('aria-hidden', 'true');
        row.innerHTML = SKELETON_ROW;
        feed.appendChild(row);
        return row;
      });
      const clear = () => skeletons.forEach((row) => row.remove());

      const data = new FormData();
      data.append('action', 'suaramaritim_load_more');
      data.append('nonce', app.config.nonce);
      data.append('offset', btn.getAttribute('data-offset'));

      fetch(app.config.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
        .then((r) => r.json())
        .then((res) => {
          clear();
          if (!res || !res.success) throw new Error('load failed');
          const tmp = document.createElement('div');
          tmp.innerHTML = res.data.html;
          Array.from(tmp.children).forEach((el) => {
            el.classList.add('is-new');
            feed.appendChild(el);
            app.utils.revealImages(el);
            app.hydrate(el);
          });
          btn.setAttribute('data-offset', res.data.next);
          if (!res.data.hasMore) btn.remove();
        })
        .catch(() => { clear(); label = 'Coba lagi'; })
        .finally(() => {
          if (!btn.isConnected) return;
          btn.classList.remove('is-loading');
          btn.textContent = label;
        });
    });
  },
};
