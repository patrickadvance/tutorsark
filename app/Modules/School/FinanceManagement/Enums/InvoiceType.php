<?php

namespace App\Modules\School\FinanceManagement\Enums;

enum InvoiceType: string
{
    case SCHOOL_FEE = 'school_fee';
    case TRANSPORT  = 'transport';
    case HOSTEL     = 'hostel';
    case EXAM       = 'exam';
    case MANUAL     = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::SCHOOL_FEE => 'School Fee',
            self::TRANSPORT  => 'Transport',
            self::HOSTEL     => 'Hostel',
            self::EXAM       => 'Exam',
            self::MANUAL     => 'Manual',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::SCHOOL_FEE => 'secondary',
            self::TRANSPORT  => 'outline',
            self::HOSTEL     => 'info',
            self::EXAM       => 'warning',
            self::MANUAL     => 'default',
        };
    }

    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }
}
