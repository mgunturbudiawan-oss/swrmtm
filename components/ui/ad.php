<?php if (!defined('ABSPATH')) exit;
/**
 * Advertisement slot. Widgets in the slot's widget area win over the code in the settings.
 * Props: slot (string, see suaramaritim_ad_slots())
 */
$slot = (string) ($props['slot'] ?? '');
$area = 'ad-' . str_replace('_', '-', $slot);
$has_widgets = is_active_sidebar($area);
$code = sm_opt('ad_' . $slot . '_code');
$image = sm_opt('ad_' . $slot . '_image');
if (!$has_widgets && (!sm_opt('ad_' . $slot . '_enable') || (trim((string) $code) === '' && !$image))) return;

$device = sm_opt('ad_' . $slot . '_device');
$classes = 'ad-slot ad-' . str_replace('_', '-', $slot);
if ($device === 'desktop') $classes .= ' ad-desktop-only';
if ($device === 'mobile') $classes .= ' ad-mobile-only';
$label = sm_opt('ad_label');
?>
<div class="<?php echo esc_attr($classes); ?>" data-ad-slot="<?php echo esc_attr($slot); ?>"><?php if ($slot === 'mobile_sticky') : ?><button type="button" class="ad-close js-ad-close" aria-label="Tutup iklan">&times;</button><?php endif; ?><?php if ($label) : ?><span class="ad-label"><?php echo esc_html($label); ?></span><?php endif; ?><div class="ad-inner"><?php if ($has_widgets) dynamic_sidebar($area); elseif ($image) sm_component('ui/ad-banner', array('slot' => $slot)); else echo $code; // phpcs:ignore -- admin-supplied ad code, sanitized on save ?></div></div>
