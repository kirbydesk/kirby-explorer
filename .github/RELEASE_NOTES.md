Files that only hidden content still refers to get a usage state of their own.

### New

- **Hidden** next to used and unused: a file only referred to in hidden
  blocks, or in fields their `when` hides right now (a block switched from
  image to video keeps its image), no longer counts as used. The usage
  filter, the grouping and the statistics show it as its own state
- Such files can be deleted; the dialog says that hidden blocks or fields
  still use them

### Fixed

- A file left behind in a hidden field showed as used and could not be
  deleted

### Installation

    composer require kirbydesk/kirby-explorer

Or download the zip below and unpack it into `site/plugins`.

Requires Kirby 5.1 and PHP 8.2+.

### Free, with one activation per domain

The plugin is completely free. Every public domain is activated once, in a
single click from the panel; nothing but the domain is sent. Local domains
are never asked. What is stored, and what you may do with the plugin, is in
the [license](https://kirbydesk.com/explorer/license).
