<?php if (!defined('ABSPATH')) exit;
/**
 * Footer menu columns ("Tentang Kami" and "Bantuan").
 */
?>
<nav class="footer-nav" aria-label="Menu footer">
    <div class="footer-col">
        <h3><?php echo esc_html(sm_opt('footer_col1_title')); ?></h3>
        <?php wp_nav_menu(array('theme_location' => 'footer', 'container' => false, 'depth' => 1, 'menu_class' => 'footer-links', 'fallback_cb' => 'suaramaritim_default_footer_menu')); ?>
    </div>
    <div class="footer-col">
        <h3><?php echo esc_html(sm_opt('footer_col2_title')); ?></h3>
        <?php wp_nav_menu(array('theme_location' => 'footer_help', 'container' => false, 'depth' => 1, 'menu_class' => 'footer-links', 'fallback_cb' => 'suaramaritim_default_help_menu')); ?>
    </div>
</nav>
