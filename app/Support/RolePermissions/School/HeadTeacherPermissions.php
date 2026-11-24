<?php

namespace App\Support\RolePermissions\School;

use App\Contracts\RolePermissionSet;
use App\Modules\School\AdmissionManagement\Permissions\AdmissionApplicationPermissions;
use App\Modules\School\AdmissionManagement\Permissions\AdmissionPermissions;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\ClassManagement\Permissions\AcademicClassPermissions;
use App\Modules\School\ClassManagement\Permissions\DivisionPermissions;
use App\Modules\School\LibraryManagement\Permissions\BookPermissions;
use App\Modules\School\ResultManagement\Permissions\GradingSystemPermissions;
use App\Modules\School\ResultManagement\Permissions\ScorePermissions;
use App\Modules\School\ResultManagement\Permissions\ScoreTypePermissions;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;
use App\Modules\School\SessionManagement\Permissions\AcademicSessionPermissions;
use App\Modules\School\SessionManagement\Permissions\TermPermissions;
use App\Modules\School\StaffManagement\Permissions\StaffProfilePermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\GuardianPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentCommunicationPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;

/**
 * Proposal role "Head Teacher": school-wide academic leadership. Everything a teacher
 * can do across all classes, plus publishing results, managing attendance records,
 * announcements and parent communication, and read access to enrolment and staff.
 * No finance, configuration, role management or user administration (School Admin only).
 */
class HeadTeacherPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            // Enrolment (read only)
            AdmissionApplicationPermissions::VIEW_ADMISSION_APPLICATIONS,
            AdmissionPermissions::VIEW_ADMISSIONS,
            AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS,
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            StudentProfilePermissions::EDIT_STUDENT_PROFILES,
            GuardianPermissions::VIEW_GUARDIANS,
            // Attendance
            AttendancePermissions::VIEW_ATTENDANCE,
            AttendancePermissions::CREATE_ATTENDANCE,
            AttendancePermissions::EDIT_ATTENDANCE,
            AttendancePermissions::DELETE_ATTENDANCE,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            CalendarEventPermissions::CREATE_CALENDAR_EVENTS,
            CalendarEventPermissions::EDIT_CALENDAR_EVENTS,
            // Grading & results
            GradingSystemPermissions::VIEW_GRADING_SYSTEMS,
            ScoreTypePermissions::VIEW_SCORE_TYPES,
            ScorePermissions::VIEW_SCORES,
            ScorePermissions::CREATE_SCORES,
            ScorePermissions::EDIT_SCORES,
            StudentResultPermissions::VIEW_STUDENT_RESULTS,
            StudentResultPermissions::CREATE_STUDENT_RESULTS,
            StudentResultPermissions::EDIT_STUDENT_RESULTS,
            // Academic structure (read only)
            AcademicSessionPermissions::VIEW_ACADEMIC_SESSIONS,
            TermPermissions::VIEW_TERMS,
            DivisionPermissions::VIEW_DIVISIONS,
            AcademicClassPermissions::VIEW_ACADEMIC_CLASSES,
            SubjectPermissions::VIEW_SUBJECTS,
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            TimetablePermissions::VIEW_TIMETABLES,
            TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES,
            BookPermissions::VIEW_BOOKS,
            // Staff (read only)
            StaffProfilePermissions::VIEW_STAFF_PROFILES,
            // Communication
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            AnnouncementPermissions::CREATE_ANNOUNCEMENTS,
            AnnouncementPermissions::EDIT_ANNOUNCEMENTS,
            StudentCommunicationPermissions::VIEW_STUDENT_COMMUNICATIONS,
            StudentCommunicationPermissions::EDIT_STUDENT_COMMUNICATIONS,
            // Own profile
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
        ];
    }
}
