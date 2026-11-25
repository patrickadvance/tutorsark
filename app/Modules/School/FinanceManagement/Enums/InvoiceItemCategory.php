<?php

namespace App\Modules\School\FinanceManagement\Enums;

enum InvoiceItemCategory: string
{
    case TUITION = 'tuition';
    case EXAM = 'exam';
    case MISC = 'misc';

    public function label(): string
    {
        return match ($this) {
            self::TUITION => 'Tuition',
            self::EXAM => 'Exam',
            self::MISC => 'Miscellaneous',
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
