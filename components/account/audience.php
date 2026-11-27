<?php if (!defined('ABSPATH')) exit;
/**
 * "Pembaca" panel on the staff dashboard: city, province, country, device, browser, OS and
 * traffic source of the counted reads (aggregates, no IP addresses). Data: inc/analytics.php
 * Props: author (int, 0 = whole site)
 */
$author = (int) ($props['author'] ?? 0);
$days = (isset($_GET['periode']) && (int) $_GET['periode'] === 7) ? 7 : 30;
$panels = array(
    'device' => array('Perangkat', 3),
    'city' => array('Kota teratas', 10),
    'region' => array('Provinsi', 10),
    'source' => array('Sumber pengunjung', 8),
    'browser' => array('Peramban', 6),
    'os' => array('Sistem operasi', 6),
    'country' => array('Negara', 6),
);
$data = array();
foreach ($panels as $dim => $p) $data[$dim] = sm_stats_dim($dim, $days, $p[1], $author);
$has = array_sum($data['device']) > 0;
$fmt = function ($n) { return number_format_i18n($n); };
$geo_ready = function_exists('sm_geo_ready') && sm_geo_ready();
?>
<section class="acc-box aud-box" id="pembaca">
  <div class="acc-box-head">
    <h2>Pembaca</h2>
    <nav class="aud-period" aria-label="Periode">
      <?php foreach (array(7 => '7 hari', 30 => '30 hari') as $d => $l) : ?><a href="<?php echo esc_url(sm_account_url('', $d === 30 ? array() : array('periode' => $d)) . '#pembaca'); ?>" class="<?php echo $days === $d ? 'is-active' : ''; ?>"><?php echo esc_html($l); ?></a><?php endforeach; ?>
    </nav>
  </div>
  <?php if (!$geo_ready && current_user_can('manage_options')) : ?>
    <p class="m-notice m-notice-info">Kota pembaca belum terdeteksi. <a href="<?php echo esc_url(sm_account_url('pengaturan') . '#geo'); ?>">Unduh database lokasi</a> di Pengaturan (sekali saja, lalu diperbarui otomatis tiap bulan).</p>
  <?php endif; ?>
  <?php if (!$has) : ?>
    <p class="an-empty">Belum ada data pembaca dalam <?php echo (int) $days; ?> hari terakhir. Detail pembaca dicatat untuk setiap tayangan baru.</p>
  <?php else : ?>
    <div class="aud-grid">
      <?php foreach ($panels as $dim => $p) : $rows = $data[$dim]; if (!$rows) continue; $total = max(1, array_sum($rows)); ?>
        <div class="aud-panel aud-<?php echo esc_attr($dim); ?>">
          <h3><?php echo esc_html($p[0]); ?></h3>
          <ol>
            <?php foreach ($rows as $val => $n) : $pct = round($n / $total * 100); ?>
              <li class="<?php echo $val === 'Tidak diketahui' ? 'is-unknown' : ''; ?>">
                <span class="aud-label"><?php echo esc_html($val); ?></span>
                <span class="aud-num"><?php echo esc_html($fmt($n)); ?> <small><?php echo (int) $pct; ?>%</small></span>
                <span class="aud-bar"><span style="width:<?php echo (int) $pct; ?>%"></span></span>
              </li>
            <?php endforeach; ?>
          </ol>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <p class="aud-note">Dihitung dari tayangan berita tanpa menyimpan alamat IP. Persentase berdasarkan <?php echo (int) $days; ?> hari terakhir<?php echo $author ? ', berita Anda saja' : ''; ?>. Data lokasi: <a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a> (CC BY 4.0).</p>
</section>
