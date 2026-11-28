<?php if (!defined('ABSPATH')) exit;
/** Index Berita: the posts page (Settings > Reading). Markup: components/indeks/list.php. */
$title = get_the_title(get_option('page_for_posts')) ?: 'Index Berita';
$paged = max(1, (int) get_query_var('paged'));
$action = get_permalink(get_option('page_for_posts')) ?: home_url('/');
get_header();
?>
<div class="container">
  <?php if (sm_opt('archive_breadcrumb')) sm_component('ui/breadcrumbs', array('trail' => array(array('label' => $title)))); ?>
  <?php sm_component('archive/header', array('title' => $title, 'paged' => $paged)); ?>
  <p class="indeks-sub">Semua berita terbaru</p>

  <div class="layout-grid archive-layout">
    <section class="archive-main">
      <?php sm_component('indeks/list', array('groups' => sm_indeks_groups(), 'filters' => sm_indeks_filters(), 'action' => $action)); ?>
    </section>
    <?php sm_component('sidebar/default'); ?>
  </div>
</div>
<?php get_footer(); ?>
