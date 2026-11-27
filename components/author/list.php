<?php if (!defined('ABSPATH')) exit;
/**
 * "Berita dari <penulis>": the author's stories (main query) with pagination.
 * Props: author_id, paged (int)
 */
$p = sm_props($props, array('author_id' => 0, 'paged' => 1));
$name = sm_author_name((int) $p['author_id']);
?>
<section class="archive-main">
  <h2 class="author-list-title">Berita dari <?php echo esc_html($name); ?><?php if ($p['paged'] > 1) : ?> <span class="archive-page">Halaman <?php echo (int) $p['paged']; ?></span><?php endif; ?></h2>
  <?php if (have_posts()) : ?>
    <div class="feed">
      <?php $i = 0; $ad_after = max(1, (int) sm_opt('ad_archive_infeed_after'));
      while (have_posts()) : the_post();
        sm_component('cards/feed-item', array('item' => suaramaritim_item_from_post(get_post(), 'suaramaritim-card')));
        $i++;
        if ($i === $ad_after && sm_ad_active('archive_infeed')) { echo '<div class="feed-block">'; sm_component('ui/ad', array('slot' => 'archive_infeed')); echo '</div>'; }
      endwhile; ?>
    </div>
    <?php sm_component('ui/pagination'); ?>
  <?php else : ?>
    <div class="no-results"><h2>Belum ada berita</h2><p>Penulis ini belum menerbitkan berita.</p></div>
  <?php endif; ?>
</section>
