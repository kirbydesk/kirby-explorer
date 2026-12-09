<?php

namespace Kirbydesk\Explorer;

use Kirby\Cms\App;
use Kirby\Cms\Fieldsets;
use Kirby\Cms\File;
use Kirby\Cms\ModelWithContent;

/**
 * Finds out which files are referenced anywhere in the site — in one pass
 * over the content of the site and all pages (all languages), instead of
 * searching each file's parent page separately.
 *
 * A file counts as referenced when its content is referenced
 *  - by UUID (`file://…`, files fields and links in Kirby 5),
 *  - by its full id (`page/slug/image.jpg`) anywhere, or
 *  - by its bare filename in its own parent's content (files fields
 *    without UUIDs, `(image: image.jpg)` in KirbyText).
 *
 * Where it is referenced decides how: in what the panel shows, it is
 * used; only in hidden blocks or in fields hidden by their `when` (a
 * block switched from image to video keeps the image), it is hidden.
 *
 * Files can reference files too – a video its poster or subtitles, a
 * PDF its cover (files fields in file blueprints). Such a file takes on
 * the state of the file that references it: the poster of a used video
 * is used, that of an unused one unused. Rings (A references B, B
 * references A) keep nothing alive.
 */
final class Usage
{
    public const USED   = 'used';
    public const HIDDEN = 'hidden';
    public const UNUSED = 'unused';

    /** @var array<string, array<string, true>> per part (visible, hidden) */
    private array $uuids = ['visible' => [], 'hidden' => []];

    /** @var array<string, array<string, true>> lower-cased file-like tokens of all content */
    private array $tokens = ['visible' => [], 'hidden' => []];

    /** @var array<string, array<string, array<string, true>>> tokens per part and model id ('' = site) */
    private array $local = ['visible' => [], 'hidden' => []];

    /** @var array<string, Fieldsets|null> the fieldsets of a blocks or layout field, by its definition */
    private array $fieldsets = [];

    /**
     * References from the content of files, by what they reference: per
     * part, the uuid, the full id or (per parent) the filename → the ids
     * of the referencing files
     * @var array<string, array<string, array<string, true>>>
     */
    private array $fileUuids = ['visible' => [], 'hidden' => []];
    private array $fileTokens = ['visible' => [], 'hidden' => []];
    /** @var array<string, array<string, array<string, array<string, true>>>> */
    private array $fileLocal = ['visible' => [], 'hidden' => []];

    /** @var array<string, File> the referencing files by id */
    private array $referrers = [];

    /** @var array<string, string> the state per file id, once known */
    private array $states = [];

    public function __construct(private readonly App $kirby)
    {
        $this->scan($kirby->site());
        $this->scanFiles($kirby->site());
        foreach ($kirby->site()->index(true) as $page) {
            $this->scan($page);
            $this->scanFiles($page);
        }
    }

    /** used, hidden (only in what the panel hides) or unused */
    public function state(File $file): string
    {
        return $this->resolve($file, []);
    }

    /**
     * Its own state from the site's and pages' content, else the best one
     * of the files that reference it (from what their panel hides: at most
     * hidden). `$seen`: the files on the way, so a ring ends unused
     */
    private function resolve(File $file, array $seen): string
    {
        $id = $file->id();
        if (isset($this->states[$id])) return $this->states[$id];

        if ($this->found($file, 'visible')) return $this->states[$id] = self::USED;
        $state = $this->found($file, 'hidden') ? self::HIDDEN : self::UNUSED;

        $seen[$id] = true;
        foreach (['visible', 'hidden'] as $part) {
            foreach ($this->referrersOf($file, $part) as $referrerId) {
                if (isset($seen[$referrerId]) || !isset($this->referrers[$referrerId])) continue;
                $theirs = $this->resolve($this->referrers[$referrerId], $seen);
                if ($part === 'hidden' && $theirs === self::USED) $theirs = self::HIDDEN;
                if ($theirs === self::USED) {
                    $state = self::USED;
                    break 2;
                }
                if ($theirs === self::HIDDEN) $state = self::HIDDEN;
            }
        }

        // (a state reached inside a ring may depend on the way in – only
        // keep what doesn't)
        if (count($seen) === 1 || $state === self::USED) $this->states[$id] = $state;
        return $state;
    }

    /** @return list<string> the ids of the files whose content references this file */
    private function referrersOf(File $file, string $part): array
    {
        $ids = [];
        $uuid = $file->uuid()?->id();
        if ($uuid !== null) $ids += $this->fileUuids[$part][strtolower($uuid)] ?? [];
        $ids += $this->fileTokens[$part][strtolower($file->id())] ?? [];
        $parentId = $file->parent() instanceof \Kirby\Cms\Site ? '' : (string) $file->parent()?->id();
        $ids += $this->fileLocal[$part][$parentId][strtolower($file->filename())] ?? [];
        unset($ids[$file->id()]);
        return array_keys($ids);
    }

    public function isUsed(File $file): bool
    {
        return $this->state($file) === self::USED;
    }

    private function found(File $file, string $part): bool
    {
        $uuid = $file->uuid()?->id();
        if ($uuid !== null && isset($this->uuids[$part][strtolower($uuid)])) return true;

        if (isset($this->tokens[$part][strtolower($file->id())])) return true;

        $parentId = $file->parent() instanceof \Kirby\Cms\Site ? '' : (string) $file->parent()?->id();
        return isset($this->local[$part][$parentId][strtolower($file->filename())]);
    }

    /** The content of a model's files: who references what, kept per file */
    private function scanFiles(ModelWithContent $model): void
    {
        $parentId = $model instanceof \Kirby\Cms\Site ? '' : $model->id();

        foreach ($model->files() as $file) {
            $parts = $this->parts($file);
            if (trim($parts['visible'] . $parts['hidden']) === '') continue;
            $this->referrers[$file->id()] = $file;
            foreach ($parts as $part => $raw) {
                foreach ($this->references($raw) as [$kind, $value]) {
                    match ($kind) {
                        'uuid'  => $this->fileUuids[$part][$value][$file->id()] = true,
                        'token' => (function () use ($part, $value, $parentId, $file) {
                            $this->fileTokens[$part][$value][$file->id()] = true;
                            $this->fileLocal[$part][$parentId][$value][$file->id()] = true;
                        })(),
                    };
                }
            }
        }
    }

    private function scan(ModelWithContent $model): void
    {
        $id = $model instanceof \Kirby\Cms\Site ? '' : $model->id();

        foreach ($this->parts($model) as $part => $raw) {
            $this->collect($part, $id, $raw);
        }
    }

    /**
     * A model's content in all languages, split into what the panel shows
     * and what it hides
     * @return array{visible: string, hidden: string}
     */
    private function parts(ModelWithContent $model): array
    {
        try {
            $fields = $this->lower($model->blueprint()->fields());
        } catch (\Throwable) {
            // (without its blueprint everything counts as shown)
            $fields = null;
        }

        $parts = ['visible' => '', 'hidden' => ''];
        foreach ($this->languages() as $code) {
            $content = $model->content($code)->toArray();
            if ($fields === null) {
                $parts['visible'] .= "\n" . $this->json($content);
                continue;
            }
            $this->split($content, $fields, $model, $parts, false);
        }

        return $parts;
    }

    /**
     * Sorts the values of one level (the model's fields, a block's, a
     * structure row's …) into the visible and the hidden part, following
     * their fields: hidden when the field's `when` is not met; blocks,
     * layouts, structures and objects one level further down. Values
     * without a field (old fields, title, uuid …) count as shown.
     *
     * @param array<string, mixed> $values
     * @param array<string, array> $fields by lower-cased name
     */
    private function split(array $values, array $fields, ModelWithContent $model, array &$parts, bool $hidden): void
    {
        $lower = array_change_key_case($values);

        foreach ($lower as $name => $value) {
            $field = $fields[$name] ?? null;
            $off   = $hidden || ($field !== null && !$this->shown($field['when'] ?? null, $lower));
            $type  = $field['type'] ?? null;
            // (fields built on blocks or layouts bring their fieldsets too)
            if (isset($field['fieldsets']) && !in_array($type, ['blocks', 'layout'], true)) {
                $type = 'blocks';
            }

            if (in_array($type, ['blocks', 'layout', 'structure', 'object'], true)) {
                $data = is_string($value) ? $this->decode($value, $type) : $value;
                if (is_array($data)) {
                    // (rows with columns are layouts, whatever the field is called)
                    if ($type === 'blocks' && is_array($data[0] ?? null) && isset($data[0]['columns'])) {
                        $type = 'layout';
                    }
                    match ($type) {
                        'blocks'    => $this->blocks($data, $field, $model, $parts, $off),
                        'layout'    => $this->layouts($data, $field, $model, $parts, $off),
                        'structure' => $this->rows($data, $field, $model, $parts, $off),
                        'object'    => $this->split($data, $this->lower($field['fields'] ?? []), $model, $parts, $off),
                    };
                    continue;
                }
            }

            $parts[$off ? 'hidden' : 'visible'] .= "\n" . $this->json($value);
        }
    }

    /** Blocks: a hidden block hides all of it, else its fields decide */
    private function blocks(array $blocks, array $field, ModelWithContent $model, array &$parts, bool $hidden): void
    {
        $fieldsets = $this->fieldsetsOf($field, $model);

        foreach ($blocks as $block) {
            if (!is_array($block)) continue;
            $off      = $hidden || !empty($block['isHidden']);
            $fieldset = $fieldsets?->get($block['type'] ?? '');
            $content  = $block['content'] ?? null;

            if ($fieldset === null || !is_array($content)) {
                $parts[$off ? 'hidden' : 'visible'] .= "\n" . $this->json($block);
                continue;
            }
            $this->split($content, $this->lower($fieldset->fields()), $model, $parts, $off);
        }
    }

    /** Layouts: the settings of each row, the blocks of each column */
    private function layouts(array $layouts, array $field, ModelWithContent $model, array &$parts, bool $hidden): void
    {
        $settings = $this->lower($field['settings']['fields'] ?? []);

        foreach ($layouts as $layout) {
            if (!is_array($layout)) continue;
            if (is_array($layout['attrs'] ?? null)) {
                $this->split($layout['attrs'], $settings, $model, $parts, $hidden);
            }
            foreach ($layout['columns'] ?? [] as $column) {
                $this->blocks($column['blocks'] ?? [], $field, $model, $parts, $hidden);
            }
        }
    }

    /** Structures: each row with the structure's fields */
    private function rows(array $rows, array $field, ModelWithContent $model, array &$parts, bool $hidden): void
    {
        $fields = $this->lower($field['fields'] ?? []);
        foreach ($rows as $row) {
            if (is_array($row)) $this->split($row, $fields, $model, $parts, $hidden);
        }
    }

    /**
     * Whether a field shows, as the panel decides it: every condition of
     * its `when` met by the values next to it.
     */
    private function shown(mixed $when, array $values): bool
    {
        if (!is_array($when) || $when === []) return true;

        foreach ($when as $name => $expected) {
            $value = $values[strtolower((string) $name)] ?? null;
            if (is_bool($expected)) $expected = $expected ? 'true' : 'false';
            if (is_bool($value)) $value = $value ? 'true' : 'false';
            if (!is_scalar($value ?? '') || (string) ($value ?? '') !== (string) $expected) return false;
        }
        return true;
    }

    private function fieldsetsOf(array $field, ModelWithContent $model): ?Fieldsets
    {
        $key = md5(serialize($field['fieldsets'] ?? null));
        if (!array_key_exists($key, $this->fieldsets)) {
            try {
                $this->fieldsets[$key] = Fieldsets::factory($field['fieldsets'] ?? null, ['parent' => $model]);
            } catch (\Throwable) {
                $this->fieldsets[$key] = null;
            }
        }
        return $this->fieldsets[$key];
    }

    /** Collects the references of one part of a model's content */
    private function collect(string $part, string $id, string $raw): void
    {
        foreach ($this->references($raw) as [$kind, $value]) {
            if ($kind === 'uuid') {
                $this->uuids[$part][$value] = true;
            } else {
                $this->tokens[$part][$value]      = true;
                $this->local[$part][$id][$value] = true;
            }
        }
    }

    /**
     * The references in a piece of content: file UUIDs and file-like
     * tokens (path segments ending in an extension), lower-cased
     * @return list<array{0: 'uuid'|'token', 1: string}>
     */
    private function references(string $raw): array
    {
        // nested blocks/layouts are JSON strings inside JSON: unescape once more
        $raw = stripslashes($raw);
        $out = [];

        if (preg_match_all('!file://([a-z0-9]+)!i', $raw, $m)) {
            foreach ($m[1] as $uuid) $out[] = ['uuid', strtolower($uuid)];
        }

        if (preg_match_all('![\w\-./@]+\.[a-z0-9]{2,5}\b!i', $raw, $m)) {
            foreach ($m[0] as $token) $out[] = ['token', strtolower(ltrim($token, './'))];
        }

        return $out;
    }

    /** @return array<string, array> the fields by lower-cased name */
    private function lower(array $fields): array
    {
        return array_change_key_case(array_filter($fields, 'is_array'));
    }

    /** blocks and layouts are stored as JSON, structures and objects as YAML */
    private function decode(string $value, string $type): mixed
    {
        $value = trim($value);
        if ($value === '') return null;
        if ($value[0] === '[' || $value[0] === '{') return json_decode($value, true);
        if (in_array($type, ['structure', 'object'], true)) {
            try {
                return \Kirby\Data\Yaml::decode($value);
            } catch (\Throwable) {
                return null;
            }
        }
        return null;
    }

    private function json(mixed $value): string
    {
        return is_string($value) ? $value : (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** @return list<string|null> language codes (null for single-language sites) */
    private function languages(): array
    {
        return $this->kirby->multilang()
            ? $this->kirby->languages()->codes()
            : [null];
    }
}
