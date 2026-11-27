<?php
/**
 * News aggregation from another WordPress site (default: deliknews.com) via its REST API.
 *
 * Speed: results are cached for 15 minutes. When the cache expires the last good copy is
 * shown immediately and a background (WP-Cron) refresh is scheduled, so visitors never
 * wait on the remote site. Only the very first load (no copy at all) fetches inline.
 */
if (!defined('ABSPATH')) exit;

const SUARAMARITIM_AGG_TTL = 15 * MINUTE_IN_SECONDS;

function suaramaritim_agg_settings() {
    return array(
        'enabled' => (bool) get_theme_mod('suaramaritim_agg_enabled', true),
        'url' => untrailingslashit(get_theme_mod('suaramaritim_agg_url', 'https://www.deliknews.com')),
        'label' => get_theme_mod('suaramaritim_agg_label', 'Deliknews.com'),
        'count' => max(3, min(12, (int) get_theme_mod('suaramaritim_agg_count', 6))),
    );
}

function suaramaritim_agg_key($s) {
    return 'sm_agg_' . md5($s['url'] . '|' . $s['count']);
}

/** Fetches and normalizes posts from the remote site. Returns an array of items, or null on failure. */
function suaramaritim_agg_fetch($s) {
    $endpoint = add_query_arg(array(
        'per_page' => $s['count'],
        '_fields' => 'id,date_gmt,link,title,_links,_embedded',
        '_embed' => 'wp:featuredmedia,wp:term',
    ), $s['url'] . '/wp-json/wp/v2/posts');

    $res = wp_remote_get($endpoint, array('timeout' => 6, 'user-agent' => 'SuaraMaritim-Theme/' . wp_get_theme()->get('Version') . '; ' . home_url('/')));
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) return null;
    $data = json_decode(wp_remote_retrieve_body($res), true);
    if (!is_array($data)) return null;

    $items = array();
    foreach ($data as $p) {
        if (empty($p['link']) || empty($p['title']['rendered'])) continue;
        $media = $p['_embedded']['wp:featuredmedia'][0] ?? array();
        $sizes = $media['media_details']['sizes'] ?? array();
        $img = $sizes['medium_large']['source_url'] ?? $sizes['geprex-16x9']['source_url'] ?? $sizes['medium']['source_url'] ?? ($media['source_url'] ?? '');
        $terms = $p['_embedded']['wp:term'][0] ?? array();
        $items[] = array(
            // Normalize non-breaking spaces so long titles can wrap.
            'title' => trim(preg_replace('/[\x{00A0}\s]+/u', ' ', wp_strip_all_tags(html_entity_decode($p['title']['rendered'], ENT_QUOTES, 'UTF-8')))),
            'url' => esc_url_raw($p['link']),
            'img' => esc_url_raw($img),
            'cat' => !empty($terms[0]['name']) ? wp_strip_all_tags(html_entity_decode($terms[0]['name'], ENT_QUOTES, 'UTF-8')) : '',
            'ts' => strtotime(($p['date_gmt'] ?? '') . ' UTC') ?: time(),
        );
    }
    return $items ?: null;
}

/** Refreshes the cache; also used by the background cron job. */
function suaramaritim_agg_refresh() {
    $s = suaramaritim_agg_settings();
    $items = suaramaritim_agg_fetch($s);
    if ($items) {
        $key = suaramaritim_agg_key($s);
        set_transient($key, $items, SUARAMARITIM_AGG_TTL);
        update_option($key . '_stale', $items, false);
    }
    return $items;
}
add_action('suaramaritim_agg_refresh_event', 'suaramaritim_agg_refresh');

/** Items for display, with relative time computed at render time. */
function suaramaritim_agg_items() {
    $s = suaramaritim_agg_settings();
    if (!$s['enabled'] || !$s['url']) return array();
    $key = suaramaritim_agg_key($s);

    $items = get_transient($key);
    if ($items === false) {
        $items = get_option($key . '_stale');
        if ($items) {
            if (!wp_next_scheduled('suaramaritim_agg_refresh_event')) wp_schedule_single_event(time(), 'suaramaritim_agg_refresh_event');
        } else {
            $items = suaramaritim_agg_refresh();
        }
    }
    if (!$items) return array();

    foreach ($items as &$it) {
        $diff = time() - $it['ts'];
        $it['time'] = ($diff >= 0 && $diff < DAY_IN_SECONDS) ? sprintf('%s lalu', human_time_diff($it['ts'], time())) : wp_date('D, j M Y', $it['ts']);
        $it['iso'] = wp_date('c', $it['ts']);
    }
    return $items;
}


/** Clear cached copies when the source settings change. */
add_action('customize_save_after', function () {
    delete_transient(suaramaritim_agg_key(suaramaritim_agg_settings()));
});
