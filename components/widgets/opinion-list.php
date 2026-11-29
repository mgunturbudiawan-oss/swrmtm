<?php if (!defined('ABSPATH')) exit;
/**
 * "Opini" sidebar list: every opinion with a round photo, its title and the author's name underneath.
 * Props: items (items), title, url (link to the category)
 */
$p = sm_props($props, array('items' => array(), 'title' => sm_opt('home_opinion_title'), 'url' => ''));
if (!$p['items']) return;
$opinion = $p['items'];
$op_link = $p['url'];
?>
<section class="side-opinion" aria-label="<?php echo esc_attr($p['title']); ?>">
  <div class="side-head"><span class="bar"></span><h2><?php echo esc_html($p['title']); ?></h2></div>
  <?php foreach ($opinion as $op) : ?>
    <article class="op-item">
      <a href="<?php echo esc_url($op['url']); ?>">
        <span class="op-thumb"><img src="<?php echo esc_url($op['img']); ?>" alt="" loading="lazy" decoding="async"></span>
        <span class="op-body">
          <h3><?php echo esc_html($op['title']); ?></h3>
          <?php if (!empty($op['author'])) : ?><span class="op-writer">Ditulis oleh: <?php echo esc_html($op['author']); ?></span><?php endif; ?>
        </span>
      </a>
    </article>
  <?php endforeach; ?>
  <?php if ($op_link) : ?><a class="side-more" href="<?php echo esc_url($op_link); ?>"><?php echo esc_html($p['title']); ?> lainnya &rarr;</a><?php endif; ?>
</section>
