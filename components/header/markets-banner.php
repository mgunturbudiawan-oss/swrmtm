<?php if (!defined('ABSPATH')) exit;
/**
 * Live market data strip (homepage). Behaviour: assets/js/components/markets.js
 */
if (!is_front_page() || !sm_opt('show_markets')) return;
$market_data = suaramaritim_market_data();
$market_groups = suaramaritim_market_groups($market_data);
if (!$market_groups) return;
?>
<div class="markets-banner js-markets" data-interval="<?php echo (int) SUARAMARITIM_MKT_TTL; ?>">
    <div class="container">
        <div class="markets-top">
            <div class="markets-tabs" role="tablist">
                <?php $i = 0; foreach ($market_groups as $group => $rows) : ?>
                    <button type="button" role="tab" class="markets-tab<?php echo $i === 0 ? ' is-active' : ''; ?>" data-market-tab="<?php echo esc_attr($i); ?>" aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>"><?php echo esc_html($group); ?></button>
                <?php $i++; endforeach; ?>
            </div>
            <span class="markets-status"><span class="live-dot" aria-hidden="true"></span><span class="js-markets-updated"><?php echo esc_html(suaramaritim_market_updated_label($market_data['updated'])); ?></span></span>
        </div>
        <?php $i = 0; foreach ($market_groups as $group => $rows) : ?>
            <ul class="markets-cards<?php echo $i === 0 ? ' is-active' : ''; ?>" data-market-panel="<?php echo esc_attr($i); ?>" role="tabpanel">
                <?php foreach ($rows as $m) : $q = $m['quote']; ?>
                    <li class="<?php echo $q['down'] ? 'is-down' : 'is-up'; ?>" data-symbol="<?php echo esc_attr($m['symbol']); ?>">
                        <span class="m-name"><?php echo esc_html($m['name']); ?></span>
                        <span class="m-value"><?php echo esc_html($q['price_fmt']); ?></span>
                        <span class="m-change"><span class="m-arrow" aria-hidden="true"><?php echo $q['down'] ? '&#9660;' : '&#9650;'; ?></span> <span class="m-pct"><?php echo esc_html($q['pct_fmt']); ?></span></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php $i++; endforeach; ?>
        <?php if (sm_opt('market_note_show') && sm_opt('market_note')) : ?><p class="markets-note"><?php echo esc_html(sm_opt('market_note')); ?></p><?php endif; ?>
    </div>
</div>
