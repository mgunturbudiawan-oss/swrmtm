<?php if (!defined('ABSPATH')) exit;
/**
 * One logo image in a .logo-box. height is the height of the VISIBLE artwork: the JS module
 * (assets/js/components/ui/logo-box.js) crops the transparent margin so logos line up exactly.
 * Props: url, class, height (px)
 */
$p = sm_props($props, array('url' => '', 'class' => '', 'height' => 18));
$alt = get_bloginfo('name');
$h = (int) $p['height'];
$id = attachment_url_to_postid($p['url']);
// Full-size file without srcset: logos are small files and must stay sharp on high-density screens.
$meta = $id ? wp_get_attachment_metadata($id) : null;
$dims = ($meta && !empty($meta['width'])) ? ' width="' . (int) $meta['width'] . '" height="' . (int) $meta['height'] . '"' : '';
?>
<span class="logo-box site-logo <?php echo esc_attr($p['class']); ?>" data-h="<?php echo (int) $h; ?>" style="height:<?php echo (int) $h; ?>px"><img src="<?php echo esc_url($p['url']); ?>" alt="<?php echo esc_attr($alt); ?>"<?php echo $dims; // phpcs:ignore -- integers ?> style="height:<?php echo (int) $h; ?>px" loading="eager" decoding="async" fetchpriority="high"></span>
