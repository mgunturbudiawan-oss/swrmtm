<?php if (!defined('ABSPATH')) exit;
/**
 * Account section "Tulis Berita": create or edit a post (?id=123). Saved by sm_post_article()
 * in inc/newsroom.php. Behaviour: assets/js/components/account/sections/tulis.js
 */
$id = absint($_GET['id'] ?? ($_POST['post_id'] ?? 0));
$post = $id ? sm_nr_post($id) : null;
if ($id && !$post) : ?>
  <div class="acc-empty"><h2>Berita tidak ditemukan</h2><p>Berita ini tidak ada atau Anda tidak berhak menyuntingnya.</p><a class="m-submit is-inline" href="<?php echo esc_url(sm_account_url('berita')); ?>">Kembali ke Kelola Berita</a></div>
  <?php return;
endif;

$posted = !empty($_POST['sm_action']) && $_POST['sm_action'] === 'article'; // keep typed values after an error
$val = function ($key, $from_post) use ($posted) { return $posted && isset($_POST[$key]) ? wp_unslash($_POST[$key]) : $from_post; };
$status = $post ? $post->post_status : 'draft';
$statuses = sm_nr_statuses();
$is_live = in_array($status, array('publish', 'future'), true);
$can_publish = current_user_can('publish_posts');
$sel_cats = $posted ? array_map('absint', (array) ($_POST['cats'] ?? array())) : ($post ? wp_get_post_categories($post->ID) : array());
$tags = $post ? implode(', ', wp_get_post_tags($post->ID, array('fields' => 'names'))) : '';
$thumb_id = $post ? get_post_thumbnail_id($post) : 0;
$date = $post && $post->post_status !== 'draft' ? get_the_date('Y-m-d\TH:i', $post) : '';
$cats = get_categories(array('hide_empty' => false, 'orderby' => 'name'));
?>
<header class="acc-head acc-head-row">
  <div>
    <h1><?php echo $post ? 'Edit Berita' : 'Tulis Berita'; ?></h1>
    <p><?php if ($post) : ?>Status: <span class="nr-status s-<?php echo esc_attr($status); ?>"><?php echo esc_html($statuses[$status] ?? $status); ?></span><?php if ($is_live) : ?> &middot; <a href="<?php echo esc_url(get_permalink($post)); ?>" target="_blank" rel="noopener">Lihat berita</a><?php elseif ($post) : ?> &middot; <a href="<?php echo esc_url(get_preview_post_link($post)); ?>" target="_blank" rel="noopener">Pratinjau</a><?php endif; ?><?php else : ?><?php echo $can_publish ? 'Tulis lalu terbitkan langsung, atau simpan sebagai draf.' : 'Berita Anda akan ditinjau editor sebelum terbit.'; ?><?php endif; ?></p>
  </div>
  <a class="m-btn" href="<?php echo esc_url(sm_account_url('berita')); ?>">&larr; Kelola Berita</a>
</header>

<form method="post" class="m-form acc-form nr-form js-nr-form" enctype="multipart/form-data">
  <?php wp_nonce_field('sm_article', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="article">
  <input type="hidden" name="post_id" value="<?php echo (int) ($post ? $post->ID : 0); ?>">

  <fieldset class="acc-box">
    <label class="m-field"><span>Judul <b class="req">*</b></span>
      <input type="text" name="title" class="nr-title" maxlength="200" required value="<?php echo esc_attr($val('title', $post ? $post->post_title : '')); ?>" placeholder="Judul berita yang jelas dan informatif">
      <small class="nr-count"><span class="js-title-count">0</span>/100 karakter disarankan</small>
    </label>
    <label class="m-field"><span>Ringkasan</span>
      <textarea name="excerpt" rows="2" maxlength="300" placeholder="1–2 kalimat inti berita (tampil di bawah judul dan di hasil Google)"><?php echo esc_textarea($val('excerpt', $post ? $post->post_excerpt : '')); ?></textarea>
    </label>
    <div class="m-field nr-editor"><span>Isi berita <b class="req">*</b></span>
      <?php wp_editor($val('sm_content', $post ? $post->post_content : ''), 'sm_content', array(
          'textarea_name' => 'sm_content',
          'textarea_rows' => 18,
          'media_buttons' => current_user_can('upload_files'),
          'teeny' => false,
          'quicktags' => true,
          'editor_height' => 420,
      )); ?>
    </div>
  </fieldset>

  <fieldset class="acc-box">
    <legend><?php echo sm_icon('image'); // phpcs:ignore ?> Gambar utama</legend>
    <div class="nr-thumb-row">
      <span class="nr-thumb-preview js-thumb-preview"><?php echo $thumb_id ? wp_get_attachment_image($thumb_id, 'suaramaritim-card') : sm_icon('image', 30); // phpcs:ignore ?></span>
      <div class="nr-thumb-fields">
        <?php if (current_user_can('upload_files')) : ?>
          <label class="m-btn m-file"><input type="file" name="thumb" accept="image/jpeg,image/png,image/webp" class="js-thumb-input"><span><?php echo $thumb_id ? 'Ganti gambar' : 'Pilih gambar'; ?></span></label>
          <p class="m-hint">JPG, PNG, atau WEBP, maksimal 8 MB. Disarankan lanskap, lebar minimal 1200 px.</p>
        <?php else : ?>
          <p class="m-hint">Akun Anda belum bisa mengunggah gambar. Editor akan menambahkannya.</p>
        <?php endif; ?>
        <label class="m-field"><span>Keterangan foto</span><input type="text" name="thumb_caption" maxlength="250" value="<?php echo esc_attr($val('thumb_caption', $thumb_id ? wp_get_attachment_caption($thumb_id) : '')); ?>" placeholder="Contoh: Kapal melintas di Selat Malaka. Foto: Nama Fotografer"></label>
        <?php if ($thumb_id) : ?><label class="m-check"><input type="checkbox" name="remove_thumb" value="1"> Hapus gambar utama</label><?php endif; ?>
      </div>
    </div>
  </fieldset>

  <fieldset class="acc-box">
    <legend><?php echo sm_icon('grid'); // phpcs:ignore ?> Kategori &amp; tag</legend>
    <div class="nr-cats">
      <?php foreach ($cats as $c) : if ($c->slug === 'uncategorized') continue; ?>
        <label class="nr-cat<?php echo $c->parent ? ' is-child' : ''; ?>"><input type="checkbox" name="cats[]" value="<?php echo (int) $c->term_id; ?>" <?php checked(in_array((int) $c->term_id, $sel_cats, true)); ?>> <?php echo esc_html($c->name); ?></label>
      <?php endforeach; ?>
    </div>
    <label class="m-field"><span>Tag</span>
      <input type="text" name="tags" value="<?php echo esc_attr($val('tags', $tags)); ?>" placeholder="Pisahkan dengan koma, contoh: pelabuhan, tol laut, Belawan">
    </label>
  </fieldset>

  <fieldset class="acc-box">
    <legend><?php echo sm_icon('mail'); // phpcs:ignore ?> Penerbitan</legend>
    <label class="m-field"><span>Tanggal &amp; jam terbit <small>(kosong = saat diterbitkan; isi waktu yang akan datang untuk menjadwalkan)</small></span>
      <input type="datetime-local" name="post_date" value="<?php echo esc_attr($val('post_date', $date)); ?>">
    </label>
    <div class="nr-submit">
      <?php if ($is_live) : ?>
        <button type="submit" name="intent" value="update" class="m-submit is-inline"><?php echo sm_icon('check', 16); // phpcs:ignore ?>Perbarui berita</button>
        <button type="submit" name="intent" value="draft" class="m-btn js-confirm-btn" data-confirm="Tarik berita ini dari situs dan jadikan draf?">Jadikan draf</button>
      <?php else : ?>
        <button type="submit" name="intent" value="publish" class="m-submit is-inline"><?php echo sm_icon($can_publish ? 'check' : 'mail', 16); // phpcs:ignore ?><?php echo $can_publish ? 'Terbitkan' : 'Kirim untuk ditinjau'; ?></button>
        <button type="submit" name="intent" value="draft" class="m-btn" formnovalidate>Simpan draf</button>
      <?php endif; ?>
    </div>
  </fieldset>
</form>
