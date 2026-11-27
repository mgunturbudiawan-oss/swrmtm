<?php if (!defined('ABSPATH')) exit;
/**
 * Article heading: category kicker, title, dek, author line and member actions.
 * Props: post (WP_Post), cats (WP_Term[])
 */
$cats = $props['cats'] ?? get_the_category();
?>
<header class="entry-header" data-post-id="<?php the_ID(); ?>">
  <?php if ($cats) : ?><a class="kicker" href="<?php echo esc_url(get_category_link($cats[0]->term_id)); ?>"><?php echo esc_html($cats[0]->name); ?></a><?php endif; ?>
  <h1><?php the_title(); ?></h1>
  <?php if (has_excerpt()) : ?><p class="dek"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
  <div class="post-meta">
    <?php sm_component('article/author-card', array('user_id' => (int) get_post_field('post_author'), 'post' => get_post())); ?>
    <?php if (function_exists('sm_members_enabled')) : ?><span class="m-actions"><?php sm_component('ui/bookmark-button', array('post_id' => get_the_ID())); if ($cats) sm_component('ui/follow-button', array('term_id' => $cats[0]->term_id)); ?></span><?php endif; ?>
  </div>
</header>
