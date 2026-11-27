/**
 * Layout-level behaviour that isn't tied to one component (comparable to a root layout):
 * the first-visit skeleton and the image shimmer → fade-in on every page.
 *
 * On the first visit of a browser session the page shows a skeleton (classes set by an
 * inline <head> script) for at least config.skeletonMin ms.
 */
let firstLoadHandled = false;

function finishFirstLoad(app) {
  const html = document.documentElement;
  if (!html.classList.contains('is-first-load')) return;
  const started = Date.now();
  let finished = false;
  const finish = () => {
    if (finished) return;
    finished = true;
    const min = app.config.skeletonMin >= 0 ? app.config.skeletonMin : 600;
    setTimeout(() => {
      app.utils.session.set('sm_seen', '1');
      html.classList.remove('skeleton-preview', 'is-first-load');
      html.classList.add('skeleton-done');
      app.utils.revealImages(document);
    }, Math.max(0, min - (Date.now() - started)));
  };
  if (document.readyState === 'complete') finish();
  else window.addEventListener('load', finish, { once: true });
  setTimeout(finish, 3000);
}

/** Called on boot and after every navigation with the new page root. */
export function pageReady(root, app) {
  if (!firstLoadHandled) {
    firstLoadHandled = true;
    finishFirstLoad(app);
  }
  app.utils.revealImages(root);
}
