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
