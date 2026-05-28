<?php

namespace App\Support\RolePermissions\School;

use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\ResultManagement\Permissions\GradingScalePermissions;
use App\Modules\School\ResultManagement\Permissions\GradingSystemPermissions;
use App\Modules\School\ResultManagement\Permissions\ScorePermissions;
use App\Modules\School\ResultManagement\Permissions\ScoreTypePermissions;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectPermissions;
use App\Modules\School\SubjectManagement\Permissions\TextbookPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Contracts\RolePermissionSet;

class SubjectHeadPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            SubjectPermissions::VIEW_SUBJECTS,
            SubjectPermissions::CREATE_SUBJECTS,
            SubjectPermissions::EDIT_SUBJECTS,
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            SubjectAllocationPermissions::CREATE_SUBJECT_ALLOCATIONS,
            SubjectAllocationPermissions::EDIT_SUBJECT_ALLOCATIONS,
            SubjectAllocationPermissions::DELETE_SUBJECT_ALLOCATIONS,
            TextbookPermissions::VIEW_TEXTBOOKS,
            ScorePermissions::VIEW_SCORES,
            ScorePermissions::CREATE_SCORES,
            ScorePermissions::EDIT_SCORES,
            ScorePermissions::DELETE_SCORES,
            StudentResultPermissions::VIEW_STUDENT_RESULTS,
            StudentResultPermissions::CREATE_STUDENT_RESULTS,
            StudentResultPermissions::EDIT_STUDENT_RESULTS,
            GradingScalePermissions::VIEW_GRADING_SCALES,
            GradingSystemPermissions::VIEW_GRADING_SYSTEMS,
            ScoreTypePermissions::VIEW_SCORE_TYPES,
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
