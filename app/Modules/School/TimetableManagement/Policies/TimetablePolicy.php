<?php

namespace App\Modules\School\TimetableManagement\Policies;

use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Models\User;
use App\Modules\School\TimetableManagement\Models\Timetable;

class TimetablePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(TimetablePermissions::VIEW_TIMETABLES->value);
    }

    public function view(User $user, Timetable $timetable): bool
    {
        return $user->hasPermissionTo(TimetablePermissions::VIEW_TIMETABLES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(TimetablePermissions::CREATE_TIMETABLES->value);
    }

    public function update(User $user, Timetable $timetable): bool
    {
        return $user->hasPermissionTo(TimetablePermissions::EDIT_TIMETABLES->value);
    }

    public function delete(User $user, Timetable $timetable): bool
    {
        return $user->hasPermissionTo(TimetablePermissions::DELETE_TIMETABLES->value);
    }
}
