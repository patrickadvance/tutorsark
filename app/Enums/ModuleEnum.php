<?php

namespace App\Enums;

enum ModuleEnum: string
{
    // Main System Modules (aligned with PermissionEnum)
    case USER_MANAGEMENT = 'user-management';
    case AUTHORIZATION_MANAGEMENT = 'authorization-management';
    case SCHOOL_MANAGEMENT = 'school-management';
    case STUDENT_MANAGEMENT = 'student-management';
    case TEACHER_MANAGEMENT = 'teacher-management';
    case COURSE_MANAGEMENT = 'course-management';
    case ASSESSMENT_MANAGEMENT = 'assessment-management';
    case FEES_MANAGEMENT = 'fees-management';
    case SESSION_MANAGEMENT = 'session-management';
    case CLASS_MANAGEMENT = 'class-management';
    case SCHOOL_SYSTEM_SETTINGS = 'school-system-settings';
    case STAFF_MANAGEMENT = 'staff-management';
    case FORM_MANAGEMENT = 'form-management';
    case ADMISSION_MANAGEMENT = 'admission-management';
    case ATTENDANCE_MANAGEMENT = 'attendance-management';
    case SYSTEM_ADMINISTRATION = 'system-administration';
    case REPORTING = 'reporting';
    case DOCUMENT_MANAGEMENT = 'document-management';
    case DEVELOPER_ACCESS = 'developer-access';
    case ID_CARD_MANAGEMENT = 'id-card-management';
    case RESULT_MANAGEMENT = 'result-management';
    case SUBJECT_MANAGEMENT = 'subject-management';
    case TIMETABLE_MANAGEMENT = 'timetable-management';
    case SUBSCRIPTION_MANAGEMENT = 'subscription-management';
    case SUPPORT_MANAGEMENT = 'support-management';

    public function label(): string
    {
        return match ($this) {
            self::USER_MANAGEMENT => 'User Management',
            self::AUTHORIZATION_MANAGEMENT => 'Authorization Management',
            self::SCHOOL_MANAGEMENT => 'School Management',
            self::STUDENT_MANAGEMENT => 'Student Management',
            self::TEACHER_MANAGEMENT => 'Teacher Management',
            self::COURSE_MANAGEMENT => 'Course Management',
            self::ASSESSMENT_MANAGEMENT => 'Assessment Management',
            self::FEES_MANAGEMENT => 'Fees Management',
            self::SESSION_MANAGEMENT => 'Session Management',
            self::CLASS_MANAGEMENT => 'Class Management',
            self::SCHOOL_SYSTEM_SETTINGS => 'School System Settings',
            self::STAFF_MANAGEMENT => 'Staff Management',
            self::FORM_MANAGEMENT => 'Form Management',
            self::ADMISSION_MANAGEMENT => 'Admission Management',
            self::ATTENDANCE_MANAGEMENT => 'Attendance Management',
            self::SYSTEM_ADMINISTRATION => 'System Administration',
            self::REPORTING => 'Reporting',
            self::DOCUMENT_MANAGEMENT => 'Document Management',
            self::DEVELOPER_ACCESS => 'Developer Access',
            self::ID_CARD_MANAGEMENT => 'ID Card Management',
            self::RESULT_MANAGEMENT => 'Result Management',
            self::SUBJECT_MANAGEMENT => 'Subject Management',
            self::TIMETABLE_MANAGEMENT => 'Timetable Management',
            self::SUBSCRIPTION_MANAGEMENT => 'Subscription Management',
            self::SUPPORT_MANAGEMENT       => 'Support Management',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::USER_MANAGEMENT => 'User accounts and invitations',
            self::AUTHORIZATION_MANAGEMENT => 'Roles and permissions management',
            self::SCHOOL_MANAGEMENT => 'School information and settings',
            self::STUDENT_MANAGEMENT => 'Student profiles and academic records',
            self::TEACHER_MANAGEMENT => 'Teacher profiles and assignments',
            self::COURSE_MANAGEMENT => 'Courses, lessons, and content',
            self::ASSESSMENT_MANAGEMENT => 'Assessments, exams, and grading',
            self::FEES_MANAGEMENT => 'Fee types, structures, invoices, payments, and refunds',
            self::SESSION_MANAGEMENT => 'Academic sessions and terms management',
            self::CLASS_MANAGEMENT => 'Divisions, school classes, class arms, and classrooms',
            self::SCHOOL_SYSTEM_SETTINGS => 'School-level system configuration and feature settings',
            self::STAFF_MANAGEMENT => 'Staff profiles, departments, and role assignments',
            self::FORM_MANAGEMENT => 'Custom form builder, submissions, and response management',
            self::ADMISSION_MANAGEMENT => 'Admission applications, reviews, and enrolment processing',
            self::ATTENDANCE_MANAGEMENT => 'Student attendance tracking, records, and summaries',
            self::SYSTEM_ADMINISTRATION => 'System settings and configuration',
            self::REPORTING => 'Reports and analytics',
            self::DOCUMENT_MANAGEMENT => 'File uploads, document requirements, and document management',
            self::DEVELOPER_ACCESS => 'OAuth applications, personal access tokens, and API integrations',
            self::ID_CARD_MANAGEMENT => 'ID card issuance, revocation, and management',
            self::RESULT_MANAGEMENT => 'Student results, grading systems, and score management',
            self::SUBJECT_MANAGEMENT => 'Subjects, allocations, and textbooks',
            self::TIMETABLE_MANAGEMENT => 'Timetables, entries, and class periods',
            self::SUBSCRIPTION_MANAGEMENT => 'Subscription plans, billing, and invoice management',
            self::SUPPORT_MANAGEMENT       => 'Helpdesk tickets, categories, and replies',
        };
    }

    public static function toArray(): array
    {
        return array_reduce(
            self::cases(),
            fn ($carry, $case) => $carry + [$case->value => $case->label()],
            []
        );
    }

    public static function withDescriptions(): array
    {
        return array_reduce(
            self::cases(),
            fn ($carry, $case) => $carry + [
                $case->value => [
                    'label' => $case->label(),
                    'description' => $case->description(),
                ],
            ],
            []
        );
    }
}
