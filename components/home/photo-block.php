<?php if (!defined('ABSPATH')) exit;
/**
 * "Berita Foto" block in the latest-news feed: one big photo + four small ones in a mosaic.
 * Props: items (up to 5, first one is the big photo), title, url
 */
$p = sm_props($props, array('items' => array(), 'title' => '', 'url' => ''));
if (count($p['items']) < 1) return;
$tiles = array_slice($p['items'], 0, 5);
?>
<section class="feed-block photo-block" aria-label="<?php echo esc_attr($p['title']); ?>">
  <div class="pb-head">
    <span class="pb-logo"><?php echo sm_icon_camera(24); ?><?php echo esc_html($p['title']); ?></span>
    <?php if ($p['url']) : ?><a href="<?php echo esc_url($p['url']); ?>">Semua foto &rarr;</a><?php endif; ?>
  </div>
  <div class="pb-grid pb-n<?php echo count($tiles); ?>">
    <?php foreach ($tiles as $n => $it) :
      $count = sm_photo_count($it['id'] ?? 0); ?>
      <a class="pb-tile<?php echo $n === 0 ? ' is-big' : ''; ?>" href="<?php echo esc_url($it['url']); ?>">
        <img src="<?php echo esc_url($it['img']); ?>" alt="" loading="lazy" decoding="async">
        <span class="pb-shade"></span>
        <?php if ($count > 1) : ?><span class="pb-count"><?php echo sm_icon_camera(14); ?><?php echo (int) $count; ?> foto</span><?php endif; ?>
        <span class="pb-cap"><?php echo esc_html($it['title']); ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
