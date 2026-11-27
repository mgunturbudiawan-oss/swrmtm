<?php
/**
 * Statistik tayangan berita (tanpa layanan pihak ketiga).
 *
 * Setiap pembacaan artikel dicatat per hari per berita di tabel {prefix}sm_views lewat
 * beacon dari assets/js/components/article/header.js (berjalan juga saat navigasi tanpa reload).
 * Bot, staf yang sedang masuk, dan pembacaan berulang (30 menit, IP + berita) tidak dihitung.
 * Per tayangan juga dicatat (agregat, tanpa IP): kota/provinsi/negara (inc/geo.php), perangkat,
 * peramban, sistem operasi, dan sumber kunjungan — tabel {prefix}sm_views_dim.
 * Dipakai oleh dashboard staf (components/account/staff-dashboard.php).
 */
if (!defined('ABSPATH')) exit;

function sm_views_dim_table() {
    global $wpdb;
    return $wpdb->prefix . 'sm_views_dim';
}

function sm_views_table() {
    global $wpdb;
    return $wpdb->prefix . 'sm_views';
}

add_action('init', function () {
    if (get_option('sm_views_db') === '2') return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta('CREATE TABLE ' . sm_views_table() . " (
  day date NOT NULL,
  post_id bigint(20) unsigned NOT NULL,
  views int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,post_id),
  KEY post_id (post_id)
) " . $wpdb->get_charset_collate() . ';');
    dbDelta('CREATE TABLE ' . sm_views_dim_table() . " (
  day date NOT NULL,
  post_id bigint(20) unsigned NOT NULL,
  dim varchar(16) NOT NULL,
  val varchar(80) NOT NULL,
  views int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,post_id,dim,val),
  KEY dim_day (dim,day)
) " . $wpdb->get_charset_collate() . ';');
    update_option('sm_views_db', '2');
    if (!get_option('sm_views_since')) update_option('sm_views_since', wp_date('Y-m-d'));
});

/* -------------------------------------------------------------------------
 * Recording
 * ---------------------------------------------------------------------- */

function sm_record_view() {
    $post_id = absint($_POST['post_id'] ?? 0);
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $skip = !$post_id
        || get_post_status($post_id) !== 'publish' || get_post_type($post_id) !== 'post'
        || $ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|pagespeed|facebookexternalhit|curl|wget|python/i', $ua)
        || (is_user_logged_in() && current_user_can('edit_posts'))
        || (function_exists('suaramaritim_rate_limit') && !suaramaritim_rate_limit('view', 120, MINUTE_IN_SECONDS));
    if (!$skip) {
        $ip = function_exists('suaramaritim_client_ip') ? suaramaritim_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '');
        $key = 'sm_v_' . md5($ip . '|' . $post_id);
        if (!get_transient($key)) {
            set_transient($key, 1, 30 * MINUTE_IN_SECONDS);
            global $wpdb;
            $wpdb->query($wpdb->prepare('INSERT INTO ' . sm_views_table() . ' (day, post_id, views) VALUES (%s, %d, 1) ON DUPLICATE KEY UPDATE views = views + 1', wp_date('Y-m-d'), $post_id));
            update_post_meta($post_id, 'sm_views', (int) get_post_meta($post_id, 'sm_views', true) + 1);
            sm_record_dims($post_id, $ua, $ip);
        }
    }
    wp_send_json_success(null, 200);
}
add_action('wp_ajax_sm_view', 'sm_record_view');
add_action('wp_ajax_nopriv_sm_view', 'sm_record_view');

/* -------------------------------------------------------------------------
 * Queries (author = 0: whole site)
 * ---------------------------------------------------------------------- */

/** WHERE + JOIN for a date range [from, to] and an optional author. */
function sm_stats_where($from, $to, $author) {
    global $wpdb;
    $join = $author ? " INNER JOIN {$wpdb->posts} p ON p.ID = v.post_id AND p.post_author = " . (int) $author : '';
    return array($join, $wpdb->prepare(' WHERE v.day BETWEEN %s AND %s', $from, $to));
}

function sm_day($offset = 0) {
    return wp_date('Y-m-d', time() - $offset * DAY_IN_SECONDS);
}

/** Total views from $days-1 days ago until today (or a window ending $end_offset days ago). */
function sm_stats_total($days, $author = 0, $end_offset = 0) {
    global $wpdb;
    list($join, $where) = sm_stats_where(sm_day($end_offset + $days - 1), sm_day($end_offset), $author);
    return (int) $wpdb->get_var('SELECT COALESCE(SUM(v.views), 0) FROM ' . sm_views_table() . ' v' . $join . $where);
}

/** Views per day for the last $days days: array('Y-m-d' => views), oldest first, zero-filled. */
function sm_stats_daily($days, $author = 0) {
    global $wpdb;
    list($join, $where) = sm_stats_where(sm_day($days - 1), sm_day(0), $author);
    $rows = $wpdb->get_results('SELECT v.day, SUM(v.views) AS n FROM ' . sm_views_table() . ' v' . $join . $where . ' GROUP BY v.day', OBJECT_K);
    $out = array();
    for ($i = $days - 1; $i >= 0; $i--) { $d = sm_day($i); $out[$d] = isset($rows[$d]) ? (int) $rows[$d]->n : 0; }
    return $out;
}

/** Most read published posts in the last $days days: array of array(post, views). */
function sm_stats_popular($days, $limit = 10, $author = 0) {
    global $wpdb;
    list($join, $where) = sm_stats_where(sm_day($days - 1), sm_day(0), $author);
    $rows = $wpdb->get_results('SELECT v.post_id, SUM(v.views) AS n FROM ' . sm_views_table() . ' v' . $join . $where . ' GROUP BY v.post_id ORDER BY n DESC LIMIT ' . (int) $limit);
    $out = array();
    foreach ($rows as $r) {
        $post = get_post($r->post_id);
        if ($post && $post->post_status === 'publish') $out[] = array('post' => $post, 'views' => (int) $r->n);
    }
    return $out;
}

/** Posts published in the last $days days (site or author). */
function sm_stats_published($days, $author = 0) {
    $q = new WP_Query(array(
        'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids',
        'author' => $author ?: '', 'date_query' => array(array('after' => $days . ' days ago')),
    ));
    return (int) $q->found_posts;
}

/** Percentage change, null when there is nothing to compare with. */
function sm_stats_change($now, $before) {
    if (!$before) return null;
    return (int) round(($now - $before) / $before * 100);
}

/* -------------------------------------------------------------------------
 * Reader details: device, browser, OS, source, location
 * ---------------------------------------------------------------------- */

/** Labels shown on the dashboard. */
function sm_stats_dims() {
    return array(
        'city' => 'Kota', 'region' => 'Provinsi', 'country' => 'Negara', 'device' => 'Perangkat',
        'browser' => 'Peramban', 'os' => 'Sistem operasi', 'source' => 'Sumber pengunjung',
    );
}

function sm_ua_device($ua) {
    if (preg_match('/iPad|Tablet|PlayBook|Silk|Kindle|(Android(?!.*Mobile))/i', $ua)) return 'Tablet';
    if (preg_match('/Mobi|iPhone|iPod|Android|Windows Phone|Opera Mini/i', $ua)) return 'HP';
    return 'Desktop';
}

function sm_ua_browser($ua) {
    $list = array(
        'FBAN|FBAV|FB_IAB' => 'Facebook (aplikasi)', 'Instagram' => 'Instagram (aplikasi)', 'Line\/' => 'LINE (aplikasi)',
        'SamsungBrowser' => 'Samsung Internet', 'UCBrowser' => 'UC Browser', 'OPR\/|Opera' => 'Opera', 'Edg\/|Edge' => 'Edge',
        'Firefox|FxiOS' => 'Firefox', 'CriOS|Chrome' => 'Chrome', 'Safari' => 'Safari',
    );
    foreach ($list as $re => $name) if (preg_match('/' . $re . '/', $ua)) return $name;
    return 'Lainnya';
}

function sm_ua_os($ua) {
    $list = array('Android' => 'Android', 'iPhone|iPad|iPod' => 'iOS', 'Windows' => 'Windows', 'CrOS' => 'ChromeOS', 'Macintosh|Mac OS X' => 'macOS', 'Linux' => 'Linux');
    foreach ($list as $re => $name) if (preg_match('/' . $re . '/', $ua)) return $name;
    return 'Lainnya';
}

/** Where the reader came from: utm_source, referrer domain or "Langsung". */
function sm_traffic_source($ref, $utm) {
    $utm = sanitize_text_field($utm);
    if ($utm !== '') return mb_substr(ucfirst(strtolower($utm)), 0, 40);
    $host = strtolower((string) wp_parse_url($ref, PHP_URL_HOST));
    if (strpos($ref, 'android-app://com.google.android.googlequicksearchbox') === 0) return 'Google Discover';
    if ($host === '') return 'Langsung / tidak diketahui';
    $home = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    if ($host === $home) return 'Internal (halaman lain di situs)';
    $map = array(
        'news.google.' => 'Google News', 'google.' => 'Google', 'bing.' => 'Bing', 'yahoo.' => 'Yahoo', 'duckduckgo.' => 'DuckDuckGo',
        'facebook.' => 'Facebook', 'fb.' => 'Facebook', 't.co' => 'X (Twitter)', 'twitter.' => 'X (Twitter)', 'x.com' => 'X (Twitter)',
        'instagram.' => 'Instagram', 'linkedin.' => 'LinkedIn', 'lnkd.in' => 'LinkedIn', 'whatsapp.' => 'WhatsApp', 'wa.me' => 'WhatsApp',
        't.me' => 'Telegram', 'telegram.' => 'Telegram', 'tiktok.' => 'TikTok', 'youtube.' => 'YouTube', 'msn.' => 'MSN',
    );
    foreach ($map as $needle => $name) if (strpos($host, $needle) !== false) return $name;
    return mb_substr(preg_replace('/^www\./', '', $host), 0, 60);
}

function sm_record_dims($post_id, $ua, $ip) {
    $geo = function_exists('sm_geo_lookup') ? sm_geo_lookup($ip) : array('city' => '', 'region' => '', 'country' => '');
    $unknown = 'Tidak diketahui';
    $vals = array(
        'city' => $geo['city'] !== '' ? $geo['city'] . ($geo['region'] ? ', ' . $geo['region'] : '') : $unknown,
        'region' => $geo['region'] ?: $unknown,
        'country' => $geo['country'] ?: $unknown,
        'device' => sm_ua_device($ua),
        'browser' => sm_ua_browser($ua),
        'os' => sm_ua_os($ua),
        'source' => sm_traffic_source(esc_url_raw(wp_unslash($_POST['ref'] ?? '')), wp_unslash($_POST['utm'] ?? '')),
    );
    global $wpdb;
    $day = wp_date('Y-m-d');
    foreach ($vals as $dim => $val) {
        $wpdb->query($wpdb->prepare('INSERT INTO ' . sm_views_dim_table() . ' (day, post_id, dim, val, views) VALUES (%s, %d, %s, %s, 1) ON DUPLICATE KEY UPDATE views = views + 1', $day, $post_id, $dim, mb_substr($val, 0, 80)));
    }
}

/** Top values of a dimension over the last $days days: array(val => views). */
function sm_stats_dim($dim, $days, $limit = 10, $author = 0) {
    global $wpdb;
    $join = $author ? " INNER JOIN {$wpdb->posts} p ON p.ID = d.post_id AND p.post_author = " . (int) $author : '';
    $rows = $wpdb->get_results($wpdb->prepare('SELECT d.val, SUM(d.views) AS n FROM ' . sm_views_dim_table() . ' d' . $join . ' WHERE d.dim = %s AND d.day BETWEEN %s AND %s GROUP BY d.val ORDER BY n DESC LIMIT %d', $dim, sm_day($days - 1), sm_day(0), $limit));
    $out = array();
    foreach ($rows as $r) $out[$r->val] = (int) $r->n;
    return $out;
}