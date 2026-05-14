<?php

namespace App\Modules\School\AdmissionManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum AdmissionApplicationPermissions: string implements ModelPermission
{
    case VIEW_ADMISSION_APPLICATIONS = 'admission-applications.view';
    case CREATE_ADMISSION_APPLICATIONS = 'admission-applications.create';
    case EDIT_ADMISSION_APPLICATIONS = 'admission-applications.edit';
    case DELETE_ADMISSION_APPLICATIONS = 'admission-applications.delete';
    case REVIEW_ADMISSION_APPLICATIONS = 'admission-applications.review';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ADMISSION_APPLICATIONS => 'View admission applications and their details',
            self::CREATE_ADMISSION_APPLICATIONS => 'Create and submit new admission applications',
            self::EDIT_ADMISSION_APPLICATIONS => 'Edit admission application information',
            self::DELETE_ADMISSION_APPLICATIONS => 'Delete admission applications',
            self::REVIEW_ADMISSION_APPLICATIONS => 'Review, approve, or reject admission applications',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_ADMISSION_APPLICATIONS,
            self::CREATE_ADMISSION_APPLICATIONS,
            self::EDIT_ADMISSION_APPLICATIONS,
            self::DELETE_ADMISSION_APPLICATIONS,
            self::REVIEW_ADMISSION_APPLICATIONS => ModuleEnum::ADMISSION_MANAGEMENT,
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
