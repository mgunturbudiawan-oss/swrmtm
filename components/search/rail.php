<?php if (!defined('ABSPATH')) exit;
/**
 * Search sidebar: results per year, related topics, search tips.
 * Props: facets
 */
$facets = $props['facets'] ?? suaramaritim_search_facets();
$max_year = $facets['years'] ? max($facets['years']) : 1;
?>
<aside class="rail side-col search-rail" aria-label="Ringkasan pencarian">
  <?php sm_component('ui/ad', array('slot' => 'sidebar_top')); ?>

  <?php if ($facets['years']) : ?>
  <section class="sr-box">
    <?php sm_component('ui/side-head', array('title' => 'Sebaran per Tahun')); ?>
    <ul class="sr-years">
      <?php foreach ($facets['years'] as $year => $n) : ?>
        <li><span class="y"><?php echo esc_html($year); ?></span><span class="track"><span style="width:<?php echo esc_attr(round($n / $max_year * 100)); ?>%"></span></span><span class="n"><?php echo (int) $n; ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php if ($facets['tags']) : ?>
  <section class="sr-box">
    <?php sm_component('ui/side-head', array('title' => 'Topik Terkait')); ?>
    <div class="tag-cloud sr-tags">
      <?php foreach ($facets['tags'] as $t) : ?><a href="<?php echo esc_url($t['url']); ?>"><?php echo esc_html($t['name']); ?> <span><?php echo (int) $t['count']; ?></span></a><?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="sr-box sr-tips">
    <?php sm_component('ui/side-head', array('title' => 'Tips Pencarian')); ?>
    <ul>
      <li>Gunakan <strong>kata kunci spesifik</strong>: <em>tarif tol laut</em> lebih tepat daripada <em>tol</em>.</li>
      <li>Persempit dengan filter <strong>kategori</strong> dan <strong>rentang waktu</strong>.</li>
      <li>Urutkan <strong>Terbaru</strong> untuk perkembangan kebijakan terkini.</li>
      <li>Klik <strong>Salin kutipan</strong> untuk sitasi siap pakai di kajian atau nota dinas.</li>
    </ul>
  </section>

  <?php if (is_active_sidebar('main-sidebar')) dynamic_sidebar('main-sidebar'); ?>
  <?php sm_component('ui/ad', array('slot' => 'sidebar_bottom')); ?>
</aside>
