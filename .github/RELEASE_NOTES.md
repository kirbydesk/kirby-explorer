Security fix for the Kirby 5 line – please update. 1.x now also declares that it is for Kirby 5 only.

### Security

- The explorer's API checks permissions now: it requires access to the
  explorer area, lists and opens only pages and files the user may read,
  and writes or discards unsaved changes only with the update permission.
  Before, any panel user could read every page and file through it and
  write into other pages' changes (#1)

### Fixed

- 1.x is offered for Kirby 5 only. It allowed any newer Kirby before, so
  Composer and the plugin directory also offered it for Kirby 6, where it
  does not run. Kirby 6 gets 2.x

### Installation

    composer require kirbydesk/kirby-explorer

Or download the zip below and unpack it into `site/plugins`.

Requires Kirby 5.1+ and PHP 8.2+. For Kirby 6, use 2.x – Composer picks the right one.

### Free, with one activation per domain

The plugin is completely free. Every public domain is activated once, in a
single click from the panel; nothing but the domain is sent. Local domains
are never asked. What is stored, and what you may do with the plugin, is in
the [license](https://kirbydesk.com/explorer/license).
