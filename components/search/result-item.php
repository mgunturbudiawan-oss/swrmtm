<?php if (!defined('ABSPATH')) exit;
/**
 * One search result (inside the loop) with highlighted title and "Salin kutipan".
 * Props: terms (search terms to highlight)
 */
$terms = $props['terms'] ?? suaramaritim_search_terms();
$cats = get_the_category();
$img = get_the_post_thumbnail_url(get_the_ID(), 'suaramaritim-card');
?>
<li class="sr-item">
  <article<?php echo $img ? '' : ' class="no-thumb"'; ?>>
    <?php if ($img) : ?><a class="thumb sr-thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url($img); ?>" alt="" loading="lazy" decoding="async"></a><?php endif; ?>
    <div class="sr-body">
      <div class="sr-meta">
        <?php if ($cats) : ?><a class="badge" href="<?php echo esc_url(get_category_link($cats[0]->term_id)); ?>"><?php echo esc_html($cats[0]->name); ?></a><?php endif; ?>
        <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('j F Y')); ?></time>
      </div>
      <h2 class="sr-title"><a href="<?php the_permalink(); ?>"><?php echo suaramaritim_highlight(get_the_title(), $terms); // phpcs:ignore -- escaped in helper ?></a></h2>
      <div class="sr-actions">
        <button type="button" class="sr-cite js-cite" data-cite="<?php echo esc_attr(suaramaritim_citation(get_post())); ?>">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4h8a2 2 0 0 1 2 2v14l-6-3-6 3V6a2 2 0 0 1 2-2z"/></svg>
          <span class="sr-cite-label">Salin kutipan</span>
        </button>
      </div>
    </div>
  </article>
</li>
