<?php if (!defined('ABSPATH')) exit;
/**
 * "Breaking" news ticker.
 */
if (!sm_opt('show_ticker')) return;
?>
<div class="ticker">
    <div class="container ticker-inner">
        <div class="ticker-label">Breaking</div>
        <div class="ticker-track"><div class="ticker-track-inner">
            <?php
            $ticker_text = sm_opt('ticker_text');
            $ticker_posts = get_posts(array('numberposts' => 4));
            for ($t = 0; $t < 2; $t++) {
                if ($ticker_text) echo '<span class="ticker-item">' . esc_html($ticker_text) . '</span>';
                foreach ($ticker_posts as $tp) echo '<a class="ticker-item" href="' . esc_url(get_permalink($tp)) . '">' . esc_html(get_the_title($tp)) . '</a>';
            }
            ?>
        </div></div>
    </div>
</div>
