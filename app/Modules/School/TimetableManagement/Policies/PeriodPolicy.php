<?php

namespace App\Modules\School\TimetableManagement\Policies;

use App\Modules\School\TimetableManagement\Permissions\PeriodPermissions;
use App\Models\User;
use App\Modules\School\TimetableManagement\Models\Period;

class PeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(PeriodPermissions::VIEW_PERIODS->value);
    }

    public function view(User $user, Period $period): bool
    {
        return $user->hasPermissionTo(PeriodPermissions::VIEW_PERIODS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(PeriodPermissions::CREATE_PERIODS->value);
    }

    public function update(User $user, Period $period): bool
    {
        return $user->hasPermissionTo(PeriodPermissions::EDIT_PERIODS->value);
    }

    public function delete(User $user, Period $period): bool
    {
        return $user->hasPermissionTo(PeriodPermissions::DELETE_PERIODS->value);
    }
}
