<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\FeesManagement\Permissions\FeeInvoicePermissions;
use App\Modules\School\FeesManagement\Permissions\StudentFeePermissions;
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
            FeeInvoicePermissions::VIEW_FEE_INVOICES,
            StudentFeePermissions::VIEW_STUDENT_FEES,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
