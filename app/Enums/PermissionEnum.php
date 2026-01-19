<?php

namespace App\Enums;

enum PermissionEnum: string
{
    // User Management - users.*
    case VIEW_USERS = 'users.view';
    case CREATE_USERS = 'users.create';
    case EDIT_USERS = 'users.edit';
    case DELETE_USERS = 'users.delete';
    case IMPERSONATE_USERS = 'users.impersonate';
    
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
    case VIEW_FINANCIAL_REPORTS = 'finances.reports';
    case MANAGE_FEE_STRUCTURE = 'finances.fees';

    // System Administration - system.*
    case VIEW_SYSTEM_LOGS = 'system.logs';
    case MANAGE_SYSTEM_SETTINGS = 'system.settings';
    case BACKUP_SYSTEM = 'system.backup';
    case RESTORE_SYSTEM = 'system.restore';

    // Reporting - reports.*
    case VIEW_REPORTS = 'reports.view';
    case CREATE_REPORTS = 'reports.create';
    case EXPORT_REPORTS = 'reports.export';

    /**
     * Get the permission description.
     */
    public function description(): string
    {
        return match ($this) {
            // User Management
            static::VIEW_USERS => 'View user profiles and information',
            static::CREATE_USERS => 'Create new user accounts',
            static::EDIT_USERS => 'Edit user profiles and information',
            static::DELETE_USERS => 'Delete user accounts',
            static::IMPERSONATE_USERS => 'Login as another user',
            static::VIEW_ROLES => 'View roles and their permissions',
            static::CREATE_ROLES => 'Create new roles',
            static::EDIT_ROLES => 'Edit existing roles',
            static::DELETE_ROLES => 'Delete roles',
            static::VIEW_PERMISSIONS => 'View permissions list',
            static::CREATE_PERMISSIONS => 'Create new permissions',
            static::EDIT_PERMISSIONS => 'Edit existing permissions',
            static::DELETE_PERMISSIONS => 'Delete permissions',

            // School Management
            static::VIEW_SCHOOLS => 'View school information',
            static::CREATE_SCHOOLS => 'Create new schools',
            static::EDIT_SCHOOLS => 'Edit school information',
            static::DELETE_SCHOOLS => 'Delete schools',
            static::MANAGE_SCHOOL_SETTINGS => 'Manage school settings and configuration',

            // Student Management
            static::VIEW_STUDENTS => 'View student profiles and information',
            static::CREATE_STUDENTS => 'Create new student accounts',
            static::EDIT_STUDENTS => 'Edit student profiles and information',
            static::DELETE_STUDENTS => 'Delete student accounts',
            static::VIEW_STUDENT_RECORDS => 'View student academic records',

            // Teacher Management
            static::VIEW_TEACHERS => 'View teacher profiles and information',
            static::CREATE_TEACHERS => 'Create new teacher accounts',
            static::EDIT_TEACHERS => 'Edit teacher profiles and information',
            static::DELETE_TEACHERS => 'Delete teacher accounts',
            static::MANAGE_TEACHER_ASSIGNMENTS => 'Manage teacher class assignments',

            // Course Management
            static::VIEW_COURSES => 'View course information',
            static::CREATE_COURSES => 'Create new courses',
            static::EDIT_COURSES => 'Edit course information',
            static::DELETE_COURSES => 'Delete courses',
            static::MANAGE_COURSE_CONTENT => 'Manage course content and materials',

            // Assessment Management
            static::VIEW_ASSESSMENTS => 'View assessments and exams',
            static::CREATE_ASSESSMENTS => 'Create new assessments',
            static::EDIT_ASSESSMENTS => 'Edit existing assessments',
            static::DELETE_ASSESSMENTS => 'Delete assessments',
            static::GRADE_ASSESSMENTS => 'Grade student assessments',

            // Financial Management
            static::VIEW_FINANCES => 'View financial information',
            static::MANAGE_PAYMENTS => 'Manage student payments and fees',
            static::VIEW_FINANCIAL_REPORTS => 'View financial reports and analytics',
            static::MANAGE_FEE_STRUCTURE => 'Manage school fee structure',

            // System Administration
            static::VIEW_SYSTEM_LOGS => 'View system logs and activities',
            static::MANAGE_SYSTEM_SETTINGS => 'Manage system configuration',
            static::BACKUP_SYSTEM => 'Create system backups',
            static::RESTORE_SYSTEM => 'Restore system from backups',

            // Reporting
            static::VIEW_REPORTS => 'View system reports',
            static::CREATE_REPORTS => 'Create custom reports',
            static::EXPORT_REPORTS => 'Export reports to various formats',
        };
    }

    /**
     * Get the permission category.
     */
    public function category(): string
    {
        return match ($this) {
            static::VIEW_USERS,
            static::CREATE_USERS,
            static::EDIT_USERS,
            static::DELETE_USERS,
            static::IMPERSONATE_USERS,
            static::VIEW_ROLES,
            static::CREATE_ROLES,
            static::EDIT_ROLES,
            static::DELETE_ROLES,
            static::VIEW_PERMISSIONS,
            static::CREATE_PERMISSIONS,
            static::EDIT_PERMISSIONS,
            static::DELETE_PERMISSIONS => 'User Management',

            static::VIEW_SCHOOLS,
            static::CREATE_SCHOOLS,
            static::EDIT_SCHOOLS,
            static::DELETE_SCHOOLS,
            static::MANAGE_SCHOOL_SETTINGS => 'School Management',

            static::VIEW_STUDENTS,
            static::CREATE_STUDENTS,
            static::EDIT_STUDENTS,
            static::DELETE_STUDENTS,
            static::VIEW_STUDENT_RECORDS => 'Student Management',

            static::VIEW_TEACHERS,
            static::CREATE_TEACHERS,
            static::EDIT_TEACHERS,
            static::DELETE_TEACHERS,
            static::MANAGE_TEACHER_ASSIGNMENTS => 'Teacher Management',

            static::VIEW_COURSES,
            static::CREATE_COURSES,
            static::EDIT_COURSES,
            static::DELETE_COURSES,
            static::MANAGE_COURSE_CONTENT => 'Course Management',

            static::VIEW_ASSESSMENTS,
            static::CREATE_ASSESSMENTS,
            static::EDIT_ASSESSMENTS,
            static::DELETE_ASSESSMENTS,
            static::GRADE_ASSESSMENTS => 'Assessment Management',

            static::VIEW_FINANCES,
            static::MANAGE_PAYMENTS,
            static::VIEW_FINANCIAL_REPORTS,
            static::MANAGE_FEE_STRUCTURE => 'Financial Management',

            static::VIEW_SYSTEM_LOGS,
            static::MANAGE_SYSTEM_SETTINGS,
            static::BACKUP_SYSTEM,
            static::RESTORE_SYSTEM => 'System Administration',

            static::VIEW_REPORTS,
            static::CREATE_REPORTS,
            static::EXPORT_REPORTS => 'Reporting',
        };
    }

    /**
     * Get all permissions grouped by category.
     *
     * @return array<string, array>
     */
    public static function groupedByCategory(): array
    {
        $grouped = [];
        foreach (static::cases() as $permission) {
            $category = $permission->category();
            if (!isset($grouped[$category])) {
                $grouped[$category] = [];
            }
            $grouped[$category][] = [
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
            static::cases(),
            fn($carry, $case) => $carry + [$case->value => $case->description()],
            []
        );
    }
}
