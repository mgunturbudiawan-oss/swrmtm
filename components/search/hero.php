<?php if (!defined('ABSPATH')) exit;
/**
 * Search page header: title, big search box and the result summary.
 * Props: facets
 */
global $wp_query;
$query = get_search_query(false);
$f = suaramaritim_search_filters();
$facets = $props['facets'] ?? suaramaritim_search_facets();
$found = (int) $wp_query->found_posts;
$paged = max(1, (int) get_query_var('paged'));
$per = (int) get_query_var('posts_per_page') ?: (int) get_option('posts_per_page');
$from = $found ? ($paged - 1) * $per + 1 : 0;
$to = min($found, $paged * $per);
$cat_obj = $f['kategori'] ? get_category_by_slug($f['kategori']) : null;
$periods = suaramaritim_search_periods();
$sorts = suaramaritim_search_sorts();
?>
<section class="search-hero">
  <div class="container">
    <?php sm_component('ui/breadcrumbs', array('trail' => array(array('label' => 'Pencarian')))); ?>
    <h1 class="search-title">Pusat Pencarian Berita</h1>
    <p class="search-lead">Telusuri arsip berita, data, dan analisis untuk bahan kajian dan pengambilan kebijakan.</p>

    <form class="search-big" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
      <label class="screen-reader-text" for="search-big-input">Kata kunci</label>
      <svg class="search-big-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input id="search-big-input" type="search" name="s" value="<?php echo esc_attr($query); ?>" placeholder="Contoh: pelabuhan, tol laut, ekspor perikanan" autocomplete="off">
      <?php if ($f['kategori']) : ?><input type="hidden" name="kategori" value="<?php echo esc_attr($f['kategori']); ?>"><?php endif; ?>
      <?php if ($f['periode']) : ?><input type="hidden" name="periode" value="<?php echo esc_attr($f['periode']); ?>"><?php endif; ?>
      <button type="submit">Cari</button>
    </form>

    <div class="search-summary">
      <?php if ($found) : ?>
        <strong><?php echo number_format_i18n($found); ?></strong> berita ditemukan untuk <q><?php echo esc_html($query); ?></q>
        <?php if ($cat_obj) : ?> dalam <strong><?php echo esc_html($cat_obj->name); ?></strong><?php endif; ?>
        <?php if ($f['periode']) : ?> · <?php echo esc_html(strtolower($periods[$f['periode']])); ?><?php endif; ?>
        <span class="search-range">Menampilkan <?php echo (int) $from; ?>–<?php echo (int) $to; ?></span>
      <?php else : ?>
        Tidak ada berita yang cocok dengan <q><?php echo esc_html($query); ?></q><?php echo $cat_obj ? ' dalam ' . esc_html($cat_obj->name) : ''; ?>.
      <?php endif; ?>
    </div>
  </div>
</section>
