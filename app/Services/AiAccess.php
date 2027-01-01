<?php

namespace App\Services;

use App\Mcp\Permission;
use App\Models\Setting;
use App\Models\User;

/**
 * What the admin lets AI apps do. Nothing, until the admin says otherwise.
 */
class AiAccess
{
    private const SETTING = 'ai_permissions';

    /**
     * For everyone who has no setting of their own.
     *
     * @return array<int, Permission>
     */
    public function defaults(): array
    {
        return Permission::among(Setting::read(self::SETTING, []));
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function setDefaults(array $permissions): void
    {
        Setting::write(self::SETTING, array_column(Permission::among($permissions), 'value'));
    }

    /**
     * @return array<int, Permission>
     */
    public function allowedFor(User $user): array
    {
        return $user->ai_permissions === null ? $this->defaults() : Permission::among($user->ai_permissions);
    }
}
