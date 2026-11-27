<?php if (!defined('ABSPATH')) exit;
/**
 * Site header: logo, toolbar (search + account), phone buttons, desktop menu and phone menu strip.
 * Behaviour: assets/js/components/header.js (sticky / fixed on scroll)
 * Props: menu_tree (array, from suaramaritim_menu_tree())
 */
$menu_tree = $props['menu_tree'] ?? suaramaritim_menu_tree();
?>
<header class="site-header" id="site-header">
  <div class="container header-row">
    <?php sm_component('header/brand'); ?>
    <?php sm_component('header/toolbar'); ?>
    <?php sm_component('header/mobile-account'); ?>
    <button type="button" class="mobile-menu-btn js-mega-open" aria-label="Buka menu">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
    </button>
  </div>
  <?php sm_component('header/primary-nav', array('menu_tree' => $menu_tree)); ?>
  <?php sm_component('header/mobile-nav', array('menu_tree' => $menu_tree)); ?>
</header>
