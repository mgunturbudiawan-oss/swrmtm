<?php if (!defined('ABSPATH')) exit;
/**
 * Sidebar for articles, archives and pages: Terpopuler, Opini, newsletter, widgets.
 * Data: sm_sidebar_data() (inc/data.php). Props: popular (items), opinion (array: items, title, url)
 */
$p = sm_props($props, sm_sidebar_data());
?>
<aside class="rail side-col" aria-label="Sidebar">
  <?php sm_component('ui/ad', array('slot' => 'sidebar_top')); ?>

  <?php if ($p['popular']) : ?>
  <section>
    <?php sm_component('widgets/popular-list', array('items' => $p['popular'])); ?>
  </section>
  <?php endif; ?>

  <?php sm_component('widgets/opinion-list', $p['opinion']); ?>
  <?php sm_component('widgets/newsletter'); ?>
  <?php if (is_active_sidebar('main-sidebar')) dynamic_sidebar('main-sidebar'); ?>
  <?php sm_component('ui/ad', array('slot' => 'sidebar_bottom')); ?>
</aside>
