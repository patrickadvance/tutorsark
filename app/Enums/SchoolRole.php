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
    case SCHOOL_ADMIN = 'school-admin';
    case ADMIN = 'admin';
    case BURSAR = 'bursar';
    case HOD = 'hod';
    case HEAD_TEACHER = 'head-teacher';
    case DIVISION_HEAD = 'division-head';
    case TEACHER = 'teacher';
    case CLASS_TEACHER = 'class-teacher';
    case SUBJECT_HEAD = 'subject-head';
    case SUBJECT_TEACHER = 'subject-teacher';
    case ASSISTANT_CLASS_TEACHER = 'assistant-class-teacher';
    case LIBRARIAN = 'librarian';
    case COUNSELOR = 'counselor';
    case SECRETARY = 'secretary';
    case DRIVER = 'driver';
    case PUPIL = 'pupil';
    case PARENT = 'parent';
    case STAFF = 'staff';

    /**
     * Get the display label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::SCHOOL_ADMIN => 'School Admin',
            self::ADMIN => 'Admin',
            self::BURSAR => 'Bursar',
            self::HOD => 'Head of Department',
            self::HEAD_TEACHER => 'Head Teacher',
            self::DIVISION_HEAD => 'Division Head',
            self::TEACHER => 'Teacher',
            self::CLASS_TEACHER => 'Class Teacher',
            self::SUBJECT_HEAD => 'Subject Head',
            self::SUBJECT_TEACHER => 'Subject Teacher',
            self::ASSISTANT_CLASS_TEACHER => 'Assistant Class Teacher',
            self::LIBRARIAN => 'Librarian',
            self::COUNSELOR => 'Counselor',
            self::SECRETARY => 'Secretary',
            self::DRIVER => 'Driver',
            self::PUPIL => 'Pupil',
            self::PARENT => 'Parent',
            self::STAFF => 'Staff',
        };
    }

    /**
     * Get the role description.
     */
    public function description(): string
    {
        return match ($this) {
            self::SCHOOL_ADMIN => 'Full access to all school features, settings, and data',
            self::ADMIN => 'Administrative access to manage school operations and settings',
            self::BURSAR => 'Manages all school fees, invoices, payments, refunds and fee structures',
            self::HOD => 'Heads a school department, manages department staff and marks staff attendance',
            self::HEAD_TEACHER => 'Academic head of the school: oversees teaching staff, attendance, grading and results across all classes',
            self::DIVISION_HEAD => 'Oversees a division, supervises class teachers and monitors academic progress',
            self::TEACHER => 'Teaching staff member: takes attendance, enters scores and views the pupils they teach',
            self::CLASS_TEACHER => 'Manages a class, takes attendance, communicates with guardians, and maintains class records',
            self::SUBJECT_HEAD => 'Leads a subject department, coordinates subject teachers and manages subject-level curriculum',
            self::SUBJECT_TEACHER => 'Teaches assigned subjects, enters grades and manages subject content',
            self::ASSISTANT_CLASS_TEACHER => 'Assists the class teacher with class management, attendance and student welfare',
            self::LIBRARIAN => 'Manages the school textbook library — creates, edits and removes textbook records',
            self::COUNSELOR => 'Provides student guidance and communicates with parents via the communication book',
            self::SECRETARY => 'Manages school documents, forms and official correspondence',
            self::DRIVER => 'Operates school transport vehicles and supports route-based student transportation',
            self::PUPIL => 'Enrolled pupil with access to their own results, attendance, timetable and learning materials',
            self::PARENT => "Parent or guardian with access to their children's results, attendance, fees and school communication",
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

    /**
     * The mode by which this role may be granted to a user.
     */
    public function grantMode(): RoleGrantMode
    {
        return match ($this) {
            self::HOD,
            self::HEAD_TEACHER,
            self::DIVISION_HEAD,
            self::CLASS_TEACHER,
            self::SUBJECT_HEAD,
            self::SUBJECT_TEACHER,
            self::ASSISTANT_CLASS_TEACHER,
            self::BURSAR,
            self::LIBRARIAN,
            self::COUNSELOR,
            self::SECRETARY => RoleGrantMode::Appointment,
            default => RoleGrantMode::Direct,
        };
    }

    /**
     * The context model type this role is scoped to when appointed.
     * 'school' means the current tenant is the context (no picker needed).
     */
    public function contextType(): string
    {
        return match ($this) {
            self::HOD => 'department',
            self::DIVISION_HEAD => 'division',
            self::CLASS_TEACHER,
            self::ASSISTANT_CLASS_TEACHER => 'academic_class',
            self::SUBJECT_HEAD,
            self::SUBJECT_TEACHER => 'subject',
            self::LIBRARIAN => 'library',
            default => 'school',
        };
    }

    /**
     * School roles are never platform roles.
     */
    public function isPlatform(): bool
    {
        return false;
    }

    /**
     * Whether only one user may actively hold this role within a given context at a time.
     * Appointing a new holder replaces (terminates) any existing one.
     */
    public function isSingleHolder(): bool
    {
        return match ($this) {
            self::ASSISTANT_CLASS_TEACHER, self::SUBJECT_TEACHER => false,
            default => true,
        };
    }

    /**
     * The denormalized FK column on the context model that mirrors the current
     * holder of this role, kept in sync by HasContextRoles. Null for roles that
     * are not single-holder, since a single column can't track multiple holders.
     */
    public function holderColumn(): ?string
    {
        return match ($this) {
            self::HOD => 'hod_id',
            self::DIVISION_HEAD => 'division_head_id',
            self::CLASS_TEACHER => 'class_teacher_id',
            self::SUBJECT_HEAD => 'subject_head_id',
            self::LIBRARIAN => 'librarian_id',
            default => null,
        };
    }
}
