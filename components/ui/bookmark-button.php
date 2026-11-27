<?php if (!defined('ABSPATH')) exit;
/**
 * "Simpan" (bookmark) toggle for members.
 * Props: post_id (int)
 */
if (!function_exists('sm_members_enabled') || !sm_members_enabled()) return;
$post_id = (int) ($props['post_id'] ?? 0);
$on = is_user_logged_in() && in_array($post_id, sm_bookmarks(), true);
printf('<button type="button" class="m-btn js-bookmark%s" data-id="%d" aria-pressed="%s">%s<span>%s</span></button>',
    $on ? ' is-active' : '', $post_id, $on ? 'true' : 'false', sm_icon('bookmark', 16), $on ? 'Tersimpan' : 'Simpan'); // phpcs:ignore -- icon markup is static
