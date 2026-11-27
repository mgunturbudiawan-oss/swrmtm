<?php if (!defined('ABSPATH')) exit;
/**
 * Section heading with the yellow bar (homepage blocks).
 * Props: title (string), url (string, optional), label (string, link text)
 */
$p = sm_props($props, array('title' => '', 'url' => '', 'label' => 'Lihat semua'));
?>
<div class="sec-head"><span class="sec-bar"></span><div class="sec-head-row"><h2><?php echo esc_html($p['title']); ?></h2><?php if ($p['url']) : ?><a href="<?php echo esc_url($p['url']); ?>"><?php echo esc_html($p['label']); ?> &rarr;</a><?php endif; ?></div></div>
