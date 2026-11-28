<?php if (!defined('ABSPATH')) exit;
/** Homepage. Data: sm_home_data() — markup: components/home/*. */
$data = sm_home_data_cached();
get_header();
?>
<div class="container">
  <h1 class="screen-reader-text"><?php echo esc_html(get_bloginfo('name') . ' — ' . (get_bloginfo('description') ?: sm_opt('tagline'))); ?></h1>

  <?php sm_component('home/hero', array('lead' => $data['lead'], 'popular' => $data['popular'])); ?>
  <?php sm_component('ui/ad', array('slot' => 'home_top')); ?>

  <div class="split-12 home-section">
    <div class="split-8 main-col">
      <?php if ($data['top']) sm_component('home/top-stories', $data['top']); ?>
      <?php sm_component('home/latest-feed', $data['latest']); ?>
    </div>
    <?php sm_component('home/sidebar', $data['sidebar']); ?>
  </div>
</div>
<?php get_footer(); ?>
