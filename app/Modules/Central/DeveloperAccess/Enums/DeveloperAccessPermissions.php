<?php

namespace App\Modules\Central\DeveloperAccess\Enums;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum DeveloperAccessPermissions: string implements ModulePermission
{
    case MANAGE_DEVELOPER_ACCESS = 'developer-access.manage';
    case GRANT_DEVELOPER_ACCESS = 'developer-access.grant';
    case REVOKE_DEVELOPER_ACCESS = 'developer-access.revoke';

    public function description(): string
    {
        return match ($this) {
            self::MANAGE_DEVELOPER_ACCESS => 'View and manage developer access configurations',
            self::GRANT_DEVELOPER_ACCESS => 'Grant developer access to users',
            self::REVOKE_DEVELOPER_ACCESS => 'Revoke developer access from users',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::DEVELOPER_ACCESS;
    }

    public function isDefault(): bool
    {
        return match ($this) {
            default => false,
        };
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => true,
        };
    }
}
