<?php if (!defined('ABSPATH')) exit;
/**
 * Copyright line and "Ke atas" link.
 */
?>
<div class="footer-bar">
    <div class="container footer-bar-inner">
        <p class="footer-copyright">&copy; <?php echo esc_html(wp_date('Y') . ' ' . sm_opt('copyright')); ?></p>
        <?php if (sm_opt('footer_backtotop')) : ?><a class="scroll-top" href="#site-header">Ke atas <span aria-hidden="true">&uarr;</span></a><?php endif; ?>
    </div>
</div>
