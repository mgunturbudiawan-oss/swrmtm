<?php if (!defined('ABSPATH')) exit;
/**
 * Desktop menu row: burger button + dropdown menu.
 * Props: menu_tree (array, from suaramaritim_menu_tree())
 */
$menu_tree = $props['menu_tree'] ?? suaramaritim_menu_tree();
$brand_name = get_bloginfo('name') ?: 'SuaraMaritim';
?>
<div class="container nav-row">
    <button type="button" class="menu-toggle js-mega-open" aria-label="Buka menu lengkap">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
    </button>
    <nav class="nav-dropdown" aria-label="Menu utama">
        <ul class="dropdown">
            <?php foreach ($menu_tree as $node) : $has_kids = !empty($node['children']); ?>
                <li<?php echo $has_kids ? ' class="has-children"' : ''; ?>>
                    <a href="<?php echo esc_url($node['url']); ?>"<?php echo $has_kids ? ' aria-haspopup="true"' : ''; ?>><?php echo esc_html($node['title']); ?></a>
                    <?php if ($has_kids) : ?>
                        <ul>
                            <?php foreach ($node['children'] as $child) : ?>
                                <li><a href="<?php echo esc_url($child['url']); ?>"><?php echo esc_html($child['title']); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</div>
