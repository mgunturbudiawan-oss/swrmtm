<?php if (!defined('ABSPATH')) exit;
$row = !empty($_GET['t']) ? sm_sub_by('token', sanitize_text_field(wp_unslash($_GET['t']))) : null; ?>
<?php if ($row && $row->status === 'active') : ?>
  <div class="auth-icon is-ok"><?php echo sm_icon('check', 28); // phpcs:ignore ?></div>
  <h1 class="auth-title">Langganan aktif</h1>
  <p class="auth-sub">Terima kasih! <strong><?php echo esc_html($row->email); ?></strong> akan menerima ringkasan berita dari <?php echo esc_html(get_bloginfo('name')); ?>.</p>
  <p><a class="m-submit is-inline" href="<?php echo esc_url(home_url('/')); ?>">Baca berita terbaru</a></p>
  <?php if (!is_user_logged_in()) : ?><p class="auth-foot">Ingin memilih kategori sendiri? <a href="<?php echo esc_url(sm_account_url('daftar')); ?>">Buat akun gratis</a></p><?php endif; ?>
<?php else : ?>
  <h1 class="auth-title">Tautan tidak valid</h1>
  <p class="auth-sub">Tautan konfirmasi tidak ditemukan atau sudah kedaluwarsa. Silakan daftar ulang melalui kotak langganan di situs.</p>
  <p><a class="m-submit is-inline" href="<?php echo esc_url(home_url('/')); ?>">Ke beranda</a></p>
<?php endif; ?>
