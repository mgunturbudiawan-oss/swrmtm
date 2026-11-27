<?php
/**
 * Component system (server side).
 *
 * Every piece of UI lives in /components/{group}/{name}.php and receives its data
 * as $props — the PHP counterpart of a React component:
 *
 *     sm_component('cards/feed-item', array('item' => $item));
 *     $html = sm_render('article/baca-juga', array('items' => $items));
 *
 * Inside a component file only $props (and globals such as the WordPress loop) are
 * available; variables never leak between components. Page templates (front-page.php,
 * single.php, …) only load data (see inc/data.php) and compose components.
 *
 * A child theme can override any component by shipping a file at the same path.
 */
if (!defined('ABSPATH')) exit;

/** Print a component. */
function sm_component($name, array $props = array()) {
    $name = trim(preg_replace('#[^a-z0-9/_-]#', '', strtolower($name)), '/');
    static $paths = array();
    if (!array_key_exists($name, $paths)) $paths[$name] = locate_template('components/' . $name . '.php');
    if (!$paths[$name]) {
        if (defined('WP_DEBUG') && WP_DEBUG) trigger_error('SuaraMaritim: component "' . esc_html($name) . '" not found', E_USER_WARNING); // phpcs:ignore
        return;
    }
    $props = apply_filters('sm_component_props', $props, $name);
    $props = apply_filters('sm_component_props_' . $name, $props);
    ob_start();
    (static function ($__file, $props) { include $__file; })($paths[$name], $props);
    echo sm_component_mark(ob_get_clean(), $name); // phpcs:ignore -- component output
}

/**
 * Marks the component's root element with data-component="group/name" — the hook the JS
 * runtime uses to find, hydrate and clean up each component (see assets/js/core/registry.js).
 * Output that doesn't start with an element (plain text) is returned unchanged.
 */
function sm_component_mark($html, $name) {
    // already marked: the root element belongs to a nested component
    if ($html === '' || preg_match('/^\s*<[a-zA-Z][a-zA-Z0-9-]*[^>]*\sdata-component=/', $html)) return $html;
    return preg_replace('/^(\s*)<([a-zA-Z][a-zA-Z0-9-]*)(?=[\s>\/])/', '$1<$2 data-component="' . esc_attr($name) . '"', $html, 1);
}

/** Component names that have a JS module (assets/js/components/{name}.js) — loaded on demand. */
function sm_js_components() {
    static $list = null;
    if ($list !== null) return $list;
    $base = get_template_directory() . '/assets/js/components/';
    $list = array();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->getExtension() !== 'js') continue;
        $list[] = str_replace('\\', '/', substr($file->getPathname(), strlen($base), -3));
    }
    sort($list);
    return $list;
}

/** Render a component to a string. */
function sm_render($name, array $props = array()) {
    ob_start();
    sm_component($name, $props);
    return ob_get_clean();
}

/** Props with defaults: $p = sm_props($props, array('title' => '', 'items' => array())); */
function sm_props($props, array $defaults) {
    return array_merge($defaults, is_array($props) ? $props : array());
}
