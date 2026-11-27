<?php if (!defined('ABSPATH')) exit;
/**
 * Author page (/penulis/{slug}/): automatic cover, profile, follow button,
 * stories on the left and the author profile on the right (instead of the sidebar).
 */
$aid = get_queried_object_id();
$paged = max(1, (int) get_query_var('paged'));
get_header();
?>
<?php sm_component('author/cover', array('author_id' => $aid)); ?>
<div class="container">
  <?php sm_component('author/hero', array('author_id' => $aid)); ?>

  <div class="layout-grid archive-layout author-layout">
    <?php sm_component('author/list', array('author_id' => $aid, 'paged' => $paged)); ?>
    <?php sm_component('author/panel', array('author_id' => $aid)); ?>
  </div>
</div>
<?php get_footer(); ?>
