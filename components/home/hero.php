<?php if (!defined('ABSPATH')) exit;
/**
 * Homepage headline with the "Terpopuler" rail.
 * Props: lead (item), popular (items)
 */
$lead = $props['lead'];
$popular = $props['popular'] ?? array();
?>
<section class="hero-package<?php echo $popular ? '' : ' no-rail'; ?>">
  <article class="hero-main">
    <a class="hero-featured" href="<?php echo esc_url($lead['url']); ?>">
      <img src="<?php echo esc_url($lead['img']); ?>" alt="<?php echo esc_attr($lead['title']); ?>" fetchpriority="high" loading="eager" decoding="async">
      <span class="hero-overlay"></span>
      <span class="hero-copy">
        <?php if (sm_opt('home_headline_label')) : ?><span class="hero-kicker"><span class="bar"></span><?php echo esc_html(sm_opt('home_headline_label')); ?></span><?php endif; ?>
        <h2 class="hero-title"><?php echo esc_html($lead['title']); ?></h2>
        <span class="hero-meta"><time datetime="<?php echo esc_attr($lead['iso']); ?>"><?php echo esc_html($lead['time']); ?></time></span>
      </span>
    </a>
  </article>

  <?php if ($popular) : ?>
  <aside class="hero-rail popular-rail" aria-label="<?php echo esc_attr(sm_opt('home_popular_title')); ?>">
    <?php sm_component('widgets/popular-list', array('items' => $popular)); ?>
  </aside>
  <?php endif; ?>
</section>
