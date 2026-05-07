<?php

namespace App\Listeners;

use App\Enums\BillingCycle;
use App\Enums\ChargeType;
use App\Events\SubscriptionCreated;
use App\Models\SubscriptionInvoice;

/**
 * Auto-generates a subscription invoice immediately when any subscription is created.
 * Works for monthly, termly, and annual billing cycles.
 */
class GenerateSubscriptionInvoice
{
    public function handle(SubscriptionCreated $event): void
    {
        $subscription = $event->subscription->loadMissing('plan');
        $plan         = $subscription->plan;

        if (! $plan) {
           return;
        }

        $cycle    = $subscription->billing_cycle;
        $subtotal = $plan->priceFor($cycle);

        $notes = match ($cycle) {
            BillingCycle::MONTHLY => 'Monthly subscription — 30 days access.',
            BillingCycle::TERMLY  => 'Termly subscription — 120 days access.',
            BillingCycle::ANNUAL  => 'Annual subscription — 365 days access.',
        };

        $invoice = SubscriptionInvoice::create([
            'subscription_id' => $subscription->id,
            'school_id'       => $subscription->school_id,
            'charge_type'     => ChargeType::from($cycle->value)->value,
            'invoice_number'  => SubscriptionInvoice::generateNumber(),
            'status'          => 'pending',
            'subtotal'        => $subtotal,
            'discount'        => 0,
            'total'           => $subtotal,
            'currency'        => $subscription->currency ?? 'NGN',
            'due_date'        => now()->addDays(14),
            'notes'           => $notes,
        ]);
    }
}
