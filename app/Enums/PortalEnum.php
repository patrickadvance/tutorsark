<?php

namespace App\Enums;

enum PortalEnum: string
{
    case ADMIN = 'admin';
    case TEACHER = 'teacher';
    case STUDENT = 'student';
    case GUARDIAN = 'guardian';
    case STAFF = 'staff';
    case FINANCE = 'finance';
    case TRANSPORT = 'transport';
    case LIBRARY = 'library';
    case GENERAL = 'general';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::TEACHER => 'Teacher',
            self::STUDENT => 'Student',
            self::GUARDIAN => 'Guardian',
            self::STAFF => 'Staff',
            self::FINANCE => 'Finance',
            self::TRANSPORT => 'Transport',
            self::LIBRARY => 'Library',
            self::GENERAL => 'General',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ADMIN => 'School administration and management',
            self::TEACHER => 'Teaching tools, classes and academics',
            self::STUDENT => 'Student dashboard and learning resources',
            self::GUARDIAN => 'Monitor your ward\'s academic progress',
            self::STAFF => 'Operational staff access for day-to-day tasks',
            self::FINANCE => 'Financial operations, invoices, and payment management',
            self::TRANSPORT => 'Vehicle and route management for transport operations',
            self::LIBRARY => 'Library resources, loans, and member management',
            self::GENERAL => 'Limited access — contact your administrator to be assigned a role',
        };
    }

    /**
     * Lucide icon name to render on the frontend.
     */
    public function icon(): string
    {
        return match ($this) {
            self::ADMIN => 'ShieldCheck',
            self::TEACHER => 'GraduationCap',
            self::STUDENT => 'BookOpen',
            self::GUARDIAN => 'Users',
            self::STAFF => 'Briefcase',
            self::FINANCE => 'Banknote',
            self::TRANSPORT => 'Bus',
            self::LIBRARY => 'BookCopy',
            self::GENERAL => 'UserX',
        };
    }

    /**
     * Tailwind color key used to style the portal badge.
     */
    public function color(): string
    {
        return match ($this) {
            self::ADMIN => 'blue',
            self::TEACHER => 'green',
            self::STUDENT => 'purple',
            self::GUARDIAN => 'orange',
            self::STAFF => 'teal',
            self::FINANCE => 'emerald',
            self::TRANSPORT => 'amber',
            self::LIBRARY => 'violet',
            self::GENERAL => 'gray',
        };
    }
}
