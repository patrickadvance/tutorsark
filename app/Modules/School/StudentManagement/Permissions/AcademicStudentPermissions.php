<?php

namespace App\Modules\School\StudentManagement\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum AcademicStudentPermissions: string implements ModulePermission
{
    case VIEW_ACADEMIC_STUDENTS = 'academic-students.view';
    case CREATE_ACADEMIC_STUDENTS = 'academic-students.create';
    case EDIT_ACADEMIC_STUDENTS = 'academic-students.edit';
    case DELETE_ACADEMIC_STUDENTS = 'academic-students.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ACADEMIC_STUDENTS => 'View student academic enrolments',
            self::CREATE_ACADEMIC_STUDENTS => 'Enrol students into academic classes',
            self::EDIT_ACADEMIC_STUDENTS => 'Edit student academic enrolments',
            self::DELETE_ACADEMIC_STUDENTS => 'Remove student academic enrolments',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::STUDENT_MANAGEMENT;
    }

    public function isDefault(): bool
    {
        return match ($this) {
            default => false,
        };
    }

    public function isPlatform(): bool
    {
        return match ($this) {
            default => false,
        };
    }
}
