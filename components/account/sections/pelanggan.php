<?php if (!defined('ABSPATH')) exit;
/**
 * Account section "Kelola Pelanggan" (Editor & Admin): newsletter subscribers — counts, search,
 * status filter, activate / stop / delete, CSV export. Logic: inc/staff.php
 */
$stats = sm_staff_subscriber_stats();
$labels = array('active' => 'Aktif', 'pending' => 'Menunggu konfirmasi', 'unsubscribed' => 'Berhenti');
$status = isset($_GET['status']) && isset($labels[$_GET['status']]) ? sanitize_key(wp_unslash($_GET['status'])) : '';
$search = isset($_GET['cari']) ? sanitize_text_field(wp_unslash($_GET['cari'])) : '';
$page = max(1, absint($_GET['hal'] ?? 1));
list($rows, $total) = sm_staff_subscribers($status, $search, $page);
$pages = max(1, (int) ceil($total / 25));
$freqs = sm_frequencies();
$url = function ($args = array()) use ($status, $search) {
    return sm_account_url('pelanggan', array_filter(array_merge(array('status' => $status ?: null, 'cari' => $search ?: null), $args), function ($v) { return $v !== null && $v !== ''; }));
};
?>
<header class="acc-head acc-head-row">
  <div>
    <h1>Kelola Pelanggan</h1>
    <p>Pelanggan email berita (newsletter) dan anggota terdaftar. Data pribadi: gunakan hanya untuk keperluan redaksi.</p>
  </div>
  <a class="m-btn" href="<?php echo esc_url(wp_nonce_url(sm_account_url('pelanggan', array('export' => 'csv')), 'sm_export_subscribers')); ?>" data-no-router><?php echo sm_icon('download', 15); // phpcs:ignore ?>Ekspor CSV</a>
</header>

<div class="an-cards">
  <div class="an-card"><span class="l">Pelanggan aktif</span><strong><?php echo esc_html(number_format_i18n($stats['active'])); ?></strong></div>
  <div class="an-card"><span class="l">Baru (30 hari)</span><strong><?php echo esc_html(number_format_i18n($stats['new30'])); ?></strong></div>
  <div class="an-card"><span class="l">Menunggu konfirmasi</span><strong><?php echo esc_html(number_format_i18n($stats['pending'])); ?></strong></div>
  <div class="an-card"><span class="l">Anggota terdaftar</span><strong><?php echo esc_html(number_format_i18n($stats['members'])); ?></strong></div>
</div>
<?php if ($stats['freq']) : ?>
  <p class="an-freq">Frekuensi pelanggan aktif:
    <?php foreach ($stats['freq'] as $k => $n) : ?><span><?php echo esc_html(explode(' (', $freqs[$k] ?? $k)[0]); ?>: <strong><?php echo (int) $n; ?></strong></span><?php endforeach; ?>
  </p>
<?php endif; ?>

<nav class="nr-tabs" aria-label="Status pelanggan">
  <a href="<?php echo esc_url($url(array('status' => null, 'hal' => null))); ?>" class="<?php echo $status === '' ? 'is-active' : ''; ?>">Semua</a>
  <?php foreach ($labels as $k => $l) : ?><a href="<?php echo esc_url($url(array('status' => $k, 'hal' => null))); ?>" class="<?php echo $status === $k ? 'is-active' : ''; ?>"><?php echo esc_html($l); ?> <span><?php echo (int) $stats[$k]; ?></span></a><?php endforeach; ?>
</nav>
<form class="nr-search" method="get" action="<?php echo esc_url(sm_account_url('pelanggan')); ?>">
  <?php if ($status) : ?><input type="hidden" name="status" value="<?php echo esc_attr($status); ?>"><?php endif; ?>
  <input type="search" name="cari" value="<?php echo esc_attr($search); ?>" placeholder="Cari email atau nama…" aria-label="Cari pelanggan">
  <button type="submit" class="m-btn">Cari</button>
</form>

<?php if (!$rows) : ?>
  <div class="acc-empty"><?php echo sm_icon('users', 34); // phpcs:ignore ?><h2>Belum ada pelanggan<?php echo $search ? ' yang cocok' : ''; ?></h2><p>Pelanggan bertambah dari kotak newsletter dan pendaftaran anggota.</p></div>
<?php else : ?>
  <div class="sub-table-wrap">
    <table class="sub-table">
      <thead><tr><th>Pelanggan</th><th>Status</th><th>Frekuensi</th><th>Terdaftar</th><th><span class="screen-reader-text">Aksi</span></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r) : $back = $url(array('hal' => $page > 1 ? $page : null)); ?>
        <tr>
          <td><strong><?php echo esc_html($r->email); ?></strong><?php if ($r->display_name) : ?><small><?php echo esc_html($r->display_name); ?> &middot; anggota</small><?php endif; ?></td>
          <td><span class="nr-status s-<?php echo esc_attr(array('active' => 'publish', 'pending' => 'pending', 'unsubscribed' => 'trash')[$r->status] ?? 'draft'); ?>"><?php echo esc_html($labels[$r->status] ?? $r->status); ?></span></td>
          <td><?php echo esc_html(explode(' (', $freqs[$r->frequency] ?? $r->frequency)[0]); ?></td>
          <td><?php echo esc_html(wp_date('j M Y', strtotime($r->created_at . ' UTC'))); ?></td>
          <td class="sub-actions">
            <?php foreach (($r->status === 'active' ? array('deactivate' => 'Hentikan') : array('activate' => 'Aktifkan')) + array('delete' => 'Hapus') as $op => $label) : ?>
              <form method="post"<?php echo $op === 'delete' ? ' class="js-confirm" data-confirm="Hapus pelanggan ' . esc_attr($r->email) . '?"' : ''; ?>>
                <?php wp_nonce_field('sm_subscriber_manage', '_sm_nonce'); ?>
                <input type="hidden" name="sm_action" value="subscriber_manage"><input type="hidden" name="op" value="<?php echo esc_attr($op); ?>"><input type="hidden" name="sub_id" value="<?php echo (int) $r->id; ?>"><input type="hidden" name="redirect_to" value="<?php echo esc_attr(rawurlencode($back)); ?>">
                <button type="submit" class="m-btn<?php echo $op === 'delete' ? ' is-danger' : ''; ?>"><?php echo esc_html($label); ?></button>
              </form>
            <?php endforeach; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1) : ?>
    <nav class="pagination" aria-label="Halaman">
      <?php if ($page > 1) : ?><a class="page-numbers prev" href="<?php echo esc_url($url(array('hal' => $page - 1))); ?>">&larr; Sebelumnya</a><?php endif; ?>
      <span class="page-numbers current"><?php echo (int) $page; ?> / <?php echo (int) $pages; ?></span>
      <?php if ($page < $pages) : ?><a class="page-numbers next" href="<?php echo esc_url($url(array('hal' => $page + 1))); ?>">Berikutnya &rarr;</a><?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
