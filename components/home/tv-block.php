<?php if (!defined('ABSPATH')) exit;
/**
 * "Maritim TV" video block shown inside the latest-news feed.
 * Props: items (items, first one is the big video), title, url
 */
$p = sm_props($props, array('items' => array(), 'title' => '', 'url' => ''));
if (!$p['items']) return;
$tv = $p['items'];
$tv_main = $tv[0];
$tv_link = $p['url'];
?>
<div class="feed-block tv-block">
  <div class="tv-head">
    <span class="tv-logo"><span class="dot"></span><?php echo esc_html($p['title']); ?></span>
    <?php if ($tv_link) : ?><a href="<?php echo esc_url($tv_link); ?>">Semua video &rarr;</a><?php endif; ?>
  </div>
  <div class="tv-grid">
    <a class="tv-main" href="<?php echo esc_url($tv_main['url']); ?>">
      <span class="thumb dark"><img src="<?php echo esc_url($tv_main['img']); ?>" alt="" loading="lazy"><span class="shade"></span><span class="play"></span><?php if (!empty($tv_main['duration'])) : ?><span class="duration"><?php echo esc_html($tv_main['duration']); ?></span><?php endif; ?></span>
      <h3><?php echo esc_html($tv_main['title']); ?></h3>
      <span class="mini-meta"><?php echo esc_html($tv_main['time']); ?></span>
    </a>
    <div class="tv-list">
      <?php foreach (array_slice($tv, 1) as $v) : ?>
        <a class="tv-item" href="<?php echo esc_url($v['url']); ?>">
          <span class="thumb dark"><img src="<?php echo esc_url($v['img']); ?>" alt="" loading="lazy"><span class="play sm"></span></span>
          <span><h4><?php echo esc_html($v['title']); ?></h4><span class="mini-meta"><?php echo esc_html($v['time']); ?></span></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
