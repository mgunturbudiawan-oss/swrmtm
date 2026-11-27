<?php
/**
 * Halaman institusi: data perusahaan & redaksi (diatur di Pengaturan Tema → Perusahaan & Redaksi),
 * shortcode untuk halaman footer, dan formulir kontak / kirim informasi / beriklan
 * yang disimpan sebagai "Pesan Masuk" di wp-admin dan diteruskan ke email.
 *
 * Shortcode:
 *   [sm_info key="company_address"]   satu nilai data perusahaan
 *   [sm_company]                      kotak identitas perusahaan pers
 *   [sm_redaksi]                      susunan redaksi
 *   [sm_contact]                      kotak kontak (hanya kolom yang diisi)
 *   [sm_form type="kontak|tips|iklan"] formulir
 */
if (!defined('ABSPATH')) exit;

/* -------------------------------------------------------------------------
 * Data
 * ---------------------------------------------------------------------- */

/** Satu nilai data perusahaan; nama media jatuh ke nama situs. */
function sm_company($key) {
    $v = trim((string) sm_opt($key));
    if ($v === '' && $key === 'company_media') $v = get_bloginfo('name');
    return $v;
}

/** Susunan redaksi dari textarea "Jabatan: Nama, Nama" (satu jabatan per baris). */
function sm_redaksi_rows() {
    $rows = array();
    foreach (preg_split('/\r\n|\r|\n/', (string) sm_opt('company_redaksi')) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, ':') === false) continue;
        list($role, $names) = array_map('trim', explode(':', $line, 2));
        if ($role !== '') $rows[] = array($role, $names);
    }
    return $rows;
}

/** Email tujuan formulir per jenis. */
function sm_form_recipient($type) {
    $map = array('kontak' => 'company_email', 'tips' => 'company_email_redaksi', 'iklan' => 'company_email_iklan');
    foreach (array($map[$type] ?? 'company_email', 'company_email') as $k) {
        $e = sm_company($k);
        if (is_email($e)) return $e;
    }
    return get_option('admin_email');
}

/* -------------------------------------------------------------------------
 * Shortcodes
 * ---------------------------------------------------------------------- */

add_shortcode('sm_info', function ($atts) {
    $atts = shortcode_atts(array('key' => 'company_media', 'fallback' => ''), $atts);
    $key = sanitize_key($atts['key']);
    if (strpos($key, 'company_') !== 0) return '';
    $v = sm_company($key);
    return esc_html($v !== '' ? $v : $atts['fallback']);
});

/** Catatan khusus admin bila data belum diisi (pengunjung tidak melihatnya). */
function sm_admin_hint($text) {
    if (!current_user_can('edit_theme_options')) return '';
    $url = admin_url('customize.php?autofocus[section]=suaramaritim_sec_perusahaan');
    return '<p class="sm-admin-hint">' . esc_html($text) . ' <a href="' . esc_url($url) . '">Isi di Pengaturan Tema &rarr; Perusahaan &amp; Redaksi</a>. (Catatan ini hanya terlihat oleh admin.)</p>';
}

add_shortcode('sm_company', function () {
    return sm_render('company/facts');
});

add_shortcode('sm_redaksi', function () {
    return sm_render('company/masthead');
});

add_shortcode('sm_contact', function () {
    return sm_render('company/contact');
});

/* -------------------------------------------------------------------------
 * Formulir
 * ---------------------------------------------------------------------- */

function sm_form_types() {
    return array(
        'kontak' => array('label' => 'Pesan kontak', 'button' => 'Kirim pesan', 'subjects' => array('Pertanyaan umum', 'Koreksi atau hak jawab', 'Pengaduan komentar pembaca', 'Masalah akun atau langganan', 'Kerja sama', 'Lainnya')),
        'tips' => array('label' => 'Kiriman informasi', 'button' => 'Kirim informasi', 'subjects' => array('Pelayaran & pelabuhan', 'Perikanan & kelautan', 'Lingkungan pesisir', 'Kebijakan & regulasi', 'Kecelakaan / insiden laut', 'Lainnya')),
        'iklan' => array('label' => 'Permintaan iklan', 'button' => 'Minta penawaran', 'subjects' => array('Iklan banner (display)', 'Advertorial / konten bersponsor', 'Sponsor newsletter', 'Liputan event', 'Paket kombinasi')),
    );
}

add_shortcode('sm_form', function ($atts) {
    return sm_render('forms/contact-form', shortcode_atts(array('type' => 'kontak'), $atts));
});

add_action('template_redirect', function () {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || empty($_POST['sm_form_type'])) return;
    $types = sm_form_types();
    $type = sanitize_key(wp_unslash($_POST['sm_form_type']));
    if (!isset($types[$type])) return;

    $back = function ($status) use ($type) {
        $url = add_query_arg(array('sm_form' => $type, 'sm_status' => $status), remove_query_arg(array('sm_form', 'sm_status'), wp_get_referer() ?: home_url('/')));
        wp_safe_redirect($url . '#smf-' . $type, 303);
        exit;
    };

    // Bot: honeypot terisi atau dikirim < 3 detik setelah halaman dimuat → pura-pura berhasil.
    $ts = (int) ($_POST['sm_form_ts'] ?? 0);
    if (!empty($_POST['sm_website']) || ($ts && time() - $ts < 3)) $back('ok');
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sm_form_nonce'] ?? '')), 'sm_form_' . $type)) $back('expired');
    if (function_exists('suaramaritim_rate_limit') && !suaramaritim_rate_limit('form', 5, 600)) $back('limit');
    if (empty($_POST['agree'])) $back('agree');

    $f = array(
        'name' => sanitize_text_field(wp_unslash($_POST['name'] ?? '')),
        'email' => sanitize_email(wp_unslash($_POST['email'] ?? '')),
        'phone' => sanitize_text_field(wp_unslash($_POST['phone'] ?? '')),
        'org' => sanitize_text_field(wp_unslash($_POST['org'] ?? '')),
        'subject' => sanitize_text_field(wp_unslash($_POST['subject'] ?? '')),
        'link' => sanitize_text_field(wp_unslash($_POST['link'] ?? '')),
        'message' => sanitize_textarea_field(wp_unslash($_POST['message'] ?? '')),
        'anon' => !empty($_POST['anon']) ? 'Ya' : '',
    );
    if ($f['name'] === '' || !is_email($f['email']) || mb_strlen($f['message']) < 20) $back('invalid');
    if (!in_array($f['subject'], $types[$type]['subjects'], true)) $f['subject'] = $types[$type]['subjects'][0];

    $post_id = wp_insert_post(array(
        'post_type' => 'sm_message', 'post_status' => 'private',
        'post_title' => wp_trim_words($types[$type]['label'] . ': ' . $f['subject'] . ' — ' . $f['name'], 20, ''),
        'post_content' => $f['message'],
    ));
    if ($post_id && !is_wp_error($post_id)) {
        update_post_meta($post_id, '_sm_form_type', $type);
        foreach ($f as $k => $v) if ($k !== 'message' && $v !== '') update_post_meta($post_id, '_sm_' . $k, $v);
        update_post_meta($post_id, '_sm_page', esc_url_raw(wp_get_referer()));
    }

    $labels = array('name' => 'Nama', 'email' => 'Email', 'phone' => 'Telepon', 'org' => $type === 'tips' ? 'Lokasi' : 'Instansi', 'subject' => 'Topik', 'link' => 'Tautan/periode', 'anon' => 'Minta dirahasiakan');
    $body = '';
    foreach ($labels as $k => $l) if ($f[$k] !== '') $body .= $l . ': ' . $f[$k] . "\n";
    $body .= "\n" . $f['message'] . "\n\n— Dikirim dari " . wp_get_referer() . "\nLihat semua pesan: " . admin_url('edit.php?post_type=sm_message');
    $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    wp_mail(sm_form_recipient($type), '[' . $site . '] ' . $types[$type]['label'] . ': ' . $f['subject'], $body,
        array('Reply-To: ' . str_replace(array("\r", "\n"), '', $f['name']) . ' <' . $f['email'] . '>'));
    $back('ok');
}, 5);

/* -------------------------------------------------------------------------
 * Pesan Masuk (wp-admin)
 * ---------------------------------------------------------------------- */

add_action('init', function () {
    register_post_type('sm_message', array(
        'labels' => array('name' => 'Pesan Masuk', 'singular_name' => 'Pesan', 'menu_name' => 'Pesan Masuk', 'all_items' => 'Semua Pesan', 'edit_item' => 'Lihat Pesan', 'search_items' => 'Cari Pesan', 'not_found' => 'Belum ada pesan.'),
        'public' => false, 'show_ui' => true, 'show_in_rest' => false, 'exclude_from_search' => true,
        'menu_icon' => 'dashicons-email-alt', 'menu_position' => 26,
        'supports' => array('title', 'editor'),
        'capability_type' => 'post', 'capabilities' => array('create_posts' => 'do_not_allow'), 'map_meta_cap' => true,
    ));
});

add_filter('manage_sm_message_posts_columns', function ($cols) {
    return array('cb' => $cols['cb'], 'title' => 'Pesan', 'sm_type' => 'Jenis', 'sm_from' => 'Pengirim', 'date' => 'Tanggal');
});
add_action('manage_sm_message_posts_custom_column', function ($col, $id) {
    if ($col === 'sm_type') { $t = sm_form_types(); echo esc_html($t[get_post_meta($id, '_sm_form_type', true)]['label'] ?? '-'); }
    if ($col === 'sm_from') { $e = get_post_meta($id, '_sm_email', true); echo esc_html(get_post_meta($id, '_sm_name', true)) . '<br><a href="mailto:' . esc_attr($e) . '">' . esc_html($e) . '</a>'; }
}, 10, 2);
add_action('add_meta_boxes_sm_message', function () {
    add_meta_box('sm_message_info', 'Data pengirim', function ($post) {
        $labels = array('_sm_name' => 'Nama', '_sm_email' => 'Email', '_sm_phone' => 'Telepon', '_sm_org' => 'Instansi / lokasi', '_sm_subject' => 'Topik', '_sm_link' => 'Tautan / periode', '_sm_anon' => 'Minta dirahasiakan', '_sm_page' => 'Dikirim dari');
        echo '<table class="widefat striped"><tbody>';
        foreach ($labels as $k => $l) { $v = get_post_meta($post->ID, $k, true); if ($v !== '') echo '<tr><th style="width:160px">' . esc_html($l) . '</th><td>' . esc_html($v) . '</td></tr>'; }
        echo '</tbody></table>';
        $e = get_post_meta($post->ID, '_sm_email', true);
        if ($e) echo '<p><a class="button button-primary" href="mailto:' . esc_attr($e) . '?subject=' . rawurlencode('Re: ' . get_post_meta($post->ID, '_sm_subject', true)) . '">Balas lewat email</a></p>';
    }, 'sm_message', 'normal', 'high');
});
/** Jumlah pesan 7 hari terakhir di menu. */
add_action('admin_menu', function () {
    global $menu;
    $n = count(get_posts(array('post_type' => 'sm_message', 'post_status' => 'private', 'date_query' => array(array('after' => '7 days ago')), 'fields' => 'ids', 'numberposts' => 99)));
    if (!$n) return;
    foreach ($menu as $i => $m) if (($m[2] ?? '') === 'edit.php?post_type=sm_message') $menu[$i][0] .= ' <span class="awaiting-mod">' . $n . '</span>';
}, 99);

/* -------------------------------------------------------------------------
 * Tautan internal yang tahan perubahan struktur permalink
 * ---------------------------------------------------------------------- */

/** URL halaman dari slug ('/kontak' → permalink halaman Kontak), jatuh ke home_url bila tidak ada. */
function sm_page_url($path) {
    $slug = trim((string) $path, '/');
    if ($slug === '') return home_url('/');
    static $cache = array();
    if (!isset($cache[$slug])) {
        $page = strpos($slug, 'akun') === 0 ? null : get_page_by_path($slug, OBJECT, 'page');
        $cache[$slug] = ($page && $page->post_status === 'publish') ? get_permalink($page) : home_url('/' . $slug . '/');
    }
    return $cache[$slug];
}

/** Di isi halaman, href="/slug/" ditulis ulang ke permalink sebenarnya (termasuk instalasi di subfolder). */
add_filter('the_content', function ($html) {
    if (strpos($html, 'href="/') === false) return $html;
    return preg_replace_callback('#href="/([a-z0-9\-/]*)"#', function ($m) {
        return 'href="' . esc_url(sm_page_url($m[1])) . '"';
    }, $html);
}, 20);
