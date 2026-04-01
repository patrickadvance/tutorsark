<?php

namespace App\Enums;

enum Religion: string
{
    case CHRISTIANITY = 'christianity';
    case ISLAM        = 'islam';
    case HINDUISM     = 'hinduism';
    case JUDAISM      = 'judaism';
    case BUDDHISM     = 'buddhism';
    case TRADITIONAL  = 'traditional';
    case OTHER        = 'other';
    case NONE         = 'none';

    public function label(): string
    {
        return match ($this) {
            self::CHRISTIANITY => 'Christianity',
            self::ISLAM        => 'Islam',
            self::HINDUISM     => 'Hinduism',
            self::JUDAISM      => 'Judaism',
            self::BUDDHISM     => 'Buddhism',
            self::TRADITIONAL  => 'Traditional / Indigenous',
            self::OTHER        => 'Other',
            self::NONE         => 'Prefer not to say',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($r) => [
            'value' => $r->value,
            'label' => $r->label(),
        ])->all();
    }
}
