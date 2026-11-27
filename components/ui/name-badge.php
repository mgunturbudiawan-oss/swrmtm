<?php if (!defined('ABSPATH')) exit;
/**
 * Name with the verified badge glued to the last word (so the badge never wraps alone).
 * Props: name, verified (bool), size (int)
 */
$name = (string) ($props['name'] ?? '');
$verified = !empty($props['verified']);
$size = (int) ($props['size'] ?? 16);
if (!$verified) { echo esc_html($name); return; }
$parts = explode(' ', trim($name));
$last = array_pop($parts);
echo ($parts ? esc_html(implode(' ', $parts)) . ' ' : '') . '<span class="nowrap">' . esc_html($last) . sm_verified_badge($size) . '</span>'; // phpcs:ignore -- escaped
