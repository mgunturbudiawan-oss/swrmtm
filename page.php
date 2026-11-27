<?php if (!defined('ABSPATH')) exit;
/** Static pages (Tentang Kami, Kontak, …). Markup: components/page/article.php. */
get_header();
?>
<div class="container">
  <?php while (have_posts()) : the_post(); sm_component('page/article'); endwhile; ?>
</div>
<?php get_footer(); ?>
