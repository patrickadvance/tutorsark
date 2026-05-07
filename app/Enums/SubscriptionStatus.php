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

    public function color(): string
    {
        return match ($this) {
            self::PENDING   => 'yellow',
            self::TRIAL     => 'blue',
            self::ACTIVE    => 'green',
            self::PAST_DUE  => 'orange',
            self::CANCELLED => 'gray',
            self::EXPIRED   => 'red',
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
