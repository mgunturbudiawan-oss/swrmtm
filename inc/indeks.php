<?php if (!defined('ABSPATH')) exit;
/**
 * Index Berita — the "posts page" (Settings > Reading), a plain chronological list of every story:
 * grouped by date, one row per story (time · channel · title), filter by date (?tanggal=YYYY-MM-DD)
 * and channel (?kanal=slug), numbered pagination. Template: home.php; markup: components/indeks/*.
 */

const SM_INDEKS_PER_PAGE = 30;

/** Filters from the query string, validated. */
function sm_indeks_filters() {
    $tanggal = isset($_GET['tanggal']) ? sanitize_text_field(wp_unslash($_GET['tanggal'])) : '';
    $d = $tanggal ? date_create_from_format('!Y-m-d', $tanggal) : false;
    if (!$d || $d->format('Y-m-d') !== $tanggal) $tanggal = '';
    $kanal = isset($_GET['kanal']) ? sanitize_title(wp_unslash($_GET['kanal'])) : '';
    if ($kanal && !get_term_by('slug', $kanal, 'category')) $kanal = '';
    return array('tanggal' => $tanggal, 'kanal' => $kanal);
}

/** Apply the filters + page size to the main query of the Index Berita page. */
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !$q->is_home() || !get_option('page_for_posts')) return;
    $f = sm_indeks_filters();
    $q->set('posts_per_page', SM_INDEKS_PER_PAGE);
    $q->set('ignore_sticky_posts', true);
    $q->set('orderby', 'date');
    $q->set('order', 'DESC');
    if ($f['kanal']) $q->set('category_name', $f['kanal']);
    if ($f['tanggal']) {
        list($y, $m, $d) = array_map('intval', explode('-', $f['tanggal']));
        $q->set('date_query', array(array('year' => $y, 'monthnum' => $m, 'day' => $d)));
    }
});

/** Posts of the main query grouped by day: array( 'Sabtu, 28 November 2026' => array( array(time, cat, title, url), … ) ). */
function sm_indeks_groups() {
    $groups = array();
    while (have_posts()) {
        the_post();
        $cats = get_the_category();
        $cat = $cats ? $cats[0] : null;
        $key = wp_date('l, j F Y', get_post_time('U', true));
        $groups[$key][] = array(
            'time' => wp_date('H:i', get_post_time('U', true)),
            'cat' => $cat ? $cat->name : '',
            'cat_url' => $cat ? get_category_link($cat->term_id) : '',
            'title' => get_the_title(),
            'url' => get_permalink(),
        );
    }
    return $groups;
}
