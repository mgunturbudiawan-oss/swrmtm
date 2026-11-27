<?php if (!defined('ABSPATH')) exit;
/**
 * "Berita Terkait": vertical list under the comments.
 * Props: items (items), title
 */
$p = sm_props($props, array('items' => array(), 'title' => sm_opt('related_title')));
if (!$p['items']) return;
?>
      <section class="related-list" aria-label="Berita terkait">
  <?php sm_component('ui/side-head', array('title' => $p['title'])); ?>
  <div class="feed">
    <?php foreach ($p['items'] as $it) sm_component('cards/feed-item', array('item' => $it)); ?>
  </div>
</section>
