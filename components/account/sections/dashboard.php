<?php if (!defined('ABSPATH')) exit;
// staff (Penulis, Editor, Admin) get the analytics dashboard
if (function_exists('sm_is_staff') && sm_is_staff()) { sm_component('account/staff-dashboard'); return; }
$user = wp_get_current_user();
$follows = sm_followed_cats();
$saved = sm_bookmarks();
$sub = sm_sub_by('user_id', $user->ID) ?: sm_sub_by('email', $user->user_email);
$freqs = sm_frequencies();
$sub_label = ($sub && $sub->status === 'active') ? $freqs[$sub->frequency] : 'Tidak aktif';
$complete = sm_profile_completeness($user->ID);
$latest = suaramaritim_items($follows ? array('category__in' => $follows) : array(), 5, 'suaramaritim-thumb', false);
$hour = (int) wp_date('G');
$greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
?>
<header class="acc-head">
  <h1><?php echo esc_html($greet . ', ' . ($user->first_name ?: $user->display_name)); ?></h1>
  <p>Kelola minat berita, langganan email, dan profil Anda di satu tempat.</p>
</header>

<div class="acc-stats">
  <a class="acc-stat" href="<?php echo esc_url(sm_account_url('langganan')); ?>"><span class="n"><?php echo count($follows); ?></span><span class="l">Kategori diikuti</span></a>
  <a class="acc-stat" href="<?php echo esc_url(sm_account_url('tersimpan')); ?>"><span class="n"><?php echo count($saved); ?></span><span class="l">Berita tersimpan</span></a>
  <a class="acc-stat" href="<?php echo esc_url(sm_account_url('langganan')); ?>"><span class="n acc-stat-text"><?php echo esc_html($sub && $sub->status === 'active' ? 'Aktif' : 'Nonaktif'); ?></span><span class="l">Email: <?php echo esc_html($sub_label); ?></span></a>
</div>

<?php if ($complete < 100) : ?>
<div class="acc-box acc-progress">
  <div class="acc-progress-top"><strong>Kelengkapan profil</strong><span><?php echo (int) $complete; ?>%</span></div>
  <div class="acc-bar"><span style="width:<?php echo (int) $complete; ?>%"></span></div>
  <p>Profil yang lengkap (sektor, instansi, dan jabatan) membantu kami menyajikan berita yang paling relevan untuk Anda.</p>
  <a class="m-btn" href="<?php echo esc_url(sm_account_url('profil')); ?>">Lengkapi profil</a>
</div>
<?php endif; ?>

<div class="acc-box">
  <div class="acc-box-head"><h2><?php echo $follows ? 'Terbaru dari kategori Anda' : 'Berita terbaru'; ?></h2><a href="<?php echo esc_url(sm_account_url('feed')); ?>">Lihat feed &rarr;</a></div>
  <?php if (!$follows) : ?><p class="acc-empty-inline">Anda belum mengikuti kategori. <a href="<?php echo esc_url(sm_account_url('langganan')); ?>">Pilih kategori</a> agar feed sesuai minat Anda.</p><?php endif; ?>
  <ul class="acc-list">
    <?php foreach ($latest as $it) : ?>
      <li><a href="<?php echo esc_url($it['url']); ?>"><span class="thumb"><img src="<?php echo esc_url($it['img']); ?>" alt="" loading="lazy"></span><span><em><?php echo esc_html($it['cat']); ?></em><strong><?php echo esc_html($it['title']); ?></strong><time datetime="<?php echo esc_attr($it['iso']); ?>"><?php echo esc_html($it['time']); ?></time></span></a></li>
    <?php endforeach; ?>
  </ul>
</div>
