<?php

namespace App\Modules\School\TransportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TransportTripPermissions: string implements ModelPermission
{
    case VIEW_TRANSPORT_TRIPS    = 'transport-trips.view';
    case CREATE_TRANSPORT_TRIPS  = 'transport-trips.create';
    case EDIT_TRANSPORT_TRIPS    = 'transport-trips.edit';
    case DELETE_TRANSPORT_TRIPS  = 'transport-trips.delete';
    case MARK_TRIP_ATTENDANCE    = 'transport-trips.mark-attendance';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TRANSPORT_TRIPS   => 'View transport trips',
            self::CREATE_TRANSPORT_TRIPS => 'Create transport trips',
            self::EDIT_TRANSPORT_TRIPS   => 'Edit transport trip details and status',
            self::DELETE_TRANSPORT_TRIPS => 'Delete transport trips',
            self::MARK_TRIP_ATTENDANCE   => 'Mark attendance on a transport trip roster',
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
