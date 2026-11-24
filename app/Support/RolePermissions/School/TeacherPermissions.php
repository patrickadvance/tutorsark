<?php

namespace App\Support\RolePermissions\School;

use App\Contracts\RolePermissionSet;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\ClassManagement\Permissions\AcademicClassPermissions;
use App\Modules\School\LibraryManagement\Permissions\BookPermissions;
use App\Modules\School\ResultManagement\Permissions\ScorePermissions;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;

/**
 * Proposal role "Teacher": the base teaching role. Records attendance and scores
 * (grading) and reads the pupil, timetable and result data needed to teach.
 * Cannot enrol, delete or publish results, or touch fees.
 */
class TeacherPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            AcademicClassPermissions::VIEW_ACADEMIC_CLASSES,
            // Attendance
            AttendancePermissions::VIEW_ATTENDANCE,
            AttendancePermissions::CREATE_ATTENDANCE,
            AttendancePermissions::EDIT_ATTENDANCE,
            // Grading
            ScorePermissions::VIEW_SCORES,
            ScorePermissions::CREATE_SCORES,
            ScorePermissions::EDIT_SCORES,
            StudentResultPermissions::VIEW_STUDENT_RESULTS,
            // Pupils (read only)
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS,
            // Teaching context
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            TimetablePermissions::VIEW_TIMETABLES,
            TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            BookPermissions::VIEW_BOOKS,
            // Communication
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            // Own profile
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
