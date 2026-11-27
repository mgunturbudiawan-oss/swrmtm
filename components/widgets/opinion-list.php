<?php if (!defined('ABSPATH')) exit;
/**
 * "Opini" sidebar list: first opinion with a photo.
 * Props: items (items), title, url (link to the category)
 */
$p = sm_props($props, array('items' => array(), 'title' => sm_opt('home_opinion_title'), 'url' => ''));
if (!$p['items']) return;
$opinion = $p['items'];
$op_link = $p['url'];
?>
        <section class="side-opinion" aria-label="<?php echo esc_attr($p['title']); ?>">
  <div class="side-head"><span class="bar"></span><h2><?php echo esc_html($p['title']); ?></h2></div>
  <?php foreach ($opinion as $n => $op) : ?>
    <article class="op-item<?php echo $n === 0 ? ' is-first' : ''; ?>">
      <a href="<?php echo esc_url($op['url']); ?>">
        <?php if ($n === 0) : ?><span class="thumb"><img src="<?php echo esc_url($op['img']); ?>" alt="<?php echo esc_attr($op['title']); ?>" loading="lazy" decoding="async"></span><?php endif; ?>
        <h3><?php echo esc_html($op['title']); ?></h3>
      </a>
    </article>
  <?php endforeach; ?>
  <?php if ($op_link) : ?><a class="side-more" href="<?php echo esc_url($op_link); ?>"><?php echo esc_html($p['title']); ?> lainnya &rarr;</a><?php endif; ?>
</section>
