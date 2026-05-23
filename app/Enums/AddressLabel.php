<?php

namespace App\Enums;

enum AddressLabel: string
{
    case HOME   = 'home';
    case WORK   = 'work';
    case SCHOOL = 'school';
    case OTHER  = 'other';

    public function label(): string
    {
        return match ($this) {
            self::HOME   => 'Home',
            self::WORK   => 'Work',
            self::SCHOOL => 'School',
            self::OTHER  => 'Other',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($case) => [
            'value' => $case->value,
            'label' => $case->label(),
        ])->all();
    }
}
