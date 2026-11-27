<?php if (!defined('ABSPATH')) exit;
/**
 * Static page (inside the loop): title, photo and content.
 */
?>
<article class="single-post page-post">
  <h1><?php the_title(); ?></h1>
  <?php if (has_post_thumbnail()) : ?><figure class="post-thumbnail"><?php the_post_thumbnail('suaramaritim-wide'); ?></figure><?php endif; ?>
  <div class="entry-content"><?php the_content(); ?></div>
</article>
