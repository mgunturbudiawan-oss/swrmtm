<?php if (!defined('ABSPATH')) exit;
/**
 * Newsletter box. Native double opt-in; an external provider URL in the settings overrides it.
 * Behaviour: assets/js/components/member.js (.js-subscribe)
 */
if (!sm_opt('newsletter_show')) return;
$action = sm_opt('newsletter_action');
$field = sm_opt('newsletter_field') ?: 'EMAIL';
$native = !$action && function_exists('sm_members_enabled') && sm_members_enabled();
$user = wp_get_current_user();
?>
<section class="newsletter-box">
  <h3><?php echo esc_html(sm_opt('newsletter_title')); ?></h3>
  <?php if (sm_opt('newsletter_text')) : ?><p><?php echo esc_html(sm_opt('newsletter_text')); ?></p><?php endif; ?>
  <?php if ($native) : ?>
    <form class="js-subscribe" method="post" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-no-router>
      <input type="hidden" name="action" value="sm_subscribe">
      <span class="sm-hp" aria-hidden="true"><input type="text" name="sm_website" tabindex="-1" autocomplete="off"></span>
      <input type="email" name="email" placeholder="Alamat email" aria-label="Email" value="<?php echo esc_attr($user->exists() ? $user->user_email : ''); ?>" required>
      <button type="submit"><?php echo esc_html(sm_opt('newsletter_button')); ?></button>
      <p class="nl-msg" role="status" aria-live="polite"></p>
    </form>
  <?php else : ?>
    <form <?php echo $action ? 'action="' . esc_url($action) . '" method="post" target="_blank"' : 'onsubmit="return false;"'; ?>>
      <input type="email" name="<?php echo esc_attr($field); ?>" placeholder="Alamat email" aria-label="Email" required>
      <button type="submit"><?php echo esc_html(sm_opt('newsletter_button')); ?></button>
    </form>
  <?php endif; ?>
</section>
