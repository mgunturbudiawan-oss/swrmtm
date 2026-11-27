<?php if (!defined('ABSPATH')) exit;
/**
 * Site logo. context 'header' prints the desktop + mobile versions (CSS shows the right one);
 * 'footer' prints the light version. Falls back to the WordPress logo, then the site name.
 * Props: context ('header'|'footer')
 */
$context = $props['context'] ?? 'header';
$desktop = sm_opt('logo_desktop');
$mobile = sm_opt('logo_mobile');
$core = has_custom_logo() ? wp_get_attachment_image_url(get_theme_mod('custom_logo'), 'full') : '';
$text = '<span class="brand-name">' . esc_html(get_bloginfo('name') ?: 'SuaraMaritim') . '</span>';
$hd = (int) sm_opt('logo_desktop_height');
$hm = (int) sm_opt('logo_mobile_height');

if ($context === 'footer') {
    $url = sm_opt('logo_footer') ?: ($desktop ?: $core);
    if ($url) sm_component('ui/logo-box', array('url' => $url, 'class' => 'site-logo logo-footer', 'height' => $hd));
else echo $text; // phpcs:ignore -- escaped above
    return;
}
// The header is white on every screen size, so it uses the dark logo ("logo_mobile") everywhere;
// the light logo ("logo_desktop") is for navy backgrounds (footer, full-screen menu).
$d = $mobile ?: ($core ?: $desktop);
$m = $mobile ?: ($core ?: $desktop);
if (!$d && !$m) { echo $text; return; } // phpcs:ignore
sm_component('ui/logo-box', array('url' => $d, 'class' => 'site-logo logo-desktop', 'height' => $hd));
sm_component('ui/logo-box', array('url' => $m, 'class' => 'site-logo logo-mobile', 'height' => $hm));
