<?php

namespace App\Modules\School\AttendanceManagement\Enums;

enum AttendanceStatus: string
{
    case PRESENT   = 'present';
    case ABSENT    = 'absent';
    case LATE      = 'late';
    case EXCUSED   = 'excused';

    public function label(): string
    {
        return match ($this) {
            self::PRESENT  => 'Present',
            self::ABSENT   => 'Absent',
            self::LATE     => 'Late',
            self::EXCUSED  => 'Excused',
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
