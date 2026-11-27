<?php if (!defined('ABSPATH')) exit;
/**
 * Account section "Kelola Iklan" (Editor & Admin): the 11 ad slots — on/off, device, code —
 * plus label and in-feed positions. Same settings as Pengaturan Tema → Iklan. Logic: inc/staff.php
 */
$slots = suaramaritim_ad_slots();
$active = 0;
foreach ($slots as $slot => $info) if (sm_ad_active($slot)) $active++;
$raw_html = current_user_can('unfiltered_html');
?>
<header class="acc-head acc-head-row">
  <div>
    <h1>Kelola Iklan</h1>
    <p><?php echo (int) $active; ?> dari <?php echo count($slots); ?> slot iklan aktif. Tempel kode dari Google AdSense, Ad Manager, atau banner HTML (gambar + tautan).</p>
  </div>
</header>
<?php if (!$raw_html) : ?><p class="m-notice m-notice-info">Akun Anda tidak boleh menyimpan skrip (JavaScript). Kode iklan berupa skrip akan dibersihkan otomatis; minta Admin untuk menempelkan kode AdSense.</p><?php endif; ?>

<form method="post" class="m-form acc-form ad-form" enctype="multipart/form-data">
  <?php wp_nonce_field('sm_ads_save', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="ads_save">

  <fieldset class="acc-box">
    <legend><?php echo sm_icon('settings'); // phpcs:ignore ?> Umum</legend>
    <div class="m-grid-2">
      <label class="m-field"><span>Label di atas iklan</span><input type="text" name="ad_label" value="<?php echo esc_attr(sm_opt('ad_label')); ?>" placeholder="Advertisement"></label>
      <label class="m-field"><span>Iklan beranda muncul setelah berita ke-</span><input type="number" name="ad_home_infeed_after" min="1" max="30" value="<?php echo (int) sm_opt('ad_home_infeed_after'); ?>"></label>
      <label class="m-field"><span>Iklan kategori/pencarian setelah berita ke-</span><input type="number" name="ad_archive_infeed_after" min="1" max="30" value="<?php echo (int) sm_opt('ad_archive_infeed_after'); ?>"></label>
      <label class="m-field"><span>Iklan dalam artikel setelah paragraf ke-</span><input type="number" name="ad_article_middle_after" min="1" max="30" value="<?php echo (int) sm_opt('ad_article_middle_after'); ?>"></label>
    </div>
  </fieldset>

  <?php foreach ($slots as $slot => $info) :
    $on = (bool) sm_opt('ad_' . $slot . '_enable');
    $widget = is_active_sidebar('ad-' . str_replace('_', '-', $slot)); ?>
    <details class="acc-box ad-slot-box"<?php echo $on ? ' open' : ''; ?>>
      <summary>
        <span class="ad-slot-name"><?php echo esc_html($info[0]); ?></span>
        <span class="ad-slot-size"><?php echo esc_html($info[1]); ?></span>
        <span class="nr-status s-<?php echo sm_ad_active($slot) ? 'publish' : 'draft'; ?>"><?php echo sm_ad_active($slot) ? 'Aktif' : 'Mati'; ?></span>
      </summary>
      <?php if ($widget) : ?><p class="m-hint">Slot ini sedang diisi widget (Tampilan → Widget), yang dipakai menggantikan kode di bawah.</p><?php endif; ?>
      <div class="ad-slot-row">
        <label class="m-check"><input type="checkbox" name="ad[<?php echo esc_attr($slot); ?>][enable]" value="1" <?php checked($on); ?>> Tampilkan iklan ini</label>
        <label class="m-field ad-device"><span>Tampil di</span>
          <select name="ad[<?php echo esc_attr($slot); ?>][device]">
            <?php foreach (array('all' => 'Desktop & HP', 'desktop' => 'Desktop saja', 'mobile' => 'HP saja') as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected(sm_opt('ad_' . $slot . '_device'), $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <?php $sizes = sm_ad_sizes($slot); $cur = (string) sm_opt('ad_' . $slot . '_size'); if (!isset($sizes[$cur])) $cur = (string) key($sizes); $img = (string) sm_opt('ad_' . $slot . '_image'); $dim = $sizes[$cur] ?? array(300, 250); ?>
      <div class="ad-banner-edit js-ad-banner">
        <div class="ad-preview-wrap">
          <div class="ad-preview js-ad-preview" style="aspect-ratio: <?php echo (int) $dim[0]; ?> / <?php echo (int) $dim[1]; ?>; max-width: <?php echo (int) $dim[0]; ?>px">
            <?php if ($img) : ?><img src="<?php echo esc_url($img); ?>" alt=""><?php else : ?><span class="ad-preview-empty js-ad-size-label"><?php echo (int) $dim[0]; ?> &times; <?php echo (int) $dim[1]; ?> px</span><?php endif; ?>
          </div>
          <small class="ad-preview-note">Pratinjau sesuai ukuran slot. Gambar dipotong otomatis agar pas (bagian tengah dipertahankan).</small>
        </div>
        <div class="ad-banner-fields">
          <?php if (count($sizes) > 1) : ?>
            <label class="m-field"><span>Ukuran banner</span>
              <select name="ad[<?php echo esc_attr($slot); ?>][size]" class="js-ad-size">
                <?php foreach ($sizes as $k => $s) : ?><option value="<?php echo esc_attr($k); ?>" data-w="<?php echo (int) $s[0]; ?>" data-h="<?php echo (int) $s[1]; ?>" <?php selected($cur, $k); ?>><?php echo (int) $s[0]; ?> &times; <?php echo (int) $s[1]; ?> px</option><?php endforeach; ?>
              </select>
            </label>
          <?php elseif ($sizes) : ?><input type="hidden" name="ad[<?php echo esc_attr($slot); ?>][size]" value="<?php echo esc_attr($cur); ?>"><?php endif; ?>
          <label class="m-btn m-file"><input type="file" name="ad_image[<?php echo esc_attr($slot); ?>]" accept="image/jpeg,image/png,image/webp,image/gif" class="js-ad-file"><span><?php echo $img ? 'Ganti gambar banner' : 'Unggah gambar banner'; ?></span></label>
          <label class="m-field"><span>Tautan saat banner diklik</span><input type="url" name="ad[<?php echo esc_attr($slot); ?>][link]" value="<?php echo esc_attr(sm_opt('ad_' . $slot . '_link')); ?>" placeholder="https://"></label>
          <label class="m-field"><span>Teks alternatif</span><input type="text" name="ad[<?php echo esc_attr($slot); ?>][alt]" value="<?php echo esc_attr(sm_opt('ad_' . $slot . '_alt')); ?>" placeholder="Nama pengiklan / isi banner"></label>
          <?php if ($img) : ?><label class="m-check"><input type="checkbox" name="ad[<?php echo esc_attr($slot); ?>][remove_image]" value="1"> Hapus gambar banner (kembali memakai kode iklan)</label><?php endif; ?>
        </div>
      </div>
      <label class="m-field"><span>Atau kode iklan <small>(dipakai jika tidak ada gambar banner)</small></span>
        <textarea name="ad[<?php echo esc_attr($slot); ?>][code]" rows="5" class="ad-code" spellcheck="false" placeholder="&lt;script async src=&quot;https://pagead2.googlesyndication.com/…&quot;&gt;&lt;/script&gt;  atau  &lt;a href=&quot;…&quot;&gt;&lt;img src=&quot;…&quot;&gt;&lt;/a&gt;"><?php echo esc_textarea((string) sm_opt('ad_' . $slot . '_code')); ?></textarea>
      </label>
    </details>
  <?php endforeach; ?>

  <button type="submit" class="m-submit is-inline">Simpan pengaturan iklan</button>
</form>
