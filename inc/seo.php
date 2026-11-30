<?php
/**
 * SEO for Google Search, Google News & Discover.
 *
 * - Meta description, canonical, Open Graph, Twitter Card
 * - JSON-LD: WebSite + SearchAction, NewsMediaOrganization, NewsArticle, BreadcrumbList
 * - Sitemaps: see inc/sitemap.php
 * - Resource hints for faster first paint
 *
 * Meta tags and JSON-LD are skipped when a dedicated SEO plugin is active,
 * so nothing is printed twice. The news sitemap is always available.
 */
if (!defined('ABSPATH')) exit;

function suaramaritim_seo_plugin_active() {
    if (function_exists('sm_opt') && !sm_opt('seo_enable')) return true; // turned off in Pengaturan Tema
    return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION');
}

/* ---------- Helpers ---------- */

/** Site-level description: tagline + footer "about" text. Used on the front page (also when it is a static page). */
function suaramaritim_seo_site_description() {
    $tagline = get_bloginfo('description') ?: get_theme_mod('suaramaritim_tagline', 'Berita Laut dan Kepulauan');
    return wp_trim_words(get_bloginfo('name') . ' — ' . $tagline . '. ' . get_theme_mod('suaramaritim_footer_about', ''), 30, '…');
}

/** URL of the first published page matching one of the slugs, or ''. Used to link trust pages in structured data. */
function suaramaritim_seo_page_url($slugs) {
    foreach ((array) $slugs as $slug) {
        $page = get_page_by_path($slug);
        if ($page && $page->post_status === 'publish') return get_permalink($page);
    }
    return '';
}

function suaramaritim_seo_description() {
    if (is_front_page()) return suaramaritim_seo_site_description();
    if (is_singular()) {
        $post = get_queried_object();
        $text = has_excerpt($post) ? get_the_excerpt($post) : wp_strip_all_tags(strip_shortcodes($post->post_content));
        return wp_trim_words($text, 30, '…');
    }
    if (is_category() || is_tag() || is_tax()) {
        $desc = wp_strip_all_tags(term_description());
        return $desc ?: sprintf('Kumpulan berita terbaru dan terkini kategori %s dari %s.', single_term_title('', false), get_bloginfo('name'));
    }
    if (is_author()) return sprintf('Kumpulan berita yang ditulis oleh %s di %s.', sm_author_name(get_queried_object_id()), get_bloginfo('name'));
    if (is_search()) return '';
    return suaramaritim_seo_site_description();
}

function suaramaritim_seo_canonical() {
    if (is_singular()) return wp_get_canonical_url();
    if (is_front_page()) return home_url('/');
    if (is_category() || is_tag() || is_tax()) {
        $url = get_term_link(get_queried_object());
        $paged = (int) get_query_var('paged');
        return is_wp_error($url) ? '' : ($paged > 1 ? trailingslashit($url) . 'page/' . $paged . '/' : $url);
    }
    if (is_author()) return get_author_posts_url(get_queried_object_id());
    return '';
}

function suaramaritim_seo_image() {
    if (is_singular() && has_post_thumbnail()) {
        $img = wp_get_attachment_image_src(get_post_thumbnail_id(), 'full');
        if ($img) return array('url' => $img[0], 'width' => $img[1], 'height' => $img[2]);
    }
    if ($default = sm_opt('seo_default_image')) {
        $id = attachment_url_to_postid($default);
        $img = $id ? wp_get_attachment_image_src($id, 'full') : false;
        return $img ? array('url' => $img[0], 'width' => $img[1], 'height' => $img[2]) : array('url' => $default, 'width' => 1200, 'height' => 630);
    }
    if (has_custom_logo()) {
        $img = wp_get_attachment_image_src(get_theme_mod('custom_logo'), 'full');
        if ($img) return array('url' => $img[0], 'width' => $img[1], 'height' => $img[2]);
    }
    $icon = get_site_icon_url(512);
    return $icon ? array('url' => $icon, 'width' => 512, 'height' => 512) : null;
}

function suaramaritim_seo_logo() {
    if (has_custom_logo()) {
        $img = wp_get_attachment_image_src(get_theme_mod('custom_logo'), 'full');
        if ($img) return array('@type' => 'ImageObject', 'url' => $img[0], 'width' => $img[1], 'height' => $img[2]);
    }
    $icon = get_site_icon_url(512);
    return $icon ? array('@type' => 'ImageObject', 'url' => $icon, 'width' => 512, 'height' => 512) : null;
}

function suaramaritim_seo_same_as() {
    $out = array();
    foreach (array('facebook', 'twitter', 'instagram', 'youtube', 'tiktok') as $net) {
        $url = get_theme_mod('suaramaritim_' . $net, '');
        if ($url && $url !== '#') $out[] = esc_url_raw($url);
    }
    return $out;
}

/* ---------- <head> output ---------- */

/** Preconnect to the font hosts so text renders sooner. */
add_filter('wp_resource_hints', function ($urls, $relation) {
    if ($relation === 'preconnect') {
        $urls[] = 'https://fonts.googleapis.com';
        $urls[] = array('href' => 'https://fonts.gstatic.com', 'crossorigin');
    }
    return $urls;
}, 10, 2);

/** Lets CSS know JS is running (used by the skeleton loader), before first paint. */
add_action('wp_head', function () {
    // First visit in a browser session: show the full-page skeleton until the page is ready (theme.js removes it).
    // ?skeleton=1 freezes the page in its loading state so the skeleton can be previewed.
    echo "<script>(function(d){d.classList.add('js');var p=/[?&]skeleton=1/.test(location.search),f=false,b=/bot|crawl|spider|slurp|lighthouse|pagespeed|headless|preview/i.test(navigator.userAgent);try{f=!b&&" . (sm_opt('skeleton_first_load') ? '1' : '0') . "==='1'&&!sessionStorage.getItem('sm_seen');}catch(e){}if(p||f)d.classList.add('skeleton-preview');if(f&&!p)d.classList.add('is-first-load');})(document.documentElement);</script>\n";
}, 0);

add_action('wp_head', function () {
    if (suaramaritim_seo_plugin_active()) return;

    $desc = suaramaritim_seo_description();
    $canonical = suaramaritim_seo_canonical();
    $image = suaramaritim_seo_image();
    $title = wp_get_document_title();
    $type = is_singular('post') ? 'article' : 'website';
    $og_title = (is_singular() && !is_front_page()) ? get_the_title(get_queried_object()) : $title;

    if ($desc) echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
    // WordPress prints the canonical for single posts/pages itself.
    if ($canonical && !is_singular()) echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "\n";
    // Tag archives are thin (often one or two articles): keep them out of the index, but let crawlers follow their links.
    if (is_search() || is_404() || is_tag()) echo '<meta name="robots" content="noindex, follow">' . "\n";

    echo '<meta property="og:locale" content="' . esc_attr(get_locale()) . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '">' . "\n";
    echo '<meta property="og:type" content="' . esc_attr($type) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($og_title) . '">' . "\n";
    if ($desc) echo '<meta property="og:description" content="' . esc_attr($desc) . '">' . "\n";
    if ($canonical) echo '<meta property="og:url" content="' . esc_url($canonical) . '">' . "\n";
    if ($image) {
        echo '<meta property="og:image" content="' . esc_url($image['url']) . '">' . "\n";
        echo '<meta property="og:image:width" content="' . (int) $image['width'] . '">' . "\n";
        echo '<meta property="og:image:height" content="' . (int) $image['height'] . '">' . "\n";
    }
    if (is_singular('post')) {
        $post = get_queried_object();
        echo '<meta property="article:published_time" content="' . esc_attr(get_post_time('c', false, $post)) . '">' . "\n";
        echo '<meta property="article:modified_time" content="' . esc_attr(get_post_modified_time('c', false, $post)) . '">' . "\n";
        foreach (get_the_category($post->ID) as $cat) echo '<meta property="article:section" content="' . esc_attr($cat->name) . '">' . "\n";
        foreach ((array) get_the_tags($post->ID) as $tag) if ($tag) echo '<meta property="article:tag" content="' . esc_attr($tag->name) . '">' . "\n";
    }
    echo '<meta name="twitter:card" content="' . ($image ? 'summary_large_image' : 'summary') . '">' . "\n";
    if ($tw = sm_opt('seo_twitter_site')) echo '<meta name="twitter:site" content="' . esc_attr('@' . ltrim($tw, '@')) . '">' . "\n";
}, 2);

/* ---------- JSON-LD structured data ---------- */

add_action('wp_head', function () {
    if (suaramaritim_seo_plugin_active()) return;

    $home = home_url('/');
    $org_id = $home . '#organization';
    $graph = array();

    $org = array(
        '@type' => 'NewsMediaOrganization',
        '@id' => $org_id,
        'name' => get_bloginfo('name'),
        'url' => $home,
    );
    if ($logo = suaramaritim_seo_logo()) $org['logo'] = $logo;
    if ($same = suaramaritim_seo_same_as()) $org['sameAs'] = $same;
    // Editorial policies (Google News / schema.org NewsMediaOrganization trust signals), linked only if the page exists.
    $policies = array(
        'publishingPrinciples' => array('pedoman-media-siber', 'pedoman-pemberitaan-media-siber'),
        'ethicsPolicy' => array('kode-etik', 'kode-etik-jurnalistik'),
        'masthead' => array('redaksi', 'susunan-redaksi'),
        'correctionsPolicy' => array('pedoman-media-siber', 'pedoman-pemberitaan-media-siber'),
        'actionableFeedbackPolicy' => array('kontak', 'hubungi-kami'),
    );
    foreach ($policies as $prop => $slugs) {
        if ($url = suaramaritim_seo_page_url($slugs)) $org[$prop] = $url;
    }
    $org['description'] = suaramaritim_seo_site_description();
    $graph[] = $org;

    $graph[] = array(
        '@type' => 'WebSite',
        '@id' => $home . '#website',
        'url' => $home,
        'name' => get_bloginfo('name'),
        'inLanguage' => get_bloginfo('language'),
        'publisher' => array('@id' => $org_id),
        'potentialAction' => array(
            '@type' => 'SearchAction',
            'target' => array('@type' => 'EntryPoint', 'urlTemplate' => $home . '?s={search_term_string}'),
            'query-input' => 'required name=search_term_string',
        ),
    );

    if (is_singular('post')) {
        $post = get_queried_object();
        $url = get_permalink($post);
        $cats = get_the_category($post->ID);

        $images = array();
        if (has_post_thumbnail($post)) {
            // Google recommends several aspect ratios (16:9, 4:3, 1:1) at ≥1200px wide.
            foreach (array('full', 'suaramaritim-wide', 'large') as $size) {
                $src = wp_get_attachment_image_src(get_post_thumbnail_id($post), $size);
                if ($src && !in_array($src[0], $images, true)) $images[] = $src[0];
            }
        }

        $article = array(
            '@type' => 'NewsArticle',
            '@id' => $url . '#article',
            'mainEntityOfPage' => array('@type' => 'WebPage', '@id' => $url),
            'headline' => wp_html_excerpt(get_the_title($post), 110, ''),
            'description' => suaramaritim_seo_description(),
            'datePublished' => get_post_time('c', false, $post),
            'dateModified' => get_post_modified_time('c', false, $post),
            'author' => array_filter(array(
                '@type' => 'Person',
                'name' => sm_author_name($post->post_author),
                // author archives are hidden when username protection is on
                'url' => get_author_posts_url($post->post_author), // /penulis/slug, never the username
            )),
            'publisher' => array('@id' => $org_id),
            'inLanguage' => get_bloginfo('language'),
            'isAccessibleForFree' => true,
        );
        if ($images) $article['image'] = $images;
        if ($cats) $article['articleSection'] = $cats[0]->name;
        $tags = get_the_tags($post->ID);
        if ($tags) $article['keywords'] = implode(', ', wp_list_pluck($tags, 'name'));
        $graph[] = $article;

        $crumbs = array(array('name' => 'Beranda', 'item' => $home));
        if ($cats) $crumbs[] = array('name' => $cats[0]->name, 'item' => get_category_link($cats[0]->term_id));
        $crumbs[] = array('name' => get_the_title($post), 'item' => $url);
        $list = array();
        foreach ($crumbs as $i => $c) $list[] = array('@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['item']);
        $graph[] = array('@type' => 'BreadcrumbList', 'itemListElement' => $list);
    }

    echo '<script type="application/ld+json">' . wp_json_encode(array('@context' => 'https://schema.org', '@graph' => $graph), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 3);


/* Feeds are for readers' apps, not for search results. */
add_action('template_redirect', function () {
    if (is_feed() && !headers_sent()) header('X-Robots-Tag: noindex, follow', true);
}, 1);
