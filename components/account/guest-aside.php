<?php if (!defined('ABSPATH')) exit;
/**
 * Left column on Masuk / Daftar pages: benefits of an account.
 */
?>
<aside class="auth-aside">
  <span class="auth-kicker">Akun <?php echo esc_html(get_bloginfo('name')); ?></span>
  <h2>Berita maritim yang relevan untuk Anda</h2>
  <ul>
    <li><?php echo sm_icon('plus'); // phpcs:ignore ?>Ikuti kategori yang Anda minati</li>
    <li><?php echo sm_icon('bookmark'); // phpcs:ignore ?>Simpan berita untuk dibaca nanti</li>
    <li><?php echo sm_icon('mail'); // phpcs:ignore ?>Ringkasan berita langsung ke email</li>
    <li><?php echo sm_icon('rss'); // phpcs:ignore ?>Feed pribadi sesuai minat Anda</li>
  </ul>
</aside>
