# Components

Every piece of the theme's UI is a component — a PHP file here, plus (when it has
behaviour) a JavaScript module at the same path in `assets/js/components/`.

```
components/header/markets-banner.php      ← markup (server)
assets/js/components/header/markets-banner.js  ← behaviour (browser, loaded on demand)
```

## PHP

```php
sm_component('cards/feed-item', array('item' => $item));   // print
$html = sm_render('article/baca-juga', array('items' => $items)); // as a string
```

- Inside a component only `$props` is available (plus WordPress globals such as the loop).
  Use `$p = sm_props($props, array('title' => '', …))` for defaults.
- The root element automatically gets `data-component="group/name"`.
- Page templates (`front-page.php`, `single.php`, …) only load data (`inc/data.php`) and
  compose components. A child theme can override any component by copying its file.

## JavaScript

```js
export default {
  setup(app) { /* once, when the first instance appears (document-level listeners) */ },
  mount(el, app) { /* per instance; el = the element with data-component */ return () => { /* cleanup */ }; },
};
```

The runtime (`assets/js/core/registry.js`) finds every `[data-component]`, imports only the
modules for components present on the page, mounts them, and cleans them up when the router
swaps the page. Nothing to register — just create the file. Shared helpers live in
`assets/js/lib/`. In the browser console: `SuaraMaritim.components()`.

## Groups

| Group | What |
|---|---|
| `header/` | site header, menus, search, markets banner, ticker, mega menu, user menu |
| `footer/` | footer brand, menu columns, widgets, copyright bar |
| `home/` | headline, Top Stories, latest feed, Maritim TV, aggregation, homepage sidebar |
| `article/` | heading, author line, photo, body, Baca Juga, share, tags, related, comments |
| `archive/` | archive heading, lead story, story list, empty state |
| `author/` | cover, profile header, story list, profile panel |
| `search/` | search hero, filters, results, result item, empty state, sidebar |
| `cards/` | reusable story cards |
| `widgets/` | sidebar boxes: Terpopuler, Berita Pasar, Opini, newsletter |
| `sidebar/` | default sidebar |
| `account/` | account menu, notices, and one component per account section |
| `auth/` | login / register pop-up |
| `page/` | static page, 404 |
| `company/`, `forms/` | company info, masthead, contact details, contact forms (shortcodes) |
| `ui/` | primitives: headings, breadcrumbs, pagination, ads, buttons, logo, badges |
