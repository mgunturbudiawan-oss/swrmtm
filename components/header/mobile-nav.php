<?php if (!defined('ABSPATH')) exit;
/**
 * Phone menu strip that scrolls sideways under the header.
 * Props: menu_tree (array)
 */
$menu_tree = $props['menu_tree'] ?? suaramaritim_menu_tree();
$brand_name = get_bloginfo('name') ?: 'SuaraMaritim';
if (!sm_opt('show_mobile_nav')) return;
?>
<nav class="mobile-nav" aria-label="Menu utama (mobile)">
    <ul>
        <?php foreach ($menu_tree as $node) : ?>
            <?php $is_current = suaramaritim_menu_is_current($node['url']); ?>
            <li<?php echo $is_current ? ' class="is-current"' : ''; ?>><a href="<?php echo esc_url($node['url']); ?>"<?php echo $is_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html($node['title']); ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
