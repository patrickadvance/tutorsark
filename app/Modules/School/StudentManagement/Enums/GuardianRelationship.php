<?php

namespace App\Modules\School\StudentManagement\Enums;

enum GuardianRelationship: string
{
    case FATHER      = 'father';
    case MOTHER      = 'mother';
    case GUARDIAN    = 'guardian';
    case GRANDPARENT = 'grandparent';
    case SIBLING     = 'sibling';
    case UNCLE       = 'uncle';
    case AUNT        = 'aunt';
    case OTHER       = 'other';

    public function label(): string
    {
        return match ($this) {
            self::FATHER      => 'Father',
            self::MOTHER      => 'Mother',
            self::GUARDIAN    => 'Guardian',
            self::GRANDPARENT => 'Grandparent',
            self::SIBLING     => 'Sibling',
            self::UNCLE       => 'Uncle',
            self::AUNT        => 'Aunt',
            self::OTHER       => 'Other',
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
