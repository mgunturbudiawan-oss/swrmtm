<?php if (!defined('ABSPATH')) exit;
/**
 * "Infografis" block in the latest-news feed: a swipeable carousel of small portrait cards; a tap/click zooms the
 * infographic in a lightbox (assets/js/components/home/infographic-block.js). Without JS a card opens its article.
 * Same props as the old Maritim TV block: items, title, url
 */
$p = sm_props($props, array('items' => array(), 'title' => '', 'url' => ''));
if (!$p['items']) return;
?>
<div class="feed-block tv-block ig-block">
  <div class="tv-head">
    <span class="tv-logo"><span class="dot"></span><?php echo esc_html($p['title']); ?></span>
    <?php if ($p['url']) : ?><a href="<?php echo esc_url($p['url']); ?>">Semua infografis &rarr;</a><?php endif; ?>
  </div>
  <div class="ig-carousel">
    <button type="button" class="ig-nav ig-prev" aria-label="Sebelumnya" hidden><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m15 5-7 7 7 7"/></svg></button>
    <div class="ig-track" role="list">
      <?php foreach ($p['items'] as $it) :
        // Portrait infographics must not be cropped to the 16:9 card size: use the post's own image.
        $thumb_id = !empty($it['id']) ? get_post_thumbnail_id($it['id']) : 0;
        $small = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'medium') : '';
        $full = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'full') : '';
        if (!$small) $small = $it['img'];
        if (!$full) $full = $it['img'];
      ?>
        <a class="ig-card" role="listitem" href="<?php echo esc_url($it['url']); ?>" data-full="<?php echo esc_url($full); ?>" data-title="<?php echo esc_attr($it['title']); ?>">
          <span class="thumb dark">
            <img src="<?php echo esc_url($small); ?>" alt="<?php echo esc_attr($it['title']); ?>" loading="lazy" draggable="false">
            <span class="shade"></span>
            <span class="ig-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5M11 8.5v5M8.5 11h5"/></svg></span>
          </span>
          <h4><?php echo esc_html($it['title']); ?></h4>
        </a>
      <?php endforeach; ?>
    </div>
    <button type="button" class="ig-nav ig-next" aria-label="Berikutnya" hidden><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7"/></svg></button>
  </div>
</div>
