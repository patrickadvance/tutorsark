<?php

namespace App\Modules\School\AttendanceManagement\Policies;

use App\Modules\School\AttendanceManagement\Models\CalendarEvent;
use App\Models\User;

class CalendarEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('calendar-event.view');
    }

    public function view(User $user, CalendarEvent $calendarEvent): bool
    {
        return $user->hasPermissionTo('calendar-event.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('calendar-event.create');
    }

    public function update(User $user, CalendarEvent $calendarEvent): bool
    {
        return $user->hasPermissionTo('calendar-event.edit');
    }

    public function delete(User $user, CalendarEvent $calendarEvent): bool
    {
        return $user->hasPermissionTo('calendar-event.delete');
    }
}
