<?php if (!defined('ABSPATH')) exit;
/**
 * Account sidebar for members: profile card and the account menu.
 * Props: section (current section key)
 */
$section = $props['section'] ?? 'dashboard';
$sections = sm_account_sections();
$user = wp_get_current_user();
?>
<aside class="account-side" aria-label="Menu akun">
  <div class="account-card">
    <div class="account-avatar"><?php echo get_avatar($user->ID, 72, '', '', array('class' => 'avatar-img')); ?></div>
    <div class="account-who">
      <strong><?php echo esc_html($user->display_name); ?></strong>
      <span><?php echo esc_html($user->user_email); ?></span>
    </div>
  </div>
  <nav class="account-nav">
    <?php foreach (sm_account_menu() as $key => $s) : ?>
      <a href="<?php echo esc_url(sm_account_url($key)); ?>" class="<?php echo $key === $section ? 'is-current' : ''; ?>"<?php echo $key === $section ? ' aria-current="page"' : ''; ?>><?php echo sm_icon($s['icon']); // phpcs:ignore ?><span><?php echo esc_html($s['label']); ?></span></a>
    <?php endforeach; ?>
    <?php if (current_user_can('edit_posts')) : ?><a href="<?php echo esc_url(admin_url()); ?>" data-no-router><?php echo sm_icon('grid'); // phpcs:ignore ?><span>Dasbor Admin</span></a><?php endif; ?>
    <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" class="account-logout"><?php echo sm_icon('logout'); // phpcs:ignore ?><span>Keluar</span></a>
  </nav>
</aside>
