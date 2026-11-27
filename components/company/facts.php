<?php if (!defined('ABSPATH')) exit;
/**
 * Press company identity (name, legal entity, address).
 */
$rows = array(
'Nama media' => sm_company('company_media'),
'Perusahaan pers' => sm_company('company_name'),
'Badan hukum' => sm_company('company_legal'),
'Alamat redaksi' => sm_company('company_address'),
);
$out = '<dl class="sm-facts">';
$missing = false;
foreach ($rows as $label => $v) {
if ($v === '') { $missing = true; continue; }
$out .= '<div><dt>' . esc_html($label) . '</dt><dd>' . nl2br(esc_html($v)) . '</dd></div>';
}
$out .= '</dl>';
if ($missing) $out .= sm_admin_hint('Nama perusahaan pers, badan hukum, dan alamat redaksi wajib dicantumkan sesuai Standar Perusahaan Pers Dewan Pers.');
echo $out; // phpcs:ignore -- escaped above
