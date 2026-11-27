<?php if (!defined('ABSPATH')) exit;
/**
 * Author line under the title: photo, name + verified badge, publication time.
 * Props: user_id (int), post (WP_Post)
 */
$user_id = (int) $props['user_id'];
$post = $props['post'] ?? get_post();
$url = get_author_posts_url($user_id);
$name = sm_author_name($user_id);
$time = get_the_date('j F Y', $post) . ', ' . get_the_time('H:i', $post) . ' WIB';
echo '<div class="author-card">'
    . '<a class="author-card-photo" href="' . esc_url($url) . '" tabindex="-1" aria-hidden="true">' . get_avatar($user_id, 96, '', '', array('loading' => 'eager')) . '</a>'
    . '<div class="author-card-text">'
    . '<a class="author-card-name" href="' . esc_url($url) . '" rel="author">' . sm_name_with_badge($name, sm_author_verified($user_id), 16) . '</a>'
    . '<span class="author-card-time">Diterbitkan <time datetime="' . esc_attr(get_the_date('c', $post)) . '">' . esc_html($time) . '</time></span>'
    . '</div></div>'; // phpcs:ignore -- escaped above
