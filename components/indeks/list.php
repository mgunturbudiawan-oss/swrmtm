<?php if (!defined('ABSPATH')) exit;
/**
 * Index Berita: filter bar (date + channel) and the stories grouped by date.
 * Props: groups (array from sm_indeks_groups()), filters (array tanggal, kanal), action (form URL)
 */
$p = sm_props($props, array('groups' => array(), 'filters' => array('tanggal' => '', 'kanal' => ''), 'action' => ''));
$f = $p['filters'];
$cats = get_categories(array('hide_empty' => true, 'orderby' => 'name'));
?>
<form class="indeks-filter" method="get" action="<?php echo esc_url($p['action']); ?>">
  <label>Tanggal
    <input type="date" name="tanggal" value="<?php echo esc_attr($f['tanggal']); ?>" max="<?php echo esc_attr(wp_date('Y-m-d')); ?>">
  </label>
  <label>Kanal
    <select name="kanal">
      <option value="">Semua kanal</option>
      <?php foreach ($cats as $c) : ?>
        <option value="<?php echo esc_attr($c->slug); ?>" <?php selected($f['kanal'], $c->slug); ?>><?php echo esc_html($c->name); ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button type="submit">Tampilkan</button>
  <?php if ($f['tanggal'] || $f['kanal']) : ?><a class="indeks-reset" href="<?php echo esc_url($p['action']); ?>">Reset</a><?php endif; ?>
</form>

<?php if (!$p['groups']) : sm_component('archive/empty'); return; endif; ?>

<?php foreach ($p['groups'] as $day => $rows) : ?>
  <section class="indeks-day">
    <h2 class="indeks-date"><?php echo esc_html($day); ?></h2>
    <ol class="indeks-list">
      <?php foreach ($rows as $r) : ?>
        <li>
          <time class="indeks-time"><?php echo esc_html($r['time']); ?></time>
          <?php if ($r['cat']) : ?><a class="indeks-cat" href="<?php echo esc_url($r['cat_url']); ?>"><?php echo esc_html($r['cat']); ?></a><?php endif; ?>
          <a class="indeks-title" href="<?php echo esc_url($r['url']); ?>"><?php echo esc_html($r['title']); ?></a>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>
<?php endforeach; ?>

<?php sm_component('ui/pagination'); ?>
