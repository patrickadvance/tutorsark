<?php

namespace App\Modules\School\AttendanceManagement\Policies;

use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\AttendanceManagement\Models\CalendarEvent;
use App\Models\User;

class CalendarEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(CalendarEventPermissions::VIEW_CALENDAR_EVENTS->value);
    }

    public function view(User $user, CalendarEvent $calendarEvent): bool
    {
        return $user->hasPermissionTo(CalendarEventPermissions::VIEW_CALENDAR_EVENTS->value);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(CalendarEventPermissions::CREATE_CALENDAR_EVENTS->value);
    }

    public function update(User $user, CalendarEvent $calendarEvent): bool
    {
        return $user->hasPermissionTo(CalendarEventPermissions::EDIT_CALENDAR_EVENTS->value);
    }

    public function delete(User $user, CalendarEvent $calendarEvent): bool
    {
        return $user->hasPermissionTo(CalendarEventPermissions::DELETE_CALENDAR_EVENTS->value);
    }
}
