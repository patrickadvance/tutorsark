<?php

namespace App\Modules\School\AttendanceManagement\Permissions;

use App\Enums\Contracts\ModulePermission;
use App\Enums\ModuleEnum;

enum AttendancePermissions: string implements ModulePermission
{
    case VIEW_ATTENDANCE = 'attendance.view';
    case CREATE_ATTENDANCE = 'attendance.create';
    case EDIT_ATTENDANCE = 'attendance.edit';
    case DELETE_ATTENDANCE = 'attendance.delete';

    public function description(): string
    {
        return match ($this) {
            self::VIEW_ATTENDANCE => 'View attendance records and summaries',
            self::CREATE_ATTENDANCE => 'Take and submit attendance for a class',
            self::EDIT_ATTENDANCE => 'Edit previously saved attendance records',
            self::DELETE_ATTENDANCE => 'Delete attendance records',
        };
    }

    public function module(): ModuleEnum
    {
        return ModuleEnum::ATTENDANCE_MANAGEMENT;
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
