<?php if (!defined('ABSPATH')) exit;
/**
 * Site footer: logo + about on the left, menu columns on the right, widgets, copyright bar.
 */
?>
<footer class="site-footer">
  <div class="container footer-wrap">
    <?php sm_component('footer/brand'); ?>
    <?php sm_component('footer/nav'); ?>
  </div>
  <?php sm_component('footer/widgets'); ?>
  <?php sm_component('footer/bar'); ?>
</footer>
