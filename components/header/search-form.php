<?php if (!defined('ABSPATH')) exit;
/**
 * Header search box (desktop) with the "Hashtag populer" panel.
 * Behaviour: assets/js/components/header-search.js
 */
if (!sm_opt('header_show_search')) return;
?>
<form class="header-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
    <label class="screen-reader-text" for="header-search-input">Cari</label>
    <input id="header-search-input" type="search" name="s" placeholder="<?php echo esc_attr(sm_opt('search_placeholder')); ?>" value="<?php echo esc_attr(get_search_query()); ?>" autocomplete="off" aria-controls="search-suggest" aria-expanded="false">
    <button type="submit" aria-label="Cari"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
    <?php sm_search_suggest_panel(); ?>
</form>
