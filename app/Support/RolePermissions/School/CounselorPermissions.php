<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\DocumentManagement\Permissions\DocumentPermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\GuardianPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentCommunicationPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Contracts\RolePermissionSet;

class CounselorPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            StudentCommunicationPermissions::VIEW_STUDENT_COMMUNICATIONS,
            StudentCommunicationPermissions::EDIT_STUDENT_COMMUNICATIONS,
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS,
            GuardianPermissions::VIEW_GUARDIANS,
            DocumentPermissions::VIEW_DOCUMENTS,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
