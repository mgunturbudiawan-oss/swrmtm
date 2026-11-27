<?php
/**
 * Konten demo satu klik: ekspor dari situs ini, impor di instalasi baru.
 *
 * EKSPOR (Pengaturan Tema → Konten Demo → "Buat paket konten")
 *   demo/content.json   berita, halaman, kategori/tag, menu, pengaturan tema, halaman depan
 *   demo/media/         foto (WebP) — diunggah ke repo GitHub publik; content.json menyimpan
 *                       alamat dasarnya (media_base) sehingga paket tema tetap kecil.
 *   Tidak ikut: akun & kata sandi, pelanggan, statistik, rahasia 2FA, kode iklan & kode tambahan.
 *
 * IMPOR (notifikasi setelah tema diaktifkan → "Pasang konten demo")
 *   Bertahap lewat AJAX (tidak terkena batas waktu hosting): kategori & tag → foto (dari
 *   demo/media bila ada, kalau tidak diunduh dari media_base) → berita & halaman → menu,
 *   pengaturan, halaman depan. ID lama dipetakan ke ID baru, alamat situs lama diganti alamat
 *   baru. Semua item ditandai _sm_demo sehingga impor ulang tidak menggandakan data dan konten
 *   demo bisa dihapus sekali klik.
 */
if (!defined('ABSPATH')) exit;

function sm_demo_dir() { return get_template_directory() . '/demo'; }
function sm_demo_file() { return sm_demo_dir() . '/content.json'; }

/** Theme settings that never leave this site (secrets, tracking/ad code, banners, company data). */
function sm_demo_private_mod($key) {
    return (bool) preg_match('/^suaramaritim_(ad_|code_|company_|email_from|sec_trust_proxy|seo_twitter_site|news_publication_name)/', $key)
        || in_array($key, array('nav_menu_locations', 'custom_css_post_id', 'sidebars_widgets'), true);
}

/* =========================================================================
 * Export
 * ====================================================================== */

/** Build demo/content.json (+ demo/media/). Returns stats array or WP_Error. */
function sm_demo_export($media_base = '') {
    if (!wp_mkdir_p(sm_demo_dir() . '/media')) return new WP_Error('dir', 'Folder demo/ di tema tidak bisa dibuat (periksa izin tulis).');
    $uploads = wp_get_upload_dir();
    $home = untrailingslashit(home_url());
    $out = array(
        'format' => 1,
        'generator' => 'SuaraMaritim ' . wp_get_theme()->get('Version'),
        'created' => gmdate('c'),
        'source_home' => $home,
        'source_uploads' => $uploads['baseurl'],
        'media_base' => untrailingslashit($media_base),
        'terms' => array(), 'media' => array(), 'posts' => array(), 'menus' => array(), 'mods' => array(), 'options' => array(),
    );

    // terms (parents first)
    foreach (array('category', 'post_tag') as $tax) {
        $terms = get_terms(array('taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'parent', 'order' => 'ASC'));
        foreach ($terms as $t) {
            if ($tax === 'category' && (int) $t->term_id === (int) get_option('default_category')) continue;
            $out['terms'][] = array('id' => $t->term_id, 'tax' => $tax, 'name' => $t->name, 'slug' => $t->slug, 'description' => $t->description, 'parent' => $t->parent);
        }
    }

    // posts & pages (published)
    $posts = get_posts(array('post_type' => array('post', 'page'), 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC'));
    $needed_media = array();
    foreach ($posts as $p) {
        $thumb = (int) get_post_thumbnail_id($p);
        if ($thumb) $needed_media[$thumb] = true;
        // images embedded in the text
        if (preg_match_all('/wp-image-(\d+)/', $p->post_content, $m)) foreach ($m[1] as $mid) $needed_media[(int) $mid] = true;
        $out['posts'][] = array(
            'id' => $p->ID, 'type' => $p->post_type, 'title' => $p->post_title, 'slug' => $p->post_name,
            'content' => $p->post_content, 'excerpt' => $p->post_excerpt, 'date' => $p->post_date,
            'parent' => $p->post_parent, 'menu_order' => $p->menu_order, 'comments' => $p->comment_status,
            'template' => get_page_template_slug($p),
            'cats' => $p->post_type === 'post' ? wp_get_post_categories($p->ID) : array(),
            'tags' => $p->post_type === 'post' ? wp_get_post_tags($p->ID, array('fields' => 'ids')) : array(),
            'thumb' => $thumb,
        );
    }

    // theme settings: logo images are media too
    foreach ((array) get_theme_mods() as $key => $value) {
        if (sm_demo_private_mod($key)) continue;
        if ($key === 'custom_logo' && $value) $needed_media[(int) $value] = true;
        if (is_string($value) && strpos($value, $uploads['baseurl']) === 0) {
            $id = attachment_url_to_postid(preg_replace('/-\d+x\d+(\.\w+)$/', '$1', $value));
            if ($id) $needed_media[$id] = true;
        }
        $out['mods'][$key] = $value;
    }

    // media files (main file = already scaled to ≤ 2560 px)
    foreach (array_keys($needed_media) as $id) {
        $file = get_attached_file($id);
        if (!$file || !file_exists($file) || strpos((string) get_post_mime_type($id), 'image/') !== 0) continue;
        $name = $id . '-' . basename($file);
        copy($file, sm_demo_dir() . '/media/' . $name);
        $att = get_post($id);
        $out['media'][] = array(
            'id' => $id, 'file' => $name, 'url' => wp_get_attachment_url($id), 'title' => $att->post_title,
            'caption' => $att->post_excerpt, 'description' => $att->post_content,
            'alt' => (string) get_post_meta($id, '_wp_attachment_image_alt', true), 'date' => $att->post_date,
        );
    }

    // menus
    foreach (wp_get_nav_menus() as $menu) {
        $items = array();
        foreach ((array) wp_get_nav_menu_items($menu->term_id) as $it) {
            $items[] = array('id' => $it->ID, 'title' => $it->title, 'type' => $it->type, 'object' => $it->object, 'object_id' => (int) $it->object_id, 'url' => $it->url, 'parent' => (int) $it->menu_item_parent, 'order' => $it->menu_order);
        }
        $out['menus'][] = array('id' => $menu->term_id, 'name' => $menu->name, 'items' => $items);
    }
    $out['menu_locations'] = get_nav_menu_locations();

    // reading settings
    foreach (array('show_on_front', 'page_on_front', 'page_for_posts', 'wp_page_for_privacy_policy', 'posts_per_page') as $opt) $out['options'][$opt] = get_option($opt);

    // remove media files that are no longer part of the export
    $keep = wp_list_pluck($out['media'], 'file');
    foreach (glob(sm_demo_dir() . '/media/*') as $f) if (!in_array(basename($f), $keep, true)) @unlink($f);
    @file_put_contents(sm_demo_dir() . '/media/index.php', "<?php // Silence is golden.\n");

    file_put_contents(sm_demo_file(), wp_json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    $size = 0;
    foreach (glob(sm_demo_dir() . '/media/*') as $f) $size += filesize($f);
    return array('posts' => count($out['posts']), 'terms' => count($out['terms']), 'media' => count($out['media']), 'menus' => count($out['menus']), 'media_size' => $size);
}

/* =========================================================================
 * Import
 * ====================================================================== */

function sm_demo_data() {
    static $data = null;
    if ($data === null) $data = file_exists(sm_demo_file()) ? json_decode((string) file_get_contents(sm_demo_file()), true) : false;
    return $data;
}

function sm_demo_state($set = null) {
    if ($set !== null) { update_option('sm_demo_state', $set, false); return $set; }
    return wp_parse_args(get_option('sm_demo_state', array()), array('step' => 'terms', 'pos' => 0, 'terms' => array(), 'media' => array(), 'posts' => array(), 'errors' => array(), 'done' => false));
}

/** Existing demo object created from the same source id (so a second run never duplicates). */
function sm_demo_find($kind, $old_id) {
    if ($kind === 'term') {
        $ids = get_terms(array('hide_empty' => false, 'fields' => 'ids', 'meta_key' => '_sm_demo', 'meta_value' => (string) $old_id));
        return $ids ? (int) $ids[0] : 0;
    }
    $ids = get_posts(array('post_type' => $kind === 'media' ? 'attachment' : array('post', 'page'), 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_sm_demo', 'meta_value' => (string) $old_id));
    return $ids ? (int) $ids[0] : 0;
}

/** Old site URLs → this site (uploads by filename, then the home URL). */
function sm_demo_rewrite($text, $state) {
    $d = sm_demo_data();
    if (!is_string($text) || $text === '') return $text;
    foreach ($d['media'] as $m) {
        if (empty($state['media'][$m['id']])) continue;
        $new = wp_get_attachment_url($state['media'][$m['id']]);
        $old_base = preg_replace('/\.[^.\/]+$/', '', $m['url']);
        $new_base = preg_replace('/\.[^.\/]+$/', '', $new);
        $text = str_replace($old_base, $new_base, $text); // covers -WxH sizes too
    }
    $text = str_replace(untrailingslashit($d['source_home']), untrailingslashit(home_url()), $text);
    return $text;
}

/** One step of the import. Returns the new state. */
function sm_demo_import_step() {
    $d = sm_demo_data();
    $s = sm_demo_state();
    if (!$d) { $s['errors'][] = 'demo/content.json tidak ditemukan.'; $s['done'] = true; return sm_demo_state($s); }
    @set_time_limit(120);
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    if ($s['step'] === 'terms') {
        foreach ($d['terms'] as $t) {
            if (!empty($s['terms'][$t['id']])) continue;
            $id = sm_demo_find('term', $t['id']) ?: (int) (term_exists($t['slug'], $t['tax'])['term_id'] ?? 0);
            if (!$id) {
                $r = wp_insert_term($t['name'], $t['tax'], array('slug' => $t['slug'], 'description' => $t['description'], 'parent' => $t['parent'] ? (int) ($s['terms'][$t['parent']] ?? 0) : 0));
                if (is_wp_error($r)) { $s['errors'][] = 'Kategori/tag ' . $t['name'] . ': ' . $r->get_error_message(); continue; }
                $id = (int) $r['term_id'];
                update_term_meta($id, '_sm_demo', (string) $t['id']);
            }
            $s['terms'][$t['id']] = $id;
        }
        $s['step'] = 'media'; $s['pos'] = 0;
        return sm_demo_state($s);
    }

    if ($s['step'] === 'media') {
        $batch = array_slice($d['media'], $s['pos'], 4);
        foreach ($batch as $m) {
            $s['pos']++;
            if ($id = sm_demo_find('media', $m['id'])) { $s['media'][$m['id']] = $id; continue; }
            $local = sm_demo_dir() . '/media/' . $m['file'];
            if (file_exists($local)) {
                $tmp = wp_tempnam($m['file']);
                copy($local, $tmp);
            } elseif (!empty($d['media_base'])) {
                $tmp = download_url($d['media_base'] . '/' . rawurlencode($m['file']), 120);
                if (is_wp_error($tmp)) { $s['errors'][] = 'Foto ' . $m['file'] . ': ' . $tmp->get_error_message(); continue; }
            } else {
                $s['errors'][] = 'Foto ' . $m['file'] . ': tidak ada di demo/media dan media_base kosong.'; continue;
            }
            $name = preg_replace('/^\d+-/', '', $m['file']);
            $id = media_handle_sideload(array('name' => $name, 'tmp_name' => $tmp), 0, $m['title'], array('post_excerpt' => $m['caption'], 'post_content' => $m['description'], 'post_date' => $m['date']));
            if (is_wp_error($id)) { @unlink($tmp); $s['errors'][] = 'Foto ' . $m['file'] . ': ' . $id->get_error_message(); continue; }
            update_post_meta($id, '_sm_demo', (string) $m['id']);
            if ($m['alt'] !== '') update_post_meta($id, '_wp_attachment_image_alt', $m['alt']);
            $s['media'][$m['id']] = $id;
        }
        if ($s['pos'] >= count($d['media'])) { $s['step'] = 'posts'; $s['pos'] = 0; }
        return sm_demo_state($s);
    }

    if ($s['step'] === 'posts') {
        $author = get_current_user_id() ?: 1;
        $batch = array_slice($d['posts'], $s['pos'], 15);
        foreach ($batch as $p) {
            $s['pos']++;
            $id = sm_demo_find('post', $p['id']);
            if (!$id) {
                $id = wp_insert_post(wp_slash(array(
                    'post_type' => $p['type'], 'post_title' => $p['title'], 'post_name' => $p['slug'], 'post_status' => 'publish',
                    'post_content' => sm_demo_rewrite($p['content'], $s), 'post_excerpt' => $p['excerpt'], 'post_date' => $p['date'],
                    'menu_order' => $p['menu_order'], 'comment_status' => $p['comments'], 'post_author' => $author,
                    'post_category' => array_values(array_filter(array_map(function ($c) use ($s) { return $s['terms'][$c] ?? 0; }, $p['cats']))),
                )), true);
                if (is_wp_error($id)) { $s['errors'][] = 'Berita ' . $p['title'] . ': ' . $id->get_error_message(); continue; }
                update_post_meta($id, '_sm_demo', (string) $p['id']);
                if ($p['tags']) wp_set_post_terms($id, array_values(array_filter(array_map(function ($t) use ($s) { return $s['terms'][$t] ?? 0; }, $p['tags']))), 'post_tag');
                if ($p['template']) update_post_meta($id, '_wp_page_template', $p['template']);
                if ($p['thumb'] && !empty($s['media'][$p['thumb']])) set_post_thumbnail($id, $s['media'][$p['thumb']]);
            }
            $s['posts'][$p['id']] = (int) $id;
        }
        if ($s['pos'] >= count($d['posts'])) { $s['step'] = 'finish'; $s['pos'] = 0; }
        return sm_demo_state($s);
    }

    if ($s['step'] === 'finish') {
        // page parents
        foreach ($d['posts'] as $p) if ($p['parent'] && !empty($s['posts'][$p['id']]) && !empty($s['posts'][$p['parent']])) wp_update_post(array('ID' => $s['posts'][$p['id']], 'post_parent' => $s['posts'][$p['parent']]));
        // menus
        $menu_map = array();
        foreach ($d['menus'] as $menu) {
            $existing = wp_get_nav_menu_object($menu['name']);
            if ($existing) { $menu_map[$menu['id']] = $existing->term_id; continue; }
            $mid = wp_create_nav_menu($menu['name']);
            if (is_wp_error($mid)) continue;
            $menu_map[$menu['id']] = $mid;
            $item_map = array();
            foreach ($menu['items'] as $it) {
                $args = array('menu-item-title' => $it['title'], 'menu-item-status' => 'publish', 'menu-item-position' => $it['order'], 'menu-item-parent-id' => $item_map[$it['parent']] ?? 0);
                if ($it['type'] === 'taxonomy' && !empty($s['terms'][$it['object_id']])) $args += array('menu-item-type' => 'taxonomy', 'menu-item-object' => $it['object'], 'menu-item-object-id' => $s['terms'][$it['object_id']]);
                elseif ($it['type'] === 'post_type' && !empty($s['posts'][$it['object_id']])) $args += array('menu-item-type' => 'post_type', 'menu-item-object' => $it['object'], 'menu-item-object-id' => $s['posts'][$it['object_id']]);
                else $args += array('menu-item-type' => 'custom', 'menu-item-url' => sm_demo_rewrite($it['url'], $s));
                $item_map[$it['id']] = wp_update_nav_menu_item($mid, 0, $args);
            }
        }
        $locations = array();
        foreach ((array) ($d['menu_locations'] ?? array()) as $loc => $old) if (!empty($menu_map[$old])) $locations[$loc] = $menu_map[$old];
        if ($locations) set_theme_mod('nav_menu_locations', $locations);
        // theme settings (URLs rewritten, logo id mapped)
        foreach ($d['mods'] as $key => $value) {
            if (sm_demo_private_mod($key)) continue;
            if ($key === 'custom_logo') $value = $s['media'][$value] ?? 0;
            set_theme_mod($key, is_string($value) ? sm_demo_rewrite($value, $s) : $value);
        }
        // reading settings
        foreach (array('page_on_front', 'page_for_posts', 'wp_page_for_privacy_policy') as $opt) {
            $old = (int) ($d['options'][$opt] ?? 0);
            if ($old && !empty($s['posts'][$old])) update_option($opt, $s['posts'][$old]);
        }
        if (!empty($d['options']['show_on_front'])) update_option('show_on_front', $d['options']['show_on_front']);
        if (!empty($d['options']['posts_per_page'])) update_option('posts_per_page', (int) $d['options']['posts_per_page']);
        update_option('sm_demo_articles', array_values($s['posts']));
        flush_rewrite_rules(false);
        $s['done'] = true;
        update_option('sm_demo_imported', time(), false);
        return sm_demo_state($s);
    }
    return $s;
}

/** Delete everything created by the importer (posts, pages, photos, terms, menus). */
function sm_demo_remove() {
    foreach (get_posts(array('post_type' => array('post', 'page', 'attachment'), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_sm_demo')) as $id) wp_delete_post($id, true);
    foreach (get_terms(array('hide_empty' => false, 'fields' => 'ids', 'meta_key' => '_sm_demo', 'taxonomy' => array('category', 'post_tag'))) as $id) {
        $t = get_term($id);
        if ($t && !is_wp_error($t)) wp_delete_term($id, $t->taxonomy);
    }
    delete_option('sm_demo_state');
    delete_option('sm_demo_imported');
}

/* =========================================================================
 * wp-admin: Pengaturan Tema → Konten Demo, activation notice, AJAX runner
 * ====================================================================== */

add_action('admin_menu', function () {
    add_submenu_page('suaramaritim-settings', 'Konten Demo', 'Konten Demo', 'manage_options', 'sm-demo', 'sm_demo_admin_page');
}, 20);

add_action('admin_notices', function () {
    if (!current_user_can('manage_options') || get_option('sm_demo_imported') || !sm_demo_data() || get_option('sm_demo_notice_dismissed')) return;
    $screen = get_current_screen();
    if ($screen && $screen->id === 'pengaturan-tema_page_sm-demo') return;
    $d = sm_demo_data();
    echo '<div class="notice notice-info"><p><strong>SuaraMaritim:</strong> pasang konten demo (' . count($d['posts']) . ' berita &amp; halaman, ' . count($d['media']) . ' foto, menu dan pengaturan) agar situs langsung terisi seperti contoh. '
        . '<a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=sm-demo')) . '">Pasang konten demo</a> '
        . '<a href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=sm_demo_dismiss'), 'sm_demo_dismiss')) . '">Sembunyikan</a></p></div>';
});
add_action('admin_post_sm_demo_dismiss', function () {
    if (!current_user_can('manage_options')) wp_die('Tidak diizinkan.', 403);
    check_admin_referer('sm_demo_dismiss');
    update_option('sm_demo_notice_dismissed', 1);
    wp_safe_redirect(wp_get_referer() ?: admin_url());
    exit;
});

add_action('wp_ajax_sm_demo_step', function () {
    if (!current_user_can('manage_options')) wp_send_json_error(array('message' => 'Tidak diizinkan.'), 403);
    check_ajax_referer('sm_demo', 'nonce');
    if (!empty($_POST['restart'])) delete_option('sm_demo_state');
    $s = sm_demo_import_step();
    $d = sm_demo_data();
    $total = 2 + count($d['media'] ?? array()) + count($d['posts'] ?? array());
    $done = count($s['media']) + count($s['posts']) + ($s['step'] !== 'terms' ? 1 : 0) + ($s['done'] ? 1 : 0);
    $labels = array('terms' => 'Membuat kategori & tag', 'media' => 'Memasang foto', 'posts' => 'Membuat berita & halaman', 'finish' => 'Menyusun menu & pengaturan');
    wp_send_json_success(array('done' => $s['done'], 'percent' => min(100, (int) round($done / max(1, $total) * 100)), 'label' => $s['done'] ? 'Selesai' : $labels[$s['step']], 'errors' => array_slice($s['errors'], -5), 'error_count' => count($s['errors'])));
});

add_action('admin_post_sm_demo_action', function () {
    if (!current_user_can('manage_options')) wp_die('Tidak diizinkan.', 403);
    check_admin_referer('sm_demo_action');
    $do = sanitize_key(wp_unslash($_POST['do'] ?? ''));
    $msg = '';
    if ($do === 'export') {
        $base = esc_url_raw(wp_unslash($_POST['media_base'] ?? ''));
        update_option('sm_demo_media_base', $base, false);
        $r = sm_demo_export($base);
        $msg = is_wp_error($r) ? 'err:' . $r->get_error_message() : sprintf('ok:Paket dibuat: %d berita & halaman, %d kategori & tag, %d foto (%s), %d menu.', $r['posts'], $r['terms'], $r['media'], size_format($r['media_size']), $r['menus']);
    }
    if ($do === 'remove') { sm_demo_remove(); $msg = 'ok:Konten demo dihapus.'; }
    set_transient('sm_demo_msg_' . get_current_user_id(), $msg, 60);
    wp_safe_redirect(admin_url('admin.php?page=sm-demo'));
    exit;
});

function sm_demo_admin_page() {
    if (!current_user_can('manage_options')) return;
    $d = sm_demo_data();
    $msg = get_transient('sm_demo_msg_' . get_current_user_id());
    delete_transient('sm_demo_msg_' . get_current_user_id());
    $imported = get_option('sm_demo_imported');
    $form = function ($do, $label, $class = 'button', $extra = '') {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;margin:0 8px 8px 0">';
        wp_nonce_field('sm_demo_action');
        echo '<input type="hidden" name="action" value="sm_demo_action"><input type="hidden" name="do" value="' . esc_attr($do) . '">' . $extra; // phpcs:ignore -- static markup
        echo '<button class="' . esc_attr($class) . '"' . ($do === 'remove' ? ' onclick="return confirm(\'Hapus semua berita, halaman, foto, kategori dan tag hasil impor demo?\')"' : '') . '>' . esc_html($label) . '</button></form>';
    };
    ?>
    <div class="wrap">
      <h1>Konten Demo</h1>
      <?php if ($msg) : list($type, $text) = explode(':', $msg, 2); ?><div class="notice notice-<?php echo $type === 'ok' ? 'success' : 'error'; ?>"><p><?php echo esc_html($text); ?></p></div><?php endif; ?>

      <div class="card" style="max-width:760px">
        <h2>Pasang konten demo</h2>
        <?php if (!$d) : ?>
          <p>Paket konten belum ada di tema ini (<code>demo/content.json</code>).</p>
        <?php else : ?>
          <p>Paket berisi <strong><?php echo count($d['posts']); ?></strong> berita &amp; halaman, <strong><?php echo count($d['terms']); ?></strong> kategori &amp; tag, <strong><?php echo count($d['media']); ?></strong> foto, <strong><?php echo count($d['menus']); ?></strong> menu, serta pengaturan tema. Dibuat <?php echo esc_html(wp_date('j F Y H:i', strtotime($d['created']))); ?>.</p>
          <p>Foto diambil dari <?php echo is_dir(sm_demo_dir() . '/media') && count(glob(sm_demo_dir() . '/media/*.webp')) ? 'folder <code>demo/media</code> di tema' : '<code>' . esc_html($d['media_base'] ?: '—') . '</code>'; ?>. Konten yang sudah ada tidak dihapus; impor ulang tidak menggandakan data.</p>
          <?php if ($imported) : ?><p><strong>Sudah dipasang</strong> pada <?php echo esc_html(wp_date('j F Y H:i', (int) $imported)); ?>.</p><?php endif; ?>
          <p><button type="button" class="button button-primary button-hero" id="sm-demo-run"><?php echo $imported ? 'Pasang ulang / lengkapi' : 'Pasang konten demo'; ?></button></p>
          <div id="sm-demo-progress" hidden>
            <div style="height:14px;background:#e5e7eb;border-radius:7px;overflow:hidden;max-width:520px"><div id="sm-demo-bar" style="height:100%;width:0;background:#002f6c;transition:width .3s"></div></div>
            <p id="sm-demo-label">Memulai…</p>
            <ul id="sm-demo-errors" style="color:#b42318"></ul>
          </div>
          <?php if ($imported) $form('remove', 'Hapus konten demo', 'button button-link-delete'); ?>
        <?php endif; ?>
      </div>

      <div class="card" style="max-width:760px">
        <h2>Buat paket konten dari situs ini</h2>
        <p>Menyimpan berita, halaman, kategori, tag, menu, dan pengaturan tema ke <code>demo/content.json</code>, serta fotonya (WebP) ke <code>demo/media/</code>. Akun, pelanggan, statistik, rahasia 2FA, kode iklan, dan data perusahaan <strong>tidak</strong> ikut.</p>
        <?php $form('export', 'Buat paket konten', 'button button-primary', '<p><label>Alamat foto online (folder GitHub raw), contoh <code>https://raw.githubusercontent.com/akun/repo/main/media</code><br><input type="url" name="media_base" class="large-text" value="' . esc_attr(get_option('sm_demo_media_base', $d['media_base'] ?? '')) . '"></label></p>'); ?>
        <p class="description">Unggah isi <code>demo/media/</code> ke repo GitHub publik tersebut. Saat dijual/dibagikan, tema cukup berisi <code>demo/content.json</code>; fotonya diunduh dari GitHub ketika konten demo dipasang.</p>
      </div>
    </div>
    <script>
    (function () {
      var btn = document.getElementById('sm-demo-run'); if (!btn) return;
      var box = document.getElementById('sm-demo-progress'), bar = document.getElementById('sm-demo-bar'), label = document.getElementById('sm-demo-label'), errs = document.getElementById('sm-demo-errors');
      function step(restart) {
        var body = new FormData(); body.append('action', 'sm_demo_step'); body.append('nonce', '<?php echo esc_js(wp_create_nonce('sm_demo')); ?>'); if (restart) body.append('restart', '1');
        fetch(ajaxurl, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
          if (!res.success) { label.textContent = (res.data && res.data.message) || 'Gagal.'; btn.disabled = false; return; }
          bar.style.width = res.data.percent + '%'; label.textContent = res.data.label + ' — ' + res.data.percent + '%' + (res.data.error_count ? ' (' + res.data.error_count + ' peringatan)' : '');
          errs.innerHTML = ''; (res.data.errors || []).forEach(function (e) { var li = document.createElement('li'); li.textContent = e; errs.appendChild(li); });
          if (res.data.done) { label.innerHTML = 'Selesai. <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank">Lihat situs &rarr;</a>'; btn.disabled = false; return; }
          step(false);
        }).catch(function () { label.textContent = 'Koneksi terputus, mencoba lagi…'; setTimeout(function () { step(false); }, 3000); });
      }
      btn.addEventListener('click', function () { btn.disabled = true; box.hidden = false; step(true); });
    })();
    </script>
    <?php
}
