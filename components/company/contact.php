<?php if (!defined('ABSPATH')) exit;
/**
 * Contact details box — only filled-in fields are shown.
 */
$items = array();
$add = function ($label, $value, $href = '') use (&$items) {
if ($value === '') return;
$v = $href ? '<a href="' . esc_url($href) . '">' . esc_html($value) . '</a>' : nl2br(esc_html($value));
$items[] = '<div><dt>' . esc_html($label) . '</dt><dd>' . $v . '</dd></div>';
};
$add('Alamat redaksi', sm_company('company_address'));
foreach (array('company_email' => 'Email umum', 'company_email_redaksi' => 'Email redaksi', 'company_email_iklan' => 'Iklan & kerja sama') as $k => $label) {
$e = sm_company($k);
if (is_email($e)) $add($label, $e, 'mailto:' . $e);
}
$phone = sm_company('company_phone');
if ($phone !== '') $add('Telepon', $phone, 'tel:' . preg_replace('/[^0-9+]/', '', $phone));
$wa = preg_replace('/\D/', '', sm_company('company_whatsapp'));
if ($wa !== '') {
if (strpos($wa, '0') === 0) $wa = '62' . substr($wa, 1);
$add('WhatsApp', '+' . $wa, 'https://wa.me/' . $wa);
}
$add('Jam layanan', sm_company('company_hours'));
if (!$items) {
echo '<p>Silakan hubungi kami melalui formulir di halaman ini. Setiap pesan diterima langsung oleh tim kami.</p>'
    . sm_admin_hint('Alamat, email, dan telepon belum diisi.'); // phpcs:ignore -- escaped above
return;
}
echo '<dl class="sm-facts sm-contact">' . implode('', $items) . '</dl>'; // phpcs:ignore -- escaped above
