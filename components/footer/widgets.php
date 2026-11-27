<?php if (!defined('ABSPATH')) exit;
/**
 * Footer widget area.
 */
if (!is_active_sidebar('footer-1')) return;
?>
<div class="container footer-widgets"><?php dynamic_sidebar('footer-1'); ?></div>
