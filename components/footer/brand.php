<?php if (!defined('ABSPATH')) exit;
/**
 * Footer left column: logo, about text and social icons.
 */
$brand_name = get_bloginfo('name') ?: 'SuaraMaritim';
?>
<div class="footer-brand-col">
    <a class="footer-logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr($brand_name); ?>">
        <?php suaramaritim_logo('footer'); ?>
    </a>
    <p class="footer-about"><?php echo esc_html(sm_opt('footer_about')); ?></p>
    <?php if (sm_opt('footer_show_social')) : ?><div class="footer-social"><?php echo suaramaritim_social_icons(); // phpcs:ignore -- escaped in helper ?></div><?php endif; ?>
</div>
