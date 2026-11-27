<?php if (!defined('ABSPATH')) exit;
/**
 * Image banner for an ad slot (uploaded in /akun/iklan/, cropped to the slot size).
 * Props: slot
 */
$slot = (string) ($props['slot'] ?? '');
$src = (string) sm_opt('ad_' . $slot . '_image');
if ($src === '') return;
$link = (string) sm_opt('ad_' . $slot . '_link');
$sizes = sm_ad_sizes($slot);
$key = (string) sm_opt('ad_' . $slot . '_size');
$size = $sizes[$key] ?? (reset($sizes) ?: array(0, 0));
$alt = (string) sm_opt('ad_' . $slot . '_alt') ?: 'Iklan';
$img = '<img class="ad-banner" src="' . esc_url($src) . '" alt="' . esc_attr($alt) . '"' . ($size[0] ? ' width="' . (int) $size[0] . '" height="' . (int) $size[1] . '"' : '') . ' loading="lazy" decoding="async">';
if ($link) : ?><a class="ad-banner-link" href="<?php echo esc_url($link); ?>" target="_blank" rel="sponsored noopener"><?php echo $img; // phpcs:ignore -- escaped above ?></a><?php else : echo $img; endif; // phpcs:ignore
