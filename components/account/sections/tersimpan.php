<?php if (!defined('ABSPATH')) exit;
$ids = sm_bookmarks();
$posts = $ids ? get_posts(array('post_type' => 'post', 'post_status' => 'publish', 'post__in' => $ids, 'orderby' => 'post__in', 'posts_per_page' => 100)) : array();
?>
<header class="acc-head">
  <h1>Tersimpan</h1>
  <p>Berita yang Anda simpan untuk dibaca nanti.</p>
</header>
<?php if (!$posts) : ?>
  <div class="acc-empty">
    <?php echo sm_icon('bookmark', 34); // phpcs:ignore ?>
    <h2>Belum ada berita tersimpan</h2>
    <p>Klik tombol <strong>Simpan</strong> di halaman berita untuk menyimpannya di sini.</p>
    <a class="m-submit is-inline" href="<?php echo esc_url(home_url('/')); ?>">Jelajahi berita</a>
  </div>
<?php else : ?>
  <ul class="acc-saved">
    <?php foreach ($posts as $p) : $it = suaramaritim_item_from_post($p, 'suaramaritim-thumb'); ?>
      <li class="acc-saved-item">
        <a class="thumb" href="<?php echo esc_url($it['url']); ?>"><img src="<?php echo esc_url($it['img']); ?>" alt="" loading="lazy"></a>
        <div>
          <em><?php echo esc_html($it['cat']); ?></em>
          <h3><a href="<?php echo esc_url($it['url']); ?>"><?php echo esc_html($it['title']); ?></a></h3>
          <time datetime="<?php echo esc_attr($it['iso']); ?>"><?php echo esc_html($it['time']); ?></time>
        </div>
        <?php sm_bookmark_button($p->ID); ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
