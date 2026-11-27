<?php
/**
 * Lokasi pembaca (kota, provinsi, negara) untuk statistik — dihitung di server sendiri.
 *
 * Sumber, berurutan:
 *  1. Header Cloudflare (CF-IPCity, CF-Region, CF-IPCountry) bila situs di belakang Cloudflare
 *     dan "Situs di belakang Cloudflare/proxy" diaktifkan di Keamanan.
 *  2. Database lokal DB-IP City Lite (CC BY 4.0, https://db-ip.com) di uploads/sm-geo/,
 *     diunduh dari /akun/pengaturan/ dan diperbarui otomatis tiap bulan.
 * Alamat IP tidak disimpan; hanya jumlah tayangan per kota yang dicatat.
 * Pembaca .mmdb: MaxMind DB Reader (Apache-2.0) di inc/vendor/maxmind-db/.
 */
if (!defined('ABSPATH')) exit;

function sm_geo_dir() {
    $u = wp_get_upload_dir();
    return trailingslashit($u['basedir']) . 'sm-geo';
}
function sm_geo_db_path() { return sm_geo_dir() . '/dbip-city-lite.mmdb'; }
function sm_geo_ready() { return file_exists(sm_geo_db_path()); }

/** English province names from the database → Indonesian. */
function sm_geo_province_id($name) {
    static $map = array(
        'Aceh' => 'Aceh', 'North Sumatra' => 'Sumatera Utara', 'West Sumatra' => 'Sumatera Barat', 'Riau' => 'Riau',
        'Riau Islands' => 'Kepulauan Riau', 'Jambi' => 'Jambi', 'South Sumatra' => 'Sumatera Selatan', 'Bangka-Belitung Islands' => 'Kepulauan Bangka Belitung',
        'Bangka–Belitung Islands' => 'Kepulauan Bangka Belitung', 'Bengkulu' => 'Bengkulu', 'Lampung' => 'Lampung', 'Jakarta' => 'DKI Jakarta',
        'West Java' => 'Jawa Barat', 'Banten' => 'Banten', 'Central Java' => 'Jawa Tengah', 'Yogyakarta' => 'DI Yogyakarta', 'Special Region of Yogyakarta' => 'DI Yogyakarta',
        'East Java' => 'Jawa Timur', 'Bali' => 'Bali', 'West Nusa Tenggara' => 'Nusa Tenggara Barat', 'East Nusa Tenggara' => 'Nusa Tenggara Timur',
        'West Kalimantan' => 'Kalimantan Barat', 'Central Kalimantan' => 'Kalimantan Tengah', 'South Kalimantan' => 'Kalimantan Selatan',
        'East Kalimantan' => 'Kalimantan Timur', 'North Kalimantan' => 'Kalimantan Utara', 'North Sulawesi' => 'Sulawesi Utara', 'Gorontalo' => 'Gorontalo',
        'Central Sulawesi' => 'Sulawesi Tengah', 'West Sulawesi' => 'Sulawesi Barat', 'South Sulawesi' => 'Sulawesi Selatan', 'Southeast Sulawesi' => 'Sulawesi Tenggara',
        'Maluku' => 'Maluku', 'North Maluku' => 'Maluku Utara', 'Papua' => 'Papua', 'West Papua' => 'Papua Barat', 'Southwest Papua' => 'Papua Barat Daya',
        'Central Papua' => 'Papua Tengah', 'Highland Papua' => 'Papua Pegunungan', 'South Papua' => 'Papua Selatan',
    );
    return $map[$name] ?? $name;
}

/** Lookup: array('city' => …, 'region' => …, 'country' => …) — empty strings when unknown. */
function sm_geo_lookup($ip) {
    $out = array('city' => '', 'region' => '', 'country' => '');
    // 1. Cloudflare (only when the proxy is trusted, otherwise these headers could be faked)
    if (sm_opt('sec_trust_proxy') && !empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
        $out['city'] = sanitize_text_field(wp_unslash($_SERVER['HTTP_CF_IPCITY'] ?? ''));
        $out['region'] = sm_geo_province_id(sanitize_text_field(wp_unslash($_SERVER['HTTP_CF_REGION'] ?? '')));
        $code = strtoupper(sanitize_key(wp_unslash($_SERVER['HTTP_CF_IPCOUNTRY'])));
        $out['country'] = $code === 'ID' ? 'Indonesia' : $code;
        if ($out['city'] !== '') return $out;
    }
    // 2. local database
    if (!$ip || !sm_geo_ready() || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return $out;
    static $reader = null;
    try {
        if ($reader === null) {
            foreach (array('Reader/Util', 'Reader/Decoder', 'Reader/InvalidDatabaseException', 'Reader/Metadata', 'Reader') as $f) require_once __DIR__ . '/vendor/maxmind-db/' . $f . '.php';
            $reader = new \MaxMind\Db\Reader(sm_geo_db_path());
        }
        $r = $reader->get($ip);
    } catch (\Throwable $e) {
        return $out;
    }
    if (!is_array($r)) return $out;
    $out['city'] = (string) ($r['city']['names']['en'] ?? '');
    $out['region'] = sm_geo_province_id((string) ($r['subdivisions'][0]['names']['en'] ?? ''));
    $out['country'] = (string) ($r['country']['names']['en'] ?? '');
    return $out;
}

/**
 * Download (or refresh) DB-IP City Lite for this month (falls back to last month).
 * Returns true or WP_Error. ~60 MB download, ~130 MB on disk.
 */
function sm_geo_download() {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    @set_time_limit(600);
    wp_mkdir_p(sm_geo_dir());
    // never served to the public
    @file_put_contents(sm_geo_dir() . '/.htaccess', "Require all denied\nDeny from all\n");
    @file_put_contents(sm_geo_dir() . '/index.php', "<?php // Silence is golden.\n");
    $tmp = null;
    foreach (array(wp_date('Y-m'), wp_date('Y-m', strtotime('first day of last month'))) as $month) {
        $tmp = download_url('https://download.db-ip.com/free/dbip-city-lite-' . $month . '.mmdb.gz', 600);
        if (!is_wp_error($tmp)) break;
    }
    if (is_wp_error($tmp)) return $tmp;
    $in = gzopen($tmp, 'rb');
    $part = sm_geo_db_path() . '.part';
    $out = fopen($part, 'wb');
    if (!$in || !$out) { @unlink($tmp); return new WP_Error('io', 'Tidak bisa menulis database lokasi.'); }
    while (!gzeof($in)) fwrite($out, gzread($in, 1 << 20));
    gzclose($in);
    fclose($out);
    @unlink($tmp);
    if (filesize($part) < 10 * MB_IN_BYTES) { @unlink($part); return new WP_Error('size', 'File database lokasi tidak lengkap.'); }
    @unlink(sm_geo_db_path());
    rename($part, sm_geo_db_path());
    update_option('sm_geo_updated', time(), false);
    return true;
}

/* Monthly refresh (DB-IP publishes a new edition each month). */
add_action('init', function () {
    if (sm_geo_ready() && !wp_next_scheduled('sm_geo_refresh')) wp_schedule_event(time() + DAY_IN_SECONDS, 'sm_monthly', 'sm_geo_refresh');
});
add_filter('cron_schedules', function ($s) {
    $s['sm_monthly'] = array('interval' => 30 * DAY_IN_SECONDS, 'display' => 'Sebulan sekali');
    return $s;
});
add_action('sm_geo_refresh', 'sm_geo_download');

/* Pengaturan (Admin) button */
add_filter('sm_flash_codes', function ($codes) {
    return $codes + array('geo' => 'Database lokasi pembaca sudah diperbarui. Kota pembaca kini tercatat di statistik.');
});
function sm_post_geo_download() {
    if (!current_user_can('manage_options')) return sm_notice('Hanya Admin yang dapat mengunduh database lokasi.');
    $r = sm_geo_download();
    if (is_wp_error($r)) return sm_notice('Gagal mengunduh database lokasi: ' . $r->get_error_message());
    wp_safe_redirect(sm_account_url('pengaturan', array('pesan' => 'geo')) . '#geo');
    exit;
}
