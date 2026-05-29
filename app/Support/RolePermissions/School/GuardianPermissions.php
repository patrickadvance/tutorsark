<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoicePermissions;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentCommunicationPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Contracts\RolePermissionSet;

class GuardianPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            StudentResultPermissions::VIEW_STUDENT_RESULTS,
            AttendancePermissions::VIEW_ATTENDANCE,
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            StudentCommunicationPermissions::VIEW_STUDENT_COMMUNICATIONS,
            InvoicePermissions::VIEW_INVOICES,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
