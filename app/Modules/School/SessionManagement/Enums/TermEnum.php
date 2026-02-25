<?php

namespace App\Modules\School\SessionManagement\Enums;

/**
 * Default term name suggestions presented to schools in the UI.
 * Schools are free to use any name — these values are not enforced by validation.
 */
enum TermEnum: string
{
    case FIRST_TERM  = 'First Term';
    case SECOND_TERM = 'Second Term';
    case THIRD_TERM  = 'Third Term';
    case FIRST_SEMESTER = 'First Semester';
    case SECOND_SEMESTER = 'Second Semester';
    case FALL = 'Fall';
    case WINTER = 'Winter';
    case SPRING = 'Spring';
    case SUMMER = 'Summer';
    case AUTUMN = 'Autumn';
    case HARMATTAN = 'Harmattan';

    public static function names(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return $this->value;
    }

    public function ordinal(): int
    {
        return match ($this) {
            self::FIRST_TERM  => 1,
            self::SECOND_TERM => 2,
            self::THIRD_TERM  => 3,
        };
    }
}
