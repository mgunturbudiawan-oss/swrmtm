<?php if (!defined('ABSPATH')) exit;
/**
 * Archive heading (category, tag, date, author fallback): title, follow button, page number, description.
 * Props: title, paged (int)
 */
$p = sm_props($props, array('title' => '', 'paged' => 1));
$desc = (is_category() || is_tag() || is_tax()) ? term_description() : '';
?>
<header class="archive-head">
  <span class="sec-bar"></span>
  <?php if (is_author()) : sm_component('archive/author-head', array('author_id' => get_queried_object_id(), 'title' => $p['title'])); else : ?>
  <div class="archive-head-row">
    <h1><?php echo esc_html($p['title']); ?></h1>
    <?php if (is_category()) sm_component('ui/follow-button', array('term_id' => get_queried_object_id())); ?>
    <?php if ($p['paged'] > 1) : ?><span class="archive-page">Halaman <?php echo (int) $p['paged']; ?></span><?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($desc) : ?><div class="archive-desc"><?php echo wp_kses_post($desc); ?></div><?php endif; ?>
</header>
