<?php if (!defined('ABSPATH')) exit;
/** Article page. Data: sm_single_data() — markup: components/article/*. */
get_header();
?>
<div class="container">
  <?php while (have_posts()) : the_post();
    $data = sm_single_data();
    $cats = $data['cats'];
    if (sm_opt('single_breadcrumb')) sm_component('ui/breadcrumbs', array('trail' => $cats ? array(array('label' => $cats[0]->name, 'url' => get_category_link($cats[0]->term_id))) : array()));
  ?>
  <div class="layout-grid single-layout">
    <div class="single-main">
      <article id="post-<?php the_ID(); ?>" <?php post_class('single-post'); ?>>
        <?php sm_component('article/header', array('cats' => $cats)); ?>
        <?php sm_component('article/featured-image'); ?>
        <?php sm_component('ui/ad', array('slot' => 'article_top')); ?>
        <?php sm_component('article/body', array('baca_juga' => $data['baca_juga'])); ?>
        <?php sm_component('ui/ad', array('slot' => 'article_bottom')); ?>
        <?php sm_component('article/tags'); ?>
        <?php if (sm_opt('share_show')) : ?><div class="share-bottom"><?php sm_component('article/share'); ?></div><?php endif; ?>
      </article>

      <?php if (sm_opt('single_comments_show') && (comments_open() || get_comments_number())) comments_template(); ?>

      <?php sm_component('article/related', array('items' => $data['related'])); ?>
    </div>
    <?php sm_component('sidebar/default'); ?>
  </div>
  <?php endwhile; ?>
</div>
<?php get_footer(); ?>
