<?php

namespace App\Concerns;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
     * (active, on trial, or within the grace period).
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

    /**
     * Create and persist a new subscription for this school.
     *
     * Status resolution when $status is null:
     *   - TRIAL   → first-ever subscription on this school + plan.trial_days > 0
     *   - PENDING → upgrade, repeat subscriber, or plan with no trial
     *
     * Billing dates (ends_at, grace_period_ends_at) are intentionally left null
     * here and set by SubscriptionInvoiceObserver when the invoice is paid.
     * This ensures the billing period is always anchored to the actual payment
     * date, not the subscription creation date.
     *
     * Exception: trial_ends_at is set at creation because the trial clock starts
     * immediately — payment comes later (possibly mid-trial).
     *
     * @param  Plan                    $plan
     * @param  BillingCycle            $cycle
     * @param  SubscriptionStatus|null $status    Force a specific status (null = auto-detect)
     * @param  Carbon|null             $startsAt  Defaults to now()
     * @param  int|null                $createdBy Defaults to Auth::id()
     */
    public function subscribe(
        Plan $plan,
        BillingCycle $cycle,
        ?SubscriptionStatus $status = null,
        ?Carbon $startsAt = null,
        ?int $createdBy = null,
        bool $autoRenew = false,
    ): Subscription {
        // Default start date to now if not explicitly provided (e.g. staff back-dating).
        $startsAt ??= now();
        $actorId  = $createdBy ?? Auth::id();

        // Fetch the school's current valid subscription (active / trial / grace).
        // If one exists this is an upgrade, so it becomes the prior subscription record.
        $priorSubscription = $this->subscription()->first();

        // Derive the initial status unless the caller forced one (e.g. registration always forces TRIAL).
        $resolvedStatus = $status ?? $this->resolveInitialStatus($plan, $priorSubscription);

        return DB::transaction(function () use (
            $plan, $cycle, $resolvedStatus, $priorSubscription, $startsAt, $actorId, $autoRenew
        ): Subscription {
            $subscription = Subscription::create([
                'school_id'             => (int) $this->id,
                'plan_id'               => $plan->id,
                'prior_subscription_id' => $priorSubscription?->id,
                'billing_cycle'         => $cycle,
                'auto_renew'            => $autoRenew,
                'amount'                => $plan->priceFor($cycle),
                'currency'              => $plan->currency,
                'trial_ends_at'         => $resolvedStatus === SubscriptionStatus::TRIAL
                                            ? $startsAt->copy()->addDays($plan->trial_days)
                                            : null,
                'starts_at'             => $startsAt,
                'ends_at'               => null,
                'created_by'            => $actorId,
                'updated_by'            => $actorId,
            ]);

            $subscription->changeStatus($resolvedStatus);

            return $subscription;
        });
    }

    private function resolveInitialStatus(Plan $plan, ?Subscription $priorSubscription): SubscriptionStatus
    {
        if ($priorSubscription !== null) {
            return SubscriptionStatus::PENDING;
        }

        if ($plan->trial_days > 0 && ! $this->subscriptions()->exists()) {
            return SubscriptionStatus::TRIAL;
        }

        return SubscriptionStatus::PENDING;
    }
}
