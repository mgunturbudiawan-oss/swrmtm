<?php if (!defined('ABSPATH')) exit; ?>
<h1 class="auth-title">Buat akun gratis</h1>
<p class="auth-sub">Sudah punya akun? <a href="<?php echo esc_url(sm_account_url('masuk')); ?>">Masuk</a></p>
<?php if (!sm_opt('member_registration')) : ?>
  <div class="m-notice m-notice-info">Pendaftaran anggota baru sedang ditutup.</div>
<?php else : ?>
<form method="post" class="m-form" novalidate>
  <?php wp_nonce_field('sm_register', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="register">
  <p class="sm-hp" aria-hidden="true"><label>Kosongkan <input type="text" name="sm_website" tabindex="-1" autocomplete="off"></label></p>
  <label class="m-field"><span>Nama lengkap</span>
    <input type="text" name="full_name" value="<?php echo esc_attr(sm_old('full_name')); ?>" autocomplete="name" required autofocus>
  </label>
  <label class="m-field"><span>Email</span>
    <input type="email" name="email" value="<?php echo esc_attr(sm_old('email')); ?>" autocomplete="email" required>
  </label>
  <div class="m-grid-2">
    <label class="m-field"><span>Kata sandi</span>
      <span class="m-pass"><input type="password" name="pwd" autocomplete="new-password" minlength="8" required><button type="button" class="js-pass-toggle" aria-label="Tampilkan kata sandi"><?php echo sm_icon('eye', 16); // phpcs:ignore ?></button></span>
    </label>
    <label class="m-field"><span>Ulangi kata sandi</span>
      <input type="password" name="pwd2" autocomplete="new-password" minlength="8" required>
    </label>
  </div>
  <p class="m-hint">Minimal 8 karakter, berisi huruf dan angka.</p>
  <label class="m-check"><input type="checkbox" name="newsletter" value="1" checked> Kirimi saya ringkasan berita harian lewat email</label>
  <label class="m-check"><input type="checkbox" name="agree" value="1" required> Saya menyetujui <a href="<?php echo esc_url(sm_opt('member_terms_url') ?: sm_page_url('syarat-ketentuan')); ?>" target="_blank" rel="noopener">syarat &amp; ketentuan</a> serta <a href="<?php echo esc_url(get_privacy_policy_url() ?: sm_page_url('kebijakan-privasi')); ?>" target="_blank" rel="noopener">kebijakan privasi</a></label>
  <button type="submit" class="m-submit">Daftar</button>
</form>
<?php endif; ?>
