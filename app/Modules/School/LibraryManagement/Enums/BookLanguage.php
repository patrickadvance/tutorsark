<?php

namespace App\Modules\School\LibraryManagement\Enums;

enum BookLanguage: string
{
    case ENGLISH    = 'english';
    case FRENCH     = 'french';
    case ARABIC     = 'arabic';
    case HAUSA      = 'hausa';
    case YORUBA     = 'yoruba';
    case IGBO       = 'igbo';
    case SPANISH    = 'spanish';
    case PORTUGUESE = 'portuguese';
    case GERMAN     = 'german';
    case MANDARIN   = 'mandarin';
    case SWAHILI    = 'swahili';
    case ITALIAN    = 'italian';

    public function label(): string
    {
        return match ($this) {
            self::ENGLISH    => 'English',
            self::FRENCH     => 'French',
            self::ARABIC     => 'Arabic',
            self::HAUSA      => 'Hausa',
            self::YORUBA     => 'Yoruba',
            self::IGBO       => 'Igbo',
            self::SPANISH    => 'Spanish',
            self::PORTUGUESE => 'Portuguese',
            self::GERMAN     => 'German',
            self::MANDARIN   => 'Mandarin Chinese',
            self::SWAHILI    => 'Swahili',
            self::ITALIAN    => 'Italian',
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
