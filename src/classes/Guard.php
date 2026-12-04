<?php

namespace Kirbydesk\Explorer;

use Kirby\Cms\App;
use Kirby\Cms\ModelWithContent;
use Kirby\Exception\PermissionException;

/**
 * Permission checks for the explorer's own API routes. Kirby's API only
 * requires a logged-in panel user – what the explorer reads and writes
 * directly (lists, field values, the changes version) has to be checked
 * here. Actions through Kirby's model methods (delete, status, template,
 * publish) are checked by Kirby itself as well.
 */
final class Guard
{
    /** The user may open the explorer area (role permission access.explorer) */
    public static function area(App $kirby): void
    {
        $user = $kirby->user();

        if ($user === null || $user->role()->permissions()->for('access', 'explorer') !== true) {
            throw new PermissionException(message: 'You are not allowed to use the Kirby Explorer');
        }
    }

    /** The user may see this page or file (role permissions, blueprint options) */
    public static function canRead(ModelWithContent $model): bool
    {
        return method_exists($model, 'isReadable') ? $model->isReadable() === true : true;
    }

    public static function read(ModelWithContent $model): void
    {
        if (self::canRead($model) === false) {
            throw new PermissionException(message: 'You are not allowed to access ' . $model->id());
        }
    }

    /** The user may change the content of this page or file */
    public static function update(ModelWithContent $model): void
    {
        if ($model->permissions()->can('update') !== true) {
            throw new PermissionException(message: 'You are not allowed to update ' . $model->id());
        }
    }
}
