<?php if (!defined('ABSPATH')) exit;
/**
 * Flash / form notice box.
 * Props: notice (array: type, text)
 */
$notice = $props['notice'] ?? null;
if (!$notice) return;
?>
<?php if ($notice) : ?><div class="m-notice m-notice-<?php echo esc_attr($notice['type']); ?>" role="<?php echo $notice['type'] === 'error' ? 'alert' : 'status'; ?>"><?php echo esc_html($notice['text']); ?></div><?php endif; ?>
