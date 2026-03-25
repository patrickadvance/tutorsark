<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case GENERAL        = 'general';
    case IDENTIFICATION = 'identification';
    case ACADEMIC       = 'academic';
    case MEDICAL        = 'medical';
    case FINANCIAL      = 'financial';
    case LEGAL          = 'legal';
    case OTHER          = 'other';

    public function label(): string
    {
        return match ($this) {
            self::GENERAL        => 'General',
            self::IDENTIFICATION => 'Identification',
            self::ACADEMIC       => 'Academic',
            self::MEDICAL        => 'Medical',
            self::FINANCIAL      => 'Financial',
            self::LEGAL          => 'Legal',
            self::OTHER          => 'Other',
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
