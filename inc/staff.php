<?php
/**
 * Menu staf di /akun/: Kelola Pelanggan, Kelola Iklan, Pengaturan.
 *
 * Hak akses:
 *   Kelola Pelanggan, Kelola Iklan  → Editor & Admin (edit_others_posts)
 *   Pengaturan situs                → Admin (manage_options); preferensi email untuk semua staf
 * Markup: components/account/sections/pelanggan.php, iklan.php, pengaturan.php
 */
if (!defined('ABSPATH')) exit;

add_filter('sm_flash_codes', function ($codes) {
    return $codes + array(
        'pelanggan-aktif' => 'Pelanggan diaktifkan.',
        'pelanggan-nonaktif' => 'Pelanggan dihentikan dari pengiriman email.',
        'pelanggan-hapus' => 'Pelanggan dihapus.',
        'iklan' => 'Pengaturan iklan tersimpan.',
        'pengaturan' => 'Pengaturan situs tersimpan.',
    );
});

/* -------------------------------------------------------------------------
 * Kelola Pelanggan
 * ---------------------------------------------------------------------- */

/** Subscriber rows for the list: filters status, frequency, search; returns [rows, total]. */
function sm_staff_subscribers($status = '', $search = '', $page = 1, $per = 25) {
    global $wpdb;
    $where = array('1=1');
    $args = array();
    if ($status !== '') { $where[] = 's.status = %s'; $args[] = $status; }
    if ($search !== '') { $where[] = '(s.email LIKE %s OR u.display_name LIKE %s)'; $like = '%' . $wpdb->esc_like($search) . '%'; $args[] = $like; $args[] = $like; }
    $sql_where = implode(' AND ', $where);
    $base = 'FROM ' . sm_subs_table() . " s LEFT JOIN {$wpdb->users} u ON u.ID = s.user_id WHERE $sql_where";
    $total = (int) $wpdb->get_var($args ? $wpdb->prepare("SELECT COUNT(*) $base", $args) : "SELECT COUNT(*) $base");
    $limit = $wpdb->prepare(' ORDER BY s.id DESC LIMIT %d OFFSET %d', $per, ($page - 1) * $per);
    $rows = $wpdb->get_results(($args ? $wpdb->prepare("SELECT s.*, u.display_name $base", $args) : "SELECT s.*, u.display_name $base") . $limit);
    return array($rows, $total);
}

/** Counters for the summary cards. */
function sm_staff_subscriber_stats() {
    global $wpdb;
    $t = sm_subs_table();
    $by = $wpdb->get_results("SELECT status, COUNT(*) n FROM $t GROUP BY status", OBJECT_K);
    $freq = $wpdb->get_results("SELECT frequency, COUNT(*) n FROM $t WHERE status = 'active' GROUP BY frequency", OBJECT_K);
    $new = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE created_at >= %s", gmdate('Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS)));
    $members = count_users();
    return array(
        'active' => (int) ($by['active']->n ?? 0),
        'pending' => (int) ($by['pending']->n ?? 0),
        'unsubscribed' => (int) ($by['unsubscribed']->n ?? 0),
        'new30' => $new,
        'members' => (int) ($members['avail_roles']['subscriber'] ?? 0),
        'freq' => array_map(function ($r) { return (int) $r->n; }, $freq),
    );
}

function sm_post_subscriber_manage() {
    if (!current_user_can('edit_others_posts')) return sm_notice('Anda tidak berhak mengelola pelanggan.');
    global $wpdb;
    $id = absint($_POST['sub_id'] ?? 0);
    $op = sanitize_key(wp_unslash($_POST['op'] ?? ''));
    if (!$id || !sm_sub_by('id', $id)) return sm_notice('Pelanggan tidak ditemukan.');
    if ($op === 'activate') { $wpdb->update(sm_subs_table(), array('status' => 'active', 'confirmed_at' => current_time('mysql', true)), array('id' => $id)); $code = 'pelanggan-aktif'; }
    elseif ($op === 'deactivate') { $wpdb->update(sm_subs_table(), array('status' => 'unsubscribed'), array('id' => $id)); $code = 'pelanggan-nonaktif'; }
    elseif ($op === 'delete') { $wpdb->delete(sm_subs_table(), array('id' => $id)); $code = 'pelanggan-hapus'; }
    else return sm_notice('Perintah tidak dikenal.');
    $back = sm_safe_redirect_to(sm_account_url('pelanggan'));
    wp_safe_redirect(add_query_arg('pesan', $code, remove_query_arg('pesan', $back)));
    exit;
}

/** CSV export: /akun/pelanggan/?export=csv&_wpnonce=… */
add_action('template_redirect', function () {
    if (!function_exists('sm_account_section') || sm_account_section() !== 'pelanggan' || ($_GET['export'] ?? '') !== 'csv') return;
    if (!current_user_can('edit_others_posts') || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'] ?? '')), 'sm_export_subscribers')) wp_die('Tidak diizinkan.', 403);
    global $wpdb;
    $rows = $wpdb->get_results('SELECT s.*, u.display_name FROM ' . sm_subs_table() . " s LEFT JOIN {$wpdb->users} u ON u.ID = s.user_id ORDER BY s.id DESC", ARRAY_A);
    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=pelanggan-' . gmdate('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
    fputcsv($out, array('Email', 'Nama anggota', 'Status', 'Frekuensi', 'Kategori diikuti', 'Terdaftar (UTC)', 'Dikonfirmasi (UTC)', 'Terakhir dikirim (UTC)'));
    $safe = function ($v) { return preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v; }; // no spreadsheet formulas
    foreach ($rows as $r) {
        $cats = array_filter(array_map(function ($id) { $t = get_term((int) $id, 'category'); return $t && !is_wp_error($t) ? $t->name : ''; }, explode(',', (string) $r['categories'])));
        fputcsv($out, array_map($safe, array($r['email'], $r['display_name'], $r['status'], $r['frequency'], implode('; ', $cats), $r['created_at'], $r['confirmed_at'], $r['last_sent_at'])));
    }
    fclose($out);
    exit;
}, 5);

/* -------------------------------------------------------------------------
 * Kelola Iklan — the same settings as Pengaturan Tema → Iklan
 * ---------------------------------------------------------------------- */

function sm_post_ads_save() {
    if (!current_user_can('edit_others_posts')) return sm_notice('Anda tidak berhak mengelola iklan.');
    $slots = suaramaritim_ad_slots();
    $posted = (array) ($_POST['ad'] ?? array());
    foreach ($slots as $slot => $info) {
        $p = (array) ($posted[$slot] ?? array());
        set_theme_mod('suaramaritim_ad_' . $slot . '_enable', !empty($p['enable']));
        $device = sanitize_key($p['device'] ?? 'all');
        set_theme_mod('suaramaritim_ad_' . $slot . '_device', in_array($device, array('all', 'desktop', 'mobile'), true) ? $device : 'all');
        set_theme_mod('suaramaritim_ad_' . $slot . '_code', suaramaritim_sanitize_code(wp_unslash($p['code'] ?? '')));
        // image banner: size, link, alt text, upload (cropped to the size), remove
        $sizes = sm_ad_sizes($slot);
        $size_key = isset($sizes[$p['size'] ?? '']) ? $p['size'] : (string) key($sizes);
        set_theme_mod('suaramaritim_ad_' . $slot . '_size', $size_key);
        set_theme_mod('suaramaritim_ad_' . $slot . '_link', esc_url_raw(wp_unslash($p['link'] ?? '')));
        set_theme_mod('suaramaritim_ad_' . $slot . '_alt', sanitize_text_field(wp_unslash($p['alt'] ?? '')));
        if (!empty($p['remove_image'])) set_theme_mod('suaramaritim_ad_' . $slot . '_image', '');
        $file = sm_ad_uploaded_file($slot);
        if ($file) {
            $url = sm_ad_store_banner($file, $sizes[$size_key] ?? null, $slot);
            if (is_wp_error($url)) { sm_notice('Gambar iklan "' . $info[0] . '" gagal diunggah: ' . $url->get_error_message()); continue; }
            set_theme_mod('suaramaritim_ad_' . $slot . '_image', $url);
        }
    }
    if (sm_notice()) return;
    set_theme_mod('suaramaritim_ad_label', sanitize_text_field(wp_unslash($_POST['ad_label'] ?? '')));
    foreach (array('ad_home_infeed_after', 'ad_archive_infeed_after', 'ad_article_middle_after') as $k) {
        if (isset($_POST[$k])) set_theme_mod('suaramaritim_' . $k, max(1, min(30, absint($_POST[$k]))));
    }
    wp_safe_redirect(sm_account_url('iklan', array('pesan' => 'iklan')));
    exit;
}

/* -------------------------------------------------------------------------
 * Pengaturan situs (Admin)
 * ---------------------------------------------------------------------- */

/** Site settings editable from /akun/pengaturan/: key => [label, type, help]. */
function sm_site_settings_fields() {
    return array(
        'blogname' => array('Nama situs', 'option', ''),
        'blogdescription' => array('Tagline', 'option', 'Tampil di judul tab beranda dan hasil pencarian.'),
        'member_registration' => array('Izinkan pendaftaran anggota baru', 'check', ''),
        'digest_hour' => array('Jam pengiriman ringkasan harian (WIB, 0–23)', 'number', ''),
        'email_from_name' => array('Nama pengirim email', 'text', 'Kosong = nama situs.'),
        'email_from_address' => array('Alamat pengirim email', 'text', 'Misalnya redaksi@domainanda.com.'),
        'sec_2fa_staff' => array('Wajibkan verifikasi dua langkah untuk semua staf (Penulis, Editor, Admin)', 'check', 'Staf tanpa 2FA hanya bisa membuka Dashboard, Profil, dan Keamanan sampai mengaktifkannya.'),
        'skeleton_first_load' => array('Tampilkan efek skeleton saat kunjungan pertama', 'check', ''),
        'spa_navigation' => array('Navigasi instan tanpa memuat ulang halaman', 'check', ''),
    );
}

function sm_post_site_settings() {
    if (!current_user_can('manage_options')) return sm_notice('Hanya Admin yang dapat mengubah pengaturan situs.');
    foreach (sm_site_settings_fields() as $key => $f) {
        $raw = wp_unslash($_POST[$key] ?? '');
        if ($f[1] === 'option') update_option($key, sanitize_text_field($raw));
        elseif ($f[1] === 'check') set_theme_mod('suaramaritim_' . $key, !empty($_POST[$key]));
        elseif ($f[1] === 'number') set_theme_mod('suaramaritim_' . $key, max(0, min(23, absint($raw))));
        elseif ($key === 'email_from_address') { $e = sanitize_email($raw); set_theme_mod('suaramaritim_' . $key, is_email($e) ? $e : ''); }
        else set_theme_mod('suaramaritim_' . $key, sanitize_text_field($raw));
    }
    wp_safe_redirect(sm_account_url('pengaturan', array('pesan' => 'pengaturan')));
    exit;
}

/** The banner file uploaded for a slot (from the ad_image[slot] file field), or null. */
function sm_ad_uploaded_file($slot) {
    if (empty($_FILES['ad_image']['name'][$slot]) || !current_user_can('upload_files')) return null;
    return array(
        'name' => $_FILES['ad_image']['name'][$slot],
        'type' => $_FILES['ad_image']['type'][$slot],
        'tmp_name' => $_FILES['ad_image']['tmp_name'][$slot],
        'error' => $_FILES['ad_image']['error'][$slot],
        'size' => $_FILES['ad_image']['size'][$slot],
    );
}

/**
 * Put an uploaded banner into the Media Library (WebP when supported) and make a copy cropped
 * exactly to the slot size. Returns the URL of the banner to show, or WP_Error.
 */
function sm_ad_store_banner($file, $size, $slot) {
    $type = wp_check_filetype($file['name']);
    if (!in_array($type['ext'], array('jpg', 'jpeg', 'png', 'webp', 'gif'), true)) return new WP_Error('type', 'gunakan JPG, PNG, WEBP, atau GIF.');
    if ((int) $file['size'] > 5 * MB_IN_BYTES) return new WP_Error('size', 'ukuran maksimal 5 MB.');
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $id = media_handle_sideload($file, 0, 'Iklan: ' . $slot);
    if (is_wp_error($id)) return $id;
    $url = wp_get_attachment_url($id);
    if (!$size || $type['ext'] === 'gif') return $url; // animated GIFs stay as they are

    $path = get_attached_file($id);
    $editor = wp_get_image_editor($path);
    if (is_wp_error($editor)) return $url; // no image library on the server: use the original
    $editor->resize($size[0], $size[1], true); // fill the slot, crop the overflow (centre)
    $mime = wp_image_editor_supports(array('mime_type' => 'image/webp')) ? 'image/webp' : null;
    $ext = $mime ? 'webp' : pathinfo($path, PATHINFO_EXTENSION);
    $target = preg_replace('/\.[^.]+$/', '', $path) . '-iklan-' . $size[0] . 'x' . $size[1] . '.' . $ext;
    $saved = $editor->save($target, $mime);
    if (is_wp_error($saved)) return $url;
    return trailingslashit(dirname($url)) . basename($saved['path']);
}
