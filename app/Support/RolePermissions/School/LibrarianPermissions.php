<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectPermissions;
use App\Modules\School\LibraryManagement\Permissions\BookPermissions;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Contracts\RolePermissionSet;

class LibrarianPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            BookPermissions::VIEW_BOOKS,
            BookPermissions::CREATE_BOOKS,
            BookPermissions::EDIT_BOOKS,
            BookPermissions::DELETE_BOOKS,
            SubjectPermissions::VIEW_SUBJECTS,
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
