<?php

namespace App\Concerns;

use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

trait HasSubscription
{
    /**
     * Get the school's current (latest) subscription.
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    /**
     * Get all subscriptions for the school.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get all subscription invoices for the school.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }

    /**
     * Determine whether the school has an active or trial subscription.
     */
    public function isSubscribed(): bool
    {
        return $this->subscriptions()
            ->where(function ($q) {
                $q->whereIn('status', [
                    SubscriptionStatus::ACTIVE->value,
                    SubscriptionStatus::TRIAL->value,
                ])
                ->where('ends_at', '>', now())
                ->orWhere(function ($q) {
                    // Still usable during grace period
                    $q->where('status', SubscriptionStatus::PAST_DUE->value)
                      ->where('grace_period_ends_at', '>', now());
                });
            })
            ->exists();
    }

    /**
     * Get the current active subscription (active, trial, or within grace period).
     */
    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->where(function ($q) {
                $q->whereIn('status', [
                    SubscriptionStatus::ACTIVE->value,
                    SubscriptionStatus::TRIAL->value,
                ])
                ->where('ends_at', '>', now())
                ->orWhere(function ($q) {
                    $q->where('status', SubscriptionStatus::PAST_DUE->value)
                      ->where('grace_period_ends_at', '>', now());
                });
            })
            ->with('plan')
            ->latest()
            ->first();
    }
}
