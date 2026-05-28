<?php

namespace App\Support\RolePermissions\School;

use App\Contracts\RolePermissionSet;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\TransportManagement\Permissions\DriverProfilePermissions;
use App\Modules\School\TransportManagement\Permissions\TransportSchedulePermissions;
use App\Modules\School\TransportManagement\Permissions\TransportRoutePermissions;
use App\Modules\School\TransportManagement\Permissions\VehiclePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\TransportManagement\Permissions\TransportEnrollmentPermissions;

class DriverPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            TimetablePermissions::VIEW_TIMETABLES,
            TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
            DriverProfilePermissions::VIEW_DRIVER_PROFILES,
            VehiclePermissions::VIEW_VEHICLES,
            TransportRoutePermissions::VIEW_TRANSPORT_ROUTES,
            TransportSchedulePermissions::VIEW_TRANSPORT_SCHEDULES,
            TransportEnrollmentPermissions::VIEW_TRANSPORT_ENROLLMENTS,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
        ];
    }
}
