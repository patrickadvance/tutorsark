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

    /**
     * Get the display label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            static::SUPER_ADMIN => 'Super Admin',
            static::ADMIN => 'Admin',
            static::USER => 'User',
            static::OWNER => 'Owner',
            static::PRINCIPAL => 'Principal',
            static::ACCOUNT_OFFICER => 'Account Officer',
            static::TUTOR => 'Tutor',
            static::TEACHER => 'Teacher',
            static::STUDENT => 'Student',
            static::GUARDIAN => 'Guardian',
            static::MARKETER => 'Marketer',
            static::TEAM_LEAD => 'Team Lead',
            static::TEAM_MEMBER => 'Team Member',
            static::SECURITY_OFFICER => 'Security Officer',
            static::DRIVER => 'Driver',
            static::CLEANER => 'Cleaner',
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
            static::cases(),
            fn($carry, $case) => $carry + [$case->value => $case->label()],
            []
        );
    }
}
