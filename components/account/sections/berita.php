<?php if (!defined('ABSPATH')) exit;
/**
 * Account section "Kelola Berita": the writer's posts (all posts for editors/admins) with
 * status tabs, search, and edit / view / trash / restore / delete. Logic: inc/newsroom.php
 */
$statuses = sm_nr_statuses();
$tab = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : 'all';
if ($tab !== 'all' && !isset($statuses[$tab])) $tab = 'all';
$mine = !empty($_GET['milik']) || !current_user_can('edit_others_posts');
$q_search = isset($_GET['cari']) ? sanitize_text_field(wp_unslash($_GET['cari'])) : '';
$paged = max(1, absint($_GET['hal'] ?? 1));
$counts = sm_nr_counts(!empty($_GET['milik']));
$is_editor = current_user_can('edit_others_posts');

$q = new WP_Query(sm_nr_scope_args(!empty($_GET['milik'])) + array(
    'post_status' => $tab === 'all' ? array_values(array_diff(array_keys($statuses), array('trash'))) : $tab,
    'posts_per_page' => 15,
    'paged' => $paged,
    's' => $q_search,
    'orderby' => 'modified',
    'order' => 'DESC',
));
$url = function ($args = array()) use ($tab, $q_search) {
    $base = array_filter(array('status' => $tab !== 'all' ? $tab : null, 'cari' => $q_search ?: null, 'milik' => !empty($_GET['milik']) ? 1 : null));
    return sm_account_url('berita', array_filter(array_merge($base, $args), function ($v) { return $v !== null && $v !== ''; }));
};
?>
<header class="acc-head acc-head-row">
  <div>
    <h1>Kelola Berita</h1>
    <p><?php echo $is_editor ? 'Semua berita di situs ini. Anda bisa menyunting, menerbitkan, atau menghapus berita siapa pun.' : 'Berita yang Anda tulis. Sunting, terbitkan, atau hapus dari sini.'; ?></p>
  </div>
  <a class="m-submit is-inline" href="<?php echo esc_url(sm_account_url('tulis')); ?>" data-no-router><?php echo sm_icon('plus', 16); // phpcs:ignore ?>Tulis berita</a>
</header>

<nav class="nr-tabs" aria-label="Status berita">
  <a href="<?php echo esc_url($url(array('status' => null, 'hal' => null))); ?>" class="<?php echo $tab === 'all' ? 'is-active' : ''; ?>">Semua <span><?php echo (int) $counts['all']; ?></span></a>
  <?php foreach ($statuses as $key => $label) : if (!$counts[$key] && $key !== 'trash' && $key !== $tab) continue; ?>
    <a href="<?php echo esc_url($url(array('status' => $key, 'hal' => null))); ?>" class="<?php echo $tab === $key ? 'is-active' : ''; ?>"><?php echo esc_html($label); ?> <span><?php echo (int) $counts[$key]; ?></span></a>
  <?php endforeach; ?>
</nav>

<form class="nr-search" method="get" action="<?php echo esc_url(sm_account_url('berita')); ?>">
  <?php if ($tab !== 'all') : ?><input type="hidden" name="status" value="<?php echo esc_attr($tab); ?>"><?php endif; ?>
  <input type="search" name="cari" value="<?php echo esc_attr($q_search); ?>" placeholder="Cari judul berita…" aria-label="Cari berita">
  <?php if ($is_editor) : ?><label class="m-check"><input type="checkbox" name="milik" value="1" <?php checked(!empty($_GET['milik'])); ?> onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"> Hanya berita saya</label><?php endif; ?>
  <button type="submit" class="m-btn">Cari</button>
</form>

<?php if (!$q->have_posts()) : ?>
  <div class="acc-empty">
    <?php echo sm_icon('news', 34); // phpcs:ignore ?>
    <h2><?php echo $q_search ? 'Tidak ada berita yang cocok' : ($tab === 'trash' ? 'Sampah kosong' : 'Belum ada berita'); ?></h2>
    <p><?php echo $q_search ? 'Coba kata kunci lain.' : 'Mulai tulis berita pertama Anda.'; ?></p>
    <?php if ($tab !== 'trash') : ?><a class="m-submit is-inline" href="<?php echo esc_url(sm_account_url('tulis')); ?>" data-no-router>Tulis berita</a><?php endif; ?>
  </div>
<?php else : ?>
  <ul class="nr-list">
    <?php while ($q->have_posts()) : $q->the_post();
      $post = get_post();
      $status = $post->post_status;
      $thumb = get_the_post_thumbnail_url($post, 'suaramaritim-thumb');
      $cats = get_the_category();
      $edit = sm_account_url('tulis', array('id' => $post->ID));
      $can_delete = current_user_can('delete_post', $post->ID);
      $back = $url(array('hal' => $paged > 1 ? $paged : null));
    ?>
      <li class="nr-item is-<?php echo esc_attr($status); ?>">
        <a class="nr-thumb thumb" href="<?php echo esc_url($status === 'trash' ? '#' : $edit); ?>" data-no-router tabindex="-1" aria-hidden="true"><?php if ($thumb) : ?><img src="<?php echo esc_url($thumb); ?>" alt="" loading="lazy"><?php else : echo sm_icon('image', 22); endif; // phpcs:ignore ?></a>
        <div class="nr-body">
          <div class="nr-meta">
            <span class="nr-status s-<?php echo esc_attr($status); ?>"><?php echo esc_html($statuses[$status] ?? $status); ?></span>
            <?php if ($cats) : ?><span><?php echo esc_html($cats[0]->name); ?></span><?php endif; ?>
            <?php if ($is_editor) : ?><span><?php echo esc_html(sm_author_name($post->post_author)); ?></span><?php endif; ?>
            <time datetime="<?php echo esc_attr(get_the_modified_date('c')); ?>" title="Terakhir diubah">Diubah <?php echo esc_html(get_the_modified_date('j M Y, H:i')); ?></time>
          </div>
          <h3><?php if ($status !== 'trash') : ?><a href="<?php echo esc_url($edit); ?>" data-no-router><?php echo esc_html(get_the_title() ?: '(Tanpa judul)'); ?></a><?php else : echo esc_html(get_the_title() ?: '(Tanpa judul)'); endif; ?></h3>
          <div class="nr-actions">
            <?php if ($status !== 'trash') : ?>
              <a class="m-btn" href="<?php echo esc_url($edit); ?>" data-no-router><?php echo sm_icon('edit', 15); // phpcs:ignore ?>Edit</a>
              <a class="m-btn" href="<?php echo esc_url($status === 'publish' ? get_permalink() : get_preview_post_link($post)); ?>" target="_blank" rel="noopener"><?php echo sm_icon($status === 'publish' ? 'external' : 'eye', 15); // phpcs:ignore ?><?php echo $status === 'publish' ? 'Lihat' : 'Pratinjau'; ?></a>
              <?php if ($can_delete) : ?>
              <form method="post" class="js-confirm" data-confirm="Pindahkan &quot;<?php echo esc_attr(get_the_title()); ?>&quot; ke Sampah?">
                <?php wp_nonce_field('sm_article-manage', '_sm_nonce'); ?>
                <input type="hidden" name="sm_action" value="article-manage"><input type="hidden" name="op" value="trash"><input type="hidden" name="post_id" value="<?php echo (int) $post->ID; ?>"><input type="hidden" name="redirect_to" value="<?php echo esc_attr(rawurlencode($back)); ?>">
                <button type="submit" class="m-btn is-danger"><?php echo sm_icon('trash', 15); // phpcs:ignore ?>Hapus</button>
              </form>
              <?php endif; ?>
            <?php elseif ($can_delete) : ?>
              <form method="post">
                <?php wp_nonce_field('sm_article-manage', '_sm_nonce'); ?>
                <input type="hidden" name="sm_action" value="article-manage"><input type="hidden" name="op" value="restore"><input type="hidden" name="post_id" value="<?php echo (int) $post->ID; ?>"><input type="hidden" name="redirect_to" value="<?php echo esc_attr(rawurlencode($back)); ?>">
                <button type="submit" class="m-btn"><?php echo sm_icon('undo', 15); // phpcs:ignore ?>Pulihkan</button>
              </form>
              <form method="post" class="js-confirm" data-confirm="Hapus permanen &quot;<?php echo esc_attr(get_the_title()); ?>&quot;? Tindakan ini tidak bisa dibatalkan.">
                <?php wp_nonce_field('sm_article-manage', '_sm_nonce'); ?>
                <input type="hidden" name="sm_action" value="article-manage"><input type="hidden" name="op" value="delete"><input type="hidden" name="post_id" value="<?php echo (int) $post->ID; ?>"><input type="hidden" name="redirect_to" value="<?php echo esc_attr(rawurlencode($back)); ?>">
                <button type="submit" class="m-btn is-danger"><?php echo sm_icon('trash', 15); // phpcs:ignore ?>Hapus permanen</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </li>
    <?php endwhile; wp_reset_postdata(); ?>
  </ul>
  <?php if ($q->max_num_pages > 1) : ?>
    <nav class="pagination" aria-label="Halaman">
      <?php if ($paged > 1) : ?><a class="page-numbers prev" href="<?php echo esc_url($url(array('hal' => $paged - 1))); ?>">&larr; Sebelumnya</a><?php endif; ?>
      <span class="page-numbers current"><?php echo (int) $paged; ?> / <?php echo (int) $q->max_num_pages; ?></span>
      <?php if ($paged < $q->max_num_pages) : ?><a class="page-numbers next" href="<?php echo esc_url($url(array('hal' => $paged + 1))); ?>">Berikutnya &rarr;</a><?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
