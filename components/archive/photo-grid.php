<?php if (!defined('ABSPATH')) exit;
/**
 * Berita Foto category page: a grid of photo stories (the first one big on page 1), then pagination.
 * Props: paged (int)
 */
$paged = (int) ($props['paged'] ?? 1);
if (!have_posts()) { sm_component('archive/empty'); return; }
$i = 0;
?>
<div class="photo-grid">
<?php while (have_posts()) : the_post();
  $it = suaramaritim_item_from_post(get_post(), 'suaramaritim-wide');
  $count = sm_photo_count($it['id']);
  $big = ($i === 0 && $paged === 1); ?>
  <article class="pg-card<?php echo $big ? ' is-big' : ''; ?>">
    <a class="pg-thumb" href="<?php echo esc_url($it['url']); ?>">
      <img src="<?php echo esc_url($it['img']); ?>" alt="" loading="<?php echo $i < 2 ? 'eager' : 'lazy'; ?>" decoding="async">
      <?php if ($count > 1) : ?><span class="pb-count"><?php echo sm_icon_camera(14); ?><?php echo (int) $count; ?> foto</span><?php endif; ?>
    </a>
    <div class="pg-body">
      <a href="<?php echo esc_url($it['url']); ?>"><h3><?php echo esc_html($it['title']); ?></h3></a>
      <div class="meta"><time datetime="<?php echo esc_attr($it['iso']); ?>"><?php echo esc_html($it['time']); ?></time></div>
    </div>
  </article>
<?php $i++; endwhile; ?>
</div>
<?php sm_component('ui/pagination');
