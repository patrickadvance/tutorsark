<?php

namespace App\Jobs;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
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

        // Guard: only renew if still auto_renew and in a renewable state
        if (
            ! $subscription ||
            ! $subscription->auto_renew ||
            ! in_array($subscription->status, [
                SubscriptionStatus::ACTIVE,
                SubscriptionStatus::PAST_DUE,
                SubscriptionStatus::EXPIRED,
            ], true)
        ) {
            return;
        }

        if (! $subscription->plan) {
            Log::warning("RenewSubscription: no plan found for subscription {$subscription->id}");
            return;
        }

        $now = now();

        DB::transaction(function () use ($subscription, $now): void {
            $newSub = Subscription::query()->create([
                'school_id'             => $subscription->school_id,
                'plan_id'               => $subscription->plan_id,
                'prior_subscription_id' => $subscription->id,
                'billing_cycle'         => $subscription->billing_cycle->value,
                'auto_renew'            => true,
                'amount'                => $subscription->plan->priceFor($subscription->billing_cycle),
                'currency'              => $subscription->currency,
                'trial_ends_at'         => null,
                'starts_at'             => $now,
                'ends_at'               => $subscription->plan->endsAt($subscription->billing_cycle, $now),
                'created_by'            => $subscription->created_by,
                'updated_by'            => $subscription->created_by,
            ]);
            $newSub->changeStatus(SubscriptionStatus::PENDING, automated: true);
        });
    }
}
