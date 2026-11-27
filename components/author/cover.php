<?php if (!defined('ABSPATH')) exit;
/**
 * Cover photo at the top of an author page (automatic, see sm_author_cover()).
 * Props: author_id
 */
$cover = sm_author_cover((int) $props['author_id']);
?>
<div class="author-cover"<?php if ($cover) : ?> style="background-image:url('<?php echo esc_url($cover); ?>')"<?php endif; ?>>
  <div class="author-cover-shade"></div>
</div>
