<?php

namespace App\Modules\School\AttendanceManagement\Policies;

use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Models\User;
use App\Modules\School\AttendanceManagement\Models\Attendance;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(AttendancePermissions::VIEW_ATTENDANCE->value);
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $user->hasPermissionTo(AttendancePermissions::VIEW_ATTENDANCE->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(AttendancePermissions::CREATE_ATTENDANCE->value);
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $user->hasPermissionTo(AttendancePermissions::EDIT_ATTENDANCE->value);
    }

    public function delete(User $user, Attendance $attendance): bool
    {
        return $user->hasPermissionTo(AttendancePermissions::DELETE_ATTENDANCE->value);
    }
}
