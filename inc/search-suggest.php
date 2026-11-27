<?php
/**
 * Saran pencarian di header desktop: "Hashtag populer".
 *
 * Otomatis diambil dari tag yang paling sering dipakai berita 30 hari terakhir
 * (ditambah tag terpopuler sepanjang waktu bila kurang), atau diisi manual di
 * Pengaturan Tema → Header & Menu.
 */
if (!defined('ABSPATH')) exit;

/** Tag populer: array of ['name', 'url', 'count']. */
function sm_popular_tags($limit = 12) {
    $limit = max(1, (int) $limit);

    // Manual: "Pelabuhan, Nelayan, #EkonomiBiru"
    $manual = trim((string) sm_opt('search_trending'));
    if ($manual !== '') {
        $out = array();
        foreach (preg_split('/[,\n]+/', $manual) as $name) {
            $name = trim(ltrim(trim($name), '#'));
            if ($name === '') continue;
            $term = get_term_by('name', $name, 'post_tag') ?: get_term_by('slug', sanitize_title($name), 'post_tag');
            $out[] = array('name' => $term ? $term->name : $name, 'url' => $term ? get_term_link($term) : add_query_arg('s', rawurlencode($name), home_url('/')), 'count' => $term ? (int) $term->count : 0);
            if (count($out) >= $limit) break;
        }
        return $out;
    }

    $ids = get_transient('sm_popular_tags');
    if ($ids === false) {
        $tally = array();
        $recent = get_posts(array('post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 300, 'fields' => 'ids', 'date_query' => array(array('after' => '30 days ago'))));
        foreach ($recent as $pid) {
            foreach (wp_get_post_tags($pid, array('fields' => 'ids')) as $tid) $tally[$tid] = ($tally[$tid] ?? 0) + 1;
        }
        arsort($tally);
        $ids = array_keys($tally);
        if (count($ids) < 24) {
            foreach (get_tags(array('orderby' => 'count', 'order' => 'DESC', 'number' => 40, 'hide_empty' => true, 'fields' => 'ids')) as $tid) {
                if (!in_array($tid, $ids, true)) $ids[] = $tid;
            }
        }
        set_transient('sm_popular_tags', $ids, 3 * HOUR_IN_SECONDS);
    }

    $exclude = array_filter(array_map(function ($s) { return sanitize_title(ltrim(trim($s), '#')); }, explode(',', (string) sm_opt('search_trending_exclude'))));
    $out = array();
    foreach ($ids as $tid) {
        $t = get_term($tid, 'post_tag');
        if (!$t || is_wp_error($t) || in_array($t->slug, $exclude, true)) continue;
        $out[] = array('name' => $t->name, 'url' => get_term_link($t), 'count' => (int) $t->count);
        if (count($out) >= $limit) break;
    }
    return $out;
}

/** "Negara Kepulauan" → "#NegaraKepulauan" */
function sm_hashtag($name) {
    $words = preg_split('/[\s\-_]+/u', trim($name));
    return '#' . implode('', array_map(function ($w) { return mb_strtoupper(mb_substr($w, 0, 1)) . mb_substr($w, 1); }, $words));
}

// Data berubah → hitung ulang.
foreach (array('save_post_post', 'deleted_post', 'edited_post_tag', 'delete_post_tag') as $hook) {
    add_action($hook, function () { delete_transient('sm_popular_tags'); });
}
add_action('customize_save_after', function () { delete_transient('sm_popular_tags'); });

/** Panel saran (dicetak di dalam form pencarian header). */
function sm_search_suggest_panel() {
    sm_component('header/search-suggest');
}
