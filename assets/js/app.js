/**
 * SuaraMaritim — JavaScript app entry.
 *
 * Pages are rendered by PHP from components (components/{group}/{name}.php — good for SEO and
 * Google News). Each component's root carries data-component="{group}/{name}". This app then:
 *   1. hydrates the page: every component is registered, and the ones with behaviour get their
 *      module assets/js/components/{group}/{name}.js imported on demand (code splitting),
 *   2. starts the client-side router, which swaps pages without a reload, cleans up the
 *      components that left and hydrates the new ones.
 *
 * Add behaviour to a component: create assets/js/components/{group}/{name}.js with the same
 * path as the PHP component (see core/registry.js for the module format). Nothing to register.
 *
 * Debug in the console: SuaraMaritim.components()
 */

// Same version string as the module URL (?ver=…), so every file is cache-busted with the theme.
const VERSION = new URL(import.meta.url).searchParams.get('ver') || '';
const PAGE = '#sm-page';
// Regions outside #sm-page that the router re-renders on navigation (keep in sync with core/router.js).
const SWAPPED = [PAGE, '.mobile-nav', '.header-toolbar'];

function createApp(utils) {
  const listeners = {};
  return {
    config: utils.config(),
    utils, // copyText, on, cleanupAll, session, revealImages
    /** Subscribe to app events: navigate:start, navigate:end. Returns an unsubscribe function. */
    on(event, fn) {
      (listeners[event] = listeners[event] || []).push(fn);
      return () => { listeners[event] = (listeners[event] || []).filter((f) => f !== fn); };
    },
    emit(event, detail) {
      (listeners[event] || []).forEach((fn) => { try { fn(detail); } catch (e) { console.error(e); } });
      document.dispatchEvent(new CustomEvent(`sm:${event}`, { detail }));
    },
  };
}

async function boot() {
  const v = VERSION ? `?ver=${VERSION}` : '';
  const [registry, router, utils, shell] = await Promise.all([
    import(`./core/registry.js${v}`), import(`./core/router.js${v}`), import(`./core/utils.js${v}`), import(`./core/shell.js${v}`),
  ]);

  const app = createApp(utils);
  registry.configure(app.config, VERSION);
  /** Hydrate components added to the page later (e.g. "Muat lebih banyak"). */
  app.hydrate = (root) => registry.hydrate(root, app);
  // used by the router around each page swap
  app.unmountPage = () => registry.dehydrate(SWAPPED.map((s) => document.querySelector(s)));
  app.mountPage = (root) => { shell.pageReady(root, app); return registry.hydrate(document, app); };
  app.components = registry.list;
  window.SuaraMaritim = app; // debugging / third-party hooks

  const page = document.querySelector(PAGE);
  shell.pageReady(page || document, app);
  await registry.hydrate(document, app);

  if (app.config.router && page) router.startRouter(app, app.config);
  document.documentElement.classList.add('app-ready');
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
