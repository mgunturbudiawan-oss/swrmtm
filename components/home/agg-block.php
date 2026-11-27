<?php if (!defined('ABSPATH')) exit;
/**
 * Second block inside the feed: news aggregated from another site, or a category of this site.
 * Props: items (items), block (array: from, title, url, link, external)
 */
$agg_items = $props['items'] ?? array();
$agg_block = $props['block'] ?? null;
if (!$agg_items || !$agg_block) return;
$agg_top = array_slice($agg_items, 0, 3);
$agg_rest = array_slice($agg_items, 3);
$ext = $agg_block['external'] ? ' target="_blank" rel="noopener"' : '';
?>
<section class="feed-block agg-block<?php echo $agg_block['external'] ? '' : ' is-local'; ?>" aria-label="<?php echo esc_attr(trim($agg_block['from'] . ' ' . $agg_block['title'])); ?>">
  <div class="agg-head">
    <h2><?php if ($agg_block['from']) : ?><span class="agg-from"><?php echo esc_html($agg_block['from']); ?></span> <?php endif; ?><?php echo esc_html($agg_block['title']); ?></h2>
    <a href="<?php echo esc_url($agg_block['url']); ?>"<?php echo $ext; // phpcs:ignore ?>><?php echo esc_html($agg_block['link']); ?> &rarr;</a>
  </div>
  <div class="agg-grid">
    <?php foreach ($agg_top as $ag) : ?>
      <article class="agg-card">
        <a href="<?php echo esc_url($ag['url']); ?>"<?php echo $ext; // phpcs:ignore ?>>
          <span class="thumb"><?php if ($ag['img']) : ?><img src="<?php echo esc_url($ag['img']); ?>" alt="<?php echo esc_attr($ag['title']); ?>" loading="lazy" decoding="async"><?php endif; ?></span>
          <?php if ($ag['cat']) : ?><span class="badge"><?php echo esc_html($ag['cat']); ?></span><?php endif; ?>
          <h3><?php echo esc_html($ag['title']); ?></h3>
        </a>
        <div class="meta"><time datetime="<?php echo esc_attr($ag['iso']); ?>"><?php echo esc_html($ag['time']); ?></time></div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if ($agg_rest) : ?>
    <ul class="agg-list">
      <?php foreach ($agg_rest as $ag) : ?>
        <li><a href="<?php echo esc_url($ag['url']); ?>"<?php echo $ext; // phpcs:ignore ?>><?php echo esc_html($ag['title']); ?></a><time datetime="<?php echo esc_attr($ag['iso']); ?>"><?php echo esc_html($ag['time']); ?></time></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
