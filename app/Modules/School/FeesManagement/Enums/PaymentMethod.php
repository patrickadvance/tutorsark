<?php

namespace App\Modules\School\FeesManagement\Enums;

enum PaymentMethod: string
{
    case BANK_TRANSFER = 'bank_transfer';
    case POS           = 'pos';
    case ONLINE        = 'online';
    case CHEQUE        = 'cheque';

    public function label(): string
    {
        return match ($this) {
            self::BANK_TRANSFER => 'Bank Transfer',
            self::POS           => 'POS',
            self::ONLINE        => 'Online',
            self::CHEQUE        => 'Cheque',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->map(fn ($m) => [
            'value' => $m->value,
            'label' => $m->label(),
        ])->all();
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
