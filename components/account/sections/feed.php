<?php if (!defined('ABSPATH')) exit;
$follows = sm_followed_cats();
$authors = function_exists('sm_followed_authors') ? sm_followed_authors() : array();
$paged = max(1, absint($_GET['hal'] ?? 1));
// berita dari kategori ATAU penulis yang diikuti
$ids = array();
if ($follows) $ids = array_merge($ids, get_posts(array('category__in' => $follows, 'numberposts' => 300, 'fields' => 'ids')));
if ($authors) $ids = array_merge($ids, get_posts(array('author__in' => $authors, 'numberposts' => 300, 'fields' => 'ids')));
$q = new WP_Query(array('post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 10, 'paged' => $paged, 'post__in' => $ids ? array_unique($ids) : array(0), 'orderby' => 'date', 'order' => 'DESC', 'ignore_sticky_posts' => true));
?>
<header class="acc-head">
  <h1>Feed Saya</h1>
  <p>Berita terbaru dari kategori dan penulis yang Anda ikuti.</p>
</header>
<?php if ($follows || $authors) : ?>
  <div class="acc-chips">
    <?php foreach ($authors as $au) : ?>
      <a class="chip" href="<?php echo esc_url(get_author_posts_url($au)); ?>"><?php echo esc_html(sm_author_name($au)); ?></a>
    <?php endforeach; ?>
    <?php foreach ($follows as $id) : $t = get_term($id, 'category'); if (!$t || is_wp_error($t)) continue; ?>
      <a class="chip" href="<?php echo esc_url(get_category_link($t)); ?>"><?php echo esc_html($t->name); ?></a>
    <?php endforeach; ?>
    <a class="chip chip-edit" href="<?php echo esc_url(sm_account_url('langganan')); ?>">+ Atur kategori</a>
  </div>
<?php endif; ?>

<?php if (!$follows && !$authors) : ?>
  <div class="acc-empty">
    <?php echo sm_icon('rss', 34); // phpcs:ignore ?>
    <h2>Feed Anda masih kosong</h2>
    <p>Ikuti kategori atau penulis yang Anda minati, dan berita terbarunya akan muncul di sini.</p>
    <a class="m-submit is-inline" href="<?php echo esc_url(sm_account_url('langganan')); ?>">Pilih kategori</a>
  </div>
<?php elseif (!$q->have_posts()) : ?>
  <div class="acc-empty"><h2>Belum ada berita</h2><p>Belum ada berita dari kategori atau penulis yang Anda ikuti.</p></div>
<?php else : ?>
  <div class="feed">
    <?php while ($q->have_posts()) : $q->the_post(); suaramaritim_feed_item(suaramaritim_item_from_post(get_post())); endwhile; wp_reset_postdata(); ?>
  </div>
  <?php if ($q->max_num_pages > 1) : ?>
    <nav class="pagination" aria-label="Halaman feed">
      <?php if ($paged > 1) : ?><a class="page-numbers prev" href="<?php echo esc_url(sm_account_url('feed', array('hal' => $paged - 1))); ?>">&larr; Sebelumnya</a><?php endif; ?>
      <span class="page-numbers current"><?php echo (int) $paged; ?></span>
      <?php if ($paged < $q->max_num_pages) : ?><a class="page-numbers next" href="<?php echo esc_url(sm_account_url('feed', array('hal' => $paged + 1))); ?>">Berikutnya &rarr;</a><?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
