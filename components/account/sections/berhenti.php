<?php if (!defined('ABSPATH')) exit;
$token = isset($_GET['t']) ? sanitize_text_field(wp_unslash($_GET['t'])) : '';
$row = $token ? sm_sub_by('token', $token) : null; ?>
<?php if (!$row) : ?>
  <h1 class="auth-title">Tautan tidak valid</h1>
  <p class="auth-sub">Kami tidak menemukan langganan untuk tautan ini.</p>
<?php elseif ($row->status === 'unsubscribed') : ?>
  <div class="auth-icon is-ok"><?php echo sm_icon('check', 28); // phpcs:ignore ?></div>
  <h1 class="auth-title">Anda sudah berhenti berlangganan</h1>
  <p class="auth-sub"><strong><?php echo esc_html($row->email); ?></strong> tidak akan lagi menerima email ringkasan berita.</p>
  <p class="auth-foot">Berubah pikiran? <a href="<?php echo esc_url(is_user_logged_in() ? sm_account_url('langganan') : home_url('/')); ?>">Berlangganan lagi</a></p>
<?php else : ?>
  <h1 class="auth-title">Berhenti berlangganan?</h1>
  <p class="auth-sub">Email <strong><?php echo esc_html($row->email); ?></strong> tidak akan lagi menerima ringkasan berita.</p>
  <form method="post" class="m-form">
    <?php wp_nonce_field('sm_unsubscribe', '_sm_nonce'); ?>
    <input type="hidden" name="sm_action" value="unsubscribe">
    <input type="hidden" name="t" value="<?php echo esc_attr($token); ?>">
    <button type="submit" class="m-submit is-danger">Ya, berhenti berlangganan</button>
  </form>
  <p class="auth-foot">Ingin mengurangi email saja? <a href="<?php echo esc_url(sm_account_url('langganan')); ?>">Ubah ke ringkasan mingguan</a></p>
<?php endif; ?>
