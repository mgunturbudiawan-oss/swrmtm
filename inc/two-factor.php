<?php
/**
 * Verifikasi dua langkah (2FA) dengan aplikasi autentikator (TOTP, RFC 6238):
 * Google Authenticator, Microsoft Authenticator, Authy, 1Password, dll.
 *
 * - Diaktifkan sendiri oleh pengguna di /akun/keamanan/ (pindai QR, masukkan kode).
 * - 10 kode cadangan sekali pakai (disimpan sebagai hash).
 * - Rahasia TOTP disimpan terenkripsi (AES-256, kunci dari salt WordPress).
 * - Berlaku di semua pintu masuk: /akun/masuk, pop-up, dan wp-login.php.
 * - Kode yang sama tidak bisa dipakai dua kali; percobaan salah dibatasi.
 * - Admin dapat mewajibkan 2FA untuk semua staf (Pengaturan → sec_2fa_staff).
 */
if (!defined('ABSPATH')) exit;

/* -------------------------------------------------------------------------
 * TOTP primitives
 * ---------------------------------------------------------------------- */

function sm_2fa_b32_encode($bin) {
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 5) as $chunk) $out .= $alpha[bindec(str_pad($chunk, 5, '0'))];
    return $out;
}

function sm_2fa_b32_decode($b32) {
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32));
    $bits = '';
    foreach (str_split($b32) as $c) $bits .= str_pad(decbin(strpos($alpha, $c)), 5, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
    return $out;
}

/** 6-digit code for a time step. */
function sm_2fa_code($secret_b32, $step) {
    $key = sm_2fa_b32_decode($secret_b32);
    $msg = pack('N*', 0) . pack('N*', $step);
    $hash = hash_hmac('sha1', $msg, $key, true);
    $o = ord($hash[19]) & 0xf;
    $num = ((ord($hash[$o]) & 0x7f) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);
    return str_pad((string) ($num % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Matching time step for $code (±1 step = ±30 s clock drift), or false. */
function sm_2fa_match($secret_b32, $code) {
    $code = preg_replace('/\D/', '', (string) $code);
    if (strlen($code) !== 6) return false;
    $now = (int) floor(time() / 30);
    foreach (array(0, -1, 1) as $d) {
        if (hash_equals(sm_2fa_code($secret_b32, $now + $d), $code)) return $now + $d;
    }
    return false;
}

/* -------------------------------------------------------------------------
 * Storage (secret encrypted at rest)
 * ---------------------------------------------------------------------- */

function sm_2fa_key() {
    return hash('sha256', wp_salt('auth') . 'sm-2fa', true);
}

function sm_2fa_seal($plain) {
    if (!function_exists('openssl_encrypt')) return 'p:' . $plain;
    $iv = random_bytes(16);
    return 'e:' . base64_encode($iv . openssl_encrypt($plain, 'aes-256-cbc', sm_2fa_key(), OPENSSL_RAW_DATA, $iv));
}

function sm_2fa_open($sealed) {
    if (!is_string($sealed) || $sealed === '') return '';
    if (strpos($sealed, 'p:') === 0) return substr($sealed, 2);
    $raw = base64_decode(substr($sealed, 2), true);
    if (!$raw || strlen($raw) < 17 || !function_exists('openssl_decrypt')) return '';
    return (string) openssl_decrypt(substr($raw, 16), 'aes-256-cbc', sm_2fa_key(), OPENSSL_RAW_DATA, substr($raw, 0, 16));
}

function sm_2fa_secret($user_id) { return sm_2fa_open(get_user_meta($user_id, 'sm_2fa_secret', true)); }
function sm_2fa_enabled($user_id) { return $user_id && sm_2fa_secret($user_id) !== ''; }
function sm_2fa_pending($user_id) { return sm_2fa_open(get_user_meta($user_id, 'sm_2fa_pending', true)); }

/** Verify a TOTP or backup code for a user; consumes backup codes and blocks replays. */
function sm_2fa_verify($user_id, $code) {
    $secret = sm_2fa_secret($user_id);
    if ($secret === '') return false;
    $step = sm_2fa_match($secret, $code);
    if ($step !== false) {
        if ($step <= (int) get_user_meta($user_id, 'sm_2fa_last', true)) return false; // replay
        update_user_meta($user_id, 'sm_2fa_last', $step);
        return true;
    }
    // backup code (xxxx-xxxx)
    $clean = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $code));
    if (strlen($clean) !== 8) return false;
    $codes = (array) get_user_meta($user_id, 'sm_2fa_backup', true);
    foreach ($codes as $i => $hash) {
        if (wp_check_password($clean, $hash)) {
            unset($codes[$i]);
            update_user_meta($user_id, 'sm_2fa_backup', array_values($codes));
            return true;
        }
    }
    return false;
}

/** New set of 10 backup codes; returns the plain codes (shown once). */
function sm_2fa_new_backup_codes($user_id) {
    $plain = array();
    $hashes = array();
    for ($i = 0; $i < 10; $i++) {
        $c = strtolower(wp_generate_password(8, false, false));
        $plain[] = substr($c, 0, 4) . '-' . substr($c, 4);
        $hashes[] = wp_hash_password($c);
    }
    update_user_meta($user_id, 'sm_2fa_backup', $hashes);
    set_transient('sm_2fa_show_' . $user_id, $plain, 10 * MINUTE_IN_SECONDS);
    return $plain;
}

function sm_2fa_backup_left($user_id) { return count((array) get_user_meta($user_id, 'sm_2fa_backup', true)); }

/** otpauth:// URI for the QR code. */
function sm_2fa_uri($user, $secret) {
    $issuer = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES) ?: 'SuaraMaritim';
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $user->user_email) . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&digits=6&period=30';
}

/* -------------------------------------------------------------------------
 * Account forms (/akun/keamanan/)
 * ---------------------------------------------------------------------- */

add_filter('sm_flash_codes', function ($codes) {
    return $codes + array(
        '2fa-aktif' => 'Verifikasi dua langkah aktif. Simpan kode cadangan di bawah ini di tempat yang aman.',
        '2fa-mati' => 'Verifikasi dua langkah dinonaktifkan.',
        '2fa-kode' => 'Kode cadangan baru dibuat. Kode lama tidak berlaku lagi.',
        '2fa-wajib' => 'Admin mewajibkan verifikasi dua langkah untuk staf. Aktifkan di bawah ini untuk membuka menu redaksi.',
    );
});

function sm_post_2fa_start() {
    $uid = get_current_user_id();
    if (sm_2fa_enabled($uid)) return sm_notice('Verifikasi dua langkah sudah aktif.');
    update_user_meta($uid, 'sm_2fa_pending', sm_2fa_seal(sm_2fa_b32_encode(random_bytes(20))));
    wp_safe_redirect(sm_account_url('keamanan') . '#dua-langkah');
    exit;
}

function sm_post_2fa_cancel() {
    delete_user_meta(get_current_user_id(), 'sm_2fa_pending');
    wp_safe_redirect(sm_account_url('keamanan'));
    exit;
}

function sm_post_2fa_confirm() {
    $uid = get_current_user_id();
    $secret = sm_2fa_pending($uid);
    if ($secret === '') return sm_notice('Mulai ulang pengaturan verifikasi dua langkah.');
    if (!sm_limit_or_fail('2fa_confirm', 10, 10 * MINUTE_IN_SECONDS)) return;
    $step = sm_2fa_match($secret, sm_old('code'));
    if ($step === false) return sm_notice('Kode tidak cocok. Pastikan jam di ponsel Anda tepat, lalu masukkan kode terbaru dari aplikasi.');
    update_user_meta($uid, 'sm_2fa_secret', sm_2fa_seal($secret));
    update_user_meta($uid, 'sm_2fa_last', $step);
    delete_user_meta($uid, 'sm_2fa_pending');
    sm_2fa_new_backup_codes($uid);
    wp_safe_redirect(sm_account_url('keamanan', array('pesan' => '2fa-aktif')) . '#dua-langkah');
    exit;
}

function sm_post_2fa_disable() {
    $user = wp_get_current_user();
    if (!sm_limit_or_fail('2fa_disable', 10, 10 * MINUTE_IN_SECONDS)) return;
    if (!wp_check_password((string) wp_unslash($_POST['current_pwd'] ?? ''), $user->user_pass, $user->ID)) return sm_notice('Kata sandi salah.');
    if (!sm_2fa_verify($user->ID, sm_old('code'))) return sm_notice('Kode verifikasi salah.');
    if (sm_opt('sec_2fa_staff') && sm_is_staff()) return sm_notice('Admin mewajibkan verifikasi dua langkah untuk staf, jadi fitur ini tidak bisa dimatikan.');
    foreach (array('sm_2fa_secret', 'sm_2fa_backup', 'sm_2fa_last', 'sm_2fa_pending') as $k) delete_user_meta($user->ID, $k);
    wp_safe_redirect(sm_account_url('keamanan', array('pesan' => '2fa-mati')));
    exit;
}

function sm_post_2fa_codes() {
    $uid = get_current_user_id();
    if (!sm_limit_or_fail('2fa_codes', 10, 10 * MINUTE_IN_SECONDS)) return;
    if (!sm_2fa_verify($uid, sm_old('code'))) return sm_notice('Kode verifikasi salah.');
    sm_2fa_new_backup_codes($uid);
    wp_safe_redirect(sm_account_url('keamanan', array('pesan' => '2fa-kode')) . '#dua-langkah');
    exit;
}

/* -------------------------------------------------------------------------
 * Login: every entry point asks for the code
 * ---------------------------------------------------------------------- */

/**
 * After the password is accepted: users with 2FA need a valid code. wp-login.php sends it in the
 * same form (field below); /akun/masuk and the pop-up use a second step (sm_2fa_challenge()).
 */
add_filter('authenticate', function ($user) {
    if (!($user instanceof WP_User) || !sm_2fa_enabled($user->ID)) return $user;
    if (!empty($GLOBALS['sm_2fa_passed']) && (int) $GLOBALS['sm_2fa_passed'] === $user->ID) return $user;
    $code = isset($_POST['sm_otp']) ? sanitize_text_field(wp_unslash($_POST['sm_otp'])) : '';
    if ($code === '') {
        $err = new WP_Error('sm_2fa_required', '<strong>Verifikasi dua langkah:</strong> masukkan kode 6 digit dari aplikasi autentikator.');
        $err->add_data(array('user_id' => $user->ID));
        return $err;
    }
    if (!sm_2fa_verify($user->ID, $code)) return new WP_Error('sm_2fa_invalid', '<strong>Kode verifikasi salah.</strong> Masukkan kode terbaru dari aplikasi autentikator atau kode cadangan.');
    return $user;
}, 99);

add_action('login_form', function () {
    echo '<p><label for="sm_otp">Kode verifikasi dua langkah <small>(jika aktif)</small></label><input type="text" name="sm_otp" id="sm_otp" class="input" inputmode="numeric" autocomplete="one-time-code" size="20"></p>';
});

/** Password was right, code still needed: remember who is logging in for 5 minutes. Returns a token. */
function sm_2fa_challenge($user_id, $remember, $redirect = '') {
    $token = wp_generate_password(32, false, false);
    set_transient('sm_2fa_t_' . $token, array('uid' => (int) $user_id, 'remember' => (bool) $remember, 'redirect' => $redirect, 'tries' => 0), 5 * MINUTE_IN_SECONDS);
    return $token;
}

/** Second step: token + code → logged in. Returns WP_User or WP_Error. */
function sm_2fa_complete($token, $code) {
    $key = 'sm_2fa_t_' . preg_replace('/[^A-Za-z0-9]/', '', (string) $token);
    $t = get_transient($key);
    if (!$t) return new WP_Error('expired', 'Waktu verifikasi habis. Silakan masuk lagi.');
    if ($t['tries'] >= 5) { delete_transient($key); return new WP_Error('tries', 'Terlalu banyak kode salah. Silakan masuk lagi.'); }
    if (!sm_2fa_verify($t['uid'], $code)) {
        $t['tries']++;
        set_transient($key, $t, 5 * MINUTE_IN_SECONDS);
        do_action('wp_login_failed', get_userdata($t['uid'])->user_login, new WP_Error('sm_2fa_invalid'));
        return new WP_Error('code', 'Kode verifikasi salah. Masukkan kode terbaru dari aplikasi atau kode cadangan.');
    }
    delete_transient($key);
    $user = get_userdata($t['uid']);
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID, $t['remember'], is_ssl());
    do_action('wp_login', $user->user_login, $user);
    return $user;
}

/** Redirect target saved with a challenge token. */
function sm_2fa_token_redirect($token) {
    $t = get_transient('sm_2fa_t_' . preg_replace('/[^A-Za-z0-9]/', '', (string) $token));
    return $t ? (string) $t['redirect'] : '';
}

/* /akun/masuk second step */
function sm_post_login_2fa() {
    $token = sanitize_text_field(wp_unslash($_POST['token'] ?? ''));
    $redirect = sm_2fa_token_redirect($token);
    $r = sm_2fa_complete($token, sm_old('code'));
    if (is_wp_error($r)) {
        if (in_array($r->get_error_code(), array('expired', 'tries'), true)) return sm_notice($r->get_error_message());
        $GLOBALS['sm_2fa_token'] = $token;
        return sm_notice($r->get_error_message());
    }
    wp_safe_redirect(wp_validate_redirect($redirect, sm_account_url()));
    exit;
}

/** Token of the challenge shown on /akun/masuk (set by the login handlers). */
function sm_2fa_current_token() {
    return isset($GLOBALS['sm_2fa_token']) ? (string) $GLOBALS['sm_2fa_token'] : '';
}

/* -------------------------------------------------------------------------
 * Admin can require 2FA for staff
 * ---------------------------------------------------------------------- */

add_action('template_redirect', function () {
    if (!function_exists('sm_account_section') || !is_user_logged_in() || !sm_opt('sec_2fa_staff') || !sm_is_staff()) return;
    $s = sm_account_section();
    $sections = sm_account_sections();
    if (!isset($sections[$s]) || ($sections[$s]['for'] ?? 'all') !== 'staff') return;
    if (sm_2fa_enabled(get_current_user_id())) return;
    wp_safe_redirect(sm_account_url('keamanan', array('pesan' => '2fa-wajib')) . '#dua-langkah');
    exit;
}, 1);
