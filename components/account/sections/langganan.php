<?php if (!defined('ABSPATH')) exit;
$user = wp_get_current_user();
$sub = sm_sub_by('user_id', $user->ID) ?: sm_sub_by('email', $user->user_email);
$current = ($sub && $sub->status === 'active') ? $sub->frequency : 'off';
$follows = sm_followed_cats();
$cats = get_categories(array('hide_empty' => false, 'exclude' => array((int) get_option('default_category'))));
$cats = array_filter($cats, function ($c) { return !in_array($c->slug, array('uncategorized', 'tak-berkategori'), true); });
?>
<header class="acc-head">
  <h1>Langganan</h1>
  <p>Atur email ringkasan berita dan kategori yang Anda ikuti.</p>
</header>
<form method="post" class="m-form acc-form">
  <?php wp_nonce_field('sm_subscriptions', '_sm_nonce'); ?>
  <input type="hidden" name="sm_action" value="subscriptions">

  <fieldset class="acc-box">
    <legend><?php echo sm_icon('mail'); // phpcs:ignore ?> Email berita ke <strong><?php echo esc_html($user->user_email); ?></strong></legend>
    <div class="m-options">
      <?php foreach (sm_frequencies() as $k => $label) : ?>
        <label class="m-option"><input type="radio" name="frequency" value="<?php echo esc_attr($k); ?>"<?php checked($current, $k); ?>><span><?php echo esc_html($label); ?></span></label>
      <?php endforeach; ?>
    </div>
    <p class="m-hint">Ringkasan harian dikirim sekitar pukul <?php echo esc_html(sprintf('%02d.00', (int) sm_opt('digest_hour'))); ?> WIB. Jika Anda belum mengikuti kategori, email berisi berita dari semua kategori.</p>
  </fieldset>

  <fieldset class="acc-box">
    <legend><?php echo sm_icon('plus'); // phpcs:ignore ?> Kategori yang Anda ikuti</legend>
    <div class="m-cats">
      <?php foreach ($cats as $c) : ?>
        <label class="m-cat"><input type="checkbox" name="cats[]" value="<?php echo (int) $c->term_id; ?>"<?php checked(in_array((int) $c->term_id, $follows, true)); ?>><span><strong><?php echo esc_html($c->name); ?></strong><small><?php echo (int) $c->count; ?> berita</small></span></label>
      <?php endforeach; ?>
    </div>
    <p class="m-hint">Kategori yang diikuti menentukan isi <a href="<?php echo esc_url(sm_account_url('feed')); ?>">Feed Saya</a> dan email berita Anda.</p>
  </fieldset>

  <button type="submit" class="m-submit is-inline">Simpan pengaturan</button>
</form>
