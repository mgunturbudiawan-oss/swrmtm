<?php
/**
 * XML sitemaps.
 *
 *   /sitemap.xml               index of every sitemap below
 *   /sitemap-posts-{n}.xml     news articles (1,000 per file) with lastmod + featured image
 *   /sitemap-pages.xml         homepage + static pages
 *   /sitemap-categories.xml    categories with articles
 *   /sitemap-tags.xml          tags with articles
 *   /sitemap-news.xml          Google News sitemap: articles from the last 48 hours (max 1,000)
 *   /news-sitemap.xml          alias of /sitemap-news.xml (older URL)
 *
 * Served before WordPress runs its main query (no rewrite rules needed), cached and
 * invalidated whenever content changes. WordPress' own /wp-sitemap.xml redirects here.
 */
if (!defined('ABSPATH')) exit;

const SUARAMARITIM_SITEMAP_PER_FILE = 1000;
const SUARAMARITIM_SITEMAP_TTL = 6 * HOUR_IN_SECONDS;
const SUARAMARITIM_NEWS_TTL = 5 * MINUTE_IN_SECONDS;

function suaramaritim_sitemap_enabled() {
    return (bool) sm_opt('sitemap_enable');
}

/** URL of one of our sitemap files. */
function suaramaritim_sitemap_url($name) {
    return home_url('/' . $name);
}

/** Requested sitemap name relative to the site root (handles /index.php/ permalinks), or ''. */
function suaramaritim_sitemap_request() {
    if (empty($_SERVER['REQUEST_URI'])) return '';
    $path = (string) wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH);
    $base = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    $path = preg_replace('#^/index\.php#', '', $path);
    $path = ltrim($path, '/');
    return preg_match('#^(sitemap(?:-[a-z]+(?:-\d+)?)?\.xml|news-sitemap\.xml|wp-sitemap\.xml)$#', $path) ? $path : '';
}

/* ---------- caching ---------- */

function suaramaritim_sitemap_cache_key($name) {
    return 'sm_sitemap_' . md5($name . '|' . (int) get_option('suaramaritim_sitemap_version', 1));
}

/** Any content change makes every cached sitemap stale. */
function suaramaritim_sitemap_bump() {
    update_option('suaramaritim_sitemap_version', (int) get_option('suaramaritim_sitemap_version', 1) + 1, false);
}
add_action('save_post', function ($post_id, $post) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) return;
    if (in_array($post->post_type, array('post', 'page'), true)) suaramaritim_sitemap_bump();
}, 10, 2);
add_action('deleted_post', 'suaramaritim_sitemap_bump');
add_action('transition_post_status', function ($new, $old) { if ($new !== $old) suaramaritim_sitemap_bump(); }, 10, 2);
foreach (array('created_term', 'edited_term', 'delete_term') as $hook) add_action($hook, 'suaramaritim_sitemap_bump');

/* ---------- builders ---------- */

function suaramaritim_sitemap_header() {
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
}

function suaramaritim_sitemap_date($gmt) {
    return mysql2date('Y-m-d\TH:i:s+00:00', $gmt, false);
}

function suaramaritim_sitemap_post_count() {
    return (int) wp_count_posts('post')->publish;
}

function suaramaritim_sitemap_build_index() {
    $out = suaramaritim_sitemap_header() . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    $add = function ($name, $lastmod = '') use (&$out) {
        $out .= "  <sitemap>\n    <loc>" . esc_url(suaramaritim_sitemap_url($name)) . "</loc>\n";
        if ($lastmod) $out .= '    <lastmod>' . esc_html($lastmod) . "</lastmod>\n";
        $out .= "  </sitemap>\n";
    };
    $latest = get_lastpostmodified('GMT', 'post');
    $add('sitemap-news.xml', $latest ? suaramaritim_sitemap_date($latest) : '');
    $files = max(1, (int) ceil(suaramaritim_sitemap_post_count() / SUARAMARITIM_SITEMAP_PER_FILE));
    for ($i = 1; $i <= $files; $i++) $add('sitemap-posts-' . $i . '.xml', $i === 1 && $latest ? suaramaritim_sitemap_date($latest) : '');
    $pages = get_lastpostmodified('GMT', 'page');
    $add('sitemap-pages.xml', $pages ? suaramaritim_sitemap_date($pages) : '');
    $add('sitemap-categories.xml');
    // Tag archives are noindex (inc/seo.php), so they are not listed; /sitemap-tags.xml still answers if requested.
    return $out . '</sitemapindex>';
}

function suaramaritim_sitemap_urlset($images = false, $news = false) {
    return suaramaritim_sitemap_header() . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'
        . ($news ? ' xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"' : '')
        . ($images ? ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"' : '') . ">\n";
}

function suaramaritim_sitemap_image($post) {
    if (!has_post_thumbnail($post)) return '';
    $src = get_the_post_thumbnail_url($post, 'full');
    return $src ? '    <image:image><image:loc>' . esc_url($src) . "</image:loc></image:image>\n" : '';
}

function suaramaritim_sitemap_build_posts($page) {
    $posts = get_posts(array(
        'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => SUARAMARITIM_SITEMAP_PER_FILE, 'paged' => max(1, $page),
        'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true,
        'update_post_term_cache' => false,
    ));
    if (!$posts && $page > 1) return null;
    $out = suaramaritim_sitemap_urlset(true);
    foreach ($posts as $post) {
        $out .= "  <url>\n    <loc>" . esc_url(get_permalink($post)) . "</loc>\n"
            . '    <lastmod>' . esc_html(suaramaritim_sitemap_date($post->post_modified_gmt)) . "</lastmod>\n"
            . suaramaritim_sitemap_image($post)
            . "  </url>\n";
    }
    return $out . '</urlset>';
}

function suaramaritim_sitemap_build_pages() {
    $out = suaramaritim_sitemap_urlset();
    $latest = get_lastpostmodified('GMT');
    $out .= "  <url>\n    <loc>" . esc_url(home_url('/')) . "</loc>\n" . ($latest ? '    <lastmod>' . esc_html(suaramaritim_sitemap_date($latest)) . "</lastmod>\n" : '') . "  </url>\n";
    $pages = get_posts(array('post_type' => 'page', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 500, 'orderby' => 'menu_order title', 'order' => 'ASC', 'no_found_rows' => true));
    $front = (int) get_option('page_on_front');
    foreach ($pages as $page) {
        if ($page->ID === $front) continue;
        $out .= "  <url>\n    <loc>" . esc_url(get_permalink($page)) . "</loc>\n"
            . '    <lastmod>' . esc_html(suaramaritim_sitemap_date($page->post_modified_gmt)) . "</lastmod>\n  </url>\n";
    }
    return $out . '</urlset>';
}

function suaramaritim_sitemap_build_terms($taxonomy) {
    $terms = get_terms(array('taxonomy' => $taxonomy, 'hide_empty' => true, 'number' => 2000));
    if (is_wp_error($terms)) $terms = array();
    $out = suaramaritim_sitemap_urlset();
    foreach ($terms as $term) {
        $link = get_term_link($term);
        if (!is_wp_error($link)) $out .= "  <url>\n    <loc>" . esc_url($link) . "</loc>\n  </url>\n";
    }
    return $out . '</urlset>';
}

function suaramaritim_sitemap_build_news() {
    $posts = get_posts(array(
        'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => 1000, 'no_found_rows' => true,
        'date_query' => array(array('after' => '48 hours ago', 'column' => 'post_date_gmt')),
    ));
    $name = sm_opt('news_publication_name') ?: get_bloginfo('name');
    $lang = strtolower(substr(get_bloginfo('language'), 0, 2)) ?: 'id';
    $out = suaramaritim_sitemap_urlset(true, true);
    foreach ($posts as $post) {
        $out .= "  <url>\n    <loc>" . esc_url(get_permalink($post)) . "</loc>\n"
            . "    <news:news>\n      <news:publication>\n"
            . '        <news:name>' . esc_html($name) . "</news:name>\n"
            . '        <news:language>' . esc_html($lang) . "</news:language>\n"
            . "      </news:publication>\n"
            . '      <news:publication_date>' . esc_html(get_post_time('c', true, $post)) . "</news:publication_date>\n"
            . '      <news:title>' . esc_html(html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8')) . "</news:title>\n"
            . "    </news:news>\n"
            . suaramaritim_sitemap_image($post)
            . "  </url>\n";
    }
    return $out . '</urlset>';
}

/** Returns [body, content-type] for a sitemap name, or null when it doesn't exist. */
function suaramaritim_sitemap_render($name) {
    $is_news = in_array($name, array('sitemap-news.xml', 'news-sitemap.xml'), true);
    $key = suaramaritim_sitemap_cache_key($is_news ? 'sitemap-news.xml' : $name);
    $body = get_transient($key);
    if ($body === false) {
        if ($name === 'sitemap.xml') $body = suaramaritim_sitemap_build_index();
        elseif ($is_news) $body = suaramaritim_sitemap_build_news();
        elseif ($name === 'sitemap-pages.xml') $body = suaramaritim_sitemap_build_pages();
        elseif ($name === 'sitemap-categories.xml') $body = suaramaritim_sitemap_build_terms('category');
        elseif ($name === 'sitemap-tags.xml') $body = suaramaritim_sitemap_build_terms('post_tag');
        elseif (preg_match('/^sitemap-posts-(\d+)\.xml$/', $name, $m)) $body = suaramaritim_sitemap_build_posts((int) $m[1]);
        else $body = null;
        if ($body === null) return null;
        set_transient($key, $body, $is_news ? SUARAMARITIM_NEWS_TTL : SUARAMARITIM_SITEMAP_TTL);
    }
    return array($body, 'application/xml');
}

/* ---------- serving ---------- */

add_action('wp_loaded', function () {
    if (is_admin() || !suaramaritim_sitemap_enabled()) return;
    $name = suaramaritim_sitemap_request();
    if ($name === '') return;

    if ($name === 'wp-sitemap.xml') { // WordPress core sitemap → ours
        wp_safe_redirect(suaramaritim_sitemap_url('sitemap.xml'), 301);
        exit;
    }
    $result = suaramaritim_sitemap_render($name);
    if (!$result) return; // unknown file: let WordPress show its 404

    if (function_exists('suaramaritim_rate_limit') && !suaramaritim_rate_limit('sitemap', 60, MINUTE_IN_SECONDS)) {
        suaramaritim_too_many_requests();
    }
    status_header(200);
    header('Content-Type: ' . $result[1] . '; charset=UTF-8');
    header('X-Robots-Tag: noindex, follow');
    header('Cache-Control: public, max-age=' . (strpos($name, 'news') !== false ? 300 : 3600));
    echo $result[0]; // phpcs:ignore -- built from escaped values above
    exit;
}, 0);

// Our sitemaps replace WordPress' core ones.
add_filter('wp_sitemaps_enabled', function ($enabled) { return suaramaritim_sitemap_enabled() ? false : $enabled; });

/** Advertise the sitemaps in robots.txt. */
add_filter('robots_txt', function ($output, $public) {
    if (!$public || !suaramaritim_sitemap_enabled()) return $output;
    return rtrim($output) . "\n\nSitemap: " . suaramaritim_sitemap_url('sitemap.xml') . "\nSitemap: " . suaramaritim_sitemap_url('sitemap-news.xml') . "\n";
}, 10, 2);
