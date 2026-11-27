<?php if (!defined('ABSPATH')) exit;
/**
 * News list item: photo on the left, category, title and time on the right.
 * Props: item (array from suaramaritim_items() / suaramaritim_item_from_post())
 */
$it = $props['item'];
?>
<article class="feed-item">
  <?php /* thumb uses skeleton shimmer until the image loads */ ?>
  <a class="thumb" href="<?php echo esc_url($it['url']); ?>"><img src="<?php echo esc_url($it['img']); ?>" alt="" loading="lazy"></a>
  <div class="feed-body">
    <?php if (!is_category()) : // on a category page every item has the same label ?>
    <a class="badge" href="<?php echo esc_url($it['cat_url']); ?>"><?php echo esc_html($it['cat']); ?></a>
    <?php endif; ?>
    <a href="<?php echo esc_url($it['url']); ?>"><h3><?php echo esc_html($it['title']); ?></h3></a>
    <div class="meta"><time datetime="<?php echo esc_attr($it['iso']); ?>"><?php echo esc_html($it['time']); ?></time></div>
  </div>
</article>
<?php
