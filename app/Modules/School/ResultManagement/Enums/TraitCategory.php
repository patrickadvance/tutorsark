<?php

namespace App\Modules\School\ResultManagement\Enums;

enum TraitCategory: string
{
    case AFFECTIVE    = 'affective';
    case COGNITIVE    = 'cognitive';
    case PSYCHOMOTOR  = 'psychomotor';

    public function label(): string
    {
        return match ($this) {
            self::AFFECTIVE   => 'Affective',
            self::COGNITIVE   => 'Cognitive',
            self::PSYCHOMOTOR => 'Psychomotor',
        };
    }

    public static function ratingLabels(): array
    {
        return [
            5 => 'Excellent',
            4 => 'Very Good',
            3 => 'Good',
            2 => 'Fair',
            1 => 'Poor',
        ];
    }

    public static function ratingLabel(int $rating): string
    {
        return self::ratingLabels()[$rating] ?? '—';
    }
}
