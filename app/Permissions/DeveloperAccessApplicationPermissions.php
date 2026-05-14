<?php

namespace App\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum DeveloperAccessApplicationPermissions: string implements ModelPermission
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

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::MANAGE_DEVELOPER_ACCESS,
            self::GRANT_DEVELOPER_ACCESS,
            self::REVOKE_DEVELOPER_ACCESS => null,
        };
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
