<?php if (!defined('ABSPATH')) exit;
/**
 * "Baca Juga" box placed in the middle of the article.
 * Props: items (items), title
 */
$p = sm_props($props, array('items' => array(), 'title' => sm_opt('bacajuga_title')));
if (!$p['items']) return;
$items = $p['items'];
?>
<aside class="baca-juga" aria-label="Baca juga">
  <p class="baca-juga-label"><?php echo esc_html($p['title']); ?></p>
  <ul>
    <?php foreach ($items as $it) : ?>
      <li><a href="<?php echo esc_url($it['url']); ?>"><?php echo esc_html($it['title']); ?></a></li>
    <?php endforeach; ?>
  </ul>
</aside>
