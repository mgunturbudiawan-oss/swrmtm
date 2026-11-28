<?php
/**
 * Favicon untuk Google Penelusuran & browser.
 *
 * Ikon Situs (Tampilan → Sesuaikan → Identitas Situs) ikut diubah ke WebP oleh inc/webp.php,
 * sehingga ukuran khusus ikon (32/180/192/270) tidak terbentuk dan WordPress memakai potongan
 * 150×150 / 300×300 berlabel salah. Modul ini membuat PNG persegi berukuran kelipatan 48 px
 * (sesuai pedoman favicon Google) + /favicon.ico, lalu mencantumkannya dengan ukuran yang benar.
 */
if (!defined('ABSPATH')) exit;

const SM_FAVICON_SIZES = array(32, 48, 96, 180, 192);

function sm_favicon_dir() {
    $u = wp_get_upload_dir();
    return array('path' => trailingslashit($u['basedir']) . 'sm-favicon', 'url' => trailingslashit($u['baseurl']) . 'sm-favicon');
}

/** Source image of the Site Icon (the full-size original), or ''. */
function sm_favicon_source() {
    $id = (int) get_option('site_icon');
    if (!$id) return '';
    $file = get_attached_file($id);
    $meta = wp_get_attachment_metadata($id);
    if (!empty($meta['original_image'])) {
        $orig = path_join(dirname($file), $meta['original_image']);
        if (file_exists($orig)) return $orig;
    }
    return ($file && file_exists($file)) ? $file : '';
}

/* While generating, keep PNG as PNG (inc/webp.php maps every PNG save to WebP). */
add_filter('image_editor_output_format', function ($formats) {
    if (!empty($GLOBALS['sm_favicon_generating'])) unset($formats['image/png']);
    return $formats;
}, 99);

/** Build the PNG sizes (+ favicon.ico in the site root when possible). Returns the stored state or false. */
function sm_favicon_generate() {
    $src = sm_favicon_source();
    $dir = sm_favicon_dir();
    if (!$src || !wp_mkdir_p($dir['path'])) return false;

    $GLOBALS['sm_favicon_generating'] = true;
    $files = array();
    foreach (SM_FAVICON_SIZES as $size) {
        $editor = wp_get_image_editor($src);
        if (is_wp_error($editor)) break;
        $editor->resize($size, $size, true);
        $saved = $editor->save(trailingslashit($dir['path']) . 'favicon-' . $size . '.png', 'image/png');
        if (is_wp_error($saved) || empty($saved['path']) || substr($saved['path'], -4) !== '.png') continue;
        $files[$size] = basename($saved['path']);
    }
    $GLOBALS['sm_favicon_generating'] = false;
    if (empty($files[48])) return false;

    $state = array('icon' => (int) get_option('site_icon'), 'files' => $files, 'ver' => time(), 'ico' => false);

    // /favicon.ico: an ICO wrapping the 32 & 48 px PNGs. Only written if absent or created by this theme.
    $ico = ABSPATH . 'favicon.ico';
    $prev = get_option('sm_favicon_state');
    $ours = !file_exists($ico) || (!empty($prev['ico']) && !empty($prev['ico_hash']) && @md5_file($ico) === $prev['ico_hash']);
    if ($ours && is_writable(ABSPATH)) {
        $data = sm_favicon_ico_bytes(array_intersect_key($files, array(32 => 1, 48 => 1)), $dir['path']);
        if ($data && @file_put_contents($ico, $data) !== false) {
            $state['ico'] = true;
            $state['ico_hash'] = md5($data);
        }
    }
    update_option('sm_favicon_state', $state, true);
    return $state;
}

/** ICO container holding PNG images (supported by all current browsers and crawlers). */
function sm_favicon_ico_bytes($files, $path) {
    $images = array();
    foreach ($files as $size => $name) {
        $png = @file_get_contents(trailingslashit($path) . $name);
        if ($png) $images[$size] = $png;
    }
    if (!$images) return '';
    ksort($images);
    $out = pack('vvv', 0, 1, count($images));
    $offset = 6 + 16 * count($images);
    $body = '';
    foreach ($images as $size => $png) {
        $out .= pack('CCCCvvVV', $size >= 256 ? 0 : $size, $size >= 256 ? 0 : $size, 0, 0, 1, 32, strlen($png), $offset);
        $offset += strlen($png);
        $body .= $png;
    }
    return $out . $body;
}

/** Current state; regenerates when the Site Icon changed or the files went missing. */
function sm_favicon_state() {
    $state = get_option('sm_favicon_state');
    $icon = (int) get_option('site_icon');
    if (!$icon) return false;
    $dir = sm_favicon_dir();
    if (empty($state['files'][48]) || (int) $state['icon'] !== $icon || !file_exists(trailingslashit($dir['path']) . $state['files'][48])) {
        if (get_transient('sm_favicon_retry')) return false; // a failed attempt: don't retry on every request
        $state = sm_favicon_generate();
        if (!$state) { set_transient('sm_favicon_retry', 1, HOUR_IN_SECONDS); return false; }
    }
    return $state;
}

add_action('update_option_site_icon', function () { delete_transient('sm_favicon_retry'); sm_favicon_generate(); });
add_action('add_option_site_icon', function () { delete_transient('sm_favicon_retry'); sm_favicon_generate(); });
add_action('after_switch_theme', function () { delete_transient('sm_favicon_retry'); sm_favicon_generate(); });

/* Replace WordPress' site icon tags with correctly sized PNGs. Falls back to the default tags on failure. */
add_action('wp_head', function () {
    $state = sm_favicon_state();
    if (!$state) return;
    remove_action('wp_head', 'wp_site_icon', 99);
    $dir = sm_favicon_dir();
    $url = function ($size) use ($state, $dir) {
        return esc_url(trailingslashit($dir['url']) . $state['files'][$size] . '?v=' . (int) $state['ver']);
    };
    if (!empty($state['ico'])) echo '<link rel="icon" href="' . esc_url(home_url('/favicon.ico')) . '" sizes="32x32 48x48">' . "\n";
    foreach (array(48, 96, 192) as $size) {
        if (!empty($state['files'][$size])) echo '<link rel="icon" type="image/png" href="' . $url($size) . '" sizes="' . $size . 'x' . $size . '">' . "\n";
    }
    if (!empty($state['files'][180])) echo '<link rel="apple-touch-icon" href="' . $url(180) . '" sizes="180x180">' . "\n";
}, 1);
