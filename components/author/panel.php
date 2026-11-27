<?php if (!defined('ABSPATH')) exit;
/**
 * "Profil Penulis" box that replaces the sidebar on author pages.
 * Props: author_id
 */
$aid = (int) $props['author_id'];
$name = sm_author_name($aid);
$verified = sm_author_verified($aid);
$count = count_user_posts($aid, 'post', true);
$followers = sm_author_followers_count($aid);
$user = get_userdata($aid);
$bio = get_the_author_meta('description', $aid);
$web = $user ? $user->user_url : '';
$cats = sm_author_top_categories($aid, 6);
$latest = get_posts(array('author' => $aid, 'numberposts' => 1, 'post_status' => 'publish', 'fields' => 'ids'));
?>
<aside class="author-panel" aria-label="Profil penulis">
  <div class="author-panel-box">
    <h2 class="author-panel-title">Profil Penulis</h2>
    <div class="author-panel-who">
      <?php echo get_avatar($aid, 112); ?>
      <div>
        <strong><?php echo sm_name_with_badge($name, $verified, 16); // phpcs:ignore -- escaped inside ?></strong>
        <span><?php echo $verified ? 'Jurnalis terverifikasi' : 'Kontributor'; ?></span>
      </div>
    </div>
    <p class="author-panel-bio"><?php echo esc_html($bio ?: $name . ' adalah bagian dari tim redaksi ' . get_bloginfo('name') . ' yang meliput isu maritim, pelayaran, perikanan, dan kehidupan pesisir Indonesia.'); ?></p>
    <dl class="author-panel-facts">
      <div><dt>Berita ditulis</dt><dd><?php echo esc_html(number_format_i18n($count)); ?></dd></div>
      <div><dt>Pengikut</dt><dd class="js-follow-count" data-author="<?php echo (int) $aid; ?>"><?php echo esc_html(number_format_i18n($followers)); ?></dd></div>
      <?php if ($latest) : ?><div><dt>Berita terakhir</dt><dd><?php echo esc_html(get_the_date('j M Y', $latest[0])); ?></dd></div><?php endif; ?>
      <?php if ($user) : ?><div><dt>Bergabung</dt><dd><?php echo esc_html(wp_date('F Y', strtotime($user->user_registered))); ?></dd></div><?php endif; ?>
    </dl>
    <?php if ($cats) : ?>
      <h3 class="author-panel-sub">Sering menulis tentang</h3>
      <div class="author-panel-tags">
        <?php foreach ($cats as $c) : ?><a href="<?php echo esc_url(get_category_link($c)); ?>"><?php echo esc_html($c->name); ?></a><?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($web) : ?><p class="author-panel-web"><a href="<?php echo esc_url($web); ?>" rel="me noopener" target="_blank"><?php echo esc_html(preg_replace('#^https?://(www\.)?#', '', untrailingslashit($web))); ?></a></p><?php endif; ?>
    <?php sm_component('ui/follow-author-button', array('author_id' => $aid, 'wide' => true)); ?>
    <p class="author-panel-note">Ikuti penulis ini untuk melihat beritanya di <a href="<?php echo esc_url(sm_account_url('feed')); ?>">Feed Saya</a>.</p>
  </div>
</aside>
