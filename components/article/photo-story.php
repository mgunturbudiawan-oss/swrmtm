<?php if (!defined('ABSPATH')) exit;
/**
 * Body of a photo story (Berita Foto): the text with its photos, each opening in the zoom lightbox.
 * Behaviour: assets/js/components/article/photo-story.js
 * Props: body (filtered post content html)
 */
$p = sm_props($props, array('body' => ''));
$count = sm_photo_count(get_the_ID());
?>
<div class="entry-content photo-story">
  <?php if ($count > 1) : ?><p class="ps-meta"><?php echo sm_icon_camera(16); ?><strong><?php echo (int) $count; ?> foto</strong> &middot; ketuk foto untuk memperbesar</p><?php endif; ?>
  <?php echo $p['body']; // phpcs:ignore -- filtered post content ?>
</div>
