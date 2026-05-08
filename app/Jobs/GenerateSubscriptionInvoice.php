<?php

namespace App\Jobs;

use App\Enums\ChargeType;
use App\Enums\InvoiceStatus;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateSubscriptionInvoice implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Subscription $subscription
    ) {}

    public function handle(): void
    {
        $subscription = $this->subscription;
        $subscription->loadMissing('plan');

        if (! $subscription->plan) {
            return;
        }

        if ($subscription->prior_subscription_id) {
            $prior = Subscription::withTrashed()->find($subscription->prior_subscription_id);

            $samePlan  = $prior && (int) $prior->plan_id === (int) $subscription->plan_id;
            $diffPlan  = $prior && (int) $prior->plan_id !== (int) $subscription->plan_id;
            $diffCycle = $prior && $prior->billing_cycle->value !== $subscription->billing_cycle->value;

            if ($diffPlan || ($samePlan && $diffCycle)) {
                // Different plan, OR same plan with a different billing cycle → upgrade
                $chargeType    = ChargeType::UPGRADE;
                $totalDays     = max(1, (int) abs($prior->starts_at->diffInDays($prior->ends_at)));
                $remainingDays = max(0, (int) abs($subscription->starts_at->diffInDays($subscription->ends_at)));
                $amount        = round((((float) $subscription->amount - (float) $prior->amount) / $totalDays) * $remainingDays, 2);
                $notes         = sprintf(
                    'Prorated upgrade from "%s" (%s) to "%s" (%s). %d of %d cycle days remaining.',
                    $prior->plan?->name ?? 'previous plan',
                    $prior->billing_cycle->value,
                    $subscription->plan->name,
                    $subscription->billing_cycle->value,
                    $remainingDays,
                    $totalDays,
                );
            } else {
                // Same plan, same cycle → renewal
                $chargeType = ChargeType::RENEWAL;
                $amount     = (float) $subscription->amount;
                $notes      = sprintf(
                    'Renewal of "%s" (%s) — starts immediately.',
                    $subscription->plan->name,
                    $subscription->billing_cycle->value,
                );
            }
        } else {
            // Brand-new subscription
            $chargeType = ChargeType::from($subscription->billing_cycle->value);
            $amount     = (float) $subscription->amount;
            $notes      = match ($chargeType) {
                ChargeType::MONTHLY => 'Monthly subscription — 30 days access.',
                ChargeType::TERMLY  => 'Termly subscription — 120 days access.',
                ChargeType::ANNUAL  => 'Annual subscription — 365 days access.',
                default             => sprintf('%s subscription.', ucfirst($chargeType->value)),
            };
        }

        SubscriptionInvoice::create([
            'subscription_id'       => $subscription->id,
            'prior_subscription_id' => $subscription->prior_subscription_id,
            'school_id'             => $subscription->school_id,
            'charge_type'           => $chargeType->value,
            'invoice_number'        => SubscriptionInvoice::generateNumber(),
            'status'                => InvoiceStatus::PENDING->value,
            'subtotal'              => $amount,
            'discount'              => 0,
            'total'                 => $amount,
            'currency'              => $subscription->currency,
            'due_date'              => now()->addDays(14),
            'notes'                 => $notes,
            'recorded_by'           => $subscription->created_by,
        ]);
    }
}
