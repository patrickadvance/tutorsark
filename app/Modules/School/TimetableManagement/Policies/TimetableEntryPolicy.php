<?php

namespace App\Modules\School\TimetableManagement\Policies;

use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Models\User;
use App\Modules\School\TimetableManagement\Models\TimetableEntry;

class TimetableEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES->value);
    }

    public function view(User $user, TimetableEntry $entry): bool
    {
        return $user->hasPermissionTo(TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(TimetableEntryPermissions::CREATE_TIMETABLE_ENTRIES->value);
    }

    public function update(User $user, TimetableEntry $entry): bool
    {
        return $user->hasPermissionTo(TimetableEntryPermissions::EDIT_TIMETABLE_ENTRIES->value);
    }

    public function delete(User $user, TimetableEntry $entry): bool
    {
        return $user->hasPermissionTo(TimetableEntryPermissions::DELETE_TIMETABLE_ENTRIES->value);
    }
}
