/** Fixed header: publishes its height to CSS (--header-h), admin-bar offset, shadow once scrolled. */
export default {
  mount(header) {
    const html = document.documentElement;
    if (document.body.classList.contains('admin-bar')) html.classList.add('admin-bar-on');
    const setHeight = () => html.style.setProperty('--header-h', `${Math.round(header.getBoundingClientRect().height)}px`);
    const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 80);
    setHeight();
    onScroll();
    window.addEventListener('resize', setHeight);
    window.addEventListener('load', setHeight);
    window.addEventListener('scroll', onScroll, { passive: true });
    if ('ResizeObserver' in window) new ResizeObserver(setHeight).observe(header);
  },
};
