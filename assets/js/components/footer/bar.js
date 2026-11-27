/** "Ke atas" link: smooth scroll to the top. */
export default {
  mount(bar) {
    const link = bar.querySelector('.scroll-top');
    if (!link) return;
    link.addEventListener('click', (e) => {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  },
};
