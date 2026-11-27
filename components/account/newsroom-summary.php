<?php if (!defined('ABSPATH')) exit;
/**
 * "Ruang Redaksi" box on the account dashboard (writers, editors, admins only).
 */
if (!function_exists('sm_nr_enabled') || !sm_nr_enabled()) return;
$counts = sm_nr_counts(true);
$statuses = sm_nr_statuses();
$recent = get_posts(array('post_type' => 'post', 'post_status' => array('publish', 'future', 'draft', 'pending', 'private'), 'author' => get_current_user_id(), 'numberposts' => 4, 'orderby' => 'modified'));
?>
<section class="acc-box nr-summary">
  <div class="acc-box-head"><h2>Ruang Redaksi</h2><a href="<?php echo esc_url(sm_account_url('berita')); ?>">Kelola berita &rarr;</a></div>
  <div class="nr-summary-stats">
    <?php foreach (array('publish', 'draft', 'pending', 'future') as $s) : ?>
      <a href="<?php echo esc_url(sm_account_url('berita', array('status' => $s, 'milik' => 1))); ?>"><strong><?php echo (int) $counts[$s]; ?></strong><span><?php echo esc_html($statuses[$s]); ?></span></a>
    <?php endforeach; ?>
  </div>
  <?php if ($recent) : ?>
    <ul class="nr-summary-list">
      <?php foreach ($recent as $p) : ?>
        <li><a href="<?php echo esc_url(sm_account_url('tulis', array('id' => $p->ID))); ?>" data-no-router><?php echo esc_html($p->post_title ?: '(Tanpa judul)'); ?></a><span class="nr-status s-<?php echo esc_attr($p->post_status); ?>"><?php echo esc_html($statuses[$p->post_status] ?? $p->post_status); ?></span></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <a class="m-submit is-inline" href="<?php echo esc_url(sm_account_url('tulis')); ?>" data-no-router><?php echo sm_icon('plus', 16); // phpcs:ignore ?>Tulis berita baru</a>
</section>
