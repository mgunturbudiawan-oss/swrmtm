<?php
/** wp-admin → Pengaturan Tema → Anggota & Pelanggan: stats, subscriber list, CSV export, test/send digests. */
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function () {
    add_submenu_page('suaramaritim-settings', 'Anggota & Pelanggan', 'Anggota & Pelanggan', 'manage_options', 'sm-members', 'sm_members_admin_page');
}, 20);

/* Actions (admin-post.php) */
add_action('admin_post_sm_members_action', function () {
    if (!current_user_can('manage_options')) wp_die('Tidak diizinkan.', 403);
    check_admin_referer('sm_members_action');
    global $wpdb;
    $do = sanitize_key(wp_unslash($_POST['do'] ?? ''));
    $back = admin_url('admin.php?page=sm-members');
    $msg = '';

    if ($do === 'export') {
        $rows = $wpdb->get_results('SELECT s.*, u.display_name FROM ' . sm_subs_table() . " s LEFT JOIN {$wpdb->users} u ON u.ID = s.user_id ORDER BY s.id DESC", ARRAY_A);
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=pelanggan-' . gmdate('Y-m-d') . '.csv');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
        fputcsv($out, array('Email', 'Nama anggota', 'Status', 'Frekuensi', 'Kategori diikuti', 'Terdaftar (UTC)', 'Dikonfirmasi (UTC)', 'Terakhir dikirim (UTC)'));
        foreach ($rows as $r) {
            $cats = array_filter(array_map(function ($id) { $t = get_term((int) $id, 'category'); return $t && !is_wp_error($t) ? $t->name : ''; }, explode(',', (string) $r['categories'])));
            // Neutralise spreadsheet formulas in user-supplied values.
            $safe = function ($v) { return preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v; };
            fputcsv($out, array_map($safe, array($r['email'], $r['display_name'], $r['status'], $r['frequency'], implode('; ', $cats), $r['created_at'], $r['confirmed_at'], $r['last_sent_at'])));
        }
        fclose($out);
        exit;
    }
    if ($do === 'test') {
        $me = wp_get_current_user();
        $sub = (object) array('id' => 0, 'email' => $me->user_email, 'token' => 'contoh', 'categories' => '', 'last_sent_at' => null);
        $posts = sm_posts_since(gmdate('Y-m-d H:i:s', time() - WEEK_IN_SECONDS), array(), 8);
        $body = '<p style="margin:0 0 4px;font-size:12px;font-weight:bold;color:#9ca3af;text-transform:uppercase">Email uji · ' . esc_html(wp_date('j F Y')) . '</p>'
            . '<h1 style="margin:0 0 18px;font-size:22px;color:#002f6c">' . esc_html(sm_opt('newsletter_title') ?: 'The Daily Brief') . '</h1>'
            . ($posts ? sm_email_post_list($posts) : '<p>Belum ada berita dalam 7 hari terakhir.</p>');
        $ok = sm_mail($me->user_email, '[Uji] Ringkasan berita ' . get_bloginfo('name'), sm_email_layout('Email uji', $body, $sub));
        $msg = $ok ? 'test-ok' : 'test-fail';
    }
    if ($do === 'run') { sm_run_digests(0); $msg = 'run'; }
    if ($do === 'delete' && !empty($_POST['id'])) { $wpdb->delete(sm_subs_table(), array('id' => absint($_POST['id']))); $msg = 'deleted'; }
    if ($do === 'activate' && !empty($_POST['id'])) { $wpdb->update(sm_subs_table(), array('status' => 'active', 'confirmed_at' => current_time('mysql', true)), array('id' => absint($_POST['id']))); $msg = 'activated'; }
    wp_safe_redirect(add_query_arg('msg', $msg, $back));
    exit;
});

function sm_members_admin_form($do, $label, $extra = array(), $class = 'button') {
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline">';
    wp_nonce_field('sm_members_action');
    echo '<input type="hidden" name="action" value="sm_members_action"><input type="hidden" name="do" value="' . esc_attr($do) . '">';
    foreach ($extra as $k => $v) echo '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr($v) . '">';
    echo '<button class="' . esc_attr($class) . '"' . ($do === 'delete' ? ' onclick="return confirm(\'Hapus pelanggan ini?\')"' : '') . '>' . esc_html($label) . '</button></form>';
}

function sm_members_admin_page() {
    if (!current_user_can('manage_options')) return;
    global $wpdb;
    $t = sm_subs_table();
    $status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '';
    $search = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    $paged = max(1, absint($_GET['paged'] ?? 1));
    $per = 50;

    $where = 'WHERE 1=1';
    $args = array();
    if (in_array($status, array('active', 'pending', 'unsubscribed'), true)) { $where .= ' AND status = %s'; $args[] = $status; }
    if ($search !== '') { $where .= ' AND email LIKE %s'; $args[] = '%' . $wpdb->esc_like($search) . '%'; }
    $count_sql = "SELECT COUNT(*) FROM $t $where";
    $total = (int) ($args ? $wpdb->get_var($wpdb->prepare($count_sql, $args)) : $wpdb->get_var($count_sql));
    $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $t $where ORDER BY id DESC LIMIT %d OFFSET %d", array_merge($args, array($per, ($paged - 1) * $per))));

    $stats = $wpdb->get_results("SELECT status, COUNT(*) n FROM $t GROUP BY status", OBJECT_K);
    $freq = $wpdb->get_results("SELECT frequency, COUNT(*) n FROM $t WHERE status = 'active' GROUP BY frequency", OBJECT_K);
    $members = count_users();
    $n = function ($arr, $k) { return isset($arr[$k]) ? (int) $arr[$k]->n : 0; };
    $messages = array('test-ok' => 'Email uji terkirim ke alamat email Anda.', 'test-fail' => 'Email uji gagal dikirim. Periksa pengaturan email/SMTP server.', 'run' => 'Ringkasan berita dijalankan untuk pelanggan harian/mingguan.', 'deleted' => 'Pelanggan dihapus.', 'activated' => 'Pelanggan diaktifkan.');
    $msg = sanitize_key(wp_unslash($_GET['msg'] ?? ''));
    $next = wp_next_scheduled('sm_digest_event');
    ?>
    <div class="wrap sm-members-admin">
      <h1>Anggota &amp; Pelanggan</h1>
      <?php if (isset($messages[$msg])) : ?><div class="notice notice-<?php echo $msg === 'test-fail' ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html($messages[$msg]); ?></p></div><?php endif; ?>

      <div class="sm-stats">
        <div><strong><?php echo (int) ($members['avail_roles']['subscriber'] ?? 0); ?></strong><span>Anggota terdaftar</span></div>
        <div><strong><?php echo $n($stats, 'active'); ?></strong><span>Pelanggan aktif</span></div>
        <div><strong><?php echo $n($stats, 'pending'); ?></strong><span>Menunggu konfirmasi</span></div>
        <div><strong><?php echo $n($stats, 'unsubscribed'); ?></strong><span>Berhenti</span></div>
        <div><strong><?php echo $n($freq, 'instant'); ?> / <?php echo $n($freq, 'daily'); ?> / <?php echo $n($freq, 'weekly'); ?></strong><span>Segera / Harian / Mingguan</span></div>
      </div>

      <p class="sm-actions">
        <?php sm_members_admin_form('test', 'Kirim email uji ke saya'); ?>
        <?php sm_members_admin_form('run', 'Kirim ringkasan sekarang'); ?>
        <?php sm_members_admin_form('export', 'Ekspor CSV', array(), 'button button-primary'); ?>
        <a class="button" href="<?php echo esc_url(admin_url('users.php?role=subscriber')); ?>">Lihat semua anggota</a>
        <a class="button" href="<?php echo esc_url(admin_url('customize.php?autofocus[section]=suaramaritim_sec_anggota')); ?>">Pengaturan anggota</a>
      </p>
      <p class="description">Ringkasan harian berikutnya: <strong><?php echo $next ? esc_html(wp_date('l, j F Y H:i', $next, new DateTimeZone('Asia/Jakarta'))) . ' WIB' : 'belum terjadwal'; ?></strong>. Pastikan server dapat mengirim email (SMTP) agar email tidak masuk spam.</p>

      <form method="get" class="sm-filter">
        <input type="hidden" name="page" value="sm-members">
        <select name="status">
          <option value="">Semua status</option>
          <?php foreach (array('active' => 'Aktif', 'pending' => 'Menunggu konfirmasi', 'unsubscribed' => 'Berhenti') as $k => $l) : ?><option value="<?php echo esc_attr($k); ?>"<?php selected($status, $k); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?>
        </select>
        <input type="search" name="q" value="<?php echo esc_attr($search); ?>" placeholder="Cari email">
        <button class="button">Filter</button>
        <span class="sm-total"><?php echo (int) $total; ?> pelanggan</span>
      </form>

      <table class="widefat striped">
        <thead><tr><th>Email</th><th>Anggota</th><th>Status</th><th>Frekuensi</th><th>Kategori</th><th>Terdaftar</th><th>Terakhir dikirim</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows) : ?><tr><td colspan="8">Belum ada pelanggan.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r) :
          $u = $r->user_id ? get_userdata($r->user_id) : null;
          $cats = array_filter(array_map(function ($id) { $t = get_term((int) $id, 'category'); return $t && !is_wp_error($t) ? $t->name : ''; }, explode(',', (string) $r->categories))); ?>
          <tr>
            <td><?php echo esc_html($r->email); ?></td>
            <td><?php echo $u ? '<a href="' . esc_url(get_edit_user_link($u->ID)) . '">' . esc_html($u->display_name) . '</a>' : '<span class="description">Tamu</span>'; ?></td>
            <td><span class="sm-badge sm-<?php echo esc_attr($r->status); ?>"><?php echo esc_html(array('active' => 'Aktif', 'pending' => 'Menunggu', 'unsubscribed' => 'Berhenti')[$r->status] ?? $r->status); ?></span></td>
            <td><?php echo esc_html(array('instant' => 'Segera', 'daily' => 'Harian', 'weekly' => 'Mingguan')[$r->frequency] ?? $r->frequency); ?></td>
            <td><?php echo $cats ? esc_html(implode(', ', $cats)) : '<span class="description">Semua</span>'; ?></td>
            <td><?php echo esc_html(get_date_from_gmt($r->created_at, 'j M Y')); ?></td>
            <td><?php echo $r->last_sent_at ? esc_html(get_date_from_gmt($r->last_sent_at, 'j M Y H:i')) : '—'; ?></td>
            <td class="sm-row-actions"><?php if ($r->status !== 'active') sm_members_admin_form('activate', 'Aktifkan', array('id' => $r->id), 'button button-small'); ?> <?php sm_members_admin_form('delete', 'Hapus', array('id' => $r->id), 'button button-small button-link-delete'); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php
      $pages = (int) ceil($total / $per);
      if ($pages > 1) echo '<div class="tablenav"><div class="tablenav-pages">' . paginate_links(array('base' => add_query_arg('paged', '%#%'), 'format' => '', 'current' => $paged, 'total' => $pages)) . '</div></div>'; // phpcs:ignore
      ?>
    </div>
    <style>
      .sm-members-admin .sm-stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin: 18px 0; max-width: 1100px; }
      .sm-members-admin .sm-stats div { background: #fff; border: 1px solid #dcdcde; border-left: 4px solid #fcb700; border-radius: 4px; padding: 14px 16px; }
      .sm-members-admin .sm-stats strong { display: block; font-size: 24px; color: #002f6c; line-height: 1.2; }
      .sm-members-admin .sm-stats span { color: #646970; font-size: 13px; }
      .sm-members-admin .sm-actions form, .sm-members-admin .sm-actions a { margin: 0 6px 6px 0; }
      .sm-members-admin .sm-filter { margin: 18px 0 10px; display: flex; gap: 8px; align-items: center; }
      .sm-members-admin .sm-total { color: #646970; margin-left: 6px; }
      .sm-members-admin .sm-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 12px; font-weight: 600; }
      .sm-members-admin .sm-active { background: #e7f6ee; color: #008456; } .sm-members-admin .sm-pending { background: #fff4d6; color: #8a6100; } .sm-members-admin .sm-unsubscribed { background: #f0f0f1; color: #646970; }
      .sm-members-admin .sm-row-actions { white-space: nowrap; text-align: right; }
    </style>
    <?php
}
