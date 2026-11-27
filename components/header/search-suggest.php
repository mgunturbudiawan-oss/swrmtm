<?php if (!defined('ABSPATH')) exit;
/**
 * "Hashtag populer" panel under the header search (desktop). Data: sm_popular_tags().
 */
if (!sm_opt('search_suggest')) return;
$tags = sm_popular_tags((int) sm_opt('search_trending_count') ?: 12);
?>
<div class="search-suggest" id="search-suggest" hidden>
  <?php if ($tags) : ?>
    <div class="ss-head"><span class="ss-fire" aria-hidden="true"></span>Hashtag populer</div>
    <ul class="ss-tags">
      <?php foreach ($tags as $i => $t) : ?>
        <li><a href="<?php echo esc_url($t['url']); ?>" data-name="<?php echo esc_attr(mb_strtolower($t['name'])); ?>"><span class="ss-rank"><?php echo (int) $i + 1; ?></span><?php echo esc_html(sm_hashtag($t['name'])); ?><?php if ($t['count']) : ?><small><?php echo esc_html(number_format_i18n($t['count'])); ?> berita</small><?php endif; ?></a></li>
      <?php endforeach; ?>
    </ul>
    <p class="ss-empty" hidden>Tidak ada hashtag yang cocok. Tekan <kbd>Enter</kbd> untuk mencari.</p>
  <?php endif; ?>
  <p class="ss-hint">Tekan <kbd>Enter</kbd> untuk mencari &middot; <kbd>Esc</kbd> untuk menutup</p>
</div>
<?php
