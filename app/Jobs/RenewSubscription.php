<?php

namespace App\Jobs;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RenewSubscription implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Subscription $subscription
    ) {}

    public function handle(): void
    {
        $subscription = $this->subscription->fresh(['plan.prices']);

        // Only renew GRACE subscriptions with auto_renew enabled.
        // ACTIVE subs are not yet expired; EXPIRED subs have passed their grace
        // window and require manual action from the school.
        if (
            ! $subscription ||
            ! $subscription->auto_renew ||
            $subscription->status !== SubscriptionStatus::GRACE
        ) {
            return;
        }

        if (! $subscription->plan) {
            Log::warning("RenewSubscription: no plan found for subscription {$subscription->id}");
            return;
        }

        $school = $subscription->school;

        if (! $school) {
            Log::warning("RenewSubscription: no school found for subscription {$subscription->id}");
            return;
        }

        // subscribe() auto-detects the GRACE sub as the prior subscription and
        // dispatches GenerateSubscriptionInvoice via SubscriptionObserver.
        // autoRenew: true carries the flag through to the new subscription so
        // the next renewal cycle is also automatic.
        $school->subscribe(
            plan: $subscription->plan,
            cycle: $subscription->billing_cycle,
            createdBy: $subscription->created_by,
            autoRenew: true,
        );
    }
}
