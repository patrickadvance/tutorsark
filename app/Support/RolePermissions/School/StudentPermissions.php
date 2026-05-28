<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\PaymentManagement\Permissions\InvoicePermissions;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\SubjectManagement\Permissions\TextbookPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Contracts\RolePermissionSet;

class StudentPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            StudentResultPermissions::VIEW_STUDENT_RESULTS,
            AttendancePermissions::VIEW_ATTENDANCE,
            TimetablePermissions::VIEW_TIMETABLES,
            TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES,
            TextbookPermissions::VIEW_TEXTBOOKS,
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
            InvoicePermissions::VIEW_INVOICES,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
        ];
    }
}
