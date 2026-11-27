<?php if (!defined('ABSPATH')) exit;
/**
 * Site logo linking home (header).
 */
$brand_name = get_bloginfo('name') ?: 'SuaraMaritim';
?>
<a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr($brand_name); ?>">
    <?php suaramaritim_logo('header'); ?>
</a>
