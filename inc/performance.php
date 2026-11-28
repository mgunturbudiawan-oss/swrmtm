<?php if (!defined('ABSPATH')) exit;
/**
 * Speed: cache the homepage data, drop unused WordPress front-end extras, warm up the connection to Google Fonts.
 * The loading skeleton (inline head script + assets/js/core/shell.js) is not touched.
 */

/* ---- Homepage data cache ---- */

const SM_HOME_CACHE_KEY = 'sm_home_data_v1';
const SM_HOME_CACHE_TTL = 120; // seconds; also cleared at once whenever content or theme settings change

/** Cached sm_home_data(): the homepage runs ~8 queries, so build it once per TTL instead of on every visit. */
function sm_home_data_cached() {
    if (is_customize_preview() || is_user_logged_in()) return sm_home_data();
    $data = get_transient(SM_HOME_CACHE_KEY);
    if (is_array($data) && isset($data['lead'])) return $data;
    $data = sm_home_data();
    set_transient(SM_HOME_CACHE_KEY, $data, SM_HOME_CACHE_TTL);
    return $data;
}

function sm_home_cache_clear() { delete_transient(SM_HOME_CACHE_KEY); }
add_action('save_post_post', 'sm_home_cache_clear');
add_action('deleted_post', 'sm_home_cache_clear');
add_action('trashed_post', 'sm_home_cache_clear');
add_action('transition_post_status', 'sm_home_cache_clear');
add_action('edited_category', 'sm_home_cache_clear');
add_action('customize_save_after', 'sm_home_cache_clear');

/* ---- Thumbnails of a query in one query instead of one per story ---- */

add_action('the_posts', function ($posts, $q) {
    if ($posts && !is_admin()) update_post_thumbnail_cache($q);
    return $posts;
}, 10, 2);

/* ---- Less to download ---- */

add_action('init', function () {
    // Emoji script + styles: modern browsers render emoji natively.
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    add_filter('emoji_svg_url', '__return_false');
    // Extra <head> links that nothing reads.
    remove_action('wp_head', 'wlwmanifest_link');
    remove_action('wp_head', 'wp_shortlink_wp_head');
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
});

// Gutenberg block styles are only needed where post content (blocks) is shown.
add_action('wp_enqueue_scripts', function () {
    if (is_singular() || is_admin()) return;
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');
}, 100);

// Connect to Google Fonts early (the stylesheet itself stays render-blocking so text never jumps).
add_filter('wp_resource_hints', function ($urls, $relation) {
    if ($relation === 'preconnect') {
        $urls[] = 'https://fonts.googleapis.com';
        $urls[] = array('href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous');
    }
    return $urls;
}, 10, 2);
