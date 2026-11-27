<?php if (!defined('ABSPATH')) exit; ?>
<h1 class="auth-title">Lupa kata sandi</h1>
<p class="auth-sub">Masukkan email atau nama pengguna Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
<form method="post" class="m-form" novalidate>
  <?php wp_nonce_field('sm_lostpassword', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="lostpassword">
  <label class="m-field"><span>Email atau nama pengguna</span>
    <input type="text" name="user_login" autocomplete="username" required autofocus>
  </label>
  <button type="submit" class="m-submit">Kirim tautan</button>
</form>
<p class="auth-foot"><a href="<?php echo esc_url(sm_account_url('masuk')); ?>">&larr; Kembali ke halaman masuk</a></p>
