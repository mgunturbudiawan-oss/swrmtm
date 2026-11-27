<?php if (!defined('ABSPATH')) exit;
/**
 * Header account area: user menu when logged in, Daftar / Masuk buttons otherwise.
 */
$members_on = function_exists('sm_members_enabled') && sm_members_enabled();
$signup_url = sm_opt('signup_url') ?: ($members_on ? sm_account_url('daftar') : (get_option('users_can_register') ? wp_registration_url() : wp_login_url()));
$login_url = $members_on ? sm_account_url('masuk') : wp_login_url();
?>
<?php if ($members_on && is_user_logged_in()) : sm_component('header/user-menu'); else : ?>
<?php if (sm_opt('header_show_signup')) : ?><a class="btn-yellow" href="<?php echo esc_url($signup_url); ?>"><?php echo esc_html(sm_opt('signup_label')); ?></a><?php endif; ?>
<?php if (sm_opt('header_show_login')) : ?><a class="btn-ghost" href="<?php echo esc_url($login_url); ?>"><?php echo esc_html(sm_opt('login_label')); ?></a><?php endif; ?>
<?php endif; ?>
