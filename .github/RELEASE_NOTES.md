### Fixed

- Files used only by other files – a video's poster, subtitles or chapters,
  a PDF's cover – showed as unused. They now take on the state of the file
  that uses them: the poster of a used video is used, that of an unused
  video unused. Files that only reference each other count as unused.

### Installation

    composer require kirbydesk/kirby-explorer

Or download the zip below and unpack it into `site/plugins`.

Requires Kirby 6 and PHP 8.3+. For Kirby 5, stay on 1.x – Composer picks the right one.

### Free, with one activation per domain

The plugin is completely free. Every public domain is activated once, in a
single click from the panel; nothing but the domain is sent. Local domains
are never asked. What is stored, and what you may do with the plugin, is in
the [license](https://kirbydesk.com/explorer/license).
