<?php if (!defined('ABSPATH')) exit;
/**
 * Author photo, name with badge, counters and the follow button.
 * Props: author_id
 */
$aid = (int) $props['author_id'];
$name = sm_author_name($aid);
$verified = sm_author_verified($aid);
$count = count_user_posts($aid, 'post', true);
$followers = sm_author_followers_count($aid);
?>
<header class="author-hero">
  <div class="author-hero-photo"><?php echo get_avatar($aid, 192, '', esc_attr($name), array('loading' => 'eager')); ?></div>
  <div class="author-hero-text">
    <h1><?php echo sm_name_with_badge($name, $verified, 22); // phpcs:ignore -- escaped inside ?></h1>
    <p class="author-hero-stats"><strong><?php echo esc_html(number_format_i18n($count)); ?></strong> berita &middot; <strong class="js-follow-count" data-author="<?php echo (int) $aid; ?>"><?php echo esc_html(number_format_i18n($followers)); ?></strong> pengikut</p>
  </div>
  <div class="author-hero-actions"><?php sm_component('ui/follow-author-button', array('author_id' => $aid)); ?></div>
</header>
