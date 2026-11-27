<?php
/**
 * Live market data for the markets banner.
 *
 * Source: Yahoo Finance "spark" endpoint (free, no API key, max 20 symbols per request).
 * Prices for Indonesian stocks/indices are delayed by the exchange feed (± 10–15 minutes).
 *
 * Flow:
 *  - The server caches quotes for 60 seconds (transient) and keeps the last good copy as a fallback.
 *  - The page renders from cache instantly; the browser then polls `admin-ajax.php?action=suaramaritim_markets`
 *    every 60 seconds and updates the numbers in place.
 *  - A short lock prevents many visitors from refreshing the same data at the same time.
 */
if (!defined('ABSPATH')) exit;

const SUARAMARITIM_MKT_TTL = 60;

function suaramaritim_market_default_symbols() {
    return implode("\n", array(
        'Indonesia|IHSG|^JKSE',
        'Indonesia|LQ45|^JKLQ45',
        'Indonesia|JII|^JKII',
        'Indonesia|USD/IDR|IDR=X',
        'Saham Maritim|SMDR|SMDR.JK',
        'Saham Maritim|TMAS|TMAS.JK',
        'Saham Maritim|PSSI|PSSI.JK',
        'Saham Maritim|ELPI|ELPI.JK',
        'Global|Dow Jones|^DJI',
        'Global|Nikkei 225|^N225',
        'Global|Straits Times|^STI',
        'Global|Hang Seng|^HSI',
        'Komoditas|Brent|BZ=F',
        'Komoditas|WTI|CL=F',
        'Komoditas|Emas|GC=F',
        'Komoditas|Gas Alam|NG=F',
        'Mata Uang|USD/IDR|IDR=X',
        'Mata Uang|SGD/IDR|SGDIDR=X',
        'Mata Uang|EUR/IDR|EURIDR=X',
        'Mata Uang|CNY/IDR|CNYIDR=X',
    ));
}

/** Parsed config: [ ['group','name','symbol'], ... ] */
function suaramaritim_market_config() {
    $raw = get_theme_mod('suaramaritim_market_symbols', suaramaritim_market_default_symbols());
    $rows = array();
    foreach (preg_split('/\r\n|\r|\n/', (string) $raw) as $line) {
        $p = array_map('trim', explode('|', $line));
        if (count($p) < 3 || $p[1] === '' || $p[2] === '') continue;
        $rows[] = array('group' => $p[0], 'name' => $p[1], 'symbol' => strtoupper($p[2]));
    }
    return $rows;
}

function suaramaritim_market_cache_key() {
    return 'sm_mkt_' . md5(wp_json_encode(suaramaritim_market_config()));
}

/** Indonesian number format: 18.131 / 5.241,59 */
function suaramaritim_market_format($value, $symbol) {
    $is_fx = substr($symbol, -2) === '=X';
    $decimals = ($is_fx && abs($value) >= 1000) || (substr($symbol, -3) === '.JK') ? 0 : 2;
    return number_format((float) $value, $decimals, ',', '.');
}

/** Fetches quotes for all configured symbols. Returns [symbol => quote] or null on failure. */
function suaramaritim_market_fetch() {
    $symbols = array_values(array_unique(wp_list_pluck(suaramaritim_market_config(), 'symbol')));
    if (!$symbols) return null;

    $quotes = array();
    foreach (array_chunk($symbols, 20) as $chunk) {
        $url = 'https://query1.finance.yahoo.com/v8/finance/spark?' . http_build_query(array(
            'symbols' => implode(',', $chunk),
            'range' => '1d',
            'interval' => '15m',
        ));
        $res = wp_remote_get($url, array(
            'timeout' => 6,
            'user-agent' => 'Mozilla/5.0 (compatible; SuaraMaritimTheme/1.0)',
            'headers' => array('Accept' => 'application/json'),
        ));
        if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) continue;
        $data = json_decode(wp_remote_retrieve_body($res), true);
        if (!is_array($data)) continue;

        foreach ($data as $symbol => $d) {
            if (!isset($d['fulldayPrice']) || !is_numeric($d['fulldayPrice'])) continue;
            $ts = !empty($d['timestamp']) ? (int) end($d['timestamp']) : 0;
            // Skip symbols whose feed has gone stale (no trade for more than 7 days).
            if ($ts && $ts < time() - 7 * DAY_IN_SECONDS) continue;
            $price = (float) $d['fulldayPrice'];
            $pct = isset($d['fulldayChangePercent']) ? (float) $d['fulldayChangePercent'] : 0.0;
            $quotes[$symbol] = array(
                'price' => $price,
                'pct' => round($pct, 2),
                'ts' => $ts,
                'price_fmt' => suaramaritim_market_format($price, $symbol),
                'pct_fmt' => ($pct >= 0 ? '+' : '') . number_format($pct, 2, ',', '.') . '%',
                'down' => $pct < 0,
            );
        }
    }
    return $quotes ?: null;
}

/**
 * Returns ['quotes' => [...], 'updated' => unix time].
 * $allow_fetch: refresh from the network when the cache is stale (AJAX polling does this;
 * page renders only fetch when there is no copy at all, so they never wait on Yahoo).
 */
function suaramaritim_market_data($allow_fetch = false) {
    $key = suaramaritim_market_cache_key();
    $fresh = get_transient($key);
    if ($fresh !== false) return $fresh;

    $stale = get_option($key . '_stale');
    if ($stale && !$allow_fetch) return $stale;

    // Only one request refreshes at a time; others get the last good copy.
    if ($stale && get_transient($key . '_lock')) return $stale;
    set_transient($key . '_lock', 1, 15);

    $quotes = suaramaritim_market_fetch();
    delete_transient($key . '_lock');
    if (!$quotes) return $stale ?: array('quotes' => array(), 'updated' => 0);

    $data = array('quotes' => $quotes, 'updated' => time());
    set_transient($key, $data, SUARAMARITIM_MKT_TTL);
    update_option($key . '_stale', $data, false);
    return $data;
}

/** Grouped rows for rendering: [group => [ [name, symbol, quote], ... ]] — symbols without data are left out. */
function suaramaritim_market_groups($data = null) {
    $data = $data ?: suaramaritim_market_data();
    $groups = array();
    foreach (suaramaritim_market_config() as $row) {
        if (empty($data['quotes'][$row['symbol']])) continue;
        $groups[$row['group']][] = $row + array('quote' => $data['quotes'][$row['symbol']]);
    }
    return $groups;
}

/** "Diperbarui 16:05 WIB" in the site time zone */
function suaramaritim_market_updated_label($ts) {
    if (!$ts) return '';
    $tz = wp_timezone();
    // Sites left on the WordPress default (UTC) are shown in Jakarta time.
    if ($tz->getOffset(new DateTime('now', $tz)) === 0) $tz = new DateTimeZone('Asia/Jakarta');
    $abbr = array('Asia/Jakarta' => 'WIB', 'Asia/Pontianak' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT');
    $label = $abbr[$tz->getName()] ?? wp_date('T', $ts, $tz);
    return 'Diperbarui ' . wp_date('H:i', $ts, $tz) . ' ' . $label;
}

/* ---------- AJAX endpoint polled by the browser ---------- */

function suaramaritim_ajax_markets() {
    $data = suaramaritim_market_data(true);
    $out = array();
    foreach ($data['quotes'] as $symbol => $q) {
        $out[$symbol] = array('price' => $q['price_fmt'], 'pct' => $q['pct_fmt'], 'down' => $q['down']);
    }
    nocache_headers();
    wp_send_json_success(array(
        'quotes' => $out,
        'updated' => suaramaritim_market_updated_label($data['updated']),
        'interval' => SUARAMARITIM_MKT_TTL,
    ));
}
add_action('wp_ajax_suaramaritim_markets', 'suaramaritim_ajax_markets');
add_action('wp_ajax_nopriv_suaramaritim_markets', 'suaramaritim_ajax_markets');

