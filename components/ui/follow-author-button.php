<?php if (!defined('ABSPATH')) exit;
/**
 * "Ikuti" toggle for an author.
 * Props: author_id (int), wide (bool, full-width variant for the profile panel)
 */
if (!function_exists('sm_members_enabled') || !sm_members_enabled()) return;
$p = sm_props($props, array('author_id' => 0, 'wide' => false));
$on = is_user_logged_in() && in_array((int) $p['author_id'], sm_followed_authors(), true);
printf('<button type="button" class="m-btn m-btn-follow js-follow-author%s%s" data-id="%d" aria-pressed="%s">%s<span>%s</span></button>',
    $on ? ' is-active' : '', $p['wide'] ? ' is-wide' : '', (int) $p['author_id'], $on ? 'true' : 'false', sm_icon($on ? 'check' : 'plus', 16), $on ? 'Mengikuti' : 'Ikuti'); // phpcs:ignore -- icon markup is static
