<?php if (!defined('ABSPATH')) exit;
if (function_exists('sm_2fa_current_token') && sm_2fa_current_token()) { sm_component('account/two-factor-step', array('token' => sm_2fa_current_token())); return; }
$redirect = isset($_GET['redirect_to']) ? esc_url_raw(rawurldecode(wp_unslash($_GET['redirect_to']))) : sm_old('redirect_to'); ?>
<h1 class="auth-title">Masuk</h1>
<p class="auth-sub">Belum punya akun? <a href="<?php echo esc_url(sm_account_url('daftar')); ?>">Daftar gratis</a></p>
<form method="post" class="m-form" novalidate>
  <?php wp_nonce_field('sm_login', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="login">
  <input type="hidden" name="redirect_to" value="<?php echo esc_attr($redirect); ?>">
  <label class="m-field"><span>Email atau nama pengguna</span>
    <input type="text" name="log" value="<?php echo esc_attr(sm_old('log')); ?>" autocomplete="username" required autofocus>
  </label>
  <label class="m-field"><span>Kata sandi</span>
    <span class="m-pass"><input type="password" name="pwd" autocomplete="current-password" required><button type="button" class="js-pass-toggle" aria-label="Tampilkan kata sandi"><?php echo sm_icon('eye', 16); // phpcs:ignore ?></button></span>
  </label>
  <div class="m-row-between">
    <label class="m-check"><input type="checkbox" name="remember" value="1" checked> Ingat saya</label>
    <a href="<?php echo esc_url(sm_account_url('lupa-sandi')); ?>">Lupa kata sandi?</a>
  </div>
  <button type="submit" class="m-submit">Masuk</button>
</form>
