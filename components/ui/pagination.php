<?php if (!defined('ABSPATH')) exit;
/**
 * Numbered pagination for the main query.
 * Props: label (aria-label)
 */
$p = sm_props($props, array('label' => 'Halaman'));
$links = paginate_links(array('prev_text' => '&larr; Sebelumnya', 'next_text' => 'Berikutnya &rarr;', 'type' => 'array', 'mid_size' => 1));
if (!$links) return;
?>
<nav class="pagination" aria-label="<?php echo esc_attr($p['label']); ?>">
  <?php foreach ($links as $link) echo $link; // phpcs:ignore -- core markup ?>
</nav>
