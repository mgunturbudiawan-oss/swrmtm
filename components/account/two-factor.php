<?php if (!defined('ABSPATH')) exit;
/**
 * "Verifikasi dua langkah" box on /akun/keamanan/: enable (QR + code), backup codes, disable.
 * Logic: inc/two-factor.php. Behaviour (QR drawing): assets/js/components/account/two-factor.js
 */
$user = wp_get_current_user();
$enabled = sm_2fa_enabled($user->ID);
$pending = $enabled ? '' : sm_2fa_pending($user->ID);
$show_codes = get_transient('sm_2fa_show_' . $user->ID);
$required = sm_opt('sec_2fa_staff') && sm_is_staff();
?>
<section class="acc-box tfa-box<?php echo $enabled ? ' is-on' : ''; ?>" id="dua-langkah">
  <div class="tfa-head">
    <span class="tfa-icon"><?php echo sm_icon('shield', 22); // phpcs:ignore ?></span>
    <div>
      <h2>Verifikasi dua langkah (2FA)</h2>
      <p>Selain kata sandi, masuk juga memerlukan kode 6 digit dari aplikasi autentikator di ponsel Anda. Akun tetap aman walaupun kata sandi bocor.</p>
    </div>
    <span class="tfa-state"><?php echo $enabled ? 'Aktif' : 'Nonaktif'; ?></span>
  </div>

  <?php if ($show_codes) : delete_transient('sm_2fa_show_' . $user->ID); ?>
    <div class="tfa-codes">
      <h3>Kode cadangan Anda</h3>
      <p>Simpan di tempat aman (cetak atau simpan di pengelola kata sandi). Setiap kode bisa dipakai <strong>sekali</strong> untuk masuk jika ponsel Anda hilang. Kode ini hanya ditampilkan sekarang.</p>
      <ol class="js-tfa-codes"><?php foreach ($show_codes as $c) : ?><li><code><?php echo esc_html($c); ?></code></li><?php endforeach; ?></ol>
      <button type="button" class="m-btn js-tfa-copy"><?php echo sm_icon('download', 15); // phpcs:ignore ?>Salin semua kode</button>
    </div>
  <?php endif; ?>

  <?php if (!$enabled && !$pending) : ?>
    <?php if ($required) : ?><p class="m-notice m-notice-info">Admin mewajibkan verifikasi dua langkah untuk semua staf.</p><?php endif; ?>
    <form method="post">
      <?php wp_nonce_field('sm_2fa_start', '_sm_nonce'); ?>
      <input type="hidden" name="sm_action" value="2fa_start">
      <button type="submit" class="m-submit is-inline"><?php echo sm_icon('shield', 16); // phpcs:ignore ?>Aktifkan verifikasi dua langkah</button>
    </form>

  <?php elseif ($pending) : ?>
    <ol class="tfa-steps">
      <li>Pasang aplikasi autentikator di ponsel: <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong>, atau <strong>Authy</strong>.</li>
      <li>Di aplikasi, pilih <em>Tambah akun → Pindai kode QR</em>, lalu pindai kode berikut.
        <div class="tfa-qr-row">
          <div class="tfa-qr js-tfa-qr" data-uri="<?php echo esc_attr(sm_2fa_uri($user, $pending)); ?>" role="img" aria-label="Kode QR untuk aplikasi autentikator"></div>
          <div class="tfa-manual">
            <p>Tidak bisa memindai? Masukkan kunci ini secara manual (jenis: berbasis waktu):</p>
            <code class="tfa-secret"><?php echo esc_html(trim(chunk_split($pending, 4, ' '))); ?></code>
          </div>
        </div>
      </li>
      <li>Masukkan kode 6 digit yang muncul di aplikasi.</li>
    </ol>
    <form method="post" class="m-form tfa-confirm">
      <?php wp_nonce_field('sm_2fa_confirm', '_sm_nonce'); ?>
      <input type="hidden" name="sm_action" value="2fa_confirm">
      <label class="m-field"><span>Kode dari aplikasi</span><input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="123456" class="m-otp" required></label>
      <div class="nr-submit">
        <button type="submit" class="m-submit is-inline">Verifikasi &amp; aktifkan</button>
      </div>
    </form>
    <form method="post" class="tfa-cancel">
      <?php wp_nonce_field('sm_2fa_cancel', '_sm_nonce'); ?>
      <input type="hidden" name="sm_action" value="2fa_cancel">
      <button type="submit" class="auth-link">Batalkan</button>
    </form>

  <?php else : ?>
    <p class="tfa-status">Aktif sejak pengaturan terakhir. Sisa kode cadangan: <strong><?php echo (int) sm_2fa_backup_left($user->ID); ?></strong> dari 10.</p>
    <div class="m-grid-2 tfa-manage">
      <form method="post" class="m-form">
        <?php wp_nonce_field('sm_2fa_codes', '_sm_nonce'); ?>
        <input type="hidden" name="sm_action" value="2fa_codes">
        <h3>Buat kode cadangan baru</h3>
        <label class="m-field"><span>Kode dari aplikasi</span><input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="9" class="m-otp" required></label>
        <button type="submit" class="m-btn">Buat ulang kode cadangan</button>
      </form>
      <?php if (!$required) : ?>
      <form method="post" class="m-form">
        <?php wp_nonce_field('sm_2fa_disable', '_sm_nonce'); ?>
        <input type="hidden" name="sm_action" value="2fa_disable">
        <h3>Nonaktifkan</h3>
        <label class="m-field"><span>Kata sandi</span><input type="password" name="current_pwd" autocomplete="current-password" required></label>
        <label class="m-field"><span>Kode dari aplikasi</span><input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="9" class="m-otp" required></label>
        <button type="submit" class="m-btn is-danger">Nonaktifkan 2FA</button>
      </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>
