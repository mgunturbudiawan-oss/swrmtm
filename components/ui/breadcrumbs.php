<?php if (!defined('ABSPATH')) exit;
/**
 * Breadcrumb trail. "Beranda" is always first.
 * Props: trail (array of ['label' => string, 'url' => string]; an item without url is the current page)
 */
$p = sm_props($props, array('trail' => array()));
?>
<nav class="breadcrumbs" aria-label="Breadcrumb">
  <a href="<?php echo esc_url(home_url('/')); ?>">Beranda</a>
  <?php foreach ($p['trail'] as $crumb) : ?><span aria-hidden="true">/</span><?php if (!empty($crumb['url'])) : ?><a href="<?php echo esc_url($crumb['url']); ?>"><?php echo esc_html($crumb['label']); ?></a><?php else : ?><span><?php echo esc_html($crumb['label']); ?></span><?php endif; ?><?php endforeach; ?>
</nav>
