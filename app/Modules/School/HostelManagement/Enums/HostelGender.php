<?php

namespace App\Modules\School\HostelManagement\Enums;

enum HostelGender: string
{
    case BOYS = 'boys';
    case GIRLS = 'girls';
    case MIXED = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::BOYS => 'Boys',
            self::GIRLS => 'Girls',
            self::MIXED => 'Mixed',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn (self $gender) => [
            'value' => $gender->value,
            'label' => $gender->label(),
        ])->all();
    }
}
