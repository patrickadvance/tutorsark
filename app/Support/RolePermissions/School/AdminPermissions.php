<?php

namespace App\Support\RolePermissions\School;

use App\Contracts\RolePermissionSet;
use App\Modules\School\AnnouncementManagement\Permissions\AnnouncementPermissions;
use App\Modules\School\AttendanceManagement\Permissions\AttendancePermissions;
use App\Modules\School\AttendanceManagement\Permissions\CalendarEventPermissions;
use App\Modules\School\ClassManagement\Permissions\AcademicClassPermissions;
use App\Modules\School\ClassManagement\Permissions\ClassArmPermissions;
use App\Modules\School\ClassManagement\Permissions\ClassRoomPermissions;
use App\Modules\School\ClassManagement\Permissions\DivisionPermissions;
use App\Modules\School\ClassManagement\Permissions\SchoolClassPermissions;
use App\Modules\School\FinanceManagement\Permissions\FeeStructurePermissions;
use App\Modules\School\FinanceManagement\Permissions\FeeTypePermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoiceItemPermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoicePermissions;
use App\Modules\School\FinanceManagement\Permissions\InvoiceRefundPermissions;
use App\Modules\School\FinanceManagement\Permissions\PaymentPermissions;
use App\Modules\School\ResultManagement\Permissions\GradingScalePermissions;
use App\Modules\School\ResultManagement\Permissions\GradingSystemPermissions;
use App\Modules\School\ResultManagement\Permissions\ScorePermissions;
use App\Modules\School\ResultManagement\Permissions\ScoreTypePermissions;
use App\Modules\School\ResultManagement\Permissions\StudentResultPermissions;
use App\Modules\School\SessionManagement\Permissions\AcademicSessionPermissions;
use App\Modules\School\SessionManagement\Permissions\TermPermissions;
use App\Modules\School\StaffManagement\Permissions\DepartmentPermissions;
use App\Modules\School\StaffManagement\Permissions\StaffProfilePermissions;
use App\Modules\School\StudentManagement\Permissions\AcademicStudentPermissions;
use App\Modules\School\StudentManagement\Permissions\GuardianPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentCommunicationPermissions;
use App\Modules\School\StudentManagement\Permissions\StudentProfilePermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectAllocationPermissions;
use App\Modules\School\SubjectManagement\Permissions\SubjectPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetableEntryPermissions;
use App\Modules\School\TimetableManagement\Permissions\TimetablePermissions;
use App\Modules\School\UserManagement\Permissions\PermissionPermissions;
use App\Modules\School\UserManagement\Permissions\ProfilePermissions;
use App\Modules\School\UserManagement\Permissions\RolePermissions;
use App\Modules\School\UserManagement\Permissions\UserInvitationPermissions;
use App\Modules\School\UserManagement\Permissions\UserPermissions;

class AdminPermissions implements RolePermissionSet
{
    public function permissions(): array
    {
        return [
            // Admissions
            // Attendance & Calendar
            AttendancePermissions::VIEW_ATTENDANCE,
            AttendancePermissions::CREATE_ATTENDANCE,
            AttendancePermissions::EDIT_ATTENDANCE,
            AttendancePermissions::DELETE_ATTENDANCE,
            CalendarEventPermissions::VIEW_CALENDAR_EVENTS,
            CalendarEventPermissions::CREATE_CALENDAR_EVENTS,
            CalendarEventPermissions::EDIT_CALENDAR_EVENTS,
            CalendarEventPermissions::DELETE_CALENDAR_EVENTS,
            // Authorization
            RolePermissions::VIEW_ROLES,
            RolePermissions::CREATE_ROLES,
            RolePermissions::EDIT_ROLES,
            RolePermissions::DELETE_ROLES,
            PermissionPermissions::VIEW_PERMISSIONS,
            // Class structure
            AcademicClassPermissions::VIEW_ACADEMIC_CLASSES,
            AcademicClassPermissions::CREATE_ACADEMIC_CLASSES,
            AcademicClassPermissions::EDIT_ACADEMIC_CLASSES,
            AcademicClassPermissions::DELETE_ACADEMIC_CLASSES,
            ClassArmPermissions::VIEW_CLASS_ARMS,
            ClassArmPermissions::CREATE_CLASS_ARMS,
            ClassArmPermissions::EDIT_CLASS_ARMS,
            ClassArmPermissions::DELETE_CLASS_ARMS,
            ClassRoomPermissions::VIEW_CLASS_ROOMS,
            ClassRoomPermissions::CREATE_CLASS_ROOMS,
            ClassRoomPermissions::EDIT_CLASS_ROOMS,
            ClassRoomPermissions::DELETE_CLASS_ROOMS,
            DivisionPermissions::VIEW_DIVISIONS,
            DivisionPermissions::CREATE_DIVISIONS,
            DivisionPermissions::EDIT_DIVISIONS,
            DivisionPermissions::DELETE_DIVISIONS,
            SchoolClassPermissions::VIEW_CLASSES,
            SchoolClassPermissions::CREATE_CLASSES,
            SchoolClassPermissions::EDIT_CLASSES,
            SchoolClassPermissions::DELETE_CLASSES,
            // Documents
            // ID Cards
            // Results
            GradingScalePermissions::VIEW_GRADING_SCALES,
            GradingScalePermissions::CREATE_GRADING_SCALES,
            GradingScalePermissions::EDIT_GRADING_SCALES,
            GradingScalePermissions::DELETE_GRADING_SCALES,
            GradingSystemPermissions::VIEW_GRADING_SYSTEMS,
            GradingSystemPermissions::CREATE_GRADING_SYSTEMS,
            GradingSystemPermissions::EDIT_GRADING_SYSTEMS,
            GradingSystemPermissions::DELETE_GRADING_SYSTEMS,
            ScorePermissions::VIEW_SCORES,
            ScorePermissions::CREATE_SCORES,
            ScorePermissions::EDIT_SCORES,
            ScorePermissions::DELETE_SCORES,
            ScoreTypePermissions::VIEW_SCORE_TYPES,
            ScoreTypePermissions::CREATE_SCORE_TYPES,
            ScoreTypePermissions::EDIT_SCORE_TYPES,
            ScoreTypePermissions::DELETE_SCORE_TYPES,
            StudentResultPermissions::VIEW_STUDENT_RESULTS,
            StudentResultPermissions::CREATE_STUDENT_RESULTS,
            StudentResultPermissions::EDIT_STUDENT_RESULTS,
            StudentResultPermissions::DELETE_STUDENT_RESULTS,
            // Sessions & Terms
            AcademicSessionPermissions::VIEW_ACADEMIC_SESSIONS,
            AcademicSessionPermissions::CREATE_ACADEMIC_SESSIONS,
            AcademicSessionPermissions::EDIT_ACADEMIC_SESSIONS,
            AcademicSessionPermissions::DELETE_ACADEMIC_SESSIONS,
            AcademicSessionPermissions::ACTIVATE_ACADEMIC_SESSIONS,
            TermPermissions::VIEW_TERMS,
            TermPermissions::CREATE_TERMS,
            TermPermissions::EDIT_TERMS,
            TermPermissions::DELETE_TERMS,
            TermPermissions::ACTIVATE_TERMS,
            // Staff
            DepartmentPermissions::VIEW_DEPARTMENTS,
            DepartmentPermissions::CREATE_DEPARTMENTS,
            DepartmentPermissions::EDIT_DEPARTMENTS,
            DepartmentPermissions::DELETE_DEPARTMENTS,
            StaffProfilePermissions::VIEW_STAFF_PROFILES,
            StaffProfilePermissions::CREATE_STAFF_PROFILES,
            StaffProfilePermissions::EDIT_STAFF_PROFILES,
            StaffProfilePermissions::DELETE_STAFF_PROFILES,
            // Students
            AcademicStudentPermissions::VIEW_ACADEMIC_STUDENTS,
            AcademicStudentPermissions::CREATE_ACADEMIC_STUDENTS,
            AcademicStudentPermissions::EDIT_ACADEMIC_STUDENTS,
            AcademicStudentPermissions::DELETE_ACADEMIC_STUDENTS,
            GuardianPermissions::VIEW_GUARDIANS,
            GuardianPermissions::EDIT_GUARDIANS,
            StudentCommunicationPermissions::VIEW_STUDENT_COMMUNICATIONS,
            StudentCommunicationPermissions::EDIT_STUDENT_COMMUNICATIONS,
            StudentProfilePermissions::VIEW_STUDENT_PROFILES,
            StudentProfilePermissions::CREATE_STUDENT_PROFILES,
            StudentProfilePermissions::EDIT_STUDENT_PROFILES,
            StudentProfilePermissions::DELETE_STUDENT_PROFILES,
            // Subjects
            SubjectAllocationPermissions::VIEW_SUBJECT_ALLOCATIONS,
            SubjectAllocationPermissions::CREATE_SUBJECT_ALLOCATIONS,
            SubjectAllocationPermissions::EDIT_SUBJECT_ALLOCATIONS,
            SubjectAllocationPermissions::DELETE_SUBJECT_ALLOCATIONS,
            SubjectPermissions::VIEW_SUBJECTS,
            SubjectPermissions::CREATE_SUBJECTS,
            SubjectPermissions::EDIT_SUBJECTS,
            SubjectPermissions::DELETE_SUBJECTS,
            // Timetable
            TimetablePermissions::VIEW_TIMETABLES,
            TimetablePermissions::CREATE_TIMETABLES,
            TimetablePermissions::EDIT_TIMETABLES,
            TimetablePermissions::DELETE_TIMETABLES,
            TimetableEntryPermissions::VIEW_TIMETABLE_ENTRIES,
            TimetableEntryPermissions::CREATE_TIMETABLE_ENTRIES,
            TimetableEntryPermissions::EDIT_TIMETABLE_ENTRIES,
            TimetableEntryPermissions::DELETE_TIMETABLE_ENTRIES,
            // Transport
            InvoicePermissions::VIEW_INVOICES,
            InvoicePermissions::CREATE_INVOICES,
            InvoicePermissions::EDIT_INVOICES,
            InvoicePermissions::CANCEL_INVOICES,
            InvoiceItemPermissions::VIEW_INVOICE_ITEMS,
            InvoiceItemPermissions::DISCOUNT_INVOICE_ITEM,
            InvoiceItemPermissions::WAIVE_INVOICE_ITEM,
            InvoiceRefundPermissions::VIEW_INVOICE_REFUNDS,
            InvoiceRefundPermissions::CREATE_INVOICE_REFUNDS,
            InvoiceRefundPermissions::APPROVE_INVOICE_REFUNDS,
            InvoiceRefundPermissions::REJECT_INVOICE_REFUNDS,
            InvoiceRefundPermissions::PROCESS_INVOICE_REFUNDS,
            InvoiceRefundPermissions::DELETE_INVOICE_REFUNDS,
            PaymentPermissions::VIEW_PAYMENTS,
            PaymentPermissions::CREATE_PAYMENTS,
            PaymentPermissions::EDIT_PAYMENTS,
            PaymentPermissions::DELETE_PAYMENTS,
            FeeStructurePermissions::VIEW_FEE_STRUCTURES,
            FeeStructurePermissions::CREATE_FEE_STRUCTURES,
            FeeStructurePermissions::EDIT_FEE_STRUCTURES,
            FeeStructurePermissions::DELETE_FEE_STRUCTURES,
            FeeStructurePermissions::RESTORE_FEE_STRUCTURES,
            FeeStructurePermissions::MANAGE_FEE_STRUCTURE,
            FeeTypePermissions::VIEW_FEE_TYPES,
            FeeTypePermissions::CREATE_FEE_TYPES,
            FeeTypePermissions::EDIT_FEE_TYPES,
            FeeTypePermissions::DELETE_FEE_TYPES,
            FeeTypePermissions::RESTORE_FEE_TYPES,
            // Form Management
            // Users & Profiles
            ProfilePermissions::VIEW_PROFILES,
            ProfilePermissions::EDIT_PROFILES,
            UserInvitationPermissions::VIEW_INVITATIONS,
            UserInvitationPermissions::SEND_INVITATIONS,
            UserInvitationPermissions::CANCEL_INVITATIONS,
            UserInvitationPermissions::RESEND_INVITATIONS,
            UserPermissions::VIEW_USERS,
            UserPermissions::CREATE_USERS,
            UserPermissions::EDIT_USERS,
            UserPermissions::DELETE_USERS,
            // Announcements
            AnnouncementPermissions::VIEW_ANNOUNCEMENTS,
            AnnouncementPermissions::CREATE_ANNOUNCEMENTS,
            AnnouncementPermissions::EDIT_ANNOUNCEMENTS,
            AnnouncementPermissions::DELETE_ANNOUNCEMENTS,
        ];
    }
}
