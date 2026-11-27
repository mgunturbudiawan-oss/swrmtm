<?php if (!defined('ABSPATH')) exit;
/**
 * Account area (/akun/…). Members get the sidebar menu; guest pages (Masuk, Daftar, …) a centred card.
 * Each section is a component in components/account/sections/{section}.php.
 */
$section = sm_account_section() ?: 'dashboard';
$sections = sm_account_sections();
$info = $sections[$section] ?? $sections['dashboard'];
$notice = sm_notice() ?: sm_flash();
get_header();
?>
<div class="container account-wrap">
  <?php if ($info['access'] === 'member') : ?>
    <div class="account-layout">
      <?php sm_component('account/member-nav', array('section' => $section)); ?>
      <section class="account-main">
        <?php sm_component('account/notice', array('notice' => $notice)); ?>
        <?php sm_component('account/sections/' . $section); ?>
      </section>
    </div>
  <?php else : ?>
    <div class="auth-layout<?php echo $info['access'] === 'any' ? ' auth-simple' : ''; ?>">
      <?php if ($info['access'] === 'guest') sm_component('account/guest-aside'); ?>
      <section class="auth-card">
        <?php sm_component('account/notice', array('notice' => $notice)); ?>
        <?php sm_component('account/sections/' . $section); ?>
      </section>
    </div>
  <?php endif; ?>
</div>
<?php get_footer(); ?>
