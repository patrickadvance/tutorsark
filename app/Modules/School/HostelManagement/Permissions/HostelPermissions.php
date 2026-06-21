<?php

namespace App\Modules\School\HostelManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum HostelPermissions: string implements ModelPermission
{
    case VIEW_HOSTELS = 'hostels.view';
    case CREATE_HOSTELS = 'hostels.create';
    case EDIT_HOSTELS = 'hostels.edit';
    case DELETE_HOSTELS = 'hostels.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_HOSTELS => 'View hostels',
            self::CREATE_HOSTELS => 'Create new hostels',
            self::EDIT_HOSTELS => 'Edit existing hostels',
            self::DELETE_HOSTELS => 'Delete hostels',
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
