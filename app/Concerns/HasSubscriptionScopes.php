<?php

namespace App\Concerns;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Builder;

trait HasSubscriptionScopes
{
    /** ACTIVE + auto_renew enabled — subs that should be automatically renewed */
    public function scopeRecurring(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::ACTIVE->value)
                     ->where('auto_renew', true);
    }

    /** ACTIVE only */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::ACTIVE->value);
    }

    /** TRIAL only */
    public function scopeOnTrial(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::TRIAL->value);
    }

    /** Not on trial (ACTIVE, GRACE, CANCELLED, EXPIRED) */
    public function scopeNotOnTrial(Builder $query): Builder
    {
        return $query->where('status', '!=', SubscriptionStatus::TRIAL->value);
    }

    /** Trials whose trial period has elapsed but status hasn't been synced yet */
    public function scopeExpiredTrial(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::TRIAL->value)
                     ->where('trial_ends_at', '<=', now());
    }

    /** PENDING only */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::PENDING->value);
    }

    /** GRACE only — billing period ended, still within the grace window */
    public function scopeOnGrace(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::GRACE->value);
    }

    /** Alias of scopeOnGrace() */
    public function scopeOnGracePeriod(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::GRACE->value);
    }

    /** CANCELLED only */
    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::CANCELLED->value);
    }

    /** Everything except CANCELLED */
    public function scopeNotCancelled(Builder $query): Builder
    {
        return $query->where('status', '!=', SubscriptionStatus::CANCELLED->value);
    }

    /** EXPIRED only */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::EXPIRED->value);
    }

    /** Terminal states: CANCELLED + EXPIRED */
    public function scopeEnded(Builder $query): Builder
    {
        return $query->whereIn('status', [
            SubscriptionStatus::CANCELLED->value,
            SubscriptionStatus::EXPIRED->value,
        ]);
    }

    /** Subscriptions that can still access the service: ACTIVE, TRIAL, or GRACE */
    public function scopeValid(Builder $query): Builder
    {
        return $query->whereIn('status', [
            SubscriptionStatus::TRIAL->value,
            SubscriptionStatus::ACTIVE->value,
            SubscriptionStatus::GRACE->value,
        ]);
    }

    /** Monthly billing cycle */
    public function scopeMonthly(Builder $query): Builder
    {
        return $query->where('billing_cycle', BillingCycle::MONTHLY->value);
    }

    /** Termly billing cycle */
    public function scopeTermly(Builder $query): Builder
    {
        return $query->where('billing_cycle', BillingCycle::TERMLY->value);
    }

    /** Annual billing cycle */
    public function scopeAnnual(Builder $query): Builder
    {
        return $query->where('billing_cycle', BillingCycle::ANNUAL->value);
    }

    /** Filter by a specific plan */
    public function scopeForPlan(Builder $query, Plan|int $plan): Builder
    {
        return $query->where('plan_id', $plan instanceof Plan ? $plan->id : $plan);
    }
}
