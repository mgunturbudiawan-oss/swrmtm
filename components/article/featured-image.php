<?php if (!defined('ABSPATH')) exit;
/**
 * Featured photo with caption. Hidden when the article embeds a [video].
 */
if (!has_post_thumbnail() || has_shortcode(get_post()->post_content, 'video')) return;
?>
<figure class="post-thumbnail">
  <?php the_post_thumbnail('suaramaritim-wide', array('fetchpriority' => 'high', 'loading' => 'eager', 'decoding' => 'async')); ?>
  <?php if (get_the_post_thumbnail_caption()) : ?><figcaption><?php the_post_thumbnail_caption(); ?></figcaption><?php endif; ?>
</figure>
