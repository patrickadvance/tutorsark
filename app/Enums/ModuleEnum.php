<?php

namespace App\Enums;

enum ModuleEnum: string
{
    // Main System Modules (aligned with PermissionEnum)
    case USER_MANAGEMENT = 'user-management';
    case AUTHORIZATION_MANAGEMENT = 'authorization-management';
    case STUDENT_MANAGEMENT = 'student-management';
    case FEES_MANAGEMENT = 'fees-management';
    case FINANCE_MANAGEMENT = 'finance-management';
    case SESSION_MANAGEMENT = 'session-management';
    case CLASS_MANAGEMENT = 'class-management';
    case SCHOOL_SYSTEM_SETTINGS = 'school-system-settings';
    case STAFF_MANAGEMENT = 'staff-management';
    case FORM_MANAGEMENT = 'form-management';
    case ADMISSION_MANAGEMENT = 'admission-management';
    case ATTENDANCE_MANAGEMENT = 'attendance-management';
    case DOCUMENT_MANAGEMENT = 'document-management';
    case ID_CARD_MANAGEMENT = 'id-card-management';
    case RESULT_MANAGEMENT = 'result-management';
    case SUBJECT_MANAGEMENT = 'subject-management';
    case TIMETABLE_MANAGEMENT = 'timetable-management';
    case SUBSCRIPTION_MANAGEMENT = 'subscription-management';
    case ANNOUNCEMENT_MANAGEMENT = 'announcement-management';
    case TRANSPORT_MANAGEMENT = 'transport-management';
    case LIBRARY_MANAGEMENT = 'library-management';
    case HOSTEL_MANAGEMENT = 'hostel-management';

    public function label(): string
    {
        return match ($this) {
            self::USER_MANAGEMENT => 'User Management',
            self::AUTHORIZATION_MANAGEMENT => 'Authorization Management',
            self::STUDENT_MANAGEMENT => 'Student Management',
            self::FEES_MANAGEMENT => 'Fees Management',
            self::FINANCE_MANAGEMENT => 'Finance Management',
            self::SESSION_MANAGEMENT => 'Session Management',
            self::CLASS_MANAGEMENT => 'Class Management',
            self::SCHOOL_SYSTEM_SETTINGS => 'School System Settings',
            self::STAFF_MANAGEMENT => 'Staff Management',
            self::FORM_MANAGEMENT => 'Form Management',
            self::ADMISSION_MANAGEMENT => 'Admission Management',
            self::ATTENDANCE_MANAGEMENT => 'Attendance Management',
            self::DOCUMENT_MANAGEMENT => 'Document Management',
            self::ID_CARD_MANAGEMENT => 'ID Card Management',
            self::RESULT_MANAGEMENT => 'Result Management',
            self::SUBJECT_MANAGEMENT => 'Subject Management',
            self::TIMETABLE_MANAGEMENT => 'Timetable Management',
            self::SUBSCRIPTION_MANAGEMENT => 'Subscription Management',
            self::ANNOUNCEMENT_MANAGEMENT => 'Announcement Management',
            self::TRANSPORT_MANAGEMENT => 'Transport Management',
            self::LIBRARY_MANAGEMENT => 'Library Management',
            self::HOSTEL_MANAGEMENT => 'Hostel Management',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::USER_MANAGEMENT => 'User accounts and invitations',
            self::AUTHORIZATION_MANAGEMENT => 'Roles and permissions management',
            self::STUDENT_MANAGEMENT => 'Student profiles and academic records',
            self::FEES_MANAGEMENT => 'Fee types, structures, invoices, payments, and refunds',
            self::FINANCE_MANAGEMENT => 'Payment records, confirmations, and payment history',
            self::SESSION_MANAGEMENT => 'Academic sessions and terms management',
            self::CLASS_MANAGEMENT => 'Divisions, school classes, class arms, and classrooms',
            self::SCHOOL_SYSTEM_SETTINGS => 'School-level system configuration and feature settings',
            self::STAFF_MANAGEMENT => 'Staff profiles, departments, and role assignments',
            self::FORM_MANAGEMENT => 'Custom form builder, submissions, and response management',
            self::ADMISSION_MANAGEMENT => 'Admission applications, reviews, and enrolment processing',
            self::ATTENDANCE_MANAGEMENT => 'Student attendance tracking, records, and summaries',
            self::DOCUMENT_MANAGEMENT => 'File uploads, document requirements, and document management',
            self::ID_CARD_MANAGEMENT => 'ID card issuance, revocation, and management',
            self::RESULT_MANAGEMENT => 'Student results, grading systems, and score management',
            self::SUBJECT_MANAGEMENT => 'Subjects, allocations, and textbooks',
            self::TIMETABLE_MANAGEMENT => 'Timetables, entries, and class periods',
            self::SUBSCRIPTION_MANAGEMENT => 'Subscription plans, billing, and invoice management',
            self::ANNOUNCEMENT_MANAGEMENT => 'Post and deliver announcements to staff, students, and parents',
            self::TRANSPORT_MANAGEMENT => 'Drivers, vehicles, and route operations management',
            self::LIBRARY_MANAGEMENT => 'Books, copies, members, loans, and reservations management',
            self::HOSTEL_MANAGEMENT => 'Hostels, rooms, and boarding allocation management',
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
