<?php if (!defined('ABSPATH')) exit;
/**
 * Editorial staff list (Pengaturan Tema → Perusahaan & Redaksi).
 */
$rows = array_values(array_filter(sm_redaksi_rows(), function ($r) { return trim($r[1]) !== ''; }));
if (!$rows) {
echo '<p>Susunan redaksi ' . esc_html(sm_company('company_media')) . ' sedang diperbarui. Untuk keperluan redaksi, silakan gunakan halaman <a href="' . esc_url(sm_page_url('kontak')) . '">Kontak</a>.</p>'
    . sm_admin_hint('Susunan redaksi belum diisi.'); // phpcs:ignore -- escaped above
return;
}
$out = '<dl class="sm-masthead">';
foreach ($rows as $r) {
$names = array_filter(array_map('trim', explode(',', $r[1])));
$out .= '<div><dt>' . esc_html($r[0]) . '</dt><dd>' . ($names ? implode('<br>', array_map('esc_html', $names)) : '&mdash;') . '</dd></div>';
}
echo $out . '</dl>'; // phpcs:ignore -- escaped above
