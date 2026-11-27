<?php if (!defined('ABSPATH')) exit;
/**
 * Right side of the header (desktop): search box + account area.
 * The router re-renders this region on every page change (it depends on the login state).
 */
?>
<div class="header-toolbar">
  <?php sm_component('header/search-form'); ?>
  <?php sm_component('header/account-actions'); ?>
</div>
