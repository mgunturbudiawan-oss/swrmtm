<?php if (!defined('ABSPATH')) exit;
/**
 * Homepage sidebar (sticky): ads, Berita Pasar, Opini, newsletter, widgets.
 * Behaviour: assets/js/components/sticky-sidebar.js
 * Props: market (array: items, title), opinion (array: items, title, url)
 */
$p = sm_props($props, array('market' => array(), 'opinion' => array()));
?>
<aside class="split-4 side-col" aria-label="Sidebar">
  <div class="side-sticky">
    <?php sm_component('ui/ad', array('slot' => 'sidebar_top')); ?>
    <?php sm_component('widgets/market-news', $p['market']); ?>
    <?php sm_component('widgets/opinion-list', $p['opinion']); ?>
    <?php sm_component('widgets/newsletter'); ?>
    <?php if (is_active_sidebar('sidebar-home')) dynamic_sidebar('sidebar-home'); ?>
    <?php sm_component('ui/ad', array('slot' => 'sidebar_bottom')); ?>
  </div>
</aside>
