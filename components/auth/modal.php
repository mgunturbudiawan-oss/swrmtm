<?php if (!defined('ABSPATH')) exit;
/** Pop-up: Masuk / Daftar / Lupa sandi. Opened by member.js; submits to admin-ajax (action sm_auth). */
$terms = sm_opt('member_terms_url') ?: sm_page_url('syarat-ketentuan');
$privacy = get_privacy_policy_url() ?: sm_page_url('kebijakan-privasi');
$eye = '<button type="button" class="js-pass-toggle" aria-label="Tampilkan kata sandi">' . sm_icon('eye', 16) . '</button>';
?>
<div class="auth-modal" id="auth-modal" role="dialog" aria-modal="true" aria-labelledby="auth-modal-title" aria-hidden="true" hidden>
  <div class="auth-modal-backdrop js-auth-close"></div>
  <div class="auth-modal-box" role="document">
    <button type="button" class="auth-modal-close js-auth-close" aria-label="Tutup">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
    <div class="auth-modal-head">
      <span class="auth-kicker">Akun <?php echo esc_html(get_bloginfo('name')); ?></span>
      <h2 id="auth-modal-title" class="js-auth-title">Masuk</h2>
    </div>
    <div class="auth-tabs" role="tablist">
      <button type="button" role="tab" class="auth-tab is-active" data-auth-tab="login" aria-selected="true">Masuk</button>
      <?php if (sm_opt('member_registration')) : ?><button type="button" role="tab" class="auth-tab" data-auth-tab="register" aria-selected="false">Daftar</button><?php endif; ?>
    </div>

    <p class="auth-modal-msg" role="alert" aria-live="assertive" hidden></p>

    <form class="m-form auth-pane is-active" data-auth-pane="login" data-mode="login" novalidate>
      <label class="m-field"><span>Email atau nama pengguna</span><input type="text" name="log" autocomplete="username" required></label>
      <label class="m-field"><span>Kata sandi</span><span class="m-pass"><input type="password" name="pwd" autocomplete="current-password" required><?php echo $eye; // phpcs:ignore ?></span></label>
      <div class="m-row-between">
        <label class="m-check"><input type="checkbox" name="remember" value="1" checked> Ingat saya</label>
        <button type="button" class="auth-link" data-auth-tab="lost">Lupa kata sandi?</button>
      </div>
      <button type="submit" class="m-submit">Masuk</button>
      <?php if (sm_opt('member_registration')) : ?><p class="auth-switch">Belum punya akun? <button type="button" class="auth-link" data-auth-tab="register">Daftar gratis</button></p><?php endif; ?>
    </form>

    <form class="m-form auth-pane" data-auth-pane="otp" data-mode="otp" novalidate hidden>
      <p class="auth-otp-intro"><?php echo sm_icon('shield', 18); // phpcs:ignore ?> Akun ini memakai verifikasi dua langkah. Buka aplikasi autentikator lalu masukkan kodenya.</p>
      <input type="hidden" name="token" value="">
      <label class="m-field"><span>Kode verifikasi</span><input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="9" placeholder="123456" class="m-otp" required></label>
      <p class="m-hint">Tidak bisa membuka aplikasi? Masukkan salah satu kode cadangan (xxxx-xxxx).</p>
      <button type="submit" class="m-submit">Verifikasi &amp; masuk</button>
      <p class="auth-switch"><button type="button" class="auth-link" data-auth-tab="login">&larr; Kembali</button></p>
    </form>

    <?php if (sm_opt('member_registration')) : ?>
    <form class="m-form auth-pane" data-auth-pane="register" data-mode="register" novalidate hidden>
      <span class="sm-hp" aria-hidden="true"><input type="text" name="sm_website" tabindex="-1" autocomplete="off"></span>
      <label class="m-field"><span>Nama lengkap</span><input type="text" name="full_name" autocomplete="name" required></label>
      <label class="m-field"><span>Email</span><input type="email" name="email" autocomplete="email" required></label>
      <div class="m-grid-2">
        <label class="m-field"><span>Kata sandi</span><span class="m-pass"><input type="password" name="pwd" autocomplete="new-password" minlength="8" required><?php echo $eye; // phpcs:ignore ?></span></label>
        <label class="m-field"><span>Ulangi kata sandi</span><input type="password" name="pwd2" autocomplete="new-password" minlength="8" required></label>
      </div>
      <p class="m-hint">Minimal 8 karakter, berisi huruf dan angka.</p>
      <label class="m-check"><input type="checkbox" name="newsletter" value="1" checked> Kirimi saya ringkasan berita harian lewat email</label>
      <label class="m-check"><input type="checkbox" name="agree" value="1" required> Saya menyetujui <a href="<?php echo esc_url($terms); ?>" target="_blank" rel="noopener">syarat &amp; ketentuan</a> serta <a href="<?php echo esc_url($privacy); ?>" target="_blank" rel="noopener">kebijakan privasi</a></label>
      <button type="submit" class="m-submit">Buat akun</button>
      <p class="auth-switch">Sudah punya akun? <button type="button" class="auth-link" data-auth-tab="login">Masuk</button></p>
    </form>
    <?php endif; ?>

    <form class="m-form auth-pane" data-auth-pane="lost" data-mode="lost" novalidate hidden>
      <p class="auth-pane-intro">Masukkan email atau nama pengguna Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
      <label class="m-field"><span>Email atau nama pengguna</span><input type="text" name="user_login" autocomplete="username" required></label>
      <button type="submit" class="m-submit">Kirim tautan</button>
      <p class="auth-switch"><button type="button" class="auth-link" data-auth-tab="login">&larr; Kembali ke Masuk</button></p>
    </form>
  </div>
</div>
