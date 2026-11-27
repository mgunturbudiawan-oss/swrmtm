<?php
/**
 * Members & subscriptions (no WooCommerce, no plugins).
 *
 * Front-end account area at /akun/:
 *   guests  : /akun/masuk, /akun/daftar, /akun/lupa-sandi
 *   members : /akun (dashboard), /akun/feed, /akun/tersimpan, /akun/langganan, /akun/profil, /akun/keamanan
 *   tokens  : /akun/konfirmasi?t=…  (confirm a newsletter sign-up), /akun/berhenti?t=… (unsubscribe)
 *
 * Data:
 *   {prefix}sm_subscribers  newsletter subscribers (members and guests), one row per email
 *   user meta sm_follow_cats (int[]), sm_bookmarks (int[]), sm_avatar (attachment id), profile fields (sm_*)
 */
if (!defined('ABSPATH')) exit;

const SM_MEMBERS_DB_VERSION = '1';

function sm_members_enabled() {
    return (bool) sm_opt('member_enable');
}

/* =========================================================================
 * Database
 * ========================================================================= */

function sm_subs_table() {
    global $wpdb;
    return $wpdb->prefix . 'sm_subscribers';
}

add_action('init', function () {
    if (get_option('sm_members_db') === SM_MEMBERS_DB_VERSION) return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $t = sm_subs_table();
    dbDelta("CREATE TABLE $t (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  email varchar(190) NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'pending',
  frequency varchar(20) NOT NULL DEFAULT 'daily',
  categories text NULL,
  token varchar(64) NOT NULL,
  created_at datetime NOT NULL,
  confirmed_at datetime NULL,
  last_sent_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY email (email),
  KEY user_id (user_id),
  KEY status (status)
) " . $wpdb->get_charset_collate() . ';');
    update_option('sm_members_db', SM_MEMBERS_DB_VERSION);
}, 1);

function sm_sub_by($field, $value) {
    global $wpdb;
    if (!in_array($field, array('email', 'token', 'user_id', 'id'), true)) return null;
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . sm_subs_table() . " WHERE $field = %s LIMIT 1", $value));
}

/** Create or update a subscriber row by email. Returns the row. */
function sm_sub_save($email, $data) {
    global $wpdb;
    $email = strtolower(sanitize_email($email));
    if (!is_email($email)) return null;
    $row = sm_sub_by('email', $email);
    $data = array_intersect_key($data, array_flip(array('user_id', 'status', 'frequency', 'categories', 'confirmed_at', 'last_sent_at')));
    if ($row) {
        if ($data) $wpdb->update(sm_subs_table(), $data, array('id' => $row->id));
    } else {
        $wpdb->insert(sm_subs_table(), array_merge(array(
            'email' => $email, 'user_id' => 0, 'status' => 'pending', 'frequency' => 'daily', 'categories' => '',
            'token' => wp_generate_password(40, false), 'created_at' => current_time('mysql', true),
        ), $data));
    }
    return sm_sub_by('email', $email);
}

function sm_frequencies() {
    return array('instant' => 'Segera setiap ada berita baru', 'daily' => 'Ringkasan harian (setiap pagi)', 'weekly' => 'Ringkasan mingguan (setiap Senin)', 'off' => 'Tidak berlangganan email');
}

/* =========================================================================
 * Member data helpers
 * ========================================================================= */

function sm_user_ids_meta($user_id, $key) {
    return array_values(array_filter(array_map('intval', (array) get_user_meta($user_id, $key, true))));
}
function sm_followed_cats($user_id = 0) { return sm_user_ids_meta($user_id ?: get_current_user_id(), 'sm_follow_cats'); }
function sm_bookmarks($user_id = 0) { return sm_user_ids_meta($user_id ?: get_current_user_id(), 'sm_bookmarks'); }

/** Keeps the member's subscriber row in step with their follows / email. */
function sm_sync_member_sub($user_id) {
    $user = get_userdata($user_id);
    if (!$user) return;
    $row = sm_sub_by('user_id', $user_id);
    $freq = $row ? $row->frequency : 'off';
    $data = array('user_id' => $user_id, 'categories' => implode(',', sm_followed_cats($user_id)));
    if ($row && strtolower($row->email) !== strtolower($user->user_email)) {
        global $wpdb;
        $wpdb->update(sm_subs_table(), array('email' => strtolower($user->user_email)), array('id' => $row->id));
    }
    if ($row || $freq !== 'off') sm_sub_save($user->user_email, $data);
}

function sm_profile_fields() {
    $provinces = array('Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi', 'Sumatera Selatan', 'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung', 'DKI Jakarta', 'Jawa Barat', 'Banten', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur', 'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur', 'Kalimantan Barat', 'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara', 'Sulawesi Utara', 'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara', 'Maluku', 'Maluku Utara', 'Papua', 'Papua Barat', 'Papua Barat Daya', 'Papua Tengah', 'Papua Pegunungan', 'Papua Selatan');
    $sectors = array('Pemerintah pusat', 'Pemerintah daerah', 'DPR / DPRD', 'TNI / Polri / Bakamla', 'BUMN / BUMD', 'Pelayaran & logistik', 'Pelabuhan', 'Perikanan & kelautan', 'Galangan kapal', 'Energi & pertambangan lepas pantai', 'Pariwisata bahari', 'Akademisi / peneliti', 'Mahasiswa', 'Media / jurnalis', 'LSM / organisasi masyarakat', 'Umum');
    return array(
        'pribadi' => array('Data Pribadi', array(
            'first_name' => array('Nama depan', 'text', array('required' => true, 'autocomplete' => 'given-name')),
            'last_name' => array('Nama belakang', 'text', array('autocomplete' => 'family-name')),
            'sm_phone' => array('Nomor HP / WhatsApp', 'tel', array('autocomplete' => 'tel', 'placeholder' => '08xxxxxxxxxx')),
            'sm_birthdate' => array('Tanggal lahir', 'date', array()),
            'sm_gender' => array('Jenis kelamin', 'select', array('options' => array('Laki-laki', 'Perempuan', 'Tidak ingin menyebutkan'))),
        )),
        'domisili' => array('Domisili', array(
            'sm_province' => array('Provinsi', 'select', array('options' => $provinces)),
            'sm_city' => array('Kota / Kabupaten', 'text', array('autocomplete' => 'address-level2')),
        )),
        'pekerjaan' => array('Pekerjaan & Instansi', array(
            'sm_sector' => array('Sektor', 'select', array('options' => $sectors)),
            'sm_organization' => array('Instansi / perusahaan', 'text', array('autocomplete' => 'organization')),
            'sm_position' => array('Jabatan', 'text', array('autocomplete' => 'organization-title')),
            'user_url' => array('Situs web / LinkedIn', 'url', array('placeholder' => 'https://')),
            'description' => array('Bio singkat', 'textarea', array('maxlength' => 400)),
        )),
    );
}

function sm_profile_completeness($user_id) {
    $user = get_userdata($user_id);
    $fields = array('first_name', 'last_name', 'sm_phone', 'sm_province', 'sm_city', 'sm_sector', 'sm_organization', 'sm_position', 'description');
    $filled = (int) (bool) get_user_meta($user_id, 'sm_avatar', true) + (int) (bool) ($user && $user->user_email);
    foreach ($fields as $f) if (trim((string) get_user_meta($user_id, $f, true)) !== '') $filled++;
    return (int) round($filled / (count($fields) + 2) * 100);
}

/* Custom avatar from the member's uploaded photo. */
add_filter('pre_get_avatar_data', function ($args, $id_or_email) {
    $user_id = 0;
    if (is_numeric($id_or_email)) $user_id = (int) $id_or_email;
    elseif ($id_or_email instanceof WP_User) $user_id = $id_or_email->ID;
    elseif ($id_or_email instanceof WP_Comment) $user_id = (int) $id_or_email->user_id;
    elseif (is_string($id_or_email) && ($u = get_user_by('email', $id_or_email))) $user_id = $u->ID;
    $att = $user_id ? (int) get_user_meta($user_id, 'sm_avatar', true) : 0;
    if ($att && ($src = wp_get_attachment_image_url($att, 'thumbnail'))) {
        $args['url'] = $src;
        $args['found_avatar'] = true;
    }
    return $args;
}, 10, 2);

/* =========================================================================
 * Routing: /akun/{section}
 * ========================================================================= */

/**
 * Account sections. 'for' decides whose menu shows it: 'all', 'reader' (pelanggan) or 'staff'
 * (Penulis, Editor, Admin — anyone who can write). 'cap' restricts access itself.
 */
function sm_account_sections() {
    return array(
        'dashboard' => array('label' => 'Dashboard', 'access' => 'member', 'icon' => 'grid', 'for' => 'all'),
        'feed' => array('label' => 'Feed Saya', 'access' => 'member', 'icon' => 'rss', 'for' => 'all'),
        'pelanggan' => array('label' => 'Kelola Pelanggan', 'access' => 'member', 'icon' => 'users', 'for' => 'staff', 'cap' => 'edit_others_posts'),
        'tulis' => array('label' => 'Tulis Berita', 'access' => 'member', 'icon' => 'edit', 'for' => 'staff', 'cap' => 'edit_posts'),
        'berita' => array('label' => 'Kelola Berita', 'access' => 'member', 'icon' => 'news', 'for' => 'staff', 'cap' => 'edit_posts'),
        'iklan' => array('label' => 'Kelola Iklan', 'access' => 'member', 'icon' => 'megaphone', 'for' => 'staff', 'cap' => 'edit_others_posts'),
        'tersimpan' => array('label' => 'Tersimpan', 'access' => 'member', 'icon' => 'bookmark', 'for' => 'reader'),
        'langganan' => array('label' => 'Langganan', 'access' => 'member', 'icon' => 'mail', 'for' => 'reader'),
        'profil' => array('label' => 'Profil', 'access' => 'member', 'icon' => 'user', 'for' => 'all'),
        'pengaturan' => array('label' => 'Pengaturan', 'access' => 'member', 'icon' => 'settings', 'for' => 'staff', 'cap' => 'edit_posts'),
        'keamanan' => array('label' => 'Keamanan', 'access' => 'member', 'icon' => 'lock', 'for' => 'all'),
        'masuk' => array('label' => 'Masuk', 'access' => 'guest'),
        'daftar' => array('label' => 'Daftar', 'access' => 'guest'),
        'lupa-sandi' => array('label' => 'Lupa Kata Sandi', 'access' => 'guest'),
        'konfirmasi' => array('label' => 'Konfirmasi Langganan', 'access' => 'any'),
        'berhenti' => array('label' => 'Berhenti Berlangganan', 'access' => 'any'),
    );
}

function sm_account_url($section = '', $args = array()) {
    $url = home_url('/akun/' . ($section && $section !== 'dashboard' ? $section . '/' : ''));
    return $args ? add_query_arg($args, $url) : $url;
}

function sm_account_section() {
    $s = get_query_var('sm_account');
    return $s === '' ? '' : sanitize_key($s);
}

add_action('init', function () {
    add_rewrite_rule('^akun/?$', 'index.php?sm_account=dashboard', 'top');
    add_rewrite_rule('^akun/([a-z-]+)/?$', 'index.php?sm_account=$matches[1]', 'top');
    if (get_option('sm_account_rewrite') !== '2') {
        flush_rewrite_rules(false);
        update_option('sm_account_rewrite', '2');
    }
});
add_filter('query_vars', function ($vars) { $vars[] = 'sm_account'; return $vars; });

// An account URL is a real page, never a 404 or the blog listing.
function sm_account_section_valid() {
    $s = sm_account_section();
    return $s !== '' && isset(sm_account_sections()[$s]);
}
add_filter('pre_handle_404', function ($handled) {
    return sm_account_section_valid() ? true : $handled;
});

add_filter('template_include', function ($template) {
    if (!sm_account_section_valid() || !sm_members_enabled()) return $template;
    global $wp_query;
    $wp_query->is_404 = false;
    $wp_query->is_home = false;
    status_header(200);
    return get_template_directory() . '/account.php';
}, 99);

add_filter('document_title_parts', function ($parts) {
    $s = sm_account_section();
    $sections = sm_account_sections();
    if ($s !== '' && isset($sections[$s])) $parts['title'] = $sections[$s]['label'] . ($s === 'dashboard' ? ' Akun' : '');
    return $parts;
});

// Account pages: private, never cached, never indexed.
add_action('wp', function () {
    if (sm_account_section() === '') return;
    nocache_headers();
    add_filter('wp_robots', function ($robots) { return array('noindex' => true, 'nofollow' => true); });
});

/** Access rules + form handling for account pages. */
add_action('template_redirect', function () {
    $s = sm_account_section();
    if ($s === '') return;
    if (!sm_members_enabled()) { wp_safe_redirect(home_url('/')); exit; }
    $sections = sm_account_sections();
    if (!isset($sections[$s])) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        return;
    }
    $access = $sections[$s]['access'];
    if ($access === 'member' && !is_user_logged_in()) {
        wp_safe_redirect(sm_account_url('masuk', array('redirect_to' => rawurlencode(sm_account_url($s)))));
        exit;
    }
    if ($access === 'guest' && is_user_logged_in()) { wp_safe_redirect(sm_account_url()); exit; }
    if (!empty($sections[$s]['cap']) && !current_user_can($sections[$s]['cap'])) { wp_safe_redirect(sm_account_url()); exit; }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['sm_action'])) sm_handle_account_post($s);
}, 2);

/* =========================================================================
 * Form handling
 * ========================================================================= */

/** Errors/notices for the current request, read by the templates. */
function sm_notice($set = null, $type = 'error') {
    static $notice = null;
    if ($set !== null) $notice = array('type' => $type, 'text' => $set);
    return $notice;
}

/** Notice from a redirect (?pesan=code). */
function sm_flash() {
    $codes = apply_filters('sm_flash_codes', array(
        'profil' => 'Profil berhasil disimpan.',
        'sandi' => 'Kata sandi berhasil diubah.',
        'sesi' => 'Semua sesi di perangkat lain sudah dikeluarkan.',
        'langganan' => 'Pengaturan langganan berhasil disimpan.',
        'selamat-datang' => 'Selamat datang! Akun Anda sudah aktif. Lengkapi profil dan pilih kategori yang ingin Anda ikuti.',
        'email-terkirim' => 'Jika email terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim. Periksa juga folder spam.',
    ));
    $code = isset($_GET['pesan']) ? sanitize_key(wp_unslash($_GET['pesan'])) : '';
    return isset($codes[$code]) ? array('type' => 'success', 'text' => $codes[$code]) : null;
}

/** Value posted back into a form after an error. */
function sm_old($key, $default = '') {
    return isset($_POST[$key]) && !is_array($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : $default;
}

function sm_limit_or_fail($bucket, $max, $window) {
    if (function_exists('suaramaritim_rate_limit') && !suaramaritim_rate_limit($bucket, $max, $window)) {
        sm_notice('Terlalu banyak percobaan. Silakan tunggu beberapa menit lalu coba lagi.');
        return false;
    }
    return true;
}

function sm_handle_account_post($section) {
    $action = sanitize_key(wp_unslash($_POST['sm_action']));
    if (!isset($_POST['_sm_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_sm_nonce'])), 'sm_' . $action)) {
        sm_notice('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        return;
    }
    $handler = 'sm_post_' . str_replace('-', '_', $action);
    if (function_exists($handler)) call_user_func($handler);
}

function sm_safe_redirect_to($fallback) {
    $to = isset($_REQUEST['redirect_to']) ? esc_url_raw(rawurldecode(wp_unslash($_REQUEST['redirect_to']))) : '';
    return wp_validate_redirect($to, $fallback);
}

/* ---- Shared auth logic (used by the /akun pages and the pop-up) ----
 * Each returns WP_Error on failure. Input comes from $_POST.
 */

function sm_rate_ok($bucket, $max, $window) {
    return !function_exists('suaramaritim_rate_limit') || suaramaritim_rate_limit($bucket, $max, $window);
}

function sm_do_login() {
    if (!sm_rate_ok('member_login', 10, 10 * MINUTE_IN_SECONDS)) return new WP_Error('rate', 'Terlalu banyak percobaan. Silakan tunggu beberapa menit lalu coba lagi.');
    $user = wp_signon(array(
        'user_login' => sm_old('log'),
        'user_password' => isset($_POST['pwd']) ? (string) wp_unslash($_POST['pwd']) : '',
        'remember' => !empty($_POST['remember']),
    ), is_ssl());
    if (is_wp_error($user)) {
        if ($user->get_error_code() === 'sm_2fa_required' && function_exists('sm_2fa_challenge')) {
            $data = $user->get_error_data();
            $token = sm_2fa_challenge($data['user_id'], !empty($_POST['remember']), sm_safe_redirect_to(sm_account_url()));
            return new WP_Error('sm_2fa', 'Masukkan kode 6 digit dari aplikasi autentikator Anda.', array('token' => $token));
        }
        return new WP_Error('login', $user->get_error_code() === 'sm_locked' ? $user->get_error_message() : 'Email/nama pengguna atau kata sandi salah.');
    }
    return $user;
}

function sm_do_register() {
    if (!sm_opt('member_registration')) return new WP_Error('closed', 'Pendaftaran anggota sedang ditutup.');
    if (!empty($_POST['sm_website'])) return new WP_Error('bot', 'Pendaftaran ditolak.'); // honeypot
    if (!sm_rate_ok('member_register', 5, HOUR_IN_SECONDS)) return new WP_Error('rate', 'Terlalu banyak percobaan. Silakan coba lagi nanti.');

    $name = sm_old('full_name');
    $email = strtolower(sanitize_email(sm_old('email')));
    $pass = isset($_POST['pwd']) ? (string) wp_unslash($_POST['pwd']) : '';
    $pass2 = isset($_POST['pwd2']) ? (string) wp_unslash($_POST['pwd2']) : '';

    if (mb_strlen($name) < 2) return new WP_Error('name', 'Isi nama lengkap Anda.');
    if (!is_email($email)) return new WP_Error('email', 'Alamat email tidak valid.');
    if (email_exists($email)) return new WP_Error('exists', 'Email ini sudah terdaftar. Silakan masuk atau gunakan "Lupa kata sandi".');
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) return new WP_Error('pass', 'Kata sandi minimal 8 karakter dan mengandung huruf serta angka.');
    if ($pass !== $pass2) return new WP_Error('pass2', 'Konfirmasi kata sandi tidak sama.');
    if (empty($_POST['agree'])) return new WP_Error('agree', 'Anda perlu menyetujui syarat & ketentuan serta kebijakan privasi.');

    $base = sanitize_user(current(explode('@', $email)), true) ?: 'anggota';
    $login = $base;
    for ($i = 2; username_exists($login); $i++) $login = $base . $i;
    $parts = preg_split('/\s+/', $name, 2);

    $user_id = wp_insert_user(array(
        'user_login' => $login, 'user_email' => $email, 'user_pass' => $pass, 'role' => 'subscriber',
        'first_name' => $parts[0], 'last_name' => $parts[1] ?? '', 'display_name' => $name, 'nickname' => $parts[0],
    ));
    if (is_wp_error($user_id)) return new WP_Error('insert', 'Pendaftaran gagal: ' . $user_id->get_error_message());

    if (!empty($_POST['newsletter'])) {
        sm_sub_save($email, array('user_id' => $user_id, 'status' => 'active', 'frequency' => 'daily', 'confirmed_at' => current_time('mysql', true)));
    }
    if (function_exists('sm_send_welcome')) sm_send_welcome($user_id);
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true, is_ssl());
    return $user_id;
}

function sm_do_lostpassword() {
    if (!sm_rate_ok('member_lost', 5, 15 * MINUTE_IN_SECONDS)) return new WP_Error('rate', 'Terlalu banyak percobaan. Silakan tunggu beberapa menit lalu coba lagi.');
    $login = sm_old('user_login');
    if ($login === '') return new WP_Error('empty', 'Masukkan email atau nama pengguna Anda.');
    retrieve_password($login); // same answer whether or not the account exists
    return true;
}

/* ---- /akun page form handlers ---- */

function sm_post_login() {
    $r = sm_do_login();
    if (is_wp_error($r) && $r->get_error_code() === 'sm_2fa') {
        $GLOBALS['sm_2fa_token'] = $r->get_error_data()['token'];
        return sm_notice($r->get_error_message(), 'info');
    }
    if (is_wp_error($r)) return sm_notice($r->get_error_message());
    wp_safe_redirect(sm_safe_redirect_to(sm_account_url()));
    exit;
}

function sm_post_register() {
    $r = sm_do_register();
    if (is_wp_error($r)) return sm_notice($r->get_error_message());
    wp_safe_redirect(sm_account_url('', array('pesan' => 'selamat-datang')));
    exit;
}

function sm_post_lostpassword() {
    $r = sm_do_lostpassword();
    if (is_wp_error($r)) return sm_notice($r->get_error_message());
    wp_safe_redirect(sm_account_url('lupa-sandi', array('pesan' => 'email-terkirim')));
    exit;
}

/* ---- Pop-up (AJAX) handlers ---- */

function sm_ajax_auth() {
    check_ajax_referer('sm_member', 'nonce');
    $mode = sanitize_key(wp_unslash($_POST['mode'] ?? ''));
    if (is_user_logged_in() && $mode !== 'lost') wp_send_json_success(array('reload' => true));
    if ($mode === 'login') {
        $r = sm_do_login();
        if (is_wp_error($r) && $r->get_error_code() === 'sm_2fa') wp_send_json_success(array('twofa' => true, 'token' => $r->get_error_data()['token'], 'message' => $r->get_error_message()));
        if (is_wp_error($r)) wp_send_json_error(array('message' => $r->get_error_message()), 400);
        wp_send_json_success(array('message' => 'Berhasil masuk. Memuat ulang…', 'reload' => true));
    }
    if ($mode === 'otp' && function_exists('sm_2fa_complete')) {
        if (!sm_rate_ok('member_otp', 15, 10 * MINUTE_IN_SECONDS)) wp_send_json_error(array('message' => 'Terlalu banyak percobaan. Silakan tunggu beberapa menit.'), 429);
        $r = sm_2fa_complete(sanitize_text_field(wp_unslash($_POST['token'] ?? '')), sm_old('code'));
        if (is_wp_error($r)) wp_send_json_error(array('message' => $r->get_error_message(), 'restart' => in_array($r->get_error_code(), array('expired', 'tries'), true)), 400);
        wp_send_json_success(array('message' => 'Berhasil masuk. Memuat ulang…', 'reload' => true));
    }
    if ($mode === 'register') {
        $r = sm_do_register();
        if (is_wp_error($r)) wp_send_json_error(array('message' => $r->get_error_message()), 400);
        wp_send_json_success(array('message' => 'Akun berhasil dibuat. Selamat datang!', 'reload' => true, 'welcome' => sm_account_url('', array('pesan' => 'selamat-datang'))));
    }
    if ($mode === 'lost') {
        $r = sm_do_lostpassword();
        if (is_wp_error($r)) wp_send_json_error(array('message' => $r->get_error_message()), 400);
        wp_send_json_success(array('message' => 'Jika akun terdaftar, tautan untuk membuat kata sandi baru sudah dikirim ke email. Periksa juga folder spam.'));
    }
    wp_send_json_error(array('message' => 'Permintaan tidak dikenal.'), 400);
}
add_action('wp_ajax_nopriv_sm_auth', 'sm_ajax_auth');
add_action('wp_ajax_sm_auth', 'sm_ajax_auth');

/** Pop-up markup (guests only), printed outside #sm-page so it survives client-side navigation. */
add_action('wp_footer', function () {
    if (!sm_members_enabled() || is_user_logged_in() || is_customize_preview()) return;
    sm_component('auth/modal');
}, 5);

function sm_post_profile() {
    $user_id = get_current_user_id();
    $user = wp_get_current_user();
    $update = array('ID' => $user_id);

    foreach (sm_profile_fields() as $group) {
        foreach ($group[1] as $key => $f) {
            $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
            if ($f[1] === 'textarea') $val = mb_substr(sanitize_textarea_field($raw), 0, 400);
            elseif ($f[1] === 'url') $val = esc_url_raw($raw);
            elseif ($f[1] === 'select') $val = in_array($raw, $f[2]['options'], true) ? $raw : '';
            elseif ($f[1] === 'date') $val = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? $raw : '';
            elseif ($f[1] === 'tel') $val = preg_replace('/[^0-9+\- ]/', '', $raw);
            else $val = sanitize_text_field($raw);
            if (!empty($f[2]['required']) && $val === '') return sm_notice('Kolom "' . $f[0] . '" wajib diisi.');
            if (in_array($key, array('first_name', 'last_name', 'description', 'user_url'), true)) $update[$key] = $val;
            else update_user_meta($user_id, $key, $val);
        }
    }

    $display = sm_old('display_name');
    $choices = sm_display_name_choices($user_id, $update);
    if ($display && in_array($display, $choices, true)) $update['display_name'] = $display;

    // Email change needs the current password.
    $email = strtolower(sanitize_email(sm_old('email')));
    if ($email && $email !== strtolower($user->user_email)) {
        if (!is_email($email)) return sm_notice('Alamat email tidak valid.');
        if (email_exists($email)) return sm_notice('Email tersebut sudah dipakai akun lain.');
        $current = isset($_POST['current_pwd']) ? (string) wp_unslash($_POST['current_pwd']) : '';
        if (!wp_check_password($current, $user->user_pass, $user_id)) return sm_notice('Untuk mengganti email, masukkan kata sandi Anda saat ini dengan benar.');
        $update['user_email'] = $email;
    }

    // Profile photo
    if (!empty($_POST['remove_avatar'])) {
        $old = (int) get_user_meta($user_id, 'sm_avatar', true);
        if ($old) wp_delete_attachment($old, true);
        delete_user_meta($user_id, 'sm_avatar');
    }
    if (!empty($_FILES['avatar']['name'])) {
        $err = sm_save_avatar($user_id);
        if ($err) return sm_notice($err);
    }

    $res = wp_update_user($update);
    if (is_wp_error($res)) return sm_notice($res->get_error_message());
    sm_sync_member_sub($user_id);
    wp_safe_redirect(sm_account_url('profil', array('pesan' => 'profil')));
    exit;
}

function sm_display_name_choices($user_id, $update = array()) {
    $u = get_userdata($user_id);
    $first = $update['first_name'] ?? $u->first_name;
    $last = $update['last_name'] ?? $u->last_name;
    return array_values(array_unique(array_filter(array(trim("$first $last"), $first, trim("$last $first"), $u->nickname, $u->display_name))));
}

/** Validates and stores an uploaded profile photo. Returns an error message or ''. */
function sm_save_avatar($user_id) {
    $file = $_FILES['avatar'];
    if (!empty($file['error'])) return 'Foto gagal diunggah.';
    if ($file['size'] > 2 * MB_IN_BYTES) return 'Ukuran foto maksimal 2 MB.';
    $check = wp_check_filetype_and_ext($file['tmp_name'], $file['name'], array('jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'));
    if (empty($check['type']) || !@getimagesize($file['tmp_name'])) return 'Foto harus berformat JPG, PNG, atau WEBP.';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $_FILES['avatar']['name'] = 'avatar-' . $user_id . '-' . time() . '.' . $check['ext'];
    $att = media_handle_upload('avatar', 0, array('post_title' => 'Foto profil ' . $user_id));
    if (is_wp_error($att)) return 'Foto gagal disimpan: ' . $att->get_error_message();
    $old = (int) get_user_meta($user_id, 'sm_avatar', true);
    if ($old) wp_delete_attachment($old, true);
    update_post_meta($att, '_sm_avatar_of', $user_id);
    update_user_meta($user_id, 'sm_avatar', $att);
    return '';
}

function sm_post_password() {
    $user = wp_get_current_user();
    $current = isset($_POST['current_pwd']) ? (string) wp_unslash($_POST['current_pwd']) : '';
    $new = isset($_POST['pwd']) ? (string) wp_unslash($_POST['pwd']) : '';
    $new2 = isset($_POST['pwd2']) ? (string) wp_unslash($_POST['pwd2']) : '';
    if (!wp_check_password($current, $user->user_pass, $user->ID)) return sm_notice('Kata sandi saat ini salah.');
    if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) return sm_notice('Kata sandi baru minimal 8 karakter dan mengandung huruf serta angka.');
    if ($new !== $new2) return sm_notice('Konfirmasi kata sandi baru tidak sama.');
    wp_set_password($new, $user->ID);
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, false, is_ssl());
    wp_safe_redirect(sm_account_url('keamanan', array('pesan' => 'sandi')));
    exit;
}

function sm_post_sessions() {
    WP_Session_Tokens::get_instance(get_current_user_id())->destroy_others(wp_get_session_token());
    wp_safe_redirect(sm_account_url('keamanan', array('pesan' => 'sesi')));
    exit;
}

function sm_post_delete_account() {
    $user = wp_get_current_user();
    if (user_can($user, 'edit_posts')) return sm_notice('Akun pengelola situs tidak dapat dihapus dari halaman ini.');
    $current = isset($_POST['current_pwd']) ? (string) wp_unslash($_POST['current_pwd']) : '';
    if (!wp_check_password($current, $user->user_pass, $user->ID)) return sm_notice('Kata sandi salah. Akun tidak dihapus.');
    if (sm_old('confirm') !== 'HAPUS') return sm_notice('Ketik HAPUS untuk mengonfirmasi penghapusan akun.');
    global $wpdb;
    $wpdb->delete(sm_subs_table(), array('user_id' => $user->ID));
    $avatar = (int) get_user_meta($user->ID, 'sm_avatar', true);
    if ($avatar) wp_delete_attachment($avatar, true);
    require_once ABSPATH . 'wp-admin/includes/user.php';
    wp_logout();
    wp_delete_user($user->ID);
    wp_safe_redirect(home_url('/'));
    exit;
}

function sm_post_subscriptions() {
    $user = wp_get_current_user();
    $freq = sanitize_key(sm_old('frequency', 'daily'));
    if (!array_key_exists($freq, sm_frequencies())) $freq = 'daily';
    $cats = array_map('intval', (array) ($_POST['cats'] ?? array()));
    $valid = wp_list_pluck(get_categories(array('hide_empty' => false)), 'term_id');
    $cats = array_values(array_intersect($cats, $valid));
    update_user_meta($user->ID, 'sm_follow_cats', $cats);
    $now = current_time('mysql', true);
    sm_sub_save($user->user_email, array(
        'user_id' => $user->ID, 'frequency' => $freq === 'off' ? 'daily' : $freq,
        'status' => $freq === 'off' ? 'unsubscribed' : 'active', 'categories' => implode(',', $cats),
        'confirmed_at' => $now,
    ));
    $back = sm_account_section() === 'pengaturan' ? 'pengaturan' : 'langganan';
    wp_safe_redirect(sm_account_url($back, array('pesan' => 'langganan')));
    exit;
}

function sm_post_unsubscribe() {
    $row = sm_sub_by('token', sm_old('t'));
    if ($row) {
        global $wpdb;
        $wpdb->update(sm_subs_table(), array('status' => 'unsubscribed'), array('id' => $row->id));
    }
    wp_safe_redirect(sm_account_url('berhenti', array('t' => sm_old('t'), 'selesai' => 1)));
    exit;
}

/** /akun/konfirmasi?t=… activates a guest subscription (GET: the link in the email). */
add_action('template_redirect', function () {
    if (sm_account_section() !== 'konfirmasi' || empty($_GET['t'])) return;
    $row = sm_sub_by('token', sanitize_text_field(wp_unslash($_GET['t'])));
    if ($row && $row->status === 'pending') {
        global $wpdb;
        $wpdb->update(sm_subs_table(), array('status' => 'active', 'confirmed_at' => current_time('mysql', true)), array('id' => $row->id));
    }
}, 3);

/* =========================================================================
 * AJAX: bookmark, follow category, newsletter sign-up
 * ========================================================================= */

function sm_ajax_guard($bucket, $max) {
    check_ajax_referer('sm_member', 'nonce');
    if (function_exists('suaramaritim_rate_limit') && !suaramaritim_rate_limit($bucket, $max, MINUTE_IN_SECONDS)) {
        wp_send_json_error(array('message' => 'Terlalu banyak permintaan. Coba lagi sebentar.'), 429);
    }
}

function sm_ajax_need_login() {
    $back = isset($_POST['back']) ? esc_url_raw(wp_unslash($_POST['back'])) : home_url('/');
    wp_send_json_error(array('login' => sm_account_url('masuk', array('redirect_to' => rawurlencode($back))), 'message' => 'Masuk atau daftar untuk memakai fitur ini.'), 401);
}

add_action('wp_ajax_sm_bookmark', function () {
    sm_ajax_guard('member_bookmark', 60);
    $post_id = absint($_POST['id'] ?? 0);
    if (!$post_id || get_post_status($post_id) !== 'publish') wp_send_json_error(array('message' => 'Berita tidak ditemukan.'), 404);
    $list = sm_bookmarks();
    $saved = !in_array($post_id, $list, true);
    $list = $saved ? array_slice(array_merge(array($post_id), $list), 0, 300) : array_values(array_diff($list, array($post_id)));
    update_user_meta(get_current_user_id(), 'sm_bookmarks', $list);
    wp_send_json_success(array('active' => $saved, 'message' => $saved ? 'Berita disimpan.' : 'Dihapus dari daftar tersimpan.'));
});
add_action('wp_ajax_nopriv_sm_bookmark', function () { check_ajax_referer('sm_member', 'nonce'); sm_ajax_need_login(); });

add_action('wp_ajax_sm_follow', function () {
    sm_ajax_guard('member_follow', 60);
    $term = get_term(absint($_POST['id'] ?? 0), 'category');
    if (!$term || is_wp_error($term)) wp_send_json_error(array('message' => 'Kategori tidak ditemukan.'), 404);
    $list = sm_followed_cats();
    $on = !in_array($term->term_id, $list, true);
    $list = $on ? array_merge($list, array($term->term_id)) : array_values(array_diff($list, array($term->term_id)));
    update_user_meta(get_current_user_id(), 'sm_follow_cats', $list);
    sm_sync_member_sub(get_current_user_id());
    wp_send_json_success(array('active' => $on, 'message' => $on ? 'Anda mengikuti ' . $term->name . '.' : 'Berhenti mengikuti ' . $term->name . '.'));
});
add_action('wp_ajax_nopriv_sm_follow', function () { check_ajax_referer('sm_member', 'nonce'); sm_ajax_need_login(); });

function sm_ajax_subscribe() {
    sm_ajax_guard('member_subscribe', 5);
    if (!empty($_POST['sm_website'])) wp_send_json_error(array('message' => 'Permintaan ditolak.'), 400);
    $email = strtolower(sanitize_email(wp_unslash($_POST['email'] ?? '')));
    if (!is_email($email)) wp_send_json_error(array('message' => 'Masukkan alamat email yang valid.'), 400);
    $user = wp_get_current_user();
    $row = sm_sub_by('email', $email);
    if ($user->exists() && strtolower($user->user_email) === $email) {
        sm_sub_save($email, array('user_id' => $user->ID, 'status' => 'active', 'confirmed_at' => current_time('mysql', true), 'categories' => implode(',', sm_followed_cats($user->ID))));
        wp_send_json_success(array('message' => 'Berhasil! Anda akan menerima ringkasan berita di ' . $email . '.'));
    }
    if ($row && $row->status === 'active') wp_send_json_success(array('message' => 'Email ini sudah berlangganan. Terima kasih!'));
    $row = sm_sub_save($email, array('status' => 'pending'));
    if ($row && function_exists('sm_send_confirmation')) sm_send_confirmation($row);
    wp_send_json_success(array('message' => 'Hampir selesai! Kami mengirim email konfirmasi ke ' . $email . '. Klik tautan di dalamnya untuk mulai berlangganan.'));
}
add_action('wp_ajax_sm_subscribe', 'sm_ajax_subscribe');
add_action('wp_ajax_nopriv_sm_subscribe', 'sm_ajax_subscribe');

/* =========================================================================
 * Buttons used in templates
 * ========================================================================= */

function sm_icon($name, $size = 18) {
    $paths = array(
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'rss' => '<path d="M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1.5"/>',
        'bookmark' => '<path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'logout' => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 17l5-5-5-5M15 12H3"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'check' => '<path d="m5 12 5 5L20 7"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'news' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/>',
        'edit' => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4z"/><path d="m14 6 4 4"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6 6 0 0 0-4-5.6"/>',
        'megaphone' => '<path d="M3 10v4a1 1 0 0 0 1 1h3l6 4V5L7 9H4a1 1 0 0 0-1 1z"/><path d="M17 8a5 5 0 0 1 0 8M7 15l1 5h3l-1-4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'shield' => '<path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3z"/><path d="m9 12 2 2 4-4"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'download' => '<path d="M12 4v11M7 10l5 5 5-5M4 20h16"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/>',
    );
    return '<svg class="ic" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

function sm_bookmark_button($post_id) {
    sm_component('ui/bookmark-button', array('post_id' => $post_id));
}

function sm_follow_button($term_id) {
    sm_component('ui/follow-button', array('term_id' => $term_id));
}

/* =========================================================================
 * Members never see wp-admin
 * ========================================================================= */

add_filter('show_admin_bar', function ($show) {
    return current_user_can('edit_posts') ? $show : false;
});
add_action('admin_init', function () {
    if (wp_doing_ajax() || current_user_can('edit_posts') || !is_user_logged_in()) return;
    if (isset($_SERVER['SCRIPT_NAME']) && basename(wp_unslash($_SERVER['SCRIPT_NAME'])) === 'admin-post.php') return;
    wp_safe_redirect(sm_account_url());
    exit;
});
add_filter('login_redirect', function ($to, $requested, $user) {
    return ($user instanceof WP_User && !user_can($user, 'edit_posts')) ? sm_account_url() : $to;
}, 10, 3);
add_filter('logout_redirect', function ($to, $requested, $user) {
    return ($user instanceof WP_User && !user_can($user, 'edit_posts')) ? home_url('/') : $to;
}, 10, 3);
// Reset-password emails point back to our login page when they finish.
add_filter('lostpassword_url', function ($url) { return sm_members_enabled() ? sm_account_url('lupa-sandi') : $url; });
add_filter('register_url', function ($url) { return sm_members_enabled() ? sm_account_url('daftar') : $url; });

/** Staff = anyone who can write news (Kontributor, Penulis, Editor, Admin). */
function sm_is_staff($user_id = 0) {
    return $user_id ? user_can($user_id, 'edit_posts') : current_user_can('edit_posts');
}

/** Account sections shown in the current user's menu (differs for staff and readers). */
function sm_account_menu() {
    $staff = sm_is_staff();
    return array_filter(sm_account_sections(), function ($s) use ($staff) {
        if ($s['access'] !== 'member') return false;
        $for = $s['for'] ?? 'all';
        if (($for === 'staff' && !$staff) || ($for === 'reader' && $staff)) return false;
        return empty($s['cap']) || current_user_can($s['cap']);
    });
}
