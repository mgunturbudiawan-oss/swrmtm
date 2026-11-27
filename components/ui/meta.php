<?php if (!defined('ABSPATH')) exit;
/**
 * Publication time line under a story.
 * Props: item (array with iso, time)
 */
$it = $props['item'];
?>
<div class="meta"><time datetime="<?php echo esc_attr($it['iso']); ?>"><?php echo esc_html($it['time']); ?></time></div>
