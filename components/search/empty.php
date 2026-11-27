<?php if (!defined('ABSPATH')) exit;
/**
 * No search results: tips and popular categories.
 */
$f = suaramaritim_search_filters();
?>
<div class="sr-empty">
  <div class="sr-empty-icon" aria-hidden="true"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M8.5 8.5l5 5M13.5 8.5l-5 5"/></svg></div>
  <h2>Belum ada hasil yang cocok</h2>
  <ul>
    <li>Periksa ejaan kata kunci.</li>
    <li>Gunakan kata yang lebih umum, misalnya <em>pelabuhan</em> atau <em>perikanan</em>.</li>
    <?php if ($f['kategori'] || $f['periode']) : ?><li><a href="<?php echo esc_url(suaramaritim_search_url(array('kategori' => null, 'periode' => null))); ?>">Hapus filter kategori &amp; waktu</a> lalu cari lagi.</li><?php endif; ?>
  </ul>
  <?php $pop = get_categories(array('orderby' => 'count', 'order' => 'DESC', 'number' => 8, 'hide_empty' => true)); if ($pop) : ?>
    <p class="sr-empty-label">Jelajahi kategori</p>
    <div class="filter-chips">
      <?php foreach ($pop as $c) : ?><a class="chip" href="<?php echo esc_url(get_category_link($c)); ?>"><?php echo esc_html($c->name); ?> <span><?php echo (int) $c->count; ?></span></a><?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
