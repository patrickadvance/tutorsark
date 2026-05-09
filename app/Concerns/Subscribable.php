<?php

namespace App\Concerns;

use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Intended for models that own subscriptions (e.g. School).
 */
trait Subscribable
{
    /**
     * The school's current valid subscription — active, on trial, or within grace period.
     * Supports eager loading: School::with('subscription').
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->valid()
        );
    }

    /**
     * All subscriptions belonging to this model.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The school's most recent pending (unpaid) subscription, if any.
     */
    public function pendingSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->ofMany(
            ['id' => 'max'],
            fn ($query) => $query->where('status', SubscriptionStatus::PENDING->value)
        );
    }

    /**
     * All subscription invoices belonging to this model.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }

    /**
     * Whether the model has a currently usable subscription
     * (active, on trial, or past_due within the grace period).
     */
    public function subscribed(): bool
    {
        return $this->subscriptions()->valid()->exists();
    }

    /**
     * Whether the model is subscribed to one of the given plans.
     */
    public function subscribedToPlan(int ...$planIds): bool
    {
        return $this->subscriptions()
            ->whereIn('plan_id', $planIds)
            ->valid()
            ->exists();
    }

    /**
     * Whether the school's current valid subscription includes a module by slug.
     */
    public function subscribedToModule(string $slug): bool
    {
        return $this->subscriptions()
            ->valid()
            ->whereHas('plan.modules', fn ($q) => $q->where('slug', $slug))
            ->exists();
    }
}
