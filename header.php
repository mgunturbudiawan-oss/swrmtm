<?php if (!defined('ABSPATH')) exit;
/**
 * Layout (top half): document head, site header, full-screen menu, and the start of #sm-page —
 * the region the client-side router swaps on navigation. Closed in footer.php.
 */
$menu_tree = suaramaritim_menu_tree();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php sm_component('header/site-header', array('menu_tree' => $menu_tree)); ?>
<?php sm_component('header/search-backdrop'); ?>
<?php sm_component('header/mega-menu', array('menu_tree' => $menu_tree)); ?>

<div id="sm-page" class="sm-page" tabindex="-1">
<?php sm_component('header/markets-banner'); ?>
<?php sm_component('header/ticker'); ?>
<?php sm_component('ui/ad', array('slot' => 'header')); ?>
<main class="main-content">
