<?php
if (!defined('ABSPATH')) exit;

require_once get_template_directory() . '/inc/components.php';
require_once get_template_directory() . '/inc/data.php';

function suaramaritim_setup() {
    add_theme_support('title-tag');
    add_theme_support('automatic-feed-links');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
    add_theme_support('custom-logo', array('height' => 90, 'width' => 350, 'flex-height' => true, 'flex-width' => true));
    register_nav_menus(array(
        'primary' => __('Menu Utama', 'suaramaritim'),
        'footer' => __('Footer: Tentang Kami', 'suaramaritim'),
        'footer_help' => __('Footer: Bantuan', 'suaramaritim'),
    ));
    set_post_thumbnail_size(800, 450, true);
    add_image_size('suaramaritim-card', 560, 315, true);
    add_image_size('suaramaritim-wide', 1200, 675, true);
    add_image_size('suaramaritim-thumb', 240, 160, true);
}
add_action('after_setup_theme', 'suaramaritim_setup');

function suaramaritim_assets() {
    $ver = wp_get_theme()->get('Version');
    $uri = get_template_directory_uri();
    wp_enqueue_style('suaramaritim-fonts', 'https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800;900&family=PT+Serif:ital,wght@0,400;0,700;1,400&family=Saira+Condensed:wght@700;800&display=swap', array(), null);
    wp_enqueue_style('suaramaritim-main', $uri . '/assets/css/main.css', array('suaramaritim-fonts'), $ver);
    // JavaScript app (ES modules): assets/js/app.js loads the core, then each component's module on demand.
    wp_enqueue_script_module('suaramaritim-app', $uri . '/assets/js/app.js', array(), $ver);
}

/** Runtime config for the JS app, as JSON (modules can't use wp_localize_script). */
add_action('wp_head', function () {
    $config = array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('suaramaritim_load_more'),
        'home' => home_url('/'),
        'skeletonMin' => (int) sm_opt('skeleton_min_ms'),
        'router' => !is_customize_preview() && (bool) sm_opt('spa_navigation'),
        'version' => wp_get_theme()->get('Version'),
        'memberNonce' => wp_create_nonce('sm_member'),
        'loggedIn' => is_user_logged_in(),
        'loggedInStaff' => is_user_logged_in() && current_user_can('edit_posts'), // staff reads are not counted
        // components with a JS module; the runtime imports only those present on the page
        'components' => sm_js_components(),
    );
    echo '<script id="sm-config" type="application/json">' . wp_json_encode($config) . "</script>\n";
}, 1);
add_action('wp_enqueue_scripts', 'suaramaritim_assets');

function suaramaritim_excerpt_length($length) { return 22; }
add_filter('excerpt_length', 'suaramaritim_excerpt_length');

function suaramaritim_excerpt_more($more) { return '&hellip;'; }
add_filter('excerpt_more', 'suaramaritim_excerpt_more');


function suaramaritim_color_defaults() {
    return array(
        'suaramaritim_primary' => array('label' => 'Warna Biru', 'default' => '#005594', 'var' => '--primary'),
        'suaramaritim_primary_dark' => array('label' => 'Warna Navy (header)', 'default' => '#002f6c', 'var' => '--navy'),
        'suaramaritim_sky' => array('label' => 'Warna Biru Terang', 'default' => '#0089d0', 'var' => '--sky'),
        'suaramaritim_accent' => array('label' => 'Warna Aksen (kuning)', 'default' => '#fcb700', 'var' => '--yellow'),
    );
}

function suaramaritim_dynamic_css() {
    $css = '';
    foreach (suaramaritim_color_defaults() as $id => $field) {
        $value = sanitize_hex_color(get_theme_mod($id, $field['default'])) ?: $field['default'];
        $css .= $field['var'] . ':' . $value . ';';
    }
    echo '<style id="suaramaritim-colors">:root{' . esc_html($css) . '}</style>';
}
add_action('wp_head', 'suaramaritim_dynamic_css');

/* ---------- Helpers ---------- */

function suaramaritim_post_thumbnail($size = 'suaramaritim-card') {
    if (has_post_thumbnail()) {
        the_post_thumbnail($size);
    } else {
        $images = suaramaritim_demo_images();
        echo '<img src="' . esc_url($images[absint(get_the_ID()) % count($images)]) . '" alt="' . esc_attr(get_the_title()) . '" loading="lazy">';
    }
}

function suaramaritim_demo_images() {
    return array(
        'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?auto=format&fit=crop&w=1200&q=80',
        'https://images.unsplash.com/photo-1578575437130-527eed3abbec?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1534570122623-99e8378a9aa7?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1544551763-46a013bb70d5?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1518509562904-e7ef99cdcc86?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1494412574643-ff11b0a5c1c3?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1500375592092-40eb2168fd21?auto=format&fit=crop&w=900&q=80',
    );
}

/** Relative time like "3 jam lalu" for < 1 day, otherwise a full date. */
function suaramaritim_time($post_id) {
    $time = get_post_time('U', true, $post_id);
    $diff = time() - $time;
    if ($diff >= 0 && $diff < DAY_IN_SECONDS) {
        return sprintf('%s lalu', human_time_diff($time, time()));
    }
    return get_the_date('D, j M Y', $post_id);
}

/**
 * Returns a normalized list of items for the homepage.
 * Uses real posts when available, otherwise demo content so the layout stays complete.
 */
/** Term id of the "Infografis" category (0 when it doesn't exist). Its posts live in the home Infografis block only. */
function sm_infografis_term_id() {
    static $id = null;
    if ($id === null) { $t = get_term_by('slug', 'infografis', 'category'); $id = $t ? (int) $t->term_id : 0; }
    return $id;
}

function suaramaritim_items($args = array(), $count = 6, $size = 'suaramaritim-card', $demo = true) {
    // Lists of "news" (headline, Top Stories, feed, popular…) leave infographics out, unless a category is asked for explicitly.
    if (!isset($args['cat']) && !isset($args['category_name']) && ($ig = sm_infografis_term_id())) $args['category__not_in'] = array($ig);
    $query = new WP_Query(array_merge(array(
        'post_type' => 'post',
        // Explicit: in admin-ajax.php (load more) WordPress counts as admin and would otherwise include scheduled and draft posts.
        'post_status' => 'publish',
        'posts_per_page' => $count,
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
    ), $args));
    $items = array();
    foreach ($query->posts as $post) $items[] = suaramaritim_item_from_post($post, $size);
    if (!$items && $demo) return array_slice(suaramaritim_demo_items(), 0, $count);
    return $items;
}

/** Normalized item array for one post (shared by the homepage, archives and AJAX). */
function suaramaritim_item_from_post($post, $size = 'suaramaritim-card') {
    $post = get_post($post);
    $images = suaramaritim_demo_images();
    $cats = get_the_category($post->ID);
    return array(
        'id' => $post->ID,
        'title' => get_the_title($post),
        'url' => get_permalink($post),
        'img' => get_the_post_thumbnail_url($post->ID, $size) ?: $images[$post->ID % count($images)],
        'cat' => $cats ? $cats[0]->name : 'Berita',
        'cat_url' => $cats ? get_category_link($cats[0]->term_id) : home_url('/'),
        'time' => suaramaritim_time($post->ID),
        'iso' => get_post_time('c', false, $post),
        'author' => function_exists('sm_author_name') ? sm_author_name($post->post_author) : get_the_author_meta('display_name', $post->post_author), // public byline name, never the login
        'excerpt' => wp_trim_words(get_the_excerpt($post), 24),
        'duration' => (string) get_post_meta($post->ID, 'duration', true),
    );
}

/** One row of the "Berita Terkini" feed. Used by the homepage and the load-more AJAX handler. */
function suaramaritim_feed_item($it) {
    sm_component('cards/feed-item', array('item' => $it));
}

function suaramaritim_ajax_load_more() {
    check_ajax_referer('suaramaritim_load_more', 'nonce');
    $offset = isset($_POST['offset']) ? absint($_POST['offset']) : 0;
    $per = 6;
    // Ask for one extra post to know whether another page exists.
    $items = suaramaritim_items(array('offset' => $offset), $per + 1, 'suaramaritim-card', false);
    $has_more = count($items) > $per;
    ob_start();
    foreach (array_slice($items, 0, $per) as $it) suaramaritim_feed_item($it);
    wp_send_json_success(array(
        'html' => ob_get_clean(),
        'next' => $offset + min($per, count($items)),
        'hasMore' => $has_more,
    ));
}
add_action('wp_ajax_suaramaritim_load_more', 'suaramaritim_ajax_load_more');
add_action('wp_ajax_nopriv_suaramaritim_load_more', 'suaramaritim_ajax_load_more');

function suaramaritim_demo_items() {
    $titles = array(
        array('Indonesia Dorong Kemitraan Laut untuk Perkuat Ekonomi Biru', 'Ekonomi Biru'),
        array('Pelabuhan Berkelanjutan Jadi Kunci Efisiensi Logistik Nasional', 'Pelayaran'),
        array('Nelayan Pesisir Adopsi Teknologi Tangkap Ramah Lingkungan', 'Perikanan'),
        array('Inovasi Budidaya Laut Tingkatkan Daya Saing Pulau Kecil', 'Perikanan'),
        array('Festival Bahari Perkenalkan Kekayaan Budaya Kepulauan', 'Kepulauan'),
        array('Armada Modern Perkuat Distribusi Barang Antar-Pulau', 'Pelayaran'),
        array('Tarif Angkutan Laut Turun, Biaya Logistik Ikut Melandai', 'Pasar'),
        array('Ekspor Hasil Laut Kuartal III Tumbuh Dua Digit', 'Pasar'),
        array('Tol Laut Jangkau Lebih Banyak Wilayah Terluar', 'Kepulauan'),
        array('Investor Asing Lirik Proyek Pelabuhan Hijau di Timur Indonesia', 'Ekonomi Biru'),
        array('Harga Ikan Stabil Jelang Akhir Tahun', 'Pasar'),
        array('Galangan Kapal Lokal Raih Kontrak Kapal Patroli', 'Industri'),
        array('Konservasi Terumbu Karang Libatkan Komunitas Desa', 'Lingkungan'),
        array('Digitalisasi Pelabuhan Pangkas Waktu Bongkar Muat', 'Teknologi'),
        array('Wisata Bahari Dongkrak Pendapatan Daerah Pesisir', 'Kepulauan'),
        array('Regulasi Baru Penangkapan Ikan Terukur Mulai Berlaku', 'Kebijakan'),
    );
    $images = suaramaritim_demo_images();
    $items = array();
    foreach ($titles as $i => $t) {
        $items[] = array(
            'title' => $t[0],
            'url' => '#',
            'img' => $images[$i % count($images)],
            'cat' => $t[1],
            'cat_url' => '#',
            'time' => ($i + 1) * 12 . ' menit lalu',
            'iso' => wp_date('c', time() - ($i + 1) * 720),
            'author' => 'Redaksi',
            'duration' => sprintf('%d:%02d', 3 + $i % 9, ($i * 17) % 60),
            'excerpt' => 'Kolaborasi lintas sektor memperkuat pembangunan laut berkelanjutan dan kesejahteraan masyarakat pesisir Indonesia.',
        );
    }
    return $items;
}

/** Primary menu as a tree: [ ['title','url','children'=>[...]] ]. Falls back to a default structure. */
function suaramaritim_menu_tree() {
    $locations = get_nav_menu_locations();
    if (!empty($locations['primary']) && ($items = wp_get_nav_menu_items($locations['primary']))) {
        $tree = array();
        $children = array();
        foreach ($items as $item) {
            $node = array('title' => $item->title, 'url' => $item->url, 'children' => array());
            if ($item->menu_item_parent) $children[$item->menu_item_parent][] = $node;
            else $tree[$item->ID] = $node;
        }
        foreach ($children as $parent => $kids) if (isset($tree[$parent])) $tree[$parent]['children'] = $kids;
        return array_values($tree);
    }
    $c = 'sm_cat_href';
    return array(
        array('title' => 'Pasar', 'url' => $c('pasar'), 'children' => array(
            array('title' => 'Ringkasan Pasar', 'url' => $c('pasar')), array('title' => 'Saham Maritim', 'url' => $c('saham')),
            array('title' => 'Komoditas', 'url' => $c('komoditas')), array('title' => 'Mata Uang', 'url' => $c('mata-uang')))),
        array('title' => 'Berita', 'url' => $c('berita'), 'children' => array(
            array('title' => 'Terkini', 'url' => $c('berita')), array('title' => 'Ekonomi Biru', 'url' => $c('ekonomi-biru')),
            array('title' => 'Kebijakan', 'url' => $c('kebijakan')), array('title' => 'Teknologi', 'url' => $c('teknologi')),
            array('title' => 'Lingkungan', 'url' => $c('lingkungan')))),
        array('title' => 'Sektor', 'url' => $c('pelayaran'), 'children' => array(
            array('title' => 'Pelayaran', 'url' => $c('pelayaran')), array('title' => 'Pelabuhan', 'url' => $c('pelabuhan')),
            array('title' => 'Perikanan', 'url' => $c('perikanan')), array('title' => 'Galangan Kapal', 'url' => $c('industri')))),
        array('title' => 'Wilayah', 'url' => $c('kepulauan'), 'children' => array(
            array('title' => 'Sumatra', 'url' => $c('sumatra')), array('title' => 'Jawa & Bali', 'url' => $c('jawa-bali')),
            array('title' => 'Kalimantan & Sulawesi', 'url' => $c('kalimantan-sulawesi')), array('title' => 'Indonesia Timur', 'url' => $c('indonesia-timur')))),
        array('title' => 'Video', 'url' => $c('video'), 'children' => array(
            array('title' => 'Video Terbaru', 'url' => $c('video')), array('title' => 'Wawancara', 'url' => $c('wawancara')),
            array('title' => 'Analisis', 'url' => $c('analisis')))),
        array('title' => 'Foto', 'url' => $c('berita-foto'), 'children' => array()),
        array('title' => 'Opini', 'url' => $c('opini'), 'children' => array()),
        array('title' => 'Livestream', 'url' => get_theme_mod('suaramaritim_live_url', '#'), 'children' => array()),
        array('title' => 'Event', 'url' => $c('event'), 'children' => array()),
    );
}

/** Pretty archive URL of a category slug (/category/slug/), also when the category doesn't exist yet. */
function sm_cat_href($slug) {
    $term = get_term_by('slug', $slug, 'category');
    if ($term) return get_category_link($term->term_id);
    return home_url('/category/' . rawurlencode($slug) . '/');
}

function suaramaritim_social_icons() {
    return sm_render('ui/social-icons');
}

function suaramaritim_default_menu() {
    echo '<ul class="menu">';
    echo '<li><a href="' . esc_url(home_url('/')) . '">Beranda</a></li>';
    echo '<li><a href="' . esc_url(sm_cat_href('berita')) . '">Berita</a></li>';
    echo '<li><a href="' . esc_url(sm_cat_href('pasar')) . '">Pasar</a></li>';
    echo '<li><a href="' . esc_url(sm_cat_href('pelayaran')) . '">Pelayaran</a></li>';
    echo '<li><a href="' . esc_url(sm_cat_href('perikanan')) . '">Perikanan</a></li>';
    echo '<li><a href="' . esc_url(sm_cat_href('ekonomi-biru')) . '">Ekonomi Biru</a></li>';
    echo '<li><a href="' . esc_url(sm_cat_href('kepulauan')) . '">Kepulauan</a></li>';
    echo '<li><a href="' . esc_url(sm_cat_href('berita-foto')) . '">Foto</a></li>';
    echo '<li><a href="' . esc_url(sm_cat_href('video')) . '">Video</a></li>';
    echo '</ul>';
}

/** Fallback for the "Tentang Kami" footer column. */
function suaramaritim_default_footer_menu() {
    suaramaritim_footer_links(array(
        array('Tentang Kami', '/tentang-kami'),
        array('Redaksi', '/redaksi'),
        array('Pedoman Media Siber', '/pedoman-media-siber'),
        array('Karier', '/karier'),
        array('Kontak', '/kontak'),
    ));
}

/** Fallback for the "Bantuan" footer column. */
function suaramaritim_default_help_menu() {
    suaramaritim_footer_links(array(
        array('Kebijakan Privasi', get_privacy_policy_url() ?: '/kebijakan-privasi'),
        array('Syarat & Ketentuan', '/syarat-ketentuan'),
        array('Kirim Informasi', '/kirim-informasi'),
        array('Beriklan', '/beriklan'),
        array('Hubungi Kami', '/kontak'),
    ));
}

function suaramaritim_footer_links($links) {
    echo '<ul class="footer-links">';
    foreach ($links as $l) {
        $url = strpos($l[1], 'http') === 0 ? $l[1] : sm_page_url($l[1]);
        echo '<li><a href="' . esc_url($url) . '">' . esc_html($l[0]) . '</a></li>';
    }
    echo '</ul>';
}

require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/aggregator.php';
require_once get_template_directory() . '/inc/markets.php';

/** True when a menu URL points at the page being viewed (handles pretty and ?category_name= links). */
function suaramaritim_menu_is_current($url) {
    $url = strtok((string) $url, '#');
    if (!$url) return false;
    $here = untrailingslashit(home_url(add_query_arg(array())));
    if (untrailingslashit($url) === $here) return true;
    if (is_front_page()) return untrailingslashit($url) === untrailingslashit(home_url('/'));
    if (is_category() || is_tag()) {
        $term = get_queried_object();
        $link = get_term_link($term);
        if (!is_wp_error($link) && untrailingslashit($url) === untrailingslashit($link)) return true;
        parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $q);
        if (is_category() && !empty($q['category_name']) && $q['category_name'] === $term->slug) return true;
        if (is_tag() && !empty($q['tag']) && $q['tag'] === $term->slug) return true;
    }
    return false;
}

/** Share buttons with real brand icons (used on single posts). */
function suaramaritim_share_buttons($post = null) {
    sm_component('article/share', array('post' => $post));
}

/**
 * Inserts a "Baca Juga" box (list of related links in a thin border) into the middle of the article.
 * It goes after the middle paragraph, never before the 2nd one; short articles get it at the end.
 */
function suaramaritim_insert_baca_juga($content, $items) {
    if (!$items) return $content;
    $box = sm_render('article/baca-juga', array('items' => $items));

    $parts = preg_split('#(</p>)#i', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
    $paragraphs = intdiv(count($parts), 2); // each paragraph = text + "</p>"
    if ($paragraphs < 3) return $content . $box;

    $after = max(2, (int) floor($paragraphs / 2));
    $out = '';
    $seen = 0;
    foreach ($parts as $part) {
        $out .= $part;
        if (strcasecmp($part, '</p>') === 0 && ++$seen === $after) $out .= $box;
    }
    return $out;
}

/** Threaded comment replies need WordPress' comment-reply script on single posts. */
add_action('wp_enqueue_scripts', function () {
    if (is_singular() && comments_open() && get_option('thread_comments')) wp_enqueue_script('comment-reply');
});
require_once get_template_directory() . '/inc/options.php';

/** Inserts $html after paragraph number $after (1-based). Short articles get it at the end. */
function suaramaritim_insert_after_paragraph($content, $html, $after) {
    if ($html === '') return $content;
    $parts = preg_split('#(</p>)#i', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (intdiv(count($parts), 2) <= max(1, $after)) return $content . $html;
    $out = '';
    $seen = 0;
    foreach ($parts as $part) {
        $out .= $part;
        if (strcasecmp($part, '</p>') === 0 && ++$seen === $after) $out .= $html;
    }
    return $out;
}

/** Body classes for options that change behaviour in CSS/JS. */
add_filter('body_class', function ($classes) {
    if (!sm_opt('sticky_sidebar')) $classes[] = 'no-sticky-sidebar';
    return $classes;
});

/** Logo in a .logo-box (markup: components/ui/logo-box.php). */
function suaramaritim_logo_img($url, $class, $height) {
    return sm_render('ui/logo-box', array('url' => $url, 'class' => $class, 'height' => $height));
}
/**
 * Site logo. $context 'header' prints the desktop + mobile versions (CSS shows the right one),
 * 'footer' prints the footer/desktop version. Falls back to the WordPress logo, then the site name.
 */
function suaramaritim_logo($context = 'header') {
    sm_component('ui/logo', array('context' => $context));
}
require_once get_template_directory() . '/inc/search.php';
require_once get_template_directory() . '/inc/security.php';
require_once get_template_directory() . '/inc/sitemap.php';
require_once get_template_directory() . '/inc/members.php';
require_once get_template_directory() . '/inc/members-email.php';
require_once get_template_directory() . '/inc/members-admin.php';
require_once get_template_directory() . '/inc/pages.php';
require_once get_template_directory() . '/inc/authors.php';
require_once get_template_directory() . '/inc/search-suggest.php';
require_once get_template_directory() . '/inc/newsroom.php';
require_once get_template_directory() . '/inc/analytics.php';
require_once get_template_directory() . '/inc/geo.php';
require_once get_template_directory() . '/inc/staff.php';
require_once get_template_directory() . '/inc/two-factor.php';
require_once get_template_directory() . '/inc/webp.php';
require_once get_template_directory() . '/inc/favicon.php';
require_once get_template_directory() . '/inc/indeks.php';
require_once get_template_directory() . '/inc/updater.php';
require_once get_template_directory() . '/inc/performance.php';
require_once get_template_directory() . '/inc/photos.php';
require_once get_template_directory() . '/inc/demo.php';
