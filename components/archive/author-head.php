<?php if (!defined('ABSPATH')) exit;
/**
 * Archive heading for an author (fallback; /penulis/ uses author.php).
 * Props: author_id, title
 */
$aid = (int) $props['author_id'];
$title = $props['title'];
$bio = get_the_author_meta('description', $aid);
?>
<div class="author-head">
  <div class="author-avatar"><?php echo get_avatar($aid, 88); ?></div>
  <div class="author-info">
    <span class="author-role">Penulis</span>
    <h1><?php echo sm_name_with_badge($title, sm_author_verified($aid), 22); // phpcs:ignore -- escaped inside ?></h1>
    <?php if ($bio) : ?><p class="author-bio"><?php echo esc_html($bio); ?></p><?php endif; ?>
    <p class="author-count"><?php echo number_format_i18n(count_user_posts($aid, 'post', true)); ?> berita ditulis</p>
  </div>
</div>
