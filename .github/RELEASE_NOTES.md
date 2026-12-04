The Explorer for Kirby 6. Requires Kirby 6 – for Kirby 5, stay on 1.x.

### Security

- The explorer's API checks permissions now: it requires access to the
  explorer area, lists and opens only pages and files the user may read,
  and writes or discards unsaved changes only with the update permission.
  Before, any panel user could read every page and file through it and
  write into other pages' changes (#1)

### Changed

- Built for Kirby 6 and its new panel (Vue 3)
- Requires PHP 8.3+, like Kirby 6

### Fixed for Kirby 6

- Fields in the edit view show their values again, and saving one field
  keeps the others
- Lists, cards and the delete dialogs render their badges, counters and
  names correctly
- The list keeps its head menu in place, also on narrow screens, and shows
  the title column on phones
- The toolbar has its background again

### Installation

    composer require kirbydesk/kirby-explorer

Or download the zip below and unpack it into `site/plugins`.

Requires Kirby 6 and PHP 8.3+. For Kirby 5, stay on 1.x – Composer picks the right one.

### Free, with one activation per domain

The plugin is completely free. Every public domain is activated once, in a
single click from the panel; nothing but the domain is sent. Local domains
are never asked. What is stored, and what you may do with the plugin, is in
the [license](https://kirbydesk.com/explorer/license).
