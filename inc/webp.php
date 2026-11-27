<?php
/**
 * Semua foto dalam format WebP.
 *
 * - Unggahan baru (wp-admin, Tulis Berita, Kelola Iklan, foto profil): JPG/PNG diubah menjadi
 *   WebP — file asli maupun semua ukuran thumbnail.
 * - Foto lama di Media Library dikonversi lewat Pengaturan → "Konversi foto ke WebP"
 *   (sm_webp_convert_attachment()); alamat gambar di isi berita ikut diperbarui.
 * Membutuhkan GD atau Imagick dengan dukungan WebP di server.
 */
if (!defined('ABSPATH')) exit;

function sm_webp_enabled() {
    return sm_opt('webp_convert') && wp_image_editor_supports(array('mime_type' => 'image/webp'));
}

function sm_webp_quality() {
    return max(50, min(95, (int) sm_opt('webp_quality')));
}

/* Thumbnails of JPG/PNG are generated as WebP. */
add_filter('image_editor_output_format', function ($formats) {
    if (!sm_webp_enabled()) return $formats;
    $formats['image/jpeg'] = 'image/webp';
    $formats['image/png'] = 'image/webp';
    return $formats;
});
add_filter('wp_editor_set_quality', function ($q, $mime = '') {
    return $mime === 'image/webp' ? sm_webp_quality() : $q;
}, 10, 2);

/** Convert one image file to WebP next to it; returns the new path or WP_Error. Deletes the source on success. */
function sm_webp_convert_file($path) {
    $editor = wp_get_image_editor($path);
    if (is_wp_error($editor)) return $editor;
    $editor->set_quality(sm_webp_quality());
    $target = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
    if ($target === $path) return new WP_Error('ext', 'Bukan JPG/PNG.');
    $target = wp_unique_filename(dirname($target), basename($target));
    $saved = $editor->save(dirname($path) . '/' . $target, 'image/webp');
    if (is_wp_error($saved)) return $saved;
    @unlink($path);
    return $saved['path'];
}

/* The uploaded original itself becomes WebP (before WordPress makes the sub-sizes). */
add_filter('wp_handle_upload', function ($upload) {
    if (!sm_webp_enabled() || empty($upload['file']) || !in_array($upload['type'] ?? '', array('image/jpeg', 'image/png'), true)) return $upload;
    $new = sm_webp_convert_file($upload['file']);
    if (is_wp_error($new)) return $upload;
    $upload['url'] = trailingslashit(dirname($upload['url'])) . basename($new);
    $upload['file'] = $new;
    $upload['type'] = 'image/webp';
    return $upload;
});

/**
 * Convert an existing attachment (original + sub-sizes) to WebP and update every post that
 * links to the old files. Returns true, or WP_Error.
 */
function sm_webp_convert_attachment($id) {
    $mime = get_post_mime_type($id);
    if (!in_array($mime, array('image/jpeg', 'image/png'), true)) return new WP_Error('skip', 'Sudah WebP / bukan foto.');
    $file = get_attached_file($id);
    if (!$file || !file_exists($file)) return new WP_Error('missing', 'File tidak ditemukan.');
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $uploads = wp_get_upload_dir();
    $old_meta = wp_get_attachment_metadata($id);
    $old_urls = array(wp_get_attachment_url($id));
    if (!empty($old_meta['sizes'])) foreach ($old_meta['sizes'] as $s) $old_urls[] = trailingslashit(dirname($old_urls[0])) . $s['file'];
    if (!empty($old_meta['original_image'])) $old_urls[] = trailingslashit(dirname($old_urls[0])) . $old_meta['original_image'];
    // the untouched original (before "-scaled") is the best source
    $source = !empty($old_meta['original_image']) && file_exists(path_join(dirname($file), $old_meta['original_image'])) ? path_join(dirname($file), $old_meta['original_image']) : $file;

    $new = sm_webp_convert_file($source);
    if (is_wp_error($new)) return $new;
    // remove the old sub-sizes and the scaled copy
    if (!empty($old_meta['sizes'])) foreach ($old_meta['sizes'] as $s) @unlink(path_join(dirname($file), $s['file']));
    if ($source !== $file) @unlink($file);

    update_attached_file($id, $new);
    wp_update_post(array('ID' => $id, 'post_mime_type' => 'image/webp', 'guid' => str_replace($uploads['basedir'], $uploads['baseurl'], $new)));
    $meta = wp_generate_attachment_metadata($id, $new);
    wp_update_attachment_metadata($id, $meta);

    // old URLs in post content → new URL of the matching size
    $new_url = wp_get_attachment_url($id);
    $map = array();
    foreach (array_unique($old_urls) as $u) $map[$u] = $new_url;
    if (!empty($old_meta['sizes']) && !empty($meta['sizes'])) {
        foreach ($old_meta['sizes'] as $name => $s) {
            if (isset($meta['sizes'][$name])) $map[trailingslashit(dirname($old_urls[0])) . $s['file']] = trailingslashit(dirname($new_url)) . $meta['sizes'][$name]['file'];
        }
    }
    global $wpdb;
    foreach ($map as $from => $to) {
        $rel_from = wp_make_link_relative($from);
        $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_type NOT IN ('revision','attachment')", '%' . $wpdb->esc_like(basename($from)) . '%'));
        foreach ($ids as $pid) {
            $content = get_post_field('post_content', $pid);
            $updated = str_replace(array($from, $rel_from), array($to, wp_make_link_relative($to)), $content);
            if ($updated !== $content) $wpdb->update($wpdb->posts, array('post_content' => $updated), array('ID' => $pid));
            clean_post_cache($pid);
        }
    }
    // theme settings that store image URLs (logos, share image, ad banners)
    foreach ((array) get_theme_mods() as $key => $value) {
        if (!is_string($value) || $value === '') continue;
        $updated = str_replace(array_keys($map), array_values($map), $value);
        if ($updated !== $value) set_theme_mod($key, $updated);
    }
    return true;
}

/** JPG/PNG attachments still waiting for conversion. */
function sm_webp_pending_ids($limit = -1) {
    return get_posts(array('post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => array('image/jpeg', 'image/png'), 'numberposts' => $limit, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC'));
}

/* Pengaturan (Admin): convert the library in batches. */
add_filter('sm_flash_codes', function ($codes) {
    return $codes + array('webp' => 'Konversi foto ke WebP selesai.');
});

function sm_post_webp_convert() {
    if (!current_user_can('manage_options')) return sm_notice('Hanya Admin yang dapat mengonversi foto.');
    if (!sm_webp_enabled()) return sm_notice('Server belum mendukung WebP (aktifkan ekstensi GD atau Imagick di PHP).');
    @set_time_limit(300);
    $done = 0; $failed = 0;
    foreach (sm_webp_pending_ids(25) as $id) {
        $r = sm_webp_convert_attachment($id);
        if (is_wp_error($r)) { $failed++; update_post_meta($id, '_sm_webp_error', $r->get_error_message()); } else $done++;
    }
    $left = count(sm_webp_pending_ids());
    if ($left && $done) { // keep going with the next batch
        wp_safe_redirect(add_query_arg(array('webp' => 'lanjut', 'n' => $done), sm_account_url('pengaturan')) . '#webp');
        exit;
    }
    wp_safe_redirect(sm_account_url('pengaturan', array('pesan' => 'webp')) . '#webp');
    exit;
}
