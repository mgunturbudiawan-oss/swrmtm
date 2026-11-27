<?php
/**
 * Penulis: nama penulis + lencana terverifikasi di artikel, dan halaman penulis
 * berisi semua berita yang ditulisnya.
 *
 * Alamat halaman penulis memakai slug dari nama tampilan (/penulis/nama-penulis/),
 * bukan username login, sehingga perlindungan enumerasi username tetap berlaku
 * (/?author=1 dan /author/username tetap diblokir untuk publik).
 */
if (!defined('ABSPATH')) exit;

/** Nama publik penulis. Username login tidak pernah ditampilkan. */
function sm_author_name($user_id) {
    $u = get_userdata($user_id);
    if (!$u) return 'Redaksi';
    foreach (array($u->display_name, $u->nickname, trim($u->first_name . ' ' . $u->last_name)) as $n) {
        $n = trim((string) $n);
        if ($n !== '' && strcasecmp($n, $u->user_login) !== 0 && !is_email($n)) return $n;
    }
    return 'Redaksi ' . get_bloginfo('name');
}

/** Slug URL penulis, dibuat dari nama publik dan disimpan agar stabil. */
function sm_author_slug($user_id) {
    $name = sm_author_name($user_id);
    $saved = get_user_meta($user_id, 'sm_author_slug', true);
    $base = sanitize_title($name) ?: 'penulis-' . (int) $user_id;
    if ($saved && get_user_meta($user_id, 'sm_author_slug_src', true) === $name) return $saved;
    $slug = $base;
    for ($n = 2; ($other = sm_author_by_slug($slug)) && $other !== (int) $user_id; $n++) $slug = $base . '-' . $n;
    update_user_meta($user_id, 'sm_author_slug', $slug);
    update_user_meta($user_id, 'sm_author_slug_src', $name);
    return $slug;
}

function sm_author_by_slug($slug) {
    $ids = get_users(array('meta_key' => 'sm_author_slug', 'meta_value' => $slug, 'fields' => 'ID', 'number' => 1));
    return $ids ? (int) $ids[0] : 0;
}

/** Penulis terverifikasi: staf yang bisa menulis berita, kecuali dimatikan di profil. */
function sm_author_verified($user_id) {
    $v = get_user_meta($user_id, 'sm_verified', true);
    if ($v === '0') return false;
    return $v === '1' || user_can($user_id, 'edit_posts');
}

function sm_verified_badge($size = 16) {
    return sm_render('ui/verified-badge', array('size' => $size));
}

/** Nama + lencana; kata terakhir dan lencana tidak dipisah saat baris terpotong. */
function sm_name_with_badge($name, $verified, $size = 16) {
    return sm_render('ui/name-badge', array('name' => $name, 'verified' => $verified, 'size' => $size));
}

/** Nama penulis (tautan ke halaman penulis) + lencana. */
function sm_author_byline($user_id) {
    $html = '<a class="byline-name" href="' . esc_url(get_author_posts_url($user_id)) . '" rel="author">' . esc_html(sm_author_name($user_id)) . '</a>';
    if (sm_author_verified($user_id)) $html .= sm_verified_badge(15);
    return '<span class="byline">' . $html . '</span>';
}

/** Blok penulis di artikel: foto di kiri, nama + lencana dan waktu terbit di kanan. */
function sm_author_card($user_id, $post) {
    return sm_render('article/author-card', array('user_id' => $user_id, 'post' => $post));
}

/* -------------------------------------------------------------------------
 * Routing /penulis/{slug}/
 * ---------------------------------------------------------------------- */

add_action('init', function () {
    add_rewrite_rule('^penulis/([^/]+)/page/([0-9]+)/?$', 'index.php?sm_penulis=$matches[1]&paged=$matches[2]', 'top');
    add_rewrite_rule('^penulis/([^/]+)/?$', 'index.php?sm_penulis=$matches[1]', 'top');
    if (get_option('sm_author_rewrite') !== '1') {
        flush_rewrite_rules(false);
        update_option('sm_author_rewrite', '1');
    }
});
add_filter('query_vars', function ($vars) { $vars[] = 'sm_penulis'; return $vars; });

add_filter('request', function ($vars) {
    if (empty($vars['sm_penulis'])) return $vars;
    $id = sm_author_by_slug(sanitize_title($vars['sm_penulis']));
    if ($id && count_user_posts($id, 'post', true)) {
        $vars['author'] = $id;
    } else {
        $vars['error'] = '404';
    }
    return $vars;
});

add_filter('author_link', function ($link, $user_id) {
    return home_url('/penulis/' . sm_author_slug($user_id) . '/');
}, 10, 2);

/** Halaman penulis via /penulis/ boleh diakses publik; /?author= dan /author/username tetap diblokir. */
function sm_is_public_author_request() {
    return (bool) get_query_var('sm_penulis');
}

/* -------------------------------------------------------------------------
 * Profil pengguna di wp-admin
 * ---------------------------------------------------------------------- */

$sm_author_field = function ($user) {
    if (!current_user_can('edit_users')) return;
    $v = get_user_meta($user->ID, 'sm_verified', true);
    ?>
    <h2>Penulis</h2>
    <table class="form-table"><tr>
      <th>Lencana terverifikasi</th>
      <td>
        <select name="sm_verified">
          <option value="" <?php selected($v, ''); ?>>Otomatis (staf yang bisa menulis berita)</option>
          <option value="1" <?php selected($v, '1'); ?>>Tampilkan</option>
          <option value="0" <?php selected($v, '0'); ?>>Sembunyikan</option>
        </select>
        <p class="description">Nama yang tampil di berita: <strong><?php echo esc_html(sm_author_name($user->ID)); ?></strong> (diambil dari "Tampilkan nama publik sebagai"). Username login tidak pernah ditampilkan.</p>
      </td>
    </tr></table>
    <?php
};
add_action('show_user_profile', $sm_author_field);
add_action('edit_user_profile', $sm_author_field);
$sm_author_save = function ($user_id) {
    if (!current_user_can('edit_users') || !isset($_POST['sm_verified'])) return;
    check_admin_referer('update-user_' . $user_id);
    $v = sanitize_key(wp_unslash($_POST['sm_verified']));
    if (in_array($v, array('0', '1'), true)) update_user_meta($user_id, 'sm_verified', $v);
    else delete_user_meta($user_id, 'sm_verified');
};
add_action('personal_options_update', $sm_author_save);
add_action('edit_user_profile_update', $sm_author_save);

/** Halaman penulis memakai rute sendiri; jangan dialihkan oleh canonical redirect bawaan. */
add_filter('redirect_canonical', function ($redirect) {
    return get_query_var('sm_penulis') ? false : $redirect;
});

/* -------------------------------------------------------------------------
 * Halaman penulis: sampul, kategori, pengikut
 * ---------------------------------------------------------------------- */

/** Sampul: diunggah di profil → gambar berita terbaru penulis → gambar bawaan share. */
function sm_author_cover($user_id) {
    $custom = get_user_meta($user_id, 'sm_cover', true);
    if ($custom) return $custom;
    $q = get_posts(array('author' => $user_id, 'numberposts' => 1, 'post_status' => 'publish', 'fields' => 'ids', 'meta_key' => '_thumbnail_id'));
    if ($q) { $src = wp_get_attachment_image_url(get_post_thumbnail_id($q[0]), 'full'); if ($src) return $src; }
    return sm_opt('seo_default_image') ?: '';
}

/** Kategori yang paling sering ditulis (dari 200 berita terakhir). */
function sm_author_top_categories($user_id, $limit = 6) {
    $key = 'sm_author_cats_' . $user_id;
    $ids = get_transient($key);
    if ($ids === false) {
        $tally = array();
        foreach (get_posts(array('author' => $user_id, 'numberposts' => 200, 'post_status' => 'publish', 'fields' => 'ids')) as $pid) {
            foreach (wp_get_post_categories($pid) as $c) $tally[$c] = ($tally[$c] ?? 0) + 1;
        }
        arsort($tally);
        $ids = array_keys($tally);
        set_transient($key, $ids, 6 * HOUR_IN_SECONDS);
    }
    $out = array();
    foreach ($ids as $id) {
        $t = get_term($id, 'category');
        if ($t && !is_wp_error($t) && $t->slug !== 'uncategorized') $out[] = $t;
        if (count($out) >= $limit) break;
    }
    return $out;
}

function sm_followed_authors($user_id = 0) {
    return function_exists('sm_user_ids_meta') ? sm_user_ids_meta($user_id ?: get_current_user_id(), 'sm_follow_authors') : array();
}

function sm_author_followers_count($author_id) {
    $n = get_user_meta($author_id, 'sm_followers', true);
    return $n === '' ? 0 : max(0, (int) $n);
}

function sm_recount_followers($author_id) {
    $n = count(get_users(array('fields' => 'ID', 'meta_query' => array(array('key' => 'sm_follow_authors', 'value' => 'i:' . (int) $author_id . ';', 'compare' => 'LIKE')))));
    update_user_meta($author_id, 'sm_followers', $n);
    return $n;
}

function sm_follow_author_button($author_id, $wide = false) {
    sm_component('ui/follow-author-button', array('author_id' => $author_id, 'wide' => $wide));
}

add_action('wp_ajax_sm_follow_author', function () {
    sm_ajax_guard('member_follow', 60);
    $id = absint($_POST['id'] ?? 0);
    if (!$id || !count_user_posts($id, 'post', true)) wp_send_json_error(array('message' => 'Penulis tidak ditemukan.'), 404);
    $me = get_current_user_id();
    if ($id === $me) wp_send_json_error(array('message' => 'Anda tidak bisa mengikuti diri sendiri.'), 400);
    $list = sm_followed_authors($me);
    $on = !in_array($id, $list, true);
    $list = $on ? array_merge($list, array($id)) : array_values(array_diff($list, array($id)));
    update_user_meta($me, 'sm_follow_authors', $list);
    $count = sm_recount_followers($id);
    $name = sm_author_name($id);
    wp_send_json_success(array('active' => $on, 'count' => $count, 'count_label' => number_format_i18n($count), 'message' => $on ? 'Anda mengikuti ' . $name . '.' : 'Berhenti mengikuti ' . $name . '.'));
});
add_action('wp_ajax_nopriv_sm_follow_author', function () { check_ajax_referer('sm_member', 'nonce'); sm_ajax_need_login(); });

/** Sampul khusus di profil wp-admin (opsional; kosong = otomatis). */
add_action('show_user_profile', 'sm_cover_field', 11);
add_action('edit_user_profile', 'sm_cover_field', 11);
function sm_cover_field($user) {
    if (!user_can($user->ID, 'edit_posts')) return;
    ?>
    <table class="form-table"><tr>
      <th><label for="sm_cover">Gambar sampul halaman penulis</label></th>
      <td><input type="url" class="regular-text" id="sm_cover" name="sm_cover" value="<?php echo esc_attr(get_user_meta($user->ID, 'sm_cover', true)); ?>" placeholder="https://">
      <p class="description">Opsional. Tempel URL gambar dari Media (min. 1600px lebar). Kosongkan agar otomatis memakai gambar berita terbaru penulis.</p></td>
    </tr></table>
    <?php
}
$sm_cover_save = function ($user_id) {
    if (!current_user_can('edit_user', $user_id) || !isset($_POST['sm_cover'])) return;
    check_admin_referer('update-user_' . $user_id);
    $v = esc_url_raw(wp_unslash($_POST['sm_cover']));
    if ($v) update_user_meta($user_id, 'sm_cover', $v); else delete_user_meta($user_id, 'sm_cover');
};
add_action('personal_options_update', $sm_cover_save);
add_action('edit_user_profile_update', $sm_cover_save);

/** Akun anggota dihapus → jumlah pengikut penulis yang diikutinya ikut diperbarui. */
add_action('delete_user', function ($user_id) {
    $GLOBALS['sm_unfollow_on_delete'] = sm_followed_authors($user_id);
});
add_action('deleted_user', function () {
    foreach ((array) ($GLOBALS['sm_unfollow_on_delete'] ?? array()) as $aid) sm_recount_followers($aid);
});

/** Judul tab halaman penulis memakai nama publik, bukan display_name (bisa sama dengan username). */
add_filter('document_title_parts', function ($parts) {
    if (is_author()) $parts['title'] = sm_author_name(get_queried_object_id());
    return $parts;
});
