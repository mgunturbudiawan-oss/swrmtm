<?php if (!defined('ABSPATH')) exit;
$user = wp_get_current_user();
$posted = !empty($_POST['sm_action']); // keep typed values after a validation error
$val = function ($key) use ($user, $posted) {
    if ($posted && isset($_POST[$key])) return wp_unslash($_POST[$key]);
    if (in_array($key, array('first_name', 'last_name', 'description', 'user_url'), true)) return $user->$key;
    return get_user_meta($user->ID, $key, true);
};
$has_avatar = (bool) get_user_meta($user->ID, 'sm_avatar', true);
?>
<header class="acc-head">
  <h1>Profil</h1>
  <p>Data ini membantu kami menyajikan berita yang relevan. Hanya nama tampilan yang dapat dilihat publik saat Anda berkomentar.</p>
</header>
<form method="post" class="m-form acc-form" enctype="multipart/form-data">
  <?php wp_nonce_field('sm_profile', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="profile">

  <fieldset class="acc-box acc-photo">
    <legend>Foto profil</legend>
    <div class="acc-photo-row">
      <span class="acc-photo-preview js-avatar-preview"><?php echo get_avatar($user->ID, 96); ?></span>
      <div>
        <label class="m-btn m-file"><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="js-avatar-input"><span>Pilih foto</span></label>
        <?php if ($has_avatar) : ?><label class="m-check"><input type="checkbox" name="remove_avatar" value="1"> Hapus foto</label><?php endif; ?>
        <p class="m-hint">JPG, PNG, atau WEBP. Maksimal 2 MB. Disarankan foto persegi.</p>
      </div>
    </div>
  </fieldset>

  <?php foreach (sm_profile_fields() as $group_key => $group) : ?>
    <fieldset class="acc-box">
      <legend><?php echo esc_html($group[0]); ?></legend>
      <div class="m-grid-2">
        <?php foreach ($group[1] as $key => $f) :
          $opt = $f[2];
          $req = !empty($opt['required']);
          $wide = in_array($f[1], array('textarea'), true) || $key === 'user_url'; ?>
          <label class="m-field<?php echo $wide ? ' is-wide' : ''; ?>"><span><?php echo esc_html($f[0]); ?><?php echo $req ? ' <b class="req">*</b>' : ''; ?></span>
            <?php if ($f[1] === 'select') : ?>
              <select name="<?php echo esc_attr($key); ?>">
                <option value="">Pilih…</option>
                <?php foreach ($opt['options'] as $o) : ?><option value="<?php echo esc_attr($o); ?>"<?php selected($val($key), $o); ?>><?php echo esc_html($o); ?></option><?php endforeach; ?>
              </select>
            <?php elseif ($f[1] === 'textarea') : ?>
              <textarea name="<?php echo esc_attr($key); ?>" rows="4" maxlength="<?php echo (int) ($opt['maxlength'] ?? 400); ?>"><?php echo esc_textarea($val($key)); ?></textarea>
            <?php else : ?>
              <input type="<?php echo esc_attr($f[1]); ?>" name="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($val($key)); ?>"<?php echo $req ? ' required' : ''; ?><?php echo !empty($opt['autocomplete']) ? ' autocomplete="' . esc_attr($opt['autocomplete']) . '"' : ''; ?><?php echo !empty($opt['placeholder']) ? ' placeholder="' . esc_attr($opt['placeholder']) . '"' : ''; ?>>
            <?php endif; ?>
          </label>
        <?php endforeach; ?>
        <?php if ($group_key === 'pribadi') : ?>
          <label class="m-field"><span>Nama tampilan (publik)</span>
            <select name="display_name">
              <?php foreach (sm_display_name_choices($user->ID) as $c) : ?><option value="<?php echo esc_attr($c); ?>"<?php selected($user->display_name, $c); ?>><?php echo esc_html($c); ?></option><?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
      </div>
    </fieldset>
  <?php endforeach; ?>

  <fieldset class="acc-box">
    <legend>Email akun</legend>
    <div class="m-grid-2">
      <label class="m-field"><span>Email</span><input type="email" name="email" value="<?php echo esc_attr($posted ? sm_old('email') : $user->user_email); ?>" autocomplete="email" required></label>
      <label class="m-field"><span>Kata sandi saat ini <small>(hanya jika mengganti email)</small></span><input type="password" name="current_pwd" autocomplete="current-password"></label>
    </div>
    <p class="m-hint">Nama pengguna: <strong><?php echo esc_html($user->user_login); ?></strong> (tidak dapat diubah) · Bergabung sejak <?php echo esc_html(wp_date('j F Y', strtotime($user->user_registered))); ?></p>
  </fieldset>

  <button type="submit" class="m-submit is-inline">Simpan profil</button>
</form>
