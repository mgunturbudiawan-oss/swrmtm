<?php if (!defined('ABSPATH')) exit;
/**
 * Full-screen menu (burger). Behaviour: assets/js/components/mega-menu.js
 * Props: menu_tree (array)
 */
$menu_tree = $props['menu_tree'] ?? suaramaritim_menu_tree();
$brand_name = get_bloginfo('name') ?: 'SuaraMaritim';
?>
<div class="mega-menu" id="mega-menu" aria-hidden="true">
    <div class="mega-inner">
        <div class="mega-head">
            <span class="mega-logo"><?php suaramaritim_logo('footer'); ?></span>
            <button type="button" class="mega-close js-mega-close" aria-label="Tutup menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 5l14 14M19 5 5 19"/></svg>
                <span>Tutup Menu</span>
            </button>
        </div>
        <form class="mega-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <label class="screen-reader-text" for="mega-search-input">Cari</label>
            <input id="mega-search-input" type="search" name="s" placeholder="Cari <?php echo esc_attr($brand_name); ?>">
            <button type="submit">Cari</button>
        </form>
        <div class="mega-grid">
            <div class="mega-sections">
                <?php foreach ($menu_tree as $node) : if (empty($node['children'])) continue; ?>
                    <div class="mega-col">
                        <h3><a href="<?php echo esc_url($node['url']); ?>"><?php echo esc_html($node['title']); ?> <span>&rarr;</span></a></h3>
                        <ul>
                            <?php foreach ($node['children'] as $child) : ?>
                                <li><a href="<?php echo esc_url($child['url']); ?>"><?php echo esc_html($child['title']); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
                <div class="mega-more">
                    <p>Lainnya</p>
                    <ul>
                        <?php foreach ($menu_tree as $node) : if (!empty($node['children'])) continue; ?>
                            <li><a href="<?php echo esc_url($node['url']); ?>"><?php echo esc_html($node['title']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <aside class="mega-aside">
                <p class="mega-label">Akses Cepat</p>
                <a class="mega-quick" href="<?php echo esc_url(sm_opt('live_url')); ?>">
                    <span class="q-kicker">Live TV</span>
                    <span class="q-title">Tonton <?php echo esc_html($brand_name); ?> Live</span>
                    <span class="q-desc">Siaran langsung berita maritim, pasar, dan wawancara eksklusif.</span>
                </a>
                <a class="mega-quick" href="<?php echo esc_url(home_url('/?category_name=pasar')); ?>">
                    <span class="q-kicker">Pasar</span>
                    <span class="q-title">Data Pasar Terkini</span>
                    <span class="q-desc">Indeks saham, komoditas, dan mata uang.</span>
                </a>
                <div class="mega-card">
                    <p class="q-kicker">Newsletter</p>
                    <h4>The Daily Brief</h4>
                    <a class="btn-yellow" href="#newsletter">Daftar Sekarang</a>
                </div>
            </aside>
        </div>
    </div>
</div>
