<?php if (!defined('ABSPATH')) exit;
/**
 * Numbered "Terpopuler" list (no photos).
 * Props: items (items), title
 */
$p = sm_props($props, array('items' => array(), 'title' => sm_opt('home_popular_title')));
if (!$p['items']) return;
?>
<?php sm_component('ui/side-head', array('title' => $p['title'])); ?>
<ol class="popular-list">
  <?php foreach ($p['items'] as $n => $it) : ?>
    <li><a href="<?php echo esc_url($it['url']); ?>"><span class="num"><?php echo (int) $n + 1; ?></span><span class="title"><?php echo esc_html($it['title']); ?></span></a></li>
  <?php endforeach; ?>
</ol>
