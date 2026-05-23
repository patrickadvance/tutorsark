<?php

namespace App\Modules\School\TransportManagement\Policies;

use App\Models\User;
use App\Modules\School\TransportManagement\Models\TransportRoute;
use App\Modules\School\TransportManagement\Permissions\TransportRoutePermissions;

class TransportRoutePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(TransportRoutePermissions::VIEW_TRANSPORT_ROUTES->value);
    }

    public function view(User $user, TransportRoute $transportRoute): bool
    {
        return $user->hasPermissionTo(TransportRoutePermissions::VIEW_TRANSPORT_ROUTES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(TransportRoutePermissions::CREATE_TRANSPORT_ROUTES->value);
    }

    public function update(User $user, TransportRoute $transportRoute): bool
    {
        return $user->hasPermissionTo(TransportRoutePermissions::EDIT_TRANSPORT_ROUTES->value);
    }

    public function delete(User $user, TransportRoute $transportRoute): bool
    {
        return false;
    }

    public function restore(User $user, TransportRoute $transportRoute): bool
    {
        return $user->hasPermissionTo(TransportRoutePermissions::EDIT_TRANSPORT_ROUTES->value);
    }

    public function forceDelete(User $user, TransportRoute $transportRoute): bool
    {
        return false;
    }
}
