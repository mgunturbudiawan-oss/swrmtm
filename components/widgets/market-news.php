<?php if (!defined('ABSPATH')) exit;
/**
 * "Berita Pasar" sidebar list: first story with a photo.
 * Props: items (items), title
 */
$p = sm_props($props, array('items' => array(), 'title' => sm_opt('home_market_title')));
if (!$p['items']) return;
$market_news = $p['items'];
?>
        <section class="side-market">
  <div class="side-head"><span class="bar"></span><h2><?php echo esc_html($p['title']); ?></h2></div>
  <?php foreach ($market_news as $n => $it) : ?>
    <a class="side-item<?php echo $n === 0 ? ' is-first' : ''; ?>" href="<?php echo esc_url($it['url']); ?>">
      <?php if ($n === 0) : ?><span class="thumb"><img src="<?php echo esc_url($it['img']); ?>" alt="" loading="lazy"></span><?php endif; ?>
      <h3><?php echo esc_html($it['title']); ?></h3>
      <?php sm_component('ui/meta', array('item' => $it)); ?>
    </a>
  <?php endforeach; ?>
</section>
