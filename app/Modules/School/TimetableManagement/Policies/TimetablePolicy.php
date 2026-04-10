<?php

namespace App\Modules\School\TimetableManagement\Policies;

use App\Models\User;
use App\Modules\School\TimetableManagement\Models\Timetable;

class TimetablePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('timetable.view');
    }

    public function view(User $user, Timetable $timetable): bool
    {
        return $user->hasPermissionTo('timetable.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('timetable.create');
    }

    public function update(User $user, Timetable $timetable): bool
    {
        return $user->hasPermissionTo('timetable.edit');
    }

    public function delete(User $user, Timetable $timetable): bool
    {
        return $user->hasPermissionTo('timetable.delete');
    }
}
