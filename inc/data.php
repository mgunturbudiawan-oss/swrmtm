<?php
/**
 * Data loaders — the server-side "props" for each page, kept apart from the markup
 * (comparable to getServerSideProps in Next.js). Templates call these, then hand the
 * result to components.
 */
if (!defined('ABSPATH')) exit;

/** Items of a category by slug, or a slice of $fallback when the category is missing/empty. */
function sm_items_from_cat($slug, $n, $fallback = array(), $size = 'suaramaritim-card', $demo = true) {
    $term = $slug ? get_term_by('slug', $slug, 'category') : null;
    if ($term && $term->count) return suaramaritim_items(array('cat' => $term->term_id), $n, $size, $demo);
    return $fallback;
}

/** Category link by slug ('' when it doesn't exist). */
function sm_cat_url($slug) {
    $term = $slug ? get_term_by('slug', $slug, 'category') : null;
    return $term ? get_category_link($term->term_id) : '';
}

/** Everything the homepage shows. */
function sm_home_data() {
    $items = suaramaritim_items(array(), 30, 'suaramaritim-wide');
    $is_real = !empty($items[0]['id']);
    // $n items starting at $start, wrapping around when there are fewer posts
    $pick = function ($start, $n) use ($items) {
        $out = array();
        $total = count($items);
        for ($i = 0; $i < $n && $total; $i++) $out[] = $items[($start + $i) % $total];
        return $out;
    };

    $show_top = (bool) sm_opt('home_top_show');
    $feed_count = max(4, (int) sm_opt('home_latest_count'));
    $feed_start = $show_top ? 5 : 1; // 0: headline, 1–4: Top Stories
    $feed = $is_real ? array_slice($items, $feed_start, $feed_count) : $pick($feed_start, $feed_count);
    $next_offset = $feed_start + count($feed);
    // Index Berita: the "posts page" (Settings > Reading). get_permalink(0) would return the current post, so guard it.
    $posts_page = (int) get_option('page_for_posts');
    $posts_url = $posts_page ? get_permalink($posts_page) : home_url('/?post_type=post');

    // Second in-feed block: external aggregation OR a category of this site.
    $agg_items = array();
    $agg_block = null;
    if (sm_opt('home_agg_show')) {
        $src = sm_opt('home_agg_source') ?: 'agregasi';
        if ($src === 'agregasi') {
            $agg_items = function_exists('suaramaritim_agg_items') ? suaramaritim_agg_items() : array();
            if ($agg_items) { $s = suaramaritim_agg_settings(); $agg_block = array('from' => 'Dari', 'title' => sm_opt('home_agg_title') ?: $s['label'], 'url' => $s['url'], 'link' => 'Kunjungi', 'external' => true); }
        } else {
            $term = get_term_by('slug', $src, 'category');
            if ($term && $term->count) {
                $agg_items = suaramaritim_items(array('cat' => $term->term_id), 6, 'suaramaritim-card', false);
                $agg_block = array('from' => '', 'title' => sm_opt('home_agg_title') ?: $term->name, 'url' => get_category_link($term), 'link' => 'Lihat semua', 'external' => false);
            }
        }
    }

    return array(
        'lead' => $items[0],
        'popular' => sm_opt('home_popular_show') ? suaramaritim_items(array('orderby' => 'comment_count', 'order' => 'DESC'), max(3, (int) sm_opt('home_popular_count')), 'suaramaritim-thumb') : array(),
        'top' => $show_top ? array('main' => $pick(1, 1)[0], 'list' => $pick(2, 3), 'title' => sm_opt('home_top_title'), 'url' => $posts_url) : null,
        'latest' => array(
            'items' => $feed,
            'title' => sm_opt('home_latest_title'),
            'url' => $posts_url,
            'has_more' => sm_opt('home_loadmore_show') && $is_real && (int) wp_count_posts()->publish > $next_offset,
            'next_offset' => $next_offset,
            'ad_after' => max(1, (int) sm_opt('ad_home_infeed_after')),
            'tv' => array(
                'items' => sm_opt('home_tv_show') ? sm_items_from_cat(sm_opt('home_tv_cat'), 8, $pick(3, 4)) : array(),
                'title' => sm_opt('home_tv_title'),
                'url' => sm_cat_url(sm_opt('home_tv_cat')),
                'after' => max(1, (int) sm_opt('home_tv_after')),
            ),
            'agg' => array('items' => $agg_items, 'block' => $agg_block, 'after' => max(1, (int) sm_opt('home_agg_after'))),
            'foto' => array(
                'items' => sm_opt('home_foto_show') ? sm_items_from_cat(sm_opt('home_foto_cat'), 5, array(), 'suaramaritim-wide') : array(),
                'title' => sm_opt('home_foto_title'),
                'url' => sm_cat_url(sm_opt('home_foto_cat')),
                'after' => max(1, (int) sm_opt('home_foto_after')),
            ),
        ),
        'sidebar' => array(
            'market' => array(
                'items' => sm_opt('home_market_show') ? sm_items_from_cat(sm_opt('home_market_cat'), max(2, (int) sm_opt('home_market_count')), $pick(2, max(2, (int) sm_opt('home_market_count')))) : array(),
                'title' => sm_opt('home_market_title'),
            ),
            'opinion' => array(
                'items' => sm_opt('home_opinion_show') ? sm_items_from_cat(sm_opt('home_opinion_cat'), max(2, (int) sm_opt('home_opinion_count')), $pick(10, max(2, (int) sm_opt('home_opinion_count')))) : array(),
                'title' => sm_opt('home_opinion_title'),
                'url' => sm_cat_url(sm_opt('home_opinion_cat')),
            ),
        ),
    );
}

/** Sidebar on articles, archives and pages. */
function sm_sidebar_data() {
    $exclude = is_singular() ? array(get_the_ID()) : array();
    $term = (sm_opt('home_opinion_show') && sm_opt('home_opinion_cat')) ? get_term_by('slug', sm_opt('home_opinion_cat'), 'category') : null;
    return array(
        'popular' => sm_opt('home_popular_show') ? suaramaritim_items(array('orderby' => 'comment_count', 'order' => 'DESC', 'post__not_in' => $exclude), max(3, (int) sm_opt('home_popular_count'))) : array(),
        'opinion' => array(
            'items' => ($term && $term->count) ? suaramaritim_items(array('cat' => $term->term_id, 'post__not_in' => $exclude), max(2, (int) sm_opt('home_opinion_count')), 'suaramaritim-card', false) : array(),
            'title' => sm_opt('home_opinion_title'),
            'url' => $term ? get_category_link($term->term_id) : '',
        ),
    );
}

/** Article page: "Baca Juga" (same category) and "Berita Terkait", topped up with latest news. */
function sm_single_data() {
    $cats = get_the_category();
    $exclude = array(get_the_ID());
    $n_baca = sm_opt('bacajuga_show') ? max(1, (int) sm_opt('bacajuga_count')) : 0;
    $n_related = sm_opt('related_show') ? max(2, (int) sm_opt('related_count')) : 0;
    $need = $n_baca + $n_related;
    $pool = ($need && $cats) ? suaramaritim_items(array('cat' => $cats[0]->term_id, 'post__not_in' => $exclude), $need, 'suaramaritim-card', false) : array();
    if ($need && count($pool) < $need) {
        $more = suaramaritim_items(array('post__not_in' => array_merge($exclude, wp_list_pluck($pool, 'id'))), $need - count($pool), 'suaramaritim-card', false);
        $pool = array_merge($pool, $more);
    }
    return array(
        'cats' => $cats,
        'baca_juga' => array_slice($pool, 0, $n_baca),
        'related' => array_slice($pool, $n_baca, $n_related),
    );
}

/** Archive title + breadcrumb label for every archive type. */
function sm_archive_data() {
    if (is_search()) {
        $title = sprintf('Hasil pencarian: %s', get_search_query());
        $crumb = 'Pencarian';
    } elseif (is_category() || is_tag() || is_tax()) {
        $title = single_term_title('', false);
        $crumb = $title;
    } elseif (is_author()) {
        $title = sm_author_name(get_queried_object_id());
        $crumb = 'Penulis';
    } elseif (is_archive()) {
        $title = wp_strip_all_tags(get_the_archive_title());
        $crumb = $title;
    } elseif (is_home() && get_option('page_for_posts')) {
        $title = get_the_title(get_option('page_for_posts')); // "Index Berita" page
        $crumb = $title;
    } else {
        $title = 'Berita Terkini';
        $crumb = $title;
    }
    return array('title' => $title, 'crumb' => $crumb, 'paged' => max(1, (int) get_query_var('paged')));
}
