<?php
/**
 * Theme-level hardening. Every item can be switched off in Pengaturan Tema → Keamanan.
 *
 * Note: a theme cannot stop a large (network-level) DDoS — that needs a CDN/WAF such as
 * Cloudflare in front of the server. What this does is close the common attack surfaces
 * and rate-limit the expensive requests (search, AJAX, sitemaps, login) per IP.
 */
if (!defined('ABSPATH')) exit;

/* =========================================================================
 * Client IP + rate limiting
 * ========================================================================= */

/** Visitor IP. Proxy headers are only trusted when "Di belakang Cloudflare/proxy" is enabled. */
function suaramaritim_client_ip() {
    if (sm_opt('sec_trust_proxy')) {
        foreach (array('HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP') as $h) {
            if (!empty($_SERVER[$h]) && filter_var(wp_unslash($_SERVER[$h]), FILTER_VALIDATE_IP)) return wp_unslash($_SERVER[$h]);
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $first = trim(explode(',', wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']))[0]);
            if (filter_var($first, FILTER_VALIDATE_IP)) return $first;
        }
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? wp_unslash($_SERVER['REMOTE_ADDR']) : '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/** Counter storage: persistent object cache when available (fast), transients otherwise. */
function suaramaritim_counter_get($key) {
    if (wp_using_ext_object_cache()) return (int) wp_cache_get($key, 'sm_sec');
    return (int) get_transient($key);
}
function suaramaritim_counter_set($key, $value, $ttl) {
    if (wp_using_ext_object_cache()) wp_cache_set($key, $value, 'sm_sec', $ttl);
    else set_transient($key, $value, $ttl);
}

/**
 * Fixed-window rate limit per IP. Returns false when the limit is exceeded.
 * Logged-in editors are never limited.
 */
function suaramaritim_rate_limit($bucket, $max, $window) {
    if (!sm_opt('sec_rate_limit') || current_user_can('edit_posts')) return true;
    $max = (int) apply_filters('suaramaritim_rate_limit_max', $max, $bucket);
    $slot = (int) floor(time() / $window);
    $key = 'sm_rl_' . $bucket . '_' . md5(suaramaritim_client_ip() . '|' . $slot);
    $count = suaramaritim_counter_get($key) + 1;
    suaramaritim_counter_set($key, $count, $window + 5);
    return $count <= $max;
}

/** Sends HTTP 429 and stops. */
function suaramaritim_too_many_requests($retry = 60) {
    status_header(429);
    nocache_headers();
    header('Retry-After: ' . (int) $retry);
    if (wp_doing_ajax() || (isset($_SERVER['HTTP_ACCEPT']) && strpos(wp_unslash($_SERVER['HTTP_ACCEPT']), 'json') !== false)) {
        wp_send_json_error(array('message' => 'Terlalu banyak permintaan. Coba lagi sebentar.'), 429);
    }
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><meta charset="utf-8"><meta name="robots" content="noindex"><title>Terlalu banyak permintaan</title>'
        . '<div style="font:16px/1.6 system-ui,sans-serif;max-width:520px;margin:15vh auto;padding:0 20px;color:#111827">'
        . '<h1 style="color:#002f6c">Terlalu banyak permintaan</h1><p>Anda mengirim terlalu banyak permintaan dalam waktu singkat. Silakan coba lagi dalam satu menit.</p>'
        . '<p><a href="' . esc_url(home_url('/')) . '" style="color:#005594">Kembali ke beranda</a></p></div>';
    exit;
}

/* =========================================================================
 * Rate-limited endpoints
 * ========================================================================= */

// Search: expensive uncached queries are a classic DDoS lever.
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !$q->is_search()) return;
    $s = (string) $q->get('s');
    if (mb_strlen($s) > 100) $q->set('s', mb_substr($s, 0, 100)); // cap query length
    if ((int) $q->get('paged') > 50) $q->set('paged', 50);           // cap deep pagination
}, 5);
add_action('template_redirect', function () {
    if (is_search() && !suaramaritim_rate_limit('search', 30, MINUTE_IN_SECONDS)) suaramaritim_too_many_requests();
}, 0);

// Theme AJAX endpoints.
add_action('admin_init', function () {
    if (!wp_doing_ajax() || empty($_REQUEST['action'])) return;
    $limits = array('suaramaritim_markets' => 30, 'suaramaritim_load_more' => 40);
    $action = sanitize_key(wp_unslash($_REQUEST['action']));
    if (isset($limits[$action]) && !suaramaritim_rate_limit('ajax_' . $action, $limits[$action], MINUTE_IN_SECONDS)) {
        suaramaritim_too_many_requests();
    }
}, 0);

/* =========================================================================
 * Login protection
 * ========================================================================= */

const SUARAMARITIM_LOGIN_MAX = 5;
const SUARAMARITIM_LOGIN_LOCK = 15 * MINUTE_IN_SECONDS;

function suaramaritim_login_key() {
    return 'sm_login_' . md5(suaramaritim_client_ip());
}

add_filter('authenticate', function ($user, $username) {
    if (!sm_opt('sec_login_limit') || empty($username)) return $user;
    if (suaramaritim_counter_get(suaramaritim_login_key()) >= SUARAMARITIM_LOGIN_MAX) {
        return new WP_Error('sm_locked', 'Terlalu banyak percobaan masuk yang gagal. Coba lagi dalam 15 menit.');
    }
    return $user;
}, 30, 2);

add_action('wp_login_failed', function ($username = '', $error = null) {
    if (!sm_opt('sec_login_limit')) return;
    // correct password, verification code still to come (two-factor): not a failed attempt
    if ($error instanceof WP_Error && $error->get_error_code() === 'sm_2fa_required') return;
    $key = suaramaritim_login_key();
    suaramaritim_counter_set($key, suaramaritim_counter_get($key) + 1, SUARAMARITIM_LOGIN_LOCK);
}, 10, 2);

add_action('wp_login', function () {
    if (wp_using_ext_object_cache()) wp_cache_delete(suaramaritim_login_key(), 'sm_sec');
    else delete_transient(suaramaritim_login_key());
});

// Don't reveal whether the username or the password was wrong.
add_filter('login_errors', function ($error) {
    if (!sm_opt('sec_login_limit')) return $error;
    return (strpos((string) $error, 'Terlalu banyak') !== false || stripos((string) $error, 'verifikasi') !== false) ? $error : '<strong>Gagal masuk.</strong> Nama pengguna atau kata sandi salah.';
});

/* =========================================================================
 * Attack-surface reduction
 * ========================================================================= */

add_action('init', function () {
    // XML-RPC: brute-force amplification (system.multicall) and pingback DDoS.
    if (sm_opt('sec_xmlrpc_off')) {
        add_filter('xmlrpc_enabled', '__return_false');
        add_filter('xmlrpc_methods', '__return_empty_array');
        add_filter('pings_open', '__return_false', 99);
        add_filter('wp_headers', function ($headers) { unset($headers['X-Pingback']); return $headers; });
        remove_action('wp_head', 'rsd_link');
        if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) { status_header(403); exit; }
    }
    // Hide the WordPress version (makes targeted exploits a little harder).
    if (sm_opt('sec_hide_version')) {
        remove_action('wp_head', 'wp_generator');
        add_filter('the_generator', '__return_empty_string');
    }
});

// Username enumeration: /?author=1, author archives, REST users endpoint, oEmbed author name.
add_action('template_redirect', function () {
    if (!sm_opt('sec_block_user_enum') || is_user_logged_in()) return;
    if (isset($_GET['author']) || (is_author() && !(function_exists('sm_is_public_author_request') && sm_is_public_author_request()))) { // phpcs:ignore -- read-only check
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }
}, 1);
add_filter('rest_endpoints', function ($endpoints) {
    if (!sm_opt('sec_block_user_enum') || is_user_logged_in()) return $endpoints;
    foreach (array_keys($endpoints) as $route) {
        if (preg_match('#^/wp/v2/users#', $route)) unset($endpoints[$route]);
    }
    return $endpoints;
});
add_filter('oembed_response_data', function ($data) {
    if (sm_opt('sec_block_user_enum')) unset($data['author_name'], $data['author_url']);
    return $data;
});

// No code editing from wp-admin (a stolen admin login can't plant PHP through the editor).
// Catatan: filter ini berjalan di SETIAP pemeriksaan hak akses. Jangan memanggil sm_opt()/get_theme_mod()
// di sini — di Customizer, get_theme_mod() sendiri memeriksa hak akses sehingga terjadi rekursi tanpa akhir.
add_filter('map_meta_cap', function ($caps, $cap) {
    if (!in_array($cap, array('edit_themes', 'edit_plugins', 'edit_files'), true)) return $caps;
    $mods = get_option('theme_mods_' . get_option('stylesheet'));
    $on = is_array($mods) && array_key_exists('suaramaritim_sec_disable_editor', $mods)
        ? (bool) $mods['suaramaritim_sec_disable_editor']
        : (bool) suaramaritim_option_default('sec_disable_editor');
    return $on ? array('do_not_allow') : $caps;
}, 10, 2);

/* =========================================================================
 * Security headers
 * ========================================================================= */

add_action('send_headers', function () {
    if (!sm_opt('sec_headers') || headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
    header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
    if (sm_opt('sec_hsts') && is_ssl()) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
});

/* =========================================================================
 * Comment spam: honeypot field + minimum time to fill the form
 * ========================================================================= */

add_action('comment_form', function () {
    if (!sm_opt('sec_comment_honeypot')) return;
    echo '<p class="sm-hp" aria-hidden="true" style="position:absolute!important;left:-9999px!important;height:0;overflow:hidden">'
        . '<label>Kosongkan kolom ini <input type="text" name="sm_website" value="" tabindex="-1" autocomplete="off"></label></p>'
        . '<input type="hidden" name="sm_ts" value="' . esc_attr(time()) . '">';
});
add_filter('preprocess_comment', function ($comment) {
    if (!sm_opt('sec_comment_honeypot') || is_user_logged_in()) return $comment;
    $trap = isset($_POST['sm_website']) ? trim((string) wp_unslash($_POST['sm_website'])) : '';
    $ts = isset($_POST['sm_ts']) ? (int) $_POST['sm_ts'] : 0;
    if ($trap !== '' || ($ts && time() - $ts < 3)) {
        wp_die('Komentar ditolak sebagai spam.', 'Komentar ditolak', array('response' => 403, 'back_link' => true));
    }
    return $comment;
});
