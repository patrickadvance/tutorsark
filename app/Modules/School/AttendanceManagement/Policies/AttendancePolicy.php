<?php

namespace App\Modules\School\AttendanceManagement\Policies;

use App\Models\User;
use App\Modules\School\AttendanceManagement\Models\Attendance;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('attendance.view');
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $user->hasPermissionTo('attendance.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('attendance.create');
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $user->hasPermissionTo('attendance.edit');
    }

    public function delete(User $user, Attendance $attendance): bool
    {
        return $user->hasPermissionTo('attendance.delete');
    }
}
