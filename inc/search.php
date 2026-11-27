<?php
/**
 * Research-grade search: filters (kategori / periode / urut), highlighted terms, contextual snippets,
 * result facets (per category & per year), reading time and ready-to-paste citations.
 *
 * URL parameters: ?s=...&kategori=<slug>&periode=24j|7h|30h|1t&urut=relevan|terbaru|terlama
 */
if (!defined('ABSPATH')) exit;

function suaramaritim_search_periods() {
    return array('' => 'Semua waktu', '24j' => '24 jam terakhir', '7h' => '7 hari terakhir', '30h' => '30 hari terakhir', '1t' => '1 tahun terakhir');
}

function suaramaritim_search_sorts() {
    return array('relevan' => 'Paling relevan', 'terbaru' => 'Terbaru', 'terlama' => 'Terlama');
}

/** Current filter values, sanitized. */
function suaramaritim_search_filters() {
    $period = isset($_GET['periode']) ? sanitize_key(wp_unslash($_GET['periode'])) : '';
    $sort = isset($_GET['urut']) ? sanitize_key(wp_unslash($_GET['urut'])) : 'relevan';
    return array(
        'kategori' => isset($_GET['kategori']) ? sanitize_title(wp_unslash($_GET['kategori'])) : '',
        'periode' => array_key_exists($period, suaramaritim_search_periods()) ? $period : '',
        'urut' => array_key_exists($sort, suaramaritim_search_sorts()) ? $sort : 'relevan',
    );
}

/** date_query for a period key. */
function suaramaritim_search_date_query($period) {
    $after = array('24j' => '24 hours ago', '7h' => '7 days ago', '30h' => '30 days ago', '1t' => '1 year ago');
    return isset($after[$period]) ? array(array('after' => $after[$period], 'inclusive' => true)) : array();
}

/** Apply the filters to the main search query (news posts only). */
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !$q->is_search()) return;
    $f = suaramaritim_search_filters();
    $q->set('post_type', 'post');
    if ($f['kategori']) $q->set('category_name', $f['kategori']);
    if ($dq = suaramaritim_search_date_query($f['periode'])) $q->set('date_query', $dq);
    if ($f['urut'] === 'terbaru') { $q->set('orderby', 'date'); $q->set('order', 'DESC'); }
    if ($f['urut'] === 'terlama') { $q->set('orderby', 'date'); $q->set('order', 'ASC'); }
});

/** Search terms worth highlighting (2+ characters), longest first. */
function suaramaritim_search_terms() {
    $terms = array_filter(preg_split('/\s+/u', trim((string) get_search_query(false))), function ($t) {
        return mb_strlen($t) >= 2;
    });
    usort($terms, function ($a, $b) { return mb_strlen($b) - mb_strlen($a); });
    return array_values(array_unique($terms));
}

/** Escapes text and wraps search terms in <mark>. */
function suaramaritim_highlight($text, $terms = null) {
    $terms = $terms === null ? suaramaritim_search_terms() : $terms;
    $out = esc_html($text);
    if (!$terms) return $out;
    $pattern = '/(' . implode('|', array_map(function ($t) { return preg_quote(esc_html($t), '/'); }, $terms)) . ')/iu';
    return preg_replace($pattern, '<mark>$1</mark>', $out);
}

/** ~40-word snippet around the first matching term (falls back to the start of the article). */
function suaramaritim_search_snippet($post, $terms = null) {
    $terms = $terms === null ? suaramaritim_search_terms() : $terms;
    $post = get_post($post);
    $text = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(strip_shortcodes($post->post_content))));
    if ($text === '') $text = wp_strip_all_tags(get_the_excerpt($post));
    $words = preg_split('/\s+/u', $text);
    $start = 0;
    foreach ($words as $i => $w) {
        foreach ($terms as $t) {
            if (mb_stripos($w, $t) !== false) { $start = max(0, $i - 12); break 2; }
        }
    }
    $slice = array_slice($words, $start, 40);
    $snippet = implode(' ', $slice);
    return ($start > 0 ? '… ' : '') . $snippet . (($start + 40) < count($words) ? ' …' : '');
}

function suaramaritim_reading_time($post) {
    $words = str_word_count(wp_strip_all_tags(get_post_field('post_content', $post)));
    return max(1, (int) ceil($words / 200));
}

/** Citation in a common Indonesian reference style. */
function suaramaritim_citation($post) {
    $post = get_post($post);
    $site = get_bloginfo('name');
    return sprintf('%s. (%s). %s. Diakses %s, dari %s',
        $site,
        get_the_date('Y, j F', $post),
        html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'),
        wp_date('j F Y'),
        get_permalink($post)
    );
}

/**
 * Facets for the current search term and period (ignoring the category filter, so every category
 * keeps its count). Returns ['total' => n, 'cats' => [slug => [name, count]], 'years' => [year => count], 'tags' => [...]].
 */
function suaramaritim_search_facets() {
    static $facets = null;
    if ($facets !== null) return $facets;
    $f = suaramaritim_search_filters();
    $ids = get_posts(array(
        's' => get_search_query(false),
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => 1000,
        'fields' => 'ids',
        'date_query' => suaramaritim_search_date_query($f['periode']),
        'no_found_rows' => true,
        'suppress_filters' => false,
    ));
    $cats = array();
    $years = array();
    $tags = array();
    foreach ($ids as $id) {
        foreach (get_the_category($id) as $c) {
            if (!isset($cats[$c->slug])) $cats[$c->slug] = array('name' => $c->name, 'count' => 0);
            $cats[$c->slug]['count']++;
        }
        $y = get_the_date('Y', $id);
        $years[$y] = ($years[$y] ?? 0) + 1;
        foreach ((array) get_the_tags($id) as $t) {
            if (!$t) continue;
            if (!isset($tags[$t->term_id])) $tags[$t->term_id] = array('name' => $t->name, 'url' => get_tag_link($t), 'count' => 0);
            $tags[$t->term_id]['count']++;
        }
    }
    uasort($cats, function ($a, $b) { return $b['count'] - $a['count']; });
    krsort($years);
    uasort($tags, function ($a, $b) { return $b['count'] - $a['count']; });
    return $facets = array('total' => count($ids), 'cats' => $cats, 'years' => $years, 'tags' => array_slice($tags, 0, 12));
}

/** URL of the current search with some parameters changed (null removes one). */
function suaramaritim_search_url($changes = array()) {
    $f = suaramaritim_search_filters();
    $args = array('s' => get_search_query(false), 'kategori' => $f['kategori'], 'periode' => $f['periode'], 'urut' => $f['urut'] === 'relevan' ? '' : $f['urut']);
    foreach ($changes as $k => $v) $args[$k] = $v;
    return add_query_arg(array_filter($args, function ($v) { return $v !== '' && $v !== null; }), home_url('/'));
}
