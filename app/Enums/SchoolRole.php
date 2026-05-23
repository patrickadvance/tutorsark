<?php

namespace App\Enums;

use App\Contracts\SystemRole;

/**
 * System roles that the application checks by name in code.
 * Schools may create additional custom roles via the UI — those are DB-only
 * and do not belong here. Only add a case when application logic depends on it.
 */
enum SchoolRole: string implements SystemRole
{
    case SCHOOL_ADMIN            = 'school-admin';
    case ADMIN                   = 'admin';
    case BURSAR                  = 'bursar';
    case HOD                     = 'hod';
    case DIVISION_HEAD           = 'division-head';
    case CLASS_TEACHER           = 'class-teacher';
    case SUBJECT_HEAD            = 'subject-head';
    case SUBJECT_TEACHER         = 'subject-teacher';
    case ASSISTANT_CLASS_TEACHER = 'assistant-class-teacher';
    case LIBRARIAN               = 'librarian';
    case COUNSELOR               = 'counselor';
    case SECRETARY               = 'secretary';
    case DRIVER                  = 'driver';
    case STUDENT                 = 'student';
    case GUARDIAN                = 'guardian';
    case STAFF                   = 'staff';

    /**
     * Get the display label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::SCHOOL_ADMIN            => 'School Admin',
            self::ADMIN                   => 'Admin',
            self::BURSAR                  => 'Bursar',
            self::HOD                     => 'Head of Department',
            self::DIVISION_HEAD           => 'Division Head',
            self::CLASS_TEACHER           => 'Class Teacher',
            self::SUBJECT_HEAD            => 'Subject Head',
            self::SUBJECT_TEACHER         => 'Subject Teacher',
            self::ASSISTANT_CLASS_TEACHER => 'Assistant Class Teacher',
            self::LIBRARIAN               => 'Librarian',
            self::COUNSELOR               => 'Counselor',
            self::SECRETARY               => 'Secretary',
            self::DRIVER                  => 'Driver',
            self::STUDENT                 => 'Student',
            self::GUARDIAN                => 'Guardian',
            self::STAFF                   => 'Staff',
        };
    }

    /**
     * Get the role description.
     */
    public function description(): string
    {
        return match ($this) {
            self::SCHOOL_ADMIN            => 'Full access to all school features, settings, and data',
            self::ADMIN                   => 'Administrative access to manage school operations and settings',
            self::BURSAR                  => 'Manages all school fees, invoices, payments, refunds and fee structures',
            self::HOD                     => 'Heads a school department, manages department staff and marks staff attendance',
            self::DIVISION_HEAD           => 'Oversees a division, supervises class teachers and monitors academic progress',
            self::CLASS_TEACHER           => 'Manages a class, takes attendance, communicates with guardians, and maintains class records',
            self::SUBJECT_HEAD            => 'Leads a subject department, coordinates subject teachers and manages subject-level curriculum',
            self::SUBJECT_TEACHER         => 'Teaches assigned subjects, enters grades and manages subject content',
            self::ASSISTANT_CLASS_TEACHER => 'Assists the class teacher with class management, attendance and student welfare',
            self::LIBRARIAN               => 'Manages the school textbook library — creates, edits and removes textbook records',
            self::COUNSELOR               => 'Provides student guidance and communicates with parents via the communication book',
            self::SECRETARY               => 'Manages school documents, forms and official correspondence',
            self::DRIVER                  => 'Operates school transport vehicles and supports route-based student transportation',
            self::STUDENT                 => 'Enrolled student with access to learning materials and activities',
            self::GUARDIAN                => 'Parent or guardian with access to student information and updates',
            self::STAFF                   => 'General staff member with various responsibilities',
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

    /**
     * School roles are never platform roles.
     */
    public function isPlatform(): bool
    {
        return false;
    }
}
