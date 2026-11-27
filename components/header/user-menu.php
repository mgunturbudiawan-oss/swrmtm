<?php if (!defined('ABSPATH')) exit;
/** Header user menu (logged in). */
$user = wp_get_current_user();
?>
<div class="user-menu">
  <button type="button" class="user-menu-btn js-user-menu" aria-haspopup="true" aria-expanded="false">
    <?php echo get_avatar($user->ID, 32); ?>
    <span><?php echo esc_html($user->first_name ?: $user->display_name); ?></span>
    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
  </button>
  <div class="user-menu-panel" role="menu">
    <div class="user-menu-head"><strong><?php echo esc_html($user->display_name); ?></strong><span><?php echo esc_html($user->user_email); ?></span></div>
    <?php foreach (sm_account_menu() as $key => $s) : ?>
      <a role="menuitem" href="<?php echo esc_url(sm_account_url($key)); ?>"><?php echo sm_icon($s['icon'], 16); // phpcs:ignore ?><?php echo esc_html($s['label']); ?></a>
    <?php endforeach; ?>
    <?php if (current_user_can('edit_posts')) : ?><a role="menuitem" href="<?php echo esc_url(admin_url()); ?>" data-no-router><?php echo sm_icon('grid', 16); // phpcs:ignore ?>Dasbor Admin</a><?php endif; ?>
    <a role="menuitem" class="user-menu-logout" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"><?php echo sm_icon('logout', 16); // phpcs:ignore ?>Keluar</a>
  </div>
</div>
