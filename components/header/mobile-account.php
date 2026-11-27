<?php if (!defined('ABSPATH')) exit;
/**
 * Round account button shown on phones.
 */
$members_on = function_exists('sm_members_enabled') && sm_members_enabled();
$signup_url = sm_opt('signup_url') ?: ($members_on ? sm_account_url('daftar') : (get_option('users_can_register') ? wp_registration_url() : wp_login_url()));
$login_url = $members_on ? sm_account_url('masuk') : wp_login_url();
if (!$members_on) return;
?>
<a class="mobile-account-btn" href="<?php echo esc_url(is_user_logged_in() ? sm_account_url() : $login_url); ?>" aria-label="Akun saya"><?php echo is_user_logged_in() ? get_avatar(get_current_user_id(), 30) : sm_icon('user', 22); // phpcs:ignore ?></a>
