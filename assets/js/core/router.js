/**
 * Client-side router (Next.js-style navigation for a server-rendered WordPress theme).
 *
 * - Intercepts same-site links and GET forms, fetches the next page's HTML in the background,
 *   swaps #sm-page, the <head> SEO tags, title and body classes — no full reload.
 * - Prefetches pages when a link is hovered/touched, so most navigations feel instant.
 * - Keeps back/forward and scroll positions, shows a progress bar, announces the new page
 *   to screen readers, re-runs scripts inside the new content (ads) and loads scripts/styles
 *   the new page needs but the current one doesn't have.
 * - Falls back to a normal page load whenever something is unexpected.
 */

const PAGE = '#sm-page';
const PREFETCH_TTL = 30000;
const PREFETCH_MAX = 20;
// Regions outside #sm-page that change per page.
const PERSISTENT_REGIONS = ['.mobile-nav', '.header-toolbar', '#wpadminbar'];
// Head tags that are page-specific (SEO).
const HEAD_SELECTORS = [
  'meta[name="description"]', 'meta[name="robots"]', 'link[rel="canonical"]',
  'meta[property^="og:"]', 'meta[name^="twitter:"]', 'meta[property^="article:"]',
  'script[type="application/ld+json"]', 'link[rel="alternate"][type="application/rss+xml"]',
];
// Body classes added at runtime that must survive a navigation.
const RUNTIME_BODY_CLASSES = ['has-sticky-ad'];

const cache = new Map();
let navId = 0;
let app = null;
let homeUrl = null;

/* ---------------- helpers ---------------- */

function isEligible(url, el) {
  if (!url || url.origin !== location.origin) return false;
  if (!url.pathname.startsWith(homeUrl.pathname)) return false;
  if (el) {
    if (el.target && el.target !== '_self') return false;
    if (el.hasAttribute('download') || el.dataset.noRouter !== undefined) return false;
    if ((el.getAttribute('rel') || '').includes('external')) return false;
  }
  const path = url.pathname;
  if (/\/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|wp-content|wp-includes|feed)(\/|$)/.test(path)) return false;
  if (/\.(?!php$|html?$)[a-z0-9]{2,5}$/i.test(path)) return false; // files: .xml .pdf .jpg …
  if (url.searchParams.has('preview') || url.searchParams.has('customize_changeset_uuid')) return false;
  if (/\/akun\/tulis(\/|$)/.test(path)) return false; // the article editor needs a full page load (TinyMCE, media library)
  return true;
}

function samePage(url) {
  return url.pathname === location.pathname && url.search === location.search;
}

function fetchPage(href) {
  const hit = cache.get(href);
  if (hit && Date.now() - hit.time < PREFETCH_TTL) return hit.promise;
  const promise = fetch(href, { credentials: 'same-origin', headers: { 'X-SM-Router': '1' } })
    .then((res) => {
      const type = res.headers.get('content-type') || '';
      if (!type.includes('text/html')) throw new Error('not html');
      return res.text().then((html) => ({ html, url: res.url || href }));
    });
  cache.set(href, { promise, time: Date.now() });
  if (cache.size > PREFETCH_MAX) cache.delete(cache.keys().next().value);
  promise.catch(() => cache.delete(href));
  return promise;
}

/* ---------------- progress bar ---------------- */

const progress = (() => {
  let bar = null;
  let timer = null;
  let value = 0;
  const el = () => {
    if (!bar) {
      bar = document.createElement('div');
      bar.className = 'sm-progress';
      bar.setAttribute('aria-hidden', 'true');
      document.body.appendChild(bar);
    }
    return bar;
  };
  return {
    start() {
      clearInterval(timer);
      value = 0.08;
      const b = el();
      b.classList.remove('is-done');
      b.style.transform = `scaleX(${value})`;
      b.classList.add('is-active');
      timer = setInterval(() => {
        value += (0.9 - value) * 0.08;
        b.style.transform = `scaleX(${value})`;
      }, 120);
    },
    done() {
      clearInterval(timer);
      const b = el();
      b.style.transform = 'scaleX(1)';
      b.classList.add('is-done');
      setTimeout(() => b.classList.remove('is-active', 'is-done'), 350);
    },
  };
})();

/* ---------------- swapping ---------------- */

function runScripts(container) {
  container.querySelectorAll('script').forEach((old) => {
    if (old.type && !/(java|ecma)script|module/i.test(old.type)) return; // JSON, templates …
    const s = document.createElement('script');
    Array.from(old.attributes).forEach((a) => s.setAttribute(a.name, a.value));
    s.text = old.text;
    old.replaceWith(s);
  });
}

function loadMissingAssets(doc) {
  const have = new Set(Array.from(document.querySelectorAll('script[src]')).map((s) => s.src.split('?')[0]));
  doc.querySelectorAll('script[src]').forEach((s) => {
    const src = s.getAttribute('src');
    const abs = new URL(src, location.href).href;
    if (have.has(abs.split('?')[0]) || s.closest(PAGE)) return;
    const n = document.createElement('script');
    Array.from(s.attributes).forEach((a) => n.setAttribute(a.name, a.value));
    document.body.appendChild(n);
  });
  const haveCss = new Set(Array.from(document.querySelectorAll('link[rel="stylesheet"]')).map((l) => l.href.split('?')[0]));
  doc.querySelectorAll('link[rel="stylesheet"]').forEach((l) => {
    const abs = new URL(l.getAttribute('href'), location.href).href;
    if (!haveCss.has(abs.split('?')[0])) document.head.appendChild(l.cloneNode(true));
  });
}

function swapHead(doc) {
  document.title = doc.title;
  HEAD_SELECTORS.forEach((sel) => {
    document.head.querySelectorAll(sel).forEach((n) => n.remove());
    doc.head.querySelectorAll(sel).forEach((n) => document.head.appendChild(n.cloneNode(true)));
  });
}

function swapBody(doc) {
  const keep = RUNTIME_BODY_CLASSES.filter((c) => document.body.classList.contains(c));
  document.body.className = doc.body.className;
  keep.forEach((c) => document.body.classList.add(c));

  PERSISTENT_REGIONS.forEach((sel) => {
    const cur = document.querySelector(sel);
    const next = doc.querySelector(sel);
    if (cur && next) cur.innerHTML = next.innerHTML;
  });
}

function announce(title) {
  const live = document.querySelector('.sr-announcer');
  if (live) live.textContent = title;
}

function scrollAfter(url, scrollY) {
  if (typeof scrollY === 'number') { window.scrollTo(0, scrollY); return; }
  if (url.hash) {
    const target = document.getElementById(decodeURIComponent(url.hash.slice(1)));
    if (target) { target.scrollIntoView(); return; }
  }
  window.scrollTo(0, 0);
}

/* ---------------- loading skeleton (components/layout/skeletons.php) ---------------- */

const SKELETON_DELAY = 150;

/** Which skeleton fits the target URL: home | article | list | page. */
function skeletonKind(url) {
  const rel = url.pathname.slice(homeUrl.pathname.length).replace(/^index\.php\/?/, '');
  if (url.searchParams.has('s') || url.searchParams.has('category_name') || url.searchParams.has('tag')) return 'list';
  if (url.searchParams.has('p')) return 'article';
  if (rel === '' || rel === '/') return 'home';
  if (/^\d{4}\/\d{2}\/\d{2}\/[^/]+/.test(rel)) return 'article';
  if (/^(category|tag|penulis|author)\/|^\d{4}(\/\d{2})?\/?(page\/\d+\/?)?$/.test(rel)) return 'list';
  return 'page';
}

function showSkeleton(url) {
  const tpl = document.getElementById(`sm-sk-${skeletonKind(url)}`);
  const page = document.querySelector(PAGE);
  if (!tpl || !page) return;
  app.unmountPage();
  page.querySelector('.main-content')?.replaceChildren(tpl.content.cloneNode(true));
  page.querySelectorAll('.markets-banner, .ticker, [data-ad-slot="header"]').forEach((el) => el.remove());
  page.setAttribute('aria-busy', 'true');
  window.scrollTo(0, 0);
}

/* ---------------- navigation ---------------- */

export async function navigate(href, { push = true, scrollY = null } = {}) {
  const url = new URL(href, location.href);
  const id = ++navId;
  app.emit('navigate:start', { url: url.href });
  progress.start();
  // Slow page? Show the skeleton of the target page type (not on back/forward: keeps scroll restore smooth).
  const skTimer = push ? setTimeout(() => { if (id === navId) showSkeleton(url); }, SKELETON_DELAY) : null;

  let result;
  try {
    result = await fetchPage(url.href.split('#')[0]);
  } catch (e) {
    location.assign(url.href);
    return;
  } finally {
    clearTimeout(skTimer);
  }
  if (id !== navId) return; // a newer navigation started meanwhile

  const doc = new DOMParser().parseFromString(result.html, 'text/html');
  const nextPage = doc.querySelector(PAGE);
  const curPage = document.querySelector(PAGE);
  if (!nextPage || !curPage) { location.assign(url.href); return; }
  // Tema diperbarui sejak halaman ini dibuka → muat penuh agar CSS/JS versi baru ikut terpakai.
  try {
    const nextCfg = JSON.parse((doc.getElementById('sm-config') || {}).textContent || '{}');
    if (nextCfg.version && app.config.version && nextCfg.version !== app.config.version) { location.assign(url.href); return; }
  } catch (e) { /* ignore */ }

  const finalUrl = new URL(result.url);
  finalUrl.hash = url.hash;

  app.unmountPage();
  swapHead(doc);
  swapBody(doc);
  curPage.innerHTML = nextPage.innerHTML;
  curPage.removeAttribute('aria-busy');
  runScripts(curPage);
  loadMissingAssets(doc);

  if (push) history.pushState({ smScroll: 0 }, '', finalUrl.href);
  scrollAfter(finalUrl, scrollY);

  app.mountPage(curPage);
  curPage.focus({ preventScroll: true });
  announce(doc.title);
  progress.done();
  cache.delete(url.href.split('#')[0]); // pages change (comments, prices): don't reuse a visited copy

  app.emit('navigate:end', { url: finalUrl.href, title: doc.title });
  if (typeof window.gtag === 'function') {
    window.gtag('event', 'page_view', { page_location: finalUrl.href, page_title: doc.title });
  }
}

/* ---------------- listeners ---------------- */

function onClick(e) {
  if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
  const a = e.target.closest('a[href]');
  if (!a) return;
  const url = new URL(a.href, location.href);
  if (!isEligible(url, a)) return;
  if (samePage(url) && url.hash) return; // in-page anchor: let the browser scroll
  e.preventDefault();
  navigate(url.href);
}

function onSubmit(e) {
  if (e.defaultPrevented) return;
  const form = e.target;
  if ((form.method || 'get').toLowerCase() !== 'get' || form.target || form.dataset.noRouter !== undefined) return;
  const url = new URL(form.action || location.href, location.href);
  if (!isEligible(url, null)) return;
  e.preventDefault();
  const params = new URLSearchParams();
  new FormData(form).forEach((value, key) => {
    if (typeof value === 'string' && value !== '') params.append(key, value); // keep URLs clean
  });
  url.search = params.toString();
  navigate(url.href);
}

let hoverTimer = null;
function onHover(e) {
  const a = e.target.closest && e.target.closest('a[href]');
  if (!a) return;
  const url = new URL(a.href, location.href);
  if (!isEligible(url, a) || samePage(url)) return;
  const conn = navigator.connection;
  if (conn && (conn.saveData || /2g/.test(conn.effectiveType || ''))) return;
  clearTimeout(hoverTimer);
  hoverTimer = setTimeout(() => fetchPage(url.href.split('#')[0]).catch(() => {}), e.type === 'touchstart' ? 0 : 65);
}

function onPopState(e) {
  const y = e.state && typeof e.state.smScroll === 'number' ? e.state.smScroll : 0;
  navigate(location.href, { push: false, scrollY: y });
}

export function startRouter(theApp, config) {
  app = theApp;
  homeUrl = new URL(config.home || '/', location.href);
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  history.replaceState(Object.assign({}, history.state, { smScroll: window.scrollY }), '');
  document.addEventListener('click', onClick);
  document.addEventListener('submit', onSubmit);
  document.addEventListener('mouseover', onHover, { passive: true });
  document.addEventListener('touchstart', onHover, { passive: true });
  window.addEventListener('popstate', onPopState);
  // keep the current entry's scroll position up to date, for back/forward
  let t = null;
  window.addEventListener('scroll', () => {
    clearTimeout(t);
    t = setTimeout(() => history.replaceState(Object.assign({}, history.state, { smScroll: window.scrollY }), ''), 120);
  }, { passive: true });
}
