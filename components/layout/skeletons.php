<?php if (!defined('ABSPATH')) exit;
/**
 * Loading skeletons used while the router fetches the next page (like loading.js in Next.js).
 * One <template> per page type; core/router.js picks one from the target URL and shows it when
 * the page takes longer than a moment. Purely visual (aria-hidden).
 */
$line = function ($w, $cls = '') { return '<span class="skeleton-line sk-' . $w . ($cls ? ' ' . $cls : '') . '"></span>'; };
$row = '<div class="feed-item is-skeleton"><span class="thumb"></span><div class="feed-body"><span class="skeleton-line w-20"></span><span class="skeleton-line w-90"></span><span class="skeleton-line w-60"></span><span class="skeleton-line w-30"></span></div></div>';
$rows = function ($n) use ($row) { return '<div class="feed">' . str_repeat($row, $n) . '</div>'; };
$rail = '<aside class="rail side-col sk-rail">'
    . '<div class="sk-side">' . $line('30', 'sk-h') . str_repeat('<div class="sk-pop"><span class="skeleton-line sk-num"></span>' . $line('90') . '</div>', 5) . '</div>'
    . '<div class="sk-side"><span class="sk-block sk-16x9"></span>' . $line('90') . $line('70') . '</div>'
    . '</aside>';
$para = str_repeat($line('100') . $line('95') . $line('98') . $line('60', 'sk-gap'), 3);
?>
<div class="sm-skeletons" hidden>
<template id="sm-sk-home"><div class="container sk-page" aria-hidden="true">
  <div class="sk-hero-wrap"><span class="sk-block sk-hero"></span><div class="sk-hero-rail"><?php echo $line('40', 'sk-h') . str_repeat('<div class="sk-pop"><span class="skeleton-line sk-num"></span>' . $line('90') . '</div>', 4); // phpcs:ignore ?></div></div>
  <div class="layout-grid"><div><?php echo $line('30', 'sk-h') . $rows(5); // phpcs:ignore ?></div><?php echo $rail; // phpcs:ignore ?></div>
</div></template>

<template id="sm-sk-article"><div class="container sk-page" aria-hidden="true">
  <?php echo $line('20', 'sk-crumb'); // phpcs:ignore ?>
  <div class="layout-grid single-layout"><div class="single-main">
    <?php echo $line('15', 'sk-kicker') . $line('95', 'sk-title') . $line('70', 'sk-title') . $line('85', 'sk-dek') . $line('60', 'sk-dek'); // phpcs:ignore ?>
    <div class="sk-author"><span class="sk-block sk-avatar"></span><div><?php echo $line('40') . $line('55'); // phpcs:ignore ?></div></div>
    <span class="sk-block sk-16x9 sk-figure"></span>
    <div class="sk-body"><?php echo $para; // phpcs:ignore ?></div>
  </div><?php echo $rail; // phpcs:ignore ?></div>
</div></template>

<template id="sm-sk-list"><div class="container sk-page" aria-hidden="true">
  <?php echo $line('20', 'sk-crumb') . $line('40', 'sk-title') . $line('60', 'sk-dek'); // phpcs:ignore ?>
  <div class="layout-grid archive-layout"><div>
    <span class="sk-block sk-16x9"></span><?php echo $line('15', 'sk-kicker') . $line('85', 'sk-title') . $line('25'); // phpcs:ignore ?>
    <?php echo $rows(5); // phpcs:ignore ?>
  </div><?php echo $rail; // phpcs:ignore ?></div>
</div></template>

<template id="sm-sk-page"><div class="container sk-page sk-narrow" aria-hidden="true">
  <?php echo $line('40', 'sk-title sk-center'); // phpcs:ignore ?>
  <div class="sk-body"><?php echo $para . $para; // phpcs:ignore ?></div>
</div></template>
</div>
