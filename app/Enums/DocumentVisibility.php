<?php

namespace App\Enums;

enum DocumentVisibility: string
{
    case PUBLIC   = 'public';
    case PRIVATE  = 'private';
    case INTERNAL = 'internal';

    public function label(): string
    {
        return match ($this) {
            self::PUBLIC   => 'Public',
            self::PRIVATE  => 'Private',
            self::INTERNAL => 'Internal',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($c) => [
            'value' => $c->value,
            'label' => $c->label(),
        ])->all();
    }
}
