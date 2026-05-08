<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case PENDING   = 'pending';
    case TRIAL     = 'trial';
    case ACTIVE    = 'active';
    case PAST_DUE  = 'past_due';
    case CANCELLED = 'cancelled';
    case EXPIRED   = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'Pending',
            self::TRIAL     => 'Trial',
            self::ACTIVE    => 'Active',
            self::PAST_DUE  => 'Past Due',
            self::CANCELLED => 'Cancelled',
            self::EXPIRED   => 'Expired',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PENDING   => 'secondary',
            self::TRIAL     => 'info',
            self::ACTIVE    => 'success',
            self::PAST_DUE  => 'warning',
            self::CANCELLED => 'outline',
            self::EXPIRED   => 'destructive',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::TRIAL, self::ACTIVE]);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::CANCELLED, self::EXPIRED]);
    }
}
