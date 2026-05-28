<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\ClassManagement\Permissions\AcademicClassPermissions;
use App\Modules\School\ClassManagement\Permissions\DivisionPermissions;
use App\Modules\School\ResultManagement\Permissions\ScorePermissions;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Contracts\RolePermissionSet;

class DivisionHeadPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            DivisionPermissions::VIEW_DIVISIONS,
            DivisionPermissions::EDIT_DIVISIONS,
            AcademicClassPermissions::VIEW_ACADEMIC_CLASSES,
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS,
            AttendancePermissions::VIEW_ATTENDANCE,
            AttendancePermissions::CREATE_ATTENDANCE,
            AttendancePermissions::EDIT_ATTENDANCE,
            ScorePermissions::VIEW_SCORES,
            StudentResultPermissions::VIEW_STUDENT_RESULTS,
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            SubjectPermissions::VIEW_SUBJECTS,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            TimetablePermissions::VIEW_TIMETABLES,
            TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES,
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
