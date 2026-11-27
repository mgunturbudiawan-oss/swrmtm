<?php if (!defined('ABSPATH')) exit;
/**
 * Category chips + time / sort selects. Behaviour: assets/js/components/search.js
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
<div class="search-filters">
  <div class="filter-chips" role="list" aria-label="Filter kategori">
    <a role="listitem" class="chip<?php echo $f['kategori'] ? '' : ' is-active'; ?>" href="<?php echo esc_url(suaramaritim_search_url(array('kategori' => null, 'paged' => null))); ?>">Semua <span><?php echo (int) $facets['total']; ?></span></a>
    <?php foreach ($facets['cats'] as $slug => $c) : ?>
      <a role="listitem" class="chip<?php echo $f['kategori'] === $slug ? ' is-active' : ''; ?>" href="<?php echo esc_url(suaramaritim_search_url(array('kategori' => $slug))); ?>"><?php echo esc_html($c['name']); ?> <span><?php echo (int) $c['count']; ?></span></a>
    <?php endforeach; ?>
  </div>
  <form class="filter-selects js-autosubmit" method="get" action="<?php echo esc_url(home_url('/')); ?>">
    <input type="hidden" name="s" value="<?php echo esc_attr($query); ?>">
    <?php if ($f['kategori']) : ?><input type="hidden" name="kategori" value="<?php echo esc_attr($f['kategori']); ?>"><?php endif; ?>
    <label><span>Waktu</span>
      <select name="periode">
        <?php foreach ($periods as $k => $label) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($f['periode'], $k); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
      </select>
    </label>
    <label><span>Urutkan</span>
      <select name="urut">
        <?php foreach ($sorts as $k => $label) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($f['urut'], $k); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
      </select>
    </label>
    <noscript><button type="submit">Terapkan</button></noscript>
  </form>
</div>
