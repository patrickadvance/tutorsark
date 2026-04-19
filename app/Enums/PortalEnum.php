<?php

namespace App\Enums;

enum PortalEnum: string
{
    case ADMIN    = 'admin';
    case TEACHER  = 'teacher';
    case STUDENT  = 'student';
    case GUARDIAN = 'guardian';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN    => 'Admin',
            self::TEACHER  => 'Teacher',
            self::STUDENT  => 'Student',
            self::GUARDIAN => 'Guardian',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ADMIN    => 'School administration and management',
            self::TEACHER  => 'Teaching tools, classes and academics',
            self::STUDENT  => 'Student dashboard and learning resources',
            self::GUARDIAN => 'Monitor your ward\'s academic progress',
        };
    }

    /**
     * Lucide icon name to render on the frontend.
     */
    public function icon(): string
    {
        return match ($this) {
            self::ADMIN    => 'ShieldCheck',
            self::TEACHER  => 'GraduationCap',
            self::STUDENT  => 'BookOpen',
            self::GUARDIAN => 'Users',
        };
    }

    /**
     * Tailwind color key used to style the portal badge.
     */
    public function color(): string
    {
        return match ($this) {
            self::ADMIN    => 'blue',
            self::TEACHER  => 'green',
            self::STUDENT  => 'purple',
            self::GUARDIAN => 'orange',
        };
    }
}
