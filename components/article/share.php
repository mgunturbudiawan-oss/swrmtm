<?php if (!defined('ABSPATH')) exit;
/**
 * Share buttons with real brand icons. Behaviour: assets/js/components/share.js
 * Props: post (WP_Post|int, default current)
 */
$post = $props['post'] ?? null;
$post = get_post($post);
$url = rawurlencode(get_permalink($post));
$title = rawurlencode(html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'));
$nets = array(
    'facebook' => array('Facebook', "https://www.facebook.com/sharer/sharer.php?u=$url",
        '<path d="M14 8h3V4h-3c-2.8 0-4.5 1.8-4.5 4.6V11H7v4h2.5v9h4v-9h3l.5-4h-3.5V8.8c0-.5.3-.8.5-.8Z"/>'),
    'x' => array('X', "https://twitter.com/intent/tweet?url=$url&text=$title",
        '<path d="M17.8 3h3.1l-6.8 7.8 8 10.2h-6.3l-4.9-6.4L5.3 21H2.2l7.3-8.3L1.8 3h6.4l4.4 5.9L17.8 3Zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5Z"/>'),
    'whatsapp' => array('WhatsApp', "https://wa.me/?text=$title%20$url",
        '<path d="M12 2a9.9 9.9 0 0 0-8.5 15l-1.4 5 5.1-1.3A9.9 9.9 0 1 0 12 2Zm0 18.1c-1.5 0-3-.4-4.3-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.1Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.1 5.1 0 0 0 1.1 2.7 11.7 11.7 0 0 0 4.5 4c1.7.7 2.3.8 3.2.7.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/>'),
    'telegram' => array('Telegram', "https://t.me/share/url?url=$url&text=$title",
        '<path d="M21.9 4.3 18.6 20c-.2 1.1-.9 1.4-1.8.9l-5-3.7-2.4 2.3c-.3.3-.5.5-1 .5l.4-5.1 9.3-8.4c.4-.4-.1-.6-.6-.2L6 13.5l-5-1.6c-1.1-.3-1.1-1.1.2-1.6L20.6 2.9c.9-.3 1.7.2 1.3 1.4Z"/>'),
    'linkedin' => array('LinkedIn', "https://www.linkedin.com/sharing/share-offsite/?url=$url",
        '<path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5ZM3 9.75h4V21H3V9.75Zm6.5 0h3.8v1.54h.06c.53-1 1.83-2.05 3.77-2.05 4.03 0 4.77 2.65 4.77 6.1V21h-4v-4.94c0-1.18-.02-2.7-1.64-2.7-1.65 0-1.9 1.29-1.9 2.62V21h-4V9.75Z"/>'),
);
echo '<div class="share" aria-label="Bagikan artikel">';
if (sm_opt('share_label')) echo '<span class="share-label">' . esc_html(sm_opt('share_label')) . '</span>';
foreach ($nets as $key => $n) {
    if (!sm_opt('share_' . $key)) continue;
    printf('<a class="share-btn share-%1$s" href="%2$s" target="_blank" rel="noopener nofollow" aria-label="Bagikan ke %3$s" title="Bagikan ke %3$s"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true">%4$s</svg></a>',
        esc_attr($key), esc_url($n[1]), esc_attr($n[0]), $n[2]);
}
if (sm_opt('share_copy')) printf('<button type="button" class="share-btn share-copy js-copy-link" data-url="%s" aria-label="Salin link" title="Salin link"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg><span class="copy-done">Tersalin!</span></button>',
    esc_attr(get_permalink($post)));
echo '</div>';
