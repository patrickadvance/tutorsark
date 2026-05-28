<?php

namespace App\Modules\School\TransportManagement\Policies;

use App\Models\User;
use App\Modules\School\TransportManagement\Models\TransportTrip;
use App\Modules\School\TransportManagement\Permissions\TransportTripPermissions;

class TransportTripPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(TransportTripPermissions::VIEW_TRANSPORT_TRIPS->value);
    }

    public function view(User $user, TransportTrip $trip): bool
    {
        return $user->can(TransportTripPermissions::VIEW_TRANSPORT_TRIPS->value);
    }

    public function create(User $user): bool
    {
        return $user->can(TransportTripPermissions::CREATE_TRANSPORT_TRIPS->value);
    }

    public function update(User $user, TransportTrip $trip): bool
    {
        return $user->can(TransportTripPermissions::EDIT_TRANSPORT_TRIPS->value);
    }

    public function delete(User $user, TransportTrip $trip): bool
    {
        return $user->can(TransportTripPermissions::DELETE_TRANSPORT_TRIPS->value);
    }

    public function markAttendance(User $user, TransportTrip $trip): bool
    {
        return $user->can(TransportTripPermissions::MARK_TRIP_ATTENDANCE->value);
    }
}
