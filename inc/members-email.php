<?php
/**
 * Member emails: confirmation (double opt-in), welcome, instant alerts and daily/weekly digests.
 * Sending uses wp_mail(); on a live server configure SMTP (or a transactional mail service) so
 * messages don't end up in spam. Digests run on WP-Cron in batches.
 */
if (!defined('ABSPATH')) exit;

const SM_MAIL_BATCH = 150;

/* =========================================================================
 * Mail basics
 * ========================================================================= */

function sm_mail_from_name() {
    return sm_opt('email_from_name') ?: get_bloginfo('name');
}

add_filter('wp_mail_from_name', function ($name) {
    return did_action('sm_sending_mail') ? sm_mail_from_name() : $name;
});
add_filter('wp_mail_from', function ($from) {
    $custom = sm_opt('email_from_address');
    return (did_action('sm_sending_mail') && is_email($custom)) ? $custom : $from;
});

function sm_mail($to, $subject, $html, $sub = null) {
    do_action('sm_sending_mail');
    $headers = array('Content-Type: text/html; charset=UTF-8');
    if ($sub) {
        $headers[] = 'List-Unsubscribe: <' . sm_account_url('berhenti', array('t' => $sub->token)) . '>';
        $headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
    }
    return wp_mail($to, $subject, $html, $headers);
}

/** Wraps content in the branded email layout (inline styles for email clients). */
function sm_email_layout($title, $body, $sub = null) {
    $site = esc_html(get_bloginfo('name'));
    $home = esc_url(home_url('/'));
    $footer = 'Anda menerima email ini karena terdaftar di ' . $site . '.';
    if ($sub) {
        $footer .= ' <a href="' . esc_url(sm_account_url('langganan')) . '" style="color:#005594">Atur langganan</a> · '
            . '<a href="' . esc_url(sm_account_url('berhenti', array('t' => $sub->token))) . '" style="color:#005594">Berhenti berlangganan</a>';
    }
    return '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html($title) . '</title></head>'
        . '<body style="margin:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:8px;overflow:hidden">'
        . '<tr><td style="background:#002f6c;padding:20px 28px;border-bottom:4px solid #fcb700"><a href="' . $home . '" style="color:#ffffff;font-size:22px;font-weight:bold;text-decoration:none">' . $site . '</a></td></tr>'
        . '<tr><td style="padding:28px">' . $body . '</td></tr>'
        . '<tr><td style="padding:18px 28px;background:#f9fafb;border-top:1px solid #e5e7eb;font-size:12px;line-height:1.6;color:#6b7280">' . $footer . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

function sm_email_button($url, $label) {
    return '<a href="' . esc_url($url) . '" style="display:inline-block;background:#fcb700;color:#002f6c;font-weight:bold;text-decoration:none;padding:12px 22px;border-radius:4px;font-size:14px">' . esc_html($label) . '</a>';
}

/** A list of posts as email-friendly rows. */
function sm_email_post_list($posts) {
    $html = '';
    foreach ($posts as $post) {
        $img = get_the_post_thumbnail_url($post, 'medium');
        $cats = get_the_category($post->ID);
        $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-bottom:1px solid #e5e7eb;margin-bottom:14px;padding-bottom:14px"><tr>'
            . ($img ? '<td width="120" valign="top" style="padding-right:14px"><a href="' . esc_url(get_permalink($post)) . '"><img src="' . esc_url($img) . '" width="120" alt="" style="display:block;width:120px;height:auto;border-radius:4px"></a></td>' : '')
            . '<td valign="top">'
            . ($cats ? '<div style="font-size:11px;font-weight:bold;letter-spacing:.05em;text-transform:uppercase;color:#005594">' . esc_html($cats[0]->name) . '</div>' : '')
            . '<a href="' . esc_url(get_permalink($post)) . '" style="display:block;margin-top:4px;font-size:16px;font-weight:bold;line-height:1.35;color:#111827;text-decoration:none">' . esc_html(get_the_title($post)) . '</a>'
            . '<div style="margin-top:4px;font-size:12px;color:#9ca3af">' . esc_html(get_the_date('j F Y', $post)) . '</div>'
            . '</td></tr></table>';
    }
    return $html;
}

/* =========================================================================
 * Transactional emails
 * ========================================================================= */

function sm_send_confirmation($sub) {
    $url = sm_account_url('konfirmasi', array('t' => $sub->token));
    $body = '<h1 style="margin:0 0 12px;font-size:22px;color:#002f6c">Konfirmasi langganan Anda</h1>'
        . '<p style="font-size:15px;line-height:1.6">Terima kasih telah mendaftar untuk menerima ringkasan berita dari ' . esc_html(get_bloginfo('name')) . '. Klik tombol di bawah untuk mengaktifkan langganan.</p>'
        . '<p style="margin:24px 0">' . sm_email_button($url, 'Aktifkan langganan') . '</p>'
        . '<p style="font-size:13px;color:#6b7280">Jika Anda tidak merasa mendaftar, abaikan email ini. Langganan tidak akan aktif tanpa konfirmasi.</p>';
    return sm_mail($sub->email, 'Konfirmasi langganan ' . get_bloginfo('name'), sm_email_layout('Konfirmasi langganan', $body));
}

function sm_send_welcome($user_id) {
    $user = get_userdata($user_id);
    if (!$user) return false;
    $body = '<h1 style="margin:0 0 12px;font-size:22px;color:#002f6c">Selamat datang, ' . esc_html($user->first_name ?: $user->display_name) . '!</h1>'
        . '<p style="font-size:15px;line-height:1.6">Akun Anda di ' . esc_html(get_bloginfo('name')) . ' sudah aktif. Dengan akun ini Anda dapat:</p>'
        . '<ul style="font-size:15px;line-height:1.8;padding-left:20px"><li>Mengikuti kategori berita yang Anda minati</li><li>Menyimpan berita untuk dibaca nanti</li><li>Menerima ringkasan berita lewat email</li></ul>'
        . '<p style="margin:24px 0">' . sm_email_button(sm_account_url('langganan'), 'Atur langganan saya') . '</p>';
    return sm_mail($user->user_email, 'Selamat datang di ' . get_bloginfo('name'), sm_email_layout('Selamat datang', $body));
}

/* =========================================================================
 * Digests & instant alerts
 * ========================================================================= */

/** Published posts since $since (GMT mysql) in $cat_ids (empty = all). */
function sm_posts_since($since, $cat_ids, $limit = 12) {
    $args = array(
        'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => $limit, 'no_found_rows' => true,
        'date_query' => array(array('after' => $since, 'column' => 'post_date_gmt')),
    );
    if ($cat_ids) $args['category__in'] = $cat_ids;
    return get_posts($args);
}

function sm_sub_categories($sub) {
    return array_filter(array_map('intval', explode(',', (string) $sub->categories)));
}

/** Sends one digest. Returns true when an email went out. */
function sm_send_digest($sub, $period) {
    $window = $period === 'weekly' ? WEEK_IN_SECONDS : DAY_IN_SECONDS;
    $since = $sub->last_sent_at && strtotime($sub->last_sent_at . ' UTC') > time() - $window ? $sub->last_sent_at : gmdate('Y-m-d H:i:s', time() - $window);
    $posts = sm_posts_since($since, sm_sub_categories($sub), $period === 'weekly' ? 15 : 10);
    if (!$posts) return false;
    $label = $period === 'weekly' ? 'Ringkasan Mingguan' : 'Ringkasan Harian';
    $body = '<p style="margin:0 0 4px;font-size:12px;font-weight:bold;letter-spacing:.08em;text-transform:uppercase;color:#9ca3af">' . esc_html($label) . ' · ' . esc_html(wp_date('j F Y')) . '</p>'
        . '<h1 style="margin:0 0 18px;font-size:22px;color:#002f6c">' . esc_html(sm_opt('newsletter_title') ?: 'The Daily Brief') . '</h1>'
        . sm_email_post_list($posts)
        . '<p style="margin:20px 0 0">' . sm_email_button(home_url('/'), 'Baca berita lainnya') . '</p>';
    $ok = sm_mail($sub->email, $label . ': ' . get_the_title($posts[0]), sm_email_layout($label, $body, $sub), $sub);
    if ($ok) {
        global $wpdb;
        $wpdb->update(sm_subs_table(), array('last_sent_at' => current_time('mysql', true)), array('id' => $sub->id));
    }
    return $ok;
}

/** Cron: daily at the configured hour (WIB); weekly digests on Mondays. Batched. */
function sm_run_digests($offset = 0) {
    global $wpdb;
    $freqs = array('daily');
    $tz = new DateTimeZone('Asia/Jakarta');
    if ((new DateTime('now', $tz))->format('N') === '1') $freqs[] = 'weekly';
    $in = "'" . implode("','", array_map('esc_sql', $freqs)) . "'";
    $subs = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . sm_subs_table() . " WHERE status = 'active' AND frequency IN ($in) ORDER BY id LIMIT %d OFFSET %d", SM_MAIL_BATCH, $offset));
    foreach ($subs as $sub) sm_send_digest($sub, $sub->frequency);
    if (count($subs) === SM_MAIL_BATCH) wp_schedule_single_event(time() + 120, 'sm_digest_batch', array($offset + SM_MAIL_BATCH));
    update_option('sm_digest_last_run', time(), false);
}
add_action('sm_digest_event', function () { sm_run_digests(0); });
add_action('sm_digest_batch', 'sm_run_digests');

/** Instant alerts: queued a couple of minutes after a post is published (so publishing stays fast). */
add_action('transition_post_status', function ($new, $old, $post) {
    if ($new !== 'publish' || $old === 'publish' || $post->post_type !== 'post' || !sm_members_enabled()) return;
    if (!wp_next_scheduled('sm_instant_event', array($post->ID, 0))) wp_schedule_single_event(time() + 120, 'sm_instant_event', array($post->ID, 0));
}, 10, 3);

add_action('sm_instant_event', function ($post_id, $offset) {
    global $wpdb;
    $post = get_post($post_id);
    if (!$post || $post->post_status !== 'publish') return;
    $cats = wp_list_pluck(get_the_category($post_id), 'term_id');
    $subs = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . sm_subs_table() . " WHERE status = 'active' AND frequency = 'instant' ORDER BY id LIMIT %d OFFSET %d", SM_MAIL_BATCH, $offset));
    foreach ($subs as $sub) {
        $follow = sm_sub_categories($sub);
        if ($follow && !array_intersect($follow, $cats)) continue;
        $body = '<p style="margin:0 0 4px;font-size:12px;font-weight:bold;letter-spacing:.08em;text-transform:uppercase;color:#9ca3af">Berita Terbaru</p>'
            . sm_email_post_list(array($post))
            . '<p style="margin:16px 0 0">' . sm_email_button(get_permalink($post), 'Baca berita') . '</p>';
        sm_mail($sub->email, get_the_title($post), sm_email_layout(get_the_title($post), $body, $sub), $sub);
    }
    if (count($subs) === SM_MAIL_BATCH) wp_schedule_single_event(time() + 60, 'sm_instant_event', array($post_id, $offset + SM_MAIL_BATCH));
}, 10, 2);

/** Keep the daily digest scheduled at the configured hour (WIB). */
add_action('init', function () {
    $hour = max(0, min(23, (int) sm_opt('digest_hour')));
    $scheduled = wp_next_scheduled('sm_digest_event');
    if ($scheduled && (int) get_option('sm_digest_hour') === $hour) return;
    if ($scheduled) wp_clear_scheduled_hook('sm_digest_event');
    $tz = new DateTimeZone('Asia/Jakarta');
    $next = new DateTime('today ' . $hour . ':00', $tz);
    if ($next->getTimestamp() <= time()) $next->modify('+1 day');
    wp_schedule_event($next->getTimestamp(), 'daily', 'sm_digest_event');
    update_option('sm_digest_hour', $hour, false);
});
