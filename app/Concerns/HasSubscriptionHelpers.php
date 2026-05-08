<?php

namespace App\Concerns;

use App\Enums\SubscriptionStatus;
use Illuminate\Support\Carbon;

/**
 * @property SubscriptionStatus        $status
 * @property bool                      $auto_renew
 * @property Carbon|null               $trial_ends_at
 * @property Carbon|null               $grace_period_ends_at
 */
trait HasSubscriptionHelpers
{
    /**
     * Active, on trial, or within the grace period — i.e. the school can use the service.
     * Mirror of Cashier's valid().
     */
    public function valid(): bool
    {
        return $this->active() || $this->onTrial() || $this->onGracePeriod();
    }

    /**
     * Status is ACTIVE (paid, not trial).
     */
    public function active(): bool
    {
        return $this->status === SubscriptionStatus::ACTIVE;
    }

    /**
     * Status is TRIAL and the trial period has not yet elapsed.
     */
    public function onTrial(): bool
    {
        return $this->status === SubscriptionStatus::TRIAL
            && $this->trial_ends_at?->isFuture();
    }

    /**
     * ACTIVE subscription with auto-renewal enabled.
     */
    public function recurring(): bool
    {
        return $this->active() && $this->auto_renew;
    }

    /**
     * Status is PAST_DUE.
     */
    public function pastDue(): bool
    {
        return $this->status === SubscriptionStatus::PAST_DUE;
    }

    /**
     * Status is PAST_DUE and still within the grace window.
     */
    public function onGracePeriod(): bool
    {
        return $this->status === SubscriptionStatus::PAST_DUE
            && $this->grace_period_ends_at?->isFuture();
    }

    /**
     * Status is CANCELLED.
     */
    public function cancelled(): bool
    {
        return $this->status === SubscriptionStatus::CANCELLED;
    }

    /**
     * Status is EXPIRED.
     */
    public function expired(): bool
    {
        return $this->status === SubscriptionStatus::EXPIRED;
    }

    /**
     * Subscription has reached a terminal state (cancelled or expired).
     */
    public function ended(): bool
    {
        return $this->cancelled() || $this->expired();
    }

    // ─── is* aliases (backward-compatible) ─────────────────────────────────

    public function isActive(): bool        { return $this->active(); }
    public function isOnTrial(): bool       { return $this->onTrial(); }
    public function isInGracePeriod(): bool { return $this->onGracePeriod(); }
    public function isUsable(): bool        { return $this->valid(); }
}
