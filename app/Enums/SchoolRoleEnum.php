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
