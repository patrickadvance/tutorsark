<?php

namespace App\Observers;

use App\Enums\ChargeType;
use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;

class SubscriptionInvoiceObserver
{
    /**
     * When an invoice transitions to PAID, activate the subscription
     * if it is currently on trial or in grace period (past due), and
     * start a fresh billing period from the payment date.
     */
    public function updated(SubscriptionInvoice $invoice): void
    {
        if (! $invoice->wasChanged('status')) {
            return;
        }

        if ($invoice->status !== InvoiceStatus::PAID) {
            return;
        }

        $subscription = $invoice->subscription;

        if (! $subscription) {
            return;
        }

        $activatableStatuses = [
            SubscriptionStatus::TRIAL,
            SubscriptionStatus::PAST_DUE,
            SubscriptionStatus::PENDING,
        ];

        if (! in_array($subscription->status, $activatableStatuses, true)) {
            return;
        }

        $now = now();

        // For upgrade invoices, anchor the billing period to the subscription's
        // start date (when the upgrade was initiated), not the payment date.
        // For all other charge types (trial, renewal, new subscription), use now().
        $isUpgrade = $invoice->charge_type === ChargeType::UPGRADE;
        $anchor    = $isUpgrade ? $subscription->starts_at : $now;

        // Calculate a fresh billing period from the anchor date
        $subscription->loadMissing('plan.prices');
        $endsAt = $subscription->plan
            ? $subscription->plan->endsAt($subscription->billing_cycle, $anchor)
            : null;

        // Update dates first, then use changeStatus() so the status transition
        // is properly audited with a StatusChange record and status_at/status_by columns.
        $dateUpdates = [
            'trial_ends_at'        => null,
            'grace_period_ends_at' => null,
            'starts_at'            => $anchor,
        ];

        if ($endsAt) {
            $dateUpdates['ends_at'] = $endsAt;
        }

        $subscription->update($dateUpdates);

        // For upgrade invoices: atomically cancel the prior subscription now that
        // payment is confirmed and the new subscription is being activated.
        if ($isUpgrade && $subscription->prior_subscription_id) {
            /** @var Subscription|null $prior */
            $prior = Subscription::find($subscription->prior_subscription_id);

            if ($prior && in_array($prior->status, [SubscriptionStatus::ACTIVE, SubscriptionStatus::TRIAL, SubscriptionStatus::PAST_DUE], true)) {
                $prior->changeStatus(
                    SubscriptionStatus::CANCELLED,
                    null,
                    'Upgraded to ' . ($subscription->plan?->name ?? 'new plan'),
                    true,
                );
            }
        }

        $subscription->changeStatus(SubscriptionStatus::ACTIVE, automated: true);
    }
}
