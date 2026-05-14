<?php

namespace App\Modules\School\AdmissionManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum AdmissionPermissions: string implements ModelPermission
{
    case VIEW_ADMISSIONS = 'admissions.view';
    case DELETE_ADMISSIONS = 'admissions.delete';
    case GRANT_ADMISSIONS = 'admissions.grant';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ADMISSIONS => 'View granted admissions',
            self::DELETE_ADMISSIONS => 'Delete granted admissions',
            self::GRANT_ADMISSIONS => 'Grant and issue formal admissions to accepted applicants',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_ADMISSIONS,
            self::DELETE_ADMISSIONS,
            self::GRANT_ADMISSIONS => ModuleEnum::ADMISSION_MANAGEMENT,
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
            default => false,
        };
    }
}
