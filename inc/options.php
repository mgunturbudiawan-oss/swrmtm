<?php
/**
 * Theme settings: one Customizer panel ("Pengaturan Tema") with every option, ad slots,
 * widget areas, header/footer code and an admin page with shortcuts.
 *
 * Read an option anywhere with sm_opt('key'). Theme mods are stored as "suaramaritim_{key}",
 * so settings saved by earlier versions of the theme keep working.
 */
if (!defined('ABSPATH')) exit;

/* =========================================================================
 * Ad slots
 * ========================================================================= */

function suaramaritim_ad_slots() {
    return array(
        'header' => array('Header (di bawah menu, semua halaman)', '970×90 / 728×90 / responsif'),
        'home_top' => array('Beranda: di bawah headline', '970×250 / 728×90 / responsif'),
        'home_infeed' => array('Beranda: di sela Berita Terkini', '728×90 / 300×250 / in-feed'),
        'sidebar_top' => array('Sidebar: paling atas', '300×250 / 300×600'),
        'sidebar_bottom' => array('Sidebar: paling bawah', '300×250 / 300×600'),
        'article_top' => array('Artikel: di atas isi berita', '728×90 / responsif'),
        'article_middle' => array('Artikel: di tengah isi berita', '336×280 / 300×250 / in-article'),
        'article_bottom' => array('Artikel: di akhir isi berita', '728×90 / responsif'),
        'archive_infeed' => array('Kategori & Pencarian: di sela daftar', '728×90 / in-feed'),
        'footer_top' => array('Di atas footer (semua halaman)', '970×90 / 728×90 / responsif'),
        'mobile_sticky' => array('HP: menempel di bawah layar', '320×50 / 320×100'),
    );
}

/* =========================================================================
 * All options: section => [ key => [label, type, default, extra] ]
 * type: text | textarea | number | url | checkbox | select | category | color | image | code
 * (category = dropdown of this site's categories, stored as slug; extra 'aggregator' => true adds the external-aggregation choice)
 * ========================================================================= */

function suaramaritim_option_sections() {
    return array(
        'umum' => 'Umum & Identitas',
        'header' => 'Header & Menu',
        'warna' => 'Warna',
        'beranda' => 'Beranda',
        'pasar' => 'Data Pasar',
        'agregasi' => 'Agregasi Berita',
        'artikel' => 'Halaman Artikel',
        'arsip' => 'Kategori & Arsip',
        'iklan' => 'Iklan (Advertisement)',
        'sosial' => 'Media Sosial',
        'footer' => 'Footer',
        'perusahaan' => 'Perusahaan & Redaksi',
        'seo' => 'SEO & Google News',
        'performa' => 'Tampilan & Performa',
        'kode' => 'Kode Tambahan (Analytics dll)',
        'keamanan' => 'Keamanan',
        'anggota' => 'Anggota & Langganan',
    );
}

function suaramaritim_option_fields() {
    static $fields = null;
    if ($fields !== null) return $fields;

    $fields = array(
        'umum' => array(
            'logo_desktop' => array('Logo versi TERANG/putih — untuk latar navy (footer & menu layar penuh), PNG/SVG transparan', 'image', ''),
            'logo_desktop_height' => array('Tinggi logo di header desktop (px, tinggi gambar yang terlihat)', 'number', 18, array('min' => 16, 'max' => 80)),
            'logo_mobile' => array('Logo versi GELAP/berwarna — untuk header putih (desktop & HP), PNG/SVG transparan', 'image', ''),
            'logo_mobile_height' => array('Tinggi logo di header HP (px, tinggi gambar yang terlihat)', 'number', 20, array('min' => 16, 'max' => 64)),
            'logo_footer' => array('Logo Footer (opsional — kosong = pakai logo versi terang)', 'image', ''),
            'tagline' => array('Tagline (jika Tagline WordPress kosong)', 'text', 'Berita Laut dan Kepulauan'),
            'live_url' => array('URL siaran Live / Livestream', 'url', '#'),
        ),
        'header' => array(
            'header_show_search' => array('Tampilkan kotak pencarian', 'checkbox', true),
            'search_placeholder' => array('Teks di kotak pencarian', 'text', 'Cari kutipan, berita & video'),
            'search_suggest' => array('Desktop: saat kotak pencarian diklik, buramkan halaman & tampilkan hashtag populer', 'checkbox', true),
            'search_trending_count' => array('Jumlah hashtag populer', 'number', 10, array('min' => 3, 'max' => 20)),
            'search_trending' => array('Hashtag populer manual (pisahkan dengan koma; kosong = otomatis dari tag berita 30 hari terakhir)', 'textarea', ''),
            'search_trending_exclude' => array('Sembunyikan tag ini dari hashtag populer (pisahkan dengan koma)', 'text', ''),
            'header_show_signup' => array('Tampilkan tombol Daftar', 'checkbox', true),
            'signup_label' => array('Teks tombol Daftar', 'text', 'Daftar'),
            'signup_url' => array('Link tombol Daftar (kosong = halaman daftar WordPress)', 'url', ''),
            'header_show_login' => array('Tampilkan tombol Masuk', 'checkbox', true),
            'login_label' => array('Teks tombol Masuk', 'text', 'Masuk'),
            'show_mobile_nav' => array('HP: tampilkan strip menu geser di bawah header', 'checkbox', true),
            'show_ticker' => array('Tampilkan strip Breaking News', 'checkbox', false),
            'ticker_text' => array('Teks Breaking News (opsional, ditambah judul berita terbaru)', 'text', ''),
        ),
        'warna' => array(), // filled from suaramaritim_color_defaults()
        'beranda' => array(
            'home_headline_label' => array('Label di atas headline', 'text', 'Headline'),
            'home_popular_show' => array('Tampilkan Terpopuler', 'checkbox', true),
            'home_popular_title' => array('Judul Terpopuler', 'text', 'Terpopuler'),
            'home_popular_count' => array('Jumlah Terpopuler', 'number', 5, array('min' => 3, 'max' => 10)),
            'home_top_show' => array('Tampilkan Top Stories', 'checkbox', true),
            'home_top_title' => array('Judul Top Stories', 'text', 'Top Stories'),
            'home_latest_title' => array('Judul Berita Terkini', 'text', 'Berita Terkini'),
            'home_latest_count' => array('Jumlah Berita Terkini (awal)', 'number', 10, array('min' => 4, 'max' => 30)),
            'home_loadmore_show' => array('Tampilkan tombol Muat Lebih Banyak', 'checkbox', true),
            'home_loadmore_label' => array('Teks tombol Muat Lebih Banyak', 'text', 'Muat Lebih Banyak'),
            'home_tv_show' => array('Aktifkan blok Infografis (di sela Berita Terkini)', 'checkbox', true),
            'home_tv_title' => array('Judul blok Infografis', 'text', 'Infografis'),
            'home_tv_cat' => array('Isi blok Infografis dari kategori', 'category', 'infografis'),
            'home_tv_after' => array('Blok Infografis muncul setelah berita ke-', 'number', 4, array('min' => 1, 'max' => 30)),
            'home_agg_show' => array('Aktifkan blok Agregasi (di sela Berita Terkini)', 'checkbox', true),
            'home_agg_source' => array('Isi blok Agregasi', 'category', 'agregasi', array('aggregator' => true, 'description' => 'Pilih "Agregasi dari situs luar" untuk berita dari situs sumber (atur alamatnya di bagian Agregasi Berita), atau pilih salah satu kategori situs ini.')),
            'home_agg_title' => array('Judul blok Agregasi (kosong = otomatis: nama situs sumber atau nama kategori)', 'text', ''),
            'home_agg_after' => array('Blok Agregasi muncul setelah berita ke-', 'number', 7, array('min' => 1, 'max' => 30)),
            'home_foto_show' => array('Aktifkan blok Berita Foto (di sela Berita Terkini)', 'checkbox', true),
            'home_foto_title' => array('Judul blok Berita Foto', 'text', 'Berita Foto'),
            'home_foto_cat' => array('Isi blok Berita Foto dari kategori (juga dipakai untuk tampilan galeri foto di halaman kategori & artikel)', 'category', 'berita-foto'),
            'home_foto_after' => array('Blok Berita Foto muncul setelah berita ke-', 'number', 5, array('min' => 1, 'max' => 30)),
            'home_market_show' => array('Sidebar: tampilkan Berita Pasar', 'checkbox', true),
            'home_market_title' => array('Judul Berita Pasar', 'text', 'Berita Pasar'),
            'home_market_cat' => array('Slug kategori Berita Pasar', 'text', 'pasar'),
            'home_market_count' => array('Jumlah Berita Pasar', 'number', 5, array('min' => 2, 'max' => 10)),
            'home_opinion_show' => array('Sidebar: tampilkan Opini', 'checkbox', true),
            'home_opinion_title' => array('Judul Opini', 'text', 'Opini'),
            'home_opinion_cat' => array('Slug kategori Opini', 'text', 'opini'),
            'home_opinion_count' => array('Jumlah Opini', 'number', 4, array('min' => 2, 'max' => 8)),
            'newsletter_show' => array('Sidebar: tampilkan kotak Newsletter', 'checkbox', true),
            'newsletter_title' => array('Judul Newsletter', 'text', 'The Daily Brief'),
            'newsletter_text' => array('Teks Newsletter', 'textarea', 'Ringkasan berita maritim & pasar setiap pagi.'),
            'newsletter_button' => array('Teks tombol Newsletter', 'text', 'Langganan'),
            'newsletter_action' => array('URL form Newsletter (Mailchimp, dll — kosong = belum aktif)', 'url', ''),
            'newsletter_field' => array('Nama kolom email di form Newsletter', 'text', 'EMAIL'),
        ),
        'pasar' => array(
            'show_markets' => array('Tampilkan strip Data Pasar di beranda', 'checkbox', true),
            'market_symbols' => array('Daftar simbol (satu per baris: Grup|Nama|Simbol Yahoo Finance)', 'textarea', function_exists('suaramaritim_market_default_symbols') ? suaramaritim_market_default_symbols() : ''),
            'market_note_show' => array('Tampilkan catatan sumber data', 'checkbox', true),
            'market_note' => array('Catatan sumber data', 'text', 'Sumber: Yahoo Finance. Data bursa dapat tertunda ±15 menit.'),
        ),
        'agregasi' => array(
            'agg_enabled' => array('Tampilkan agregasi berita', 'checkbox', true),
            'agg_url' => array('Alamat situs sumber (WordPress)', 'url', 'https://www.deliknews.com'),
            'agg_label' => array('Nama sumber', 'text', 'Deliknews.com'),
            'agg_count' => array('Jumlah berita (3–12)', 'number', 6, array('min' => 3, 'max' => 12)),
        ),
        'artikel' => array(
            'single_breadcrumb' => array('Tampilkan breadcrumb', 'checkbox', true),
            'single_tags_show' => array('Tampilkan tag', 'checkbox', true),
            'bacajuga_show' => array('Tampilkan kotak Baca Juga di tengah berita', 'checkbox', true),
            'bacajuga_title' => array('Judul Baca Juga', 'text', 'Baca Juga'),
            'bacajuga_count' => array('Jumlah Baca Juga', 'number', 3, array('min' => 1, 'max' => 5)),
            'share_show' => array('Tampilkan tombol Bagikan', 'checkbox', true),
            'share_label' => array('Teks Bagikan', 'text', 'Bagikan'),
            'share_facebook' => array('Bagikan: Facebook', 'checkbox', true),
            'share_x' => array('Bagikan: X', 'checkbox', true),
            'share_whatsapp' => array('Bagikan: WhatsApp', 'checkbox', true),
            'share_telegram' => array('Bagikan: Telegram', 'checkbox', true),
            'share_linkedin' => array('Bagikan: LinkedIn', 'checkbox', true),
            'share_copy' => array('Bagikan: Salin Link', 'checkbox', true),
            'single_comments_show' => array('Tampilkan kolom komentar', 'checkbox', true),
            'related_show' => array('Tampilkan Berita Terkait', 'checkbox', true),
            'related_title' => array('Judul Berita Terkait', 'text', 'Berita Terkait'),
            'related_count' => array('Jumlah Berita Terkait', 'number', 5, array('min' => 2, 'max' => 10)),
        ),
        'arsip' => array(
            'archive_lead_show' => array('Tampilkan berita utama besar di halaman pertama', 'checkbox', true),
            'archive_breadcrumb' => array('Tampilkan breadcrumb', 'checkbox', true),
        ),
        'iklan' => array(
            'ad_label' => array('Label kecil di atas iklan (kosong = tanpa label)', 'text', 'Advertisement'),
            'ad_home_infeed_after' => array('Iklan Beranda di sela berita: setelah berita ke-', 'number', 2, array('min' => 1, 'max' => 30)),
            'ad_archive_infeed_after' => array('Iklan Kategori di sela daftar: setelah berita ke-', 'number', 4, array('min' => 1, 'max' => 30)),
            'ad_article_middle_after' => array('Iklan tengah artikel: setelah paragraf ke-', 'number', 4, array('min' => 1, 'max' => 30)),
        ),
        'sosial' => array(
            'facebook' => array('Facebook URL', 'url', '#'),
            'twitter' => array('X / Twitter URL', 'url', '#'),
            'instagram' => array('Instagram URL', 'url', '#'),
            'youtube' => array('YouTube URL', 'url', '#'),
            'tiktok' => array('TikTok URL', 'url', '#'),
        ),
        'footer' => array(
            'footer_about' => array('Deskripsi singkat di footer', 'textarea', 'SuaraMaritim menyajikan informasi terpercaya seputar pelayaran, perikanan, ekonomi biru, kepulauan, dan kehidupan pesisir Indonesia.'),
            'footer_show_social' => array('Tampilkan ikon media sosial', 'checkbox', true),
            'footer_col1_title' => array('Judul kolom menu 1', 'text', 'Tentang Kami'),
            'footer_col2_title' => array('Judul kolom menu 2', 'text', 'Bantuan'),
            'copyright' => array('Teks copyright', 'text', 'SuaraMaritim. Hak cipta dilindungi.'),
            'footer_backtotop' => array('Tampilkan tombol Ke atas', 'checkbox', true),
        ),
        'perusahaan' => array(
            'company_media' => array('Nama media (kosong = nama situs)', 'text', ''),
            'company_name' => array('Nama perusahaan pers (mis. PT ...)', 'text', ''),
            'company_legal' => array('Badan hukum / nomor pengesahan (AHU) / status verifikasi Dewan Pers', 'textarea', ''),
            'company_address' => array('Alamat redaksi', 'textarea', ''),
            'company_email' => array('Email umum (tujuan formulir Kontak)', 'text', ''),
            'company_email_redaksi' => array('Email redaksi (tujuan formulir Kirim Informasi)', 'text', ''),
            'company_email_iklan' => array('Email iklan & kerja sama (tujuan formulir Beriklan)', 'text', ''),
            'company_phone' => array('Telepon kantor', 'text', ''),
            'company_whatsapp' => array('Nomor WhatsApp (mis. 0812xxxx)', 'text', ''),
            'company_hours' => array('Jam layanan', 'text', 'Senin–Jumat, 09.00–17.00 WIB'),
            'company_redaksi' => array('Susunan redaksi — satu jabatan per baris, format "Jabatan: Nama, Nama"', 'textarea', "Pemimpin Umum: \nPemimpin Redaksi: \nRedaktur Pelaksana: \nRedaktur: \nReporter: \nFotografer & Video: \nSekretaris Redaksi: \nIklan & Kerja Sama: \nTeknologi Informasi: "),
        ),
        'seo' => array(
            'seo_enable' => array('Aktifkan SEO bawaan tema (meta, Open Graph, schema). Otomatis nonaktif bila ada plugin SEO.', 'checkbox', true),
            'seo_default_image' => array('Gambar bawaan untuk share (jika berita tanpa gambar), min. 1200×630', 'image', ''),
            'seo_twitter_site' => array('Akun X situs (contoh: @deliknews)', 'text', ''),
            'sitemap_enable' => array('Aktifkan sitemap tema (/sitemap.xml & /sitemap-news.xml). Matikan jika memakai sitemap dari plugin SEO.', 'checkbox', true),
            'news_publication_name' => array('Nama publikasi di Google News (kosong = nama situs)', 'text', ''),
            'seo_google_verify' => array('Kode verifikasi Google Search Console (isi kodenya saja, contoh: 2yaVmh...SJRdWI — tanpa tag <meta>)', 'text', ''),
        ),
        'performa' => array(
            'skeleton_first_load' => array('Skeleton loading saat pertama kali membuka web', 'checkbox', true),
            'skeleton_min_ms' => array('Lama minimal skeleton (milidetik)', 'number', 600, array('min' => 0, 'max' => 3000, 'step' => 100)),
            'sticky_sidebar' => array('Sidebar sticky saat di-scroll (desktop)', 'checkbox', true),
            'spa_navigation' => array('Navigasi instan tanpa reload (seperti aplikasi): halaman berganti tanpa memuat ulang, dengan prefetch saat link disorot', 'checkbox', true),
            'webp_convert' => array('Simpan semua foto yang diunggah dalam format WebP (lebih ringan, butuh GD/Imagick di server)', 'checkbox', true),
            'webp_quality' => array('Kualitas WebP (50–95)', 'number', 82, array('min' => 50, 'max' => 95)),
        ),
        'keamanan' => array(
            'sec_headers' => array('Kirim header keamanan (anti clickjacking, MIME sniffing, dll)', 'checkbox', true),
            'sec_hsts' => array('HSTS: paksa HTTPS selama 1 tahun (aktifkan HANYA jika seluruh situs & subdomain sudah HTTPS)', 'checkbox', false),
            'sec_xmlrpc_off' => array('Matikan XML-RPC & pingback (sumber umum serangan brute force & DDoS)', 'checkbox', true),
            'sec_login_limit' => array('Batasi percobaan login: kunci 15 menit setelah 5 kali gagal', 'checkbox', true),
            'sec_rate_limit' => array('Batasi permintaan berat per IP (pencarian 30/menit, data pasar & muat berita, sitemap)', 'checkbox', true),
            'sec_trust_proxy' => array('Situs di belakang Cloudflare/proxy (baca IP asli pengunjung dari header proxy)', 'checkbox', false),
            'sec_block_user_enum' => array('Sembunyikan nama pengguna (blokir ?author=, arsip penulis, dan REST users untuk publik)', 'checkbox', true),
            'sec_hide_version' => array('Sembunyikan versi WordPress', 'checkbox', true),
            'sec_disable_editor' => array('Nonaktifkan editor kode tema & plugin di wp-admin', 'checkbox', true),
            'sec_2fa_staff' => array('Wajibkan verifikasi dua langkah (2FA) untuk semua staf (Penulis, Editor, Admin)', 'checkbox', false),
            'sec_comment_honeypot' => array('Perangkap spam di form komentar (honeypot)', 'checkbox', true),
        ),
        'anggota' => array(
            'member_enable' => array('Aktifkan area anggota (/akun/): daftar, masuk, profil, feed, tersimpan, langganan', 'checkbox', true),
            'member_registration' => array('Izinkan pendaftaran anggota baru', 'checkbox', true),
            'member_terms_url' => array('URL halaman Syarat & Ketentuan (untuk form daftar)', 'url', ''),
            'digest_hour' => array('Jam pengiriman ringkasan harian (WIB, 0-23)', 'number', 6, array('min' => 0, 'max' => 23)),
            'email_from_name' => array('Nama pengirim email (kosong = nama situs)', 'text', ''),
            'email_from_address' => array('Alamat pengirim email (mis. redaksi@domain.com; kosong = bawaan WordPress)', 'text', ''),
        ),
        'kode' => array(
            'code_head' => array('Kode di dalam <head> (Google Analytics, verifikasi Search Console, AdSense auto ads, dll)', 'code', ''),
            'code_footer' => array('Kode sebelum </body> (chat widget, pixel, dll)', 'code', ''),
        ),
    );

    foreach (suaramaritim_color_defaults() as $id => $c) {
        $fields['warna'][substr($id, strlen('suaramaritim_'))] = array($c['label'], 'color', $c['default']);
    }
    foreach (suaramaritim_ad_slots() as $slot => $info) {
        $fields['iklan']['ad_' . $slot . '_enable'] = array('Aktifkan: ' . $info[0], 'checkbox', false);
        $fields['iklan']['ad_' . $slot . '_code'] = array('Kode iklan — ' . $info[0], 'code', '', array('description' => 'Ukuran disarankan: ' . $info[1] . '. Bisa juga diisi lewat Widget "Iklan: ' . $info[0] . '".'));
        $fields['iklan']['ad_' . $slot . '_device'] = array('Tampil di — ' . $info[0], 'select', 'all', array('choices' => array('all' => 'Desktop & HP', 'desktop' => 'Desktop saja', 'mobile' => 'HP saja')));
        $fields['iklan']['ad_' . $slot . '_image'] = array('Gambar banner — ' . $info[0] . ' (kosong = pakai kode iklan)', 'image', '', array('description' => 'Unggah banner lebih mudah lewat /akun/iklan/: gambar dipotong otomatis sesuai ukuran slot.'));
        $fields['iklan']['ad_' . $slot . '_link'] = array('Tautan banner — ' . $info[0], 'url', '');
    }
    return $fields;
}

/** Default value for one option key. */
function suaramaritim_option_default($key) {
    foreach (suaramaritim_option_fields() as $fields) {
        if (isset($fields[$key])) return $fields[$key][2];
    }
    return null;
}

/** Read an option: sm_opt('home_tv_title'). */
function sm_opt($key) {
    return get_theme_mod('suaramaritim_' . $key, suaramaritim_option_default($key));
}

/** Ad / tracking code: kept as-is for admins who may post unfiltered HTML, filtered otherwise. */
function suaramaritim_sanitize_code($value) {
    return current_user_can('unfiltered_html') ? (string) $value : wp_kses_post($value);
}

/* =========================================================================
 * Customizer registration
 * ========================================================================= */

add_action('customize_register', function ($wp_customize) {
    $wp_customize->add_panel('suaramaritim_panel', array(
        'title' => 'Pengaturan Tema',
        'description' => 'Semua pengaturan tampilan, konten beranda, iklan, SEO, dan kode tambahan.',
        'priority' => 1,
    ));

    $priority = 10;
    foreach (suaramaritim_option_sections() as $section => $title) {
        $wp_customize->add_section('suaramaritim_sec_' . $section, array('title' => $title, 'panel' => 'suaramaritim_panel', 'priority' => $priority += 5));
    }
    // Logo & site icon live in WordPress' own "Site Identity" section; surface it inside the panel too.
    if ($wp_customize->get_section('title_tagline')) $wp_customize->get_section('title_tagline')->panel = 'suaramaritim_panel';

    foreach (suaramaritim_option_fields() as $section => $fields) {
        foreach ($fields as $key => $f) {
            list($label, $type, $default) = $f;
            $extra = isset($f[3]) ? $f[3] : array();
            $id = 'suaramaritim_' . $key;
            $sanitize = array(
                'text' => 'sanitize_text_field', 'textarea' => 'sanitize_textarea_field', 'number' => 'absint',
                'url' => 'esc_url_raw', 'checkbox' => 'rest_sanitize_boolean', 'select' => 'sanitize_key', 'category' => 'sanitize_title',
                'color' => 'sanitize_hex_color', 'image' => 'esc_url_raw', 'code' => 'suaramaritim_sanitize_code',
            )[$type];
            $wp_customize->add_setting($id, array('default' => $default, 'sanitize_callback' => $sanitize, 'transport' => 'refresh'));

            $args = array('label' => $label, 'section' => 'suaramaritim_sec_' . $section, 'settings' => $id);
            if (!empty($extra['description'])) $args['description'] = $extra['description'];

            if ($type === 'color') {
                $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, $id, $args));
            } elseif ($type === 'image') {
                $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, $id, $args));
            } elseif ($type === 'code') {
                $wp_customize->add_control(new WP_Customize_Code_Editor_Control($wp_customize, $id, $args + array('code_type' => 'text/html')));
            } elseif ($type === 'category') {
                $choices = !empty($extra['aggregator']) ? array('agregasi' => 'Agregasi dari situs luar (' . suaramaritim_agg_settings()['label'] . ')') : array();
                foreach (get_categories(array('hide_empty' => false, 'orderby' => 'name')) as $c) {
                    if ($c->slug === 'uncategorized') continue;
                    $choices[$c->slug] = ($c->parent ? '— ' : '') . $c->name . ' (' . (int) $c->count . ' berita)';
                }
                if ($default && !isset($choices[$default])) $choices = array($default => $default . ' (belum ada)') + $choices;
                $wp_customize->add_control($id, $args + array('type' => 'select', 'choices' => $choices));
            } else {
                $args['type'] = $type;
                if ($type === 'select') $args['choices'] = $extra['choices'];
                if ($type === 'number') $args['input_attrs'] = array_intersect_key($extra, array_flip(array('min', 'max', 'step')));
                $wp_customize->add_control($id, $args);
            }
        }
    }
}, 20); // after WordPress core so its "Site Identity" section exists

/* =========================================================================
 * Widget areas
 * ========================================================================= */

add_action('widgets_init', function () {
    $box = array(
        'before_widget' => '<section id="%1$s" class="sidebar-box widget %2$s">',
        'after_widget' => '</section>',
        'before_title' => '<div class="side-head"><span class="bar"></span><h2>',
        'after_title' => '</h2></div>',
    );
    register_sidebar(array('name' => 'Sidebar Beranda', 'id' => 'sidebar-home', 'description' => 'Tampil di sidebar beranda, di bawah Newsletter.') + $box);
    register_sidebar(array('name' => 'Sidebar Artikel & Arsip', 'id' => 'main-sidebar', 'description' => 'Tampil di sidebar halaman artikel, kategori, tag, dan pencarian.') + $box);
    register_sidebar(array(
        'name' => 'Footer', 'id' => 'footer-1', 'description' => 'Tampil di footer, di bawah logo dan menu.',
        'before_widget' => '<div id="%1$s" class="footer-widget widget %2$s">', 'after_widget' => '</div>',
        'before_title' => '<h3>', 'after_title' => '</h3>',
    ));
    foreach (suaramaritim_ad_slots() as $slot => $info) {
        register_sidebar(array(
            'name' => 'Iklan: ' . $info[0],
            'id' => 'ad-' . str_replace('_', '-', $slot),
            'description' => 'Isi dengan widget Gambar atau HTML Kustom. Jika diisi, widget ini dipakai menggantikan kode iklan di Customizer. Ukuran disarankan: ' . $info[1] . '.',
            'before_widget' => '<div id="%1$s" class="ad-widget %2$s">', 'after_widget' => '</div>',
            'before_title' => '<span class="screen-reader-text">', 'after_title' => '</span>',
        ));
    }
});

/* =========================================================================
 * Ad rendering
 * ========================================================================= */

/** Echoes an ad slot if it has content (widgets first, then Customizer code). */
function sm_ad($slot) {
    sm_component('ui/ad', array('slot' => $slot));
}

/** True when an ad slot will output something (used to avoid empty wrappers). */
function sm_ad_active($slot) {
    if (is_active_sidebar('ad-' . str_replace('_', '-', $slot))) return true;
    return sm_opt('ad_' . $slot . '_enable') && (trim((string) sm_opt('ad_' . $slot . '_code')) !== '' || sm_opt('ad_' . $slot . '_image'));
}

/** Banner sizes of a slot parsed from its description: array('970x90' => array(970, 90), …). */
function sm_ad_sizes($slot) {
    $slots = suaramaritim_ad_slots();
    preg_match_all('/(\d{2,4})\s*[×x]\s*(\d{2,4})/u', $slots[$slot][1] ?? '', $m, PREG_SET_ORDER);
    $out = array();
    foreach ($m as $s) $out[$s[1] . 'x' . $s[2]] = array((int) $s[1], (int) $s[2]);
    return $out;
}

/* =========================================================================
 * Header / footer code
 * ========================================================================= */

/** Google Search Console verification: only the token is stored (HTML in settings is often blocked by server firewalls). */
add_action('wp_head', function () {
    $v = trim((string) sm_opt('seo_google_verify'));
    if (preg_match('/content=["\']([^"\']+)/', $v, $m)) $v = $m[1]; // a full <meta> tag was pasted
    $v = preg_replace('/^google-site-verification=/', '', $v);       // DNS-style value was pasted
    if ($v !== '' && preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $v)) echo '<meta name="google-site-verification" content="' . esc_attr($v) . '" />' . "\n";
}, 1);

add_action('wp_head', function () {
    $code = sm_opt('code_head');
    if (trim((string) $code) !== '') echo "\n" . $code . "\n"; // phpcs:ignore -- admin-supplied
}, 99);

add_action('wp_footer', function () {
    sm_ad('mobile_sticky'); // fixed bar at the bottom of the screen, every page
    $code = sm_opt('code_footer');
    if (trim((string) $code) !== '') echo "\n" . $code . "\n"; // phpcs:ignore -- admin-supplied
}, 99);

/* =========================================================================
 * Admin page: Pengaturan Tema (shortcuts)
 * ========================================================================= */

add_action('admin_menu', function () {
    add_menu_page('Pengaturan Tema', 'Pengaturan Tema', 'edit_theme_options', 'suaramaritim-settings', 'suaramaritim_settings_page', 'dashicons-admin-customizer', 59);
});

function suaramaritim_settings_page() {
    $icons = array(
        'umum' => 'admin-site-alt3', 'header' => 'menu', 'warna' => 'art', 'beranda' => 'admin-home', 'pasar' => 'chart-line',
        'agregasi' => 'rss', 'artikel' => 'media-document', 'arsip' => 'category', 'iklan' => 'megaphone', 'sosial' => 'share',
        'footer' => 'align-wide', 'perusahaan' => 'building', 'seo' => 'search', 'performa' => 'performance', 'kode' => 'editor-code', 'keamanan' => 'shield', 'anggota' => 'groups',
    );
    $customize = function ($section) {
        return admin_url('customize.php?autofocus[section]=suaramaritim_sec_' . $section . '&return=' . rawurlencode(admin_url('admin.php?page=suaramaritim-settings')));
    };
    ?>
    <div class="wrap sm-settings">
      <h1>Pengaturan Tema</h1>
      <p class="description">Pilih bagian yang ingin diatur. Perubahan bisa dilihat langsung (live preview) sebelum disimpan.</p>
      <div class="sm-grid">
        <?php foreach (suaramaritim_option_sections() as $section => $title) : ?>
          <a class="sm-card" href="<?php echo esc_url($customize($section)); ?>">
            <span class="dashicons dashicons-<?php echo esc_attr($icons[$section]); ?>"></span>
            <strong><?php echo esc_html($title); ?></strong>
          </a>
        <?php endforeach; ?>
        <a class="sm-card" href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=title_tagline')); ?>"><span class="dashicons dashicons-format-image"></span><strong>Logo & Ikon Situs</strong></a>
        <a class="sm-card" href="<?php echo esc_url(admin_url('widgets.php')); ?>"><span class="dashicons dashicons-welcome-widgets-menus"></span><strong>Widget & Slot Iklan</strong></a>
        <a class="sm-card" href="<?php echo esc_url(admin_url('nav-menus.php')); ?>"><span class="dashicons dashicons-menu-alt"></span><strong>Menu Navigasi & Footer</strong></a>
        <a class="sm-card" href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=custom_css')); ?>"><span class="dashicons dashicons-admin-appearance"></span><strong>CSS Tambahan</strong></a>
      </div>
      <h2>Posisi iklan</h2>
      <table class="widefat striped sm-ads">
        <thead><tr><th>Posisi</th><th>Ukuran disarankan</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach (suaramaritim_ad_slots() as $slot => $info) : ?>
          <tr><td><?php echo esc_html($info[0]); ?></td><td><?php echo esc_html($info[1]); ?></td><td><?php echo sm_ad_active($slot) ? '<span class="sm-on">Aktif</span>' : '<span class="sm-off">Kosong</span>'; ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <p><a class="button button-primary" href="<?php echo esc_url($customize('iklan')); ?>">Atur iklan</a> <a class="button" href="<?php echo esc_url(admin_url('widgets.php')); ?>">Isi iklan lewat Widget</a></p>
    </div>
    <style>
      .sm-settings .sm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px; margin: 20px 0 28px; max-width: 1100px; }
      .sm-settings .sm-card { display: flex; align-items: center; gap: 10px; padding: 16px; background: #fff; border: 1px solid #dcdcde; border-left: 4px solid #fcb700; border-radius: 4px; text-decoration: none; color: #002f6c; }
      .sm-settings .sm-card:hover { border-color: #002f6c; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
      .sm-settings .sm-card .dashicons { font-size: 22px; width: 22px; height: 22px; color: #005594; }
      .sm-settings .sm-ads { max-width: 1100px; }
      .sm-settings .sm-on { color: #008456; font-weight: 600; } .sm-settings .sm-off { color: #8c8f94; }
    </style>
    <?php
}

/** "Pengaturan Tema" shortcut in the admin bar on the front end. */
add_action('admin_bar_menu', function ($bar) {
    if (!current_user_can('edit_theme_options') || is_admin()) return;
    $bar->add_node(array('id' => 'sm-settings', 'title' => 'Pengaturan Tema', 'href' => admin_url('admin.php?page=suaramaritim-settings')));
}, 80);
