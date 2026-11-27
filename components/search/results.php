<?php if (!defined('ABSPATH')) exit;
/**
 * Search results list (main query) with an in-feed ad and pagination, or the empty state.
 */
if (!have_posts()) { sm_component('search/empty'); return; }
$paged = max(1, (int) get_query_var('paged'));
$per = (int) get_query_var('posts_per_page') ?: (int) get_option('posts_per_page');
$from = ($paged - 1) * $per + 1;
$terms = suaramaritim_search_terms();
$ad_after = max(1, (int) sm_opt('ad_archive_infeed_after'));
?>
<ol class="sr-list" start="<?php echo (int) $from; ?>">
  <?php $i = 0; while (have_posts()) : the_post(); $i++; ?>
    <?php sm_component('search/result-item', array('terms' => $terms)); ?>
    <?php if ($i === $ad_after && sm_ad_active('archive_infeed')) : ?><li class="sr-ad"><?php sm_component('ui/ad', array('slot' => 'archive_infeed')); ?></li><?php endif; ?>
  <?php endwhile; ?>
</ol>
<?php sm_component('ui/pagination', array('label' => 'Halaman hasil')); ?>
