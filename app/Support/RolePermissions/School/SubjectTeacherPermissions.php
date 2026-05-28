<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\ResultManagement\Permissions\ScorePermissions;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\SubjectManagement\Permissions\TextbookPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Contracts\RolePermissionSet;

class SubjectTeacherPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            ScorePermissions::VIEW_SCORES,
            ScorePermissions::CREATE_SCORES,
            ScorePermissions::EDIT_SCORES,
            StudentResultPermissions::VIEW_STUDENT_RESULTS,
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            TextbookPermissions::VIEW_TEXTBOOKS,
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS,
            AttendancePermissions::VIEW_ATTENDANCE,
            TimetablePermissions::VIEW_TIMETABLES,
            TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
