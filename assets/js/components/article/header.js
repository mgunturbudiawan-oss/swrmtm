/**
 * Article heading: records one read of this story for the staff dashboard statistics
 * (inc/analytics.php) with where the reader came from. After a client-side navigation the
 * "referrer" is the previous page of this site.
 */
let previous = null;

export default {
  mount(header, app) {
    const id = header.dataset.postId;
    const ref = previous === null ? document.referrer : previous;
    previous = location.href;
    if (!id || !app.config.ajaxUrl || app.config.loggedInStaff) return;
    const body = new FormData();
    body.append('action', 'sm_view');
    body.append('post_id', id);
    body.append('ref', ref || '');
    body.append('utm', new URLSearchParams(location.search).get('utm_source') || '');
    if (navigator.sendBeacon) navigator.sendBeacon(app.config.ajaxUrl, body);
    else fetch(app.config.ajaxUrl, { method: 'POST', body, credentials: 'same-origin', keepalive: true }).catch(() => {});
  },
};