<?php if (!defined('ABSPATH')) exit;
/** Layout (bottom half): closes <main> and #sm-page (opened in header.php), then the site footer. */
?></main>
<?php sm_component('ui/ad', array('slot' => 'footer_top')); ?>
</div><div class="sr-announcer screen-reader-text" aria-live="polite" aria-atomic="true"></div>
<?php sm_component('footer/site-footer'); ?>
<?php if (sm_opt('spa_navigation')) sm_component('layout/skeletons'); ?>
<?php wp_footer(); ?>
</body>
</html>
