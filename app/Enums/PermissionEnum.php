<?php

namespace App\Enums;

use App\Enums\ModuleEnum;

enum PermissionEnum: string
{
    // User Management - users.*
    case VIEW_USERS = 'users.view';
    case CREATE_USERS = 'users.create';
    case EDIT_USERS = 'users.edit';
    case DELETE_USERS = 'users.delete';
    case IMPERSONATE_USERS = 'users.impersonate';

    // Invitation Management - invitations.*
    case VIEW_INVITATIONS = 'invitations.view';
    case SEND_INVITATIONS = 'invitations.send';
    case CANCEL_INVITATIONS = 'invitations.cancel';
    case RESEND_INVITATIONS = 'invitations.resend';

    // Role Management - roles.*
    case VIEW_ROLES = 'roles.view';
    case CREATE_ROLES = 'roles.create';
    case EDIT_ROLES = 'roles.edit';
    case DELETE_ROLES = 'roles.delete';

    // Permission Management - permissions.*
    case VIEW_PERMISSIONS = 'permissions.view';
    case CREATE_PERMISSIONS = 'permissions.create';
    case EDIT_PERMISSIONS = 'permissions.edit';
    case DELETE_PERMISSIONS = 'permissions.delete';

    // School Management - schools.*
    case VIEW_SCHOOLS = 'schools.view';
    case CREATE_SCHOOLS = 'schools.create';
    case EDIT_SCHOOLS = 'schools.edit';
    case DELETE_SCHOOLS = 'schools.delete';
    case MANAGE_SCHOOL_SETTINGS = 'schools.settings';

    // Student Management - students.*
    case VIEW_STUDENTS = 'students.view';
    case CREATE_STUDENTS = 'students.create';
    case EDIT_STUDENTS = 'students.edit';
    case DELETE_STUDENTS = 'students.delete';
    case VIEW_STUDENT_RECORDS = 'students.records';

    // Teacher Management - teachers.*
    case VIEW_TEACHERS = 'teachers.view';
    case CREATE_TEACHERS = 'teachers.create';
    case EDIT_TEACHERS = 'teachers.edit';
    case DELETE_TEACHERS = 'teachers.delete';
    case MANAGE_TEACHER_ASSIGNMENTS = 'teachers.assignments';

    // Course Management - courses.*
    case VIEW_COURSES = 'courses.view';
    case CREATE_COURSES = 'courses.create';
    case EDIT_COURSES = 'courses.edit';
    case DELETE_COURSES = 'courses.delete';
    case MANAGE_COURSE_CONTENT = 'courses.content';

    // Assessment Management - assessments.*
    case VIEW_ASSESSMENTS = 'assessments.view';
    case CREATE_ASSESSMENTS = 'assessments.create';
    case EDIT_ASSESSMENTS = 'assessments.edit';
    case DELETE_ASSESSMENTS = 'assessments.delete';
    case GRADE_ASSESSMENTS = 'assessments.grade';

    // Financial Management - finances.*
    case VIEW_FINANCES = 'finances.view';
    case MANAGE_PAYMENTS = 'finances.payments';
    case MANAGE_REFUNDS = 'finances.refunds';
    case VIEW_FINANCIAL_REPORTS = 'finances.reports';
    case MANAGE_FEE_STRUCTURE = 'finances.fees';

    // School System Settings - system-settings.*
    case VIEW_SCHOOL_CONFIGURATION = 'school-configuration.view';
    case MANAGE_SCHOOL_CONFIGURATION = 'school-configuration.manage';
    case VIEW_WEATHER_SETTINGS = 'weather.view';
    case MANAGE_WEATHER_SETTINGS = 'weather.manage';

    // Session Management - sessions.*
    case VIEW_SESSIONS = 'sessions.view';
    case CREATE_SESSIONS = 'sessions.create';
    case EDIT_SESSIONS = 'sessions.edit';
    case DELETE_SESSIONS = 'sessions.delete';
    case ACTIVATE_SESSIONS = 'sessions.activate';

    // Division Management - divisions.*
    case VIEW_DIVISIONS = 'divisions.view';
    case CREATE_DIVISIONS = 'divisions.create';
    case EDIT_DIVISIONS = 'divisions.edit';
    case DELETE_DIVISIONS = 'divisions.delete';

    // Class Management - classes.*
    case VIEW_CLASSES = 'classes.view';
    case CREATE_CLASSES = 'classes.create';
    case EDIT_CLASSES = 'classes.edit';
    case DELETE_CLASSES = 'classes.delete';

    // Class Arm Management - class_arms.*
    case VIEW_CLASS_ARMS = 'class_arms.view';
    case CREATE_CLASS_ARMS = 'class_arms.create';
    case EDIT_CLASS_ARMS = 'class_arms.edit';
    case DELETE_CLASS_ARMS = 'class_arms.delete';

    // Class Room Management - class_rooms.*
    case VIEW_CLASS_ROOMS = 'class_rooms.view';
    case CREATE_CLASS_ROOMS = 'class_rooms.create';
    case EDIT_CLASS_ROOMS = 'class_rooms.edit';
    case DELETE_CLASS_ROOMS = 'class_rooms.delete';

    // Term Management - terms.*
    case VIEW_TERMS = 'terms.view';
    case CREATE_TERMS = 'terms.create';
    case EDIT_TERMS = 'terms.edit';
    case DELETE_TERMS = 'terms.delete';
    case ACTIVATE_TERMS = 'terms.activate';

    // Academic Class Management - academic_classes.*
    case VIEW_ACADEMIC_CLASSES = 'academic_classes.view';
    case CREATE_ACADEMIC_CLASSES = 'academic_classes.create';
    case EDIT_ACADEMIC_CLASSES = 'academic_classes.edit';
    case DELETE_ACADEMIC_CLASSES = 'academic_classes.delete';

    // Department Management - departments.*
    case VIEW_DEPARTMENTS = 'departments.view';
    case CREATE_DEPARTMENTS = 'departments.create';
    case EDIT_DEPARTMENTS = 'departments.edit';
    case DELETE_DEPARTMENTS = 'departments.delete';

    // Staff Profile Management - staff.*
    case VIEW_STAFF = 'staff.view';
    case CREATE_STAFF = 'staff.create';
    case EDIT_STAFF = 'staff.edit';
    case DELETE_STAFF = 'staff.delete';

    // Attendance Management - attendance.*
    case VIEW_ATTENDANCE = 'attendance.view';
    case CREATE_ATTENDANCE = 'attendance.create';
    case EDIT_ATTENDANCE = 'attendance.edit';
    case DELETE_ATTENDANCE = 'attendance.delete';

    // Form Management - forms.*
    case VIEW_FORMS = 'forms.view';
    case CREATE_FORMS = 'forms.create';
    case EDIT_FORMS = 'forms.edit';
    case DELETE_FORMS = 'forms.delete';

    // Form Submission Management - form_submissions.*
    case VIEW_FORM_SUBMISSIONS = 'form_submissions.view';
    case CREATE_FORM_SUBMISSIONS = 'form_submissions.create';
    case EDIT_FORM_SUBMISSIONS = 'form_submissions.edit';
    case DELETE_FORM_SUBMISSIONS = 'form_submissions.delete';

    // Admission Management - admissions.*
    case VIEW_ADMISSIONS = 'admissions.view';
    case CREATE_ADMISSIONS = 'admissions.create';
    case EDIT_ADMISSIONS = 'admissions.edit';
    case DELETE_ADMISSIONS = 'admissions.delete';
    case REVIEW_ADMISSIONS = 'admissions.review';
    case GRANT_ADMISSIONS = 'admissions.grant';

    // ID Card Management - id-cards.*
    case VIEW_ID_CARDS = 'id-cards.view';
    case ISSUE_ID_CARDS = 'id-cards.issue';
    case REVOKE_ID_CARDS = 'id-cards.revoke';

    // Document Management - documents.*
    case VIEW_DOCUMENTS = 'documents.view';
    case UPLOAD_DOCUMENTS = 'documents.upload';
    case DELETE_DOCUMENTS = 'documents.delete';
    case MANAGE_DOCUMENT_REQUIREMENTS = 'documents.manage-requirements';

    // System Administration - system.*
    case VIEW_SYSTEM_LOGS = 'system.logs';
    case MANAGE_SYSTEM_SETTINGS = 'system.settings';
    case BACKUP_SYSTEM = 'system.backup';
    case RESTORE_SYSTEM = 'system.restore';

    // Reporting - reports.*
    case VIEW_REPORTS = 'reports.view';
    case CREATE_REPORTS = 'reports.create';
    case EXPORT_REPORTS = 'reports.export';

    // Developer Access Management - developer-access.*
    case MANAGE_DEVELOPER_ACCESS = 'developer-access.manage';
    case GRANT_DEVELOPER_ACCESS = 'developer-access.grant';
    case REVOKE_DEVELOPER_ACCESS = 'developer-access.revoke';

    /**
     * Get the permission description.
     */
    public function description(): string
    {
        return match ($this) {
            // User Management
            self::VIEW_USERS => 'View user profiles and information',
            self::CREATE_USERS => 'Create new user accounts',
            self::EDIT_USERS => 'Edit user profiles and information',
            self::DELETE_USERS => 'Delete user accounts',
            self::IMPERSONATE_USERS => 'Login as another user',

            // Invitation Management
            self::VIEW_INVITATIONS => 'View all sent invitations',
            self::SEND_INVITATIONS => 'Send new invitations to join the school',
            self::CANCEL_INVITATIONS => 'Cancel pending invitations',
            self::RESEND_INVITATIONS => 'Resend pending invitations',

            self::VIEW_ROLES => 'View roles and their permissions',
            self::CREATE_ROLES => 'Create new roles',
            self::EDIT_ROLES => 'Edit existing roles',
            self::DELETE_ROLES => 'Delete roles',
            self::VIEW_PERMISSIONS => 'View permissions list',
            self::CREATE_PERMISSIONS => 'Create new permissions',
            self::EDIT_PERMISSIONS => 'Edit existing permissions',
            self::DELETE_PERMISSIONS => 'Delete permissions',

            // School Management
            self::VIEW_SCHOOLS => 'View school information',
            self::CREATE_SCHOOLS => 'Create new schools',
            self::EDIT_SCHOOLS => 'Edit school information',
            self::DELETE_SCHOOLS => 'Delete schools',
            self::MANAGE_SCHOOL_SETTINGS => 'Manage school settings and configuration',

            // Student Management
            self::VIEW_STUDENTS => 'View student profiles and information',
            self::CREATE_STUDENTS => 'Create new student accounts',
            self::EDIT_STUDENTS => 'Edit student profiles and information',
            self::DELETE_STUDENTS => 'Delete student accounts',
            self::VIEW_STUDENT_RECORDS => 'View student academic records',

            // Teacher Management
            self::VIEW_TEACHERS => 'View teacher profiles and information',
            self::CREATE_TEACHERS => 'Create new teacher accounts',
            self::EDIT_TEACHERS => 'Edit teacher profiles and information',
            self::DELETE_TEACHERS => 'Delete teacher accounts',
            self::MANAGE_TEACHER_ASSIGNMENTS => 'Manage teacher class assignments',

            // Course Management
            self::VIEW_COURSES => 'View course information',
            self::CREATE_COURSES => 'Create new courses',
            self::EDIT_COURSES => 'Edit course information',
            self::DELETE_COURSES => 'Delete courses',
            self::MANAGE_COURSE_CONTENT => 'Manage course content and materials',

            // Assessment Management
            self::VIEW_ASSESSMENTS => 'View assessments and exams',
            self::CREATE_ASSESSMENTS => 'Create new assessments',
            self::EDIT_ASSESSMENTS => 'Edit existing assessments',
            self::DELETE_ASSESSMENTS => 'Delete assessments',
            self::GRADE_ASSESSMENTS => 'Grade student assessments',

            // Financial Management
            self::VIEW_FINANCES => 'View financial information',
            self::MANAGE_PAYMENTS => 'Manage student payments and fees',
            self::MANAGE_REFUNDS => 'Manage fee refunds',
            self::VIEW_FINANCIAL_REPORTS => 'View financial reports and analytics',
            self::MANAGE_FEE_STRUCTURE => 'Manage school fee structure',

            // Division Management
            self::VIEW_DIVISIONS => 'View school divisions',
            self::CREATE_DIVISIONS => 'Create new divisions',
            self::EDIT_DIVISIONS => 'Edit existing divisions',
            self::DELETE_DIVISIONS => 'Delete divisions',

            // Class Management
            self::VIEW_CLASSES => 'View school classes',
            self::CREATE_CLASSES => 'Create new school classes',
            self::EDIT_CLASSES => 'Edit existing school classes',
            self::DELETE_CLASSES => 'Delete school classes',

            // Class Arm Management
            self::VIEW_CLASS_ARMS => 'View class arms/sections',
            self::CREATE_CLASS_ARMS => 'Create new class arms/sections',
            self::EDIT_CLASS_ARMS => 'Edit existing class arms/sections',
            self::DELETE_CLASS_ARMS => 'Delete class arms/sections',

            // Class Room Management
            self::VIEW_CLASS_ROOMS => 'View classrooms',
            self::CREATE_CLASS_ROOMS => 'Create new classrooms',
            self::EDIT_CLASS_ROOMS => 'Edit existing classrooms',
            self::DELETE_CLASS_ROOMS => 'Delete classrooms',

            // Session Management
            self::VIEW_SESSIONS => 'View academic sessions',
            self::CREATE_SESSIONS => 'Create new academic sessions',
            self::EDIT_SESSIONS => 'Edit existing academic sessions',
            self::DELETE_SESSIONS => 'Delete academic sessions',
            self::ACTIVATE_SESSIONS => 'Set the active academic session',

            // Term Management
            self::VIEW_TERMS => 'View terms within a session',
            self::CREATE_TERMS => 'Create new terms',
            self::EDIT_TERMS => 'Edit existing terms',
            self::DELETE_TERMS => 'Delete terms',
            self::ACTIVATE_TERMS => 'Set the active term',

            // Academic Class Management
            self::VIEW_ACADEMIC_CLASSES => 'View academic classes assigned to a session',
            self::CREATE_ACADEMIC_CLASSES => 'Assign classes to an academic session',
            self::EDIT_ACADEMIC_CLASSES => 'Edit academic class assignments within a session',
            self::DELETE_ACADEMIC_CLASSES => 'Remove classes from an academic session',

            // Department Management
            self::VIEW_DEPARTMENTS => 'View departments',
            self::CREATE_DEPARTMENTS => 'Create new departments',
            self::EDIT_DEPARTMENTS => 'Edit existing departments',
            self::DELETE_DEPARTMENTS => 'Delete departments',

            // Staff Profile Management
            self::VIEW_STAFF => 'View staff profiles',
            self::CREATE_STAFF => 'Create new staff profiles',
            self::EDIT_STAFF => 'Edit existing staff profiles',
            self::DELETE_STAFF => 'Delete staff profiles',

            // Attendance Management
            self::VIEW_ATTENDANCE => 'View attendance records and summaries',
            self::CREATE_ATTENDANCE => 'Take and submit attendance for a class',
            self::EDIT_ATTENDANCE => 'Edit previously saved attendance records',
            self::DELETE_ATTENDANCE => 'Delete attendance records',

            // Form Management
            self::VIEW_FORMS => 'View forms and input types',
            self::CREATE_FORMS => 'Create new forms and input types',
            self::EDIT_FORMS => 'Edit existing forms, fields, and input types',
            self::DELETE_FORMS => 'Delete forms and input types',

            // Form Submission Management
            self::VIEW_FORM_SUBMISSIONS => 'View form submissions and responses',
            self::CREATE_FORM_SUBMISSIONS => 'Submit forms',
            self::EDIT_FORM_SUBMISSIONS => 'Review and update submission statuses',
            self::DELETE_FORM_SUBMISSIONS => 'Delete form submissions',

            // Admission Management
            self::VIEW_ADMISSIONS => 'View admission applications and their details',
            self::CREATE_ADMISSIONS => 'Create and submit new admission applications',
            self::EDIT_ADMISSIONS => 'Edit admission application information',
            self::DELETE_ADMISSIONS => 'Delete admission applications',
            self::REVIEW_ADMISSIONS => 'Review, approve, or reject admission applications',
            self::GRANT_ADMISSIONS => 'Grant and issue formal admissions to accepted applicants',

            // ID Card Management
            self::VIEW_ID_CARDS => 'View issued ID cards',
            self::ISSUE_ID_CARDS => 'Issue ID cards to staff and students',
            self::REVOKE_ID_CARDS => 'Revoke or deactivate issued ID cards',

            // Document Management
            self::VIEW_DOCUMENTS => 'View uploaded documents and files',
            self::UPLOAD_DOCUMENTS => 'Upload documents for any entity',
            self::DELETE_DOCUMENTS => 'Delete uploaded documents',
            self::MANAGE_DOCUMENT_REQUIREMENTS => 'Create, edit, and delete document requirements',

            // School System Settings
            self::VIEW_SCHOOL_CONFIGURATION => 'View school configuration settings',
            self::MANAGE_SCHOOL_CONFIGURATION => 'Update school configuration settings',
            self::VIEW_WEATHER_SETTINGS => 'View and browse available weather cities',
            self::MANAGE_WEATHER_SETTINGS => 'Configure school weather city selections',

            // System Administration
            self::VIEW_SYSTEM_LOGS => 'View system logs and activities',
            self::MANAGE_SYSTEM_SETTINGS => 'Manage system configuration',
            self::BACKUP_SYSTEM => 'Create system backups',
            self::RESTORE_SYSTEM => 'Restore system from backups',

            // Reporting
            self::VIEW_REPORTS => 'View system reports',
            self::CREATE_REPORTS => 'Create custom reports',
            self::EXPORT_REPORTS => 'Export reports to various formats',

            // Developer Access Management
            self::MANAGE_DEVELOPER_ACCESS => 'View and manage developer access configurations',
            self::GRANT_DEVELOPER_ACCESS => 'Grant developer access to users',
            self::REVOKE_DEVELOPER_ACCESS => 'Revoke developer access from users',
        };
    }

    /**
     * Get the permission module.
     */
    public function module(): ModuleEnum
    {
        return match ($this) {
            self::VIEW_USERS,
            self::CREATE_USERS,
            self::EDIT_USERS,
            self::DELETE_USERS,
            self::IMPERSONATE_USERS,
            self::VIEW_INVITATIONS,
            self::SEND_INVITATIONS,
            self::CANCEL_INVITATIONS,
            self::RESEND_INVITATIONS => ModuleEnum::USER_MANAGEMENT,

            self::VIEW_ROLES,
            self::CREATE_ROLES,
            self::EDIT_ROLES,
            self::DELETE_ROLES,
            self::VIEW_PERMISSIONS,
            self::CREATE_PERMISSIONS,
            self::EDIT_PERMISSIONS,
            self::DELETE_PERMISSIONS => ModuleEnum::AUTHORIZATION_MANAGEMENT,

            self::VIEW_SCHOOLS,
            self::CREATE_SCHOOLS,
            self::EDIT_SCHOOLS,
            self::DELETE_SCHOOLS,
            self::MANAGE_SCHOOL_SETTINGS => ModuleEnum::SCHOOL_MANAGEMENT,

            self::VIEW_STUDENTS,
            self::CREATE_STUDENTS,
            self::EDIT_STUDENTS,
            self::DELETE_STUDENTS,
            self::VIEW_STUDENT_RECORDS => ModuleEnum::STUDENT_MANAGEMENT,

            self::VIEW_TEACHERS,
            self::CREATE_TEACHERS,
            self::EDIT_TEACHERS,
            self::DELETE_TEACHERS,
            self::MANAGE_TEACHER_ASSIGNMENTS => ModuleEnum::TEACHER_MANAGEMENT,

            self::VIEW_COURSES,
            self::CREATE_COURSES,
            self::EDIT_COURSES,
            self::DELETE_COURSES,
            self::MANAGE_COURSE_CONTENT => ModuleEnum::COURSE_MANAGEMENT,

            self::VIEW_ASSESSMENTS,
            self::CREATE_ASSESSMENTS,
            self::EDIT_ASSESSMENTS,
            self::DELETE_ASSESSMENTS,
            self::GRADE_ASSESSMENTS => ModuleEnum::ASSESSMENT_MANAGEMENT,

            self::VIEW_FINANCES,
            self::MANAGE_PAYMENTS,
            self::MANAGE_REFUNDS,
            self::VIEW_FINANCIAL_REPORTS,
            self::MANAGE_FEE_STRUCTURE => ModuleEnum::FEES_MANAGEMENT,

            self::VIEW_SCHOOL_CONFIGURATION,
            self::MANAGE_SCHOOL_CONFIGURATION,
            self::VIEW_WEATHER_SETTINGS,
            self::MANAGE_WEATHER_SETTINGS => ModuleEnum::SCHOOL_SYSTEM_SETTINGS,

            self::VIEW_DIVISIONS,
            self::CREATE_DIVISIONS,
            self::EDIT_DIVISIONS,
            self::DELETE_DIVISIONS,
            self::VIEW_CLASSES,
            self::CREATE_CLASSES,
            self::EDIT_CLASSES,
            self::DELETE_CLASSES,
            self::VIEW_CLASS_ARMS,
            self::CREATE_CLASS_ARMS,
            self::EDIT_CLASS_ARMS,
            self::DELETE_CLASS_ARMS,
            self::VIEW_CLASS_ROOMS,
            self::CREATE_CLASS_ROOMS,
            self::EDIT_CLASS_ROOMS,
            self::DELETE_CLASS_ROOMS => ModuleEnum::CLASS_MANAGEMENT,

            self::VIEW_SESSIONS,
            self::CREATE_SESSIONS,
            self::EDIT_SESSIONS,
            self::DELETE_SESSIONS,
            self::ACTIVATE_SESSIONS,
            self::VIEW_TERMS,
            self::CREATE_TERMS,
            self::EDIT_TERMS,
            self::DELETE_TERMS,
            self::ACTIVATE_TERMS,
            self::VIEW_ACADEMIC_CLASSES,
            self::CREATE_ACADEMIC_CLASSES,
            self::EDIT_ACADEMIC_CLASSES,
            self::DELETE_ACADEMIC_CLASSES => ModuleEnum::SESSION_MANAGEMENT,

            self::VIEW_DEPARTMENTS,
            self::CREATE_DEPARTMENTS,
            self::EDIT_DEPARTMENTS,
            self::DELETE_DEPARTMENTS,
            self::VIEW_STAFF,
            self::CREATE_STAFF,
            self::EDIT_STAFF,
            self::DELETE_STAFF => ModuleEnum::STAFF_MANAGEMENT,

            self::VIEW_ATTENDANCE,
            self::CREATE_ATTENDANCE,
            self::EDIT_ATTENDANCE,
            self::DELETE_ATTENDANCE => ModuleEnum::ATTENDANCE_MANAGEMENT,

            self::VIEW_FORMS,
            self::CREATE_FORMS,
            self::EDIT_FORMS,
            self::DELETE_FORMS,
            self::VIEW_FORM_SUBMISSIONS,
            self::CREATE_FORM_SUBMISSIONS,
            self::EDIT_FORM_SUBMISSIONS,
            self::DELETE_FORM_SUBMISSIONS => ModuleEnum::FORM_MANAGEMENT,

            self::VIEW_ADMISSIONS,
            self::CREATE_ADMISSIONS,
            self::EDIT_ADMISSIONS,
            self::DELETE_ADMISSIONS,
            self::REVIEW_ADMISSIONS,
            self::GRANT_ADMISSIONS => ModuleEnum::ADMISSION_MANAGEMENT,

            self::VIEW_ID_CARDS,
            self::ISSUE_ID_CARDS,
            self::REVOKE_ID_CARDS => ModuleEnum::ID_CARD_MANAGEMENT,

            self::VIEW_DOCUMENTS,
            self::UPLOAD_DOCUMENTS,
            self::DELETE_DOCUMENTS,
            self::MANAGE_DOCUMENT_REQUIREMENTS => ModuleEnum::DOCUMENT_MANAGEMENT,

            self::VIEW_SYSTEM_LOGS,
            self::MANAGE_SYSTEM_SETTINGS,
            self::BACKUP_SYSTEM,
            self::RESTORE_SYSTEM => ModuleEnum::SYSTEM_ADMINISTRATION,

            self::VIEW_REPORTS,
            self::CREATE_REPORTS,
            self::EXPORT_REPORTS => ModuleEnum::REPORTING,

            self::MANAGE_DEVELOPER_ACCESS,
            self::GRANT_DEVELOPER_ACCESS,
            self::REVOKE_DEVELOPER_ACCESS => ModuleEnum::DEVELOPER_ACCESS,
        };
    }

    /**
     * Get all permissions grouped by module.
     *
     * @return array<string, array>
     */
    public static function groupedByModule(): array
    {
        $grouped = [];
        foreach (self::cases() as $permission) {
            $module = $permission->module();
            $moduleKey = $module->label();
            if (! isset($grouped[$moduleKey])) {
                $grouped[$moduleKey] = [];
            }
            $grouped[$moduleKey][] = [
                'name' => $permission->value,
                'description' => $permission->description(),
            ];
        }

        return $grouped;
    }

    /**
     * Get all permissions as an array.
     *
     * @return array<string, string>
     */
    public static function toArray(): array
    {
        return array_reduce(
            self::cases(),
            fn ($carry, $case) => $carry + [$case->value => $case->description()],
            []
        );
    }

    /**
     * Determine if the permission is a default permission.
     */
    public function isDefault(): bool
    {
        $defaultPermissions = [
            self::VIEW_PERMISSIONS,
            self::VIEW_ROLES,
        ];

        return in_array($this, $defaultPermissions, true);
    }
}
