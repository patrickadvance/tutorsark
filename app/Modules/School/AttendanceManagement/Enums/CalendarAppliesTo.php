<?php

namespace App\Modules\School\AttendanceManagement\Enums;

enum CalendarAppliesTo: string
{
    case ALL      = 'all';
    case STUDENTS = 'students';
    case STAFF    = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::ALL      => 'Everyone',
            self::STUDENTS => 'Students Only',
            self::STAFF    => 'Staff Only',
        };
    }

    public function affects(string $type): bool
    {
        return match ($this) {
            self::ALL      => true,
            self::STUDENTS => $type === 'students',
            self::STAFF    => $type === 'staff',
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->label(),
        ], self::cases());
    }
}
