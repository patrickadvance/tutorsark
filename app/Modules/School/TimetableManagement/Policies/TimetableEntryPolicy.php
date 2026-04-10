<?php

namespace App\Modules\School\TimetableManagement\Policies;

use App\Models\User;
use App\Modules\School\TimetableManagement\Models\TimetableEntry;

class TimetableEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('timetable.view');
    }

    public function view(User $user, TimetableEntry $entry): bool
    {
        return $user->hasPermissionTo('timetable.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('timetable.create');
    }

    public function update(User $user, TimetableEntry $entry): bool
    {
        return $user->hasPermissionTo('timetable.edit');
    }

    public function delete(User $user, TimetableEntry $entry): bool
    {
        return $user->hasPermissionTo('timetable.delete');
    }
}
