<?php

namespace App\Enums;

enum BillingCycle: string
{
    case MONTHLY = 'monthly';
    case TERMLY  = 'termly';
    case ANNUAL  = 'annual';

    public function label(): string
    {
        return match ($this) {
            self::MONTHLY => 'Monthly',
            self::TERMLY  => 'Termly',
            self::ANNUAL  => 'Annual',
        };
    }

    /**
     * Default access period in months for each billing cycle.
     * Used as a fallback when no price row is loaded.
     */
    public function months(): int
    {
        return match ($this) {
            self::MONTHLY => 1,
            self::TERMLY  => 4,
            self::ANNUAL  => 12,
        };
    }
}
