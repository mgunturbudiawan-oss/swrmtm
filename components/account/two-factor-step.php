<?php if (!defined('ABSPATH')) exit;
/**
 * Second login step on /akun/masuk: the authenticator code (or a backup code).
 * Props: token (challenge token from sm_2fa_challenge())
 */
$token = (string) ($props['token'] ?? '');
?>
<h1 class="auth-title">Verifikasi dua langkah</h1>
<p class="auth-sub">Buka aplikasi autentikator (Google Authenticator, Microsoft Authenticator, Authy, …) lalu masukkan kode 6 digit untuk akun ini.</p>
<form method="post" class="m-form">
  <?php wp_nonce_field('sm_login_2fa', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="login_2fa">
  <input type="hidden" name="token" value="<?php echo esc_attr($token); ?>">
  <label class="m-field"><span>Kode verifikasi</span>
    <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="9" placeholder="123456" class="m-otp" required autofocus>
  </label>
  <p class="m-hint">Tidak bisa membuka aplikasi? Masukkan salah satu kode cadangan (format xxxx-xxxx). Setiap kode cadangan hanya bisa dipakai sekali.</p>
  <button type="submit" class="m-submit">Verifikasi &amp; masuk</button>
</form>
<p class="auth-foot"><a href="<?php echo esc_url(sm_account_url('masuk')); ?>">&larr; Masuk dengan akun lain</a></p>
