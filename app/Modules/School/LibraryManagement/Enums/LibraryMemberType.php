<?php

namespace App\Modules\School\LibraryManagement\Enums;

enum LibraryMemberType: string
{
    case STUDENT = 'student';
    case STAFF   = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::STUDENT => 'Student',
            self::STAFF   => 'Staff',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->label(),
        ])->all();
    }
}
