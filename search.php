<?php if (!defined('ABSPATH')) exit;
/** Search hub for researchers and policy makers. Markup: components/search/*. */
$facets = suaramaritim_search_facets();
get_header();
?>
<?php sm_component('search/hero', array('facets' => $facets)); ?>

<div class="container">
  <?php sm_component('search/filters', array('facets' => $facets)); ?>

  <div class="layout-grid search-layout">
    <section class="search-main" aria-label="Hasil pencarian">
      <?php sm_component('search/results'); ?>
    </section>
    <?php sm_component('search/rail', array('facets' => $facets)); ?>
  </div>
</div>
<?php get_footer(); ?>
