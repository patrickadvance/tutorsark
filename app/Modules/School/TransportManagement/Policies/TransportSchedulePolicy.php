<?php

namespace App\Modules\School\TransportManagement\Policies;

use App\Models\User;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use App\Modules\School\TransportManagement\Permissions\TransportSchedulePermissions;

class TransportSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(TransportSchedulePermissions::VIEW_TRANSPORT_SCHEDULES->value);
    }

    public function view(User $user, TransportSchedule $schedule): bool
    {
        return $user->can(TransportSchedulePermissions::VIEW_TRANSPORT_SCHEDULES->value);
    }

    public function create(User $user): bool
    {
        return $user->can(TransportSchedulePermissions::CREATE_TRANSPORT_SCHEDULES->value);
    }

    public function update(User $user, TransportSchedule $schedule): bool
    {
        return $user->can(TransportSchedulePermissions::EDIT_TRANSPORT_SCHEDULES->value);
    }

    public function delete(User $user, TransportSchedule $schedule): bool
    {
        return $user->can(TransportSchedulePermissions::DELETE_TRANSPORT_SCHEDULES->value);
    }

    public function restore(User $user, TransportSchedule $schedule): bool
    {
        return $user->can(TransportSchedulePermissions::EDIT_TRANSPORT_SCHEDULES->value);
    }

    public function forceDelete(User $user, TransportSchedule $schedule): bool
    {
        return false;
    }
}
