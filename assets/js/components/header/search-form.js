/**
 * Header search (desktop): focusing the box blurs the page below the header and shows
 * "Hashtag populer". Typing filters the hashtags; Esc, a click outside or leaving
 * the box closes it.
 *
 * Listeners live on the document (event delegation) because the router re-renders
 * .header-toolbar on every page change, which replaces the form element.
 */
const DESKTOP = () => (document.documentElement.clientWidth || window.innerWidth) >= 1024;
const INPUT = '#header-search-input';

let open = false;
const els = () => {
  const input = document.querySelector(INPUT);
  const form = input ? input.closest('form') : null;
  return { input, form, panel: form ? form.querySelector('.search-suggest') : null, backdrop: document.getElementById('search-backdrop') };
};

function filter() {
  const { input, panel } = els();
  if (!input || !panel) return;
  const q = input.value.trim().toLowerCase().replace(/^#/, '');
  const links = [...panel.querySelectorAll('.ss-tags a')];
  let shown = 0;
  links.forEach((a) => {
    const hit = !q || (a.dataset.name || '').includes(q) || a.textContent.toLowerCase().includes(q);
    a.parentElement.hidden = !hit;
    if (hit) shown++;
  });
  const empty = panel.querySelector('.ss-empty');
  if (empty) empty.hidden = shown > 0 || !links.length;
}

function show() {
  const { input, panel, backdrop } = els();
  if (open || !input || !panel || !backdrop || !DESKTOP()) return;
  open = true;
  filter();
  panel.hidden = false;
  backdrop.hidden = false;
  input.setAttribute('aria-expanded', 'true');
  requestAnimationFrame(() => { if (open) document.body.classList.add('search-open'); });
}

function hide() {
  if (!open) return;
  open = false;
  const { input } = els();
  if (input) input.setAttribute('aria-expanded', 'false');
  document.body.classList.remove('search-open');
  setTimeout(() => {
    if (open) return;
    const { panel, backdrop } = els();
    if (panel) panel.hidden = true;
    if (backdrop) backdrop.hidden = true;
  }, 200);
}

export default {
  setup(app) {
    document.addEventListener('focusin', (e) => {
      if (e.target.matches && e.target.matches(INPUT)) show();
    });
    document.addEventListener('click', (e) => {
      if (e.target.closest && e.target.closest(INPUT)) show();
      if (e.target.closest && e.target.closest('.search-suggest a')) hide();
    });
    document.addEventListener('input', (e) => {
      if (e.target.matches && e.target.matches(INPUT)) { show(); filter(); }
    });
    document.addEventListener('focusout', (e) => {
      const { form } = els();
      if (form && form.contains(e.target) && !form.contains(e.relatedTarget)) hide();
    });
    document.addEventListener('mousedown', (e) => {
      if (open && e.target.id === 'search-backdrop') {
        e.preventDefault();
        const { input } = els();
        if (input) input.blur();
        hide();
      }
    });
    document.addEventListener('submit', (e) => { if (e.target.querySelector && e.target.querySelector(INPUT)) hide(); });
    document.addEventListener('keydown', (e) => {
      if (!open) return;
      const { input, panel } = els();
      if (e.key === 'Escape') { if (input) input.blur(); hide(); }
      // ↓ from the box jumps into the hashtags
      if (e.key === 'ArrowDown' && input && document.activeElement === input && panel) {
        const first = [...panel.querySelectorAll('.ss-tags a')].find((a) => !a.parentElement.hidden);
        if (first) { e.preventDefault(); first.focus(); }
      }
    });
    window.addEventListener('resize', () => { if (open && !DESKTOP()) hide(); });
    if (app && app.on) {
      app.on('navigate:start', hide);
      // the toolbar (and the panel) were re-rendered: make sure no stale "open" state remains
      app.on('navigate:end', () => { open = false; document.body.classList.remove('search-open'); const { backdrop } = els(); if (backdrop) backdrop.hidden = true; });
    }
  },
};
