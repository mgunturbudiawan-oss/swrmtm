<?php if (!defined('ABSPATH')) exit;
$user = wp_get_current_user();
$sessions = WP_Session_Tokens::get_instance($user->ID)->get_all();
?>
<header class="acc-head">
  <h1>Keamanan</h1>
  <p>Verifikasi dua langkah, kata sandi, perangkat yang masuk, dan penghapusan akun.</p>
</header>

<?php sm_component('account/two-factor'); ?>

<form method="post" class="m-form acc-form">
  <?php wp_nonce_field('sm_password', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="password">
  <fieldset class="acc-box">
    <legend><?php echo sm_icon('lock'); // phpcs:ignore ?> Ubah kata sandi</legend>
    <label class="m-field"><span>Kata sandi saat ini</span>
      <span class="m-pass"><input type="password" name="current_pwd" autocomplete="current-password" required><button type="button" class="js-pass-toggle" aria-label="Tampilkan kata sandi"><?php echo sm_icon('eye', 16); // phpcs:ignore ?></button></span>
    </label>
    <div class="m-grid-2">
      <label class="m-field"><span>Kata sandi baru</span><input type="password" name="pwd" autocomplete="new-password" minlength="8" required></label>
      <label class="m-field"><span>Ulangi kata sandi baru</span><input type="password" name="pwd2" autocomplete="new-password" minlength="8" required></label>
    </div>
    <p class="m-hint">Minimal 8 karakter, berisi huruf dan angka.</p>
    <button type="submit" class="m-submit is-inline">Ubah kata sandi</button>
  </fieldset>
</form>

<form method="post" class="m-form acc-form">
  <?php wp_nonce_field('sm_sessions', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="sessions">
  <fieldset class="acc-box">
    <legend>Perangkat yang sedang masuk</legend>
    <p>Akun Anda sedang aktif di <strong><?php echo count($sessions); ?></strong> sesi/perangkat.</p>
    <?php if (count($sessions) > 1) : ?>
      <button type="submit" class="m-btn">Keluarkan semua perangkat lain</button>
    <?php else : ?>
      <p class="m-hint">Hanya perangkat ini yang sedang masuk.</p>
    <?php endif; ?>
  </fieldset>
</form>

<?php if (!current_user_can('edit_posts')) : ?>
<form method="post" class="m-form acc-form">
  <?php wp_nonce_field('sm_delete_account', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="delete_account">
  <fieldset class="acc-box acc-danger">
    <legend>Hapus akun</legend>
    <p>Akun, profil, berita tersimpan, dan langganan email Anda akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.</p>
    <div class="m-grid-2">
      <label class="m-field"><span>Kata sandi</span><input type="password" name="current_pwd" autocomplete="current-password" required></label>
      <label class="m-field"><span>Ketik <strong>HAPUS</strong> untuk konfirmasi</span><input type="text" name="confirm" autocomplete="off" required></label>
    </div>
    <button type="submit" class="m-submit is-inline is-danger">Hapus akun saya</button>
  </fieldset>
</form>
<?php endif; ?>
