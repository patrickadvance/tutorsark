<?php

namespace App\Modules\School\HostelManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum HostelAllocationPermissions: string implements ModelPermission
{
    case VIEW_HOSTEL_ALLOCATIONS = 'hostel-allocations.view';
    case CREATE_HOSTEL_ALLOCATIONS = 'hostel-allocations.create';
    case EDIT_HOSTEL_ALLOCATIONS = 'hostel-allocations.edit';
    case DELETE_HOSTEL_ALLOCATIONS = 'hostel-allocations.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_HOSTEL_ALLOCATIONS => 'View hostel allocations',
            self::CREATE_HOSTEL_ALLOCATIONS => 'Create new hostel allocations',
            self::EDIT_HOSTEL_ALLOCATIONS => 'Edit existing hostel allocations',
            self::DELETE_HOSTEL_ALLOCATIONS => 'Delete hostel allocations',
        };
    }

    public function module(): ?ModuleEnum
    {
        return ModuleEnum::HOSTEL_MANAGEMENT;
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
