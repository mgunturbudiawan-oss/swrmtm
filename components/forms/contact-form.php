<?php if (!defined('ABSPATH')) exit;
/**
 * Contact / news-tip / advertising form ([sm_form type="…"]). Handled in inc/pages.php.
 * Props: type ('kontak'|'tips'|'iklan')
 */
$atts = sm_props($props, array('type' => 'kontak'));
$types = sm_form_types();
$type = isset($types[$atts['type']]) ? $atts['type'] : 'kontak';
$t = $types[$type];
$status = isset($_GET['sm_form']) && sanitize_key(wp_unslash($_GET['sm_form'])) === $type ? sanitize_key(wp_unslash($_GET['sm_status'] ?? '')) : '';
$user = wp_get_current_user();
$id = 'smf-' . $type;
?>
<div class="sm-form-wrap" id="<?php echo esc_attr($id); ?>">
  <?php if ($status === 'ok') : ?>
<div class="m-notice m-notice-success" role="status">Terima kasih, <?php echo esc_html(strtolower($t['label'])); ?> Anda sudah kami terima. Tim kami akan menindaklanjuti melalui email yang Anda cantumkan.</div>
  <?php elseif ($status) : ?>
<div class="m-notice m-notice-error" role="alert"><?php echo esc_html(array(
    'invalid' => 'Mohon lengkapi nama, email yang valid, dan isi pesan (minimal 20 karakter).',
    'limit' => 'Terlalu banyak pengiriman dari perangkat Anda. Silakan coba lagi beberapa menit lagi.',
    'expired' => 'Sesi formulir kedaluwarsa. Silakan muat ulang halaman lalu kirim kembali.',
    'agree' => 'Mohon centang persetujuan sebelum mengirim.',
)[$status] ?? 'Pesan belum terkirim. Silakan coba lagi.'); ?></div>
  <?php endif; ?>
  <form class="sm-form" method="post" action="<?php echo esc_url(get_permalink() . '#' . $id); ?>" data-no-router>
<input type="hidden" name="sm_form_type" value="<?php echo esc_attr($type); ?>">
<?php wp_nonce_field('sm_form_' . $type, 'sm_form_nonce'); ?>
<input type="hidden" name="sm_form_ts" value="<?php echo esc_attr(time()); ?>">
<div class="sm-hp" aria-hidden="true"><label>Website <input type="text" name="sm_website" tabindex="-1" autocomplete="off"></label></div>
<div class="sm-form-grid">
  <label class="m-field">Nama lengkap <span class="req">*</span><input type="text" name="name" required maxlength="120" value="<?php echo esc_attr($user->exists() ? $user->display_name : ''); ?>" autocomplete="name"></label>
  <label class="m-field">Email <span class="req">*</span><input type="email" name="email" required maxlength="160" value="<?php echo esc_attr($user->exists() ? $user->user_email : ''); ?>" autocomplete="email"></label>
  <?php if ($type === 'iklan') : ?>
    <label class="m-field">Perusahaan / instansi <span class="req">*</span><input type="text" name="org" required maxlength="160" autocomplete="organization"></label>
    <label class="m-field">Telepon / WhatsApp<input type="tel" name="phone" maxlength="40" autocomplete="tel"></label>
  <?php else : ?>
    <label class="m-field">Telepon / WhatsApp <small>(opsional)</small><input type="tel" name="phone" maxlength="40" autocomplete="tel"></label>
    <label class="m-field"><?php echo $type === 'tips' ? 'Lokasi kejadian' : 'Instansi'; ?> <small>(opsional)</small><input type="text" name="org" maxlength="160"></label>
  <?php endif; ?>
</div>
<label class="m-field"><?php echo $type === 'kontak' ? 'Keperluan' : ($type === 'tips' ? 'Topik' : 'Jenis kerja sama'); ?>
  <select name="subject"><?php foreach ($t['subjects'] as $s) echo '<option>' . esc_html($s) . '</option>'; ?></select>
</label>
<?php if ($type === 'kontak') : ?>
  <label class="m-field">Tautan berita terkait <small>(untuk koreksi, hak jawab, atau pengaduan komentar)</small><input type="url" name="link" maxlength="300" placeholder="https://"></label>
<?php elseif ($type === 'tips') : ?>
  <label class="m-field">Tautan pendukung <small>(foto, video, atau dokumen di Google Drive/Dropbox, opsional)</small><input type="url" name="link" maxlength="300" placeholder="https://"></label>
<?php else : ?>
  <label class="m-field">Perkiraan periode tayang <small>(opsional)</small><input type="text" name="link" maxlength="160" placeholder="mis. Januari–Maret 2027"></label>
<?php endif; ?>
<label class="m-field"><?php echo $type === 'tips' ? 'Ceritakan informasinya: apa, di mana, kapan, siapa yang terlibat' : ($type === 'iklan' ? 'Tujuan kampanye & kebutuhan Anda' : 'Pesan'); ?> <span class="req">*</span>
  <textarea name="message" rows="6" required minlength="20" maxlength="5000"></textarea>
</label>
<?php if ($type === 'tips') : ?>
  <label class="m-check"><input type="checkbox" name="anon" value="1"> Rahasiakan identitas saya bila informasi ini dipublikasikan</label>
<?php endif; ?>
<label class="m-check"><input type="checkbox" name="agree" value="1" required> Saya menyetujui pemrosesan data ini sesuai <a href="<?php echo esc_url(get_privacy_policy_url() ?: home_url('/kebijakan-privasi/')); ?>">Kebijakan Privasi</a></label>
<button type="submit" class="m-submit is-inline"><?php echo esc_html($t['button']); ?></button>
  </form>
</div>
