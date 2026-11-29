<?php if (!defined('ABSPATH')) exit;
/**
 * Berita Foto: photo stories. A photo story is a normal post in the "Berita Foto" category (Customizer >
 * Beranda > Berita Foto) whose content holds the photos with their captions (<figcaption>).
 *  - Home: mosaic block in the news feed        components/home/photo-block.php
 *  - Category page: photo grid                  components/archive/photo-grid.php
 *  - Article: gallery layout + zoom lightbox    components/article/photo-story.php, assets/js/components/article/photo-story.js
 */

/** Slug of the photo-news category. */
function sm_photo_cat_slug() {
    return sm_opt('home_foto_cat') ?: 'berita-foto';
}

/** Is the current request the photo-news category page? */
function sm_is_photo_archive() {
    return is_category() && is_category(sm_photo_cat_slug());
}

/** Is this post (default: the current one) a photo story? */
function sm_is_photo_post($post = null) {
    $post = get_post($post);
    return $post && has_category(sm_photo_cat_slug(), $post);
}

/** Number of photos in a story (images in its content; 1 when it only has a featured image). */
function sm_photo_count($post_id) {
    $post = get_post($post_id);
    if (!$post) return 0;
    $n = preg_match_all('/<img\b/i', $post->post_content);
    return $n ?: (has_post_thumbnail($post) ? 1 : 0);
}

/** Small camera icon (inline SVG, uses currentColor). */
function sm_icon_camera($size = 16) {
    return '<svg viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l1.6-2.4h6.8L17 8h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><circle cx="12" cy="13" r="3.6"/></svg>';
}

/** Photo stories show their own photos in the content: no separate wide featured image on top. */
add_filter('body_class', function ($classes) {
    if (is_singular('post') && sm_is_photo_post()) $classes[] = 'is-photo-story';
    if (sm_is_photo_archive()) $classes[] = 'is-photo-archive';
    return $classes;
});
