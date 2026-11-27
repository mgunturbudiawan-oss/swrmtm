<?php if (!defined('ABSPATH')) exit;
/**
 * "Ikuti <kategori>" toggle for members.
 * Props: term_id (int)
 */
if (!function_exists('sm_members_enabled') || !sm_members_enabled()) return;
$term_id = (int) ($props['term_id'] ?? 0);
if (!$term_id) return;
$term = get_term($term_id, 'category');
if (!$term || is_wp_error($term)) return;
$on = is_user_logged_in() && in_array($term_id, sm_followed_cats(), true);
printf('<button type="button" class="m-btn m-btn-follow js-follow%s" data-id="%d" data-name="%s" aria-pressed="%s">%s<span>%s</span></button>',
    $on ? ' is-active' : '', $term_id, esc_attr($term->name), $on ? 'true' : 'false', sm_icon($on ? 'check' : 'plus', 16), esc_html(($on ? 'Mengikuti ' : 'Ikuti ') . $term->name)); // phpcs:ignore -- icon markup is static
