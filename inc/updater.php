<?php if (!defined('ABSPATH')) exit;
/**
 * Theme updates from GitHub. Workflow: change the theme, raise "Version:" in style.css, push to `main`.
 * The site then shows "Update available" under Appearance > Themes (checked every 6 hours, or at once via
 * Dashboard > Updates > "Check again") and updates with one click — no FTP / zip upload.
 */

const SM_UPDATE_REPO = 'mgunturbudiawan-oss/swrmtm';
const SM_UPDATE_BRANCH = 'main';

/** Version number in style.css on GitHub (cached); '' when it can't be read. */
function sm_update_remote_version($force = false) {
    $key = 'sm_remote_theme_version';
    $v = $force ? false : get_transient($key);
    if ($v !== false) return (string) $v;
    $res = wp_remote_get('https://raw.githubusercontent.com/' . SM_UPDATE_REPO . '/' . SM_UPDATE_BRANCH . '/style.css', array('timeout' => 8));
    $v = '';
    if (!is_wp_error($res) && wp_remote_retrieve_response_code($res) === 200 && preg_match('/^\s*Version:\s*([0-9][0-9A-Za-z.\-]*)\s*$/mi', wp_remote_retrieve_body($res), $m)) $v = $m[1];
    set_transient($key, $v, $v ? 6 * HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS);
    return $v;
}

add_filter('pre_set_site_transient_update_themes', function ($transient) {
    if (!is_object($transient) || empty($transient->checked)) return $transient;
    $slug = get_template();
    $current = wp_get_theme($slug)->get('Version');
    $remote = sm_update_remote_version(true);
    if ($remote && version_compare($remote, $current, '>')) {
        $transient->response[$slug] = array(
            'theme' => $slug,
            'new_version' => $remote,
            'url' => 'https://github.com/' . SM_UPDATE_REPO,
            'package' => 'https://github.com/' . SM_UPDATE_REPO . '/archive/refs/heads/' . SM_UPDATE_BRANCH . '.zip',
            'requires' => '',
            'requires_php' => '',
        );
    }
    return $transient;
});

/** GitHub zips unpack to "swrmtm-main/": rename it to the live theme folder so the update replaces it in place. */
add_filter('upgrader_source_selection', function ($source, $remote_source, $upgrader, $hook_extra) {
    if (empty($hook_extra['theme']) || $hook_extra['theme'] !== get_template()) return $source;
    if (strpos(basename($source), basename(SM_UPDATE_REPO)) !== 0) return $source;
    $dest = trailingslashit($remote_source) . get_template();
    global $wp_filesystem;
    if ($wp_filesystem && $wp_filesystem->move($source, $dest, true)) return trailingslashit($dest);
    return new WP_Error('sm_update_rename', 'Gagal menyiapkan folder pembaruan tema.');
}, 10, 4);

/* ---- Admin page: Pengaturan Tema > Pembaruan Tema ---- */

add_action('admin_menu', function () {
    add_submenu_page('suaramaritim-settings', 'Pembaruan Tema', 'Pembaruan Tema', 'update_themes', 'sm-update', 'sm_update_admin_page');
}, 20);

add_action('admin_post_sm_check_update', function () {
    if (!current_user_can('update_themes')) wp_die('Tidak diizinkan.');
    check_admin_referer('sm_check_update');
    delete_transient('sm_remote_theme_version');
    delete_site_transient('update_themes');
    wp_update_themes(); // re-runs the check above
    wp_safe_redirect(admin_url('admin.php?page=sm-update&checked=1'));
    exit;
});

function sm_update_admin_page() {
    $slug = get_template();
    $theme = wp_get_theme($slug);
    $current = $theme->get('Version');
    $upd = get_site_transient('update_themes');
    $new = isset($upd->response[$slug]['new_version']) ? $upd->response[$slug]['new_version'] : '';
    $remote = sm_update_remote_version();
    ?>
    <div class="wrap">
      <h1>Pembaruan Tema</h1>
      <?php if (!empty($_GET['checked'])) : ?><div class="notice notice-info is-dismissible"><p>Pengecekan ke GitHub selesai.</p></div><?php endif; ?>
      <table class="widefat striped" style="max-width:560px">
        <tr><th>Versi terpasang</th><td><strong><?php echo esc_html($current); ?></strong></td></tr>
        <tr><th>Versi terbaru di GitHub</th><td><?php echo $remote ? esc_html($remote) : 'belum bisa dibaca'; ?></td></tr>
        <tr><th>Sumber</th><td><a href="<?php echo esc_url('https://github.com/' . SM_UPDATE_REPO); ?>" target="_blank" rel="noopener"><?php echo esc_html(SM_UPDATE_REPO); ?></a></td></tr>
      </table>
      <p style="margin-top:16px">
        <?php if ($new) : ?>
          <a class="button button-primary button-hero" href="<?php echo esc_url(wp_nonce_url(self_admin_url('update.php?action=upgrade-theme&theme=' . rawurlencode($slug)), 'upgrade-theme_' . $slug)); ?>">Perbarui ke <?php echo esc_html($new); ?></a>
        <?php else : ?>
          <span style="color:#00a32a;font-weight:600">Tema sudah versi terbaru.</span>
        <?php endif; ?>
        <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=sm_check_update'), 'sm_check_update')); ?>">Cek pembaruan</a>
      </p>
    </div>
    <?php
}

/** Dashboard notice when an update is waiting. */
add_action('admin_notices', function () {
    if (!current_user_can('update_themes')) return;
    $upd = get_site_transient('update_themes');
    $slug = get_template();
    if (empty($upd->response[$slug]['new_version'])) return;
    echo '<div class="notice notice-warning"><p>Tema SuaraMaritim versi <strong>' . esc_html($upd->response[$slug]['new_version']) . '</strong> tersedia. <a href="' . esc_url(admin_url('admin.php?page=sm-update')) . '">Perbarui sekarang</a></p></div>';
});
