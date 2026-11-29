<?php if (!defined('ABSPATH')) exit;
/**
 * Story list of the main query: large lead story on page 1, then the feed with an in-feed ad, then pagination.
 * Props: paged (int)
 */
$paged = (int) ($props['paged'] ?? 1);
if (function_exists('sm_is_photo_archive') && sm_is_photo_archive()) { sm_component('archive/photo-grid', array('paged' => $paged)); return; } // Berita Foto
if (!have_posts()) { sm_component('archive/empty'); return; }

$i = 0;
$show_lead = sm_opt('archive_lead_show') && $paged === 1;
$ad_after = max(1, (int) sm_opt('ad_archive_infeed_after'));
while (have_posts()) : the_post();
  $it = suaramaritim_item_from_post(get_post(), $i === 0 && $show_lead ? 'suaramaritim-wide' : 'suaramaritim-card');
  if ($i === 0 && $show_lead) {
      sm_component('archive/lead', array('item' => $it));
      echo '<div class="feed">';
  } else {
      if ($i === 0) echo '<div class="feed">';
      sm_component('cards/feed-item', array('item' => $it));
  }
  $i++;
  if ($i === $ad_after && sm_ad_active('archive_infeed')) { echo '<div class="feed-block">'; sm_component('ui/ad', array('slot' => 'archive_infeed')); echo '</div>'; }
endwhile;
echo '</div>';

sm_component('ui/pagination');
