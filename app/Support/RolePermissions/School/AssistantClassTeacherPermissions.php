<?php

namespace App\Support\RolePermissions\School;

use App\Contracts\RolePermissionSet;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\ClassManagement\Permissions\AcademicClassPermissions;
use App\Modules\School\LibraryManagement\Permissions\BookPermissions;
use App\Modules\School\ResultManagement\Permissions\ScorePermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;

class AssistantClassTeacherPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            AcademicClassPermissions::VIEW_ACADEMIC_CLASSES,
            AttendancePermissions::VIEW_ATTENDANCE,
            AttendancePermissions::CREATE_ATTENDANCE,
            AttendancePermissions::EDIT_ATTENDANCE,
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS,
            ScorePermissions::VIEW_SCORES,
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            BookPermissions::VIEW_BOOKS,
            TimetablePermissions::VIEW_TIMETABLES,
            TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
