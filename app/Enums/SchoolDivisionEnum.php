<?php

namespace App\Enums;

enum SchoolDivisionEnum: string
{
    case NURSERY          = 'nursery';
    case PRIMARY          = 'primary';
    case JUNIOR_SECONDARY = 'junior_secondary';
    case SENIOR_SECONDARY = 'senior_secondary';

    public function label(): string
    {
        return match($this) {
            self::NURSERY          => 'Nursery',
            self::PRIMARY          => 'Primary',
            self::JUNIOR_SECONDARY => 'Junior Secondary',
            self::SENIOR_SECONDARY => 'Senior Secondary',
        };
    }
}
