<?php if (!defined('ABSPATH')) exit;
/**
 * "Top Stories": one big story and a list of three.
 * Props: main (item), list (items), title, url
 */
$p = sm_props($props, array('main' => null, 'list' => array(), 'title' => '', 'url' => ''));
$top_main = $p['main'];
$top_list = $p['list'];
?>
<section class="main-block">
  <?php sm_component('ui/section-head', array('title' => $p['title'], 'url' => $p['url'])); ?>
  <div class="top-stories">
    <article class="ts-main">
      <a class="group" href="<?php echo esc_url($top_main['url']); ?>">
        <span class="thumb"><img src="<?php echo esc_url($top_main['img']); ?>" alt="" loading="lazy"></span>
        <h3><?php echo esc_html($top_main['title']); ?></h3>
      </a>
      <?php sm_component('ui/meta', array('item' => $top_main)); ?>
    </article>
    <div class="ts-list">
      <?php foreach ($top_list as $it) : ?>
        <article class="ts-item">
          <a href="<?php echo esc_url($it['url']); ?>"><h3><?php echo esc_html($it['title']); ?></h3></a>
          <?php sm_component('ui/meta', array('item' => $it)); ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
