<?php

namespace App\Modules\School\AttendanceManagement\Permissions;

use App\Contracts\ModelPermission;
use App\Enums\ModuleEnum;

enum CalendarEventPermissions: string implements ModelPermission
{
    case VIEW_CALENDAR_EVENTS = 'calendar-events.view';
    case CREATE_CALENDAR_EVENTS = 'calendar-events.create';
    case EDIT_CALENDAR_EVENTS = 'calendar-events.edit';
    case DELETE_CALENDAR_EVENTS = 'calendar-events.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_CALENDAR_EVENTS => 'View school calendar events',
            self::CREATE_CALENDAR_EVENTS => 'Create new calendar events',
            self::EDIT_CALENDAR_EVENTS => 'Edit existing calendar events',
            self::DELETE_CALENDAR_EVENTS => 'Delete calendar events',
        };
    }

    public function module(): ?ModuleEnum
    {
        return match ($this) {
            self::VIEW_CALENDAR_EVENTS,
            self::CREATE_CALENDAR_EVENTS,
            self::EDIT_CALENDAR_EVENTS,
            self::DELETE_CALENDAR_EVENTS => ModuleEnum::ATTENDANCE_MANAGEMENT,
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
