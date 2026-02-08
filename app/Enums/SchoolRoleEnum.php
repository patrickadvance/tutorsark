<?php

namespace App\Enums;

enum SchoolRoleEnum: string
{
    case SUPER_ADMIN = 'super-admin';
    case ADMIN = 'admin';
    case USER = 'user';
    case OWNER = 'owner';
    case PRINCIPAL = 'principal';
    case ACCOUNT_OFFICER = 'account-officer';
    case TUTOR = 'tutor';
    case TEACHER = 'teacher';
    case STUDENT = 'student';
    case GUARDIAN = 'guardian';
    case MARKETER = 'marketer';
    case TEAM_LEAD = 'team-lead';
    case TEAM_MEMBER = 'team-member';
    case SECURITY_OFFICER = 'security-officer';
    case DRIVER = 'driver';
    case CLEANER = 'cleaner';
    case STAFF = 'staff';

    /**
     * Get the display label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::USER => 'User',
            self::OWNER => 'Owner',
            self::PRINCIPAL => 'Principal',
            self::ACCOUNT_OFFICER => 'Account Officer',
            self::TUTOR => 'Tutor',
            self::TEACHER => 'Teacher',
            self::STUDENT => 'Student',
            self::GUARDIAN => 'Guardian',
            self::MARKETER => 'Marketer',
            self::TEAM_LEAD => 'Team Lead',
            self::TEAM_MEMBER => 'Team Member',
            self::SECURITY_OFFICER => 'Security Officer',
            self::DRIVER => 'Driver',
            self::CLEANER => 'Cleaner',
            self::STAFF => 'Staff',
        };
    }

    /**
     * Get the role description.
     */
    public function description(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Full system access with all administrative privileges',
            self::ADMIN => 'Administrative access to manage school operations and settings',
            self::USER => 'Basic user access with limited permissions',
            self::OWNER => 'School owner with full control over school settings and data',
            self::PRINCIPAL => 'School principal responsible for overall school management',
            self::ACCOUNT_OFFICER => 'Manages financial records, billing, and payment processing',
            self::TUTOR => 'Provides tutoring and academic support to students',
            self::TEACHER => 'Conducts classes, manages curriculum, and assesses students',
            self::STUDENT => 'Enrolled student with access to learning materials and activities',
            self::GUARDIAN => 'Parent or guardian with access to student information and updates',
            self::MARKETER => 'Handles marketing activities and student recruitment',
            self::TEAM_LEAD => 'Leads a team and coordinates team activities',
            self::TEAM_MEMBER => 'Member of a team working on assigned tasks',
            self::SECURITY_OFFICER => 'Responsible for school security and safety',
            self::DRIVER => 'Manages school transportation and student pickup/dropoff',
            self::CLEANER => 'Maintains school cleanliness and hygiene',
            self::STAFF => 'General staff member with various responsibilities',
        };
    }

    /**
     * Get all roles as an array.
     *
     * @return array<string, string>
     */
    public static function toArray(): array
    {
        return array_reduce(
            self::cases(),
            fn ($carry, $case) => $carry + [$case->value => $case->label()],
            []
        );
    }
}
