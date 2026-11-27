<?php if (!defined('ABSPATH')) exit;
/**
 * Dashboard for staff (Penulis, Editor, Admin): analytics + popular stories + newsroom summary.
 * Editors/Admins see the whole site; authors see their own stories. Data: inc/analytics.php
 */
$user = wp_get_current_user();
$site = current_user_can('edit_others_posts');
$author = $site ? 0 : $user->ID;
$today = sm_stats_total(1, $author);
$d7 = sm_stats_total(7, $author);
$d7_prev = sm_stats_total(7, $author, 7);
$d30 = sm_stats_total(30, $author);
$daily = sm_stats_daily(30, $author);
$popular = sm_stats_popular(7, 10, $author);
$published = sm_stats_published(30, $author);
$since = get_option('sm_views_since');
$change = sm_stats_change($d7, $d7_prev);
$max = max(1, max($daily));
$hour = (int) wp_date('G');
$greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
$fmt = function ($n) { return number_format_i18n($n); };
$subs = $site ? sm_staff_subscriber_stats() : null;
$pending_comments = current_user_can('moderate_comments') ? (int) wp_count_comments()->moderated : null;
?>
<header class="acc-head">
  <h1><?php echo esc_html($greet . ', ' . ($user->first_name ?: $user->display_name)); ?></h1>
  <p><?php echo $site ? 'Ringkasan kinerja seluruh berita di situs.' : 'Ringkasan kinerja berita yang Anda tulis.'; ?></p>
</header>

<div class="an-cards">
  <div class="an-card"><span class="l">Tayangan hari ini</span><strong><?php echo esc_html($fmt($today)); ?></strong></div>
  <div class="an-card"><span class="l">7 hari terakhir</span><strong><?php echo esc_html($fmt($d7)); ?></strong><?php if ($change !== null) : ?><span class="an-delta <?php echo $change >= 0 ? 'is-up' : 'is-down'; ?>"><?php echo ($change >= 0 ? '▲ ' : '▼ ') . esc_html(abs($change)); ?>% dari minggu lalu</span><?php endif; ?></div>
  <div class="an-card"><span class="l">30 hari terakhir</span><strong><?php echo esc_html($fmt($d30)); ?></strong></div>
  <div class="an-card"><span class="l">Berita terbit (30 hari)</span><strong><?php echo esc_html($fmt($published)); ?></strong></div>
  <?php if ($subs) : ?><a class="an-card" href="<?php echo esc_url(sm_account_url('pelanggan')); ?>"><span class="l">Pelanggan email aktif</span><strong><?php echo esc_html($fmt($subs['active'])); ?></strong><span class="an-delta is-up">+<?php echo esc_html($fmt($subs['new30'])); ?> dalam 30 hari</span></a><?php endif; ?>
  <?php if ($pending_comments !== null) : ?><a class="an-card" href="<?php echo esc_url(admin_url('edit-comments.php?comment_status=moderated')); ?>" data-no-router><span class="l">Komentar menunggu</span><strong><?php echo esc_html($fmt($pending_comments)); ?></strong></a><?php endif; ?>
</div>

<section class="acc-box an-chart-box">
  <div class="acc-box-head"><h2>Tayangan 30 hari terakhir</h2><span class="an-total"><?php echo esc_html($fmt($d30)); ?> tayangan</span></div>
  <?php if (!$d30) : ?>
    <p class="an-empty">Belum ada data tayangan. Tayangan dihitung otomatis sejak <?php echo esc_html($since ? wp_date('j F Y', strtotime($since)) : 'hari ini'); ?> setiap kali pembaca membuka berita (bot, mesin pencari, dan staf yang sedang masuk tidak dihitung).</p>
  <?php endif; ?>
  <div class="an-chart" role="img" aria-label="Grafik tayangan harian 30 hari terakhir">
    <?php $i = 0; foreach ($daily as $day => $n) : $i++; ?>
      <div class="an-bar<?php echo $day === sm_day(0) ? ' is-today' : ''; ?>" title="<?php echo esc_attr(wp_date('j M', strtotime($day)) . ': ' . $fmt($n) . ' tayangan'); ?>">
        <span style="height:<?php echo esc_attr(round($n / $max * 100, 1)); ?>%"></span>
        <?php if ($i === 1 || $i % 7 === 0 || $i === count($daily)) : ?><em><?php echo esc_html(wp_date('j M', strtotime($day))); ?></em><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php sm_component('account/audience', array('author' => $author)); ?>

<section class="acc-box">
  <div class="acc-box-head"><h2>Berita populer (7 hari)</h2><?php if (current_user_can('edit_posts')) : ?><a href="<?php echo esc_url(sm_account_url('berita')); ?>">Kelola berita &rarr;</a><?php endif; ?></div>
  <?php if (!$popular) : ?>
    <p class="an-empty">Belum ada berita yang dibaca dalam 7 hari terakhir.</p>
  <?php else : $top = max(1, $popular[0]['views']); ?>
    <ol class="an-popular">
      <?php foreach ($popular as $n => $row) : $p = $row['post']; ?>
        <li>
          <span class="num"><?php echo (int) $n + 1; ?></span>
          <div class="an-pop-body">
            <a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(get_the_title($p)); ?></a>
            <span class="an-pop-meta"><?php echo esc_html(sm_author_name($p->post_author)); ?> &middot; <?php echo esc_html(get_the_date('j M Y', $p)); ?></span>
            <span class="an-pop-bar"><span style="width:<?php echo esc_attr(round($row['views'] / $top * 100)); ?>%"></span></span>
          </div>
          <strong class="an-pop-views"><?php echo esc_html($fmt($row['views'])); ?></strong>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</section>

<?php sm_component('account/newsroom-summary'); ?>
