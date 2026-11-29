<?php if (!defined('ABSPATH')) exit;
/**
 * Article text with the "Baca Juga" box in the middle and the optional in-article ad after paragraph N.
 * Props: baca_juga (items)
 */
$body = apply_filters('the_content', get_the_content());
if (sm_ad_active('article_middle')) $body = suaramaritim_insert_after_paragraph($body, sm_render('ui/ad', array('slot' => 'article_middle')), (int) sm_opt('ad_article_middle_after'));
$body = suaramaritim_insert_baca_juga($body, $props['baca_juga'] ?? array());
if (function_exists('sm_is_photo_post') && sm_is_photo_post()) { sm_component('article/photo-story', array('body' => $body)); return; } // Berita Foto
?>
<div class="entry-content">
  <?php echo $body; // phpcs:ignore -- filtered post content ?>
</div>
