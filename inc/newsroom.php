<?php
/**
 * Ruang redaksi di /akun/: Penulis, Editor dan Admin menulis & mengelola berita tanpa wp-admin.
 *
 *   /akun/berita/          daftar berita (tab status, cari, edit, hapus, pulihkan)
 *   /akun/tulis/           berita baru
 *   /akun/tulis/?id=123    edit berita
 *
 * Hak akses mengikuti peran WordPress: Penulis mengelola beritanya sendiri, Editor/Admin semua
 * berita, Kontributor hanya bisa mengirim untuk ditinjau. Semua cek memakai current_user_can().
 * Markup: components/account/sections/berita.php, tulis.php; components/account/newsroom-summary.php
 */
if (!defined('ABSPATH')) exit;

/** Status labels shown in the newsroom. */
function sm_nr_statuses() {
    return array(
        'publish' => 'Terbit',
        'future' => 'Terjadwal',
        'draft' => 'Draf',
        'pending' => 'Menunggu tinjauan',
        'private' => 'Privat',
        'trash' => 'Sampah',
    );
}

/** True when the current user may write news at all. */
function sm_nr_enabled() {
    return is_user_logged_in() && current_user_can('edit_posts');
}

/** A post the current user may edit, or null. */
function sm_nr_post($id) {
    $post = $id ? get_post((int) $id) : null;
    if (!$post || $post->post_type !== 'post' || !current_user_can('edit_post', $post->ID)) return null;
    return $post;
}

/** Base query args for the newsroom list: own posts unless the user may edit others'. */
function sm_nr_scope_args($mine = false) {
    $args = array('post_type' => 'post');
    if ($mine || !current_user_can('edit_others_posts')) $args['author'] = get_current_user_id();
    return $args;
}

/** Number of posts per status in the current scope. */
function sm_nr_counts($mine = false) {
    $counts = array();
    foreach (array_keys(sm_nr_statuses()) as $status) {
        $q = new WP_Query(sm_nr_scope_args($mine) + array('post_status' => $status, 'posts_per_page' => 1, 'fields' => 'ids'));
        $counts[$status] = (int) $q->found_posts;
    }
    $counts['all'] = array_sum(array_diff_key($counts, array('trash' => 0)));
    return $counts;
}

/** Load the editor's assets (media library) before the page renders. */
add_action('template_redirect', function () {
    if (function_exists('sm_account_section') && sm_account_section() === 'tulis' && sm_nr_enabled() && current_user_can('upload_files')) {
        wp_enqueue_media();
    }
}, 20);

add_filter('sm_flash_codes', function ($codes) {
    return $codes + array(
        'berita-draf' => 'Draf berita tersimpan.',
        'berita-terbit' => 'Berita berhasil diterbitkan.',
        'berita-diperbarui' => 'Perubahan berita sudah disimpan.',
        'berita-tinjau' => 'Berita dikirim ke editor untuk ditinjau sebelum terbit.',
        'berita-jadwal' => 'Berita dijadwalkan dan akan terbit otomatis pada waktunya.',
        'berita-sampah' => 'Berita dipindahkan ke Sampah. Anda masih bisa memulihkannya.',
        'berita-pulih' => 'Berita dipulihkan sebagai draf.',
        'berita-hapus' => 'Berita dihapus permanen.',
    );
});

/* -------------------------------------------------------------------------
 * Save (form on /akun/tulis/) — sm_action=article
 * ---------------------------------------------------------------------- */

function sm_post_article() {
    if (!sm_nr_enabled()) return sm_notice('Anda tidak memiliki izin menulis berita.');
    if (!sm_limit_or_fail('newsroom_save', 60, HOUR_IN_SECONDS)) return;

    $id = absint($_POST['post_id'] ?? 0);
    $existing = $id ? sm_nr_post($id) : null;
    if ($id && !$existing) return sm_notice('Berita tidak ditemukan atau Anda tidak berhak mengubahnya.');

    $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
    $content = wp_unslash($_POST['sm_content'] ?? ''); // filtered by wp_insert_post (kses) for users without unfiltered_html
    $excerpt = sanitize_textarea_field(wp_unslash($_POST['excerpt'] ?? ''));
    $intent = sanitize_key(wp_unslash($_POST['intent'] ?? 'draft')); // draft | publish
    if ($title === '') return sm_notice('Judul berita wajib diisi.');
    if ($intent === 'publish' && trim(wp_strip_all_tags($content)) === '') return sm_notice('Isi berita masih kosong.');

    // status from intent + capability
    $can_publish = $existing ? current_user_can('publish_post', $existing->ID) || current_user_can('publish_posts') : current_user_can('publish_posts');
    if ($intent === 'publish') $status = $can_publish ? 'publish' : 'pending';
    else $status = ($existing && in_array($existing->post_status, array('publish', 'future'), true) && $intent === 'update') ? $existing->post_status : 'draft';

    $data = array(
        'post_type' => 'post',
        'post_title' => $title,
        'post_content' => $content,
        'post_excerpt' => $excerpt,
        'post_status' => $status,
    );
    if ($existing) $data['ID'] = $existing->ID;
    else $data['post_author'] = get_current_user_id();

    // publication date (optional; a future date schedules the post)
    $when = sanitize_text_field(wp_unslash($_POST['post_date'] ?? ''));
    if ($when !== '' && ($ts = strtotime($when . ' ' . wp_timezone_string())) !== false) {
        $data['post_date'] = wp_date('Y-m-d H:i:s', $ts);
        $data['post_date_gmt'] = gmdate('Y-m-d H:i:s', $ts);
        $data['edit_date'] = true;
        if ($status === 'publish' && $ts > time()) $data['post_status'] = 'future';
    } elseif ($existing && $existing->post_status !== 'publish' && $status === 'publish') {
        $data['post_date'] = current_time('mysql');
        $data['post_date_gmt'] = current_time('mysql', true);
        $data['edit_date'] = true;
    }

    // categories (only existing ones) and tags
    $cats = array_filter(array_map('absint', (array) ($_POST['cats'] ?? array())), function ($c) { return term_exists($c, 'category'); });
    $data['post_category'] = $cats ?: array((int) get_option('default_category'));
    $data['tags_input'] = array_filter(array_map('trim', explode(',', sanitize_text_field(wp_unslash($_POST['tags'] ?? '')))));

    $post_id = $existing ? wp_update_post(wp_slash($data), true) : wp_insert_post(wp_slash($data), true);
    if (is_wp_error($post_id)) return sm_notice('Berita gagal disimpan: ' . $post_id->get_error_message());

    // featured image: upload, caption, remove
    if (!empty($_POST['remove_thumb'])) delete_post_thumbnail($post_id);
    if (!empty($_FILES['thumb']['name']) && current_user_can('upload_files')) {
        $type = wp_check_filetype($_FILES['thumb']['name']);
        if (!in_array($type['ext'], array('jpg', 'jpeg', 'png', 'webp'), true)) {
            sm_notice('Berita tersimpan, tetapi gambar utama harus JPG, PNG, atau WEBP.');
        } elseif ((int) $_FILES['thumb']['size'] > 8 * MB_IN_BYTES) {
            sm_notice('Berita tersimpan, tetapi ukuran gambar utama maksimal 8 MB.');
        } else {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $att = media_handle_upload('thumb', $post_id, array('post_title' => $title));
            if (is_wp_error($att)) sm_notice('Berita tersimpan, tetapi gambar gagal diunggah: ' . $att->get_error_message());
            else set_post_thumbnail($post_id, $att);
        }
    }
    $thumb = get_post_thumbnail_id($post_id);
    if ($thumb && isset($_POST['thumb_caption']) && current_user_can('edit_post', $thumb)) {
        wp_update_post(array('ID' => $thumb, 'post_excerpt' => sanitize_text_field(wp_unslash($_POST['thumb_caption']))));
    }
    if (sm_notice()) return; // keep the form open with the image warning

    $final = get_post_status($post_id);
    $code = array('publish' => $existing && $existing->post_status === 'publish' ? 'berita-diperbarui' : 'berita-terbit', 'future' => 'berita-jadwal', 'pending' => 'berita-tinjau')[$final] ?? 'berita-draf';
    wp_safe_redirect(sm_account_url('tulis', array('id' => $post_id, 'pesan' => $code)));
    exit;
}

/* -------------------------------------------------------------------------
 * Trash / restore / delete (list on /akun/berita/) — sm_action=article-manage
 * ---------------------------------------------------------------------- */

function sm_post_article_manage() {
    if (!sm_nr_enabled()) return sm_notice('Anda tidak memiliki izin mengelola berita.');
    $post = sm_nr_post(absint($_POST['post_id'] ?? 0));
    $op = sanitize_key(wp_unslash($_POST['op'] ?? ''));
    if (!$post) return sm_notice('Berita tidak ditemukan atau Anda tidak berhak mengubahnya.');
    if (!current_user_can('delete_post', $post->ID)) return sm_notice('Anda tidak berhak menghapus berita ini.');

    if ($op === 'trash') { wp_trash_post($post->ID); $code = 'berita-sampah'; }
    elseif ($op === 'restore') { wp_untrash_post($post->ID); $code = 'berita-pulih'; }
    elseif ($op === 'delete' && $post->post_status === 'trash') { wp_delete_post($post->ID, true); $code = 'berita-hapus'; }
    else return sm_notice('Perintah tidak dikenal.');

    $back = sm_safe_redirect_to(sm_account_url('berita'));
    wp_safe_redirect(add_query_arg('pesan', $code, remove_query_arg('pesan', $back)));
    exit;
}

/** Restored posts come back as drafts (WordPress default), so nothing goes live by accident. */
add_filter('wp_untrash_post_status', function ($status, $post_id, $previous) {
    return 'draft';
}, 10, 3);
