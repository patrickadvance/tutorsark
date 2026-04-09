<?php

namespace App\Modules\School\AttendanceManagement\Enums;

enum CalendarEventType: string
{
    case HOLIDAY = 'holiday';
    case BREAK   = 'break';
    case EVENT   = 'event';

    public function label(): string
    {
        return match ($this) {
            self::HOLIDAY => 'Public Holiday',
            self::BREAK   => 'School Break',
            self::EVENT   => 'School Event',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::HOLIDAY => 'red',
            self::BREAK   => 'orange',
            self::EVENT   => 'blue',
        };
    }

    /** Whether this event type blocks attendance taking */
    public function blocksAttendance(): bool
    {
        return match ($this) {
            self::HOLIDAY, self::BREAK => true,
            self::EVENT                => false,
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
