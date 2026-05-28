<?php

namespace App\Modules\School\TransportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TransportEnrollmentPermissions: string implements ModelPermission
{
    case VIEW_TRANSPORT_ENROLLMENTS   = 'transport-enrollments.view';
    case CREATE_TRANSPORT_ENROLLMENTS = 'transport-enrollments.create';
    case EDIT_TRANSPORT_ENROLLMENTS   = 'transport-enrollments.edit';
    case DELETE_TRANSPORT_ENROLLMENTS = 'transport-enrollments.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TRANSPORT_ENROLLMENTS   => 'View transport enrollments',
            self::CREATE_TRANSPORT_ENROLLMENTS => 'Create new transport enrollments',
            self::EDIT_TRANSPORT_ENROLLMENTS   => 'Edit transport enrollment details',
            self::DELETE_TRANSPORT_ENROLLMENTS => 'Delete transport enrollments',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::TRANSPORT_MANAGEMENT;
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
