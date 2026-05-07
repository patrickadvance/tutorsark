<?php

namespace App\Enums;

enum ChargeType: string
{
    case MONTHLY = 'monthly';
    case TERMLY  = 'termly';
    case ANNUAL  = 'annual';
    case UPGRADE = 'upgrade';
    case RENEWAL = 'renewal';

    public function label(): string
    {
        return match ($this) {
            self::MONTHLY => 'Monthly Subscription',
            self::TERMLY  => 'Termly Subscription',
            self::ANNUAL  => 'Annual Subscription',
            self::UPGRADE => 'Plan Upgrade',
            self::RENEWAL => 'Subscription Renewal',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::MONTHLY => 'Monthly subscription fee — 30 days access.',
            self::TERMLY  => 'Termly subscription fee — 120 days access.',
            self::ANNUAL  => 'Annual subscription fee — 365 days access.',
            self::UPGRADE => 'Prorated charge for upgrading to a higher-tier plan mid-cycle.',
            self::RENEWAL => 'Renewal charge for continuing an existing subscription plan.',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::MONTHLY => 'blue',
            self::TERMLY  => 'indigo',
            self::ANNUAL  => 'purple',
            self::UPGRADE => 'emerald',
            self::RENEWAL => 'teal',
        };
    }
}
