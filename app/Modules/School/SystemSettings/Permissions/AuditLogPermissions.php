<?php

namespace App\Modules\School\SystemSettings\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum AuditLogPermissions: string implements ModelPermission
{
    case VIEW_AUDIT_LOGS = 'audit-logs.view';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_AUDIT_LOGS => 'View the school audit trail (data changes and security events)',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::SCHOOL_SYSTEM_SETTINGS;
    }

    public function isDefault(): bool
    {
        return false;
    }

    public function isPlatform(): bool
    {
        return false;
    }
}
