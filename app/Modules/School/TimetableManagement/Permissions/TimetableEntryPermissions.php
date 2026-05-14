<?php

namespace App\Modules\School\TimetableManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum TimetableEntryPermissions: string implements ModelPermission
{
    case VIEW_TIMETABLE_ENTRIES = 'timetable-entries.view';
    case CREATE_TIMETABLE_ENTRIES = 'timetable-entries.create';
    case EDIT_TIMETABLE_ENTRIES = 'timetable-entries.edit';
    case DELETE_TIMETABLE_ENTRIES = 'timetable-entries.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_TIMETABLE_ENTRIES => 'View timetable entries',
            self::CREATE_TIMETABLE_ENTRIES => 'Add entries to timetables',
            self::EDIT_TIMETABLE_ENTRIES => 'Edit existing timetable entries',
            self::DELETE_TIMETABLE_ENTRIES => 'Delete timetable entries',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_TIMETABLE_ENTRIES,
            self::CREATE_TIMETABLE_ENTRIES,
            self::EDIT_TIMETABLE_ENTRIES,
            self::DELETE_TIMETABLE_ENTRIES => ModuleEnum::TIMETABLE_MANAGEMENT,
        };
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
