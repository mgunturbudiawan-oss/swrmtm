<?php if (!defined('ABSPATH')) exit;
/** Archives (category, tag, date) and the fallback for every other list. Markup: components/archive/*. */
$data = sm_archive_data();
get_header();
?>
<div class="container">
  <?php if (sm_opt('archive_breadcrumb')) sm_component('ui/breadcrumbs', array('trail' => array(array('label' => $data['crumb'])))); ?>
  <?php sm_component('archive/header', array('title' => $data['title'], 'paged' => $data['paged'])); ?>

  <div class="layout-grid archive-layout">
    <section class="archive-main">
      <?php sm_component('archive/list', array('paged' => $data['paged'])); ?>
    </section>
    <?php sm_component('sidebar/default'); ?>
  </div>
</div>
<?php get_footer(); ?>
