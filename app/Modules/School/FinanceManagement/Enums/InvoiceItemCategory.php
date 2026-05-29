<?php

namespace App\Modules\School\FinanceManagement\Enums;

enum InvoiceItemCategory: string
{
    case TUITION   = 'tuition';
    case TRANSPORT = 'transport';
    case HOSTEL    = 'hostel';
    case EXAM      = 'exam';
    case LIBRARY   = 'library';
    case MISC      = 'misc';

    public function label(): string
    {
        return match ($this) {
            self::TUITION   => 'Tuition',
            self::TRANSPORT => 'Transport',
            self::HOSTEL    => 'Hostel',
            self::EXAM      => 'Exam',
            self::LIBRARY   => 'Library',
            self::MISC      => 'Miscellaneous',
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
