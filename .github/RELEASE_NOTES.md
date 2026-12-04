Fixes 2.0.0, which did not load in Kirby 6.

### Fixed

- 2.0.0 was built for the old panel (Vue 2) by mistake – the explorer area
  stayed empty in Kirby 6. 2.0.1 is built for Kirby 6
- The release build uses the bundler version of the project, so this
  cannot happen again

### Installation

    composer require kirbydesk/kirby-explorer

Or download the zip below and unpack it into `site/plugins`.

Requires Kirby 6 and PHP 8.3+. For Kirby 5, stay on 1.x – Composer picks the right one.

### Free, with one activation per domain

The plugin is completely free. Every public domain is activated once, in a
single click from the panel; nothing but the domain is sent. Local domains
are never asked. What is stored, and what you may do with the plugin, is in
the [license](https://kirbydesk.com/explorer/license).
