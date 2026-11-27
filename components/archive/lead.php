<?php if (!defined('ABSPATH')) exit;
/**
 * First story of an archive page, large.
 * Props: item
 */
$it = $props['item'];
?>
<article class="archive-lead">
  <a class="thumb" href="<?php echo esc_url($it['url']); ?>"><img src="<?php echo esc_url($it['img']); ?>" alt="<?php echo esc_attr($it['title']); ?>" fetchpriority="high" decoding="async"></a>
  <div class="archive-lead-body">
    <?php if (!is_category()) : ?><a class="badge" href="<?php echo esc_url($it['cat_url']); ?>"><?php echo esc_html($it['cat']); ?></a><?php endif; ?>
    <h2><a href="<?php echo esc_url($it['url']); ?>"><?php echo esc_html($it['title']); ?></a></h2>
    <div class="meta"><time datetime="<?php echo esc_attr($it['iso']); ?>"><?php echo esc_html($it['time']); ?></time></div>
  </div>
</article>
