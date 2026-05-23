<?php

namespace App\Modules\School\TransportManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TransportRoutePermissions: string implements ModelPermission
{
    case VIEW_TRANSPORT_ROUTES = 'transport-routes.view';
    case CREATE_TRANSPORT_ROUTES = 'transport-routes.create';
    case EDIT_TRANSPORT_ROUTES = 'transport-routes.edit';
    case DELETE_TRANSPORT_ROUTES = 'transport-routes.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TRANSPORT_ROUTES => 'View transport routes',
            self::CREATE_TRANSPORT_ROUTES => 'Create new transport routes',
            self::EDIT_TRANSPORT_ROUTES => 'Edit existing transport routes',
            self::DELETE_TRANSPORT_ROUTES => 'Delete transport routes',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_TRANSPORT_ROUTES,
            self::CREATE_TRANSPORT_ROUTES,
            self::EDIT_TRANSPORT_ROUTES,
            self::DELETE_TRANSPORT_ROUTES => ModuleEnum::TRANSPORT_MANAGEMENT,
        };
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
