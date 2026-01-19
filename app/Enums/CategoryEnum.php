<?php

namespace App\Enums;

enum CategoryEnum: string
{
    // Main System Categories (aligned with PermissionEnum)
    case USER_MANAGEMENT = 'user-management';
    case SCHOOL_MANAGEMENT = 'school-management';
    case STUDENT_MANAGEMENT = 'student-management';
    case TEACHER_MANAGEMENT = 'teacher-management';
    case COURSE_MANAGEMENT = 'course-management';
    case ASSESSMENT_MANAGEMENT = 'assessment-management';
    case FINANCIAL_MANAGEMENT = 'financial-management';
    case SYSTEM_ADMINISTRATION = 'system-administration';
    case REPORTING = 'reporting';

    /**
     * Get the display label for the category.
     */
    public function label(): string
    {
        return match ($this) {
            static::USER_MANAGEMENT => 'User Management',
            static::SCHOOL_MANAGEMENT => 'School Management',
            static::STUDENT_MANAGEMENT => 'Student Management',
            static::TEACHER_MANAGEMENT => 'Teacher Management',
            static::COURSE_MANAGEMENT => 'Course Management',
            static::ASSESSMENT_MANAGEMENT => 'Assessment Management',
            static::FINANCIAL_MANAGEMENT => 'Financial Management',
            static::SYSTEM_ADMINISTRATION => 'System Administration',
            static::REPORTING => 'Reporting',
        };
    }

    /**
     * Get the category description.
     */
    public function description(): string
    {
        return match ($this) {
            static::USER_MANAGEMENT => 'User accounts, roles, and permissions',
            static::SCHOOL_MANAGEMENT => 'School information and settings',
            static::STUDENT_MANAGEMENT => 'Student profiles and academic records',
            static::TEACHER_MANAGEMENT => 'Teacher profiles and assignments',
            static::COURSE_MANAGEMENT => 'Courses, lessons, and content',
            static::ASSESSMENT_MANAGEMENT => 'Assessments, exams, and grading',
            static::FINANCIAL_MANAGEMENT => 'Payments, fees, and financial reports',
            static::SYSTEM_ADMINISTRATION => 'System settings and configuration',
            static::REPORTING => 'Reports and analytics',
        };
    }

    /**
     * Get all categories as an array.
     *
     * @return array<string, string>
     */
    public static function toArray(): array
    {
        return array_reduce(
            static::cases(),
            fn($carry, $case) => $carry + [$case->value => $case->label()],
            []
        );
    }

    /**
     * Get all categories with descriptions.
     *
     * @return array<string, array<string, string>>
     */
    public static function withDescriptions(): array
    {
        return array_reduce(
            static::cases(),
            fn($carry, $case) => $carry + [
                $case->value => [
                    'label' => $case->label(),
                    'description' => $case->description(),
                ]
            ],
            []
        );
    }
}