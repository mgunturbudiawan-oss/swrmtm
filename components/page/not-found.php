<?php if (!defined('ABSPATH')) exit;
/**
 * 404 message with a search box.
 */
?>
<div class="no-results">
  <span class="kicker">404</span>
  <h1>Halaman tidak ditemukan</h1>
  <p>Berita yang Anda cari mungkin telah dipindahkan atau tautannya salah.</p>
  <?php get_search_form(); ?>
  <p><a class="btn-primary" href="<?php echo esc_url(home_url('/')); ?>">Kembali ke Beranda</a></p>
</div>
