/** Markets banner: group tabs + live quotes polled from the server while the tab is visible. */
export default {
  mount(el, app) {
    // Tabs
    const tabs = Array.from(el.querySelectorAll('[data-market-tab]'));
    tabs.forEach((tab) => tab.addEventListener('click', () => {
      const id = tab.getAttribute('data-market-tab');
      tabs.forEach((t) => {
        const active = t === tab;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      el.querySelectorAll('[data-market-panel]').forEach((p) => {
        p.classList.toggle('is-active', p.getAttribute('data-market-panel') === id);
      });
    }));

    // Live quotes
    if (!app.config.ajaxUrl) return undefined;
    const interval = (parseInt(el.getAttribute('data-interval'), 10) || 60) * 1000;
    const updated = el.querySelector('.js-markets-updated');
    let last = 0;

    const applyQuotes = (data) => {
      Object.keys(data.quotes || {}).forEach((symbol) => {
        const q = data.quotes[symbol];
        el.querySelectorAll(`li[data-symbol="${symbol.replace(/"/g, '')}"]`).forEach((li) => {
          const value = li.querySelector('.m-value');
          const pct = li.querySelector('.m-pct');
          const arrow = li.querySelector('.m-arrow');
          const changed = value && value.textContent !== q.price;
          if (value) value.textContent = q.price;
          if (pct) pct.textContent = q.pct;
          if (arrow) arrow.textContent = q.down ? '▼' : '▲';
          li.classList.toggle('is-down', !!q.down);
          li.classList.toggle('is-up', !q.down);
          if (changed) {
            li.classList.remove('is-flash');
            void li.offsetWidth; // restart the animation
            li.classList.add('is-flash');
          }
        });
      });
      if (updated && data.updated) updated.textContent = data.updated;
    };

    const refresh = () => {
      last = Date.now();
      fetch(`${app.config.ajaxUrl}?action=suaramaritim_markets`, { credentials: 'same-origin', cache: 'no-store' })
        .then((r) => r.json())
        .then((res) => { if (res && res.success) applyQuotes(res.data); })
        .catch(() => { /* keep the last numbers */ });
    };

    const timer = setInterval(() => { if (!document.hidden) refresh(); }, interval);
    const onVisible = () => { if (!document.hidden && Date.now() - last >= interval) refresh(); };
    document.addEventListener('visibilitychange', onVisible);
    refresh();

    return () => {
      clearInterval(timer);
      document.removeEventListener('visibilitychange', onVisible);
    };
  },
};
