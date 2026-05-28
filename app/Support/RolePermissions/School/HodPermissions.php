<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\ClassManagement\Permissions\AcademicClassPermissions;
use App\Modules\School\StaffManagement\Permissions\DepartmentPermissions;
use App\Modules\School\StaffManagement\Permissions\StaffProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Contracts\RolePermissionSet;

class HodPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            DepartmentPermissions::VIEW_DEPARTMENTS,
            DepartmentPermissions::EDIT_DEPARTMENTS,
            StaffProfilePermissions::VIEW_STAFF_PROFILES,
            StaffProfilePermissions::EDIT_STAFF_PROFILES,
            AttendancePermissions::VIEW_ATTENDANCE,
            AttendancePermissions::CREATE_ATTENDANCE,
            AttendancePermissions::EDIT_ATTENDANCE,
            SubjectPermissions::VIEW_SUBJECTS,
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            AcademicClassPermissions::VIEW_ACADEMIC_CLASSES,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            TimetablePermissions::VIEW_TIMETABLES,
            TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
