<?php if (!defined('ABSPATH')) exit;
/**
 * Account section "Pengaturan" (staff): personal email preferences for everyone, site settings
 * for Admins (with a link to the full Pengaturan Tema). Logic: inc/staff.php, inc/members.php
 */
$user = wp_get_current_user();
$sub = sm_sub_by('user_id', $user->ID) ?: sm_sub_by('email', $user->user_email);
$current = ($sub && $sub->status === 'active') ? $sub->frequency : 'off';
$follows = sm_followed_cats();
$is_admin = current_user_can('manage_options');
?>
<header class="acc-head">
  <h1>Pengaturan</h1>
  <p><?php echo $is_admin ? 'Pengaturan situs dan preferensi email Anda.' : 'Preferensi email berita untuk akun Anda.'; ?></p>
</header>

<?php if ($is_admin) : ?>
<form method="post" class="m-form acc-form">
  <?php wp_nonce_field('sm_site_settings', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="site_settings">
  <fieldset class="acc-box">
    <legend><?php echo sm_icon('settings'); // phpcs:ignore ?> Pengaturan situs</legend>
    <div class="m-grid-2">
      <?php foreach (sm_site_settings_fields() as $key => $f) :
        $value = $f[1] === 'option' ? get_option($key) : sm_opt($key);
        if ($f[1] === 'check') continue; ?>
        <label class="m-field"><span><?php echo esc_html($f[0]); ?></span>
          <input type="<?php echo $f[1] === 'number' ? 'number' : ($key === 'email_from_address' ? 'email' : 'text'); ?>" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($value); ?>"<?php echo $f[1] === 'number' ? ' min="0" max="23"' : ''; ?>>
          <?php if ($f[2]) : ?><small><?php echo esc_html($f[2]); ?></small><?php endif; ?>
        </label>
      <?php endforeach; ?>
    </div>
    <div class="set-checks">
      <?php foreach (sm_site_settings_fields() as $key => $f) : if ($f[1] !== 'check') continue; ?>
        <label class="m-check"><input type="checkbox" name="<?php echo esc_attr($key); ?>" value="1" <?php checked((bool) sm_opt($key)); ?>> <?php echo esc_html($f[0]); ?><?php if ($f[2]) : ?><small><?php echo esc_html($f[2]); ?></small><?php endif; ?></label>
      <?php endforeach; ?>
    </div>
    <div class="nr-submit">
      <button type="submit" class="m-submit is-inline">Simpan pengaturan situs</button>
      <a class="m-btn" href="<?php echo esc_url(admin_url('admin.php?page=suaramaritim-settings')); ?>" data-no-router><?php echo sm_icon('external', 15); // phpcs:ignore ?>Pengaturan Tema lengkap</a>
    </div>
  </fieldset>
</form>
<form method="post" class="m-form acc-form" id="geo">
  <?php wp_nonce_field('sm_geo_download', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="geo_download">
  <fieldset class="acc-box">
    <legend><?php echo sm_icon('chart'); // phpcs:ignore ?> Lokasi pembaca (kota) untuk statistik</legend>
    <?php if (sm_geo_ready()) : ?>
      <p>Database lokasi aktif, diperbarui <?php echo esc_html(wp_date('j F Y', (int) get_option('sm_geo_updated'))); ?>, otomatis diperbarui setiap bulan. Ukuran <?php echo esc_html(size_format(filesize(sm_geo_db_path()))); ?>.</p>
    <?php else : ?>
      <p>Untuk menampilkan <strong>kota dan provinsi pembaca</strong> di dashboard, unduh database lokasi DB-IP City Lite (gratis, ±60 MB). Lokasi dihitung di server Anda sendiri, alamat IP pembaca tidak dikirim ke pihak lain dan tidak disimpan.</p>
    <?php endif; ?>
    <p class="m-hint">Situs di belakang Cloudflare? Aktifkan "Add visitor location headers" di Cloudflare dan "Situs di belakang Cloudflare/proxy" di Pengaturan Tema → Keamanan; kota dari Cloudflare dipakai lebih dulu.</p>
    <button type="submit" class="m-btn"><?php echo sm_icon('download', 15); // phpcs:ignore ?><?php echo sm_geo_ready() ? 'Perbarui sekarang' : 'Unduh database lokasi'; ?></button>
  </fieldset>
</form>
<?php
  $webp_ok = wp_image_editor_supports(array('mime_type' => 'image/webp'));
  $pending = sm_webp_pending_ids();
  $continuing = isset($_GET['webp']) && $_GET['webp'] === 'lanjut' && $pending;
?>
<form method="post" class="m-form acc-form js-webp-form<?php echo $continuing ? ' is-running' : ''; ?>" id="webp">
  <?php wp_nonce_field('sm_webp_convert', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="webp_convert">
  <fieldset class="acc-box">
    <legend><?php echo sm_icon('image'); // phpcs:ignore ?> Foto dalam format WebP</legend>
    <p>Foto baru otomatis disimpan sebagai WebP (rata-rata 25–35% lebih ringan dari JPG) <?php echo sm_opt('webp_convert') ? '' : '<strong>— saat ini dimatikan di Pengaturan Tema → Tampilan & Performa</strong>'; ?>.
      Server: <strong><?php echo $webp_ok ? 'mendukung WebP' : 'belum mendukung WebP (aktifkan ekstensi GD/Imagick)'; ?></strong>.</p>
    <?php if ($pending) : ?>
      <p><?php echo $continuing ? 'Sedang mengonversi… ' : ''; ?><strong><?php echo count($pending); ?></strong> foto lama di Media masih JPG/PNG. Konversi mengganti file asli dan semua ukurannya menjadi WebP, lalu memperbarui alamat gambar di dalam berita.</p>
      <button type="submit" class="m-submit is-inline js-webp-go"<?php disabled(!$webp_ok); ?>><?php echo $continuing ? 'Melanjutkan…' : 'Konversi ' . count($pending) . ' foto ke WebP'; ?></button>
    <?php else : ?>
      <p class="m-notice m-notice-success">Semua foto di Media sudah berformat WebP.</p>
    <?php endif; ?>
  </fieldset>
</form>
<?php endif; ?>

<form method="post" class="m-form acc-form">
  <?php wp_nonce_field('sm_subscriptions', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="subscriptions">
  <?php foreach ($follows as $c) : ?><input type="hidden" name="cats[]" value="<?php echo (int) $c; ?>"><?php endforeach; ?>
  <fieldset class="acc-box">
    <legend><?php echo sm_icon('mail'); // phpcs:ignore ?> Email berita ke <strong><?php echo esc_html($user->user_email); ?></strong></legend>
    <div class="m-options">
      <?php foreach (sm_frequencies() as $k => $label) : ?>
        <label class="m-option"><input type="radio" name="frequency" value="<?php echo esc_attr($k); ?>"<?php checked($current, $k); ?>><span><?php echo esc_html($label); ?></span></label>
      <?php endforeach; ?>
    </div>
    <p class="m-hint">Kategori untuk email dan Feed Saya mengikuti kategori yang Anda ikuti (tombol <strong>Ikuti</strong> di halaman kategori).</p>
    <button type="submit" class="m-submit is-inline">Simpan preferensi email</button>
  </fieldset>
</form>
