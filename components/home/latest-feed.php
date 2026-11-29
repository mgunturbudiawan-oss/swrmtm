<?php if (!defined('ABSPATH')) exit;
/**
 * "Berita Terkini" with the in-feed blocks (ad, Maritim TV, aggregation) and the load-more button.
 * Behaviour: assets/js/components/load-more.js
 * Props: items, title, url, has_more (bool), next_offset (int),
 *        ad_after, tv (array: items, title, url, after), agg (array: items, block, after)
 */
$p = sm_props($props, array(
    'items' => array(), 'title' => '', 'url' => '', 'has_more' => false, 'next_offset' => 0,
    'ad_after' => 2, 'tv' => array(), 'agg' => array(), 'foto' => array(),
));
$foto = sm_props($p['foto'], array('items' => array(), 'title' => '', 'url' => '', 'after' => 5));
$tv = sm_props($p['tv'], array('items' => array(), 'title' => '', 'url' => '', 'after' => 4));
$agg = sm_props($p['agg'], array('items' => array(), 'block' => null, 'after' => 7));
?>
<section class="main-block">
  <?php sm_component('ui/section-head', array('title' => $p['title'], 'url' => $p['url'])); ?>
  <div class="feed" id="latest-feed">
    <?php foreach ($p['items'] as $n => $it) :
      sm_component('cards/feed-item', array('item' => $it));
      $pos = $n + 1; // 1-based position in the feed

      if ($pos === (int) $p['ad_after'] && sm_ad_active('home_infeed')) : ?><div class="feed-block"><?php sm_component('ui/ad', array('slot' => 'home_infeed')); ?></div><?php endif;

      if ($pos === (int) $tv['after']) sm_component('home/infographic-block', $tv);
      if ($pos === (int) $agg['after']) sm_component('home/agg-block', $agg);
      if ($foto['items'] && $pos === (int) $foto['after']) sm_component('home/photo-block', $foto);
    endforeach; ?>
  </div>
  <?php if ($p['has_more']) : ?>
    <div class="load-more-wrap">
      <button type="button" class="load-more js-load-more" data-offset="<?php echo esc_attr($p['next_offset']); ?>"><?php echo esc_html(sm_opt('home_loadmore_label')); ?></button>
    </div>
  <?php endif; ?>
</section>
