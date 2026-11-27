<?php if (!defined('ABSPATH')) exit;
/**
 * Small heading used in sidebars and lists.
 * Props: title (string), after (string, pre-escaped HTML appended inside the <h2>)
 */
$p = sm_props($props, array('title' => '', 'after' => ''));
?>
<div class="side-head"><span class="bar"></span><h2><?php echo esc_html($p['title']); ?><?php echo $p['after']; // phpcs:ignore -- pre-escaped by the caller ?></h2></div>
